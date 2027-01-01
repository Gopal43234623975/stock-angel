<?php

function stock_card($stock) {
  $up = $stock['change'] >= 0;
  $series = implode(',', array_map(function ($n) { return number_format((float)$n, 4, '.', ''); }, $stock['series']));
  return '<article class="scard" data-spark-live="1" data-base="' . h($stock['price']) . '" data-up="' . ($up ? '1' : '0') . '" data-change="' . h($stock['change']) . '" data-series="' . h($series) . '">
    <div class="scard-top">' . mark($stock) . '<span class="pill ' . ($up ? 'up' : 'down') . '" data-spark-pct="1">' . pct($stock['change']) . '</span></div>
    <div class="scard-body">
      <h3>' . h($stock['name']) . '</h3>
      <p class="sym">' . h($stock['symbol']) . '</p>
      <div class="price">' . inr($stock['price']) . '</div>
    </div>
    <div class="spark" data-spark-chart="1">' . spark($stock['series'], $up, 'sp-' . $stock['symbol'], true) . '</div>
    <div class="scard-actions">
      <a href="' . h(url('stocks', ['view' => $stock['symbol'], 'sector' => getv('sector', 'all'), 'q' => getv('q')])) . '">View ›</a>
      <a class="buy" href="' . h(url('stocks', ['buy' => $stock['symbol'], 'sector' => getv('sector', 'all'), 'q' => getv('q')])) . '">Buy</a>
    </div>
  </article>';
}

function trade_card($trade, $kind) {
  $stock = stock_by_symbol($trade['symbol']);
  if (!$stock) return '';
  $running = $kind === 'running';
  $ready = $running && !empty($trade['ready']);
  $open = $running ? '' : ' data-profit="' . h(url('trades', ['tab' => 'completed', 'profit' => $trade['symbol'], 'amount' => $trade['amount'], 'id' => $trade['id'] ?? ''])) . '"';
  $timer = $running && !$ready ? ' data-trade-end="' . h($trade['ends_at'] ?? '') . '" data-trade-start="' . h($trade['started_at'] ?? '') . '"' : '';
  $foot = $running
    ? '<div class="trade-foot"><span>' . icon('clock') . ' Time left</span><b class="green" style="color:var(--blue)" data-trade-left="1">' . h($trade['left']) . '</b></div>
       <div class="bar"><i data-trade-bar="1" style="width:' . round(($trade['progress'] ?? 0) * 100) . '%"></i></div>
       <div class="trade-foot"><span>' . icon('clock') . ' Returns on<br><b>' . h($trade['returns_on']) . '</b></span><span class="pill up">+' . inr($trade['profit']) . '</span></div>'
      . ($ready ? '<form method="post" action="index.php"><input type="hidden" name="action" value="claim_trade" /><input type="hidden" name="trade_id" value="' . h($trade['id'] ?? '') . '" /><button class="claim-btn" type="submit">Claim</button></form>' : '')
    : '<div class="trade-foot"><span class="green">' . icon('check') . ' Successfully received</span><span>in ' . h($trade['duration']) . '</span></div>
       <div class="bar done"><i></i></div>
       <div class="trade-foot"><span>Credited on<br><b>' . h($trade['credited']) . '</b></span><span class="pill up">+' . inr($trade['profit']) . '</span></div>';
  return '<article class="trade"' . $open . $timer . '>
    <div class="trade-head">
      ' . mark($stock) . '
      <div>
        <h3>' . h($stock['name']) . '</h3>
        <p>' . h($stock['symbol']) . ' · ' . h($trade['duration']) . ' · +' . round($trade['rate'] * 100) . '%</p>
      </div>
      <span class="pill up">' . ($ready ? 'Ready' : ($running ? 'Running' : 'Completed')) . '</span>
    </div>
    <div class="flow">
      <div><span>Invested</span><b>' . inr($trade['amount']) . '</b></div>
      <div class="flow-mid"><i></i><em>→</em></div>
      <div class="right"><span>' . ($running ? 'You receive' : 'Received') . '</span><b class="green">' . inr($trade['receive']) . '</b></div>
    </div>
    ' . $foot . '
  </article>';
}

function hist_icon($type) {
  if ($type === 'withdrawal') return '<span class="ico" style="background:#fdecec;color:#ef4444">' . icon('up') . '</span>';
  if ($type === 'claim') return '<span class="ico" style="background:#e8f8ee;color:#16a34a">' . icon('trophy') . '</span>';
  if ($type === 'purchase') return '<span class="ico" style="background:#eaf0ff;color:#3d6bff">' . icon('cart') . '</span>';
  return '<span class="ico" style="background:#eaf0ff;color:#3d6bff">' . icon('download') . '</span>';
}

function page_login() {
  return '<div class="frame"><div class="auth">
    <div class="auth-logo">' . logo(64) . '</div>
    <h1>Stock <em>Angel</em></h1>
    <p class="lead-copy">Please login to continue.</p>
    <form method="post" action="index.php">
      <input type="hidden" name="action" value="login" />
      <label>Mobile Number</label>
      ' . input_row('loginMobile', 'Mobile Number', 'phone', 'tel') . '
      <label>Password</label>
      ' . input_row('loginPass', 'Password', 'lock', 'password') . '
      <div style="text-align:right;margin-top:10px"><a class="linkish" href="' . h(url('forgot')) . '">Forgot password?</a></div>
      <button class="btn" style="margin-top:16px" type="submit">Login ›</button>
    </form>
    <hr class="rule" />
    <p class="foot-note">Don\'t have an account? <a class="linkish" href="' . h(url('register')) . '">Register</a></p>
    <a class="privacy-line" href="' . h(url('privacy')) . '">' . icon('shield') . ' Privacy & Security</a>
  </div></div>';
}

function page_register() {
  $state = app_state();
  $draft = register_draft();
  $errors = register_errors();
  return '<div class="frame"><div class="auth">
    <div class="reg-head">
      <div class="brand-stack">' . logo(36) . '<span>Stock<br><em>Angel</em></span></div>
      <h1>Register</h1>
    </div>
    <form method="post" action="index.php">
      <label>Full Name</label>
      ' . input_row('regName', 'Full Name', 'user', 'text', $draft['name']) . '
      ' . field_error($errors, 'name') . '
      <label>Mobile Number</label>
      ' . input_row('regMobile', 'Mobile Number', 'phone', 'tel', $draft['phone']) . '
      ' . field_error($errors, 'phone') . '
      <label>OTP</label>
      <div class="input">
        <span class="lead">' . icon('key') . '</span>
        <input name="regOtp" inputmode="numeric" placeholder="6-digit OTP" value="' . h($draft['otp']) . '" />
        <button class="otp-btn" type="submit" name="action" value="send_otp">' . ($state['otp_sent'] ? 'Sent' : 'Send OTP') . '</button>
      </div>
      ' . field_error($errors, 'otp') . '
      <div class="split">
        <div><label>Create Password</label>' . input_row('regPass', 'Create', 'lock', 'password', $draft['pass']) . field_error($errors, 'pass') . '</div>
        <div><label>Confirm Password</label>' . input_row('regPass2', 'Confirm', 'lock', 'password', $draft['pass2']) . field_error($errors, 'pass2') . '</div>
      </div>
      <label class="agree"><input type="checkbox" name="agree" value="1" checked /> I agree to <a class="linkish" href="' . h(url('terms')) . '">Terms & Conditions</a></label>
      ' . field_error($errors, 'agree') . '
      <button class="btn" type="submit" name="action" value="register">Register ›</button>
    </form>
    <hr class="rule" />
    <p class="foot-note">Already have an account? <a class="linkish" href="' . h(url('login')) . '">Login</a></p>
    <a class="privacy-line" href="' . h(url('privacy')) . '">' . icon('shield') . ' Privacy & Security</a>
  </div></div>';
}

