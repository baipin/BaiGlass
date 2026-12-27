(({ site, consentRequired, themeColors, primaryBarMode, deepPrimaryScale }) => {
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
		function applyPrimaryBarColor(mode, channels) {
			const color = '#' + channels.map(channel => channel.toString(16).padStart(2, '0')).join('');
			const linear = channels.map(channel => {
				const value = channel / 255;
				return value <= 0.04045 ? value / 12.92 : ((value + 0.055) / 1.055) ** 2.4;
			});
			const luminance = linear[0] * 0.2126 + linear[1] * 0.7152 + linear[2] * 0.0722;
			themeColors[mode] = color;
			root.style.setProperty('--bar-' + mode + '-color', color);
			root.style.setProperty('--bar-' + mode + '-ink', luminance > 0.179 ? '#000' : '#fff');
			root.style.setProperty('--bar-' + mode + '-opacity', luminance >= 0.12 && luminance <= 0.25 ? '100%' : '92%');
		}
		const sync = () => {
			if (primaryBarMode && ['primary', 'full'].includes(root.dataset.photoPalette)) {
				const seed = root.style.getPropertyValue('--seed');
				if (/^#[a-f0-9]{6}$/i.test(seed)) {
					const channels = seed.slice(1).match(/../g).map(channel => parseInt(channel, 16));
					applyPrimaryBarColor('light', channels);
					if (primaryBarMode === 'primary_dark') {
						applyPrimaryBarColor('dark', channels.map(channel => Math.round(channel * deepPrimaryScale)));
					}
				}
			}
			themeColor.content = themeColors[root.dataset.appearance];
		};
		sync();
		new MutationObserver(sync).observe(root, { attributeFilter: ['data-appearance', 'data-photo-palette'] });
	}
})
