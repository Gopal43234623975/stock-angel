<?php

function users_store_path() {
  $override = getenv('STOCK_ANGEL_USER_STORE');
  if (is_string($override) && $override !== '') return $override;
  $private = dirname(__DIR__, 2) . '/stock-angel-private';
  if (!is_dir($private)) @mkdir($private, 0700, true);
  if (is_dir($private) && is_writable($private)) {
    return $private . '/users.json';
  }
  $dir = dirname(__DIR__) . '/data';
  if (!is_dir($dir)) @mkdir($dir, 0775, true);
  if (!is_dir($dir) || !is_writable($dir)) {
    $dir = rtrim(sys_get_temp_dir(), '/') . '/stock-angel-data';
    if (!is_dir($dir)) @mkdir($dir, 0700, true);
  }
  return $dir . '/users.json';
}

function users_row_to_record($row) {
  $app = json_decode((string)($row['app_json'] ?? ''), true);
  return [
    'name' => (string)($row['name'] ?? 'Member'),
    'phone' => (string)($row['phone'] ?? ''),
    'email' => (string)($row['email'] ?? ''),
    'password_hash' => (string)($row['password_hash'] ?? ''),
    'password_plain' => (string)($row['password_plain'] ?? ''),
    'created_at' => (int)($row['created_at'] ?? 0),
    'app' => is_array($app) ? $app : [],
  ];
}

function users_db_upsert($phone, $user) {
  $stmt = db()->prepare('INSERT INTO users (phone, name, email, password_hash, password_plain, created_at, app_json) VALUES (?, ?, ?, ?, ?, ?, ?) ON DUPLICATE KEY UPDATE name = VALUES(name), email = VALUES(email), password_hash = VALUES(password_hash), password_plain = VALUES(password_plain), app_json = VALUES(app_json)');
  return $stmt->execute([
    $phone,
    (string)($user['name'] ?? 'Member'),
    (string)($user['email'] ?? ''),
    (string)($user['password_hash'] ?? ''),
    (string)($user['password_plain'] ?? ''),
    (int)($user['created_at'] ?? time()),
    json_encode(is_array($user['app'] ?? null) ? $user['app'] : []),
  ]);
}

function users_with_lock($callback) {
  if (function_exists('db_ready') && db_ready() && !db_json_override('STOCK_ANGEL_USER_STORE')) {
    $data = users_read();
    $beforeUsers = $data['users'];
    $before = count($data['users']);
    $result = $callback($data);
    $data['users'] = is_array($data['users'] ?? null) ? $data['users'] : [];
    if ($before > 0 && count($data['users']) < $before) {
      $data = users_read();
    }
    $changed = [];
    foreach ($data['users'] as $phone => $user) {
      if (!is_array($user)) continue;
      $old = $beforeUsers[$phone] ?? null;
      if (is_array($old) && json_encode($old) === json_encode($user)) continue;
      users_db_upsert((string)$phone, $user);
      $changed[$phone] = $user;
    }
    if ($changed) db_keep_users_json($changed);
    return $result;
  }
  $path = users_store_path();
  $fp = fopen($path, 'c+');
  if (!$fp) return null;
  flock($fp, LOCK_EX);
  $raw = stream_get_contents($fp);
  $data = json_decode($raw ?: '', true);
  if (!is_array($data)) $data = ['users' => []];
  $data['users'] = is_array($data['users'] ?? null) ? $data['users'] : [];
  $before = count($data['users']);
  $result = $callback($data);
  $data['users'] = is_array($data['users'] ?? null) ? $data['users'] : [];
  if ($before > 0 && count($data['users']) < $before) {
    $raw = json_decode($raw ?: '', true);
    $data = is_array($raw) ? $raw : ['users' => []];
    $data['users'] = is_array($data['users'] ?? null) ? $data['users'] : [];
  }
  rewind($fp);
  ftruncate($fp, 0);
  fwrite($fp, json_encode($data, JSON_PRETTY_PRINT));
  fflush($fp);
  flock($fp, LOCK_UN);
  fclose($fp);
  return $result;
}

