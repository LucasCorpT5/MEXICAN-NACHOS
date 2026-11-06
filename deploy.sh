#!/usr/bin/env bash
# Deploy mlruleta → GoDaddy (lê .env)
set -euo pipefail
ROOT="$(cd "$(dirname "$0")" && pwd)"
cd "$ROOT"

if [[ -f .env ]]; then
  set -a
  # shellcheck disable=SC1091
  source .env
  set +a
fi

: "${DEPLOY_HOST:?DEPLOY_HOST missing — create .env from .env.example}"
: "${DEPLOY_USER:?DEPLOY_USER missing}"
: "${DEPLOY_PASS:?DEPLOY_PASS missing}"
: "${DEPLOY_PATH:?DEPLOY_PATH missing}"

if ! command -v sshpass >/dev/null 2>&1; then
  echo "sshpass required (brew install sshpass)" >&2
  exit 1
fi

export SSHPASS="$DEPLOY_PASS"
SSH=(sshpass -e ssh -o StrictHostKeyChecking=no -o PreferredAuthentications=password -o PubkeyAuthentication=no)
RSYNC_SSH="sshpass -e ssh -o StrictHostKeyChecking=no -o PreferredAuthentications=password -o PubkeyAuthentication=no"

echo "→ rsync → ${DEPLOY_USER}@${DEPLOY_HOST}:${DEPLOY_PATH}"
rsync -az --delete \
  --exclude '.git' \
  --exclude '.env' \
  --exclude '.cursor' \
  --exclude '_diag' \
  --exclude '_snapshots' \
  --exclude '.DS_Store' \
  --exclude '*.bak' \
  --exclude 'node_modules' \
  -e "$RSYNC_SSH" \
  "$ROOT/" "${DEPLOY_USER}@${DEPLOY_HOST}:${DEPLOY_PATH}/"

"${SSH[@]}" "${DEPLOY_USER}@${DEPLOY_HOST}" bash -s <<REMOTE
set -e
DEST="${DEPLOY_PATH}"
chmod -R u+rwX,g+rX "\$DEST" || true
mkdir -p "\$DEST/admin/data"
chmod 775 "\$DEST/admin/data" || true
# keep secrets if already on server; don't wipe shopify-api/pushcut
test -f "\$DEST/recompensas/go/index.php" && echo GO_OK
test -f "\$DEST/admin/checkout-router.php" && echo ROUTER_OK
REMOTE

echo "✓ deploy ok → https://${DEPLOY_DOMAIN:-mlruleta.com}/"