function page_forgot() {
  return '<div class="frame"><div class="auth">
    <div class="auth-logo">' . logo(56) . '</div>
    <h1>Forgot password</h1>
    <p class="lead-copy">Reset with your mobile number.</p>
    <form method="post" action="index.php">
      <input type="hidden" name="action" value="reset_pass" />
      <label>Mobile Number</label>
      ' . input_row('forgotMobile', 'Mobile Number', 'phone', 'tel') . '
      <label>New Password</label>
      ' . input_row('forgotPass', 'New Password', 'lock', 'password') . '
      <button class="btn" style="margin-top:16px" type="submit">Reset password</button>
    </form>
    <p class="foot-note"><a class="linkish" href="' . h(url('login')) . '">Back to Login</a></p>
  </div></div>';
}

function page_home() {
  global $BANNERS, $SECTORS;
  $state = app_state();
  $slides = '';
  $dots = '';
  foreach ($BANNERS as $i => $banner) {
    $slides .= '<a class="banner-slide ' . ($i === 0 ? 'on' : '') . '" href="' . h(url($banner['page'])) . '" data-banner="' . $i . '"><img src="' . h($banner['src']) . '" alt="' . h($banner['alt']) . '" /></a>';
    $dots .= '<button type="button" class="' . ($i === 0 ? 'on' : '') . '" data-banner-dot="' . $i . '" aria-label="Banner ' . ($i + 1) . '"></button>';
  }
  $sectors = '';
  foreach ($SECTORS as $sector) {
    $sectors .= '<a class="sector" href="' . h(url('stocks', ['sector' => $sector['id']])) . '" data-sector-live data-change="' . h($sector['change']) . '"><span class="ico">' . sector_icon($sector['id']) . '</span><b>' . h($sector['name']) . '</b><small data-sector-pct>↗ ' . pct($sector['change']) . '</small></a>';
  }
  $trending = '';
  foreach (['HDFCBANK', 'LT', 'MARUTI', 'AXISBANK', 'SBIN'] as $symbol) {
    $stock = stock_by_symbol($symbol);
    $series = implode(',', array_map(function ($n) { return number_format((float)$n, 4, '.', ''); }, $stock['series']));
    $trending .= '<a class="trend" href="' . h(url('stocks', ['view' => $stock['symbol']])) . '" data-trend-live data-base="' . h($stock['price']) . '" data-price="' . h($stock['price']) . '" data-change="' . h($stock['change']) . '" data-series="' . h($series) . '">
      ' . mark($stock) . '
      <div><h3>' . h($stock['name']) . '</h3><p class="sym">' . h($stock['symbol']) . '</p></div>
      <div class="trend-chart" data-trend-chart>' . spark($stock['series'], $stock['change'] >= 0, 'tr-' . $stock['symbol']) . '</div>
      <div class="right"><b data-trend-price>' . inr($stock['price']) . '</b><span class="pill ' . ($stock['change'] >= 0 ? 'up' : 'down') . '" data-trend-pct>' . pct($stock['change']) . '</span></div>
    </a>';
  }
  return topbar() . '
    <main class="page with-nav">
      <section class="banner-slider" id="banner-slider" aria-label="Promotions">
        ' . $slides . '
        <div class="banner-dots">' . $dots . '</div>
      </section>
      <section class="balance">
        ' . watermark() . '
        <div class="label">Total Balance</div>
        <div class="big">' . inr($state['balance']) . '</div>
        <div class="grid2">
          <div class="mini"><span>Available</span><b>' . inr($state['balance']) . '</b></div>
          <div class="mini"><span>Total Investment</span><b>' . inr($state['invested']) . '</b></div>
          <div class="mini"><span>Returns</span><b class="green">+' . inr($state['returns']) . '</b></div>
          <div class="mini"><span>Stocks</span><b>' . (int)$state['stocks_held'] . '</b></div>
        </div>
      </section>
      <h2 class="section-title">Explore Sectors</h2>
      <div class="sectors">' . $sectors . '</div>
      <h2 class="section-title">Trending Stocks</h2>
      ' . $trending . '
    </main>' . nav('home');
}

function page_stocks() {
  global $SECTORS;
  $q = getv('q');
  $sector = getv('sector', 'all') ?: 'all';
  $list = filtered_stocks($q, $sector);
  $chips = '<a class="chip ' . ($sector === 'all' ? 'on' : '') . '" href="' . h(url('stocks', ['q' => $q])) . '">All Stocks</a>';
  $chipSectors = $SECTORS;
  $chipSectors[] = ['id' => 'Consumer', 'name' => 'Consumer'];
  foreach ($chipSectors as $item) {
    $label = $item['id'] === 'Information Technology' ? 'Information Technology' : $item['name'];
    $chips .= '<a class="chip ' . ($sector === $item['id'] ? 'on' : '') . '" href="' . h(url('stocks', ['sector' => $item['id'], 'q' => $q])) . '">' . h($label) . '</a>';
  }
  $cards = '';
  foreach ($list as $stock) $cards .= stock_card($stock);
  return page_candles() . topbar() . '
    <main class="page with-nav">
      <form class="search" method="get" action="index.php" id="stock-search-form">
        ' . icon('search') . '
        <input type="hidden" name="page" value="stocks" />
        <input type="hidden" name="sector" value="' . h($sector) . '" />
        <input id="stock-search" name="q" placeholder="Search company, symbol or sector" value="' . h($q) . '" />
      </form>
      <div class="chips">' . $chips . '</div>
      <div class="count" id="result-count">' . count($list) . ' results</div>
      <div class="grid" id="stock-grid">' . $cards . '</div>
    </main>' . nav('stocks');
}

function page_trades() {
  $state = app_state();
  $tab = getv('tab', 'running') === 'completed' ? 'completed' : 'running';
  $list = $tab === 'running' ? $state['running'] : $state['completed'];
  $cards = '';
  foreach ($list as $trade) $cards .= trade_card($trade, $tab);
  if (!$cards) {
    $cards = '<div class="empty"><div class="orb">' . icon('swap') . '</div><h3>No trades yet. Explore the market to start.</h3><a class="btn small" href="' . h(url('stocks')) . '">Explore market</a></div>';
  }
  return page_candles() . topbar() . '
    <main class="page with-nav">
      <h1 class="page-title">Trades</h1>
      <p class="page-sub">Your stock history</p>
      <div class="seg">
        <a class="' . ($tab === 'running' ? 'on' : '') . '" href="' . h(url('trades', ['tab' => 'running'])) . '">' . icon('clock') . ' Running <span class="count-pill">' . count($state['running']) . '</span></a>
        <a class="' . ($tab === 'completed' ? 'on' : '') . '" href="' . h(url('trades', ['tab' => 'completed'])) . '">' . icon('check') . ' Completed <span class="count-pill">' . count($state['completed']) . '</span></a>
      </div>
      ' . $cards . '
    </main>' . nav('trades');
}

