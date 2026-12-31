<?php

$testStore = sys_get_temp_dir() . '/stock-angel-pay-test.json';
@unlink($testStore);
putenv('STOCK_ANGEL_PAY_STORE=' . $testStore);

require_once dirname(__DIR__) . '/includes/watchglb.php';
require_once dirname(__DIR__) . '/includes/pay_store.php';

$failed = 0;
function expect($ok, $label) {
  global $failed;
  if ($ok) {
    echo "PASS $label\n";
    return;
  }
  $failed++;
  echo "FAIL $label\n";
}

$secret = 'test_secret_only';
$merchant = '100000001';

$checkout = [
  'version' => '1.0',
  'mch_id' => $merchant,
  'notify_url' => 'https://example.test/api/public/watchpay-webhook.php',
  'page_url' => 'https://example.test/api/public/payment-return.php?order=bm_abc',
  'mch_order_no' => 'bm_abc',
  'pay_type' => '101',
  'trade_amount' => '500',
  'order_date' => '2026-12-31 18:00:00',
  'goods_name' => 'Stock Angel wallet deposit',
  'empty_skip' => '',
];
$sign = watchglb_build_sign($checkout, $secret);
expect(preg_match('/^[a-f0-9]{32}$/', $sign) === 1, 'checkout sign is md5 hex');
expect($sign === watchglb_build_sign($checkout + ['sign' => 'x', 'sign_type' => 'MD5'], $secret), 'sign ignores sign fields and empty values');

$fixedBody = [
  'amount' => '500',
  'mchId' => $merchant,
  'mchOrderNo' => 'bm_abc',
  'merRetMsg' => '',
  'orderDate' => '2026-12-31 18:00:00',
  'orderNo' => 'P123',
  'oriAmount' => '500',
  'tradeResult' => '1',
];
$fixedBody['sign'] = watchglb_fixed_sign($fixedBody, $secret);
expect(watchglb_verify_sign($fixedBody, $secret), 'fixed callback format verifies');

$sortedBody = $fixedBody;
$sortedBody['sign'] = watchglb_build_sign($sortedBody, $secret);
expect(watchglb_verify_sign($sortedBody, $secret), 'sorted callback format verifies');

$badAmount = $fixedBody;
$badAmount['oriAmount'] = '600';
$badAmount['amount'] = '600';
expect(!watchglb_verify_sign($badAmount, $secret), 'changed amount fails signature');

$badMerchant = $fixedBody;
$badMerchant['mchId'] = '999';
expect(!watchglb_verify_sign($badMerchant, $secret), 'changed merchant fails signature');

$malformed = $fixedBody;
$malformed['sign'] = 'not-a-sign';
expect(!watchglb_verify_sign($malformed, $secret), 'malformed signature fails');

expect(watchglb_matches_payment($fixedBody, $merchant, 500), 'amount match uses oriAmount');
expect(!watchglb_matches_payment($fixedBody, $merchant, 501), 'wrong stored amount fails');
expect(watchglb_valid_order_ref('bm_abc123'), 'valid order ref');
expect(!watchglb_valid_order_ref('sa_abc'), 'invalid order ref');

[$jsonBody] = watchglb_parse_callback('{"mchId":"100000001","amount":500,"merRetMsg":null}');
expect(($jsonBody['amount'] ?? '') === '500' && ($jsonBody['merRetMsg'] ?? 'x') === '', 'json callback normalizes values');

[$formBody] = watchglb_parse_callback('mchId=100000001&amount=500&merRetMsg=');
expect(($formBody['mchId'] ?? '') === '100000001' && ($formBody['merRetMsg'] ?? 'x') === '', 'form callback parses');

expect(watchglb_india_datetime(strtotime('2026-12-31 12:30:00 UTC')) === '2026-12-31 18:00:00', 'india time format');

$ref = 'bm_test' . bin2hex(random_bytes(4));
pay_store_insert([
  'mch_order_no' => $ref,
  'user_phone' => '0000000000',
  'amount' => 500,
  'status' => 'pending',
  'created_at' => time(),
  'updated_at' => time(),
  'wallet_credited' => false,
]);
$first = pay_complete_order($ref, true, false);
$second = pay_complete_order($ref, true, false);
expect(($first['reason'] ?? '') === 'credited', 'first success completes');
expect(($second['reason'] ?? '') === 'already', 'duplicate success is no-op');
$failAfter = pay_complete_order($ref, false, false);
expect(($failAfter['order']['status'] ?? '') === 'success', 'failure after success cannot reverse');

$lateRef = 'bm_late' . bin2hex(random_bytes(4));
pay_store_insert([
  'mch_order_no' => $lateRef,
  'user_phone' => '0000000000',
  'amount' => 500,
  'status' => 'pending',
  'created_at' => time() - 301,
  'updated_at' => time() - 301,
  'wallet_credited' => false,
]);
$late = pay_complete_order($lateRef, true, false);
expect(($late['reason'] ?? '') === 'late' && ($late['order']['status'] ?? '') === 'failed', 'late callback cannot credit');
$admin = pay_complete_order($lateRef, true, true);
expect(($admin['reason'] ?? '') === 'credited', 'admin override can credit late order');

@unlink($testStore);

if ($failed) {
  echo "$failed failed\n";
  exit(1);
}
echo "all passed\n";
