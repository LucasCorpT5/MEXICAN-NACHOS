<?php
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

$slug = preg_replace('/[^a-z0-9-]/', '', (string)($_GET['slug'] ?? ''));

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

$counterFile = dirname(__DIR__) . '/admin/data/checkout-rotate-counter.json';
$dir = dirname($counterFile);
if (!is_dir($dir)) { @mkdir($dir, 0755, true); }

$lockFile = $counterFile . '.lock';
$fp = @fopen($lockFile, 'c');
if ($fp) { @flock($fp, LOCK_EX); }

$n = 0;
if (is_file($counterFile)) {
  $n = (int) @file_get_contents($counterFile);
}
// LOCK petsphere-only — NORMAL saved as checkout-rotate.NORMAL.php
// Quando pedir Normal: restaurar checkout-rotate.NORMAL.php sobre este arquivo.
$dest = 'petsphere'; // was: (($n % 2) === 0) ? 'helsync' : 'petsphere'
@file_put_contents($counterFile, (string)($n + 1), LOCK_EX);

if ($fp) { @flock($fp, LOCK_UN); @fclose($fp); @unlink($lockFile); }

$fallback = '';
if (isset($petsphere[$slug])) {
  $fallback = 'https://petsphere.lol/cart/' . $petsphere[$slug] . ':1?checkout[shipping_address][country]=MX';
}

$url = '';
if ($dest === 'petsphere') {
  $url = $fallback;
}

echo json_encode(array(
  'dest' => $dest,
  'url' => $url,
  'fallback' => $fallback,
  'slug' => $slug,
  'seq' => $n
), JSON_UNESCAPED_SLASHES);
