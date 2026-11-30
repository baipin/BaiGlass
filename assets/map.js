(() => {
	'use strict';
	const labels = window.BaiGlassMap;
	let landRequest;
	let placesRequest;
	let globeRequest;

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

	function addBaseMap(map, initialStreet = false) {
		getLand().then(land => {
			L.geoJSON(land, { interactive: false, className: 'bai-map-land' }).addTo(map);
			map.attributionControl.addAttribution('Natural Earth');
		}).catch(() => {});

		const street = L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
			maxNativeZoom: 19,
			attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors',
		});
		const switcher = L.control({ position: 'topright' });
		switcher.onAdd = () => {
			const button = L.DomUtil.create('button', 'bai-map-source leaflet-bar');
			button.type = 'button';
			button.textContent = initialStreet ? labels.offlineMap : labels.streetMap;
			button.setAttribute('aria-pressed', String(initialStreet));
			L.DomEvent.disableClickPropagation(button);
			button.addEventListener('click', () => {
				const enabled = !map.hasLayer(street);
				if (enabled) street.addTo(map);
				else street.remove();
				button.textContent = enabled ? labels.offlineMap : labels.streetMap;
				button.setAttribute('aria-pressed', String(enabled));
			});
			return button;
		};
		switcher.addTo(map);
		if (initialStreet) street.addTo(map);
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

	function newFlatMap(canvas) {
		const map = L.map(canvas, {
			scrollWheelZoom: false, zoomControl: false, minZoom: 1, maxZoom: 19,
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

	function flatView(canvas, locations, bounds, lock, street) {
		const map = newFlatMap(canvas);
		addBaseMap(map, street);
		const markers = new Map();
		for (const { row, button, point } of locations) {
			const marker = L.marker(point, { icon: markerIcon, title: button.textContent, alt: button.textContent }).addTo(map);
			marker.bindPopup(locationPopup(row));
			markers.set(row, marker);
		}
		fitFlatMap(map, bounds, lock);
		return {
			remove: () => map.remove(),
			locate(location) {
				map.setView(location.point, Math.max(map.getZoom(), 6), { animate: false });
				markers.get(location.row).openPopup();
			},
		};
	}

	function loadGlobe() {
		return globeRequest ||= new Promise((resolve, reject) => {
			const script = document.createElement('script');
			script.src = labels.globeScript;
			script.onload = () => window.maplibregl ? resolve(window.maplibregl) : reject();
			script.onerror = reject;
			document.head.append(script);
		});
	}

	function globeView(gl, canvas, locations, bounds, lock, street) {
		const toLngLat = ([lat, lng]) => [lng, lat];
		const extent = bounds?.map(toLngLat);
		const sources = { land: { type: 'geojson', data: labels.land } };
		const layers = [
			{ id: 'water', type: 'background', paint: { 'background-color': '#cedeec' } },
			{ id: 'land', source: 'land', type: 'fill', paint: { 'fill-color': '#a9c3a9' } },
		];
		if (street) {
			sources.streets = {
				type: 'raster', tiles: ['https://tile.openstreetmap.org/{z}/{x}/{y}.png'],
				tileSize: 256, maxzoom: 19,
				attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors',
			};
			layers.push({ id: 'streets', type: 'raster', source: 'streets' });
		}
		const map = new gl.Map({
			container: canvas, center: extent ? extent[0] : [0, 20], zoom: 1, scrollZoom: false,
			maxBounds: lock ? extent : undefined, pitch: extent ? 32 : 0,
			maxPitch: lock ? 35 : 70,
			style: { version: 8, projection: { type: lock ? 'mercator' : 'globe' }, sources, layers },
		});
		map.addControl(new gl.NavigationControl(), 'top-left');
		map.addControl(new gl.AttributionControl({ customAttribution: 'Natural Earth', compact: true }));
		if (extent) map.fitBounds(extent, { padding: lock ? 0 : 24, duration: 0, maxZoom: lock ? 19 : 9 });
		const markers = new Map();
		for (const { row, button, point } of locations) {
			const element = document.createElement('button');
			element.type = 'button';
			element.className = 'bai-map-marker';
			element.setAttribute('aria-label', button.textContent);
			const popup = new gl.Popup({ offset: 15 }).setDOMContent(locationPopup(row));
			const marker = new gl.Marker({ element }).setLngLat(toLngLat(point)).setPopup(popup).addTo(map);
			markers.set(row, marker);
		}
		return {
			remove: () => map.remove(),
			locate(location) {
				map.jumpTo({ center: toLngLat(location.point), zoom: Math.max(map.getZoom(), 4) });
				const marker = markers.get(location.row);
				if (!marker.getPopup().isOpen()) marker.togglePopup();
			},
		};
	}

	function showMap(root, canvas) {
		const locations = readLocations(root);
		const options = root.querySelector('[data-map-views]');
		const status = root.querySelector('[data-map-status]');
		const locked = root.hasAttribute('data-map-lock');
		const street = root.hasAttribute('data-map-street');
		let region = root.dataset.mapBounds ? JSON.parse(root.dataset.mapBounds) : null;
		if (!region && root.dataset.fitMarkers === 'true' && locations.length) {
			const fitted = L.latLngBounds(locations.map(item => item.point));
			region = [fitted.getSouthWest(), fitted.getNorthEast()].map(point => [point.lat, point.lng]);
		}
		let active;
		let revision = 0;

		async function changeView(view) {
			const request = ++revision;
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
					active = globeView(gl, canvas, locations, region, locked, street);
				} catch {
					canvas.replaceChildren();
					fallback = true;
				}
			}
			if (view !== '3d' || fallback) active = flatView(canvas, locations, region, locked, street);
			root.dataset.activeMapView = fallback ? '2d' : view;
			if (options) {
				customElements.whenDefined('mdui-segmented-button-group').then(() => {
					options.value = root.dataset.activeMapView;
				});
			}
			if (status) {
				status.hidden = !fallback;
				status.textContent = fallback ? labels.globeUnavailable : '';
			}
		}

		for (const location of locations) {
			location.button.addEventListener('click', () => {
				active?.locate(location);
				canvas.scrollIntoView({ block: 'nearest' });
			});
		}
		const list = root.querySelector('[data-map-hide-list]');
		if (list) list.hidden = true;
		if (options) {
			options.hidden = false;
			options.addEventListener('change', () => {
				if (options.value !== root.dataset.activeMapView && (options.value === '2d' || options.value === '3d')) {
					changeView(options.value);
				}
			});
		}
		changeView(root.hasAttribute('data-map-globe') ? '3d' : '2d');
	}

	function addPicker(map, root) {
		const lat = root.querySelector('[data-map-lat]');
		const lng = root.querySelector('[data-map-lng]');
		const placeName = root.querySelector('[data-map-place-name]');
		const suggest = root.querySelector('[data-map-suggest]');
		const status = root.querySelector('[data-map-suggest-status]');
		const marker = L.marker([0, 0], { icon: markerIcon, title: labels.marker, draggable: true });
		function updateMarker() {
			if (!lat.value || !lng.value || !lat.validity.valid || !lng.validity.valid) {
				marker.remove();
				return;
			}
			marker.setLatLng([Number(lat.value), Number(lng.value)]).addTo(map);
		}
		function setCoordinates(point) {
			lat.value = point.lat.toFixed(7);
			lng.value = L.Util.wrapNum(point.lng, [-180, 180], true).toFixed(7);
			updateMarker();
		}
		async function suggestPlace() {
			if (!placeName || !labels.places || !map.hasLayer(marker)) return;
			const point = marker.getLatLng();
			const original = placeName.value;
			suggest.disabled = true;
			try {
				placesRequest ||= fetch(labels.places).then(response => {
					if (!response.ok) throw Error();
					return response.json();
				}).catch(error => {
					placesRequest = null;
					throw error;
				});
				const places = await placesRequest;
				let nearest;
				let distance = 100000;
				for (const [latitude, longitude, name, chinese] of places) {
					const candidate = point.distanceTo([latitude, longitude]);
					if (candidate < distance) {
						nearest = /^zh\b/i.test(labels.locale) && chinese ? chinese : name;
						distance = candidate;
					}
				}
				if (!map.hasLayer(marker) || !point.equals(marker.getLatLng()) || placeName.value !== original) return;
				if (nearest) {
					placeName.value = nearest;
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
		suggest?.addEventListener('click', suggestPlace);
		updateMarker();
		if (map.hasLayer(marker)) map.setView(marker.getLatLng(), 6);
		map.on('click', event => setCoordinates(event.latlng));
		map.on('keypress', event => {
			if (event.originalEvent.key === 'Enter') setCoordinates(map.getCenter());
		});
		marker.on('dragend', () => setCoordinates(marker.getLatLng()));
		[lat, lng].forEach(input => input.addEventListener('change', () => {
			updateMarker();
			if (map.hasLayer(marker)) map.panTo(marker.getLatLng(), { animate: false });
		}));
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
		canvas.addEventListener('keydown', event => {
			if (event.key === 'Enter' && event.target === canvas) choose(map.getCenter().wrap());
		});
		return () => map.remove();
	};
	window.dispatchEvent(new Event('baiglass-map-ready'));

	function initialize() {
		document.querySelectorAll('[data-bai-map], [data-map-picker]').forEach(root => {
			const canvas = root.querySelector('[data-map-canvas]');
			canvas.hidden = false;
			if (root.hasAttribute('data-map-picker')) {
				const map = newFlatMap(canvas);
				addBaseMap(map);
				addPicker(map, root);
			} else {
				showMap(root, canvas);
			}
		});
	}

	if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', initialize, { once: true });
	else initialize();
})();
