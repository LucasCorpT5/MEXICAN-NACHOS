<?php
error_reporting(E_ALL & ~E_DEPRECATED);
ini_set('display_errors', '0');
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

require dirname(__DIR__) . '/admin/store.php';

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
  $cart = ck_cart_get($_GET['id'] ?? '');
  if (!$cart) {
    http_response_code(404);
    echo json_encode(['ok' => false, 'error' => 'cart_missing']);
    exit;
  }
  echo json_encode(['ok' => true, 'cart' => ck_public_cart($cart)]);
  exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  http_response_code(405);
  echo json_encode(['ok' => false]);
  exit;
}

$raw = json_decode(file_get_contents('php://input'), true) ?: [];
$action = $raw['action'] ?? '';

if ($action === 'open') {
  $cart = ck_cart_open($raw['product_id'] ?? '', $raw['session_key'] ?? '');
  if (!$cart) {
    http_response_code(404);
    echo json_encode(['ok' => false, 'error' => 'product_missing']);
    exit;
  }
  echo json_encode([
    'ok' => true,
    'id' => $cart['id'],
    'url' => '/checkout/' . $cart['id'],
    'cart' => ck_public_cart($cart),
  ]);
  exit;
}

if ($action === 'status') {
  $status = $raw['status'] ?? '';
  if (!in_array($status, ['open', 'checkout', 'refused', 'error'], true)) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'status']);
    exit;
  }
  $changes = [
    'status' => $status,
    'pay_clicked' => !empty($raw['pay_clicked']),
  ];
  if (isset($raw['note']) && $raw['note'] !== '') $changes['note'] = $raw['note'];
  $cart = ck_cart_apply($raw['id'] ?? '', $changes);
  if (!$cart) {
    http_response_code(404);
    echo json_encode(['ok' => false, 'error' => 'cart_missing']);
    exit;
  }
  echo json_encode(['ok' => true, 'cart' => ck_public_cart($cart)]);
  exit;
}

http_response_code(400);
echo json_encode(['ok' => false]);

function ck_public_cart(array $cart) {
  return [
    'id' => $cart['id'],
    'status' => $cart['status'],
    'product_id' => $cart['product_id'],
    'product_name' => $cart['product_name'],
    'amount_mxn' => $cart['amount_mxn'],
    'image' => $cart['image'],
    'email' => $cart['email'],
    'nombre' => $cart['nombre'],
  ];
}
