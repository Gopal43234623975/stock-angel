<?php

function telegram_config() {
  $cfg = gateway_config();
  return [
    'token' => trim((string)($cfg['telegram_bot_token'] ?? '')),
    'admin_chat_id' => trim((string)($cfg['telegram_admin_chat_id'] ?? '')),
    'support_username' => ltrim(trim((string)($cfg['telegram_support_username'] ?? 'Stockangelsupport')), '@'),
  ];
}

function telegram_ready() {
  return telegram_config()['token'] !== '';
}

function telegram_support_url() {
  $user = telegram_config()['support_username'];
  if ($user === '') $user = 'Stockangelsupport';
  return 'https://t.me/' . rawurlencode($user);
}

function telegram_webhook_secret() {
  $token = telegram_config()['token'];
  if ($token === '') return '';
  return rtrim(strtr(base64_encode(hash('sha256', 'telegram-webhook:' . $token, true)), '+/', '-_'), '=');
}

function telegram_api($method, $body = [], $token = null) {
  $token = $token === null ? telegram_config()['token'] : trim((string)$token);
  if ($token === '') return null;
  $url = 'https://api.telegram.org/bot' . $token . '/' . $method;
  $ch = curl_init($url);
  curl_setopt_array($ch, [
    CURLOPT_POST => true,
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
    CURLOPT_POSTFIELDS => json_encode($body),
    CURLOPT_CONNECTTIMEOUT => 3,
    CURLOPT_TIMEOUT => 6,
  ]);
  $raw = curl_exec($ch);
  curl_close($ch);
  $json = json_decode((string)$raw, true);
  if (!is_array($json) || empty($json['ok'])) return null;
  return $json['result'] ?? true;
}

function telegram_admin_chat_id() {
  $configured = telegram_config()['admin_chat_id'];
  if ($configured !== '') return $configured;
  return trim((string)(ticket_read()['admin_chat_id'] ?? ''));
}

function telegram_ticket_text($ticket) {
  $phone = preg_replace('/\D+/', '', (string)($ticket['phone'] ?? ''));
  return ($ticket['name'] ?? 'Member') . "\n"
    . '+91 ' . $phone . "\n\n"
    . ($ticket['message'] ?? '') . "\n\n"
    . 'Ticket ' . ($ticket['id'] ?? '') . "\nReply to this message to answer the member.";
}

function telegram_api_photo($chatId, $path, $caption = '') {
  $token = telegram_config()['token'];
  if ($token === '' || !is_file($path)) return null;
  $url = 'https://api.telegram.org/bot' . $token . '/sendPhoto';
  $mime = 'image/jpeg';
  $info = @getimagesize($path);
  if (!empty($info['mime'])) $mime = $info['mime'];
  $ch = curl_init($url);
  $post = [
    'chat_id' => $chatId,
    'photo' => new CURLFile($path, $mime, basename($path)),
  ];
  if ($caption !== '') $post['caption'] = $caption;
  curl_setopt_array($ch, [
    CURLOPT_POST => true,
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_POSTFIELDS => $post,
    CURLOPT_TIMEOUT => 20,
  ]);
  $raw = curl_exec($ch);
  curl_close($ch);
  $json = json_decode((string)$raw, true);
  if (!is_array($json) || empty($json['ok'])) return null;
  return $json['result'] ?? null;
}

function telegram_deliver_ticket($ticket) {
  if (!is_array($ticket) || empty($ticket['id'])) return false;
  if (!telegram_ready()) {
    ticket_mark_delivery($ticket['id'], 'pending');
    return false;
  }
  telegram_sync_updates(true);
  $chatId = telegram_admin_chat_id();
  if ($chatId === '') {
    ticket_mark_delivery($ticket['id'], 'pending');
    return false;
  }
  $result = telegram_api('sendMessage', [
    'chat_id' => $chatId,
    'text' => telegram_ticket_text($ticket),
    'reply_markup' => ['force_reply' => true, 'selective' => true],
  ]);
  $messageId = is_array($result) ? (int)($result['message_id'] ?? 0) : 0;
  if ($messageId <= 0) {
    ticket_mark_delivery($ticket['id'], 'failed');
    return false;
  }
  $ids = [$messageId];
  foreach (($ticket['screenshots'] ?? []) as $file) {
    $path = ticket_shot_path($file);
    if ($path === '') continue;
    $photo = telegram_api_photo($chatId, $path);
    $photoId = is_array($photo) ? (int)($photo['message_id'] ?? 0) : 0;
    if ($photoId > 0) $ids[] = $photoId;
  }
  ticket_mark_delivery($ticket['id'], 'sent', $messageId, $ids);
  return true;
}

