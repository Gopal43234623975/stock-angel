<?php

function make_series($seed, $n = 20) {
  $x = $seed;
  $v = 40;
  $out = [];
  for ($i = 0; $i < $n; $i++) {
    $x = ($x * 1103515245 + 12345) & 0x7fffffff;
    $v += ($x % 9) - 4;
    $out[] = $v;
  }
  return $out;
}

function with_series($stock, $index) {
  $raw = make_series(800 + $index * 91);
  $min = min($raw);
  $max = max($raw);
  $low = $stock['price'] * 0.986;
  $high = $stock['price'] * 1.012;
  $series = [];
  foreach ($raw as $v) {
    $series[] = $low + (($v - $min) / (($max - $min) ?: 1)) * ($high - $low);
  }
  $series[count($series) - 1] = $stock['price'];
  $stock['series'] = $series;
  return $stock;
}

$RAW_STOCKS = [
  ['symbol' => 'HDFCBANK', 'name' => 'HDFC Bank', 'sector' => 'Banking', 'price' => 1648.15, 'change' => 1.84, 'color' => '#0b3a82', 'mark' => 'HDFC', 'about' => 'Leading private sector bank offering retail and corporate banking across India.', 'promoter' => 'HDFC group & public shareholders', 'office' => 'Mumbai, Maharashtra, India'],
  ['symbol' => 'LT', 'name' => 'Larsen & Toubro', 'sector' => 'Infrastructure', 'price' => 3604.2, 'change' => 1.57, 'color' => '#1d4ed8', 'mark' => 'L&T', 'about' => 'Engineering and construction major across infrastructure, energy and defence.', 'promoter' => 'Employee trust & promoter group', 'office' => 'Mumbai, Maharashtra, India'],
  ['symbol' => 'MARUTI', 'name' => 'Maruti Suzuki', 'sector' => 'Automobile', 'price' => 12450, 'change' => 0.71, 'color' => '#e11d48', 'mark' => 'MS', 'about' => 'India’s largest passenger vehicle manufacturer.', 'promoter' => 'Suzuki Motor Corporation', 'office' => 'New Delhi, India'],
  ['symbol' => 'AXISBANK', 'name' => 'Axis Bank', 'sector' => 'Banking', 'price' => 1124.7, 'change' => 0.99, 'color' => '#7f1d1d', 'mark' => 'AXIS', 'about' => 'Private sector bank with retail, corporate and digital banking.', 'promoter' => 'Institutional & public shareholders', 'office' => 'Mumbai, Maharashtra, India'],
  ['symbol' => 'RELIANCE', 'name' => 'Reliance Industries', 'sector' => 'Energy', 'price' => 2945.3, 'change' => 1.51, 'color' => '#b45309', 'mark' => 'RIL', 'about' => 'Diversified company with energy, retail and digital services.', 'promoter' => 'Ambani family & promoter group', 'office' => 'Mumbai, Maharashtra, India'],
  ['symbol' => 'SBIN', 'name' => 'State Bank of India', 'sector' => 'Banking', 'price' => 812.55, 'change' => 1.05, 'color' => '#1d4ed8', 'mark' => 'SBI', 'about' => 'India’s largest public sector bank.', 'promoter' => 'Government of India', 'office' => 'Mumbai, Maharashtra, India'],
  ['symbol' => 'BPCL', 'name' => 'Bharat Petroleum', 'sector' => 'Energy', 'price' => 312.45, 'change' => 0.4, 'color' => '#ca8a04', 'mark' => 'BP', 'about' => 'Oil refining and fuel marketing company.', 'promoter' => 'Government of India', 'office' => 'Mumbai, Maharashtra, India'],
  ['symbol' => 'YESBANK', 'name' => 'Yes Bank', 'sector' => 'Banking', 'price' => 24.6, 'change' => 1.75, 'color' => '#dc2626', 'mark' => 'YES', 'about' => 'Private sector bank focused on retail and SME lending.', 'promoter' => 'Public & institutional investors', 'office' => 'Mumbai, Maharashtra, India'],
  ['symbol' => 'TECHM', 'name' => 'Tech Mahindra', 'sector' => 'Information Technology', 'price' => 1612.4, 'change' => 3.17, 'color' => '#dc2626', 'mark' => 'TM', 'about' => 'IT services and consulting company of the Mahindra group.', 'promoter' => 'Mahindra & Mahindra', 'office' => 'Pune, Maharashtra, India'],
  ['symbol' => 'HEROMOTOCO', 'name' => 'Hero MotoCorp', 'sector' => 'Automobile', 'price' => 5480, 'change' => 0.41, 'color' => '#111827', 'mark' => 'HERO', 'about' => 'Manufacturer of motorcycles and scooters.', 'promoter' => 'Munjal family', 'office' => 'New Delhi, India'],
  ['symbol' => 'BHARTIARTL', 'name' => 'Bharti Airtel', 'sector' => 'Telecom', 'price' => 1524.9, 'change' => 0.98, 'color' => '#ef4444', 'mark' => 'airtel', 'about' => 'Telecom operator with mobile, broadband and digital services.', 'promoter' => 'Bharti group', 'office' => 'New Delhi, India'],
  ['symbol' => 'ADANIGREEN', 'name' => 'Adani Green Energy', 'sector' => 'Energy', 'price' => 1875.4, 'change' => 1.24, 'color' => '#15803d', 'mark' => 'AGEL', 'about' => 'Renewable energy company building solar and wind plants.', 'promoter' => 'Adani group', 'office' => 'Ahmedabad, Gujarat, India'],
  ['symbol' => 'ADANIPORTS', 'name' => 'Adani Ports & SEZ', 'sector' => 'Infrastructure', 'price' => 1398.6, 'change' => 1.32, 'color' => '#0369a1', 'mark' => 'APSEZ', 'about' => 'Port operator and logistics company.', 'promoter' => 'Adani group', 'office' => 'Ahmedabad, Gujarat, India'],
  ['symbol' => 'ADANIPOWER', 'name' => 'Adani Power', 'sector' => 'Energy', 'price' => 586.2, 'change' => 0.98, 'color' => '#0369a1', 'mark' => 'APL', 'about' => 'Thermal power generation company.', 'promoter' => 'Adani group', 'office' => 'Ahmedabad, Gujarat, India'],
  ['symbol' => 'BAJFINANCE', 'name' => 'Bajaj Finance', 'sector' => 'Banking', 'price' => 6890, 'change' => 1.86, 'color' => '#1d4ed8', 'mark' => 'BAJAJ', 'about' => 'Non-bank lender for consumer and SME finance.', 'promoter' => 'Bajaj Finserv', 'office' => 'Pune, Maharashtra, India'],
  ['symbol' => 'BAJAJFINSV', 'name' => 'Bajaj Finserv', 'sector' => 'Banking', 'price' => 1592.5, 'change' => 2.6, 'color' => '#1e3a8a', 'mark' => 'BFS', 'about' => 'Financial services group for lending, insurance and investments.', 'promoter' => 'Bajaj group', 'office' => 'Pune, Maharashtra, India'],
  ['symbol' => 'TCS', 'name' => 'Tata Consultancy Services', 'sector' => 'Information Technology', 'price' => 4125.4, 'change' => 0.62, 'color' => '#1d4ed8', 'mark' => 'TCS', 'about' => 'IT services, consulting and business solutions company.', 'promoter' => 'Tata group', 'office' => 'Mumbai, Maharashtra, India'],
  ['symbol' => 'INFY', 'name' => 'Infosys', 'sector' => 'Information Technology', 'price' => 1876.25, 'change' => 1.12, 'color' => '#0284c7', 'mark' => 'INFY', 'about' => 'Digital services and consulting company.', 'promoter' => 'Founders & institutions', 'office' => 'Bengaluru, Karnataka, India'],
  ['symbol' => 'SUNPHARMA', 'name' => 'Sun Pharma', 'sector' => 'Healthcare', 'price' => 1788.9, 'change' => 0.84, 'color' => '#ea580c', 'mark' => 'SUN', 'about' => 'Pharmaceutical company with a global generics business.', 'promoter' => 'Dilip Shanghvi & family', 'office' => 'Mumbai, Maharashtra, India'],
  ['symbol' => 'DLF', 'name' => 'DLF', 'sector' => 'Real Estate', 'price' => 842.15, 'change' => 1.21, 'color' => '#15803d', 'mark' => 'DLF', 'about' => 'Developer of homes, offices and retail spaces.', 'promoter' => 'Singh family', 'office' => 'Gurugram, Haryana, India'],
];

