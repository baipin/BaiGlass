(() => {
	'use strict';
	const labels = window.BaiGlassMap;
	let landRequest;

	const markerIcon = L.divIcon({
		className: 'bai-map-marker',
		iconSize: [22, 22],
		iconAnchor: [11, 11],
		popupAnchor: [0, -12],
	});

	function addBaseMap(map, canvas) {
		landRequest ||= fetch(labels.land).then(response => {
			if (!response.ok) throw new Error('Map data unavailable');
			return response.json();
		});
		landRequest.then(land => {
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
			button.textContent = labels.streetMap;
			button.setAttribute('aria-pressed', 'false');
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
		new ResizeObserver(() => map.invalidateSize({ pan: false })).observe(canvas);
	}

	function addLocations(map, root) {
		const coordinates = [];
		for (const row of root.querySelectorAll('[data-map-location]')) {
			const point = [Number(row.dataset.lat), Number(row.dataset.lng)];
			const title = row.querySelector('[data-map-name]');
			const marker = L.marker(point, { icon: markerIcon, title: title.textContent, alt: title.textContent }).addTo(map);
			const popup = document.createElement('div');
			popup.append(title.cloneNode(true));
			row.querySelectorAll('a').forEach(link => popup.append(link.cloneNode(true)));
			marker.bindPopup(popup);
			coordinates.push(point);

			const button = document.createElement('button');
			button.type = 'button';
			button.className = 'bai-map-locate';
			button.textContent = title.textContent;
			title.replaceChildren(button);
			button.addEventListener('click', () => {
				map.setView(point, Math.max(map.getZoom(), 6), { animate: false });
				marker.openPopup();
				map.getContainer().scrollIntoView({ block: 'nearest' });
			});
		}
		if (root.dataset.fitMarkers === 'true' && coordinates.length) {
			map.fitBounds(coordinates, { padding: [24, 24], maxZoom: 8, animate: false });
		}
	}

	function addPicker(map, root) {
		const lat = root.querySelector('[data-map-lat]');
		const lng = root.querySelector('[data-map-lng]');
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

	function initialize() {
		document.querySelectorAll('[data-bai-map], [data-map-picker]').forEach(root => {
			const canvas = root.querySelector('[data-map-canvas]');
			canvas.hidden = false;
			const map = L.map(canvas, {
				scrollWheelZoom: false,
				zoomControl: false,
				minZoom: 1,
				maxZoom: 19,
				maxBounds: [[-90, -180], [90, 180]],
			}).setView([20, 0], 1);
			L.control.zoom({ zoomInTitle: labels.zoomIn, zoomOutTitle: labels.zoomOut }).addTo(map);
			addBaseMap(map, canvas);
			if (root.hasAttribute('data-map-picker')) addPicker(map, root);
			else addLocations(map, root);
		});
	}

	if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', initialize, { once: true });
	else initialize();
})();