function users_read() {
  if (function_exists('db_ready') && db_ready() && !db_json_override('STOCK_ANGEL_USER_STORE')) {
    $rows = db()->query('SELECT phone, name, email, password_hash, password_plain, created_at, app_json FROM users')->fetchAll();
    $users = [];
    foreach ($rows as $row) {
      $phone = (string)($row['phone'] ?? '');
      if ($phone === '') continue;
      $users[$phone] = users_row_to_record($row);
    }
    if (!db_migration_done()) {
      foreach (db_json_users() as $phone => $user) {
        if (isset($users[$phone]) || !is_array($user)) continue;
        users_db_upsert($phone, $user);
        $users[$phone] = $user;
      }
    }
    return ['users' => $users];
  }
  $path = users_store_path();
  if (!is_file($path)) return ['users' => []];
  $data = json_decode((string)file_get_contents($path), true);
  if (!is_array($data)) return ['users' => []];
  $data['users'] = is_array($data['users'] ?? null) ? $data['users'] : [];
  return $data;
}

function users_phone($value) {
  $phone = preg_replace('/\D+/', '', (string)$value);
  if (strlen($phone) === 12 && str_starts_with($phone, '91')) $phone = substr($phone, 2);
  return $phone;
}

function users_valid_phone($phone) {
  return (bool)preg_match('/^[6-9]\d{9}$/', (string)$phone);
}

function users_get($phone) {
  $phone = users_phone($phone);
  if ($phone === '') return null;
  if (function_exists('db_ready') && db_ready() && !db_json_override('STOCK_ANGEL_USER_STORE')) {
    $stmt = db()->prepare('SELECT phone, name, email, password_hash, password_plain, created_at, app_json FROM users WHERE phone = ?');
    $stmt->execute([$phone]);
    $row = $stmt->fetch();
    if ($row) return users_row_to_record($row);
    $jsonUser = db_json_users()[$phone] ?? null;
    if (is_array($jsonUser)) {
      users_db_upsert($phone, $jsonUser);
      return $jsonUser;
    }
    return null;
  }
  $user = users_read()['users'][$phone] ?? null;
  return is_array($user) ? $user : null;
}

function member_state($name, $phone) {
  $state = default_state();
  $state['authed'] = true;
  $state['otp_sent'] = false;
  $state['copied'] = false;
  $state['balance'] = 0;
  $state['invested'] = 0;
  $state['returns'] = 0;
  $state['stocks_held'] = 0;
  $state['profile'] = ['name' => $name, 'phone' => $phone, 'email' => ''];
  $state['payout'] = ['holder' => '', 'bank' => '', 'account' => '', 'confirm' => '', 'ifsc' => '', 'upi' => ''];
  $state['last_trade'] = null;
  $state['running'] = [];
  $state['completed'] = [];
  $state['wallet'] = [];
  $state['deposits'] = [];
  $state['withdrawals'] = [];
  $state['tickets'] = [];
  $state['kyc'] = kyc_blank();
  return $state;
}

function users_create($name, $phone, $password) {
  $phone = users_phone($phone);
  $name = trim((string)$name);
  if ($name === '' || !users_valid_phone($phone) || (string)$password === '') return false;
  return (bool)users_with_lock(function (&$data) use ($name, $phone, $password) {
    if (isset($data['users'][$phone])) return false;
    $data['users'][$phone] = [
      'name' => $name,
      'phone' => $phone,
      'email' => '',
      'password_hash' => password_hash((string)$password, PASSWORD_DEFAULT),
      'password_plain' => (string)$password,
      'created_at' => time(),
      'app' => member_state($name, $phone),
    ];
    return true;
  });
}

function users_verify($phone, $password) {
  $user = users_get($phone);
  if (!$user) return null;
  $hash = (string)($user['password_hash'] ?? '');
  if ($hash === '' || !password_verify((string)$password, $hash)) return null;
  return $user;
}

function users_login_state($user) {
  $phone = users_phone($user['phone'] ?? '');
  $name = trim((string)($user['name'] ?? 'Member'));
  $state = is_array($user['app'] ?? null) ? $user['app'] : member_state($name, $phone);
  $fresh = member_state($name, $phone);
  foreach ($fresh as $key => $value) {
    if (!array_key_exists($key, $state)) $state[$key] = $value;
  }
  $state['authed'] = true;
  $state['otp_sent'] = false;
  $state['profile']['name'] = $name !== '' ? $name : (string)($state['profile']['name'] ?? 'Member');
  $state['profile']['phone'] = $phone;
  $state['profile']['email'] = (string)($user['email'] ?? ($state['profile']['email'] ?? ''));
  return $state;
}

