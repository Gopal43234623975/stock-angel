<?php

require_once dirname(__DIR__, 2) . '/includes/gateway_config.php';
require_once dirname(__DIR__, 2) . '/includes/telegram.php';

header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: no-store');

function deposit_webhook_json($payload, $code = 200) {
  http_response_code($code);
  echo json_encode($payload);
  exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
  deposit_webhook_json(['ok' => false], 405);
}

$secret = deposit_bot_webhook_secret();
$given = (string)($_SERVER['HTTP_X_TELEGRAM_BOT_API_SECRET_TOKEN'] ?? '');
if ($secret === '' || !hash_equals($secret, $given)) {
  deposit_webhook_json(['ok' => false], 401);
}

$raw = (string)file_get_contents('php://input');
if (strlen($raw) > 65536) deposit_webhook_json(['ok' => false], 413);
$update = json_decode($raw, true);
if (!is_array($update)) deposit_webhook_json(['ok' => false], 400);

deposit_bot_handle_update($update);
deposit_webhook_json(['ok' => true]);