function page_wallet() {
  $state = app_state();
  $tab = getv('tab', 'all') ?: 'all';
  $tabs = [['all', 'All'], ['deposit', 'Deposits'], ['withdrawal', 'Withdrawals'], ['purchase', 'Purchases'], ['claim', 'Claims']];
  $chips = '';
  foreach ($tabs as [$id, $label]) {
    $chips .= '<a class="chip ' . ($tab === $id ? 'on' : '') . '" href="' . h(url('wallet', ['tab' => $id])) . '">' . $label . '</a>';
  }
  $rows = '';
  foreach ($state['wallet'] as $row) {
    if ($tab !== 'all' && $row['type'] !== $tab) continue;
    $created = (int)($row['created_at'] ?? 0);
    $ago = $created ? ' data-ago="' . $created . '" data-ago-prefix="' . h(wallet_meta_prefix($row)) . '"' : '';
    $rows .= '<div class="hist">' . hist_icon($row['type']) . '<div><h3>' . h($row['title']) . '</h3><p' . $ago . '>' . h(wallet_meta_text($row)) . '</p></div><div class="amt ' . ($row['amount'] < 0 ? '' : 'green') . '">' . inr($row['amount'], true) . '</div></div>';
  }
  if ($rows === '') $rows = '<p class="muted">No history in this filter.</p>';
  return topbar() . '
    <main class="page with-nav">
      <h1 class="page-title">Wallet</h1>
      <section class="balance">
        ' . watermark() . '
        <div class="label">Total Balance</div>
        <div class="big">' . inr($state['balance']) . '</div>
        <div class="wallet-actions">
          <a class="btn" href="' . h(url('deposit')) . '">' . icon('plus') . ' Add Funds</a>
          <a class="btn ghost" href="' . h(kyc_is_verified($state) ? url('withdraw') : url('wallet', ['kyc' => '1'])) . '">' . icon('up') . ' Withdraw</a>
        </div>
      </section>
      <h2 class="section-title">History</h2>
      <div class="chips">' . $chips . '</div>
      ' . $rows . '
    </main>' . nav('wallet');
}

function page_deposit() {
  global $AMOUNTS;
  $state = app_state();
  $amount = getv('amount', '0');
  $quick = '';
  foreach ($AMOUNTS as $n) {
    $quick .= '<a class="' . ((float)$amount === (float)$n ? 'on' : '') . '" href="' . h(url('deposit', ['amount' => $n])) . '">₹' . number_format($n) . '</a>';
  }
  $history = '';
  foreach ($state['deposits'] as $deposit) {
    $status = $deposit['status'] === 'Approved' ? 'ok' : ($deposit['status'] === 'Pending' ? 'wait' : 'bad');
    $when = !empty($deposit['created_at']) ? relative_time($deposit['created_at']) : $deposit['date'];
    $expire = (!empty($deposit['gateway']) && ($deposit['status'] ?? '') === 'Pending' && !empty($deposit['created_at']))
      ? ' data-deposit-expire="' . ((int)$deposit['created_at'] + 300) . '"'
      : '';
    $history .= '<div class="dep"' . $expire . '><div><h3>' . inr($deposit['amount']) . '</h3><p>' . h($when) . '</p><p>Order ID: ' . h($deposit['id']) . '</p></div><span class="status ' . $status . '" data-deposit-status="1">' . h($deposit['status']) . '</span></div>';
  }
  $soft = ((float)$amount > 0) ? '' : 'soft';
  return topbar(['back' => 'wallet', 'title' => 'Deposit']) . '
    <main class="page with-nav">
      <div class="upi-head"><div><h2 style="margin:8px 0 2px">Pay via UPI</h2><p class="note">Add funds to your wallet</p></div><div class="upi-mark">UPI ▶</div></div>
      <form method="post" action="index.php">
        <input type="hidden" name="action" value="pay" />
        <label>Enter amount</label>
        <div class="amount-box"><b>₹</b><input name="depositAmount" inputmode="decimal" value="' . h($amount) . '" /></div>
        <div class="quick">' . $quick . '</div>
        <button class="btn ' . $soft . '" type="submit">UPI ▶ Pay via UPI ↗</button>
      </form>
      <p class="hint">' . icon('shield') . ' Your wallet is credited once payment is confirmed.</p>
      <h2 class="section-title">Deposit History</h2>
      <div data-deposit-history="1" data-has-pending="' . (preg_match('/data-deposit-expire=/', $history) ? '1' : '0') . '">
      ' . $history . '
      </div>
    </main>' . nav('deposit');
}

function page_withdraw() {
  $state = app_state();
  if (!kyc_is_verified($state)) {
    redirect('wallet', ['kyc' => '1']);
  }
  $tab = getv('tab', 'bank') === 'upi' ? 'upi' : 'bank';
  $bank = $tab === 'bank';
  $fields = $bank ? '
        <label>Account holder name</label><div class="input"><input name="wdHolder" value="' . h($state['payout']['holder']) . '" /></div>
        <label>Bank name</label><div class="input"><input name="wdBank" value="' . h($state['payout']['bank']) . '" /></div>
        <div class="split">
          <div><label>Account number</label><div class="input"><input name="wdAccount" value="' . h($state['payout']['account']) . '" /></div></div>
          <div><label>Confirm number</label><div class="input"><input name="wdConfirm" value="' . h($state['payout']['confirm']) . '" /></div></div>
        </div>
        <label>IFSC code</label><div class="input"><input name="wdIfsc" placeholder="HDFC0001234" value="' . h($state['payout']['ifsc']) . '" /></div>'
    : '<label>UPI ID</label><div class="input"><input name="wdUpi" placeholder="name@okaxis" value="' . h($state['payout']['upi']) . '" /></div>';
  $history = '';
  foreach ($state['withdrawals'] as $row) {
    if (($row['method'] ?? '') !== $tab) continue;
    $status = $row['status'] ?? 'Pending';
    $class = $status === 'Pending' ? 'wait' : ($status === 'Rejected' ? 'bad' : 'ok');
    $when = !empty($row['created_at']) ? relative_time($row['created_at']) : $row['date'];
    $history .= '<div class="dep wd-card"><div><h3>' . h($row['title']) . '</h3><p>' . h($when) . '</p></div><div style="text-align:right"><b>' . inr($row['amount']) . '</b><div><span class="status ' . $class . '">' . h($status) . '</span></div></div></div>';
  }
  if ($history === '') $history = '<p class="muted">No withdrawal history yet.</p>';
  return topbar(['variant' => 'inline', 'title' => 'Withdraw', 'sub' => $bank ? 'Add your bank details to withdraw money.' : 'Enter your UPI ID to withdraw money.']) . '
    <main class="page with-nav withdraw-page">
      <div class="tabs2">
        <a class="' . ($bank ? 'on' : '') . '" href="' . h(url('withdraw', ['tab' => 'bank'])) . '">' . icon('bank') . ' Bank Card</a>
        <a class="' . (!$bank ? 'on' : '') . '" href="' . h(url('withdraw', ['tab' => 'upi'])) . '">' . icon('phone') . ' UPI ID</a>
      </div>
      <form method="post" action="index.php">
        <input type="hidden" name="action" value="withdraw" />
        <input type="hidden" name="tab" value="' . h($tab) . '" />
        <label>Enter amount</label>
        <div class="input"><span>₹</span><input name="withdrawAmount" inputmode="decimal" value="0" /></div>
        <p class="note">Minimum ₹400 · Available ' . inr($state['balance']) . '</p>
        ' . $fields . '
        <button class="btn withdraw-btn" style="margin-top:16px" type="submit">Withdraw</button>
      </form>
      <p class="foot-note"><a class="linkish" href="' . h(url('wallet')) . '">← Back</a></p>
      <h2 class="section-title">Withdrawal History</h2>
      ' . $history . '
    </main>' . nav('withdraw');
}

