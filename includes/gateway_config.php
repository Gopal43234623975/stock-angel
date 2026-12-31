<?php

function gateway_config() {
  static $cfg = null;
  if ($cfg !== null) return $cfg;
  $cfg = [
    'watchglb_mch_id' => '',
    'watchglb_secret' => '',
    'site_origin' => '',
    'return_hosts' => [],
  ];
  $local = dirname(__DIR__) . '/config.local.php';
  if (is_file($local)) {
    $loaded = require $local;
    if (is_array($loaded)) $cfg = array_merge($cfg, $loaded);
  }
  return $cfg;
}

function gateway_ready() {
  $cfg = gateway_config();
  return trim((string)$cfg['watchglb_mch_id']) !== '' && trim((string)$cfg['watchglb_secret']) !== '';
}

function site_origin() {
  $cfg = gateway_config();
  $configured = trim((string)($cfg['site_origin'] ?? ''));
  if ($configured !== '') return rtrim($configured, '/');
  $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
    || ((string)($_SERVER['SERVER_PORT'] ?? '') === '443')
    || (strtolower((string)($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https');
  $host = (string)($_SERVER['HTTP_HOST'] ?? '127.0.0.1:8080');
  return ($https ? 'https://' : 'http://') . $host;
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
