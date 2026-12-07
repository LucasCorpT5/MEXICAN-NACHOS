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

// variant_id => [title, handle, price]
$petsphere = array(
  'jbl01' => array('55198009327954', 'Parlante juguete Boombox 3 negro', 'bebedero-automatico-por-gravedad', '234.73'),
  'projetor04' => array('55198009393490', 'Celular juguete Galaxy Ultra 256GB', 'alimentador-automatico-wifi', '1167.61'),
  'jbl02' => array('55198009426258', 'Parlante juguete Partybox 710 negro', 'cepillo-autolimpiante-removedor-de-pelo', '310.43'),
  'lilo' => array('55198009459026', 'Teléfono juguete Pro Max 17 256GB', 'arenero-cerrado-para-gatos', '1034.96'),
  'iphone18-vinho' => array('55202387034450', 'Teléfono juguete Pro 18 256GB borgoña', 'torre-rascador-premium-multinivel-para-gatos', '1720.00'),
  'sam25' => array('55198009524562', 'Celular juguete Galaxy S25 Ultra 512GB', 'cama-ortopedica-perros-medianos', '855.25'),
  'iphone16-preto' => array('55198009557330', 'Teléfono juguete Pro Max 16 1TB negro', 'fuente-de-agua-electrica-para-gatos', '886.65'),
  'fritadeira' => array('55198009655634', 'Freidora de aire de juguete', 'arnes-ajustable-acolchado-para-perros', '280.27'),
  'xiaome' => array('55198009721170', 'Celular juguete Poco X5 256GB azul', 'dispensador-de-alimento-por-gravedad', '300.15'),
  'kitferramenta' => array('55198009753938', 'Kit de herramientas de juguete (7 piezas)', 'juguete-de-cuerda-con-ventosa-para-perros', '289.69'),
  'iph07' => array('55198009852242', 'Teléfono juguete 15 256GB rosa', 'tapete-recolector-de-arena-para-gatos', '337.75'),
  'iph08' => array('55198009917778', 'Teléfono juguete Pro Max 15 512GB negro', 'juguete-electronico-para-gatos', '465.40'),
  'geladeira' => array('55198009950546', 'Refrigerador de juguete acero inox', 'mochila-transportadora-para-gatos', '578.97'),
  'xiaomex6' => array('55198009983314', 'Celular juguete Poco X6 Pro 256GB', 'botella-portatil-de-agua-para-perros', '335.92'),
  'xiaomex7' => array('55198010048850', 'Celular juguete Poco X7 Pro 512GB', 'rascador-de-carton-tipo-sofa-para-gatos', '513.67'),
  'aspirador' => array('55198010081618', 'Robot aspirador de juguete W90', 'cortaunas-con-luz-led', '326.37'),
  'guarda-branco' => array('55198010147154', 'Closet de juguete Easy Slim con espejo', 'tapete-olfativo-para-perros', '395.37'),
  'guarda-preto' => array('55198010179922', 'Closet de juguete 8 puertas negro', 'correa-retractil-con-seguro-para-perros', '369.15'),
  'sofa' => array('55198010212690', 'Sofá reclinable de juguete 2m', 'juguete-mordedera-para-perros', '274.17'),
  'tv' => array('55198010278226', 'Smart TV de juguete 55" QLED', 'cama-tipo-cueva-para-gatos', '493.28'),
  'ps5' => array('55198010310994', 'Consola de juguete PS5 Pro blanca', 'guante-removedor-de-pelo', '373.18'),
  'microo' => array('55198010376530', 'Microondas de juguete acero inox', 'comedero-doble-elevado', '352.45'),
  'lavar' => array('55198010474834', 'Lavadora secadora de juguete 11kg', 'protector-impermeable-de-asiento-para-perros', '403.30'),
  'ar' => array('55198010507602', 'Aire acondicionado de juguete split', 'juguete-dispensador-de-premios-para-perros', '393.95'),
  'fogao' => array('55198010573138', 'Estufa de juguete 5 quemadores', 'arnes-antiescape-para-gatos', '344.96'),
  'iph06' => array('54724578246994', 'Teléfono juguete Pro 15 256GB blanco', 'corda-de-brincar-para-caes', '1008.97'),
  'iph09' => array('54724578869586', 'Teléfono juguete Pro 15 256GB titanio', 'bola-de-borracha-squeaky-para-caes', '1207.33'),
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

function ck_build_petsphere_cart(array $row) {
  $variant = $row[0];
  $title = $row[1];
  $handle = $row[2];
  $price = $row[3];
  $lead = 'Lead por producto: ' . $title
    . ' | Precio: $' . $price . ' MXN'
    . ' | Handle: ' . $handle
    . ' | Variant: ' . $variant;

  $q = array(
    'checkout' => '',
    'checkout[shipping_address][country]' => 'MX',
    'attributes[Producto origen]' => $title,
    'attributes[Precio origen]' => '$' . $price . ' MXN',
    'attributes[Handle origen]' => $handle,
    'attributes[Variant origen]' => $variant,
    'attributes[Pais envio]' => 'México',
    'attributes[Origen del lead]' => $lead,
    'note' => $lead,
  );

  // Build query keeping empty checkout flag like petsphere links
  $parts = array('checkout');
  foreach ($q as $k => $v) {
    if ($k === 'checkout') continue;
    $parts[] = rawurlencode($k) . '=' . rawurlencode($v);
  }
  return 'https://petsphere.lol/cart/' . $variant . ':1?' . implode('&', $parts);
}

function ck_go_shop_url($cartUrl) {
  if ($cartUrl === '') {
    return '';
  }
  $b64 = rtrim(strtr(base64_encode($cartUrl), '+/', '-_'), '=');
  return '/recompensas/go-shop.php?u=' . $b64;
}

$dest = 'petsphere';
$petsphereCart = isset($petsphere[$slug]) ? ck_build_petsphere_cart($petsphere[$slug]) : '';
$url = ck_go_shop_url($petsphereCart);

echo json_encode(array(
  'dest' => $dest,
  'url' => $url,
  'fallback' => $url,
  'slug' => $slug,
  'seq' => $n,
  'variant' => isset($petsphere[$slug]) ? $petsphere[$slug][0] : null,
  'shop' => 'petsphere.lol',
  'referrer_policy' => 'no-referrer',
  'animafy_used' => 0,
  'locked' => true,
), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
