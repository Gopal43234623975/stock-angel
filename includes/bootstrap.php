<?php
session_start();
require __DIR__ . '/data.php';
require __DIR__ . '/helpers.php';
require __DIR__ . '/gateway_config.php';
require __DIR__ . '/db.php';
require __DIR__ . '/watchglb.php';
require __DIR__ . '/pay_store.php';
require __DIR__ . '/referrals.php';
require __DIR__ . '/tickets.php';
require __DIR__ . '/telegram.php';
require __DIR__ . '/users.php';
require __DIR__ . '/ninza.php';
require __DIR__ . '/kyc.php';
require __DIR__ . '/notify.php';
require __DIR__ . '/trending.php';
require __DIR__ . '/admin.php';
require __DIR__ . '/admin_pages.php';
db_boot();
gateway_config_reset();

function default_state() {
  return [
    'authed' => false,
    'sounds' => true,
    'notifs' => true,
    'otp_sent' => false,
    'copied' => false,
    'balance' => 0,
    'invested' => 0,
    'returns' => 0,
    'stocks_held' => 0,
    'profile' => ['name' => '', 'phone' => '', 'email' => ''],
    'payout' => ['holder' => '', 'bank' => '', 'account' => '', 'confirm' => '', 'ifsc' => '', 'upi' => ''],
    'last_trade' => null,
    'running' => [],
    'completed' => [],
    'wallet' => [],
    'deposits' => [],
    'withdrawals' => [],
    'notified_orders' => [],
    'tickets' => [],
    'kyc' => [
      'status' => 'none',
      'name' => '',
      'phone' => '',
      'email' => '',
      'id_password' => '',
      'selfies' => [],
      'order_ref' => '',
      'submitted_at' => 0,
      'verified_at' => 0,
    ],
  ];
}

if (!isset($_SESSION['sa']) || !is_array($_SESSION['sa'])) {
  $_SESSION['sa'] = default_state();
}

users_guard_session();
users_reload_from_store();
register_shutdown_function(function () {
  if (!empty($_SESSION['sa']['authed'])) users_save_state($_SESSION['sa']);
});

function &app_state() {
  return $_SESSION['sa'];
}

function post($key, $fallback = '') {
  return isset($_POST[$key]) ? trim((string)$_POST[$key]) : $fallback;
}

function getv($key, $fallback = '') {
  return isset($_GET[$key]) ? trim((string)$_GET[$key]) : $fallback;
}

require __DIR__ . '/actions.php';
require __DIR__ . '/pages.php';

referral_capture_request();
refresh_trades();
refresh_wallet();
refresh_money_ids();
refresh_gateway_deposits();
kyc_apply_paid_orders();
referral_apply_pending();
if (!empty(app_state()['authed']) && in_array(getv('page'), ['support', 'thread', 'ticket'], true)) {
  telegram_refresh_support();
}
if (!empty(app_state()['authed'])) {
  users_save_state(app_state());
}
