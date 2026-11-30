# BaiGlass 安装量统计服务

将此目录 `services/install-count` 设为 Vercel 项目的 Root Directory。连接 Upstash Redis 后，服务可读取 Vercel 集成生成的 `KV_REST_API_URL` 和 `KV_REST_API_TOKEN`，也支持手动配置的 `UPSTASH_REDIS_REST_URL` 和 `UPSTASH_REDIS_REST_TOKEN`。请在 Production 环境使用来自同一数据库的变量。

在 Vercel 项目的 Domains 中添加自己的域名，并按 Vercel 提供的记录修改 DNS。Vercel 项目使用自定义域名 `wpanalytics.baipon.com`。域名通过验证并启用 HTTPS 后，GitHub 版会自动使用 `https://wpanalytics.baipon.com/api/installations`。可在 WordPress 中通过 `BAIGLASS_INSTALLATION_ENDPOINT` 覆盖统计地址。托管服务地址仅用于 GitHub 版的安装统计。

GitHub 版在管理员访问后台后排队执行首次上报。HTTP 请求正文只包含随机安装编号。Redis 只保存编号的 SHA-256，用来识别重复请求。`GET /api/installations` 返回累计登记数。服务器的访问日志可能记录来源服务器的 IP，部署时可在托管平台配置日志保留期限。

可在 `wp-config.php` 将 `BAIGLASS_DISABLE_INSTALLATION_COUNT` 设为 `true` 以停用登记。
