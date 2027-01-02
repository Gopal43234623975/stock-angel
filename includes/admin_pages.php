<?php

function admin_menu_items() {
  return [
    'dashboard' => 'Dashboard',
    'users' => 'Users',
    'add' => 'Add user',
    'deposits' => 'Deposits',
    'withdrawals' => 'Withdrawals',
    'kyc' => 'KYC requests',
    'trades' => 'Trades',
    'support_bot' => 'Support bot',
    'deposit_bot' => 'Deposit bot',
  ];
}

function admin_status_class($status) {
  if ($status === 'Approved' || $status === 'Successful') return 'ok';
  if ($status === 'Pending') return 'wait';
  return 'bad';
}

function admin_when($ts) {
  $ts = (int)$ts;
  if ($ts <= 0) return 'Unknown time';
  $dt = new DateTime('@' . $ts);
  $dt->setTimezone(new DateTimeZone('Asia/Kolkata'));
  return $dt->format('d M Y, h:i A');
}

function admin_search_query() {
  $query = preg_replace('/\D+/', '', getv('q'));
  if (strlen($query) === 12 && str_starts_with($query, '91')) $query = substr($query, 2);
  return $query;
}

function admin_phone_matches($phone, $query = null) {
  if ($query === null) $query = admin_search_query();
  if ($query === '') return true;
  return str_contains(users_phone($phone), $query);
}

function admin_search_form($view) {
  $query = admin_search_query();
  $clear = $query !== '' ? '<a class="btn small ghost" href="' . h(url('admin', ['view' => $view])) . '">Clear</a>' : '';
  return '<form class="admin-search" method="get" action="index.php">
    <input type="hidden" name="page" value="admin" />
    <input type="hidden" name="view" value="' . h($view) . '" />
    <div class="input"><input name="q" inputmode="numeric" value="' . h($query) . '" placeholder="Search registered number" /></div>
    <button class="btn small" type="submit">Search</button>
    ' . $clear . '
  </form>';
}

function admin_dashboard_view() {
  $stats = admin_stats();
  return '<h1 class="page-title">Dashboard</h1><p class="page-sub">Today is counted in India time</p>
    ' . admin_search_form('users') . '
    <div class="admin-grid">
      <a class="stat" href="' . h(url('admin', ['view' => 'deposits'])) . '"><span class="ico">' . icon('wallet') . '</span><span>Deposits today</span><b>' . inr($stats['today_deposit']) . '</b></a>
      <a class="stat" href="' . h(url('admin', ['view' => 'deposits'])) . '"><span class="ico">' . icon('rupee') . '</span><span>Total deposits</span><b>' . inr($stats['total_deposit']) . '</b></a>
      <a class="stat" href="' . h(url('admin', ['view' => 'users'])) . '"><span class="ico">' . icon('users') . '</span><span>Total registered</span><b>' . (int)$stats['total_users'] . '</b></a>
      <a class="stat" href="' . h(url('admin', ['view' => 'users'])) . '"><span class="ico">' . icon('user') . '</span><span>Registered today</span><b>' . (int)$stats['today_users'] . '</b></a>
      <a class="stat" href="' . h(url('admin', ['view' => 'users'])) . '"><span class="ico">' . icon('user') . '</span><span>Registered yesterday</span><b>' . (int)$stats['yesterday_users'] . '</b></a>
      <a class="stat" href="' . h(url('admin', ['view' => 'withdrawals'])) . '"><span class="ico">' . icon('up') . '</span><span>Pending withdrawals</span><b>' . (int)$stats['pending_withdrawals'] . '</b><small>' . inr($stats['pending_withdraw_amount']) . ' pending</small></a>
      <a class="stat" href="' . h(url('admin', ['view' => 'deposits'])) . '"><span class="ico">' . icon('clock') . '</span><span>Pending deposits</span><b>' . (int)$stats['pending_deposits'] . '</b></a>
      <a class="stat" href="' . h(url('admin', ['view' => 'trades'])) . '"><span class="ico">' . icon('clock') . '</span><span>Running trades</span><b>' . (int)$stats['running_trades'] . '</b></a>
    </div>';
}

