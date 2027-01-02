<?php

function admin_settings_path() {
  $private = dirname(__DIR__, 2) . '/stock-angel-private';
  if (!is_dir($private)) @mkdir($private, 0700, true);
  if (is_dir($private) && is_writable($private)) {
    return $private . '/admin_settings.json';
  }
  $dir = dirname(__DIR__) . '/data';
  if (!is_dir($dir)) @mkdir($dir, 0775, true);
  return $dir . '/admin_settings.json';
}

function admin_settings_read() {
  if (function_exists('db_ready') && db_ready()) {
    $data = kv_get('admin_settings', []);
    $json = db_read_json_file('admin_settings.json', []);
    if ((!is_array($data) || !$data) && is_array($json) && $json) $data = $json;
    return is_array($data) ? $data : [];
  }
  $path = admin_settings_path();
  if (!is_file($path)) return [];
  $data = json_decode((string)file_get_contents($path), true);
  return is_array($data) ? $data : [];
}

function admin_settings_write($data) {
  if (function_exists('db_ready') && db_ready()) {
    kv_set('admin_settings', $data);
    db_keep_named_json('admin_settings.json', $data, function ($store) {
      return is_array($store) ? count($store) : 0;
    });
    return;
  }
  $path = admin_settings_path();
  file_put_contents($path, json_encode($data, JSON_PRETTY_PRINT), LOCK_EX);
}

function admin_phones() {
  $cfg = gateway_config();
  $phones = $cfg['admin_phones'] ?? [];
  if (!is_array($phones)) $phones = preg_split('/\s*,\s*/', (string)$phones) ?: [];
  $out = [];
  foreach ($phones as $phone) {
    $phone = users_phone($phone);
    if ($phone !== '') $out[] = $phone;
  }
  return array_values(array_unique($out));
}

function admin_login_ready() {
  $cfg = gateway_config();
  return trim((string)($cfg['admin_email'] ?? '')) !== '' && (string)($cfg['admin_password'] ?? '') !== '';
}

function admin_credentials_ok($email, $password) {
  $cfg = gateway_config();
  $wantEmail = strtolower(trim((string)($cfg['admin_email'] ?? '')));
  $wantPass = (string)($cfg['admin_password'] ?? '');
  $email = strtolower(trim((string)$email));
  if ($wantEmail === '' || $wantPass === '' || $email === '' || (string)$password === '') return false;
  return hash_equals($wantEmail, $email) && hash_equals($wantPass, (string)$password);
}

function is_admin($state = null) {
  return !empty($_SESSION['admin_ok']);
}

function admin_require() {
  if (!is_admin()) {
    flash('Admin login required');
    redirect_admin();
  }
}

function admin_day_range($offset = 0) {
  $tz = new DateTimeZone('Asia/Kolkata');
  $start = new DateTime('today', $tz);
  if ($offset !== 0) $start->modify(($offset > 0 ? '+' : '') . $offset . ' day');
  $end = clone $start;
  $end->modify('+1 day');
  return [$start->getTimestamp(), $end->getTimestamp()];
}

function admin_all_users() {
  return users_read()['users'];
}

function admin_user_app($user) {
  $phone = users_phone($user['phone'] ?? '');
  $name = trim((string)($user['name'] ?? 'Member'));
  $app = is_array($user['app'] ?? null) ? $user['app'] : member_state($name, $phone);
  $fresh = member_state($name, $phone);
  foreach ($fresh as $key => $value) {
    if (!array_key_exists($key, $app)) $app[$key] = $value;
  }
  $app['profile']['name'] = $name !== '' ? $name : (string)($app['profile']['name'] ?? 'Member');
  $app['profile']['phone'] = $phone;
  return $app;
}

function admin_update_user_app($phone, $mutator) {
  $phone = users_phone($phone);
  $ok = users_with_lock(function (&$data) use ($phone, $mutator) {
    if (!isset($data['users'][$phone]) || !is_array($data['users'][$phone])) return false;
    $user = $data['users'][$phone];
    $app = admin_user_app($user);
    $data['users'][$phone]['app'] = $mutator($app);
    return true;
  });
  $state = &app_state();
  if ($ok && users_phone($state['profile']['phone'] ?? '') === $phone) {
    $user = users_get($phone);
    if ($user) $_SESSION['sa'] = users_login_state($user);
  }
  return (bool)$ok;
}

function admin_password_text($user) {
  $plain = (string)($user['password_plain'] ?? '');
  return $plain !== '' ? $plain : 'Login once to save password';
}

function admin_mask_secret($value) {
  $value = trim((string)$value);
  if ($value === '') return 'Not set';
  $tail = substr($value, -4);
  return 'Saved · ****' . $tail;
}

