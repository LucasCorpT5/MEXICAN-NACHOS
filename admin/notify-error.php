<?php
/**
 * Helper: dispara Pushcut imediato (uso interno / scripts).
 * CLI: php notify-error.php "mensagem"
 * Web: ?key=...&text=...
 */
error_reporting(E_ALL & ~E_DEPRECATED);
ini_set('display_errors', '0');

$IS_CLI = (PHP_SAPI === 'cli' || PHP_SAPI === 'cli-server' || empty($_SERVER['REQUEST_METHOD']));
$PUSHCUT = '';
$pcFile = __DIR__ . '/data/pushcut.json';
if (is_file($pcFile)) {
  $pc = json_decode((string) file_get_contents($pcFile), true);
  if (is_array($pc) && !empty($pc['url'])) $PUSHCUT = (string) $pc['url'];
}

if ($IS_CLI) {
  $text = isset($argv[1]) ? (string) $argv[1] : 'erro sem mensagem';
  $title = isset($argv[2]) ? (string) $argv[2] : 'Algum erro no site';
} else {
  if ((string) ($_GET['key'] ?? '') !== 'ck_nord_sale_7f3a') {
    http_response_code(403);
    exit;
  }
  $text = (string) ($_GET['text'] ?? $_POST['text'] ?? 'erro');
  $title = (string) ($_GET['title'] ?? $_POST['title'] ?? 'Algum erro no site');
}

if ($PUSHCUT === '') {
  if ($IS_CLI) {
    fwrite(STDERR, "pushcut.json missing\n");
    exit(1);
  }
  header('Content-Type: application/json');
  echo '{"ok":false,"error":"pushcut_missing"}';
  exit;
}

$payload = json_encode(['title' => $title, 'text' => 'mlruleta.com · ' . $text], JSON_UNESCAPED_UNICODE);
$ch = curl_init($PUSHCUT);
curl_setopt_array($ch, [
  CURLOPT_RETURNTRANSFER => true,
  CURLOPT_TIMEOUT => 12,
  CURLOPT_POST => true,
  CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
  CURLOPT_POSTFIELDS => $payload,
]);
$body = curl_exec($ch);
$code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if ($IS_CLI) {
  echo $code . ' ' . $body . "\n";
  exit($code >= 200 && $code < 300 ? 0 : 1);
}
header('Content-Type: application/json');
echo json_encode(['ok' => $code >= 200 && $code < 300, 'http' => $code]);
