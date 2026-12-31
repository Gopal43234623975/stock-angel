<?php

require_once __DIR__ . '/gateway_config.php';

function watchglb_md5($value) {
  return md5((string)$value);
}

function watchglb_build_sign($params, $secret) {
  $pairs = [];
  foreach ($params as $key => $value) {
    if ($key === 'sign' || $key === 'sign_type' || $key === 'signType') continue;
    if ($value === '' || $value === null) continue;
    $pairs[(string)$key] = (string)$value;
  }
  ksort($pairs, SORT_STRING);
  $parts = [];
  foreach ($pairs as $key => $value) $parts[] = $key . '=' . $value;
  return watchglb_md5(implode('&', $parts) . '&key=' . $secret);
}

function watchglb_fixed_sign($body, $secret) {
  $keys = ['amount', 'mchId', 'mchOrderNo', 'merRetMsg', 'orderDate', 'orderNo', 'oriAmount', 'tradeResult'];
  $parts = [];
  foreach ($keys as $key) $parts[] = $key . '=' . (string)($body[$key] ?? '');
  return watchglb_md5(implode('&', $parts) . '&key=' . $secret);
}

function watchglb_verify_sign($body, $secret) {
  $got = strtolower((string)($body['sign'] ?? ''));
  if (!preg_match('/^[a-f0-9]{32}$/', $got)) return false;
  $fixed = watchglb_fixed_sign($body, $secret);
  $sorted = watchglb_build_sign($body, $secret);
  return hash_equals($fixed, $got) || hash_equals($sorted, $got);
}

function watchglb_matches_payment($body, $merchant, $amount) {
  $paid = $body['oriAmount'] ?? '';
  if ($paid === '' || $paid === null) $paid = $body['amount'] ?? '';
  $paidNum = (float)$paid;
  return (string)($body['mchId'] ?? '') === (string)$merchant
    && is_finite($paidNum)
    && $paidNum > 0
    && (int)round($paidNum * 100) === (int)round(((float)$amount) * 100);
}

function watchglb_valid_order_ref($ref) {
  return (bool)preg_match('/^bm_[a-zA-Z0-9_-]{1,100}$/', (string)$ref);
}

function watchglb_india_datetime($ts = null) {
  $dt = new DateTime('@' . (string)($ts ?? time()));
  $dt->setTimezone(new DateTimeZone('Asia/Kolkata'));
  return $dt->format('Y-m-d H:i:s');
}

function watchglb_new_order_ref() {
  return 'bm_' . bin2hex(random_bytes(16));
}

function watchglb_checkout_fields($amount, $orderRef) {
  $cfg = gateway_config();
  $origin = site_origin();
  $fields = [
    'version' => '1.0',
    'mch_id' => (string)$cfg['watchglb_mch_id'],
    'notify_url' => $origin . '/api/public/watchpay-webhook.php',
    'page_url' => $origin . '/api/public/payment-return.php?order=' . rawurlencode($orderRef),
    'mch_order_no' => $orderRef,
    'pay_type' => '101',
    'trade_amount' => (string)((int)$amount),
    'order_date' => watchglb_india_datetime(),
    'goods_name' => 'Stock Angel wallet deposit',
  ];
  $fields['sign'] = watchglb_build_sign($fields, (string)$cfg['watchglb_secret']);
  $fields['sign_type'] = 'MD5';
  return $fields;
}

function watchglb_create_checkout($amount, $orderRef) {
  if (!gateway_ready()) {
    return ['ok' => false, 'error' => 'Payment gateway is not configured'];
  }
  $fields = watchglb_checkout_fields($amount, $orderRef);
  $ch = curl_init('https://api.wataiglobal.com/pay/web');
  curl_setopt_array($ch, [
    CURLOPT_POST => true,
    CURLOPT_POSTFIELDS => http_build_query($fields),
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_HTTPHEADER => ['Content-Type: application/x-www-form-urlencoded'],
    CURLOPT_TIMEOUT => 25,
  ]);
  $raw = curl_exec($ch);
  $errno = curl_errno($ch);
  curl_close($ch);
  if ($errno || !is_string($raw) || $raw === '') {
    return ['ok' => false, 'error' => 'Payment gateway is unavailable'];
  }
  $json = json_decode($raw, true);
  if (!is_array($json)) {
    return ['ok' => false, 'error' => 'Payment gateway returned an invalid response'];
  }
  $payUrl = (string)($json['payInfo'] ?? '');
  $ok = (($json['respCode'] ?? '') === 'SUCCESS')
    && ((string)($json['tradeResult'] ?? '') === '1')
    && preg_match('#^https://#i', $payUrl);
  if (!$ok) {
    return ['ok' => false, 'error' => 'Payment could not be started'];
  }
  return ['ok' => true, 'payUrl' => $payUrl];
}

function watchglb_parse_callback($text) {
  $text = (string)$text;
  if (strlen($text) > 16384) return [null, 413];
  $trim = trim($text);
  if ($trim !== '' && $trim[0] === '{') {
    $json = json_decode($trim, true);
    if (!is_array($json)) return [null, 200];
    $body = [];
    foreach ($json as $key => $value) {
      $body[(string)$key] = ($value === null) ? '' : (string)$value;
    }
    return [$body, 200];
  }
  $body = [];
  parse_str($text, $parsed);
  foreach ($parsed as $key => $value) {
    $body[(string)$key] = is_array($value) ? '' : (string)$value;
  }
  return [$body, 200];
}
