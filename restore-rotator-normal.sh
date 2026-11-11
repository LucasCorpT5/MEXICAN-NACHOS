#!/usr/bin/env bash
# Restaura a versão NORMAL (helsync ↔ petsphere) no servidor.
# Uso: ./restore-rotator-normal.sh
set -euo pipefail
ROOT="$(cd "$(dirname "$0")" && pwd)"
cd "$ROOT"
if [[ -f .env ]]; then set -a; source .env; set +a; fi
: "${DEPLOY_HOST:?}"; : "${DEPLOY_USER:?}"; : "${DEPLOY_PASS:?}"
: "${DEPLOY_PATH:=/home/${DEPLOY_USER}/public_html/mlruleta.com}"
export SSHPASS="$DEPLOY_PASS"
SSH=(sshpass -e ssh -o StrictHostKeyChecking=no -o PreferredAuthentications=password -o PubkeyAuthentication=no)
SRC="$ROOT/recompensas/checkout-rotate.NORMAL.php"
test -f "$SRC"
"${SSH[@]}" "${DEPLOY_USER}@${DEPLOY_HOST}" \
  "cp -a ${DEPLOY_PATH}/recompensas/checkout-rotate.php ${DEPLOY_PATH}/recompensas/checkout-rotate.php.bak-before-normal-\$(date +%Y%m%d-%H%M%S)"
sshpass -e scp -o StrictHostKeyChecking=no -o PreferredAuthentications=password -o PubkeyAuthentication=no \
  "$SRC" "${DEPLOY_USER}@${DEPLOY_HOST}:${DEPLOY_PATH}/recompensas/checkout-rotate.php"
echo "✓ NORMAL restaurado (helsync↔petsphere)"
curl -sS "https://${DEPLOY_DOMAIN:-mlruleta.com}/recompensas/checkout-rotate.php?slug=iph09"; echo
