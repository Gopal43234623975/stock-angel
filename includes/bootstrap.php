<?php
session_start();
require __DIR__ . '/data.php';
require __DIR__ . '/helpers.php';
require __DIR__ . '/gateway_config.php';
require __DIR__ . '/watchglb.php';
require __DIR__ . '/pay_store.php';
require __DIR__ . '/referrals.php';
require __DIR__ . '/tickets.php';
require __DIR__ . '/telegram.php';
require __DIR__ . '/users.php';
require __DIR__ . '/ninza.php';

function default_state() {
  return [
    'authed' => false,
    'sounds' => true,
    'notifs' => true,
    'otp_sent' => false,
    'copied' => false,
    'balance' => 151900,
    'invested' => 0,
    'returns' => 657800,
    'stocks_held' => 10,
    'profile' => ['name' => 'romjan', 'phone' => '8001101361', 'email' => ''],
    'payout' => ['holder' => '', 'bank' => '', 'account' => '', 'confirm' => '', 'ifsc' => '', 'upi' => ''],
    'last_trade' => null,
    'running' => [[
      'symbol' => 'AXISBANK',
      'duration' => '1 hour',
      'rate' => 0.2,
      'amount' => 500,
      'receive' => 600,
      'profit' => 100,
      'left' => '59m 55s',
      'progress' => 0.08,
      'returns_on' => '29 Dec 2026 at 03:35 PM',
    ]],
    'completed' => [
      ['symbol' => 'RELIANCE', 'duration' => '1 hour', 'rate' => 0.2, 'amount' => 100000, 'receive' => 120000, 'profit' => 20000, 'credited' => 'Yesterday, 05:41 PM'],
      ['symbol' => 'BHARTIARTL', 'duration' => '1 hour', 'rate' => 0.2, 'amount' => 90000, 'receive' => 108000, 'profit' => 18000, 'credited' => 'Yesterday, 04:10 PM'],
    ],
    'wallet' => [
      ['type' => 'withdrawal', 'title' => 'Withdrawal to UCO Bank *...', 'meta' => 'Withdrawal · 18 Dec 2026 at 10:10 PM', 'amount' => -80000],
      ['type' => 'claim', 'title' => 'Settlement: RELIANCE (...)', 'meta' => 'Trade Claim · 18 Dec 2026 at 05:41 PM', 'amount' => 120000],
      ['type' => 'purchase', 'title' => 'Purchase: RELIANCE (1h)', 'meta' => 'Trade Purchase · 18 Dec 2026 at 05:40 PM', 'amount' => -100000],
      ['type' => 'deposit', 'title' => 'UPI deposit', 'meta' => 'Deposit · 16 Dec 2026 at 11:34 AM', 'amount' => 100],
    ],
    'deposits' => [
      ['amount' => 100, 'date' => '16 Dec, 12:23 PM', 'id' => 'sa_1797404006139_648366', 'status' => 'Rejected'],
      ['amount' => 500, 'date' => '16 Dec, 12:22 PM', 'id' => 'sa_1797403957478_455146', 'status' => 'Rejected'],
      ['amount' => 100, 'date' => '16 Dec, 11:34 AM', 'id' => '20000930042075', 'status' => 'Approved'],
      ['amount' => 500, 'date' => '16 Dec, 11:33 AM', 'id' => 'sa_1797401014551_304858', 'status' => 'Rejected'],
      ['amount' => 500, 'date' => '05 Dec, 05:56 PM', 'id' => 'sa_1796473560861_451142', 'status' => 'Rejected'],
    ],
    'withdrawals' => [
      ['method' => 'bank', 'title' => 'Withdrawal to UCO Bank ****20...', 'date' => '18 Dec 2026 at 10:10 PM', 'amount' => 80000, 'status' => 'Successful'],
      ['method' => 'bank', 'title' => 'Withdrawal to UCO Bank ****20...', 'date' => '17 Dec 2026 at 10:00 PM', 'amount' => 91000, 'status' => 'Successful'],
      ['method' => 'bank', 'title' => 'Withdrawal to UCO Bank ****20...', 'date' => '16 Dec 2026 at 09:12 PM', 'amount' => 99000, 'status' => 'Successful'],
      ['method' => 'upi', 'title' => 'Withdrawal to UPI · ro***@hdfcbank', 'date' => '23 Nov 2026 at 01:55 PM', 'amount' => 5000, 'status' => 'Successful'],
    ],
    'tickets' => [
      ['id' => '#b0159736', 'topic' => 'Deposit problem', 'status' => 'Replied', 'date' => '10 Nov 2026 at 4:53 PM'],
    ],
  ];
}

if (!isset($_SESSION['sa']) || !is_array($_SESSION['sa'])) {
  $_SESSION['sa'] = default_state();
}

users_guard_session();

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
referral_apply_pending();
deposit_bot_sync_updates();
if (!empty(app_state()['authed']) && in_array(getv('page'), ['support', 'thread', 'ticket'], true)) {
  telegram_refresh_support();
}
if (!empty(app_state()['authed'])) {
  users_save_state(app_state());
}
