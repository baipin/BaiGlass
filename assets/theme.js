function baiglassInitialize() {
	'use strict';

	const options = window.BaiGlass;
	const { closeDialog, toast, updateSplitSearchTrigger, motionTiming, switchIcon } = window.BaiGlassShell;
	const root = document.documentElement;
	const appearanceKey = 'baiglass-appearance:' + options.storageKey.slice('baiglass:'.length);
	const consentKey = options.storageKey + 'consent';
	const readingKey = options.storageKey + 'reading';
	const paletteKey = options.storageKey + 'photo-palette';
	const prefersDark = matchMedia('(prefers-color-scheme: dark)');

	const read = key => {
		try { return localStorage.getItem(key); } catch { return null; }
	};
	const save = (key, value) => {
		try { localStorage.setItem(key, value); } catch {}
	};
	const remove = key => {
		try { localStorage.removeItem(key); } catch {}
	};
	const canStore = () => !options.cookie || read(consentKey) === 'yes';
	let appearance = root.dataset.mode === 'always-dark' ? 'always-dark' : (canStore() && read(appearanceKey)) || root.dataset.mode;

	const reducedMotion = matchMedia('(prefers-reduced-motion: reduce)');

	function applyAppearance() {
		const dark = appearance === 'always-dark' || appearance === 'dark' || (appearance === 'auto' && prefersDark.matches);
		root.dataset.appearance = dark ? 'dark' : 'light';
		root.classList.toggle('mdui-theme-dark', dark);
		root.classList.toggle('mdui-theme-light', !dark);
		const button = document.querySelector('[data-appearance-toggle]');
		if (button) {
			button.setAttribute('aria-pressed', String(dark));
			switchIcon(button.querySelector('.material-icons'), dark ? 'light_mode' : 'dark_mode',
				root.classList.contains('has-motion'));
		}
	}
	applyAppearance();
	const palette = getComputedStyle(root);
	const seed = palette.getPropertyValue('--seed').trim();
	const accent = palette.getPropertyValue('--accent-seed').trim();
	const material = window.mdui;
	function applyPalette(photoSeed) {
		const dynamicPrimary = !!photoSeed && options.dynamicPrimary;
		const dynamicAccent = !!photoSeed && options.dynamicAccent;
		const bothDynamic = dynamicPrimary && dynamicAccent;
		material.setColorScheme(dynamicPrimary ? photoSeed : seed, {
			customColors: bothDynamic ? [] : [{ name: 'secondary', value: dynamicAccent ? photoSeed : accent }],
		});
		if (dynamicPrimary) root.style.setProperty('--seed', photoSeed);
		if (dynamicPrimary || dynamicAccent) {
			root.dataset.photoPalette = bothDynamic ? 'full' : dynamicPrimary ? 'primary' : 'accent';
		}
	}

	if (seed && accent && material?.setColorScheme) {
		const [cachedUrl, cachedSeed, expires] = (canStore() && read(paletteKey) || '').split('\n');
		const cached = options.dynamicPhoto && cachedUrl === options.dynamicPhoto
			&& /^#[a-f0-9]{6}$/i.test(cachedSeed) && Number(expires) > Date.now();
		applyPalette(cached ? cachedSeed : '');
		if (options.dynamicPhoto && !cached && material.getColorFromImage) {
			const update = async () => {
				const { samplePhoto } = await import(options.photoPaletteScript);
				const photoSeed = await samplePhoto(options.dynamicPhoto, material, document.querySelector('.home-backdrop > img'));
				if (!/^#[a-f0-9]{6}$/i.test(photoSeed)) return;
				applyPalette(photoSeed);
				if (canStore()) save(paletteKey, [options.dynamicPhoto, photoSeed, Date.now() + 86400000].join('\n'));
			};
			const loadPalette = () => update().catch(() => {});
			if (window.requestIdleCallback) window.requestIdleCallback(loadPalette, { timeout: 1500 });
			else window.setTimeout(loadPalette);
		}
	}
	prefersDark.addEventListener('change', applyAppearance);
	root.classList.add('has-motion');
	const indicators = document.querySelectorAll('.feed-load canvas[data-loading-indicator]');
	if (indicators.length) {
		import('./material3/loading-indicator/controller.js').then(({ mountIndicator }) => {
			indicators.forEach(canvas => mountIndicator(canvas));
		}).catch(() => {});
	}
	document.addEventListener('pointerdown', () => root.classList.add('pointer-focus'), { capture: true, passive: true });
	document.addEventListener('keydown', event => {
		if (event.key === 'Tab' || event.key.startsWith('Arrow')) root.classList.remove('pointer-focus');
	}, true);

	const motionTargets = 'a[href]:not(.skip-link, .comment-author-name a), .icon-button, .button, .chip';

	const pendingImages = new Map();
	const visibleImages = new Set();
	let imageFrame = 0;

	function positionImageIndicators() {
		imageFrame = 0;
		for (const image of visibleImages) {
			const indicator = pendingImages.get(image);
			const bounds = image.getBoundingClientRect();
			const container = bounds.width ? bounds : image.parentElement.getBoundingClientRect();
			indicator.style.left = container.left + container.width / 2 + 'px';
			indicator.style.top = bounds.top + Math.max(bounds.height, 32) / 2 + 'px';
		}
	}
	function scheduleImageIndicators() {
		if (visibleImages.size && !imageFrame) imageFrame = requestAnimationFrame(positionImageIndicators);
	}
	const imageSizes = new ResizeObserver(scheduleImageIndicators);
	const imageVisibility = new IntersectionObserver(entries => {
		for (const { target, isIntersecting } of entries) {
			const indicator = pendingImages.get(target);
			if (!indicator) continue;
			if (isIntersecting && !target.complete) {
				visibleImages.add(target);
				imageSizes.observe(target);
				document.body.append(indicator);
			} else {
				visibleImages.delete(target);
				imageSizes.unobserve(target);
				indicator.remove();
			}
		}
		positionImageIndicators();
	});

	function stopImageIndicator(image) {
		const indicator = pendingImages.get(image);
		if (!indicator) return;
		imageVisibility.unobserve(image);
		imageSizes.unobserve(image);
		visibleImages.delete(image);
		pendingImages.delete(image);
		indicator.remove();
	}

	function fadeImage(image) {
		if (!image.naturalWidth || reducedMotion.matches) return;
		const opacity = Number(getComputedStyle(image).opacity);
		image.animate([{ opacity: opacity * .15 }, { opacity }], { ...motionTiming('medium1', 'standard-decelerate') });
	}

	function showImageIndicator(image) {
		if (pendingImages.has(image) || image.complete || !image.closest('.prose') || image.matches('.emoji, .wp-smiley')) return;
		const indicator = document.createElement('mdui-circular-progress');
		indicator.className = 'image-loading-indicator';
		indicator.setAttribute('aria-hidden', 'true');
		pendingImages.set(image, indicator);
		imageVisibility.observe(image);
	}

	document.addEventListener('load', event => {
		if (!(event.target instanceof HTMLImageElement)) return;
		stopImageIndicator(event.target);
		fadeImage(event.target);
		scheduleImageIndicators();
	}, true);
	document.addEventListener('error', event => {
		if (event.target instanceof HTMLImageElement) stopImageIndicator(event.target);
	}, true);
	document.addEventListener('scroll', scheduleImageIndicators, { capture: true, passive: true });
	window.addEventListener('resize', scheduleImageIndicators);
	imageSizes.observe(document.body);

	function registerImage(image) {
		if (image.complete) fadeImage(image);
		else showImageIndicator(image);
	}
	document.querySelectorAll('img').forEach(registerImage);
	new MutationObserver(records => {
		for (const record of records) {
			if (record.type === 'attributes') {
				if (record.target instanceof HTMLImageElement) showImageIndicator(record.target);
				continue;
			}
			for (const node of record.removedNodes) {
				if (!(node instanceof Element) || node.isConnected) continue;
				if (node instanceof HTMLImageElement) stopImageIndicator(node);
				else node.querySelectorAll('img').forEach(stopImageIndicator);
			}
			for (const node of record.addedNodes) {
				if (!(node instanceof Element) || !node.isConnected) continue;
				if (node instanceof HTMLImageElement) registerImage(node);
				else node.querySelectorAll('img').forEach(registerImage);
				styleTextLinks(node);
			}
		}
	}).observe(document.body, { childList: true, subtree: true, attributes: true, attributeFilter: ['src', 'srcset'] });

	const textLinkExclusions = '.button, .icon-button, .chip, .shortcode-card, .stretched-link, .card-category, .tag-cloud-link, .comment-reply-link, .skip-link, :has(img, svg, picture, .material-icons, .social-brand, .mdx-sn-icon)';
	const linkControls = '#wpadminbar, .wp-block-button, .site-brand, .main-menu, .post-tags, .outline, .pagination, .nav-links, .search-suggestions, .related-list, .link-grid, .share-options, .bai-map-canvas';
	function styleTextLinks(container) {
		const links = container.matches?.('a[href]') ? [container] : container.querySelectorAll('a[href]');
		links.forEach(link => {
			if (!link.matches(textLinkExclusions) && !link.closest(linkControls)) link.classList.add('prose-text-link');
		});
	}
	styleTextLinks(document);
	function ripple(event) {
		if (reducedMotion.matches || !customElements.get('mdui-ripple') || event.target.closest('#wpadminbar')) return;
		const control = event.target.closest(motionTargets);
		if (!control || control.disabled || control.matches('.prose-text-link') || control.localName.startsWith('mdui-')) return;
		const surface = (control.matches('.stretched-link') && control.closest('.card-inner')) || control;
		let effect = surface.querySelector(':scope > mdui-ripple');
		if (!effect) {
			if (getComputedStyle(surface).position === 'static') surface.classList.add('bai-ripple-position');
			effect = document.createElement('mdui-ripple');
			effect.className = 'bai-ripple';
			effect.setAttribute('aria-hidden', 'true');
			surface.append(effect);
		}
		// A newly inserted component needs its first Lit render before it can animate.
		const ready = effect.updateComplete;
		ready.then(() => effect.startPress(event.type === 'pointerdown' ? event : undefined));
		if (event.type !== 'pointerdown') {
			ready.then(() => effect.endPress());
			return;
		}
		const listeners = new AbortController();
		const release = releaseEvent => {
			if (releaseEvent.type !== 'blur' && releaseEvent.pointerId !== event.pointerId) return;
			listeners.abort();
			ready.then(() => effect.endPress());
		};
		for (const type of ['pointerup', 'pointercancel', 'blur']) {
			window.addEventListener(type, release, { capture: true, signal: listeners.signal });
		}
	}

	const banner = document.querySelector('[data-cookie]');
	if (banner && !read(consentKey) && window.baiglassDisplayCookie !== false) banner.hidden = false;

	document.addEventListener('pointerdown', event => {
		if (event.isPrimary && event.button === 0) ripple(event);
	});
	document.addEventListener('click', event => {
		if (event.detail === 0) ripple(event);
		const mode = event.target.closest('[data-appearance-toggle]');
		if (mode && root.dataset.mode !== 'always-dark') {
			appearance = root.dataset.appearance === 'dark' ? 'light' : 'dark';
			if (canStore()) save(appearanceKey, appearance);
			applyAppearance();
		}
		const dismiss = event.target.closest('[data-dismiss]');
		if (dismiss) document.querySelector(dismiss.dataset.dismiss).hidden = true;
		if (event.target.closest('[data-consent]')) {
			save(consentKey, 'yes');
			save(appearanceKey, appearance);
			banner.hidden = true;
		}
		if (event.target.closest('[data-decline]')) {
			save(consentKey, 'no');
			remove(appearanceKey);
			remove(readingKey);
			remove(paletteKey);
			remove(options.storageKey + 'home-sidebar');
			banner.hidden = true;
		}
	});

	const sidebar = document.querySelector('[data-home-sidebar]');
	const sidebarSlot = document.querySelector('[data-home-sidebar-slot]');
	const homeWidgets = document.getElementById('home-widgets');
	if (sidebar && homeWidgets?.showModal) {
		const narrow = matchMedia('(max-width: 782px)');
		const homeFab = document.querySelector('.home-sidebar-fab');
		const sidebarToggle = sidebarSlot.querySelector('[data-sidebar-toggle]');
		const sidebarAnchor = sidebarSlot.querySelector('[data-sidebar-anchor]');
		const topBar = document.querySelector('.site-bar');
		const dock = topBar.querySelector('[data-sidebar-dock]');
		let dockingFrame;
		let dockAnimation;
		function updateSidebarDock(animate = true) {
			const destination = !narrow.matches && sidebarAnchor.getBoundingClientRect().bottom <= topBar.getBoundingClientRect().bottom
				? dock : sidebarAnchor;
			if (sidebarToggle.parentElement === destination) return;
			const previous = sidebarToggle.getBoundingClientRect();
			const focused = document.activeElement === sidebarToggle;
			dockAnimation?.cancel();
			destination.append(sidebarToggle);
			if (focused) sidebarToggle.focus({ preventScroll: true });
			if (!animate || narrow.matches || reducedMotion.matches || !previous.width) return;
			const current = sidebarToggle.getBoundingClientRect();
			dockAnimation = sidebarToggle.animate?.([
				{ transform: 'translate(' + (previous.left - current.left) + 'px,' + (previous.top - current.top) + 'px)', opacity: .55 },
				{ transform: 'translate(0,0)', opacity: 1 },
			], { ...motionTiming('medium1', 'standard') });
		}
		function scheduleSidebarDock() {
			if (dockingFrame) return;
			dockingFrame = requestAnimationFrame(() => {
				dockingFrame = 0;
				updateSidebarDock();
			});
		}
		const sidebarKey = options.storageKey + 'home-sidebar';
		const savedState = canStore() ? read(sidebarKey) : null;
		let collapsed = savedState === null ? sidebarSlot.dataset.defaultCollapsed === 'true' : savedState === 'closed';

		let sidebarAnimation;
		function applySidebar(animate = false) {
			const opacity = sidebar.hidden ? 0 : Number(getComputedStyle(sidebar).opacity);
			sidebarAnimation?.cancel();
			sidebarToggle.setAttribute('aria-expanded', String(!collapsed));
			sidebarSlot.classList.toggle('sidebar-collapsed', collapsed);
			const closed = !narrow.matches && collapsed;
			sidebar.inert = closed;
			if (!animate || narrow.matches || reducedMotion.matches || !sidebar.animate) {
				sidebar.hidden = closed;
				return;
			}
			sidebar.hidden = false;
			sidebarAnimation = sidebar.animate([
				{ opacity },
				{ opacity: closed ? 0 : 1 },
			], { ...motionTiming('medium1', 'standard'), fill: 'forwards' });
			const animation = sidebarAnimation;
			animation.finished.then(() => {
				sidebar.hidden = closed;
				animation.cancel();
			}, () => {});
		}

		sidebarToggle.addEventListener('click', () => {
			collapsed = !collapsed;
			if (canStore()) save(sidebarKey, collapsed ? 'closed' : 'open');
			applySidebar(true);
		});

		function moveSidebar() {
			if (narrow.matches) {
				homeWidgets.append(sidebar);
				homeFab.hidden = false;
			} else {
				if (homeWidgets.open) homeWidgets.close();
				sidebarSlot.append(sidebar);
				homeFab.hidden = true;
			}
			sidebarToggle.hidden = narrow.matches;
			applySidebar();
			updateSidebarDock(false);
			root.classList.add('has-home-drawer');
		}
		moveSidebar();
		narrow.addEventListener('change', moveSidebar);
		window.addEventListener('scroll', scheduleSidebarDock, { passive: true });
		window.addEventListener('resize', scheduleSidebarDock);
		if (window.ResizeObserver) {
			const dockObserver = new ResizeObserver(scheduleSidebarDock);
			dockObserver.observe(topBar);
			dockObserver.observe(sidebarSlot);
		}
	}

	const tools = document.getElementById('tools');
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
	if (tools?.showModal) {
		let origin;
		document.addEventListener('touchstart', event => {
			const touch = event.changedTouches[0];
			origin = touch.clientX > window.innerWidth - 22 ? touch : null;
		}, { passive: true });
		document.addEventListener('touchend', event => {
			const touch = event.changedTouches[0];
			if (origin && origin.clientX - touch.clientX > 80 && Math.abs(origin.clientY - touch.clientY) < 55 && !document.querySelector('dialog[open]')) tools.showModal();
			origin = null;
		}, { passive: true });
	}

	function layoutWaterfall(feed) {
		if (!feed.children.length || !window.ResizeObserver) return;
		feed.classList.add('is-waterfall');
		let frame;
		function place() {
			frame = null;
			const cards = [...feed.children];
			const styles = getComputedStyle(feed);
			const columns = Number(styles.getPropertyValue('--columns'));
			const gap = parseFloat(styles.getPropertyValue('--feed-gap'));
			const width = (feed.clientWidth - gap * (columns - 1)) / columns;
			const rtl = styles.direction === 'rtl' ? -1 : 1;
			const heights = Array(columns).fill(0);
			const cardHeights = cards.map(card => card.getBoundingClientRect().height);
			function positionCard(index, column, top) {
				cards[index].style.transform = 'translate(' + (rtl * column * (width + gap)) + 'px,' + top + 'px)';
				heights[column] = top + cardHeights[index] + gap;
			}
			for (let index = 0; index < cards.length; index += 1) {
				const column = heights.indexOf(Math.min(...heights));
				positionCard(index, column, heights[column]);
			}
			feed.style.height = Math.max(0, Math.max(...heights) - gap) + 'px';
		}
		function schedule() {
			if (frame === null) frame = requestAnimationFrame(place);
		}
		const observer = new ResizeObserver(schedule);
		const changes = new MutationObserver(records => {
			for (const record of records) {
				for (const node of record.addedNodes) if (node instanceof HTMLElement) observer.observe(node);
				for (const node of record.removedNodes) if (node instanceof HTMLElement) observer.unobserve(node);
			}
			schedule();
		});
		place();
		observer.observe(feed);
		for (const card of feed.children) observer.observe(card);
		changes.observe(feed, { childList: true });
	}
	document.querySelectorAll('[data-waterfall]').forEach(layoutWaterfall);
	document.querySelectorAll('[data-feed-controls]').forEach(controls => {
		const button = controls.querySelector('[data-feed-load]');
		const status = controls.querySelector('[data-feed-status]');
		const spinner = controls.querySelector('[data-loading-indicator]');
		const feed = controls.previousElementSibling;
		const homeFeed = document.body.classList.contains('home');
		const loaded = [];
		const savedFeed = homeFeed ? history.state?.baiglassFeed : null;
		let busy = false;
		let restoring = false;

		function snapshot() {
			if (!loaded.length || restoring) return;
			const offset = document.querySelector('.site-bar').getBoundingClientRect().bottom;
			const visible = [...feed.children].find(card => card.id && card.getBoundingClientRect().bottom > offset);
			try {
				history.replaceState({
					...history.state,
					baiglassFeed: {
						pages: loaded,
						scroll: window.scrollY,
						anchor: visible?.id,
						top: visible?.getBoundingClientRect().top,
					},
				}, '');
			} catch {}
		}
		if (homeFeed) {
			window.addEventListener('pagehide', snapshot);
			feed.addEventListener('click', event => {
				if (event.target.closest('a[href]')) snapshot();
			}, true);
		}

		function setBusy(value) {
			busy = value;
			if (value) button.setAttribute('aria-disabled', 'true'); else button.removeAttribute('aria-disabled');
			if (value) controls.setAttribute('aria-busy', 'true'); else controls.removeAttribute('aria-busy');
			spinner?.toggleAttribute('hidden', !value);
			status.classList.toggle('screen-reader-text', value);
			if (value) status.textContent = options.strings.feedLoading;
		}

		async function appendPage(url) {
			const response = await fetch(url, { mode: 'same-origin' });
			if (!response.ok) throw new Error();
			const page = new DOMParser().parseFromString(await response.text(), 'text/html');
			const source = page.querySelector('.feed-section .post-feed');
			if (!source) throw new Error();
			const cards = [...source.children].filter(card => !card.id || !document.getElementById(card.id));
			feed.append(...cards);
			loaded.push(url);
			const next = page.querySelector('[data-feed-load]');
			const nextUrl = next && new URL(next.getAttribute('href'), response.url || url).href;
			if (nextUrl && !loaded.includes(nextUrl)) {
				button.href = nextUrl;
				status.textContent = '';
			} else {
				button.hidden = true;
				status.textContent = options.strings.feedDone;
			}
			return cards;
		}

		if (Array.isArray(savedFeed?.pages) && savedFeed.pages.length) {
			restoring = true;
			setBusy(true);
			(async () => {
				try {
					for (const url of savedFeed.pages) {
						if (button.hidden || button.href !== url) break;
						await appendPage(url);
					}
					// Give the waterfall observer time to place newly appended cards.
					await new Promise(resolve => requestAnimationFrame(() => requestAnimationFrame(resolve)));
					const anchor = document.getElementById(savedFeed.anchor);
					const scroll = feed.contains(anchor) && Number.isFinite(savedFeed.top)
						? window.scrollY + anchor.getBoundingClientRect().top - savedFeed.top
						: savedFeed.scroll;
					if (Number.isFinite(scroll)) window.scrollTo({ top: scroll, behavior: 'instant' });
					if (!loaded.length) status.textContent = '';
				} catch {
					status.textContent = options.strings.feedError;
				} finally {
					restoring = false;
					setBusy(false);
				}
			})();
		}

		button.addEventListener('click', async event => {
			if (event.metaKey || event.ctrlKey || event.altKey || event.shiftKey) return;
			event.preventDefault();
			if (busy) return;
			setBusy(true);
			const minimumProgressTime = new Promise(resolve => setTimeout(resolve, 200));
			try {
				const cards = await appendPage(button.href);
				await minimumProgressTime;
				if (!reducedMotion.matches) {
					cards.forEach((card, index) => card.querySelector('.card-inner')?.animate?.([
						{ opacity: 0, transform: 'translateY(14px)' },
						{ opacity: 1, transform: 'translateY(0)' },
					], { ...motionTiming('medium1', 'emphasized-decelerate'), delay: Math.min(index * 28, 140), fill: 'backwards' }));
				}
				if (event.detail === 0 || button.hidden) cards[0]?.querySelector('.stretched-link')?.focus();
				if (homeFeed) snapshot();
			} catch {
				status.textContent = options.strings.feedError;
			} finally {
				setBusy(false);
			}
		});
	});

	const offline = document.querySelector('[data-offline]');
	function updateOffline() {
		const isOffline = !navigator.onLine || window.baiglassOfflineMode === true;
		offline.hidden = !isOffline;
		offline.textContent = isOffline ? options.strings.offline : '';
		document.querySelectorAll('form[role="search"] button[type="submit"], #commentform button[type="submit"], #commentform input[type="submit"]').forEach(button => {
			button.disabled = isOffline;
		});
	}
	updateOffline();
	window.addEventListener('online', updateOffline);
	window.addEventListener('offline', updateOffline);

	const lightbox = document.getElementById('lightbox');
	if (options.lightbox && lightbox?.showModal) {
		const viewport = lightbox.querySelector('.lightbox-viewport');
		const imageFrame = lightbox.querySelector('.lightbox-image');
		const preview = imageFrame.querySelector('img');
		const zoomIn = lightbox.querySelector('[data-lightbox-zoom="in"]');
		const zoomOut = lightbox.querySelector('[data-lightbox-zoom="out"]');
		const reset = lightbox.querySelector('[data-lightbox-zoom="reset"]');
		const scales = [1, 1.5, 2, 3, 4];
		let zoom = 0;
		function setZoom(level) {
			const oldScale = scales[zoom];
			const x = (viewport.scrollLeft + viewport.clientWidth / 2) / oldScale;
			const y = (viewport.scrollTop + viewport.clientHeight / 2) / oldScale;
			zoom = Math.min(Math.max(level, 0), scales.length - 1);
			imageFrame.style.setProperty('--lightbox-scale', scales[zoom]);
			viewport.scrollLeft = x * scales[zoom] - viewport.clientWidth / 2;
			viewport.scrollTop = y * scales[zoom] - viewport.clientHeight / 2;
			zoomIn.disabled = zoom === scales.length - 1;
			zoomOut.disabled = reset.disabled = zoom === 0;
		}
		zoomIn.addEventListener('click', () => setZoom(zoom + 1));
		zoomOut.addEventListener('click', () => setZoom(zoom - 1));
		reset.addEventListener('click', () => setZoom(0));
		viewport.addEventListener('dblclick', () => setZoom(zoom ? 0 : 2));
		viewport.addEventListener('keydown', event => {
			const levels = { '+': zoom + 1, '=': zoom + 1, '-': zoom - 1, '0': 0 };
			if (!Object.hasOwn(levels, event.key) || event.altKey || event.ctrlKey || event.metaKey) return;
			event.preventDefault();
			setZoom(levels[event.key]);
		});
		document.querySelector('.prose')?.addEventListener('click', event => {
			const image = event.target.closest('img');
			const link = image?.closest('a[href]');
			if (!link || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
			const source = new URL(link.href);
			if (!['https:', 'http:'].includes(source.protocol) || !/\.(avif|gif|jpe?g|png|webp|bmp|svg)$/i.test(source.pathname)) return;
			event.preventDefault();
			preview.src = source.href;
			preview.alt = image.alt;
			const caption = lightbox.querySelector('.lightbox-caption');
			if (caption) {
				caption.textContent = image.alt;
				caption.hidden = !image.alt;
			}
			lightbox.showModal();
			setZoom(0);
			lightbox.querySelector('[data-close]').focus({ preventScroll: true });
			lightbox.addEventListener('close', () => link.focus(), { once: true });
		});
	}

	const hero = document.querySelector('[data-home-hero], [data-article-hero]');
	const backTop = document.querySelector('[data-back-top]');
	const footer = document.querySelector('.site-footer');
	const header = document.querySelector('.site-bar');
	const desktopMenu = header.querySelector('.desktop-nav');
	const barContentBox = header.querySelector('.bar-content');
	function updateMenuFit() {
		const menu = desktopMenu?.querySelector('.main-menu');
		if (!menu) return;
		const available = barContentBox.clientWidth;
		const brand = barContentBox.querySelector('.bar-brand');
		const actions = barContentBox.querySelector('.bar-actions');
		const menuWidth = [...menu.children].reduce((width, item) => width + item.getBoundingClientRect().width + 3, 0);
		if (!menuWidth) return;
		const overflows = menuWidth + brand.scrollWidth + actions.offsetWidth + 44 > available;
		if (header.classList.contains('menu-overflow') !== overflows) {
			header.classList.toggle('menu-overflow', overflows);
			header.dispatchEvent(new Event('baiglass-menu-fit'));
		}
	}
	if (desktopMenu && window.ResizeObserver) {
		const observer = new ResizeObserver(updateMenuFit);
		observer.observe(barContentBox);
		observer.observe(desktopMenu.querySelector('.main-menu') || desktopMenu);
		document.fonts?.ready.then(updateMenuFit);
	}
	const shieldedTitle = hero?.querySelector('.article-title-panel');
	const compactTitle = header.querySelector('[data-bar-page-title]');
	const pageHeading = compactTitle && (document.querySelector('#main .article-heading h1, #main .search-page-title h1')
		|| document.querySelector('#main :is(h1, #feed-title):not(.screen-reader-text)'));
	const barBrand = header.querySelector('[data-bar-brand]');
	if (pageHeading) compactTitle.textContent = pageHeading.textContent.trim();
	if (hero) header.classList.add('has-hero');
	if (hero || backTop || pageHeading) {
		let pending = false;
		function updateFloatingControls() {
			pending = false;
			updateSplitSearchTrigger();
			if (hero) {
				const bar = header.getBoundingClientRect();
				const barSize = Math.ceil(bar.height) + 'px';
				if (document.body.style.getPropertyValue('--bar-measured') !== barSize) {
					document.body.style.setProperty('--bar-measured', barSize);
				}
				const remaining = hero.getBoundingClientRect().bottom - bar.bottom;
				const titleDistance = shieldedTitle ? shieldedTitle.getBoundingClientRect().top - bar.bottom : Infinity;
				const titleBlend = Math.min(1 - titleDistance / 60, Math.max(0, scrollY - 16) / 60);
				const blend = scrollY <= 0 ? 0 : Math.min(1, Math.max(0, -remaining / Math.max(1, bar.height), titleBlend));
				header.style.setProperty('--hero-surface', (blend * 100) + '%');
				header.classList.toggle('is-below-hero', blend >= 1);
			}
			if (pageHeading) {
				const showTitle = scrollY > 0 && pageHeading.getBoundingClientRect().bottom <= header.getBoundingClientRect().bottom;
				header.classList.toggle('shows-page-title', showTitle);
				barBrand.inert = showTitle;
				compactTitle.setAttribute('aria-hidden', String(!showTitle));
			}
			if (backTop) {
				const visible = scrollY >= 240;
				backTop.classList.toggle('is-visible', visible);
				backTop.inert = !visible;
			}
			if (footer) {
				const offset = Math.max(0, window.innerHeight - footer.getBoundingClientRect().top);
				root.style.setProperty('--fab-footer-offset', offset + 'px');
			}
		}
		function scheduleFloatingControls() {
			if (!pending) {
				pending = true;
				requestAnimationFrame(updateFloatingControls);
			}
		}
		window.addEventListener('scroll', scheduleFloatingControls, { passive: true });
		window.addEventListener('resize', scheduleFloatingControls);
		window.addEventListener('pageshow', scheduleFloatingControls);
		if (window.ResizeObserver) {
			const observer = new ResizeObserver(scheduleFloatingControls);
			if (hero) observer.observe(hero);
			if (pageHeading) observer.observe(pageHeading);
			if (footer) observer.observe(footer);
			observer.observe(header);
		}
		updateFloatingControls();
		backTop?.addEventListener('click', event => {
			event.preventDefault();
			window.scrollTo({ top: 0, behavior: reducedMotion.matches ? 'instant' : 'smooth' });
		});
	}

	const reading = document.querySelector('[data-reading]');
	const progress = document.querySelector('[data-reading-progress]');
	const outlineNav = document.querySelector('[data-article-outline]');
	const outline = outlineNav ? [...outlineNav.querySelectorAll('a')].map(link => [link, document.getElementById(decodeURIComponent(link.hash.slice(1)))]) : [];
	if (outlineNav) {
		const narrowNavigation = matchMedia('(max-width: 1024px)');
		const mobile = { get matches() { return narrowNavigation.matches || header.classList.contains('menu-overflow'); } };
		const desktopSlot = document.querySelector('[data-outline-slot]');
		const drawerSlot = document.querySelector('[data-drawer-outline-slot]');
		const navigation = drawerSlot.closest('dialog');
		if (navigation.showModal) {
			const toggleOutline = desktopSlot.querySelector('[data-outline-toggle]');
			const tabList = navigation.querySelector('[data-navigation-tabs]');
			const tabs = [...tabList.querySelectorAll('[role="tab"]')];
			const menuPanel = navigation.querySelector('#drawer-menu-panel');
			const panels = [menuPanel, drawerSlot];
			let selectedTab = 0;
			let outlineAnimation;
			let tabAnimation;
			const control = toggleOutline.parentElement;
			const bar = document.querySelector('.site-bar');
			const dock = bar.querySelector('[data-sidebar-dock]');
			const wideArticle = desktopSlot.closest('.article-wrap-wide');
			const outsideArticle = matchMedia(wideArticle ? '(min-width: 1980px)' : '(min-width: 1560px)');
			let inlineExpanded = outsideArticle.matches && desktopSlot.dataset.defaultCollapsed !== 'true';
			let dockExpanded = false;
			let dockAnimation;
			let dockingFrame;
			let docked = false;
			const isExpanded = () => docked ? dockExpanded : inlineExpanded;
			const updateOutline = (animate = false) => {
				const expanded = isExpanded();
				const opacity = outlineNav.hidden ? 0 : Number(getComputedStyle(outlineNav).opacity);
				outlineAnimation?.cancel();
				toggleOutline.setAttribute('aria-expanded', String(expanded));
				outlineNav.inert = !expanded;
				if (!animate || reducedMotion.matches || !outlineNav.animate) {
					outlineNav.hidden = !expanded;
					return;
				}
				outlineNav.hidden = false;
				const animation = outlineNav.animate([
					{ opacity, transform: 'translateY(' + (expanded ? '-6px' : '0') + ')' },
					{ opacity: expanded ? 1 : 0, transform: 'translateY(' + (expanded ? '0' : '-6px') + ')' },
				], { ...motionTiming('short4', 'standard') });
				outlineAnimation = animation;
				animation.finished.then(() => {
					outlineNav.hidden = !expanded;
					outlineAnimation = null;
				}, () => {});
			};
			const setOutline = expanded => {
				if (docked) dockExpanded = expanded;
				else inlineExpanded = expanded;
				updateOutline(true);
			};
			const updateDock = (animate = true) => {
				if (mobile.matches) return;
				const nextDocked = desktopSlot.getBoundingClientRect().bottom <= bar.getBoundingClientRect().bottom;
				const destination = nextDocked ? dock : desktopSlot;
				if (control.parentElement === destination) return;
				const previous = toggleOutline.getBoundingClientRect();
				const focused = control.contains(document.activeElement);
				dockAnimation?.cancel();
				docked = nextDocked;
				dockExpanded = false;
				destination.append(control);
				updateOutline();
				if (focused) toggleOutline.focus({ preventScroll: true });
				if (!animate || reducedMotion.matches || !previous.width) return;
				const current = toggleOutline.getBoundingClientRect();
				dockAnimation = toggleOutline.animate?.([
					{ transform: 'translate(' + (previous.left - current.left) + 'px,' + (previous.top - current.top) + 'px)', opacity: .55 },
					{ transform: 'translate(0,0)', opacity: 1 },
				], { ...motionTiming('medium1', 'standard') });
			};
			const scheduleDock = () => {
				if (dockingFrame) return;
				dockingFrame = requestAnimationFrame(() => {
					dockingFrame = 0;
					updateDock();
				});
			};
			function selectTab(index, focus = false, animate = false) {
				const direction = index - selectedTab;
				selectedTab = index;
				tabAnimation?.cancel();
				tabList.classList.toggle('show-outline-tab', index === 1);
				tabs.forEach((tab, i) => {
					const selected = i === index;
					tab.setAttribute('aria-selected', String(selected));
					tab.tabIndex = selected ? 0 : -1;
					panels[i].hidden = !selected;
				});
				if (focus) tabs[index].focus({ preventScroll: true });
				if (navigation.open) navigation.scrollTop = 0;
				if (animate && direction && !reducedMotion.matches) {
					const inlineDirection = getComputedStyle(tabList).direction === 'rtl' ? -1 : 1;
					tabAnimation = panels[index].animate?.([
						{ opacity: 0, transform: 'translateX(' + direction * inlineDirection * 16 + 'px)' },
						{ opacity: 1, transform: 'translateX(0)' },
					], { ...motionTiming('short4', 'emphasized-decelerate') });
				}
			}
			tabs.forEach((tab, index) => tab.addEventListener('click', () => selectTab(index, false, true)));
			tabList.addEventListener('keydown', event => {
				const index = { ArrowLeft: 1 - selectedTab, ArrowRight: 1 - selectedTab, Home: 0, End: 1 }[event.key];
				if (index === undefined) return;
				event.preventDefault();
				selectTab(index, true, true);
			});
			const moveOutline = () => {
				outlineAnimation?.cancel();
				dockAnimation?.cancel();
				const slot = mobile.matches ? drawerSlot : control;
				if (outlineNav.parentElement !== slot) slot.append(outlineNav);
				desktopSlot.hidden = mobile.matches;
				toggleOutline.hidden = mobile.matches;
				if (mobile.matches) {
					desktopSlot.append(control);
					docked = false;
					dockExpanded = false;
					outlineNav.hidden = false;
					outlineNav.inert = false;
				} else {
					updateDock(false);
					updateOutline();
				}
				tabList.hidden = !mobile.matches;
				panels.forEach((panel, i) => {
					if (mobile.matches) {
						panel.setAttribute('role', 'tabpanel');
						panel.setAttribute('aria-labelledby', tabs[i].id);
					} else {
						panel.removeAttribute('role');
						panel.removeAttribute('aria-labelledby');
					}
				});
				selectTab(mobile.matches ? selectedTab : 0);
			};
			toggleOutline.addEventListener('click', () => setOutline(!isExpanded()));
			document.addEventListener('pointerdown', event => {
				if (!mobile.matches && (docked || !outsideArticle.matches) && isExpanded() && !control.contains(event.target)) {
					setOutline(false);
				}
			});
			control.addEventListener('keydown', event => {
				if (!mobile.matches && event.key === 'Escape' && isExpanded()) {
					toggleOutline.focus({ preventScroll: true });
					setOutline(false);
				}
			});
			moveOutline();
			narrowNavigation.addEventListener('change', moveOutline);
			header.addEventListener('baiglass-menu-fit', moveOutline);
			window.addEventListener('scroll', scheduleDock, { passive: true });
			window.addEventListener('resize', scheduleDock);
			outsideArticle.addEventListener('change', () => {
				inlineExpanded = outsideArticle.matches && desktopSlot.dataset.defaultCollapsed !== 'true';
				if (!mobile.matches && !docked) updateOutline();
			});
			outlineNav.addEventListener('click', event => {
				const link = event.target.closest('a[href^="#"]');
				const heading = outline.find(([item]) => item === link)?.[1];
				if (!heading || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
				if (!mobile.matches) {
					if (docked || !outsideArticle.matches) {
						event.preventDefault();
						if (location.hash !== link.hash) history.pushState(null, '', link.hash);
						heading.scrollIntoView();
						if (!heading.hasAttribute('tabindex')) heading.tabIndex = -1;
						heading.focus({ preventScroll: true });
						if (isExpanded()) setOutline(false);
					}
					return;
				}
				if (!navigation.open || !drawerSlot.contains(outlineNav)) return;
				event.preventDefault();
				navigation.addEventListener('close', () => requestAnimationFrame(() => {
					if (location.hash !== link.hash) history.pushState(null, '', link.hash);
					heading.scrollIntoView();
					if (!heading.hasAttribute('tabindex')) heading.tabIndex = -1;
					heading.focus({ preventScroll: true });
				}), { once: true });
				closeDialog(navigation);
			});
		}
	}
	const offset = () => (document.querySelector('.site-bar')?.getBoundingClientRect().bottom || 0) + 20;
	const anchorTop = () => reading.getBoundingClientRect().top + window.scrollY - offset();
	const position = () => Math.round(Math.min(1, Math.max(0, (window.scrollY - anchorTop()) / Math.max(1, reading.offsetHeight))) * 100);
	const readingUrl = (url, percent) => {
		const target = new URL(url);
		target.searchParams.set('bg_read', percent);
		return target.href;
	};
	if (reading || outline.length) {
		const requested = new URL(location.href).searchParams.get('bg_read');
		if (reading && requested && /^\d{1,3}$/.test(requested) && Number(requested) <= 100 && !location.hash) {
			const jump = () => window.scrollTo({ top: anchorTop() + reading.offsetHeight * Number(requested) / 100, behavior: 'instant' });
			if (document.readyState === 'complete') jump();
			else window.addEventListener('load', jump, { once: true });
		}
		let framePending = false;
		let saveTimer;
		function saveReading(percent) {
			if (!reading || !canStore() || percent < 3) return;
			if (percent >= 95) {
				try {
					if (JSON.parse(read(readingKey))?.id === reading.dataset.id) remove(readingKey);
				} catch {}
				return;
			}
			save(readingKey, JSON.stringify({ id: reading.dataset.id, url: reading.dataset.url, title: reading.dataset.title, percent }));
		}
		function update() {
			framePending = false;
			let current;
			outline.forEach(([link, heading]) => {
				if (heading && heading.getBoundingClientRect().top <= offset() + 4) current = link;
			});
			outline.forEach(([link]) => {
				if (link === current) link.setAttribute('aria-current', 'location');
				else link.removeAttribute('aria-current');
			});
			if (!reading) return;
			const percent = position();
			progress?.setAttribute('stroke-dasharray', percent + ' 100');
			clearTimeout(saveTimer);
			saveTimer = setTimeout(() => saveReading(percent), 250);
		}
		window.addEventListener('scroll', () => {
			if (!framePending) {
				framePending = true;
				requestAnimationFrame(update);
			}
		}, { passive: true });
		window.addEventListener('pagehide', () => { if (reading) saveReading(position()); });
		update();
	} else if (options.resume && canStore()) {
		try {
			const entry = JSON.parse(read(readingKey));
			const feed = document.querySelector('.feed-section .feed-head:not([data-resume-hidden])');
			const target = entry && new URL(readingUrl(entry.url, entry.percent));
			if (feed && target && target.origin === location.origin) {
				const link = document.createElement('a');
				link.className = 'resume-card button tonal';
				link.href = target.href;
				link.textContent = options.strings.resume + ' · ' + entry.title;
				feed.after(link);
			}
		} catch {}
	}

	function tooltipDetails(trigger) {
		const value = trigger.getAttribute('mdui-tooltip')?.trim() || '';
		if (!value.startsWith('{')) return { text: trigger.dataset.baiTooltip || value, position: 'top' };
		const content = value.match(/(?:[{,]\s*)["']?content["']?\s*:\s*(?:"((?:\\.|[^"\\])*)"|'((?:\\.|[^'\\])*)')/);
		const position = value.match(/(?:[{,]\s*)["']?position["']?\s*:\s*["'](top|right|bottom|left)["']/);
		return {
			text: trigger.dataset.baiTooltip || (content?.[1] ?? content?.[2] ?? '').replace(/\\(['"\\])/g, '$1'),
			position: position?.[1] || 'top'
		};
	}

	document.querySelectorAll('.footer-custom [data-bai-qq-icon]').forEach(icon => {
		let link = icon.closest('a');
		const number = (link?.href ? new URL(link.href).searchParams.get('uin') : '') ||
			(tooltipDetails(icon).text + ' ' + (icon.title || '')).match(/\b[0-9]{5,12}\b/)?.[0];
		if (!/^[0-9]{5,12}$/.test(number || '')) return;
		if (!link) {
			link = document.createElement('a');
			icon.before(link);
			link.append(icon);
		}
		if (!link.getAttribute('href') || link.getAttribute('href') === '#') {
			link.href = 'https://wpa.qq.com/msgrd?v=3&uin=' + number + '&site=qq&menu=yes';
		}
		if (!link.hasAttribute('mdui-tooltip')) link.dataset.baiTooltip = 'QQ: ' + number;
		icon.removeAttribute('title');
		icon.removeAttribute('mdui-tooltip');
	});
	document.querySelectorAll('a[href][data-bai-qq]').forEach(link => {
		const number = new URL(link.href).searchParams.get('uin');
		if (/^[0-9]{5,12}$/.test(number || '') && !link.hasAttribute('mdui-tooltip')) {
			link.dataset.baiTooltip = 'QQ: ' + number;
		}
	});

	const tooltipSelector = '[mdui-tooltip], [data-bai-tooltip]';
	const tooltip = document.createElement('div');
	tooltip.id = 'bai-tooltip';
	tooltip.className = 'bai-tooltip';
	tooltip.setAttribute('role', 'tooltip');
	tooltip.setAttribute('popover', 'manual');
	document.body.append(tooltip);
	let tooltipTrigger;
	let tooltipTimer;
	function hideTooltip() {
		clearTimeout(tooltipTimer);
		if (!tooltipTrigger) return;
		const descriptions = (tooltipTrigger.getAttribute('aria-describedby') || '').split(/\s+/).filter(id => id && id !== tooltip.id);
		if (descriptions.length) tooltipTrigger.setAttribute('aria-describedby', descriptions.join(' '));
		else tooltipTrigger.removeAttribute('aria-describedby');
		tooltip.hidePopover?.();
		tooltipTrigger = null;
	}
	function showTooltip(trigger) {
		hideTooltip();
		const { text, position } = tooltipDetails(trigger);
		if (!text || !tooltip.showPopover) return;
		tooltip.textContent = text;
		tooltip.showPopover();
		const origin = trigger.getBoundingClientRect();
		const { width, height } = tooltip.getBoundingClientRect();
		const gap = 8;
		const horizontal = position === 'left' || position === 'right';
		let x = origin.left + (origin.width - width) / 2;
		let y = origin.top + (origin.height - height) / 2;
		if (horizontal) {
			x = position === 'left' ? origin.left - width - gap : origin.right + gap;
		} else {
			y = position === 'top' ? origin.top - height - gap : origin.bottom + gap;
			if (y < gap) y = origin.bottom + gap;
			else if (y + height > innerHeight - gap) y = origin.top - height - gap;
		}
		tooltip.style.left = Math.max(gap, Math.min(x, innerWidth - width - gap)) + 'px';
		tooltip.style.top = Math.max(gap, Math.min(y, innerHeight - height - gap)) + 'px';
		trigger.setAttribute('aria-describedby', [trigger.getAttribute('aria-describedby'), tooltip.id].filter(Boolean).join(' '));
		tooltipTrigger = trigger;
	}
	document.addEventListener('pointerover', event => {
		const trigger = event.target.closest?.(tooltipSelector);
		if (!trigger || event.pointerType === 'touch' || trigger.contains(event.relatedTarget)) return;
		clearTimeout(tooltipTimer);
		tooltipTimer = setTimeout(() => showTooltip(trigger), 260);
	});
	document.addEventListener('pointerout', event => {
		const trigger = event.target.closest?.(tooltipSelector);
		if (trigger && !trigger.contains(event.relatedTarget)) hideTooltip();
	});
	document.addEventListener('focusin', event => {
		const trigger = event.target.closest?.(tooltipSelector);
		if (trigger) showTooltip(trigger);
	});
	document.addEventListener('focusout', event => {
		if (tooltipTrigger && !tooltipTrigger.contains(event.relatedTarget)) hideTooltip();
	});
	document.addEventListener('keydown', event => {
		if (event.key === 'Escape') hideTooltip();
	});
	function dismissOutsideTooltip(event) {
		if (tooltipTrigger && !event.composedPath().includes(tooltipTrigger)) hideTooltip();
	}
	document.addEventListener('pointerdown', dismissOutsideTooltip, true);
	document.addEventListener('click', dismissOutsideTooltip, true);
	document.addEventListener('click', event => {
		const time = event.target.closest?.('.comment-metadata[data-bai-tooltip]');
		if (time) showTooltip(time);
	});
	window.addEventListener('scroll', hideTooltip, { capture: true, passive: true });
	window.addEventListener('resize', hideTooltip);

	function shareImage(src) {
		if (!src) return Promise.resolve(null);
		return new Promise(resolve => {
			const image = new Image();
			const timeout = setTimeout(() => resolve(null), 5000);
			function finish(result) {
				clearTimeout(timeout);
				resolve(result);
			}
			image.crossOrigin = 'anonymous';
			image.onload = () => finish(image.naturalWidth ? image : null);
			image.onerror = () => finish(null);
			image.src = src;
		});
	}

	function drawShareText(ctx, text, x, y, width, lineHeight, maxLines) {
		const tokens = text.trim().match(/[\p{Script=Han}\p{Script=Hiragana}\p{Script=Katakana}\p{Script=Hangul}]|\s+|[^\s\p{Script=Han}\p{Script=Hiragana}\p{Script=Katakana}\p{Script=Hangul}]+/gu) || [];
		const lines = [''];
		for (const token of tokens) {
			const pieces = ctx.measureText(token).width > width ? [...token] : [token];
			for (const piece of pieces) {
				const last = lines.length - 1;
				const next = lines[last] + piece;
				if (ctx.measureText(next.trimEnd()).width > width && lines[last].trim()) {
					lines.push(piece.trimStart());
				} else {
					lines[last] = next.trimStart();
				}
			}
		}
		if (lines.length > maxLines) {
			let last = lines[maxLines - 1].trimEnd();
			while (ctx.measureText(last + '…').width > width && last.length) last = last.slice(0, -1);
			lines[maxLines - 1] = last + '…';
		}
		lines.slice(0, maxLines).forEach((line, index) => ctx.fillText(line.trimEnd(), x, y + index * lineHeight));
	}

	function drawShareQr(ctx, url, x, y, size) {
		const qr = window.qrcode(0, 'M');
		qr.addData(new URL(url).href);
		qr.make();
		const cells = qr.getModuleCount();
		const dot = Math.max(1, Math.floor(size / (cells + 8)));
		const margin = Math.floor((size - cells * dot) / 2);
		ctx.fillStyle = '#fff';
		ctx.fillRect(x, y, size, size);
		ctx.fillStyle = '#000';
		for (let row = 0; row < cells; row += 1) {
			for (let col = 0; col < cells; col += 1) {
				if (qr.isDark(row, col)) ctx.fillRect(x + margin + col * dot, y + margin + row * dot, dot, dot);
			}
		}
	}

	async function createShareCard(share) {
		const details = share.querySelector('[data-share-card-data]').dataset;
		const [cover, logo] = await Promise.all([shareImage(details.cover), shareImage(details.logo)]);
		const canvas = document.createElement('canvas');
		canvas.width = 840;
		canvas.height = 1300;
		const ctx = canvas.getContext('2d');
		const width = canvas.width;
		const hero = 760;
		const accent = getComputedStyle(root).getPropertyValue('--seed').trim() || '#0f766e';
		const gradient = ctx.createLinearGradient(0, 0, width, hero);
		gradient.addColorStop(0, accent);
		gradient.addColorStop(1, '#17243a');
		ctx.fillStyle = gradient;
		ctx.fillRect(0, 0, width, hero);
		if (cover) {
			const scale = Math.max(width / cover.naturalWidth, hero / cover.naturalHeight);
			const w = cover.naturalWidth * scale;
			const h = cover.naturalHeight * scale;
			ctx.drawImage(cover, (width - w) / 2, (hero - h) / 2, w, h);
		}
		const shade = ctx.createLinearGradient(0, 0, 0, hero);
		shade.addColorStop(0, '#080f1bbb');
		shade.addColorStop(.39, '#080f1b16');
		shade.addColorStop(1, '#080f1bf5');
		ctx.fillStyle = shade;
		ctx.fillRect(0, 0, width, hero);
		ctx.fillStyle = '#fff';
		if (logo) {
			const scale = Math.min(300 / logo.naturalWidth, 72 / logo.naturalHeight);
			ctx.drawImage(logo, 36, 36, logo.naturalWidth * scale, logo.naturalHeight * scale);
		} else {
			ctx.font = '700 34px system-ui, sans-serif';
			ctx.fillText(share.dataset.site, 36, 78, 540);
		}
		ctx.textAlign = 'right';
		ctx.font = '600 65px system-ui, sans-serif';
		ctx.fillText(details.day, width - 36, 93);
		ctx.font = '500 25px system-ui, sans-serif';
		ctx.fillText(details.date, width - 36, 131);
		ctx.textAlign = 'left';
		ctx.font = '750 52px system-ui, sans-serif';
		drawShareText(ctx, share.dataset.title, 36, 570, width - 72, 61, 3);
		ctx.fillStyle = '#fff';
		ctx.fillRect(0, hero, width, canvas.height - hero);
		ctx.fillStyle = '#1d2630';
		ctx.font = '400 32px system-ui, sans-serif';
		drawShareText(ctx, details.excerpt, 36, 826, width - 72, 44, 5);
		ctx.fillStyle = '#f1f4f6';
		ctx.fillRect(24, 1060, width - 48, 216);
		ctx.fillStyle = '#344252';
		ctx.font = '600 30px system-ui, sans-serif';
		drawShareText(ctx, details.scan, 46, 1136, 530, 40, 2);
		ctx.font = '400 23px system-ui, sans-serif';
		ctx.fillText(new URL(share.dataset.url).host, 46, 1239, 530);
		drawShareQr(ctx, share.dataset.url, width - 242, 1068, 200);
		const blob = await new Promise(resolve => canvas.toBlob(resolve, 'image/png'));
		if (!blob) throw new Error();
		return new File([blob], 'baiglass-share.png', { type: 'image/png' });
	}
	document.querySelectorAll('[data-friend-avatar]').forEach(image => {
		const fallback = () => { image.hidden = true; };
		image.addEventListener('error', fallback, { once: true });
		if (image.complete && !image.naturalWidth) fallback();
	});

	function upgradeTextField(input, attributes = {}, floatingLabel = true) {
		if (!input || !customElements.get('mdui-text-field')) return input;
		const field = document.createElement('mdui-text-field');
		const label = input.labels?.[0];
		const focused = document.activeElement === input;
		for (const name of ['id', 'name', 'type', 'autocomplete', 'placeholder', 'required', 'disabled', 'maxlength', 'minlength', 'enterkeyhint']) {
			if (input.hasAttribute(name)) field.setAttribute(name, input.getAttribute(name));
		}
		field.setAttribute('variant', 'outlined');
		const caption = label?.textContent.trim() || input.getAttribute('aria-label') || input.placeholder;
		if (caption && floatingLabel) {
			field.setAttribute('label', caption);
			if (input.placeholder === caption) field.removeAttribute('placeholder');
		}
		for (const [name, value] of Object.entries(attributes)) field.setAttribute(name, value);
		field.setAttribute('value', input.value);
		const icon = input.closest('.comment-field')?.querySelector(':scope > .material-icons');
		if (icon) {
			icon.slot = 'icon';
			field.append(icon);
		}
		if (label?.parentElement === input.parentElement) label.remove();
		input.replaceWith(field);
		field.updateComplete.then(() => {
			const control = field.shadowRoot.querySelector('[part="input"]');
			if (caption) control?.setAttribute('aria-label', caption);
			if (focused) control?.focus({ preventScroll: true });
		});
		return field;
	}

	// MDUI text fields submit their nearest form on Enter. Comments use Enter for a new line.
	function keepEnterInField(field) {
		if (field?.localName === 'mdui-text-field') {
			field.addEventListener('keydown', event => {
				if (event.key === 'Enter') event.stopPropagation();
			}, true);
		}
	}

	document.querySelectorAll('.search-form input[type="search"][name="s"]').forEach(input => {
		upgradeTextField(input, { clearable: '', enterkeyhint: 'search' }, false);
	});
	const commentInput = upgradeTextField(document.querySelector('.comments #commentform textarea#comment'), {
		autosize: '', 'min-rows': '1', 'max-rows': '10',
	});
	keepEnterInField(commentInput);
	document.querySelectorAll('#commentform .comment-field > input:is(#author, #email, #url)').forEach(input => {
		keepEnterInField(upgradeTextField(input));
	});
	if (commentInput instanceof HTMLTextAreaElement && !CSS.supports('field-sizing', 'content')) {
		const resizeComment = () => {
			commentInput.style.height = '0px';
			commentInput.style.height = (commentInput.scrollHeight + commentInput.offsetHeight - commentInput.clientHeight) + 'px';
		};
		commentInput.style.resize = 'none';
		commentInput.addEventListener('input', resizeComment);
		window.addEventListener('resize', resizeComment);
		window.addEventListener('pageshow', resizeComment);
		resizeComment();
	}

	const markdownEnabled = document.querySelector('#commentform [name="baiglass_comment_markdown"]');
	if (commentInput && markdownEnabled && options.commentPreview) {
		const previewButton = document.querySelector('#commentform [data-comment-preview]');
		const preview = document.getElementById('comment-markdown-preview');
		let previewRequest;
		function closePreview() {
			previewRequest?.abort();
			previewButton.setAttribute('aria-expanded', 'false');
			preview.hidden = true;
		}
		function syncMarkdownPreview() {
			closePreview();
			previewButton.hidden = !markdownEnabled.checked;
		}
		syncMarkdownPreview();
		markdownEnabled.addEventListener('change', syncMarkdownPreview);
		commentInput.addEventListener('input', closePreview);
		previewButton.addEventListener('click', async () => {
			if (!preview.hidden) {
				closePreview();
				return;
			}
			const request = new AbortController();
			previewRequest = request;
			previewButton.setAttribute('aria-expanded', 'true');
			preview.hidden = false;
			preview.textContent = options.strings.commentPreviewLoading;
			try {
				const response = await fetch(options.commentPreview, {
					method: 'POST',
					headers: {'Content-Type': 'application/json'},
					body: JSON.stringify({text: commentInput.value}),
					signal: request.signal,
				});
				if (!response.ok) throw new Error();
				const {html} = await response.json();
				if (!request.signal.aborted) preview.innerHTML = html;
			} catch {
				if (!request.signal.aborted) preview.textContent = options.strings.commentPreviewError;
			}
		});
	}

	let activeComment;
	document.addEventListener('pointerdown', event => {
		if (event.pointerType !== 'touch') return;
		const comment = event.target.closest('.comment-list .comment-body');
		if (comment === activeComment) return;
		activeComment?.classList.remove('is-reply-visible');
		activeComment = comment;
		activeComment?.classList.add('is-reply-visible');
	}, { passive: true });

	const replyForm = document.querySelector('#comments #respond');
	if (replyForm) {
		let parent = replyForm.parentElement;
		let animation;
		new MutationObserver(() => {
			if (replyForm.parentElement === parent) return;
			parent = replyForm.parentElement;
			animation?.cancel();
			if (!reducedMotion.matches && parent?.closest('.comment-list')) {
				animation = replyForm.animate?.([
					{ opacity: .72, transform: 'translateY(-8px)' },
					{ opacity: 1, transform: 'translateY(0)' },
				], motionTiming('medium1', 'emphasized-decelerate'));
			}
		}).observe(replyForm.closest('#comments'), { childList: true, subtree: true });
	}

	const composeToggle = document.querySelector('[data-comment-compose]');
	if (composeToggle) {
		const respond = composeToggle.closest('#respond');
		const form = respond.querySelector('#commentform');
		const fields = [...form.querySelectorAll(':scope > :is(.comment-form-author, .comment-form-email, .comment-form-url, .comment-form-cookies-consent, .comment-notes)')];
		const comment = form.querySelector('#comment');
		if (fields.length && comment) {
			const details = document.createElement('div');
			details.className = 'comment-details';
			details.id = 'comment-details';
			form.querySelector('.form-submit').before(details);
			details.append(...fields);
			composeToggle.setAttribute('aria-controls', details.id);
			composeToggle.hidden = false;
			let animation;
			let expanded;
			function showDetails(open, animate = true) {
				if (expanded === open) return;
				const start = details.hidden ? 0 : details.getBoundingClientRect().height;
				animation?.cancel();
				expanded = open;
				details.hidden = false;
				details.inert = !open;
				composeToggle.setAttribute('aria-expanded', String(open));
				if (!animate || reducedMotion.matches || !details.animate) {
					details.hidden = !open;
					return;
				}
				const end = open ? details.getBoundingClientRect().height : 0;
				animation = details.animate([{ height: start + 'px', overflow: 'hidden' }, { height: end + 'px', overflow: 'hidden' }], {
					...motionTiming(open ? 'short4' : 'short3', open ? 'standard-decelerate' : 'standard-accelerate'),
				});
				animation.finished.then(() => { details.hidden = !open; }, () => {});
			}
			showDetails(location.hash === '#respond' || location.hash === '#commentform' || new URLSearchParams(location.search).has('replytocom'), false);
			comment.addEventListener('focus', () => showDetails(true));
			comment.addEventListener('click', () => showDetails(true));
			composeToggle.addEventListener('click', () => showDetails(!expanded));
			form.querySelector('[type="submit"]')?.addEventListener('click', () => showDetails(true, false));
			respond.closest('#comments').addEventListener('click', event => {
				if (event.target.closest('.comment-reply-link')) showDetails(true, false);
			}, true);
			window.addEventListener('hashchange', () => {
				if (location.hash === '#respond' || location.hash === '#commentform') showDetails(true);
			});
		}
	}

	const moreComments = document.querySelector('[data-comment-more]');
	if (moreComments) {
		const comments = moreComments.closest('#comments');
		const list = comments.querySelector('.comment-list');
		const pages = comments.querySelector('.comments-pagination, .comment-navigation');
		const status = comments.querySelector('[data-comment-load-status]');
		const controls = moreComments.closest('[data-comment-controls]');
		const spinner = controls?.querySelector('[data-loading-indicator]');
		const descending = controls?.dataset.commentOrder === 'desc';
		const pagination = '.comments-pagination, .comment-navigation';
		const pageLinks = {
			prev: pages?.querySelector('.prev')?.href,
			next: pages?.querySelector('.next')?.href,
		};
		const below = descending ? 'prev' : 'next';
		const above = descending ? 'next' : 'prev';
		moreComments.hidden = !pageLinks[below] && !pageLinks[above];
		if (!moreComments.hidden && list) {
			pages.hidden = true;
			if (controls) controls.hidden = false;
		}
		moreComments.addEventListener('click', async () => {
			const direction = pageLinks[below] ? below : above;
			const pageUrl = pageLinks[direction];
			if (!pageUrl || !list || moreComments.getAttribute('aria-disabled') === 'true') return;
			moreComments.setAttribute('aria-disabled', 'true');
			controls?.setAttribute('aria-busy', 'true');
			spinner?.removeAttribute('hidden');
			list.setAttribute('aria-busy', 'true');
			status.classList.add('screen-reader-text');
			status.textContent = options.strings.commentLoading || '';
			try {
				const response = await fetch(pageUrl, { mode: 'same-origin' });
				if (!response.ok) throw new Error();
				const doc = new DOMParser().parseFromString(await response.text(), 'text/html');
				const incoming = doc.querySelector('#comments .comment-list');
				if (!incoming) throw new Error();
				const entries = [...incoming.children].filter(item => !item.id || !document.getElementById(item.id));
				if (direction === below) list.append(...entries);
				else list.prepend(...entries);
				if (!reducedMotion.matches) {
					entries.forEach((entry, index) => entry.animate?.([
						{ opacity: 0, transform: 'translateY(8px)' },
						{ opacity: 1, transform: 'translateY(0)' },
					], { ...motionTiming('medium1', 'standard-decelerate'), delay: Math.min(index * 25, 150), fill: 'backwards' }));
				}
				pages.hidden = true;
				const nextLink = doc.querySelector('#comments :is(' + pagination + ') .' + direction)?.getAttribute('href');
				pageLinks[direction] = nextLink ? new URL(nextLink, response.url).href : undefined;
				moreComments.hidden = !pageLinks[below] && !pageLinks[above];
				status.textContent = moreComments.hidden ? options.strings.commentEnd : '';
			} catch {
				status.textContent = options.strings.commentError;
				pages.hidden = false;
			} finally {
				moreComments.removeAttribute('aria-disabled');
				controls?.removeAttribute('aria-busy');
				spinner?.setAttribute('hidden', '');
				status.classList.remove('screen-reader-text');
				list.removeAttribute('aria-busy');
			}
		});
	}

	function anchorPopover(trigger, popup, minimum) {
		if (!popup.showPopover) return;
		function place(opening = false) {
			if (!opening && !popup.matches(':popover-open')) return;
			const anchor = trigger.getBoundingClientRect();
			const margin = 12;
			const gap = 8;
			const below = innerHeight - anchor.bottom - margin - gap;
			const above = anchor.top - margin - gap;
			const openBelow = below >= minimum || below >= above;
			const rtl = getComputedStyle(trigger).direction === 'rtl';
			const edge = rtl ? anchor.right + 'px - var(--popover-width)' : anchor.left + 'px';
			popup.style.setProperty('--popover-left', 'calc(' + edge + ')');
			popup.style.setProperty('--popover-top', openBelow ? anchor.bottom + gap + 'px' : 'auto');
			popup.style.setProperty('--popover-bottom', openBelow ? 'auto' : innerHeight - anchor.top + gap + 'px');
			popup.style.setProperty('--popover-space', Math.max(0, openBelow ? below : above) + 'px');
			popup.style.setProperty('--popover-origin', openBelow ? 'top' : 'bottom');
		}
		popup.addEventListener('beforetoggle', event => {
			const opening = event.newState === 'open';
			if (opening) place(true);
			trigger.setAttribute('aria-expanded', String(opening));
		});
		window.addEventListener('resize', () => place());
		window.addEventListener('scroll', () => place(), { passive: true });
	}

	const emojiPicker = document.querySelector('[data-emoji-picker]');
	if (emojiPicker && commentInput && options.emojiData) {
		const trigger = emojiPicker.querySelector('[popovertarget]');
		const panel = emojiPicker.querySelector('[data-emoji-panel]');
		const search = upgradeTextField(panel.querySelector('input'), { clearable: '' });
		keepEnterInField(search);
		const grid = panel.querySelector('[data-emoji-grid]');
		const categories = panel.querySelector('[data-emoji-categories]');
		const more = panel.querySelector('[data-emoji-more]');
		const status = panel.querySelector('[data-emoji-status]');
		const aluSection = panel.querySelector('[data-alu-emoji]');
		const alu = emojiPicker.closest('form')?.querySelector('.comment-form-smilies');
		let emojiData;
		let loading = false;
		let group = 0;
		const batch = 84;
		let shown = batch;

		if (alu && panel.showPopover) {
			const smileys = alu.querySelectorAll('.add-smily[data-smilies]');
			for (const smiley of smileys) {
				const code = smiley.dataset.smilies;
				if (!code) continue;
				const button = document.createElement('button');
				button.type = 'button';
				button.className = 'icon-button';
				button.dataset.aluCode = code;
				button.setAttribute('aria-label', code);
				button.append(...smiley.childNodes);
				smiley.replaceWith(button);
			}
			if (alu.querySelector('[data-alu-code]')) {
				alu.classList.add('emoji-grid');
				aluSection.append(alu);
				aluSection.hidden = false;
			}
		}
		anchorPopover(trigger, panel, 260);

		// A tap synthesizes mousedown before click. Cancel only the focus change
		// so taps still activate buttons and touch scrolling stays available.
		const touchLayout = matchMedia('(pointer: coarse)');
		emojiPicker.addEventListener('mousedown', event => {
			if (!touchLayout.matches || event.button !== 0) return;
			const focused = document.activeElement;
			if (focused !== commentInput && focused !== search) return;
			if (event.target.closest('button')) event.preventDefault();
		});

		const commentControl = () => commentInput.shadowRoot?.querySelector('textarea[part="input"]') || commentInput;
		let selection;
		function saveCommentSelection() {
			const control = commentControl();
			selection = [control.selectionStart, control.selectionEnd];
		}
		commentInput.addEventListener('blur', saveCommentSelection);
		panel.addEventListener('beforetoggle', event => {
			if (event.newState === 'open' && (!selection || document.activeElement === commentInput)) {
				saveCommentSelection();
			}
		});
		panel.addEventListener('click', event => {
			const emoji = event.target.closest('[data-emoji], [data-alu-code]');
			if (!emoji) return;
			const [start, end] = selection ?? [commentInput.value.length, commentInput.value.length];
			panel.hidePopover();
			commentControl().focus({ preventScroll: true });
			// The MDUI method also updates the form value and resizes the field.
			const { value } = commentInput;
			const { aluCode } = emoji.dataset;
			const text = aluCode
				? (start && /\S/.test(value[start - 1]) ? ' ' : '') + aluCode + (end < value.length && /\s/.test(value[end]) ? '' : ' ')
				: emoji.dataset.emoji;
			commentInput.setRangeText(text, start, end, 'end');
			if (commentInput instanceof HTMLTextAreaElement) {
				commentInput.dispatchEvent(new Event('input', { bubbles: true }));
			}
		});

		function renderEmoji() {
			if (!emojiData) return;
			const query = search.value.trim().toLowerCase();
			const entries = query
				? emojiData.flat().filter(([icon, name]) => icon === query || name.toLowerCase().includes(query))
				: emojiData[group];
			grid.replaceChildren();
			for (const [icon, name] of entries.slice(0, shown)) {
				const button = document.createElement('button');
				button.type = 'button';
				button.className = 'icon-button';
				button.textContent = icon;
				button.dataset.emoji = icon;
				button.title = name;
				button.setAttribute('aria-label', name);
				grid.append(button);
			}
			more.hidden = entries.length <= shown;
			status.textContent = entries.length ? '' : options.strings.emojiEmpty;
		}

		panel.addEventListener('toggle', async event => {
			if (event.newState !== 'open' || emojiData || loading) return;
			loading = true;
			try {
				const response = await fetch(options.emojiData, { mode: 'same-origin' });
				if (!response.ok) throw new Error();
				emojiData = await response.json();
				options.emojiGroups.forEach((label, index) => {
					const button = document.createElement('button');
					button.type = 'button';
					button.textContent = label;
					button.setAttribute('aria-pressed', String(index === group));
					button.addEventListener('click', () => {
						group = index;
						shown = batch;
						search.value = '';
						for (const sibling of categories.children) sibling.setAttribute('aria-pressed', String(sibling === button));
						renderEmoji();
					});
					categories.append(button);
				});
				renderEmoji();
			} catch {
				status.textContent = options.strings.emojiError;
			} finally {
				loading = false;
			}
		});
		search.addEventListener('input', () => { shown = batch; renderEmoji(); });
		more.addEventListener('click', () => { shown += batch; renderEmoji(); });
	}

	const share = document.querySelector('[data-share]');
	if (share) {
		const shareMenu = share.querySelector('[popover]');
		anchorPopover(share.querySelector('[popovertarget]'), shareMenu, 240);
		const nativeShare = share.querySelector('[data-share-native]');
		const qrButton = share.querySelector('[data-share-qr]');
		const qrFigure = share.querySelector('#share-qr');
		const shareStatus = share.querySelector('[data-share-status]');
		const manualCopy = share.querySelector('[data-share-manual-copy]');
		async function copyLink(url) {
			try {
				await navigator.clipboard.writeText(url);
				shareMenu.hidePopover();
				toast(options.strings.copied);
			} catch {
				manualCopy.value = url;
				manualCopy.hidden = false;
				await manualCopy.updateComplete;
				manualCopy.select();
			}
		}
		nativeShare.hidden = !navigator.share;
		qrButton.hidden = typeof window.qrcode !== 'function';
		let cardFile;
		let cardTask;
		function prepareCard() {
			if (!cardTask) {
				cardTask = createShareCard(share).then(file => {
					cardFile = file;
					return file;
				}).catch(() => {
					cardTask = undefined;
					return null;
				});
			}
			return cardTask;
		}
		share.querySelector('[popover]').addEventListener('toggle', event => {
			if (event.newState === 'open' && navigator.share && navigator.canShare) prepareCard();
		});
		share.addEventListener('click', async event => {
			shareStatus.textContent = '';
			manualCopy.hidden = true;
			const copyPosition = event.target.closest('[data-share-position]') && reading;
			if (event.target.closest('[data-share-copy]') || copyPosition) {
				const url = copyPosition ? readingUrl(share.dataset.url, position()) : share.dataset.url;
				await copyLink(url);
				return;
			}
			const cardButton = event.target.closest('[data-share-card], [data-share-instagram]');
			if (cardButton) {
				if (!navigator.share || !navigator.canShare) {
					shareStatus.textContent = options.strings.shareCardUnsupported;
					return;
				}
				const buttons = share.querySelectorAll('[data-share-card], [data-share-instagram]');
				buttons.forEach(button => { button.disabled = true; });
				try {
					if (!cardFile) shareStatus.textContent = options.strings.shareCardPreparing;
					const file = cardFile || await prepareCard();
					shareStatus.textContent = '';
					if (!file) {
						shareStatus.textContent = options.strings.shareCardError;
					} else if (!navigator.canShare({ files: [file] })) {
						shareStatus.textContent = options.strings.shareCardUnsupported;
					} else if (navigator.userActivation?.isActive === false) {
						shareStatus.textContent = options.strings.shareCardReady;
					} else {
						await navigator.share({ files: [file], title: share.dataset.title });
					}
				} catch (error) {
					if (error.name !== 'AbortError') shareStatus.textContent = options.strings.shareCardUnsupported;
				} finally {
					buttons.forEach(button => { button.disabled = false; });
				}
			}
			if (event.target.closest('[data-share-native]') && navigator.share) {
				try { await navigator.share({ title: share.dataset.title, url: share.dataset.url }); }
				catch (error) { if (error.name !== 'AbortError') await copyLink(share.dataset.url); }
			}
			if (event.target.closest('[data-share-qr]')) {
				if (!qrFigure.hidden) {
					qrFigure.hidden = true;
					qrButton.setAttribute('aria-expanded', 'false');
					return;
				}
				const canvas = qrFigure.querySelector('canvas');
				try {
					if (!canvas.dataset.ready) {
						const qr = window.qrcode(0, 'M');
						qr.addData(share.dataset.url);
						qr.make();
						const cells = qr.getModuleCount();
						const dot = 5;
						const border = 4;
						canvas.width = canvas.height = (cells + 2 * border) * dot;
						const ctx = canvas.getContext('2d');
						ctx.fillStyle = '#fff';
						ctx.fillRect(0, 0, canvas.width, canvas.height);
						ctx.fillStyle = '#000';
						for (let row = 0; row < cells; row += 1) {
							for (let col = 0; col < cells; col += 1) {
								if (qr.isDark(row, col)) ctx.fillRect((col + border) * dot, (row + border) * dot, dot, dot);
							}
						}
						canvas.dataset.ready = 'true';
					}
					qrFigure.hidden = false;
					qrButton.setAttribute('aria-expanded', 'true');
					qrFigure.scrollIntoView({ block: 'nearest' });
				} catch {
					shareStatus.textContent = options.strings.qrError;
				}
			}
		});
	}

	const pageCards = document.querySelectorAll('[data-page-preview]');
	if (window.IntersectionObserver && pageCards.length) {
		const observer = new IntersectionObserver(entries => {
			for (const { target, isIntersecting } of entries) {
				if (!isIntersecting) continue;
				observer.unobserve(target);
				const url = new URL(target.href);
				if (url.origin !== location.origin || url.pathname.includes('/wp-admin/')) continue;
				fetch(url, { credentials: 'omit', mode: 'same-origin' })
					.then(response => response.ok && response.headers.get('content-type')?.includes('text/html') ? response.text() : '')
					.then(html => {
						if (!html) return;
						const document = new DOMParser().parseFromString(html, 'text/html');
						const title = document.querySelector('meta[property="og:title"]')?.content;
						const description = document.querySelector('meta[property="og:description"]')?.content;
						if (title) target.querySelector('strong').textContent = title;
						if (description) target.querySelector('small').textContent = description;
					})
					.catch(() => {});
			}
		});
		pageCards.forEach(card => observer.observe(card));
	}

	const repositoryCards = document.querySelectorAll('[data-repo]');
	if (window.IntersectionObserver && repositoryCards.length) {
		const observer = new IntersectionObserver(entries => {
			entries.filter(entry => entry.isIntersecting).forEach(async ({ target }) => {
				observer.unobserve(target);
				try {
					const response = await fetch(target.dataset.repo, { credentials: 'omit' });
					if (!response.ok) return;
					const data = await response.json();
					if (typeof data.description === 'string' && data.description) target.querySelector('small').textContent = data.description;
					if (typeof data.stargazers_count === 'number') {
						const stars = target.querySelector('[data-repo-meta]');
						if (!stars) return;
						stars.textContent = '★ ' + data.stargazers_count.toLocaleString();
						stars.hidden = false;
					}
				} catch {}
			});
		}, { rootMargin: '100px' });
		repositoryCards.forEach(card => observer.observe(card));
	}
}

if (document.readyState === 'loading') {
	document.addEventListener('DOMContentLoaded', baiglassInitialize, { once: true });
} else {
	baiglassInitialize();
}
