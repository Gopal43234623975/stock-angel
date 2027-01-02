<?php

function db_config() {
  static $cfg = null;
  if ($cfg !== null) return $cfg;
  $loaded = [];
  $local = dirname(__DIR__) . '/config.local.php';
  if (is_file($local)) {
    $file = require $local;
    if (is_array($file)) $loaded = $file;
  }
  $cfg = [
    'host' => trim((string)($loaded['host'] ?? $loaded['db_host'] ?? '')),
    'port' => (int)($loaded['port'] ?? $loaded['db_port'] ?? 3306),
    'name' => trim((string)($loaded['name'] ?? $loaded['db_name'] ?? '')),
    'user' => trim((string)($loaded['user'] ?? $loaded['db_user'] ?? '')),
    'pass' => (string)($loaded['pass'] ?? $loaded['db_pass'] ?? ''),
  ];
  return $cfg;
}

function db_configured() {
  $cfg = db_config();
  return $cfg['host'] !== '' && $cfg['name'] !== '' && $cfg['user'] !== '';
}

function db() {
  static $pdo = null;
  static $failed = false;
  if ($pdo instanceof PDO) return $pdo;
  if ($failed || !db_configured()) return null;
  $cfg = db_config();
  $ports = [$cfg['port'] > 0 ? $cfg['port'] : 3306];
  if (!in_array(3306, $ports, true)) $ports[] = 3306;
  foreach ($ports as $port) {
    try {
      $dsn = 'mysql:host=' . $cfg['host'] . ';port=' . $port . ';dbname=' . $cfg['name'] . ';charset=utf8mb4';
      $pdo = new PDO($dsn, $cfg['user'], $cfg['pass'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
      ]);
      return $pdo;
    } catch (Throwable $e) {
      $pdo = null;
    }
  }
  $failed = true;
  return null;
}

function db_ready() {
  return db() instanceof PDO;
}

function db_json_override($envKey) {
  $override = getenv($envKey);
  return is_string($override) && $override !== '';
}

function db_schema_ready() {
  return kv_get('schema_ready') === true;
}

function db_exec_schema() {
  $pdo = db();
  if (!$pdo) return false;
  $sql = (string)file_get_contents(dirname(__DIR__) . '/sql/schema.sql');
  foreach (array_filter(array_map('trim', explode(';', $sql))) as $statement) {
    if ($statement === '' || str_starts_with($statement, '--')) continue;
    $pdo->exec($statement);
  }
  kv_set('schema_ready', true);
  return true;
}

function db_migration_done() {
  if (!db_ready()) return false;
  if (kv_get('json_migrated') !== true) return false;
  $jsonCount = (int)kv_get('json_user_count', 0);
  if ($jsonCount > 0 && db_user_count() < $jsonCount) return false;
  return true;
}

function kv_get($key, $fallback = null) {
  if (!db_ready()) return $fallback;
  try {
    $stmt = db()->prepare('SELECT v FROM kv_store WHERE k = ?');
    $stmt->execute([(string)$key]);
    $row = $stmt->fetch();
    if (!$row) return $fallback;
    $data = json_decode((string)$row['v'], true);
    return $data === null ? $fallback : $data;
  } catch (Throwable $e) {
    return $fallback;
  }
}

function kv_set($key, $value) {
  if (!db_ready()) return false;
  try {
    $stmt = db()->prepare('INSERT INTO kv_store (k, v) VALUES (?, ?) ON DUPLICATE KEY UPDATE v = VALUES(v)');
    return $stmt->execute([(string)$key, json_encode($value)]);
  } catch (Throwable $e) {
    return false;
  }
}

function db_json_existing_paths($name) {
  $paths = [];
  $private = dirname(__DIR__, 2) . '/stock-angel-private/' . $name;
  $local = dirname(__DIR__) . '/data/' . $name;
  if (is_file($private)) $paths[] = $private;
  if (is_file($local) && $local !== $private) $paths[] = $local;
  return $paths;
}

function db_private_file($name) {
  $paths = db_json_existing_paths($name);
  if (!$paths) return '';
  usort($paths, function ($a, $b) {
    return filesize($b) <=> filesize($a);
  });
  return $paths[0];
}

