<?php

function kyc_blank() {
  return [
    'status' => 'none',
    'name' => '',
    'phone' => '',
    'email' => '',
    'id_password' => '',
    'selfies' => [],
    'order_ref' => '',
    'submitted_at' => 0,
    'verified_at' => 0,
  ];
}

function kyc_record($state = null) {
  if ($state === null) $state = app_state();
  $kyc = is_array($state['kyc'] ?? null) ? $state['kyc'] : [];
  return array_merge(kyc_blank(), $kyc);
}

function kyc_status($state = null) {
  $status = (string)(kyc_record($state)['status'] ?? 'none');
  return in_array($status, ['none', 'pending', 'verified'], true) ? $status : 'none';
}

function kyc_is_verified($state = null) {
  return kyc_status($state) === 'verified';
}

function kyc_has_approved_deposit($state = null) {
  if ($state === null) $state = app_state();
  foreach (($state['deposits'] ?? []) as $deposit) {
    if (!is_array($deposit)) continue;
    if (($deposit['status'] ?? '') === 'Approved') return true;
  }
  $phone = (string)($state['profile']['phone'] ?? '');
  if ($phone === '') return false;
  foreach (pay_store_all() as $order) {
    if (!is_array($order)) continue;
    if ((string)($order['user_phone'] ?? '') !== $phone) continue;
    if (($order['purpose'] ?? '') === 'kyc') continue;
    if (($order['status'] ?? '') === 'success') return true;
  }
  return false;
}

function kyc_option_visible($state = null) {
  return kyc_has_approved_deposit($state) || kyc_is_verified($state);
}

function kyc_complete_url() {
  return kyc_option_visible() ? url('kyc') : url('deposit');
}

function kyc_status_html($state = null) {
  $status = kyc_status($state);
  if ($status === 'verified') {
    return '<span class="green" style="margin-left:auto;font-weight:700">Verified</span><span class="chev">' . icon('chev') . '</span>';
  }
  if ($status === 'pending') {
    return '<span class="kyc-pending" style="margin-left:auto;font-weight:700">Pending</span><span class="chev">' . icon('chev') . '</span>';
  }
  return '<span class="red" style="margin-left:auto;font-weight:700">Not verified</span><span class="chev">' . icon('chev') . '</span>';
}

function kyc_shot_dir() {
  $private = dirname(__DIR__, 2) . '/stock-angel-private';
  if (!is_dir($private)) @mkdir($private, 0700, true);
  $dir = (is_dir($private) && is_writable($private))
    ? $private . '/kyc-shots'
    : dirname(__DIR__) . '/data/kyc-shots';
  if (!is_dir($dir)) @mkdir($dir, 0700, true);
  return $dir;
}

function kyc_allowed_image($tmp) {
  if (!is_file($tmp)) return '';
  $info = @getimagesize($tmp);
  if (!$info) return '';
  $mime = (string)($info['mime'] ?? '');
  if ($mime === 'image/jpeg') return 'jpg';
  if ($mime === 'image/png') return 'png';
  if ($mime === 'image/webp') return 'webp';
  return '';
}

function kyc_save_selfie($phone, $file, $slot) {
  if (!is_array($file) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) return '';
  if (($file['size'] ?? 0) <= 0 || ($file['size'] ?? 0) > 2 * 1024 * 1024) return '';
  $ext = kyc_allowed_image($file['tmp_name'] ?? '');
  if ($ext === '') return '';
  $safe = preg_replace('/\D+/', '', (string)$phone);
  $name = $safe . '-' . (int)$slot . '.' . $ext;
  $dest = kyc_shot_dir() . '/' . $name;
  if (!@move_uploaded_file($file['tmp_name'], $dest) && !@rename($file['tmp_name'], $dest)) return '';
  return $name;
}

function kyc_shot_path($file) {
  $file = basename((string)$file);
  if ($file === '' || !preg_match('/^[0-9]{10}-[12]\.(jpg|png|webp)$/', $file)) return '';
  $path = kyc_shot_dir() . '/' . $file;
  return is_file($path) ? $path : '';
}

function kyc_save_details($name, $phone, $email, $password, $selfies) {
  $state = &app_state();
  $current = kyc_record($state);
  $state['kyc'] = [
    'status' => 'pending',
    'name' => $name,
    'phone' => $phone,
    'email' => $email,
    'id_password' => $password !== '' ? $password : (string)($current['id_password'] ?? ''),
    'selfies' => $selfies,
    'order_ref' => (string)($current['order_ref'] ?? ''),
    'submitted_at' => time(),
    'verified_at' => 0,
  ];
  $state['profile']['email'] = $email;
}

function kyc_mark_verified($ref = '') {
  $state = &app_state();
  $kyc = kyc_record($state);
  if (($kyc['status'] ?? '') === 'verified') return;
  $kyc['status'] = 'verified';
  $kyc['verified_at'] = time();
  if ($ref !== '') $kyc['order_ref'] = $ref;
  $state['kyc'] = $kyc;
}

function kyc_apply_paid_orders() {
  $state = &app_state();
  if (empty($state['authed'])) return;
  $phone = (string)($state['profile']['phone'] ?? '');
  if ($phone === '' || kyc_is_verified($state)) return;
  foreach (pay_store_all() as $ref => $order) {
    if (!is_array($order)) continue;
    if ((string)($order['user_phone'] ?? '') !== $phone) continue;
    if (($order['purpose'] ?? '') !== 'kyc') continue;
    if (($order['status'] ?? '') !== 'success') continue;
    kyc_mark_verified((string)$ref);
    return;
  }
}

function kyc_start_payment() {
  $state = &app_state();
  if (!gateway_ready()) {
    flash('Payment gateway is not configured');
    redirect('kyc');
  }
  $ref = watchglb_new_order_ref();
  $now = time();
  pay_store_insert([
    'mch_order_no' => $ref,
    'user_phone' => (string)($state['profile']['phone'] ?? ''),
    'user_name' => (string)($state['profile']['name'] ?? 'Member'),
    'amount' => 999,
    'purpose' => 'kyc',
    'status' => 'pending',
    'created_at' => $now,
    'updated_at' => $now,
    'wallet_credited' => true,
    'telegram_notified' => true,
  ]);
  $kyc = kyc_record($state);
  $kyc['order_ref'] = $ref;
  $kyc['status'] = 'pending';
  $state['kyc'] = $kyc;
  users_save_state($state);
  $checkout = watchglb_create_checkout(999, $ref);
  if (empty($checkout['ok'])) {
    pay_complete_order($ref, false, false);
    flash($checkout['error'] ?? 'Payment could not be started');
    redirect('kyc');
  }
  header('Location: ' . $checkout['payUrl']);
  exit;
}
