<?php
/**
 * DESATIVADO — sem webhooks (Shopify não deve ver mlruleta.com).
 * Vendas entram por poll Admin API em sale-sync.php / hop.
 */
header('Content-Type: application/json; charset=utf-8');
http_response_code(410);
echo json_encode([
  'ok' => false,
  'error' => 'webhooks_disabled',
  'hint' => 'Use Admin API poll (sale-sync.php). Shopify never calls this domain.',
]);
