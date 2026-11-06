<?php
/**
 * Atribuição da campanha FB (cwr/cname/placement/adset/adname/…)
 * Sobrevive ao hop TWR→ML: cookie ck_attr_v1 + síntese de utm_* se o cloaker dropar.
 */

function ck_attr_keep_key($key) {
  $key = (string) $key;
  return (bool) preg_match(
    '/^(utm_|utm$|fbclid|gclid|ttclid|msclkid|wbraid|gbraid|twclid|tt_|wt_|_fbp|_fbc|cwr|cname|placement|adset|adname|ad_id|adid|campaign|campaign_id|adset_id|site|xid)$/i',
    $key
  );
}

function ck_attr_good_value($value) {
  $value = trim((string) $value);
  if ($value === '') return false;
  // Macro do Ads não substituída (ex: domain={{domain}})
  if (preg_match('/^\{\{[^}]+\}\}$/', $value)) return false;
  if (stripos($value, '{{') !== false && stripos($value, '}}') !== false && !preg_match('/\|/', $value)) {
    // valor só com macro sem parte resolvida
    if (preg_match('/^\{\{.+\}\}$/', $value)) return false;
  }
  return true;
}

function ck_attr_clip($value, $max = 180) {
  $value = (string) $value;
  if (function_exists('mb_substr')) {
    return mb_substr($value, 0, $max);
  }
  return substr($value, 0, $max);
}

/** Extrai attrs de um array (GET) ou de query string / path?query. */
function ck_attr_from_input($input) {
  $out = [];
  if (is_string($input)) {
    $q = $input;
    if (strpos($q, '?') !== false) {
      $q = substr($q, strpos($q, '?') + 1);
    }
    parse_str($q, $parsed);
    $input = is_array($parsed) ? $parsed : [];
  }
  if (!is_array($input)) return $out;
  foreach ($input as $k => $v) {
    if ($k === 'ck_slug' || $k === 's' || $k === 't' || $k === 'p') continue;
    if (!ck_attr_keep_key($k)) continue;
    if (is_array($v)) continue;
    if (!ck_attr_good_value($v)) continue;
    $out[(string) $k] = ck_attr_clip($v);
  }
  return ck_attr_synthesize($out);
}

/** Se vier cwr/cname/adset… sem utm_*, monta utm pro Meta/UTMify. */
function ck_attr_synthesize(array $attr) {
  $hasCampaign = !empty($attr['cwr']) || !empty($attr['cname']) || !empty($attr['fbclid'])
    || !empty($attr['ad_id']) || !empty($attr['adname']) || !empty($attr['placement']);

  if ($hasCampaign && empty($attr['utm_source'])) {
    $attr['utm_source'] = 'FB';
  }
  if (empty($attr['utm_campaign'])) {
    $parts = [];
    if (!empty($attr['cname'])) $parts[] = $attr['cname'];
    if (!empty($attr['cwr'])) $parts[] = $attr['cwr'];
    if ($parts) $attr['utm_campaign'] = ck_attr_clip(implode('|', $parts));
  }
  if (empty($attr['utm_medium'])) {
    $parts = [];
    if (!empty($attr['adset'])) $parts[] = $attr['adset'];
    if ($parts) $attr['utm_medium'] = ck_attr_clip(implode('|', $parts));
  }
  if (empty($attr['utm_content'])) {
    $parts = [];
    if (!empty($attr['adname'])) $parts[] = $attr['adname'];
    if (!empty($attr['ad_id'])) $parts[] = $attr['ad_id'];
    if ($parts) $attr['utm_content'] = ck_attr_clip(implode('|', $parts));
  }
  if (empty($attr['utm_term']) && !empty($attr['placement'])) {
    $attr['utm_term'] = ck_attr_clip($attr['placement']);
  }
  return $attr;
}

function ck_attr_read_cookie() {
  if (empty($_COOKIE['ck_attr_v1'])) return [];
  $raw = (string) $_COOKIE['ck_attr_v1'];
  $json = json_decode($raw, true);
  if (!is_array($json)) {
    $b64 = base64_decode($raw, true);
    if ($b64 !== false) $json = json_decode($b64, true);
  }
  if (!is_array($json)) {
    $json = json_decode(rawurldecode($raw), true);
  }
  if (!is_array($json)) return [];
  return ck_attr_from_input($json);
}

function ck_attr_merge(array $base, array $extra) {
  foreach ($extra as $k => $v) {
    if ($v === '' || $v === null) continue;
    $base[$k] = $v;
  }
  return ck_attr_synthesize($base);
}

function ck_attr_persist(array $attr) {
  if (!$attr) return;
  $json = json_encode($attr, JSON_UNESCAPED_UNICODE);
  if ($json === false) return;
  // cookie ~3.5kb max prático
  if (strlen($json) > 3200) {
    $keep = ['fbclid', 'utm_source', 'utm_campaign', 'utm_medium', 'utm_content', 'utm_term', 'cwr', 'cname', 'placement', 'adset', 'adname', 'ad_id', 'xid', 'site'];
    $slim = [];
    foreach ($keep as $k) {
      if (!empty($attr[$k])) $slim[$k] = $attr[$k];
    }
    $json = json_encode($slim, JSON_UNESCAPED_UNICODE);
  }
  // base64: setcookie não re-escapa e o JS lê com atob
  $secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
  setcookie('ck_attr_v1', base64_encode($json), [
    'expires' => time() + 86400 * 30,
    'path' => '/',
    'secure' => $secure,
    'httponly' => false,
    'samesite' => 'Lax',
  ]);
}

/** Chama no hit de entrada (slug/roleta): salva params da campanha. */
function ck_attr_capture_request(array $get, $pageQuery = '') {
  $fromGet = ck_attr_from_input($get);
  $fromPage = $pageQuery !== '' ? ck_attr_from_input($pageQuery) : [];
  $fromCookie = ck_attr_read_cookie();
  $merged = ck_attr_merge($fromCookie, ck_attr_merge($fromPage, $fromGet));
  if ($merged) ck_attr_persist($merged);
  return $merged;
}
