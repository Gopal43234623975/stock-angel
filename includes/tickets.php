<?php

function ticket_store_path() {
  $override = getenv('STOCK_ANGEL_TICKET_STORE');
  if (is_string($override) && $override !== '') return $override;
  $private = dirname(__DIR__, 2) . '/stock-angel-private';
  if (!is_dir($private)) @mkdir($private, 0700, true);
  if (is_dir($private) && is_writable($private)) {
    return $private . '/tickets.json';
  }
  $dir = dirname(__DIR__) . '/data';
  if (!is_dir($dir)) @mkdir($dir, 0775, true);
  if (!is_dir($dir) || !is_writable($dir)) {
    $dir = rtrim(sys_get_temp_dir(), '/') . '/stock-angel-data';
    if (!is_dir($dir)) @mkdir($dir, 0700, true);
  }
  return $dir . '/tickets.json';
}

function ticket_empty_store() {
  return [
    'admin_chat_id' => '',
    'bot_username' => '',
    'last_update_id' => 0,
    'webhook_url' => '',
    'tickets' => [],
  ];
}

function ticket_with_lock($callback) {
  $path = ticket_store_path();
  $fp = fopen($path, 'c+');
  if (!$fp) return null;
  flock($fp, LOCK_EX);
  $raw = stream_get_contents($fp);
  $data = json_decode($raw ?: '', true);
  if (!is_array($data)) $data = ticket_empty_store();
  $empty = ticket_empty_store();
  foreach ($empty as $key => $value) {
    if (!isset($data[$key])) $data[$key] = $value;
  }
  $data['tickets'] = is_array($data['tickets'] ?? null) ? $data['tickets'] : [];
  $result = $callback($data);
  rewind($fp);
  ftruncate($fp, 0);
  fwrite($fp, json_encode($data, JSON_PRETTY_PRINT));
  fflush($fp);
  flock($fp, LOCK_UN);
  fclose($fp);
  return $result;
}

function ticket_read() {
  $path = ticket_store_path();
  if (!is_file($path)) return ticket_empty_store();
  $data = json_decode((string)file_get_contents($path), true);
  if (!is_array($data)) return ticket_empty_store();
  $empty = ticket_empty_store();
  foreach ($empty as $key => $value) {
    if (!isset($data[$key])) $data[$key] = $value;
  }
  $data['tickets'] = is_array($data['tickets'] ?? null) ? $data['tickets'] : [];
  return $data;
}

function ticket_new_id() {
  return '#' . substr(bin2hex(random_bytes(4)), 0, 8);
}

function ticket_create($phone, $name, $topic, $message) {
  $phone = trim((string)$phone);
  $topic = trim((string)$topic) ?: 'Other';
  $message = trim((string)$message);
  if ($phone === '' || $message === '') return null;
  $id = ticket_new_id();
  return ticket_with_lock(function (&$data) use ($id, $phone, $name, $topic, $message) {
    $data['tickets'][$id] = [
      'id' => $id,
      'phone' => $phone,
      'name' => $name !== '' ? $name : 'Member',
      'topic' => $topic,
      'message' => $message,
      'status' => 'Open',
      'delivery' => 'pending',
      'telegram_message_id' => 0,
      'created_at' => time(),
      'date' => 'Just now',
      'replies' => [],
    ];
    return $data['tickets'][$id];
  });
}

function ticket_for_phone($phone) {
  $phone = trim((string)$phone);
  $rows = [];
  foreach (ticket_read()['tickets'] as $ticket) {
    if (!is_array($ticket) || (string)($ticket['phone'] ?? '') !== $phone) continue;
    $ticket['date'] = !empty($ticket['created_at']) ? date('d M Y \a\t h:i A', (int)$ticket['created_at']) : ($ticket['date'] ?? '');
    if (!empty($ticket['replies'])) $ticket['status'] = 'Replied';
    $rows[] = $ticket;
  }
  usort($rows, function ($a, $b) {
    return ((int)($b['created_at'] ?? 0)) <=> ((int)($a['created_at'] ?? 0));
  });
  return $rows;
}

function ticket_get($id, $phone = '') {
  $id = trim((string)$id);
  $ticket = ticket_read()['tickets'][$id] ?? null;
  if (!is_array($ticket)) return null;
  if ($phone !== '' && (string)($ticket['phone'] ?? '') !== (string)$phone) return null;
  if (!empty($ticket['created_at'])) {
    $ticket['date'] = date('d M Y \a\t h:i A', (int)$ticket['created_at']);
  }
  if (!empty($ticket['replies'])) $ticket['status'] = 'Replied';
  return $ticket;
}

function ticket_mark_delivery($id, $delivery, $messageId = 0) {
  return ticket_with_lock(function (&$data) use ($id, $delivery, $messageId) {
    if (!isset($data['tickets'][$id]) || !is_array($data['tickets'][$id])) return null;
    $data['tickets'][$id]['delivery'] = $delivery;
    if ($messageId) $data['tickets'][$id]['telegram_message_id'] = (int)$messageId;
    return $data['tickets'][$id];
  });
}

function ticket_add_reply($id, $text, $updateId) {
  $text = trim((string)$text);
  if ($text === '') return false;
  return (bool)ticket_with_lock(function (&$data) use ($id, $text, $updateId) {
    if (!isset($data['tickets'][$id]) || !is_array($data['tickets'][$id])) return false;
    foreach ($data['tickets'][$id]['replies'] as $reply) {
      if ((int)($reply['update_id'] ?? 0) === (int)$updateId) return false;
    }
    $data['tickets'][$id]['replies'][] = [
      'update_id' => (int)$updateId,
      'message' => $text,
      'created_at' => time(),
    ];
    $data['tickets'][$id]['status'] = 'Replied';
    return true;
  });
}

function ticket_find_by_telegram_message($messageId) {
  $messageId = (int)$messageId;
  if ($messageId <= 0) return null;
  foreach (ticket_read()['tickets'] as $ticket) {
    if ((int)($ticket['telegram_message_id'] ?? 0) === $messageId) return $ticket;
  }
  return null;
}
