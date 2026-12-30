# BaiGlass

**简体中文** · [繁體中文](README.zh-TW.md) · [English](README.en.md) · [使用指南](docs/usage.md)

BaiGlass 是一款采用 Material Design 3 和Liquid Glass的开源 WordPress 主题，面向个人博客、摄影展示和长文发布。它提供响应式文章列表、自定义配色、摄影封面以及一系列工具。

[在线演示](https://baipin.pw/) · [下载稳定版](https://github.com/baipin/BaiGlass/releases/latest) · [更新日志](CHANGELOG.md) · [问题反馈](https://github.com/baipin/BaiGlass/issues)  

<img width="2048" height="1365" alt="image" src="https://github.com/user-attachments/assets/dc0981ab-b011-442c-a74d-80cb6cbbb39c" />

## 功能一览
- 无数种主题色+强调色+顶栏颜色搭配方案，主题自动渲染
- Material Design 3 设计
- 5种首页样式+5种文章列表样式+4种文章页样式*2种文章文字宽度
- 提供系统外观、浅色、深色、强制深色和 OLED 纯黑选项。黑暗模式经过特别优化，更加柔和护眼
- 页脚标志支持背景水印式/文字式/logo式/灰度logo式，并支持3种页脚排版
- 支持多种国内外分享渠道，并支持生成分享图分享
- 评论支持Markdown编辑器和全系Emoji表情包，亦兼容Alu表情包
- 友情链接支援WP自带链接系统，提供两种友链页面模版
- 个人名片功能：不仅可以在首页显示支持全球超过20家社交平台的链接，更支持作者页面显示社交链接
- 自定义设置功能：即可在后台进行配置，又可在自定义界面实时预览
- \[独家🌟\]可为文章显示作者签名，每篇文章可单独签名，享受写作乐趣
- \[独家🌟\]地图小工具支持批量管理足迹点，更能透过文章/标签自动向地图添加足迹点，支持在不同文章以区块形式展示特定地区的足迹点。
- 支持通过短代码或区块在文章中插入警告、提示、错误、折叠内容、Github 信息卡、文章信息卡和广告
- 支持回复时邮件通知功能，回复邮件同样遵循Material Design 3 设计语言
- 时光轴功能
- 支持实时搜索


## 快速了解
- **精致设计**　采用Material Design 3 + 液态玻璃双设计，融合最新设计语言，经典但不拘于古板，活泼但不眼花缭乱。
- **百变配色**　可自由选择各种主题色+强调色+顶栏颜色，主题会根据颜色自动改变渲染策略，实现All-in-one的主题目的。
- **摄影封面**　可从媒体库选择图片，封面高度可设为屏幕的 20%–100%。在「BaiGlass → 首页」选择「摄影介绍位置」，介绍可以浮在照片上，也可以独立显示在照片下方。可编辑标题、正文和按钮，或隐藏整个介绍。
- **多种布局**　支持瀑布流/纯文字/列表及其他多种文章列表布局。桌面瀑布流可设为 2、3 或 4 列，可选择数字分页或「加载更多」。使用瀑布流或等高网格时，文章卡片亦可分别选择上图下文、文字叠在封面上或纯文字卡片。
- **文章统计**　在「BaiGlass → 文章列表」分别控制发布日期、预计阅读时间、评论数和浏览量。启用浏览量后，主题读取已有文章浏览记录，并累计经 WordPress 渲染的公开文章访问。整页缓存直接响应的访问不会计入。
- **即时预览** 提供WP自带的外观“自定义”界面和独立的设置界面两种选择，设置简单方便。
- **侧栏和个人名片**　\[独家\] 个人名片支持全球各种社交网站及谷歌学术链接，专为移动端特别优化显示。内页可选择独立侧栏或和首页显示相同小工具。

![BaiGlass 桌面首页，展示摄影封面、文章卡片和侧栏](screenshot.jpg)

## 安装与更新

**系统要求**为 WordPress 6.5 或更高版本、PHP 7.4 或更高版本。当前版本为 **1.20.12**。

| 发行版 | 安装包 | 更新渠道 |
| --- | --- | --- |
| GitHub 版 | `BaiGlass.zip`，内置编辑器区块与简码 | GitHub Release，支持 WordPress 后台更新检查 |
| WordPress.org 版 | `BaiGlass-WordPress.org.zip` 主题和 `BaiGlass-Content.zip` 配套插件 | WordPress.org 目录 |

1. 在 WordPress 后台打开「外观 → 主题 → 安装主题 → 上传主题」，选择对应的主题 ZIP，安装并启用。
2. 如果安装 WordPress.org 版（官方模版平台版本），则另外需要通过配套插件提供自定义区块和简码。请将插件 ZIP 上传到「插件 → 安装插件 → 上传插件」，也可在插件目录搜索并安装。 [BaiGlass Content](https://wordpress.org/plugins/baiglass-content/)
3. 在「外观 → 菜单」分配导航菜单，在「外观 → 小工具」配置首页侧栏和小工具抽屉。（首页侧栏和小工具抽屉可合并，请在「BaiGlass → 内页样式」页面进行设置）

如果需要手动安装 GitHub 版，请将解压后的 `baiglass` 目录放入 `wp-content/themes/`。启用后可在「仪表盘 → 更新」检查新版本。

## 配置与功能

后台「BaiGlass」菜单按功能分为选项卡。「外观 → 自定义 → BaiGlass」支持即时预览。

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
- 区块编辑器的 **BaiGlass** 分类提供表格、折叠内容、提示卡、进度、GitHub 仓库卡片、文章卡片和广告。七种简码的参数及示例见使用指南和后台「BaiGlass → 关于」。
- 主题内置图标使用本地 Material Symbols Outlined v2.985。导航、文末信息和页脚均可插入具名图标。 [图标使用指南](docs/usage.md#为导航文末信息或页脚添加图标)
- 可以在「自定义 HTML」区块中使用主题已加载的 MDUI 2 组件，例如 `<mdui-button variant="filled">按钮</mdui-button>`。
- 检测到兼容配置时，「BaiGlass → 设置」会提供旧主题导入入口。导入会填充尚未设置的选项，并尝试恢复菜单和小工具分配。

### 状态文章、评论与作者社交链接

- 在文章编辑器中选择「状态」格式，即可在首页和文章列表显示状态正文。「文章列表」提供详情链接开关。
- 在「评论」启用 Markdown 编辑器后，访客可以勾选 Markdown 并预览，也可以使用普通文本。
- 在「用户 → 个人资料」设置每位作者的社交链接，图标会显示在对应作者页。

## 功能海报

![首页照片，自在呈现](https://raw.githubusercontent.com/baipin/BaiGlass/main/docs/posters/home.png)

![多屏浏览，自然适配](https://raw.githubusercontent.com/baipin/BaiGlass/main/docs/posters/responsive.png)

![各种配色，随心所欲](https://raw.githubusercontent.com/baipin/BaiGlass/main/docs/posters/palette.png)

![文章卡片，灵活排列](https://raw.githubusercontent.com/baipin/BaiGlass/main/docs/posters/cards.png)

![边调边看，实时预览](https://raw.githubusercontent.com/baipin/BaiGlass/main/docs/posters/customizer.png)

![专注阅读，轻松导航](https://raw.githubusercontent.com/baipin/BaiGlass/main/docs/posters/reading.png)

![精彩文章，随手分享](https://raw.githubusercontent.com/baipin/BaiGlass/main/docs/posters/sharing.png)

![页脚也能独具风格](https://raw.githubusercontent.com/baipin/BaiGlass/main/docs/posters/footer.png)


## 安装量与隐私

GitHub 版启用后会自动向统计服务登记随机安装编号。服务保留编号的 SHA-256 摘要用于去重，累计数包括后来切换主题的站点。请求正文仅包含该编号，托管平台的访问日志可能记录服务器 IP。

如需关闭统计，可在 `wp-config.php` 中添加 `define( 'BAIGLASS_DISABLE_INSTALLATION_COUNT', true );`。WordPress.org 版则会在「关于」页读取官方公布的活跃安装量估算。 [统计服务部署说明](https://github.com/baipin/BaiGlass/tree/main/services/install-count)

## 开发与贡献

如果您想要在此基础上进行开发，请将仓库克隆到本地 WordPress 的 `wp-content/themes/baiglass`，然后启用主题。构建需要 Node.js 和 Python 3.9 或更高版本。**请注意，如果您只是想安装使用本主题及在Wordpress对主题文件进行简单修改，您不需要克隆此仓库。**

```sh
git clone https://github.com/baipin/BaiGlass.git baiglass
cd baiglass
node scripts/build-assets.mjs
python wordpress-org/build.py --release --output packages
```

修改前端或后台静态资源后，重新生成资源指纹。发布时将 `assets/manifest.json`、对应的指纹文件和三个安装包一并提交。 [投稿包构建说明](https://github.com/baipin/BaiGlass/tree/main/wordpress-org)

欢迎提交 Issue 或 Pull Request。反馈问题时请附上主题、WordPress 和 PHP 版本、相关设置、复现步骤，以及适用的截图。提交界面改动时请说明已验证的桌面和移动端场景。 [提交 Issue](https://github.com/baipin/BaiGlass/issues/new)

## 许可证与致谢

BaiGlass 采用 GNU GPL v3 进行开源。 [主题许可证](LICENSE)    

请注意，请务必保留页脚 **Theme by Baipin** 及对应链接。但是，您可以选择将`Baipin`的链接改为指向[本仓库](https://github.com/baipin/baiglass)或[主题发布页](https://baipin.pw/projects/baiglass.html)。

第三方资源的开放源代码许可如下。[MDUI](assets/vendor/mdui/LICENSE) | [Material Symbols Outlined](assets/fonts/LICENSE.txt) | [Simple Icons](assets/social/LICENSE.txt) | [二维码组件](assets/vendor/LICENSE-qrcode.txt) | [Unicode Emoji](assets/vendor/LICENSE-unicode.txt) | [Parsedown](inc/vendor/parsedown/LICENSE.txt) | [Material 3 Expressive 加载指示器](https://github.com/aler1x/m3-loading-indicator) ｜ [Apache-2.0](assets/material3/loading-indicator/LICENSE)

本主题是基于 [MDx](https://github.com/yrccondor/mdx) 的灵感开发，这是一个非常棒的WordPress主题，基于Material Design 2 开发，但原作者最近忙于生活，因此促使我有了开发一个新主题的想法。

