<?php

function ticket_shot_dir() {
  $store = ticket_store_path();
  $dir = dirname($store) . '/ticket-shots';
  if (!is_dir($dir)) @mkdir($dir, 0700, true);
  return $dir;
}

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
    'last_poll_at' => 0,
    'last_webhook_at' => 0,
    'webhook_url' => '',
    'tickets' => [],
  ];
}

function ticket_with_lock($callback) {
  if (function_exists('db_ready') && db_ready() && !db_json_override('STOCK_ANGEL_TICKET_STORE')) {
    $data = ticket_read();
    $before = count($data['tickets'] ?? []);
    $result = $callback($data);
    if ($before > 0 && count($data['tickets'] ?? []) < $before) $data = ticket_read();
    kv_set('tickets_meta', [
      'admin_chat_id' => (string)($data['admin_chat_id'] ?? ''),
      'bot_username' => (string)($data['bot_username'] ?? ''),
      'last_update_id' => (int)($data['last_update_id'] ?? 0),
      'last_poll_at' => (int)($data['last_poll_at'] ?? 0),
      'last_webhook_at' => (int)($data['last_webhook_at'] ?? 0),
      'webhook_url' => (string)($data['webhook_url'] ?? ''),
    ]);
    $stmt = db()->prepare('INSERT INTO tickets (id, phone, created_at, payload_json) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE phone = VALUES(phone), created_at = VALUES(created_at), payload_json = VALUES(payload_json)');
    foreach (($data['tickets'] ?? []) as $id => $ticket) {
      if (!is_array($ticket)) continue;
      $stmt->execute([
        (string)($ticket['id'] ?? $id),
        (string)($ticket['phone'] ?? ''),
        (int)($ticket['created_at'] ?? 0),
        json_encode($ticket),
      ]);
    }
    db_keep_named_json('tickets.json', $data, function ($store) {
      return is_array($store['tickets'] ?? null) ? count($store['tickets']) : 0;
    });
    return $result;
  }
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
  if (function_exists('db_ready') && db_ready() && !db_json_override('STOCK_ANGEL_TICKET_STORE')) {
    $data = ticket_empty_store();
    $meta = kv_get('tickets_meta', []);
    if (is_array($meta)) {
      foreach ($meta as $key => $value) $data[$key] = $value;
    }
    $rows = db()->query('SELECT id, payload_json FROM tickets')->fetchAll();
    foreach ($rows as $row) {
      $ticket = json_decode((string)($row['payload_json'] ?? ''), true);
      if (!is_array($ticket)) continue;
      $data['tickets'][(string)$row['id']] = $ticket;
    }
    $json = db_migration_done() ? ticket_empty_store() : db_read_json_file('tickets.json', ticket_empty_store());
    if (is_array($json['tickets'] ?? null)) {
      $insert = db()->prepare('INSERT IGNORE INTO tickets (id, phone, created_at, payload_json) VALUES (?, ?, ?, ?)');
      foreach ($json['tickets'] as $id => $ticket) {
        if (!is_array($ticket)) continue;
        $tid = (string)($ticket['id'] ?? $id);
        if ($tid === '' || isset($data['tickets'][$tid])) continue;
        $insert->execute([
          $tid,
          (string)($ticket['phone'] ?? ''),
          (int)($ticket['created_at'] ?? 0),
          json_encode($ticket),
        ]);
        $data['tickets'][$tid] = $ticket;
      }
    }
    return $data;
  }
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

function ticket_allowed_image($tmp, $name = '') {
  if (!is_file($tmp)) return '';
  $info = @getimagesize($tmp);
  if (!$info) return '';
  $mime = (string)($info['mime'] ?? '');
  if ($mime === 'image/jpeg') return 'jpg';
  if ($mime === 'image/png') return 'png';
  if ($mime === 'image/webp') return 'webp';
  return '';
}

function ticket_save_uploads($ticketId, $files) {
  $saved = [];
  if (!is_array($files) || empty($files['tmp_name']) || !is_array($files['tmp_name'])) return $saved;
  $dir = ticket_shot_dir();
  $safeId = preg_replace('/[^a-zA-Z0-9]/', '', (string)$ticketId);
  $count = min(2, count($files['tmp_name']));
  for ($i = 0; $i < $count; $i++) {
    if (($files['error'][$i] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) continue;
    if (($files['size'][$i] ?? 0) <= 0 || ($files['size'][$i] ?? 0) > 2 * 1024 * 1024) continue;
    $ext = ticket_allowed_image($files['tmp_name'][$i], $files['name'][$i] ?? '');
    if ($ext === '') continue;
    $file = $safeId . '-' . $i . '.' . $ext;
    $dest = $dir . '/' . $file;
    if (!@move_uploaded_file($files['tmp_name'][$i], $dest) && !@rename($files['tmp_name'][$i], $dest)) continue;
    $saved[] = $file;
  }
  return $saved;
}

function ticket_shot_path($file) {
  $file = basename((string)$file);
  if ($file === '' || !preg_match('/^[a-zA-Z0-9]+\-[0-9]+\.(jpg|png|webp)$/', $file)) return '';
  $path = ticket_shot_dir() . '/' . $file;
  return is_file($path) ? $path : '';
}

function ticket_create($phone, $name, $topic, $message, $screenshots = []) {
  $phone = trim((string)$phone);
  $topic = trim((string)$topic) ?: 'Other';
  $message = trim((string)$message);
  if ($phone === '' || $message === '') return null;
  $id = ticket_new_id();
  return ticket_with_lock(function (&$data) use ($id, $phone, $name, $topic, $message, $screenshots) {
    $data['tickets'][$id] = [
      'id' => $id,
      'phone' => $phone,
      'name' => $name !== '' ? $name : 'Member',
      'topic' => $topic,
      'message' => $message,
      'screenshots' => array_values($screenshots),
      'status' => 'Open',
      'delivery' => 'pending',
      'telegram_message_id' => 0,
      'telegram_message_ids' => [],
      'created_at' => time(),
      'date' => 'Just now',
      'replies' => [],
    ];
    return $data['tickets'][$id];
  });
}

function ticket_attach_screenshots($id, $screenshots) {
  return ticket_with_lock(function (&$data) use ($id, $screenshots) {
    if (!isset($data['tickets'][$id]) || !is_array($data['tickets'][$id])) return null;
    $data['tickets'][$id]['screenshots'] = array_values($screenshots);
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

function ticket_mark_delivery($id, $delivery, $messageId = 0, $messageIds = []) {
  return ticket_with_lock(function (&$data) use ($id, $delivery, $messageId, $messageIds) {
    if (!isset($data['tickets'][$id]) || !is_array($data['tickets'][$id])) return null;
    $data['tickets'][$id]['delivery'] = $delivery;
    if ($messageId) $data['tickets'][$id]['telegram_message_id'] = (int)$messageId;
    if ($messageIds) $data['tickets'][$id]['telegram_message_ids'] = array_values(array_unique(array_map('intval', $messageIds)));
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
    foreach (($ticket['telegram_message_ids'] ?? []) as $linked) {
      if ((int)$linked === $messageId) return $ticket;
    }
  }
  return null;
}