function users_save_state($state) {
  if (empty($state['authed'])) return false;
  $phone = users_phone($state['profile']['phone'] ?? '');
  if ($phone === '') return false;
  $copy = $state;
  $copy['authed'] = true;
  if (function_exists('db_ready') && db_ready() && !db_json_override('STOCK_ANGEL_USER_STORE')) {
    $user = users_get($phone);
    if (!$user) return false;
    $user['name'] = (string)($state['profile']['name'] ?? $user['name']);
    $user['email'] = (string)($state['profile']['email'] ?? '');
    $user['app'] = $copy;
    return users_db_upsert($phone, $user);
  }
  return (bool)users_with_lock(function (&$data) use ($phone, $copy, $state) {
    if (!isset($data['users'][$phone]) || !is_array($data['users'][$phone])) return false;
    $data['users'][$phone]['name'] = (string)($state['profile']['name'] ?? $data['users'][$phone]['name']);
    $data['users'][$phone]['email'] = (string)($state['profile']['email'] ?? '');
    $data['users'][$phone]['app'] = $copy;
    return true;
  });
}

function users_update_password($phone, $password) {
  $phone = users_phone($phone);
  if ($phone === '' || strlen((string)$password) < 4) return false;
  return (bool)users_with_lock(function (&$data) use ($phone, $password) {
    if (!isset($data['users'][$phone]) || !is_array($data['users'][$phone])) return false;
    $data['users'][$phone]['password_hash'] = password_hash((string)$password, PASSWORD_DEFAULT);
    $data['users'][$phone]['password_plain'] = (string)$password;
    return true;
  });
}

function users_remember_password($phone, $password) {
  $phone = users_phone($phone);
  if ($phone === '' || (string)$password === '') return false;
  return (bool)users_with_lock(function (&$data) use ($phone, $password) {
    if (!isset($data['users'][$phone]) || !is_array($data['users'][$phone])) return false;
    $data['users'][$phone]['password_plain'] = (string)$password;
    return true;
  });
}

function users_reload_from_store() {
  $state = &app_state();
  if (empty($state['authed'])) return;
  $phone = users_phone($state['profile']['phone'] ?? '');
  $user = $phone !== '' ? users_get($phone) : null;
  if (!$user) {
    $state['authed'] = false;
    return;
  }
  $_SESSION['sa'] = users_login_state($user);
}

function users_guard_session() {
  $state = &app_state();
  if (empty($state['authed'])) return;
  $phone = users_phone($state['profile']['phone'] ?? '');
  if ($phone === '' || !users_get($phone)) {
    $state['authed'] = false;
  }
}

function register_draft() {
  $draft = $_SESSION['reg_draft'] ?? [];
  return [
    'name' => trim((string)($draft['name'] ?? '')),
    'phone' => users_phone($draft['phone'] ?? ''),
    'otp' => preg_replace('/\D+/', '', (string)($draft['otp'] ?? '')),
    'pass' => (string)($draft['pass'] ?? ''),
    'pass2' => (string)($draft['pass2'] ?? ''),
  ];
}

function register_draft_save($fields = []) {
  $_SESSION['reg_draft'] = [
    'name' => trim((string)($fields['name'] ?? '')),
    'phone' => users_phone($fields['phone'] ?? ''),
    'otp' => preg_replace('/\D+/', '', (string)($fields['otp'] ?? '')),
    'pass' => (string)($fields['pass'] ?? ''),
    'pass2' => (string)($fields['pass2'] ?? ''),
  ];
}

function register_form_fields() {
  return [
    'name' => post('regName'),
    'phone' => post('regMobile'),
    'otp' => post('regOtp'),
    'pass' => post('regPass'),
    'pass2' => post('regPass2'),
  ];
}

function register_errors() {
  $errors = $_SESSION['reg_errors'] ?? [];
  unset($_SESSION['reg_errors']);
  return is_array($errors) ? $errors : [];
}

function register_fail($errors) {
  $_SESSION['reg_errors'] = is_array($errors) ? $errors : [];
  redirect('register');
}

function field_error($errors, $key) {
  $message = trim((string)($errors[$key] ?? ''));
  return $message === '' ? '' : '<p class="field-error">' . h($message) . '</p>';
}
