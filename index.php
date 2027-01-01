<?php
require __DIR__ . '/includes/bootstrap.php';
handle_actions();

$state = app_state();
$authPages = ['login', 'register', 'forgot'];
$publicPages = ['privacy', 'terms'];
$page = getv('page');

if ($page === '') {
  $page = $state['authed'] ? 'home' : (getv('ref') !== '' ? 'register' : 'login');
}

if (!$state['authed'] && !in_array($page, $authPages, true) && !in_array($page, $publicPages, true)) {
  redirect(getv('ref') !== '' ? 'register' : 'login');
}

if ($state['authed'] && in_array($page, $authPages, true)) {
  redirect('home');
}

if ($page === 'ticketshot') {
  if (empty($state['authed'])) {
    http_response_code(403);
    exit;
  }
  $ticket = ticket_get(getv('id'), (string)($state['profile']['phone'] ?? ''));
  $index = (int)getv('n', '0');
  $file = is_array($ticket) ? (string)(($ticket['screenshots'][$index] ?? '')) : '';
  $path = ticket_shot_path($file);
  if ($path === '') {
    http_response_code(404);
    exit;
  }
  $info = @getimagesize($path);
  header('Content-Type: ' . ($info['mime'] ?? 'image/jpeg'));
  header('Cache-Control: private, max-age=120');
  readfile($path);
  exit;
}

$isAuth = in_array($page, $authPages, true);
$body = render_page($page);
$overlay = $isAuth ? '' : render_overlay($page);
$toast = take_toast();
$lock = $overlay !== '' || ($page === 'admin' && getv('menu') === '1');
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover" />
  <meta name="theme-color" content="#f4f6fb" />
  <title>Stock Angel</title>
  <link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 48 48'%3E%3Cpath d='M24 3 L45 42 H3 Z' fill='%233d6bff'/%3E%3Cpath d='M24 16 L36 40 H12 Z' fill='white'/%3E%3C/svg%3E" />
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet" />
  <link rel="stylesheet" href="src/styles.css?v=26" />
</head>
<body class="<?php echo $lock ? 'lock' : ''; ?>" data-sounds="<?php echo !empty($state['sounds']) ? '1' : '0'; ?>">
  <?php if ($isAuth): ?>
    <?php echo $body; ?>
  <?php else: ?>
    <div class="frame"><?php echo $body . $overlay; ?></div>
  <?php endif; ?>
  <?php if ($toast !== ''): ?>
    <div class="toast"><?php echo h($toast); ?></div>
  <?php endif; ?>
  <script src="assets/js/ui.js?v=20"></script>
</body>
</html>
