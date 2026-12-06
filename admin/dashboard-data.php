<?php
/**
 * Dashboard API
 * ?range=today|yesterday|7d|30d|90d|custom
 * ?from=YYYY-MM-DD&to=YYYY-MM-DD  (custom, máx. 90 días inclusive)
 */
error_reporting(E_ALL & ~E_DEPRECATED);
ini_set('display_errors', '0');
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

require __DIR__ . '/auth.php';
if (!ck_logged_in()) {
  http_response_code(401);
  echo json_encode(['ok' => false, 'error' => 'unauthorized']);
  exit;
}

$dataDir = __DIR__ . '/data';
$apiPath = $dataDir . '/shopify-api.json';
$dayFile = $dataDir . '/checkout-animafy-day.json';
$counterFile = $dataDir . '/checkout-rotate-counter.json';
$rotateFile = dirname(__DIR__) . '/recompensas/checkout-rotate.php';
$catalogPath = dirname(__DIR__) . '/catalog.json';
$GLOBALS['apiPath'] = $apiPath;

function dd_load_json($path, $default = []) {
  if (!is_file($path)) return $default;
  $j = json_decode((string) file_get_contents($path), true);
  return is_array($j) ? $j : $default;
}

function dd_money_key($n) {
  return number_format((float) $n, 2, '.', '');
}

function dd_parse_day($s) {
  $s = trim((string) $s);
  if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $s)) return null;
  $dt = DateTime::createFromFormat('Y-m-d', $s);
  if (!$dt || $dt->format('Y-m-d') !== $s) return null;
  return $dt;
}