function telegram_handle_update($update) {
  if (!is_array($update)) return;
  $message = $update['message'] ?? null;
  if (!is_array($message)) return;
  if (!empty($message['from']['is_bot'])) return;
  $chatId = (string)($message['chat']['id'] ?? '');
  $text = trim((string)($message['text'] ?? ''));
  $updateId = (int)($update['update_id'] ?? 0);
  if ($chatId === '') return;

  $admin = telegram_admin_chat_id();
  $startText = strtolower($text);
  if ($admin === '' && ($startText === '/start' || str_starts_with($startText, '/start ') || $startText === 'start')) {
    ticket_with_lock(function (&$data) use ($chatId) {
      if (($data['admin_chat_id'] ?? '') === '') $data['admin_chat_id'] = $chatId;
      return true;
    });
    telegram_api('sendMessage', [
      'chat_id' => $chatId,
      'text' => "Stock Angel support connected.\nReply to a ticket message to answer the member.",
    ]);
    return;
  }

  if ($admin === '' || $chatId !== (string)$admin) return;
  $replyTo = (int)($message['reply_to_message']['message_id'] ?? 0);
  if ($replyTo <= 0 || $text === '') return;
  $ticket = ticket_find_by_telegram_message($replyTo);
  if (!$ticket) return;
  ticket_add_reply($ticket['id'], $text, $updateId);
}

function telegram_poll_due($lastPollAt, $seconds = 20) {
  return (time() - (int)$lastPollAt) >= $seconds;
}

function telegram_sync_updates($force = false) {
  if (!telegram_ready()) return;
  telegram_ensure_webhook($force);
  $store = ticket_read();
  if (!empty($store['webhook_url']) && !request_needs_telegram_poll()) return;
  if (!$force && !telegram_poll_due($store['last_poll_at'] ?? 0, 20)) return;
  ticket_with_lock(function (&$data) {
    $data['last_poll_at'] = time();
    return true;
  });
  $offset = ((int)($store['last_update_id'] ?? 0)) + 1;
  $updates = telegram_api('getUpdates', [
    'offset' => $offset,
    'timeout' => 0,
    'allowed_updates' => ['message'],
  ]);
  if (!is_array($updates)) return;
  $last = (int)($store['last_update_id'] ?? 0);
  foreach ($updates as $update) {
    telegram_handle_update($update);
    $last = max($last, (int)($update['update_id'] ?? 0));
  }
  ticket_with_lock(function (&$data) use ($last) {
    $data['last_update_id'] = $last;
    $data['last_poll_at'] = time();
    return true;
  });
}

function telegram_ensure_webhook($force = false) {
  if (!telegram_ready()) return;
  $store = ticket_read();
  if (request_needs_telegram_poll()) {
    if (!$force && !telegram_poll_due($store['last_webhook_at'] ?? 0, 60)) {
      if (($store['webhook_url'] ?? '') !== '') {
        ticket_with_lock(function (&$data) {
          $data['webhook_url'] = '';
          return true;
        });
      }
      return;
    }
    $info = telegram_api('getWebhookInfo');
    if (is_array($info) && trim((string)($info['url'] ?? '')) !== '') {
      telegram_api('deleteWebhook', ['drop_pending_updates' => false]);
    }
    ticket_with_lock(function (&$data) {
      $data['webhook_url'] = '';
      $data['last_webhook_at'] = time();
      return true;
    });
    return;
  }
  $origin = site_origin();
  $url = rtrim($origin, '/') . '/api/public/telegram-webhook';
  if (($store['webhook_url'] ?? '') === $url) return;
  $ok = telegram_api('setWebhook', [
    'url' => $url,
    'secret_token' => telegram_webhook_secret(),
    'allowed_updates' => ['message'],
  ]);
  if ($ok) {
    ticket_with_lock(function (&$data) use ($url) {
      $data['webhook_url'] = $url;
      return true;
    });
  }
}

