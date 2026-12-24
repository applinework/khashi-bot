<?php
/**
 * Khashi Bot (خشی بوت) — Bank SMS Auto-Verification Webhook
 * Receives forwarded bank deposit SMS from Android SMS Forwarder apps,
 * parses the exact unique amount (Rials or Tomans), and automatically confirms
 * matching card-to-card invoices via DirectPayment().
 */

date_default_timezone_set('Asia/Tehran');
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../botapi.php';
require_once __DIR__ . '/../panels.php';
require_once __DIR__ . '/../function.php';
require_once __DIR__ . '/../jdf.php';

function khashiSmsJson(int $code, array $payload): void
{
    http_response_code($code);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    exit;
}

function khashiNormalizeDigits(string $str): string
{
    $persian = ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'];
    $arabic  = ['٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩'];
    $latin   = ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9'];
    $str = str_replace($persian, $latin, $str);
    $str = str_replace($arabic, $latin, $str);
    return $str;
}

/**
 * Parses an Iranian bank SMS and returns candidate deposit amounts (integers)
 * ONLY if the SMS represents an incoming deposit (not a withdrawal/purchase).
 */
function khashiParseBankSmsDeposits(string $rawSms): array
{
    $text = khashiNormalizeDigits($rawSms);
    $depositKeywords = ['واریز', 'انتقال به', 'دریافت', 'بستانکار', 'شبا', 'پایا', 'ساتنا', 'افزایش موجودی', 'واریز شد', 'واریزی', 'نشست', 'به حساب شما', 'پل'];
    $debitKeywords   = ['برداشت', 'خرید', 'کسر', 'بدهکار', 'انتقال از', 'پرداخت قبض', 'کارمزد'];

    $hasDeposit = false;
    foreach ($depositKeywords as $kw) {
        if (mb_stripos($text, $kw) !== false) {
            $hasDeposit = true;
            break;
        }
    }
    // Also accept "+1,504,370" pattern common in Iranian bank SMS (e.g. Mellat/Melli/Blu)
    if (!$hasDeposit && preg_match('/\+\s*[0-9][0-9,٬\.]{3,}/u', $text)) {
        $hasDeposit = true;
    }

    if (!$hasDeposit) {
        return ['is_deposit' => false, 'amounts' => [], 'reason' => 'کلمه واریز در پیامک یافت نشد'];
    }

    // If debit keyword appears WITHOUT an explicit deposit keyword, reject
    foreach ($debitKeywords as $dk) {
        if (mb_stripos($text, $dk) !== false && mb_stripos($text, 'واریز') === false && mb_stripos($text, 'انتقال به') === false && mb_stripos($text, 'بستانکار') === false) {
            return ['is_deposit' => false, 'amounts' => [], 'reason' => 'پیامک برداشت/خرید شناسایی شد'];
        }
    }

    // Remove balance lines ("مانده: ...", "موجودی: ...") so balance is never mistaken for deposit
    $cleaned = preg_replace('/(مانده|موجودی|موجودي)[^\r\n]{0,40}/iu', ' ', $text);

    // Extract all number groups with optional thousand separators (supports attached Persian units like "1,000,000ریال")
    preg_match_all('/(?<![0-9])[0-9]{1,3}(?:[,٬][0-9]{3})+(?![0-9])|(?<![0-9])[0-9]{4,12}(?![0-9])/u', $cleaned, $matches);
    $candidates = [];
    foreach (($matches[0] ?? []) as $numStr) {
        $digits = preg_replace('/[^0-9]/', '', $numStr);
        if ($digits === '' || strlen($digits) > 12) {
            continue;
        }
        $val = (int) $digits;
        // Skip years/dates/short codes and card numbers (>= 13 digits already skipped)
        if ($val >= 1000) {
            $candidates[] = $val;
        }
    }

    return [
        'is_deposit' => true,
        'amounts' => array_values(array_unique($candidates)),
        'reason' => 'ok',
    ];
}

