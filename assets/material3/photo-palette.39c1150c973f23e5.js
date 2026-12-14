export async function samplePhoto(url, material, source) {
	let image = source;
	if (!source || new URL(url).origin !== location.origin) {
		image = new Image();
		image.crossOrigin = 'anonymous';
		image.fetchPriority = 'low';
		image.src = url;
	}
	await image.decode();

	// Bound MDUI's quantization cost independently of the cover's size.
	const scale = Math.min(1, 48 / Math.max(image.naturalWidth, image.naturalHeight));
	const canvas = document.createElement('canvas');
	canvas.width = Math.max(1, Math.round(image.naturalWidth * scale));
	canvas.height = Math.max(1, Math.round(image.naturalHeight * scale));
	canvas.getContext('2d').drawImage(image, 0, 0, canvas.width, canvas.height);
	const sample = new Image();
	sample.src = canvas.toDataURL();
	await sample.decode();
	return material.getColorFromImage(sample);
}
