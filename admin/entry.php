<?php
/**
 * Link curto do ads → loga ENTRADA + manda pra /roleta/ com a mesma query.
 * Roleta no funil só conta quando o aparelho abre /roleta/ (beacon/p.js).
 */
error_reporting(E_ALL & ~E_DEPRECATED);
ini_set('display_errors', '0');
header('Cache-Control: no-store, no-cache, must-revalidate');
header('Pragma: no-cache');

require __DIR__ . '/store.php';
require __DIR__ . '/attr.php';

$slug = preg_replace('/[^a-zA-Z0-9_-]/', '', (string) ($_GET['ck_slug'] ?? ''));
if ($slug === '') {
  http_response_code(404);
  echo 'Not Found';
  exit;
}

$query = $_GET;
unset($query['ck_slug'], $query['s'], $query['t']);
foreach ($query as $k => $v) {
  if (!is_string($v) || preg_match('/^\{\{[^}]+\}\}$/', $v)) {
    unset($query[$k]);
  }
}
$attr = ck_attr_capture_request($_GET);
foreach ($attr as $k => $v) {
  if (!isset($query[$k]) || $query[$k] === '' || preg_match('/^\{\{/', (string) $query[$k])) {
    $query[$k] = $v;
  }
}
$qs = http_build_query($query);
$slugPage = '/' . $slug . '/' . ($qs !== '' ? ('?' . $qs) : '');
$roletaPage = '/roleta/' . ($qs !== '' ? ('?' . $qs) : '');

$key = '';
if (!empty($_GET['s'])) {
  $key = preg_replace('/[^a-zA-Z0-9_-]/', '', (string) $_GET['s']);
}
if ($key === '' && !empty($_COOKIE['ck_sid'])) {
  $key = preg_replace('/[^a-zA-Z0-9_-]/', '', (string) $_COOKIE['ck_sid']);
}
if ($key === '') {
  $key = 'e' . substr(sha1(
    ((string) ($_SERVER['REMOTE_ADDR'] ?? '')) . '|' .
    ((string) ($_SERVER['HTTP_USER_AGENT'] ?? '')) . '|' .
    gmdate('Y-m-d-H')
  ), 0, 20);
}

$secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
setcookie('ck_sid', $key, [
  'expires' => time() + 86400 * 30,
  'path' => '/',
  'secure' => $secure,
  'httponly' => false,
  'samesite' => 'Lax',
]);

try {
  $day = ck_mx_day();
  // Conta só a entrada do anúncio (slug)
  ck_mark_visit_page($day, $key, 'entrada');
  ck_presence([
    'session_key' => $key,
    'page' => $slugPage,
  ]);
  // Live: a caminho da roleta (sem inflar funil /roleta)
  ck_presence([
    'session_key' => $key,
    'page' => $roletaPage,
  ], ['track' => false]);
} catch (Exception $e) {}

header('Location: ' . $roletaPage, true, 302);
exit;
