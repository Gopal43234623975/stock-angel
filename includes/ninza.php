<?php

function ninza_config() {
  $cfg = gateway_config();
  return [
    'api_key' => trim((string)($cfg['ninza_api_key'] ?? '')),
    'sender_id' => trim((string)($cfg['ninza_sender_id'] ?? '')),
  ];
}

function ninza_ready() {
  $cfg = ninza_config();
  return $cfg['api_key'] !== '' && $cfg['sender_id'] !== '';
}

function otp_store_path() {
  $override = getenv('STOCK_ANGEL_OTP_STORE');
  if (is_string($override) && $override !== '') return $override;
  $private = dirname(__DIR__, 2) . '/stock-angel-private';
  if (!is_dir($private)) @mkdir($private, 0700, true);
  if (is_dir($private) && is_writable($private)) {
    return $private . '/otp.json';
  }
  $dir = dirname(__DIR__) . '/data';
  if (!is_dir($dir)) @mkdir($dir, 0775, true);
  return $dir . '/otp.json';
}

function otp_with_lock($callback) {
  if (function_exists('db_ready') && db_ready() && !db_json_override('STOCK_ANGEL_OTP_STORE')) {
    $data = kv_get('otp', null);
    $json = db_read_json_file('otp.json', ['otps' => []]);
    if (!is_array($data) || (empty($data['otps']) && !empty($json['otps']))) $data = $json;
    if (!is_array($data)) $data = ['otps' => []];
    $data['otps'] = is_array($data['otps'] ?? null) ? $data['otps'] : [];
    $result = $callback($data);
    kv_set('otp', $data);
    $path = otp_store_path();
    @file_put_contents($path, json_encode($data, JSON_PRETTY_PRINT), LOCK_EX);
    return $result;
  }
  $path = otp_store_path();
  $fp = fopen($path, 'c+');
  if (!$fp) return null;
  flock($fp, LOCK_EX);
  $raw = stream_get_contents($fp);
  $data = json_decode($raw ?: '', true);
  if (!is_array($data)) $data = ['otps' => []];
  $data['otps'] = is_array($data['otps'] ?? null) ? $data['otps'] : [];
  $result = $callback($data);
  rewind($fp);
  ftruncate($fp, 0);
  fwrite($fp, json_encode($data, JSON_PRETTY_PRINT));
  fflush($fp);
  flock($fp, LOCK_UN);
  fclose($fp);
  return $result;
}

function ninza_send_otp($phone, $otp) {
  $cfg = ninza_config();
  if ($cfg['api_key'] === '' || $cfg['sender_id'] === '') {
    return ['ok' => false, 'error' => 'OTP service is not configured'];
  }
  $payload = [
    'sender_id' => (int)$cfg['sender_id'],
    'numbers' => $phone,
    'variables_values' => (string)$otp,
    'rout' => 'sms',
  ];
  $ch = curl_init('https://ninzasms.in.net/auth/send_sms.php');
  curl_setopt_array($ch, [
    CURLOPT_POST => true,
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_CONNECTTIMEOUT => 10,
    CURLOPT_TIMEOUT => 30,
    CURLOPT_HTTPHEADER => [
      'Authorization: Bearer ' . $cfg['api_key'],
      'Content-Type: application/json',
      'Accept: application/json',
    ],
    CURLOPT_POSTFIELDS => json_encode($payload),
  ]);
  $raw = curl_exec($ch);
  $http = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
  curl_close($ch);
  $json = json_decode((string)$raw, true);
  if (!is_array($json) || (int)($json['status'] ?? 0) !== 1) {
    $msg = trim((string)($json['msg'] ?? ''));
    $msg = preg_replace('/[^\P{C}\n]+/u', '', $msg);
    $msg = trim(preg_replace('/[✅❌⚠️]/u', '', (string)$msg));
    if ($msg === '') $msg = $http >= 400 ? 'OTP could not be sent' : 'OTP could not be sent';
    return ['ok' => false, 'error' => $msg];
  }
  return ['ok' => true, 'error' => ''];
}

function otp_issue($phone) {
  $phone = users_phone($phone);
  if (!users_valid_phone($phone)) {
    return ['ok' => false, 'error' => 'Enter a valid 10-digit mobile number'];
  }
  if (users_get($phone)) {
    return ['ok' => false, 'error' => 'This number is already registered. Please login'];
  }
  $now = time();
  $existing = otp_with_lock(function (&$data) use ($phone) {
    return $data['otps'][$phone] ?? null;
  });
  if (is_array($existing) && ($now - (int)($existing['sent_at'] ?? 0)) < 30) {
    return ['ok' => false, 'error' => 'Please wait before requesting another OTP'];
  }
  $otp = (string)random_int(100000, 999999);
  $sent = ninza_send_otp($phone, $otp);
  if (empty($sent['ok'])) return $sent;
  otp_with_lock(function (&$data) use ($phone, $otp, $now) {
    $data['otps'][$phone] = [
      'hash' => password_hash($otp, PASSWORD_DEFAULT),
      'expires' => $now + 600,
      'attempts' => 0,
      'sent_at' => $now,
    ];
    return true;
  });
  return ['ok' => true, 'error' => ''];
}

function otp_verify($phone, $otp) {
  $phone = users_phone($phone);
  $otp = preg_replace('/\D+/', '', (string)$otp);
  if (!users_valid_phone($phone) || !preg_match('/^\d{6}$/', $otp)) {
    return ['ok' => false, 'error' => 'Enter the 6-digit OTP'];
  }
  return otp_with_lock(function (&$data) use ($phone, $otp) {
    $row = $data['otps'][$phone] ?? null;
    if (!is_array($row)) return ['ok' => false, 'error' => 'Please send OTP first'];
    if ((int)($row['expires'] ?? 0) < time()) {
      unset($data['otps'][$phone]);
      return ['ok' => false, 'error' => 'OTP expired. Please send a new OTP'];
    }
    if ((int)($row['attempts'] ?? 0) >= 5) {
      unset($data['otps'][$phone]);
      return ['ok' => false, 'error' => 'Too many wrong OTP attempts. Please send a new OTP'];
    }
    if (!password_verify($otp, (string)($row['hash'] ?? ''))) {
      $data['otps'][$phone]['attempts'] = (int)($row['attempts'] ?? 0) + 1;
      return ['ok' => false, 'error' => 'Wrong OTP'];
    }
    unset($data['otps'][$phone]);
    return ['ok' => true, 'error' => ''];
  }) ?: ['ok' => false, 'error' => 'OTP could not be checked'];
}
