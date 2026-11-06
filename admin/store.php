<?php

function ck_db() {
  static $pdo = null;
  if ($pdo) return $pdo;
  $dir = __DIR__ . '/data';
  if (!is_dir($dir)) mkdir($dir, 0750, true);
  $pdo = new PDO('sqlite:' . $dir . '/checkout.sqlite');
  $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
  $pdo->exec('CREATE TABLE IF NOT EXISTS events (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    created_at TEXT NOT NULL,
    type TEXT NOT NULL,
    session_key TEXT,
    product_id TEXT,
    product_name TEXT,
    amount_mxn REAL,
    email TEXT,
    nombre TEXT,
    telefono TEXT,
    message TEXT,
    page TEXT,
    ip TEXT
  )');
  $pdo->exec('CREATE INDEX IF NOT EXISTS events_type_time ON events(type, created_at)');
  $pdo->exec('CREATE INDEX IF NOT EXISTS events_session ON events(session_key)');
  $pdo->exec('CREATE TABLE IF NOT EXISTS presence (
    session_key TEXT PRIMARY KEY,
    last_seen INTEGER NOT NULL,
    page TEXT,
    area TEXT
  )');
  $pdo->exec('CREATE TABLE IF NOT EXISTS visits (
    day TEXT NOT NULL,
    session_key TEXT NOT NULL,
    first_seen TEXT NOT NULL,
    last_page TEXT,
    area TEXT NOT NULL DEFAULT \'\',
    PRIMARY KEY (day, session_key)
  )');
  try { $pdo->exec('PRAGMA journal_mode = WAL'); } catch (Exception $e) {}
  try { $pdo->exec('PRAGMA busy_timeout = 5000'); } catch (Exception $e) {}
  $visitCols = [];
  foreach ($pdo->query('PRAGMA table_info(visits)') as $col) {
    $visitCols[$col['name']] = true;
  }
  if (empty($visitCols['area'])) {
    $pdo->exec("ALTER TABLE visits ADD COLUMN area TEXT NOT NULL DEFAULT ''");
  }
  $pdo->exec('CREATE TABLE IF NOT EXISTS visit_pages (
    day TEXT NOT NULL,
    session_key TEXT NOT NULL,
    bucket TEXT NOT NULL,
    PRIMARY KEY (day, session_key, bucket)
  )');
  $pdo->exec('CREATE INDEX IF NOT EXISTS visit_pages_day_bucket ON visit_pages(day, bucket)');
  $pdo->exec('CREATE TABLE IF NOT EXISTS carts (
    id TEXT PRIMARY KEY,
    created_at TEXT NOT NULL,
    updated_at TEXT NOT NULL,
    status TEXT NOT NULL,
    reached_checkout INTEGER NOT NULL DEFAULT 0,
    pay_clicked INTEGER NOT NULL DEFAULT 0,
    product_id TEXT,
    product_name TEXT,
    amount_mxn REAL,
    image TEXT,
    email TEXT,
    nombre TEXT,
    telefono TEXT,
    session_key TEXT,
    note TEXT
  )');
  $pdo->exec('CREATE INDEX IF NOT EXISTS carts_status_time ON carts(status, created_at)');
  ck_ensure_cart_columns($pdo);
  return $pdo;
}

function ck_ensure_cart_columns($pdo) {
  $have = [];
  foreach ($pdo->query('PRAGMA table_info(carts)') as $col) {
    $have[$col['name']] = true;
  }
  $add = [
    'calle' => 'TEXT',
    'numero_ext' => 'TEXT',
    'colonia' => 'TEXT',
    'cp' => 'TEXT',
    'ciudad' => 'TEXT',
    'estado' => 'TEXT',
    'referencias' => 'TEXT',
  ];
  foreach ($add as $name => $type) {
    if (empty($have[$name])) {
      $pdo->exec('ALTER TABLE carts ADD COLUMN ' . $name . ' ' . $type . " NOT NULL DEFAULT ''");
    }
  }
}

function ck_path_only($page) {
  $page = (string) $page;
  $path = parse_url($page, PHP_URL_PATH);
  if (!is_string($path) || $path === '') {
    $path = explode('?', $page, 2)[0];
  }
  return $path !== '' ? $path : '/';
}

