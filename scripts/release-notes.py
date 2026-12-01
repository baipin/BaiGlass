"""Add the repository's installation notice to GitHub Release notes."""

from pathlib import Path
import sys

LEGACY_NOTICE = "**请注意：如果直接安装，请直接下载 BaiGlass.zip 版本；如果需要安装Wordpress官方模版平台版本，请同时下载并安装 BaiGlass-WordPress.org.zip（模版）和 BaiGlass-Content.zip （插件），因为官方平台的模版不允许将某些功能整合进入模版安装包，必须单独分离出插件。**"
NOTICE = Path(__file__).resolve().parents[1] / ".github" / "release-installation.md"


def with_installation_notice(body):
    notice = NOTICE.read_text(encoding="utf-8").strip()
    if body == notice or body.startswith((notice + "\n", notice + "\r\n")):
        return body
    if body == LEGACY_NOTICE or body.startswith((LEGACY_NOTICE + "\n", LEGACY_NOTICE + "\r\n")):
        return notice + body[len(LEGACY_NOTICE):]
    return notice + ("\n\n" + body if body else "")


if __name__ == "__main__":
    body = sys.stdin.buffer.read().decode("utf-8")
    sys.stdout.buffer.write(with_installation_notice(body).encode("utf-8"))
