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
<html lang="fa" dir="rtl" data-theme="dark">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1,maximum-scale=1">
<title>پنل وب مدیریت — <?= $botName ?></title>
<script>
  try {
    const saved = localStorage.getItem('kb_wp_theme');
    if (saved === 'light' || saved === 'dark') document.documentElement.setAttribute('data-theme', saved);
  } catch (e) {}
</script>
<style>
  @font-face { font-family:'Vazir'; src:url('<?= $fontBase ?>/Vazir-Light.woff2') format('woff2'),url('<?= $fontBase ?>/Vazir-Light.woff') format('woff'); font-weight:300; font-display:swap; }
  @font-face { font-family:'Vazir'; src:url('<?= $fontBase ?>/Vazir-Medium.woff2') format('woff2'),url('<?= $fontBase ?>/Vazir-Medium.woff') format('woff'); font-weight:500; font-display:swap; }
  @font-face { font-family:'Vazir'; src:url('<?= $fontBase ?>/Vazir-Bold.woff2') format('woff2'),url('<?= $fontBase ?>/Vazir-Bold.woff') format('woff'); font-weight:700; font-display:swap; }

  :root, [data-theme="dark"] {
    --bg: #050811;
    --bg-mesh: radial-gradient(circle at 82% 2%, rgba(16,185,129,.14), transparent 36%),
               radial-gradient(circle at 12% 8%, rgba(56,189,248,.12), transparent 34%),
               radial-gradient(circle at 50% 95%, rgba(99,102,241,.09), transparent 40%);
    --panel: rgba(11,17,32,.88);
    --card: rgba(15,23,42,.74);
    --card-solid: #0f172a;
    --surface: rgba(30,41,59,.45);
    --input-bg: rgba(5,8,17,.75);
    --border: rgba(148,163,184,.14);
    --border-strong: rgba(148,163,184,.25);
    --text: #f1f5f9;
    --text-2: #cbd5e1;
    --muted: #8b9bb4;
    --mint: #10b981;
    --mint-soft: rgba(16,185,129,.14);
    --cyan: #38bdf8;
    --cyan-soft: rgba(56,189,248,.14);
    --indigo: #818cf8;
    --indigo-soft: rgba(129,140,248,.14);
    --amber: #f59e0b;
    --amber-soft: rgba(245,158,11,.15);
    --danger: #f43f5e;
    --danger-soft: rgba(244,63,94,.14);
    --shadow: 0 18px 45px rgba(0,0,0,.42);
    --hover: rgba(255,255,255,.04);
  }
  [data-theme="light"] {
    --bg: #f1f5f9;
    --bg-mesh: radial-gradient(circle at 82% 2%, rgba(16,185,129,.12), transparent 38%),
               radial-gradient(circle at 12% 8%, rgba(14,165,233,.12), transparent 36%);
    --panel: rgba(255,255,255,.92);
    --card: rgba(255,255,255,.88);
    --card-solid: #ffffff;
    --surface: #f8fafc;
    --input-bg: #f8fafc;
    --border: rgba(15,23,42,.10);
    --border-strong: rgba(15,23,42,.18);
    --text: #0f172a;
    --text-2: #334155;
    --muted: #64748b;
    --shadow: 0 12px 32px rgba(15,23,42,.08);
    --hover: rgba(15,23,42,.04);
  }

  * { box-sizing: border-box; margin: 0; padding: 0; }
  html, body { height: 100%; }
  body {
    font-family: 'Vazir', Tahoma, sans-serif;
    background: var(--bg-mesh), var(--bg);
    background-attachment: fixed;
    color: var(--text);
    font-size: 13.5px;
    line-height: 1.6;
    -webkit-font-smoothing: antialiased;
  }
  input, select, textarea, button { font-family: 'Vazir', Tahoma, sans-serif; }
  .ltr { direction: ltr; text-align: left; font-variant-numeric: tabular-nums; }
  .mono { font-family: ui-monospace, SFMono-Regular, Menlo, monospace; font-size: 12px; }
  .hidden { display: none !important; }
  svg.ico { width: 18px; height: 18px; flex-shrink: 0; stroke: currentColor; fill: none; stroke-width: 1.9; stroke-linecap: round; stroke-linejoin: round; }
  svg.ico-sm { width: 15px; height: 15px; }
  svg.ico-lg { width: 22px; height: 22px; }

  /* Login */
  .login-wrap { min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 20px; }
  .login-card {
    position: relative; overflow: hidden;
    width: 100%; max-width: 410px;
    background: var(--card);
    border: 1px solid var(--border-strong);
    border-radius: 26px;
    padding: 34px 28px 28px;
    box-shadow: var(--shadow);
    backdrop-filter: blur(22px);
  }
  .login-card::before {
    content: ''; position: absolute; top: 0; left: 0; right: 0; height: 3px;
    background: linear-gradient(90deg, var(--mint), var(--cyan), var(--indigo));
  }
  .login-icon {
    width: 56px; height: 56px; margin: 0 auto 14px;
    border-radius: 18px;
    background: linear-gradient(135deg, #10b981, #0ea5e9);
    display: flex; align-items: center; justify-content: center;
    color: #fff; box-shadow: 0 10px 26px rgba(16,185,129,.35);
  }
  .login-card h1 { text-align: center; font-size: 20px; font-weight: 700; margin-bottom: 4px; }
  .login-card .sub { text-align: center; font-size: 12.5px; color: var(--muted); margin-bottom: 24px; }
  .pw-wrap { position: relative; }
  .pw-wrap input { padding-left: 40px; }
  .pw-toggle {
    position: absolute; left: 8px; top: 50%; transform: translateY(-50%);
    background: none; border: none; color: var(--muted); cursor: pointer; padding: 4px; display: flex;
  }

  /* Layout */
  .layout { display: flex; min-height: 100vh; }
  .sidebar {
    width: 262px; flex-shrink: 0;
    background: var(--panel);
    border-left: 1px solid var(--border);
    padding: 18px 13px;
    display: flex; flex-direction: column; gap: 4px;
    position: sticky; top: 0; height: 100vh; overflow-y: auto;
    backdrop-filter: blur(22px);
    z-index: 60;
  }
  .brand {
    display: flex; align-items: center; gap: 11px;
    padding: 4px 8px 16px; margin-bottom: 10px;
    border-bottom: 1px solid var(--border);
  }
  .brand-badge {
    width: 40px; height: 40px; border-radius: 13px;
    background: linear-gradient(135deg, #10b981, #0ea5e9);
    display: flex; align-items: center; justify-content: center; color: #fff;
    box-shadow: 0 8px 20px rgba(16,185,129,.3);
  }
  .brand h2 { font-size: 14.5px; font-weight: 700; line-height: 1.3; }
  .brand small { display: block; font-size: 11px; color: var(--muted); margin-top: 1px; }
  .nav-group { font-size: 10.5px; font-weight: 700; color: var(--muted); padding: 10px 12px 4px; letter-spacing: .2px; }
  .nav-btn {
    width: 100%; display: flex; align-items: center; gap: 10px;
    border: 1px solid transparent; background: transparent; color: var(--text-2);
    padding: 10px 12px; border-radius: 12px; cursor: pointer;
    font-size: 13px; font-weight: 500; text-align: right; transition: all .16s ease;
  }
  .nav-btn:hover { background: var(--hover); color: var(--text); }
  .nav-btn.active {
    background: linear-gradient(90deg, rgba(16,185,129,.18), rgba(56,189,248,.10));
    color: var(--mint); border-color: rgba(16,185,129,.32); font-weight: 700;
  }
  .nav-badge {
    margin-right: auto; background: var(--amber); color: #111827;
    font-size: 10.5px; font-weight: 700; padding: 1px 7px; border-radius: 999px;
  }
  .nav-spacer { flex: 1; }
  .sidebar-backdrop {
    display: none; position: fixed; inset: 0; background: rgba(0,0,0,.55);
    backdrop-filter: blur(2px); z-index: 50;
  }
  .sidebar-backdrop.open { display: block; }

  .content { flex: 1; min-width: 0; display: flex; flex-direction: column; }
  .topbar {
    position: sticky; top: 0; z-index: 40;
    background: var(--panel); border-bottom: 1px solid var(--border);
    backdrop-filter: blur(20px);
    padding: 12px 22px;
    display: flex; align-items: center; justify-content: space-between; gap: 12px;
  }
  .topbar-right { display: flex; align-items: center; gap: 10px; min-width: 0; }
  .topbar-title { font-size: 16px; font-weight: 700; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
  .live-pill {
    display: inline-flex; align-items: center; gap: 6px;
    font-size: 11.5px; color: var(--mint); background: var(--mint-soft);
    border: 1px solid rgba(16,185,129,.25); padding: 4px 10px; border-radius: 999px; font-weight: 700;
  }
  .live-dot { width: 7px; height: 7px; border-radius: 50%; background: var(--mint); box-shadow: 0 0 0 4px rgba(16,185,129,.2); }
  .topbar-left { display: flex; align-items: center; gap: 8px; }
  .icon-btn {
    width: 36px; height: 36px; border-radius: 11px;
    border: 1px solid var(--border); background: var(--surface); color: var(--text-2);
    display: inline-flex; align-items: center; justify-content: center; cursor: pointer; transition: .15s;
  }
  .icon-btn:hover { border-color: var(--border-strong); color: var(--text); }
  .menu-toggle { display: none; }

  .main { padding: 22px; max-width: 1320px; width: 100%; margin: 0 auto; }

  @media (max-width: 920px) {
    .menu-toggle { display: inline-flex; }
    .sidebar { position: fixed; right: -275px; top: 0; transition: right .24s cubic-bezier(.2,.8,.2,1); box-shadow: -14px 0 44px rgba(0,0,0,.5); }
    .sidebar.open { right: 0; }
    .topbar { padding: 11px 14px; }
    .main { padding: 14px; }
    .live-pill { display: none; }
  }

  /* Cards & KPIs */
  .grid-kpi { display: grid; grid-template-columns: repeat(auto-fit, minmax(185px, 1fr)); gap: 13px; margin-bottom: 18px; }
  .kpi {
    background: var(--card); border: 1px solid var(--border); border-radius: 20px;
    padding: 18px; backdrop-filter: blur(18px); transition: transform .18s, border-color .18s;
    display: flex; flex-direction: column; gap: 10px;
  }
  .kpi:hover { transform: translateY(-2px); border-color: var(--border-strong); }
  .kpi-top { display: flex; align-items: center; justify-content: space-between; }
  .kpi-ico { width: 38px; height: 38px; border-radius: 12px; display: flex; align-items: center; justify-content: center; }
  .kpi-lbl { font-size: 12px; color: var(--muted); font-weight: 500; }
  .kpi-val { font-size: 22px; font-weight: 700; font-variant-numeric: tabular-nums; line-height: 1.2; }
  .kpi-sub { font-size: 11px; color: var(--muted); }

  .card {
    background: var(--card); border: 1px solid var(--border); border-radius: 20px;
    padding: 18px; margin-bottom: 15px; backdrop-filter: blur(18px); box-shadow: var(--shadow);
  }
  .card-head {
    display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 10px;
    margin-bottom: 14px; padding-bottom: 11px; border-bottom: 1px solid var(--border);
  }
  .card-head h3 { font-size: 14.5px; font-weight: 700; display: flex; align-items: center; gap: 8px; }
  .card-head .hint { font-size: 12px; color: var(--muted); }

  /* Forms & Buttons */
  .form-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 12px; }
  .field { margin-bottom: 12px; }
  .field label { display: block; font-size: 12px; color: var(--muted); margin-bottom: 5px; font-weight: 500; }
  .field input, .field select, .field textarea, .inp {
    width: 100%; background: var(--input-bg); border: 1px solid var(--border); color: var(--text);
    padding: 10px 12px; border-radius: 12px; font-size: 13px; outline: none; transition: border-color .15s, box-shadow .15s;
  }
  .field input:focus, .field select:focus, .field textarea:focus, .inp:focus {
    border-color: var(--mint); box-shadow: 0 0 0 3px rgba(16,185,129,.15);
  }
  .inline-row { display: flex; gap: 8px; flex-wrap: wrap; align-items: center; }

  .btn {
    border: 1px solid transparent; border-radius: 11px; padding: 9px 15px;
    font-size: 12.5px; font-weight: 700; cursor: pointer;
    display: inline-flex; align-items: center; justify-content: center; gap: 6px;
    transition: all .14s ease; white-space: nowrap;
  }
  .btn:active { transform: scale(.97); }
  .btn:disabled { opacity: .6; cursor: not-allowed; }
  .btn-mint { background: linear-gradient(135deg, #10b981, #059669); color: #fff; box-shadow: 0 6px 18px rgba(16,185,129,.26); }
  .btn-blue { background: linear-gradient(135deg, #0ea5e9, #2563eb); color: #fff; box-shadow: 0 6px 18px rgba(37,99,235,.24); }
  .btn-amber { background: var(--amber-soft); border-color: rgba(245,158,11,.35); color: var(--amber); }
  .btn-red { background: var(--danger-soft); border-color: rgba(244,63,94,.32); color: #fda4af; }
  [data-theme="light"] .btn-red { color: #be123c; }
  .btn-ghost { background: var(--surface); border-color: var(--border); color: var(--text-2); }
  .btn-ghost:hover { border-color: var(--border-strong); color: var(--text); }
  .btn-sm { padding: 6px 10px; font-size: 11.5px; border-radius: 9px; }
  .btn-pill { border-radius: 999px; }

  /* Tables */
  .table-wrap { overflow-x: auto; border-radius: 12px; }
  table { width: 100%; border-collapse: collapse; font-size: 12.5px; }
  th, td { padding: 11px 10px; border-bottom: 1px solid var(--border); text-align: right; white-space: nowrap; }
  th { color: var(--muted); font-weight: 700; font-size: 11.5px; background: var(--surface); }
  tr:last-child td { border-bottom: none; }
  tbody tr:hover { background: var(--hover); }
  .empty-cell { text-align: center !important; color: var(--muted); padding: 28px 12px !important; }
  .pill { display: inline-flex; align-items: center; gap: 5px; padding: 3px 10px; border-radius: 999px; font-size: 11px; font-weight: 700; }
  .pill-ok { background: var(--mint-soft); color: #34d399; }
  .pill-err { background: var(--danger-soft); color: #fb7185; }
  .pill-warn { background: var(--amber-soft); color: #fbbf24; }
  .pill-info { background: var(--cyan-soft); color: #38bdf8; }
  [data-theme="light"] .pill-ok { color: #047857; }
  [data-theme="light"] .pill-err { color: #be123c; }
  [data-theme="light"] .pill-warn { color: #b45309; }
  [data-theme="light"] .pill-info { color: #0369a1; }

  /* Chart */
  .chart-bars { display: flex; align-items: flex-end; gap: 10px; height: 155px; padding: 18px 6px 4px; }
  .bar-col { flex: 1; display: flex; flex-direction: column; align-items: center; gap: 6px; height: 100%; justify-content: flex-end; }
  .bar-val { font-size: 10px; color: var(--muted); direction: ltr; font-variant-numeric: tabular-nums; }
  .bar {
    width: 100%; max-width: 44px; min-height: 6px;
    border-radius: 10px 10px 4px 4px;
    background: linear-gradient(180deg, #10b981 0%, #0ea5e9 100%);
    transition: height .35s ease, filter .15s;
  }
  .bar:hover { filter: brightness(1.18); }
  .bar-col small { font-size: 11px; color: var(--muted); direction: ltr; }

  /* SMS Hero */
  .sms-hero {
    display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 12px;
    padding: 14px 16px; border-radius: 15px; background: var(--surface); border: 1px solid var(--border);
    margin-bottom: 14px;
  }
  .sms-log-box {
    margin-top: 12px; padding: 10px 13px; border-radius: 12px;
    background: var(--surface); border: 1px solid var(--border); font-size: 12px; color: var(--text-2);
    display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 8px;
  }
  .exp-pills { display: flex; flex-wrap: wrap; gap: 6px; margin-top: 6px; }

  /* Modal & Toast */
  .modal-bg {
    position: fixed; inset: 0; background: rgba(0,0,0,.6); backdrop-filter: blur(5px);
    display: flex; align-items: center; justify-content: center; padding: 16px; z-index: 200;
  }
  .modal {
    width: 100%; max-width: 410px; background: var(--card-solid);
    border: 1px solid var(--border-strong); border-radius: 22px; padding: 22px;
    box-shadow: 0 24px 60px rgba(0,0,0,.55);
  }
  .modal h3 { font-size: 16px; margin-bottom: 8px; }
  .modal p { font-size: 13px; color: var(--muted); margin-bottom: 16px; }
  .modal-actions { display: flex; gap: 8px; justify-content: flex-end; margin-top: 14px; }

  .toast {
    position: fixed; bottom: 22px; left: 50%; transform: translate(-50%, 18px);
    background: #065f46; border: 1px solid #34d399; color: #ecfdf5;
    padding: 10px 20px; border-radius: 999px; font-size: 12.5px; font-weight: 700;
    opacity: 0; pointer-events: none; transition: all .22s ease; z-index: 999;
    box-shadow: 0 12px 30px rgba(0,0,0,.35); max-width: 92vw; text-align: center;
  }
  .toast.err { background: #881337; border-color: #fb7185; }
  .toast.show { opacity: 1; transform: translate(-50%, 0); }
  .err-msg { background: var(--danger-soft); border: 1px solid rgba(244,63,94,.35); color: #fecdd3; padding: 10px 13px; border-radius: 12px; font-size: 12.5px; margin-bottom: 14px; }
  [data-theme="light"] .err-msg { color: #9f1239; }

  /* Skeleton */
  .skel { height: 76px; border-radius: 18px; background: linear-gradient(90deg, var(--surface) 25%, var(--hover) 50%, var(--surface) 75%); background-size: 200% 100%; animation: sh 1.2s infinite; }
  @keyframes sh { 0% { background-position: 200% 0; } 100% { background-position: -200% 0; } }
</style>
</head>
<body>

<!-- LOGIN SCREEN -->
<div id="loginView" class="login-wrap <?= $loggedInAdmin ? 'hidden' : '' ?>">
  <div class="login-card">
    <div class="login-icon">
      <svg class="ico ico-lg" viewBox="0 0 24 24"><path d="M12 2L2 7l10 5 10-5-10-5z"/><path d="M2 17l10 5 10-5"/><path d="M2 12l10 5 10-5"/></svg>
    </div>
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
        <div class="pw-wrap">
          <input type="password" id="loginPass" class="ltr" placeholder="••••••••" required autocomplete="current-password">
          <button type="button" class="pw-toggle" onclick="togglePw('loginPass')" aria-label="نمایش رمز">
            <svg class="ico ico-sm" viewBox="0 0 24 24"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
          </button>
        </div>
      </div>
      <button type="submit" id="loginBtn" class="btn btn-mint" style="width:100%;padding:12px;margin-top:8px">ورود به پنل مدیریت</button>
    </form>
  </div>
</div>

<!-- APP SHELL -->
<div id="appView" class="<?= $loggedInAdmin ? '' : 'hidden' ?>">
  <div class="sidebar-backdrop" id="sideBackdrop" onclick="toggleSidebar(false)"></div>
  <div class="layout">
    <aside class="sidebar" id="sidebar">
      <div class="brand">
        <div class="brand-badge">
          <svg class="ico" viewBox="0 0 24 24"><polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"/></svg>
        </div>
        <div style="min-width:0">
          <h2 id="sideBotName"><?= $botName ?></h2>
          <small id="sideAdminUser" class="ltr" style="text-align:right">admin</small>
        </div>
      </div>

      <div class="nav-group">مدیریت اصلی</div>
      <button class="nav-btn active" data-tab="dashboard" onclick="openTab('dashboard')">
        <svg class="ico" viewBox="0 0 24 24"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/></svg>
        <span>داشبورد</span>
      </button>
      <button class="nav-btn super-only" data-tab="panels" onclick="openTab('panels')">
        <svg class="ico" viewBox="0 0 24 24"><rect x="2" y="3" width="20" height="8" rx="2"/><rect x="2" y="13" width="20" height="8" rx="2"/><line x1="6" y1="7" x2="6.01" y2="7"/><line x1="6" y1="17" x2="6.01" y2="17"/></svg>
        <span>پنل‌های VPN</span>
      </button>
      <button class="nav-btn super-only" data-tab="catalog" onclick="openTab('catalog')">
        <svg class="ico" viewBox="0 0 24 24"><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/><polyline points="3.27 6.96 12 12.01 20.73 6.96"/><line x1="12" y1="22.08" x2="12" y2="12"/></svg>
        <span>محصولات و دسته‌ها</span>
      </button>
      <button class="nav-btn" data-tab="users" onclick="openTab('users')">
        <svg class="ico" viewBox="0 0 24 24"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
        <span>کاربران و سرویس‌ها</span>
      </button>

      <div class="nav-group">مالی و ارتباطات</div>
      <button class="nav-btn" data-tab="finance" onclick="openTab('finance')">
        <svg class="ico" viewBox="0 0 24 24"><rect x="1" y="4" width="22" height="16" rx="2"/><line x1="1" y1="10" x2="23" y2="10"/></svg>
        <span>مالی و پیامک بانک</span>
        <span class="nav-badge hidden" id="navPendingBadge">0</span>
      </button>
      <button class="nav-btn super-only" data-tab="messaging" onclick="openTab('messaging')">
        <svg class="ico" viewBox="0 0 24 24"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
        <span>پیام‌رسانی</span>
      </button>

      <div class="nav-group">سیستم</div>
      <button class="nav-btn super-only" data-tab="settings" onclick="openTab('settings')">
        <svg class="ico" viewBox="0 0 24 24"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 1 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 1 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 1 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 1 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/></svg>
        <span>تنظیمات و تخفیف</span>
      </button>
      <button class="nav-btn" data-tab="account" onclick="openTab('account')">
        <svg class="ico" viewBox="0 0 24 24"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
        <span>حساب و لینک اختصاصی</span>
      </button>

      <div class="nav-spacer"></div>
      <button class="nav-btn" style="color:#fb7185" onclick="doLogout()">
        <svg class="ico" viewBox="0 0 24 24"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
        <span>خروج از پنل</span>
      </button>
    </aside>

    <div class="content">
      <header class="topbar">
        <div class="topbar-right">
          <button class="icon-btn menu-toggle" onclick="toggleSidebar(true)" aria-label="منو">
            <svg class="ico" viewBox="0 0 24 24"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
          </button>
          <span class="topbar-title" id="topPageTitle">داشبورد کلی</span>
          <span class="live-pill"><span class="live-dot"></span>متصل به دیتابیس زنده</span>
        </div>
        <div class="topbar-left">
          <button class="icon-btn" onclick="refreshCurrentTab()" title="بروزرسانی">
            <svg class="ico ico-sm" viewBox="0 0 24 24"><polyline points="23 4 23 10 17 10"/><path d="M20.49 15a9 9 0 1 1-2.12-9.36L23 10"/></svg>
          </button>
          <button class="icon-btn" onclick="toggleTheme()" id="themeBtn" title="تغییر تم">
            <svg class="ico ico-sm" viewBox="0 0 24 24"><circle cx="12" cy="12" r="5"/><line x1="12" y1="1" x2="12" y2="3"/><line x1="12" y1="21" x2="12" y2="23"/><line x1="4.22" y1="4.22" x2="5.64" y2="5.64"/><line x1="18.36" y1="18.36" x2="19.78" y2="19.78"/><line x1="1" y1="12" x2="3" y2="12"/><line x1="21" y1="12" x2="23" y2="12"/><line x1="4.22" y1="19.78" x2="5.64" y2="18.36"/><line x1="18.36" y1="5.64" x2="19.78" y2="4.22"/></svg>
          </button>
        </div>
      </header>

      <main class="main">
        <!-- TAB: DASHBOARD -->
        <section id="tab-dashboard" class="tab-sec">
          <div class="grid-kpi" id="kpiGrid">
            <div class="skel"></div><div class="skel"></div><div class="skel"></div><div class="skel"></div>
          </div>
          <div class="card">
            <div class="card-head">
              <h3>نمودار فروش ۷ روز اخیر (تومان)</h3>
              <span class="pill pill-info" id="weekTotalPill">جمع هفته: —</span>
            </div>
            <div class="chart-bars" id="salesChart"></div>
          </div>
          <div class="card">
            <div class="card-head"><h3>آخرین تراکنش‌ها</h3></div>
            <div class="table-wrap"><table id="recentPayTbl"></table></div>
          </div>
        </section>

        <!-- TAB: PANELS -->
        <section id="tab-panels" class="tab-sec hidden">
          <div class="card">
            <div class="card-head">
              <h3 id="panelFormTitle">افزودن پنل جدید VPN</h3>
              <button type="button" class="btn btn-ghost btn-sm" onclick="resetPanelForm()">فرم جدید</button>
            </div>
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
              <div class="inline-row">
                <button type="submit" class="btn btn-mint">ذخیره پنل</button>
                <button type="button" class="btn btn-ghost" onclick="resetPanelForm()">پاک کردن فرم</button>
              </div>
            </form>
          </div>
          <div class="card">
            <div class="card-head"><h3>لیست پنل‌های ثبت‌شده</h3></div>
            <div class="table-wrap"><table id="panelsTbl"></table></div>
          </div>
        </section>

        <!-- TAB: CATALOG -->
        <section id="tab-catalog" class="tab-sec hidden">
          <div class="card">
            <div class="card-head"><h3>دسته‌بندی‌ها</h3></div>
            <div class="inline-row" style="margin-bottom:12px">
              <input id="catRemark" class="inp" style="flex:1;min-width:180px" placeholder="نام دسته‌بندی جدید...">
              <button class="btn btn-blue" onclick="addCategory()">افزودن دسته</button>
            </div>
            <div id="catList" class="inline-row"></div>
          </div>
          <div class="card">
            <div class="card-head">
              <h3 id="prodFormTitle">افزودن محصول جدید</h3>
              <button type="button" class="btn btn-ghost btn-sm" onclick="resetProdForm()">فرم جدید</button>
            </div>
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
              <div class="inline-row">
                <button type="submit" class="btn btn-mint">ذخیره محصول</button>
                <button type="button" class="btn btn-ghost" onclick="resetProdForm()">پاک کردن فرم</button>
              </div>
            </form>
          </div>
          <div class="card">
            <div class="card-head"><h3>لیست محصولات</h3></div>
            <div class="table-wrap"><table id="prodsTbl"></table></div>
          </div>
        </section>

        <!-- TAB: USERS -->
        <section id="tab-users" class="tab-sec hidden">
          <div class="card">
            <div class="card-head"><h3>مدیریت کاربران</h3></div>
            <div class="inline-row" style="margin-bottom:13px">
              <input id="userSearch" class="inp" style="flex:1;min-width:200px" placeholder="جستجو با آیدی عددی، یوزرنیم، شماره یا نام پنل..." onkeydown="if(event.key==='Enter')loadUsers()">
              <button class="btn btn-blue" onclick="loadUsers()">جستجو</button>
              <button class="btn btn-ghost" onclick="userSearch.value='';loadUsers()">نمایش همه</button>
            </div>
            <div class="table-wrap"><table id="usersTbl"></table></div>
          </div>
          <div class="card">
            <div class="card-head">
              <h3>آخرین سرویس‌های ساخته‌شده</h3>
              <span class="hint">۳۰ سرویس اخیر</span>
            </div>
            <div class="table-wrap"><table id="invTbl"></table></div>
          </div>
        </section>

        <!-- TAB: FINANCE -->
        <section id="tab-finance" class="tab-sec hidden">
          <div class="card super-only">
            <div class="card-head"><h3>تایید خودکار پیامک بانک (SMS Auto-Verify)</h3></div>
            <div class="sms-hero">
              <div>
                <div style="font-weight:700;margin-bottom:4px">وضعیت سیستم تایید خودکار</div>
                <div id="smsStatusTxt"></div>
              </div>
              <button class="btn btn-mint btn-sm" id="smsToggleBtn" onclick="toggleSms()">روشن / خاموش</button>
            </div>
            <div class="field">
              <label>لینک وب‌هوک برای اپلیکیشن SMS Forwarder</label>
              <div class="inline-row">
                <input id="smsUrlBox" class="ltr mono inp" readonly style="flex:1;min-width:220px">
                <button class="btn btn-blue btn-sm" onclick="copyVal(smsUrlBox.value,'لینک وب‌هوک کپی شد')">کپی لینک</button>
                <button class="btn btn-amber btn-sm" onclick="confirmRegenSms()">کلید جدید</button>
              </div>
            </div>
            <div class="field" style="margin-top:12px">
              <label>مهلت انقضای فاکتور پیامکی</label>
              <div class="exp-pills" id="smsExpPills"></div>
            </div>
            <div class="sms-log-box" id="smsLastLog">
              <span style="color:var(--muted)">هنوز پیامکی دریافت نشده است.</span>
            </div>
          </div>

          <div class="card">
            <div class="card-head"><h3>فیش‌های در انتظار تایید دستی</h3></div>
            <div class="table-wrap"><table id="pendingTbl"></table></div>
          </div>

          <div class="card">
            <div class="card-head"><h3>آخرین تراکنش‌های مالی</h3></div>
            <div class="table-wrap"><table id="finRecentTbl"></table></div>
          </div>

          <div class="card super-only">
            <div class="card-head"><h3>شماره‌کارت‌های پرداخت</h3></div>
            <div class="inline-row" style="margin-bottom:12px">
              <input id="cardNum" class="ltr inp" placeholder="603799..." style="flex:1;min-width:190px">
              <input id="cardName" class="inp" placeholder="نام صاحب کارت" style="flex:1;min-width:150px">
              <button class="btn btn-mint" onclick="addCard()">افزودن کارت</button>
            </div>
            <div class="table-wrap"><table id="cardsTbl"></table></div>
          </div>
        </section>

        <!-- TAB: SETTINGS -->
        <section id="tab-settings" class="tab-sec hidden">
          <div class="card">
            <div class="card-head"><h3>تنظیمات عمومی ربات و مینی‌اپ</h3></div>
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
              <button type="submit" class="btn btn-mint">ذخیره تنظیمات</button>
            </form>
          </div>
          <div class="card">
            <div class="card-head"><h3>کانال‌های عضویت اجباری</h3></div>
            <div class="inline-row" style="margin-bottom:12px">
              <input id="chLink" class="ltr inp" placeholder="@channel یا -100..." style="flex:1;min-width:150px">
              <input id="chRemark" class="inp" placeholder="عنوان دکمه" style="flex:1;min-width:130px">
              <input id="chJoin" class="ltr inp" placeholder="https://t.me/..." style="flex:1;min-width:170px">
              <button class="btn btn-blue" onclick="addChannel()">افزودن</button>
            </div>
            <div class="table-wrap"><table id="chTbl"></table></div>
          </div>
          <div class="card">
            <div class="card-head"><h3>کدهای تخفیف</h3></div>
            <div class="inline-row" style="margin-bottom:12px">
              <input id="dcCode" class="ltr inp" placeholder="OFF20" style="flex:1;min-width:130px">
              <input id="dcPct" class="ltr inp" type="number" placeholder="درصد" style="width:100px">
              <input id="dcLim" class="ltr inp" type="number" placeholder="سقف" value="10" style="width:100px">
              <button class="btn btn-mint" onclick="addDiscount()">ساخت کد</button>
            </div>
            <div class="table-wrap"><table id="dcTbl"></table></div>
          </div>
        </section>

        <!-- TAB: MESSAGING -->
        <section id="tab-messaging" class="tab-sec hidden">
          <div class="card">
            <div class="card-head"><h3>ارسال پیام مستقیم به کاربر</h3></div>
            <div class="field"><label>آیدی عددی کاربر</label><input id="dmUid" class="ltr" placeholder="123456789"></div>
            <div class="field"><label>متن پیام (HTML مجاز است)</label><textarea id="dmMsg" rows="3"></textarea></div>
            <button class="btn btn-blue" onclick="sendDm()">ارسال پیام</button>
          </div>
          <div class="card">
            <div class="card-head"><h3>ارسال پیام همگانی به همه کاربران</h3></div>
            <div class="field"><label>متن پیام همگانی</label><textarea id="bcMsg" rows="4"></textarea></div>
            <button class="btn btn-mint" onclick="confirmBc()">ارسال به همه کاربران</button>
          </div>
        </section>

        <!-- TAB: ACCOUNT -->
        <section id="tab-account" class="tab-sec hidden">
          <div class="card">
            <div class="card-head"><h3>لینک ورود اختصاصی شما</h3></div>
            <div class="inline-row">
              <input id="myLink" class="ltr mono inp" readonly style="flex:1;min-width:220px">
              <button class="btn btn-blue" onclick="copyVal(myLink.value,'لینک اختصاصی کپی شد')">کپی لینک</button>
            </div>
          </div>
          <div class="card">
            <div class="card-head"><h3>تغییر نام کاربری و رمز عبور</h3></div>
            <form id="credForm">
              <div class="form-grid">
                <div class="field"><label>رمز عبور فعلی *</label><input type="password" id="c_cur" class="ltr" required></div>
                <div class="field"><label>نام کاربری جدید *</label><input type="text" id="c_user" class="ltr" required></div>
                <div class="field"><label>رمز عبور جدید (اختیاری)</label><input type="password" id="c_new" class="ltr" placeholder="حداقل ۶ کاراکتر"></div>
              </div>
              <button type="submit" class="btn btn-mint">ذخیره اطلاعات ورود</button>
            </form>
          </div>
        </section>
      </main>
    </div>
  </div>
</div>

<!-- MODAL -->
<div id="modalBg" class="modal-bg hidden" onclick="if(event.target===this)closeModal()">
  <div class="modal">
    <h3 id="modalTitle"></h3>
    <p id="modalDesc"></p>
    <div id="modalBody"></div>
    <div class="modal-actions">
      <button type="button" class="btn btn-ghost" onclick="closeModal()">انصراف</button>
      <button type="button" class="btn btn-mint" id="modalOkBtn">تایید</button>
    </div>
  </div>
</div>

<div class="toast" id="toast"></div>

<script>
let CSRF = <?= json_encode($csrfToken) ?>;
let ME = null;
let CURRENT_TAB = 'dashboard';
let PANELS_CACHE = [];
let PRODS_CACHE = [];
let MODAL_CB = null;

const TAB_TITLES = {
  dashboard: 'داشبورد کلی',
  panels: 'مدیریت پنل‌های VPN',
  catalog: 'محصولات و دسته‌بندی‌ها',
  users: 'کاربران و آخرین سرویس‌ها',
  finance: 'مالی، کارت‌ها و پیامک بانک',
  settings: 'تنظیمات ربات و تخفیف',
  messaging: 'پیام‌رسانی به کاربران',
  account: 'حساب و لینک اختصاصی'
};

function toast(msg, isErr = false) {
  const t = document.getElementById('toast');
  t.textContent = msg;
  t.className = 'toast' + (isErr ? ' err' : '') + ' show';
  clearTimeout(window._tt);
  window._tt = setTimeout(() => t.classList.remove('show'), 2900);
}
function copyVal(v, m) {
  if (!v) return toast('مقداری برای کپی وجود ندارد', true);
  if (navigator.clipboard && window.isSecureContext) {
    navigator.clipboard.writeText(v).then(() => toast(m)).catch(() => fallbackCopy(v, m));
  } else fallbackCopy(v, m);
}
function fallbackCopy(v, m) {
  const ta = document.createElement('textarea');
  ta.value = v; ta.style.position = 'fixed'; ta.style.opacity = '0';
  document.body.appendChild(ta); ta.select();
  try { document.execCommand('copy'); toast(m); } catch (e) { toast('کپی ناموفق', true); }
  ta.remove();
}
function fmt(n) { return Number(n || 0).toLocaleString('en-US'); }
function esc(s) { return String(s ?? '').replace(/[&<>"']/g, c => ({ '&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;' }[c])); }
function togglePw(id) { const el = document.getElementById(id); el.type = el.type === 'password' ? 'text' : 'password'; }
function toggleSidebar(open) {
  document.getElementById('sidebar').classList.toggle('open', open);
  document.getElementById('sideBackdrop').classList.toggle('open', open);
}
function toggleTheme() {
  const cur = document.documentElement.getAttribute('data-theme') === 'light' ? 'dark' : 'light';
  document.documentElement.setAttribute('data-theme', cur);
  try { localStorage.setItem('kb_wp_theme', cur); } catch (e) {}
}
function statusBadge(st) {
  const s = String(st || '').toLowerCase();
  const map = {
    paid: ['تایید شده', 'pill-ok'],
    waiting: ['در انتظار تایید', 'pill-warn'],
    unpaid: ['پرداخت نشده', 'pill-info'],
    reject: ['رد شده', 'pill-err'],
    expire: ['منقضی', 'pill-err'],
    active: ['فعال', 'pill-ok'],
    deactive: ['غیرفعال', 'pill-err'],
    disabled: ['غیرفعال', 'pill-err'],
    sendedwarn: ['هشدار ارسال‌شده', 'pill-warn'],
    send_on_hold: ['در انتظار اتصال', 'pill-info'],
    block: ['مسدود', 'pill-err']
  };
  const m = map[s] || [st || '-', 'pill-info'];
  return `<span class="pill ${m[1]}">${esc(m[0])}</span>`;
}

function openModal(title, desc, bodyHtml, okLabel, onOk, okClass = 'btn-mint') {
  modalTitle.textContent = title;
  modalDesc.textContent = desc;
  modalBody.innerHTML = bodyHtml || '';
  modalOkBtn.textContent = okLabel || 'تایید';
  modalOkBtn.className = 'btn ' + okClass;
  MODAL_CB = onOk;
  modalBg.classList.remove('hidden');
}
function closeModal() { modalBg.classList.add('hidden'); MODAL_CB = null; }
modalOkBtn.addEventListener('click', () => { if (MODAL_CB) MODAL_CB(); });

async function api(action, body = null, params = null) {
  const qs = new URLSearchParams({ action });
  if (params && typeof params === 'object') {
    Object.keys(params).forEach(k => { if (params[k] !== undefined && params[k] !== null) qs.set(k, String(params[k])); });
  }
  const opts = { method: body !== null ? 'POST' : 'GET', headers: { 'X-CSRF-Token': CSRF } };
  if (body !== null) { opts.headers['Content-Type'] = 'application/json'; opts.body = JSON.stringify(body); }
  const r = await fetch('api.php?' + qs.toString(), opts);
  const d = await r.json().catch(() => ({ ok: false, error: 'پاسخ نامعتبر از سرور' }));
  if (r.status === 401 && action !== 'login') { showLogin(); }
  return d;
}

function showLogin() {
  document.getElementById('appView').classList.add('hidden');
  document.getElementById('loginView').classList.remove('hidden');
}

document.getElementById('loginForm').addEventListener('submit', async e => {
  e.preventDefault();
  const errEl = document.getElementById('loginErr');
  errEl.classList.add('hidden');
  loginBtn.disabled = true; loginBtn.textContent = 'در حال ورود...';
  const d = await api('login', { username: loginUser.value.trim(), password: loginPass.value });
  loginBtn.disabled = false; loginBtn.textContent = 'ورود به پنل مدیریت';
  if (!d.ok) { errEl.textContent = d.error || 'ورود ناموفق'; errEl.classList.remove('hidden'); return; }
  CSRF = d.csrf; loginPass.value = '';
  await initApp();
});

async function doLogout() { await api('logout', {}); showLogin(); }

function setPendingBadge(n) {
  const el = document.getElementById('navPendingBadge');
  if (!el) return;
  if (n > 0) { el.textContent = n; el.classList.remove('hidden'); }
  else el.classList.add('hidden');
}

async function initApp() {
  const d = await api('me');
  if (!d.ok) { showLogin(); return; }
  CSRF = d.csrf; ME = d.admin;
  document.getElementById('loginView').classList.add('hidden');
  document.getElementById('appView').classList.remove('hidden');
  document.getElementById('sideBotName').textContent = d.bot_name;
  document.getElementById('sideAdminUser').textContent = ME.username + ' · ' + (ME.rule === 'administrator' ? 'ادمین کل' : ME.rule);
  document.getElementById('myLink').value = ME.link;
  document.getElementById('c_user').value = ME.username;
  setPendingBadge(d.pending || 0);
  document.querySelectorAll('.super-only').forEach(el => el.classList.toggle('hidden', ME.rule !== 'administrator'));
  openTab('dashboard');
}

function openTab(name) {
  CURRENT_TAB = name;
  document.querySelectorAll('.tab-sec').forEach(s => s.classList.add('hidden'));
  document.getElementById('tab-' + name).classList.remove('hidden');
  document.querySelectorAll('.nav-btn[data-tab]').forEach(b => b.classList.toggle('active', b.dataset.tab === name));
  document.getElementById('topPageTitle').textContent = TAB_TITLES[name] || 'پنل مدیریت';
  toggleSidebar(false);
  refreshCurrentTab();
}
function refreshCurrentTab() {
  if (CURRENT_TAB === 'dashboard') loadDashboard();
  if (CURRENT_TAB === 'panels') loadPanels();
  if (CURRENT_TAB === 'catalog') loadCatalog();
  if (CURRENT_TAB === 'users') loadUsers();
  if (CURRENT_TAB === 'finance') loadFinance();
  if (CURRENT_TAB === 'settings') loadSettings();
}

async function loadDashboard() {
  const d = await api('dashboard');
  if (!d.ok) return toast(d.error || 'خطا در دریافت داشبورد', true);
  const s = d.stats;
  setPendingBadge(s.pending || 0);
  kpiGrid.innerHTML = `
    <div class="kpi"><div class="kpi-top"><span class="kpi-lbl">کل کاربران</span><span class="kpi-ico" style="background:var(--cyan-soft);color:var(--cyan)"><svg class="ico" viewBox="0 0 24 24"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/></svg></span></div><div class="kpi-val">${fmt(s.users)}</div><div class="kpi-sub">کاربر ثبت‌شده</div></div>
    <div class="kpi"><div class="kpi-top"><span class="kpi-lbl">سرویس‌های فعال</span><span class="kpi-ico" style="background:var(--mint-soft);color:var(--mint)"><svg class="ico" viewBox="0 0 24 24"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg></span></div><div class="kpi-val">${fmt(s.active)}</div><div class="kpi-sub">سرویس جاری</div></div>
    <div class="kpi"><div class="kpi-top"><span class="kpi-lbl">فیش در انتظار</span><span class="kpi-ico" style="background:var(--amber-soft);color:var(--amber)"><svg class="ico" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg></span></div><div class="kpi-val" style="color:var(--amber)">${fmt(s.pending)}</div><div class="kpi-sub">نیاز به بررسی</div></div>
    <div class="kpi"><div class="kpi-top"><span class="kpi-lbl">پنل‌های VPN</span><span class="kpi-ico" style="background:var(--indigo-soft);color:var(--indigo)"><svg class="ico" viewBox="0 0 24 24"><rect x="2" y="3" width="20" height="8" rx="2"/><rect x="2" y="13" width="20" height="8" rx="2"/></svg></span></div><div class="kpi-val">${fmt(s.panels)}</div><div class="kpi-sub">سرور متصل</div></div>
    <div class="kpi"><div class="kpi-top"><span class="kpi-lbl">فروش امروز</span><span class="kpi-ico" style="background:var(--mint-soft);color:var(--mint)"><svg class="ico" viewBox="0 0 24 24"><line x1="12" y1="1" x2="12" y2="23"/><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/></svg></span></div><div class="kpi-val" style="color:var(--mint)">${fmt(s.today)}</div><div class="kpi-sub">تومان</div></div>
    <div class="kpi"><div class="kpi-top"><span class="kpi-lbl">فروش این ماه</span><span class="kpi-ico" style="background:var(--cyan-soft);color:var(--cyan)"><svg class="ico" viewBox="0 0 24 24"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg></span></div><div class="kpi-val" style="color:var(--cyan)">${fmt(s.month)}</div><div class="kpi-sub">تومان</div></div>`;
  weekTotalPill.textContent = 'جمع ۷ روز: ' + fmt(s.week || 0) + ' تومان';
  const max = Math.max(1, ...d.chart.map(c => c.total));
  salesChart.innerHTML = d.chart.map(c => `
    <div class="bar-col">
      <div class="bar-val">${c.total > 0 ? Math.round(c.total / 1000) + 'k' : '0'}</div>
      <div class="bar" style="height:${Math.max(6, Math.round(c.total / max * 105))}px" title="${fmt(c.total)} تومان"></div>
      <small>${esc(c.day)}</small>
    </div>`).join('');
  recentPayTbl.innerHTML = '<thead><tr><th>کد فاکتور</th><th>کاربر</th><th>مبلغ (تومان)</th><th>وضعیت</th><th>روش پرداخت</th><th>زمان</th></tr></thead><tbody>' +
    (d.recent.length ? d.recent.map(r => `<tr><td class="ltr mono">${esc(r.id_order)}</td><td class="ltr mono">${esc(r.id_user)}</td><td class="ltr">${fmt(r.price)}</td><td>${statusBadge(r.payment_Status)}</td><td>${esc(r.Payment_Method)}</td><td class="ltr mono">${esc(r.time)}</td></tr>`).join('') : '<tr><td colspan="6" class="empty-cell">تراکنشی ثبت نشده است</td></tr>') + '</tbody>';
}

async function loadPanels() {
  const d = await api('panels_list');
  if (!d.ok) return toast(d.error || 'خطا', true);
  PANELS_CACHE = d.panels;
  p_type.innerHTML = d.types.map(t => `<option value="${esc(t.id)}">${esc(t.label)}</option>`).join('');
  panelsTbl.innerHTML = '<thead><tr><th>نام</th><th>نوع</th><th>آدرس</th><th>وضعیت</th><th>عملیات</th></tr></thead><tbody>' +
    (d.panels.length ? d.panels.map(p => `<tr><td><strong>${esc(p.name_panel)}</strong></td><td><span class="pill pill-info mono">${esc(p.type)}</span></td><td class="ltr mono">${esc(p.url_panel)}</td><td>${statusBadge(p.status)}</td><td>
      <div class="inline-row">
        <button class="btn btn-blue btn-sm" onclick="testPanel(${p.id})">تست</button>
        <button class="btn btn-ghost btn-sm" onclick="editPanel(${p.id})">ویرایش</button>
        <button class="btn btn-amber btn-sm" onclick="togglePanel(${p.id})">${p.status === 'active' ? 'غیرفعال' : 'فعال'}</button>
        <button class="btn btn-red btn-sm" onclick="delPanel(${p.id})">حذف</button>
      </div>
    </td></tr>`).join('') : '<tr><td colspan="5" class="empty-cell">هیچ پنلی ثبت نشده است</td></tr>') + '</tbody>';
}
function resetPanelForm() { panelForm.reset(); p_id.value = 0; panelFormTitle.textContent = 'افزودن پنل جدید VPN'; }
function editPanel(id) {
  const p = PANELS_CACHE.find(x => +x.id === +id); if (!p) return;
  p_id.value = p.id; p_name.value = p.name_panel || ''; p_type.value = p.type || 'marzban'; p_url.value = p.url_panel || '';
  p_user.value = p.username_panel || ''; p_pass.value = ''; p_inbound.value = p.inboundid || '1'; p_subx.value = p.linksubx || '';
  p_tvol.value = p.val_usertest || '100'; p_ttime.value = p.time_usertest || '1'; p_status.value = p.status || 'active';
  panelFormTitle.textContent = 'ویرایش پنل: ' + p.name_panel;
  window.scrollTo({ top: 0, behavior: 'smooth' });
}
panelForm.addEventListener('submit', async e => {
  e.preventDefault();
  const d = await api('panel_save', { id: +p_id.value, name_panel: p_name.value, type: p_type.value, url_panel: p_url.value, username_panel: p_user.value, password_panel: p_pass.value, inboundid: p_inbound.value, linksubx: p_subx.value, val_usertest: p_tvol.value, time_usertest: p_ttime.value, status: p_status.value });
  if (!d.ok) return toast(d.error, true);
  toast('پنل ذخیره و اعمال شد'); resetPanelForm(); loadPanels();
});
async function togglePanel(id) { const d = await api('panel_toggle', { id }); if (d.ok) { toast('وضعیت تغییر کرد'); loadPanels(); } else toast(d.error, true); }
function delPanel(id) {
  openModal('حذف پنل VPN', 'آیا از حذف کامل این پنل مطمئن هستید؟', '', 'بله، حذف شود', async () => {
    closeModal(); const d = await api('panel_delete', { id }); if (d.ok) { toast('پنل حذف شد'); loadPanels(); } else toast(d.error, true);
  }, 'btn-red');
}
async function testPanel(id) { toast('در حال تست اتصال...'); const d = await api('panel_test', { id }); toast((d.reachable ? 'متصل: ' : 'خطا: ') + (d.message || ''), !d.reachable); }

async function loadCatalog() {
  const d = await api('catalog_list');
  if (!d.ok) return toast(d.error || 'خطا', true);
  PRODS_CACHE = d.products;
  catList.innerHTML = d.categories.map(c => `<span class="pill pill-ok" style="font-size:12px;padding:6px 12px">${esc(c.remark)} <button onclick="delCat(${c.id})" style="background:none;border:none;color:#fb7185;cursor:pointer;margin-right:4px">✕</button></span>`).join('') || '<span style="color:var(--muted)">دسته‌بندی ثبت نشده</span>';
  pr_loc.innerHTML = d.panels.map(p => `<option value="${esc(p.name_panel)}">${esc(p.name_panel)}</option>`).join('');
  pr_cat.innerHTML = '<option value="">بدون دسته</option>' + d.categories.map(c => `<option value="${esc(c.remark)}">${esc(c.remark)}</option>`).join('');
  prodsTbl.innerHTML = '<thead><tr><th>نام</th><th>قیمت (تومان)</th><th>حجم / مدت</th><th>پنل</th><th>وضعیت</th><th>عملیات</th></tr></thead><tbody>' +
    (d.products.length ? d.products.map(p => `<tr><td><strong>${esc(p.name_product)}</strong></td><td class="ltr">${fmt(p.price_product)}</td><td>${esc(p.Volume_constraint)} GB · ${esc(p.Service_time)} روز</td><td>${esc(p.Location)}</td><td>${statusBadge(p.status_product)}</td><td>
      <div class="inline-row">
        <button class="btn btn-ghost btn-sm" onclick="editProd(${p.id})">ویرایش</button>
        <button class="btn btn-red btn-sm" onclick="delProd(${p.id})">حذف</button>
      </div>
    </td></tr>`).join('') : '<tr><td colspan="6" class="empty-cell">محصولی ثبت نشده است</td></tr>') + '</tbody>';
}
async function addCategory() { const d = await api('category_save', { remark: catRemark.value }); if (d.ok) { catRemark.value = ''; toast('دسته‌بندی اضافه شد'); loadCatalog(); } else toast(d.error, true); }
async function delCat(id) { const d = await api('category_delete', { id }); if (d.ok) { toast('حذف شد'); loadCatalog(); } else toast(d.error, true); }
function resetProdForm() { prodForm.reset(); pr_id.value = 0; prodFormTitle.textContent = 'افزودن محصول جدید'; }
function editProd(id) {
  const p = PRODS_CACHE.find(x => +x.id === +id); if (!p) return;
  pr_id.value = p.id; pr_name.value = p.name_product || ''; pr_price.value = p.price_product || '0'; pr_vol.value = p.Volume_constraint || '0';
  pr_time.value = p.Service_time || '30'; pr_loc.value = p.Location || ''; pr_cat.value = p.category || ''; pr_ip.value = p.limit_ip || 0; pr_status.value = p.status_product || 'active';
  prodFormTitle.textContent = 'ویرایش محصول: ' + p.name_product;
  window.scrollTo({ top: 0, behavior: 'smooth' });
}
prodForm.addEventListener('submit', async e => {
  e.preventDefault();
  const d = await api('product_save', { id: +pr_id.value, name_product: pr_name.value, price_product: pr_price.value, Volume_constraint: pr_vol.value, Service_time: pr_time.value, Location: pr_loc.value, category: pr_cat.value, limit_ip: +pr_ip.value, status_product: pr_status.value });
  if (!d.ok) return toast(d.error, true);
  toast('محصول ذخیره شد'); resetProdForm(); loadCatalog();
});
function delProd(id) {
  openModal('حذف محصول', 'این محصول از لیست فروش حذف شود؟', '', 'حذف محصول', async () => {
    closeModal(); const d = await api('product_delete', { id }); if (d.ok) { toast('حذف شد'); loadCatalog(); } else toast(d.error, true);
  }, 'btn-red');
}

async function loadUsers() {
  const q = userSearch.value.trim();
  const [uRes, iRes] = await Promise.all([api('users_list', null, { q }), api('invoices_list', null, { q })]);
  if (!uRes.ok) toast(uRes.error || 'خطا در دریافت کاربران', true);
  else {
    usersTbl.innerHTML = '<thead><tr><th>آیدی</th><th>یوزرنیم</th><th>موجودی (تومان)</th><th>وضعیت</th><th>عملیات</th></tr></thead><tbody>' +
      (uRes.users.length ? uRes.users.map(u => `<tr><td class="ltr mono">${esc(u.id)}</td><td class="ltr">${esc(u.username || '-')}</td><td class="ltr">${fmt(u.Balance)}</td><td>${statusBadge(u.User_Status === 'block' ? 'block' : 'active')}</td><td>
        <div class="inline-row">
          <button class="btn btn-mint btn-sm" onclick="openWalletModal('${esc(u.id)}')">موجودی</button>
          <button class="btn btn-red btn-sm" onclick="banUser('${esc(u.id)}')">${u.User_Status === 'block' ? 'رفع مسدودی' : 'مسدود'}</button>
        </div>
      </td></tr>`).join('') : '<tr><td colspan="5" class="empty-cell">کاربری یافت نشد</td></tr>') + '</tbody>';
  }
  if (!iRes.ok) {
    toast(iRes.error || 'خطا در دریافت سرویس‌ها', true);
    invTbl.innerHTML = `<tbody><tr><td class="empty-cell">${esc(iRes.error || 'خطا در بارگذاری سرویس‌ها')}</td></tr></tbody>`;
  } else {
    invTbl.innerHTML = '<thead><tr><th>سرویس</th><th>کاربر</th><th>پنل</th><th>محصول</th><th>حجم / مدت</th><th>مبلغ</th><th>تاریخ</th><th>وضعیت</th></tr></thead><tbody>' +
      (iRes.invoices.length ? iRes.invoices.map(i => `<tr><td class="ltr mono">${esc(i.username)}</td><td class="ltr mono">${esc(i.id_user)}</td><td>${esc(i.Service_location)}</td><td>${esc(i.name_product)}</td><td>${esc(i.Volume || '-')} GB · ${esc(i.Service_time || '-')} روز</td><td class="ltr">${fmt(i.price_product)}</td><td class="ltr mono">${esc(i.time_formatted || i.time_sell || '-')}</td><td>${statusBadge(i.Status)}</td></tr>`).join('') : '<tr><td colspan="8" class="empty-cell">سرویسی ثبت نشده است</td></tr>') + '</tbody>';
  }
}
function openWalletModal(uid) {
  openModal(
    'تغییر موجودی کاربر',
    'شناسه کاربر: ' + uid + ' (برای کسر عدد منفی وارد کنید)',
    '<div class="field"><label>مبلغ (تومان)</label><input id="mWalletAmt" type="number" class="ltr" placeholder="50000"></div>',
    'اعمال تغییر',
    async () => {
      const amt = parseInt(document.getElementById('mWalletAmt').value, 10);
      if (!amt) return toast('مبلغ معتبر وارد کنید', true);
      closeModal();
      const d = await api('user_wallet', { user_id: uid, amount: amt });
      if (d.ok) { toast('موجودی بروزرسانی شد'); loadUsers(); } else toast(d.error, true);
    }
  );
}
async function banUser(uid) { const d = await api('user_ban', { user_id: uid }); if (d.ok) { toast('وضعیت کاربر تغییر کرد'); loadUsers(); } else toast(d.error, true); }

async function loadFinance() {
  const d = await api('finance_data');
  if (!d.ok) return toast(d.error || 'خطا', true);
  setPendingBadge((d.pending || []).length);
  if (document.getElementById('smsStatusTxt')) {
    smsStatusTxt.innerHTML = d.sms_enabled ? '<span class="pill pill-ok">روشن — مینی‌اپ تایید خودکار فعال</span>' : '<span class="pill pill-err">خاموش — فقط فیش دستی</span>';
    smsToggleBtn.textContent = d.sms_enabled ? 'خاموش کردن' : 'روشن کردن';
    smsToggleBtn.className = 'btn btn-sm ' + (d.sms_enabled ? 'btn-red' : 'btn-mint');
    smsUrlBox.value = d.sms_url || '';
    const expMin = Number(d.sms_expire_min || 15);
    smsExpPills.innerHTML = [5, 10, 15, 30, 60].map(m => `<button type="button" class="btn btn-sm btn-pill ${expMin === m ? 'btn-mint' : 'btn-ghost'}" onclick="saveSmsExpire(${m})">${m} دقیقه</button>`).join('');
    if (d.sms_log_parsed) {
      const p = d.sms_log_parsed;
      const stCls = p.status === 'confirmed' ? 'pill-ok' : (p.status === 'no_match' ? 'pill-warn' : 'pill-info');
      smsLastLog.innerHTML = `<span>آخرین پیامک: <strong>${esc(p.detail || '')}</strong></span><span class="pill ${stCls} ltr mono">${esc(p.time || '')}</span>`;
    } else if (d.sms_log) {
      smsLastLog.textContent = 'آخرین لاگ: ' + d.sms_log;
    } else {
      smsLastLog.innerHTML = '<span style="color:var(--muted)">هنوز پیامکی دریافت نشده است.</span>';
    }
  }
  pendingTbl.innerHTML = '<thead><tr><th>کد فاکتور</th><th>کاربر</th><th>مبلغ (تومان)</th><th>زمان</th><th>عملیات</th></tr></thead><tbody>' +
    (d.pending.length ? d.pending.map(p => `<tr><td class="ltr mono">${esc(p.id_order)}</td><td class="ltr mono">${esc(p.id_user)}</td><td class="ltr">${fmt(p.price)}</td><td class="ltr mono">${esc(p.time)}</td><td>
      <div class="inline-row">
        <button class="btn btn-mint btn-sm" onclick="approveRcpt('${esc(p.id_order)}')">تایید</button>
        <button class="btn btn-red btn-sm" onclick="rejectRcpt('${esc(p.id_order)}')">رد</button>
      </div>
    </td></tr>`).join('') : '<tr><td colspan="5" class="empty-cell">فیش در انتظاری وجود ندارد</td></tr>') + '</tbody>';
  finRecentTbl.innerHTML = '<thead><tr><th>کد فاکتور</th><th>کاربر</th><th>مبلغ (تومان)</th><th>وضعیت</th><th>روش</th><th>زمان</th></tr></thead><tbody>' +
    ((d.recent || []).length ? d.recent.map(r => `<tr><td class="ltr mono">${esc(r.id_order)}</td><td class="ltr mono">${esc(r.id_user)}</td><td class="ltr">${fmt(r.price)}</td><td>${statusBadge(r.payment_Status)}</td><td>${esc(r.Payment_Method)}</td><td class="ltr mono">${esc(r.time)}</td></tr>`).join('') : '<tr><td colspan="6" class="empty-cell">تراکنشی ثبت نشده است</td></tr>') + '</tbody>';
  if (document.getElementById('cardsTbl')) {
    cardsTbl.innerHTML = '<thead><tr><th>شماره کارت</th><th>به نام</th><th>عملیات</th></tr></thead><tbody>' +
      (d.cards.length ? d.cards.map(c => `<tr><td class="ltr mono">${esc(c.cardnumber)}</td><td>${esc(c.namecard)}</td><td><button class="btn btn-red btn-sm" onclick="delCard('${esc(c.cardnumber)}')">حذف</button></td></tr>`).join('') : '<tr><td colspan="3" class="empty-cell">کارتی ثبت نشده است</td></tr>') + '</tbody>';
  }
}
async function toggleSms() { const d = await api('sms_toggle', {}); if (d.ok) { toast('وضعیت تایید پیامک تغییر کرد'); loadFinance(); } else toast(d.error, true); }
async function saveSmsExpire(m) { const d = await api('sms_expire_save', { minutes: m }); if (d.ok) { toast('مهلت انقضا روی ' + m + ' دقیقه تنظیم شد'); loadFinance(); } else toast(d.error, true); }
function confirmRegenSms() {
  openModal('تغییر کلید امنیتی وب‌هوک', 'لینک قبلی در SMS Forwarder از کار می‌افتد و باید لینک جدید را جایگزین کنید.', '', 'تولید کلید جدید', async () => {
    closeModal(); const d = await api('sms_regen_secret', {}); if (d.ok) { toast('کلید جدید تولید شد'); loadFinance(); } else toast(d.error, true);
  }, 'btn-amber');
}
async function addCard() { const d = await api('card_add', { cardnumber: cardNum.value, namecard: cardName.value }); if (d.ok) { cardNum.value = ''; cardName.value = ''; toast('کارت ثبت شد'); loadFinance(); } else toast(d.error, true); }
async function delCard(n) { const d = await api('card_delete', { cardnumber: n }); if (d.ok) { toast('حذف شد'); loadFinance(); } else toast(d.error, true); }
function approveRcpt(o) {
  openModal('تایید و تحویل فاکتور', 'فاکتور ' + o + ' تایید و سرویس/شارژ فوراً ارسال شود؟', '', 'تایید و تحویل', async () => {
    closeModal(); const d = await api('receipt_approve', { id_order: o }); if (d.ok) { toast('تایید و ارسال شد'); loadFinance(); } else toast(d.error, true);
  }, 'btn-mint');
}
function rejectRcpt(o) {
  openModal('رد فیش واریزی', 'آیا از رد فاکتور ' + o + ' مطمئن هستید؟', '', 'رد فاکتور', async () => {
    closeModal(); const d = await api('receipt_reject', { id_order: o }); if (d.ok) { toast('فاکتور رد شد'); loadFinance(); } else toast(d.error, true);
  }, 'btn-red');
}

async function loadSettings() {
  const d = await api('settings_get');
  if (!d.ok) return toast(d.error || 'خطا', true);
  const s = d.settings;
  Object.keys(s).forEach(k => { const el = document.getElementById('s_' + k); if (el) el.value = s[k]; });
  chTbl.innerHTML = '<thead><tr><th>کانال</th><th>عنوان</th><th>عملیات</th></tr></thead><tbody>' +
    (d.channels.length ? d.channels.map(c => `<tr><td class="ltr mono">${esc(c.link)}</td><td>${esc(c.remark)}</td><td><button class="btn btn-red btn-sm" onclick="delCh('${esc(c.link)}')">حذف</button></td></tr>`).join('') : '<tr><td colspan="3" class="empty-cell">کانالی ثبت نشده</td></tr>') + '</tbody>';
  dcTbl.innerHTML = '<thead><tr><th>کد</th><th>درصد</th><th>مصرف</th><th>عملیات</th></tr></thead><tbody>' +
    (d.discounts.length ? d.discounts.map(x => `<tr><td class="ltr mono">${esc(x.codeDiscount)}</td><td>${esc(x.price)}%</td><td>${esc(x.usedDiscount)} / ${esc(x.limitDiscount)}</td><td><button class="btn btn-red btn-sm" onclick="delDc(${x.id})">حذف</button></td></tr>`).join('') : '<tr><td colspan="4" class="empty-cell">کد تخفیفی ثبت نشده</td></tr>') + '</tbody>';
}
settingsForm.addEventListener('submit', async e => {
  e.preventDefault();
  const d = await api('settings_save', { Bot_Status: s_Bot_Status.value, inlinebtnmain: s_inlinebtnmain.value, roll_Status: s_roll_Status.value, Channel_Report: s_Channel_Report.value, id_support: s_id_support.value, miniapp_title: s_miniapp_title.value, miniapp_subtitle: s_miniapp_subtitle.value, miniapp_color: s_miniapp_color.value });
  if (d.ok) toast('تنظیمات ذخیره شد'); else toast(d.error, true);
});
async function addChannel() { const d = await api('channel_add', { link: chLink.value, remark: chRemark.value, linkjoin: chJoin.value }); if (d.ok) { chLink.value = ''; chRemark.value = ''; chJoin.value = ''; toast('کانال اضافه شد'); loadSettings(); } else toast(d.error, true); }
async function delCh(link) { const d = await api('channel_delete', { link }); if (d.ok) { toast('کانال حذف شد'); loadSettings(); } else toast(d.error, true); }
async function addDiscount() { const d = await api('discount_add', { code: dcCode.value, percent: +dcPct.value, limit: +dcLim.value }); if (d.ok) { dcCode.value = ''; dcPct.value = ''; toast('کد تخفیف ساخته شد'); loadSettings(); } else toast(d.error, true); }
async function delDc(id) { const d = await api('discount_delete', { id }); if (d.ok) { toast('کد تخفیف حذف شد'); loadSettings(); } else toast(d.error, true); }

async function sendDm() { const d = await api('send_dm', { user_id: dmUid.value, message: dmMsg.value }); if (d.ok) { dmMsg.value = ''; toast('پیام ارسال شد'); } else toast(d.error, true); }
function confirmBc() {
  if (!bcMsg.value.trim()) return toast('متن پیام همگانی خالی است', true);
  openModal('ارسال پیام همگانی', 'این پیام به تمام کاربران فعال ربات ارسال می‌شود. ادامه می‌دهید؟', '', 'ارسال به همه', async () => {
    closeModal(); toast('در حال ارسال...');
    const d = await api('send_broadcast', { message: bcMsg.value });
    if (d.ok) { bcMsg.value = ''; toast(`ارسال موفق به ${d.sent} از ${d.total}`); } else toast(d.error, true);
  }, 'btn-mint');
}

credForm.addEventListener('submit', async e => {
  e.preventDefault();
  const d = await api('change_credentials', { current_password: c_cur.value, new_username: c_user.value.trim(), new_password: c_new.value });
  if (!d.ok) return toast(d.error, true);
  c_cur.value = ''; c_new.value = '';
  myLink.value = d.link;
  sideAdminUser.textContent = d.username + ' · ' + (ME.rule === 'administrator' ? 'ادمین کل' : ME.rule);
  toast('اطلاعات ورود بروزرسانی شد');
});

<?php if ($loggedInAdmin): ?>initApp();<?php endif; ?>
</script>
</body>
</html>
