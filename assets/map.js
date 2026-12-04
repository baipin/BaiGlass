(() => {
	'use strict';
	const labels = window.BaiGlassMap;
	let landRequest;
	let placesRequest;
	let globeRequest;
	let mduiRequest;
	let indicatorModule;
	const mapIndicators = new WeakMap();
	const frameMaps = new WeakMap();

	const markerIcon = L.divIcon({
		className: 'bai-map-marker',
		iconSize: [22, 22],
		iconAnchor: [11, 11],
		popupAnchor: [0, -12],
	});

	function getLand() {
		return landRequest ||= fetch(labels.land).then(response => {
			if (!response.ok) throw new Error('Map data unavailable');
			return response.json();
		});
	}

	const streetUrl = 'https://tile.openstreetmap.org/{z}/{x}/{y}.png';
	const streetAttribution = '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors';

	const streetQueue = [];
	let streetRequests = 0;
	async function readStreetTile(url, signal) {
		const response = await fetch(url, {
			referrerPolicy: 'strict-origin-when-cross-origin',
			signal,
		});
		if (!response.ok || !/^image\/png(?:;|$)/i.test(response.headers.get('Content-Type') || '')) {
			throw new Error('OpenStreetMap tile unavailable');
		}

		const data = await response.arrayBuffer();
		return {
			data,
			cacheControl: response.headers.get('Cache-Control'),
			expires: response.headers.get('Expires'),
		};
	}

	function drainStreetTiles() {
		while (streetRequests < 4 && streetQueue.length) {
			const { url, signal, resolve, reject } = streetQueue.shift();
			if (signal.aborted) {
				reject(signal.reason || new DOMException('Aborted', 'AbortError'));
				continue;
			}
			streetRequests++;
			readStreetTile(url, signal).then(resolve, reject).finally(() => {
				streetRequests--;
				drainStreetTiles();
			});
		}
	}

	function fetchStreetTile(url, signal) {
		return new Promise((resolve, reject) => {
			streetQueue.push({ url, signal, resolve, reject });
			drainStreetTiles();
		});
	}

	function flatStreetLayer() {
		const layer = L.tileLayer(streetUrl, {
			maxNativeZoom: 19, attribution: streetAttribution, updateWhenIdle: true,
		});
		const pending = new WeakMap();
		layer.createTile = (coords, done) => {
			const tile = document.createElement('img');
			tile.alt = '';
			const controller = new AbortController();
			pending.set(tile, controller);
			fetchStreetTile(layer.getTileUrl(coords), controller.signal).then(({ data }) => {
				if (controller.signal.aborted) return;
				const source = URL.createObjectURL(new Blob([data], { type: 'image/png' }));
				tile.onload = tile.onerror = event => {
					URL.revokeObjectURL(source);
					if (!controller.signal.aborted) done(event.type === 'error' ? new Error('Invalid map tile') : null, tile);
				};
				controller.signal.addEventListener('abort', () => URL.revokeObjectURL(source), { once: true });
				tile.src = source;
			}).catch(error => {
				if (!controller.signal.aborted) done(error, tile);
			});
			return tile;
		};
		layer.on('tileabort tileunload', event => pending.get(event.tile)?.abort());
		return layer;
	}

	function loadScript(ownerDocument, src) {
		return new Promise((resolve, reject) => {
			const script = ownerDocument.createElement('script');
			script.src = src;
			script.onload = resolve;
			script.onerror = () => {
				script.remove();
				reject(new Error('Map script unavailable'));
			};
			ownerDocument.head.append(script);
		});
	}

	function loadStyle(id, href) {
		if (!href || document.getElementById(id)) return;
		const stylesheet = document.createElement('link');
		stylesheet.id = id;
		stylesheet.rel = 'stylesheet';
		stylesheet.href = href;
		document.head.append(stylesheet);
	}

	function streetControl(container, enabled, apply) {
		const button = document.createElement('button');
		button.type = 'button';
		button.className = 'bai-map-source';
		function update() {
			button.textContent = enabled ? labels.offlineMap : labels.streetMap;
		}
		update();
		button.addEventListener('click', () => {
			enabled = !enabled;
			update();
			apply(enabled);
		});
		container.append(button);
		return button;
	}

	function addBaseMap(map, initialStreet = false, onStreetChange = () => {}) {
		const ready = getLand().then(land => {
			if (!map.getContainer().isConnected || !map.attributionControl) return;
			L.geoJSON(land, { interactive: false, className: 'bai-map-land' }).addTo(map);
			map.attributionControl.addAttribution('Natural Earth');
		}).catch(() => {});

		const street = flatStreetLayer();
		const switcher = L.control({ position: 'topright' });
		switcher.onAdd = () => {
			const container = L.DomUtil.create('div', 'leaflet-bar');
			L.DomEvent.disableClickPropagation(container);
			streetControl(container, initialStreet, enabled => {
				if (enabled) street.addTo(map);
				else street.remove();
				onStreetChange(enabled);
			});
			return container;
		};
		switcher.addTo(map);
		if (initialStreet) street.addTo(map);
		return ready;
	}

	function locationPopup(row) {
		const popup = document.createElement('div');
		const title = document.createElement('strong');
		title.textContent = row.querySelector('[data-map-name]').textContent;
		popup.append(title);
		const description = row.querySelector('[data-map-description]');
		if (description) popup.append(description.cloneNode(true));
		row.querySelectorAll('a').forEach(link => popup.append(link.cloneNode(true)));
		return popup;
	}

	function readLocations(root) {
		return Array.from(root.querySelectorAll('[data-map-location]'), row => {
			const name = row.querySelector('[data-map-name]');
			const button = document.createElement('button');
			button.type = 'button';
			button.className = 'bai-map-locate';
			button.textContent = name.textContent;
			name.replaceChildren(button);
			return { row, button, point: [Number(row.dataset.lat), Number(row.dataset.lng)] };
		});
	}

	function newFlatMap(canvas, scrollWheelZoom = false) {
		const map = L.map(canvas, {
			scrollWheelZoom, zoomControl: false, minZoom: 1, maxZoom: 19,
			maxBounds: [[-90, -180], [90, 180]], maxBoundsViscosity: 1,
		}).setView([20, 0], 1);
		L.control.zoom({ zoomInTitle: labels.zoomIn, zoomOutTitle: labels.zoomOut }).addTo(map);
		const observer = new ResizeObserver(() => map.invalidateSize({ pan: false }));
		observer.observe(canvas);
		map.once('unload', () => observer.disconnect());
		return map;
	}

	function fitFlatMap(map, bounds, lock) {
		if (!bounds) return;
		const rectangle = L.latLngBounds(bounds);
		map.fitBounds(rectangle, { padding: lock ? [0, 0] : [24, 24], maxZoom: lock ? 19 : 8, animate: false });
		if (lock) {
			const constrainZoom = () => map.setMinZoom(Math.min(map.getMaxZoom(), map.getBoundsZoom(rectangle, true)));
			constrainZoom();
			map.on('resize', constrainZoom);
			map.setMaxBounds(rectangle);
			map.panInsideBounds(rectangle, { animate: false });
		}
	}

	// Group nearby screen positions and keep existing markers when their membership is unchanged.
	function refreshPins(locations, canvas, cluster, project, draw) {
		let visible = new Map();
		return () => {
			const distance = 46;
			const cells = new Map();
			const groups = [];
			const width = canvas.clientWidth;
			const height = canvas.clientHeight;
			locations.forEach((location, index) => {
				const point = project(location.point);
				if (!point || point.x < -22 || point.y < -22 || point.x > width + 22 || point.y > height + 22) return;
				if (!cluster) {
					groups.push({ ids: [index], locations: [location] });
					return;
				}
				const x = Math.floor(point.x / distance);
				const y = Math.floor(point.y / distance);
				let group;
				for (let dx = -1; dx <= 1 && !group; dx++) {
					for (let dy = -1; dy <= 1 && !group; dy++) {
						group = cells.get((x + dx) + ':' + (y + dy))?.find(item =>
							Math.hypot(item.point.x - point.x, item.point.y - point.y) < distance
						);
					}
				}
				if (!group) {
					group = { point, ids: [], locations: [] };
					const key = x + ':' + y;
					if (!cells.has(key)) cells.set(key, []);
					cells.get(key).push(group);
					groups.push(group);
				}
				group.ids.push(index);
				group.locations.push(location);
			});
			const next = new Map();
			for (const group of groups) {
				const key = group.ids.join(',');
				next.set(key, visible.get(key) || draw(group.locations));
			}
			for (const [key, remove] of visible) {
				if (!next.has(key)) remove();
			}
			visible = next;
		};
	}

	function pinContent(locations) {
		const pin = document.createElement('span');
		pin.className = 'bai-map-pin-core';
		const [{ row, button }] = locations;
		if (locations.length === 1) {
			if (row.dataset.mapColor) pin.style.setProperty('--bai-map-marker-color', row.dataset.mapColor);
			return { pin, title: button.textContent, popup: locationPopup(row) };
		}

		pin.classList.add('bai-map-pin-count');
		pin.textContent = locations.length > 99 ? '99+' : locations.length;
		const title = (labels.markerCount || '%s').replace('%s', locations.length);
		const popup = document.createElement('div');
		popup.className = 'bai-map-cluster-popup';
		for (const location of locations) {
			const details = document.createElement('details');
			const summary = document.createElement('summary');
			summary.textContent = location.button.textContent;
			const content = locationPopup(location.row);
			content.firstElementChild.remove();
			details.append(summary, content);
			if (content.hasChildNodes()) popup.append(details);
			else {
				const name = document.createElement('p');
				name.textContent = summary.textContent;
				popup.append(name);
			}
		}
		return { pin, title, popup };
	}

	function flatView(canvas, locations, bounds, lock, street, onStreetChange, initialView, cluster) {
		const map = newFlatMap(canvas, true);
		const ready = addBaseMap(map, street, onStreetChange);
		fitFlatMap(map, bounds, lock);
		if (initialView) map.setView(initialView.slice(0, 2), initialView[2], { animate: false });
		const refresh = refreshPins(locations, canvas, cluster, point => map.latLngToContainerPoint(point), group => {
			const { pin, title, popup } = pinContent(group);
			const icon = L.divIcon({ html: pin, className: 'bai-map-pin-target', iconSize: [44, 44], iconAnchor: [22, 22], popupAnchor: [0, -10] });
			const marker = L.marker(group[0].point, { icon, title, alt: title }).addTo(map);
			marker.getElement().setAttribute('aria-label', title);
			marker.bindPopup(popup);
			return () => marker.remove();
		});
		map.on('moveend resize', refresh);
		refresh();
		return {
			ready,
			remove: () => map.remove(),
			getView() {
				const center = map.getCenter().wrap();
				return [center.lat, center.lng, map.getZoom()];
			},
			locate(location) {
				map.setView(location.point, Math.max(map.getZoom(), 6), { animate: false });
				L.popup({ offset: [0, -10] }).setLatLng(location.point).setContent(locationPopup(location.row)).openOn(map);
			},
		};
	}

	function loadGlobe() {
		loadStyle('baiglass-maplibre-css', labels.globeStyle);
		return globeRequest ||= (async () => {
			if (!window.maplibregl) await loadScript(document, labels.globeScript);
			const gl = window.maplibregl;
			// MapLibre's request transformer does not expose fetch's referrerPolicy.
			gl.addProtocol('baiglass-osm', ({ url }, controller) =>
				fetchStreetTile(url.replace('baiglass-osm://', 'https://'), controller.signal)
			);
			return gl;
		})().catch(error => {
			globeRequest = null;
			throw error;
		});
	}

	function globeView(gl, canvas, locations, bounds, lock, street, onStreetChange, initialView, cluster) {
		const toLngLat = ([lat, lng]) => [lng, lat];
		const extent = bounds?.map(toLngLat);
		const sources = { land: { type: 'geojson', data: labels.land } };
		const layers = [
			{ id: 'water', type: 'background', paint: { 'background-color': '#e3f2fc' } },
			{ id: 'land', source: 'land', type: 'fill', paint: { 'fill-color': '#d9e8cc' } },
		];
		const streetSource = { type: 'raster', tiles: [streetUrl], tileSize: 256, maxzoom: 19, attribution: streetAttribution };
		const streetLayer = { id: 'streets', type: 'raster', source: 'streets' };
		if (street) {
			sources.streets = streetSource;
			layers.push(streetLayer);
		}
		const map = new gl.Map({
			container: canvas, center: extent ? extent[0] : [0, 20], zoom: 1, scrollZoom: true, attributionControl: false,
			maxBounds: lock ? extent : undefined, pitch: extent ? 32 : 0,
			maxPitch: lock ? 35 : 70,
			refreshExpiredTiles: false,
			style: { version: 8, projection: { type: lock ? 'mercator' : 'globe' }, sources, layers },
			transformRequest: url => ({
				url: url.startsWith('https://tile.openstreetmap.org/')
					? url.replace('https://', 'baiglass-osm://') : url,
			}),
		});
		const observer = new ResizeObserver(() => map.resize());
		observer.observe(canvas);
		map.addControl(new gl.NavigationControl(), 'top-left');
		let button;
		map.addControl({
			onAdd() {
				const container = document.createElement('div');
				container.className = 'maplibregl-ctrl';
				button = streetControl(container, street, enabled => {
					if (enabled) {
						map.addSource('streets', streetSource);
						map.addLayer(streetLayer);
					} else {
						map.removeLayer('streets');
						map.removeSource('streets');
					}
					onStreetChange(enabled);
				});
				button.disabled = true;
				map.once('style.load', () => { button.disabled = false; });
				return container;
			},
			onRemove() {
				button.parentElement?.remove();
			},
		}, 'top-right');
		map.addControl(new gl.AttributionControl({ customAttribution: 'Natural Earth', compact: false }));
		if (extent) map.fitBounds(extent, { padding: lock ? 0 : 24, duration: 0, maxZoom: lock ? 19 : 9 });
		if (initialView) map.jumpTo({ center: toLngLat(initialView), zoom: initialView[2] - 1 });
		const refresh = refreshPins(locations, canvas, cluster, point => {
			const lngLat = gl.LngLat.convert(toLngLat(point));
			return map.transform.isLocationOccluded(lngLat) ? null : map.project(lngLat);
		}, group => {
			const { pin, title, popup } = pinContent(group);
			const element = document.createElement('button');
			element.type = 'button';
			element.className = 'bai-map-pin-target';
			element.setAttribute('aria-label', title);
			element.append(pin);
			const marker = new gl.Marker({ element, pitchAlignment: 'viewport', rotationAlignment: 'viewport' })
				.setLngLat(toLngLat(group[0].point)).setPopup(new gl.Popup({ offset: 12 }).setDOMContent(popup)).addTo(map);
			return () => marker.remove();
		});
		map.on('moveend', refresh);
		map.on('resize', refresh);
		map.once('load', refresh);
		refresh();
		let locatedPopup;
		const ready = new Promise(resolve => {
			const finish = () => {
				clearTimeout(timeout);
				map.off('load', finish);
				map.off('remove', finish);
				resolve();
			};
			const timeout = setTimeout(finish, 8000);
			map.once('load', finish);
			map.once('remove', finish);
		});
		return {
			ready,
			remove() {
				observer.disconnect();
				locatedPopup?.remove();
				map.remove();
			},
			getView() {
				const center = map.getCenter().wrap();
				return [center.lat, center.lng, map.getZoom() + 1];
			},
			locate(location) {
				map.jumpTo({ center: toLngLat(location.point), zoom: Math.max(map.getZoom(), 4) });
				locatedPopup?.remove();
				locatedPopup = new gl.Popup({ offset: 12 }).setLngLat(toLngLat(location.point)).setDOMContent(locationPopup(location.row)).addTo(map);
			},
		};
	}

	function prepareIndicator() {
		return indicatorModule ||= import('./material3/loading-indicator/controller.js').catch(() => null);
	}

	function prepareMapLoading(root) {
		const loading = root.querySelector('[data-map-loading]');
		const indicator = loading?.querySelector('[data-loading-indicator]');
		if (!indicator || mapIndicators.has(root)) return;
		let dispose;
		let stopped = false;
		mapIndicators.set(root, () => {
			stopped = true;
			dispose?.();
			mapIndicators.delete(root);
		});
		prepareIndicator().then(module => {
			if (!stopped) dispose = module?.mountIndicator(indicator, loading);
		});
	}

	function mapFullscreen(viewport) {
		const button = viewport.querySelector('[data-map-fullscreen]');
		if (!button) return () => {};
		const events = new AbortController();
		const { signal } = events;
		const expanded = () => viewport.hasAttribute('data-map-expanded');
		const isFullscreen = () => document.fullscreenElement === viewport || expanded();
		const icon = button.querySelector('.material-symbols-outlined');
		const hint = viewport.querySelector('[data-map-fullscreen-hint]');
		let wasFullscreen = false;
		function sync() {
			const fullscreen = isFullscreen();
			if (fullscreen === wasFullscreen) return;
			wasFullscreen = fullscreen;
			button.setAttribute('aria-label', fullscreen ? button.dataset.exit : button.dataset.enter);
			if (icon) icon.textContent = fullscreen ? 'fullscreen_exit' : 'fullscreen';
			hint?.toggleAttribute('open', fullscreen);
		}
		function exitExpanded() {
			if (!expanded()) return;
			viewport.hidePopover?.();
			viewport.removeAttribute('popover');
			viewport.removeAttribute('data-map-expanded');
			sync();
		}
		button.addEventListener('click', async () => {
			if (expanded()) { exitExpanded(); return; }
			if (document.fullscreenElement === viewport) { await document.exitFullscreen(); return; }
			if (document.fullscreenEnabled && viewport.requestFullscreen) {
				try { await viewport.requestFullscreen(); return; } catch {}
			}
			viewport.setAttribute('data-map-expanded', '');
			if (viewport.showPopover) {
				viewport.setAttribute('popover', 'manual');
				viewport.showPopover();
			}
			sync();
		}, { signal });
		document.addEventListener('fullscreenchange', sync, { signal });
		document.addEventListener('keydown', event => {
			if (event.key === 'Escape' && expanded()) {
				event.preventDefault();
				event.stopPropagation();
				exitExpanded();
				button.focus({ preventScroll: true });
			}
		}, { signal, capture: true });
		button.hidden = false;
		return () => { events.abort(); exitExpanded(); hint?.removeAttribute('open'); };
	}

	function showMap(root, canvas) {
		const locations = readLocations(root);
		const options = root.querySelector('[data-map-views]');
		const status = root.querySelector('[data-map-status]');
		const locked = root.hasAttribute('data-map-lock');
		const cluster = !root.hasAttribute('data-map-no-clusters');
		let street = root.hasAttribute('data-map-street');
		const onStreetChange = enabled => { street = enabled; };
		let region = root.dataset.mapBounds ? JSON.parse(root.dataset.mapBounds) : null;
		if (!region && root.dataset.fitMarkers === 'true' && locations.length) {
			const fitted = L.latLngBounds(locations.map(item => item.point));
			region = [fitted.getSouthWest(), fitted.getNorthEast()].map(point => [point.lat, point.lng]);
		}
		const initialView = root.dataset.mapInitialView ? JSON.parse(root.dataset.mapInitialView) : null;
		let active;
		let revision = 0;
		const loading = root.querySelector('[data-map-loading]');
		prepareMapLoading(root);
		const stopFullscreen = mapFullscreen(canvas.parentElement);

		async function changeView(view) {
			const request = ++revision;
			if (loading) loading.hidden = false;
			canvas.setAttribute('aria-busy', 'true');
			if (!customElements.get('mdui-snackbar') && labels.mduiScript) {
				loadStyle('baiglass-map-mdui-css', labels.mduiStyle);
				mduiRequest ||= loadScript(document, labels.mduiScript).catch(() => { mduiRequest = null; });
			}
			const currentView = active?.getView() || initialView;
			let gl;
			if (view === '3d') {
				try { gl = await loadGlobe(); } catch {}
			}
			if (request !== revision) return;
			active?.remove();
			canvas.replaceChildren();
			let fallback = false;
			if (view === '3d') {
				try {
					active = globeView(gl, canvas, locations, region, locked, street, onStreetChange, currentView, cluster);
				} catch {
					canvas.replaceChildren();
					fallback = true;
				}
			}
			if (view !== '3d' || fallback) active = flatView(canvas, locations, region, locked, street, onStreetChange, currentView, cluster);
			root.dataset.activeMapView = fallback ? '2d' : view;
			if (options) {
				customElements.whenDefined(options.localName).then(() => {
					options.value = root.dataset.activeMapView;
					options.hidden = false;
				});
			}
			if (status) {
				status.hidden = !fallback;
				status.textContent = fallback ? labels.globeUnavailable : '';
			}
			active.ready.then(() => {
				if (request !== revision) return;
				if (loading) loading.hidden = true;
				canvas.removeAttribute('aria-busy');
			});
		}

		for (const location of locations) {
			location.button.addEventListener('click', () => {
				active?.locate(location);
				canvas.scrollIntoView({ block: 'nearest' });
			});
		}
		if (options) {
			options.addEventListener('change', () => {
				if (options.value !== root.dataset.activeMapView && (options.value === '2d' || options.value === '3d')) {
					changeView(options.value);
				}
			});
		}
		return {
			ready: changeView(root.hasAttribute('data-map-globe') ? '3d' : '2d'),
			getView: () => active?.getView(),
			remove() {
				revision++;
				mapIndicators.get(root)?.();
				stopFullscreen();
				active?.remove();
				active = null;
			},
		};
	}

	function getPlaces() {
		return placesRequest ||= fetch(labels.places).then(response => {
			if (!response.ok) throw new Error('Map places unavailable');
			return response.json();
		}).catch(error => {
			placesRequest = null;
			throw error;
		});
	}

	const useChinesePlaceNames = /^zh\b/i.test(labels.locale);
	function nearestPlace(places, point) {
		let nearest;
		let distance = 100000;
		for (const place of places) {
			const candidate = point.distanceTo(place.slice(0, 2));
			if (candidate < distance) {
				distance = candidate;
				nearest = place;
			}
		}
		return nearest;
	}

	function placeName(place) {
		return (useChinesePlaceNames && place[3]) || place[2];
	}

	function placeRegion(place) {
		return (useChinesePlaceNames && place[5]) || place[4] || placeName(place);
	}

	function addPicker(map, root) {
		const lat = root.querySelector('[data-map-lat]');
		const lng = root.querySelector('[data-map-lng]');
		const marker = L.marker([0, 0], { icon: markerIcon, title: labels.marker, draggable: true });
		const region = root.querySelector('[data-map-auto-region]');
		let suggestedRegion;
		let regionRequest = 0;
		async function fillRegion(point, selectedPlace) {
			if (!region || (region.value.trim() && region.value !== suggestedRegion)) return;
			const request = ++regionRequest;
			const original = region.value;
			try {
				const place = selectedPlace || (point && nearestPlace(await getPlaces(), point));
				if (regionRequest !== request || region.value !== original) return;
				suggestedRegion = place ? placeRegion(place) : '';
				region.value = suggestedRegion;
			} catch {}
		}
		region?.addEventListener('input', () => {
			regionRequest++;
			suggestedRegion = undefined;
		});
		function updateMarker() {
			if (!lat.value || !lng.value || !lat.validity.valid || !lng.validity.valid) {
				marker.remove();
				return;
			}
			marker.setLatLng([Number(lat.value), Number(lng.value)]).addTo(map);
		}
		function setCoordinates(point, selectedPlace) {
			lat.value = point.lat.toFixed(7);
			lng.value = L.Util.wrapNum(point.lng, [-180, 180], true).toFixed(7);
			updateMarker();
			fillRegion(point, selectedPlace);
		}

		updateMarker();
		if (map.hasLayer(marker)) map.setView(marker.getLatLng(), 6);
		map.on('click', event => setCoordinates(event.latlng));
		map.on('keypress', event => {
			if (event.originalEvent.key === 'Enter') setCoordinates(map.getCenter());
		});
		marker.on('dragend', () => setCoordinates(marker.getLatLng()));
		[lat, lng].forEach(input => input.addEventListener('change', () => {
			updateMarker();
			const point = map.hasLayer(marker) ? marker.getLatLng() : null;
			if (point) map.panTo(point, { animate: false });
			fillRegion(point);
		}));
		const search = root.querySelector('[data-map-place-search]');
		if (!search) return;

		const input = search.querySelector('[data-map-place-query]');
		const submit = search.querySelector('[data-map-place-submit]');
		const status = search.querySelector('[data-map-place-status]');
		const results = search.querySelector('[data-map-place-results]');
		const normalize = value => value.normalize('NFD').replace(/\p{Diacritic}/gu, '').toLowerCase();
		async function searchPlaces() {
			const query = normalize(input.value.trim());
			results.replaceChildren();
			results.hidden = true;
			status.textContent = '';
			if (!query) return;
			submit.disabled = true;
			try {
				const places = await getPlaces();
				if (query !== normalize(input.value.trim())) return;
				const matches = [[], [], []];
				for (const place of places) {
					const names = [normalize(place[2]), normalize(place[3])];
					const rank = names.includes(query) ? 0
						: names.some(name => name.startsWith(query)) ? 1
						: names.some(name => name.includes(query)) ? 2 : -1;
					if (rank >= 0 && matches[rank].length < 12) matches[rank].push(place);
				}
				for (const place of matches.flat().slice(0, 12)) {
					const item = document.createElement('li');
					const button = document.createElement('button');
					button.type = 'button';
					button.className = 'button-link';
					const name = placeName(place);
					const region = placeRegion(place);
					button.textContent = name === region ? name : name + ' · ' + region;
					button.addEventListener('click', () => {
						const point = L.latLng(place.slice(0, 2));
						setCoordinates(point, place);
						map.setView(point, Math.max(map.getZoom(), 9), { animate: false });
						results.hidden = true;
						input.value = name;
						input.focus();
					});
					item.append(button);
					results.append(item);
				}
				results.hidden = !results.childElementCount;
				if (results.hidden) status.textContent = labels.noPlaceResults;
			} catch {
				status.textContent = labels.placeSearchError;
			} finally {
				submit.disabled = false;
			}
		}
		submit.addEventListener('click', searchPlaces);
		input.addEventListener('keydown', event => {
			if (event.key !== 'Enter') return;
			event.preventDefault();
			if (!submit.disabled) searchPlaces();
		});
	}

	window.baiglassMapAreaPicker = (canvas, bounds, onChange) => {
		const map = newFlatMap(canvas);
		addBaseMap(map);
		let rectangle;
		if (bounds.length === 4) {
			const corners = [bounds.slice(0, 2), bounds.slice(2)];
			rectangle = L.rectangle(corners, { interactive: false }).addTo(map);
			fitFlatMap(map, corners, false);
		}
		let first;
		function choose(point) {
			if (!first) {
				first = point;
				rectangle?.remove();
				rectangle = L.rectangle([first, first], { interactive: false }).addTo(map);
				return;
			}
			const area = L.latLngBounds(first, point);
			first = null;
			if (area.getSouth() === area.getNorth() || area.getWest() === area.getEast()) return;
			rectangle.setBounds(area);
			onChange([area.getSouth(), area.getWest(), area.getNorth(), area.getEast()].map(value => Number(value.toFixed(6))));
		}
		map.on('click', event => choose(event.latlng.wrap()));
		const onKeyDown = event => {
			if (event.key === 'Enter' && event.target === canvas) choose(map.getCenter().wrap());
		};
		canvas.addEventListener('keydown', onKeyDown);
		return () => {
			canvas.removeEventListener('keydown', onKeyDown);
			map.remove();
		};
	};
	window.dispatchEvent(new Event('baiglass-map-ready'));

	function initializePostPicker(picker) {
		const input = picker.querySelector('[data-map-post-value]');
		const search = picker.querySelector('[data-map-post-search]');
		const results = picker.querySelector('[data-map-post-results]');
		const status = picker.querySelector('[data-map-post-status]');
		const find = picker.querySelector('[data-map-post-find]');

		async function loadResults() {
			find.disabled = true;
			results.replaceChildren();
			status.textContent = '';
			try {
				const url = new URL(labels.postSearch);
				url.searchParams.set('search', search.value);
				const response = await fetch(url);
				const payload = await response.json();
				if (!response.ok || !payload.success) throw new Error();
				for (const post of payload.data) {
					const item = document.createElement('li');
					const button = document.createElement('button');
					button.type = 'button';
					button.className = 'button-link';
					button.textContent = post.title + ' · ' + post.type;
					button.addEventListener('click', () => {
						input.value = post.id;
						status.textContent = button.textContent;
						results.replaceChildren();
						input.focus();
					});
					item.append(button);
					results.append(item);
				}
				if (!payload.data.length) status.textContent = labels.noPosts;
			} catch {
				status.textContent = labels.searchError;
			} finally {
				find.disabled = false;
			}
		}
		find.addEventListener('click', loadResults);
		search.addEventListener('keydown', event => {
			if (event.key !== 'Enter') return;
			event.preventDefault();
			if (!find.disabled) loadResults();
		});
		picker.querySelector('[data-map-post-clear]').addEventListener('click', () => {
			input.value = '';
			status.textContent = '';
			input.focus();
		});
	}

	function initializePicker(root) {
		const hex = root.querySelector('[data-map-marker-hex]');
		const color = root.querySelector('[data-map-marker-picker]');
		if (hex && color) {
			const syncColor = () => {
				const value = hex.value.trim();
				const expanded = /^#[0-9a-f]{3}$/i.test(value) ? value.replace(/[0-9a-f]/gi, digit => digit.repeat(2)) : value;
				color.value = /^#[0-9a-f]{6}$/i.test(expanded) ? expanded : '#146a64';
			};
			syncColor();
			color.hidden = false;
			hex.addEventListener('input', syncColor);
			color.addEventListener('input', () => { hex.value = color.value; });
		}
		const toggle = root.querySelector('[data-map-picker-toggle]');
		const canvas = root.querySelector('[data-map-canvas]');
		let map;
		const search = root.querySelector('[data-map-place-search]');
		toggle.addEventListener('click', () => {
			canvas.hidden = !canvas.hidden;
			if (search) search.hidden = canvas.hidden;
			toggle.setAttribute('aria-expanded', String(!canvas.hidden));
			if (!canvas.hidden && !map) {
				map = newFlatMap(canvas);
				addBaseMap(map);
				addPicker(map, root);
			} else if (!canvas.hidden) {
				map.invalidateSize({ pan: false });
			}
		});
		const placeName = root.querySelector('[data-map-place-name]');
		const suggest = root.querySelector('[data-map-suggest]');
		const status = root.querySelector('[data-map-suggest-status]');
		if (suggest && labels.places) {
			const lat = root.querySelector('[data-map-lat]');
			const lng = root.querySelector('[data-map-lng]');
			const getPoint = () => lat.value && lng.value && lat.validity.valid && lng.validity.valid
				? L.latLng(Number(lat.value), Number(lng.value)) : null;
			async function suggestPlace() {
				const point = getPoint();
				if (!point) return;
				const original = placeName.value;
				suggest.disabled = true;
				try {
					const nearest = nearestPlace(await getPlaces(), point);
					const current = getPoint();
					if (!current || !point.equals(current) || placeName.value !== original) return;
					if (nearest) {
						placeName.value = nearest[useChinesePlaceNames && nearest[3] ? 3 : 2];
						status.textContent = '';
					} else {
						status.textContent = labels.noPlace;
					}
				} catch {
					status.textContent = labels.noPlace;
				} finally {
					suggest.disabled = false;
				}
			}
			suggest.addEventListener('click', suggestPlace);
		}
		return () => map?.remove();
	}

	function initializeLocationRows(root) {
		const rows = root.querySelector('[data-map-location-rows]');
		const template = root.querySelector('[data-map-location-template]');
		let index = Number(root.dataset.nextIndex);
		const add = root.querySelector('[data-map-location-add]');
		function registerRow(row) {
			const removePicker = initializePicker(row.querySelector('[data-map-picker]'));
			row.querySelector('[data-map-location-remove]').addEventListener('click', () => {
				removePicker();
				row.remove();
				add.focus();
			});
		}
		rows.querySelectorAll('[data-map-location-row]').forEach(registerRow);
		add.addEventListener('click', () => {
			const row = template.content.firstElementChild.cloneNode(true);
			row.querySelectorAll('[name]').forEach(field => {
				field.name = field.name.replace('__index__', index);
			});
			index++;
			rows.append(row);
			registerRow(row);
			row.querySelector('[data-map-lat]').focus();
		});
	}

	function initializeMap(root) {
		const canvas = root.querySelector('[data-map-canvas]');
		canvas.hidden = false;
		return showMap(root, canvas);
	}
	window.baiglassMountMap = initializeMap;
	window.baiglassMapForDocument = ownerDocument => {
		if (ownerDocument === document) return Promise.resolve(initializeMap);
		if (!frameMaps.has(ownerDocument)) {
			// Both mapping libraries attach drag listeners to their own document.
			const frame = ownerDocument.defaultView;
			frame.BaiGlassMap = { ...labels, editorFrame: true };
			frameMaps.set(ownerDocument, (async () => {
				if (!frame.L) await loadScript(ownerDocument, labels.leafletScript);
				await loadScript(ownerDocument, labels.mapScript);
				return frame.baiglassMountMap;
			})().catch(error => {
				frameMaps.delete(ownerDocument);
				throw error;
			}));
		}
		return frameMaps.get(ownerDocument);
	};

	// Cancel a mouse drag if the release happened outside this browser window.
	let mouseDown = false;
	document.addEventListener('mousedown', event => {
		if (event.button === 0) mouseDown = true;
	}, true);
	function endMouseDrag() {
		if (!mouseDown) return;
		mouseDown = false;
		L.Draggable._dragging?.finishDrag?.(true);
	}
	document.addEventListener('mousemove', event => {
		if ((event.buttons & 1) === 0) endMouseDrag();
	}, true);
	document.addEventListener('mouseup', event => {
		if (event.button === 0) queueMicrotask(endMouseDrag);
	}, true);
	window.addEventListener('blur', endMouseDrag);

	const currentMapContent = new Map();
	function fetchMapContent(source, id) {
		const key = source + ':' + id;
		if (!currentMapContent.has(key)) {
			const controller = new AbortController();
			const timeout = setTimeout(() => controller.abort(), 4000);
			const request = fetch(labels.widgetEndpoint, {
				method: 'POST',
				cache: 'no-store',
				body: new URLSearchParams({ action: 'baiglass_map_widget', [source]: id }),
				signal: controller.signal,
			}).then(async response => {
				const payload = await response.json();
				if (!response.ok || !payload.success || !Array.isArray(payload.data)) throw new Error();
				return payload.data;
			}).finally(() => clearTimeout(timeout));
			currentMapContent.set(key, request);
		}
		return currentMapContent.get(key);
	}

	function parseMapContent(markup) {
		const template = document.createElement('template');
		template.innerHTML = markup;
		return template.content.querySelector('[data-bai-map]');
	}

	async function refreshPostMap(map) {
		if (labels.widgetEndpoint) {
			try {
				const markup = await fetchMapContent('post', map.dataset.baiglassMapPost);
				const current = parseMapContent(markup[Number(map.dataset.baiglassMapIndex)] || '');
				mapIndicators.get(map)?.();
				if (!current) {
					map.remove();
					return;
				}
				map.replaceWith(current);
				map = current;
			} catch {}
		}
		initializeMap(map);
	}

	async function refreshMapWidget(widget) {
		const oldMaps = Array.from(widget.querySelectorAll('[data-bai-map]'));
		let maps = oldMaps;
		if (labels.widgetEndpoint) {
			try {
				const markup = await fetchMapContent('widget', widget.dataset.baiglassMapWidget);
				maps = markup.map(parseMapContent).filter(Boolean);
				oldMaps.forEach((old, index) => {
					mapIndicators.get(old)?.();
					if (maps[index]) old.replaceWith(maps[index]);
					else old.remove();
				});
				if (maps.length > oldMaps.length) widget.append(...maps.slice(oldMaps.length));
			} catch {}
		}
		maps.forEach(initializeMap);
	}

	function initialize() {
		document.querySelectorAll('[data-bai-map]').forEach(prepareMapLoading);
		document.querySelectorAll('[data-map-locations]').forEach(initializeLocationRows);
		if (labels.postSearch) document.querySelectorAll('[data-map-post-picker]').forEach(initializePostPicker);
		document.querySelectorAll('[data-map-select-all]').forEach(toggle => {
			const checkboxes = toggle.closest('table').querySelectorAll('tbody input[type="checkbox"]');
			toggle.addEventListener('change', () => {
				checkboxes.forEach(input => { input.checked = toggle.checked; });
			});
		});
		document.querySelectorAll('[data-map-picker]:not([data-map-location-row] [data-map-picker])').forEach(initializePicker);
		document.querySelectorAll('[data-bai-map]:not([data-baiglass-map-widget] [data-bai-map])').forEach(map => {
			if (map.dataset.baiglassMapPost) refreshPostMap(map);
			else initializeMap(map);
		});
		document.querySelectorAll('[data-baiglass-map-widget]').forEach(refreshMapWidget);
	}

	if (!labels.editorFrame) {
		if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', initialize, { once: true });
		else initialize();
	}
})();