// 1. Check enabled & verify webhook secret
$enabled = config_get('setting', 'sms_autoverify_enabled') === '1';
$expectedSecret = trim((string) (config_get('setting', 'sms_webhook_secret') ?? ''));

$providedSecret = (string) ($_GET['secret'] ?? '');
if ($providedSecret === '' && !empty($_SERVER['HTTP_X_WEBHOOK_SECRET'])) {
    $providedSecret = (string) $_SERVER['HTTP_X_WEBHOOK_SECRET'];
}

if ($expectedSecret === '' || $providedSecret === '' || !hash_equals($expectedSecret, $providedSecret)) {
    khashiSmsJson(403, ['ok' => false, 'error' => 'Invalid or missing webhook secret']);
}

if (!$enabled) {
    khashiSmsJson(200, ['ok' => false, 'status' => 'disabled', 'message' => 'SMS auto-verify is turned off']);
}

// 2. Read SMS text from JSON body, POST form, or GET query
$rawBody = file_get_contents('php://input') ?: '';
$jsonBody = json_decode($rawBody, true);
$smsText = '';
$fields = ['text', 'message', 'msg', 'body', 'content', 'sms', 'key'];
if (is_array($jsonBody)) {
    foreach ($fields as $f) {
        if (!empty($jsonBody[$f]) && is_string($jsonBody[$f])) {
            $smsText = $jsonBody[$f];
            break;
        }
    }
}
if ($smsText === '') {
    foreach ($fields as $f) {
        if (!empty($_POST[$f]) && is_string($_POST[$f])) {
            $smsText = $_POST[$f];
            break;
        }
        if (!empty($_GET[$f]) && is_string($_GET[$f])) {
            $smsText = $_GET[$f];
            break;
        }
    }
}
if ($smsText === '' && trim($rawBody) !== '') {
    $smsText = trim($rawBody);
}

$smsText = trim($smsText);
if ($smsText === '') {
    khashiSmsJson(400, ['ok' => false, 'error' => 'Empty SMS text']);
}

// 3. Parse deposit amounts
$parsed = khashiParseBankSmsDeposits($smsText);
$nowStr = date('Y-m-d H:i:s');

if (!$parsed['is_deposit'] || empty($parsed['amounts'])) {
    config_set('setting', 'sms_webhook_last_log', json_encode([
        'time' => $nowStr,
        'status' => 'ignored',
        'detail' => $parsed['reason'] ?: 'مبلغ واریزی یافت نشد',
    ], JSON_UNESCAPED_UNICODE));
    khashiSmsJson(200, ['ok' => true, 'matched' => false, 'reason' => $parsed['reason']]);
}

// 4. Match against open card-to-card invoices within the configured expiry window (Rials OR Tomans)
$expireMin = max(30, (int) (config_get('setting', 'sms_invoice_expire_min') ?: 30));
$cutoff = date('Y/m/d H:i:s', time() - (($expireMin * 60) + 120));
$stmt = $pdo->prepare(
    "SELECT * FROM payment_report
     WHERE payment_Status IN ('Unpaid', 'waiting')
       AND Payment_Method = 'cart to cart'
       AND bottype IS NULL
       AND time >= ?
     ORDER BY id DESC"
);
$stmt->execute([$cutoff]);
$openInvoices = $stmt->fetchAll(PDO::FETCH_ASSOC);

$matchedInvoice = null;
$matchedUnit = '';
foreach ($openInvoices as $inv) {
    $priceToman = (int) $inv['price'];
    $priceRial  = $priceToman * 10;
    if (in_array($priceRial, $parsed['amounts'], true)) {
        $matchedInvoice = $inv;
        $matchedUnit = 'ریال';
        break;
    }
    if (in_array($priceToman, $parsed['amounts'], true)) {
        $matchedInvoice = $inv;
        $matchedUnit = 'تومان';
        break;
    }
}

