<?php
/**
 * Khashi Bot — Live Auto-Pay Telegram Mini App Checkout
 * Presents bank card number, exact unique payable amount (Toman & Rial),
 * 1-tap copy buttons, animated 5-minute SVG countdown timer, warning banner,
 * and live polling for automatic Bank SMS confirmation.
 */

date_default_timezone_set('Asia/Tehran');

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../botapi.php';
require_once __DIR__ . '/../function.php';

function ap_parse_created_ts(string $dec): int
{
    if (preg_match('/^AUTOPAY:(\d+)/', $dec, $m)) {
        return (int) $m[1];
    }
    return 0;
}

function ap_format_card(string $card): string
{
    $digits = preg_replace('/\D+/', '', $card);
    if (strlen($digits) === 16) {
        return trim(chunk_split($digits, 4, ' '));
    }
    return $card;
}

function ap_render_notice(string $title, string $message, string $icon = '⚠️', int $httpCode = 200): void
{
    http_response_code($httpCode);
    $t = htmlspecialchars($title, ENT_QUOTES, 'UTF-8');
    $m = htmlspecialchars($message, ENT_QUOTES, 'UTF-8');
    echo <<<HTML
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1,maximum-scale=1,user-scalable=no">
<title>{$t}</title>
<script src="https://telegram.org/js/telegram-web-app.js"></script>
<style>
  * { box-sizing: border-box; margin: 0; padding: 0; }
  body {
    font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Tahoma, sans-serif;
    background: radial-gradient(circle at top, #13203d 0%, #070b14 65%);
    color: #f1f5f9;
    min-height: 100vh;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 20px;
  }
  .card {
    width: 100%;
    max-width: 400px;
    background: rgba(15, 23, 42, 0.82);
    border: 1px solid rgba(148, 163, 184, 0.18);
    border-radius: 24px;
    padding: 28px 22px;
    text-align: center;
    backdrop-filter: blur(18px);
    box-shadow: 0 20px 50px rgba(0, 0, 0, 0.5);
  }
  .icon { font-size: 46px; margin-bottom: 14px; }
  h1 { font-size: 18px; margin-bottom: 10px; color: #f8fafc; }
  p { font-size: 14px; line-height: 1.7; color: #cbd5e1; margin-bottom: 22px; }
  button {
    width: 100%;
    padding: 13px 18px;
    border: none;
    border-radius: 14px;
    background: linear-gradient(135deg, #2563eb, #1d4ed8);
    color: #fff;
    font-size: 15px;
    font-weight: 700;
    cursor: pointer;
  }
</style>
</head>
<body>
  <div class="card">
    <div class="icon">{$icon}</div>
    <h1>{$t}</h1>
    <p>{$m}</p>
    <button onclick="try{Telegram.WebApp.close();}catch(e){window.close();}">بستن صفحه</button>
  </div>
<script>try{Telegram.WebApp.ready();Telegram.WebApp.expand();}catch(e){}</script>
</body>
</html>
HTML;
    exit;
}

// 1. Verify HMAC signature
$uid = trim((string) ($_GET['uid'] ?? ''));
$sig = trim((string) ($_GET['sig'] ?? ''));
$expectedSig = ($uid !== '' && ctype_digit($uid) && !empty($APIKEY))
    ? hash_hmac('sha256', 'autopay:' . $uid, md5((string) $APIKEY))
    : '';

if ($expectedSig === '' || $sig === '' || !hash_equals($expectedSig, $sig)) {
    if (($_GET['action'] ?? '') === 'poll') {
        header('Content-Type: application/json; charset=utf-8');
        http_response_code(403);
        echo json_encode(['ok' => false, 'error' => 'forbidden']);
        exit;
    }
    ap_render_notice('دسترسی نامعتبر', 'لینک پرداخت معتبر نیست. لطفاً دوباره از داخل ربات روی دکمه «تایید خودکار» بزنید.', '🔒', 403);
}

// 2. Polling endpoint
if (($_GET['action'] ?? '') === 'poll') {
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

    $orderId = trim((string) ($_GET['order'] ?? ''));
    if ($orderId === '') {
        echo json_encode(['ok' => false, 'error' => 'missing_order']);
        exit;
    }

    $st = $pdo->prepare('SELECT id_order, id_user, price, payment_Status, dec_not_confirmed FROM payment_report WHERE id_order = ? AND id_user = ? LIMIT 1');
    $st->execute([$orderId, $uid]);
    $row = $st->fetch(PDO::FETCH_ASSOC);

    if (!$row) {
        echo json_encode(['ok' => false, 'error' => 'not_found']);
        exit;
    }

    $isPaid = ($row['payment_Status'] === 'paid');
    $createdTs = ap_parse_created_ts((string) ($row['dec_not_confirmed'] ?? ''));
    $remaining = $isPaid ? 0 : max(0, 300 - (time() - ($createdTs ?: time())));

    echo json_encode([
        'ok'        => true,
        'status'    => (string) $row['payment_Status'],
        'paid'      => $isPaid,
        'remaining' => $remaining,
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

// 3. Ensure SMS Auto-Verify is enabled
if (config_get('setting', 'sms_autoverify_enabled') !== '1') {
    ap_render_notice(
        'تایید خودکار غیرفعال است',
        'در حال حاضر سیستم تایید خودکار پیامک بانکی غیرفعال شده است. لطفاً این صفحه را ببندید و از گزینه «ارسال فیش (تایید دستی)» استفاده کنید.',
        '⏸'
    );
}

$user = select('user', '*', 'id', $uid, 'select');
if (!is_array($user)) {
    ap_render_notice('کاربر یافت نشد', 'اطلاعات کاربری شما در ربات یافت نشد. لطفاً یک‌بار /start بزنید.', '❌');
}

// Random active bank card fallback
$cardStmt = $pdo->query('SELECT cardnumber, namecard FROM card_number ORDER BY RAND() LIMIT 1');
$cardRow = $cardStmt ? $cardStmt->fetch(PDO::FETCH_ASSOC) : null;
if (!$cardRow || empty($cardRow['cardnumber'])) {
    ap_render_notice('شماره کارت ثبت نشده', 'شماره کارتی برای پرداخت در سیستم ثبت نشده است. با پشتیبانی تماس بگیرید.', '💳');
}

$cardNumber = (string) $cardRow['cardnumber'];
$cardHolder = (string) ($cardRow['namecard'] ?? '');

// 4. Resolve active pending purchase or reuse existing AUTOPAY order
$step = (string) ($user['step'] ?? '');
$existingRow = null;
$baseAmount = 0;
$tagPrefix = '';
$linkTable = '';
$linkKeyCol = '';
$linkKeyVal = '';
$orderLabel = 'شارژ کیف پول';

if ($step === 'get_step_payment_buy') {
    $invId = (string) ($user['Processing_value_one'] ?? '');
    $inv = select('invoice', '*', 'id_invoice', $invId, 'select');
    if (is_array($inv) && ($inv['Status'] ?? '') === 'unpaid') {
        $baseAmount = (int) ($inv['payable_amount'] ?? 0);
        $tagPrefix = "BUY:{$invId}";
        $linkTable = 'invoice';
        $linkKeyCol = 'id_invoice';
        $linkKeyVal = $invId;
        $orderLabel = 'خرید اشتراک';
        if (!empty($inv['id_payment'])) {
            $st = $pdo->prepare('SELECT * FROM payment_report WHERE id_order = ? AND id_user = ? LIMIT 1');
            $st->execute([$inv['id_payment'], $uid]);
            $cand = $st->fetch(PDO::FETCH_ASSOC);
            if ($cand) {
                $cts = ap_parse_created_ts((string) ($cand['dec_not_confirmed'] ?? ''));
                if ($cand['payment_Status'] === 'paid' || ($cand['payment_Status'] === 'Unpaid' && $cts > 0 && (time() - $cts) < 300)) {
                    $existingRow = $cand;
                }
            }
        }
    }
} elseif ($step === 'get_step_payment_service') {
    $srvId = (string) ($user['Processing_value_one'] ?? '');
    $srv = select('service_other', '*', 'id', $srvId, 'select');
    if (is_array($srv) && ($srv['status'] ?? '') === 'unpaid') {
        $baseAmount = (int) ($srv['payable_amount'] ?? 0);
        $tagPrefix = "SRV:{$srvId}";
        $linkTable = 'service_other';
        $linkKeyCol = 'id';
        $linkKeyVal = $srvId;
        $orderLabel = 'تمدید / حجم اضافه';
        if (!empty($srv['id_payment'])) {
            $st = $pdo->prepare('SELECT * FROM payment_report WHERE id_order = ? AND id_user = ? LIMIT 1');
            $st->execute([$srv['id_payment'], $uid]);
            $cand = $st->fetch(PDO::FETCH_ASSOC);
            if ($cand) {
                $cts = ap_parse_created_ts((string) ($cand['dec_not_confirmed'] ?? ''));
                if ($cand['payment_Status'] === 'paid' || ($cand['payment_Status'] === 'Unpaid' && $cts > 0 && (time() - $cts) < 300)) {
                    $existingRow = $cand;
                }
            }
        }
    }
} elseif ($step === 'get_step_payment') {
    $baseAmount = (int) ($user['Processing_value'] ?? 0);
    $tagPrefix = "TOPUP:{$baseAmount}";
    $orderLabel = 'شارژ کیف پول';
    if ($baseAmount > 0) {
        $like = "AUTOPAY:%:TOPUP:{$baseAmount}|%";
        $cutoff = date('Y/m/d H:i:s', time() - 300);
        $st = $pdo->prepare("SELECT * FROM payment_report WHERE id_user = ? AND Payment_Method = 'cart to cart' AND payment_Status IN ('Unpaid','paid') AND dec_not_confirmed LIKE ? AND time >= ? ORDER BY id DESC LIMIT 1");
        $st->execute([$uid, $like, $cutoff]);
        $cand = $st->fetch(PDO::FETCH_ASSOC);
        if ($cand) {
            $existingRow = $cand;
        }
    }
} else {
    // Fallback if payment already succeeded moments ago and step changed to 'home'
    $cutoff = date('Y/m/d H:i:s', time() - 600);
    $st = $pdo->prepare("SELECT * FROM payment_report WHERE id_user = ? AND Payment_Method = 'cart to cart' AND time >= ? AND (dec_not_confirmed LIKE 'AUTOPAY:%' OR payment_Status = 'paid') ORDER BY id DESC LIMIT 1");
    $st->execute([$uid, $cutoff]);
    $cand = $st->fetch(PDO::FETCH_ASSOC);
    if ($cand) {
        $cts = ap_parse_created_ts((string) ($cand['dec_not_confirmed'] ?? ''));
        if ($cand['payment_Status'] === 'paid' || ($cand['payment_Status'] === 'Unpaid' && $cts > 0 && (time() - $cts) < 300)) {
            $existingRow = $cand;
        }
    }
}

$orderId = '';
$finalAmount = 0;
$createdTs = time();
$alreadyPaid = false;

if ($existingRow) {
    $orderId = (string) $existingRow['id_order'];
    $finalAmount = (int) $existingRow['price'];
    $alreadyPaid = ($existingRow['payment_Status'] === 'paid');
    $dec = (string) ($existingRow['dec_not_confirmed'] ?? '');
    $createdTs = ap_parse_created_ts($dec) ?: time();
    if (str_contains($dec, '|')) {
        $parts = explode('|', $dec);
        if (!empty($parts[1])) {
            $cardNumber = $parts[1];
        }
        if (isset($parts[2]) && $parts[2] !== '') {
            $cardHolder = $parts[2];
        }
    }
} else {
    if ($baseAmount <= 0 || $tagPrefix === '') {
        ap_render_notice('سفارش فعالی یافت نشد', 'لطفاً این صفحه را ببندید و از داخل ربات مجدداً اشتراک یا مبلغ شارژ خود را انتخاب کنید.', 'ℹ️');
    }

    $minCart = (int) (config_get('pay', 'minbalancecart') ?: 0);
    $maxCart = (int) (config_get('pay', 'maxbalancecart') ?: 0);
    if (($minCart > 0 && $baseAmount < $minCart) || ($maxCart > 0 && $baseAmount > $maxCart)) {
        ap_render_notice(
            'مبلغ خارج از بازه مجاز',
            'مبلغ مجاز کارت‌به‌کارت بین ' . number_format($minCart) . ' تا ' . number_format($maxCart) . ' تومان است.',
            '⚠️'
        );
    }

    // Generate unique amount with 3 random digits (avoiding active invoices in last 90 mins)
    $cutoffUsed = date('Y/m/d H:i:s', time() - 5400);
    $usedStmt = $pdo->prepare("SELECT price FROM payment_report WHERE payment_Status IN ('Unpaid', 'waiting') AND Payment_Method = 'cart to cart' AND time >= ?");
    $usedStmt->execute([$cutoffUsed]);
    $usedAmounts = array_flip(array_map('intval', $usedStmt->fetchAll(PDO::FETCH_COLUMN)));

    $finalAmount = $baseAmount + random_int(101, 999);
    for ($i = 0; $i < 40; $i++) {
        $candAmt = $baseAmount + random_int(101, 999);
        if (!isset($usedAmounts[$candAmt])) {
            $finalAmount = $candAmt;
            break;
        }
    }

    $orderId = 'AP' . date('ymd') . strtoupper(bin2hex(random_bytes(3)));
    $createdTs = time();
    $nowStr = date('Y/m/d H:i:s', $createdTs);
    $meta = "AUTOPAY:{$createdTs}:{$tagPrefix}|{$cardNumber}|{$cardHolder}";

    $ins = $pdo->prepare("INSERT INTO payment_report (id_user, id_order, time, price, payment_Status, Payment_Method, dec_not_confirmed) VALUES (?, ?, ?, ?, 'Unpaid', 'cart to cart', ?)");
    $ins->execute([$uid, $orderId, $nowStr, $finalAmount, $meta]);
    clearSelectCache('payment_report');

    // Link payment_report to invoice / service_other WITHOUT resetting user.step so manual fallback still works
    if ($linkTable === 'invoice' && $linkKeyVal !== '') {
        update('invoice', 'id_payment', $orderId, $linkKeyCol, $linkKeyVal);
    } elseif ($linkTable === 'service_other' && $linkKeyVal !== '') {
        update('service_other', 'id_payment', $orderId, $linkKeyCol, $linkKeyVal);
    }
}

$remainingSec = $alreadyPaid ? 0 : max(0, 300 - (time() - $createdTs));
$rawCardDigits = preg_replace('/\D+/', '', $cardNumber) ?: $cardNumber;
$formattedCard = ap_format_card($cardNumber);
$cardHolderEsc = htmlspecialchars($cardHolder, ENT_QUOTES, 'UTF-8');
$orderLabelEsc = htmlspecialchars($orderLabel, ENT_QUOTES, 'UTF-8');
$orderIdEsc = htmlspecialchars($orderId, ENT_QUOTES, 'UTF-8');
$tomanFmt = number_format($finalAmount);
$tomanHead = substr($tomanFmt, 0, -3);
$tomanTail = substr($tomanFmt, -3);
$rialAmount = $finalAmount * 10;
$rialFmt = number_format($rialAmount);
$pollBase = 'autopay.php?action=poll&uid=' . rawurlencode($uid) . '&sig=' . rawurlencode($sig) . '&order=' . rawurlencode($orderId);
$pollBaseJs = json_encode($pollBase);
$alreadyPaidJs = $alreadyPaid ? 'true' : 'false';
?>
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1,maximum-scale=1,user-scalable=no">
<title>پرداخت خودکار — <?= $orderLabelEsc ?></title>
<script src="https://telegram.org/js/telegram-web-app.js"></script>
<style>
  :root {
    --bg: #070b14;
    --card: rgba(15, 23, 42, 0.84);
    --border: rgba(148, 163, 184, 0.16);
    --text: #f1f5f9;
    --muted: #94a3b8;
    --emerald: #10b981;
    --cyan: #06b6d4;
    --amber: #f59e0b;
    --red: #ef4444;
  }
  * { box-sizing: border-box; margin: 0; padding: 0; -webkit-tap-highlight-color: transparent; }
  body {
    font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Tahoma, sans-serif;
    background:
      radial-gradient(circle at 80% 0%, rgba(16, 185, 129, 0.16), transparent 45%),
      radial-gradient(circle at 15% 15%, rgba(6, 182, 212, 0.14), transparent 40%),
      var(--bg);
    color: var(--text);
    min-height: 100vh;
    padding: 16px 14px 28px;
  }
  .wrap { max-width: 430px; margin: 0 auto; }
  .header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 14px;
  }
  .badge {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    font-size: 12px;
    font-weight: 700;
    padding: 6px 12px;
    border-radius: 999px;
    background: rgba(16, 185, 129, 0.14);
    border: 1px solid rgba(16, 185, 129, 0.35);
    color: #6ee7b7;
  }
  .badge.warn { background: rgba(245, 158, 11, 0.14); border-color: rgba(245, 158, 11, 0.4); color: #fcd34d; }
  .badge.err  { background: rgba(239, 68, 68, 0.14); border-color: rgba(239, 68, 68, 0.4); color: #fca5a5; }
  .pulse {
    width: 8px; height: 8px; border-radius: 50%;
    background: currentColor;
    animation: pulse 1.3s infinite ease-in-out;
  }
  @keyframes pulse {
    0%, 100% { transform: scale(0.9); opacity: 1; }
    50% { transform: scale(1.35); opacity: 0.45; }
  }
  .order-tag { font-size: 12px; color: var(--muted); direction: ltr; font-family: monospace; }

  .card {
    background: var(--card);
    border: 1px solid var(--border);
    border-radius: 22px;
    padding: 18px 16px;
    margin-bottom: 12px;
    backdrop-filter: blur(18px);
    box-shadow: 0 14px 40px rgba(0, 0, 0, 0.38);
  }

  /* Timer Ring */
  .timer-card { text-align: center; padding: 18px 16px 14px; }
  .ring-wrap { position: relative; width: 132px; height: 132px; margin: 0 auto 10px; }
  .ring-wrap svg { transform: rotate(-90deg); width: 132px; height: 132px; }
  .ring-bg { fill: none; stroke: rgba(148, 163, 184, 0.15); stroke-width: 9; }
  .ring-fg {
    fill: none;
    stroke: var(--emerald);
    stroke-width: 9;
    stroke-linecap: round;
    transition: stroke-dashoffset 0.9s linear, stroke 0.3s ease;
  }
  .timer-text {
    position: absolute; inset: 0;
    display: flex; flex-direction: column;
    align-items: center; justify-content: center;
  }
  .timer-digits { font-size: 28px; font-weight: 800; font-family: monospace; direction: ltr; letter-spacing: 1px; }
  .timer-sub { font-size: 11px; color: var(--muted); margin-top: 2px; }
  .status-line { font-size: 13px; color: #cbd5e1; margin-top: 4px; }

  /* Warning Banner */
  .warn-box {
    display: flex;
    gap: 10px;
    align-items: flex-start;
    background: rgba(245, 158, 11, 0.11);
    border: 1px solid rgba(245, 158, 11, 0.35);
    border-radius: 16px;
    padding: 12px 13px;
    margin-bottom: 12px;
    font-size: 12.5px;
    line-height: 1.65;
    color: #fde68a;
  }
  .warn-box b { color: #fef3c7; display: block; margin-bottom: 2px; font-size: 13px; }

  /* Fields */
  .label { font-size: 12px; color: var(--muted); margin-bottom: 8px; display: flex; justify-content: space-between; align-items: center; }
  .card-num {
    direction: ltr;
    text-align: center;
    font-family: monospace;
    font-size: 22px;
    font-weight: 800;
    letter-spacing: 2px;
    padding: 12px 10px;
    border-radius: 14px;
    background: rgba(7, 11, 20, 0.65);
    border: 1px dashed rgba(56, 189, 248, 0.35);
    color: #e0f2fe;
    margin-bottom: 10px;
  }
  .holder { text-align: center; font-size: 13px; color: #cbd5e1; margin-bottom: 12px; }
  .amt-box {
    text-align: center;
    padding: 12px 10px;
    border-radius: 14px;
    background: rgba(7, 11, 20, 0.65);
    border: 1px dashed rgba(16, 185, 129, 0.4);
    margin-bottom: 12px;
  }
  .amt-main { font-size: 24px; font-weight: 800; direction: ltr; font-family: monospace; color: #f8fafc; }
  .amt-tail { color: #34d399; text-decoration: underline; text-underline-offset: 4px; }
  .amt-unit { font-size: 13px; color: var(--muted); margin-right: 4px; font-family: inherit; }
  .amt-rial { font-size: 12.5px; color: #94a3b8; margin-top: 6px; direction: ltr; font-family: monospace; }

  .btn {
    width: 100%;
    border: none;
    border-radius: 14px;
    padding: 12px 14px;
    font-size: 14px;
    font-weight: 700;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 6px;
    transition: transform 0.12s ease, opacity 0.12s ease;
    color: #fff;
  }
  .btn:active { transform: scale(0.97); }
  .btn-blue { background: linear-gradient(135deg, #0284c7, #2563eb); }
  .btn-green { background: linear-gradient(135deg, #059669, #10b981); }
  .btn-row { display: grid; grid-template-columns: 1fr 1fr; gap: 8px; }

  /* Toast */
  .toast {
    position: fixed;
    left: 50%;
    bottom: 22px;
    transform: translate(-50%, 16px);
    background: #065f46;
    border: 1px solid #34d399;
    color: #ecfdf5;
    padding: 10px 18px;
    border-radius: 999px;
    font-size: 13px;
    font-weight: 700;
    opacity: 0;
    pointer-events: none;
    transition: all 0.25s ease;
    z-index: 99;
    white-space: nowrap;
    box-shadow: 0 10px 26px rgba(0,0,0,0.45);
  }
  .toast.show { opacity: 1; transform: translate(-50%, 0); }

  /* Success Screen */
  .overlay {
    display: none;
    position: fixed;
    inset: 0;
    background: radial-gradient(circle at center, #064e3b 0%, #070b14 75%);
    z-index: 50;
    align-items: center;
    justify-content: center;
    padding: 24px;
    text-align: center;
  }
  .overlay.active { display: flex; }
  .check-circle {
    width: 108px; height: 108px; margin: 0 auto 18px;
    border-radius: 50%;
    background: rgba(16, 185, 129, 0.16);
    border: 3px solid #10b981;
    display: flex; align-items: center; justify-content: center;
    animation: popIn 0.45s cubic-bezier(0.22, 1, 0.36, 1);
  }
  .check-path {
    stroke: #34d399;
    stroke-width: 6;
    stroke-linecap: round;
    stroke-linejoin: round;
    fill: none;
    stroke-dasharray: 80;
    stroke-dashoffset: 80;
    animation: drawCheck 0.55s 0.15s ease forwards;
  }
  @keyframes popIn { 0% { transform: scale(0.5); opacity: 0; } 100% { transform: scale(1); opacity: 1; } }
  @keyframes drawCheck { to { stroke-dashoffset: 0; } }
  .overlay h2 { font-size: 21px; color: #ecfdf5; margin-bottom: 10px; }
  .overlay p { font-size: 14px; color: #a7f3d0; line-height: 1.7; margin-bottom: 22px; }
  .timeout-box { display: none; text-align: center; }
  .timeout-box.active { display: block; }
  .timeout-box p { font-size: 13px; color: #fca5a5; line-height: 1.7; margin-bottom: 12px; }
</style>
</head>
<body>
  <div class="wrap" id="mainWrap">
    <div class="header">
      <div class="badge" id="statusBadge"><span class="pulse"></span><span id="badgeText">در انتظار واریز</span></div>
      <div class="order-tag">#<?= $orderIdEsc ?></div>
    </div>

    <div class="card timer-card">
      <div class="ring-wrap">
        <svg viewBox="0 0 120 120">
          <circle class="ring-bg" cx="60" cy="60" r="52"></circle>
          <circle class="ring-fg" id="ringFg" cx="60" cy="60" r="52"></circle>
        </svg>
        <div class="timer-text">
          <div class="timer-digits" id="timerDigits">05:00</div>
          <div class="timer-sub">زمان باقی‌مانده</div>
        </div>
      </div>
      <div class="status-line" id="statusLine">منتظر دریافت پیامک واریز از بانک...</div>
    </div>

    <div class="warn-box">
      <div style="font-size:20px">⚠️</div>
      <div>
        <b>این صفحه را تا تایید پرداخت نبندید!</b>
        مبلغ را <u>دقیقاً با ۳ رقم آخر</u> واریز کنید تا پرداخت در چند ثانیه به‌صورت خودکار تایید شده و اشتراک در چت ربات ارسال شود.
      </div>
    </div>

    <div class="card">
      <div class="label"><span>💳 شماره کارت مقصد</span><span><?= $orderLabelEsc ?></span></div>
      <div class="card-num"><?= htmlspecialchars($formattedCard, ENT_QUOTES, 'UTF-8') ?></div>
      <?php if ($cardHolderEsc !== ''): ?>
        <div class="holder">به نام: <b><?= $cardHolderEsc ?></b></div>
      <?php endif; ?>
      <button class="btn btn-blue" onclick="copyText('<?= htmlspecialchars($rawCardDigits, ENT_QUOTES, 'UTF-8') ?>', '✅ شماره کارت کپی شد!')">
        📋 کپی شماره کارت
      </button>
    </div>

    <div class="card">
      <div class="label"><span>💰 مبلغ دقیق جهت واریز</span><span style="color:#34d399">تایید خودکار</span></div>
      <div class="amt-box">
        <div class="amt-main"><?= $tomanHead ?><span class="amt-tail"><?= $tomanTail ?></span><span class="amt-unit">تومان</span></div>
        <div class="amt-rial"><?= $rialFmt ?> Rial</div>
      </div>
      <div class="btn-row">
        <button class="btn btn-green" onclick="copyText('<?= $finalAmount ?>', '✅ مبلغ (تومان) کپی شد!')">📋 کپی مبلغ (تومان)</button>
        <button class="btn btn-green" onclick="copyText('<?= $rialAmount ?>', '✅ مبلغ (ریال) کپی شد!')">📋 کپی مبلغ (ریال)</button>
      </div>
    </div>

    <div class="card timeout-box" id="timeoutBox">
      <p>⌛ زمان ۵ دقیقه‌ای تایمر به پایان رسید.<br>اگر مبلغ را واریز کرده‌اید، این صفحه را ببندید و از گزینه <b>«ارسال فیش (تایید دستی)»</b> داخل ربات استفاده کنید یا چند لحظه منتظر بمانید.</p>
      <button class="btn btn-blue" onclick="closeApp()">بستن صفحه</button>
    </div>
  </div>

  <div class="overlay" id="successOverlay">
    <div>
      <div class="check-circle">
        <svg width="56" height="56" viewBox="0 0 60 60">
          <path class="check-path" d="M15 31 L26 42 L46 19"></path>
        </svg>
      </div>
      <h2>✅ پرداخت با موفقیت تایید شد!</h2>
      <p>اشتراک شما آماده شد و در چت ربات ارسال گردید.<br>این پنجره تا لحظه‌ای دیگر بسته می‌شود...</p>
      <button class="btn btn-green" onclick="closeApp()" style="max-width:240px">بستن و مشاهده اشتراک</button>
    </div>
  </div>

  <div class="toast" id="toast">کپی شد!</div>

<script>
const tg = (window.Telegram && window.Telegram.WebApp) ? window.Telegram.WebApp : null;
if (tg) {
  try { tg.ready(); tg.expand(); tg.enableClosingConfirmation(); } catch (e) {}
}

const TOTAL_SEC = 300;
const CIRCUMFERENCE = 2 * Math.PI * 52;
const ringFg = document.getElementById('ringFg');
const timerDigits = document.getElementById('timerDigits');
const statusBadge = document.getElementById('statusBadge');
const badgeText = document.getElementById('badgeText');
const statusLine = document.getElementById('statusLine');
const timeoutBox = document.getElementById('timeoutBox');
const successOverlay = document.getElementById('successOverlay');
const pollUrl = <?= $pollBaseJs ?>;

ringFg.style.strokeDasharray = CIRCUMFERENCE;

let remaining = <?= (int) $remainingSec ?>;
let isPaid = <?= $alreadyPaidJs ?>;
let timerInterval = null;
let pollInterval = null;

function formatMMSS(sec) {
  sec = Math.max(0, Math.floor(sec));
  const m = String(Math.floor(sec / 60)).padStart(2, '0');
  const s = String(sec % 60).padStart(2, '0');
  return m + ':' + s;
}

function renderTimer() {
  timerDigits.textContent = formatMMSS(remaining);
  const progress = Math.max(0, Math.min(1, remaining / TOTAL_SEC));
  ringFg.style.strokeDashoffset = CIRCUMFERENCE * (1 - progress);

  if (remaining <= 0 && !isPaid) {
    ringFg.style.stroke = '#ef4444';
    statusBadge.className = 'badge err';
    badgeText.textContent = 'زمان تمام شد';
    statusLine.textContent = 'مهلت تایمر تمام شد (بررسی پیامک همچنان فعال است)';
    timeoutBox.classList.add('active');
    if (tg) { try { tg.disableClosingConfirmation(); } catch (e) {} }
  } else if (remaining <= 60) {
    ringFg.style.stroke = '#f59e0b';
    statusBadge.className = 'badge warn';
    badgeText.textContent = 'زمان رو به اتمام';
  } else {
    ringFg.style.stroke = '#10b981';
    statusBadge.className = 'badge';
    badgeText.textContent = 'در انتظار واریز';
  }
}

function showSuccess() {
  if (isPaid && successOverlay.classList.contains('active')) return;
  isPaid = true;
  clearInterval(timerInterval);
  clearInterval(pollInterval);
  if (tg) {
    try { tg.disableClosingConfirmation(); } catch (e) {}
    try { tg.HapticFeedback.notificationOccurred('success'); } catch (e) {}
  }
  successOverlay.classList.add('active');
  setTimeout(closeApp, 2200);
}

function closeApp() {
  if (tg) {
    try { tg.disableClosingConfirmation(); tg.close(); return; } catch (e) {}
  }
  window.close();
}

function showToast(msg) {
  const t = document.getElementById('toast');
  t.textContent = msg;
  t.classList.add('show');
  setTimeout(() => t.classList.remove('show'), 1900);
}

function copyText(val, msg) {
  if (tg) { try { tg.HapticFeedback.impactOccurred('light'); } catch (e) {} }
  if (navigator.clipboard && navigator.clipboard.writeText) {
    navigator.clipboard.writeText(val).then(() => showToast(msg)).catch(() => fallbackCopy(val, msg));
  } else {
    fallbackCopy(val, msg);
  }
}

function fallbackCopy(val, msg) {
  const ta = document.createElement('textarea');
  ta.value = val;
  ta.style.position = 'fixed';
  ta.style.opacity = '0';
  document.body.appendChild(ta);
  ta.focus();
  ta.select();
  try { document.execCommand('copy'); showToast(msg); } catch (e) {}
  document.body.removeChild(ta);
}

function pollStatus() {
  if (isPaid) return;
  fetch(pollUrl + '&_t=' + Date.now(), { cache: 'no-store' })
    .then(r => r.json())
    .then(d => {
      if (!d || !d.ok) return;
      if (typeof d.remaining === 'number') {
        remaining = d.remaining;
        renderTimer();
      }
      if (d.paid === true) {
        showSuccess();
      }
    })
    .catch(() => {});
}

if (isPaid) {
  renderTimer();
  showSuccess();
} else {
  renderTimer();
  timerInterval = setInterval(() => {
    if (remaining > 0) {
      remaining--;
      renderTimer();
    }
  }, 1000);
  pollInterval = setInterval(pollStatus, 2500);
  document.addEventListener('visibilitychange', () => {
    if (!document.hidden) pollStatus();
  });
}
</script>
</body>
</html>
