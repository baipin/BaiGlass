(($) => {
	'use strict';


	const photoRequests = new Map();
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
			if (!photoRequests.has(baiPhotoSwatch)) {
				const request = Promise.all([
					import(baiPhotoModule),
					window.mdui || import('./vendor/mdui/mdui.global.js'),
				]).then(([{ samplePhoto }]) => samplePhoto(baiPhotoSwatch, window.mdui));
				photoRequests.set(baiPhotoSwatch, request);
			}
			photoRequest = photoRequests.get(baiPhotoSwatch).then(color => {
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
