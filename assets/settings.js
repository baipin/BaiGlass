(($) => {
	'use strict';

	if ($.fn.wpColorPicker) $('.bai-color').wpColorPicker();

	document.querySelectorAll('[data-bai-setting-source]').forEach(row => {
		const source = document.getElementById('baiglass-' + row.dataset.baiSettingSource);
		const allowed = row.dataset.baiSettingValues.split(' ');
		const refresh = () => {
			const value = source.matches('select') ? source.value : source.querySelector(':checked')?.value;
			row.hidden = !allowed.includes(value);
		};
		source.addEventListener('change', refresh);
		refresh();
	});
	const overlay = document.querySelector('[data-bai-photo-overlay]');
	if (overlay) {
		const home = document.getElementById('baiglass-home');
		const enabled = document.getElementById('baiglass-photo_intro-choices');
		const position = document.getElementById('baiglass-photo_intro_position');
		const splitPosition = document.getElementById('baiglass-photo_intro_split_position');
		const refreshOverlay = () => {
			const layout = home.querySelector(':checked')?.value;
			const floats = layout === 'split' ? splitPosition.value !== 'feed-top' : position.value === 'overlay';
			overlay.hidden = enabled.querySelector(':checked')?.value !== '1' || layout === 'plain' || !floats;
		};
		[home, enabled, position, splitPosition].forEach(control => control.addEventListener('change', refreshOverlay));
		refreshOverlay();
	}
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
