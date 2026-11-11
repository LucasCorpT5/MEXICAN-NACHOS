<?php
/**
 * Checkout → petsphere only (nordhaus desativado).
 * Vendas: o servidor PUXA pedidos paid na Admin API da Shopify (outbound).
 * Sem webhook — a Shopify nunca recebe URL do mlruleta.com.
 */

function ck_router_path() {
  return __DIR__ . '/data/checkout-router.json';
}

function ck_router_api_path() {
  return __DIR__ . '/data/shopify-api.json';
}

function ck_router_defaults() {
  return [
    'active_store' => 'petsphere',
    'batch_sales' => 0,
    'batch_limit' => 5,
    'last_sync_at' => null,
    'seen_order_ids' => [
      'petsphere' => [],
      'nordhaus' => [],
    ],
    'stores' => [
      'petsphere' => 'https://petsphere.lol',
      'nordhaus' => 'https://nordhaus.lol',
    ],
    'products' => [],
  ];
}

function ck_router_load() {
  $path = ck_router_path();
  $defaults = ck_router_defaults();
  if (!is_file($path)) {
    return $defaults;
  }
  $json = json_decode((string) file_get_contents($path), true);
  if (!is_array($json)) {
    return $defaults;
  }
  if (!isset($json['active_store'])) $json['active_store'] = 'petsphere';
  if (!isset($json['batch_sales'])) $json['batch_sales'] = 0;
  if (!isset($json['batch_limit'])) $json['batch_limit'] = 5;
  if (!isset($json['seen_order_ids']) || !is_array($json['seen_order_ids'])) {
    $json['seen_order_ids'] = ['petsphere' => [], 'nordhaus' => []];
  }
  if (($json['active_store'] ?? '') !== 'nordhaus' && ($json['active_store'] ?? '') !== 'petsphere') {
    $json['active_store'] = 'petsphere';
  }
  return $json + $defaults;
}