function dd_get_token(array &$api, $store) {
  $row = $api[$store] ?? null;
  if (!is_array($row)) return '';
  $shop = preg_replace('/[^a-zA-Z0-9.-]/', '', (string) ($row['shop'] ?? ''));
  $token = trim((string) ($row['token'] ?? ''));
  $expires = (int) ($row['token_expires_at'] ?? 0);
  $now = time();
  if ($token !== '' && $expires > ($now + 120)) return $token;

  $cid = trim((string) ($row['client_id'] ?? ''));
  $sec = trim((string) ($row['client_secret'] ?? ''));
  if ($shop === '' || $cid === '' || $sec === '') return $token;

  $ch = curl_init('https://' . $shop . '/admin/oauth/access_token');
  curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_TIMEOUT => 12,
    CURLOPT_POST => true,
    CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'Accept: application/json'],
    CURLOPT_POSTFIELDS => json_encode([
      'client_id' => $cid,
      'client_secret' => $sec,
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
  @file_put_contents($GLOBALS['apiPath'], json_encode($api, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n", LOCK_EX);
  return $access;
}

function dd_fetch_paid_orders($shop, $token, $createdAtMinIso) {
  $shop = preg_replace('/[^a-zA-Z0-9.-]/', '', (string) $shop);
  if ($shop === '' || $token === '') return [null, 'missing'];
  $url = 'https://' . $shop . '/admin/api/2024-10/orders.json?' . http_build_query([
    'status' => 'any',
    'financial_status' => 'paid',
    'created_at_min' => $createdAtMinIso,
    'limit' => 250,
    'order' => 'created_at desc',
    'fields' => 'id,name,created_at,total_price,currency,financial_status,line_items,customer,referring_site,landing_site',
  ]);
  $ch = curl_init($url);
  curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_TIMEOUT => 25,
    CURLOPT_HTTPHEADER => [
      'X-Shopify-Access-Token: ' . $token,
      'Content-Type: application/json',
      'Accept: application/json',
    ],
  ]);
  $body = curl_exec($ch);
  $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
  curl_close($ch);
  if ($code < 200 || $code >= 300 || !is_string($body)) {
    return [null, 'http_' . $code];
  }
  $data = json_decode($body, true);
  $orders = $data['orders'] ?? null;
  if (!is_array($orders)) return [null, 'bad_json'];
  return [$orders, null];
}

$tz = new DateTimeZone('America/Bahia');
$now = new DateTime('now', $tz);
$today = $now->format('Y-m-d');

$range = strtolower(trim((string) ($_GET['range'] ?? '7d')));
$allowed = ['today' => 1, 'yesterday' => 1, '7d' => 1, '30d' => 1, '90d' => 1, 'custom' => 1];
if (!isset($allowed[$range])) $range = '7d';

$startLocal = clone $now;
$endLocal = clone $now;
$endLocal->setTime(23, 59, 59);
$label = '';
$rangeNote = null;

if ($range === 'custom') {
  $fromDt = dd_parse_day($_GET['from'] ?? '');
  $toDt = dd_parse_day($_GET['to'] ?? '');
  if (!$fromDt || !$toDt) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'invalid_dates', 'message' => 'Usa from/to en formato YYYY-MM-DD']);
    exit;
  }
  $fromDt->setTimezone($tz);
  $toDt->setTimezone($tz);
  if ($fromDt > $toDt) {
    $tmp = $fromDt; $fromDt = $toDt; $toDt = $tmp;
  }
  // clamp end to today
  $todayDt = clone $now;
  $todayDt->setTime(0, 0, 0);
  if ($toDt > $todayDt) $toDt = clone $todayDt;
  // max 90 days inclusive
  $span = (int) $fromDt->diff($toDt)->days + 1;
  if ($span > 90) {
    $fromDt = clone $toDt;
    $fromDt->modify('-89 days');
    $rangeNote = 'Rango limitado a 90 días (máximo).';
    $span = 90;
  }
  $startLocal = clone $fromDt;
  $startLocal->setTime(0, 0, 0);
  $endLocal = clone $toDt;
  $endLocal->setTime(23, 59, 59);
  $label = 'Personalizado';
} else {
  switch ($range) {
    case 'today':
      $startLocal->setTime(0, 0, 0);
      $label = 'Hoy';
      break;
    case 'yesterday':
      $startLocal->modify('-1 day')->setTime(0, 0, 0);
      $endLocal->modify('-1 day')->setTime(23, 59, 59);
      $label = 'Ayer';
      break;
    case '30d':
      $startLocal->modify('-29 days')->setTime(0, 0, 0);
      $label = 'Últimos 30 días';
      break;
    case '90d':
      $startLocal->modify('-89 days')->setTime(0, 0, 0);
      $label = 'Últimos 90 días';
      break;
    case '7d':
    default:
      $range = '7d';
      $startLocal->modify('-6 days')->setTime(0, 0, 0);
      $label = 'Últimos 7 días';
      break;
  }
}

$startUtc = clone $startLocal;
$startUtc->setTimezone(new DateTimeZone('UTC'));
$fetchMin = $startUtc->format('c');
$startTs = $startLocal->getTimestamp();
$endTs = $endLocal->getTimestamp();

$catalog = dd_load_json($catalogPath, []);
$products = [];
if (isset($catalog['products']) && is_array($catalog['products'])) {
  $products = $catalog['products'];
} elseif (is_array($catalog) && isset($catalog[0]['slug'])) {
  $products = $catalog;
}

$byPrice = [];
foreach ($products as $p) {
  if (!is_array($p)) continue;
  $slug = (string) ($p['slug'] ?? '');
  if ($slug === '') continue;
  $price = '0.00';
  if (!empty($p['variants'][0]['price'])) {
    $price = dd_money_key($p['variants'][0]['price']);
  }
  $img = '';
  if (!empty($p['images'][0]['url'])) $img = (string) $p['images'][0]['url'];
  $row = [
    'slug' => $slug,
    'name' => (string) ($p['name'] ?? $slug),
    'tracking_name' => (string) ($p['tracking_name'] ?? ''),
    'price' => (float) $price,
    'image' => $img,
    'agotado' => !empty($p['agotado']) || (isset($p['stock_text']) && strtoupper((string) $p['stock_text']) === 'AGOTADO'),
  ];
  if (!isset($byPrice[$price])) $byPrice[$price] = [];
  $byPrice[$price][] = $row;
}

