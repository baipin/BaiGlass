(($) => {
	'use strict';


	let materialRequest;
	function loadMaterial() {
		return materialRequest ||= (window.mdui ? Promise.resolve(window.mdui)
			: import('./vendor/mdui/mdui.global.js').then(() => window.mdui))
			.catch(error => { materialRequest = null; throw error; });
	}

	const photoRequests = new Map();
	function loadPhotoColor(url, module) {
		if (!photoRequests.has(url)) {
			const request = Promise.all([import(module), loadMaterial()])
				.then(([{ samplePhoto }, material]) => samplePhoto(url, material))
				.catch(error => { photoRequests.delete(url); throw error; });
			photoRequests.set(url, request);
		}
		return photoRequests.get(url);
	}
	document.querySelectorAll('[data-bai-color-select]').forEach(control => {
		const select = control.querySelector('select');
		const swatch = control.querySelector('.bai-color-swatch');
		const { baiPhotoSwatch, baiPhotoModule, baiPhotoFallback } = swatch.dataset;
		let photoColor = baiPhotoFallback;
		let photoRequest;

		function renderSwatch() {
			const color = select.value === 'dynamic' ? photoColor : select.value;
			swatch.hidden = !/^#[a-f\d]{6}$/i.test(color);
			if (!swatch.hidden) swatch.style.setProperty('--bai-swatch', color);
		}

		function updateSwatch() {
			renderSwatch();
			if (select.value !== 'dynamic' || !baiPhotoSwatch || photoRequest) return;
			photoRequest = loadPhotoColor(baiPhotoSwatch, baiPhotoModule).then(color => {
				photoColor = color;
				renderSwatch();
			}).catch(() => {});
		}

		select.addEventListener('change', updateSwatch);
		updateSwatch();
	});

	const tabList = document.querySelector('[data-bai-settings-tabs]');
	if (tabList) {
		const tabs = [...tabList.querySelectorAll('[data-bai-tab]')];
		const panels = new Map([...document.querySelectorAll('[data-bai-settings-panel]')]
			.map(panel => [panel.dataset.baiSettingsPanel, panel]));

		tabList.setAttribute('role', 'tablist');
		tabs.forEach(tab => {
			const panel = panels.get(tab.dataset.baiTab);
			tab.setAttribute('role', 'tab');
			tab.setAttribute('aria-controls', panel.id);
			tab.removeAttribute('aria-current');
			panel.setAttribute('role', 'tabpanel');
			panel.setAttribute('aria-labelledby', tab.id);
		});

		function showTab(active) {
			const oldPanel = document.activeElement?.closest('[data-bai-settings-panel]');
			tabs.forEach(tab => {
				const selected = tab === active;
				tab.classList.toggle('nav-tab-active', selected);
				tab.setAttribute('aria-selected', String(selected));
				tab.tabIndex = selected ? 0 : -1;
				panels.get(tab.dataset.baiTab).hidden = !selected;
			});
			if (oldPanel?.hidden || tabList.contains(document.activeElement)) active.focus();
		}

		function syncTabs() {
			const url = new URL(window.location.href);
			const key = url.searchParams.get('tab');
			showTab(tabs.find(tab => tab.dataset.baiTab === key)
				|| tabs.find(tab => tab.dataset.baiTab === tabList.dataset.defaultTab));
		}

		function openTab(tab) {
			if (tab.getAttribute('aria-selected') === 'true') return;
			showTab(tab);
			window.history.pushState(null, '', tab.href);
		}

		tabList.addEventListener('click', event => {
			const tab = event.target.closest('[data-bai-tab]');
			if (!tab || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
			event.preventDefault();
			openTab(tab);
		});
		tabList.addEventListener('keydown', event => {
			const index = tabs.indexOf(event.target);
			const direction = getComputedStyle(tabList).direction === 'rtl' ? -1 : 1;
			let next;
			switch (event.key) {
				case 'ArrowLeft': next = index - direction; break;
				case 'ArrowRight': next = index + direction; break;
				case 'Home': next = 0; break;
				case 'End': next = tabs.length - 1; break;
				default: return;
			}
			event.preventDefault();
			openTab(tabs[(next + tabs.length) % tabs.length]);
		});
		window.addEventListener('popstate', syncTabs);
		syncTabs();
	}

	if ($.fn.wpColorPicker) $('.bai-color').wpColorPicker();

	const builder = document.querySelector('[data-bai-palette]');
	if (builder) {
		const form = builder.closest('form');
		const source = form.querySelector('#baiglass-color_source');
		const accentSource = form.querySelector('#baiglass-accent_source');
		const preset = form.querySelector('#baiglass-color');
		const accentPreset = form.querySelector('#baiglass-accent');
		const custom = form.querySelector('#baiglass-custom_color');
		const customAccent = form.querySelector('#baiglass-custom_accent');
		const primary = builder.querySelector('[data-palette-primary]');
		const accent = builder.querySelector('[data-palette-accent]');
		const preview = builder.querySelector('[data-palette-preview]');
		const suggest = builder.querySelector('[data-palette-suggest]');
		const status = builder.querySelector('[data-palette-status]');
		const isHex = value => typeof value === 'string' && /^#[a-f0-9]{6}$/i.test(value);
		const pickedColor = (mode, own, fallback) => {
			if (mode.value === 'custom') {
				const color = own.value.trim();
				if (isHex(color)) return color;
				if (/^#[a-f0-9]{3}$/i.test(color)) return '#' + [...color.slice(1)].map(char => char + char).join('');
			}
			return fallback.value;
		};
		let previewRequest;

		function renderPalette() {
			if (!window.mdui?.setColorScheme) return;
			window.mdui.setColorScheme(primary.value, {
				target: preview,
				customColors: [{ name: 'secondary', value: accent.value }],
			});
			suggest.disabled = false;
		}

		builder.addEventListener('toggle', () => {
			if (!builder.open) return;
			if (!previewRequest) {
				primary.value = pickedColor(source, custom, preset);
				accent.value = pickedColor(accentSource, customAccent, accentPreset);
				previewRequest = loadMaterial().catch(error => { previewRequest = null; throw error; });
			}
			previewRequest.then(renderPalette).catch(() => { status.textContent = builder.dataset.previewError; });
		});
		let paletteRevision = 0;
		for (const input of [primary, accent]) input.addEventListener('input', () => {
			paletteRevision++;
			status.textContent = '';
			renderPalette();
		});

		function matchingAccent() {
			const value = getComputedStyle(preview).getPropertyValue('--mdui-color-tertiary-light').trim();
			const channels = value.split(',').map(channel => Number(channel.trim()));
			if (channels.length !== 3 || !channels.every(channel => Number.isInteger(channel) && channel >= 0 && channel <= 255)) return '';
			return '#' + channels.map(channel => channel.toString(16).padStart(2, '0')).join('');
		}

		suggest.addEventListener('click', () => {
			const color = matchingAccent();
			if (!color) return;
			paletteRevision++;
			status.textContent = '';
			accent.value = color;
			renderPalette();
		});

		builder.querySelector('[data-palette-photo]').addEventListener('click', async event => {
			const button = event.currentTarget;
			const { photoUrl, photoModule, photoLoading, photoSuccess, photoError } = builder.dataset;
			if (!photoUrl) {
				status.textContent = photoError;
				return;
			}
			const revision = ++paletteRevision;
			button.disabled = true;
			status.textContent = photoLoading;
			try {
				const seed = await loadPhotoColor(photoUrl, photoModule);
				if (revision !== paletteRevision) return;
				if (!isHex(seed)) throw new Error('Invalid photo color');
				window.mdui.setColorScheme(seed, { target: preview });
				const color = matchingAccent();
				if (!color) throw new Error('Invalid accent color');
				primary.value = seed;
				accent.value = color;
				renderPalette();
				status.textContent = photoSuccess;
			} catch {
				if (revision === paletteRevision) status.textContent = photoError;
			} finally {
				button.disabled = false;
			}
		});

		builder.querySelector('[data-palette-import]').addEventListener('change', async event => {
			const file = event.target.files[0];
			if (!file) return;
			const revision = ++paletteRevision;
			try {
				if (file.size > 1024 * 1024) throw new Error('Palette file is too large');
				const data = JSON.parse(await file.text());
				if (revision !== paletteRevision) return;
				const main = data?.coreColors?.primary || data?.seed || data?.schemes?.light?.primary;
				const secondary = data?.coreColors?.tertiary || data?.coreColors?.secondary
					|| data?.schemes?.light?.tertiary || data?.schemes?.light?.secondary;
				if (!isHex(main) || !isHex(secondary)) throw new Error('Invalid palette colors');
				primary.value = main;
				accent.value = secondary;
				renderPalette();
				status.textContent = '';
			} catch {
				if (revision === paletteRevision) status.textContent = builder.dataset.importError;
			} finally {
				event.target.value = '';
			}
		});

		builder.querySelector('[data-palette-apply]').addEventListener('click', () => {
			paletteRevision++;
			for (const [mode, input, color] of [[source, custom, primary.value], [accentSource, customAccent, accent.value]]) {
				mode.value = 'custom';
				mode.dispatchEvent(new Event('change', { bubbles: true }));
				if ($.fn.wpColorPicker) $(input).wpColorPicker('color', color);
				input.value = color;
				input.dispatchEvent(new Event('change', { bubbles: true }));
			}
			status.textContent = builder.dataset.applied;
		});
	}

	document.querySelectorAll('[data-bai-setting-source]').forEach(row => {
		const id = 'baiglass-' + row.dataset.baiSettingSource;
		const source = document.getElementById(id + '-choices') || document.getElementById(id);
		const allowed = row.dataset.baiSettingValues.split(' ');
		const refresh = () => {
			const value = source.matches('select') ? source.value : source.querySelector(':checked')?.value;
			row.hidden = !allowed.includes(value);
		};
		source.addEventListener('change', refresh);
		refresh();
	});
	document.querySelectorAll('[data-footer-picker]').forEach(picker => {
		const target = document.getElementById(picker.dataset.target);
		if (!target) return;
		picker.querySelectorAll('[data-footer-icon]').forEach(button => button.addEventListener('click', () => {
			const key = button.dataset.footerIcon;
			const start = target.selectionStart ?? target.value.length;
			const qqPlaceholder = 'YOUR_QQ_NUMBER';
			const href = key === 'qq' ? 'https://wpa.qq.com/msgrd?v=3&amp;uin=' + qqPlaceholder + '&amp;site=qq&amp;menu=yes' : '#';
			const qq = key === 'qq' ? ' data-bai-qq' : '';
			const html = '<a class="footer-social" href="' + href + '"' + qq + '><span class="bai-sn-' + key + '"></span></a>';
			target.setRangeText(html, start, target.selectionEnd ?? start, 'end');
			target.dispatchEvent(new Event('input', { bubbles: true }));
			target.focus();
			if (qq) {
				const offset = start + html.indexOf(qqPlaceholder);
				target.setSelectionRange(offset, offset + qqPlaceholder.length);
			}
		}));
	});

	document.querySelectorAll('[data-bai-media]').forEach(control => {
		const url = control.querySelector('input');
		const preview = control.querySelector('img');
		const choose = control.querySelector('[data-bai-choose]');
		const clear = control.querySelector('[data-bai-clear]');
		let frame;

		function updateImage() {
			preview.hidden = !url.value;
			clear.hidden = !url.value;
			if (url.value) preview.src = url.value;
			else preview.removeAttribute('src');
		}

		choose.addEventListener('click', () => {
			if (!frame) {
				frame = wp.media({ library: { type: 'image' }, multiple: false });
				frame.on('select', () => {
					const selected = frame.state().get('selection').first();
					if (!selected) return;
					url.value = selected.get('url');
					updateImage();
				});
			}
			frame.open();
		});

		clear.addEventListener('click', () => {
			url.value = '';
			updateImage();
			choose.focus();
		});
	});

	const contacts = document.querySelector('[data-bai-contacts]');
	if (!contacts) return;
	const rows = contacts.querySelector('[data-bai-contact-rows]');
	const template = contacts.querySelector('template');
	const add = contacts.querySelector('[data-bai-add-contact]');
	let index = rows.children.length;
	function syncContacts() {
		const setting = contacts.dataset.baiSetting;
		if (!setting || !window.wp?.customize) return;
		const value = [...rows.querySelectorAll('[data-bai-contact]')].map(row =>
			Object.fromEntries([...row.querySelectorAll('[data-contact-field]')].map(field => [field.dataset.contactField, field.value]))
		);
		wp.customize(setting, model => model.set(value));
	}
	rows.addEventListener('input', syncContacts);
	rows.addEventListener('change', syncContacts);

	function updateAdd() {
		add.disabled = rows.children.length >= 32;
	}
	updateAdd();

	add.addEventListener('click', () => {
		const row = template.content.cloneNode(true);
		row.querySelectorAll('[name]').forEach(field => { field.name = field.name.replace('__index__', index); });
		rows.append(row);
		rows.lastElementChild.querySelector('select').focus();
		index += 1;
		updateAdd();
		syncContacts();
	});

	rows.addEventListener('click', event => {
		const remove = event.target.closest('[data-bai-remove-contact]');
		if (!remove) return;
		remove.closest('[data-bai-contact]').remove();
		updateAdd();
		syncContacts();
		add.focus();
	});
})(jQuery);