function ck_area($page) {
  $page = (string) $page;
  $path = ck_path_only($page);
  // Página branca / safe do cloaker (TWR)
  if (preg_match('#responda\.html|/family[=%]|error404|wp-embed-responsive#i', $page)) return 'cloaker';
  if (strpos($page, '/checkout/shopify') === 0) return 'shopify';
  if (strpos($page, '/cart') === 0) return 'cart';
  if (strpos($page, '/checkout') === 0 || strpos($page, '/pago') !== false) return 'checkout';
  if (strpos($path, '/roleta') === 0) return 'roleta';
  if (strpos($path, '/recompensas/go') === 0) return 'site';
  if (preg_match('#^/recompensas/?$#', $path) || $path === '/' || $path === '/index.html') return 'loja';
  if (strpos($path, '/recompensas/') === 0) return 'produto';
  // Link curto do anúncio/cloaker: /3k548ykhxw/
  if (preg_match('#^/[a-zA-Z0-9_-]{6,32}/?$#', $path)) return 'entrada';
  return 'site';
}

function ck_mx_day() {
  // Dia civil do admin: 00:00–00:00 horário de Brasília
  return (new DateTime('now', new DateTimeZone('America/Sao_Paulo')))->format('Y-m-d');
}

function ck_mark_visit_page($day, $session, $bucket) {
  if ($day === '' || $session === '' || $bucket === '') return;
  try {
    ck_db()->prepare('INSERT OR IGNORE INTO visit_pages (day, session_key, bucket) VALUES (?, ?, ?)')
      ->execute([$day, $session, $bucket]);
  } catch (Exception $e) {}
}

/**
 * @param array $opts track=false → só live (presence), não conta funil/visits
 */
