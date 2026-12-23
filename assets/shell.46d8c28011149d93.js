(() => {
	'use strict';
	const options = window.BaiGlass;
	document.querySelector('[data-error-back]')?.addEventListener('click', event => {
		if (event.ctrlKey || event.metaKey || event.altKey || event.shiftKey) return;
		if (!(window.navigation?.canGoBack ?? (history.length > 1))) return;
		event.preventDefault();
		history.back();
	});
	const reducedMotion = matchMedia('(prefers-reduced-motion: reduce)');
	function motionTiming(duration, easing = 'standard') {
		const style = getComputedStyle(document.documentElement);
		const time = style.getPropertyValue('--mdui-motion-duration-' + duration).trim();
		return {
			duration: (parseFloat(time) || 0) * (time.endsWith('ms') ? 1 : 1000),
			easing: style.getPropertyValue('--mdui-motion-easing-' + easing).trim() || 'linear',
		};
	}

	const iconAnimations = new WeakMap();
	function switchIcon(icon, name, animate = true) {
		if (!icon || icon.textContent === name) return;
		icon.textContent = name;
		iconAnimations.get(icon)?.cancel();
		if (!animate || reducedMotion.matches || !icon.animate) return;
		iconAnimations.set(icon, icon.animate([
			{ transform: 'rotate(-35deg) scale(.75)', opacity: 0 },
			{ transform: 'rotate(0) scale(1)', opacity: 1 },
		], motionTiming('short4', 'emphasized-decelerate')));
	}

	// Keep the feature color visible until the cover has image data.
	const coverSelector = ':is(.home-backdrop, .article-heading-backdrop, .article-cover) img';
	function markCoverReady(image) {
		if (image.naturalWidth) image.closest('.home-backdrop, .article-heading-backdrop, .article-cover').classList.add('is-cover-ready');
	}
	document.querySelectorAll(coverSelector).forEach(markCoverReady);
	document.addEventListener('load', event => {
		if (event.target instanceof HTMLImageElement && event.target.matches(coverSelector)) markCoverReady(event.target);
	}, true);

	const edgeIntro = document.querySelector('.photo-introduction-at-edge');
	if (edgeIntro && typeof ResizeObserver === 'function') {
		const positionIntro = () => {
			edgeIntro.style.setProperty('--photo-edge-overlap', edgeIntro.offsetHeight / 2 + 'px');
		};
		positionIntro();
		new ResizeObserver(positionIntro).observe(edgeIntro);
	}

	function closeDialog(dialog) {
		if (!dialog.open || dialog.classList.contains('is-closing')) return;
		if (reducedMotion.matches) {
			dialog.close();
			return;
		}
		dialog.classList.add('is-closing');
		const animation = dialog.getAnimations().find(item => item.animationName === 'bai-dialog-exit' || item.animationName === 'bai-drawer-exit');
		const finish = () => {
			dialog.classList.remove('is-closing');
			dialog.close();
		};
		if (animation) animation.finished.then(finish, finish);
		else finish();
	}
	document.querySelectorAll('dialog').forEach(dialog => dialog.addEventListener('cancel', event => {
		if (event.defaultPrevented) return;
		event.preventDefault();
		closeDialog(dialog);
	}));

	const toastNode = document.querySelector('[data-toast]');
	function toast(message) {
		toastNode.textContent = message;
		if (customElements.get('mdui-snackbar')) {
			toastNode.open = true;
		} else {
			const banner = document.querySelector('[data-offline]');
			banner.textContent = message;
			banner.hidden = false;
		}
	}

	function openDialog(opener, dialog) {
		dialog.showModal();
		const initialFocus = dialog.querySelector('[autofocus], input');
		initialFocus?.focus({ preventScroll: true });
		dialog.addEventListener('close', () => opener.focus({ preventScroll: true }), { once: true });
	}

	document.addEventListener('click', event => {
		const opener = event.target.closest('[data-open]');
		const dialog = opener && document.getElementById(opener.dataset.open);
		if (dialog?.showModal && !dialog.open) {
			event.preventDefault();
			openDialog(opener, dialog);
		}
		const close = event.target.closest('[data-close]');
		if (close) closeDialog(close.closest('dialog'));
		if (event.target instanceof HTMLDialogElement && event.target.open) {
			const bounds = event.target.getBoundingClientRect();
			if (event.clientX < bounds.left || event.clientX > bounds.right || event.clientY < bounds.top || event.clientY > bounds.bottom) closeDialog(event.target);
		}
	});

	const drawer = document.getElementById('navigation');
	drawer?.addEventListener('keydown', event => {
		if (event.key !== 'Tab' || !drawer.open) return;
		const focusable = [...drawer.querySelectorAll('a[href], button, input, select, textarea, summary, [tabindex]')]
			.filter(element => element.tabIndex >= 0 && !element.matches(':disabled')
				&& !element.closest('[hidden], [inert]') && element.getClientRects().length
				&& getComputedStyle(element).visibility === 'visible');
		const first = focusable[0];
		const last = focusable[focusable.length - 1];
		const active = document.activeElement;
		const boundary = event.shiftKey ? first : last;
		if (active !== boundary && focusable.includes(active)) return;
		event.preventDefault();
		(event.shiftKey ? last : first)?.focus();
	});

	const menuToggle = document.querySelector('.menu-toggle[data-open="navigation"]');
	if (menuToggle && drawer?.showModal) {
		let gesture;
		document.addEventListener('touchstart', event => {
			gesture = null;
			if (event.touches.length !== 1 || !menuToggle.getClientRects().length ||
				document.querySelector('dialog[open], .site-bar.is-search-open') ||
				event.target.closest('[data-bai-map], [data-map-canvas], .related-list, .table-scroll, .wp-block-table, input, textarea, select, [contenteditable="true"]')) return;
			const touch = event.changedTouches[0];
			if (touch.clientX >= 14 && touch.clientX <= 42) gesture = touch;
		}, { passive: true });
		document.addEventListener('touchend', event => {
			const start = gesture;
			gesture = null;
			if (!start || event.touches.length || document.querySelector('dialog[open], .site-bar.is-search-open')) return;
			const end = Array.from(event.changedTouches).find(touch => touch.identifier === start.identifier);
			if (!end) return;
			const distance = end.clientX - start.clientX;
			if (distance >= 72 && Math.abs(end.clientY - start.clientY) <= Math.min(42, distance * .5)) {
				openDialog(menuToggle, drawer);
			}
		}, { passive: true });
		document.addEventListener('touchcancel', () => { gesture = null; }, { passive: true });
	}

	const menus = document.querySelectorAll('.desktop-nav > .main-menu, #navigation .main-menu');
	menus.forEach((menu, menuIndex) => {
		const branches = [];
		for (const item of menu.querySelectorAll('li')) {
			const children = item.querySelector(':scope > ul');
			const link = item.querySelector(':scope > a');
			if (!children || !link) continue;
			const button = document.createElement('button');
			const icon = document.createElement('span');
			const id = 'baiglass-submenu-' + menuIndex + '-' + branches.length;
			const label = link.cloneNode(true);
			label.querySelectorAll('.material-icons, .social-brand').forEach(element => element.remove());
			icon.className = 'material-icons';
			icon.setAttribute('aria-hidden', 'true');
			icon.textContent = 'expand_more';
			button.append(icon);
			button.type = 'button';
			button.className = 'icon-button submenu-toggle';
			button.setAttribute('aria-label', options.strings.submenu.replace('%s', label.textContent.trim()));
			button.setAttribute('aria-controls', id);
			button.setAttribute('aria-expanded', 'false');
			children.id = id;
			children.hidden = true;
			children.inert = true;
			item.classList.add('submenu-branch');
			link.after(button);
			branches.push({ item, link, button, children });
		}
		if (!branches.length) return;
		menu.classList.add('submenu-ready');
		const expanded = branch => branch.button.getAttribute('aria-expanded') === 'true';
		function hideBranch(branch) {
			branch.animation?.cancel();
			branch.animation = null;
			branch.children.hidden = true;
			branch.children.inert = true;
			branch.button.setAttribute('aria-expanded', 'false');
		}
		function toggle(branch, open) {
			const { item, button, children } = branch;
			const dropdown = menu.parentElement.matches('.desktop-nav') && item.parentElement === menu;
			const start = children.hidden ? 0 : children.getBoundingClientRect().height;
			const opacity = children.hidden ? 0 : Number(getComputedStyle(children).opacity);
			branch.animation?.cancel();
			branch.animation = null;
			button.setAttribute('aria-expanded', String(open));
			children.inert = !open;
			const finishClose = () => {
				hideBranch(branch);
				for (const other of branches) {
					if (children.contains(other.item)) hideBranch(other);
				}
			};
			if (reducedMotion.matches || !children.animate) {
				if (open) children.hidden = false;
				else finishClose();
				return;
			}

			children.hidden = false;
			const end = open ? children.getBoundingClientRect().height : 0;
			const inlineMenu = drawer?.contains(menu);
			const frames = dropdown ? [
				{ opacity, transform: open ? 'translateY(-6px)' : 'translateY(0)' },
				{ opacity: open ? 1 : 0, transform: open ? 'translateY(0)' : 'translateY(-6px)' },
			] : [
				{ height: start + 'px', opacity: inlineMenu ? 1 : opacity, overflow: 'clip' },
				{ height: end + 'px', opacity: inlineMenu || open ? 1 : 0, overflow: 'clip' },
			];
			const animation = children.animate(frames, motionTiming(
				open ? 'medium1' : 'short4', open || inlineMenu ? 'standard' : 'emphasized-accelerate',
			));
			branch.animation = animation;
			animation.finished.then(() => {
				if (branch.animation !== animation) return;
				branch.animation = null;
				if (!open) finishClose();
			}, () => {});
		}
		function closeAll() {
			branches.filter(expanded).forEach(branch => toggle(branch, false));
		}
		function openBranch(branch) {
			branches.filter(other => other !== branch && other.item.parentElement === branch.item.parentElement && expanded(other))
				.forEach(other => toggle(other, false));
			if (!expanded(branch)) toggle(branch, true);
		}
		branches.forEach(branch => {
			branch.link.addEventListener('focus', () => {
				if (branch.link.matches(':focus-visible')) openBranch(branch);
			});
			branch.button.addEventListener('click', () => {
				if (expanded(branch)) toggle(branch, false);
				else openBranch(branch);
			});
		});
		menu.addEventListener('keydown', event => {
			if (event.key !== 'Escape') return;
			const branch = [...branches].reverse().find(entry => expanded(entry) && entry.item.contains(event.target));
			if (branch) {
				event.preventDefault();
				toggle(branch, false);
				branch.button.focus();
			}
		});
		const menuDialog = menu.closest('dialog');
		if (menuDialog) menuDialog.addEventListener('close', closeAll);
		else {
			menu.addEventListener('focusin', event => {
				branches.filter(branch => expanded(branch) && !branch.item.contains(event.target))
					.forEach(branch => toggle(branch, false));
			});
			document.addEventListener('pointerdown', event => { if (!menu.contains(event.target)) closeAll(); });
			menu.addEventListener('focusout', event => { if (!menu.contains(event.relatedTarget)) closeAll(); });
		}
	});

	const liveInput = () => document.getElementById('live-search');
	const searchBar = document.getElementById('top-search');
	const searchTrigger = document.querySelector('[data-search-open]');
	const barContent = document.querySelector('.bar-content');
	const searchLabel = searchTrigger.getAttribute('aria-label');
	const triggerIcon = searchTrigger.querySelector('.material-icons');
	const otherBarControls = [...barContent.children, ...searchTrigger.parentElement.children]
		.filter(element => element !== searchTrigger && !element.contains(searchTrigger));
	const searchIsOpen = () => searchTrigger.getAttribute('aria-expanded') === 'true';
	const isSearchControl = node => !!node && (searchBar.contains(node) || searchTrigger.contains(node));
	const closeLiveSearch = bindLiveSearch(searchBar);
	const splitSearch = document.querySelector('.split-home-search');
	const splitInput = () => splitSearch?.querySelector('form [name="s"]');
	const searchHeader = searchBar.closest('.site-bar');
	const searchBack = searchBar.querySelector('[data-search-back]');
	searchBack?.addEventListener('click', () => setSearch(false, true));

	function setSearchOrigin() {
		const surface = searchBar.getBoundingClientRect();
		const trigger = searchTrigger.getBoundingClientRect();
		const x = Math.max(0, Math.min(surface.width, trigger.left + trigger.width / 2 - surface.left));
		const y = Math.max(0, Math.min(surface.height, trigger.top + trigger.height / 2 - surface.top));
		searchBar.style.setProperty('--search-origin-x', x + 'px');
		searchBar.style.setProperty('--search-origin-y', y + 'px');
	}
	function updateSplitSearchTrigger() {
		if (!splitSearch) return;
		const passed = splitSearch.getBoundingClientRect().bottom <= searchHeader.getBoundingClientRect().bottom;
		const docked = passed || searchIsOpen();
		if (!docked && document.activeElement === searchTrigger) focusSearch(splitInput());
		searchTrigger.classList.toggle('is-docked', docked);
		searchTrigger.inert = !docked;
	}
	if (splitSearch) {
		let dockFrame = 0;
		function scheduleSearchDock() {
			if (dockFrame) return;
			dockFrame = requestAnimationFrame(() => {
				dockFrame = 0;
				updateSplitSearchTrigger();
			});
		}
		window.addEventListener('scroll', scheduleSearchDock, { passive: true });
		window.addEventListener('resize', scheduleSearchDock);
		window.addEventListener('pageshow', scheduleSearchDock);
		updateSplitSearchTrigger();
		const closeSplitSearch = bindLiveSearch(splitSearch);
		splitSearch.addEventListener('keydown', event => {
			if (event.key !== 'Escape') return;
			closeSplitSearch();
			focusSearch(splitInput());
		});
		splitSearch.addEventListener('focusout', event => {
			if (!splitSearch.contains(event.relatedTarget)) closeSplitSearch();
		});
		document.addEventListener('pointerdown', event => {
			if (!splitSearch.contains(event.target)) closeSplitSearch();
		});
	}

	function setSearch(open, restoreFocus = false) {
		const header = searchHeader;
		searchTrigger.setAttribute('aria-expanded', String(open));
		searchTrigger.setAttribute('aria-label', open ? searchTrigger.dataset.labelClose : searchLabel);
		switchIcon(triggerIcon, open ? 'close' : 'search');
		otherBarControls.forEach(element => { element.inert = open; });
		if (open) {
			searchBar.hidden = false;
			searchBar.inert = false;
			header.classList.remove('is-search-closing');
			header.classList.add('is-search-open');
			if (!reducedMotion.matches) setSearchOrigin();
			const input = liveInput();
			focusSearch(input);
			if (input.value.trim()) input.dispatchEvent(new Event('input', { bubbles: true }));
			return;
		}

		header.classList.remove('is-search-open');
		header.classList.add('is-search-closing');
		searchBar.inert = true;
		if (restoreFocus) searchTrigger.focus({ preventScroll: true });
		updateSplitSearchTrigger();
		closeLiveSearch();
		const finish = () => {
			if (searchIsOpen()) return;
			searchBar.hidden = true;
			header.classList.remove('is-search-closing');
		};
		const closing = searchBar.getAnimations?.().find(animation => ['bai-search-exit', 'bai-search-view-exit'].includes(animation.animationName));
		if (reducedMotion.matches || !closing) finish();
		else closing.finished.then(finish, finish);
	}

	searchTrigger.addEventListener('click', event => {
		if (event.ctrlKey || event.metaKey || event.altKey || event.shiftKey) return;
		if (searchIsOpen()) {
			event.preventDefault();
			setSearch(false, true);
			return;
		}
		if (!navigator.onLine || window.baiglassOfflineMode === true) {
			event.preventDefault();
			toast(options.strings.offline);
			return;
		}
		event.preventDefault();
		setSearch(true);
	});
	document.addEventListener('keydown', event => {
		if (event.key === 'Escape' && searchTrigger.getAttribute('aria-expanded') === 'true') {
			event.preventDefault();
			setSearch(false, true);
		}
	});
	document.addEventListener('focusin', event => {
		if (searchIsOpen() && !isSearchControl(event.target)) setSearch(false);
	});
	document.addEventListener('pointerdown', event => {
		if (searchIsOpen() && !isSearchControl(event.target)) setSearch(false, searchBar.contains(document.activeElement));
	});

	function focusSearch(input) {
		const control = input.shadowRoot?.querySelector('[part="input"]') || input;
		control.focus({ preventScroll: true });
	}

	function bindLiveSearch(container) {
		const searchPanel = container.querySelector('[data-search-panel]');
		const status = searchPanel.querySelector('[data-search-status]');
		const results = searchPanel.querySelector('[data-search-results]');
		let timer;
		let request;
		function close() {
			clearTimeout(timer);
			request?.abort();
			searchPanel.hidden = true;
			results.replaceChildren();
			status.textContent = '';
		}
		if (!options.search) return close;
		container.addEventListener('input', event => {
			if (!event.target.matches('[name="s"]')) return;
			const term = event.target.value.trim().slice(0, 100);
			if (!term || !navigator.onLine || window.baiglassOfflineMode === true) {
				close();
				return;
			}
			clearTimeout(timer);
			request?.abort();
			if (searchPanel.hidden) status.textContent = options.strings.searching;
			searchPanel.hidden = false;
			timer = setTimeout(async () => {
				request = new AbortController();
				const signal = request.signal;
				const url = new URL(options.search);
				url.searchParams.set('q', term);
				try {
					const response = await fetch(url, { signal });
					if (!response.ok) throw new Error();
					const matches = await response.json();
					if (signal.aborted) return;
					results.replaceChildren();
					status.textContent = matches.length ? '' : options.strings.empty;
					matches.forEach(match => {
						const row = document.createElement('li');
						const link = document.createElement('a');
						const description = document.createElement('small');
						link.href = match.url;
						link.textContent = match.title;
						description.textContent = match.excerpt;
						link.append(description);
						row.append(link);
						results.append(row);
					});
				} catch {
					if (!signal.aborted) {
						results.replaceChildren();
						status.textContent = options.strings.searchError;
					}
				}
			}, 220);
		});
		return close;
	}

	window.BaiGlassShell = { closeDialog, toast, updateSplitSearchTrigger, motionTiming, switchIcon };
})();
