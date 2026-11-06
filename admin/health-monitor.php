<?php
/**
 * Monitor mlruleta.com — dispara Pushcut se cair / erro / SSL / API.
 * Cron: * * * * * php .../health-monitor.php
 */
error_reporting(E_ALL & ~E_DEPRECATED);
ini_set('display_errors', '0');
date_default_timezone_set('UTC');

$BASE = 'https://mlruleta.com';
$STATE = __DIR__ . '/data/health-monitor.json';
$COOLDOWN_SEC = 900; // 15 min por mesma falha
$IS_CLI = (PHP_SAPI === 'cli' || PHP_SAPI === 'cli-server' || empty($_SERVER['REQUEST_METHOD']));

$PUSHCUT = '';
$pcFile = __DIR__ . '/data/pushcut.json';
if (is_file($pcFile)) {
  $pc = json_decode((string) file_get_contents($pcFile), true);
  if (is_array($pc) && !empty($pc['url'])) $PUSHCUT = (string) $pc['url'];
}
if ($PUSHCUT === '') {
  if ($IS_CLI) {
    fwrite(STDERR, "pushcut.json missing — alerts disabled\n");
  }
}
if (!$IS_CLI) {
  $key = (string) ($_GET['key'] ?? '');
  if ($key !== 'ck_nord_sale_7f3a') {
    http_response_code(403);
    header('Content-Type: application/json');
    echo '{"ok":false,"error":"forbidden"}';
    exit;
  }
}

function hm_load($path) {
  if (!is_file($path)) return ['last_alert' => [], 'last_ok_at' => null, 'failing' => []];
  $j = json_decode((string) file_get_contents($path), true);
  return is_array($j) ? $j : ['last_alert' => [], 'last_ok_at' => null, 'failing' => []];
}

function hm_save($path, array $state) {
  $dir = dirname($path);
  if (!is_dir($dir)) mkdir($dir, 0755, true);
  $tmp = $path . '.tmp';
  file_put_contents($tmp, json_encode($state, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n", LOCK_EX);
  rename($tmp, $path);
}

function hm_http($url, $timeout = 12, $hostHeader = null) {
  $ch = curl_init($url);
  $headers = [];
  if ($hostHeader) $headers[] = 'Host: ' . $hostHeader;
  curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_FOLLOWLOCATION => true,
    CURLOPT_MAXREDIRS => 3,
    CURLOPT_TIMEOUT => $timeout,
    CURLOPT_CONNECTTIMEOUT => 8,
    CURLOPT_USERAGENT => 'mlruleta-health/1.0',
    CURLOPT_SSL_VERIFYPEER => true,
    CURLOPT_SSL_VERIFYHOST => $hostHeader ? 0 : 2,
    CURLOPT_HEADER => true,
    CURLOPT_HTTPHEADER => $headers,
  ]);
  $raw = curl_exec($ch);
  $err = curl_error($ch);
  $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
  $total = (float) curl_getinfo($ch, CURLINFO_TOTAL_TIME);
  curl_close($ch);
  $body = '';
  if (is_string($raw)) {
    $parts = explode("\r\n\r\n", $raw, 2);
    $body = $parts[1] ?? '';
  }
  return [
    'ok_transport' => $raw !== false && $err === '',
    'error' => $err,
    'code' => $code,
    'time' => $total,
    'body' => $body,
  ];
}

function hm_pushcut($url, $title, $text) {
  if ($url === '') return false;
  $payload = json_encode([
    'title' => $title,
    'text' => $text,
  ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
  $ch = curl_init($url);
  curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_TIMEOUT => 12,
    CURLOPT_POST => true,
    CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
    CURLOPT_POSTFIELDS => $payload,
  ]);
  $body = curl_exec($ch);
  $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
  curl_close($ch);
  return $code >= 200 && $code < 300;
}

function hm_check_local_router() {
  $issues = [];
  $root = dirname(__DIR__);
  $need = [
    $root . '/roleta/index.html',
    $root . '/recompensas/go/index.php',
    $root . '/recompensas/js/shopify-hop.js',
    __DIR__ . '/checkout-router.php',
    __DIR__ . '/data/checkout-router.json',
    __DIR__ . '/data/shopify-api.json',
  ];
  foreach ($need as $f) {
    if (!is_file($f)) $issues[] = 'missing ' . basename(dirname($f)) . '/' . basename($f);
  }

  $free = @disk_free_space($root);
  if ($free !== false && $free < 50 * 1024 * 1024) {
    $issues[] = 'disk < 50MB free';
  }

  $router = __DIR__ . '/checkout-router.php';
  if (!is_file($router)) return $issues;
  require_once $router;
  if (!function_exists('ck_router_status')) {
    $issues[] = 'ck_router_status missing';
    return $issues;
  }
  try {
    $st = ck_router_status();
    if (empty($st['api_tokens']['petsphere'])) $issues[] = 'petsphere API credentials missing';
    if (empty($st['api_tokens']['nordhaus'])) $issues[] = 'nordhaus API credentials missing';
    if (function_exists('ck_router_sync_sales')) {
      ck_router_sync_sales(false);
    }
  } catch (Throwable $e) {
    $issues[] = 'router exception: ' . $e->getMessage();
  }
  return $issues;
}

$checks = [];

// 1) DNS
$ips = @gethostbynamel('mlruleta.com');
if (!$ips || !is_array($ips)) {
  $checks['dns'] = 'FAIL: mlruleta.com não resolve';
} else {
  $checks['dns'] = 'OK: ' . implode(',', $ips);
}

