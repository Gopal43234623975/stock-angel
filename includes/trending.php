<?php

function trending_default_symbols() {
  return ['HDFCBANK', 'LT', 'MARUTI', 'AXISBANK', 'SBIN'];
}

function trending_store_read() {
  if (function_exists('db_ready') && db_ready()) {
    $data = kv_get('trending', null);
    return is_array($data) ? $data : [];
  }
  $path = dirname(__DIR__) . '/data/trending.json';
  $private = dirname(__DIR__, 2) . '/stock-angel-private/trending.json';
  $file = is_file($private) ? $private : $path;
  if (!is_file($file)) return [];
  $data = json_decode((string)file_get_contents($file), true);
  return is_array($data) ? $data : [];
}

function trending_store_write($data) {
  if (function_exists('db_ready') && db_ready()) {
    kv_set('trending', $data);
    return;
  }
  $private = dirname(__DIR__, 2) . '/stock-angel-private';
  $path = (is_dir($private) && is_writable($private)) ? $private . '/trending.json' : dirname(__DIR__) . '/data/trending.json';
  file_put_contents($path, json_encode($data, JSON_PRETTY_PRINT), LOCK_EX);
}

function trending_all_symbols() {
  global $STOCKS;
  $symbols = [];
  foreach ($STOCKS as $stock) {
    $symbol = (string)($stock['symbol'] ?? '');
    if ($symbol !== '') $symbols[] = $symbol;
  }
  return $symbols;
}

function trending_rotate_if_needed($symbols, $rotatedAt) {
  $now = time();
  if ($rotatedAt > 0 && ($now - $rotatedAt) < 86400 && count($symbols) === 5) {
    return [$symbols, $rotatedAt];
  }
  $pool = trending_all_symbols();
  $current = array_values(array_unique($symbols ?: trending_default_symbols()));
  while (count($current) < 5 && $pool) {
    $pick = $pool[array_rand($pool)];
    if (!in_array($pick, $current, true)) $current[] = $pick;
  }
  $current = array_slice($current, 0, 5);
  if ($rotatedAt > 0) {
    $indexes = array_rand(array_flip([0, 1, 2, 3, 4]), 3);
    if (!is_array($indexes)) $indexes = [$indexes];
    $available = array_values(array_diff($pool, $current));
    shuffle($available);
    foreach ($indexes as $i => $slot) {
      if (!isset($available[$i])) break;
      $current[(int)$slot] = $available[$i];
    }
  }
  return [$current, $now];
}

function trending_symbols() {
  $stored = trending_store_read();
  $symbols = is_array($stored['symbols'] ?? null) ? $stored['symbols'] : trending_default_symbols();
  $rotatedAt = (int)($stored['rotated_at'] ?? 0);
  [$next, $when] = trending_rotate_if_needed($symbols, $rotatedAt);
  if ($next !== $symbols || $when !== $rotatedAt) {
    trending_store_write(['symbols' => $next, 'rotated_at' => $when]);
  }
  return $next;
}
