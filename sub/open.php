<?php
/**
 * KashiBot — One-Click VPN App Deep-Link Redirector
 * Safely bridges Telegram HTTPS inline buttons to native VPN app URI schemes
 * (Happ, Hiddify, V2Box, Streisand, v2rayNG, Shadowrocket).
 */

declare(strict_types=1);

$app  = strtolower(trim((string) ($_GET['app'] ?? 'happ')));
$url  = trim((string) ($_GET['url'] ?? ''));
$name = trim((string) ($_GET['name'] ?? 'KashiNet'));

if ($url === '' || !preg_match('#^https?://#i', $url)) {
    http_response_code(400);
    header('Content-Type: text/plain; charset=utf-8');
    exit('Invalid subscription URL.');
}

$safeName = preg_replace('/[^\p{L}\p{N}_\-\s]/u', '', $name) ?: 'KashiNet';

$appMeta = [
    'happ' => [
        'title' => 'Happ',
        'deep'  => 'happ://add/' . $url,
    ],
    'hiddify' => [
        'title' => 'Hiddify',
        'deep'  => 'hiddify://import/' . $url . '#' . rawurlencode($safeName),
    ],
    'v2box' => [
        'title' => 'V2Box',
        'deep'  => 'v2box://install-sub?url=' . rawurlencode($url) . '&name=' . rawurlencode($safeName),
    ],
    'streisand' => [
        'title' => 'Streisand',
        'deep'  => 'streisand://import/' . $url . '#' . rawurlencode($safeName),
    ],
    'v2rayng' => [
        'title' => 'v2rayNG',
        'deep'  => 'v2rayng://install-sub?url=' . rawurlencode($url) . '&name=' . rawurlencode($safeName),
    ],
    'shadowrocket' => [
        'title' => 'Shadowrocket',
        'deep'  => 'sub://' . rtrim(strtr(base64_encode($url), '+/', '-_'), '='),
    ],
];

$chosen   = $appMeta[$app] ?? $appMeta['happ'];
$appTitle = $chosen['title'];
$deepLink = $chosen['deep'];

header('Content-Type: text/html; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate');
?>
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>اتصال خودکار به <?= htmlspecialchars($appTitle, ENT_QUOTES, 'UTF-8') ?></title>
    <style>
        body {
            margin: 0;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background: radial-gradient(circle at top, #0f172a, #020617);
            color: #f8fafc;
            font-family: system-ui, -apple-system, Tahoma, sans-serif;
            padding: 20px;
            box-sizing: border-box;
        }
        .card {
            width: 100%;
            max-width: 400px;
            background: rgba(30, 41, 59, 0.78);
            border: 1px solid rgba(148, 163, 184, 0.22);
            border-radius: 20px;
            padding: 26px 22px;
            text-align: center;
            backdrop-filter: blur(14px);
            box-shadow: 0 20px 50px rgba(0, 0, 0, 0.45);
        }
        h2 { margin: 0 0 10px; font-size: 20px; color: #38bdf8; }
        p { margin: 0 0 20px; font-size: 14px; color: #cbd5e1; line-height: 1.7; }
        .btn {
            display: block;
            width: 100%;
            padding: 13px 16px;
            margin-bottom: 10px;
            border-radius: 12px;
            border: none;
            font-size: 15px;
            font-weight: 700;
            text-decoration: none;
            cursor: pointer;
            box-sizing: border-box;
        }
        .btn-primary { background: linear-gradient(135deg, #10b981, #059669); color: #fff; }
        .btn-secondary { background: rgba(56, 189, 248, 0.16); color: #38bdf8; border: 1px solid rgba(56, 189, 248, 0.35); }
    </style>
</head>
<body>
    <div class="card">
        <h2>📲 اتصال خودکار به <?= htmlspecialchars($appTitle, ENT_QUOTES, 'UTF-8') ?></h2>
        <p>در حال انتقال به اپلیکیشن <b><?= htmlspecialchars($appTitle, ENT_QUOTES, 'UTF-8') ?></b>...<br>اگر برنامه خودکار باز نشد، روی دکمه زیر بزنید:</p>
        <a id="openBtn" class="btn btn-primary" href="<?= htmlspecialchars($deepLink, ENT_QUOTES, 'UTF-8') ?>">🚀 باز کردن در <?= htmlspecialchars($appTitle, ENT_QUOTES, 'UTF-8') ?></a>
        <button id="copyBtn" class="btn btn-secondary" type="button">📋 کپی لینک اشتراک</button>
    </div>
    <script>
        const deepLink = <?= json_encode($deepLink, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?>;
        const subUrl   = <?= json_encode($url, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?>;
        setTimeout(() => { window.location.href = deepLink; }, 120);
        document.getElementById('copyBtn').addEventListener('click', async () => {
            try {
                await navigator.clipboard.writeText(subUrl);
                document.getElementById('copyBtn').textContent = '✅ لینک کپی شد!';
            } catch (e) {
                prompt('لینک اشتراک شما:', subUrl);
            }
        });
    </script>
</body>
</html>
