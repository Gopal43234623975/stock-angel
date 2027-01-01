<?php
require_once dirname(__DIR__, 2) . '/includes/gateway_config.php';
require_once dirname(__DIR__, 2) . '/includes/tickets.php';
require_once dirname(__DIR__, 2) . '/includes/telegram.php';

header('Cache-Control: no-store');

if (deposit_bot_ready()) {
  deposit_bot_sync_updates();
}
if (telegram_ready() && request_needs_telegram_poll()) {
  telegram_sync_updates();
}

http_response_code(204);
