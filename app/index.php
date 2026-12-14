<?php
$khashiTitle = 'خشی بوت';
$khashiSubtitle = 'فروشگاه هوشمند اشتراک VPN — پرداخت کارت به کارت';
$khashiColor = '#0ea5e9';
$cardNumber = '';
$cardOwner = '';
$botUsername = '';
try {
    if (is_file(__DIR__ . '/../config.php')) {
        require_once __DIR__ . '/../config.php';
        if (isset($pdo) && $pdo instanceof PDO) {
            $stmt = $pdo->query("SELECT scope, name, value FROM config WHERE scope IN ('setting', 'pay')");
            $cfgMap = [];
            foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
                $cfgMap[$row['scope']][$row['name']] = $row['value'];
            }
            $t = $cfgMap['setting']['miniapp_title'] ?? '';
            if (!is_string($t) || trim($t) === '') {
                $t = $cfgMap['setting']['bot_display_name'] ?? '';
            }
            $s = $cfgMap['setting']['miniapp_subtitle'] ?? '';
            $c = $cfgMap['setting']['miniapp_color'] ?? '';
            if (is_string($t) && trim($t) !== '') $khashiTitle = trim($t);
            if (is_string($s) && trim($s) !== '') $khashiSubtitle = trim($s);
            if (is_string($c) && preg_match('/^#[0-9a-fA-F]{6}$/', $c)) $khashiColor = $c;
            // Read active bank card from card_number table first (primary KashiBot source)
            try {
                $cq = $pdo->query("SELECT cardnumber, namecard FROM card_number ORDER BY RAND() LIMIT 1");
                $cRow = $cq ? $cq->fetch(PDO::FETCH_ASSOC) : null;
                if (is_array($cRow) && !empty($cRow['cardnumber'])) {
                    $cardNumber = trim((string) $cRow['cardnumber']);
                    $cardOwner  = trim((string) ($cRow['namecard'] ?? ''));
                }
            } catch (\Throwable $ce) {}
            if ($cardNumber === '') {
                $cardNumber = (string) ($cfgMap['pay']['cardnumber'] ?? '');
                $cardOwner  = (string) ($cfgMap['pay']['namecard'] ?? '');
            }
        }
        $botUsername = ltrim((string) ($usernamebot ?? ''), '@');
    }
} catch (\Throwable $e) {
    // Fallback to defaults
}
$appBasePath = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/app/index.php')), '/');
$apiBasePath = rtrim(str_replace('\\', '/', dirname($appBasePath)), '/') . '/api';
$escTitle = htmlspecialchars($khashiTitle, ENT_QUOTES, 'UTF-8');
$escSubtitle = htmlspecialchars($khashiSubtitle, ENT_QUOTES, 'UTF-8');
function ani_em(string $hex, string $fb): string {
    return '<img class="ani-em" src="https://fonts.gstatic.com/s/e/notoemoji/latest/' . $hex . '/512.webp" alt="' . $fb . '" onerror="this.replaceWith(\'' . $fb . '\')">';
}
$cfgJson = json_encode([
    'title' => $khashiTitle,
    'subtitle' => $khashiSubtitle,
    'color' => $khashiColor,
    'cardNumber' => $cardNumber,
    'cardOwner' => $cardOwner,
    'botUsername' => $botUsername,
    'apiBase' => $apiBasePath,
], JSON_UNESCAPED_UNICODE);
?><!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no" />
  <title><?= $escTitle ?></title>
  <script src="https://telegram.org/js/telegram-web-app.js"></script>
  <script>if(!window.Telegram||!window.Telegram.WebApp){document.write('<script src="<?= htmlspecialchars($appBasePath, ENT_QUOTES, 'UTF-8') ?>/js/telegram-web-app.js"><\/script>');}</script>
  <style>
    @font-face { font-family: 'Vazir'; src: url('<?= htmlspecialchars($appBasePath, ENT_QUOTES, 'UTF-8') ?>/fonts/Vazir-Light.woff2') format('woff2'); font-weight: 300; }
    @font-face { font-family: 'Vazir'; src: url('<?= htmlspecialchars($appBasePath, ENT_QUOTES, 'UTF-8') ?>/fonts/Vazir-Medium.woff2') format('woff2'); font-weight: 500; }
    @font-face { font-family: 'Vazir'; src: url('<?= htmlspecialchars($appBasePath, ENT_QUOTES, 'UTF-8') ?>/fonts/Vazir-Bold.woff2') format('woff2'); font-weight: 700; }

    :root {
      --accent: <?= $khashiColor ?>;
      --bg: #070b14;
      --card: rgba(255, 255, 255, 0.055);
      --card-border: rgba(255, 255, 255, 0.09);
      --text: #f1f5f9;
      --muted: #94a3b8;
      --success: #10b981;
      --danger: #ef4444;
      --warn: #f59e0b;
    }

    * { box-sizing: border-box; -webkit-tap-highlight-color: transparent; }
    .ani-em { width: 1.3em; height: 1.3em; vertical-align: -0.24em; display: inline-block; object-fit: contain; }
    .quick-grid { display: grid; grid-template-columns: repeat(2, 1fr); gap: 8px; margin-bottom: 12px; }
    .amt-input {
      width: 100%; padding: 12px 14px; border-radius: 12px; border: 1px solid var(--card-border);
      background: rgba(15, 23, 42, 0.75); color: var(--text); font-family: inherit; font-size: 14px;
      margin-bottom: 10px; outline: none;
    }
    .amt-input:focus { border-color: var(--accent); }
    body {
      margin: 0;
      padding: 0 0 86px 0;
      font-family: 'Vazir', Tahoma, sans-serif;
      background:
        radial-gradient(circle at 85% 0%, color-mix(in srgb, var(--accent) 22%, transparent), transparent 42%),
        radial-gradient(circle at 10% 25%, rgba(139, 92, 246, 0.14), transparent 38%),
        var(--bg);
      color: var(--text);
      min-height: 100vh;
    }

    .topbar {
      position: sticky;
      top: 0;
      z-index: 20;
      backdrop-filter: blur(18px);
      -webkit-backdrop-filter: blur(18px);
      background: rgba(7, 11, 20, 0.78);
      border-bottom: 1px solid var(--card-border);
      padding: 14px 16px;
      display: flex;
      align-items: center;
      justify-content: space-between;
    }
    .brand { display: flex; align-items: center; gap: 10px; }
    .brand-logo {
      width: 38px; height: 38px; border-radius: 12px;
      background: linear-gradient(135deg, var(--accent), color-mix(in srgb, var(--accent) 60%, #6366f1));
      display: flex; align-items: center; justify-content: center;
      font-size: 19px; box-shadow: 0 6px 20px color-mix(in srgb, var(--accent) 40%, transparent);
    }
    .brand h1 { margin: 0; font-size: 15px; font-weight: 700; }
    .brand p { margin: 2px 0 0; font-size: 11px; color: var(--muted); }
    .pill-badge {
      font-size: 11px; font-weight: 500; padding: 5px 10px; border-radius: 999px;
      background: color-mix(in srgb, var(--accent) 16%, transparent);
      color: var(--accent); border: 1px solid color-mix(in srgb, var(--accent) 35%, transparent);
    }

    .container { padding: 16px; max-width: 560px; margin: 0 auto; }
    .view { display: none; animation: fadeUp 0.22s ease; }
    .view.active { display: block; }
    @keyframes fadeUp { from { opacity: 0; transform: translateY(8px); } to { opacity: 1; transform: translateY(0); } }

    .wallet-card {
      position: relative; overflow: hidden; border-radius: 22px; padding: 20px;
      background: linear-gradient(135deg, var(--accent), color-mix(in srgb, var(--accent) 55%, #1e1b4b));
      box-shadow: 0 14px 36px color-mix(in srgb, var(--accent) 32%, transparent);
      margin-bottom: 16px;
    }
    .wallet-card::after {
      content: ''; position: absolute; width: 160px; height: 160px; border-radius: 50%;
      background: rgba(255,255,255,0.12); top: -60px; left: -40px;
    }
    .wallet-label { font-size: 12px; opacity: 0.9; }
    .wallet-amount { font-size: 26px; font-weight: 700; margin: 6px 0 14px; letter-spacing: -0.5px; }
    .wallet-actions { display: flex; gap: 10px; position: relative; z-index: 2; }

    .btn {
      border: none; cursor: pointer; font-family: inherit; font-weight: 700;
      border-radius: 14px; padding: 11px 16px; font-size: 13px;
      display: inline-flex; align-items: center; justify-content: center; gap: 7px;
      transition: transform 0.12s ease, opacity 0.15s ease;
    }
    .btn:active { transform: scale(0.97); }
    .btn-primary {
      background: var(--accent); color: #fff;
      box-shadow: 0 6px 20px color-mix(in srgb, var(--accent) 38%, transparent);
    }
    .btn-white { background: rgba(255,255,255,0.95); color: #0f172a; }
    .btn-glass { background: rgba(255,255,255,0.16); color: #fff; border: 1px solid rgba(255,255,255,0.22); }
    .btn-success { background: var(--success); color: #fff; }
    .btn-block { width: 100%; }

    .grid-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin-bottom: 16px; }
    .glass-card {
      background: var(--card); border: 1px solid var(--card-border);
      border-radius: 18px; padding: 15px; backdrop-filter: blur(12px);
    }
    .stat-val { font-size: 20px; font-weight: 700; margin-bottom: 2px; }
    .stat-lbl { font-size: 11px; color: var(--muted); }

    .section-title { font-size: 14px; font-weight: 700; margin: 18px 0 10px; display: flex; align-items: center; justify-content: space-between; }

    .list-item {
      background: var(--card); border: 1px solid var(--card-border);
      border-radius: 16px; padding: 14px; margin-bottom: 10px;
      display: flex; align-items: center; justify-content: space-between; gap: 12px;
      cursor: pointer; transition: border-color 0.15s ease;
    }
    .list-item:hover { border-color: color-mix(in srgb, var(--accent) 55%, transparent); }
    .item-title { font-size: 14px; font-weight: 700; margin-bottom: 4px; }
    .item-sub { font-size: 11.5px; color: var(--muted); }

    .badge { padding: 4px 10px; border-radius: 999px; font-size: 11px; font-weight: 700; white-space: nowrap; }
    .badge-active { background: rgba(16,185,129,0.16); color: #34d399; }
    .badge-expired { background: rgba(239,68,68,0.16); color: #f87171; }
    .badge-accent { background: color-mix(in srgb, var(--accent) 18%, transparent); color: var(--accent); }

    .bank-card {
      border-radius: 20px; padding: 22px 20px; margin-bottom: 16px;
      background: linear-gradient(135deg, #1e293b, #0f172a 65%, color-mix(in srgb, var(--accent) 35%, #0f172a));
      border: 1px solid rgba(255,255,255,0.12);
      box-shadow: 0 16px 36px rgba(0,0,0,0.45);
    }
    .card-num {
      font-size: 20px; font-weight: 700; letter-spacing: 2.5px;
      direction: ltr; text-align: center; margin: 18px 0 14px;
      font-family: ui-monospace, monospace;
    }

    .progress-bar { height: 8px; border-radius: 999px; background: rgba(255,255,255,0.08); overflow: hidden; margin: 10px 0; }
    .progress-fill { height: 100%; border-radius: 999px; background: linear-gradient(90deg, var(--accent), #34d399); transition: width 0.3s ease; }

    .code-box {
      background: rgba(0,0,0,0.38); border: 1px solid var(--card-border);
      border-radius: 12px; padding: 10px 12px; font-size: 11px;
      direction: ltr; text-align: left; word-break: break-all;
      font-family: ui-monospace, monospace; color: #cbd5e1; margin: 8px 0;
    }

    .bottom-nav {
      position: fixed; bottom: 0; left: 0; right: 0; z-index: 30;
      background: rgba(10, 15, 28, 0.92); backdrop-filter: blur(18px);
      border-top: 1px solid var(--card-border);
      display: grid; grid-template-columns: repeat(4, 1fr);
      padding: 8px 6px calc(8px + env(safe-area-inset-bottom));
    }
    .nav-btn {
      background: none; border: none; color: var(--muted); font-family: inherit;
      display: flex; flex-direction: column; align-items: center; gap: 3px;
      font-size: 11px; font-weight: 500; padding: 6px 4px; cursor: pointer;
    }
    .nav-btn .ico { font-size: 19px; transition: transform 0.15s ease; }
    .nav-btn.active { color: var(--accent); font-weight: 700; }
    .nav-btn.active .ico { transform: translateY(-2px); }

    .toast {
      position: fixed; bottom: 84px; left: 50%; transform: translateX(-50%) translateY(20px);
      background: #1e293b; color: #fff; padding: 10px 18px; border-radius: 14px;
      font-size: 12.5px; font-weight: 700; opacity: 0; pointer-events: none;
      border: 1px solid rgba(255,255,255,0.14); transition: all 0.22s ease; z-index: 60;
      box-shadow: 0 10px 28px rgba(0,0,0,0.5);
    }
    .toast.show { opacity: 1; transform: translateX(-50%) translateY(0); }

    .loader { text-align: center; padding: 40px 16px; color: var(--muted); font-size: 13px; }
    .empty { text-align: center; padding: 34px 16px; color: var(--muted); font-size: 13px; }

    .modal-bg {
      position: fixed; inset: 0; background: rgba(0,0,0,0.72); backdrop-filter: blur(6px);
      display: none; align-items: flex-end; justify-content: center; z-index: 50;
    }
    .modal-bg.open { display: flex; }
    .modal-sheet {
      width: 100%; max-width: 560px; max-height: 85vh; overflow-y: auto;
      background: #0f172a; border-top: 1px solid var(--card-border);
      border-radius: 24px 24px 0 0; padding: 20px 16px 28px;
    }

    /* Cinematic KASHINET Split Splash Intro */
    .splash-wrap {
      position: fixed; inset: 0; z-index: 9999; pointer-events: all;
      overflow: hidden;
    }
    .splash-wrap.done { display: none !important; pointer-events: none; visibility: hidden; }
    .splash-half {
      position: absolute; left: 0; right: 0; height: 50%;
      background-color: #050811;
      background-image:
        radial-gradient(circle at 50% 50%, color-mix(in srgb, var(--accent) 26%, transparent), transparent 65%),
        linear-gradient(rgba(255,255,255,0.03) 1px, transparent 1px),
        linear-gradient(90deg, rgba(255,255,255,0.03) 1px, transparent 1px);
      background-size: 100% 100%, 26px 26px, 26px 26px;
      transition: transform 0.85s cubic-bezier(0.77, 0, 0.175, 1), opacity 0.85s ease;
    }
    .splash-top {
      top: 0;
      border-bottom: 1px solid color-mix(in srgb, var(--accent) 55%, transparent);
      box-shadow: 0 4px 28px color-mix(in srgb, var(--accent) 45%, transparent);
    }
    .splash-bottom {
      bottom: 0;
      border-top: 1px solid color-mix(in srgb, var(--accent) 55%, transparent);
      box-shadow: 0 -4px 28px color-mix(in srgb, var(--accent) 45%, transparent);
    }
    .splash-center {
      position: absolute; inset: 0; display: flex; flex-direction: column;
      align-items: center; justify-content: center; z-index: 2;
      transition: transform 0.65s cubic-bezier(0.77, 0, 0.175, 1), opacity 0.55s ease;
    }
    .splash-logo {
      font-size: 38px; font-weight: 900; letter-spacing: 8px;
      font-family: ui-sans-serif, system-ui, -apple-system, sans-serif;
      background: linear-gradient(135deg, #ffffff 10%, var(--accent) 55%, #a855f7 100%);
      -webkit-background-clip: text; -webkit-text-fill-color: transparent;
      filter: drop-shadow(0 0 24px color-mix(in srgb, var(--accent) 65%, transparent));
      animation: kashiPulse 1.1s ease-out forwards;
      direction: ltr;
    }
    .splash-sub {
      margin-top: 10px; font-size: 11px; letter-spacing: 3px;
      color: var(--muted); text-transform: uppercase;
      animation: fadeUp 0.7s ease-out forwards;
    }
    .splash-line {
      width: 0; height: 2px; margin-top: 16px; border-radius: 999px;
      background: linear-gradient(90deg, transparent, var(--accent), #a855f7, transparent);
      animation: kashiLine 0.9s ease-out forwards;
    }
    @keyframes kashiPulse {
      0% { opacity: 0; transform: scale(0.84); letter-spacing: 16px; }
      60% { opacity: 1; transform: scale(1.04); letter-spacing: 8px; }
      100% { opacity: 1; transform: scale(1); letter-spacing: 8px; }
    }
    @keyframes kashiLine {
      0% { width: 0; opacity: 0; }
      100% { width: 220px; opacity: 1; }
    }
    .splash-wrap.split .splash-top { transform: translateY(-108%); opacity: 0.4; }
    .splash-wrap.split .splash-bottom { transform: translateY(108%); opacity: 0.4; }
    .splash-wrap.split .splash-center { transform: scale(1.22); opacity: 0; }
  </style>
</head>
<body>
  <div id="kashiSplash" class="splash-wrap">
    <div class="splash-half splash-top"></div>
    <div class="splash-half splash-bottom"></div>
    <div class="splash-center">
      <div class="splash-logo">KASHINET</div>
      <div class="splash-line"></div>
      <div class="splash-sub">SECURE · FAST · UNLIMITED</div>
    </div>
  </div>
  <header class="topbar">
    <div class="brand">
      <div class="brand-logo"><?= ani_em('26a1', '⚡️') ?></div>
      <div>
        <h1><?= $escTitle ?></h1>
        <p><?= $escSubtitle ?></p>
      </div>
    </div>
    <span class="pill-badge" id="userRoleBadge">خوش آمدید</span>
  </header>

  <main class="container">
    <div id="authLoader" class="loader"><?= ani_em('26a1', '⏳') ?> در حال اتصال امن به <?= $escTitle ?>...</div>

    <!-- HOME -->
    <section id="view-home" class="view">
      <div class="wallet-card">
        <div class="wallet-label">موجودی کیف پول شما</div>
        <div class="wallet-amount" id="balanceText">۰ تومان</div>
        <div class="wallet-actions">
          <button class="btn btn-white" style="flex:1" onclick="switchTab('card')"><?= ani_em('1f4b3', '💳') ?> شارژ کارت به کارت</button>
          <button class="btn btn-glass" style="flex:1" onclick="switchTab('buy')"><?= ani_em('1f680', '🛒') ?> خرید اشتراک</button>
        </div>
      </div>

      <div class="grid-2">
        <div class="glass-card">
          <div class="stat-val" id="statOrders">0</div>
          <div class="stat-lbl"><?= ani_em('1f48e', '📦') ?> کل سرویس‌ها</div>
        </div>
        <div class="glass-card">
          <div class="stat-val" id="statPayments">0</div>
          <div class="stat-lbl"><?= ani_em('1f4b3', '💳') ?> پرداخت‌های موفق</div>
        </div>
        <div class="glass-card">
          <div class="stat-val" id="statAffiliates">0</div>
          <div class="stat-lbl"><?= ani_em('1f381', '🤝') ?> زیرمجموعه‌ها</div>
        </div>
        <div class="glass-card">
          <div class="stat-val" id="statJoin" style="font-size:15px">—</div>
          <div class="stat-lbl"><?= ani_em('1f525', '📅') ?> تاریخ عضویت</div>
        </div>
      </div>

      <div class="section-title"><span><?= ani_em('26a1', '⚡️') ?> دسترسی سریع</span></div>
      <div class="list-item" onclick="switchTab('services')">
        <div>
          <div class="item-title"><?= ani_em('1f48e', '📦') ?> مدیریت سرویس‌های من</div>
          <div class="item-sub">مشاهده حجم باقی‌مانده، لینک سابسکریپشن و کانفیگ‌ها</div>
        </div>
        <span class="badge badge-accent">مشاهده</span>
      </div>
      <div class="list-item" onclick="switchTab('buy')">
        <div>
          <div class="item-title"><?= ani_em('1f680', '🚀') ?> خرید اشتراک پرسرعت</div>
          <div class="item-sub">انتخاب لوکیشن، پلن و تحویل آنی و خودکار</div>
        </div>
        <span class="badge badge-active">خرید</span>
      </div>
      <div class="list-item" onclick="requestTestAccount()">
        <div>
          <div class="item-title"><?= ani_em('1f381', '🎁') ?> دریافت اکانت تست رایگان</div>
          <div class="item-sub">تست سرعت و کیفیت سرورها قبل از خرید اشتراک</div>
        </div>
        <span class="badge badge-active">رایگان</span>
      </div>
    </section>

    <!-- BUY -->
    <section id="view-buy" class="view">
      <div class="section-title">
        <span><?= ani_em('1f680', '🌍') ?> انتخاب سرور و خرید اشتراک</span>
        <button id="btnBackCountries" class="btn btn-glass" style="display:none;padding:6px 12px;font-size:11px" onclick="loadCountries()">🔙 تغییر سرور</button>
      </div>
      <div id="buyContent"><div class="loader">در حال بارگذاری سرورها...</div></div>
    </section>

    <!-- SERVICES -->
    <section id="view-services" class="view">
      <div class="section-title">
        <span><?= ani_em('1f48e', '📦') ?> سرویس‌های فعال و خریداری‌شده</span>
        <button class="btn btn-glass" style="padding:6px 12px;font-size:11px" onclick="loadServices()">🔄 بروزرسانی</button>
      </div>
      <div id="servicesList"><div class="loader">در حال بارگذاری سرویس‌ها...</div></div>
    </section>

    <!-- CARD TO CARD -->
    <section id="view-card" class="view">
      <div class="section-title"><span><img class="ani-em" src="https://fonts.gstatic.com/s/e/notoemoji/latest/1f4b3/512.webp" alt="💳" onerror="this.replaceWith('💳')"> افزایش موجودی آنی (تایید خودکار پیامک)</span></div>
      <div class="glass-card" style="margin-bottom:14px">
        <div style="font-size:13px;font-weight:700;margin-bottom:10px">
          <img class="ani-em" src="https://fonts.gstatic.com/s/e/notoemoji/latest/26a1/512.webp" alt="⚡" onerror="this.replaceWith('⚡')"> مبلغ شارژ کیف پول را انتخاب یا وارد کنید:
        </div>
        <div class="quick-grid">
          <button class="btn btn-glass" onclick="startDirectCardPay(100000, null)">۱۰۰,۰۰۰ تومان</button>
          <button class="btn btn-glass" onclick="startDirectCardPay(200000, null)">۲۰۰,۰۰۰ تومان</button>
          <button class="btn btn-glass" onclick="startDirectCardPay(500000, null)">۵۰۰,۰۰۰ تومان</button>
          <button class="btn btn-glass" onclick="startDirectCardPay(1000000, null)">۱,۰۰۰,۰۰۰ تومان</button>
        </div>
        <input id="customChargeAmt" class="amt-input" type="number" inputmode="numeric" placeholder="یا مبلغ دلخواه به تومان (مثلاً 150000)" />
        <button class="btn btn-primary btn-block" onclick="startCustomCharge()">
          <img class="ani-em" src="https://fonts.gstatic.com/s/e/notoemoji/latest/1f525/512.webp" alt="🔥" onerror="this.replaceWith('🔥')"> صدور فاکتور پرداخت خودکار
        </button>
      </div>
      <div class="bank-card">
        <div style="display:flex;justify-content:space-between;align-items:center;font-size:12px;opacity:.85">
          <span>کارت بانکی <?= $escTitle ?></span>
          <span>💳 شتاب</span>
        </div>
        <div class="card-num" id="cardNumberDisplay">---- ---- ---- ----</div>
        <div style="display:flex;justify-content:space-between;align-items:center;font-size:13px">
          <span style="opacity:.75">به نام:</span>
          <strong id="cardOwnerDisplay">—</strong>
        </div>
      </div>
      <button class="btn btn-glass btn-block" style="margin-bottom:10px" onclick="copyCard()">📋 کپی شماره کارت</button>
      <button class="btn btn-success btn-block" onclick="openBotForReceipt()">📤 ارسال دستی فیش در ربات</button>
    </section>
  </main>

  <!-- Service Detail / Payment Modal -->
  <div id="serviceModal" class="modal-bg" onclick="if(event.target===this)closeModal()">
    <div class="modal-sheet">
      <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:14px">
        <strong id="modalTitle" style="font-size:15px">جزئیات</strong>
        <button class="btn btn-glass" style="padding:6px 12px;font-size:12px" onclick="closeModal()">✖️</button>
      </div>
      <div id="modalBody"></div>
    </div>
  </div>

  <nav class="bottom-nav">
    <button class="nav-btn active" data-tab="home" onclick="switchTab('home')"><span class="ico"><img class="ani-em" src="https://fonts.gstatic.com/s/e/notoemoji/latest/26a1/512.webp" alt="🏠" onerror="this.replaceWith('🏠')"></span><span>خانه</span></button>
    <button class="nav-btn" data-tab="buy" onclick="switchTab('buy')"><span class="ico"><img class="ani-em" src="https://fonts.gstatic.com/s/e/notoemoji/latest/1f680/512.webp" alt="🛒" onerror="this.replaceWith('🛒')"></span><span>خرید</span></button>
    <button class="nav-btn" data-tab="services" onclick="switchTab('services')"><span class="ico"><img class="ani-em" src="https://fonts.gstatic.com/s/e/notoemoji/latest/1f48e/512.webp" alt="📦" onerror="this.replaceWith('📦')"></span><span>سرویس‌ها</span></button>
    <button class="nav-btn" data-tab="card" onclick="switchTab('card')"><span class="ico"><img class="ani-em" src="https://fonts.gstatic.com/s/e/notoemoji/latest/1f4b3/512.webp" alt="💳" onerror="this.replaceWith('💳')"></span><span>شارژ</span></button>
  </nav>

  <div id="toast" class="toast"></div>

  <script>
    const CFG = <?= $cfgJson ?>;
    const tg = window.Telegram && window.Telegram.WebApp ? window.Telegram.WebApp : null;
    if (tg) { tg.ready(); tg.expand(); }

    let AUTH_TOKEN = null;
    let SELECTED_COUNTRY = null;
    let USER_BALANCE = 0;
    let PAY_POLL_TIMER = null;

    function aniEm(hex, fb) {
      return `<img class="ani-em" src="https://fonts.gstatic.com/s/e/notoemoji/latest/${hex}/512.webp" alt="${fb}" onerror="this.replaceWith('${fb}')">`;
    }

    function fmtNum(n) { return Number(n || 0).toLocaleString('fa-IR'); }
    function toast(msg) {
      const el = document.getElementById('toast');
      el.textContent = msg;
      el.classList.add('show');
      setTimeout(() => el.classList.remove('show'), 2400);
    }
    function copyText(txt, label) {
      if (!txt) return;
      if (navigator.clipboard && navigator.clipboard.writeText) {
        navigator.clipboard.writeText(txt).then(() => toast(label || '✅ کپی شد!'));
      } else {
        const ta = document.createElement('textarea');
        ta.value = txt; document.body.appendChild(ta); ta.select();
        document.execCommand('copy'); document.body.removeChild(ta);
        toast(label || '✅ کپی شد!');
      }
    }

    // Format card info
    const cleanCard = (CFG.cardNumber || '').replace(/\D/g, '');
    document.getElementById('cardNumberDisplay').textContent =
      cleanCard ? cleanCard.replace(/(.{4})/g, '$1 ').trim() : 'شماره کارت تنظیم نشده';
    document.getElementById('cardOwnerDisplay').textContent = CFG.cardOwner || 'تنظیم نشده';
    function copyCard() { copyText(cleanCard || CFG.cardNumber, '✅ شماره کارت کپی شد!'); }
    function openBotForReceipt() {
      if (tg) { tg.close(); }
      else if (CFG.botUsername) { window.location.href = 'https://t.me/' + CFG.botUsername; }
    }

    async function api(action, params = {}, method = 'GET', body = null) {
      const url = new URL((CFG.apiBase || '../api') + '/miniapp', window.location.origin);
      url.searchParams.set('actions', action);
      Object.entries(params).forEach(([k, v]) => url.searchParams.set(k, v));
      const opts = { method, headers: { 'Authorization': 'Bearer ' + AUTH_TOKEN } };
      if (body) {
        opts.headers['Content-Type'] = 'application/json';
        opts.body = JSON.stringify({ actions: action, ...body });
      }
      const res = await fetch(url.toString(), opts);
      return await res.json();
    }

    function switchTab(tab) {
      document.querySelectorAll('.view').forEach(v => v.classList.remove('active'));
      document.querySelectorAll('.nav-btn').forEach(b => b.classList.toggle('active', b.dataset.tab === tab));
      document.getElementById('view-' + tab).classList.add('active');
      if (tab === 'buy' && AUTH_TOKEN) loadCountries();
      if (tab === 'services' && AUTH_TOKEN) loadServices();
    }

    async function initApp() {
      try {
        const initData = tg ? tg.initData : '';
        if (!initData) {
          document.getElementById('authLoader').innerHTML =
            '⚠️ لطفاً این مینی‌اپ را از داخل ربات تلگرام <b>' + CFG.title + '</b> باز کنید.';
          return;
        }
        const vRes = await fetch((CFG.apiBase || '../api') + '/verify', {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
            'X-Telegram-Init-Data': initData
          },
          body: JSON.stringify({ initData })
        });
        const vJson = await vRes.json();
        if (!vJson.status || !vJson.token) {
          document.getElementById('authLoader').innerHTML = '⛔️ خطا در احراز هویت: ' + (vJson.msg || 'ابتدا در ربات /start بزنید.');
          return;
        }
        AUTH_TOKEN = vJson.token;
        document.getElementById('authLoader').style.display = 'none';
        switchTab('home');
        loadUserInfo();
      } catch (e) {
        document.getElementById('authLoader').innerHTML = '⛔️ خطا در اتصال به سرور.';
      }
    }

    async function loadUserInfo() {
      const res = await api('user_info');
      if (res && res.status && res.obj) {
        const u = res.obj;
        USER_BALANCE = Number(u.balance || 0);
        document.getElementById('balanceText').textContent = fmtNum(u.balance) + ' تومان';
        document.getElementById('statOrders').textContent = fmtNum(u.count_order);
        document.getElementById('statPayments').textContent = fmtNum(u.count_payment);
        document.getElementById('statAffiliates').textContent = fmtNum(u.affiliatescount);
        document.getElementById('statJoin').textContent = u.time_join || '—';
        document.getElementById('userRoleBadge').textContent = u.group_type || 'کاربر';
      }
    }

    async function loadCountries() {
      SELECTED_COUNTRY = null;
      document.getElementById('btnBackCountries').style.display = 'none';
      const box = document.getElementById('buyContent');
      box.innerHTML = '<div class="loader">⏳ در حال دریافت لیست سرورها...</div>';
      const res = await api('countries');
      if (!res || !res.status || !res.obj || !res.obj.length) {
        box.innerHTML = '<div class="empty">هیچ سرور فعالی برای خرید موجود نیست.</div>';
        return;
      }
      box.innerHTML = res.obj.map(c => `
        <div class="list-item" onclick="loadProducts('${c.id}', '${c.name.replace(/'/g, "\\'")}')">
          <div>
            <div class="item-title">${aniEm('1f680', '🌍')} ${c.name}</div>
            <div class="item-sub">🟢 آنلاین و پرسرعت · مشاهده پلن‌های این سرور</div>
          </div>
          <span class="badge badge-active">🟢 آنلاین</span>
        </div>
      `).join('');
    }

    async function loadProducts(countryId, countryName) {
      SELECTED_COUNTRY = countryId;
      document.getElementById('btnBackCountries').style.display = 'inline-flex';
      const box = document.getElementById('buyContent');
      box.innerHTML = '<div class="loader">⏳ در حال دریافت اشتراک‌های ' + countryName + '...</div>';
      const res = await api('services', { country_id: countryId, category_id: 0, time_range_day: 0 });
      if (!res || !res.status || !res.obj || !res.obj.length) {
        box.innerHTML = '<div class="empty">برای این سرور محصولی ثبت نشده است.</div>';
        return;
      }
      box.innerHTML = res.obj.map(p => `
        <div class="glass-card" style="margin-bottom:12px">
          <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:8px">
            <strong style="font-size:15px">${aniEm('1f48e', '💎')} ${p.name}</strong>
            <span class="badge badge-active">${fmtNum(p.price)} تومان</span>
          </div>
          <div style="font-size:12px;color:var(--muted);margin-bottom:12px;display:flex;gap:14px">
            <span>📦 حجم: ${Number(p.traffic_gb) === 0 ? 'نامحدود' : p.traffic_gb + ' گیگ'}</span>
            <span>⏳ مدت: ${Number(p.time_days) === 0 ? 'نامحدود' : p.time_days + ' روز'}</span>
          </div>
          ${p.description ? `<div style="font-size:11.5px;color:var(--muted);margin-bottom:12px">${p.description}</div>` : ''}
          <div style="display:grid;gap:8px">
            <button class="btn btn-primary btn-block" onclick="buyPlan('${countryId}', '${p.id}', '${p.name.replace(/'/g, "\\'")}', ${p.price})">
              ${aniEm('1f680', '🚀')} خرید فوری از کیف پول
            </button>
            <button class="btn btn-success btn-block" onclick="startDirectCardPay(${p.price}, { countryId: '${countryId}', serviceId: '${p.id}', name: '${p.name.replace(/'/g, "\\'")}', price: ${p.price} })">
              ${aniEm('1f4b3', '💳')} پرداخت مستقیم کارت‌به‌کارت (تایید خودکار)
            </button>
          </div>
        </div>
      `).join('');
    }

    async function buyPlan(countryId, serviceId, name, price) {
      if (USER_BALANCE < Number(price)) {
        const deficit = Math.max(10000, Number(price) - USER_BALANCE);
        toast('💳 موجودی کافی نیست — در حال صدور فاکتور پرداخت مستقیم...');
        startDirectCardPay(deficit, { countryId, serviceId, name, price });
        return;
      }
      if (!confirm(`آیا از خرید اشتراک «${name}» به مبلغ ${fmtNum(price)} تومان از کیف پول مطمئن هستید؟`)) return;
      toast('⏳ در حال ساخت سرویس...');
      const res = await api('purchase', {}, 'POST', { country_id: countryId, service_id: serviceId });
      if (res && (res.success || res.status)) {
        toast('✅ اشتراک با موفقیت ساخته شد!');
        loadUserInfo();
        switchTab('services');
      } else {
        toast('⛔️ ' + (res && (res.msg || res.message) ? (res.msg || res.message) : 'موجودی کافی نیست یا خطا رخ داد.'));
      }
    }

    function startCustomCharge() {
      const val = Number((document.getElementById('customChargeAmt').value || '').replace(/\D/g, ''));
      if (!val || val < 10000) {
        toast('⚠️ حداقل مبلغ شارژ ۱۰,۰۰۰ تومان است.');
        return;
      }
      startDirectCardPay(val, null);
    }

    async function startDirectCardPay(amount, directPlan) {
      if (PAY_POLL_TIMER) { clearInterval(PAY_POLL_TIMER); PAY_POLL_TIMER = null; }
      document.getElementById('serviceModal').classList.add('open');
      document.getElementById('modalTitle').innerHTML = aniEm('1f4b3', '💳') + (directPlan ? ' پرداخت مستقیم و تحویل آنی' : ' شارژ خودکار کیف پول');
      const body = document.getElementById('modalBody');
      body.innerHTML = '<div class="loader">⏳ در حال صدور فاکتور با مبلغ یکتا...</div>';

      const res = await api('card_invoice', {}, 'POST', { amount: Number(amount) });
      if (!res || !res.status || !res.obj) {
        body.innerHTML = '<div class="empty">⛔️ ' + ((res && res.msg) || 'خطا در صدور فاکتور') + '</div>';
        return;
      }
      const inv = res.obj;
      const cleanCardNum = String(inv.card_number || '').replace(/\D/g, '');
      const fmtCardNum   = cleanCardNum ? cleanCardNum.replace(/(.{4})/g, '$1 ').trim() : inv.card_number;

      body.innerHTML = `
        <div class="glass-card" style="margin-bottom:12px">
          ${directPlan ? `<div style="font-size:13px;margin-bottom:8px">${aniEm('1f48e', '💎')} پلن انتخابی: <b>${directPlan.name}</b></div>` : ''}
          <div style="font-size:12px;color:var(--muted);margin-bottom:6px">🧾 کد فاکتور: <b>${inv.order_id}</b> | ⏳ مهلت: <b>${inv.expire_min} دقیقه</b></div>
          <div style="font-size:13px;color:#fbbf24;font-weight:700;margin-top:8px">⚠️ مبلغ دقیق جهت واریز (برای تایید خودکار پیامک):</div>
          <div style="font-size:20px;font-weight:700;margin:8px 0;color:#10b981">${fmtNum(inv.unique_amount)} تومان</div>
          <div style="font-size:12.5px;color:var(--muted)">معادل ریال: <b>${fmtNum(inv.rial_amount)} ریال</b></div>
        </div>
        <div class="bank-card" style="margin-bottom:12px">
          <div style="font-size:12px;opacity:.85">💳 شماره کارت مقصد:</div>
          <div class="card-num" style="font-size:18px;margin:10px 0">${fmtCardNum}</div>
          <div style="font-size:13px">👤 به نام: <b>${inv.card_owner || '—'}</b></div>
        </div>
        <div class="quick-grid">
          <button class="btn btn-primary" onclick="copyText('${cleanCardNum}', '✅ شماره کارت کپی شد!')">📋 کپی کارت</button>
          <button class="btn btn-success" onclick="copyText('${inv.unique_amount}', '✅ مبلغ دقیق (تومان) کپی شد!')">📋 کپی مبلغ (تومان)</button>
        </div>
        <button class="btn btn-glass btn-block" style="margin-bottom:12px" onclick="copyText('${inv.rial_amount}', '✅ مبلغ دقیق (ریال) کپی شد!')">📋 کپی مبلغ به ریال (${fmtNum(inv.rial_amount)})</button>
        <div id="payStatusBox" class="glass-card" style="text-align:center;font-size:12.5px;color:#38bdf8">
          ${aniEm('26a1', '⚡')} در انتظار دریافت پیامک واریز بانک... (بررسی خودکار هر ۵ ثانیه)
        </div>
      `;

      const checkNow = async () => {
        const chk = await api('check_invoice', { order_id: inv.order_id });
        if (chk && chk.status && chk.obj && String(chk.obj.payment_status).toLowerCase() === 'paid') {
          if (PAY_POLL_TIMER) { clearInterval(PAY_POLL_TIMER); PAY_POLL_TIMER = null; }
          USER_BALANCE = Number(chk.obj.balance || USER_BALANCE);
          loadUserInfo();
          const stBox = document.getElementById('payStatusBox');
          if (directPlan) {
            if (stBox) stBox.innerHTML = aniEm('2705', '✅') + ' پرداخت تایید شد! در حال ساخت و تحویل خودکار سرویس...';
            const pr = await api('purchase', {}, 'POST', { country_id: directPlan.countryId, service_id: directPlan.serviceId });
            if (pr && (pr.success || pr.status)) {
              toast('✅ پرداخت تایید و سرویس شما ساخته شد!');
              closeModal();
              loadUserInfo();
              switchTab('services');
            } else {
              if (stBox) stBox.innerHTML = '✅ کیف پول شارژ شد! روی دکمه خرید بزنید.';
            }
          } else {
            if (stBox) stBox.innerHTML = aniEm('2705', '✅') + ' <b>پرداخت تایید شد و کیف پول شما شارژ گردید!</b>';
            toast('✅ کیف پول شما با موفقیت شارژ شد!');
            setTimeout(() => closeModal(), 1600);
          }
        }
      };

      PAY_POLL_TIMER = setInterval(checkNow, 5000);
    }

    async function loadServices() {
      const box = document.getElementById('servicesList');
      box.innerHTML = '<div class="loader">⏳ در حال دریافت سرویس‌های شما...</div>';
      const res = await api('invoices', { page: 1, limit: 10 });
      if (!res || !res.status || !res.obj || !res.obj.length) {
        box.innerHTML = '<div class="empty">هنوز سرویسی خریداری نکرده‌اید.</div>';
        return;
      }
      box.innerHTML = res.obj.map(s => {
        const isActive = (s.status || '').toLowerCase() === 'active';
        return `
          <div class="list-item" onclick="openServiceDetail('${s.username}')">
            <div>
              <div class="item-title">👤 ${s.username}</div>
              <div class="item-sub">انقضا: ${s.expire || '—'} ${s.note ? ' | ' + s.note : ''}</div>
            </div>
            <span class="badge ${isActive ? 'badge-active' : 'badge-expired'}">${isActive ? 'فعال' : (s.status || 'نامشخص')}</span>
          </div>
        `;
      }).join('');
    }

    async function openServiceDetail(username) {
      document.getElementById('serviceModal').classList.add('open');
      document.getElementById('modalTitle').textContent = '👤 ' + username;
      const body = document.getElementById('modalBody');
      body.innerHTML = '<div class="loader">⏳ در حال دریافت اطلاعات زنده سرویس...</div>';
      const res = await api('service', { username });
      if (!res || !res.status || !res.obj) {
        body.innerHTML = '<div class="empty">اطلاعات این سرویس در دسترس نیست.</div>';
        return;
      }
      const d = res.obj;
      const total = Number(d.data_limit || 0);
      const used = Number(d.used_traffic || 0);
      const pct = total > 0 ? Math.min(100, Math.round((used / total) * 100)) : 0;
      const configs = Array.isArray(d.config) ? d.config : [];
      const subItem = configs.find(c => c.type === 'link');
      const rawConfigs = configs.filter(c => c.type !== 'link');

      let html = `
        <div class="glass-card" style="margin-bottom:12px">
          <div style="display:flex;justify-content:space-between;font-size:12.5px">
            <span>حجم مصرف‌شده: <b>${used.toFixed(2)} GB</b></span>
            <span>کل حجم: <b>${total > 0 ? total.toFixed(1) + ' GB' : 'نامحدود'}</b></span>
          </div>
          <div class="progress-bar"><div class="progress-fill" style="width:${pct}%"></div></div>
          <div style="font-size:12px;color:var(--muted);margin-bottom:12px">⏳ تاریخ انقضا: <b>${d.expire || 'نامحدود'}</b></div>
          <button class="btn btn-success btn-block" onclick="extendService('${username.replace(/'/g, "\\'")}')">
            ${aniEm('26a1', '🔄')} تمدید فوری این سرویس
          </button>
        </div>
      `;
      if (subItem && subItem.value) {
        const subEsc = subItem.value.replace(/'/g, "\\'");
        const openBase = (CFG.apiBase || '../api').replace(/\/api$/, '') + '/sub/open.php';
        const mkApp = (app) => `${openBase}?app=${app}&url=${encodeURIComponent(subItem.value)}&name=${encodeURIComponent(username)}`;
        const qrSrc = `https://api.qrserver.com/v1/create-qr-code/?size=220x220&margin=12&data=${encodeURIComponent(subItem.value)}`;
        html += `
          <div class="glass-card" style="text-align:center;margin-bottom:12px">
            <img src="${qrSrc}" alt="QR Code" style="width:190px;height:190px;border-radius:14px;background:#fff;padding:6px;margin-bottom:10px" />
            <div style="font-size:13px;font-weight:700;margin-bottom:8px">${aniEm('1f680', '📲')} اتصال خودکار تک‌کلیکی به اپ VPN:</div>
            <div class="quick-grid" style="margin-bottom:8px">
              <a class="btn btn-success" style="text-decoration:none;font-size:12px" href="${mkApp('happ')}" target="_blank">⚡ Happ (پیشنهادی)</a>
              <a class="btn btn-primary" style="text-decoration:none;font-size:12px" href="${mkApp('hiddify')}" target="_blank">🚀 Hiddify</a>
              <a class="btn btn-primary" style="text-decoration:none;font-size:12px" href="${mkApp('v2box')}" target="_blank">📦 V2Box</a>
              <a class="btn btn-primary" style="text-decoration:none;font-size:12px" href="${mkApp('streisand')}" target="_blank">🍎 Streisand</a>
              <a class="btn btn-glass" style="text-decoration:none;font-size:12px" href="${mkApp('v2rayng')}" target="_blank">🔷 v2rayNG</a>
              <a class="btn btn-glass" style="text-decoration:none;font-size:12px" href="${mkApp('shadowrocket')}" target="_blank">✈️ Shadowrocket</a>
            </div>
            <button class="btn btn-primary btn-block" onclick="copyText('${subEsc}', '✅ لینک سابسکریپشن کپی شد!')">
              📋 کپی لینک سابسکریپشن
            </button>
          </div>
          <div class="code-box">${subItem.value}</div>
        `;
      }
      if (rawConfigs.length) {
        html += `<div style="font-size:13px;font-weight:700;margin-bottom:6px">🔑 کانفیگ‌ها (${rawConfigs.length}):</div>`;
        rawConfigs.forEach((c, idx) => {
          const val = String(c.value || '');
          html += `
            <div class="code-box">${val.slice(0, 120)}${val.length > 120 ? '...' : ''}</div>
            <button class="btn btn-glass btn-block" style="margin-bottom:10px;font-size:12px" onclick="copyText('${val.replace(/'/g, "\\'")}', '✅ کانفیگ #${idx+1} کپی شد!')">
              📋 کپی کانفیگ #${idx + 1}
            </button>
          `;
        });
      }
      body.innerHTML = html;
    }

    async function extendService(username) {
      if (!confirm(`آیا از تمدید فوری سرویس «${username}» مطمئن هستید؟`)) return;
      toast('⏳ در حال تمدید سرویس...');
      const res = await api('extend_service', {}, 'POST', { username });
      if (res && res.status) {
        toast('✅ ' + (res.msg || 'سرویس با موفقیت تمدید شد!'));
        loadUserInfo();
        openServiceDetail(username);
      } else if (res && res.obj && res.obj.need_charge) {
        toast('💳 موجودی کافی نیست — صدور فاکتور پرداخت مستقیم...');
        startDirectCardPay(res.obj.deficit || res.obj.price, null);
      } else {
        toast('⛔️ ' + ((res && res.msg) || 'خطا در تمدید سرویس'));
      }
    }

    async function requestTestAccount() {
      toast('⏳ در حال ساخت اکانت تست رایگان...');
      const res = await api('test_account', {}, 'POST', {});
      if (res && res.status && res.obj && res.obj.username) {
        toast('✅ اکانت تست رایگان ساخته شد!');
        loadUserInfo();
        switchTab('services');
        openServiceDetail(res.obj.username);
      } else {
        toast('⛔️ ' + ((res && res.msg) || 'امکان دریافت اکانت تست وجود ندارد.'));
      }
    }

    function closeModal() {
      if (PAY_POLL_TIMER) { clearInterval(PAY_POLL_TIMER); PAY_POLL_TIMER = null; }
      document.getElementById('serviceModal').classList.remove('open');
    }
    // Trigger cinematic KASHINET split-open animation
    setTimeout(() => {
      const sp = document.getElementById('kashiSplash');
      if (sp) {
        sp.classList.add('split');
        setTimeout(() => sp.classList.add('done'), 900);
      }
    }, 1150);
    initApp();
  </script>
</body>
</html>
