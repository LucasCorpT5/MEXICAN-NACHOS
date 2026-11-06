# MEXICAN-NACHOS

Funil ML (roleta → recompensas → hop Shopify petsphere/nordhaus).

## Setup rápido

1. Copiar secrets:
   - `admin/data/shopify-api.example.json` → `shopify-api.json`
   - `admin/data/pushcut.example.json` → `pushcut.json`
2. Apontar o domínio pro hosting (PHP 8.3 + Apache).
3. Cron (opcional):
   ```
   * * * * * php /path/admin/sale-sync.php
   * * * * * php /path/admin/health-monitor.php
   ```

## Notas

- Checkout hop: `/recompensas/go` com `noreferrer` (Shopify não vê este domínio).
- Rotação petsphere ↔ nordhaus por lote de vendas (Admin API poll, sem webhook).
- Não commitar `shopify-api.json` / `pushcut.json`.
