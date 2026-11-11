<?php
require dirname(__DIR__) . '/admin/store.php';

$id = strtolower(preg_replace('/[^a-f0-9]/', '', $_GET['id'] ?? ''));
$cart = $id !== '' ? ck_cart_get($id) : null;
if ($cart && $cart['status'] !== 'paid') {
  $cart = ck_cart_apply($id, ['status' => $cart['status'] === 'abandoned' ? 'open' : $cart['status']]);
}
$money = $cart ? number_format((float) $cart['amount_mxn'], 2, '.', ',') : '';
$checkout = $cart ? '/checkout/' . $cart['id'] : '/recompensas/';
?><!DOCTYPE html>
<html lang="es-MX">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?php echo $cart ? 'Tu carrito' : 'Carrito'; ?></title>
  <link rel="icon" href="/recompensas/images/favicon.png">
  <link rel="stylesheet" href="/cart/cart.css?v=1">
  <script>
  !function(f,b,e,v,n,t,s)
  {if(f.fbq)return;n=f.fbq=function(){n.callMethod?
  n.callMethod.apply(n,arguments):n.queue.push(arguments)};
  if(!f._fbq)f._fbq=n;n.push=n;n.loaded=!0;n.version='2.0';
  n.queue=[];t=b.createElement(e);t.async=!0;
  t.src=v;s=b.getElementsByTagName(e)[0];
  s.parentNode.insertBefore(t,s)}(window, document,'script',
  'https://connect.facebook.net/en_US/fbevents.js');
fbq('init', '1271772381007646');
fbq('init', '1072723912466537');
fbq('track', 'PageView');
  </script>
  <script src="/admin/p.js?v=3" defer></script>
</head>
<body>
  <header class="bar">
    <a href="/recompensas/"><img src="/recompensas/pago/mp-logo.png" alt="Mercado Pago"></a>
    <strong>Carrito</strong>
  </header>
  <main>
    <?php if (!$cart): ?>
      <section class="empty">
        <h1>Tu carrito está vacío</h1>
        <p>Elige un producto para continuar.</p>
        <a class="go" href="/recompensas/">Ver productos</a>
      </section>
    <?php elseif ($cart['status'] === 'paid'): ?>
      <section class="empty">
        <h1>Este carrito ya fue pagado</h1>
        <p><?php echo htmlspecialchars($cart['product_name']); ?></p>
        <a class="go" href="/recompensas/">Volver a la tienda</a>
      </section>
    <?php else: ?>
      <h1>Revisa tu carrito</h1>
      <div class="layout">
        <article class="item">
          <img src="<?php echo htmlspecialchars($cart['image']); ?>" alt="">
          <div>
            <h2><?php echo htmlspecialchars($cart['product_name']); ?></h2>
            <p>Cantidad: 1</p>
            <p class="code">Carrito <?php echo htmlspecialchars($cart['id']); ?></p>
          </div>
          <b>$<?php echo $money; ?></b>
        </article>
        <aside>
          <div class="row"><span>Producto</span><span>$<?php echo $money; ?></span></div>
          <div class="row"><span>Envío</span><span class="free">Gratis</span></div>
          <div class="row total"><span>Total</span><strong>$<?php echo $money; ?> MXN</strong></div>
          <a class="go" href="<?php echo htmlspecialchars($checkout); ?>">Ir a pagar</a>
          <p class="safe">El pago continúa en Mercado Pago.</p>
        </aside>
      </div>
    <?php endif; ?>
  </main>
</body>
</html>