// 2) Public pages (HTTPS público + fallback local via IP/host)
$pages = [
  'root' => ['path' => '/', 'expect' => null],
  'roleta' => ['path' => '/roleta/', 'expect' => 'Ruleta'],
  'recompensas' => ['path' => '/recompensas/', 'expect' => 'Descuento'],
  'hop' => ['path' => '/recompensas/go/?id=55198009327954', 'expect' => 'noreferrer'],
];
foreach ($pages as $name => $meta) {
  $r = hm_http($BASE . $meta['path']);
  // se Site Protection bloquear o curl externo, tenta pelo IP do server com Host
  if ($r['ok_transport'] && (stripos($r['body'], 'One moment, please') !== false || $r['code'] === 403)) {
    $serverIp = gethostbyname('mlruleta.com');
    if ($serverIp && $serverIp !== 'mlruleta.com') {
      $r2 = hm_http('https://' . $serverIp . $meta['path'], 12, 'mlruleta.com');
      if ($r2['ok_transport'] && $r2['code'] > 0 && $r2['code'] < 500) $r = $r2;
    }
  }
  if (!$r['ok_transport']) {
    $checks[$name] = 'FAIL: transport ' . ($r['error'] ?: 'unknown');
    continue;
  }
  $code = $r['code'];
  $body = $r['body'];
  if ($code === 0) {
    $checks[$name] = 'FAIL: sem resposta HTTP';
  } elseif ($code >= 500) {
    $checks[$name] = 'FAIL: HTTP ' . $code;
  } elseif ($code === 403 || $code === 429) {
    $checks[$name] = 'WARN: HTTP ' . $code . ' (bloqueio/firewall)';
  } elseif (stripos($body, 'One moment, please') !== false || stripos($body, 'being verified') !== false) {
    $checks[$name] = 'WARN: bot challenge (Site Protection)';
  } elseif ($meta['expect'] && stripos($body, $meta['expect']) === false && $code < 400) {
    $checks[$name] = 'FAIL: sem conteúdo "' . $meta['expect'] . '" (HTTP ' . $code . ')';
  } elseif ($code >= 400) {
    $checks[$name] = 'FAIL: HTTP ' . $code;
  } else {
    $checks[$name] = 'OK: HTTP ' . $code . ' ' . round($r['time'], 2) . 's';
  }
}

// 3) Local file/API health (runs on server)
$localIssues = hm_check_local_router();
if ($localIssues) {
  $checks['router'] = 'FAIL: ' . implode('; ', $localIssues);
} else {
  $checks['router'] = 'OK: router+api config';
}

// 4) SSL expiry via stream meta if possible
$sslFail = null;
$ctx = stream_context_create(['ssl' => ['capture_peer_cert' => true, 'verify_peer' => true, 'verify_peer_name' => true]]);
$client = @stream_socket_client('ssl://mlruleta.com:443', $errno, $errstr, 8, STREAM_CLIENT_CONNECT, $ctx);
if (!$client) {
  $sslFail = 'FAIL: SSL connect ' . $errstr;
} else {
  $params = stream_context_get_params($client);
  $cert = $params['options']['ssl']['peer_certificate'] ?? null;
  if ($cert) {
    $info = openssl_x509_parse($cert);
    $to = (int) ($info['validTo_time_t'] ?? 0);
    $days = $to ? (int) floor(($to - time()) / 86400) : -1;
    if ($days < 7) $sslFail = 'FAIL: SSL expira em ' . $days . ' dias';
    else $checks['ssl'] = 'OK: expira em ' . $days . ' dias';
  } else {
    $sslFail = 'WARN: não li certificado';
  }
  fclose($client);
}
if ($sslFail) $checks['ssl'] = $sslFail;

// Classify hard vs soft
$hard = [];
$soft = [];
foreach ($checks as $k => $msg) {
  if (strpos($msg, 'FAIL:') === 0) $hard[$k] = $msg;
  elseif (strpos($msg, 'WARN:') === 0) $soft[$k] = $msg;
}

$state = hm_load($STATE);
$now = time();
$alerted = [];

$shouldAlert = [];
foreach ($hard as $k => $msg) {
  $shouldAlert[$k] = $msg;
}
// soft only if persistent (already failing last run)
foreach ($soft as $k => $msg) {
  if (!empty($state['failing'][$k])) $shouldAlert[$k] = $msg . ' (persistente)';
}

$newFailing = [];
foreach ($hard + $soft as $k => $msg) {
  $newFailing[$k] = $msg;
}

foreach ($shouldAlert as $k => $msg) {
  $last = (int) ($state['last_alert'][$k] ?? 0);
  if ($last && ($now - $last) < $COOLDOWN_SEC) continue;
  $title = 'Algum erro no site';
  $text = 'mlruleta.com · ' . $k . ' · ' . $msg;
  if (hm_pushcut($PUSHCUT, $title, $text)) {
    $state['last_alert'][$k] = $now;
    $alerted[] = $k;
  }
}

// recovery ping (once) when all clear after failures
$hadFail = !empty($state['failing']);
$allClear = empty($hard) && empty($soft);
if ($allClear) {
  if ($hadFail) {
    $lastRec = (int) ($state['last_alert']['recovered'] ?? 0);
    if (!$lastRec || ($now - $lastRec) > $COOLDOWN_SEC) {
      hm_pushcut($PUSHCUT, 'Site ok de novo', 'mlruleta.com voltou ao normal');
      $state['last_alert']['recovered'] = $now;
      $alerted[] = 'recovered';
    }
  }
  $state['failing'] = [];
  $state['last_ok_at'] = gmdate('c');
} else {
  $state['failing'] = $newFailing;
}

hm_save($STATE, $state);

$out = [
  'ok' => empty($hard),
  'checks' => $checks,
  'alerted' => $alerted,
  'at' => gmdate('c'),
];

if ($IS_CLI) {
  echo json_encode($out, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\n";
  exit(empty($hard) ? 0 : 1);
}

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
echo json_encode($out);