$RAW_STOCKS = array_merge($RAW_STOCKS, require __DIR__ . '/stocks_more.php');

$STOCKS = [];
foreach ($RAW_STOCKS as $i => $stock) {
  $STOCKS[] = with_series($stock, $i);
}

$SECTORS = [
  ['id' => 'Banking', 'name' => 'Banking', 'change' => 1.63, 'icon' => 'bank'],
  ['id' => 'Telecom', 'name' => 'Telecom', 'change' => 1.12, 'icon' => 'wifi'],
  ['id' => 'Real Estate', 'name' => 'Real Estate', 'change' => 1.78, 'icon' => 'home'],
  ['id' => 'Energy', 'name' => 'Energy', 'change' => 1.03, 'icon' => 'flame'],
  ['id' => 'Information Technology', 'name' => 'IT', 'change' => 2.34, 'icon' => 'cpu'],
  ['id' => 'Infrastructure', 'name' => 'Infrastructure', 'change' => 0.29, 'icon' => 'building'],
  ['id' => 'Automobile', 'name' => 'Automobile', 'change' => 0.82, 'icon' => 'car'],
  ['id' => 'Healthcare', 'name' => 'Healthcare', 'change' => 1.37, 'icon' => 'heart'],
];

$DURATIONS = [
  ['id' => '1h', 'label' => '1h', 'name' => '1 hour', 'rate' => 0.2],
  ['id' => '6h', 'label' => '6h', 'name' => '6 hours', 'rate' => 0.25],
  ['id' => '12h', 'label' => '12h', 'name' => '12 hours', 'rate' => 0.3],
  ['id' => '24h', 'label' => '24h', 'name' => '24 hours', 'rate' => 0.4],
];

