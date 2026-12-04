import { M3Animator, drawIndicator, getMorphedShape, getShapes, setupCanvas } from './index-1.0.5.js';

// Prepare the morph geometry as soon as the module loads, before a button is pressed.
getShapes();

export function mountIndicator(canvas, visibility = canvas) {
	const view = canvas.ownerDocument.defaultView;
	const reducedMotion = view.matchMedia('(prefers-reduced-motion: reduce)');
	let frame;
	let context;
	let size;

	function sync() {
		view.cancelAnimationFrame(frame);
		if (visibility.hidden || !canvas.isConnected) return;
		if (!context) {
			size = canvas.offsetWidth;
			if (!size || !canvas.getContext('2d')) return;
			context = setupCanvas(canvas, size);
		}
		const animator = new M3Animator();
		const paint = { color: view.getComputedStyle(canvas).color };
		function draw(now) {
			if (visibility.hidden || !canvas.isConnected) return;
			if (!reducedMotion.matches) animator.update(now);
			const { morph, rotation } = animator.getState();
			drawIndicator(context, size, getMorphedShape(morph), rotation, paint);
			canvas.dataset.ready = '';
			if (!reducedMotion.matches) frame = view.requestAnimationFrame(draw);
		}
		draw(view.performance.now());
	}

	const observer = new MutationObserver(sync);
	observer.observe(visibility, { attributes: true, attributeFilter: ['hidden'] });
	observer.observe(canvas.ownerDocument.documentElement, { attributes: true, attributeFilter: ['data-appearance'] });
	reducedMotion.addEventListener('change', sync);
	sync();
	return () => {
		observer.disconnect();
		reducedMotion.removeEventListener('change', sync);
		view.cancelAnimationFrame(frame);
	};
}
