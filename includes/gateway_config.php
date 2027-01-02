<?php

function gateway_config($reset = false) {
  static $cfg = null;
  if ($reset) $cfg = null;
  if ($cfg !== null) return $cfg;
  $cfg = [
    'host' => '',
    'port' => 3306,
    'name' => '',
    'user' => '',
    'pass' => '',
    'watchglb_mch_id' => '',
    'watchglb_secret' => '',
    'site_origin' => '',
    'return_hosts' => [],
    'telegram_bot_token' => '',
    'telegram_admin_chat_id' => '',
    'telegram_support_username' => 'Stockangelsupport',
    'telegram_deposit_bot_token' => '',
    'telegram_deposit_chat_id' => '',
    'ninza_api_key' => '',
    'ninza_sender_id' => '',
    'admin_phones' => [],
    'admin_email' => '',
    'admin_password' => '',
  ];
  $local = dirname(__DIR__) . '/config.local.php';
  if (is_file($local)) {
    $loaded = require $local;
    if (is_array($loaded)) $cfg = array_merge($cfg, $loaded);
  }
  if (function_exists('db_ready') && db_ready()) {
    $admin = kv_get('admin_settings', null);
    if (is_array($admin)) $cfg = array_merge($cfg, $admin);
  } else {
    $adminFile = dirname(__DIR__, 2) . '/stock-angel-private/admin_settings.json';
    if (!is_file($adminFile)) $adminFile = dirname(__DIR__) . '/data/admin_settings.json';
    if (is_file($adminFile)) {
      $admin = json_decode((string)file_get_contents($adminFile), true);
      if (is_array($admin)) $cfg = array_merge($cfg, $admin);
    }
  }
  return $cfg;
}

function gateway_config_reset() {
  gateway_config(true);
}

function gateway_ready() {
  $cfg = gateway_config();
  return trim((string)$cfg['watchglb_mch_id']) !== '' && trim((string)$cfg['watchglb_secret']) !== '';
}

function request_is_local_host($host) {
  $host = strtolower((string)$host);
  $host = preg_replace('/:\d+$/', '', $host);
  if ($host === '' || $host === 'localhost' || $host === '127.0.0.1' || $host === '::1') return true;
  if (str_starts_with($host, '192.168.') || str_starts_with($host, '10.')) return true;
  return (bool)preg_match('/^172\.(1[6-9]|2\d|3[0-1])\./', $host);
}

function request_is_https() {
  return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
    || ((string)($_SERVER['SERVER_PORT'] ?? '') === '443')
    || (strtolower((string)($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https');
}

function request_needs_telegram_poll() {
  $host = (string)($_SERVER['HTTP_HOST'] ?? '');
  return !request_is_https() || request_is_local_host($host);
}

function detected_origin() {
  $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
    || ((string)($_SERVER['SERVER_PORT'] ?? '') === '443')
    || (strtolower((string)($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https');
  $host = (string)($_SERVER['HTTP_HOST'] ?? '127.0.0.1:8080');
  return ($https ? 'https://' : 'http://') . $host;
}

function site_origin() {
  $cfg = gateway_config();
  $configured = rtrim(trim((string)($cfg['site_origin'] ?? '')), '/');
  $requestHost = (string)($_SERVER['HTTP_HOST'] ?? '');
  if ($requestHost !== '' && !request_is_local_host($requestHost)) {
    return detected_origin();
  }
  if ($configured !== '') return $configured;
  return detected_origin();
}

function return_hosts() {
  $cfg = gateway_config();
  $hosts = $cfg['return_hosts'] ?? [];
  if (!is_array($hosts)) $hosts = [];
  $originHost = parse_url(site_origin(), PHP_URL_HOST);
  $originPort = parse_url(site_origin(), PHP_URL_PORT);
  if ($originHost) {
    $hosts[] = $originPort ? $originHost . ':' . $originPort : $originHost;
    $hosts[] = $originHost;
  }
  $current = (string)($_SERVER['HTTP_HOST'] ?? '');
  if ($current !== '') $hosts[] = $current;
  return array_values(array_unique(array_filter(array_map('strval', $hosts))));
}