function admin_users_view() {
  $html = '<h1 class="page-title">Users</h1>' . admin_search_form('users');
  $users = admin_all_users();
  if (!$users) return $html . '<p class="admin-empty">No users yet</p>';
  uasort($users, function ($a, $b) {
    return ((int)($b['created_at'] ?? 0)) <=> ((int)($a['created_at'] ?? 0));
  });
  $shown = 0;
  foreach ($users as $user) {
    if (!is_array($user)) continue;
    $phone = (string)($user['phone'] ?? '');
    if (!admin_phone_matches($phone)) continue;
    $shown++;
    $app = admin_user_app($user);
    $html .= '<div class="card admin-user"><a href="' . h(url('admin', ['view' => 'user', 'phone' => $phone])) . '">
      <div class="table-row"><b>' . h($user['name'] ?? 'Member') . '</b><span>' . h($phone) . '</span></div>
      <div class="table-row"><b>Balance</b><span>' . inr($app['balance'] ?? 0) . '</span></div>
    </a></div>';
  }
  if ($shown === 0) $html .= '<p class="admin-empty">No user found for this number</p>';
  return $html;
}

function admin_user_view() {
  $phone = users_phone(getv('phone'));
  $user = users_get($phone);
  if (!$user) return '<h1 class="page-title">User</h1><p class="admin-empty">User not found</p>';
  $app = admin_user_app($user);
  $kyc = kyc_status($app);
  $html = '<h1 class="page-title">User details</h1>
    <div class="card admin-detail">
      <div class="admin-kv"><span>Name</span><b>' . h($user['name'] ?? 'Member') . '</b></div>
      <div class="admin-kv"><span>Number</span><b>' . h($phone) . '</b></div>
      <div class="admin-kv"><span>Password</span><b>' . h(admin_password_text($user)) . '</b></div>
      <div class="admin-kv"><span>Email</span><b>' . h(($user['email'] ?? '') !== '' ? $user['email'] : '—') . '</b></div>
      <div class="admin-kv"><span>Balance</span><b>' . inr($app['balance'] ?? 0) . '</b></div>
      <div class="admin-kv"><span>KYC</span><b>' . h(ucfirst($kyc)) . '</b></div>
      <div class="admin-kv"><span>Registered</span><b>' . h(admin_when($user['created_at'] ?? 0)) . '</b></div>
    </div>
    <form class="card admin-detail" method="post" action="index.php">
      <input type="hidden" name="action" value="admin_add_balance" />
      <input type="hidden" name="phone" value="' . h($phone) . '" />
      <label>Add balance</label>
      <div class="input"><input name="amount" inputmode="decimal" placeholder="0" /></div>
      <button class="btn" style="margin-top:14px" type="submit">Add balance</button>
    </form>
    <form class="card admin-detail" method="post" action="index.php">
      <input type="hidden" name="action" value="admin_add_commission" />
      <input type="hidden" name="phone" value="' . h($phone) . '" />
      <label>Add commission</label>
      <div class="input"><input name="amount" inputmode="decimal" placeholder="0" /></div>
      <button class="btn" style="margin-top:14px" type="submit">Add commission</button>
    </form>';
  return $html;
}

function admin_add_user_view() {
  return '<h1 class="page-title">Add user</h1>
    <form class="card" method="post" action="index.php">
      <input type="hidden" name="action" value="admin_create_user" />
      <label>Name</label>
      <div class="input"><input name="newName" placeholder="Full name" /></div>
      <label>Mobile number</label>
      <div class="input"><input name="newMobile" inputmode="numeric" placeholder="10 digit number" /></div>
      <label>Password</label>
      <div class="input"><input name="newPass" placeholder="Password" /></div>
      <button class="btn" style="margin-top:14px" type="submit">Create user</button>
    </form>';
}

