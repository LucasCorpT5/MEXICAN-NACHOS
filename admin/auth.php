<?php

function ck_session() {
  if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
      'httponly' => true,
      'samesite' => 'Lax',
      'path' => '/admin',
    ]);
    session_name('ckadmin');
    session_start();
  }
}

function ck_logged_in() {
  ck_session();
  return !empty($_SESSION['admin']);
}

function ck_try_login($user, $password) {
  $cfg = require __DIR__ . '/config.php';
  if (!hash_equals($cfg['user'], (string) $user)) return false;
  if (!password_verify((string) $password, $cfg['password_hash'])) return false;
  ck_session();
  session_regenerate_id(true);
  $_SESSION['admin'] = $cfg['user'];
  return true;
}

function ck_logout() {
  ck_session();
  $_SESSION = [];
  session_destroy();
}