function ck_presence(array $row, array $opts = []) {
  $key = ck_clip($row['session_key'] ?? '', 80);
  $page = ck_clip($row['page'] ?? '', 180);
  if ($key === '' || strpos($page, '/admin') === 0) return false;
  $track = ($opts['track'] ?? true) !== false;
  $db = ck_db();
  $area = ck_area($page);
  $bucket = ck_visit_bucket($page, $area);
  $day = ck_mx_day();
  $db->prepare('INSERT INTO presence (session_key, last_seen, page, area)
    VALUES (?, ?, ?, ?)
    ON CONFLICT(session_key) DO UPDATE SET last_seen = excluded.last_seen, page = excluded.page, area = excluded.area')
    ->execute([$key, time(), $page, $area]);
  $db->prepare('DELETE FROM presence WHERE last_seen < ?')->execute([time() - 600]);
  if ($track && $area !== 'shopify') {
    try {
      // Atualiza última página; não congela na primeira (entrada do cloaker)
      $db->prepare('INSERT INTO visits (day, session_key, first_seen, last_page, area) VALUES (?, ?, ?, ?, ?)
        ON CONFLICT(day, session_key) DO UPDATE SET last_page = excluded.last_page, area = excluded.area')
        ->execute([$day, $key, gmdate('c'), $page, $area]);
      ck_mark_visit_page($day, $key, $bucket);
    } catch (Exception $e) {}
  }
  return true;
}

/** Remove roleta fantasma (marcados no 302 do slug sem pageview real). */
function ck_repair_funnel_day($day = null) {
  $day = $day ?: ck_mx_day();
  $db = ck_db();
  try {
    $tz = new DateTimeZone('America/Sao_Paulo');
    $start = (new DateTime($day . ' 00:00:00', $tz))->setTimezone(new DateTimeZone('UTC'))->format('c');
    $end = (new DateTime($day . ' 00:00:00', $tz))->modify('+1 day')->setTimezone(new DateTimeZone('UTC'))->format('c');

    $keep = [];
    foreach ($db->query("SELECT session_key FROM visits WHERE day = " . $db->quote($day) . " AND (last_page LIKE '/roleta%' OR area = 'roleta')") as $r) {
      $keep[$r['session_key']] = true;
    }
    foreach ($db->query("SELECT session_key FROM visit_pages WHERE day = " . $db->quote($day) . " AND bucket = 'recompensas'") as $r) {
      $keep[$r['session_key']] = true;
    }
    foreach ($db->query("SELECT session_key FROM hops WHERE created_at >= " . $db->quote($start) . " AND created_at < " . $db->quote($end) . " AND session_key != ''") as $r) {
      $keep[$r['session_key']] = true;
    }
    $del = $db->prepare('DELETE FROM visit_pages WHERE day = ? AND bucket = ? AND session_key = ?');
    foreach ($db->query("SELECT session_key FROM visit_pages WHERE day = " . $db->quote($day) . " AND bucket = 'roleta'") as $r) {
      $sk = $r['session_key'];
      if (!isset($keep[$sk])) {
        $del->execute([$day, 'roleta', $sk]);
      }
    }
  } catch (Exception $e) {}
}

function ck_visits_today() {
  $stmt = ck_db()->prepare('SELECT COUNT(DISTINCT session_key) FROM visit_pages WHERE day = ?');
  $stmt->execute([ck_mx_day()]);
  return (int) $stmt->fetchColumn();
}

function ck_visit_bucket($page, $area = '') {
  $page = (string) $page;
  $area = (string) $area;
  $path = ck_path_only($page);
  if ($area === 'cloaker' || preg_match('#responda\.html|/family[=%]#i', $page)) return 'cloaker';
  // roleta/recompensas ANTES do slug curto (senão /recompensas vira "entrada")
  if (strpos($path, '/roleta') === 0 || $area === 'roleta') return 'roleta';
  if (strpos($path, '/recompensas') === 0 || $area === 'loja' || $area === 'produto') return 'recompensas';
  if ($area === 'entrada' || preg_match('#^/[a-zA-Z0-9_-]{6,32}/?$#', $path)) return 'entrada';
  return 'outro';
}

/** Backfill visit_pages a partir de visits (idempotente). */
function ck_backfill_visit_pages() {
  $db = ck_db();
  foreach ($db->query('SELECT day, session_key, last_page, area FROM visits') as $row) {
    // Reclassifica area vazia / site que na verdade é entrada ou roleta
    $page = (string) ($row['last_page'] ?? '');
    $area = (string) ($row['area'] ?? '');
    if ($area === '' || $area === 'site') {
      $area = ck_area($page);
    }
    $bucket = ck_visit_bucket($page, $area);
    ck_mark_visit_page($row['day'], $row['session_key'], $bucket);
  }
}

/** Funil: únicos por etapa (mesmo lead pode estar em roleta E recompensas). */
function ck_funnel_range(array $days) {
  $days = array_values(array_filter(array_map('strval', $days)));
  $roleta = 0;
  $recompensas = 0;
  $cloaker = 0;
  $entrada = 0;
  $outro = 0;
  $total = 0;
  $funil = 0;
  if ($days) {
    $db = ck_db();
    ck_backfill_visit_pages();
    foreach ($days as $d) {
      ck_repair_funnel_day($d);
    }
    // Hops do período → marca recompensas
    try {
      $tz = new DateTimeZone('America/Sao_Paulo');
      $start = (new DateTime($days[0] . ' 00:00:00', $tz))->setTimezone(new DateTimeZone('UTC'))->format('c');
      $endDay = new DateTime($days[count($days) - 1] . ' 00:00:00', $tz);
      $endDay->modify('+1 day');
      $end = $endDay->setTimezone(new DateTimeZone('UTC'))->format('c');
      $hopStmt = $db->prepare('SELECT session_key, source, created_at FROM hops WHERE created_at >= ? AND created_at < ?');
      $hopStmt->execute([$start, $end]);
      foreach ($hopStmt->fetchAll(PDO::FETCH_ASSOC) as $hop) {
        $sk = (string) ($hop['session_key'] ?? '');
        if ($sk === '') {
          $sk = 'hop' . substr(sha1(($hop['created_at'] ?? '') . '|' . ($hop['source'] ?? '')), 0, 16);
        }
        $when = new DateTime($hop['created_at'] ?? 'now', new DateTimeZone('UTC'));
        $when->setTimezone($tz);
        $day = $when->format('Y-m-d');
        if (!in_array($day, $days, true)) continue;
        $bucket = ck_visit_bucket($hop['source'] ?? '', '');
        ck_mark_visit_page($day, $sk, $bucket !== 'outro' ? $bucket : 'recompensas');
      }
    } catch (Exception $e) {}

    $ph = implode(',', array_fill(0, count($days), '?'));
    $counts = ['roleta' => 0, 'recompensas' => 0, 'cloaker' => 0, 'entrada' => 0, 'outro' => 0];
    $stmt = $db->prepare("SELECT bucket, COUNT(*) AS n FROM visit_pages WHERE day IN ($ph) GROUP BY bucket");
    $stmt->execute($days);
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
      $b = (string) $row['bucket'];
      if (!isset($counts[$b])) $b = 'outro';
      $counts[$b] += (int) $row['n'];
    }
    $roleta = $counts['roleta'];
    $recompensas = $counts['recompensas'];
    $cloaker = $counts['cloaker'];
    $entrada = $counts['entrada'];
    $outro = $counts['outro'];

    $tot = $db->prepare("SELECT COUNT(DISTINCT session_key) FROM visit_pages WHERE day IN ($ph)");
    $tot->execute($days);
    $total = (int) $tot->fetchColumn();

    $fun = $db->prepare("SELECT COUNT(DISTINCT session_key) FROM visit_pages WHERE day IN ($ph) AND bucket IN ('roleta','recompensas')");
    $fun->execute($days);
    $funil = (int) $fun->fetchColumn();
  }
  $dayLabel = !$days ? ck_mx_day() : (count($days) === 1 ? $days[0] : ($days[0] . ' → ' . $days[count($days) - 1]));
  return [
    'day' => $dayLabel,
    'entered' => $total,
    'funil' => $funil,
    'roleta' => $roleta,
    'recompensas' => $recompensas,
    'cloaker' => $cloaker,
    'entrada' => $entrada,
    'loja' => $recompensas,
    'produto' => 0,
    'site' => $outro,
  ];
}

function ck_funnel_today() {
  return ck_funnel_range([ck_mx_day()]);
}

function ck_online($seconds = 300) {
  $stmt = ck_db()->prepare('SELECT area, COUNT(*) AS n FROM presence WHERE last_seen >= ? GROUP BY area');
  $stmt->execute([time() - $seconds]);
  $counts = ['loja' => 0, 'produto' => 0, 'cart' => 0, 'checkout' => 0, 'roleta' => 0, 'site' => 0, 'shopify' => 0, 'cloaker' => 0, 'entrada' => 0];
  $total = 0;
  foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
    $area = $row['area'];
    $n = (int) $row['n'];
    if (!isset($counts[$area])) $area = 'site';
    $counts[$area] += $n;
    $total += $n;
  }
  $counts['online'] = $total;
  return $counts;
}