function admin_deposits_view() {
  $html = '<h1 class="page-title">Deposits</h1><p class="page-sub">Gateway success is Approved. Pending stays here until paid or reviewed.</p>' . admin_search_form('deposits');
  $rows = admin_collect_deposits();
  if (!$rows) return $html . '<p class="admin-empty">' . (admin_search_query() !== '' ? 'No deposits found for this number' : 'No deposits yet') . '</p>';
  $shown = 0;
  foreach ($rows as $deposit) {
    if (!admin_phone_matches($deposit['phone'] ?? '')) continue;
    $shown++;
    $status = (string)($deposit['status'] ?? 'Pending');
    $html .= '<div class="dep"><div><h3>' . inr($deposit['amount']) . '</h3><p>' . h($deposit['name']) . ' · ' . h($deposit['phone']) . '</p><p>Order ID: ' . h($deposit['id']) . '</p><p>' . h(admin_when($deposit['created_at'])) . '</p></div><span class="status ' . admin_status_class($status) . '">' . h($status) . '</span></div>';
    if ($status === 'Pending') {
      $html .= '<div class="admin-actions">
        <form method="post" action="index.php"><input type="hidden" name="action" value="admin_deposit" /><input type="hidden" name="phone" value="' . h($deposit['phone']) . '" /><input type="hidden" name="id" value="' . h($deposit['id']) . '" /><input type="hidden" name="decision" value="approve" /><button class="btn small" type="submit">Approve</button></form>
        <form method="post" action="index.php"><input type="hidden" name="action" value="admin_deposit" /><input type="hidden" name="phone" value="' . h($deposit['phone']) . '" /><input type="hidden" name="id" value="' . h($deposit['id']) . '" /><input type="hidden" name="decision" value="reject" /><button class="btn small ghost" type="submit">Reject</button></form>
      </div>';
    }
  }
  if ($shown === 0) $html .= '<p class="admin-empty">No deposits found for this number</p>';
  return $html;
}

function admin_withdrawals_view() {
  $html = '<h1 class="page-title">Withdrawals</h1>' . admin_search_form('withdrawals');
  $rows = admin_collect_withdrawals();
  if (!$rows) return $html . '<p class="admin-empty">' . (admin_search_query() !== '' ? 'No withdrawals found for this number' : 'No withdrawals yet') . '</p>';
  $shown = 0;
  foreach ($rows as $row) {
    if (!admin_phone_matches($row['phone'] ?? '')) continue;
    $shown++;
    $status = (string)($row['status'] ?? 'Pending');
    $html .= '<div class="dep wd-card"><div><h3>' . h($row['title']) . '</h3><p>' . h($row['name']) . ' · ' . h($row['phone']) . '</p><p>' . h(($row['method'] ?? '') === 'upi' ? 'UPI ID' : 'Bank Card') . '</p></div><div style="text-align:right"><b>' . inr($row['amount']) . '</b><div><span class="status ' . admin_status_class($status) . '">' . h($status) . '</span></div></div></div>';
    if ($status === 'Pending') {
      $html .= '<div class="admin-actions">
        <form method="post" action="index.php"><input type="hidden" name="action" value="admin_withdraw" /><input type="hidden" name="phone" value="' . h($row['phone']) . '" /><input type="hidden" name="id" value="' . h($row['id']) . '" /><input type="hidden" name="decision" value="approve" /><button class="btn small" type="submit">Approve</button></form>
        <form method="post" action="index.php"><input type="hidden" name="action" value="admin_withdraw" /><input type="hidden" name="phone" value="' . h($row['phone']) . '" /><input type="hidden" name="id" value="' . h($row['id']) . '" /><input type="hidden" name="decision" value="reject" /><button class="btn small ghost" type="submit">Reject</button></form>
      </div>';
    }
  }
  if ($shown === 0) $html .= '<p class="admin-empty">No withdrawals found for this number</p>';
  return $html;
}