function admin_collect_deposits() {
  $rows = [];
  foreach (admin_all_users() as $user) {
    if (!is_array($user)) continue;
    $app = admin_user_app($user);
    $phone = (string)($user['phone'] ?? '');
    $name = (string)($user['name'] ?? 'Member');
    foreach (($app['deposits'] ?? []) as $deposit) {
      if (!is_array($deposit)) continue;
      $id = (string)($deposit['id'] ?? '');
      if ($id === '') continue;
      $rows[$id] = [
        'id' => $id,
        'phone' => $phone,
        'name' => $name,
        'amount' => (float)($deposit['amount'] ?? 0),
        'status' => (string)($deposit['status'] ?? 'Pending'),
        'created_at' => (int)($deposit['created_at'] ?? 0),
        'gateway' => !empty($deposit['gateway']),
      ];
    }
  }
  foreach (pay_store_all() as $ref => $order) {
    if (!is_array($order) || ($order['purpose'] ?? '') === 'kyc') continue;
    $status = pay_order_display_status($order);
    $phone = (string)($order['user_phone'] ?? '');
    $user = users_get($phone);
    $rows[$ref] = [
      'id' => $ref,
      'phone' => $phone,
      'name' => (string)($order['user_name'] ?? ($user['name'] ?? 'Member')),
      'amount' => (float)($order['amount'] ?? 0),
      'status' => $status,
      'created_at' => (int)($order['created_at'] ?? 0),
      'gateway' => true,
    ];
  }
  $list = array_values($rows);
  usort($list, function ($a, $b) {
    return ((int)$b['created_at']) <=> ((int)$a['created_at']);
  });
  return $list;
}

function admin_collect_withdrawals() {
  $rows = [];
  foreach (admin_all_users() as $user) {
    if (!is_array($user)) continue;
    $app = admin_user_app($user);
    foreach (($app['withdrawals'] ?? []) as $row) {
      if (!is_array($row)) continue;
      $rows[] = [
        'id' => (string)($row['id'] ?? ''),
        'phone' => (string)($user['phone'] ?? ''),
        'name' => (string)($user['name'] ?? 'Member'),
        'title' => (string)($row['title'] ?? 'Withdrawal'),
        'method' => (string)($row['method'] ?? ''),
        'amount' => (float)($row['amount'] ?? 0),
        'status' => (string)($row['status'] ?? 'Pending'),
        'created_at' => (int)($row['created_at'] ?? 0),
      ];
    }
  }
  usort($rows, function ($a, $b) {
    return ((int)$b['created_at']) <=> ((int)$a['created_at']);
  });
  return $rows;
}

function admin_collect_running_trades() {
  $rows = [];
  foreach (admin_all_users() as $user) {
    if (!is_array($user)) continue;
    $app = admin_user_app($user);
    foreach (($app['running'] ?? []) as $trade) {
      if (!is_array($trade)) continue;
      $rows[] = [
        'phone' => (string)($user['phone'] ?? ''),
        'name' => (string)($user['name'] ?? 'Member'),
        'id' => (string)($trade['id'] ?? ''),
        'symbol' => (string)($trade['symbol'] ?? ''),
        'amount' => (float)($trade['amount'] ?? 0),
        'ends_at' => (int)($trade['ends_at'] ?? 0),
        'ready' => !empty($trade['ready']) || ((int)($trade['ends_at'] ?? 0) > 0 && (int)$trade['ends_at'] <= time()),
      ];
    }
  }
  return $rows;
}

function admin_stats() {
  [$todayStart, $todayEnd] = admin_day_range(0);
  [$yestStart, $yestEnd] = admin_day_range(-1);
  $users = admin_all_users();
  $totalUsers = 0;
  $todayUsers = 0;
  $yesterdayUsers = 0;
  foreach ($users as $user) {
    if (!is_array($user)) continue;
    $totalUsers++;
    $created = (int)($user['created_at'] ?? 0);
    if ($created >= $todayStart && $created < $todayEnd) $todayUsers++;
    if ($created >= $yestStart && $created < $yestEnd) $yesterdayUsers++;
  }
  $todayDeposit = 0;
  $totalDeposit = 0;
  $pendingDeposits = 0;
  foreach (admin_collect_deposits() as $deposit) {
    if (($deposit['status'] ?? '') === 'Pending') $pendingDeposits++;
    if (($deposit['status'] ?? '') !== 'Approved') continue;
    $amount = (float)$deposit['amount'];
    $totalDeposit += $amount;
    $created = (int)$deposit['created_at'];
    if ($created >= $todayStart && $created < $todayEnd) $todayDeposit += $amount;
  }
  $pendingWithdrawals = 0;
  $pendingWithdrawAmount = 0;
  foreach (admin_collect_withdrawals() as $row) {
    if (($row['status'] ?? '') !== 'Pending') continue;
    $pendingWithdrawals++;
    $pendingWithdrawAmount += (float)$row['amount'];
  }
  return [
    'total_users' => $totalUsers,
    'today_users' => $todayUsers,
    'yesterday_users' => $yesterdayUsers,
    'today_deposit' => $todayDeposit,
    'total_deposit' => $totalDeposit,
    'pending_deposits' => $pendingDeposits,
    'pending_withdrawals' => $pendingWithdrawals,
    'pending_withdraw_amount' => $pendingWithdrawAmount,
    'running_trades' => count(admin_collect_running_trades()),
  ];
}

