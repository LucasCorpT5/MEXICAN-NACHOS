<?php
/**
 * Sync de vendas via Admin API (cron / ping manual).
 * Sem webhook — só outbound pra Shopify.
 */
error_reporting(E_ALL & ~E_DEPRECATED);
ini_set('display_errors', '0');
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

require __DIR__ . '/checkout-router.php';

$force = isset($_GET['force']) || (PHP_SAPI === 'cli');
echo json_encode(ck_router_sync_sales($force));
