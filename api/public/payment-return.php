<?php

require_once dirname(__DIR__, 2) . '/includes/watchglb.php';
require_once dirname(__DIR__, 2) . '/includes/pay_store.php';

header('Cache-Control: no-store');
header('Referrer-Policy: no-referrer');
header('Content-Type: text/html; charset=UTF-8');

$ref = '';
if (isset($_GET['order'])) $ref = trim((string)$_GET['order']);
if ($ref === '' && isset($_POST['order'])) $ref = trim((string)$_POST['order']);
if ($ref === '' && isset($_POST['mchOrderNo'])) $ref = trim((string)$_POST['mchOrderNo']);
if ($ref === '' && isset($_POST['mch_order_no'])) $ref = trim((string)$_POST['mch_order_no']);

$host = (string)($_SERVER['HTTP_HOST'] ?? '');
$allowed = return_hosts();
$safeHost = in_array($host, $allowed, true);
$target = 'index.php?page=deposit';
if ($safeHost && watchglb_valid_order_ref($ref)) {
  $order = pay_store_get($ref);
  if (is_array($order) && ($order['purpose'] ?? '') === 'kyc') {
    $target = 'index.php?page=kyc';
  } else {
    $target .= '&order=' . rawurlencode($ref);
  }
}
$origin = site_origin();
$href = $origin . '/' . ltrim($target, '/');
if (str_starts_with($target, 'index.php')) {
  $href = rtrim($origin, '/') . '/' . $target;
}
$escaped = htmlspecialchars($href, ENT_QUOTES, 'UTF-8');
$json = json_encode($href, JSON_UNESCAPED_SLASHES);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Returning to the app</title>
</head>
<body>
  <p>Checking payment status</p>
  <p><a href="<?php echo $escaped; ?>" target="_top">Continue</a></p>
  <script>
    (function () {
      var url = <?php echo $json; ?>;
      try { window.top.location.replace(url); } catch (e) { window.location.replace(url); }
    })();
  </script>
</body>
</html>