function admin_add_wallet_amount($phone, $amount, $title) {
  $amount = (float)$amount;
  if ($amount <= 0) return false;
  return admin_update_user_app($phone, function ($app) use ($amount, $title) {
    $app['balance'] = (float)($app['balance'] ?? 0) + $amount;
    array_unshift($app['wallet'], [
      'type' => 'deposit',
      'title' => $title,
      'meta' => 'Deposit · Just now',
      'created_at' => time(),
      'amount' => $amount,
    ]);
    return $app;
  });
}

function admin_bypass_trade($phone, $tradeId) {
  $found = false;
  $ok = admin_update_user_app($phone, function ($app) use ($tradeId, &$found) {
    foreach ($app['running'] as &$trade) {
      if ((string)($trade['id'] ?? '') !== (string)$tradeId) continue;
      $trade['ends_at'] = time();
      $trade['ready'] = true;
      $trade['left'] = 'Ready to claim';
      $trade['progress'] = 0;
      $found = true;
      return $app;
    }
    unset($trade);
    return $app;
  });
  return $ok && $found;
}

function admin_review_withdrawal($phone, $id, $approve) {
  $found = false;
  $ok = admin_update_user_app($phone, function ($app) use ($id, $approve, &$found) {
    foreach ($app['withdrawals'] as &$row) {
      if ((string)($row['id'] ?? '') !== (string)$id || ($row['status'] ?? '') !== 'Pending') continue;
      $row['status'] = $approve ? 'Successful' : 'Rejected';
      if (!$approve) $app['balance'] = (float)($app['balance'] ?? 0) + (float)($row['amount'] ?? 0);
      notify_user($phone, $approve ? 'Withdrawal successful' : 'Withdrawal rejected', $approve ? (inr($row['amount'] ?? 0) . ' was sent to your payout method.') : (inr($row['amount'] ?? 0) . ' withdrawal was rejected and returned to wallet.'));
      $found = true;
      return $app;
    }
    unset($row);
    return $app;
  });
  return $ok && $found;
}

function admin_apply_paid_deposit($phone, $ref) {
  $order = pay_store_get($ref);
  if (!is_array($order) || ($order['status'] ?? '') !== 'success') return false;
  $phone = users_phone($phone !== '' ? $phone : ($order['user_phone'] ?? ''));
  $amount = (float)($order['amount'] ?? 0);
  $ok = admin_update_user_app($phone, function ($app) use ($order, $ref, $amount) {
    $found = false;
    foreach ($app['deposits'] as &$deposit) {
      if ((string)($deposit['id'] ?? '') !== (string)$ref) continue;
      $deposit['status'] = 'Approved';
      $deposit['gateway'] = true;
      $found = true;
      break;
    }
    unset($deposit);
    if (!$found) {
      array_unshift($app['deposits'], [
        'amount' => $amount,
        'date' => 'Just now',
        'created_at' => (int)($order['created_at'] ?? time()),
        'id' => $ref,
        'status' => 'Approved',
        'gateway' => true,
      ]);
    }
    $already = false;
    foreach ($app['wallet'] as $item) {
      if (($item['ref'] ?? '') === $ref) $already = true;
    }
    if (!$already && empty($order['wallet_credited'])) {
      $app['balance'] = (float)($app['balance'] ?? 0) + $amount;
      array_unshift($app['wallet'], [
        'type' => 'deposit',
        'title' => 'UPI deposit',
        'meta' => 'Deposit · Just now',
        'created_at' => time(),
        'amount' => $amount,
        'ref' => $ref,
      ]);
    }
    return $app;
  });
  if ($ok) {
    pay_store_update($ref, function ($current) {
      $current['wallet_credited'] = true;
      $current['updated_at'] = time();
      return $current;
    });
    referral_record_deposit($phone, (int)$amount, $ref);
  }
  return (bool)$ok;
}

