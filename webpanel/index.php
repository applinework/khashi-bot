<?php
require_once __DIR__ . '/auth.php';
$providedGateKey = trim((string) ($_GET['k'] ?? ''));
if (!wp_gate_allowed($providedGateKey)) {
    wp_render_stealth_404();
}
$botName = htmlspecialchars(function_exists('khashiAutoBotDisplayName') ? khashiAutoBotDisplayName() : 'KashiBot', ENT_QUOTES, 'UTF-8');
$wpDir = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/webpanel/index.php')), '/');
$botBaseDir = rtrim(str_replace('\\', '/', dirname($wpDir)), '/');
$fontBase = htmlspecialchars($botBaseDir . '/app/fonts', ENT_QUOTES, 'UTF-8');
$loggedInAdmin = wp_current_admin();
$csrfToken = wp_csrf_token();
?><!DOCTYPE html>
<html lang="fa" dir="rtl" data-theme="dark">
<head>
<base href="<?= htmlspecialchars($wpDir . '/', ENT_QUOTES, 'UTF-8') ?>">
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
    --bg: #111827;
    --panel: #172033;
    --rail: #121a2a;
    --card: #1b2538;
    --surface: #222e45;
    --input-bg: #121a2b;
    --border: rgba(148,163,184,.12);
    --border-strong: rgba(148,163,184,.22);
    --text: #f1f5f9;
    --text-2: #cbd5e1;
    --muted: #8b9bb4;
    --primary: #00a1ff;
    --primary-2: #0066ff;
    --primary-soft: rgba(0,161,255,.14);
    --mint: #10b981;
    --mint-soft: rgba(16,185,129,.15);
    --violet: #8b5cf6;
    --violet-soft: rgba(139,92,246,.15);
    --rose: #f43f5e;
    --rose-soft: rgba(244,63,94,.15);
    --amber: #f59e0b;
    --amber-soft: rgba(245,158,11,.15);
    --shadow: 0 12px 34px rgba(0,0,0,.32);
    --hover: rgba(255,255,255,.045);
    --kpi-rose: linear-gradient(160deg, rgba(244,63,94,.20), rgba(27,37,56,.96) 65%);
    --kpi-violet: linear-gradient(160deg, rgba(139,92,246,.22), rgba(27,37,56,.96) 65%);
    --kpi-mint: linear-gradient(160deg, rgba(16,185,129,.20), rgba(27,37,56,.96) 65%);
  }
  [data-theme="light"] {
    --bg: #f1f5f9;
    --panel: #ffffff;
    --rail: #f8fafc;
    --card: #ffffff;
    --surface: #f1f5f9;
    --input-bg: #f8fafc;
    --border: rgba(15,23,42,.09);
    --border-strong: rgba(15,23,42,.18);
    --text: #0f172a;
    --text-2: #334155;
    --muted: #64748b;
    --shadow: 0 10px 28px rgba(15,23,42,.06);
    --hover: rgba(15,23,42,.04);
    --kpi-rose: linear-gradient(160deg, rgba(244,63,94,.12), #ffffff 70%);
    --kpi-violet: linear-gradient(160deg, rgba(139,92,246,.12), #ffffff 70%);
    --kpi-mint: linear-gradient(160deg, rgba(16,185,129,.12), #ffffff 70%);
  }

  * { box-sizing: border-box; margin: 0; padding: 0; }
  html, body { height: 100%; }
  body {
    font-family: 'Vazir', Tahoma, sans-serif;
    background: var(--bg);
    color: var(--text);
    font-size: 13.5px;
    line-height: 1.6;
    -webkit-font-smoothing: antialiased;
  }
  input, select, textarea, button { font-family: 'Vazir', Tahoma, sans-serif; }
  .ltr { direction: ltr; text-align: left; font-variant-numeric: tabular-nums; }
  .mono { font-family: ui-monospace, SFMono-Regular, Menlo, monospace; font-size: 12px; }
  .hidden { display: none !important; }
  svg.ico { width: 18px; height: 18px; flex-shrink: 0; stroke: currentColor; fill: none; stroke-width: 1.85; stroke-linecap: round; stroke-linejoin: round; }
  svg.ico-sm { width: 15px; height: 15px; }
  svg.ico-lg { width: 22px; height: 22px; }

  /* ── LOGIN WITH ASCII CRIMSON EYE ── */
  .login-wrap {
    position: relative; min-height: 100vh; width: 100%;
    display: flex; align-items: center; justify-content: center;
    padding: 20px; background: #040206; overflow: hidden;
  }
  #eye-canvas { position: fixed; inset: 0; width: 100vw; height: 100vh; z-index: 0; cursor: crosshair; display: block; }
  .login-vignette {
    position: fixed; inset: 0; z-index: 1; pointer-events: none;
    background: radial-gradient(circle at center, rgba(4,2,6,.18) 0%, rgba(4,2,6,.68) 100%);
  }
  .login-card {
    position: relative; z-index: 2; overflow: hidden;
    width: 100%; max-width: 395px;
    background: rgba(10, 6, 12, 0.72);
    border: 1px solid rgba(244, 63, 94, 0.36);
    border-radius: 26px;
    padding: 34px 28px 28px;
    box-shadow: 0 28px 70px rgba(0,0,0,.78), 0 0 42px rgba(225,29,72,.16);
    backdrop-filter: blur(18px);
    -webkit-backdrop-filter: blur(18px);
  }
  .login-card::before {
    content: ''; position: absolute; top: 0; left: 0; right: 0; height: 3px;
    background: linear-gradient(90deg, transparent, #f43f5e, #fb7185, #f43f5e, transparent);
  }
  .login-icon {
    width: 54px; height: 54px; margin: 0 auto 14px; border-radius: 16px;
    background: linear-gradient(135deg, #e11d48, #881337);
    border: 1px solid rgba(251,113,133,.4);
    display: flex; align-items: center; justify-content: center; color: #fff;
    box-shadow: 0 10px 26px rgba(225,29,72,.4);
  }
  .login-card h1 { text-align: center; font-size: 20px; font-weight: 700; color: #fff; margin-bottom: 4px; }
  .login-card .sub { text-align: center; font-size: 12.5px; color: #fda4af; opacity: .88; margin-bottom: 22px; }
  .login-card .field label { color: #e2e8f0; }
  .login-card .field input {
    background: rgba(0,0,0,.55); border-color: rgba(244,63,94,.28); color: #fff;
  }
  .login-card .field input:focus { border-color: #f43f5e; box-shadow: 0 0 0 3px rgba(244,63,94,.22); }
  .pw-wrap { position: relative; }
  .pw-wrap input { padding-left: 40px; }
  .pw-toggle {
    position: absolute; left: 8px; top: 50%; transform: translateY(-50%);
    background: none; border: none; color: #94a3b8; cursor: pointer; padding: 4px; display: flex;
  }
  .btn-crimson {
    background: linear-gradient(135deg, #e11d48, #be123c); color: #fff;
    box-shadow: 0 10px 26px rgba(225,29,72,.38); border: 1px solid rgba(251,113,133,.3);
  }
  .btn-crimson:hover { filter: brightness(1.08); }

  /* ── MATDASH DUAL-RAIL SHELL ── */
  .layout { display: flex; min-height: 100vh; }
  .sidebar-shell {
    display: flex; flex-shrink: 0; position: sticky; top: 0; height: 100vh; z-index: 60;
    border-left: 1px solid var(--border); background: var(--panel);
  }
  .icon-rail {
    width: 60px; background: var(--rail); border-left: 1px solid var(--border);
    display: flex; flex-direction: column; align-items: center; padding: 14px 0; gap: 8px;
  }
  .rail-logo {
    width: 38px; height: 38px; border-radius: 12px;
    background: linear-gradient(135deg, var(--primary), var(--primary-2));
    color: #fff; display: flex; align-items: center; justify-content: center;
    margin-bottom: 10px; box-shadow: 0 8px 18px rgba(0,161,255,.32);
  }
  .rail-btn {
    width: 38px; height: 38px; border-radius: 11px; border: none; background: transparent;
    color: var(--muted); display: flex; align-items: center; justify-content: center;
    cursor: pointer; transition: .15s;
  }
  .rail-btn:hover { background: var(--hover); color: var(--text); }
  .rail-btn.active { background: var(--primary-soft); color: var(--primary); }
  .avatar-dot {
    width: 34px; height: 34px; border-radius: 50%;
    background: linear-gradient(135deg, #10b981, #00a1ff);
    color: #fff; font-weight: 700; font-size: 13px;
    display: flex; align-items: center; justify-content: center; flex-shrink: 0;
  }
  .sidebar-menu {
    width: 218px; padding: 16px 12px; display: flex; flex-direction: column; gap: 3px; overflow-y: auto;
  }
  .brand-txt { padding: 2px 8px 14px; border-bottom: 1px solid var(--border); margin-bottom: 8px; }
  .brand-txt h2 { font-size: 14.5px; font-weight: 700; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
  .brand-txt small { font-size: 11px; color: var(--muted); display: block; }
  .nav-group { font-size: 10.5px; font-weight: 700; color: var(--muted); padding: 10px 10px 4px; }
  .nav-btn {
    width: 100%; display: flex; align-items: center; gap: 10px;
    border: none; background: transparent; color: var(--text-2);
    padding: 9.5px 12px; border-radius: 11px; cursor: pointer;
    font-size: 12.8px; font-weight: 500; text-align: right; transition: all .15s;
  }
  .nav-btn:hover { background: var(--hover); color: var(--text); }
  .nav-btn.active { background: var(--primary-soft); color: var(--primary); font-weight: 700; }
  .nav-badge {
    margin-right: auto; background: var(--rose); color: #fff;
    font-size: 10px; font-weight: 700; padding: 1px 6.5px; border-radius: 999px;
  }
  .nav-spacer { flex: 1; }
  .sidebar-backdrop { display: none; position: fixed; inset: 0; background: rgba(0,0,0,.55); backdrop-filter: blur(2px); z-index: 50; }
  .sidebar-backdrop.open { display: block; }

  .content { flex: 1; min-width: 0; display: flex; flex-direction: column; }
  .topbar {
    position: sticky; top: 0; z-index: 40;
    background: var(--panel); border-bottom: 1px solid var(--border);
    padding: 11px 22px; display: flex; align-items: center; justify-content: space-between; gap: 12px;
  }
  .topbar-right { display: flex; align-items: center; gap: 10px; min-width: 0; flex: 1; }
  .topbar-left { display: flex; align-items: center; gap: 8px; }
  .top-search {
    position: relative; max-width: 260px; flex: 1;
  }
  .top-search input {
    width: 100%; background: var(--surface); border: 1px solid var(--border); color: var(--text);
    padding: 7px 34px 7px 12px; border-radius: 999px; font-size: 12.5px; outline: none;
  }
  .top-search svg { position: absolute; right: 11px; top: 50%; transform: translateY(-50%); color: var(--muted); pointer-events: none; }
  .icon-btn {
    position: relative; width: 36px; height: 36px; border-radius: 10px;
    border: 1px solid var(--border); background: var(--surface); color: var(--text-2);
    display: inline-flex; align-items: center; justify-content: center; cursor: pointer; transition: .15s;
  }
  .icon-btn:hover { border-color: var(--border-strong); color: var(--text); }
  .bell-dot {
    position: absolute; top: -4px; left: -4px; background: var(--rose); color: #fff;
    font-size: 9.5px; font-weight: 700; min-width: 17px; height: 17px; padding: 0 4px;
    border-radius: 999px; display: flex; align-items: center; justify-content: center;
  }
  .live-pill {
    display: inline-flex; align-items: center; gap: 6px;
    font-size: 11px; color: var(--mint); background: var(--mint-soft);
    padding: 4px 10px; border-radius: 999px; font-weight: 700; white-space: nowrap;
  }
  .live-dot { width: 6px; height: 6px; border-radius: 50%; background: var(--mint); }
  .menu-toggle { display: none; }

  .main { padding: 22px; max-width: 1360px; width: 100%; margin: 0 auto; }

  @media (max-width: 960px) {
    .menu-toggle { display: inline-flex; }
    .icon-rail { display: none; }
    .sidebar-shell { position: fixed; right: -240px; top: 0; transition: right .24s ease; box-shadow: -14px 0 40px rgba(0,0,0,.5); }
    .sidebar-shell.open { right: 0; }
    .topbar { padding: 10px 14px; }
    .top-search, .live-pill { display: none; }
    .main { padding: 14px; }
  }

  /* ── BENTO DASHBOARD ── */
  .bento-top { display: grid; grid-template-columns: 5fr 7fr; gap: 16px; margin-bottom: 16px; }
  .bento-mid { display: grid; grid-template-columns: 7fr 5fr; gap: 16px; margin-bottom: 16px; }
  .kpi-trio { display: grid; grid-template-columns: repeat(3, 1fr); gap: 14px; }

  @media (max-width: 1120px) {
    .bento-top, .bento-mid { grid-template-columns: 1fr; }
  }
  @media (max-width: 640px) {
    .kpi-trio { grid-template-columns: 1fr; }
  }

  .hero-card {
    position: relative; overflow: hidden;
    border-radius: 22px; padding: 22px;
    background: linear-gradient(135deg, #00a1ff 0%, #0066ff 100%);
    color: #fff; box-shadow: 0 14px 36px rgba(0,115,255,.32);
    display: flex; align-items: center; justify-content: space-between; gap: 14px;
    min-height: 174px;
  }
  .hero-card h2 { font-size: 19px; font-weight: 700; margin-bottom: 3px; }
  .hero-card .hero-sub { font-size: 12px; opacity: .88; margin-bottom: 16px; }
  .hero-stats { display: flex; gap: 22px; flex-wrap: wrap; }
  .hero-stat .hv { font-size: 24px; font-weight: 700; line-height: 1.1; font-variant-numeric: tabular-nums; }
  .hero-stat .hl { font-size: 11px; opacity: .86; }
  .hero-art { width: 116px; height: 116px; flex-shrink: 0; opacity: .95; }

  .vkpi {
    border-radius: 22px; padding: 20px 18px; border: 1px solid var(--border);
    box-shadow: var(--shadow); display: flex; flex-direction: column; justify-content: space-between;
    min-height: 174px; transition: transform .18s;
  }
  .vkpi:hover { transform: translateY(-2px); }
  .vkpi-rose { background: var(--kpi-rose); }
  .vkpi-violet { background: var(--kpi-violet); }
  .vkpi-mint { background: var(--kpi-mint); }
  .vkpi-ico { width: 42px; height: 42px; border-radius: 13px; display: flex; align-items: center; justify-content: center; color: #fff; }
  .vkpi-val { font-size: 23px; font-weight: 700; margin-top: 14px; line-height: 1.2; font-variant-numeric: tabular-nums; }
  .vkpi-lbl { font-size: 12px; color: var(--text-2); margin-top: 2px; }
  .vkpi-sub { font-size: 11px; color: var(--muted); }

  /* Area chart */
  .seg-toggle { display: inline-flex; background: var(--surface); border-radius: 999px; padding: 3px; border: 1px solid var(--border); }
  .seg-btn { border: none; background: transparent; color: var(--muted); padding: 5px 12px; border-radius: 999px; font-size: 11.5px; font-weight: 700; cursor: pointer; }
  .seg-btn.active { background: var(--primary); color: #fff; }
  .area-wrap { width: 100%; overflow: hidden; }
  .area-wrap svg { width: 100%; height: 210px; display: block; }
  .chart-foot { display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 12px; margin-top: 14px; padding-top: 12px; border-top: 1px solid var(--border); }
  .cf-stats { display: flex; gap: 22px; flex-wrap: wrap; }
  .cf-val { font-size: 16px; font-weight: 700; font-variant-numeric: tabular-nums; }
  .cf-lbl { font-size: 11px; color: var(--muted); }

  /* Gauge */
  .gauge-box { display: flex; flex-direction: column; align-items: center; }
  .gauge-svg { width: 220px; height: 132px; overflow: visible; }
  .gauge-total { font-size: 26px; font-weight: 700; margin-top: -42px; font-variant-numeric: tabular-nums; }
  .gauge-pill { margin: 8px 0 16px; background: var(--mint-soft); color: var(--mint); font-size: 11.5px; font-weight: 700; padding: 4px 12px; border-radius: 999px; }
  .gauge-legend { width: 100%; display: grid; grid-template-columns: 1fr 1fr; gap: 10px 14px; }
  .gl-item { display: flex; align-items: center; gap: 8px; font-size: 12px; }
  .gl-dot { width: 9px; height: 9px; border-radius: 50%; flex-shrink: 0; }
  .gl-name { color: var(--text-2); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
  .gl-pct { margin-right: auto; font-weight: 700; font-variant-numeric: tabular-nums; color: var(--text); }

  /* Cards, Forms, Buttons, Tables */
  .card {
    background: var(--card); border: 1px solid var(--border); border-radius: 22px;
    padding: 18px 20px; margin-bottom: 16px; box-shadow: var(--shadow);
  }
  .card-head {
    display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 10px;
    margin-bottom: 14px;
  }
  .card-head h3 { font-size: 15px; font-weight: 700; display: flex; align-items: center; gap: 8px; }
  .card-head .hint { font-size: 12px; color: var(--muted); }

  .form-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 12px; }
  .field { margin-bottom: 12px; }
  .field label { display: block; font-size: 12px; color: var(--muted); margin-bottom: 5px; font-weight: 500; }
  .field input, .field select, .field textarea, .inp {
    width: 100%; background: var(--input-bg); border: 1px solid var(--border); color: var(--text);
    padding: 10px 12px; border-radius: 12px; font-size: 13px; outline: none; transition: border-color .15s, box-shadow .15s;
  }
  .field input:focus, .field select:focus, .field textarea:focus, .inp:focus {
    border-color: var(--primary); box-shadow: 0 0 0 3px rgba(0,161,255,.15);
  }
  .inline-row { display: flex; gap: 8px; flex-wrap: wrap; align-items: center; }

  .btn {
    border: 1px solid transparent; border-radius: 11px; padding: 9px 15px;
    font-size: 12.5px; font-weight: 700; cursor: pointer;
    display: inline-flex; align-items: center; justify-content: center; gap: 6px; transition: .14s; white-space: nowrap;
  }
  .btn:active { transform: scale(.97); }
  .btn:disabled { opacity: .6; cursor: not-allowed; }
  .btn-mint { background: linear-gradient(135deg, #10b981, #059669); color: #fff; }
  .btn-blue { background: linear-gradient(135deg, #00a1ff, #0066ff); color: #fff; }
  .btn-amber { background: var(--amber-soft); border-color: rgba(245,158,11,.35); color: var(--amber); }
  .btn-red { background: var(--rose-soft); border-color: rgba(244,63,94,.32); color: #fb7185; }
  [data-theme="light"] .btn-red { color: #be123c; }
  .btn-ghost { background: var(--surface); border-color: var(--border); color: var(--text-2); }
  .btn-sm { padding: 6px 10px; font-size: 11.5px; border-radius: 9px; }
  .btn-pill { border-radius: 999px; }

  .table-wrap { overflow-x: auto; border-radius: 12px; }
  table { width: 100%; border-collapse: collapse; font-size: 12.5px; }
  th, td { padding: 11px 10px; border-bottom: 1px solid var(--border); text-align: right; white-space: nowrap; }
  th { color: var(--muted); font-weight: 700; font-size: 11.5px; background: var(--surface); }
  tr:last-child td { border-bottom: none; }
  tbody tr:hover { background: var(--hover); }
  .empty-cell { text-align: center !important; color: var(--muted); padding: 26px 12px !important; }
  .pill { display: inline-flex; align-items: center; gap: 5px; padding: 3px 10px; border-radius: 999px; font-size: 11px; font-weight: 700; }
  .pill-ok { background: var(--mint-soft); color: #34d399; }
  .pill-err { background: var(--rose-soft); color: #fb7185; }
  .pill-warn { background: var(--amber-soft); color: #fbbf24; }
  .pill-info { background: var(--primary-soft); color: #38bdf8; }
  [data-theme="light"] .pill-ok { color: #047857; }
  [data-theme="light"] .pill-err { color: #be123c; }
  [data-theme="light"] .pill-warn { color: #b45309; }
  [data-theme="light"] .pill-info { color: #0369a1; }

  .sms-hero {
    display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 12px;
    padding: 14px 16px; border-radius: 14px; background: var(--surface); border: 1px solid var(--border); margin-bottom: 14px;
  }
  .sms-log-box {
    margin-top: 12px; padding: 10px 13px; border-radius: 12px; background: var(--surface); border: 1px solid var(--border);
    font-size: 12px; color: var(--text-2); display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 8px;
  }
  .exp-pills { display: flex; flex-wrap: wrap; gap: 6px; margin-top: 6px; }

  .modal-bg { position: fixed; inset: 0; background: rgba(0,0,0,.6); backdrop-filter: blur(5px); display: flex; align-items: center; justify-content: center; padding: 16px; z-index: 200; }
  .modal { width: 100%; max-width: 410px; background: var(--card); border: 1px solid var(--border-strong); border-radius: 22px; padding: 22px; box-shadow: 0 24px 60px rgba(0,0,0,.55); }
  .modal h3 { font-size: 16px; margin-bottom: 8px; }
  .modal p { font-size: 13px; color: var(--muted); margin-bottom: 16px; }
  .modal-actions { display: flex; gap: 8px; justify-content: flex-end; margin-top: 14px; }

  .toast { position: fixed; bottom: 22px; left: 50%; transform: translate(-50%, 18px); background: #065f46; border: 1px solid #34d399; color: #ecfdf5; padding: 10px 20px; border-radius: 999px; font-size: 12.5px; font-weight: 700; opacity: 0; pointer-events: none; transition: .22s; z-index: 999; max-width: 92vw; text-align: center; }
  .toast.err { background: #881337; border-color: #fb7185; }
  .toast.show { opacity: 1; transform: translate(-50%, 0); }
  .err-msg { background: rgba(244,63,94,.18); border: 1px solid rgba(244,63,94,.4); color: #fecdd3; padding: 10px 13px; border-radius: 12px; font-size: 12.5px; margin-bottom: 14px; }
</style>
</head>
<body>

<!-- LOGIN WITH 3D ASCII CRIMSON EYE -->
<div id="loginView" class="login-wrap <?= $loggedInAdmin ? 'hidden' : '' ?>">
  <canvas id="eye-canvas" aria-label="Interactive 3D ASCII Crimson Eye"></canvas>
  <div class="login-vignette"></div>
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
        <input type="text" id="loginUser" class="ltr" placeholder="admin" required autocomplete="username">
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
      <button type="submit" id="loginBtn" class="btn btn-crimson" style="width:100%;padding:12px;margin-top:8px">ورود به پنل مدیریت</button>
    </form>
  </div>
</div>

<!-- MATDASH APP SHELL -->
<div id="appView" class="<?= $loggedInAdmin ? '' : 'hidden' ?>">
  <div class="sidebar-backdrop" id="sideBackdrop" onclick="toggleSidebar(false)"></div>
  <div class="layout">
    <div class="sidebar-shell" id="sidebar">
      <div class="icon-rail">
        <div class="rail-logo"><svg class="ico" viewBox="0 0 24 24"><polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"/></svg></div>
        <button class="rail-btn active" data-rail="dashboard" onclick="openTab('dashboard')" title="داشبورد"><svg class="ico" viewBox="0 0 24 24"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/></svg></button>
        <button class="rail-btn super-only" data-rail="panels" onclick="openTab('panels')" title="پنل‌های VPN"><svg class="ico" viewBox="0 0 24 24"><rect x="2" y="3" width="20" height="8" rx="2"/><rect x="2" y="13" width="20" height="8" rx="2"/></svg></button>
        <button class="rail-btn" data-rail="users" onclick="openTab('users')" title="کاربران"><svg class="ico" viewBox="0 0 24 24"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/></svg></button>
        <button class="rail-btn" data-rail="finance" onclick="openTab('finance')" title="مالی و پیامک"><svg class="ico" viewBox="0 0 24 24"><rect x="1" y="4" width="22" height="16" rx="2"/><line x1="1" y1="10" x2="23" y2="10"/></svg></button>
        <button class="rail-btn super-only" data-rail="settings" onclick="openTab('settings')" title="تنظیمات"><svg class="ico" viewBox="0 0 24 24"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 1 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4"/></svg></button>
        <div class="nav-spacer"></div>
        <div class="avatar-dot" id="railAvatar">A</div>
      </div>
      <aside class="sidebar-menu">
        <div class="brand-txt">
          <h2 id="sideBotName"><?= $botName ?></h2>
          <small id="sideAdminUser" class="ltr" style="text-align:right">admin</small>
        </div>
        <div class="nav-group">داشبورد</div>
        <button class="nav-btn active" data-tab="dashboard" onclick="openTab('dashboard')"><svg class="ico" viewBox="0 0 24 24"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/></svg><span>داشبورد اصلی</span></button>
        <button class="nav-btn super-only" data-tab="panels" onclick="openTab('panels')"><svg class="ico" viewBox="0 0 24 24"><rect x="2" y="3" width="20" height="8" rx="2"/><rect x="2" y="13" width="20" height="8" rx="2"/></svg><span>پنل‌های VPN</span></button>
        <button class="nav-btn super-only" data-tab="catalog" onclick="openTab('catalog')"><svg class="ico" viewBox="0 0 24 24"><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/></svg><span>محصولات و دسته‌ها</span></button>
        <div class="nav-group">مدیریت و مالی</div>
        <button class="nav-btn" data-tab="users" onclick="openTab('users')"><svg class="ico" viewBox="0 0 24 24"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/></svg><span>کاربران و سرویس‌ها</span></button>
        <button class="nav-btn" data-tab="finance" onclick="openTab('finance')"><svg class="ico" viewBox="0 0 24 24"><rect x="1" y="4" width="22" height="16" rx="2"/><line x1="1" y1="10" x2="23" y2="10"/></svg><span>مالی و پیامک</span><span class="nav-badge hidden" id="navPendingBadge">0</span></button>
        <button class="nav-btn super-only" data-tab="messaging" onclick="openTab('messaging')"><svg class="ico" viewBox="0 0 24 24"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg><span>پیام‌رسانی</span></button>
        <div class="nav-group">سیستم</div>
        <button class="nav-btn super-only" data-tab="settings" onclick="openTab('settings')"><svg class="ico" viewBox="0 0 24 24"><circle cx="12" cy="12" r="3"/><path d="M12 1v2M12 21v2M4.22 4.22l1.42 1.42M18.36 18.36l1.42 1.42M1 12h2M21 12h2M4.22 19.78l1.42-1.42M18.36 5.64l1.42-1.42"/></svg><span>تنظیمات و تخفیف</span></button>
        <button class="nav-btn" data-tab="account" onclick="openTab('account')"><svg class="ico" viewBox="0 0 24 24"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg><span>حساب و لینک اختصاصی</span></button>
        <div class="nav-spacer"></div>
        <button class="nav-btn" style="color:#fb7185" onclick="doLogout()"><svg class="ico" viewBox="0 0 24 24"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg><span>خروج</span></button>
      </aside>
    </div>

    <div class="content">
      <header class="topbar">
        <div class="topbar-right">
          <button class="icon-btn menu-toggle" onclick="toggleSidebar(true)" aria-label="منو"><svg class="ico" viewBox="0 0 24 24"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/></svg></button>
          <span style="font-weight:700;font-size:15px" id="topPageTitle">داشبورد اصلی</span>
          <div class="top-search">
            <svg class="ico ico-sm" viewBox="0 0 24 24"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
            <input id="topSearchInp" placeholder="جستجوی سریع کاربر یا سرویس..." onkeydown="if(event.key==='Enter'){userSearch.value=this.value;openTab('users');}">
          </div>
          <span class="live-pill"><span class="live-dot"></span>آنلاین</span>
        </div>
        <div class="topbar-left">
          <button class="icon-btn" onclick="refreshCurrentTab()" title="بروزرسانی"><svg class="ico ico-sm" viewBox="0 0 24 24"><polyline points="23 4 23 10 17 10"/><path d="M20.49 15a9 9 0 1 1-2.12-9.36L23 10"/></svg></button>
          <button class="icon-btn" onclick="toggleTheme()" title="تغییر تم"><svg class="ico ico-sm" viewBox="0 0 24 24"><circle cx="12" cy="12" r="5"/><line x1="12" y1="1" x2="12" y2="3"/><line x1="12" y1="21" x2="12" y2="23"/><line x1="1" y1="12" x2="3" y2="12"/><line x1="21" y1="12" x2="23" y2="12"/></svg></button>
          <button class="icon-btn" onclick="openTab('finance')" title="فیش‌های در انتظار"><svg class="ico ico-sm" viewBox="0 0 24 24"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg><span class="bell-dot hidden" id="bellBadge">0</span></button>
          <div class="avatar-dot" id="topAvatar" style="width:36px;height:36px;cursor:pointer" onclick="openTab('account')">A</div>
        </div>
      </header>

      <main class="main">
        <!-- TAB: DASHBOARD -->
        <section id="tab-dashboard" class="tab-sec">
          <div class="bento-top">
            <div class="hero-card">
              <div>
                <h2 id="heroWelcome">خوش آمدید!</h2>
                <div class="hero-sub" id="heroSub"><?= $botName ?> — آمار لحظه‌ای سیستم</div>
                <div class="hero-stats">
                  <div class="hero-stat"><div class="hv" id="hUsers">—</div><div class="hl">کل کاربران</div></div>
                  <div class="hero-stat"><div class="hv" id="hActive">—</div><div class="hl">سرویس‌های فعال</div></div>
                </div>
              </div>
              <svg class="hero-art" viewBox="0 0 120 120" fill="none">
                <circle cx="60" cy="60" r="52" fill="rgba(255,255,255,0.12)"/>
                <rect x="26" y="62" width="14" height="32" rx="4" fill="rgba(255,255,255,0.75)"/>
                <rect x="46" y="46" width="14" height="48" rx="4" fill="#fff"/>
                <rect x="66" y="34" width="14" height="60" rx="4" fill="rgba(255,255,255,0.88)"/>
                <rect x="86" y="52" width="14" height="42" rx="4" fill="rgba(255,255,255,0.65)"/>
                <path d="M28 52L50 38L72 26L94 40" stroke="#7dd3fc" stroke-width="3.5" stroke-linecap="round" stroke-linejoin="round"/>
                <circle cx="72" cy="26" r="5" fill="#fff"/>
              </svg>
            </div>
            <div class="kpi-trio">
              <div class="vkpi vkpi-rose">
                <div class="vkpi-ico" style="background:#f43f5e"><svg class="ico" viewBox="0 0 24 24"><line x1="12" y1="1" x2="12" y2="23"/><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/></svg></div>
                <div><div class="vkpi-val" id="kToday">—</div><div class="vkpi-lbl">فروش امروز</div><div class="vkpi-sub">تومان</div></div>
              </div>
              <div class="vkpi vkpi-violet">
                <div class="vkpi-ico" style="background:#8b5cf6"><svg class="ico" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg></div>
                <div><div class="vkpi-val" id="kPending">—</div><div class="vkpi-lbl">فیش در انتظار</div><div class="vkpi-sub" id="kPanelsSub">— پنل متصل</div></div>
              </div>
              <div class="vkpi vkpi-mint">
                <div class="vkpi-ico" style="background:#10b981"><svg class="ico" viewBox="0 0 24 24"><polyline points="23 6 13.5 15.5 8.5 10.5 1 18"/><polyline points="17 6 23 6 23 12"/></svg></div>
                <div><div class="vkpi-val" id="kMonth">—</div><div class="vkpi-lbl">فروش این ماه</div><div class="vkpi-sub">تومان</div></div>
              </div>
            </div>
          </div>

          <div class="bento-mid">
            <div class="card" style="margin-bottom:0">
              <div class="card-head">
                <h3>نمودار فروش ۷ روز اخیر</h3>
                <div class="seg-toggle">
                  <button type="button" class="seg-btn active" id="segRev" onclick="setChartMode('total')">درآمد (تومان)</button>
                  <button type="button" class="seg-btn" id="segCnt" onclick="setChartMode('count')">تعداد</button>
                </div>
              </div>
              <div class="area-wrap" id="areaChartBox"></div>
              <div class="chart-foot">
                <div class="cf-stats">
                  <div><div class="cf-val" id="cfWeek">—</div><div class="cf-lbl">جمع ۷ روز اخیر</div></div>
                  <div><div class="cf-val" style="color:var(--primary)" id="cfToday">—</div><div class="cf-lbl">فروش امروز</div></div>
                </div>
                <button class="btn btn-blue btn-pill btn-sm" onclick="openTab('finance')">مشاهده بخش مالی</button>
              </div>
            </div>

            <div class="card" style="margin-bottom:0">
              <div class="card-head"><h3>توزیع سرویس‌های فعال</h3></div>
              <div class="gauge-box">
                <svg class="gauge-svg" viewBox="0 0 220 120" id="gaugeSvg"></svg>
                <div class="gauge-total" id="gaugeTotal">—</div>
                <div class="gauge-pill">⚡️ سرویس فعال در سرورها</div>
                <div class="gauge-legend" id="gaugeLegend"></div>
              </div>
            </div>
          </div>

          <div class="card" style="margin-top:16px">
            <div class="card-head"><h3>آخرین تراکنش‌ها</h3></div>
            <div class="table-wrap"><table id="recentPayTbl"></table></div>
          </div>
        </section>

        <!-- TAB: PANELS -->
        <section id="tab-panels" class="tab-sec hidden">
          <div class="card">
            <div class="card-head"><h3 id="panelFormTitle">افزودن پنل جدید VPN</h3><button type="button" class="btn btn-ghost btn-sm" onclick="resetPanelForm()">فرم جدید</button></div>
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
              <div class="inline-row"><button type="submit" class="btn btn-blue">ذخیره پنل</button><button type="button" class="btn btn-ghost" onclick="resetPanelForm()">پاک کردن</button></div>
            </form>
          </div>
          <div class="card"><div class="card-head"><h3>لیست پنل‌های ثبت‌شده</h3></div><div class="table-wrap"><table id="panelsTbl"></table></div></div>
        </section>

        <!-- TAB: CATALOG -->
        <section id="tab-catalog" class="tab-sec hidden">
          <div class="card">
            <div class="card-head"><h3>دسته‌بندی‌ها</h3></div>
            <div class="inline-row" style="margin-bottom:12px"><input id="catRemark" class="inp" style="flex:1;min-width:180px" placeholder="نام دسته‌بندی جدید..."><button class="btn btn-blue" onclick="addCategory()">افزودن دسته</button></div>
            <div id="catList" class="inline-row"></div>
          </div>
          <div class="card">
            <div class="card-head"><h3 id="prodFormTitle">افزودن محصول جدید</h3><button type="button" class="btn btn-ghost btn-sm" onclick="resetProdForm()">فرم جدید</button></div>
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
              <div class="inline-row"><button type="submit" class="btn btn-blue">ذخیره محصول</button><button type="button" class="btn btn-ghost" onclick="resetProdForm()">پاک کردن</button></div>
            </form>
          </div>
          <div class="card"><div class="card-head"><h3>لیست محصولات</h3></div><div class="table-wrap"><table id="prodsTbl"></table></div></div>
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
          <div class="card"><div class="card-head"><h3>آخرین سرویس‌های ساخته‌شده</h3><span class="hint">۳۰ سرویس اخیر</span></div><div class="table-wrap"><table id="invTbl"></table></div></div>
        </section>

        <!-- TAB: FINANCE -->
        <section id="tab-finance" class="tab-sec hidden">
          <div class="card super-only">
            <div class="card-head"><h3>تایید خودکار پیامک بانک (SMS Auto-Verify)</h3></div>
            <div class="sms-hero">
              <div><div style="font-weight:700;margin-bottom:4px">وضعیت سیستم تایید خودکار</div><div id="smsStatusTxt"></div></div>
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
            <div class="field" style="margin-top:12px"><label>مهلت انقضای فاکتور پیامکی</label><div class="exp-pills" id="smsExpPills"></div></div>
            <div class="sms-log-box" id="smsLastLog"><span style="color:var(--muted)">هنوز پیامکی دریافت نشده است.</span></div>
          </div>
          <div class="card"><div class="card-head"><h3>فیش‌های در انتظار تایید دستی</h3></div><div class="table-wrap"><table id="pendingTbl"></table></div></div>
          <div class="card"><div class="card-head"><h3>آخرین تراکنش‌های مالی</h3></div><div class="table-wrap"><table id="finRecentTbl"></table></div></div>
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
              <button type="submit" class="btn btn-blue">ذخیره تنظیمات</button>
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
          <div class="card"><div class="card-head"><h3>ارسال پیام مستقیم به کاربر</h3></div><div class="field"><label>آیدی عددی کاربر</label><input id="dmUid" class="ltr" placeholder="123456789"></div><div class="field"><label>متن پیام (HTML مجاز است)</label><textarea id="dmMsg" rows="3"></textarea></div><button class="btn btn-blue" onclick="sendDm()">ارسال پیام</button></div>
          <div class="card"><div class="card-head"><h3>ارسال پیام همگانی به همه کاربران</h3></div><div class="field"><label>متن پیام همگانی</label><textarea id="bcMsg" rows="4"></textarea></div><button class="btn btn-mint" onclick="confirmBc()">ارسال به همه کاربران</button></div>
        </section>

        <!-- TAB: ACCOUNT -->
        <section id="tab-account" class="tab-sec hidden">
          <div class="card"><div class="card-head"><h3>لینک ورود مخفی و اختصاصی شما</h3></div><div class="inline-row"><input id="myLink" class="ltr mono inp" readonly style="flex:1;min-width:220px"><button class="btn btn-blue" onclick="copyVal(myLink.value,'لینک مخفی کپی شد')">کپی لینک</button><button class="btn btn-red" onclick="confirmRegenLink()">سوزاندن و ساخت لینک جدید</button></div><p style="font-size:12px;color:var(--muted);margin-top:10px">آدرس مستقیم <code>/webpanel/</code> برای همه خطای 404 برمی‌گرداند و فقط از طریق این لینک مخفی می‌توانید وارد شوید.</p></div>
          <div class="card">
            <div class="card-head"><h3>تغییر نام کاربری و رمز عبور</h3></div>
            <form id="credForm">
              <div class="form-grid">
                <div class="field"><label>رمز عبور فعلی *</label><input type="password" id="c_cur" class="ltr" required></div>
                <div class="field"><label>نام کاربری جدید *</label><input type="text" id="c_user" class="ltr" required></div>
                <div class="field"><label>رمز عبور جدید (اختیاری)</label><input type="password" id="c_new" class="ltr" placeholder="حداقل ۶ کاراکتر"></div>
              </div>
              <button type="submit" class="btn btn-blue">ذخیره اطلاعات ورود</button>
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
      <button type="button" class="btn btn-blue" id="modalOkBtn">تایید</button>
    </div>
  </div>
</div>
<div class="toast" id="toast"></div>

<script src="crimson-eye.js"></script>
<script>
let CSRF = <?= json_encode($csrfToken) ?>;
let ME = null;
let CURRENT_TAB = 'dashboard';
let PANELS_CACHE = [];
let PRODS_CACHE = [];
let DASH_CHART = [];
let CHART_MODE = 'total';
let MODAL_CB = null;

const TAB_TITLES = {
  dashboard: 'داشبورد اصلی', panels: 'مدیریت پنل‌های VPN', catalog: 'محصولات و دسته‌بندی‌ها',
  users: 'کاربران و آخرین سرویس‌ها', finance: 'مالی، کارت‌ها و پیامک بانک',
  settings: 'تنظیمات ربات و تخفیف', messaging: 'پیام‌رسانی', account: 'حساب و لینک اختصاصی'
};

function toast(msg, isErr = false) {
  const t = document.getElementById('toast');
  t.textContent = msg; t.className = 'toast' + (isErr ? ' err' : '') + ' show';
  clearTimeout(window._tt); window._tt = setTimeout(() => t.classList.remove('show'), 2900);
}
function copyVal(v, m) {
  if (!v) return toast('مقداری برای کپی وجود ندارد', true);
  if (navigator.clipboard && window.isSecureContext) navigator.clipboard.writeText(v).then(() => toast(m)).catch(() => fallbackCopy(v, m));
  else fallbackCopy(v, m);
}
function fallbackCopy(v, m) {
  const ta = document.createElement('textarea'); ta.value = v; ta.style.position = 'fixed'; ta.style.opacity = '0';
  document.body.appendChild(ta); ta.select();
  try { document.execCommand('copy'); toast(m); } catch (e) { toast('کپی ناموفق', true); }
  ta.remove();
}
function fmt(n) { return Number(n || 0).toLocaleString('en-US'); }
function esc(s) { return String(s ?? '').replace(/[&<>"']/g, c => ({ '&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;' }[c])); }
function togglePw(id) { const el = document.getElementById(id); el.type = el.type === 'password' ? 'text' : 'password'; }
function toggleSidebar(open) { document.getElementById('sidebar').classList.toggle('open', open); document.getElementById('sideBackdrop').classList.toggle('open', open); }
function toggleTheme() {
  const cur = document.documentElement.getAttribute('data-theme') === 'light' ? 'dark' : 'light';
  document.documentElement.setAttribute('data-theme', cur);
  try { localStorage.setItem('kb_wp_theme', cur); } catch (e) {}
}
function statusBadge(st) {
  const s = String(st || '').toLowerCase();
  const map = {
    paid:['تایید شده','pill-ok'], waiting:['در انتظار تایید','pill-warn'], unpaid:['پرداخت نشده','pill-info'],
    reject:['رد شده','pill-err'], expire:['منقضی','pill-err'], active:['فعال','pill-ok'],
    deactive:['غیرفعال','pill-err'], disabled:['غیرفعال','pill-err'], sendedwarn:['هشدار ارسال‌شده','pill-warn'],
    send_on_hold:['در انتظار اتصال','pill-info'], block:['مسدود','pill-err']
  };
  const m = map[s] || [st || '-', 'pill-info'];
  return `<span class="pill ${m[1]}">${esc(m[0])}</span>`;
}
function setPendingBadge(n) {
  ['navPendingBadge', 'bellBadge'].forEach(id => {
    const el = document.getElementById(id); if (!el) return;
    if (n > 0) { el.textContent = n; el.classList.remove('hidden'); } else el.classList.add('hidden');
  });
}
function openModal(title, desc, bodyHtml, okLabel, onOk, okClass = 'btn-blue') {
  modalTitle.textContent = title; modalDesc.textContent = desc; modalBody.innerHTML = bodyHtml || '';
  modalOkBtn.textContent = okLabel || 'تایید'; modalOkBtn.className = 'btn ' + okClass;
  MODAL_CB = onOk; modalBg.classList.remove('hidden');
}
function closeModal() { modalBg.classList.add('hidden'); MODAL_CB = null; }
modalOkBtn.addEventListener('click', () => { if (MODAL_CB) MODAL_CB(); });

async function api(action, body = null, params = null) {
  const qs = new URLSearchParams({ action });
  if (params && typeof params === 'object') Object.keys(params).forEach(k => { if (params[k] !== undefined && params[k] !== null) qs.set(k, String(params[k])); });
  const opts = { method: body !== null ? 'POST' : 'GET', headers: { 'X-CSRF-Token': CSRF } };
  if (body !== null) { opts.headers['Content-Type'] = 'application/json'; opts.body = JSON.stringify(body); }
  const r = await fetch('api.php?' + qs.toString(), opts);
  const d = await r.json().catch(() => ({ ok: false, error: 'پاسخ نامعتبر از سرور' }));
  if (r.status === 401 && action !== 'login') showLogin();
  return d;
}

function showLogin() {
  document.getElementById('appView').classList.add('hidden');
  document.getElementById('loginView').classList.remove('hidden');
  window.KashiEye?.start();
}

document.getElementById('loginForm').addEventListener('submit', async e => {
  e.preventDefault();
  const errEl = document.getElementById('loginErr'); errEl.classList.add('hidden');
  loginBtn.disabled = true; loginBtn.textContent = 'در حال ورود...';
  const d = await api('login', { username: loginUser.value.trim(), password: loginPass.value });
  loginBtn.disabled = false; loginBtn.textContent = 'ورود به پنل مدیریت';
  if (!d.ok) {
    errEl.textContent = d.error || 'ورود ناموفق'; errEl.classList.remove('hidden');
    window.KashiEye?.poke(); window.KashiEye?.glitch();
    return;
  }
  CSRF = d.csrf; loginPass.value = '';
  await initApp();
});
async function doLogout() { await api('logout', {}); showLogin(); }

async function initApp() {
  const d = await api('me');
  if (!d.ok) { showLogin(); return; }
  window.KashiEye?.stop();
  CSRF = d.csrf; ME = d.admin;
  document.getElementById('loginView').classList.add('hidden');
  document.getElementById('appView').classList.remove('hidden');
  document.getElementById('sideBotName').textContent = d.bot_name;
  document.getElementById('sideAdminUser').textContent = ME.username + ' · ' + (ME.rule === 'administrator' ? 'ادمین کل' : ME.rule);
  document.getElementById('heroWelcome').textContent = 'خوش آمدید، ' + ME.username + '!';
  document.getElementById('heroSub').textContent = d.bot_name + ' — آمار لحظه‌ای سیستم';
  const ini = (ME.username || 'A').charAt(0).toUpperCase();
  document.getElementById('railAvatar').textContent = ini;
  document.getElementById('topAvatar').textContent = ini;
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
  document.querySelectorAll('.rail-btn[data-rail]').forEach(b => b.classList.toggle('active', b.dataset.rail === name));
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

function setChartMode(mode) {
  CHART_MODE = mode;
  segRev.classList.toggle('active', mode === 'total');
  segCnt.classList.toggle('active', mode === 'count');
  renderAreaChart();
}

function renderAreaChart() {
  const data = DASH_CHART || [];
  if (!data.length) { areaChartBox.innerHTML = '<div style="text-align:center;color:var(--muted);padding:40px">داده‌ای موجود نیست</div>'; return; }
  const vals = data.map(d => Number(CHART_MODE === 'total' ? d.total : (d.count || 0)));
  const maxV = Math.max(1, ...vals);
  const W = 620, H = 195, px = 28, py = 22, bw = W - px * 2, bh = H - py - 32;
  const pts = vals.map((v, i) => ({ x: px + (i / Math.max(1, vals.length - 1)) * bw, y: py + bh - (v / maxV) * bh, v, day: data[i].day }));
  let lineD = `M ${pts[0].x} ${pts[0].y}`;
  for (let i = 1; i < pts.length; i++) {
    const cx = (pts[i - 1].x + pts[i].x) / 2;
    lineD += ` C ${cx} ${pts[i - 1].y}, ${cx} ${pts[i].y}, ${pts[i].x} ${pts[i].y}`;
  }
  const areaD = `${lineD} L ${pts[pts.length - 1].x} ${py + bh} L ${pts[0].x} ${py + bh} Z`;
  const grid = [0, 0.33, 0.66, 1].map(f => `<line x1="${px}" y1="${py + bh * f}" x2="${W - px}" y2="${py + bh * f}" stroke="rgba(148,163,184,.14)" stroke-dasharray="4 4"/>`).join('');
  const dots = pts.map(p => `<g><circle cx="${p.x}" cy="${p.y}" r="4.5" fill="#00a1ff" stroke="#1b2538" stroke-width="2"><title>${esc(p.day)}: ${fmt(p.v)} ${CHART_MODE === 'total' ? 'تومان' : 'تراکنش'}</title></circle><text x="${p.x}" y="${H - 8}" text-anchor="middle" fill="#8b9bb4" font-size="11">${esc(p.day)}</text></g>`).join('');
  areaChartBox.innerHTML = `<svg viewBox="0 0 ${W} ${H}" preserveAspectRatio="none">
    <defs><linearGradient id="ag" x1="0" y1="0" x2="0" y2="1"><stop offset="0%" stop-color="#00a1ff" stop-opacity="0.38"/><stop offset="100%" stop-color="#00a1ff" stop-opacity="0.02"/></linearGradient></defs>
    ${grid}<path d="${areaD}" fill="url(#ag)"/><path d="${lineD}" fill="none" stroke="#00a1ff" stroke-width="3" stroke-linecap="round"/>${dots}
  </svg>`;
}

function renderGauge(breakdown, totalActive) {
  const colors = ['#00a1ff', '#8b5cf6', '#10b981', '#f43f5e'];
  const list = (breakdown && breakdown.length) ? breakdown : [{ name: 'بدون سرویس', cnt: 0 }];
  const sum = Math.max(1, list.reduce((a, b) => a + Number(b.cnt || 0), 0));
  const r = 82, cx = 110, cy = 104, semi = Math.PI * r;
  let offset = 0;
  const segs = list.map((it, idx) => {
    const val = Number(it.cnt || 0);
    const len = breakdown && breakdown.length ? Math.max(6, (val / sum) * semi) : semi;
    const s = `<path d="M ${cx - r} ${cy} A ${r} ${r} 0 0 1 ${cx + r} ${cy}" fill="none" stroke="${breakdown && breakdown.length ? colors[idx % 4] : 'rgba(148,163,184,.2)'}" stroke-width="18" stroke-linecap="round" stroke-dasharray="${len} ${semi * 2}" stroke-dashoffset="${-offset}"/>`;
    offset += len + 4;
    return s;
  }).join('');
  gaugeSvg.innerHTML = `<path d="M ${cx - r} ${cy} A ${r} ${r} 0 0 1 ${cx + r} ${cy}" fill="none" stroke="rgba(148,163,184,.12)" stroke-width="18" stroke-linecap="round"/>${segs}`;
  gaugeTotal.textContent = fmt(totalActive || 0);
  gaugeLegend.innerHTML = list.map((it, idx) => {
    const pct = breakdown && breakdown.length ? Math.round((Number(it.cnt || 0) / sum) * 100) : 0;
    return `<div class="gl-item"><span class="gl-dot" style="background:${colors[idx % 4]}"></span><span class="gl-name">${esc(it.name)}</span><span class="gl-pct">${pct}%</span></div>`;
  }).join('');
}

async function loadDashboard() {
  const d = await api('dashboard');
  if (!d.ok) return toast(d.error || 'خطا در دریافت داشبورد', true);
  const s = d.stats;
  setPendingBadge(s.pending || 0);
  hUsers.textContent = fmt(s.users);
  hActive.textContent = fmt(s.active);
  kToday.textContent = fmt(s.today);
  kPending.textContent = fmt(s.pending);
  kPanelsSub.textContent = fmt(s.panels) + ' پنل متصل';
  kMonth.textContent = fmt(s.month);
  cfWeek.textContent = fmt(s.week || 0) + ' ت';
  cfToday.textContent = fmt(s.today || 0) + ' ت';
  DASH_CHART = d.chart || [];
  renderAreaChart();
  renderGauge(d.breakdown || [], s.active);
  recentPayTbl.innerHTML = '<thead><tr><th>کد فاکتور</th><th>کاربر</th><th>مبلغ (تومان)</th><th>وضعیت</th><th>روش پرداخت</th><th>زمان</th></tr></thead><tbody>' +
    (d.recent.length ? d.recent.map(r => `<tr><td class="ltr mono">${esc(r.id_order)}</td><td class="ltr mono">${esc(r.id_user)}</td><td class="ltr">${fmt(r.price)}</td><td>${statusBadge(r.payment_Status)}</td><td>${esc(r.Payment_Method)}</td><td class="ltr mono">${esc(r.time)}</td></tr>`).join('') : '<tr><td colspan="6" class="empty-cell">تراکنشی ثبت نشده است</td></tr>') + '</tbody>';
}

async function loadPanels() {
  const d = await api('panels_list'); if (!d.ok) return toast(d.error || 'خطا', true);
  PANELS_CACHE = d.panels; p_type.innerHTML = d.types.map(t => `<option value="${esc(t.id)}">${esc(t.label)}</option>`).join('');
  panelsTbl.innerHTML = '<thead><tr><th>نام</th><th>نوع</th><th>آدرس</th><th>وضعیت</th><th>عملیات</th></tr></thead><tbody>' +
    (d.panels.length ? d.panels.map(p => `<tr><td><strong>${esc(p.name_panel)}</strong></td><td><span class="pill pill-info mono">${esc(p.type)}</span></td><td class="ltr mono">${esc(p.url_panel)}</td><td>${statusBadge(p.status)}</td><td><div class="inline-row"><button class="btn btn-blue btn-sm" onclick="testPanel(${p.id})">تست</button><button class="btn btn-ghost btn-sm" onclick="editPanel(${p.id})">ویرایش</button><button class="btn btn-amber btn-sm" onclick="togglePanel(${p.id})">${p.status === 'active' ? 'غیرفعال' : 'فعال'}</button><button class="btn btn-red btn-sm" onclick="delPanel(${p.id})">حذف</button></div></td></tr>`).join('') : '<tr><td colspan="5" class="empty-cell">هیچ پنلی ثبت نشده است</td></tr>') + '</tbody>';
}
function resetPanelForm() { panelForm.reset(); p_id.value = 0; panelFormTitle.textContent = 'افزودن پنل جدید VPN'; }
function editPanel(id) {
  const p = PANELS_CACHE.find(x => +x.id === +id); if (!p) return;
  p_id.value = p.id; p_name.value = p.name_panel || ''; p_type.value = p.type || 'marzban'; p_url.value = p.url_panel || '';
  p_user.value = p.username_panel || ''; p_pass.value = ''; p_inbound.value = p.inboundid || '1'; p_subx.value = p.linksubx || '';
  p_tvol.value = p.val_usertest || '100'; p_ttime.value = p.time_usertest || '1'; p_status.value = p.status || 'active';
  panelFormTitle.textContent = 'ویرایش پنل: ' + p.name_panel; window.scrollTo({ top: 0, behavior: 'smooth' });
}
panelForm.addEventListener('submit', async e => {
  e.preventDefault();
  const d = await api('panel_save', { id: +p_id.value, name_panel: p_name.value, type: p_type.value, url_panel: p_url.value, username_panel: p_user.value, password_panel: p_pass.value, inboundid: p_inbound.value, linksubx: p_subx.value, val_usertest: p_tvol.value, time_usertest: p_ttime.value, status: p_status.value });
  if (!d.ok) return toast(d.error, true); toast('پنل ذخیره و اعمال شد'); resetPanelForm(); loadPanels();
});
async function togglePanel(id) { const d = await api('panel_toggle', { id }); if (d.ok) { toast('وضعیت تغییر کرد'); loadPanels(); } else toast(d.error, true); }
function delPanel(id) { openModal('حذف پنل VPN', 'آیا از حذف کامل این پنل مطمئن هستید؟', '', 'بله، حذف شود', async () => { closeModal(); const d = await api('panel_delete', { id }); if (d.ok) { toast('پنل حذف شد'); loadPanels(); } else toast(d.error, true); }, 'btn-red'); }
async function testPanel(id) { toast('در حال تست اتصال...'); const d = await api('panel_test', { id }); toast((d.reachable ? 'متصل: ' : 'خطا: ') + (d.message || ''), !d.reachable); }

async function loadCatalog() {
  const d = await api('catalog_list'); if (!d.ok) return toast(d.error || 'خطا', true);
  PRODS_CACHE = d.products;
  catList.innerHTML = d.categories.map(c => `<span class="pill pill-ok" style="font-size:12px;padding:6px 12px">${esc(c.remark)} <button onclick="delCat(${c.id})" style="background:none;border:none;color:#fb7185;cursor:pointer;margin-right:4px">✕</button></span>`).join('') || '<span style="color:var(--muted)">دسته‌بندی ثبت نشده</span>';
  pr_loc.innerHTML = d.panels.map(p => `<option value="${esc(p.name_panel)}">${esc(p.name_panel)}</option>`).join('');
  pr_cat.innerHTML = '<option value="">بدون دسته</option>' + d.categories.map(c => `<option value="${esc(c.remark)}">${esc(c.remark)}</option>`).join('');
  prodsTbl.innerHTML = '<thead><tr><th>نام</th><th>قیمت (تومان)</th><th>حجم / مدت</th><th>پنل</th><th>وضعیت</th><th>عملیات</th></tr></thead><tbody>' +
    (d.products.length ? d.products.map(p => `<tr><td><strong>${esc(p.name_product)}</strong></td><td class="ltr">${fmt(p.price_product)}</td><td>${esc(p.Volume_constraint)} GB · ${esc(p.Service_time)} روز</td><td>${esc(p.Location)}</td><td>${statusBadge(p.status_product)}</td><td><div class="inline-row"><button class="btn btn-ghost btn-sm" onclick="editProd(${p.id})">ویرایش</button><button class="btn btn-red btn-sm" onclick="delProd(${p.id})">حذف</button></div></td></tr>`).join('') : '<tr><td colspan="6" class="empty-cell">محصولی ثبت نشده است</td></tr>') + '</tbody>';
}
async function addCategory() { const d = await api('category_save', { remark: catRemark.value }); if (d.ok) { catRemark.value = ''; toast('اضافه شد'); loadCatalog(); } else toast(d.error, true); }
async function delCat(id) { const d = await api('category_delete', { id }); if (d.ok) { toast('حذف شد'); loadCatalog(); } else toast(d.error, true); }
function resetProdForm() { prodForm.reset(); pr_id.value = 0; prodFormTitle.textContent = 'افزودن محصول جدید'; }
function editProd(id) {
  const p = PRODS_CACHE.find(x => +x.id === +id); if (!p) return;
  pr_id.value = p.id; pr_name.value = p.name_product || ''; pr_price.value = p.price_product || '0'; pr_vol.value = p.Volume_constraint || '0';
  pr_time.value = p.Service_time || '30'; pr_loc.value = p.Location || ''; pr_cat.value = p.category || ''; pr_ip.value = p.limit_ip || 0; pr_status.value = p.status_product || 'active';
  prodFormTitle.textContent = 'ویرایش محصول: ' + p.name_product; window.scrollTo({ top: 0, behavior: 'smooth' });
}
prodForm.addEventListener('submit', async e => {
  e.preventDefault();
  const d = await api('product_save', { id: +pr_id.value, name_product: pr_name.value, price_product: pr_price.value, Volume_constraint: pr_vol.value, Service_time: pr_time.value, Location: pr_loc.value, category: pr_cat.value, limit_ip: +pr_ip.value, status_product: pr_status.value });
  if (!d.ok) return toast(d.error, true); toast('محصول ذخیره شد'); resetProdForm(); loadCatalog();
});
function delProd(id) { openModal('حذف محصول', 'این محصول از لیست فروش حذف شود؟', '', 'حذف محصول', async () => { closeModal(); const d = await api('product_delete', { id }); if (d.ok) { toast('حذف شد'); loadCatalog(); } else toast(d.error, true); }, 'btn-red'); }

async function loadUsers() {
  const q = userSearch.value.trim();
  const [uRes, iRes] = await Promise.all([api('users_list', null, { q }), api('invoices_list', null, { q })]);
  if (!uRes.ok) toast(uRes.error || 'خطا در دریافت کاربران', true);
  else usersTbl.innerHTML = '<thead><tr><th>آیدی</th><th>یوزرنیم</th><th>موجودی (تومان)</th><th>وضعیت</th><th>عملیات</th></tr></thead><tbody>' +
    (uRes.users.length ? uRes.users.map(u => `<tr><td class="ltr mono">${esc(u.id)}</td><td class="ltr">${esc(u.username || '-')}</td><td class="ltr">${fmt(u.Balance)}</td><td>${statusBadge(u.User_Status === 'block' ? 'block' : 'active')}</td><td><div class="inline-row"><button class="btn btn-mint btn-sm" onclick="openWalletModal('${esc(u.id)}')">موجودی</button><button class="btn btn-red btn-sm" onclick="banUser('${esc(u.id)}')">${u.User_Status === 'block' ? 'رفع مسدودی' : 'مسدود'}</button></div></td></tr>`).join('') : '<tr><td colspan="5" class="empty-cell">کاربری یافت نشد</td></tr>') + '</tbody>';
  if (!iRes.ok) { toast(iRes.error || 'خطا در دریافت سرویس‌ها', true); invTbl.innerHTML = `<tbody><tr><td class="empty-cell">${esc(iRes.error || 'خطا')}</td></tr></tbody>`; }
  else invTbl.innerHTML = '<thead><tr><th>سرویس</th><th>کاربر</th><th>پنل</th><th>محصول</th><th>حجم / مدت</th><th>مبلغ</th><th>تاریخ</th><th>وضعیت</th></tr></thead><tbody>' +
    (iRes.invoices.length ? iRes.invoices.map(i => `<tr><td class="ltr mono">${esc(i.username)}</td><td class="ltr mono">${esc(i.id_user)}</td><td>${esc(i.Service_location)}</td><td>${esc(i.name_product)}</td><td>${esc(i.Volume || '-')} GB · ${esc(i.Service_time || '-')} روز</td><td class="ltr">${fmt(i.price_product)}</td><td class="ltr mono">${esc(i.time_formatted || i.time_sell || '-')}</td><td>${statusBadge(i.Status)}</td></tr>`).join('') : '<tr><td colspan="8" class="empty-cell">سرویسی ثبت نشده است</td></tr>') + '</tbody>';
}
function openWalletModal(uid) {
  openModal('تغییر موجودی کاربر', 'شناسه: ' + uid + ' (برای کسر عدد منفی وارد کنید)', '<div class="field"><label>مبلغ (تومان)</label><input id="mWalletAmt" type="number" class="ltr" placeholder="50000"></div>', 'اعمال تغییر', async () => {
    const amt = parseInt(document.getElementById('mWalletAmt').value, 10); if (!amt) return toast('مبلغ معتبر نیست', true);
    closeModal(); const d = await api('user_wallet', { user_id: uid, amount: amt }); if (d.ok) { toast('موجودی بروزرسانی شد'); loadUsers(); } else toast(d.error, true);
  });
}
async function banUser(uid) { const d = await api('user_ban', { user_id: uid }); if (d.ok) { toast('وضعیت کاربر تغییر کرد'); loadUsers(); } else toast(d.error, true); }

async function loadFinance() {
  const d = await api('finance_data'); if (!d.ok) return toast(d.error || 'خطا', true);
  setPendingBadge((d.pending || []).length);
  if (document.getElementById('smsStatusTxt')) {
    smsStatusTxt.innerHTML = d.sms_enabled ? '<span class="pill pill-ok">روشن — مینی‌اپ تایید خودکار فعال</span>' : '<span class="pill pill-err">خاموش — فقط فیش دستی</span>';
    smsToggleBtn.textContent = d.sms_enabled ? 'خاموش کردن' : 'روشن کردن';
    smsToggleBtn.className = 'btn btn-sm ' + (d.sms_enabled ? 'btn-red' : 'btn-mint');
    smsUrlBox.value = d.sms_url || '';
    const expMin = Number(d.sms_expire_min || 15);
    smsExpPills.innerHTML = [5, 10, 15, 30, 60].map(m => `<button type="button" class="btn btn-sm btn-pill ${expMin === m ? 'btn-blue' : 'btn-ghost'}" onclick="saveSmsExpire(${m})">${m} دقیقه</button>`).join('');
    if (d.sms_log_parsed) {
      const p = d.sms_log_parsed; const stCls = p.status === 'confirmed' ? 'pill-ok' : (p.status === 'no_match' ? 'pill-warn' : 'pill-info');
      smsLastLog.innerHTML = `<span>آخرین پیامک: <strong>${esc(p.detail || '')}</strong></span><span class="pill ${stCls} ltr mono">${esc(p.time || '')}</span>`;
    } else if (d.sms_log) smsLastLog.textContent = 'آخرین لاگ: ' + d.sms_log;
    else smsLastLog.innerHTML = '<span style="color:var(--muted)">هنوز پیامکی دریافت نشده است.</span>';
  }
  pendingTbl.innerHTML = '<thead><tr><th>کد فاکتور</th><th>کاربر</th><th>مبلغ</th><th>زمان</th><th>عملیات</th></tr></thead><tbody>' +
    (d.pending.length ? d.pending.map(p => `<tr><td class="ltr mono">${esc(p.id_order)}</td><td class="ltr mono">${esc(p.id_user)}</td><td class="ltr">${fmt(p.price)}</td><td class="ltr mono">${esc(p.time)}</td><td><div class="inline-row"><button class="btn btn-mint btn-sm" onclick="approveRcpt('${esc(p.id_order)}')">تایید</button><button class="btn btn-red btn-sm" onclick="rejectRcpt('${esc(p.id_order)}')">رد</button></div></td></tr>`).join('') : '<tr><td colspan="5" class="empty-cell">فیش در انتظاری وجود ندارد</td></tr>') + '</tbody>';
  finRecentTbl.innerHTML = '<thead><tr><th>کد فاکتور</th><th>کاربر</th><th>مبلغ</th><th>وضعیت</th><th>روش</th><th>زمان</th></tr></thead><tbody>' +
    ((d.recent || []).length ? d.recent.map(r => `<tr><td class="ltr mono">${esc(r.id_order)}</td><td class="ltr mono">${esc(r.id_user)}</td><td class="ltr">${fmt(r.price)}</td><td>${statusBadge(r.payment_Status)}</td><td>${esc(r.Payment_Method)}</td><td class="ltr mono">${esc(r.time)}</td></tr>`).join('') : '<tr><td colspan="6" class="empty-cell">تراکنشی ثبت نشده است</td></tr>') + '</tbody>';
  if (document.getElementById('cardsTbl')) cardsTbl.innerHTML = '<thead><tr><th>شماره کارت</th><th>به نام</th><th>عملیات</th></tr></thead><tbody>' +
    (d.cards.length ? d.cards.map(c => `<tr><td class="ltr mono">${esc(c.cardnumber)}</td><td>${esc(c.namecard)}</td><td><button class="btn btn-red btn-sm" onclick="delCard('${esc(c.cardnumber)}')">حذف</button></td></tr>`).join('') : '<tr><td colspan="3" class="empty-cell">کارتی ثبت نشده است</td></tr>') + '</tbody>';
}
async function toggleSms() { const d = await api('sms_toggle', {}); if (d.ok) { toast('وضعیت تغییر کرد'); loadFinance(); } else toast(d.error, true); }
async function saveSmsExpire(m) { const d = await api('sms_expire_save', { minutes: m }); if (d.ok) { toast('مهلت انقضا روی ' + m + ' دقیقه تنظیم شد'); loadFinance(); } else toast(d.error, true); }
function confirmRegenSms() { openModal('تغییر کلید امنیتی وب‌هوک', 'لینک قبلی از کار می‌افتد و باید در SMS Forwarder جایگزین شود.', '', 'تولید کلید جدید', async () => { closeModal(); const d = await api('sms_regen_secret', {}); if (d.ok) { toast('کلید جدید تولید شد'); loadFinance(); } else toast(d.error, true); }, 'btn-amber'); }
async function addCard() { const d = await api('card_add', { cardnumber: cardNum.value, namecard: cardName.value }); if (d.ok) { cardNum.value = ''; cardName.value = ''; toast('کارت ثبت شد'); loadFinance(); } else toast(d.error, true); }
async function delCard(n) { const d = await api('card_delete', { cardnumber: n }); if (d.ok) { toast('حذف شد'); loadFinance(); } else toast(d.error, true); }
function approveRcpt(o) { openModal('تایید و تحویل فاکتور', 'فاکتور ' + o + ' تایید و ارسال شود؟', '', 'تایید و تحویل', async () => { closeModal(); const d = await api('receipt_approve', { id_order: o }); if (d.ok) { toast('تایید و ارسال شد'); loadFinance(); } else toast(d.error, true); }, 'btn-mint'); }
function rejectRcpt(o) { openModal('رد فیش واریزی', 'آیا از رد فاکتور ' + o + ' مطمئن هستید؟', '', 'رد فاکتور', async () => { closeModal(); const d = await api('receipt_reject', { id_order: o }); if (d.ok) { toast('رد شد'); loadFinance(); } else toast(d.error, true); }, 'btn-red'); }

async function loadSettings() {
  const d = await api('settings_get'); if (!d.ok) return toast(d.error || 'خطا', true);
  Object.keys(d.settings).forEach(k => { const el = document.getElementById('s_' + k); if (el) el.value = d.settings[k]; });
  chTbl.innerHTML = '<thead><tr><th>کانال</th><th>عنوان</th><th>عملیات</th></tr></thead><tbody>' + (d.channels.length ? d.channels.map(c => `<tr><td class="ltr mono">${esc(c.link)}</td><td>${esc(c.remark)}</td><td><button class="btn btn-red btn-sm" onclick="delCh('${esc(c.link)}')">حذف</button></td></tr>`).join('') : '<tr><td colspan="3" class="empty-cell">کانالی ثبت نشده</td></tr>') + '</tbody>';
  dcTbl.innerHTML = '<thead><tr><th>کد</th><th>درصد</th><th>مصرف</th><th>عملیات</th></tr></thead><tbody>' + (d.discounts.length ? d.discounts.map(x => `<tr><td class="ltr mono">${esc(x.codeDiscount)}</td><td>${esc(x.price)}%</td><td>${esc(x.usedDiscount)} / ${esc(x.limitDiscount)}</td><td><button class="btn btn-red btn-sm" onclick="delDc(${x.id})">حذف</button></td></tr>`).join('') : '<tr><td colspan="4" class="empty-cell">کد تخفیفی ثبت نشده</td></tr>') + '</tbody>';
}
settingsForm.addEventListener('submit', async e => {
  e.preventDefault();
  const d = await api('settings_save', { Bot_Status: s_Bot_Status.value, inlinebtnmain: s_inlinebtnmain.value, roll_Status: s_roll_Status.value, Channel_Report: s_Channel_Report.value, id_support: s_id_support.value, miniapp_title: s_miniapp_title.value, miniapp_subtitle: s_miniapp_subtitle.value, miniapp_color: s_miniapp_color.value });
  if (d.ok) toast('تنظیمات ذخیره شد'); else toast(d.error, true);
});
async function addChannel() { const d = await api('channel_add', { link: chLink.value, remark: chRemark.value, linkjoin: chJoin.value }); if (d.ok) { chLink.value = ''; chRemark.value = ''; chJoin.value = ''; toast('اضافه شد'); loadSettings(); } else toast(d.error, true); }
async function delCh(link) { const d = await api('channel_delete', { link }); if (d.ok) { toast('حذف شد'); loadSettings(); } else toast(d.error, true); }
async function addDiscount() { const d = await api('discount_add', { code: dcCode.value, percent: +dcPct.value, limit: +dcLim.value }); if (d.ok) { dcCode.value = ''; dcPct.value = ''; toast('ساخته شد'); loadSettings(); } else toast(d.error, true); }
async function delDc(id) { const d = await api('discount_delete', { id }); if (d.ok) { toast('حذف شد'); loadSettings(); } else toast(d.error, true); }

async function sendDm() { const d = await api('send_dm', { user_id: dmUid.value, message: dmMsg.value }); if (d.ok) { dmMsg.value = ''; toast('پیام ارسال شد'); } else toast(d.error, true); }
function confirmBc() { if (!bcMsg.value.trim()) return toast('متن پیام خالی است', true); openModal('ارسال پیام همگانی', 'این پیام به تمام کاربران فعال ارسال شود؟', '', 'ارسال به همه', async () => { closeModal(); toast('در حال ارسال...'); const d = await api('send_broadcast', { message: bcMsg.value }); if (d.ok) { bcMsg.value = ''; toast(`ارسال موفق به ${d.sent} از ${d.total}`); } else toast(d.error, true); }, 'btn-mint'); }

function confirmRegenLink() {
  openModal('تغییر لینک مخفی پنل وب', 'لینک قبلی بلافاصله باطل می‌شود و دیگر باز نخواهد شد. لینک جدید تولید شود؟', '', 'بله، لینک جدید بساز', async () => {
    closeModal();
    const d = await api('regen_secret_link', {});
    if (!d.ok) return toast(d.error || 'خطا', true);
    myLink.value = d.link;
    try { history.replaceState(null, '', d.link); } catch (e) {}
    toast('لینک مخفی جدید ساخته شد و قبلی باطل گردید');
  }, 'btn-red');
}

credForm.addEventListener('submit', async e => {
  e.preventDefault();
  const d = await api('change_credentials', { current_password: c_cur.value, new_username: c_user.value.trim(), new_password: c_new.value });
  if (!d.ok) return toast(d.error, true); c_cur.value = ''; c_new.value = ''; myLink.value = d.link;
  sideAdminUser.textContent = d.username + ' · ' + (ME.rule === 'administrator' ? 'ادمین کل' : ME.rule);
  toast('اطلاعات ورود بروزرسانی شد');
});

<?php if ($loggedInAdmin): ?>initApp();<?php endif; ?>
</script>
</body>
</html>
