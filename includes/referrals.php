<?php

function referral_store_path() {
  $override = getenv('STOCK_ANGEL_REFERRAL_STORE');
  if (is_string($override) && $override !== '') return $override;
  $private = dirname(__DIR__, 2) . '/stock-angel-private';
  if (!is_dir($private)) @mkdir($private, 0700, true);
  if (is_dir($private) && is_writable($private)) {
    return $private . '/referrals.json';
  }
  $dir = dirname(__DIR__) . '/data';
  if (!is_dir($dir)) @mkdir($dir, 0775, true);
  if (!is_dir($dir) || !is_writable($dir)) {
    $dir = rtrim(sys_get_temp_dir(), '/') . '/stock-angel-data';
    if (!is_dir($dir)) @mkdir($dir, 0700, true);
  }
  return $dir . '/referrals.json';
}

function referral_empty_store() {
  return ['users' => [], 'codes' => [], 'commissions' => []];
}

function referral_with_lock($callback) {
  if (db_ready() && !db_json_override('STOCK_ANGEL_REFERRAL_STORE')) {
    $data = referral_read();
    $before = count($data['users'] ?? []);
    $result = $callback($data);
    if ($before > 0 && count($data['users'] ?? []) < $before) $data = referral_read();
    kv_set('referrals', $data);
    db_keep_named_json('referrals.json', $data, function ($store) {
      return is_array($store['users'] ?? null) ? count($store['users']) : 0;
    });
    return $result;
  }
  $path = referral_store_path();
  $fp = fopen($path, 'c+');
  if (!$fp) return null;
  flock($fp, LOCK_EX);
  $raw = stream_get_contents($fp);
  $data = json_decode($raw ?: '', true);
  if (!is_array($data)) $data = referral_empty_store();
  $data['users'] = is_array($data['users'] ?? null) ? $data['users'] : [];
  $data['codes'] = is_array($data['codes'] ?? null) ? $data['codes'] : [];
  $data['commissions'] = is_array($data['commissions'] ?? null) ? $data['commissions'] : [];
  $result = $callback($data);
  rewind($fp);
  ftruncate($fp, 0);
  fwrite($fp, json_encode($data, JSON_PRETTY_PRINT));
  fflush($fp);
  flock($fp, LOCK_UN);
  fclose($fp);
  return $result;
}

function referral_read() {
  if (db_ready() && !db_json_override('STOCK_ANGEL_REFERRAL_STORE')) {
    $data = kv_get('referrals', null);
    $json = db_migration_done() ? referral_empty_store() : db_read_json_file('referrals.json', referral_empty_store());
    if (!is_array($data) || (empty($data['users']) && !empty($json['users']))) $data = $json;
    if (!is_array($data)) $data = referral_empty_store();
    $data['users'] = is_array($data['users'] ?? null) ? $data['users'] : [];
    $data['codes'] = is_array($data['codes'] ?? null) ? $data['codes'] : [];
    $data['commissions'] = is_array($data['commissions'] ?? null) ? $data['commissions'] : [];
    if (is_array($json['users'] ?? null)) {
      foreach ($json['users'] as $phone => $row) {
        if (!isset($data['users'][$phone])) $data['users'][$phone] = $row;
      }
    }
    if (is_array($json['codes'] ?? null)) {
      foreach ($json['codes'] as $code => $phone) {
        if (!isset($data['codes'][$code])) $data['codes'][$code] = $phone;
      }
    }
    return $data;
  }
  $path = referral_store_path();
  if (!is_file($path)) return referral_empty_store();
  $data = json_decode((string)file_get_contents($path), true);
  if (!is_array($data)) return referral_empty_store();
  $data['users'] = is_array($data['users'] ?? null) ? $data['users'] : [];
  $data['codes'] = is_array($data['codes'] ?? null) ? $data['codes'] : [];
  $data['commissions'] = is_array($data['commissions'] ?? null) ? $data['commissions'] : [];
  return $data;
}

function referral_normalize_code($code) {
  $code = strtoupper(trim((string)$code));
  return preg_match('/^[A-Z0-9]{6,16}$/', $code) ? $code : '';
}

function referral_new_code($codes) {
  for ($i = 0; $i < 20; $i++) {
    $code = (string)random_int(10000000, 99999999);
    if (empty($codes[$code])) return $code;
  }
  return (string)random_int(10000000, 99999999);
}

function referral_link($code) {
  $code = referral_normalize_code($code);
  return $code === '' ? '' : 'https://stockangel.in/register?ref=' . rawurlencode($code);
}

