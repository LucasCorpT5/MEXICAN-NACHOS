<?php
/**
 * CLI: trava / libera checkout petsphere.
 * Uso no servidor:
 *   php admin/lock-petsphere-today.php              # permanente
 *   php admin/lock-petsphere-today.php today
 *   php admin/lock-petsphere-today.php unlock
 */
if (PHP_SAPI !== 'cli') {
  http_response_code(404);
  exit;
}

require __DIR__ . '/checkout-router.php';

$mode = $argv[1] ?? 'until_told';
$reason = $argv[2] ?? 'só petsphere — nordhaus fora até novo aviso';

if ($mode === 'unlock') {
  $status = ck_router_unlock_rotation($reason === 'só petsphere — nordhaus fora até novo aviso' ? '' : $reason);
} elseif ($mode === 'today') {
  $status = ck_router_lock_petsphere($reason, 'today');
} else {
  $status = ck_router_lock_petsphere($reason, 'until_told');
}

echo json_encode(['ok' => true, 'mode' => $mode] + $status, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . "\n";
