# BaiGlass 的 WordPress.org 投稿版本

此目录独立维护 WordPress.org 投稿包的构建流程。仓库根目录是 GitHub 版，已内置自定义区块和短代码。

## 构建

在仓库根目录运行 `python wordpress-org/build.py`。需要 Python 3.9 或更高版本。输出位于 `wordpress-org/dist/`，也可用 `--output` 指定输出目录。

| 文件 | 用途 |
| --- | --- |
| `baiglass.zip` | WordPress.org 主题投稿包。可单独安装和使用。 |
| `baiglass-content.zip` | 配套插件。通过「插件 → 安装插件 → 上传插件」单独安装并启用。 |

提交主题时只上传 `baiglass.zip`。插件有独立的安装包和入口。此构建流程不会上传到 WordPress.org。

发布新版本时，先运行 `node scripts/build-assets.mjs`，再运行 `python wordpress-org/build.py --release --output packages`。将更新后的三个 ZIP 随源码和更新日志一起提交。

创建 GitHub Release 时，运行 `python scripts/release-notes.py < 版本更新日志.md` 生成发布说明。GitHub Actions 会在发布或编辑 Release 后补齐同一段安装说明。

## 内容兼容

配套插件提供七个自定义区块及对应短代码，沿用已发布内容的区块标识和短代码别名。使用投稿版主题的站点如已有这些内容，请先启用配套插件。没有使用这些内容的站点可只安装主题。切换到其他主题后，插件仍能渲染文章内容，样式由所启用的主题决定，广告内容取自 BaiGlass 主题设置。

GitHub 版保持内置功能。配套插件检测到内置实现时会交由主题处理，避免重复注册。

在后台「BaiGlass → 关于」可查看发行版本及区块、短代码的可用状态。可在 WordPress 后台搜索 BaiGlass Content，或前往插件目录。[BaiGlass Content](https://wordpress.org/plugins/baiglass-content/)

## 投稿前验证

对解压后的主题包运行 Theme Check。在投稿版主题启用前后分别验证主页和文章页，并在配套插件启用后验证区块编辑器、已发布区块和旧短代码。

两个主题安装包均内置 Material Symbols Outlined v2.985。导航、文末信息和页脚的图标用法见[图标使用指南](../docs/usage.md#为导航文末信息或页脚添加图标)。

## 审核版本差异

WordPress.org 投稿包保留一个「BaiGlass by Baipin」页脚署名链接，目标直接读取主题元数据中的 Author URI（https://www.baipon.com/），见 [WordPress.org 主题审核手册](https://make.wordpress.org/themes/handbook/review/required/#13-selling-credits-links-and-spam)。投稿包移除了自定义页头和页尾代码注入及 MapMyVisitors 集成。页脚自定义内容仍可使用 WordPress 允许的 HTML 和主题生成的社交图标。

两个安装包共用键盘导航实现。GitHub 版继续提供「额外 Head HTML」「额外 Footer HTML」和页脚正文 HTML 设置。
