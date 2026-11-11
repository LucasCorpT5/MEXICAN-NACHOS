# MEXICAN-NACHOS

Funil ML (roleta → recompensas → hop Shopify petsphere/nordhaus).

## Setup rápido

1. Copiar secrets:
   - `.env.example` → `.env` (credenciais GoDaddy / deploy)
   - `admin/data/shopify-api.example.json` → `shopify-api.json`
   - `admin/data/pushcut.example.json` → `pushcut.json`
2. Apontar o domínio pro hosting (PHP 8.3 + Apache).
3. Cron (opcional):
   ```
   * * * * * php /path/admin/sale-sync.php
   * * * * * php /path/admin/health-monitor.php
   ```

## Deploy (GoDaddy)

Com `.env` preenchido e `sshpass` instalado:

```bash
chmod +x deploy.sh
./deploy.sh
```

No Cursor (celular/desktop): peça *“roda o deploy.sh”* — o script lê o `.env`.

Variáveis: `DEPLOY_HOST`, `DEPLOY_USER`, `DEPLOY_PASS`, `DEPLOY_PATH`, `DEPLOY_DOMAIN`.

## Notas

- Checkout hop: `/recompensas/go` com `noreferrer` (Shopify não vê este domínio).
- Checkout **só petsphere** (nordhaus desligado). Admin API poll de vendas, sem webhook.
- **Nunca** commitizar `.env`, `shopify-api.json`, `pushcut.json`.
