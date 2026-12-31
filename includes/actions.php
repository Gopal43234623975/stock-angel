<?php

function handle_actions() {
  if ($_SERVER['REQUEST_METHOD'] !== 'POST') return;
  $state = &app_state();
  $action = post('action');

  if ($action === 'login') {
    $state['authed'] = true;
    if (post('loginMobile') !== '') $state['profile']['phone'] = post('loginMobile');
    redirect('home');
  }

  if ($action === 'send_otp') {
    $state['otp_sent'] = true;
    flash('OTP sent');
    redirect('register');
  }

  if ($action === 'register') {
    if (post('agree') !== '1') {
      flash('Please agree to the Terms & Conditions');
      redirect('register');
    }
    if (post('regPass') !== post('regPass2')) {
      flash('Passwords do not match');
      redirect('register');
    }
    $state['authed'] = true;
    if (post('regName') !== '') $state['profile']['name'] = post('regName');
    if (post('regMobile') !== '') $state['profile']['phone'] = post('regMobile');
    redirect('home');
  }

  if ($action === 'reset_pass') {
    flash('Password updated');
    redirect('login');
  }

  if ($action === 'logout') {
    $state['authed'] = false;
    redirect('login');
  }

  if (!$state['authed']) redirect('login');

  if ($action === 'save_profile') {
    if (post('profileName') !== '') $state['profile']['name'] = post('profileName');
    $state['profile']['email'] = post('profileEmail');
    flash('Changes saved');
    redirect('details');
  }

  if ($action === 'save_password') {
    if (post('newPass') !== post('newPass2')) {
      flash('Passwords do not match');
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

  if ($action === 'pay') {
    $amount = (float)post('depositAmount', '0');
    if ($amount <= 0) {
      flash('Enter an amount');
      redirect('deposit');
    }
    array_unshift($state['deposits'], [
      'amount' => $amount,
      'date' => 'Just now',
      'id' => 'sa_' . time(),
      'status' => 'Pending',
    ]);
    flash('Payment submitted');
    redirect('deposit');
  }

  if ($action === 'withdraw') {
    $amount = (float)post('withdrawAmount', '0');
    $tab = post('tab', 'bank') === 'upi' ? 'upi' : 'bank';
    if ($amount < 400) {
      flash('Minimum withdrawal is ₹400');
      redirect('withdraw', ['tab' => $tab]);
    }
    if ($amount > $state['balance']) {
      flash('Insufficient balance');
      redirect('withdraw', ['tab' => $tab]);
    }
    $state['balance'] -= $amount;
    $title = $tab === 'bank' ? 'Withdrawal to bank' : 'Withdrawal to UPI · ' . (post('wdUpi') ?: 'UPI');
    array_unshift($state['withdrawals'], [
      'method' => $tab,
      'title' => $title,
      'date' => 'Just now',
      'amount' => $amount,
      'status' => 'Successful',
    ]);
    array_unshift($state['wallet'], [
      'type' => 'withdrawal',
      'title' => $title,
      'meta' => 'Withdrawal · Just now',
      'amount' => -$amount,
    ]);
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
      'progress' => 0.02,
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
      'amount' => -$amount,
    ]);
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
      'amount' => (float)$found['receive'],
    ]);
    redirect('trades', ['tab' => 'completed', 'profit' => $found['symbol'], 'amount' => $found['amount'], 'id' => $found['id']]);
  }

  if ($action === 'submit_ticket') {
    $topic = post('topic', 'Other');
    array_unshift($state['tickets'], [
      'id' => '#' . substr((string)time(), -8),
      'topic' => $topic,
      'status' => 'Open',
      'date' => 'Just now',
    ]);
    flash('Ticket submitted');
    redirect('support');
  }

  if ($action === 'admin_fund') {
    flash('Funds added');
    redirect('admin', ['view' => 'funds']);
  }

  if ($action === 'telegram') {
    flash('Telegram support will be connected later');
    redirect('support');
  }

  if ($action === 'download') {
    flash('App download will be connected later');
    redirect('download');
  }
}