function admin_kyc_view() {
  $html = '<h1 class="page-title">KYC requests</h1><p class="page-sub">Paid KYC is verified automatically. Pending requests can be approved or rejected.</p>' . admin_search_form('kyc');
  $rows = admin_collect_kyc();
  if (!$rows) return $html . '<p class="admin-empty">' . (admin_search_query() !== '' ? 'No KYC request found for this number' : 'No KYC requests yet') . '</p>';
  $shown = 0;
  foreach ($rows as $row) {
    if (!admin_phone_matches($row['phone'] ?? '')) continue;
    $shown++;
    $status = (string)($row['status'] ?? 'none');
    $label = $status === 'verified' ? 'Approved' : ($status === 'pending' ? 'Pending' : 'Rejected');
    $html .= '<div class="card admin-detail"><div class="admin-kv"><span>User</span><b>' . h($row['name']) . ' · ' . h($row['phone']) . '</b></div>
      <div class="admin-kv"><span>Email</span><b>' . h($row['email'] !== '' ? $row['email'] : '—') . '</b></div>
      <div class="admin-kv"><span>KYC</span><b>' . h($label) . '</b></div>
      <div class="admin-kv"><span>Payment</span><b>' . h($row['pay_status'] !== '' ? $row['pay_status'] : 'Not started') . '</b></div>
      <div class="admin-kv"><span>Order ID</span><b>' . h($row['order_ref'] !== '' ? $row['order_ref'] : '—') . '</b></div>
      <div class="admin-kv"><span>Submitted</span><b>' . h(admin_when($row['submitted_at'])) . '</b></div>';
    foreach (($row['selfies'] ?? []) as $i => $file) {
      if (kyc_shot_path($file) === '') continue;
      $html .= '<img src="' . h(url('kycshot', ['phone' => $row['phone'], 'n' => $i])) . '" alt="Selfie" style="width:88px;height:88px;object-fit:cover;border-radius:12px;margin:8px 8px 0 0" />';
    }
    if ($status === 'pending') {
      $html .= '<div class="admin-actions" style="margin-top:12px">
        <form method="post" action="index.php"><input type="hidden" name="action" value="admin_kyc" /><input type="hidden" name="phone" value="' . h($row['phone']) . '" /><input type="hidden" name="decision" value="approve" /><button class="btn small" type="submit">Approve</button></form>
        <form method="post" action="index.php"><input type="hidden" name="action" value="admin_kyc" /><input type="hidden" name="phone" value="' . h($row['phone']) . '" /><input type="hidden" name="decision" value="reject" /><button class="btn small ghost" type="submit">Reject</button></form>
      </div>';
    }
    $html .= '</div>';
  }
  if ($shown === 0) $html .= '<p class="admin-empty">No KYC request found for this number</p>';
  return $html;
}

function admin_trades_view() {
  $html = '<h1 class="page-title">Running trades</h1>' . admin_search_form('trades');
  $rows = admin_collect_running_trades();
  if (!$rows) return $html . '<p class="admin-empty">' . (admin_search_query() !== '' ? 'No running trades found for this number' : 'No running trades') . '</p>';
  $shown = 0;
  foreach ($rows as $trade) {
    if (!admin_phone_matches($trade['phone'] ?? '')) continue;
    $shown++;
    $left = !empty($trade['ready']) ? 'Ready to claim' : format_trade_left(max(0, (int)$trade['ends_at'] - time()));
    $html .= '<div class="card admin-detail"><div class="admin-kv"><span>User</span><b>' . h($trade['name']) . ' · ' . h($trade['phone']) . '</b></div>
      <div class="admin-kv"><span>Stock</span><b>' . h($trade['symbol']) . '</b></div>
      <div class="admin-kv"><span>Amount</span><b>' . inr($trade['amount']) . '</b></div>
      <div class="admin-kv"><span>Time left</span><b>' . h($left) . '</b></div>';
    if (empty($trade['ready'])) {
      $html .= '<form method="post" action="index.php" style="margin-top:12px">
        <input type="hidden" name="action" value="admin_bypass_trade" />
        <input type="hidden" name="phone" value="' . h($trade['phone']) . '" />
        <input type="hidden" name="id" value="' . h($trade['id']) . '" />
        <button class="btn" type="submit">Bypass</button>
      </form>';
    } else {
      $html .= '<p class="note">User can claim this trade now</p>';
    }
    $html .= '</div>';
  }
  if ($shown === 0) $html .= '<p class="admin-empty">No running trades found for this number</p>';
  return $html;
}

