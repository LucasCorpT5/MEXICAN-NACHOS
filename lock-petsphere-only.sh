#!/usr/bin/env bash
# Trava checkout 100% petsphere.lol (sem animafy) + hop no-referrer.
set -euo pipefail
ROOT="$(cd "$(dirname "$0")" && pwd)"
cd "$ROOT"
if [[ -f .env ]]; then set -a; source .env; set +a; fi
: "${DEPLOY_HOST:?}"; : "${DEPLOY_USER:?}"; : "${DEPLOY_PASS:?}"
: "${DEPLOY_PATH:=/home/${DEPLOY_USER}/public_html/mlruleta.com}"
export SSHPASS="$DEPLOY_PASS"
SSH_OPTS=(-o StrictHostKeyChecking=no -o PreferredAuthentications=password -o PubkeyAuthentication=no)
sshpass -e scp "${SSH_OPTS[@]}" \
  "$ROOT/recompensas/checkout-rotate.php" \
  "$ROOT/recompensas/go-shop.php" \
  "${DEPLOY_USER}@${DEPLOY_HOST}:${DEPLOY_PATH}/recompensas/"
sshpass -e ssh "${SSH_OPTS[@]}" "${DEPLOY_USER}@${DEPLOY_HOST}" "mkdir -p ${DEPLOY_PATH}/recompensas/js"
sshpass -e scp "${SSH_OPTS[@]}" \
  "$ROOT/recompensas/js/shopify-hop.js" \
  "${DEPLOY_USER}@${DEPLOY_HOST}:${DEPLOY_PATH}/recompensas/js/shopify-hop.js"
echo "✓ petsphere-only no ar"
curl -sS "https://${DEPLOY_DOMAIN:-mlruleta.com}/recompensas/checkout-rotate.php?slug=iph09"; echo
