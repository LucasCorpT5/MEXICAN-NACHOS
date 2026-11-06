<?php
/**
 * Pixel 1x1 — conta entrada mesmo com adblock no fetch.
 * Usa o mesmo ck_sid (cookie) pra não duplicar lead.
 */
error_reporting(E_ALL & ~E_DEPRECATED);
ini_set('display_errors', '0');
header('Cache-Control: no-store, no-cache, must-revalidate');
header('Pragma: no-cache');

require __DIR__ . '/store.php';
require __DIR__ . '/attr.php';

$page = '';
if (!empty($_GET['p'])) {
  $page = (string) $_GET['p'];
} elseif (!empty($_SERVER['HTTP_REFERER'])) {
  $parts = parse_url((string) $_SERVER['HTTP_REFERER']);
  if (is_array($parts)) {
    $page = ($parts['path'] ?? '/') . (isset($parts['query']) ? ('?' . $parts['query']) : '');
  }
}
if ($page === '') $page = '/';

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
  ck_attr_capture_request($_GET, $page);
  ck_presence([
    'session_key' => $key,
    'page' => $page,
  ]);
} catch (Exception $e) {}

$gif = base64_decode('R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7');
header('Content-Type: image/gif');
header('Content-Length: ' . strlen($gif));
echo $gif;
