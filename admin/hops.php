<?php

function hop_db() {
  static $pdo = null;
  if ($pdo) return $pdo;
  $dir = __DIR__ . '/data';
  if (!is_dir($dir)) mkdir($dir, 0755);
  $pdo = new PDO('sqlite:' . $dir . '/checkout.sqlite');
  $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
  try { $pdo->exec('PRAGMA journal_mode = WAL'); } catch (Exception $e) {}
  try { $pdo->exec('PRAGMA busy_timeout = 5000'); } catch (Exception $e) {}
  $pdo->exec('CREATE TABLE IF NOT EXISTS hops (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    created_at TEXT NOT NULL,
    source TEXT NOT NULL,
    target_host TEXT NOT NULL,
    kind TEXT NOT NULL,
    variant TEXT NOT NULL,
    clean INTEGER NOT NULL,
    reason TEXT NOT NULL,
    session_key TEXT NOT NULL DEFAULT \'\'
  )');
  $cols = [];
  foreach ($pdo->query('PRAGMA table_info(hops)') as $col) {
    $cols[$col['name']] = true;
  }
  if (empty($cols['session_key'])) {
    $pdo->exec("ALTER TABLE hops ADD COLUMN session_key TEXT NOT NULL DEFAULT ''");
  }
  $pdo->exec('CREATE TABLE IF NOT EXISTS meta (
    key TEXT PRIMARY KEY,
    value TEXT NOT NULL
  )');
  return $pdo;
}

function hop_admin_tz() {
  return new DateTimeZone('America/Sao_Paulo');
}

function hop_today_start() {
  $start = new DateTime('today', hop_admin_tz());
  $start->setTimezone(new DateTimeZone('UTC'));
  return $start->format('c');
}

/** today | yesterday | 7d — sempre 00:00 → 00:00 (Brasília). */
function hop_range_bounds($range) {
  $range = in_array($range, ['today', 'yesterday', '7d'], true) ? $range : 'today';
  $tz = hop_admin_tz();
  $utc = new DateTimeZone('UTC');
  // "today" = meia-noite local de hoje (00:00:00)
  $today = new DateTime('today', $tz);

  if ($range === 'yesterday') {
    $startLocal = (clone $today)->modify('-1 day'); // 00:00 ontem
    $endLocal = clone $today; // 00:00 hoje
    $label = 'Ontem';
  } elseif ($range === '7d') {
    $startLocal = (clone $today)->modify('-6 days'); // 00:00 há 6 dias
    $endLocal = (clone $today)->modify('+1 day'); // 00:00 amanhã
    $label = 'Últimos 7 dias';
  } else {
    $startLocal = clone $today; // 00:00 hoje
    $endLocal = (clone $today)->modify('+1 day'); // 00:00 amanhã
    $label = 'Hoje';
  }

  $days = [];
  $cursor = clone $startLocal;
  $endWalk = ($range === '7d') ? $endLocal : (clone $startLocal)->modify('+1 day');
  while ($cursor < $endWalk) {
    $days[] = $cursor->format('Y-m-d');
    $cursor->modify('+1 day');
  }

  return [
    'range' => $range,
    'label' => $label,
    'days' => $days,
    'start' => (clone $startLocal)->setTimezone($utc)->format('c'),
    'end' => (clone $endLocal)->setTimezone($utc)->format('c'),
  ];
}

function hop_clicks_since() {
  $db = hop_db();
  // v1 = contador começa nesta publicação
  $key = 'buy_clicks_since_v1';
  $stmt = $db->prepare('SELECT value FROM meta WHERE key = ?');
  $stmt->execute([$key]);
  $value = $stmt->fetchColumn();
  if ($value) return (string) $value;
  $now = gmdate('c');
  $db->prepare('INSERT INTO meta (key, value) VALUES (?, ?)')->execute([$key, $now]);
  return $now;
}

