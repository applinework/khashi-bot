<?php
/**
 * KashiBot Web Admin Panel — JSON API
 * All mutations apply immediately to MySQL, clear select cache, and report to Channel_Report.
 */

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

require_once __DIR__ . '/auth.php';

function wp_json(array $data, int $code = 200): void
{
    http_response_code($code);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function wp_body(): array
{
    $raw = file_get_contents('php://input') ?: '';
    $d = json_decode($raw, true);
    if (is_array($d)) {
        return $d;
    }
    return is_array($_POST) ? $_POST : [];
}

function wp_has_col(PDO $pdo, string $table, string $col): bool
{
    static $cache = [];
    $allowed = ['payment_report', 'marzban_panel', 'product', 'category', 'channels', 'discountsell', 'invoice', 'user', 'card_number', 'admin'];
    if (!in_array($table, $allowed, true)) {
        return false;
    }
    $key = $table . '.' . $col;
    if (array_key_exists($key, $cache)) {
        return $cache[$key];
    }
    try {
        $st = $pdo->prepare("SHOW COLUMNS FROM `{$table}` LIKE ?");
        $st->execute([$col]);
        $cache[$key] = (bool) $st->fetch(PDO::FETCH_ASSOC);
    } catch (Throwable $e) {
        $cache[$key] = false;
    }
    return $cache[$key];
}

function wp_clean_domain(): string
{
    global $domainhosts;
    $raw = rtrim((string) ($domainhosts ?? ($_SERVER['HTTP_HOST'] ?? '')), '/');
    return (string) preg_replace('#^https?://#i', '', $raw);
}

$action = trim((string) ($_GET['action'] ?? $_POST['action'] ?? ''));
$method = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));

// Stealth gate: block all API access (including login) unless session passed the secret URL
if (!wp_gate_allowed(trim((string) ($_GET['k'] ?? '')))) {
    wp_json(['ok' => false, 'error' => 'Not Found'], 404);
}

// Require CSRF for all POST actions except login
if ($method === 'POST' && $action !== 'login') {
    $csrf = (string) ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    if (!wp_verify_csrf($csrf)) {
        wp_json(['ok' => false, 'error' => 'نشست امنیتی منقضی شده است؛ صفحه را رفرش کنید.'], 403);
    }
}

