<?php

function h($value) {
  return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

function in_group($amount) {
  $fixed = number_format(abs((float)$amount), 2, '.', '');
  [$int, $dec] = explode('.', $fixed);
  $last3 = substr($int, -3);
  $rest = substr($int, 0, -3);
  if ($rest !== '') {
    $rest = preg_replace('/\B(?=(\d{2})+(?!\d))/', ',', $rest);
    $int = $rest . ',' . $last3;
  }
  return $int . '.' . $dec;
}

function inr($n, $sign = false) {
  $num = (float)$n;
  $prefix = $num < 0 ? '-' : ($sign && $num > 0 ? '+' : '');
  return $prefix . '₹' . in_group($num);
}

function pct($n) {
  $num = (float)$n;
  return ($num > 0 ? '+' : '') . number_format($num, 2, '.', '') . '%';
}

function url($page, $params = []) {
  $query = array_merge(['page' => $page], $params);
  foreach ($query as $key => $value) {
    if ($value === null || $value === '') unset($query[$key]);
  }
  return 'index.php?' . http_build_query($query);
}

function redirect($page, $params = []) {
  header('Location: ' . url($page, $params));
  exit;
}

function admin_entry_url($params = []) {
  $query = [];
  foreach ($params as $key => $value) {
    if ($value === null || $value === '') continue;
    $query[$key] = $value;
  }
  return '/admin' . ($query ? ('?' . http_build_query($query)) : '');
}

function redirect_admin($params = []) {
  header('Location: ' . admin_entry_url($params));
  exit;
}

function flash($message) {
  $_SESSION['toast'] = $message;
}

function take_toast() {
  $message = $_SESSION['toast'] ?? '';
  unset($_SESSION['toast']);
  return $message;
}

function logo($size = 34) {
  $height = (int)$size;
  $width = (int)round($height * 94 / 73);
  return '<svg class="logo" width="' . $width . '" height="' . $height . '" viewBox="0 0 94 73" aria-hidden="true">
    <path d="M48.2 7.2 L81.6 65.4" fill="none" stroke="#0b5ef4" stroke-width="23.2" stroke-linecap="round"/>
    <path d="M29.2 30.4 L42.4 49.2 H16.1 Z" fill="#0b5ef4"/>
    <path d="M13.1 53.6 L26.4 71.4 H0.8 Z" fill="#0b5ef4"/>
    <path d="M42.3 53.2 L56.2 71.4 H28.6 Z" fill="#0b5ef4"/>
  </svg>';
}

function icon($name) {
  $paths = [
    'home' => '<path d="M4 11 12 4l8 7v9a1 1 0 0 1-1 1h-5v-6H10v6H5a1 1 0 0 1-1-1z"/>',
    'chart' => '<path d="M4 19V5M4 19h16"/><path d="m7 14 4-4 3 3 5-6"/>',
    'swap' => '<path d="M7 7h11l-3-3M17 17H6l3 3"/>',
    'wallet' => '<rect x="3" y="6" width="18" height="13" rx="2"/><path d="M16 12h5v4h-5a2 2 0 0 1 0-4z"/>',
    'user' => '<circle cx="12" cy="8" r="3.2"/><path d="M5 19c1.4-3.2 3.8-5 7-5s5.6 1.8 7 5"/>',
    'download' => '<path d="M12 4v10m0 0 4-4m-4 4-4-4M5 19h14"/>',
    'bell' => '<path d="M6 16h12l-1.2-2.2V10a4.8 4.8 0 0 0-9.6 0v3.8z"/><path d="M10 16a2 2 0 0 0 4 0"/>',
    'gear' => '<circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.7 1.7 0 0 0 .3 1.8l.1.1a2 2 0 1 1-2.8 2.8l-.1-.1a1.7 1.7 0 0 0-1.8-.3 1.7 1.7 0 0 0-1 1.5V21a2 2 0 1 1-4 0v-.1a1.7 1.7 0 0 0-1-1.5 1.7 1.7 0 0 0-1.8.3l-.1.1a2 2 0 1 1-2.8-2.8l.1-.1a1.7 1.7 0 0 0 .3-1.8 1.7 1.7 0 0 0-1.5-1H3a2 2 0 1 1 0-4h.1a1.7 1.7 0 0 0 1.5-1 1.7 1.7 0 0 0-.3-1.8l-.1-.1a2 2 0 1 1 2.8-2.8l.1.1a1.7 1.7 0 0 0 1.8.3H9a1.7 1.7 0 0 0 1-1.5V3a2 2 0 1 1 4 0v.1a1.7 1.7 0 0 0 1 1.5 1.7 1.7 0 0 0 1.8-.3l.1-.1a2 2 0 1 1 2.8 2.8l-.1.1a1.7 1.7 0 0 0-.3 1.8V9a1.7 1.7 0 0 0 1.5 1H21a2 2 0 1 1 0 4h-.1a1.7 1.7 0 0 0-1.5 1z"/>',
    'left' => '<path d="M15 5 8 12l7 7"/>',
    'eye' => '<path d="M2.5 12S6 6.5 12 6.5 21.5 12 21.5 12 18 17.5 12 17.5 2.5 12 2.5 12z"/><circle cx="12" cy="12" r="2.4"/>',
    'phone' => '<rect x="8" y="3" width="8" height="18" rx="2"/>',
    'lock' => '<rect x="5" y="10" width="14" height="10" rx="2"/><path d="M8 10V8a4 4 0 0 1 8 0v2"/>',
    'key' => '<circle cx="8" cy="12" r="3"/><path d="M11 12h9l-2 2m0-4 2 2"/>',
    'pencil' => '<path d="M4 20h4.2L19.4 8.8a1.8 1.8 0 0 0 0-2.5L17.7 4.6a1.8 1.8 0 0 0-2.5 0L4 15.8V20z"/><path d="m13.8 6.2 4 4"/>',
    'bank' => '<path d="M4 10h16M6 10v8M10 10v8M14 10v8M18 10v8M3 18h18M12 4 4 8h16z"/>',
    'wifi' => '<path d="M5 10a10 10 0 0 1 14 0M8 13a6 6 0 0 1 8 0"/><circle cx="12" cy="17" r="1"/>',
    'house' => '<path d="M4 11 12 4l8 7v9H4z"/>',
    'flame' => '<path d="M12 3c2 3 1 5 1 5s3-1 4 2a5 5 0 1 1-10 1c0-3 3-4 5-8z"/>',
    'cpu' => '<rect x="7" y="7" width="10" height="10" rx="1"/><path d="M9 3v4M15 3v4M9 17v4M15 17v4M3 9h4M3 15h4M17 9h4M17 15h4"/>',
    'building' => '<path d="M5 20V6l7-3 7 3v14H5z"/><path d="M9 10h1M14 10h1M9 14h1M14 14h1"/>',
    'car' => '<path d="M4 14h16l-1.5-5H5.5z"/><circle cx="7.5" cy="16.5" r="1.4"/><circle cx="16.5" cy="16.5" r="1.4"/>',
    'heart' => '<path d="M12 19s-7-4.4-7-9a4 4 0 0 1 7-2 4 4 0 0 1 7 2c0 4.6-7 9-7 9z"/>',
    'search' => '<circle cx="11" cy="11" r="6"/><path d="m16 16 4 4"/>',
    'shield' => '<path d="M12 3 5 6v6c0 4.2 2.8 7.2 7 8.5 4.2-1.3 7-4.3 7-8.5V6z"/>',
    'chev' => '<path d="m9 6 6 6-6 6"/>',
    'camera' => '<path d="M4 8h3l2-2h6l2 2h3v11H4z"/><circle cx="12" cy="13" r="3"/>',
    'close' => '<path d="M6 6l12 12M18 6 6 18"/>',
    'gift' => '<rect x="4" y="10" width="16" height="10" rx="1"/><path d="M12 10v10M4 14h16M12 10c0-3-4-4-4-1.5S12 10 12 10zm0 0c0-3 4-4 4-1.5S12 10 12 10z"/>',
    'help' => '<circle cx="12" cy="12" r="8"/><path d="M9.5 9.5a2.5 2.5 0 1 1 3.4 2.3c-.7.4-1.4.9-1.4 1.7M12 17h.01"/>',
    'headset' => '<path d="M5 13v-1a7 7 0 0 1 14 0v1"/><rect x="3" y="12" width="4" height="6" rx="1"/><rect x="17" y="12" width="4" height="6" rx="1"/>',
    'file' => '<path d="M7 3h7l5 5v13H7z"/><path d="M14 3v5h5"/>',
    'info' => '<circle cx="12" cy="12" r="8"/><path d="M12 11v5M12 8h.01"/>',
    'copy' => '<rect x="8" y="8" width="11" height="11" rx="2"/><path d="M5 15V5h10"/>',
    'share' => '<circle cx="6" cy="12" r="2"/><circle cx="17" cy="6" r="2"/><circle cx="17" cy="18" r="2"/><path d="m8 11 7-4M8 13l7 4"/>',
    'trophy' => '<path d="M8 4h8v4a4 4 0 0 1-8 0z"/><path d="M8 6H5a3 3 0 0 0 3 4M16 6h3a3 3 0 0 1-3 4M10 14h4v3H10zM8 20h8"/>',
    'cart' => '<circle cx="9" cy="19" r="1.3"/><circle cx="17" cy="19" r="1.3"/><path d="M4 5h2l2 10h10l2-7H7"/>',
    'up' => '<path d="M12 19V6m0 0-5 5m5-5 5 5"/>',
    'clock' => '<circle cx="12" cy="12" r="8"/><path d="M12 8v5l3 2"/>',
    'plus' => '<path d="M12 5v14M5 12h14"/>',
    'menu' => '<path d="M5 7h14M5 12h14M5 17h14"/>',
    'users' => '<circle cx="9" cy="8" r="3"/><path d="M3.5 19c.8-3 2.8-4.5 5.5-4.5S13.7 16 14.5 19"/><circle cx="17" cy="9" r="2.2"/><path d="M16 14.6c2 .4 3.4 1.6 4 4.4"/>',
    'rupee' => '<path d="M7 6h10M7 10h10M8 6c4 0 6 2 6 4s-2 4-6 4l7 6"/>',
    'logout' => '<path d="M10 5H6v14h4M10 12h10m0 0-3-3m3 3-3 3"/>',
    'sound' => '<path d="M4 10v4h3l4 3V7L7 10H4z"/><path d="M16 9a4 4 0 0 1 0 6"/>',
    'check' => '<path d="m5 12 5 5 9-10"/>',
    'candle' => '<path d="M7 4v16M7 8h0M7 8v6M12 3v18M12 7v8M17 6v12M17 10v5"/>',
    'line' => '<path d="m4 16 5-6 4 3 7-8"/>',
    'pin' => '<path d="M12 21s6-5.2 6-10a6 6 0 1 0-12 0c0 4.8 6 10 6 10z"/><circle cx="12" cy="11" r="2"/>',
    'send' => '<path d="m4 12 16-7-6 16-2-6z"/>',
  ];
  $path = $paths[$name] ?? '';
  return '<svg class="i" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $path . '</svg>';
}

function sector_icon($id) {
  $icons = [
    'Banking' => '<path d="M3.5 9.2 12 4.2l8.5 5"/><path d="M5 9.2h14"/><path d="M6.4 9.2v8.2M10.1 9.2v8.2M13.9 9.2v8.2M17.6 9.2v8.2"/><path d="M4.2 17.4h15.6"/><path d="M3.4 19.6h17.2"/>',
    'Telecom' => '<circle cx="12" cy="12" r="1.35" fill="currentColor" stroke="none"/><path d="M8.7 8.7a4.7 4.7 0 0 0 0 6.6"/><path d="M6.2 6.2a8.2 8.2 0 0 0 0 11.6"/><path d="M15.3 8.7a4.7 4.7 0 0 1 0 6.6"/><path d="M17.8 6.2a8.2 8.2 0 0 1 0 11.6"/>',
    'Real Estate' => '<path d="M4.2 11.1 12 4.4l7.8 6.7"/><path d="M6.1 10.4V19h11.8v-8.6"/><path d="M10.2 19v-5.1h3.6V19"/>',
    'Energy' => '<path d="M12.2 3.6c.3 2.4-.8 3.7-1.8 4.8-1.2 1.3-2.3 2.5-2.3 4.5A4.9 4.9 0 0 0 13 17.8c2.8 0 4.8-2.1 4.8-4.8 0-2.6-1.6-4.1-2.7-5.5-.5-.7-.8-1.6-.6-2.7.8.6 1.5 1.6 1.8 2.7"/>',
    'Information Technology' => '<rect x="7.1" y="7.1" width="9.8" height="9.8" rx="1.3"/><rect x="9.5" y="9.5" width="5" height="5" rx=".6"/><path d="M9.2 4.4v2.7M12 4.4v2.7M14.8 4.4v2.7M9.2 16.9v2.7M12 16.9v2.7M14.8 16.9v2.7M4.4 9.2h2.7M4.4 12h2.7M4.4 14.8h2.7M16.9 9.2h2.7M16.9 12h2.7M16.9 14.8h2.7"/>',
    'Infrastructure' => '<path d="M8.2 19.4V6.3h7.6v13.1"/><path d="M4.4 19.4v-8.2h3.8"/><path d="M15.8 11.2h3.8v8.2"/><path d="M10.3 9.1h1.3M12.4 9.1h1.3M10.3 12h1.3M12.4 12h1.3M10.3 14.9h1.3M12.4 14.9h1.3"/><path d="M3.6 19.4h16.8"/>',
    'Automobile' => '<path d="M4.1 13.4h15.8l-1.3-4.1a1.6 1.6 0 0 0-1.5-1.1H6.9a1.6 1.6 0 0 0-1.5 1.1z"/><path d="M3.6 13.4h16.8v2.5a1.3 1.3 0 0 1-1.3 1.3H4.9a1.3 1.3 0 0 1-1.3-1.3z"/><circle cx="7.3" cy="17.3" r="1.35"/><circle cx="16.7" cy="17.3" r="1.35"/>',
    'Healthcare' => '<path d="M12 19.1s-6.8-4.2-6.8-8.6A3.7 3.7 0 0 1 12 7.7a3.7 3.7 0 0 1 6.8 2.8c0 4.4-6.8 8.6-6.8 8.6z"/><path d="M7.4 12.1h2.1l1.1-2.2 1.5 4.1 1.1-1.9H16.6"/>',
  ];
  $path = $icons[$id] ?? '';
  return '<svg class="i" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $path . '</svg>';
}

function mark($stock) {
  $file = $stock['logo'] ?? $stock['symbol'];
  return '<span class="mark"><img src="src/logos/' . h($file) . '.png" alt="' . h($stock['name']) . '" loading="lazy" decoding="async" /></span>';
}

function spark($series, $up, $id, $light = false) {
  $w = 160;
  $h = 42;
  $min = min($series);
  $max = max($series);
  $pts = [];
  $count = count($series);
  foreach ($series as $i => $v) {
    $x = ($i / max($count - 1, 1)) * $w;
    $y = $h - (($v - $min) / (($max - $min) ?: 1)) * ($h - 8) - 4;
    $pts[] = $x . ',' . $y;
  }
  $line = implode(' ', $pts);
  $area = 'M ' . implode(' L ', $pts) . " L {$w},{$h} L 0,{$h} Z";
  $color = $up ? '#22c55e' : '#ef4444';
  $opacity = $light ? '.16' : '.28';
  $stroke = $light ? '1.4' : '2.2';
  return '<svg viewBox="0 0 ' . $w . ' ' . $h . '" preserveAspectRatio="none">
    <defs><linearGradient id="' . h($id) . '" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="' . $color . '" stop-opacity="' . $opacity . '"/><stop offset="1" stop-color="' . $color . '" stop-opacity="0"/></linearGradient></defs>
    <path d="' . $area . '" fill="url(#' . h($id) . ')"/>
    <polyline points="' . $line . '" fill="none" stroke="' . $color . '" stroke-width="' . $stroke . '" stroke-linecap="round" stroke-linejoin="round"/>
  </svg>';
}

function view_series($stock, $zoom) {
  $all = $stock['series'];
  $keep = $zoom === 3 ? 8 : ($zoom === 2 ? 12 : count($all));
  return array_slice($all, -$keep);
}

function chart_svg($stock, $tab, $zoom) {
  $series = view_series($stock, $zoom);
  $w = 340;
  $h = 190;
  $candles = [];
  for ($i = 1; $i < count($series); $i++) {
    $o = $series[$i - 1];
    $c = $series[$i];
    $span = abs($c - $o);
    $candles[] = [
      'o' => $o,
      'c' => $c,
      'h' => max($o, $c) + $span * 0.35 + $stock['price'] * 0.001,
      'l' => min($o, $c) - $span * 0.35 - $stock['price'] * 0.001,
    ];
  }
  $lows = array_merge(array_column($candles, 'l'), $series);
  $highs = array_merge(array_column($candles, 'h'), $series);
  $min = min($lows);
  $max = max($highs);
  $y = function ($v) use ($min, $max, $h) {
    return 12 + (1 - ($v - $min) / (($max - $min) ?: 1)) * ($h - 28);
  };
  $labels = '';
  $grid = '';
  for ($i = 0; $i < 5; $i++) {
    $v = $max - (($max - $min) * $i) / 4;
    $labels .= '<text x="' . ($w - 4) . '" y="' . ($y($v) + 3) . '" text-anchor="end" fill="#94a3b8" font-size="9">' . number_format($v, 2, '.', '') . '</text>';
    $yy = 12 + (($h - 28) * $i) / 4;
    $grid .= '<line x1="0" y1="' . $yy . '" x2="' . ($w - 46) . '" y2="' . $yy . '" stroke="#eef2f7"/>';
  }
  if ($tab === 'line') {
    $pts = [];
    foreach ($series as $i => $v) {
      $x = ($i / max(count($series) - 1, 1)) * ($w - 52);
      $pts[] = $x . ',' . $y($v);
    }
    return '<svg class="chart-svg" viewBox="0 0 ' . $w . ' ' . $h . '">' . $grid . $labels . '<polyline points="' . implode(' ', $pts) . '" fill="none" stroke="#3d6bff" stroke-width="2.2"/></svg>';
  }
  $slot = ($w - 56) / max(count($candles), 1);
  $bars = '';
  foreach ($candles as $i => $c) {
    $x = $i * $slot + $slot / 2;
    $up = $c['c'] >= $c['o'];
    $color = $up ? '#16a34a' : '#ef4444';
    $top = $y(max($c['o'], $c['c']));
    $bot = $y(min($c['o'], $c['c']));
    $body = max(3, $bot - $top);
    $bars .= '<line x1="' . $x . '" y1="' . $y($c['h']) . '" x2="' . $x . '" y2="' . $y($c['l']) . '" stroke="' . $color . '" stroke-width="1.4"/>
      <rect x="' . ($x - 4) . '" y="' . $top . '" width="8" height="' . $body . '" rx="1" fill="' . $color . '"/>';
  }
  return '<svg class="chart-svg" viewBox="0 0 ' . $w . ' ' . $h . '">' . $grid . $labels . $bars . '</svg>';
}

function ohlc($stock, $zoom) {
  $s = view_series($stock, $zoom);
  return 'O ' . number_format($s[0], 2, '.', '') . ' · H ' . number_format(max($s), 2, '.', '') . ' · L ' . number_format(min($s), 2, '.', '') . ' · C ' . number_format($s[count($s) - 1], 2, '.', '');
}

function candle_markup($candles) {
  $set = '';
  foreach ($candles as $candle) {
    $lift = isset($candle[4]) ? ';--lift:' . (int)$candle[4] . 'px' : '';
    $set .= '<span class="candle ' . $candle[0] . '" style="--h:' . $candle[1] . 'px;--b:' . $candle[2] . 'px;--t:' . $candle[3] . 'px' . $lift . '"><i></i></span>';
  }
  return $set;
}

function watermark($candles = null) {
  if ($candles === null) {
    $candles = [
      ['up', 20, 9, 9],
      ['down', 18, 8, 11],
      ['up', 24, 11, 6],
      ['up', 17, 8, 12],
      ['down', 21, 9, 8],
      ['up', 26, 12, 4],
      ['down', 16, 7, 13],
      ['up', 22, 10, 7],
      ['up', 19, 9, 10],
      ['down', 23, 10, 5],
      ['up', 18, 8, 11],
      ['down', 20, 9, 8],
    ];
  }
  $set = candle_markup($candles);
  return '<div class="watermark" aria-hidden="true"><div class="candle-track"><div class="candle-set">' . $set . '</div><div class="candle-set">' . $set . '</div></div></div>';
}

function page_candles() {
  $patterns = [
    [['up', 18, 8, 6, -8], ['down', 22, 10, 12, 7], ['up', 15, 7, 9, -3], ['up', 25, 11, 4, 10], ['down', 19, 8, 11, -11], ['up', 21, 9, 8, 4], ['down', 16, 7, 13, 9], ['up', 24, 10, 5, -6], ['up', 17, 8, 10, 2], ['down', 23, 10, 6, -9], ['up', 20, 9, 7, 8], ['down', 14, 6, 12, -2]],
    [['down', 21, 9, 10, 6], ['up', 16, 7, 8, -10], ['up', 26, 12, 5, 3], ['down', 18, 8, 12, 11], ['up', 20, 9, 7, -5], ['down', 24, 10, 4, -12], ['up', 15, 7, 11, 8], ['up', 22, 10, 6, -1], ['down', 19, 8, 9, 5], ['up', 25, 11, 3, -8], ['down', 17, 8, 13, 10], ['up', 23, 10, 7, -4]],
    [['up', 14, 6, 12, 9], ['up', 23, 10, 5, -7], ['down', 19, 8, 10, 4], ['down', 16, 7, 8, -11], ['up', 27, 12, 3, 2], ['up', 18, 8, 11, 8], ['down', 22, 9, 6, -3], ['up', 20, 9, 9, -9], ['down', 15, 7, 13, 11], ['up', 24, 11, 4, -5], ['up', 17, 8, 7, 6], ['down', 21, 9, 10, -8]],
    [['down', 17, 8, 11, -4], ['up', 25, 11, 4, 8], ['down', 20, 9, 8, -10], ['up', 15, 7, 12, 5], ['up', 22, 10, 6, 12], ['down', 18, 8, 9, -6], ['up', 26, 12, 3, -1], ['down', 14, 6, 13, 9], ['up', 21, 9, 7, -12], ['up', 19, 8, 10, 3], ['down', 23, 10, 5, 7], ['up', 16, 7, 11, -7]],
  ];
  $rows = '';
  for ($i = 0; $i < 16; $i++) {
    $rows .= '<div class="page-candle-row row-' . ($i % 4) . '">' . watermark($patterns[$i % 4]) . '</div>';
  }
  return '<div class="page-candles" aria-hidden="true">' . $rows . '</div>';
}

function topbar($opts = []) {
  $actions = (($opts['actions'] ?? true) === false) ? '' : '<div class="icon-row">
    <a class="icon-btn" href="' . h(url('notifications')) . '" aria-label="Notifications">' . icon('bell') . (($count = notify_unread_count((string)(app_state()['profile']['phone'] ?? ''))) > 0 ? '<span class="badge">' . (int)$count . '</span>' : '') . '</a>
    <a class="icon-btn" href="' . h(url('settings')) . '" aria-label="Settings">' . icon('gear') . '</a>
  </div>';
  if (($opts['variant'] ?? '') === 'inline') {
    $sub = !empty($opts['sub']) ? '<p class="note">' . h($opts['sub']) . '</p>' : '';
    return '<div class="head"><div class="head-row">
      <div class="brand">' . logo(32) . '<div><h1 style="margin:0;font-size:28px;letter-spacing:-.04em">' . h($opts['title'] ?? '') . '</h1>' . $sub . '</div></div>
    </div></div>';
  }
  $back = '';
  if (!empty($opts['back'])) {
    $title = !empty($opts['title']) ? '<h1>' . h($opts['title']) . '</h1>' : '';
    $back = '<div class="subhead"><a class="back" href="' . h(url($opts['back'])) . '" aria-label="Back">' . icon('left') . '</a>' . $title . '</div>';
  }
  return '<div class="head">
    <div class="head-row">
      <a class="brand" href="' . h(url('home')) . '">' . logo(32) . '<span>Stock <em>Angel</em></span></a>
      ' . $actions . '
    </div>
    ' . $back . '
  </div>';
}

function nav($page) {
  $groups = [
    'home' => ['home'],
    'stocks' => ['stocks'],
    'trades' => ['trades'],
    'wallet' => ['wallet', 'deposit', 'withdraw'],
    'profile' => ['profile', 'details', 'password', 'payout', 'refer', 'download', 'kyc', 'help', 'support', 'ticket', 'thread', 'terms', 'privacy', 'about'],
  ];
  $active = '';
  foreach ($groups as $key => $pages) {
    if (in_array($page, $pages, true)) $active = $key;
  }
  $items = [
    ['home', 'home', 'Home', 'home'],
    ['stocks', 'stocks', 'Stocks', 'chart'],
    ['trades', 'trades', 'Trades', 'swap'],
    ['wallet', 'wallet', 'Wallet', 'wallet'],
    ['profile', 'profile', 'Profile', 'user'],
  ];
  $html = '<nav class="nav">';
  foreach ($items as [$id, $href, $label, $ic]) {
    $html .= '<a class="' . ($active === $id ? 'on' : '') . '" href="' . h(url($href)) . '">' . icon($ic) . '<span>' . $label . '</span></a>';
  }
  return $html . '</nav>';
}

function input_row($name, $placeholder, $ic, $type = 'text', $value = '', $extra = '') {
  $inputType = $type === 'password' ? 'password' : $type;
  $eye = $type === 'password' ? '<button class="eye" type="button" data-toggle-pass="' . h($name) . '" aria-label="Show password">' . icon('eye') . '</button>' : '';
  return '<div class="input">
    <span class="lead">' . icon($ic) . '</span>
    <input id="' . h($name) . '" name="' . h($name) . '" type="' . h($inputType) . '" placeholder="' . h($placeholder) . '" value="' . h($value) . '" ' . $extra . ' />
    ' . $eye . '
  </div>';
}

function menu_item($page, $ic, $title, $sub, $extra = '') {
  $tail = $extra !== '' ? $extra : '<span class="chev">' . icon('chev') . '</span>';
  $subHtml = $sub !== '' ? '<p>' . h($sub) . '</p>' : '';
  return '<a href="' . h(url($page)) . '"><span class="ico">' . icon($ic) . '</span><span><h3>' . h($title) . '</h3>' . $subHtml . '</span>' . $tail . '</a>';
}

function legal_list($items) {
  $html = '<ol class="legal">';
  foreach ($items as $i => $item) {
    $html .= '<li><b>' . ($i + 1) . '.</b><span>' . h($item) . '</span></li>';
  }
  return $html . '</ol>';
}

function filtered_stocks($q, $sector) {
  global $STOCKS;
  $q = strtolower(trim($q));
  $out = [];
  foreach ($STOCKS as $stock) {
    $sectorOk = $sector === 'all' || $stock['sector'] === $sector;
    $textOk = $q === '' || str_contains(strtolower($stock['name']), $q) || str_contains(strtolower($stock['symbol']), $q) || str_contains(strtolower($stock['sector']), $q);
    if ($sectorOk && $textOk) $out[] = $stock;
  }
  return $out;
}

function duration_seconds($trade) {
  if (!empty($trade['duration_sec'])) return (int)$trade['duration_sec'];
  $name = strtolower((string)($trade['duration'] ?? ''));
  if (str_contains($name, '24')) return 86400;
  if (str_contains($name, '12')) return 43200;
  if (str_contains($name, '6')) return 21600;
  return 3600;
}

function format_trade_left($seconds) {
  $left = max(0, (int)$seconds);
  $h = intdiv($left, 3600);
  $m = intdiv($left % 3600, 60);
  $s = $left % 60;
  if ($h > 0) return $h . 'h ' . $m . 'm ' . str_pad((string)$s, 2, '0', STR_PAD_LEFT) . 's';
  return $m . 'm ' . str_pad((string)$s, 2, '0', STR_PAD_LEFT) . 's';
}

function refresh_trades() {
  $state = &app_state();
  $now = time();
  foreach ($state['running'] as &$trade) {
    if (empty($trade['id'])) $trade['id'] = 't' . substr(sha1(($trade['symbol'] ?? '') . '|' . ($trade['amount'] ?? '') . '|' . ($trade['returns_on'] ?? '')), 0, 10);
    $seconds = duration_seconds($trade);
    if (empty($trade['ends_at'])) {
      $trade['started_at'] = $now;
      $trade['ends_at'] = $now + $seconds;
      $trade['duration_sec'] = $seconds;
    }
    $left = (int)$trade['ends_at'] - $now;
    $total = max(1, (int)($trade['duration_sec'] ?? $seconds));
    $trade['ready'] = $left <= 0;
    $trade['left'] = $trade['ready'] ? 'Ready to claim' : format_trade_left($left);
    $trade['progress'] = $trade['ready'] ? 0 : max(0, min(1, $left / $total));
    $trade['returns_on'] = date('d M Y \a\t h:i A', (int)$trade['ends_at']);
  }
  unset($trade);
}

function relative_time($ts) {
  $diff = max(0, time() - (int)$ts);
  if ($diff < 45) return 'Just now';
  if ($diff < 3600) {
    $mins = max(1, intdiv($diff, 60));
    return $mins . ' min ago';
  }
  if ($diff < 86400) {
    $hours = max(1, intdiv($diff, 3600));
    return $hours . ($hours === 1 ? ' hour ago' : ' hours ago');
  }
  $days = intdiv($diff, 86400);
  if ($days < 7) return $days . ($days === 1 ? ' day ago' : ' days ago');
  return date('d M Y \a\t h:i A', (int)$ts);
}

function wallet_meta_prefix($row) {
  $meta = (string)($row['meta'] ?? '');
  if (str_contains($meta, ' · ')) return explode(' · ', $meta, 2)[0];
  $type = $row['type'] ?? '';
  if ($type === 'purchase') return 'Trade Purchase';
  if ($type === 'claim') return 'Trade Claim';
  if ($type === 'withdrawal') return 'Withdrawal';
  if ($type === 'deposit') return 'Deposit';
  return $meta;
}

function wallet_meta_text($row) {
  if (!empty($row['created_at'])) {
    return wallet_meta_prefix($row) . ' · ' . relative_time($row['created_at']);
  }
  return (string)($row['meta'] ?? '');
}

function refresh_wallet() {
  $state = &app_state();
  foreach ($state['wallet'] as &$row) {
    if (empty($row['created_at']) && str_contains((string)($row['meta'] ?? ''), 'Just now')) {
      $matched = 0;
      if (($row['type'] ?? '') === 'purchase') {
        foreach (array_merge($state['running'], $state['completed']) as $trade) {
          if (!empty($trade['started_at']) && str_contains((string)($row['title'] ?? ''), (string)($trade['symbol'] ?? ''))) {
            $matched = (int)$trade['started_at'];
            break;
          }
        }
      }
      $row['created_at'] = $matched ?: time();
    }
    if (!empty($row['created_at'])) $row['meta'] = wallet_meta_text($row);
  }
  unset($row);
}

function refresh_money_ids() {
  $state = &app_state();
  foreach ($state['withdrawals'] as $i => &$row) {
    if (empty($row['id'])) $row['id'] = 'wd_' . $i . '_' . substr(sha1(($row['title'] ?? '') . '|' . ($row['date'] ?? '') . '|' . ($row['amount'] ?? '')), 0, 8);
  }
  unset($row);
}