function hop_source_path($referrer, $page = '') {
  $page = trim((string) $page);
  if ($page !== '' && strpos($page, '/') === 0) {
    return substr($page, 0, 180);
  }
  $referrer = trim((string) $referrer);
  if ($referrer === '') return '';
  $parts = parse_url($referrer);
  if (!is_array($parts)) return '';
  $host = strtolower($parts['host'] ?? '');
  $path = $parts['path'] ?? '/';
  if ($host === '' || $host === 'mercadolibreruleta.com' || $host === 'www.mercadolibreruleta.com' || $host === 'mercadolibreroleta.com' || $host === 'www.mercadolibreroleta.com' || $host === 'mlruleta.com' || $host === 'www.mlruleta.com' || $host === '127.0.0.1') {
    return substr($path, 0, 180);
  }
  return substr($host . $path, 0, 180);
}

function hop_record(array $raw) {
  $target = (string) ($raw['target'] ?? '');
  $parts = parse_url($target);
  $host = strtolower($parts['host'] ?? '');
  $kind = ($raw['kind'] ?? '') === 'ir-al-pago' ? 'ir-al-pago' : 'cart';
  $variant = preg_replace('/\D/', '', (string) ($raw['variant'] ?? ''));
  $cleanHosts = ['petsphere.lol' => true, 'nordhaus.lol' => true, 'www.petsphere.lol' => true, 'www.nordhaus.lol' => true];
  $clean = isset($cleanHosts[$host]) && $variant !== '';
  $reason = $clean
    ? ('Destino ' . $host . ', domínio deste site oculto')
    : 'Destino fora de petsphere/nordhaus';
  $session = preg_replace('/[^a-zA-Z0-9_-]/', '', (string) ($raw['session_key'] ?? ''));
  // page = path real do produto; referrer = fallback
  $source = hop_source_path($raw['referrer'] ?? '', $raw['page'] ?? '');
  if ($session === '') {
    $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? '');
    $ua = (string) ($_SERVER['HTTP_USER_AGENT'] ?? '');
    $session = 'h' . substr(sha1($ip . '|' . $ua . '|' . gmdate('Y-m-d')), 0, 20);
  }
  // fetch + sendBeacon no mesmo clique → 1 clique só (janela 4s)
  try {
    $dup = hop_db()->prepare(
      'SELECT clean, reason FROM hops WHERE session_key = ? AND variant = ? AND kind = ? AND created_at >= ? ORDER BY id DESC LIMIT 1'
    );
    $dup->execute([substr($session, 0, 80), substr($variant, 0, 20), $kind, gmdate('c', time() - 4)]);
    $prev = $dup->fetch(PDO::FETCH_ASSOC);
    if ($prev) {
      return ['clean' => ((int) $prev['clean']) === 1, 'reason' => (string) $prev['reason'], 'dup' => true];
    }
  } catch (Exception $e) {}

  $stmt = hop_db()->prepare('INSERT INTO hops (created_at, source, target_host, kind, variant, clean, reason, session_key) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
  $stmt->execute([
    gmdate('c'),
    $source,
    substr($host, 0, 80),
    $kind,
    substr($variant, 0, 20),
    $clean ? 1 : 0,
    $reason,
    substr($session, 0, 80),
  ]);
  // Comprar também conta como entrada/live (pulse às vezes some por adblock em "track")
  if (function_exists('ck_presence') && $source !== '') {
    try {
      ck_presence([
        'session_key' => $session,
        'page' => $source,
      ]);
    } catch (Exception $e) {}
  }
  return ['clean' => $clean, 'reason' => $reason, 'dup' => false];
}

function hop_catalog() {
  $file = __DIR__ . '/data/catalog.json';
  if (is_file($file)) {
    $json = json_decode((string) file_get_contents($file), true);
    if (is_array($json) && !empty($json['buttons'])) {
      return $json;
    }
  }
  // Fallback: varre HTML se o catálogo não estiver no servidor
  $root = dirname(__DIR__) . '/recompensas';
  $buttons = [];
  foreach (glob($root . '/*/index.html') ?: [] as $path) {
    $html = (string) file_get_contents($path);
    $slug = basename(dirname($path));
    if (!preg_match_all("/goPetsphereCheckout\\(['\"]([^'\"]+)['\"]\\)/", $html, $found)) continue;
    foreach ($found[1] as $url) {
      $variant = '';
      if (preg_match('/(?:variant=|\\/cart\\/|[?&]id=)(\\d+)/', $url, $vm)) $variant = $vm[1];
      $buttons[] = [
        'slug' => $slug,
        'url' => $url,
        'variant' => $variant,
        'kind' => strpos($url, 'ir-al-pago') !== false ? 'ir-al-pago' : 'cart',
        'ok' => strpos($url, 'https://petsphere.lol/') === 0,
      ];
    }
  }
  return ['buttons' => $buttons, 'count' => count($buttons)];
}

