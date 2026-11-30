# BaiGlass

BaiGlass 是面向个人博客、摄影展示与长文发布的 WordPress 主题。界面采用 Material Design 3，提供可配置的摄影封面、响应式文章瀑布流、日间与深色配色，以及适合长文阅读的目录和导航。

![BaiGlass 桌面首页。摄影介绍位于封面下方，文章列表和侧栏并排显示。](screenshot.jpg)

## 安装与配置

| 项目 | 要求 |
| --- | --- |
| WordPress | 6.5 或更高版本 |
| PHP | 7.4 或更高版本 |
| 主题版本 | 1.16.5 |

1. 下载 [BaiGlass.zip](https://github.com/baipin/BaiGlass/raw/main/packages/BaiGlass.zip)，在 WordPress 后台进入「外观 → 主题 → 安装主题 → 上传主题」，安装并启用。也可以将解压后的 `baiglass` 目录放入 `wp-content/themes/`。
2. 在后台一级菜单「BaiGlass」或「外观 → 自定义 → BaiGlass」设置首页、配色、文章列表、阅读体验和页脚。
3. 在「外观 → 菜单」分配主导航、移动端抽屉和页脚菜单。在「外观 → 小工具」配置首页侧栏和右侧小工具抽屉。

## 首页与文章列表

- **摄影封面**　可从媒体库选择图片，封面高度可设为屏幕的 20%–100%。在「BaiGlass → 首页」选择「摄影介绍位置」，介绍可以浮在照片上，也可以独立显示在照片下方。可编辑标题、正文和按钮，或隐藏整个介绍。
- **多种布局**　支持瀑布流/纯文字/列表及其他多种文章列表布局。桌面瀑布流可设为 2、3 或 4 列，可选择数字分页或「加载更多」。使用瀑布流或等高网格时，文章卡片亦可分别选择上图下文、文字叠在封面上或纯文字卡片。
- **文章统计**　在「BaiGlass → 文章列表」分别控制发布日期、预计阅读时间、评论数和浏览量。启用浏览量后，主题读取已有文章浏览记录，并累计经 WordPress 渲染的公开文章访问。整页缓存直接响应的访问不会计入。
- **即时预览**　提供WP自带的外观“自定义”界面和独立的设置界面两种选择，设置简单方便。
- **侧栏和个人名片**　\[独家\] 个人名片支持全球各种社交网站及谷歌学术链接，专为移动端特别优化显示。内页可选择独立侧栏或和首页显示相同小工具。

## 功能海报

![首页照片，自在呈现](docs/posters/home.png)

![多屏浏览，自然适配](docs/posters/responsive.png)

![各种配色，随心所欲](docs/posters/palette.png)

![文章卡片，灵活排列](docs/posters/cards.png)

![边调边看，实时预览](docs/posters/customizer.png)

![专注阅读，轻松导航](docs/posters/reading.png)

![精彩文章，随手分享](docs/posters/sharing.png)

![页脚也能独具风格](docs/posters/footer.png)

## 阅读、分享与搜索

- 桌面版文章页面特别优化，可选标准或宽版，适合读者长时间阅读。电脑版目录和侧栏按钮采用浮动设计，更加顺滑愉悦。移动端的目录/导航和侧栏自动收窄至抽屉。
- 提供系统外观、浅色、深色、强制深色和 OLED 纯黑选项。主色用于主要操作和正文标题，强调色用于文字链接和浮动按钮。两者可分别使用预设或自选颜色，浅色和深色底色也可单独设置。站点标识支持文字与自定义图片。
- 内页支持沉浸式特色图、渐变背景、标题下方横幅和原比例图片。相关文章可用列表或横向图片卡片显示，无特色图时可使用默认图片。
- 分享菜单支持平台链接、复制链接和阅读位置、微信二维码与竖版 PNG 分享图。主题可输出文章描述以及 Open Graph 字段，供社交分享预览使用。
- 顶栏搜索支持实时建议及 WordPress 常规搜索。评论支持数字分页或「加载更多」、Unicode 表情，同时兼容 Alu 表情插件。

## 页面模板与内容编辑

独立页面可选择文章、友情链接、标签云或时间线模板。将页面模板设为 **Link** 后，可按分类展示 WordPress 后台「链接」中设为可见的友链。

在区块编辑器中打开 **BaiGlass** 分类，可插入折叠内容、提示框、进度条、表格、GitHub 卡片、站内文章卡片和广告。也可以在「短代码」区块中使用下列语法。

| 短代码 | 用途 |
| --- | --- |
| `[bai_fold title="详情" open="true"]内容[/bai_fold]` | 折叠内容 |
| `[bai_warning type="warning" title="注意"]内容[/bai_warning]` | 文内提示卡，类型可选 `warning`、`error` 或 `info` |
| `[bai_progress]17.57[/bai_progress]` | 百分比进度 |
| `[bai_table header="true" hover="true"]…[/bai_table]` | 每行一个单元格，使用单独一行 `-----` 分隔表格行 |
| `[bai_github author="WordPress" project="wordpress-develop"]` | GitHub 仓库卡片，支持自定义 HTTPS API 网关 |
| `[bai_post]https://example.com/article/[/bai_post]` | 同域文章卡片 |
| `[bai_ad]` | 显示在主题设置中填写的广告 HTML |

## 迁移与社交链接

检测到兼容配置时，后台「BaiGlass」页顶部会提供「导入旧主题设置」。导入会填充尚未设置的选项，并尝试恢复菜单与小工具分配。已发布内容可继续使用受支持的旧短代码。

个人名片和页脚图标选择器支持 QQ、微信、谷歌学术等平台。输入 QQ 号码可生成聊天链接及浮动提示。页脚 HTML 中可给链接添加 `mdui-tooltip` 属性，例如 `<a href="/about" mdui-tooltip="{content: '了解本站', position: 'top'}">关于</a>`。

## 安装量统计

GitHub 版启用后会自动登记随机安装编号。请求正文仅包含该编号，统计服务按编号去重，托管平台的访问日志可能记录服务器 IP。可在 `wp-config.php` 将 `BAIGLASS_DISABLE_INSTALLATION_COUNT` 设为 true 以停用上报。WordPress.org 版的「关于」页面显示官方提供的活跃安装量估算。[统计服务部署说明](services/install-count/README.md)

## 更新渠道

使用 GitHub Release 的 BaiGlass.zip 安装并启用主题后，可在 WordPress 后台「仪表盘 → 更新」检查后续版本。GitHub 安装包使用 baiglass 目录。WordPress.org 版使用 WordPress.org 更新渠道，并通过配套插件提供区块和短代码。[BaiGlass Content](https://wordpress.org/plugins/baiglass-content/)

## 首页、内页与签名设置

在「BaiGlass → 内页样式」可让没有特色图片的文章和页面显示默认封面。可在「文章列表 → 默认文章图片」上传图片，留空时文章和页面共用主题内置照片。

在「BaiGlass → 首页样式」可选「沉浸式全页背景」，让照片持续铺满屏幕，文章列表和页脚在照片上方滚动。可设置摄影介绍的位置和面板样式。双栏布局提供照片内靠上、照片内靠下和右栏顶部三个位置。右栏顶部提供搜索框，小工具可从右下角浮动按钮打开。可在同一设置页把电脑端导航收进左侧抽屉。在「文章页样式」可绘制全站默认签名。

## 1.16.0

在后台「BaiGlass → 主题配色」可设置顶栏底色，支持 Material 预设和自选颜色。浅色模式默认使用白色，搜索框随顶栏配色。文章或页面编辑器中的「BaiGlass 外观与签名」支持单篇覆盖，留空沿用主题设置。手写签名支持触控笔、触摸和鼠标。签名字体名称应为访客设备已安装或站点已加载的字体。

在「自定义 HTML」区块中可直接使用 MDUI 2，例如 `<mdui-button variant="filled">按钮</mdui-button>`。完整变更记录见 [更新日志](CHANGELOG.md)。

## 开发与授权

修改公共样式、脚本、设置页资源或内置 Emoji 数据后，运行 `node scripts/build-assets.mjs`。发布包需包含 `assets/manifest.json` 及其列出的指纹文件。

界面支持 English、简体中文、繁體中文（香港、台灣）与 Türkçe，语言取自 WordPress 站点设置。

主题采用 [GPL v3](LICENSE)。第三方资源的许可见 [Material Icons](assets/fonts/LICENSE.txt)、[Simple Icons](assets/social/LICENSE.txt)、[二维码组件](assets/vendor/LICENSE-qrcode.txt)与 [Unicode Emoji](assets/vendor/LICENSE-unicode.txt)。

MDUI 2.1.5 随主题提供，位于 `assets/vendor/mdui/`。前端使用已注册的 `baiglass-mdui` 脚本和样式句柄加载 Web Components。许可证见 `assets/vendor/mdui/LICENSE`。

## 致谢

BaiGlass 的设计与交互受到 [MDx 主题](https://github.com/yrccondor/mdx) 的启发。
