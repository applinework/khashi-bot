<?php
require_once __DIR__ . '/auth.php';
$botName = htmlspecialchars(function_exists('khashiAutoBotDisplayName') ? khashiAutoBotDisplayName() : 'KashiBot', ENT_QUOTES, 'UTF-8');
$prefillUser = htmlspecialchars(trim((string) ($_GET['u'] ?? '')), ENT_QUOTES, 'UTF-8');
$wpDir = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/webpanel/index.php')), '/');
$botBaseDir = rtrim(str_replace('\\', '/', dirname($wpDir)), '/');
$fontBase = htmlspecialchars($botBaseDir . '/app/fonts', ENT_QUOTES, 'UTF-8');
$loggedInAdmin = wp_current_admin();
$csrfToken = wp_csrf_token();
?><!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1,maximum-scale=1">
<title>پنل وب مدیریت — <?= $botName ?></title>
<style>
  @font-face { font-family:'Vazir'; src:url('<?= $fontBase ?>/Vazir-Light.woff2') format('woff2'),url('<?= $fontBase ?>/Vazir-Light.woff') format('woff'); font-weight:300; font-display:swap; }
  @font-face { font-family:'Vazir'; src:url('<?= $fontBase ?>/Vazir-Medium.woff2') format('woff2'),url('<?= $fontBase ?>/Vazir-Medium.woff') format('woff'); font-weight:500; font-display:swap; }
  @font-face { font-family:'Vazir'; src:url('<?= $fontBase ?>/Vazir-Bold.woff2') format('woff2'),url('<?= $fontBase ?>/Vazir-Bold.woff') format('woff'); font-weight:700; font-display:swap; }
  :root {
    --bg:#060a12; --panel:#0d1320; --card:rgba(17,24,39,.86); --border:rgba(148,163,184,.14);
    --text:#f1f5f9; --muted:#94a3b8; --mint:#34d399; --cyan:#38bdf8; --danger:#f87171; --amber:#fbbf24;
  }
  * { box-sizing:border-box; margin:0; padding:0; }
  body {
    font-family:'Vazir',Tahoma,sans-serif; background:radial-gradient(circle at 80% 0%,rgba(52,211,153,.11),transparent 42%),radial-gradient(circle at 10% 10%,rgba(56,189,248,.10),transparent 38%),var(--bg);
    color:var(--text); min-height:100vh; font-size:14px;
  }
  input,select,textarea,button { font-family:'Vazir',Tahoma,sans-serif; }
  .ltr { direction:ltr; text-align:left; font-variant-numeric:tabular-nums; }
  .hidden { display:none !important; }

  /* Login */
  .login-wrap { min-height:100vh; display:flex; align-items:center; justify-content:center; padding:20px; }
  .login-card {
    width:100%; max-width:390px; background:var(--card); border:1px solid var(--border);
    border-radius:24px; padding:30px 24px; box-shadow:0 24px 60px rgba(0,0,0,.55); backdrop-filter:blur(18px);
  }
  .login-logo { font-size:38px; text-align:center; margin-bottom:8px; }
  .login-card h1 { text-align:center; font-size:20px; margin-bottom:4px; }
  .login-card .sub { text-align:center; font-size:12.5px; color:var(--muted); margin-bottom:22px; }

  /* Layout */
  .layout { display:flex; min-height:100vh; }
  .sidebar {
    width:248px; background:var(--panel); border-left:1px solid var(--border);
    padding:18px 12px; display:flex; flex-direction:column; gap:6px; position:sticky; top:0; height:100vh; overflow-y:auto; z-index:40;
  }
  .brand { display:flex; align-items:center; gap:10px; padding:6px 10px 16px; border-bottom:1px solid var(--border); margin-bottom:8px; }
  .brand-badge { width:36px; height:36px; border-radius:12px; background:linear-gradient(135deg,#10b981,#0ea5e9); display:flex; align-items:center; justify-content:center; font-size:18px; }
  .brand h2 { font-size:14.5px; }
  .brand small { display:block; font-size:11px; color:var(--muted); }
  .nav-btn {
    width:100%; display:flex; align-items:center; gap:10px; border:none; background:transparent; color:#cbd5e1;
    padding:11px 12px; border-radius:12px; cursor:pointer; font-size:13.5px; font-weight:500; text-align:right; transition:.15s;
  }
  .nav-btn:hover { background:rgba(255,255,255,.05); color:#fff; }
  .nav-btn.active { background:linear-gradient(90deg,rgba(52,211,153,.2),rgba(56,189,248,.12)); color:var(--mint); border:1px solid rgba(52,211,153,.3); }
  .nav-spacer { flex:1; }
  .main { flex:1; padding:20px; min-width:0; }
  .topbar { display:none; align-items:center; justify-content:space-between; background:var(--panel); border-bottom:1px solid var(--border); padding:12px 16px; position:sticky; top:0; z-index:30; }
  .menu-toggle { background:rgba(255,255,255,.07); border:1px solid var(--border); color:#fff; border-radius:10px; padding:6px 11px; font-size:18px; cursor:pointer; }

  @media (max-width:860px) {
    .topbar { display:flex; }
    .sidebar { position:fixed; right:-270px; top:0; transition:right .25s ease; box-shadow:-12px 0 40px rgba(0,0,0,.6); }
    .sidebar.open { right:0; }
    .main { padding:14px; }
  }

  /* UI primitives */
  .page-head { display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:10px; margin-bottom:16px; }
  .page-head h1 { font-size:19px; }
  .grid-kpi { display:grid; grid-template-columns:repeat(auto-fit,minmax(160px,1fr)); gap:12px; margin-bottom:16px; }
  .kpi { background:var(--card); border:1px solid var(--border); border-radius:18px; padding:16px; }
  .kpi .lbl { font-size:12px; color:var(--muted); margin-bottom:6px; }
  .kpi .val { font-size:21px; font-weight:700; color:#fff; }
  .card { background:var(--card); border:1px solid var(--border); border-radius:18px; padding:16px; margin-bottom:14px; }
  .card h3 { font-size:15px; margin-bottom:12px; display:flex; align-items:center; justify-content:space-between; }

  .field { margin-bottom:11px; }
  .field label { display:block; font-size:12px; color:var(--muted); margin-bottom:5px; }
  .field input,.field select,.field textarea {
    width:100%; background:rgba(6,10,18,.78); border:1px solid var(--border); color:#fff;
    padding:10px 12px; border-radius:11px; font-size:13.5px; outline:none;
  }
  .field input:focus,.field select:focus,.field textarea:focus { border-color:var(--mint); }
  .form-grid { display:grid; grid-template-columns:repeat(auto-fit,minmax(190px,1fr)); gap:10px; }

  .btn {
    border:none; border-radius:11px; padding:9px 14px; font-size:13px; font-weight:700; cursor:pointer;
    display:inline-flex; align-items:center; justify-content:center; gap:6px; transition:.12s;
  }
  .btn:active { transform:scale(.97); }
  .btn-mint { background:linear-gradient(135deg,#10b981,#059669); color:#fff; }
  .btn-blue { background:linear-gradient(135deg,#0ea5e9,#2563eb); color:#fff; }
  .btn-red { background:rgba(248,113,113,.16); border:1px solid rgba(248,113,113,.4); color:#fca5a5; }
  .btn-ghost { background:rgba(255,255,255,.06); border:1px solid var(--border); color:#e2e8f0; }
  .btn-sm { padding:6px 10px; font-size:12px; border-radius:9px; }

  .table-wrap { overflow-x:auto; }
  table { width:100%; border-collapse:collapse; font-size:13px; }
  th,td { padding:10px 9px; border-bottom:1px solid var(--border); text-align:right; white-space:nowrap; }
  th { color:var(--muted); font-weight:500; font-size:12px; }
  .pill { display:inline-block; padding:3px 9px; border-radius:999px; font-size:11px; font-weight:700; }
  .pill-ok { background:rgba(52,211,153,.15); color:#6ee7b7; }
  .pill-err { background:rgba(248,113,113,.15); color:#fca5a5; }
  .pill-warn { background:rgba(251,191,36,.15); color:#fde68a; }

  .toast {
    position:fixed; bottom:20px; left:50%; transform:translate(-50%,16px); background:#065f46; border:1px solid #34d399;
    color:#ecfdf5; padding:10px 18px; border-radius:999px; font-size:13px; font-weight:700; opacity:0; pointer-events:none;
    transition:.22s; z-index:999; white-space:nowrap;
  }
  .toast.err { background:#7f1d1d; border-color:#f87171; }
  .toast.show { opacity:1; transform:translate(-50%,0); }

  .chart-bars { display:flex; align-items:flex-end; gap:8px; height:120px; padding-top:10px; }
  .bar-col { flex:1; display:flex; flex-direction:column; align-items:center; gap:5px; height:100%; justify-content:flex-end; }
  .bar { width:100%; max-width:36px; border-radius:8px 8px 3px 3px; background:linear-gradient(180deg,#34d399,#0ea5e9); min-height:4px; }
  .bar-col small { font-size:10.5px; color:var(--muted); direction:ltr; }
  .err-msg { background:rgba(248,113,113,.14); border:1px solid rgba(248,113,113,.35); color:#fecaca; padding:10px 12px; border-radius:11px; font-size:12.5px; margin-bottom:12px; }
</style>
</head>
<body>

<!-- LOGIN SCREEN -->
<div id="loginView" class="login-wrap <?= $loggedInAdmin ? 'hidden' : '' ?>">
  <div class="login-card">
    <div class="login-logo">🌐</div>
    <h1>پنل وب مدیریت</h1>
    <div class="sub"><?= $botName ?></div>
    <div id="loginErr" class="err-msg hidden"></div>
    <form id="loginForm">
      <div class="field">
        <label>نام کاربری</label>
        <input type="text" id="loginUser" class="ltr" value="<?= $prefillUser ?>" placeholder="admin" required autocomplete="username">
      </div>
      <div class="field">
        <label>رمز عبور</label>
        <input type="password" id="loginPass" class="ltr" placeholder="••••••••" required autocomplete="current-password">
      </div>
      <button type="submit" class="btn btn-mint" style="width:100%;padding:12px;margin-top:6px">ورود به پنل مدیریت</button>
    </form>
  </div>
</div>

<!-- APP SHELL -->
<div id="appView" class="<?= $loggedInAdmin ? '' : 'hidden' ?>">
  <div class="topbar">
    <strong id="topBotName"><?= $botName ?></strong>
    <button class="menu-toggle" onclick="document.getElementById('sidebar').classList.toggle('open')">☰</button>
  </div>
  <div class="layout">
    <aside class="sidebar" id="sidebar">
      <div class="brand">
        <div class="brand-badge">⚡️</div>
        <div>
          <h2 id="sideBotName"><?= $botName ?></h2>
          <small id="sideAdminUser">admin</small>
        </div>
      </div>
      <button class="nav-btn active" data-tab="dashboard" onclick="openTab('dashboard')">📊 داشبورد</button>
      <button class="nav-btn super-only" data-tab="panels" onclick="openTab('panels')">🖥 پنل‌های VPN</button>
      <button class="nav-btn super-only" data-tab="catalog" onclick="openTab('catalog')">📦 محصولات و دسته‌ها</button>
      <button class="nav-btn" data-tab="users" onclick="openTab('users')">👥 کاربران و سرویس‌ها</button>
      <button class="nav-btn" data-tab="finance" onclick="openTab('finance')">💳 مالی و پیامک بانک</button>
      <button class="nav-btn super-only" data-tab="settings" onclick="openTab('settings')">⚙️ تنظیمات و تخفیف</button>
      <button class="nav-btn super-only" data-tab="messaging" onclick="openTab('messaging')">📢 پیام‌رسانی</button>
      <button class="nav-btn" data-tab="account" onclick="openTab('account')">🔐 حساب و لینک اختصاصی</button>
      <div class="nav-spacer"></div>
      <button class="nav-btn" style="color:#fca5a5" onclick="doLogout()">🚪 خروج از پنل</button>
    </aside>

    <main class="main">
      <!-- TAB: DASHBOARD -->
      <section id="tab-dashboard" class="tab-sec">
        <div class="page-head"><h1>📊 داشبورد کلی</h1><button class="btn btn-ghost btn-sm" onclick="loadDashboard()">🔄 بروزرسانی</button></div>
        <div class="grid-kpi" id="kpiGrid"></div>
        <div class="card"><h3>📈 نمودار فروش ۷ روز اخیر (تومان)</h3><div class="chart-bars" id="salesChart"></div></div>
        <div class="card"><h3>🧾 آخرین تراکنش‌ها</h3><div class="table-wrap"><table id="recentPayTbl"></table></div></div>
      </section>

      <!-- TAB: PANELS -->
      <section id="tab-panels" class="tab-sec hidden">
        <div class="page-head"><h1>🖥 مدیریت پنل‌های VPN</h1><button class="btn btn-mint btn-sm" onclick="resetPanelForm()">➕ پنل جدید</button></div>
        <div class="card">
          <h3 id="panelFormTitle">افزودن / ویرایش پنل</h3>
          <form id="panelForm">
            <input type="hidden" id="p_id" value="0">
            <div class="form-grid">
              <div class="field"><label>نام نمایشی پنل *</label><input id="p_name" required placeholder="مثلاً آلمان VIP"></div>
              <div class="field"><label>نوع پنل *</label><select id="p_type"></select></div>
              <div class="field"><label>آدرس پنل (URL) *</label><input id="p_url" class="ltr" placeholder="https://panel.example.com:2053"></div>
              <div class="field"><label>نام کاربری پنل</label><input id="p_user" class="ltr"></div>
              <div class="field"><label>رمز عبور / توکن پنل</label><input id="p_pass" class="ltr" placeholder="در ویرایش خالی بماند = بدون تغییر"></div>
              <div class="field"><label>Inbound ID (برای x-ui)</label><input id="p_inbound" class="ltr" value="1"></div>
              <div class="field"><label>لینک ساب سفارشی (اختیاری)</label><input id="p_subx" class="ltr" placeholder="https://sub.example.com"></div>
              <div class="field"><label>حجم تست (MB)</label><input id="p_tvol" class="ltr" value="100"></div>
              <div class="field"><label>مدت تست (ساعت)</label><input id="p_ttime" class="ltr" value="1"></div>
              <div class="field"><label>وضعیت</label><select id="p_status"><option value="active">فعال</option><option value="deactive">غیرفعال</option></select></div>
            </div>
            <button type="submit" class="btn btn-mint">💾 ذخیره پنل</button>
            <button type="button" class="btn btn-ghost" onclick="resetPanelForm()">پاک کردن فرم</button>
          </form>
        </div>
        <div class="card"><h3>لیست پنل‌ها</h3><div class="table-wrap"><table id="panelsTbl"></table></div></div>
      </section>

      <!-- TAB: CATALOG -->
      <section id="tab-catalog" class="tab-sec hidden">
        <div class="page-head"><h1>📦 محصولات و دسته‌بندی‌ها</h1></div>
        <div class="card">
          <h3>📁 دسته‌بندی‌ها</h3>
          <div style="display:flex;gap:8px;margin-bottom:10px">
            <input id="catRemark" placeholder="نام دسته‌بندی جدید" style="flex:1;background:rgba(6,10,18,.78);border:1px solid var(--border);color:#fff;padding:9px 12px;border-radius:11px">
            <button class="btn btn-blue" onclick="addCategory()">➕ افزودن</button>
          </div>
          <div id="catList" style="display:flex;flex-wrap:wrap;gap:8px"></div>
        </div>
        <div class="card">
          <h3 id="prodFormTitle">افزودن / ویرایش محصول</h3>
          <form id="prodForm">
            <input type="hidden" id="pr_id" value="0">
            <div class="form-grid">
              <div class="field"><label>نام محصول *</label><input id="pr_name" required></div>
              <div class="field"><label>قیمت (تومان) *</label><input id="pr_price" class="ltr" type="number" required></div>
              <div class="field"><label>حجم (GB)</label><input id="pr_vol" class="ltr" type="number" value="30"></div>
              <div class="field"><label>مدت (روز)</label><input id="pr_time" class="ltr" type="number" value="30"></div>
              <div class="field"><label>پنل / لوکیشن *</label><select id="pr_loc"></select></div>
              <div class="field"><label>دسته‌بندی</label><select id="pr_cat"></select></div>
              <div class="field"><label>محدودیت IP (0 = نامحدود)</label><input id="pr_ip" class="ltr" type="number" value="0"></div>
              <div class="field"><label>وضعیت</label><select id="pr_status"><option value="active">فعال</option><option value="deactive">غیرفعال</option></select></div>
            </div>
            <button type="submit" class="btn btn-mint">💾 ذخیره محصول</button>
            <button type="button" class="btn btn-ghost" onclick="resetProdForm()">پاک کردن فرم</button>
          </form>
        </div>
        <div class="card"><h3>لیست محصولات</h3><div class="table-wrap"><table id="prodsTbl"></table></div></div>
      </section>

      <!-- TAB: USERS -->
      <section id="tab-users" class="tab-sec hidden">
        <div class="page-head"><h1>👥 کاربران و سرویس‌ها</h1></div>
        <div class="card">
          <div style="display:flex;gap:8px;margin-bottom:12px">
            <input id="userSearch" placeholder="جستجو با آیدی عددی، یوزرنیم یا شماره..." style="flex:1;background:rgba(6,10,18,.78);border:1px solid var(--border);color:#fff;padding:9px 12px;border-radius:11px">
            <button class="btn btn-blue" onclick="loadUsers()">🔎 جستجو</button>
          </div>
          <div class="table-wrap"><table id="usersTbl"></table></div>
        </div>
        <div class="card"><h3>📦 آخرین سرویس‌های ساخته‌شده</h3><div class="table-wrap"><table id="invTbl"></table></div></div>
      </section>

      <!-- TAB: FINANCE -->
      <section id="tab-finance" class="tab-sec hidden">
        <div class="page-head"><h1>💳 مالی، کارت‌ها و تایید خودکار پیامک</h1></div>
        <div class="card super-only">
          <h3>📲 تایید خودکار پیامک بانک</h3>
          <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:10px;margin-bottom:10px">
            <span id="smsStatusTxt"></span>
            <button class="btn btn-mint btn-sm" onclick="toggleSms()">تغییر وضعیت روشن / خاموش</button>
          </div>
          <div class="field"><label>لینک وب‌هوک پیامک بانکی</label><input id="smsUrlBox" class="ltr" readonly></div>
          <button class="btn btn-blue btn-sm" onclick="copyVal(document.getElementById('smsUrlBox').value,'لینک وب‌هوک کپی شد')">📋 کپی لینک وب‌هوک</button>
          <div id="smsLastLog" style="margin-top:10px;font-size:12px;color:var(--muted)"></div>
        </div>
        <div class="card">
          <h3>📸 فیش‌های در انتظار تایید دستی</h3>
          <div class="table-wrap"><table id="pendingTbl"></table></div>
        </div>
        <div class="card super-only">
          <h3>💳 شماره‌کارت‌های پرداخت</h3>
          <div style="display:flex;flex-wrap:wrap;gap:8px;margin-bottom:10px">
            <input id="cardNum" class="ltr" placeholder="6037..." style="flex:1;min-width:170px;background:rgba(6,10,18,.78);border:1px solid var(--border);color:#fff;padding:9px 12px;border-radius:11px">
            <input id="cardName" placeholder="نام صاحب کارت" style="flex:1;min-width:140px;background:rgba(6,10,18,.78);border:1px solid var(--border);color:#fff;padding:9px 12px;border-radius:11px">
            <button class="btn btn-mint" onclick="addCard()">➕ افزودن کارت</button>
          </div>
          <div class="table-wrap"><table id="cardsTbl"></table></div>
        </div>
      </section>

      <!-- TAB: SETTINGS -->
      <section id="tab-settings" class="tab-sec hidden">
        <div class="page-head"><h1>⚙️ تنظیمات ربات، کانال اجباری و تخفیف</h1></div>
        <div class="card">
          <h3>تنظیمات عمومی</h3>
          <form id="settingsForm">
            <div class="form-grid">
              <div class="field"><label>وضعیت ربات</label><select id="s_Bot_Status"><option value="botstatuson">روشن</option><option value="botstatusoff">خاموش</option></select></div>
              <div class="field"><label>حالت منوی اصلی</label><select id="s_inlinebtnmain"><option value="oninline">شیشه‌ای (Inline)</option><option value="offinline">کیبوردی</option></select></div>
              <div class="field"><label>قوانین هنگام استارت</label><select id="s_roll_Status"><option value="rolleoff">خاموش</option><option value="rolleon">روشن</option></select></div>
              <div class="field"><label>آیدی گپ/کانال گزارشات</label><input id="s_Channel_Report" class="ltr" placeholder="-100..."></div>
              <div class="field"><label>آیدی پشتیبانی</label><input id="s_id_support" class="ltr" placeholder="@support"></div>
              <div class="field"><label>عنوان مینی‌اپ</label><input id="s_miniapp_title"></div>
              <div class="field"><label>زیرتیتر مینی‌اپ</label><input id="s_miniapp_subtitle"></div>
              <div class="field"><label>رنگ مینی‌اپ</label><input id="s_miniapp_color" type="color" style="height:40px;padding:3px"></div>
            </div>
            <button type="submit" class="btn btn-mint">💾 ذخیره تنظیمات</button>
          </form>
        </div>
        <div class="card">
          <h3>📢 کانال‌های عضویت اجباری</h3>
          <div style="display:flex;flex-wrap:wrap;gap:8px;margin-bottom:10px">
            <input id="chLink" class="ltr" placeholder="@channel یا -100..." style="flex:1;min-width:140px;background:rgba(6,10,18,.78);border:1px solid var(--border);color:#fff;padding:9px 12px;border-radius:11px">
            <input id="chRemark" placeholder="عنوان دکمه" style="flex:1;min-width:120px;background:rgba(6,10,18,.78);border:1px solid var(--border);color:#fff;padding:9px 12px;border-radius:11px">
            <input id="chJoin" class="ltr" placeholder="https://t.me/..." style="flex:1;min-width:160px;background:rgba(6,10,18,.78);border:1px solid var(--border);color:#fff;padding:9px 12px;border-radius:11px">
            <button class="btn btn-blue" onclick="addChannel()">➕ افزودن</button>
          </div>
          <div class="table-wrap"><table id="chTbl"></table></div>
        </div>
        <div class="card">
          <h3>🎟 کدهای تخفیف</h3>
          <div style="display:flex;flex-wrap:wrap;gap:8px;margin-bottom:10px">
            <input id="dcCode" class="ltr" placeholder="OFF20" style="flex:1;min-width:120px;background:rgba(6,10,18,.78);border:1px solid var(--border);color:#fff;padding:9px 12px;border-radius:11px">
            <input id="dcPct" class="ltr" type="number" placeholder="درصد" style="width:90px;background:rgba(6,10,18,.78);border:1px solid var(--border);color:#fff;padding:9px 12px;border-radius:11px">
            <input id="dcLim" class="ltr" type="number" placeholder="سقف" value="10" style="width:90px;background:rgba(6,10,18,.78);border:1px solid var(--border);color:#fff;padding:9px 12px;border-radius:11px">
            <button class="btn btn-mint" onclick="addDiscount()">➕ ساخت کد</button>
          </div>
          <div class="table-wrap"><table id="dcTbl"></table></div>
        </div>
      </section>

      <!-- TAB: MESSAGING -->
      <section id="tab-messaging" class="tab-sec hidden">
        <div class="page-head"><h1>📢 پیام‌رسانی</h1></div>
        <div class="card">
          <h3>✉️ ارسال پیام مستقیم به کاربر</h3>
          <div class="field"><label>آیدی عددی کاربر</label><input id="dmUid" class="ltr" placeholder="123456789"></div>
          <div class="field"><label>متن پیام (HTML مجاز است)</label><textarea id="dmMsg" rows="3"></textarea></div>
          <button class="btn btn-blue" onclick="sendDm()">ارسال پیام</button>
        </div>
        <div class="card">
          <h3>📣 ارسال پیام همگانی به همه کاربران</h3>
          <div class="field"><label>متن پیام همگانی</label><textarea id="bcMsg" rows="4"></textarea></div>
          <button class="btn btn-mint" onclick="sendBc()">ارسال به همه</button>
        </div>
      </section>

      <!-- TAB: ACCOUNT -->
      <section id="tab-account" class="tab-sec hidden">
        <div class="page-head"><h1>🔐 حساب و لینک اختصاصی پنل وب</h1></div>
        <div class="card">
          <h3>🔗 لینک ورود اختصاصی شما</h3>
          <div class="field"><input id="myLink" class="ltr" readonly></div>
          <button class="btn btn-blue btn-sm" onclick="copyVal(document.getElementById('myLink').value,'لینک اختصاصی کپی شد')">📋 کپی لینک اختصاصی</button>
        </div>
        <div class="card">
          <h3>✏️ تغییر نام کاربری و رمز عبور</h3>
          <form id="credForm">
            <div class="form-grid">
              <div class="field"><label>رمز عبور فعلی *</label><input type="password" id="c_cur" class="ltr" required></div>
              <div class="field"><label>نام کاربری جدید *</label><input type="text" id="c_user" class="ltr" required></div>
              <div class="field"><label>رمز عبور جدید (اختیاری)</label><input type="password" id="c_new" class="ltr" placeholder="حداقل ۶ کاراکتر"></div>
            </div>
            <button type="submit" class="btn btn-mint">💾 ذخیره اطلاعات ورود</button>
          </form>
        </div>
      </section>
    </main>
  </div>
</div>

<div class="toast" id="toast"></div>

<script>
let CSRF = <?= json_encode($csrfToken) ?>;
let ME = null;
let PANELS_CACHE = [];
let PRODS_CACHE = [];

function toast(msg, isErr=false){
  const t=document.getElementById('toast');
  t.textContent=msg;
  t.className='toast'+(isErr?' err':'')+' show';
  setTimeout(()=>t.classList.remove('show'),2600);
}
function copyVal(v,m){
  if(navigator.clipboard) navigator.clipboard.writeText(v).then(()=>toast(m)).catch(()=>toast('کپی ناموفق',true));
  else toast('کپی ناموفق',true);
}
function fmt(n){ return Number(n||0).toLocaleString('en-US'); }
function esc(s){ return String(s??'').replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c])); }

async function api(action, body=null){
  const opts = { method: body!==null ? 'POST' : 'GET', headers: { 'X-CSRF-Token': CSRF } };
  if(body!==null){ opts.headers['Content-Type']='application/json'; opts.body=JSON.stringify(body); }
  const r = await fetch('api.php?action='+encodeURIComponent(action), opts);
  const d = await r.json().catch(()=>({ok:false,error:'خطای پاسخ سرور'}));
  if(r.status===401 && action!=='login'){ showLogin(); }
  return d;
}

function showLogin(){
  document.getElementById('appView').classList.add('hidden');
  document.getElementById('loginView').classList.remove('hidden');
}

document.getElementById('loginForm').addEventListener('submit', async e=>{
  e.preventDefault();
  const errEl=document.getElementById('loginErr');
  errEl.classList.add('hidden');
  const d = await api('login', { username: loginUser.value.trim(), password: loginPass.value });
  if(!d.ok){ errEl.textContent=d.error||'ورود ناموفق'; errEl.classList.remove('hidden'); return; }
  CSRF = d.csrf;
  loginPass.value='';
  await initApp();
});

async function doLogout(){
  await api('logout', {});
  showLogin();
}

async function initApp(){
  const d = await api('me');
  if(!d.ok){ showLogin(); return; }
  CSRF = d.csrf;
  ME = d.admin;
  document.getElementById('loginView').classList.add('hidden');
  document.getElementById('appView').classList.remove('hidden');
  document.getElementById('sideBotName').textContent = d.bot_name;
  document.getElementById('topBotName').textContent = d.bot_name;
  document.getElementById('sideAdminUser').textContent = ME.username + ' (' + ME.rule + ')';
  document.getElementById('myLink').value = ME.link;
  document.getElementById('c_user').value = ME.username;
  document.querySelectorAll('.super-only').forEach(el=>el.classList.toggle('hidden', ME.rule!=='administrator'));
  openTab('dashboard');
}

function openTab(name){
  document.querySelectorAll('.tab-sec').forEach(s=>s.classList.add('hidden'));
  document.getElementById('tab-'+name).classList.remove('hidden');
  document.querySelectorAll('.nav-btn[data-tab]').forEach(b=>b.classList.toggle('active', b.dataset.tab===name));
  document.getElementById('sidebar').classList.remove('open');
  if(name==='dashboard') loadDashboard();
  if(name==='panels') loadPanels();
  if(name==='catalog') loadCatalog();
  if(name==='users') loadUsers();
  if(name==='finance') loadFinance();
  if(name==='settings') loadSettings();
}

async function loadDashboard(){
  const d = await api('dashboard');
  if(!d.ok) return toast(d.error||'خطا',true);
  const s=d.stats;
  kpiGrid.innerHTML = `
    <div class="kpi"><div class="lbl">👥 کل کاربران</div><div class="val">${fmt(s.users)}</div></div>
    <div class="kpi"><div class="lbl">🟢 سرویس‌های فعال</div><div class="val">${fmt(s.active)}</div></div>
    <div class="kpi"><div class="lbl">📸 فیش در انتظار</div><div class="val" style="color:var(--amber)">${fmt(s.pending)}</div></div>
    <div class="kpi"><div class="lbl">🖥 پنل‌های VPN</div><div class="val">${fmt(s.panels)}</div></div>
    <div class="kpi"><div class="lbl">💰 فروش امروز</div><div class="val" style="color:var(--mint)">${fmt(s.today)}</div></div>
    <div class="kpi"><div class="lbl">📅 فروش این ماه</div><div class="val" style="color:var(--cyan)">${fmt(s.month)}</div></div>`;
  const max = Math.max(1, ...d.chart.map(c=>c.total));
  salesChart.innerHTML = d.chart.map(c=>`<div class="bar-col"><div class="bar" style="height:${Math.max(4,Math.round(c.total/max*96))}px" title="${fmt(c.total)} تومان"></div><small>${esc(c.day)}</small></div>`).join('');
  recentPayTbl.innerHTML = '<tr><th>کد</th><th>کاربر</th><th>مبلغ</th><th>وضعیت</th><th>روش</th><th>زمان</th></tr>' +
    d.recent.map(r=>`<tr><td class="ltr">${esc(r.id_order)}</td><td class="ltr">${esc(r.id_user)}</td><td class="ltr">${fmt(r.price)}</td><td><span class="pill ${r.payment_Status==='paid'?'pill-ok':r.payment_Status==='waiting'?'pill-warn':'pill-err'}">${esc(r.payment_Status)}</span></td><td>${esc(r.Payment_Method)}</td><td class="ltr">${esc(r.time)}</td></tr>`).join('');
}

async function loadPanels(){
  const d = await api('panels_list');
  if(!d.ok) return toast(d.error||'خطا',true);
  PANELS_CACHE = d.panels;
  p_type.innerHTML = d.types.map(t=>`<option value="${esc(t.id)}">${esc(t.label)}</option>`).join('');
  panelsTbl.innerHTML = '<tr><th>نام</th><th>نوع</th><th>آدرس</th><th>وضعیت</th><th>عملیات</th></tr>' +
    d.panels.map(p=>`<tr><td>${esc(p.name_panel)}</td><td><code>${esc(p.type)}</code></td><td class="ltr">${esc(p.url_panel)}</td><td><span class="pill ${p.status==='active'?'pill-ok':'pill-err'}">${p.status==='active'?'فعال':'غیرفعال'}</span></td><td>
      <button class="btn btn-blue btn-sm" onclick="testPanel(${p.id})">🧪 تست</button>
      <button class="btn btn-ghost btn-sm" onclick="editPanel(${p.id})">✏️</button>
      <button class="btn btn-ghost btn-sm" onclick="togglePanel(${p.id})">⏯</button>
      <button class="btn btn-red btn-sm" onclick="delPanel(${p.id})">🗑</button>
    </td></tr>`).join('');
}
function resetPanelForm(){ panelForm.reset(); p_id.value=0; panelFormTitle.textContent='افزودن پنل جدید'; }
function editPanel(id){
  const p = PANELS_CACHE.find(x=>+x.id===+id); if(!p) return;
  p_id.value=p.id; p_name.value=p.name_panel||''; p_type.value=p.type||'marzban'; p_url.value=p.url_panel||'';
  p_user.value=p.username_panel||''; p_pass.value=''; p_inbound.value=p.inboundid||'1'; p_subx.value=p.linksubx||'';
  p_tvol.value=p.val_usertest||'100'; p_ttime.value=p.time_usertest||'1'; p_status.value=p.status||'active';
  panelFormTitle.textContent='ویرایش پنل: '+p.name_panel;
  window.scrollTo({top:0,behavior:'smooth'});
}
panelForm.addEventListener('submit', async e=>{
  e.preventDefault();
  const d = await api('panel_save', { id:+p_id.value, name_panel:p_name.value, type:p_type.value, url_panel:p_url.value, username_panel:p_user.value, password_panel:p_pass.value, inboundid:p_inbound.value, linksubx:p_subx.value, val_usertest:p_tvol.value, time_usertest:p_ttime.value, status:p_status.value });
  if(!d.ok) return toast(d.error,true);
  toast('پنل ذخیره و اعمال شد'); resetPanelForm(); loadPanels();
});
async function togglePanel(id){ const d=await api('panel_toggle',{id}); if(d.ok){toast('وضعیت تغییر کرد'); loadPanels();} }
async function delPanel(id){ if(!confirm('حذف این پنل؟')) return; const d=await api('panel_delete',{id}); if(d.ok){toast('پنل حذف شد'); loadPanels();} }
async function testPanel(id){ toast('در حال تست اتصال...'); const d=await api('panel_test',{id}); toast((d.reachable?'✅ ':'⚠️ ')+(d.message||'خطا'),!d.reachable); }

async function loadCatalog(){
  const d = await api('catalog_list');
  if(!d.ok) return toast(d.error||'خطا',true);
  PRODS_CACHE = d.products;
  catList.innerHTML = d.categories.map(c=>`<span class="pill pill-ok" style="font-size:12.5px;padding:6px 10px">${esc(c.remark)} <button onclick="delCat(${c.id})" style="background:none;border:none;color:#fca5a5;cursor:pointer">✕</button></span>`).join('') || '<small style="color:var(--muted)">دسته‌بندی ثبت نشده</small>';
  pr_loc.innerHTML = d.panels.map(p=>`<option value="${esc(p.name_panel)}">${esc(p.name_panel)}</option>`).join('');
  pr_cat.innerHTML = '<option value="">بدون دسته</option>' + d.categories.map(c=>`<option value="${esc(c.remark)}">${esc(c.remark)}</option>`).join('');
  prodsTbl.innerHTML = '<tr><th>نام</th><th>قیمت</th><th>حجم/مدت</th><th>پنل</th><th>وضعیت</th><th>عملیات</th></tr>' +
    d.products.map(p=>`<tr><td>${esc(p.name_product)}</td><td class="ltr">${fmt(p.price_product)}</td><td>${esc(p.Volume_constraint)} GB / ${esc(p.Service_time)} روز</td><td>${esc(p.Location)}</td><td><span class="pill ${p.status_product==='active'?'pill-ok':'pill-err'}">${p.status_product==='active'?'فعال':'غیرفعال'}</span></td><td>
      <button class="btn btn-ghost btn-sm" onclick="editProd(${p.id})">✏️</button>
      <button class="btn btn-red btn-sm" onclick="delProd(${p.id})">🗑</button>
    </td></tr>`).join('');
}
async function addCategory(){ const d=await api('category_save',{remark:catRemark.value}); if(d.ok){catRemark.value=''; toast('اضافه شد'); loadCatalog();} else toast(d.error,true); }
async function delCat(id){ if(!confirm('حذف دسته؟')) return; const d=await api('category_delete',{id}); if(d.ok){toast('حذف شد'); loadCatalog();} }
function resetProdForm(){ prodForm.reset(); pr_id.value=0; prodFormTitle.textContent='افزودن محصول جدید'; }
function editProd(id){
  const p=PRODS_CACHE.find(x=>+x.id===+id); if(!p) return;
  pr_id.value=p.id; pr_name.value=p.name_product||''; pr_price.value=p.price_product||'0'; pr_vol.value=p.Volume_constraint||'0';
  pr_time.value=p.Service_time||'30'; pr_loc.value=p.Location||''; pr_cat.value=p.category||''; pr_ip.value=p.limit_ip||0; pr_status.value=p.status_product||'active';
  prodFormTitle.textContent='ویرایش محصول: '+p.name_product;
}
prodForm.addEventListener('submit', async e=>{
  e.preventDefault();
  const d=await api('product_save',{id:+pr_id.value,name_product:pr_name.value,price_product:pr_price.value,Volume_constraint:pr_vol.value,Service_time:pr_time.value,Location:pr_loc.value,category:pr_cat.value,limit_ip:+pr_ip.value,status_product:pr_status.value});
  if(!d.ok) return toast(d.error,true);
  toast('محصول ذخیره شد'); resetProdForm(); loadCatalog();
});
async function delProd(id){ if(!confirm('حذف محصول؟')) return; const d=await api('product_delete',{id}); if(d.ok){toast('حذف شد'); loadCatalog();} }

async function loadUsers(){
  const q=userSearch.value.trim();
  const [uRes,iRes] = await Promise.all([api('users_list&q='+encodeURIComponent(q)), api('invoices_list&q='+encodeURIComponent(q))]);
  if(uRes.ok){
    usersTbl.innerHTML = '<tr><th>آیدی</th><th>یوزرنیم</th><th>موجودی</th><th>وضعیت</th><th>عملیات</th></tr>' +
      uRes.users.map(u=>`<tr><td class="ltr">${esc(u.id)}</td><td class="ltr">${esc(u.username||'-')}</td><td class="ltr">${fmt(u.Balance)}</td><td><span class="pill ${u.User_Status==='block'?'pill-err':'pill-ok'}">${u.User_Status==='block'?'بن':'فعال'}</span></td><td>
        <button class="btn btn-mint btn-sm" onclick="adjWallet('${esc(u.id)}')">💰 موجودی</button>
        <button class="btn btn-red btn-sm" onclick="banUser('${esc(u.id)}')">${u.User_Status==='block'?'آنبن':'بن'}</button>
      </td></tr>`).join('');
  }
  if(iRes.ok){
    invTbl.innerHTML = '<tr><th>سرویس</th><th>کاربر</th><th>پنل</th><th>محصول</th><th>وضعیت</th></tr>' +
      iRes.invoices.map(i=>`<tr><td class="ltr">${esc(i.username)}</td><td class="ltr">${esc(i.id_user)}</td><td>${esc(i.Service_location)}</td><td>${esc(i.name_product)}</td><td><span class="pill ${i.Status==='active'?'pill-ok':'pill-warn'}">${esc(i.Status)}</span></td></tr>`).join('');
  }
}
async function adjWallet(uid){
  const v = prompt('مبلغ تغییر موجودی به تومان (مثبت برای افزایش، منفی برای کسر):');
  if(!v) return;
  const d = await api('user_wallet',{user_id:uid,amount:parseInt(v,10)});
  if(d.ok){ toast('موجودی بروزرسانی شد'); loadUsers(); } else toast(d.error,true);
}
async function banUser(uid){ const d=await api('user_ban',{user_id:uid}); if(d.ok){ toast('وضعیت کاربر تغییر کرد'); loadUsers(); } }

async function loadFinance(){
  const d = await api('finance_data');
  if(!d.ok) return toast(d.error||'خطا',true);
  if(document.getElementById('smsStatusTxt')){
    smsStatusTxt.innerHTML = d.sms_enabled ? '<span class="pill pill-ok">🟢 روشن (مینی‌اپ تایید خودکار فعال)</span>' : '<span class="pill pill-err">🔴 خاموش (فقط فیش دستی)</span>';
    smsUrlBox.value = d.sms_url || '';
    smsLastLog.textContent = d.sms_log ? ('آخرین لاگ: ' + d.sms_log) : '';
  }
  pendingTbl.innerHTML = '<tr><th>کد فاکتور</th><th>کاربر</th><th>مبلغ</th><th>زمان</th><th>عملیات</th></tr>' +
    (d.pending.length ? d.pending.map(p=>`<tr><td class="ltr">${esc(p.id_order)}</td><td class="ltr">${esc(p.id_user)}</td><td class="ltr">${fmt(p.price)}</td><td class="ltr">${esc(p.time)}</td><td>
      <button class="btn btn-mint btn-sm" onclick="approveRcpt('${esc(p.id_order)}')">✅ تایید</button>
      <button class="btn btn-red btn-sm" onclick="rejectRcpt('${esc(p.id_order)}')">❌ رد</button>
    </td></tr>`).join('') : '<tr><td colspan="5" style="text-align:center;color:var(--muted)">فیش در انتظاری وجود ندارد</td></tr>');
  if(document.getElementById('cardsTbl')){
    cardsTbl.innerHTML = '<tr><th>شماره کارت</th><th>به نام</th><th>حذف</th></tr>' +
      d.cards.map(c=>`<tr><td class="ltr">${esc(c.cardnumber)}</td><td>${esc(c.namecard)}</td><td><button class="btn btn-red btn-sm" onclick="delCard('${esc(c.cardnumber)}')">🗑</button></td></tr>`).join('');
  }
}
async function toggleSms(){ const d=await api('sms_toggle',{}); if(d.ok){ toast('وضعیت تایید پیامک تغییر کرد'); loadFinance(); } }
async function addCard(){ const d=await api('card_add',{cardnumber:cardNum.value,namecard:cardName.value}); if(d.ok){cardNum.value='';cardName.value='';toast('کارت ثبت شد');loadFinance();} else toast(d.error,true); }
async function delCard(n){ if(!confirm('حذف کارت؟')) return; const d=await api('card_delete',{cardnumber:n}); if(d.ok){toast('حذف شد');loadFinance();} }
async function approveRcpt(o){ if(!confirm('تایید و تحویل فاکتور '+o+'؟')) return; const d=await api('receipt_approve',{id_order:o}); if(d.ok){toast('تایید و ارسال شد');loadFinance();} else toast(d.error,true); }
async function rejectRcpt(o){ if(!confirm('رد فاکتور '+o+'؟')) return; const d=await api('receipt_reject',{id_order:o}); if(d.ok){toast('رد شد');loadFinance();} }

async function loadSettings(){
  const d = await api('settings_get');
  if(!d.ok) return toast(d.error||'خطا',true);
  const s=d.settings;
  Object.keys(s).forEach(k=>{ const el=document.getElementById('s_'+k); if(el) el.value=s[k]; });
  chTbl.innerHTML = '<tr><th>کانال</th><th>عنوان</th><th>حذف</th></tr>' + d.channels.map(c=>`<tr><td class="ltr">${esc(c.link)}</td><td>${esc(c.remark)}</td><td><button class="btn btn-red btn-sm" onclick="delCh(${c.id})">🗑</button></td></tr>`).join('');
  dcTbl.innerHTML = '<tr><th>کد</th><th>درصد</th><th>مصرف</th><th>حذف</th></tr>' + d.discounts.map(x=>`<tr><td class="ltr">${esc(x.codeDiscount)}</td><td>${esc(x.price)}%</td><td>${esc(x.usedDiscount)} / ${esc(x.limitDiscount)}</td><td><button class="btn btn-red btn-sm" onclick="delDc(${x.id})">🗑</button></td></tr>`).join('');
}
settingsForm.addEventListener('submit', async e=>{
  e.preventDefault();
  const d = await api('settings_save',{ Bot_Status:s_Bot_Status.value, inlinebtnmain:s_inlinebtnmain.value, roll_Status:s_roll_Status.value, Channel_Report:s_Channel_Report.value, id_support:s_id_support.value, miniapp_title:s_miniapp_title.value, miniapp_subtitle:s_miniapp_subtitle.value, miniapp_color:s_miniapp_color.value });
  if(d.ok) toast('تنظیمات ذخیره شد'); else toast(d.error,true);
});
async function addChannel(){ const d=await api('channel_add',{link:chLink.value,remark:chRemark.value,linkjoin:chJoin.value}); if(d.ok){chLink.value='';chRemark.value='';chJoin.value='';toast('اضافه شد');loadSettings();} else toast(d.error,true); }
async function delCh(id){ const d=await api('channel_delete',{id}); if(d.ok){toast('حذف شد');loadSettings();} }
async function addDiscount(){ const d=await api('discount_add',{code:dcCode.value,percent:+dcPct.value,limit:+dcLim.value}); if(d.ok){dcCode.value='';dcPct.value='';toast('ساخته شد');loadSettings();} else toast(d.error,true); }
async function delDc(id){ const d=await api('discount_delete',{id}); if(d.ok){toast('حذف شد');loadSettings();} }

async function sendDm(){ const d=await api('send_dm',{user_id:dmUid.value,message:dmMsg.value}); if(d.ok){dmMsg.value='';toast('پیام ارسال شد');} else toast(d.error,true); }
async function sendBc(){ if(!confirm('ارسال به همه کاربران؟')) return; toast('در حال ارسال...'); const d=await api('send_broadcast',{message:bcMsg.value}); if(d.ok){bcMsg.value='';toast(`ارسال موفق به ${d.sent} از ${d.total}`);} else toast(d.error,true); }

credForm.addEventListener('submit', async e=>{
  e.preventDefault();
  const d = await api('change_credentials',{ current_password:c_cur.value, new_username:c_user.value.trim(), new_password:c_new.value });
  if(!d.ok) return toast(d.error,true);
  c_cur.value=''; c_new.value='';
  myLink.value = d.link;
  sideAdminUser.textContent = d.username + ' (' + ME.rule + ')';
  toast('اطلاعات ورود بروزرسانی شد');
});

<?php if ($loggedInAdmin): ?>initApp();<?php endif; ?>
</script>
</body>
</html>
