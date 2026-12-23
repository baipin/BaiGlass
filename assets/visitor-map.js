(() => {
	'use strict';
	const mapSlots = [...document.querySelectorAll('.visitor-map-slot[data-visitor-map]')];
	function loadVisibleVisitorMap() {
		if (document.getElementById('mapmyvisitors')) return;
		for (const slot of mapSlots) {
			if (!slot.getBoundingClientRect().width) continue;
			let source;
			try { source = new URL(slot.dataset.visitorMap); } catch { continue; }
			if (source.origin !== 'https://mapmyvisitors.com' || source.pathname !== '/map.js'
				|| source.username || source.password || source.hash) continue;
			const script = document.createElement('script');
			script.id = 'mapmyvisitors';
			script.src = 'https://mapmyvisitors.com/map.js' + source.search;
			script.addEventListener('error', () => script.remove(), { once: true });
			slot.append(script);
			return;
		}
	}
	if (mapSlots.length) {
		loadVisibleVisitorMap();
		if (window.ResizeObserver) {
			const observer = new ResizeObserver(loadVisibleVisitorMap);
			mapSlots.forEach(slot => observer.observe(slot));
		}
	}
	document.querySelectorAll('#tools, #home-widgets').forEach(drawer => {
		const refreshMap = () => {
			if (!drawer.open) return;
			loadVisibleVisitorMap();
			if (!drawer.querySelector('script#mapmyvisitors, #mapmyvisitors-widget')) return;
			window.dispatchEvent(new Event('resize'));
			drawer.dispatchEvent(new Event('scroll', { bubbles: true }));
		};
		drawer.addEventListener('toggle', () => requestAnimationFrame(refreshMap));
		drawer.addEventListener('animationend', refreshMap);
		drawer.addEventListener('scroll', () => {
			if (drawer.open && drawer.querySelector('#mapmyvisitors-widget')) {
				window.dispatchEvent(new Event('scroll'));
			}
		}, { passive: true });
	});
})();