function ck_router_save(array $cfg) {
  $path = ck_router_path();
  $dir = dirname($path);
  if (!is_dir($dir)) mkdir($dir, 0755, true);
  // não inflar seen_order_ids pra sempre
  foreach (['petsphere', 'nordhaus'] as $s) {
    $ids = $cfg['seen_order_ids'][$s] ?? [];
    if (is_array($ids) && count($ids) > 200) {
      $cfg['seen_order_ids'][$s] = array_slice($ids, -200);
    }
  }
  $tmp = $path . '.tmp';
  file_put_contents($tmp, json_encode($cfg, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n", LOCK_EX);
  rename($tmp, $path);
}

function ck_router_pick_store(array &$cfg) {
  // Petsphere only — rotação nordhaus desligada
  $cfg['active_store'] = 'petsphere';
  $cfg['lock_store'] = 'petsphere';
  $cfg['rotation_paused'] = true;
  return 'petsphere';
}

/** Chaves de atribuição repassadas no hop → Shopify */
function ck_router_attr_keys() {
  return [
    'utm_source', 'utm_medium', 'utm_campaign', 'utm_content', 'utm_term', 'utm',
    'fbclid', 'gclid', 'ttclid', 'msclkid', 'wbraid', 'gbraid', 'twclid',
    'cwr', 'cname', 'placement', 'adset', 'adname', 'ad_id', 'adid',
    'campaign', 'campaign_id', 'adset_id', 'site', 'xid',
  ];
}

/**
 * Anexa fbclid/UTMs (e afins) na URL de destino Shopify.
 * Não sobrescreve params que já existem no target.
 */
function ck_router_append_attr($url, array $from) {
  $url = (string) $url;
  if ($url === '') return $url;
  $parts = parse_url($url);
  if ($parts === false || empty($parts['scheme']) || empty($parts['host'])) {
    return $url;
  }
  $query = [];
  if (!empty($parts['query'])) {
    parse_str($parts['query'], $query);
  }
  foreach (ck_router_attr_keys() as $key) {
    if (!isset($from[$key])) continue;
    $val = trim((string) $from[$key]);
    if ($val === '' || preg_match('/^\{\{[^}]+\}\}$/', $val)) continue;
    if (!isset($query[$key]) || $query[$key] === '') {
      $query[$key] = $val;
    }
  }
  // também aceita tt_* / wt_* dinâmicos
  foreach ($from as $key => $val) {
    $key = (string) $key;
    if (!preg_match('/^(tt_|wt_)/i', $key)) continue;
    $val = trim((string) $val);
    if ($val === '' || preg_match('/^\{\{[^}]+\}\}$/', $val)) continue;
    if (!isset($query[$key]) || $query[$key] === '') {
      $query[$key] = $val;
    }
  }
  $built = $parts['scheme'] . '://' . $parts['host'];
  if (!empty($parts['port'])) $built .= ':' . $parts['port'];
  $built .= $parts['path'] ?? '';
  if ($query) $built .= '?' . http_build_query($query);
  if (!empty($parts['fragment'])) $built .= '#' . $parts['fragment'];
  return $built;
}

function ck_router_load_api() {
  $path = ck_router_api_path();
  if (!is_file($path)) return [];
  $json = json_decode((string) file_get_contents($path), true);
  return is_array($json) ? $json : [];
}

function ck_router_save_api(array $api) {
  $path = ck_router_api_path();
  $dir = dirname($path);
  if (!is_dir($dir)) mkdir($dir, 0755, true);
  $tmp = $path . '.tmp';
  file_put_contents($tmp, json_encode($api, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n", LOCK_EX);
  rename($tmp, $path);
}

/**
 * Pega Admin token (shpat_). Usa cache; renova via client_credentials com client_id/secret.
 */
function ck_router_get_access_token($store) {
  $api = ck_router_load_api();
  $row = $api[$store] ?? null;
  if (!is_array($row)) return '';

  $shop = preg_replace('/[^a-zA-Z0-9.-]/', '', (string) ($row['shop'] ?? ''));
  $token = trim((string) ($row['token'] ?? ''));
  $expires = (int) ($row['token_expires_at'] ?? 0);
  $now = time();

  if ($token !== '' && $expires > ($now + 120)) {
    return $token;
  }

  $clientId = trim((string) ($row['client_id'] ?? ''));
  $clientSecret = trim((string) ($row['client_secret'] ?? ''));
  if ($shop === '' || $clientId === '' || $clientSecret === '') {
    return $token; // fallback token estático se existir
  }

  $ch = curl_init('https://' . $shop . '/admin/oauth/access_token');
  curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_TIMEOUT => 12,
    CURLOPT_POST => true,
    CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'Accept: application/json'],
    CURLOPT_POSTFIELDS => json_encode([
      'client_id' => $clientId,
      'client_secret' => $clientSecret,
      'grant_type' => 'client_credentials',
    ]),
  ]);
  $body = curl_exec($ch);
  $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
  curl_close($ch);
  if ($code < 200 || $code >= 300 || !is_string($body)) return '';

  $data = json_decode($body, true);
  $access = trim((string) ($data['access_token'] ?? ''));
  $ttl = (int) ($data['expires_in'] ?? 86399);
  if ($access === '') return '';

  $api[$store]['token'] = $access;
  $api[$store]['token_expires_at'] = $now + max(60, $ttl - 60);
  ck_router_save_api($api);
  return $access;
}

function ck_router_store_api_ready($store) {
  $api = ck_router_load_api();
  $row = $api[$store] ?? [];
  if (!is_array($row)) return false;
  if (trim((string) ($row['token'] ?? '')) !== '') return true;
  return trim((string) ($row['client_id'] ?? '')) !== ''
    && trim((string) ($row['client_secret'] ?? '')) !== '';
}

/**
 * Busca pedidos paid recentes via Admin API (nosso server → Shopify).
 * @return string[] order ids
 */
function ck_router_fetch_paid_order_ids($store) {
  $api = ck_router_load_api();
  $row = $api[$store] ?? null;
  if (!is_array($row)) return [];
  $shop = preg_replace('/[^a-zA-Z0-9.-]/', '', (string) ($row['shop'] ?? ''));
  $token = ck_router_get_access_token($store);
  if ($shop === '' || $token === '') return [];

  $since = gmdate('c', time() - 14 * 86400);
  $url = 'https://' . $shop . '/admin/api/2024-10/orders.json?'
    . http_build_query([
      'status' => 'any',
      'financial_status' => 'paid',
      'created_at_min' => $since,
      'limit' => 50,
      'fields' => 'id,created_at,financial_status',
    ]);

  $ch = curl_init($url);
  curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_TIMEOUT => 12,
    CURLOPT_HTTPHEADER => [
      'X-Shopify-Access-Token: ' . $token,
      'Content-Type: application/json',
      'Accept: application/json',
    ],
  ]);
  $body = curl_exec($ch);
  $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
  curl_close($ch);
  if ($code < 200 || $code >= 300 || !is_string($body) || $body === '') {
    return [];
  }
  $data = json_decode($body, true);
  if (!is_array($data) || empty($data['orders']) || !is_array($data['orders'])) {
    return [];
  }
  $ids = [];
  foreach ($data['orders'] as $order) {
    if (!empty($order['id'])) $ids[] = (string) $order['id'];
  }
  return $ids;
}

/**
 * Conta vendas novas da loja ativa e troca de lote se bater o limite.
 * Chamado no hop (throttle) — sem webhook.
 */