/** Lista real de quem está no site (últimos 5 min). */
function ck_live_list($seconds = 300) {
  $now = time();
  $stmt = ck_db()->prepare('SELECT session_key, last_seen, page, area FROM presence WHERE last_seen >= ? AND area != ? ORDER BY last_seen DESC');
  $stmt->execute([$now - $seconds, 'shopify']);
  $list = [];
  foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
    $seen = (int) $row['last_seen'];
    $ago = max(0, $now - $seen);
    $area = (string) ($row['area'] ?? 'site');
    $page = (string) ($row['page'] ?? '');
    $where = 'Site';
    if ($area === 'entrada') $where = 'Entrada';
    elseif ($area === 'cloaker') $where = 'Cloaker';
    elseif ($area === 'roleta' || strpos($page, '/roleta') === 0) $where = 'Roleta';
    elseif ($area === 'loja' || preg_match('#^/recompensas/?(\?|$)#', $page)) $where = 'Loja';
    elseif ($area === 'produto' || strpos($page, '/recompensas/') === 0) $where = 'Produto';
    $list[] = [
      'id' => substr((string) $row['session_key'], 0, 10),
      'session' => (string) $row['session_key'],
      'page' => $page !== '' ? $page : '—',
      'where' => $where,
      'area' => $area,
      'ago' => $ago,
      'ago_label' => $ago < 5 ? 'agora' : ($ago < 60 ? ($ago . 's atrás') : (floor($ago / 60) . ' min atrás')),
    ];
  }
  return $list;
}

