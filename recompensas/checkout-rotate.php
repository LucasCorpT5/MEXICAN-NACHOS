<?php
/**
 * Checkout lock: SEMPRE petsphere.lol
 * - Sem animafy / helsync / nordhaus
 * - URL passa por go-shop.php (Referrer-Policy: no-referrer)
 * Shopify não recebe mlruleta.com no Referer.
 */
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('Referrer-Policy: no-referrer');

$slug = preg_replace('/[^a-z0-9-]/', '', (string) ($_GET['slug'] ?? ''));

$petsphere = array(
  'jbl01' => '55198009327954',
  'projetor04' => '55198009393490',
  'jbl02' => '55198009426258',
  'lilo' => '55198009459026',
  'sam25' => '55198009524562',
  'iphone16-preto' => '55198009557330',
  'fritadeira' => '55198009655634',
  'xiaome' => '55198009721170',
  'kitferramenta' => '55198009753938',
  'iph06' => '55198009786706',
  'iph07' => '55198009852242',
  'iph08' => '55198009885010',
  'geladeira' => '55198009917778',
  'xiaomex6' => '55198009983314',
  'xiaomex7' => '55198010016082',
  'aspirador' => '55198010081618',
  'guarda-branco' => '55198010114386',
  'guarda-preto' => '55198010179922',
  'sofa' => '55198010212690',
  'iph09' => '55198010245458',
  'tv' => '55198010311000',
  'ps5' => '55198010343762',
  'microo' => '55198010376530',
  'lavar' => '55198010474834',
  'ar' => '55198010507602',
  'fogao' => '55198010573138',
  'iphone18-vinho' => '55202387034450',
);

$dataDir = dirname(__DIR__) . '/admin/data';
if (!is_dir($dataDir)) {
  @mkdir($dataDir, 0755, true);
}

$counterFile = $dataDir . '/checkout-rotate-counter.json';
$lockFile = $dataDir . '/checkout-rotate.lock';
$dayFile = $dataDir . '/checkout-animafy-day.json';

$fp = @fopen($lockFile, 'c');
if ($fp) {
  @flock($fp, LOCK_EX);
}

$n = 0;
if (is_file($counterFile)) {
  $n = (int) @file_get_contents($counterFile);
}
@file_put_contents($counterFile, (string) ($n + 1), LOCK_EX);

// Zera qualquer slot animafy residual (lock permanente petsphere)
$tz = @timezone_open('America/Bahia') ?: @timezone_open('UTC');
$today = (new DateTime('now', $tz))->format('Y-m-d');
@file_put_contents(
  $dayFile,
  json_encode(array(
    'date' => $today,
    'animafy' => 999,
    'locked' => 'petsphere-only',
  ), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n",
  LOCK_EX
);

if ($fp) {
  @flock($fp, LOCK_UN);
  @fclose($fp);
}

$dest = 'petsphere';
$mx = '?checkout[shipping_address][country]=MX';
$petsphereCart = isset($petsphere[$slug])
  ? ('https://petsphere.lol/cart/' . $petsphere[$slug] . ':1' . $mx)
  : '';

function ck_go_shop_url($cartUrl) {
  if ($cartUrl === '') {
    return '';
  }
  $b64 = rtrim(strtr(base64_encode($cartUrl), '+/', '-_'), '=');
  return '/recompensas/go-shop.php?u=' . $b64;
}

$url = ck_go_shop_url($petsphereCart);

echo json_encode(array(
  'dest' => $dest,
  'url' => $url,
  'fallback' => $url,
  'slug' => $slug,
  'seq' => $n,
  'shop' => 'petsphere.lol',
  'referrer_policy' => 'no-referrer',
  'animafy_used' => 0,
  'locked' => true,
), JSON_UNESCAPED_SLASHES);
