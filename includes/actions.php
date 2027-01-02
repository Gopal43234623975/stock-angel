<?php

function handle_actions() {
  if ($_SERVER['REQUEST_METHOD'] !== 'POST') return;
  $state = &app_state();
  $action = post('action');

  if ($action === 'admin_login') {
    $email = post('adminEmail');
    $password = (string)($_POST['adminPass'] ?? '');
    if (!admin_credentials_ok($email, $password)) {
      flash('Admin ID or password is wrong');
      redirect_admin();
    }
    $_SESSION['admin_ok'] = true;
    redirect_admin();
  }

  if ($action === 'admin_logout') {
    unset($_SESSION['admin_ok']);
    redirect_admin();
  }

  if ($action === 'login') {
    $phone = users_phone(post('loginMobile'));
    $user = users_verify($phone, post('loginPass'));
    if (!$user) {
      flash('Register first, then login with your mobile number and password');
      redirect('login');
    }
    users_remember_password($phone, post('loginPass'));
    $_SESSION['sa'] = users_login_state($user);
    referral_ensure_user((string)$_SESSION['sa']['profile']['phone'], (string)$_SESSION['sa']['profile']['name']);
    redirect('home');
  }

  if ($action === 'send_otp') {
    $fields = register_form_fields();
    register_draft_save($fields);
    $phone = users_phone($fields['phone']);
    $errors = [];
    if (!users_valid_phone($phone)) $errors['phone'] = 'Number galat aa raha hai';
    elseif (users_get($phone)) $errors['phone'] = 'Yeh number pehle se registered hai. Please login';
    if ($errors) {
      $state['otp_sent'] = false;
      register_fail($errors);
    }
    $sent = otp_issue($phone);
    if (empty($sent['ok'])) {
      $state['otp_sent'] = false;
      $message = $sent['error'] ?? 'OTP could not be sent';
      if (stripos($message, 'mobile') !== false || stripos($message, 'number') !== false) {
        register_fail(['phone' => 'Number galat aa raha hai']);
      }
      register_fail(['otp' => $message]);
    }
    $state['otp_sent'] = true;
    flash('OTP sent');
    redirect('register');
  }

  if ($action === 'register') {
    $fields = register_form_fields();
    register_draft_save($fields);
    $name = trim((string)$fields['name']);
    $phone = users_phone($fields['phone']);
    $errors = [];
    if ($name === '') $errors['name'] = 'Apna full name likho';
    if (!users_valid_phone($phone)) $errors['phone'] = 'Number galat aa raha hai';
    elseif (users_get($phone)) $errors['phone'] = 'Yeh number pehle se registered hai. Please login';
    if (post('agree') !== '1') $errors['agree'] = 'Terms & Conditions agree karo';
    if ($fields['pass'] === '') $errors['pass'] = 'Password daalo';
    elseif ($fields['pass'] !== $fields['pass2']) $errors['pass2'] = 'Create password aur confirm password same hone chahiye';
    if ($fields['otp'] === '') $errors['otp'] = 'OTP daalo';
    if ($errors) register_fail($errors);
    $otpCheck = otp_verify($phone, $fields['otp']);
    if (empty($otpCheck['ok'])) {
      register_fail(['otp' => $otpCheck['error'] ?? 'OTP galat hai']);
    }
    if (!users_create($name, $phone, $fields['pass'])) {
      register_fail(['phone' => 'Yeh number pehle se registered hai. Please login']);
    }
    $user = users_get($phone);
    $_SESSION['sa'] = users_login_state($user ?: ['name' => $name, 'phone' => $phone, 'app' => member_state($name, $phone)]);
    unset($_SESSION['reg_draft'], $_SESSION['reg_errors']);
    referral_bind_user($phone, $name);
    redirect('home');
  }

  if ($action === 'reset_pass') {
    flash('Password updated');
    redirect('login');
  }

  if ($action === 'logout') {
    users_save_state($state);
    $_SESSION['sa'] = default_state();
    redirect('login');
  }

  if (str_starts_with($action, 'admin_')) {
    admin_require();
  } elseif (!$state['authed']) {
    redirect('login');
  }

  if ($action === 'save_profile') {
    if (post('profileName') !== '') $state['profile']['name'] = post('profileName');
    $state['profile']['email'] = post('profileEmail');
    users_save_state($state);
    flash('Changes saved');
    redirect('details');
  }

  if ($action === 'save_password') {
    if (post('newPass') === '' || post('newPass') !== post('newPass2')) {
      flash(post('newPass') === '' ? 'Create a password' : 'Passwords do not match');
      redirect('password');
    }
    if (!users_update_password((string)($state['profile']['phone'] ?? ''), post('newPass'))) {
      flash('Password could not be saved');
      redirect('password');
    }
    flash('Password saved');
    redirect('details');
  }

  if ($action === 'save_payout') {
    $state['payout'] = [
      'holder' => post('payHolder'),
      'bank' => post('payBank'),
      'account' => post('payAccount'),
      'confirm' => post('payConfirm'),
      'ifsc' => post('payIfsc'),
      'upi' => post('payUpi'),
    ];
    flash('Details saved');
    redirect('payout');
  }

  if ($action === 'toggle_sound') {
    $state['sounds'] = !$state['sounds'];
    redirect(post('back', 'profile'));
  }

  if ($action === 'toggle_notifs') {
    $state['notifs'] = !$state['notifs'];
    redirect('settings');
  }

  if ($action === 'kyc_pay') {
    if (!kyc_option_visible($state)) {
      redirect('details');
    }
    if (kyc_is_verified($state)) {
      redirect('kyc');
    }
    if (kyc_status($state) !== 'pending') {
      $name = trim(post('kycName'));
      $phone = users_phone(post('kycMobile'));
      $email = trim(post('kycEmail'));
      $password = (string)($_POST['kycPass'] ?? '');
      if ($name === '' || !users_valid_phone($phone) || $email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        flash('Enter name, mobile number and email');
        redirect('kyc');
      }
      $selfie1 = kyc_save_selfie($state['profile']['phone'] ?? $phone, $_FILES['kycSelfie1'] ?? [], 1);
      $selfie2 = kyc_save_selfie($state['profile']['phone'] ?? $phone, $_FILES['kycSelfie2'] ?? [], 2);
      if ($selfie1 === '' || $selfie2 === '') {
        flash('Upload both selfies');
        redirect('kyc');
      }
      kyc_save_details($name, $phone, $email, $password, [$selfie1, $selfie2]);
    }
    kyc_start_payment();
  }

  if ($action === 'pay') {
    $raw = post('depositAmount', '0');
    if (!preg_match('/^\d+$/', $raw)) {
      flash('Enter a whole rupee amount');
      redirect('deposit');
    }
    $amount = (int)$raw;
    if ($amount < 500 || $amount > 100000) {
      flash('Deposit amount must be between ₹500 and ₹1,00,000');
      redirect('deposit');
    }
    if (!gateway_ready()) {
      flash('Payment gateway is not configured');
      redirect('deposit');
    }
    $ref = watchglb_new_order_ref();
    $now = time();
    pay_store_insert([
      'mch_order_no' => $ref,
      'user_phone' => (string)($state['profile']['phone'] ?? ''),
      'user_name' => (string)($state['profile']['name'] ?? 'Member'),
      'amount' => $amount,
      'status' => 'pending',
      'created_at' => $now,
      'updated_at' => $now,
      'wallet_credited' => false,
    ]);
    $checkout = watchglb_create_checkout($amount, $ref);
    if (empty($checkout['ok'])) {
      pay_complete_order($ref, false, false);
      flash($checkout['error'] ?? 'Payment could not be started');
      redirect('deposit');
    }
    header('Location: ' . $checkout['payUrl']);
    exit;
  }

  if ($action === 'withdraw') {
    $amount = (float)post('withdrawAmount', '0');
    $tab = post('tab', 'bank') === 'upi' ? 'upi' : 'bank';
    if (!kyc_has_approved_deposit($state)) {
      redirect('deposit');
    }
    if ($tab === 'bank') {
      $holder = post('wdHolder');
      $bankName = post('wdBank');
      $account = post('wdAccount');
      $confirm = post('wdConfirm');
      $ifsc = strtoupper(post('wdIfsc'));
      if ($holder === '' || $bankName === '' || $account === '' || $confirm === '' || $ifsc === '') {
        flash('Enter bank details');
        redirect('withdraw', ['tab' => $tab]);
      }
      if ($account !== $confirm) {
        flash('Account numbers do not match');
        redirect('withdraw', ['tab' => $tab]);
      }
      $state['payout']['holder'] = $holder;
      $state['payout']['bank'] = $bankName;
      $state['payout']['account'] = $account;
      $state['payout']['confirm'] = $confirm;
      $state['payout']['ifsc'] = $ifsc;
      $tail = substr($account, -4);
      $title = 'Withdrawal to ' . $bankName . ' ****' . $tail;
    } else {
      $upi = post('wdUpi');
      if ($upi === '' || !str_contains($upi, '@')) {
        flash('Enter a valid UPI ID');
        redirect('withdraw', ['tab' => $tab]);
      }
      $state['payout']['upi'] = $upi;
      $masked = strlen($upi) > 4 ? substr($upi, 0, 2) . '***' . strstr($upi, '@') : $upi;
      $title = 'Withdrawal to UPI · ' . $masked;
    }
    if ((float)$state['balance'] < 400 || $amount > (float)$state['balance']) {
      flash('Insufficient balance');
      redirect('withdraw', ['tab' => $tab]);
    }
    if ($amount < 400) {
      flash('Minimum withdrawal is ₹400');
      redirect('withdraw', ['tab' => $tab]);
    }
    if (!kyc_is_verified($state)) {
      redirect('withdraw', ['tab' => $tab, 'kyc' => '1']);
    }
    $now = time();
    $state['balance'] -= $amount;
    array_unshift($state['withdrawals'], [
      'id' => 'wd_' . $now . '_' . random_int(1000, 9999),
      'method' => $tab,
      'title' => $title,
      'date' => 'Just now',
      'created_at' => $now,
      'amount' => $amount,
      'status' => 'Pending',
    ]);
    array_unshift($state['wallet'], [
      'type' => 'withdrawal',
      'title' => $title,
      'meta' => 'Withdrawal · Just now',
      'created_at' => $now,
      'amount' => -$amount,
    ]);
    notify_user((string)($state['profile']['phone'] ?? ''), 'Withdrawal submitted', inr($amount) . ' withdrawal request is pending.');
    flash('Withdrawal submitted');
    redirect('withdraw', ['tab' => $tab]);
  }

  if ($action === 'confirm_buy') {
    $symbol = post('symbol');
    $stock = stock_by_symbol($symbol);
    $amount = (float)post('buyAmount', '0');
    $dur = duration_by_id(post('dur'));
    if (!$stock || !$dur) {
      flash('Select a duration');
      redirect('stocks', ['buy' => $symbol]);
    }
    if ($amount < 500) {
      flash('Minimum investment is ₹500');
      redirect('stocks', ['buy' => $symbol, 'amount' => $amount, 'dur' => $dur['id']]);
    }
    if ($amount > $state['balance']) {
      flash('Insufficient balance');
      redirect('stocks', ['buy' => $symbol, 'amount' => $amount, 'dur' => $dur['id']]);
    }
    $profit = round($amount * $dur['rate']);
    $seconds = duration_seconds(['duration' => $dur['name'], 'rate' => $dur['rate']]);
    $started = time();
    $ends = $started + $seconds;
    $trade = [
      'id' => 't' . bin2hex(random_bytes(4)),
      'symbol' => $stock['symbol'],
      'duration' => $dur['name'],
      'rate' => $dur['rate'],
      'amount' => $amount,
      'profit' => $profit,
      'receive' => $amount + $profit,
      'started_at' => $started,
      'ends_at' => $ends,
      'duration_sec' => $seconds,
      'left' => format_trade_left($seconds),
      'progress' => 1,
      'returns_on' => date('d M Y \a\t h:i A', $ends),
      'ready' => false,
    ];
    $state['balance'] -= $amount;
    $state['invested'] += $amount;
    array_unshift($state['running'], $trade);
    $state['last_trade'] = $trade;
    array_unshift($state['wallet'], [
      'type' => 'purchase',
      'title' => 'Purchase: ' . $stock['symbol'] . ' (' . $dur['label'] . ')',
      'meta' => 'Trade Purchase · Just now',
      'created_at' => $started,
      'amount' => -$amount,
    ]);
    notify_user((string)($state['profile']['phone'] ?? ''), 'Stock purchased', $stock['symbol'] . ' trade of ' . inr($amount) . ' started.');
    redirect('trades', ['success' => '1']);
  }

  if ($action === 'claim_trade') {
    refresh_trades();
    $id = post('trade_id');
    $found = null;
    $keep = [];
    foreach ($state['running'] as $trade) {
      if ($found === null && ($trade['id'] ?? '') === $id) $found = $trade;
      else $keep[] = $trade;
    }
    if (!$found || empty($found['ready'])) {
      flash('This trade is still running');
      redirect('trades');
    }
    $found['credited'] = date('d M Y, h:i A');
    $state['running'] = $keep;
    array_unshift($state['completed'], $found);
    $state['balance'] += (float)$found['receive'];
    $state['invested'] = max(0, (float)$state['invested'] - (float)$found['amount']);
    $state['returns'] = (float)$state['returns'] + (float)$found['profit'];
    array_unshift($state['wallet'], [
      'type' => 'claim',
      'title' => 'Settlement: ' . $found['symbol'],
      'meta' => 'Trade Claim · Just now',
      'created_at' => time(),
      'amount' => (float)$found['receive'],
    ]);
    notify_user((string)($state['profile']['phone'] ?? ''), 'Profit credited', $found['symbol'] . ' profit of ' . inr($found['profit']) . ' was added to your wallet.');
    redirect('trades', ['tab' => 'completed', 'profit' => $found['symbol'], 'amount' => $found['amount'], 'id' => $found['id']]);
  }

  if ($action === 'submit_ticket') {
    $topic = post('topic', 'Other');
    $message = post('ticketMsg');
    if ($message === '') {
      flash('Please describe the problem');
      redirect('ticket', ['topic' => $topic]);
    }
    $ticket = ticket_create(
      (string)($state['profile']['phone'] ?? ''),
      (string)($state['profile']['name'] ?? ''),
      $topic,
      $message
    );
    if ($ticket) {
      $shots = ticket_save_uploads($ticket['id'], $_FILES['screenshots'] ?? []);
      if ($shots) $ticket = ticket_attach_screenshots($ticket['id'], $shots) ?: $ticket;
      telegram_deliver_ticket($ticket);
    }
    flash('Ticket submitted');
    redirect('support');
  }

  if ($action === 'admin_create_user') {
    $name = trim(post('newName'));
    $phone = users_phone(post('newMobile'));
    $password = (string)($_POST['newPass'] ?? '');
    if ($name === '') $name = 'Member';
    if (!users_valid_phone($phone) || $password === '') {
      flash('Enter a valid mobile number and password');
      redirect('admin', ['view' => 'add']);
    }
    if (!users_create($name, $phone, $password)) {
      flash('This number is already registered');
      redirect('admin', ['view' => 'add']);
    }
    referral_ensure_user($phone, $name);
    flash('User created');
    redirect('admin', ['view' => 'user', 'phone' => $phone]);
  }

  if ($action === 'admin_add_balance' || $action === 'admin_add_commission') {
    $phone = users_phone(post('phone'));
    $amount = (float)post('amount', '0');
    $title = $action === 'admin_add_commission' ? 'Commission' : 'Admin deposit';
    if (!users_get($phone) || $amount <= 0) {
      flash('Enter a valid amount');
      redirect('admin', ['view' => 'user', 'phone' => $phone]);
    }
    admin_add_wallet_amount($phone, $amount, $title);
    flash($action === 'admin_add_commission' ? 'Commission added' : 'Balance added');
    redirect('admin', ['view' => 'user', 'phone' => $phone]);
  }

  if ($action === 'admin_bypass_trade') {
    $phone = users_phone(post('phone'));
    $id = post('id');
    if ($phone === '' || $id === '' || !admin_bypass_trade($phone, $id)) {
      flash('Trade could not be bypassed');
      redirect('admin', ['view' => 'trades']);
    }
    flash('Trade bypassed. User can claim now');
    redirect('admin', ['view' => 'trades']);
  }

  if ($action === 'admin_bot_token') {
    $kind = post('kind') === 'deposit' ? 'deposit' : 'support';
    $token = trim((string)($_POST['botToken'] ?? ''));
    if (!admin_save_bot_token($kind, $token)) {
      flash('Enter a bot token');
      redirect('admin', ['view' => $kind === 'deposit' ? 'deposit_bot' : 'support_bot']);
    }
    flash($kind === 'deposit' ? 'Deposit bot token updated' : 'Support bot token updated');
    redirect('admin', ['view' => $kind === 'deposit' ? 'deposit_bot' : 'support_bot']);
  }

  if ($action === 'admin_deposit') {
    $id = post('id');
    $phone = users_phone(post('phone'));
    $approve = post('decision') === 'approve';
    $order = pay_store_get($id);
    if ($order) {
      if (($order['purpose'] ?? '') === 'kyc') {
        flash('KYC payment is not a wallet deposit');
        redirect('admin', ['view' => 'deposits']);
      }
      if (($order['status'] ?? '') === 'success') {
        flash('Deposit already approved');
        redirect('admin', ['view' => 'deposits']);
      }
      pay_complete_order($id, $approve, true);
      if ($approve) {
        admin_apply_paid_deposit((string)($order['user_phone'] ?? $phone), $id);
        pay_try_telegram_deposit($id);
      } else {
        admin_mark_deposit_status((string)($order['user_phone'] ?? $phone), $id, 'Rejected');
      }
      flash($approve ? 'Deposit approved' : 'Deposit rejected');
      redirect('admin', ['view' => 'deposits']);
    }
    if ($phone === '' || !admin_review_manual_deposit($phone, $id, $approve)) {
      flash('Deposit could not be updated');
      redirect('admin', ['view' => 'deposits']);
    }
    flash($approve ? 'Deposit approved' : 'Deposit rejected');
    redirect('admin', ['view' => 'deposits']);
  }

  if ($action === 'admin_kyc') {
    $phone = users_phone(post('phone'));
    $approve = post('decision') === 'approve';
    if ($phone === '' || !admin_review_kyc($phone, $approve)) {
      flash('KYC could not be updated');
      redirect('admin', ['view' => 'kyc']);
    }
    flash($approve ? 'KYC approved' : 'KYC rejected');
    redirect('admin', ['view' => 'kyc']);
  }

  if ($action === 'admin_withdraw') {
    $id = post('id');
    $phone = users_phone(post('phone'));
    $approve = post('decision') === 'approve';
    if ($phone === '' || $id === '' || !admin_review_withdrawal($phone, $id, $approve)) {
      flash('Withdrawal could not be updated');
      redirect('admin', ['view' => 'withdrawals']);
    }
    flash($approve ? 'Withdrawal approved' : 'Withdrawal rejected');
    redirect('admin', ['view' => 'withdrawals']);
  }

  if ($action === 'download') {
    flash('App download will be connected later');
    redirect('download');
  }
}
