<?php
/**
 * Hop limpo → petsphere only.
 * Shopify NÃO recebe mlruleta.com (noreferrer / no-referrer).
 * Repassa fbclid/UTMs na URL de destino (atribuição no checkout).
 */
error_reporting(E_ALL & ~E_DEPRECATED);
ini_set('display_errors', '0');
header('Cache-Control: no-store, no-cache, must-revalidate');
header('Referrer-Policy: no-referrer');
header('Cross-Origin-Resource-Policy: same-origin');

require dirname(__DIR__, 2) . '/admin/checkout-router.php';

$to = isset($_GET['to']) ? (string) $_GET['to'] : '';
$id = isset($_GET['id']) ? preg_replace('/\D/', '', (string) $_GET['id']) : '';

$resolved = ck_router_resolve($id, $to);
if (!$resolved || empty($resolved['target'])) {
  http_response_code(400);
  echo 'Bad request';
  exit;
}

$target = (string) $resolved['target'];
// defesa: nunca saltar pra URL que contenha nosso domínio
if (preg_match('/mlruleta\.com|mercadolibreru?leta\.com/i', $target)) {
  http_response_code(400);
  echo 'Bad target';
  exit;
}
// só petsphere
if (!preg_match('#^https://petsphere\.lol/#i', $target)) {
  http_response_code(400);
  echo 'Bad host';
  exit;
}

// Repassa atribuição (fbclid/utm/…) pro destino Shopify
$target = ck_router_append_attr($target, $_GET);

$host = preg_replace('#^https?://#', '', $resolved['host']);
$store = htmlspecialchars('petsphere', ENT_QUOTES, 'UTF-8');
$targetJs = json_encode($target, JSON_UNESCAPED_SLASHES);
$resolvedHost = htmlspecialchars($resolved['host'], ENT_QUOTES, 'UTF-8');
?><!DOCTYPE html>
<html lang="es-MX">
<head>
  <meta charset="UTF-8">
  <meta name="referrer" content="no-referrer">
  <meta http-equiv="Referrer-Policy" content="no-referrer">
  <meta name="robots" content="noindex,nofollow">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link rel="dns-prefetch" href="<?php echo $resolvedHost; ?>">
  <link rel="preconnect" href="<?php echo $resolvedHost; ?>" crossorigin>
  <title></title>
  <style>html,body{margin:0;background:#fff;height:100%}</style>
  <script>
    (function () {
      if (window.__ckGoOnce) return;
      window.__ckGoOnce = true;
      try {
        if (sessionStorage.getItem("ck_go_fired") === "1") return;
        sessionStorage.setItem("ck_go_fired", "1");
        setTimeout(function () {
          try { sessionStorage.removeItem("ck_go_fired"); } catch (e) {}
        }, 15000);
      } catch (e) {}

      var target = <?php echo $targetJs; ?>;
      // Nunca usar location.href/replace (vazaria Referer). Só <a rel=noreferrer>.
      function leaveClean() {
        var a = document.createElement("a");
        a.href = target;
        a.rel = "noreferrer noopener";
        a.referrerPolicy = "no-referrer";
        a.target = "_self";
        document.documentElement.appendChild(a);
        a.click();
      }
      leaveClean();
      // retry curto se o 1º click falhar
      setTimeout(leaveClean, 400);
    })();
  </script>
</head>
<body data-store="<?php echo $store; ?>"></body>
</html>
