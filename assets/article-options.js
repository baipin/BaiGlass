jQuery(function ($) {
	$('.bai-article-color').each(function () {
		$(this).wpColorPicker();
		const label = this.labels?.[0];
		const button = this.closest('.wp-picker-container')?.querySelector('.wp-color-result');
		if (label && button) button.setAttribute('aria-label', label.textContent.trim());
	});
	document.querySelectorAll('[data-signature-pad]').forEach(pad => {
		const canvas = pad.querySelector('canvas');
		const input = pad.querySelector('input');
		const context = canvas.getContext('2d');
		let pointer;
		function save() {
			if (pad.dataset.signatureSetting && window.wp?.customize) {
				wp.customize(pad.dataset.signatureSetting, setting => setting.set(input.value));
			}
		}
		context.lineCap = 'round';
		context.lineJoin = 'round';
		context.lineWidth = 3;
		if (input.value) context.stroke(new Path2D(input.value));
		function record(command, x, y) {
			const segment = command + x + ' ' + y + ' ';
			if (input.value.length + segment.length > 48000) return false;
			input.value += segment;
			return true;
		}
		function point(event) {
			const bounds = canvas.getBoundingClientRect();
			return [
				Math.max(0, Math.min(canvas.width, Math.round((event.clientX - bounds.left) * canvas.width / bounds.width))),
				Math.max(0, Math.min(canvas.height, Math.round((event.clientY - bounds.top) * canvas.height / bounds.height))),
			];
		}
		canvas.addEventListener('pointerdown', event => {
			if (pointer !== undefined || event.button !== 0) return;
			const [x, y] = point(event);
			if (!record('M', x, y)) return;
			pointer = event.pointerId;
			canvas.setPointerCapture(pointer);
			context.beginPath();
			context.moveTo(x, y);
		});
		canvas.addEventListener('pointermove', event => {
			if (pointer !== event.pointerId) return;
			const [x, y] = point(event);
			if (!record('L', x, y)) return;
			context.lineTo(x, y);
			context.stroke();
			context.beginPath();
			context.moveTo(x, y);
		});
		canvas.addEventListener('lostpointercapture', event => {
			if (pointer !== event.pointerId) return;
			pointer = undefined;
			save();
		});
		pad.querySelector('[data-signature-clear]').addEventListener('click', () => {
			context.clearRect(0, 0, canvas.width, canvas.height);
			input.value = '';
			save();
		});
	});
});
