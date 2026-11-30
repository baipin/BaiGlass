# BaiGlass

BaiGlass 是一款采用 Material Design 3 的开源 WordPress 主题，面向个人博客、摄影展示和长文发布。它提供响应式文章列表、自定义配色、摄影封面以及长文阅读工具。

[在线演示](https://baipin.pw/) · [下载稳定版](https://github.com/baipin/BaiGlass/releases/latest) · [更新日志](CHANGELOG.md) · [问题反馈](https://github.com/baipin/BaiGlass/issues)

![BaiGlass 桌面首页，展示摄影封面、文章卡片和侧栏](screenshot.jpg)

## 安装与更新

**系统要求**为 WordPress 6.5 或更高版本、PHP 7.4 或更高版本。当前版本为 **1.16.6**。

| 发行版 | 安装包 | 更新渠道 |
| --- | --- | --- |
| GitHub 版 | `BaiGlass.zip`，内置编辑器区块与简码 | GitHub Release，支持 WordPress 后台更新检查 |
| WordPress.org 版 | `BaiGlass-WordPress.org.zip` 主题和 `BaiGlass-Content.zip` 配套插件 | WordPress.org 目录 |

1. 在 WordPress 后台打开「外观 → 主题 → 安装主题 → 上传主题」，选择对应的主题 ZIP，安装并启用。
2. WordPress.org 版通过配套插件提供自定义区块和简码。将插件 ZIP 上传到「插件 → 安装插件 → 上传插件」，也可在插件目录搜索并安装。 [BaiGlass Content](https://wordpress.org/plugins/baiglass-content/)
3. 在「外观 → 菜单」分配导航菜单，在「外观 → 小工具」配置首页侧栏和小工具抽屉。

GitHub 版手动安装时，请将解压后的 `baiglass` 目录放入 `wp-content/themes/`。启用后可在「仪表盘 → 更新」检查新版本。

## 配置与功能

后台「BaiGlass」菜单按功能分为独立页面。「外观 → 自定义 → BaiGlass」支持即时预览。

| 设置入口 | 主要功能 |
| --- | --- |
| 首页样式 | 摄影封面、双栏或沉浸式布局、封面高度、照片介绍及浮层样式 |
| 文章列表 | 瀑布流、等高网格或列表，可配置卡片样式、日期、预计阅读时间、评论数和浏览量 |
| 主题配色 | 分别设置主色、强调色、顶栏底色和明暗底色，搜索框跟随顶栏配色 |
| 文章页样式与内页样式 | 正文宽度、特色图与默认封面、目录、图片预览缩放及默认签名 |
| 页头与页脚 | 文字或图片标识、页脚水印、社交链接及自定义 HTML |

双栏首页支持页内搜索和右侧小工具抽屉。文章页提供阅读进度、相关文章和系统分享，支持生成带二维码的图片。评论支持分页、加载更多及表情。

文章和页面编辑器中的「BaiGlass 外观与签名」可覆盖全站配色、版式及文末签名。手写签名支持鼠标、触屏和触控笔。

## 页面模板与内容编辑

- 独立页面可选文章、友情链接、标签云或时间线模板。
- 区块编辑器的 **BaiGlass** 分类提供表格、折叠内容、提示卡、进度、GitHub 仓库卡片、文章卡片和广告。七种简码的参数及示例见后台「BaiGlass → 关于」。
- 可以在「自定义 HTML」区块中使用主题已加载的 MDUI 2 组件，例如 `<mdui-button variant="filled">按钮</mdui-button>`。
- 检测到兼容配置时，「BaiGlass → 设置」会提供旧主题导入入口。导入会填充尚未设置的选项，并尝试恢复菜单和小工具分配。

## 功能海报

<details>
<summary>查看八张功能海报</summary>

![首页照片，自在呈现](https://raw.githubusercontent.com/baipin/BaiGlass/main/docs/posters/home.png)

![多屏浏览，自然适配](https://raw.githubusercontent.com/baipin/BaiGlass/main/docs/posters/responsive.png)

![各种配色，随心所欲](https://raw.githubusercontent.com/baipin/BaiGlass/main/docs/posters/palette.png)

![文章卡片，灵活排列](https://raw.githubusercontent.com/baipin/BaiGlass/main/docs/posters/cards.png)

![边调边看，实时预览](https://raw.githubusercontent.com/baipin/BaiGlass/main/docs/posters/customizer.png)

![专注阅读，轻松导航](https://raw.githubusercontent.com/baipin/BaiGlass/main/docs/posters/reading.png)

![精彩文章，随手分享](https://raw.githubusercontent.com/baipin/BaiGlass/main/docs/posters/sharing.png)

![页脚也能独具风格](https://raw.githubusercontent.com/baipin/BaiGlass/main/docs/posters/footer.png)

</details>

## 安装量与隐私

GitHub 版启用后会自动向统计服务登记随机安装编号。服务保留编号的 SHA-256 摘要用于去重，累计数包括后来切换主题的站点。请求正文仅包含该编号，托管平台的访问日志可能记录服务器 IP。

如需关闭统计，可在 `wp-config.php` 中添加 `define( 'BAIGLASS_DISABLE_INSTALLATION_COUNT', true );`。WordPress.org 版在「关于」页读取官方公布的活跃安装量估算。 [统计服务部署说明](https://github.com/baipin/BaiGlass/tree/main/services/install-count)

## 开发与贡献

将仓库克隆到本地 WordPress 的 `wp-content/themes/baiglass`，然后启用主题。构建需要 Node.js 和 Python 3.9 或更高版本。

```sh
git clone https://github.com/baipin/BaiGlass.git baiglass
cd baiglass
node scripts/build-assets.mjs
python wordpress-org/build.py --release --output packages
```

修改前端或后台静态资源后，重新生成资源指纹。发布时将 `assets/manifest.json`、对应的指纹文件和三个安装包一并提交。 [投稿包构建说明](https://github.com/baipin/BaiGlass/tree/main/wordpress-org)

欢迎提交 Issue 或 Pull Request。反馈问题时请附上主题、WordPress 和 PHP 版本、相关设置、复现步骤，以及适用的截图。提交界面改动时请说明已验证的桌面和移动端场景。 [提交 Issue](https://github.com/baipin/BaiGlass/issues/new)

## 许可证与致谢

BaiGlass 采用 GNU GPL v3 或更高版本。第三方资源的许可随主题提供。 [主题许可证](LICENSE) · [MDUI](assets/vendor/mdui/LICENSE) · [Material Icons](assets/fonts/LICENSE.txt) · [Simple Icons](assets/social/LICENSE.txt) · [二维码组件](assets/vendor/LICENSE-qrcode.txt) · [Unicode Emoji](assets/vendor/LICENSE-unicode.txt)

BaiGlass 由 Baipin 维护，设计与交互受到 MDx 主题启发。 [项目主页](https://baipin.pw/projects/baiglass.html) · [MDx](https://github.com/yrccondor/mdx)
