# BaiGlass

[简体中文](README.md) · [繁體中文](README.zh-TW.md) · **English**

BaiGlass is an open-source WordPress theme for blogs, photography, and long-form publishing. It combines Material Design 3 components with optional Liquid Glass photo overlays. [Live demo](https://baipin.pw/) · [Latest release](https://github.com/baipin/BaiGlass/releases/latest) · [User guide in Simplified Chinese](docs/usage.md) · [Changelog](CHANGELOG.md)

![BaiGlass homepage preview](screenshot.jpg)

## Installation

BaiGlass 1.18.19 requires WordPress 6.5 or later and PHP 7.4 or later.

| Edition | Download | Updates |
| --- | --- | --- |
| GitHub | `BaiGlass.zip` includes editor blocks and shortcodes | GitHub Releases and the WordPress update screen |
| WordPress.org | `BaiGlass-WordPress.org.zip` and the `BaiGlass-Content.zip` companion plugin | WordPress.org directory |

Upload the theme under **Appearance → Themes → Add New → Upload Theme**. Activate BaiGlass, then assign menus and widgets under **Appearance**. For the WordPress.org edition, install and activate BaiGlass Content for blocks and shortcodes. [Companion plugin](https://wordpress.org/plugins/baiglass-content/)

## Features and setup

- Set the homepage photo, its caption, and the layout in **BaiGlass → Homepage appearance**. Two-column mode supports a standalone caption at the top of the right column.
- Configure masonry or grid cards, post metadata, numbered pages, or Load more under **Article lists**.
- Set primary, accent, and header colors independently. Light, dark, system, and OLED options are available under **Theme colors**.
- Assign widgets to the homepage sidebar and right drawer in **Appearance → Widgets**. Inner pages can share homepage widgets, use their own drawer, or hide it.
- Configure article covers, reading width, table of contents, and signatures. The editor also offers appearance and signature overrides for individual posts and pages.
- Select the Article, Link, Tag cloud, or Article timeline template for standalone pages. Add content using BaiGlass editor blocks or `bai_` shortcodes. [Shortcodes and widgets](docs/usage.md)
- Built-in icons use the bundled Material Symbols Outlined v2.985 font. Add named icons to navigation, article end notes, or the footer. [Icon guide](docs/usage.md#为导航文末信息或页脚添加图标)
- Comments support Markdown preview, emoji, and optional email notifications. Configure mail delivery in WordPress or an SMTP plugin.

## Privacy and development

The GitHub edition registers a random installation ID. The service stores its SHA-256 hash for deduplication. The hosting provider may log the requesting server’s IP. Set `BAIGLASS_DISABLE_INSTALLATION_COUNT` to `true` in `wp-config.php` to opt out. [Installation count service](services/install-count)

Use Node.js and Python 3.9 or later to build a development checkout. [WordPress.org packaging](wordpress-org/README.md)

~~~sh
git clone https://github.com/baipin/BaiGlass.git baiglass
cd baiglass
node scripts/build-assets.mjs
python wordpress-org/build.py --release --output packages
~~~

When reporting an issue, include your theme, WordPress, and PHP versions along with relevant settings and reproduction steps. [Report an issue](https://github.com/baipin/BaiGlass/issues/new)

BaiGlass is licensed under GPL v3 or later and was inspired by MDx. [License](LICENSE) · [MDx](https://github.com/yrccondor/mdx)

[Material 3 Expressive loading indicator](https://github.com/aler1x/m3-loading-indicator) · [Apache-2.0](assets/material3/loading-indicator/LICENSE)