if (!$matchedInvoice) {
    config_set('setting', 'sms_webhook_last_log', json_encode([
        'time' => $nowStr,
        'status' => 'no_match',
        'detail' => 'مبالغ پیامک: ' . implode(', ', array_slice($parsed['amounts'], 0, 3)),
    ], JSON_UNESCAPED_UNICODE));
    khashiSmsJson(200, ['ok' => true, 'matched' => false, 'amounts' => $parsed['amounts']]);
}

// 5. Atomically mark as paid & deliver via DirectPayment()
$orderId = $matchedInvoice['id_order'];
$stmtPaid = $pdo->prepare(
    "UPDATE payment_report
     SET payment_Status = 'paid', dec_not_confirmed = ?
     WHERE id_order = ? AND payment_Status IN ('Unpaid', 'waiting')"
);
$stmtPaid->execute(['تایید خودکار با پیامک بانک (خشی بوت)', $orderId]);
clearSelectCache('payment_report');

if ($stmtPaid->rowCount() === 0) {
    khashiSmsJson(200, ['ok' => true, 'matched' => false, 'reason' => 'Already processed']);
}

$ManagePanel = new ManagePanel();
$setting = config_all('setting');
$textbotlang = languagechange();

DirectPayment($orderId, __DIR__ . '/../images.jpg');
step('home', $matchedInvoice['id_user']);
if (!empty($matchedInvoice['message_id'])) {
    deletemessage($matchedInvoice['id_user'], (int) $matchedInvoice['message_id']);
}

// Apply cashback if configured
$priceCashback = config_get('pay', 'chashbackcart');
$Balance_id = select("user", "*", "id", $matchedInvoice['id_user'], "select");
if ($Balance_id && intval($priceCashback) > 0) {
    $cashbackAmt = ($matchedInvoice['price'] * intval($priceCashback)) / 100;
    if ($cashbackAmt > 0) {
        addBalance($Balance_id['id'], $cashbackAmt);
        sendmessage(
            $Balance_id['id'],
            sprintf($textbotlang['users']['Balance']['giftDeposit'], number_format($cashbackAmt)),
            null,
            'HTML'
        );
    }
}

// Notify user
$fmtPrice = number_format((int) $matchedInvoice['price']);
sendmessage(
    $matchedInvoice['id_user'],
    "✅ <b>پرداخت کارت‌به‌کارت شما با موفقیت تایید شد!</b>\n\n"
    . "💰 مبلغ: <code>{$fmtPrice}</code> تومان\n"
    . "🔐 روش تایید: <b>تایید خودکار پیامک بانک (خشی بوت)</b>\n"
    . "🧾 شماره پیگیری: <code>{$orderId}</code>",
    null,
    'HTML'
);

// Notify report group
$paymentTopic = config_get('topic', 'paymentreport');
if (!empty($setting['Channel_Report'])) {
    $reportPayload = [
        'chat_id' => $setting['Channel_Report'],
        'text' => "✅ <b>تایید خودکار واریزی با پیامک بانک</b>\n\n"
            . "👤 کاربر: <code>{$matchedInvoice['id_user']}</code>\n"
            . "💰 مبلغ: <code>{$fmtPrice}</code> تومان (تطبیق بر اساس {$matchedUnit})\n"
            . "🧾 کد فاکتور: <code>{$orderId}</code>",
        'parse_mode' => 'HTML',
    ];
    if (!empty($paymentTopic) && intval($paymentTopic) > 0) {
        $reportPayload['message_thread_id'] = intval($paymentTopic);
    }
    telegram('sendmessage', $reportPayload);
}

config_set('setting', 'sms_webhook_last_log', json_encode([
    'time' => $nowStr,
    'status' => 'confirmed',
    'detail' => "فاکتور {$orderId} به مبلغ {$fmtPrice} تومان تایید شد",
], JSON_UNESCAPED_UNICODE));

khashiSmsJson(200, [
    'ok' => true,
    'matched' => true,
    'order_id' => $orderId,
    'amount_toman' => (int) $matchedInvoice['price'],
]);
