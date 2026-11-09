<?php
/**
 * Roteador petsphere ↔ nordhaus por lote de vendas.
 * Começa em petsphere. A cada batch_limit vendas da loja ativa, troca.
 *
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
    'batch_limit' => 10,
    'petsphere_batch_limit' => 10,
    'nordhaus_batch_limit' => 4,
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
    'lock_store' => null,
    'rotation_paused' => false,
    'pause_reason' => '',
    'lock_until' => null,
  ];
}

/** true se a rotação está travada em petsphere (pause, lock_store ou lock_until no futuro). */
function ck_router_is_locked(array $cfg) {
  if (!empty($cfg['rotation_paused'])) return true;
  if (($cfg['lock_store'] ?? null) === 'petsphere') return true;
  $until = $cfg['lock_until'] ?? null;
  if ($until === null || $until === '') return false;
  $ts = strtotime((string) $until);
  return $ts !== false && time() < $ts;
}

function ck_router_batch_limit_for(array $cfg, $store) {
  $store = $store === 'nordhaus' ? 'nordhaus' : 'petsphere';
  if ($store === 'nordhaus') {
    return max(1, (int) ($cfg['nordhaus_batch_limit'] ?? $cfg['batch_limit'] ?? 4));
  }
  return max(1, (int) ($cfg['petsphere_batch_limit'] ?? $cfg['batch_limit'] ?? 10));
}

/**
 * Trava só petsphere.
 * $mode = 'until_told' → pause permanente até liberar de novo
 * $mode = 'today' → só até 00:00 America/Bahia (amanhã)
 */
function ck_router_lock_petsphere($reason = 'só petsphere — nordhaus fora', $mode = 'until_told') {
  $cfg = ck_router_load();
  $cfg['active_store'] = 'petsphere';
  $cfg['pause_reason'] = (string) $reason;
  if ($mode === 'today') {
    $tz = new DateTimeZone('America/Bahia');
    $until = new DateTime('tomorrow', $tz);
    $until->setTime(0, 0, 0);
    $cfg['lock_store'] = null;
    $cfg['rotation_paused'] = false;
    $cfg['lock_until'] = $until->format(DateTime::ATOM);
  } else {
    $cfg['lock_store'] = 'petsphere';
    $cfg['rotation_paused'] = true;
    $cfg['lock_until'] = null;
  }
  ck_router_save($cfg);
  return ck_router_status_from($cfg);
}

function ck_router_lock_petsphere_today($reason = 'apenas petsphere hoje') {
  return ck_router_lock_petsphere($reason, 'today');
}

function ck_router_unlock_rotation($reason = '') {
  $cfg = ck_router_load();
  $cfg['lock_store'] = null;
  $cfg['rotation_paused'] = false;
  $cfg['lock_until'] = null;
  $cfg['pause_reason'] = (string) $reason;
  if (($cfg['active_store'] ?? '') !== 'nordhaus') {
    $cfg['active_store'] = 'petsphere';
  }
  ck_router_save($cfg);
  return ck_router_status_from($cfg);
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
  if (!isset($json['batch_limit'])) $json['batch_limit'] = 10;
  if (!isset($json['petsphere_batch_limit'])) $json['petsphere_batch_limit'] = 10;
  if (!isset($json['nordhaus_batch_limit'])) $json['nordhaus_batch_limit'] = 4;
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
  // Pausado / travado / lock_until → só petsphere
  if (ck_router_is_locked($cfg)) {
    $cfg['active_store'] = 'petsphere';
    return 'petsphere';
  }
  $store = (string) ($cfg['active_store'] ?? 'petsphere');
  return $store === 'nordhaus' ? 'nordhaus' : 'petsphere';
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
  $limit = ck_router_batch_limit_for($cfg, $active);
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

  $paused = ck_router_is_locked($cfg);
  if ($newCount > 0) {
    $batch = (int) ($cfg['batch_sales'] ?? 0) + $newCount;
    if ($paused) {
      // conta vendas mas não troca de loja
      $cfg['batch_sales'] = $batch;
      $cfg['active_store'] = 'petsphere';
    } else {
      while ($batch >= $limit) {
        $batch -= $limit;
        $active = $active === 'petsphere' ? 'nordhaus' : 'petsphere';
        $limit = ck_router_batch_limit_for($cfg, $active);
      }
      $cfg['batch_sales'] = $batch;
      $cfg['active_store'] = $active;
    }
  }
  if ($paused) {
    $cfg['active_store'] = 'petsphere';
  }

  ck_router_save($cfg);
  return ck_router_status_from($cfg) + [
    'synced' => true,
    'throttled' => false,
    'new_sales' => $newCount,
  ];
}

function ck_router_status_from(array $cfg) {
  $active = ck_router_pick_store($cfg);
  $limit = ck_router_batch_limit_for($cfg, $active);
  $batch = (int) ($cfg['batch_sales'] ?? 0);
  $petsphereLimit = ck_router_batch_limit_for($cfg, 'petsphere');
  $nordhausLimit = ck_router_batch_limit_for($cfg, 'nordhaus');
  $hasToken = [
    'petsphere' => ck_router_store_api_ready('petsphere'),
    'nordhaus' => ck_router_store_api_ready('nordhaus'),
  ];
  $paused = ck_router_is_locked($cfg);
  $lockUntil = $cfg['lock_until'] ?? null;
  if ($lockUntil !== null && $lockUntil !== '') {
    $ts = strtotime((string) $lockUntil);
    if ($ts === false || time() >= $ts) $lockUntil = null;
  } else {
    $lockUntil = null;
  }
  return [
    'active' => $active,
    'active_store' => $active,
    'batch_sales' => $batch,
    'batch_limit' => $limit,
    'petsphere_batch_limit' => $petsphereLimit,
    'nordhaus_batch_limit' => $nordhausLimit,
    'remaining' => max(0, $limit - $batch),
    'next_store' => $paused ? 'petsphere' : ($active === 'petsphere' ? 'nordhaus' : 'petsphere'),
    'mode' => $paused ? 'locked_petsphere' : 'api_poll',
    'rotation_paused' => $paused,
    'pause_reason' => (string) ($cfg['pause_reason'] ?? ''),
    'lock_until' => $lockUntil,
    'api_ready' => $hasToken['petsphere'] && $hasToken['nordhaus'],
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
  $store = ck_router_pick_store($cfg);

  if ($store === 'nordhaus' && empty($row['nordhaus'])) {
    $store = 'petsphere';
  }

  $host = rtrim($stores[$store] ?? $stores['petsphere'], '/');
  $variant = $store === 'nordhaus' ? (string) $row['nordhaus'] : (string) $row['petsphere'];

  if ($store === 'petsphere' && !empty($row['petsphere_to'])) {
    return [
      'store' => 'petsphere',
      'host' => $host,
      'variant' => $variant,
      'target' => (string) $row['petsphere_to'],
    ];
  }

  $add = '/cart/add?id=' . rawurlencode($variant) . '&quantity=1&return_to=' . rawurlencode('/checkout?checkout[shipping_address][country]=MX');
  return [
    'store' => $store,
    'host' => $host,
    'variant' => $variant,
    'target' => $host . '/cart/clear?return_to=' . rawurlencode($add),
  ];
}

function ck_router_status() {
  return ck_router_status_from(ck_router_load());
}
