<?php

require_once __DIR__ . '/watchglb.php';

function pay_store_path() {
  $override = getenv('STOCK_ANGEL_PAY_STORE');
  if (is_string($override) && $override !== '') return $override;
  $private = dirname(__DIR__, 2) . '/stock-angel-private';
  if (!is_dir($private)) @mkdir($private, 0700, true);
  if (is_dir($private) && is_writable($private)) {
    return $private . '/pay_orders.json';
  }
  $dir = dirname(__DIR__) . '/data';
  if (!is_dir($dir)) @mkdir($dir, 0775, true);
  if (!is_dir($dir) || !is_writable($dir)) {
    $dir = rtrim(sys_get_temp_dir(), '/') . '/stock-angel-data';
    if (!is_dir($dir)) @mkdir($dir, 0700, true);
  }
  return $dir . '/pay_orders.json';
}

function pay_store_with_lock($callback) {
  if (function_exists('db_ready') && db_ready() && !db_json_override('STOCK_ANGEL_PAY_STORE')) {
    $data = pay_store_all();
    $beforeOrders = $data;
    $before = count($data);
    $result = $callback($data);
    if ($before > 0 && count($data) < $before) $data = pay_store_all();
    $stmt = db()->prepare('INSERT INTO pay_orders (mch_order_no, user_phone, purpose, status, created_at, payload_json) VALUES (?, ?, ?, ?, ?, ?) ON DUPLICATE KEY UPDATE user_phone = VALUES(user_phone), purpose = VALUES(purpose), status = VALUES(status), created_at = VALUES(created_at), payload_json = VALUES(payload_json)');
    $changed = [];
    foreach ($data as $ref => $order) {
      if (!is_array($order)) continue;
      $id = (string)($order['mch_order_no'] ?? $ref);
      if ($id === '') continue;
      $old = $beforeOrders[$id] ?? ($beforeOrders[$ref] ?? null);
      if (is_array($old) && json_encode($old) === json_encode($order)) continue;
      $stmt->execute([
        $id,
        (string)($order['user_phone'] ?? ''),
        (string)($order['purpose'] ?? 'deposit'),
        (string)($order['status'] ?? 'pending'),
        (int)($order['created_at'] ?? 0),
        json_encode($order),
      ]);
      $changed[$id] = $order;
    }
    if ($changed) db_keep_pay_json($changed);
    return $result;
  }
  $path = pay_store_path();
  $fp = fopen($path, 'c+');
  if (!$fp) return null;
  flock($fp, LOCK_EX);
  $raw = stream_get_contents($fp);
  $data = json_decode($raw ?: '[]', true);
  if (!is_array($data)) $data = [];
  $result = $callback($data);
  rewind($fp);
  ftruncate($fp, 0);
  fwrite($fp, json_encode($data, JSON_PRETTY_PRINT));
  fflush($fp);
  flock($fp, LOCK_UN);
  fclose($fp);
  return $result;
}

function pay_store_all() {
  if (function_exists('db_ready') && db_ready() && !db_json_override('STOCK_ANGEL_PAY_STORE')) {
    $rows = db()->query('SELECT mch_order_no, payload_json FROM pay_orders')->fetchAll();
    $data = [];
    foreach ($rows as $row) {
      $order = json_decode((string)($row['payload_json'] ?? ''), true);
      if (!is_array($order)) continue;
      $data[(string)$row['mch_order_no']] = $order;
    }
    if (!db_migration_done()) {
      $json = db_read_json_file('pay_orders.json', []);
      if (is_array($json)) {
        $insert = db()->prepare('INSERT IGNORE INTO pay_orders (mch_order_no, user_phone, purpose, status, created_at, payload_json) VALUES (?, ?, ?, ?, ?, ?)');
        foreach ($json as $ref => $order) {
          if (!is_array($order)) continue;
          $id = (string)($order['mch_order_no'] ?? $ref);
          if ($id === '' || isset($data[$id])) continue;
          $insert->execute([
            $id,
            (string)($order['user_phone'] ?? ''),
            (string)($order['purpose'] ?? 'deposit'),
            (string)($order['status'] ?? 'pending'),
            (int)($order['created_at'] ?? 0),
            json_encode($order),
          ]);
          $data[$id] = $order;
        }
      }
    }
    return $data;
  }
  $path = pay_store_path();
  if (!is_file($path)) return [];
  $data = json_decode((string)file_get_contents($path), true);
  return is_array($data) ? $data : [];
}