$AMOUNTS = [500, 1000, 2000, 5000];

$FAQS = [
  ['How do I add money to my wallet?', 'Open Wallet and tap Add Funds. Enter an amount or choose a quick chip, then tap Pay via UPI. The wallet is credited after the payment shows as approved.'],
  ['What is the minimum investment?', 'The minimum amount for a stock trade is ₹500.'],
  ['How do trades work?', 'Pick a stock, enter an amount and choose a duration of 1, 6, 12 or 24 hours. A fixed return is added when that duration ends. Claim it from the Trades tab.'],
  ['How do I withdraw money?', 'Open Wallet and tap Withdraw. Choose Bank Card or UPI ID, enter at least ₹400, and submit. KYC must be verified and the account must be in your name.'],
  ['How does Refer & Earn work?', 'Share your invite link from Profile. Invite code is optional at register. When a friend joins with your link and deposits, you get 10% of that deposit as commission.'],
  ['Why complete KYC?', 'KYC verification is required before withdrawals are processed.'],
  ['How do I change my password?', 'Go to Profile, open Personal Details, then Change Password. Enter the new password twice and save.'],
  ['Where do I see my trade updates?', 'Open the Trades tab. Running trades show the time left. Completed trades show the amount you received and the profit.'],
];

$TERMS = [
  'You must be 18 years or older to use Stock Angel.',
  'Each account belongs to one person; keep your password private.',
  'Trades are final once confirmed and cannot be cancelled.',
  'Trade returns are credited after the chosen duration ends.',
  'Withdrawals are paid only to a bank account or UPI ID in your own name.',
  'KYC verification is required before withdrawals are processed.',
  'We may suspend accounts involved in fraud or misuse.',
];

$PRIVACY = [
  'We store your name, mobile number, optional email and profile photo.',
  'KYC documents are stored privately and seen only by our verification team.',
  'We never ask for your UPI PIN or banking password. Please do not enter them anywhere on this platform.',
  'Bank details are used only to process your withdrawals.',
  'We never sell your personal data.',
];

$ABOUT = [
  'Stock Angel lets you trade India’s top stocks directly from your wallet.',
  'Choose a trade duration of 1, 6, 12 or 24 hours and earn a fixed return when it completes.',
  'Deposit by UPI, track your trades, and withdraw to your bank — all in one app.',
  'Invite friends with your referral link and earn rewards on their deposits.',
];

$MEMBERS = [
  'Anup Nishad', 'Chhotka Maddi', 'Tyt', 'JOY KUMAR DEY', 'Rajeev Yadav', 'Ankit Ak',
  'Sakil Ahmed', 'Pawan', 'Nilesh Pawara', 'Rahul Das', 'Suman Ghosh', 'Imran Ali',
];

$BANNERS = [
  ['src' => 'src/banners/banner-1.jpg', 'alt' => 'Angel Stocks. Invest in Indian stocks and earn steady returns', 'page' => 'stocks'],
  ['src' => 'src/banners/banner-2.jpg', 'alt' => 'Instant UPI deposit. Add money in seconds', 'page' => 'deposit'],
  ['src' => 'src/banners/banner-3.jpg', 'alt' => 'Easy withdraw straight to your bank account', 'page' => 'withdraw'],
  ['src' => 'src/banners/banner-4.jpg', 'alt' => 'Refer and earn. Invite friends and get rewarded', 'page' => 'refer'],
];

define('REF_CODE', 'AB442AB56C8B76E3');
define('REF_LINK', 'https://stockangel.in/auth?ref=AB442AB56C8B76E3');

function stock_by_symbol($symbol) {
  global $STOCKS;
  foreach ($STOCKS as $stock) {
    if ($stock['symbol'] === $symbol) return $stock;
  }
  return null;
}

function duration_by_id($id) {
  global $DURATIONS;
  foreach ($DURATIONS as $duration) {
    if ($duration['id'] === $id) return $duration;
  }
  return null;
}
