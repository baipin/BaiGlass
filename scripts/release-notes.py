"""Add the repository's installation notice to GitHub Release notes."""

from pathlib import Path
import sys

NOTICE = Path(__file__).resolve().parents[1] / ".github" / "release-installation.md"


def with_installation_notice(body):
    notice = NOTICE.read_text(encoding="utf-8").strip()
    if body == notice or body.startswith((notice + "\n", notice + "\r\n")):
        return body
    return notice + ("\n\n" + body if body else "")


if __name__ == "__main__":
    body = sys.stdin.buffer.read().decode("utf-8")
    sys.stdout.buffer.write(with_installation_notice(body).encode("utf-8"))
