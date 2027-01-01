<?php

require_once dirname(__DIR__, 2) . '/includes/watchglb.php';
require_once dirname(__DIR__, 2) . '/includes/pay_store.php';
require_once dirname(__DIR__, 2) . '/includes/telegram.php';

header('Content-Type: text/plain; charset=UTF-8');
header('Cache-Control: no-store');

function watchpay_plain($text, $code = 200) {
  http_response_code($code);
  echo $text;
  exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
  watchpay_plain('fail');
}

$cfg = gateway_config();
$merchant = trim((string)($cfg['watchglb_mch_id'] ?? ''));
$secret = trim((string)($cfg['watchglb_secret'] ?? ''));
if ($merchant === '' || $secret === '') {
  watchpay_plain('fail', 503);
}

$text = (string)file_get_contents('php://input');
[$body, $code] = watchglb_parse_callback($text);
if ($code === 413) watchpay_plain('fail', 413);
if (!is_array($body)) watchpay_plain('fail');

if (!watchglb_verify_sign($body, $secret) || (string)($body['mchId'] ?? '') !== $merchant) {
  watchpay_plain('fail');
}

$ref = (string)($body['mchOrderNo'] ?? $body['mch_order_no'] ?? '');
if (!watchglb_valid_order_ref($ref)) watchpay_plain('fail');

$order = pay_store_get($ref);
if (!$order) watchpay_plain('fail');

$paidSuccessfully = ((string)($body['tradeResult'] ?? '') === '1');
if ($paidSuccessfully && !watchglb_matches_payment($body, $merchant, (int)$order['amount'])) {
  watchpay_plain('fail');
}

$result = pay_complete_order($ref, $paidSuccessfully, false);
if (empty($result['ok'])) watchpay_plain('fail');
if ($paidSuccessfully && (($result['order']['status'] ?? '') === 'success' || ($result['reason'] ?? '') === 'already')) {
  if (($result['order']['purpose'] ?? '') !== 'kyc') {
    pay_try_telegram_deposit($ref);
  }
}
watchpay_plain('success');