try {
    // ── AUTH ──
    if ($action === 'login' && $method === 'POST') {
        $b = wp_body();
        $res = wp_login((string) ($b['username'] ?? ''), (string) ($b['password'] ?? ''));
        wp_json($res, $res['ok'] ? 200 : 401);
    }

    if ($action === 'logout' && $method === 'POST') {
        $_SESSION = [];
        @session_destroy();
        wp_json(['ok' => true]);
    }

    if ($action === 'me') {
        $admin = wp_require_admin(false);
        $botName = function_exists('khashiAutoBotDisplayName') ? khashiAutoBotDisplayName() : 'KashiBot';
        $pendingCount = 0;
        try {
            $pendingCount = (int) $pdo->query("SELECT COUNT(*) FROM payment_report WHERE payment_Status = 'waiting'")->fetchColumn();
        } catch (Throwable $e) {
            $pendingCount = 0;
        }
        wp_json([
            'ok'       => true,
            'csrf'     => wp_csrf_token(),
            'bot_name' => $botName,
            'domain'   => wp_clean_domain(),
            'pending'  => $pendingCount,
            'admin'    => [
                'id_admin' => (string) $admin['id_admin'],
                'username' => (string) $admin['username'],
                'rule'     => (string) ($admin['rule'] ?? 'administrator'),
                'link'     => wp_admin_link((string) $admin['username']),
            ],
        ]);
    }

    if ($action === 'change_credentials' && $method === 'POST') {
        $admin = wp_require_admin(false);
        $b = wp_body();
        $curPass = (string) ($b['current_password'] ?? '');
        $newUser = trim((string) ($b['new_username'] ?? ''));
        $newPass = (string) ($b['new_password'] ?? '');

        if (!wp_verify_password($curPass, (string) $admin['password'], (string) $admin['id_admin'])) {
            wp_json(['ok' => false, 'error' => 'رمز عبور فعلی اشتباه است.'], 400);
        }
        if ($newUser === '' || !preg_match('/^[A-Za-z0-9_.-]{3,40}$/', $newUser)) {
            wp_json(['ok' => false, 'error' => 'نام کاربری باید بین ۳ تا ۴۰ کاراکتر انگلیسی، عدد یا _ باشد.'], 400);
        }
        $chk = $pdo->prepare('SELECT id_admin FROM admin WHERE username = ? AND id_admin != ? LIMIT 1');
        $chk->execute([$newUser, $admin['id_admin']]);
        if ($chk->fetchColumn()) {
            wp_json(['ok' => false, 'error' => 'این نام کاربری قبلاً ثبت شده است.'], 400);
        }
        if ($newPass !== '' && strlen($newPass) < 6) {
            wp_json(['ok' => false, 'error' => 'رمز عبور جدید باید حداقل ۶ کاراکتر باشد.'], 400);
        }

        if ($newPass !== '') {
            $hash = password_hash($newPass, PASSWORD_BCRYPT);
            $pdo->prepare('UPDATE admin SET username = ?, password = ? WHERE id_admin = ?')->execute([$newUser, $hash, $admin['id_admin']]);
        } else {
            $pdo->prepare('UPDATE admin SET username = ? WHERE id_admin = ?')->execute([$newUser, $admin['id_admin']]);
        }
        clearSelectCache('admin');

        $newLink = wp_admin_link($newUser);
        $admin['username'] = $newUser;
        wp_send_report('تغییر اطلاعات ورود پنل وب', "🔑 نام کاربری جدید: <code>{$newUser}</code>\n" . ($newPass !== '' ? "🔐 رمز عبور نیز تغییر یافت." : "🔐 رمز عبور بدون تغییر ماند."), 'otherreport', $admin);
        @sendmessage($admin['id_admin'], "✅ <b>اطلاعات ورود پنل وب شما تغییر یافت!</b>\n\n👤 نام کاربری جدید: <code>{$newUser}</code>\n🔗 لینک اختصاصی: <code>{$newLink}</code>", null, 'HTML');

        wp_json(['ok' => true, 'username' => $newUser, 'link' => $newLink]);
    }

    if ($action === 'regen_secret_link' && $method === 'POST') {
        $admin = wp_require_admin(false);
        $newKey = wp_secret_key(true);
        $_SESSION['wp_gate_ok'] = $newKey;
        $newLink = wp_admin_link();
        wp_send_report('تغییر لینک مخفی پنل وب', "🔐 کلید مخفی قبلی باطل شد و لینک جدید ساخته گردید.", 'otherreport', $admin);
        @sendmessage($admin['id_admin'], "🔐 <b>لینک مخفی ورود به پنل وب تغییر یافت!</b>\n\nلینک قبلی باطل شد.\n🔗 لینک جدید:\n<code>{$newLink}</code>", null, 'HTML');
        wp_json(['ok' => true, 'link' => $newLink]);
    }

    // ── DASHBOARD ──
    if ($action === 'dashboard') {
        wp_require_admin(false);
        $payOrder = wp_has_col($pdo, 'payment_report', 'id') ? 'ORDER BY id DESC' : 'ORDER BY time DESC';

        $totalUsers  = (int) $pdo->query('SELECT COUNT(*) FROM user')->fetchColumn();
        $activeSrv   = (int) $pdo->query("SELECT COUNT(*) FROM invoice WHERE Status IN ('active','sendedwarn','send_on_hold')")->fetchColumn();
        $pendingRcpt = (int) $pdo->query("SELECT COUNT(*) FROM payment_report WHERE payment_Status = 'waiting'")->fetchColumn();
        $totalPanels = (int) $pdo->query('SELECT COUNT(*) FROM marzban_panel')->fetchColumn();
        $todayPrefix = date('Y/m/d') . '%';
        $monthPrefix = date('Y/m/') . '%';

        $stToday = $pdo->prepare("SELECT COALESCE(SUM(CAST(price AS UNSIGNED)),0) FROM payment_report WHERE payment_Status = 'paid' AND time LIKE ? AND Payment_Method NOT IN ('add balance by admin','low balance by admin')");
        $stToday->execute([$todayPrefix]);
        $todayRev = (int) $stToday->fetchColumn();

        $stMonth = $pdo->prepare("SELECT COALESCE(SUM(CAST(price AS UNSIGNED)),0) FROM payment_report WHERE payment_Status = 'paid' AND time LIKE ? AND Payment_Method NOT IN ('add balance by admin','low balance by admin')");
        $stMonth->execute([$monthPrefix]);
        $monthRev = (int) $stMonth->fetchColumn();

        // Last 7 days chart (revenue + transaction count)
        $chart = [];
        $weekTotal = 0;
        for ($i = 6; $i >= 0; $i--) {
            $dayKey = date('Y/m/d', time() - ($i * 86400));
            $stD = $pdo->prepare("SELECT COALESCE(SUM(CAST(price AS UNSIGNED)),0) AS total, COUNT(*) AS cnt FROM payment_report WHERE payment_Status = 'paid' AND time LIKE ? AND Payment_Method NOT IN ('add balance by admin','low balance by admin')");
            $stD->execute([$dayKey . '%']);
            $rowD = $stD->fetch(PDO::FETCH_ASSOC) ?: ['total' => 0, 'cnt' => 0];
            $val = (int) ($rowD['total'] ?? 0);
            $cnt = (int) ($rowD['cnt'] ?? 0);
            $weekTotal += $val;
            $chart[] = [
                'day'   => date('m/d', time() - ($i * 86400)),
                'total' => $val,
                'count' => $cnt,
            ];
        }

        $panelBreakdown = [];
        try {
            $panelBreakdown = $pdo->query("SELECT COALESCE(NULLIF(Service_location,''), 'نامشخص') AS name, COUNT(*) AS cnt FROM invoice WHERE Status IN ('active','sendedwarn','send_on_hold') GROUP BY Service_location ORDER BY cnt DESC LIMIT 4")->fetchAll(PDO::FETCH_ASSOC);
        } catch (Throwable $e) {
            $panelBreakdown = [];
        }

        $recent = $pdo->query("SELECT id_order, id_user, price, payment_Status, Payment_Method, time FROM payment_report {$payOrder} LIMIT 8")->fetchAll(PDO::FETCH_ASSOC);

        wp_json([
            'ok' => true,
            'stats' => [
                'users'   => $totalUsers,
                'active'  => $activeSrv,
                'pending' => $pendingRcpt,
                'panels'  => $totalPanels,
                'today'   => $todayRev,
                'month'   => $monthRev,
                'week'    => $weekTotal,
            ],
            'chart'     => $chart,
            'breakdown' => $panelBreakdown,
            'recent'    => $recent,
        ]);
    }

    // ── VPN PANELS (administrator only) ──
    if ($action === 'panels_list') {
        wp_require_admin(true);
        $panelOrder = wp_has_col($pdo, 'marzban_panel', 'display_order') ? 'ORDER BY display_order ASC, id DESC' : 'ORDER BY id DESC';
        $rows = $pdo->query("SELECT * FROM marzban_panel {$panelOrder}")->fetchAll(PDO::FETCH_ASSOC);
        $types = [
            ['id' => 'marzban',     'label' => 'Marzban (مرزبان)'],
            ['id' => 'marzneshin',  'label' => 'Marzneshin (مرزنشین)'],
            ['id' => 'x-ui_single', 'label' => '3x-ui / Sanaei / Alireza'],
            ['id' => 'hiddify',     'label' => 'Hiddify (هیدیفای)'],
            ['id' => 'rebecca',     'label' => 'Rebecca (ربکا)'],
            ['id' => 'nexora',      'label' => 'Nexora (نکسورا)'],
            ['id' => 'WGDashboard', 'label' => 'WGDashboard (وایرگارد)'],
            ['id' => 'wg_mate',     'label' => 'WGMate'],
            ['id' => 'mikrotik',    'label' => 'Mikrotik (میکروتیک)'],
            ['id' => 'ibsng',       'label' => 'IBSng'],
            ['id' => 'mirza_agent', 'label' => 'Mirza Agent'],
            ['id' => 'Manualsale',  'label' => 'فروش دستی'],
        ];
        wp_json(['ok' => true, 'panels' => $rows, 'types' => $types]);
    }

    if ($action === 'panel_save' && $method === 'POST') {
        $admin = wp_require_admin(true);
        $b = wp_body();
        $id       = (int) ($b['id'] ?? 0);
        $name     = trim((string) ($b['name_panel'] ?? ''));
        $type     = trim((string) ($b['type'] ?? 'marzban'));
        $url      = rtrim(trim((string) ($b['url_panel'] ?? '')), '/');
        $userP    = trim((string) ($b['username_panel'] ?? ''));
        $passP    = trim((string) ($b['password_panel'] ?? ''));
        $inbound  = trim((string) ($b['inboundid'] ?? '1'));
        $subx     = trim((string) ($b['linksubx'] ?? ''));
        $sublink  = ($b['sublink'] ?? 'onsublink') === 'offsublink' ? 'offsublink' : 'onsublink';
        $configF  = ($b['config'] ?? 'offconfig') === 'onconfig' ? 'onconfig' : 'offconfig';
        $testAcc  = ($b['TestAccount'] ?? 'ONTestAccount') === 'OFFTestAccount' ? 'OFFTestAccount' : 'ONTestAccount';
        $testTime = trim((string) ($b['time_usertest'] ?? '1'));
        $testVol  = trim((string) ($b['val_usertest'] ?? '100'));
        $agent    = trim((string) ($b['agent'] ?? 'all'));
        $status   = ($b['status'] ?? 'active') === 'deactive' ? 'deactive' : 'active';
        $mUser    = trim((string) ($b['MethodUsername'] ?? 'numericIdRandom'));
        $mExt     = trim((string) ($b['Methodextend'] ?? 'resetVolumeTime'));
        $sExt     = ($b['status_extend'] ?? 'on_extend') === 'off_extend' ? 'off_extend' : 'on_extend';

        if ($name === '' || ($type !== 'Manualsale' && $url === '')) {
            wp_json(['ok' => false, 'error' => 'نام پنل و آدرس URL الزامی هستند.'], 400);
        }

        if ($id > 0) {
            if ($passP !== '') {
                $st = $pdo->prepare("UPDATE marzban_panel SET name_panel=?, type=?, url_panel=?, username_panel=?, password_panel=?, inboundid=?, linksubx=?, sublink=?, config=?, TestAccount=?, time_usertest=?, val_usertest=?, agent=?, status=?, MethodUsername=?, Methodextend=?, status_extend=? WHERE id=?");
                $st->execute([$name, $type, $url, $userP, $passP, $inbound, $subx, $sublink, $configF, $testAcc, $testTime, $testVol, $agent, $status, $mUser, $mExt, $sExt, $id]);
            } else {
                $st = $pdo->prepare("UPDATE marzban_panel SET name_panel=?, type=?, url_panel=?, username_panel=?, inboundid=?, linksubx=?, sublink=?, config=?, TestAccount=?, time_usertest=?, val_usertest=?, agent=?, status=?, MethodUsername=?, Methodextend=?, status_extend=? WHERE id=?");
                $st->execute([$name, $type, $url, $userP, $inbound, $subx, $sublink, $configF, $testAcc, $testTime, $testVol, $agent, $status, $mUser, $mExt, $sExt, $id]);
            }
            $actTitle = 'ویرایش پنل VPN';
        } else {
            $code = bin2hex(random_bytes(4));
            $st = $pdo->prepare("INSERT INTO marzban_panel (code_panel, name_panel, status, url_panel, username_panel, password_panel, agent, sublink, config, MethodUsername, TestAccount, limit_panel, namecustom, Methodextend, conecton, linksubx, inboundid, type, inboundstatus, inbound_deactive, time_usertest, val_usertest, status_extend, subvip, changeloc, on_hold_test, version_panel) VALUES (?,?,?,?,?,?,?,?,?,?,?,'unlimted','vpn',?,'offconecton',?,?,?,'offinbounddisable','0',?,?,?,'offsubvip','offchangeloc','1','0')");
            $st->execute([$code, $name, $status, $url, $userP, $passP, $agent, $sublink, $configF, $mUser, $testAcc, $mExt, $subx, $inbound, $type, $testTime, $testVol, $sExt]);
            $id = (int) $pdo->lastInsertId();
            $actTitle = 'افزودن پنل جدید VPN';
        }
        clearSelectCache('marzban_panel');

        wp_send_report($actTitle, "🖥 نام پنل: <b>" . htmlspecialchars($name, ENT_QUOTES, 'UTF-8') . "</b>\n⚙️ نوع: <code>{$type}</code>\n🔗 آدرس: <code>" . htmlspecialchars($url, ENT_QUOTES, 'UTF-8') . "</code>", 'otherreport', $admin);
        wp_json(['ok' => true, 'id' => $id]);
    }

    if ($action === 'panel_toggle' && $method === 'POST') {
        $admin = wp_require_admin(true);
        $b = wp_body();
        $id = (int) ($b['id'] ?? 0);
        $st = $pdo->prepare('SELECT id, name_panel, status FROM marzban_panel WHERE id = ? LIMIT 1');
        $st->execute([$id]);
        $p = $st->fetch(PDO::FETCH_ASSOC);
        if (!$p) wp_json(['ok' => false, 'error' => 'پنل یافت نشد.'], 404);
        $newSt = ($p['status'] === 'active') ? 'deactive' : 'active';
        $pdo->prepare('UPDATE marzban_panel SET status = ? WHERE id = ?')->execute([$newSt, $id]);
        clearSelectCache('marzban_panel');
        wp_send_report('تغییر وضعیت پنل VPN', "🖥 پنل: <b>" . htmlspecialchars($p['name_panel'], ENT_QUOTES, 'UTF-8') . "</b>\n📌 وضعیت جدید: <b>" . ($newSt === 'active' ? 'فعال' : 'غیرفعال') . "</b>", 'otherreport', $admin);
        wp_json(['ok' => true, 'status' => $newSt]);
    }

    if ($action === 'panel_delete' && $method === 'POST') {
        $admin = wp_require_admin(true);
        $b = wp_body();
        $id = (int) ($b['id'] ?? 0);
        $st = $pdo->prepare('SELECT name_panel FROM marzban_panel WHERE id = ? LIMIT 1');
        $st->execute([$id]);
        $p = $st->fetch(PDO::FETCH_ASSOC);
        if (!$p) wp_json(['ok' => false, 'error' => 'پنل یافت نشد.'], 404);
        $pdo->prepare('DELETE FROM marzban_panel WHERE id = ?')->execute([$id]);
        clearSelectCache('marzban_panel');
        wp_send_report('حذف پنل VPN', "🗑 پنل <b>" . htmlspecialchars($p['name_panel'], ENT_QUOTES, 'UTF-8') . "</b> حذف شد.", 'otherreport', $admin);
        wp_json(['ok' => true]);
    }

    if ($action === 'panel_test' && $method === 'POST') {
        wp_require_admin(true);
        $b = wp_body();
        $id = (int) ($b['id'] ?? 0);
        $st = $pdo->prepare('SELECT * FROM marzban_panel WHERE id = ? LIMIT 1');
        $st->execute([$id]);
        $p = $st->fetch(PDO::FETCH_ASSOC);
        if (!$p) wp_json(['ok' => false, 'error' => 'پنل یافت نشد.'], 404);

        require_once __DIR__ . '/../panels.php';
        $mp = new ManagePanel();
        $res = $mp->DataUser($p['name_panel'], '__khashi_ping_test__');
        $msg = is_array($res) ? (string) ($res['msg'] ?? $res['status'] ?? 'پاسخ دریافت شد') : 'پاسخ دریافت نشد';
        $reachable = is_array($res) && !str_contains(strtolower($msg), 'curl') && !str_contains(strtolower($msg), 'timeout') && !str_contains(strtolower($msg), 'connect');
        wp_json(['ok' => true, 'reachable' => $reachable, 'message' => $msg]);
    }

    // ── CATALOG (Categories & Products) ──
    if ($action === 'catalog_list') {
        wp_require_admin(true);
        $prodOrder = wp_has_col($pdo, 'product', 'display_order') ? 'ORDER BY display_order ASC, id DESC' : 'ORDER BY id DESC';
        $cats = $pdo->query('SELECT * FROM category ORDER BY id DESC')->fetchAll(PDO::FETCH_ASSOC);
        $prods = $pdo->query("SELECT * FROM product {$prodOrder}")->fetchAll(PDO::FETCH_ASSOC);
        $panels = $pdo->query('SELECT id, name_panel, type, status FROM marzban_panel ORDER BY id DESC')->fetchAll(PDO::FETCH_ASSOC);
        wp_json(['ok' => true, 'categories' => $cats, 'products' => $prods, 'panels' => $panels]);
    }

    if ($action === 'category_save' && $method === 'POST') {
        $admin = wp_require_admin(true);
        $b = wp_body();
        $remark = trim((string) ($b['remark'] ?? ''));
        if ($remark === '') wp_json(['ok' => false, 'error' => 'نام دسته‌بندی خالی است.'], 400);
        $pdo->prepare('INSERT INTO category (remark) VALUES (?)')->execute([$remark]);
        clearSelectCache('category');
        wp_send_report('افزودن دسته‌بندی', "📁 دسته: <b>" . htmlspecialchars($remark, ENT_QUOTES, 'UTF-8') . "</b>", 'otherreport', $admin);
        wp_json(['ok' => true]);
    }

    if ($action === 'category_delete' && $method === 'POST') {
        $admin = wp_require_admin(true);
        $id = (int) (wp_body()['id'] ?? 0);
        $pdo->prepare('DELETE FROM category WHERE id = ?')->execute([$id]);
        clearSelectCache('category');
        wp_send_report('حذف دسته‌بندی', "🗑 شناسه دسته: <code>{$id}</code>", 'otherreport', $admin);
        wp_json(['ok' => true]);
    }

    if ($action === 'product_save' && $method === 'POST') {
        $admin = wp_require_admin(true);
        $b = wp_body();
        $id      = (int) ($b['id'] ?? 0);
        $name    = trim((string) ($b['name_product'] ?? ''));
        $price   = trim((string) ($b['price_product'] ?? '0'));
        $vol     = trim((string) ($b['Volume_constraint'] ?? '0'));
        $time    = trim((string) ($b['Service_time'] ?? '30'));
        $loc     = trim((string) ($b['Location'] ?? ''));
        $cat     = trim((string) ($b['category'] ?? ''));
        $agent   = trim((string) ($b['agent'] ?? 'f'));
        $limitIp = (int) ($b['limit_ip'] ?? 0);
        $note    = trim((string) ($b['note'] ?? ''));
        $status  = ($b['status_product'] ?? 'active') === 'deactive' ? 'deactive' : 'active';
        $hasIp   = wp_has_col($pdo, 'product', 'limit_ip');

        if ($name === '' || $loc === '') {
            wp_json(['ok' => false, 'error' => 'نام محصول و انتخاب پنل الزامی است.'], 400);
        }

        if ($id > 0) {
            if ($hasIp) {
                $pdo->prepare("UPDATE product SET name_product=?, price_product=?, Volume_constraint=?, Service_time=?, Location=?, category=?, agent=?, limit_ip=?, note=?, status_product=? WHERE id=?")
                    ->execute([$name, $price, $vol, $time, $loc, $cat, $agent, $limitIp, $note, $status, $id]);
            } else {
                $pdo->prepare("UPDATE product SET name_product=?, price_product=?, Volume_constraint=?, Service_time=?, Location=?, category=?, agent=?, note=?, status_product=? WHERE id=?")
                    ->execute([$name, $price, $vol, $time, $loc, $cat, $agent, $note, $status, $id]);
            }
            $t = 'ویرایش محصول';
        } else {
            $code = bin2hex(random_bytes(4));
            if ($hasIp) {
                $pdo->prepare("INSERT INTO product (code_product, name_product, price_product, Volume_constraint, Service_time, Location, category, agent, limit_ip, note, status_product, one_buy_status, hide_panel) VALUES (?,?,?,?,?,?,?,?,?,?,?,'0','{}')")
                    ->execute([$code, $name, $price, $vol, $time, $loc, $cat, $agent, $limitIp, $note, $status]);
            } else {
                $pdo->prepare("INSERT INTO product (code_product, name_product, price_product, Volume_constraint, Service_time, Location, category, agent, note, status_product, one_buy_status, hide_panel) VALUES (?,?,?,?,?,?,?,?,?,?,'0','{}')")
                    ->execute([$code, $name, $price, $vol, $time, $loc, $cat, $agent, $note, $status]);
            }
            $t = 'افزودن محصول جدید';
        }
        clearSelectCache('product');
        wp_send_report($t, "📦 محصول: <b>" . htmlspecialchars($name, ENT_QUOTES, 'UTF-8') . "</b>\n💰 قیمت: <code>" . number_format((int) $price) . "</code> تومان | {$vol} GB | {$time} روز", 'otherreport', $admin);
        wp_json(['ok' => true]);
    }

    if ($action === 'product_delete' && $method === 'POST') {
        $admin = wp_require_admin(true);
        $id = (int) (wp_body()['id'] ?? 0);
        $pdo->prepare('DELETE FROM product WHERE id = ?')->execute([$id]);
        clearSelectCache('product');
        wp_send_report('حذف محصول', "🗑 شناسه محصول: <code>{$id}</code>", 'otherreport', $admin);
        wp_json(['ok' => true]);
    }

    // ── USERS & SERVICES ──
    if ($action === 'users_list') {
        wp_require_admin(false);
        $q = trim((string) ($_GET['q'] ?? ''));
        $page = max(0, (int) ($_GET['page'] ?? 0));
        $per = 25;
        $off = $page * $per;

        if ($q !== '') {
            $like = '%' . $q . '%';
            $st = $pdo->prepare('SELECT id, username, number, Balance, User_Status, agent, register FROM user WHERE id LIKE ? OR username LIKE ? OR number LIKE ? ORDER BY register DESC LIMIT ? OFFSET ?');
            $st->bindValue(1, $like);
            $st->bindValue(2, $like);
            $st->bindValue(3, $like);
            $st->bindValue(4, $per, PDO::PARAM_INT);
            $st->bindValue(5, $off, PDO::PARAM_INT);
            $st->execute();
        } else {
            $st = $pdo->prepare('SELECT id, username, number, Balance, User_Status, agent, register FROM user ORDER BY register DESC LIMIT ? OFFSET ?');
            $st->bindValue(1, $per, PDO::PARAM_INT);
            $st->bindValue(2, $off, PDO::PARAM_INT);
            $st->execute();
        }
        wp_json(['ok' => true, 'users' => $st->fetchAll(PDO::FETCH_ASSOC)]);
    }

    if ($action === 'user_wallet' && $method === 'POST') {
        $admin = wp_require_admin(true);
        $b = wp_body();
        $uid = trim((string) ($b['user_id'] ?? ''));
        $delta = (int) ($b['amount'] ?? 0);
        if ($uid === '' || $delta === 0) wp_json(['ok' => false, 'error' => 'مبلغ نامعتبر است.'], 400);

        if ($delta > 0) {
            addBalance($uid, $delta);
            $pm = 'add balance by admin';
            @sendmessage($uid, "✅ کیف پول شما به مبلغ <b>" . number_format($delta) . " تومان</b> توسط مدیریت شارژ شد.", null, 'HTML');
        } else {
            $pdo->prepare('UPDATE user SET Balance = Balance - ? WHERE id = ?')->execute([abs($delta), $uid]);
            clearSelectCache('user');
            $pm = 'low balance by admin';
        }
        $ord = bin2hex(random_bytes(5));
        $pdo->prepare("INSERT INTO payment_report (id_user, id_order, time, price, payment_Status, Payment_Method) VALUES (?,?,?,?,'paid',?)")
            ->execute([$uid, $ord, date('Y/m/d H:i:s'), abs($delta), $pm]);
        clearSelectCache('payment_report');
        wp_send_report('تغییر موجودی کاربر', "👤 کاربر: <code>{$uid}</code>\n💰 تغییر: <code>" . ($delta > 0 ? '+' : '') . number_format($delta) . "</code> تومان", 'paymentreport', $admin);
        wp_json(['ok' => true]);
    }

    if ($action === 'user_ban' && $method === 'POST') {
        $admin = wp_require_admin(false);
        $uid = trim((string) (wp_body()['user_id'] ?? ''));
        $u = select('user', '*', 'id', $uid, 'select');
        if (!$u) wp_json(['ok' => false, 'error' => 'کاربر یافت نشد.'], 404);
        $newSt = ($u['User_Status'] === 'block') ? 'Active' : 'block';
        update('user', 'User_Status', $newSt, 'id', $uid);
        wp_send_report('تغییر وضعیت کاربر', "👤 کاربر: <code>{$uid}</code>\n📌 وضعیت: <b>{$newSt}</b>", 'otherreport', $admin);
        wp_json(['ok' => true, 'status' => $newSt]);
    }

    if ($action === 'user_agent' && $method === 'POST') {
        $admin = wp_require_admin(true);
        $b = wp_body();
        $uid = trim((string) ($b['user_id'] ?? ''));
        $agent = in_array($b['agent'] ?? 'f', ['f', 'n', 'n2'], true) ? $b['agent'] : 'f';
        update('user', 'agent', $agent, 'id', $uid);
        wp_send_report('تغییر نوع کاربری', "👤 کاربر: <code>{$uid}</code>\n🏷 سطح: <code>{$agent}</code>", 'otherreport', $admin);
        wp_json(['ok' => true, 'agent' => $agent]);
    }

    if ($action === 'invoices_list') {
        wp_require_admin(false);
        $q = trim((string) ($_GET['q'] ?? ''));
        $sqlCols = 'id_invoice, id_user, username, Service_location, name_product, price_product, Volume, Service_time, Status, time_sell';
        if ($q !== '') {
            $like = '%' . $q . '%';
            $st = $pdo->prepare("SELECT {$sqlCols} FROM invoice WHERE id_user LIKE ? OR username LIKE ? OR id_invoice LIKE ? OR Service_location LIKE ? ORDER BY time_sell DESC LIMIT 30");
            $st->execute([$like, $like, $like, $like]);
        } else {
            $st = $pdo->query("SELECT {$sqlCols} FROM invoice ORDER BY time_sell DESC LIMIT 30");
        }
        $rows = $st->fetchAll(PDO::FETCH_ASSOC);
        foreach ($rows as &$row) {
            $ts = (string) ($row['time_sell'] ?? '');
            $row['time_formatted'] = (ctype_digit($ts) && (int) $ts > 100000000) ? date('Y/m/d H:i', (int) $ts) : $ts;
        }
        unset($row);
        wp_json(['ok' => true, 'invoices' => $rows]);
    }

    // ── FINANCE, CARDS & SMS AUTO-VERIFY ──
    if ($action === 'finance_data') {
        $admin = wp_require_admin(false);
        $isSuper = ($admin['rule'] ?? '') === 'administrator';
        $payOrder = wp_has_col($pdo, 'payment_report', 'id') ? 'ORDER BY id DESC' : 'ORDER BY time DESC';
        $cards = $isSuper ? $pdo->query('SELECT cardnumber, namecard FROM card_number')->fetchAll(PDO::FETCH_ASSOC) : [];
        $pending = $pdo->query("SELECT id_order, id_user, price, payment_Status, Payment_Method, time, dec_not_confirmed FROM payment_report WHERE payment_Status = 'waiting' {$payOrder} LIMIT 30")->fetchAll(PDO::FETCH_ASSOC);
        $recent = $pdo->query("SELECT id_order, id_user, price, payment_Status, Payment_Method, time FROM payment_report {$payOrder} LIMIT 20")->fetchAll(PDO::FETCH_ASSOC);

        $smsEnabled = config_get('setting', 'sms_autoverify_enabled') === '1';
        $smsSecret  = trim((string) (config_get('setting', 'sms_webhook_secret') ?? ''));
        if ($isSuper && $smsSecret === '') {
            $smsSecret = bin2hex(random_bytes(16));
            config_set('setting', 'sms_webhook_secret', $smsSecret);
        }
        $smsUrl = ($isSuper && $smsSecret !== '') ? ('https://' . wp_clean_domain() . '/api/sms_webhook.php?secret=' . urlencode($smsSecret)) : '';
        $lastLog = (string) (config_get('setting', 'sms_webhook_last_log') ?? '');
        $lastParsed = $lastLog !== '' ? json_decode($lastLog, true) : null;
        if (!is_array($lastParsed)) {
            $lastParsed = null;
        }
        $smsExpMin = max(1, (int) (config_get('setting', 'sms_invoice_expire_min') ?: 15));

        wp_json([
            'ok'             => true,
            'cards'          => $cards,
            'pending'        => $pending,
            'recent'         => $recent,
            'sms_enabled'    => $smsEnabled,
            'sms_url'        => $smsUrl,
            'sms_log'        => $lastLog,
            'sms_log_parsed' => $lastParsed,
            'sms_expire_min' => $smsExpMin,
        ]);
    }

    if ($action === 'card_add' && $method === 'POST') {
        $admin = wp_require_admin(true);
        $b = wp_body();
        $num  = preg_replace('/\D+/', '', (string) ($b['cardnumber'] ?? ''));
        $name = trim((string) ($b['namecard'] ?? ''));
        if (strlen($num) < 12 || $name === '') wp_json(['ok' => false, 'error' => 'شماره کارت و نام صاحب کارت معتبر نیست.'], 400);
        $pdo->prepare('INSERT INTO card_number (cardnumber, namecard) VALUES (?,?) ON DUPLICATE KEY UPDATE namecard = VALUES(namecard)')->execute([$num, $name]);
        clearSelectCache('card_number');
        wp_send_report('افزودن شماره کارت', "💳 کارت: <code>{$num}</code>\n👤 به نام: <b>" . htmlspecialchars($name, ENT_QUOTES, 'UTF-8') . "</b>", 'paymentreport', $admin);
        wp_json(['ok' => true]);
    }

    if ($action === 'card_delete' && $method === 'POST') {
        $admin = wp_require_admin(true);
        $num = trim((string) (wp_body()['cardnumber'] ?? ''));
        $pdo->prepare('DELETE FROM card_number WHERE cardnumber = ?')->execute([$num]);
        clearSelectCache('card_number');
        wp_send_report('حذف شماره کارت', "🗑 کارت <code>{$num}</code> حذف شد.", 'paymentreport', $admin);
        wp_json(['ok' => true]);
    }

    if ($action === 'receipt_approve' && $method === 'POST') {
        $admin = wp_require_admin(false);
        $orderId = trim((string) (wp_body()['id_order'] ?? ''));
        $st = $pdo->prepare("UPDATE payment_report SET payment_Status = 'paid', dec_not_confirmed = ? WHERE id_order = ? AND payment_Status IN ('Unpaid','waiting')");
        $st->execute(['تایید از پنل وب توسط ' . $admin['username'], $orderId]);
        clearSelectCache('payment_report');
        if ($st->rowCount() === 0) {
            wp_json(['ok' => false, 'error' => 'این فاکتور قبلاً تایید یا منقضی شده است.'], 400);
        }
        require_once __DIR__ . '/../panels.php';
        $ManagePanel = new ManagePanel();
        $setting = config_all('setting');
        $textbotlang = languagechange();
        DirectPayment($orderId, __DIR__ . '/../images.jpg');
        $pr = select('payment_report', '*', 'id_order', $orderId, 'select');
        if ($pr) {
            @sendmessage($pr['id_user'], "✅ پرداخت شما (<code>{$orderId}</code>) به مبلغ <b>" . number_format((int) $pr['price']) . " تومان</b> تایید شد.", null, 'HTML');
        }
        wp_send_report('تایید فیش از پنل وب', "✅ فاکتور <code>{$orderId}</code> تایید و اشتراک/شارژ تحویل داده شد.", 'paymentreport', $admin);
        wp_json(['ok' => true]);
    }

    if ($action === 'receipt_reject' && $method === 'POST') {
        $admin = wp_require_admin(false);
        $orderId = trim((string) (wp_body()['id_order'] ?? ''));
        $st = $pdo->prepare("UPDATE payment_report SET payment_Status = 'reject' WHERE id_order = ? AND payment_Status IN ('Unpaid','waiting')");
        $st->execute([$orderId]);
        clearSelectCache('payment_report');
        $pr = select('payment_report', '*', 'id_order', $orderId, 'select');
        if ($pr) {
            @sendmessage($pr['id_user'], "❌ فیش واریزی شما (<code>{$orderId}</code>) توسط مدیریت رد شد.", null, 'HTML');
        }
        wp_send_report('رد فیش از پنل وب', "❌ فاکتور <code>{$orderId}</code> رد شد.", 'paymentreport', $admin);
        wp_json(['ok' => true]);
    }

    if ($action === 'sms_toggle' && $method === 'POST') {
        $admin = wp_require_admin(true);
        $cur = config_get('setting', 'sms_autoverify_enabled') === '1' ? '0' : '1';
        config_set('setting', 'sms_autoverify_enabled', $cur);
        wp_send_report('تغییر وضعیت تایید خودکار پیامک', "📲 وضعیت جدید: <b>" . ($cur === '1' ? 'روشن ✅' : 'خاموش ❌') . "</b>", 'otherreport', $admin);
        wp_json(['ok' => true, 'sms_enabled' => ($cur === '1')]);
    }

    if ($action === 'sms_expire_save' && $method === 'POST') {
        $admin = wp_require_admin(true);
        $m = (int) (wp_body()['minutes'] ?? 15);
        if ($m < 1 || $m > 180) {
            wp_json(['ok' => false, 'error' => 'مدت انقضا باید بین ۱ تا ۱۸۰ دقیقه باشد.'], 400);
        }
        config_set('setting', 'sms_invoice_expire_min', (string) $m);
        wp_send_report('تغییر مهلت انقضای فاکتور پیامکی', "⏱ مهلت جدید: <b>{$m} دقیقه</b>", 'otherreport', $admin);
        wp_json(['ok' => true, 'sms_expire_min' => $m]);
    }

    if ($action === 'sms_regen_secret' && $method === 'POST') {
        $admin = wp_require_admin(true);
        $secret = bin2hex(random_bytes(16));
        config_set('setting', 'sms_webhook_secret', $secret);
        $url = 'https://' . wp_clean_domain() . '/api/sms_webhook.php?secret=' . urlencode($secret);
        wp_send_report('تغییر کلید امنیتی وب‌هوک پیامک', "🔄 کلید جدید تولید شد. لینک قبلی غیرفعال گردید.", 'otherreport', $admin);
        wp_json(['ok' => true, 'sms_url' => $url]);
    }

    // ── SETTINGS, CHANNELS & DISCOUNTS ──
    if ($action === 'settings_get') {
        wp_require_admin(true);
        $cfg = [
            'Bot_Status'             => (string) (config_get('setting', 'Bot_Status') ?? 'botstatuson'),
            'inlinebtnmain'          => (string) (config_get('setting', 'inlinebtnmain') ?? 'oninline'),
            'roll_Status'            => (string) (config_get('setting', 'roll_Status') ?? 'rolleoff'),
            'Channel_Report'         => (string) (config_get('setting', 'Channel_Report') ?? ''),
            'id_support'             => (string) (config_get('setting', 'id_support') ?? ''),
            'miniapp_title'          => (string) (config_get('setting', 'miniapp_title') ?? ''),
            'miniapp_subtitle'       => (string) (config_get('setting', 'miniapp_subtitle') ?? ''),
            'miniapp_color'          => (string) (config_get('setting', 'miniapp_color') ?? '#0ea5e9'),
            'sms_invoice_expire_min' => (string) (config_get('setting', 'sms_invoice_expire_min') ?? '15'),
        ];
        // channels table has NO id column (only link, remark, linkjoin)
        $channels  = $pdo->query('SELECT link, remark, linkjoin FROM channels')->fetchAll(PDO::FETCH_ASSOC);
        $discounts = $pdo->query('SELECT id, codeDiscount, price, limitDiscount, usedDiscount FROM discountsell ORDER BY id DESC')->fetchAll(PDO::FETCH_ASSOC);
        wp_json(['ok' => true, 'settings' => $cfg, 'channels' => $channels, 'discounts' => $discounts]);
    }

    if ($action === 'settings_save' && $method === 'POST') {
        $admin = wp_require_admin(true);
        $b = wp_body();
        $allowed = ['Bot_Status', 'inlinebtnmain', 'roll_Status', 'Channel_Report', 'id_support', 'miniapp_title', 'miniapp_subtitle', 'miniapp_color', 'sms_invoice_expire_min'];
        foreach ($allowed as $k) {
            if (array_key_exists($k, $b)) {
                config_set('setting', $k, trim((string) $b[$k]));
            }
        }
        wp_send_report('بروزرسانی تنظیمات ربات', "⚙️ تنظیمات عمومی ربات و مینی‌اپ از طریق پنل وب ذخیره و اعمال شد.", 'otherreport', $admin);
        wp_json(['ok' => true]);
    }

    if ($action === 'channel_add' && $method === 'POST') {
        $admin = wp_require_admin(true);
        $b = wp_body();
        $link = trim((string) ($b['link'] ?? ''));
        $remark = trim((string) ($b['remark'] ?? ''));
        $join = trim((string) ($b['linkjoin'] ?? ''));
        if ($link === '' || $remark === '') wp_json(['ok' => false, 'error' => 'آیدی/شناسه کانال و عنوان دکمه الزامی است.'], 400);
        $pdo->prepare('INSERT INTO channels (link, remark, linkjoin) VALUES (?,?,?)')->execute([$link, $remark, $join]);
        clearSelectCache('channels');
        wp_send_report('افزودن کانال اجباری', "📢 کانال: <b>" . htmlspecialchars($remark, ENT_QUOTES, 'UTF-8') . "</b> (<code>" . htmlspecialchars($link, ENT_QUOTES, 'UTF-8') . "</code>)", 'otherreport', $admin);
        wp_json(['ok' => true]);
    }

    if ($action === 'channel_delete' && $method === 'POST') {
        $admin = wp_require_admin(true);
        $link = trim((string) (wp_body()['link'] ?? ''));
        if ($link === '') wp_json(['ok' => false, 'error' => 'شناسه کانال نامعتبر است.'], 400);
        $pdo->prepare('DELETE FROM channels WHERE link = ?')->execute([$link]);
        clearSelectCache('channels');
        wp_send_report('حذف کانال اجباری', "🗑 کانال: <code>" . htmlspecialchars($link, ENT_QUOTES, 'UTF-8') . "</code>", 'otherreport', $admin);
        wp_json(['ok' => true]);
    }

    if ($action === 'discount_add' && $method === 'POST') {
        $admin = wp_require_admin(true);
        $b = wp_body();
        $code  = trim((string) ($b['code'] ?? ''));
        $price = (int) ($b['percent'] ?? 0);
        $limit = max(1, (int) ($b['limit'] ?? 10));
        if ($code === '' || $price <= 0) wp_json(['ok' => false, 'error' => 'کد و درصد تخفیف معتبر نیست.'], 400);
        $pdo->prepare("INSERT INTO discountsell (codeDiscount, usedDiscount, price, limitDiscount, agent, usefirst, useuser, code_panel, code_product, time, type) VALUES (?,'0',?,?,'all','0','all','all','all','0','all')")
            ->execute([$code, $price, $limit]);
        clearSelectCache('discountsell');
        wp_send_report('ساخت کد تخفیف', "🎟 کد: <code>" . htmlspecialchars($code, ENT_QUOTES, 'UTF-8') . "</code> ({$price}% — سقف {$limit})", 'otherreport', $admin);
        wp_json(['ok' => true]);
    }

    if ($action === 'discount_delete' && $method === 'POST') {
        $admin = wp_require_admin(true);
        $id = (int) (wp_body()['id'] ?? 0);
        $pdo->prepare('DELETE FROM discountsell WHERE id = ?')->execute([$id]);
        clearSelectCache('discountsell');
        wp_send_report('حذف کد تخفیف', "🗑 شناسه کد تخفیف: <code>{$id}</code>", 'otherreport', $admin);
        wp_json(['ok' => true]);
    }

    // ── MESSAGING ──
    if ($action === 'send_dm' && $method === 'POST') {
        $admin = wp_require_admin(true);
        $b = wp_body();
        $uid = trim((string) ($b['user_id'] ?? ''));
        $msg = trim((string) ($b['message'] ?? ''));
        if ($uid === '' || $msg === '') wp_json(['ok' => false, 'error' => 'آیدی کاربر و متن پیام الزامی است.'], 400);
        sendmessage($uid, $msg, null, 'HTML');
        wp_send_report('ارسال پیام مستقیم', "✉️ گیرنده: <code>{$uid}</code>", 'otherreport', $admin);
        wp_json(['ok' => true]);
    }

    if ($action === 'send_broadcast' && $method === 'POST') {
        $admin = wp_require_admin(true);
        $msg = trim((string) (wp_body()['message'] ?? ''));
        if ($msg === '') wp_json(['ok' => false, 'error' => 'متن پیام همگانی خالی است.'], 400);
        @set_time_limit(120);
        $ids = $pdo->query("SELECT id FROM user WHERE User_Status != 'block' LIMIT 500")->fetchAll(PDO::FETCH_COLUMN);
        $sent = 0;
        foreach ($ids as $id) {
            $r = telegram('sendmessage', ['chat_id' => $id, 'text' => $msg, 'parse_mode' => 'HTML']);
            if (is_array($r) && !empty($r['ok'])) {
                $sent++;
            }
        }
        wp_send_report('ارسال پیام همگانی', "📢 ارسال موفق به <b>{$sent}</b> از <b>" . count($ids) . "</b> کاربر.", 'otherreport', $admin);
        wp_json(['ok' => true, 'sent' => $sent, 'total' => count($ids)]);
    }

    wp_json(['ok' => false, 'error' => 'عملیات نامعتبر است.'], 404);
} catch (Throwable $e) {
    error_log('webpanel api error: ' . $e->getMessage());
    wp_json(['ok' => false, 'error' => 'خطای سرور: ' . $e->getMessage()], 500);
}
