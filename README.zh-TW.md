# BaiGlass

[简体中文](README.md) · **繁體中文** · [English](README.en.md)

BaiGlass 是一款適用於部落格、攝影與長文出版的開放原始碼 WordPress 佈景主題，採用 Material Design 3 元件，並提供可選的 Liquid Glass 照片浮層。 [線上展示](https://baipin.pw/) · [下載最新版](https://github.com/baipin/BaiGlass/releases/latest) · [使用指南（簡體中文）](docs/usage.md) · [更新紀錄](CHANGELOG.md)

![BaiGlass 首頁預覽](screenshot.jpg)

## 安裝

BaiGlass 1.18.17 需要 WordPress 6.5 或更新版本和 PHP 7.4 或更新版本。

| 發行版 | 安裝套件 | 更新管道 |
| --- | --- | --- |
| GitHub | `BaiGlass.zip`，內建編輯器區塊與短代碼 | GitHub Releases 及 WordPress 更新頁面 |
| WordPress.org | `BaiGlass-WordPress.org.zip` 及搭配使用的 `BaiGlass-Content.zip` | WordPress.org 目錄 |

在「外觀 → 佈景主題 → 安裝佈景主題 → 上傳佈景主題」上傳 ZIP 並啟用，再於「外觀」設定選單及小工具。WordPress.org 版需啟用 BaiGlass Content 才能使用專屬區塊與短代碼。 [搭配使用的外掛](https://wordpress.org/plugins/baiglass-content/)

## 功能與設定

- 在「BaiGlass → 首頁樣式」設定攝影封面、照片介紹與首頁版面。雙欄版面可將照片介紹獨立放在右欄頂端。
- 在「文章列表」設定瀑布流、等高網格、卡片資訊、數字分頁或「載入更多」。
- 在「佈景主題配色」分別設定主色、強調色及頂欄色彩，並選擇淺色、深色、跟隨系統或 OLED 純黑。
- 在「外觀 → 小工具」配置首頁側欄與右側抽屜。內頁可共用首頁小工具、使用獨立抽屜或隱藏側欄。
- 設定文章封面、正文寬度、目錄及文末簽名。編輯器可為個別文章及頁面指定外觀和簽名。
- 獨立頁面可使用文章、友情連結、標籤雲或文章時間軸範本。編輯內容時，可插入 BaiGlass 專屬區塊或 `bai_` 短代碼。 [短代碼與小工具指南](docs/usage.md)
- 內建圖示使用隨主題提供的 Material Symbols Outlined v2.985 字型。導覽、文末資訊及頁尾皆可加入具名圖示。 [圖示使用指南](docs/usage.md#为导航文末信息或页脚添加图标)
- 留言支援 Markdown 預覽、表情符號及電郵通知。可透過 WordPress 的郵件服務或 SMTP 外掛設定寄送。

## 隱私與開發

GitHub 版會登記隨機安裝識別碼。統計服務保留識別碼的 SHA-256 雜湊以去除重複紀錄。託管平台可能記錄發出請求的伺服器 IP。可在 `wp-config.php` 將 `BAIGLASS_DISABLE_INSTALLATION_COUNT` 設為 `true` 以停用。 [統計服務](services/install-count)

本機開發需要 Node.js 和 Python 3.9 或更新版本。 [WordPress.org 套件建置說明](wordpress-org/README.md)

~~~sh
git clone https://github.com/baipin/BaiGlass.git baiglass
cd baiglass
node scripts/build-assets.mjs
python wordpress-org/build.py --release --output packages
~~~

回報問題時，請附上佈景主題、WordPress 與 PHP 版本，以及相關設定和重現步驟。 [回報問題](https://github.com/baipin/BaiGlass/issues/new)

BaiGlass 採用 GPL v3 或更新版本，設計受到 MDx 啟發。 [授權條款](LICENSE) · [MDx](https://github.com/yrccondor/mdx)

[Material 3 Expressive 載入指示器](https://github.com/aler1x/m3-loading-indicator) · [Apache-2.0](assets/material3/loading-indicator/LICENSE)
