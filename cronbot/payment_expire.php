<?php
chdir(__DIR__);
ini_set('error_log', 'error_log');
date_default_timezone_set('Asia/Tehran');
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../botapi.php';
require_once __DIR__ . '/../panels.php';
require_once __DIR__ . '/../function.php';
require __DIR__ . '/../vendor/autoload.php';

$ManagePanel = new ManagePanel();
$setting = config_all('setting');
$textbotlang = languagechange();

$smsEnabled = ($setting['sms_autoverify_enabled'] ?? '0') === '1';
$expireMinutes = (int) ($setting['sms_invoice_expire_min'] ?? ($smsEnabled ? 15 : 60));
if ($expireMinutes < 1) {
    $expireMinutes = 15;
}

$cutoffTime = date('Y/m/d H:i:s', time() - ($expireMinutes * 60));
$stmt = $pdo->prepare("SELECT * FROM payment_report WHERE time < :cutoff AND payment_Status = 'Unpaid'");
$stmt->execute([':cutoff' => $cutoffTime]);

$expireStmt = $pdo->prepare("UPDATE payment_report SET payment_Status = 'expire' WHERE id_order = ? AND payment_Status = 'Unpaid'");
$backKb = json_encode([
    'inline_keyboard' => [
        [['text' => '🏠 بازگشت به منوی اصلی', 'callback_data' => 'backuser', 'style' => 'primary']]
    ]
], JSON_UNESCAPED_UNICODE);

while ($result = $stmt->fetch(PDO::FETCH_ASSOC)) {
    $expireStmt->execute([$result['id_order']]);
    if ($expireStmt->rowCount() === 0) {
        continue;
    }
    if (!empty($result['message_id'])) {
        deletemessage($result['id_user'], $result['message_id']);
    }
    $fmtPrice = number_format((int) ($result['price'] ?? 0));
    $orderId = htmlspecialchars((string) ($result['id_order'] ?? ''), ENT_QUOTES, 'UTF-8');
    sendmessage(
        $result['id_user'],
        "⏰ <b>مهلت پرداخت فاکتور شما به پایان رسید!</b>\n\n"
        . "▫️ <b>کد فاکتور:</b> <code>{$orderId}</code>\n"
        . "▫️ <b>مبلغ:</b> <code>{$fmtPrice}</code> تومان\n\n"
        . "⚠️ این فاکتور به‌طور خودکار <b>باطل شد</b>. لطفاً برای این فاکتور واریزی انجام ندهید و در صورت نیاز مجدداً از منوی اصلی اقدام کنید.",
        $backKb,
        'HTML'
    );
}
