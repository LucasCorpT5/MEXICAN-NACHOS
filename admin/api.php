<?php
error_reporting(E_ALL & ~E_DEPRECATED);
ini_set('display_errors', '0');
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

require __DIR__ . '/auth.php';
require __DIR__ . '/hops.php';

if (!ck_logged_in()) {
  http_response_code(401);
  echo json_encode(['ok' => false, 'error' => 'auth']);
  exit;
}

$range = preg_replace('/[^a-z0-9]/', '', strtolower((string) ($_GET['range'] ?? 'today')));
if (!in_array($range, ['today', 'yesterday', '7d'], true)) $range = 'today';

echo json_encode(hop_summary($range), JSON_UNESCAPED_UNICODE);
