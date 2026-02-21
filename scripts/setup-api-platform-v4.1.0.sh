#!/usr/bin/env bash
set -euo pipefail

VERSION="4.1.0"
ARCHIVE_URL="https://github.com/api-platform/api-platform/archive/refs/tags/v${VERSION}.tar.gz"
TARGET_DIR="${1:-api-platform-v${VERSION}}"

# If ports 80/443 are busy, run:
#   ALT_PORTS=1 ./scripts/setup-api-platform-v4.1.0.sh
ALT_PORTS="${ALT_PORTS:-0}"

need_cmd() {
  command -v "$1" >/dev/null 2>&1 || { echo "ERROR: missing '$1'"; exit 1; }
}

echo "===> Checking prerequisites"
need_cmd curl
need_cmd tar
need_cmd docker
docker compose version >/dev/null 2>&1 || { echo "ERROR: Docker Compose v2 not available (docker compose ...)"; exit 1; }

echo "===> Downloading API Platform v${VERSION} (.tar.gz)"
TMP_DIR="$(mktemp -d)"
trap 'rm -rf "${TMP_DIR}"' EXIT

curl -fsSL "${ARCHIVE_URL}" -o "${TMP_DIR}/api-platform.tar.gz"

echo "===> Extracting into ${TARGET_DIR}"
mkdir -p "${TARGET_DIR}"
tar -xzf "${TMP_DIR}/api-platform.tar.gz" -C "${TMP_DIR}"

# Archive contains api-platform-${VERSION}/
SRC_DIR="${TMP_DIR}/api-platform-${VERSION}"

# Copy contents including dotfiles into target
shopt -s dotglob
cp -R "${SRC_DIR}/"* "${TARGET_DIR}/"
shopt -u dotglob

cd "${TARGET_DIR}"

echo "===> Building images (per docs)"
docker compose build --no-cache

echo "===> Starting services (per docs)"
if [[ "${ALT_PORTS}" == "1" ]]; then
  echo "NOTE: ALT_PORTS=1 -> HTTP on :8080, HTTPS disabled (per docs)"
  SERVER_NAME=localhost:80 HTTP_PORT=8080 TRUSTED_HOSTS=localhost docker compose up --wait
  echo
  echo "===> URLs"
  echo "Web:      http://localhost:8080/"
  echo "Docs:     http://localhost:8080/docs/"
  echo "Admin:    http://localhost:8080/admin/"
else
  docker compose up --wait
  echo
  echo "===> URLs"
  echo "Web:      https://localhost/"
  echo "Docs:     https://localhost/docs/"
  echo "Admin:    https://localhost/admin/"
  echo
  echo "NOTE: You may need to accept the self-signed TLS cert in the browser on first visit."
fi

echo
echo "===> Useful commands"
echo "Logs:     docker compose logs -f"
echo "Shell:    docker compose exec php sh"
echo "Stop:     docker compose down"
echo "Reset:    docker compose down -v   # deletes volumes (DATA LOSS)"
echo "Done."
