#!/usr/bin/env python3
"""Build separate theme and companion plugin archives for WordPress.org."""
import argparse
import json
from pathlib import Path
import re
from tempfile import TemporaryDirectory
from zipfile import ZIP_DEFLATED, ZipFile

ROOT = Path(__file__).resolve().parents[1]
CONTENT_PHP = ('inc/blocks.php', 'inc/shortcodes.php', 'inc/legacy-blocks.php')
GITHUB_ONLY_LOADERS = ('inc/github-updates.php', 'inc/github-extras.php')
GITHUB_ONLY_FILES = GITHUB_ONLY_LOADERS + ('assets/visitor-map.js', 'assets/visitor-map.css')
MAP_FEATURE_PHP = ('inc/map-data.php', 'inc/map-admin.php')
BLOCK_SCRIPT = 'assets/blocks.js'
EDITOR_STYLE = 'assets/blocks-editor.css'
FINGERPRINT = re.compile(r'\.[a-f0-9]{16}\.(css|js|json)$')


def source_files(manifest):
    generated = set(manifest.values())
    for source, asset in manifest.items():
        if source != asset and (ROOT / source).read_bytes() != (ROOT / asset).read_bytes():
            raise ValueError(f'Stale generated asset for {source}. Run node scripts/build-assets.mjs.')

    for name in ('readme.txt', 'screenshot.jpg', 'style.css'):
        yield Path(name)
    for file in sorted(ROOT.glob('*.php')):
        yield file.relative_to(ROOT)
    for directory in ('assets', 'inc', 'languages', 'template-parts', 'templates'):
        for file in sorted((ROOT / directory).rglob('*')):
            if file.is_file():
                path = file.relative_to(ROOT)
                name = path.as_posix()
                if name in generated or (name not in manifest and not FINGERPRINT.search(path.name)):
                    yield path


def copy(source, destination):
    destination.parent.mkdir(parents=True, exist_ok=True)
    destination.write_bytes(source.read_bytes())


def pack(folder, target):
    pending = target.with_suffix('.zip.pending')
    with ZipFile(pending, 'w', ZIP_DEFLATED) as bundle:
        for file in sorted(folder.rglob('*')):
            if file.is_file():
                bundle.write(file, file.relative_to(folder.parent).as_posix())
    with ZipFile(pending) as bundle:
        assert bundle.testzip() is None
    pending.replace(target)


def apply_directory_review_changes(theme):
    replacements = {
        'inc/comments.php': [(
            "esc_html__( 'Save my name, email, and website in this browser for the next time I comment.', 'default' )",
            "esc_html__( 'Save my name, email, and website in this browser for the next time I comment.', 'baiglass' )",
        )],
        'inc/settings-admin.php': [
            (f'href="{url}"', f'href="<?php echo esc_url( \'{url}\' ); ?>"')
            for url in (
                'https://fonts.google.com/icons?icon.set=Material+Symbols',
                'https://www.mdui.org/zh-cn/docs/2/components/icon',
            )
        ],
        'footer.php': [(
            'href="https://beian.miit.gov.cn/"',
            'href="<?php echo esc_url( \'https://beian.miit.gov.cn/\' ); ?>"',
        )],
    }
    for name, changes in replacements.items():
        file = theme / name
        text = file.read_text(encoding='utf-8')
        for old, new in changes:
            if text.count(old) != 1:
                raise ValueError(f'Expected one occurrence of {old} in {name}')
            text = text.replace(old, new)
        file.write_bytes(text.encode('utf-8'))