function page_profile() {
  $state = app_state();
  return topbar() . '
    <main class="page with-nav profile-page">
      <div class="profile-hero">
        <div class="avatar">' . icon('user') . '<span class="cam">' . icon('camera') . '</span></div>
        <div class="profile-id"><h2>' . h($state['profile']['name']) . '</h2><p>+91 ' . h($state['profile']['phone']) . '</p></div>
        <a class="edit-round" href="' . h(url('details')) . '" aria-label="Edit profile">' . icon('pencil') . '</a>
      </div>
      <div class="menu">
        ' . menu_item('details', 'user', 'Profile', 'Name, email & password') . '
        ' . menu_item('payout', 'wallet', 'Payout Method', 'Bank details & UPI ID for withdrawals') . '
        ' . menu_item('refer', 'gift', 'Refer & Earn', 'Get 10% when a friend deposits') . '
        <form method="post" action="index.php">
          <input type="hidden" name="action" value="toggle_sound" />
          <input type="hidden" name="back" value="profile" />
          <button type="submit"><span class="ico">' . icon('sound') . '</span><span><h3>Click Sounds</h3><p>' . ($state['sounds'] ? 'On' : 'Off') . '</p></span><span class="switch ' . ($state['sounds'] ? 'on' : '') . '"><i></i></span></button>
        </form>
      </div>
      <div class="group-label">HELP & INFO</div>
      <div class="menu">
        ' . menu_item('help', 'help', 'Help Center & FAQ', '') . '
        ' . menu_item('support', 'headset', 'Support', '') . '
        ' . menu_item('terms', 'file', 'Terms & Conditions', '') . '
        ' . menu_item('privacy', 'shield', 'Privacy Policy', '') . '
        ' . menu_item('about', 'info', 'About Us', '') . '
      </div>
      <form method="post" action="index.php">
        <input type="hidden" name="action" value="logout" />
        <button class="logout" type="submit">' . icon('logout') . ' Log Out</button>
      </form>
    </main>' . nav('profile');
}

function page_details() {
  $state = app_state();
  return topbar(['back' => 'profile', 'title' => 'Personal Details', 'actions' => false]) . '
    <main class="page with-nav">
      <div class="center" style="margin:8px 0 14px"><div class="avatar" style="margin:0 auto">' . icon('user') . '<span class="cam">' . icon('camera') . '</span></div></div>
      <form class="card" method="post" action="index.php">
        <input type="hidden" name="action" value="save_profile" />
        <label>Full name</label><div class="input"><input name="profileName" value="' . h($state['profile']['name']) . '" /></div>
        <label>Mobile number</label><div class="input locked"><input value="' . h($state['profile']['phone']) . '" disabled /><span>' . icon('lock') . '</span></div>
        <label>Email <span class="muted">(optional)</span></label><div class="input"><input name="profileEmail" placeholder="you@example.com" value="' . h($state['profile']['email']) . '" /></div>
        <button class="btn" style="margin-top:14px" type="submit">Save Changes</button>
      </form>
      <div class="menu" style="margin-top:12px">
        ' . menu_item('password', 'key', 'Change Password', '') . '
        ' . (kyc_option_visible($state) ? menu_item('kyc', 'shield', 'KYC Verification', '', kyc_status_html()) : '') . '
      </div>
    </main>' . nav('details');
}

function page_password() {
  return topbar(['back' => 'details', 'title' => 'Change Password']) . '
    <main class="page with-nav">
      <div class="center"><div class="big-icon">' . icon('key') . '</div><h2>Create a new password</h2><p class="muted">Enter your new password twice. Use 8–72 characters.</p></div>
      <form class="card" method="post" action="index.php">
        <input type="hidden" name="action" value="save_password" />
        <label>New Password</label>' . input_row('newPass', '', 'lock', 'password') . '
        <label>Confirm New Password</label>' . input_row('newPass2', '', 'lock', 'password') . '
        <button class="btn" style="margin-top:14px" type="submit">Save Changes</button>
      </form>
    </main>' . nav('password');
}

function page_payout() {
  $state = app_state();
  $p = $state['payout'];
  return topbar(['back' => 'profile', 'title' => 'Payment Methods']) . '
    <main class="page with-nav">
      <p class="page-sub">Saved details fill in automatically when you withdraw.</p>
      <form method="post" action="index.php">
        <input type="hidden" name="action" value="save_payout" />
        <div class="card">
          <h3 style="margin-top:0">' . icon('bank') . ' Bank details</h3>
          <label>Account holder name</label><div class="input"><input name="payHolder" value="' . h($p['holder']) . '" /></div>
          <label>Bank name</label><div class="input"><input name="payBank" value="' . h($p['bank']) . '" /></div>
          <label>Account number</label><div class="input"><input name="payAccount" value="' . h($p['account']) . '" /></div>
          <label>Confirm account number</label><div class="input"><input name="payConfirm" value="' . h($p['confirm']) . '" /></div>
          <label>IFSC code</label><div class="input"><input name="payIfsc" placeholder="HDFC0001234" value="' . h($p['ifsc']) . '" /></div>
        </div>
        <div class="card" style="margin-top:12px">
          <h3 style="margin-top:0">' . icon('phone') . ' UPI ID</h3>
          <label>UPI ID</label><div class="input"><input name="payUpi" placeholder="name@okaxis" value="' . h($p['upi']) . '" /></div>
        </div>
        <button class="btn" style="margin-top:14px" type="submit">Save Details</button>
      </form>
    </main>' . nav('payout');
}

function page_refer() {
  $state = app_state();
  $info = referral_page_data((string)($state['profile']['phone'] ?? ''));
  $members = '';
  foreach ($info['members'] as $member) {
    $members .= '<div class="member"><b>' . h($member['name']) . '</b><span style="color:var(--blue);font-weight:700">' . inr($member['commission']) . '</span></div>';
  }
  return topbar(['back' => 'profile', 'title' => 'Refer & Earn']) . '
    <main class="page with-nav">
      <div class="card ref-card">
        <div class="orb">' . icon('users') . '</div>
        <h2>Invite your friends to earn money</h2>
        <p class="muted">Your invite code</p>
        <div class="ref-code">' . h($info['code']) . '</div>
        <div class="ref-link">' . h($info['link']) . '</div>
        <div class="ref-actions">
          <button class="btn ghost" type="button" data-copy-ref="' . h($info['link']) . '">' . icon('copy') . ' Copy Link</button>
          <button class="btn" type="button" data-share-ref="' . h($info['link']) . '">' . icon('share') . ' Share</button>
        </div>
      </div>
      <h2 class="section-title">Your Members (' . count($info['members']) . ')</h2>
      <div class="member-head"><span>Name</span><span>Total Commission</span></div>
      ' . $members . '
    </main>' . nav('refer');
}

function page_help() {
  global $FAQS;
  $open = getv('faq', '-1');
  $items = '';
  foreach ($FAQS as $i => $item) {
    $next = ((string)$open === (string)$i) ? '-1' : (string)$i;
    $items .= '<a class="faq-q" href="' . h(url('help', ['faq' => $next === '-1' ? null : $next])) . '"><span>' . h($item[0]) . '</span>' . icon('chev') . '</a>';
    if ((string)$open === (string)$i) $items .= '<div class="faq-a">' . h($item[1]) . '</div>';
  }
  return topbar() . '
    <main class="page with-nav">
      <h1 class="page-title">Help Center & FAQ</h1>
      <p class="page-sub">' . icon('help') . ' Common Questions</p>
      <div class="faq-card">' . $items . '</div>
      <a class="btn ghost" style="margin-top:14px" href="' . h(url('profile')) . '">← Back</a>
    </main>' . nav('help');
}

