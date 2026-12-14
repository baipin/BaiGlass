import { createHash } from 'node:crypto';
import { readFile, readdir, unlink, writeFile } from 'node:fs/promises';
import { dirname, basename } from 'node:path';
import { fileURLToPath } from 'node:url';

const theme = new URL('../', import.meta.url);
const assets = ['assets/shell.js', 'assets/theme.js', 'assets/settings.css', 'assets/material-symbols.css', 'assets/material3/components.css', 'assets/material3/photo-palette.js', 'assets/settings.js', 'assets/map.js', 'assets/map.css', 'assets/blocks.js', 'assets/vendor/emoji.json', 'assets/vendor/leaflet/natural-earth-places.json'];
const manifest = {};

for (const asset of assets) {
	const input = new URL(asset, theme);
	const contents = await readFile(input);
	const hash = createHash('sha256').update(contents).digest('hex').slice(0, 16);
	const parts = asset.match(/^(.*)\.(css|js|json)$/);
	const generated = parts[1] + '.' + hash + '.' + parts[2];
	const target = new URL(generated, theme);
	await writeFile(target, contents);
	manifest[asset] = generated;
	const dir = dirname(fileURLToPath(input));
	const stem = basename(parts[1]);
	const stalePattern = new RegExp('^' + stem + '\\.[a-f0-9]{16}\\.' + parts[2] + '$');
	for (const file of await readdir(dir)) {
		if (file !== basename(generated) && stalePattern.test(file)) {
			await unlink(new URL(file, input));
		}
	}
}
await writeFile(new URL('assets/manifest.json', theme), JSON.stringify(manifest, null, 2) + '\n');