def build(output, release=False):
    output.mkdir(parents=True, exist_ok=True)
    headers = (ROOT / 'style.css').read_text(encoding='utf-8')
    version = re.search(r'^Version: (\d+(?:\.\d+)+)$', headers, re.M)[1]
    tested = re.search(r'^Tested up to: (\d+\.\d+)$', headers, re.M)[1]
    with TemporaryDirectory(prefix='baiglass-org-', dir=output) as temp:
        theme = Path(temp) / 'baiglass'
        plugin = Path(temp) / 'baiglass-content'
        source_manifest = json.loads((ROOT / 'assets/manifest.json').read_text(encoding='utf-8'))
        blocks_script = source_manifest.get(BLOCK_SCRIPT, BLOCK_SCRIPT)
        editor_assets = (blocks_script, EDITOR_STYLE)
        files = tuple(source_files(source_manifest))
        for relative in files:
            name = relative.as_posix()
            if name not in CONTENT_PHP + MAP_FEATURE_PHP + editor_assets + GITHUB_ONLY_FILES:
                copy(ROOT / relative, theme / relative)
        copy(ROOT / 'LICENSE', theme / 'assets/LICENSE-baiglass.txt')
        copy(ROOT / 'wordpress-org/screenshot.jpg', theme / 'screenshot.jpg')
        functions = theme / 'functions.php'
        text = functions.read_text(encoding='utf-8')
        for name in CONTENT_PHP + MAP_FEATURE_PHP:
            indent = "\t" if name == "inc/map-admin.php" else ""
            line = f"{indent}require_once get_theme_file_path( '{name}' );\n"
            if text.count(line) != 1:
                raise ValueError(f'Expected one bundled loader for {name}')
            text = text.replace(line, '')
        anchor = "require_once get_theme_file_path( 'inc/settings.php' );"
        if text.count(anchor) != 1:
            raise ValueError('Could not mark WordPress.org edition')
        text = text.replace(anchor, "define( 'BAIGLASS_WORDPRESS_ORG', true );\n\n" + anchor)
        for name in GITHUB_ONLY_LOADERS:
            loader = f"require_once get_template_directory() . '/{name}';\n"
            if text.count(loader) != 1:
                raise ValueError(f'Expected one GitHub-only loader for {name}')
            text = text.replace(loader, '')
        functions.write_bytes(text.encode('utf-8'))
        theme_style = theme / 'style.css'
        submitted_headers, removed = re.subn(r'^Update URI: .+\n', '', headers, count=1, flags=re.M)
        if removed != 1:
            raise ValueError('Expected one GitHub Update URI header')
        author_comment_style = (
            '\n/* Distinguish comments written by the author of the post. */\n'
            '.comment-list .bypostauthor > .comment-body .comment-author-name { color: var(--primary); font-weight: 700; }\n'
        )
        theme_style.write_bytes((submitted_headers + author_comment_style).encode('utf-8'))
        apply_directory_review_changes(theme)
        theme_manifest = theme / 'assets/manifest.json'
        fingerprints = json.loads(theme_manifest.read_text(encoding='utf-8'))
        fingerprints.pop(BLOCK_SCRIPT, None)
        theme_manifest.write_text(json.dumps(fingerprints, indent=2) + '\n', encoding='utf-8')
        with (theme / 'readme.txt').open('ab') as readme:
            readme.write(b'\n== Companion plugin ==\n\nInstall BaiGlass Content separately to render custom blocks and shortcodes.\nhttps://wordpress.org/plugins/baiglass-content/\n')

        plugin_source = ROOT / 'wordpress-org' / 'companion'
        for file in sorted(plugin_source.rglob('*')):
            if file.is_file():
                copy(file, plugin / file.relative_to(plugin_source))
        for name in CONTENT_PHP + MAP_FEATURE_PHP + editor_assets + ('LICENSE',):
            copy(ROOT / name, plugin / name)
        for catalog in (ROOT / 'languages').glob('*.mo'):
            copy(catalog, plugin / 'languages' / f'baiglass-content-{catalog.stem}.mo')
        for name in CONTENT_PHP + MAP_FEATURE_PHP:
            file = plugin / name
            text = file.read_text(encoding='utf-8').replace("'baiglass' )", "'baiglass-content' )")
            if name == 'inc/blocks.php':
                text = text.replace("$version = wp_get_theme( get_template() )->get( 'Version' );", '$version = BAIGLASS_CONTENT_VERSION;')
                text = text.replace("baiglass_asset_uri( 'assets/blocks.js' )", f"plugins_url( '{blocks_script}', BAIGLASS_CONTENT_FILE )")
                text = text.replace("get_theme_file_uri( 'assets/", "plugins_url( 'assets/")
                text = text.replace(f"plugins_url( '{EDITOR_STYLE}' )", f"plugins_url( '{EDITOR_STYLE}', BAIGLASS_CONTENT_FILE )")
            if name == 'inc/shortcodes.php':
                text = text.replace("""		add_shortcode( 'mdx_' . $name, $callback );""", """		if ( ! shortcode_exists( 'mdx_' . $name ) ) {
			add_shortcode( 'mdx_' . $name, $callback );
		}""")
                for helper in ('icon', 'social_icon', 'title', 'excerpt', 'setting'):
                    text = text.replace(f'baiglass_{helper}(', f'baiglass_content_{helper}(')
            file.write_bytes(text.encode('utf-8'))
        entry = plugin / 'baiglass-content.php'
        entry.write_bytes(entry.read_text(encoding='utf-8').replace('@VERSION@', version).encode('utf-8'))
        plugin_readme = plugin / 'readme.txt'
        text = plugin_readme.read_text(encoding='utf-8')
        plugin_readme.write_bytes(text.replace('@VERSION@', version).replace('@TESTED@', tested).encode('utf-8'))
        if release:
            pack(theme, output / 'BaiGlass-WordPress.org.zip')
            pack(plugin, output / 'BaiGlass-Content.zip')
            ordinary = Path(temp) / 'ordinary' / 'baiglass'
            for relative in files:
                if relative.name != 'readme.txt':
                    copy(ROOT / relative, ordinary / relative)
            copy(ROOT / 'LICENSE', ordinary / 'assets/LICENSE-baiglass.txt')
            pack(ordinary, output / 'BaiGlass.zip')
        else:
            pack(theme, output / 'baiglass.zip')
            pack(plugin, output / 'baiglass-content.zip')


if __name__ == '__main__':
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument('--output', type=Path, default=Path(__file__).with_name('dist'))
    parser.add_argument('--release', action='store_true', help='Build all three repository installation packages')
    args = parser.parse_args()
    build(args.output.resolve(), args.release)