function page_support() {
  $state = app_state();
  $topics = [
    ['Deposit problem', 'download'],
    ['Withdraw problem', 'up'],
    ['Investment problem', 'chart'],
    ['Stock problem', 'chart'],
    ['Account problem', 'user'],
    ['Other', 'help'],
  ];
  $grid = '';
  foreach ($topics as [$label, $ic]) {
    $grid .= '<a href="' . h(url('ticket', ['topic' => $label])) . '"><span class="ico">' . icon($ic) . '</span><span>' . h($label) . '</span><span class="chev">' . icon('chev') . '</span></a>';
  }
  $tickets = '';
  foreach (ticket_for_phone((string)($state['profile']['phone'] ?? '')) as $ticket) {
    $tickets .= '<a class="hist" href="' . h(url('thread', ['id' => $ticket['id']])) . '" style="width:100%;text-align:left"><div><h3>' . h($ticket['topic']) . ' <span class="pill up">' . h($ticket['status']) . '</span></h3><p>' . h($ticket['topic']) . '</p><p>' . h($ticket['id']) . ' · ' . h($ticket['date']) . '</p></div><span class="chev">' . icon('chev') . '</span></a>';
  }
  return topbar(['back' => 'profile', 'title' => 'Support']) . '
    <main class="page with-nav">
      <h2 class="section-title">Raise a Ticket</h2>
      <div class="support-grid">' . $grid . '</div>
      <a class="telegram" href="' . h(telegram_support_url()) . '" target="_blank" rel="noreferrer">' . icon('send') . ' Telegram support</a>
      <h2 class="section-title">My Tickets</h2>
      ' . $tickets . '
    </main>' . nav('support');
}

function page_ticket() {
  $topic = getv('topic', 'Other') ?: 'Other';
  return topbar(['back' => 'support', 'title' => $topic]) . '
    <main class="page with-nav">
      <form class="card" method="post" action="index.php" enctype="multipart/form-data">
        <input type="hidden" name="action" value="submit_ticket" />
        <input type="hidden" name="topic" value="' . h($topic) . '" />
        <label>Describe the problem</label>
        <div class="input"><textarea name="ticketMsg" placeholder="Write what happened"></textarea></div>
        <label>Attach screenshots</label>
        <div class="shot-grid">
          <label class="shot-box"><input type="file" name="screenshots[]" accept="image/png,image/jpeg,image/webp" data-shot-preview="1" /><span>Photo 1</span></label>
          <label class="shot-box"><input type="file" name="screenshots[]" accept="image/png,image/jpeg,image/webp" data-shot-preview="1" /><span>Photo 2</span></label>
        </div>
        <button class="btn" style="margin-top:14px" type="submit">Submit ticket</button>
      </form>
    </main>' . nav('ticket');
}

function page_thread() {
  $state = app_state();
  $ticket = ticket_get(getv('id'), (string)($state['profile']['phone'] ?? ''));
  if (!$ticket) {
    return topbar(['back' => 'support', 'title' => 'Support']) . '
      <main class="page with-nav"><div class="thread"><p>Ticket not found.</p></div></main>' . nav('thread');
  }
  $replies = '';
  foreach ($ticket['replies'] as $reply) {
    $when = !empty($reply['created_at']) ? date('d M Y \a\t h:i A', (int)$reply['created_at']) : 'Replied';
    $replies .= '<div class="thread reply"><small>Support · ' . h($when) . '</small><p>' . h($reply['message'] ?? '') . '</p></div>';
  }
  if ($replies === '') {
    $replies = '<div class="thread reply"><small>Support</small><p>No reply yet. Support will answer on this ticket.</p></div>';
  }
  $shots = '';
  foreach (($ticket['screenshots'] ?? []) as $i => $file) {
    if (ticket_shot_path($file) === '') continue;
    $shots .= '<img src="' . h(url('ticketshot', ['id' => $ticket['id'], 'n' => $i])) . '" alt="Screenshot ' . ((int)$i + 1) . '" />';
  }
  if ($shots !== '') $shots = '<div class="thread-shots">' . $shots . '</div>';
  return topbar(['back' => 'support', 'title' => $ticket['topic']]) . '
    <main class="page with-nav">
      <div class="thread"><small>' . h($ticket['id']) . ' · ' . h($ticket['date']) . '</small><p>' . h($ticket['message']) . '</p>' . $shots . '</div>
      ' . $replies . '
    </main>' . nav('thread');
}

function page_simple($page, $title, $items) {
  return topbar() . '<main class="page with-nav"><h1 class="page-title">' . h($title) . '</h1>' . legal_list($items) . '</main>' . nav($page);
}

function page_kyc() {
  $state = app_state();
  if (!kyc_option_visible($state)) {
    redirect('details');
  }
  $kyc = kyc_record($state);
  $status = kyc_status($state);
  $back = 'details';
  if ($status === 'verified') {
    $shots = '';
    foreach (($kyc['selfies'] ?? []) as $i => $file) {
      if (kyc_shot_path($file) === '') continue;
      $shots .= '<img src="' . h(url('kycshot', ['n' => $i])) . '" alt="Selfie ' . ((int)$i + 1) . '" />';
    }
    return topbar(['back' => $back, 'title' => 'KYC Verification']) . '
      <main class="page with-nav">
        <div class="kyc-alert ok"><b>KYC verified</b><p>Your identity is verified. Withdrawals can be processed to your own bank or UPI.</p></div>
        <div class="card">
          <label>Full name (as on PAN)</label><div class="input locked"><input value="' . h($kyc['name']) . '" disabled /></div>
          <label>Mobile number</label><div class="input locked"><input value="' . h($kyc['phone']) . '" disabled /></div>
          <label>Email</label><div class="input locked"><input value="' . h($kyc['email']) . '" disabled /></div>
          ' . ($shots !== '' ? '<div class="kyc-shots">' . $shots . '</div>' : '') . '
        </div>
      </main>' . nav('kyc');
  }
  if ($status === 'pending') {
    return topbar(['back' => $back, 'title' => 'KYC Verification']) . '
      <main class="page with-nav">
        <div class="kyc-alert wait"><b>KYC pending</b><p>Details saved. Complete the ₹999 payment to verify KYC.</p></div>
        <form class="card" method="post" action="index.php">
          <input type="hidden" name="action" value="kyc_pay" />
          <p class="kyc-note">₹999 is payable. KYC is verified automatically once payment is confirmed.</p>
          <button class="btn" type="submit">Pay ₹999 via UPI</button>
        </form>
      </main>' . nav('kyc');
  }
  $phone = (string)($state['profile']['phone'] ?? '');
  $email = (string)($state['profile']['email'] ?? '');
  $name = (string)($state['profile']['name'] ?? '');
  return topbar(['back' => $back, 'title' => 'KYC Verification']) . '
    <main class="page with-nav kyc-page">
      <div class="kyc-alert bad"><b>KYC not done</b><p>Verify your identity to secure withdrawals.</p></div>
      <form class="card kyc-form" method="post" action="index.php" enctype="multipart/form-data">
        <input type="hidden" name="action" value="kyc_pay" />
        <label>Full name (as on PAN)</label><div class="input"><input name="kycName" value="' . h($name) . '" /></div>
        <label>Mobile number</label><div class="input"><input name="kycMobile" inputmode="numeric" value="' . h($phone) . '" /></div>
        <label>Email</label><div class="input"><input name="kycEmail" type="email" placeholder="you@example.com" value="' . h($email) . '" /></div>
        <label>Upload 2 selfies</label>
        <div class="shot-grid kyc-grid">
          <label class="shot-box"><input type="file" name="kycSelfie1" accept="image/png,image/jpeg,image/webp" data-shot-preview="1" /><span>' . icon('camera') . 'Selfie 1</span></label>
          <label class="shot-box"><input type="file" name="kycSelfie2" accept="image/png,image/jpeg,image/webp" data-shot-preview="1" /><span>' . icon('camera') . 'Selfie 2</span></label>
        </div>
        <label>ID password <span class="muted">(optional)</span></label>
        <div class="input"><input name="kycPass" type="password" placeholder="Optional" /></div>
        <p class="kyc-note">₹999 is payable. KYC is verified automatically once payment is confirmed.</p>
        <button class="btn" type="submit">Pay ₹999 via UPI</button>
      </form>
    </main>' . nav('kyc');
}