function pay_store_rows($sql, $params = []) {
  if (!(function_exists('db_ready') && db_ready() && !db_json_override('STOCK_ANGEL_PAY_STORE'))) {
    return null;
  }
  $stmt = db()->prepare($sql);
  $stmt->execute($params);
  $data = [];
  foreach ($stmt->fetchAll() as $row) {
    $order = json_decode((string)($row['payload_json'] ?? ''), true);
    if (!is_array($order)) continue;
    $data[(string)$row['mch_order_no']] = $order;
  }
  return $data;
}

function pay_store_user_orders($phone) {
  $phone = preg_replace('/\D+/', '', (string)$phone);
  $rows = pay_store_rows('SELECT mch_order_no, payload_json FROM pay_orders WHERE user_phone = ?', [$phone]);
  if (is_array($rows)) return $rows;
  $all = pay_store_all();
  $data = [];
  foreach ($all as $ref => $order) {
    if (!is_array($order) || (string)($order['user_phone'] ?? '') !== $phone) continue;
    $data[$ref] = $order;
  }
  return $data;
}

function pay_store_pending_orders() {
  $rows = pay_store_rows("SELECT mch_order_no, payload_json FROM pay_orders WHERE status = 'pending'");
  if (is_array($rows)) return $rows;
  $all = pay_store_all();
  $data = [];
  foreach ($all as $ref => $order) {
    if (!is_array($order) || ($order['status'] ?? '') !== 'pending') continue;
    $data[$ref] = $order;
  }
  return $data;
}

function pay_order_expired($order, $now = null) {
  $now = $now ?? time();
  return ($now - (int)($order['created_at'] ?? 0)) >= 300;
}

function pay_order_display_status($order) {
  $status = (string)($order['status'] ?? 'pending');
  if ($status === 'success') return 'Approved';
  if ($status === 'failed') return 'Rejected';
  if (pay_order_expired($order)) return 'Rejected';
  return 'Pending';
}

function pay_store_insert($order) {
  return pay_store_with_lock(function (&$data) use ($order) {
    $data[$order['mch_order_no']] = $order;
    return $order;
  });
}

function pay_store_get($ref) {
  if (function_exists('db_ready') && db_ready() && !db_json_override('STOCK_ANGEL_PAY_STORE')) {
    $stmt = db()->prepare('SELECT payload_json FROM pay_orders WHERE mch_order_no = ?');
    $stmt->execute([(string)$ref]);
    $row = $stmt->fetch();
    if ($row) {
      $order = json_decode((string)$row['payload_json'], true);
      return is_array($order) ? $order : null;
    }
    $all = pay_store_all();
    return $all[$ref] ?? null;
  }
  $all = pay_store_all();
  return $all[$ref] ?? null;
}

function pay_store_update($ref, $mutator) {
  return pay_store_with_lock(function (&$data) use ($ref, $mutator) {
    if (!isset($data[$ref]) || !is_array($data[$ref])) return null;
    $data[$ref] = $mutator($data[$ref]);
    return $data[$ref];
  });
}

function pay_complete_order($ref, $success, $adminOverride = false) {
  return pay_store_with_lock(function (&$data) use ($ref, $success, $adminOverride) {
    if (!isset($data[$ref]) || !is_array($data[$ref])) return ['ok' => false, 'reason' => 'missing'];
    $order = $data[$ref];
    if (($order['status'] ?? '') === 'success') {
      return ['ok' => true, 'reason' => 'already', 'order' => $order];
    }
    $late = pay_order_expired($order);
    if ($success && $late && !$adminOverride) {
      $order['status'] = 'failed';
      $order['updated_at'] = time();
      $order['late'] = true;
      $data[$ref] = $order;
      return ['ok' => true, 'reason' => 'late', 'order' => $order];
    }
    if ($success) {
      $order['status'] = 'success';
      $order['updated_at'] = time();
      $order['admin_override'] = $adminOverride ? true : !empty($order['admin_override']);
      $data[$ref] = $order;
      return ['ok' => true, 'reason' => 'credited', 'order' => $order];
    }
    $order['status'] = 'failed';
    $order['updated_at'] = time();
    $data[$ref] = $order;
    return ['ok' => true, 'reason' => 'failed', 'order' => $order];
  });
}