function referral_ensure_user($phone, $name = '') {
  $phone = trim((string)$phone);
  if ($phone === '') return null;
  return referral_with_lock(function (&$data) use ($phone, $name) {
    if (!isset($data['users'][$phone]) || !is_array($data['users'][$phone])) {
      $code = referral_new_code($data['codes']);
      $data['users'][$phone] = [
        'phone' => $phone,
        'name' => $name !== '' ? $name : 'Member',
        'invite_code' => $code,
        'referred_by' => '',
        'created_at' => time(),
      ];
      $data['codes'][$code] = $phone;
    } else {
      if ($name !== '') $data['users'][$phone]['name'] = $name;
      $code = (string)($data['users'][$phone]['invite_code'] ?? '');
      $owner = (string)($data['codes'][$code] ?? '');
      if ($code === '' || ($owner !== '' && $owner !== $phone)) {
        $code = referral_new_code($data['codes']);
        $data['users'][$phone]['invite_code'] = $code;
      }
      $data['codes'][$code] = $phone;
    }
    return $data['users'][$phone];
  });
}

function referral_capture_request() {
  $code = referral_normalize_code(getv('ref'));
  if ($code === '') return;
  $_SESSION['pending_ref'] = $code;
}

function referral_bind_user($phone, $name = '', $code = '') {
  $phone = trim((string)$phone);
  if ($phone === '') return null;
  $user = referral_ensure_user($phone, $name);
  $code = referral_normalize_code($code !== '' ? $code : (string)($_SESSION['pending_ref'] ?? ''));
  if ($code === '' || !$user) return $user;
  return referral_with_lock(function (&$data) use ($phone, $code) {
    if (!isset($data['users'][$phone])) return null;
    if (!empty($data['users'][$phone]['referred_by'])) return $data['users'][$phone];
    $inviter = (string)($data['codes'][$code] ?? '');
    if ($inviter === '' || $inviter === $phone) return $data['users'][$phone];
    $data['users'][$phone]['referred_by'] = $inviter;
    return $data['users'][$phone];
  });
}

function referral_record_deposit($phone, $amount, $depositRef) {
  $phone = trim((string)$phone);
  $amount = (float)$amount;
  $depositRef = trim((string)$depositRef);
  if ($phone === '' || $amount <= 0 || $depositRef === '') return false;
  return (bool)referral_with_lock(function (&$data) use ($phone, $amount, $depositRef) {
    foreach ($data['commissions'] as $row) {
      if (($row['deposit_ref'] ?? '') === $depositRef) return false;
    }
    $member = $data['users'][$phone] ?? null;
    $inviter = is_array($member) ? (string)($member['referred_by'] ?? '') : '';
    if ($inviter === '' || $inviter === $phone || !isset($data['users'][$inviter])) return false;
    $commission = round($amount * 0.10, 2);
    if ($commission <= 0) return false;
    $data['commissions'][] = [
      'deposit_ref' => $depositRef,
      'inviter' => $inviter,
      'member' => $phone,
      'amount' => $commission,
      'credited' => false,
      'created_at' => time(),
    ];
    return true;
  });
}

function referral_apply_pending() {
  $state = &app_state();
  if (empty($state['authed'])) return;
  $phone = (string)($state['profile']['phone'] ?? '');
  if ($phone === '') return;
  referral_ensure_user($phone, (string)($state['profile']['name'] ?? ''));
  referral_with_lock(function (&$data) use (&$state, $phone) {
    foreach ($data['commissions'] as &$row) {
      if (($row['inviter'] ?? '') !== $phone || !empty($row['credited'])) continue;
      $amount = (float)($row['amount'] ?? 0);
      $ref = 'rc_' . ($row['deposit_ref'] ?? '');
      $already = false;
      foreach ($state['wallet'] as $item) {
        if (($item['ref'] ?? '') === $ref) $already = true;
      }
      if (!$already && $amount > 0) {
        $state['balance'] += $amount;
        array_unshift($state['wallet'], [
          'type' => 'deposit',
          'title' => 'Referral commission',
          'meta' => 'Deposit · Just now',
          'created_at' => time(),
          'amount' => $amount,
          'ref' => $ref,
        ]);
      }
      $row['credited'] = true;
    }
    unset($row);
    return true;
  });
}

function referral_page_data($phone) {
  $user = referral_ensure_user($phone);
  $data = referral_read();
  $code = (string)($user['invite_code'] ?? '');
  $members = [];
  foreach ($data['users'] as $member) {
    if (!is_array($member) || (string)($member['referred_by'] ?? '') !== $phone) continue;
    $memberPhone = (string)($member['phone'] ?? '');
    $commission = 0;
    foreach ($data['commissions'] as $row) {
      if (($row['inviter'] ?? '') === $phone && ($row['member'] ?? '') === $memberPhone) {
        $commission += (float)($row['amount'] ?? 0);
      }
    }
    $members[] = [
      'name' => (string)($member['name'] ?? 'Member'),
      'commission' => $commission,
    ];
  }
  return [
    'code' => $code,
    'link' => referral_link($code),
    'members' => $members,
  ];
}