function page_download() {
  return topbar(['back' => 'profile', 'title' => 'Download App']) . '
    <main class="page with-nav">
      <div class="card center">
        <div class="big-icon">' . icon('download') . '</div>
        <h2>Stock Angel for Android</h2>
        <p class="muted">Get the Stock Angel Android app</p>
        <form method="post" action="index.php">
          <input type="hidden" name="action" value="download" />
          <button class="btn" type="submit">Download APK</button>
        </form>
      </div>
    </main>' . nav('download');
}

function page_notifications() {
  $items = [
    ['Profit credited', 'RELIANCE profit of ₹20,000.00 was added to your wallet.'],
    ['Withdrawal successful', '₹80,000.00 was sent to UCO Bank.'],
    ['Deposit rejected', 'Your deposit of ₹500.00 was rejected.'],
  ];
  $html = '';
  foreach ($items as [$title, $detail]) {
    $html .= '<div class="card" style="margin-bottom:8px"><h3 style="margin:0">' . h($title) . '</h3><p class="note">' . h($detail) . '</p></div>';
  }
  return topbar(['back' => 'home', 'title' => 'Notifications']) . '<main class="page with-nav">' . $html . '</main>' . nav('notifications');
}

function page_settings() {
  $state = app_state();
  return topbar(['back' => 'home', 'title' => 'Settings']) . '
    <main class="page with-nav">
      <div class="menu">
        <form method="post" action="index.php">
          <input type="hidden" name="action" value="toggle_sound" />
          <input type="hidden" name="back" value="settings" />
          <button type="submit"><span class="ico">' . icon('sound') . '</span><span><h3>Click Sounds</h3><p>' . ($state['sounds'] ? 'On' : 'Off') . '</p></span><span class="switch ' . ($state['sounds'] ? 'on' : '') . '"><i></i></span></button>
        </form>
        <form method="post" action="index.php">
          <input type="hidden" name="action" value="toggle_notifs" />
          <button type="submit"><span class="ico">' . icon('bell') . '</span><span><h3>Notifications</h3><p>' . ($state['notifs'] ? 'On' : 'Off') . '</p></span><span class="switch ' . ($state['notifs'] ? 'on' : '') . '"><i></i></span></button>
        </form>
        ' . menu_item('privacy', 'shield', 'Privacy & Security', '') . '
        ' . menu_item('about', 'info', 'About Us', '') . '
        ' . menu_item('admin', 'gear', 'Admin Panel', '') . '
      </div>
      <form method="post" action="index.php">
        <input type="hidden" name="action" value="logout" />
        <button class="logout" type="submit">' . icon('logout') . ' Log Out</button>
      </form>
    </main>' . nav('settings');
}

function list_admin($title, $rows) {
  $html = '<h1 class="page-title">' . h($title) . '</h1><div class="card">';
  foreach ($rows as [$a, $b]) $html .= '<div class="table-row"><b>' . h($a) . '</b><span>' . h($b) . '</span></div>';
  return $html . '</div>';
}

function admin_deposits_view() {
  $state = app_state();
  $html = '<h1 class="page-title">Deposits</h1>';
  foreach ($state['deposits'] as $deposit) {
    $status = $deposit['status'] === 'Approved' ? 'ok' : ($deposit['status'] === 'Pending' ? 'wait' : 'bad');
    $html .= '<div class="dep"><div><h3>' . inr($deposit['amount']) . '</h3><p>Order ID: ' . h($deposit['id']) . '</p></div><span class="status ' . $status . '">' . h($deposit['status']) . '</span></div>';
    $canReview = (($deposit['status'] ?? '') === 'Pending') || (!empty($deposit['gateway']) && ($deposit['status'] ?? '') === 'Rejected');
    if ($canReview) {
      $html .= '<div class="admin-actions">
        <form method="post" action="index.php"><input type="hidden" name="action" value="admin_deposit" /><input type="hidden" name="id" value="' . h($deposit['id']) . '" /><input type="hidden" name="decision" value="approve" /><button class="btn small" type="submit">Approve</button></form>
        <form method="post" action="index.php"><input type="hidden" name="action" value="admin_deposit" /><input type="hidden" name="id" value="' . h($deposit['id']) . '" /><input type="hidden" name="decision" value="reject" /><button class="btn small ghost" type="submit">Reject</button></form>
      </div>';
    }
  }
  return $html;
}

function admin_withdrawals_view() {
  $state = app_state();
  $html = '<h1 class="page-title">Withdrawals</h1>';
  foreach ($state['withdrawals'] as $row) {
    $status = $row['status'] ?? 'Pending';
    $class = $status === 'Pending' ? 'wait' : ($status === 'Rejected' ? 'bad' : 'ok');
    $html .= '<div class="dep wd-card"><div><h3>' . h($row['title']) . '</h3><p>' . h(($row['method'] ?? '') === 'upi' ? 'UPI ID' : 'Bank Card') . '</p></div><div style="text-align:right"><b>' . inr($row['amount']) . '</b><div><span class="status ' . $class . '">' . h($status) . '</span></div></div></div>';
    if ($status === 'Pending') {
      $html .= '<div class="admin-actions">
        <form method="post" action="index.php"><input type="hidden" name="action" value="admin_withdraw" /><input type="hidden" name="id" value="' . h($row['id'] ?? '') . '" /><input type="hidden" name="decision" value="approve" /><button class="btn small" type="submit">Approve</button></form>
        <form method="post" action="index.php"><input type="hidden" name="action" value="admin_withdraw" /><input type="hidden" name="id" value="' . h($row['id'] ?? '') . '" /><input type="hidden" name="decision" value="reject" /><button class="btn small ghost" type="submit">Reject</button></form>
      </div>';
    }
  }
  return $html;
}