function db_read_json_file($name, $fallback) {
  $path = db_private_file($name);
  if ($path === '') return $fallback;
  $data = json_decode((string)file_get_contents($path), true);
  return is_array($data) ? $data : $fallback;
}

function db_json_users() {
  $users = [];
  foreach (db_json_existing_paths('users.json') as $path) {
    $data = json_decode((string)file_get_contents($path), true);
    if (!is_array($data['users'] ?? null)) continue;
    foreach ($data['users'] as $phone => $user) {
      if (!is_array($user)) continue;
      $phone = preg_replace('/\D+/', '', (string)($user['phone'] ?? $phone));
      if ($phone === '' || isset($users[$phone])) continue;
      $user['phone'] = $phone;
      $users[$phone] = $user;
    }
  }
  return $users;
}

function db_json_user_count() {
  return count(db_json_users());
}

function db_write_json_keep($path, $data, $countFn) {
  if ($path === '') return false;
  $dir = dirname($path);
  if (!is_dir($dir)) @mkdir($dir, 0700, true);
  $existing = is_file($path) ? json_decode((string)file_get_contents($path), true) : null;
  $oldCount = is_array($existing) ? (int)$countFn($existing) : 0;
  $newCount = (int)$countFn($data);
  if ($oldCount > 0 && $newCount < $oldCount) return false;
  return file_put_contents($path, json_encode($data, JSON_PRETTY_PRINT), LOCK_EX) !== false;
}

function db_keep_users_json($users) {
  if (!is_array($users)) return false;
  $merged = db_json_users();
  foreach ($users as $phone => $user) {
    if (!is_array($user)) continue;
    $phone = preg_replace('/\D+/', '', (string)($user['phone'] ?? $phone));
    if ($phone === '') continue;
    $user['phone'] = $phone;
    $merged[$phone] = $user;
  }
  $path = function_exists('users_store_path') ? users_store_path() : (dirname(__DIR__, 2) . '/stock-angel-private/users.json');
  return db_write_json_keep($path, ['users' => $merged], function ($data) {
    return is_array($data['users'] ?? null) ? count($data['users']) : 0;
  });
}

function db_keep_pay_json($orders) {
  if (!is_array($orders)) return false;
  $existing = db_read_json_file('pay_orders.json', []);
  if (!is_array($existing)) $existing = [];
  foreach ($orders as $ref => $order) {
    if (!is_array($order)) continue;
    $id = (string)($order['mch_order_no'] ?? $ref);
    if ($id === '') continue;
    $existing[$id] = $order;
  }
  $path = function_exists('pay_store_path') ? pay_store_path() : db_private_file('pay_orders.json');
  if ($path === '') $path = dirname(__DIR__, 2) . '/stock-angel-private/pay_orders.json';
  return db_write_json_keep($path, $existing, function ($data) {
    return is_array($data) ? count($data) : 0;
  });
}

function db_keep_named_json($name, $data, $countFn) {
  $path = db_private_file($name);
  if ($path === '') {
    $private = dirname(__DIR__, 2) . '/stock-angel-private';
    $path = (is_dir($private) ? $private : dirname(__DIR__) . '/data') . '/' . $name;
  }
  return db_write_json_keep($path, $data, $countFn);
}

function db_backup_json_once() {
  $names = ['users.json', 'pay_orders.json', 'tickets.json', 'referrals.json', 'otp.json', 'deposit_bot.json', 'admin_settings.json'];
  foreach ($names as $name) {
    foreach (db_json_existing_paths($name) as $path) {
      $backup = $path . '.bak-before-sql';
      if (!is_file($backup)) @copy($path, $backup);
    }
  }
}

function db_user_count() {
  if (!db_ready()) return 0;
  return (int)db()->query('SELECT COUNT(*) FROM users')->fetchColumn();
}

