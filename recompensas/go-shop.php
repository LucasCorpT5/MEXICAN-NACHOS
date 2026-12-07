<?php
/**
 * Hop anônimo para Shopify (petsphere.lol ONLY).
 * Referrer-Policy: no-referrer → Shopify não vê mlruleta.com.
 */
header('Referrer-Policy: no-referrer');
header('Cache-Control: no-store, no-cache, must-revalidate');
header('Pragma: no-cache');

$raw = isset($_GET['u']) ? (string) $_GET['u'] : '';
$raw = strtr($raw, '-_', '+/');
$pad = strlen($raw) % 4;
if ($pad) {
  $raw .= str_repeat('=', 4 - $pad);
}
$target = base64_decode($raw, true);
if ($target === false || $target === '') {
  http_response_code(400);
  header('Content-Type: text/plain; charset=utf-8');
  echo 'invalid';
  exit;
}

$host = strtolower((string) parse_url($target, PHP_URL_HOST));
$scheme = parse_url($target, PHP_URL_SCHEME);
$allowed = array('petsphere.lol', 'www.petsphere.lol');
if ($scheme !== 'https' || !in_array($host, $allowed, true)) {
  http_response_code(400);
  header('Content-Type: text/plain; charset=utf-8');
  echo 'blocked';
  exit;
}

// Só /cart/... no petsphere
$path = (string) parse_url($target, PHP_URL_PATH);
if (strpos($path, '/cart/') !== 0) {
  http_response_code(400);
  header('Content-Type: text/plain; charset=utf-8');
  echo 'blocked_path';
  exit;
}

header('Location: ' . $target, true, 302);
?>
<!DOCTYPE html>
<html lang="es-MX">
<head>
<meta charset="utf-8">
<meta name="referrer" content="no-referrer">
<meta http-equiv="refresh" content="0;url=<?= htmlspecialchars($target, ENT_QUOTES, 'UTF-8') ?>">
<title></title>
<script>
try { location.replace(<?= json_encode($target, JSON_UNESCAPED_SLASHES) ?>); } catch (e) {}
</script>
</head>
<body></body>
</html>