function hop_audit() {
  $root = dirname(__DIR__) . '/recompensas';
  $checks = [];
  $hopJs = is_file($root . '/js/shopify-hop.js') ? file_get_contents($root . '/js/shopify-hop.js') : '';
  $goFile = is_file($root . '/go/index.php') ? ($root . '/go/index.php') : ($root . '/go/index.html');
  $go = is_file($goFile) ? file_get_contents($goFile) : '';
  $catalog = hop_catalog();
  $buttons = $catalog['buttons'] ?? [];
  $buttonCount = (int) ($catalog['count'] ?? count($buttons));
  $bad = [];
  foreach ($buttons as $btn) {
    if (empty($btn['ok'])) $bad[] = $btn['slug'] ?? '?';
  }

  $checks[] = [
    'ok' => strpos($hopJs, 'noreferrer') !== false && strpos($hopJs, 'leaveClean') !== false,
    'label' => 'Comprar sai sem mostrar este domínio',
    'detail' => 'O clique usa noreferrer direto para petsphere.lol.',
  ];
  $checks[] = [
    'ok' => strpos($go, 'content="no-referrer"') !== false && strpos($go, 'noreferrer') !== false,
    'label' => 'O salto de reserva também apaga o domínio',
    'detail' => 'A Shopify não recebe mlruleta.com como origem.',
  ];
  $checks[] = [
    'ok' => strpos($hopJs, 'recompensas/go') !== false,
    'label' => 'Comprar passa pelo hop /recompensas/go',
    'detail' => 'Roteia petsphere/nordhaus com noreferrer — Shopify não vê este domínio.',
  ];
  $checks[] = [
    'ok' => strpos($hopJs, '/admin/hop.php') !== false,
    'label' => 'Cliques no Comprar são registrados',
    'detail' => 'Cada clique entra no contador do painel (fetch + beacon).',
  ];
  $checks[] = [
    'ok' => $buttonCount > 0 && !$bad,
    'label' => $buttonCount . ' botões Comprar no site',
    'detail' => $bad ? ('Fora do padrão: ' . implode(', ', array_unique($bad))) : 'Todos apontam para petsphere.lol via hop.',
  ];

  $iphone = is_file($root . '/iphone18-vinho/index.html') ? file_get_contents($root . '/iphone18-vinho/index.html') : '';
  $checks[] = [
    'ok' => strpos($iphone, '55202387034450') !== false && strpos($iphone, 'https://petsphere.lol/pages/ir-al-pago?') !== false,
    'label' => 'iPhone 18 Pro Borgoña usa a página ir-al-pago',
    'detail' => 'Variante 55202387034450.',
  ];

  $ok = true;
  foreach ($checks as $check) {
    if (!$check['ok']) $ok = false;
  }
  return ['ok' => $ok, 'checks' => $checks, 'products' => $buttonCount, 'buttons' => $buttons];
}