function db_migrate_json() {
  if (!db_ready()) return;
  if (db_migration_done()) return;
  db_backup_json_once();
  $pdo = db();

  $users = db_json_users();
  $jsonCount = count($users);
  $insertUser = $pdo->prepare('INSERT IGNORE INTO users (phone, name, email, password_hash, password_plain, created_at, app_json) VALUES (?, ?, ?, ?, ?, ?, ?)');
  foreach ($users as $phone => $user) {
    if (!is_array($user)) continue;
    $phone = preg_replace('/\D+/', '', (string)($user['phone'] ?? $phone));
    if ($phone === '') continue;
    $insertUser->execute([
      $phone,
      (string)($user['name'] ?? 'Member'),
      (string)($user['email'] ?? ''),
      (string)($user['password_hash'] ?? ''),
      (string)($user['password_plain'] ?? ''),
      (int)($user['created_at'] ?? time()),
      json_encode(is_array($user['app'] ?? null) ? $user['app'] : new stdClass()),
    ]);
  }
  if ($jsonCount > 0 && db_user_count() < $jsonCount) {
    kv_set('json_migrated', false);
    kv_set('json_user_count', $jsonCount);
    kv_set('sql_user_count', db_user_count());
    return;
  }
  if (kv_get('json_migrated') === true && db_user_count() >= $jsonCount) return;

  $orders = db_read_json_file('pay_orders.json', []);
  $insertOrder = $pdo->prepare('INSERT IGNORE INTO pay_orders (mch_order_no, user_phone, purpose, status, created_at, payload_json) VALUES (?, ?, ?, ?, ?, ?)');
  foreach ($orders as $ref => $order) {
    if (!is_array($order)) continue;
    $id = (string)($order['mch_order_no'] ?? $ref);
    if ($id === '') continue;
    $insertOrder->execute([
      $id,
      (string)($order['user_phone'] ?? ''),
      (string)($order['purpose'] ?? 'deposit'),
      (string)($order['status'] ?? 'pending'),
      (int)($order['created_at'] ?? 0),
      json_encode($order),
    ]);
  }

  $tickets = db_read_json_file('tickets.json', []);
  if ($tickets) {
    kv_set('tickets_meta', [
      'admin_chat_id' => (string)($tickets['admin_chat_id'] ?? ''),
      'bot_username' => (string)($tickets['bot_username'] ?? ''),
      'last_update_id' => (int)($tickets['last_update_id'] ?? 0),
      'last_poll_at' => (int)($tickets['last_poll_at'] ?? 0),
      'last_webhook_at' => (int)($tickets['last_webhook_at'] ?? 0),
      'webhook_url' => (string)($tickets['webhook_url'] ?? ''),
    ]);
    $insertTicket = $pdo->prepare('INSERT IGNORE INTO tickets (id, phone, created_at, payload_json) VALUES (?, ?, ?, ?)');
    foreach (($tickets['tickets'] ?? []) as $id => $ticket) {
      if (!is_array($ticket)) continue;
      $insertTicket->execute([
        (string)($ticket['id'] ?? $id),
        (string)($ticket['phone'] ?? ''),
        (int)($ticket['created_at'] ?? 0),
        json_encode($ticket),
      ]);
    }
  }

  $referrals = db_read_json_file('referrals.json', null);
  if (is_array($referrals)) kv_set('referrals', $referrals);
  $otp = db_read_json_file('otp.json', null);
  if (is_array($otp)) kv_set('otp', $otp);
  $depositBot = db_read_json_file('deposit_bot.json', null);
  if (is_array($depositBot)) kv_set('deposit_bot', $depositBot);
  $adminSettings = db_read_json_file('admin_settings.json', null);
  if (is_array($adminSettings)) kv_set('admin_settings', $adminSettings);

  if (db_user_count() < $jsonCount) {
    kv_set('json_migrated', false);
    kv_set('json_user_count', $jsonCount);
    kv_set('sql_user_count', db_user_count());
    return;
  }
  kv_set('json_migrated', true);
  kv_set('json_user_count', $jsonCount);
  kv_set('sql_user_count', db_user_count());
}

function db_boot() {
  if (!db_configured()) return false;
  if (!db_ready()) return false;
  if (!db_schema_ready()) db_exec_schema();
  db_migrate_json();
  return true;
}
