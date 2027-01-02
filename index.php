<?php
require __DIR__ . '/includes/bootstrap.php';
handle_actions();

$state = app_state();
$authPages = ['login', 'register', 'forgot', 'adminlogin'];
$publicPages = ['privacy', 'terms'];
$page = getv('page');

if ($page === '') {
  $page = $state['authed'] ? 'home' : (getv('ref') !== '' ? 'register' : 'login');
}

if ($page === 'adminlogin') {
  redirect_admin();
}

if ($page === 'admin' && !is_admin()) {
  $page = 'adminlogin';
}

if (!$state['authed'] && !in_array($page, $authPages, true) && !in_array($page, $publicPages, true) && $page !== 'admin') {
  redirect(getv('ref') !== '' ? 'register' : 'login');
}

if ($state['authed'] && in_array($page, ['login', 'register', 'forgot'], true)) {
  redirect('home');
}

if ($page === 'kycshot') {
  $adminPhone = users_phone(getv('phone'));
  if ($adminPhone !== '' && is_admin()) {
    $user = users_get($adminPhone);
    $kyc = kyc_record(is_array($user) ? admin_user_app($user) : []);
  } else {
    if (empty($state['authed'])) {
      http_response_code(403);
      exit;
    }
    $kyc = kyc_record($state);
  }
  $index = (int)getv('n', '0');
  $file = (string)(($kyc['selfies'][$index] ?? ''));
  $path = kyc_shot_path($file);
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
  <link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 94 73'%3E%3Cpath d='M48.2 7.2 L81.6 65.4' fill='none' stroke='%230b5ef4' stroke-width='23.2' stroke-linecap='round'/%3E%3Cpath d='M29.2 30.4 L42.4 49.2 H16.1 Z' fill='%230b5ef4'/%3E%3Cpath d='M13.1 53.6 L26.4 71.4 H0.8 Z' fill='%230b5ef4'/%3E%3Cpath d='M42.3 53.2 L56.2 71.4 H28.6 Z' fill='%230b5ef4'/%3E%3C/svg%3E" />
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet" />
  <link rel="stylesheet" href="/src/styles.css?v=32" />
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
  <script src="/assets/js/ui.js?v=21"></script>
</body>
</html>