function hop_summary($range = 'today') {
  require_once __DIR__ . '/store.php';
  $bounds = hop_range_bounds($range);
  $since = hop_clicks_since();
  $start = $bounds['start'];
  $end = $bounds['end'];
  $db = hop_db();

  $totalStmt = $db->prepare('SELECT COUNT(*) FROM hops WHERE created_at >= ?');
  $totalStmt->execute([$since]);
  $clicksTotal = (int) $totalStmt->fetchColumn();

  $periodStmt = $db->prepare('SELECT COUNT(*) FROM hops WHERE created_at >= ? AND created_at < ?');
  $periodStmt->execute([$start, $end]);
  $clicksPeriod = (int) $periodStmt->fetchColumn();

  $cleanPeriod = $db->prepare('SELECT COUNT(*) FROM hops WHERE created_at >= ? AND created_at < ? AND clean = 1');
  $cleanPeriod->execute([$start, $end]);
  $dirtyPeriod = $db->prepare('SELECT COUNT(*) FROM hops WHERE created_at >= ? AND created_at < ? AND clean = 0');
  $dirtyPeriod->execute([$start, $end]);
  $dirtyDay = (int) $dirtyPeriod->fetchColumn();
  $cleanDay = (int) $cleanPeriod->fetchColumn();

  $rows = $db->prepare('SELECT created_at, source, target_host, kind, variant, clean, reason FROM hops WHERE created_at >= ? AND created_at < ? ORDER BY id DESC LIMIT 40');
  $rows->execute([$start, $end]);

  $byProduct = $db->prepare('SELECT variant, COUNT(*) AS n FROM hops WHERE created_at >= ? AND created_at < ? AND variant != "" GROUP BY variant ORDER BY n DESC LIMIT 12');
  $byProduct->execute([$start, $end]);

  $funnel = ck_funnel_range($bounds['days']);
  $entered = (int) $funnel['entered'];
  $funil = (int) ($funnel['funil'] ?? ($funnel['roleta'] + $funnel['recompensas']));

  $uniqueBuy = $db->prepare('SELECT COUNT(DISTINCT session_key) FROM hops WHERE created_at >= ? AND created_at < ? AND session_key != ""');
  $uniqueBuy->execute([$start, $end]);
  $buyersUnique = (int) $uniqueBuy->fetchColumn();
  $legacyBuy = $db->prepare('SELECT COUNT(*) FROM hops WHERE created_at >= ? AND created_at < ? AND session_key = ""');
  $legacyBuy->execute([$start, $end]);
  $buyersUnique += (int) $legacyBuy->fetchColumn();

  // Taxa em cima do funil (quem viu roleta/recompensas). Se funil=0, usa entrada.
  $baseRate = $funil > 0 ? $funil : $entered;
  $rateClicks = $baseRate > 0 ? round(100 * $clicksPeriod / $baseRate, 1) : null;
  $rateLeads = $baseRate > 0 ? round(100 * $buyersUnique / $baseRate, 1) : null;

  $audit = hop_audit();
  $lastHop = $db->query('SELECT created_at, source, variant, kind FROM hops ORDER BY id DESC LIMIT 1')->fetch(PDO::FETCH_ASSOC) ?: null;

  $checkout = ['active' => 'petsphere', 'nordhaus_sales' => 0, 'nordhaus_sale_limit' => 4, 'lock_store' => null];
  try {
    require_once __DIR__ . '/checkout-router.php';
    $checkout = ck_router_status();
  } catch (Exception $e) {}

  return [
    'ok' => true,
    'range' => $bounds['range'],
    'range_label' => $bounds['label'],
    'checkout' => $checkout,
    'clean' => $audit['ok'] && $dirtyDay === 0,
    'audit_ok' => $audit['ok'],
    'checks' => $audit['checks'],
    'products' => $audit['products'],
    'live' => ck_live_leads(),
    'funnel' => [
      'day' => $funnel['day'],
      'label' => $bounds['label'],
      'entered' => $entered,
      'funil' => $funil,
      'roleta' => (int) $funnel['roleta'],
      'recompensas' => (int) $funnel['recompensas'],
      'cloaker' => (int) ($funnel['cloaker'] ?? 0),
      'entrada' => (int) ($funnel['entrada'] ?? 0),
      'loja' => (int) $funnel['loja'],
      'produto' => (int) $funnel['produto'],
      'site' => (int) $funnel['site'],
      'comprar_clicks' => $clicksPeriod,
      'comprar_leads' => $buyersUnique,
      'rate_clicks' => $rateClicks,
      'rate_leads' => $rateLeads,
    ],
    'traffic' => [
      'entered_today' => $entered,
      'shopify_today' => $clicksPeriod,
      'rate' => $rateClicks,
    ],
    'clicks' => [
      'total' => $clicksTotal,
      'today' => $clicksPeriod,
      'period' => $clicksPeriod,
      'since' => $since,
      'last' => $lastHop,
    ],
    'today' => [
      'hops' => $clicksPeriod,
      'clean' => $cleanDay,
      'dirty' => $dirtyDay,
    ],
    'by_variant' => $byProduct->fetchAll(PDO::FETCH_ASSOC),
    'recent' => $rows->fetchAll(PDO::FETCH_ASSOC),
    'updated_at' => gmdate('c'),
  ];
}