function dd_match_store_product($priceKey, $byPrice) {
  $cands = $byPrice[$priceKey] ?? [];
  if (!$cands) return null;
  foreach ($cands as $c) {
    if (empty($c['agotado'])) return $c;
  }
  return $cands[0];
}

$api = dd_load_json($apiPath, []);
$storesOut = [];
$allOrders = [];
$slugStats = [];
$totalPaid = 0;
$totalRevenue = 0.0;
$mapped = 0;
$unmapped = 0;
$seriesMap = [];

foreach ($api as $store => $row) {
  if (!is_array($row)) continue;
  $shop = trim((string) ($row['shop'] ?? ''));
  $entry = [
    'store' => $store,
    'shop' => $shop,
    'ok' => false,
    'error' => null,
    'orders' => 0,
    'revenue' => 0.0,
  ];
  if ($shop === '') {
    $entry['error'] = 'no_shop';
    $storesOut[] = $entry;
    continue;
  }
  $token = dd_get_token($api, $store);
  if ($token === '') {
    $entry['error'] = 'token_failed';
    $storesOut[] = $entry;
    continue;
  }
  list($orders, $err) = dd_fetch_paid_orders($shop, $token, $fetchMin);
  if ($err) {
    $entry['error'] = $err;
    $storesOut[] = $entry;
    continue;
  }
  $entry['ok'] = true;

  foreach ($orders as $order) {
    $created = (string) ($order['created_at'] ?? '');
    try {
      $dt = new DateTime($created);
      $dt->setTimezone($tz);
      $ts = $dt->getTimestamp();
      $createdLocal = $dt->format('Y-m-d H:i');
      $dayLocal = $dt->format('Y-m-d');
    } catch (Exception $e) {
      continue;
    }
    if ($ts < $startTs || $ts > $endTs) continue;

    $total = (float) ($order['total_price'] ?? 0);
    $priceKey = dd_money_key($total);
    $entry['orders']++;
    $entry['revenue'] += $total;
    $totalPaid++;
    $totalRevenue += $total;

    if (!isset($seriesMap[$dayLocal])) {
      $seriesMap[$dayLocal] = ['day' => $dayLocal, 'orders' => 0, 'revenue' => 0.0];
    }
    $seriesMap[$dayLocal]['orders']++;
    $seriesMap[$dayLocal]['revenue'] += $total;

    $match = dd_match_store_product($priceKey, $byPrice);
    $storeProduct = null;
    if ($match) {
      $mapped++;
      $storeProduct = $match;
      $slug = $match['slug'];
      if (!isset($slugStats[$slug])) {
        $slugStats[$slug] = [
          'slug' => $slug,
          'name' => $match['name'],
          'tracking_name' => $match['tracking_name'],
          'image' => $match['image'],
          'price' => $match['price'],
          'agotado' => !empty($match['agotado']),
          'qty' => 0,
          'orders' => 0,
          'revenue' => 0.0,
        ];
      }
      $slugStats[$slug]['qty'] += 1;
      $slugStats[$slug]['orders'] += 1;
      $slugStats[$slug]['revenue'] += $total;
    } else {
      $unmapped++;
    }

    $allOrders[] = [
      'store' => $store,
      'id' => (string) ($order['id'] ?? ''),
      'name' => (string) ($order['name'] ?? ''),
      'created_at' => $createdLocal,
      'day' => $dayLocal,
      'total' => $total,
      'currency' => (string) ($order['currency'] ?? 'MXN'),
      'status' => (string) ($order['financial_status'] ?? 'paid'),
      'product' => $storeProduct ? $storeProduct['name'] : 'Sin match en catálogo',
      'product_slug' => $storeProduct ? $storeProduct['slug'] : '',
      'product_image' => $storeProduct ? $storeProduct['image'] : '',
      'mapped' => (bool) $storeProduct,
    ];
  }
  $storesOut[] = $entry;
}

