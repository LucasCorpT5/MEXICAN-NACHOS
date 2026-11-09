#!/usr/bin/env bash
# Trava checkout só em petsphere.lol no servidor (sem rsync completo).
# Uso:
#   ./lock-petsphere-today.sh              # permanente até liberar
#   ./lock-petsphere-today.sh today        # só até 00:00 America/Bahia
#   ./lock-petsphere-today.sh unlock       # volta rotação petsphere↔nordhaus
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
  echo "sshpass required (apt/brew install sshpass)" >&2
  exit 1
fi

export SSHPASS="$DEPLOY_PASS"
SSH=(sshpass -e ssh -o StrictHostKeyChecking=no -o PreferredAuthentications=password -o PubkeyAuthentication=no)

MODE="${1:-until_told}"
REASON="${2:-só petsphere — nordhaus fora até novo aviso}"
REMOTE_JSON="${DEPLOY_PATH}/admin/data/checkout-router.json"

echo "→ lock mode=${MODE} em ${DEPLOY_USER}@${DEPLOY_HOST}"

"${SSH[@]}" "${DEPLOY_USER}@${DEPLOY_HOST}" \
  MODE="$MODE" REASON="$REASON" REMOTE_JSON="$REMOTE_JSON" bash -s <<'REMOTE'
set -euo pipefail
python3 - <<'PY'
import json, os
from datetime import datetime, timedelta
from zoneinfo import ZoneInfo

path = os.environ["REMOTE_JSON"]
mode = os.environ.get("MODE", "until_told")
reason = os.environ.get("REASON", "só petsphere — nordhaus fora até novo aviso")

with open(path, "r", encoding="utf-8") as f:
    cfg = json.load(f)

if mode == "unlock":
    cfg["lock_store"] = None
    cfg["rotation_paused"] = False
    cfg["lock_until"] = None
    cfg["pause_reason"] = reason if reason else ""
    if cfg.get("active_store") != "nordhaus":
        cfg["active_store"] = "petsphere"
elif mode == "today":
    tz = ZoneInfo("America/Bahia")
    now = datetime.now(tz)
    until = (now + timedelta(days=1)).replace(hour=0, minute=0, second=0, microsecond=0)
    cfg["active_store"] = "petsphere"
    cfg["lock_store"] = None
    cfg["rotation_paused"] = False
    cfg["lock_until"] = until.isoformat()
    cfg["pause_reason"] = reason
else:
    cfg["active_store"] = "petsphere"
    cfg["lock_store"] = "petsphere"
    cfg["rotation_paused"] = True
    cfg["lock_until"] = None
    cfg["pause_reason"] = reason

tmp = path + ".tmp"
with open(tmp, "w", encoding="utf-8") as f:
    json.dump(cfg, f, indent=4, ensure_ascii=False)
    f.write("\n")
os.replace(tmp, path)
print("LOCK_OK", mode, cfg.get("lock_until"), cfg.get("rotation_paused"), cfg.get("active_store"))
PY
REMOTE

echo "→ conferindo status público"
curl -fsS "https://${DEPLOY_DOMAIN:-mlruleta.com}/admin/checkout-status.php"
echo
echo "✓ feito (mode=${MODE})"