function telegram_refresh_support() {
  if (!telegram_ready()) return;
  telegram_sync_updates(true);
  $chatId = telegram_admin_chat_id();
  if ($chatId === '') return;
  foreach (ticket_read()['tickets'] as $ticket) {
    if (!is_array($ticket)) continue;
    if (($ticket['delivery'] ?? '') === 'sent') continue;
    telegram_deliver_ticket($ticket);
  }
}

function deposit_bot_config() {
  $cfg = gateway_config();
  return [
    'token' => trim((string)($cfg['telegram_deposit_bot_token'] ?? '')),
    'chat_id' => trim((string)($cfg['telegram_deposit_chat_id'] ?? '')),
  ];
}

function deposit_bot_ready() {
  return deposit_bot_config()['token'] !== '';
}

function deposit_bot_store_path() {
  $override = getenv('STOCK_ANGEL_DEPOSIT_BOT_STORE');
  if (is_string($override) && $override !== '') return $override;
  $private = dirname(__DIR__, 2) . '/stock-angel-private';
  if (!is_dir($private)) @mkdir($private, 0700, true);
  if (is_dir($private) && is_writable($private)) {
    return $private . '/deposit_bot.json';
  }
  $dir = dirname(__DIR__) . '/data';
  if (!is_dir($dir)) @mkdir($dir, 0775, true);
  return $dir . '/deposit_bot.json';
}

function deposit_bot_read() {
  if (function_exists('db_ready') && db_ready() && !db_json_override('STOCK_ANGEL_DEPOSIT_BOT_STORE')) {
    $data = kv_get('deposit_bot', []);
    $json = db_read_json_file('deposit_bot.json', []);
    if ((!is_array($data) || (($data['chat_id'] ?? '') === '' && ($json['chat_id'] ?? '') !== '')) && is_array($json)) $data = $json;
    if (!is_array($data)) $data = [];
  } else {
    $path = deposit_bot_store_path();
    $data = is_file($path) ? json_decode((string)file_get_contents($path), true) : [];
    if (!is_array($data)) $data = [];
  }
  return [
    'chat_id' => (string)($data['chat_id'] ?? ''),
    'last_update_id' => (int)($data['last_update_id'] ?? 0),
    'last_poll_at' => (int)($data['last_poll_at'] ?? 0),
    'last_webhook_at' => (int)($data['last_webhook_at'] ?? 0),
    'webhook_url' => (string)($data['webhook_url'] ?? ''),
  ];
}

function deposit_bot_write($data) {
  $payload = [
    'chat_id' => (string)($data['chat_id'] ?? ''),
    'last_update_id' => (int)($data['last_update_id'] ?? 0),
    'last_poll_at' => (int)($data['last_poll_at'] ?? 0),
    'last_webhook_at' => (int)($data['last_webhook_at'] ?? 0),
    'webhook_url' => (string)($data['webhook_url'] ?? ''),
  ];
  if (function_exists('db_ready') && db_ready() && !db_json_override('STOCK_ANGEL_DEPOSIT_BOT_STORE')) {
    kv_set('deposit_bot', $payload);
    db_keep_named_json('deposit_bot.json', $payload, function ($store) {
      return (($store['chat_id'] ?? '') !== '') ? 1 : 0;
    });
    return;
  }
  $path = deposit_bot_store_path();
  file_put_contents($path, json_encode([
    'chat_id' => (string)($data['chat_id'] ?? ''),
    'last_update_id' => (int)($data['last_update_id'] ?? 0),
    'last_poll_at' => (int)($data['last_poll_at'] ?? 0),
    'last_webhook_at' => (int)($data['last_webhook_at'] ?? 0),
    'webhook_url' => (string)($data['webhook_url'] ?? ''),
  ], JSON_PRETTY_PRINT), LOCK_EX);
}

function deposit_bot_chat_id() {
  $configured = deposit_bot_config()['chat_id'];
  if ($configured !== '') return $configured;
  return trim((string)(deposit_bot_read()['chat_id'] ?? ''));
}