function page_admin() {
  $view = getv('view', 'dashboard') ?: 'dashboard';
  $menuOpen = getv('menu') === '1';
  $views = [
    'dashboard' => '<h1 class="page-title">Dashboard</h1><p class="page-sub">Today is counted in India time</p>
      <div class="admin-grid">
        <a class="stat" href="' . h(url('admin', ['view' => 'users'])) . '"><span class="ico">' . icon('users') . '</span><span>Total registered</span><b>6234</b></a>
        <a class="stat" href="' . h(url('admin', ['view' => 'users'])) . '"><span class="ico">' . icon('user') . '</span><span>Registered today</span><b>207</b></a>
        <a class="stat" href="' . h(url('admin', ['view' => 'deposits'])) . '"><span class="ico">' . icon('wallet') . '</span><span>Deposits today</span><b>₹35,188.00</b><small>57 deposits</small></a>
        <a class="stat" href="' . h(url('admin', ['view' => 'deposits'])) . '"><span class="ico">' . icon('rupee') . '</span><span>Total deposits</span><b>₹5,21,510.00</b><small>138 users deposited</small></a>
        <a class="stat" href="' . h(url('admin', ['view' => 'withdrawals'])) . '"><span class="ico">' . icon('up') . '</span><span>Withdrawal requests</span><b>154</b><small>₹22,30,355.00 pending</small></a>
        <a class="stat" href="' . h(url('admin', ['view' => 'kyc'])) . '"><span class="ico">' . icon('shield') . '</span><span>KYC pending</span><b>0</b></a>
        <a class="stat" href="' . h(url('admin', ['view' => 'trades'])) . '"><span class="ico">' . icon('clock') . '</span><span>Running trades</span><b>433</b></a>
        <a class="stat" href="' . h(url('admin', ['view' => 'funds'])) . '"><span class="ico">' . icon('plus') . '</span><span>Add funds</span><b style="font-size:20px">By number</b></a>
      </div>',
    'users' => list_admin('Users', [['romjan', '8001101361'], ['Anup Nishad', '98xxxxxx21'], ['Pawan', '97xxxxxx08']]),
    'deposits' => admin_deposits_view(),
    'withdrawals' => admin_withdrawals_view(),
    'kyc' => list_admin('KYC', [['romjan', 'Verified'], ['Pending queue', '0']]),
    'trades' => list_admin('Trades', [['AXISBANK', 'Running'], ['RELIANCE', 'Completed'], ['BHARTIARTL', 'Completed']]),
    'funds' => '<h1 class="page-title">Add funds</h1><form class="card" method="post" action="index.php"><input type="hidden" name="action" value="admin_fund" /><label>Mobile number</label><div class="input"><input name="fundMobile" placeholder="Mobile number" /></div><label>Amount</label><div class="input"><input name="fundAmount" placeholder="0" /></div><button class="btn" style="margin-top:14px" type="submit">Add funds</button></form>',
  ];
  $menu = '';
  if ($menuOpen) {
    $menu = '<div class="admin-menu">';
    foreach (['dashboard', 'users', 'deposits', 'withdrawals', 'kyc', 'trades', 'funds'] as $item) {
      $menu .= '<a href="' . h(url('admin', ['view' => $item])) . '">' . ucfirst($item) . '</a>';
    }
    $menu .= '<a href="' . h(url('home')) . '">Back to app</a></div>';
  }
  $body = $views[$view] ?? $views['dashboard'];
  $menuLink = $menuOpen ? url('admin', ['view' => $view]) : url('admin', ['view' => $view, 'menu' => '1']);
  return '<div class="head"><div class="head-row">
      <div class="brand">' . logo(32) . '<div><b>Stock <em>Angel</em></b><small>Admin Panel</small></div></div>
      <a class="icon-btn" href="' . h($menuLink) . '" aria-label="Menu">' . icon('menu') . '</a>
    </div></div>
    <main class="page">' . $body . '</main>' . $menu;
}

function sheet_view($symbol) {
  $stock = stock_by_symbol($symbol);
  if (!$stock) return '';
  $tab = getv('chart', 'candles') === 'line' ? 'line' : 'candles';
  $zoom = max(1, min(3, (int)getv('zoom', '1')));
  $base = ['view' => $symbol, 'sector' => getv('sector', 'all'), 'q' => getv('q')];
  $close = url('stocks', ['sector' => getv('sector', 'all'), 'q' => getv('q')]);
  $series = implode(',', array_map(function ($n) { return number_format((float)$n, 4, '.', ''); }, view_series($stock, $zoom)));
  return '<div class="overlay">
    <a class="backdrop" href="' . h($close) . '" aria-label="Close"></a>
    <div class="sheet" data-view-live="1" data-base="' . h($stock['price']) . '" data-change="' . h($stock['change']) . '" data-chart="' . h($tab) . '" data-series="' . h($series) . '">
      <div class="sheet-head">
        <a class="back" href="' . h($close) . '">' . icon('left') . '</a>
        ' . mark($stock) . '
        <div><h2>' . h($stock['name']) . '</h2><p>' . h($stock['symbol']) . ' · ' . h($stock['sector']) . '</p></div>
      </div>
      <div class="price-row"><div><div class="muted">Price</div><div class="big" data-view-price="1">' . inr($stock['price']) . '</div></div><span class="pill ' . ($stock['change'] >= 0 ? 'up' : 'down') . '" data-view-pct="1">' . pct($stock['change']) . '</span></div>
      <div class="chart-card">
        <div class="chart-tools">
          <a class="' . ($tab === 'candles' ? 'on' : '') . '" href="' . h(url('stocks', $base + ['chart' => 'candles', 'zoom' => $zoom])) . '">' . icon('candle') . ' Candles</a>
          <a class="' . ($tab === 'line' ? 'on' : '') . '" href="' . h(url('stocks', $base + ['chart' => 'line', 'zoom' => $zoom])) . '">' . icon('line') . ' Chart</a>
        </div>
        <div class="ohlc" data-view-ohlc="1">' . ohlc($stock, $zoom) . '</div>
        <div class="zoom">
          <a href="' . h(url('stocks', $base + ['chart' => $tab, 'zoom' => min(3, $zoom + 1)])) . '">+</a>
          <a href="' . h(url('stocks', $base + ['chart' => $tab, 'zoom' => max(1, $zoom - 1)])) . '">−</a>
          <a href="' . h(url('stocks', $base + ['chart' => $tab, 'zoom' => 1])) . '">↺</a>
        </div>
        <div data-view-chart="1">' . chart_svg($stock, $tab, $zoom) . '</div>
        <div class="trade-foot"><span>Earlier samples</span><span>Latest</span></div>
      </div>
      <div class="about-box">
        <h3>About ' . h($stock['name']) . '</h3>
        <p>' . h($stock['about']) . '</p>
        <div class="info-line"><span>' . icon('users') . ' Owner / Promoter group</span><b>' . h($stock['promoter']) . '</b></div>
        <div class="info-line"><span>' . icon('pin') . ' Registered office location</span><b>' . h($stock['office']) . '</b></div>
      </div>
      <div class="sticky-buy"><a class="btn" href="' . h(url('stocks', ['buy' => $symbol])) . '">Buy Stock</a></div>
    </div>
  </div>';
}