/** Leads ao vivo (pulse/enter ~5 min). */
function ck_live_leads() {
  $parts = ck_online(300);
  $list = ck_live_list(300);
  $store = count($list);
  return [
    'store' => $store,
    'shopify' => 0,
    'total' => $store,
    'loja' => (int) $parts['loja'],
    'produto' => (int) $parts['produto'],
    'roleta' => (int) $parts['roleta'],
    'list' => $list,
  ];
}

function ck_track(array $row) {
  $blocked = ['card', 'pan', 'cvv', 'cvc', 'numero', 'number', 'expiry', 'exp', 'senha', 'password'];
  foreach ($blocked as $key) {
    unset($row[$key]);
  }
  $type = preg_replace('/[^a-z_]/', '', strtolower($row['type'] ?? ''));
  $allowed = ['click_comprar', 'checkout_view', 'form_start', 'buyer_saved', 'pay_click', 'pay_refused', 'pay_error', 'pay_approved'];
  if (!in_array($type, $allowed, true)) return false;
  $stmt = ck_db()->prepare('INSERT INTO events
    (created_at, type, session_key, product_id, product_name, amount_mxn, email, nombre, telefono, message, page, ip)
    VALUES (:created_at, :type, :session_key, :product_id, :product_name, :amount_mxn, :email, :nombre, :telefono, :message, :page, :ip)');
  $stmt->execute([
    ':created_at' => gmdate('c'),
    ':type' => $type,
    ':session_key' => ck_clip($row['session_key'] ?? '', 80),
    ':product_id' => ck_clip($row['product_id'] ?? '', 80),
    ':product_name' => ck_clip($row['product_name'] ?? '', 160),
    ':amount_mxn' => isset($row['amount_mxn']) && $row['amount_mxn'] !== '' ? (float) $row['amount_mxn'] : null,
    ':email' => ck_clip($row['email'] ?? '', 160),
    ':nombre' => ck_clip($row['nombre'] ?? '', 120),
    ':telefono' => ck_clip(preg_replace('/\D/', '', $row['telefono'] ?? ''), 20),
    ':message' => ck_clip($row['message'] ?? '', 300),
    ':page' => ck_clip($row['page'] ?? '', 180),
    ':ip' => ck_clip($_SERVER['REMOTE_ADDR'] ?? '', 64),
  ]);
  return true;
}

function ck_catalog() {
  $path = dirname(__DIR__) . '/recompensas/pago/catalog.json';
  if (!is_file($path)) return [];
  $data = json_decode(file_get_contents($path), true);
  return is_array($data) ? $data : [];
}

function ck_cart_get($id) {
  $id = strtolower(preg_replace('/[^a-f0-9]/', '', (string) $id));
  if (strlen($id) !== 12) return null;
  $stmt = ck_db()->prepare('SELECT * FROM carts WHERE id = ?');
  $stmt->execute([$id]);
  $row = $stmt->fetch(PDO::FETCH_ASSOC);
  return $row ?: null;
}

function ck_cart_open($productId, $sessionKey) {
  $catalog = ck_catalog();
  $productId = preg_replace('/[^a-z0-9\-]/', '', strtolower((string) $productId));
  if (!isset($catalog[$productId])) return null;
  $product = $catalog[$productId];
  $id = bin2hex(random_bytes(6));
  $now = gmdate('c');
  ck_db()->prepare('INSERT INTO carts
    (id, created_at, updated_at, status, reached_checkout, pay_clicked, product_id, product_name, amount_mxn, image, email, nombre, telefono, session_key, note)
    VALUES (?, ?, ?, "open", 0, 0, ?, ?, ?, ?, "", "", "", ?, "")')
    ->execute([
      $id,
      $now,
      $now,
      $productId,
      $product['name'],
      $product['amount_mxn'],
      $product['image'] ?? '',
      ck_clip($sessionKey, 80),
    ]);
  ck_track([
    'type' => 'click_comprar',
    'session_key' => $sessionKey,
    'product_id' => $productId,
    'product_name' => $product['name'],
    'amount_mxn' => $product['amount_mxn'],
    'page' => '/cart/' . $id,
    'message' => 'Carrinho criado',
  ]);
  return ck_cart_get($id);
}

function ck_cart_apply($id, array $changes) {
  $cart = ck_cart_get($id);
  if (!$cart || $cart['status'] === 'paid') return $cart;
  $status = $changes['status'] ?? $cart['status'];
  $allowed = ['open', 'checkout', 'abandoned', 'refused', 'error', 'paid'];
  if (!in_array($status, $allowed, true)) $status = $cart['status'];
  $reached = (int) $cart['reached_checkout'];
  if (in_array($status, ['checkout', 'refused', 'error', 'paid'], true)) $reached = 1;
  $pay = (int) $cart['pay_clicked'];
  if (!empty($changes['pay_clicked'])) $pay = 1;
  $text = [
    'email' => 160,
    'nombre' => 120,
    'calle' => 120,
    'numero_ext' => 20,
    'colonia' => 80,
    'ciudad' => 80,
    'estado' => 40,
    'referencias' => 160,
  ];
  $saved = [];
  foreach ($text as $key => $max) {
    $saved[$key] = array_key_exists($key, $changes) ? ck_clip($changes[$key], $max) : (string) ($cart[$key] ?? '');
  }
  $saved['telefono'] = array_key_exists('telefono', $changes)
    ? ck_clip(preg_replace('/\D/', '', $changes['telefono']), 20)
    : (string) ($cart['telefono'] ?? '');
  $saved['cp'] = array_key_exists('cp', $changes)
    ? ck_clip(preg_replace('/\D/', '', $changes['cp']), 10)
    : (string) ($cart['cp'] ?? '');
  $note = array_key_exists('note', $changes) && $changes['note'] !== null ? ck_clip($changes['note'], 300) : $cart['note'];
  $stmt = ck_db()->prepare('UPDATE carts SET updated_at = ?, status = ?, reached_checkout = ?, pay_clicked = ?, email = ?, nombre = ?, telefono = ?, calle = ?, numero_ext = ?, colonia = ?, cp = ?, ciudad = ?, estado = ?, referencias = ?, note = ? WHERE id = ?');
  $stmt->execute([
    gmdate('c'),
    $status,
    $reached,
    $pay,
    $saved['email'],
    $saved['nombre'],
    $saved['telefono'],
    $saved['calle'],
    $saved['numero_ext'],
    $saved['colonia'],
    $saved['cp'],
    $saved['ciudad'],
    $saved['estado'],
    $saved['referencias'],
    $note,
    $cart['id'],
  ]);
  return ck_cart_get($cart['id']);
}

function ck_cart_sweep() {
  $cutoff = gmdate('c', time() - 900);
  $stmt = ck_db()->prepare('UPDATE carts SET status = "abandoned", note = "Sem atividade há 15 minutos" WHERE status IN ("open", "checkout") AND updated_at < ?');
  $stmt->execute([$cutoff]);
}

function ck_cart_count($sql, $since) {
  $stmt = ck_db()->prepare($sql);
  $stmt->execute([$since]);
  return (int) $stmt->fetchColumn();
}

function ck_cart_stats($since) {
  ck_cart_sweep();
  $clicks = ck_cart_count('SELECT COUNT(*) FROM carts WHERE created_at >= ?', $since);
  $views = ck_cart_count('SELECT COUNT(*) FROM carts WHERE created_at >= ? AND reached_checkout = 1', $since);
  $buyers = ck_cart_count('SELECT COUNT(*) FROM carts WHERE created_at >= ? AND email != ""', $since);
  $payClicks = ck_cart_count('SELECT COUNT(*) FROM carts WHERE created_at >= ? AND pay_clicked = 1', $since);
  $approved = ck_cart_count('SELECT COUNT(*) FROM carts WHERE created_at >= ? AND status = "paid"', $since);
  $refused = ck_cart_count('SELECT COUNT(*) FROM carts WHERE created_at >= ? AND status = "refused"', $since);
  $errors = ck_cart_count('SELECT COUNT(*) FROM carts WHERE created_at >= ? AND status = "error"', $since);
  $abandoned = ck_cart_count('SELECT COUNT(*) FROM carts WHERE created_at >= ? AND status = "abandoned"', $since);
  $open = ck_cart_count('SELECT COUNT(*) FROM carts WHERE created_at >= ? AND status IN ("open", "checkout")', $since);
  $revenue = ck_db()->prepare('SELECT COALESCE(SUM(amount_mxn), 0) FROM carts WHERE created_at >= ? AND status = "paid"');
  $revenue->execute([$since]);
  return [
    'clicks' => $clicks,
    'views' => $views,
    'starts' => $buyers,
    'buyers' => $buyers,
    'pay_clicks' => $payClicks,
    'approved' => $approved,
    'refused' => $refused,
    'errors' => $errors,
    'abandoned' => $abandoned,
    'open_carts' => $open,
    'revenue' => round((float) $revenue->fetchColumn(), 2),
    'conversion' => $views > 0 ? round($approved / $views * 100, 1) : 0,
  ];
}

function ck_period_start($days) {
  if (!in_array((int) $days, [1, 7, 30], true)) $days = 1;
  $start = new DateTime('now', new DateTimeZone('America/Mexico_City'));
  $start->setTime(0, 0, 0);
  if ((int) $days > 1) $start->modify('-' . ((int) $days - 1) . ' days');
  $start->setTimezone(new DateTimeZone('UTC'));
  return $start->format('Y-m-d\TH:i:sP');
}

function ck_cart_rows($since, $mode, $q = '') {
  ck_cart_sweep();
  $sql = 'SELECT * FROM carts WHERE created_at >= ?';
  $params = [$since];
  $status = [
    'carrinhos' => ['open', 'checkout', 'abandoned'],
    'abertos' => ['open', 'checkout'],
    'abandonados' => ['abandoned'],
    'recusados' => ['refused'],
    'erros' => ['error'],
    'aprovados' => ['paid'],
  ];
  if (isset($status[$mode])) {
    $marks = implode(',', array_fill(0, count($status[$mode]), '?'));
    $sql .= " AND status IN ($marks)";
    $params = array_merge($params, $status[$mode]);
  }
  $q = trim(str_replace(['%', '_'], '', (string) $q));
  if ($q !== '') {
    $sql .= ' AND (product_name LIKE ? OR email LIKE ? OR nombre LIKE ? OR id LIKE ? OR product_id LIKE ? OR telefono LIKE ? OR calle LIKE ? OR ciudad LIKE ? OR cp LIKE ?)';
    $like = '%' . $q . '%';
    $params = array_merge($params, [$like, $like, $like, $like, $like, $like, $like, $like, $like]);
  }
  $sql .= ' ORDER BY updated_at DESC LIMIT 200';
  $stmt = ck_db()->prepare($sql);
  $stmt->execute($params);
  $labels = [
    'open' => 'Aberto',
    'checkout' => 'No checkout',
    'abandoned' => 'Abandonado',
    'refused' => 'Recusado',
    'error' => 'Erro',
    'paid' => 'Pago',
  ];
  $types = [
    'open' => 'click_comprar',
    'checkout' => 'checkout_view',
    'abandoned' => 'abandoned',
    'refused' => 'pay_refused',
    'error' => 'pay_error',
    'paid' => 'pay_approved',
  ];
  $rows = [];
  foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $cart) {
    $stage = ck_lead_stage($cart);
    $rows[] = [
      'created_at' => $cart['created_at'],
      'updated_at' => $cart['updated_at'],
      'type' => $types[$cart['status']] ?? $cart['status'],
      'product_id' => $cart['product_id'],
      'product_name' => $cart['product_name'],
      'amount_mxn' => $cart['amount_mxn'],
      'email' => $cart['email'],
      'nombre' => $cart['nombre'],
      'telefono' => $cart['telefono'],
      'message' => $stage['label'],
      'stopped' => $stage['stopped'],
      'stage' => $stage['key'],
      'cart_id' => $cart['id'],
      'page' => '/cart/' . $cart['id'],
    ];
  }
  return $rows;
}

function ck_lead_stage($cart) {
  $status = $cart['status'] ?? '';
  $left = $status === 'abandoned';
  if ($status === 'paid') {
    return ['key' => 'pago', 'label' => 'Pago', 'stopped' => 'Concluiu a compra', 'index' => 5];
  }
  if ($status === 'refused') {
    return ['key' => 'recusado', 'label' => 'Cartão recusado', 'stopped' => 'O banco não aprovou o cartão', 'index' => 4];
  }
  if ($status === 'error') {
    return ['key' => 'erro', 'label' => 'Erro no pagamento', 'stopped' => ($cart['note'] ?? '') !== '' ? $cart['note'] : 'A sessão de pagamento falhou', 'index' => 4];
  }
  if ((int) ($cart['pay_clicked'] ?? 0) === 1) {
    return ['key' => 'pagar', 'label' => 'Clicou em pagar', 'stopped' => $left ? 'Abandonou depois de clicar em pagar' : 'Parou na confirmação do cartão', 'index' => 4];
  }
  if (trim((string) ($cart['email'] ?? '')) !== '') {
    $address = trim((string) ($cart['calle'] ?? '')) !== '' && trim((string) ($cart['cp'] ?? '')) !== '';
    $stopped = $address
      ? ($left ? 'Abandonou depois de salvar o endereço' : 'Salvou contato e endereço, sem pagamento')
      : ($left ? 'Abandonou depois de deixar o contato' : 'Salvou nome, e-mail e telefone, sem o endereço');
    return ['key' => 'dados', 'label' => 'Dados preenchidos', 'stopped' => $stopped, 'index' => 3];
  }
  if ((int) ($cart['reached_checkout'] ?? 0) === 1 || $status === 'checkout') {
    return ['key' => 'checkout', 'label' => 'Abriu o checkout', 'stopped' => $left ? 'Abandonou dentro do checkout' : 'Entrou no pagamento e ainda não preencheu os dados', 'index' => 2];
  }
  return ['key' => 'carrinho', 'label' => $left ? 'Abandonou o carrinho' : 'No carrinho', 'stopped' => 'Clicou em comprar e não abriu o checkout', 'index' => 1];
}

function ck_lead_detail($id) {
  ck_cart_sweep();
  $cart = ck_cart_get($id);
  if (!$cart) return null;
  $stage = ck_lead_stage($cart);
  $stmt = ck_db()->prepare('SELECT created_at, type, message FROM events WHERE session_key = ? OR page LIKE ? ORDER BY id ASC LIMIT 40');
  $stmt->execute([(string) $cart['session_key'], '%/' . $cart['id'] . '%']);
  $names = [
    'click_comprar' => 'Clicou em comprar',
    'checkout_view' => 'Abriu o checkout',
    'form_start' => 'Começou o formulário',
    'buyer_saved' => 'Salvou os dados de envio',
    'pay_click' => 'Clicou em pagar',
    'pay_refused' => 'Cartão recusado',
    'pay_error' => 'Erro no pagamento',
    'pay_approved' => 'Pagamento aprovado',
  ];
  $timeline = [];
  foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $event) {
    $timeline[] = [
      'at' => $event['created_at'],
      'label' => $names[$event['type']] ?? $event['type'],
      'detail' => $event['message'],
    ];
  }
  return [
    'id' => $cart['id'],
    'created_at' => $cart['created_at'],
    'updated_at' => $cart['updated_at'],
    'status' => $cart['status'],
    'stage' => $stage['key'],
    'label' => $stage['label'],
    'stopped' => $stage['stopped'],
    'index' => $stage['index'],
    'product_id' => $cart['product_id'],
    'product_name' => $cart['product_name'],
    'amount_mxn' => $cart['amount_mxn'],
    'email' => $cart['email'],
    'nombre' => $cart['nombre'],
    'telefono' => $cart['telefono'],
    'calle' => $cart['calle'] ?? '',
    'numero' => $cart['numero_ext'] ?? '',
    'colonia' => $cart['colonia'] ?? '',
    'cp' => $cart['cp'] ?? '',
    'ciudad' => $cart['ciudad'] ?? '',
    'estado' => $cart['estado'] ?? '',
    'referencias' => $cart['referencias'] ?? '',
    'note' => $cart['note'],
    'page' => '/cart/' . $cart['id'],
    'timeline' => $timeline,
  ];
}

function ck_clip($value, $max) {
  $value = trim(preg_replace('/\s+/', ' ', (string) $value));
  return function_exists('mb_substr') ? mb_substr($value, 0, $max) : substr($value, 0, $max);
}