function admin_mark_deposit_status($phone, $id, $status) {
  return admin_update_user_app($phone, function ($app) use ($id, $status) {
    foreach ($app['deposits'] as &$deposit) {
      if ((string)($deposit['id'] ?? '') !== (string)$id) continue;
      $deposit['status'] = $status;
      return $app;
    }
    unset($deposit);
    return $app;
  });
}

function admin_review_manual_deposit($phone, $id, $approve) {
  $credited = false;
  $found = false;
  $amount = 0;
  $ok = admin_update_user_app($phone, function ($app) use ($id, $approve, &$credited, &$found, &$amount) {
    foreach ($app['deposits'] as &$deposit) {
      if ((string)($deposit['id'] ?? '') !== (string)$id || ($deposit['status'] ?? '') !== 'Pending') continue;
      $deposit['status'] = $approve ? 'Approved' : 'Rejected';
      $amount = (float)($deposit['amount'] ?? 0);
      $found = true;
      if ($approve) {
        $app['balance'] = (float)($app['balance'] ?? 0) + $amount;
        array_unshift($app['wallet'], [
          'type' => 'deposit',
          'title' => 'UPI deposit',
          'meta' => 'Deposit · Just now',
          'created_at' => time(),
          'amount' => $amount,
        ]);
        $credited = true;
      }
      return $app;
    }
    unset($deposit);
    return $app;
  });
  if ($ok && $credited) {
    $user = users_get($phone);
    telegram_notify_deposit((string)($user['name'] ?? 'Member'), $phone, $amount, $id);
  }
  return $ok && $found;
}

function admin_save_bot_token($kind, $token) {
  $token = trim((string)$token);
  if ($token === '') return false;
  $settings = admin_settings_read();
  if ($kind === 'support') {
    $settings['telegram_bot_token'] = $token;
    $settings['telegram_admin_chat_id'] = '';
    ticket_with_lock(function (&$data) {
      $data['webhook_url'] = '';
      $data['admin_chat_id'] = '';
      $data['last_update_id'] = 0;
      return true;
    });
  } elseif ($kind === 'deposit') {
    $settings['telegram_deposit_bot_token'] = $token;
    $settings['telegram_deposit_chat_id'] = '';
    $store = deposit_bot_read();
    $store['webhook_url'] = '';
    $store['chat_id'] = '';
    $store['last_update_id'] = 0;
    deposit_bot_write($store);
  } else {
    return false;
  }
  admin_settings_write($settings);
  gateway_config_reset();
  return true;
}

function admin_collect_kyc() {
  $rows = [];
  foreach (admin_all_users() as $user) {
    if (!is_array($user)) continue;
    $app = admin_user_app($user);
    $kyc = kyc_record($app);
    $status = kyc_status($app);
    if ($status === 'none' && empty($kyc['submitted_at'])) continue;
    $phone = (string)($user['phone'] ?? '');
    $payStatus = '';
    $orderRef = (string)($kyc['order_ref'] ?? '');
    if ($orderRef !== '') {
      $order = pay_store_get($orderRef);
      if (is_array($order)) $payStatus = pay_order_display_status($order);
    }
    $rows[] = [
      'phone' => $phone,
      'name' => (string)(($kyc['name'] ?? '') !== '' ? $kyc['name'] : ($user['name'] ?? 'Member')),
      'email' => (string)($kyc['email'] ?? ''),
      'status' => $status,
      'pay_status' => $payStatus,
      'order_ref' => $orderRef,
      'selfies' => is_array($kyc['selfies'] ?? null) ? $kyc['selfies'] : [],
      'submitted_at' => (int)($kyc['submitted_at'] ?? 0),
    ];
  }
  usort($rows, function ($a, $b) {
    return ((int)$b['submitted_at']) <=> ((int)$a['submitted_at']);
  });
  return $rows;
}

function admin_review_kyc($phone, $approve) {
  $phone = users_phone($phone);
  if ($phone === '' || !users_get($phone)) return false;
  $ok = admin_update_user_app($phone, function ($app) use ($approve) {
    $kyc = kyc_record($app);
    if ($approve) {
      $kyc['status'] = 'verified';
      $kyc['verified_at'] = time();
    } else {
      $kyc['status'] = 'none';
      $kyc['verified_at'] = 0;
    }
    $app['kyc'] = $kyc;
    return $app;
  });
  if ($ok) {
    notify_user($phone, $approve ? 'KYC verified' : 'KYC rejected', $approve ? 'Your KYC is approved. You can withdraw now.' : 'Your KYC was rejected. Please submit again.');
  }
  return $ok;
}