usort($allOrders, function ($a, $b) {
  return strcmp($b['created_at'], $a['created_at']);
});

// más vendidos primero → menos vendidos
$topProducts = array_values($slugStats);
usort($topProducts, function ($a, $b) {
  if ($a['qty'] !== $b['qty']) return $b['qty'] <=> $a['qty'];
  if ($a['revenue'] !== $b['revenue']) return $b['revenue'] <=> $a['revenue'];
  return strcmp($a['name'], $b['name']);
});

$series = [];
$cursor = clone $startLocal;
$cursor->setTime(0, 0, 0);
$endDay = clone $endLocal;
$endDay->setTime(0, 0, 0);
while ($cursor <= $endDay) {
  $k = $cursor->format('Y-m-d');
  $series[] = [
    'day' => $k,
    'orders' => (int) ($seriesMap[$k]['orders'] ?? 0),
    'revenue' => round((float) ($seriesMap[$k]['revenue'] ?? 0), 2),
  ];
  $cursor->modify('+1 day');
}

$visitsPeriod = 0;
$visitsToday = 0;
$online = 0;
try {
  $pdo = new PDO('sqlite:' . $dataDir . '/checkout.sqlite');
  $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
  $st = $pdo->prepare('SELECT COUNT(*) FROM visits WHERE day = ?');
  $st->execute([$today]);
  $visitsToday = (int) $st->fetchColumn();
  $st = $pdo->prepare('SELECT COUNT(*) FROM visits WHERE day >= ? AND day <= ?');
  $st->execute([$startLocal->format('Y-m-d'), $endLocal->format('Y-m-d')]);
  $visitsPeriod = (int) $st->fetchColumn();
  $st = $pdo->query('SELECT COUNT(*) FROM presence WHERE last_seen > ' . (time() - 90));
  $online = (int) $st->fetchColumn();
} catch (Exception $e) {}

$animafyDay = dd_load_json($dayFile, []);
$seq = is_file($counterFile) ? (int) file_get_contents($counterFile) : 0;
$aov = $totalPaid > 0 ? ($totalRevenue / $totalPaid) : 0;
$daysCount = (int) $startLocal->diff($endLocal)->days + 1;

echo json_encode([
  'ok' => true,
  'generated_at' => $now->format('c'),
  'tz' => 'America/Bahia',
  'range' => $range,
  'range_label' => $label,
  'range_start' => $startLocal->format('Y-m-d'),
  'range_end' => $endLocal->format('Y-m-d'),
  'range_days' => $daysCount,
  'range_note' => $rangeNote,
  'max_days' => 90,
  'summary' => [
    'paid_orders' => $totalPaid,
    'revenue' => round($totalRevenue, 2),
    'aov' => round($aov, 2),
    'visits_today' => $visitsToday,
    'visits_period' => $visitsPeriod,
    'online_now' => $online,
    'catalog_products' => count($products),
    'mapped_orders' => $mapped,
    'unmapped_orders' => $unmapped,
    'map_rate' => $totalPaid > 0 ? round(($mapped / $totalPaid) * 100, 1) : 0,
    'checkout_seq' => $seq,
  ],
  'stores' => $storesOut,
  'top_products' => $topProducts,
  'orders' => array_slice($allOrders, 0, 150),
  'series' => $series,
  'routing' => [
    'mode' => 'petsphere + 1 animafy/dia',
    'rotate_file' => is_file($rotateFile),
    'go_shop_file' => is_file(dirname(__DIR__) . '/recompensas/go-shop.php'),
    'referrer_policy' => 'no-referrer',
    'animafy_day' => $animafyDay['date'] ?? null,
    'animafy_used_today' => (int) ($animafyDay['animafy'] ?? $animafyDay['count'] ?? 0),
    'shopify_sees_funnel_domain' => false,
    'note' => 'Ranking = productos de tu tienda (más → menos vendidos). Match por precio.',
  ],
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
