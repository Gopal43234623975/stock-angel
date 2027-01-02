<?php

function notify_json_path() {
  $private = dirname(__DIR__, 2) . '/stock-angel-private';
  if (!is_dir($private)) @mkdir($private, 0700, true);
  if (is_dir($private) && is_writable($private)) return $private . '/notifications.json';
  $dir = dirname(__DIR__) . '/data';
  if (!is_dir($dir)) @mkdir($dir, 0775, true);
  return $dir . '/notifications.json';
}

function notify_json_read() {
  $path = notify_json_path();
  if (!is_file($path)) return [];
  $data = json_decode((string)file_get_contents($path), true);
  return is_array($data) ? $data : [];
}

function notify_json_write($rows) {
  file_put_contents(notify_json_path(), json_encode(array_values($rows), JSON_PRETTY_PRINT), LOCK_EX);
}

function notify_user($phone, $title, $detail) {
  $phone = function_exists('users_phone') ? users_phone($phone) : preg_replace('/\D+/', '', (string)$phone);
  $title = trim((string)$title);
  $detail = trim((string)$detail);
  if ($phone === '' || $title === '') return false;
  if (function_exists('db_ready') && db_ready()) {
    $stmt = db()->prepare('INSERT INTO notifications (phone, title, detail, created_at, is_read) VALUES (?, ?, ?, ?, 0)');
    return $stmt->execute([$phone, $title, $detail, time()]);
  }
  $rows = notify_json_read();
  $rows[] = [
    'id' => count($rows) + 1,
    'phone' => $phone,
    'title' => $title,
    'detail' => $detail,
    'created_at' => time(),
    'is_read' => 0,
  ];
  notify_json_write($rows);
  return true;
}

function notify_list($phone, $limit = 40) {
  $phone = function_exists('users_phone') ? users_phone($phone) : preg_replace('/\D+/', '', (string)$phone);
  if ($phone === '') return [];
  if (function_exists('db_ready') && db_ready()) {
    $stmt = db()->prepare('SELECT id, title, detail, created_at, is_read FROM notifications WHERE phone = ? ORDER BY created_at DESC, id DESC LIMIT ' . (int)$limit);
    $stmt->execute([$phone]);
    return $stmt->fetchAll() ?: [];
  }
  $rows = [];
  foreach (notify_json_read() as $row) {
    if ((string)($row['phone'] ?? '') === $phone) $rows[] = $row;
  }
  usort($rows, function ($a, $b) {
    return ((int)($b['created_at'] ?? 0)) <=> ((int)($a['created_at'] ?? 0));
  });
  return array_slice($rows, 0, $limit);
}

function notify_unread_count($phone) {
  $phone = function_exists('users_phone') ? users_phone($phone) : preg_replace('/\D+/', '', (string)$phone);
  if ($phone === '') return 0;
  if (function_exists('db_ready') && db_ready()) {
    $stmt = db()->prepare('SELECT COUNT(*) FROM notifications WHERE phone = ? AND is_read = 0');
    $stmt->execute([$phone]);
    return (int)$stmt->fetchColumn();
  }
  $count = 0;
  foreach (notify_json_read() as $row) {
    if ((string)($row['phone'] ?? '') === $phone && empty($row['is_read'])) $count++;
  }
  return $count;
}

function notify_mark_read($phone) {
  $phone = function_exists('users_phone') ? users_phone($phone) : preg_replace('/\D+/', '', (string)$phone);
  if ($phone === '') return;
  if (function_exists('db_ready') && db_ready()) {
    $stmt = db()->prepare('UPDATE notifications SET is_read = 1 WHERE phone = ? AND is_read = 0');
    $stmt->execute([$phone]);
    return;
  }
  $rows = notify_json_read();
  foreach ($rows as &$row) {
    if ((string)($row['phone'] ?? '') === $phone) $row['is_read'] = 1;
  }
  unset($row);
  notify_json_write($rows);
}
