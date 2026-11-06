<?php
error_reporting(E_ALL & ~E_DEPRECATED);
ini_set('display_errors', '0');
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  http_response_code(405);
  echo json_encode(['ok' => false]);
  exit;
}

require __DIR__ . '/store.php';
$raw = json_decode(file_get_contents('php://input'), true) ?: [];
if (($raw['type'] ?? '') === 'presence') {
  echo json_encode(['ok' => ck_presence($raw)]);
  exit;
}
$ok = ck_track($raw);
echo json_encode(['ok' => $ok]);
