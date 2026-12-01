(({ site, consentRequired, themeColors }) => {
	const root = document.documentElement;
	if (document.readyState !== 'complete') {
		root.classList.add('bai-page-loading');
		window.addEventListener('load', () => root.classList.remove('bai-page-loading'), { once: true });
		window.addEventListener('pageshow', () => root.classList.remove('bai-page-loading'), { once: true });
	}
	const fallback = root.dataset.mode;
	let mode = fallback;
	try {
		if (fallback !== 'always-dark' && (!consentRequired || localStorage.getItem('baiglass:' + site + 'consent') === 'yes')) {
			mode = localStorage.getItem('baiglass-appearance:' + site) || fallback;
		}
	} catch {}
	root.dataset.appearance = mode === 'always-dark' || mode === 'dark' || (mode === 'auto' && matchMedia('(prefers-color-scheme: dark)').matches) ? 'dark' : 'light';
	const themeColor = document.getElementById('baiglass-theme-color');
	if (themeColor) {
		const sync = () => { themeColor.content = themeColors[root.dataset.appearance]; };
		sync();
		new MutationObserver(sync).observe(root, { attributes: true, attributeFilter: ['data-appearance'] });
	}
})