function deposit_bot_webhook_secret() {
  $token = deposit_bot_config()['token'];
  if ($token === '') return '';
  return rtrim(strtr(base64_encode(hash('sha256', 'telegram-deposit-webhook:' . $token, true)), '+/', '-_'), '=');
}

function deposit_bot_handle_update($update) {
  if (!is_array($update)) return;
  $message = $update['message'] ?? null;
  if (!is_array($message) || !empty($message['from']['is_bot'])) return;
  $chatId = (string)($message['chat']['id'] ?? '');
  $text = strtolower(trim((string)($message['text'] ?? '')));
  if ($chatId === '') return;
  $admin = deposit_bot_chat_id();
  if ($admin === '' && ($text === '/start' || str_starts_with($text, '/start ') || $text === 'start')) {
    $store = deposit_bot_read();
    $store['chat_id'] = $chatId;
    deposit_bot_write($store);
    telegram_api('sendMessage', [
      'chat_id' => $chatId,
      'text' => "Stock Angel deposit alerts connected.\nYou will get a message when a deposit completes.",
    ], deposit_bot_config()['token']);
  }
}

function deposit_bot_ensure_webhook($force = false) {
  if (!deposit_bot_ready()) return;
  $token = deposit_bot_config()['token'];
  $store = deposit_bot_read();
  if (request_needs_telegram_poll()) {
    if (!$force && !telegram_poll_due($store['last_webhook_at'] ?? 0, 60)) {
      if (($store['webhook_url'] ?? '') !== '') {
        $store['webhook_url'] = '';
        deposit_bot_write($store);
      }
      return;
    }
    $info = telegram_api('getWebhookInfo', [], $token);
    if (is_array($info) && trim((string)($info['url'] ?? '')) !== '') {
      telegram_api('deleteWebhook', ['drop_pending_updates' => false], $token);
    }
    $store['webhook_url'] = '';
    $store['last_webhook_at'] = time();
    deposit_bot_write($store);
    return;
  }
  $origin = site_origin();
  $url = rtrim($origin, '/') . '/api/public/telegram-deposit-webhook';
  if (($store['webhook_url'] ?? '') === $url) return;
  $ok = telegram_api('setWebhook', [
    'url' => $url,
    'secret_token' => deposit_bot_webhook_secret(),
    'allowed_updates' => ['message'],
  ], $token);
  if ($ok) {
    $store['webhook_url'] = $url;
    deposit_bot_write($store);
  }
}

function deposit_bot_sync_updates($force = false) {
  if (!deposit_bot_ready()) return;
  deposit_bot_ensure_webhook($force);
  $store = deposit_bot_read();
  if (!empty($store['webhook_url']) && !request_needs_telegram_poll()) return;
  if (!$force && !telegram_poll_due($store['last_poll_at'] ?? 0, 20)) return;
  $store['last_poll_at'] = time();
  deposit_bot_write($store);
  $updates = telegram_api('getUpdates', [
    'offset' => ((int)$store['last_update_id']) + 1,
    'timeout' => 0,
    'allowed_updates' => ['message'],
  ], deposit_bot_config()['token']);
  if (!is_array($updates)) return;
  $last = (int)$store['last_update_id'];
  foreach ($updates as $update) {
    deposit_bot_handle_update($update);
    $last = max($last, (int)($update['update_id'] ?? 0));
  }
  $store = deposit_bot_read();
  $store['last_update_id'] = $last;
  $store['last_poll_at'] = time();
  deposit_bot_write($store);
}

function telegram_notify_deposit($name, $phone, $amount, $ref = '') {
  if (!deposit_bot_ready()) return false;
  deposit_bot_sync_updates(true);
  $chatId = deposit_bot_chat_id();
  if ($chatId === '') return false;
  $phone = preg_replace('/\D+/', '', (string)$phone);
  $text = trim((string)$name) . "\n+91 " . $phone . "\n₹" . number_format((float)$amount, 2, '.', '');
  $result = telegram_api('sendMessage', [
    'chat_id' => $chatId,
    'text' => $text,
  ], deposit_bot_config()['token']);
  return is_array($result);
}