function ck_router_sync_sales($force = false) {
  $cfg = ck_router_load();
  $now = time();
  $last = isset($cfg['last_sync_at']) ? strtotime((string) $cfg['last_sync_at']) : 0;
  if (!$force && $last && ($now - $last) < 25) {
    return ck_router_status_from($cfg) + ['synced' => false, 'throttled' => true];
  }

  $active = ck_router_pick_store($cfg);
  $limit = max(1, (int) ($cfg['batch_limit'] ?? 5));
  $seen = $cfg['seen_order_ids'][$active] ?? [];
  if (!is_array($seen)) $seen = [];
  $seenMap = array_fill_keys(array_map('strval', $seen), true);

  $ids = ck_router_fetch_paid_order_ids($active);
  // 1ª sync da loja: só marca pedidos atuais (não conta como venda nova)
  $bootstrap = count($seen) === 0;
  $newCount = 0;
  foreach ($ids as $id) {
    if (isset($seenMap[$id])) continue;
    $seen[] = $id;
    $seenMap[$id] = true;
    if (!$bootstrap) $newCount++;
  }

  $cfg['seen_order_ids'][$active] = $seen;
  $cfg['last_sync_at'] = gmdate('c');

  // Petsphere only: conta vendas, nunca troca de loja
  if ($newCount > 0) {
    $cfg['batch_sales'] = (int) ($cfg['batch_sales'] ?? 0) + $newCount;
  }
  $cfg['active_store'] = 'petsphere';
  $cfg['lock_store'] = 'petsphere';
  $cfg['rotation_paused'] = true;

  ck_router_save($cfg);
  return ck_router_status_from($cfg) + [
    'synced' => true,
    'throttled' => false,
    'new_sales' => $newCount,
  ];
}

function ck_router_status_from(array $cfg) {
  $active = 'petsphere';
  $limit = max(1, (int) ($cfg['batch_limit'] ?? 5));
  $batch = (int) ($cfg['batch_sales'] ?? 0);
  $hasToken = [
    'petsphere' => ck_router_store_api_ready('petsphere'),
    'nordhaus' => false,
  ];
  return [
    'active' => $active,
    'active_store' => $active,
    'batch_sales' => $batch,
    'batch_limit' => $limit,
    'remaining' => max(0, $limit - $batch),
    'next_store' => 'petsphere',
    'mode' => 'locked_petsphere',
    'rotation_paused' => true,
    'pause_reason' => (string) (($cfg['pause_reason'] ?? '') !== '' ? $cfg['pause_reason'] : 'petsphere only'),
    'api_ready' => $hasToken['petsphere'],
    'api_tokens' => $hasToken,
    'last_sync_at' => $cfg['last_sync_at'] ?? null,
  ];
}

/**
 * Resolve destino limpo a partir do variant petsphere (id) ou URL to=.
 */
function ck_router_resolve($petsphereVariant, $toUrl = '') {
  // sync vendas antes de escolher loja (throttle interno)
  ck_router_sync_sales(false);

  $cfg = ck_router_load();
  $products = $cfg['products'] ?? [];
  $stores = $cfg['stores'] ?? [];

  $toUrl = (string) $toUrl;
  if ($toUrl !== '' && preg_match('#^https://petsphere\.lol/pages/ir-al-pago\?#', $toUrl)) {
    return [
      'store' => 'petsphere',
      'host' => rtrim($stores['petsphere'] ?? 'https://petsphere.lol', '/'),
      'variant' => '',
      'target' => $toUrl,
    ];
  }

  $id = preg_replace('/\D/', '', (string) $petsphereVariant);
  if ($id === '' || empty($products[$id])) {
    $host = rtrim($stores['petsphere'] ?? 'https://petsphere.lol', '/');
    $add = '/cart/add?id=' . rawurlencode($id) . '&quantity=1&return_to=' . rawurlencode('/checkout?checkout[shipping_address][country]=MX');
    return [
      'store' => 'petsphere',
      'host' => $host,
      'variant' => $id,
      'target' => $host . '/cart/clear?return_to=' . rawurlencode($add),
    ];
  }

  $row = $products[$id];
  $store = 'petsphere';
  $host = rtrim($stores['petsphere'] ?? 'https://petsphere.lol', '/');
  $variant = (string) ($row['petsphere'] ?? $id);

  if (!empty($row['petsphere_to'])) {
    return [
      'store' => 'petsphere',
      'host' => $host,
      'variant' => $variant,
      'target' => (string) $row['petsphere_to'],
    ];
  }

  $add = '/cart/add?id=' . rawurlencode($variant) . '&quantity=1&return_to=' . rawurlencode('/checkout?checkout[shipping_address][country]=MX');
  return [
    'store' => 'petsphere',
    'host' => $host,
    'variant' => $variant,
    'target' => $host . '/cart/clear?return_to=' . rawurlencode($add),
  ];
}

function ck_router_status() {
  return ck_router_status_from(ck_router_load());
}
