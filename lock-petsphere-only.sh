#!/usr/bin/env bash
# Trava checkout só em petsphere no servidor (mantém NORMAL salvo).
set -euo pipefail
ROOT="$(cd "$(dirname "$0")" && pwd)"
cd "$ROOT"
if [[ -f .env ]]; then set -a; source .env; set +a; fi
: "${DEPLOY_HOST:?}"; : "${DEPLOY_USER:?}"; : "${DEPLOY_PASS:?}"
: "${DEPLOY_PATH:=/home/${DEPLOY_USER}/public_html/mlruleta.com}"
export SSHPASS="$DEPLOY_PASS"
SSH=(sshpass -e ssh -o StrictHostKeyChecking=no -o PreferredAuthentications=password -o PubkeyAuthentication=no)
sshpass -e scp -o StrictHostKeyChecking=no -o PreferredAuthentications=password -o PubkeyAuthentication=no \
  "$ROOT/recompensas/checkout-rotate.php" \
  "${DEPLOY_USER}@${DEPLOY_HOST}:${DEPLOY_PATH}/recompensas/checkout-rotate.php"
echo "✓ petsphere-only no ar"
curl -sS "https://${DEPLOY_DOMAIN:-mlruleta.com}/recompensas/checkout-rotate.php?slug=iph09"; echo