function admin_bot_view($kind) {
  $cfg = gateway_config();
  $support = $kind !== 'deposit';
  $token = $support ? (string)($cfg['telegram_bot_token'] ?? '') : (string)($cfg['telegram_deposit_bot_token'] ?? '');
  $title = $support ? 'Support bot' : 'Deposit bot';
  $help = $support
    ? 'Update the support bot token here. After changing the bot, open the new bot and send Start.'
    : 'Update the deposit bot token here. After changing the bot, open the new bot and send Start.';
  return '<h1 class="page-title">' . h($title) . '</h1>
    <div class="card admin-detail">
      <div class="admin-kv"><span>Current token</span><b>' . h(admin_mask_secret($token)) . '</b></div>
      <p class="note">' . h($help) . '</p>
    </div>
    <form class="card" method="post" action="index.php">
      <input type="hidden" name="action" value="admin_bot_token" />
      <input type="hidden" name="kind" value="' . ($support ? 'support' : 'deposit') . '" />
      <label>New token</label>
      <div class="input"><input name="botToken" placeholder="Paste bot token" autocomplete="off" /></div>
      <button class="btn" style="margin-top:14px" type="submit">Update token</button>
    </form>';
}

function admin_page() {
  admin_require();
  $view = getv('view', 'dashboard') ?: 'dashboard';
  $menuOpen = getv('menu') === '1';
  $views = [
    'dashboard' => admin_dashboard_view(),
    'users' => admin_users_view(),
    'user' => admin_user_view(),
    'add' => admin_add_user_view(),
    'deposits' => admin_deposits_view(),
    'withdrawals' => admin_withdrawals_view(),
    'kyc' => admin_kyc_view(),
    'trades' => admin_trades_view(),
    'support_bot' => admin_bot_view('support'),
    'deposit_bot' => admin_bot_view('deposit'),
  ];
  $menu = '';
  if ($menuOpen) {
    $menu = '<div class="admin-menu">';
    foreach (admin_menu_items() as $item => $label) {
      $keepSearch = in_array($item, ['users', 'deposits', 'withdrawals', 'kyc', 'trades'], true) ? admin_search_query() : '';
      $menu .= '<a href="' . h(url('admin', ['view' => $item, 'q' => $keepSearch])) . '">' . h($label) . '</a>';
    }
    $menu .= '<a href="' . h(url('home')) . '">Back to app</a>
      <form method="post" action="index.php"><input type="hidden" name="action" value="admin_logout" /><button type="submit">Log out</button></form></div>';
  }
  $body = $views[$view] ?? $views['dashboard'];
  $menuView = isset($views[$view]) ? $view : 'dashboard';
  $menuLink = $menuOpen ? url('admin', ['view' => $menuView, 'phone' => getv('phone'), 'q' => admin_search_query()]) : url('admin', ['view' => $menuView, 'phone' => getv('phone'), 'q' => admin_search_query(), 'menu' => '1']);
  return '<div class="head"><div class="head-row">
      <div class="brand">' . logo(32) . '<div><b>Stock <em>Angel</em></b><small>Admin Panel</small></div></div>
      <a class="icon-btn" href="' . h($menuLink) . '" aria-label="Menu">' . icon('menu') . '</a>
    </div></div>
    <main class="page">' . $body . '</main>' . $menu;
}