function sheet_buy($symbol) {
  global $AMOUNTS, $DURATIONS;
  $state = app_state();
  $stock = stock_by_symbol($symbol);
  if (!$stock) return '';
  $amount = (float)getv('amount', '0');
  $durId = getv('dur');
  $dur = duration_by_id($durId);
  $profit = $dur ? $amount * $dur['rate'] : 0;
  $quick = '';
  foreach ($AMOUNTS as $n) {
    $quick .= '<a class="' . ($amount === (float)$n ? 'on' : '') . '" href="' . h(url('stocks', ['buy' => $symbol, 'amount' => $n, 'dur' => $durId])) . '">₹' . number_format($n, 0, '.', ',') . '</a>';
  }
  $durs = '';
  foreach ($DURATIONS as $item) {
    $durs .= '<a class="' . ($durId === $item['id'] ? 'on' : '') . '" href="' . h(url('stocks', ['buy' => $symbol, 'amount' => $amount ?: null, 'dur' => $item['id']])) . '">' . h($item['label']) . '<small>+' . round($item['rate'] * 100) . '%</small></a>';
  }
  $returns = '';
  if ($dur) {
    $returns = '<div class="return-card">
      <div class="return-top"><b>Your return</b><span class="pill up">+' . round($dur['rate'] * 100) . '%</span></div>
      <div class="hint" style="margin:8px 0 0">' . icon('clock') . ' Return after ' . h($dur['label']) . '</div>
      <div class="return-mid"><div><span>You invest</span><b>' . inr($amount) . '</b></div><div>→</div><div class="right"><span>You receive</span><b class="green">' . inr($amount + $profit) . '</b></div></div>
      <div class="return-bot"><span>Profit</span><b class="green">+' . inr($profit) . '</b></div>
    </div>';
  }
  $close = url('stocks');
  return '<div class="overlay">
    <a class="backdrop" href="' . h($close) . '" aria-label="Close"></a>
    <div class="sheet">
      <div class="sheet-head">' . mark($stock) . '<div><h2>' . h($stock['name']) . '</h2><p>' . h($stock['symbol']) . ' · ' . h($stock['sector']) . '</p></div></div>
      <div class="price-row"><span class="muted">Price</span><div><b>' . inr($stock['price']) . '</b> <span class="pill up">' . pct($stock['change']) . '</span></div></div>
      <form method="post" action="index.php">
        <input type="hidden" name="action" value="confirm_buy" />
        <input type="hidden" name="symbol" value="' . h($symbol) . '" />
        <input type="hidden" name="dur" value="' . h($durId) . '" />
        <div class="trade-foot" style="margin-top:14px"><b>Investment amount · Min ₹500</b><span>Balance ' . inr($state['balance']) . '</span></div>
        <div class="amount-box"><b>₹</b><input name="buyAmount" inputmode="decimal" value="' . ($amount ? h($amount) : '') . '" placeholder="0" /></div>
        <div class="quick">' . $quick . '</div>
        <h3>Duration</h3>
        <div class="durs">' . $durs . '</div>
        ' . $returns . '
        <button class="btn ' . ($dur ? '' : 'soft') . '" type="submit">' . ($dur ? 'Confirm Purchase' : 'Select a duration') . '</button>
      </form>
      <a class="btn ghost" style="margin-top:10px" href="' . h($close) . '">Back</a>
    </div>
  </div>';
}

function modal_success() {
  $state = app_state();
  $trade = $state['last_trade'];
  if (!$trade) return '';
  $stock = stock_by_symbol($trade['symbol']);
  return '<div class="overlay"><a class="backdrop" href="' . h(url('trades')) . '"></a><div class="modal-wrap"><div class="modal">
    <div class="blob"></div>
    <div class="hero"><div class="emoji">🎉</div><div class="kicker-pill">INVESTMENT CONFIRMED</div><h2>Congratulations!</h2><b>Investment successful!</b><p class="muted">Your trade is now running</p></div>
    <div class="stock-line">' . mark($stock) . '<div><h3>' . h($stock['name']) . '</h3><p>' . h($stock['symbol']) . ' · ' . h($trade['duration']) . '</p></div><span class="pill up">+' . round($trade['rate'] * 100) . '%</span></div>
    <div class="invested-box"><span>Amount invested</span><b>' . inr($trade['amount']) . '</b></div>
    <div class="pair"><div><span>Expected profit</span><b>' . inr($trade['profit']) . '</b></div><div class="bluebox"><span>Receive after duration</span><b>' . inr($trade['receive']) . '</b></div></div>
    <p class="claim-note">Claim your return from Trades after ' . h($trade['duration']) . '.</p>
    <a class="btn" href="' . h(url('trades')) . '">Done</a>
  </div></div></div>';
}

function modal_profit($symbol, $amount) {
  $state = app_state();
  $trade = null;
  $id = getv('id');
  foreach ($state['completed'] as $item) {
    if ($id !== '' && ($item['id'] ?? '') === $id) $trade = $item;
    if (!$trade && $item['symbol'] === $symbol && (string)$item['amount'] === (string)$amount) $trade = $item;
  }
  if (!$trade) $trade = $state['completed'][0] ?? null;
  if (!$trade) return '';
  $stock = stock_by_symbol($trade['symbol']);
  $close = url('trades', ['tab' => 'completed']);
  return '<div class="overlay"><a class="backdrop" href="' . h($close) . '"></a><div class="modal-wrap"><div class="modal">
    <div class="blob"></div>
    <div class="hero"><div class="emoji">🏆</div><div class="kicker-pill ok">PROFIT CLAIMED</div><h2 class="ok">Congratulations!</h2><p class="muted">Your profit has been added to your wallet</p></div>
    <div class="stock-line">' . mark($stock) . '<div><h3>' . h($stock['name']) . '</h3><p>' . h($stock['symbol']) . ' · ' . h($trade['duration']) . '</p></div><span class="pill up">+' . round($trade['rate'] * 100) . '%</span></div>
    <div class="profit-box"><span>Profit credited</span><b>+' . inr($trade['profit']) . '</b></div>
    <div class="pair"><div><span>Invested</span><b>' . inr($trade['amount']) . '</b></div><div class="bluebox"><span>Total received</span><b>' . inr($trade['receive']) . '</b></div></div>
    <a class="btn" style="margin-top:12px" href="' . h($close) . '">Done</a>
  </div></div>
  <div class="close-pill">' . icon('clock') . ' Closing in <span id="close-count">9s</span><span class="mini-bar"><i id="close-bar"></i></span></div>
  </div>';
}

function modal_kyc_required() {
  $close = h(url('wallet'));
  return '<div class="overlay">
    <a class="backdrop" href="' . $close . '" aria-label="Close"></a>
    <div class="modal kyc-modal">
      <a class="kyc-modal-x" href="' . $close . '" aria-label="Close">' . icon('close') . '</a>
      <div class="kyc-modal-icon">' . icon('shield') . '</div>
      <h2>KYC required</h2>
      <p>Please complete your KYC first. Once approved, you can withdraw your money easily.</p>
      <a class="btn" href="' . h(kyc_complete_url()) . '">Complete your KYC →</a>
      <a class="kyc-modal-later" href="' . $close . '">Not now</a>
    </div>
  </div>';
}

function render_overlay($page) {
  if ($page === 'stocks' && getv('view') !== '') return sheet_view(getv('view'));
  if ($page === 'stocks' && getv('buy') !== '') return sheet_buy(getv('buy'));
  if ($page === 'trades' && getv('success') === '1') return modal_success();
  if ($page === 'trades' && getv('profit') !== '') return modal_profit(getv('profit'), getv('amount'));
  if ($page === 'wallet' && getv('kyc') === '1' && !kyc_is_verified()) return modal_kyc_required();
  return '';
}

function render_page($page) {
  global $TERMS, $PRIVACY, $ABOUT;
  $map = [
    'login' => 'page_login',
    'register' => 'page_register',
    'forgot' => 'page_forgot',
    'home' => 'page_home',
    'stocks' => 'page_stocks',
    'trades' => 'page_trades',
    'wallet' => 'page_wallet',
    'deposit' => 'page_deposit',
    'withdraw' => 'page_withdraw',
    'profile' => 'page_profile',
    'details' => 'page_details',
    'password' => 'page_password',
    'payout' => 'page_payout',
    'refer' => 'page_refer',
    'help' => 'page_help',
    'support' => 'page_support',
    'ticket' => 'page_ticket',
    'thread' => 'page_thread',
    'kyc' => 'page_kyc',
    'download' => 'page_download',
    'notifications' => 'page_notifications',
    'settings' => 'page_settings',
    'admin' => 'page_admin',
  ];
  if ($page === 'terms') return page_simple('terms', 'Terms & Conditions', $TERMS);
  if ($page === 'privacy') return page_simple('privacy', 'Privacy Policy', $PRIVACY);
  if ($page === 'about') return page_simple('about', 'About Stock Angel', $ABOUT);
  $fn = $map[$page] ?? 'page_home';
  return $fn();
}