function refresh_gateway_deposits() {
  $state = &app_state();
  if (empty($state['authed'])) return;
  $phone = (string)($state['profile']['phone'] ?? '');
  foreach (pay_store_pending_orders() as $ref => $order) {
    if (!is_array($order)) continue;
    if (pay_order_expired($order)) pay_complete_order($ref, false, false);
  }
  $orders = pay_store_user_orders($phone);

  $byId = [];
  foreach ($state['deposits'] as $deposit) {
    $id = (string)($deposit['id'] ?? '');
    if (!empty($deposit['gateway']) || str_starts_with($id, 'bm_')) continue;
    $byId[$id] = $deposit;
  }
  foreach ($orders as $ref => $order) {
    if (!is_array($order) || (string)($order['user_phone'] ?? '') !== $phone) continue;
    $display = pay_order_display_status($order);
    $isKyc = (($order['purpose'] ?? '') === 'kyc');
    if ($isKyc && ($order['status'] ?? '') === 'success') kyc_mark_verified($ref);
    $row = [
      'amount' => (int)$order['amount'],
      'date' => !empty($order['created_at']) ? relative_time($order['created_at']) : 'Just now',
      'created_at' => (int)($order['created_at'] ?? time()),
      'id' => $ref,
      'status' => $display,
      'gateway' => true,
      'purpose' => $isKyc ? 'kyc' : 'deposit',
      'title' => $isKyc ? 'KYC payment' : 'UPI deposit',
    ];
    $byId[$ref] = $row;
    if (!$isKyc && ($order['status'] ?? '') === 'success' && empty($order['wallet_credited'])) {
      $already = false;
      foreach ($state['wallet'] as $item) {
        if (($item['ref'] ?? '') === $ref) $already = true;
      }
      if (!$already) {
        $state['balance'] += (int)$order['amount'];
        array_unshift($state['wallet'], [
          'type' => 'deposit',
          'title' => 'UPI deposit',
          'meta' => 'Deposit · Just now',
          'created_at' => time(),
          'amount' => (int)$order['amount'],
          'ref' => $ref,
        ]);
      }
      pay_store_update($ref, function ($current) {
        $current['wallet_credited'] = true;
        $current['updated_at'] = time();
        return $current;
      });
      referral_record_deposit($phone, (int)$order['amount'], $ref);
    }
    if (!$isKyc && ($order['status'] ?? '') === 'success') {
      pay_try_telegram_deposit($ref);
    }
    $seenKey = $ref . ':' . $display;
    $seen = is_array($state['notified_orders'] ?? null) ? $state['notified_orders'] : [];
    if (!in_array($seenKey, $seen, true) && in_array($display, ['Approved', 'Rejected'], true)) {
      if ($isKyc && $display === 'Approved') {
        notify_user($phone, 'KYC verified', 'Your KYC payment of ₹999.00 was approved.');
      } elseif ($isKyc && $display === 'Rejected') {
        notify_user($phone, 'KYC payment rejected', 'Your KYC payment of ₹999.00 was rejected.');
      } elseif ($display === 'Approved') {
        notify_user($phone, 'Deposit approved', 'Your deposit of ' . inr((int)$order['amount']) . ' was approved.');
      } else {
        notify_user($phone, 'Deposit rejected', 'Your deposit of ' . inr((int)$order['amount']) . ' was rejected.');
      }
      $seen[] = $seenKey;
      $state['notified_orders'] = $seen;
    }
  }

  $merged = array_values($byId);
  usort($merged, function ($a, $b) {
    return ((int)($b['created_at'] ?? 0)) <=> ((int)($a['created_at'] ?? 0));
  });
  $state['deposits'] = $merged;
}

function pay_try_telegram_deposit($ref) {
  $order = pay_store_get($ref);
  if (!is_array($order) || ($order['status'] ?? '') !== 'success' || !empty($order['telegram_notified'])) {
    return false;
  }
  if (!function_exists('telegram_notify_deposit')) {
    require_once __DIR__ . '/telegram.php';
  }
  $sent = telegram_notify_deposit(
    (string)($order['user_name'] ?? 'Member'),
    (string)($order['user_phone'] ?? ''),
    (int)($order['amount'] ?? 0),
    $ref
  );
  if (!$sent) return false;
  pay_store_update($ref, function ($current) {
    $current['telegram_notified'] = true;
    return $current;
  });
  return true;
}
