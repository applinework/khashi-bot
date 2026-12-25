<?php
/**
 * KashiBot Web Admin Panel — Authentication, Session Isolation, CSRF & Audit Logger
 */

date_default_timezone_set('Asia/Tehran');
ini_set('default_charset', 'UTF-8');

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../botapi.php';
require_once __DIR__ . '/../function.php';
require_once __DIR__ . '/../jdf.php';

// Unique session cookie name & path per bot so child bots on the same domain never collide
$wpCookiePath = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/webpanel/index.php')), '/') . '/';
$wpSessionName = 'KB_WP_' . substr(md5((string) ($APIKEY ?? __FILE__)), 0, 8);
$wpIsHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
    || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');

if (session_status() === PHP_SESSION_NONE) {
    session_name($wpSessionName);
    session_set_cookie_params([
        'lifetime' => 86400 * 7,
        'path'     => $wpCookiePath,
        'httponly' => true,
        'samesite' => 'Lax',
        'secure'   => $wpIsHttps,
    ]);
    @session_start();
}

function wp_client_ip(): string
{
    if (!empty($_SERVER['HTTP_CF_CONNECTING_IP'])) {
        return trim((string) $_SERVER['HTTP_CF_CONNECTING_IP']);
    }
    if (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
        $parts = explode(',', (string) $_SERVER['HTTP_X_FORWARDED_FOR']);
        return trim($parts[0]);
    }
    return trim((string) ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0'));
}

function wp_user_agent_short(): string
{
    $ua = (string) ($_SERVER['HTTP_USER_AGENT'] ?? 'Unknown');
    if (stripos($ua, 'iPhone') !== false) return 'iPhone';
    if (stripos($ua, 'iPad') !== false) return 'iPad';
    if (stripos($ua, 'Android') !== false) return 'Android';
    if (stripos($ua, 'Windows') !== false) return 'Windows';
    if (stripos($ua, 'Macintosh') !== false) return 'macOS';
    if (stripos($ua, 'Linux') !== false) return 'Linux';
    return mb_substr($ua, 0, 32);
}

function wp_csrf_token(): string
{
    if (empty($_SESSION['wp_csrf'])) {
        $_SESSION['wp_csrf'] = bin2hex(random_bytes(24));
    }
    return (string) $_SESSION['wp_csrf'];
}

function wp_verify_csrf(?string $tok): bool
{
    if (empty($_SESSION['wp_csrf']) || !is_string($tok) || $tok === '') {
        return false;
    }
    return hash_equals((string) $_SESSION['wp_csrf'], $tok);
}

function wp_ratelimit_file(): string
{
    $dir = __DIR__ . '/../storage/cache';
    if (!is_dir($dir)) {
        @mkdir($dir, 0775, true);
    }
    return $dir . '/wp_ratelimit.json';
}

function wp_rate_limit_check(string $ip): bool
{
    $file = wp_ratelimit_file();
    if (!is_file($file)) {
        return true;
    }
    $data = json_decode((string) @file_get_contents($file), true);
    if (!is_array($data) || !isset($data[$ip])) {
        return true;
    }
    $entry = $data[$ip];
    if (($entry['until'] ?? 0) < time()) {
        return true;
    }
    return ((int) ($entry['count'] ?? 0)) < 5;
}

function wp_rate_limit_hit(string $ip): void
{
    $file = wp_ratelimit_file();
    $data = is_file($file) ? (json_decode((string) @file_get_contents($file), true) ?: []) : [];
    $now = time();
    foreach ($data as $k => $v) {
        if (($v['until'] ?? 0) < $now) {
            unset($data[$k]);
        }
    }
    if (!isset($data[$ip]) || ($data[$ip]['until'] ?? 0) < $now) {
        $data[$ip] = ['count' => 1, 'until' => $now + 600];
    } else {
        $data[$ip]['count'] = ((int) $data[$ip]['count']) + 1;
    }
    @file_put_contents($file, json_encode($data), LOCK_EX);
}

function wp_rate_limit_clear(string $ip): void
{
    $file = wp_ratelimit_file();
    if (!is_file($file)) {
        return;
    }
    $data = json_decode((string) @file_get_contents($file), true);
    if (is_array($data) && isset($data[$ip])) {
        unset($data[$ip]);
        @file_put_contents($file, json_encode($data), LOCK_EX);
    }
}

function wp_base_url(): string
{
    global $domainhosts;
    $rawHost = rtrim((string) ($domainhosts ?? ($_SERVER['HTTP_HOST'] ?? '')), '/');
    $cleanHost = preg_replace('#^https?://#i', '', $rawHost);
    return 'https://' . $cleanHost . '/webpanel/';
}

function wp_secret_key(bool $forceRegen = false): string
{
    $key = trim((string) (config_get('setting', 'webpanel_secret_key') ?? ''));
    if ($forceRegen || strlen($key) < 16) {
        $key = bin2hex(random_bytes(12));
        config_set('setting', 'webpanel_secret_key', $key);
    }
    return $key;
}

function wp_admin_link(string $username = ''): string
{
    return wp_base_url() . 'p/' . wp_secret_key(false) . '/';
}

function wp_gate_allowed(?string $providedKey = null): bool
{
    $secret = wp_secret_key(false);
    if ($providedKey !== null && $providedKey !== '' && hash_equals($secret, $providedKey)) {
        $_SESSION['wp_gate_ok'] = $secret;
        return true;
    }
    if (($_SESSION['wp_gate_ok'] ?? '') === $secret) {
        return true;
    }
    if (wp_current_admin() !== null && ($_SESSION['wp_gate_ok'] ?? '') === $secret) {
        return true;
    }
    return false;
}

function wp_render_stealth_404(): void
{
    http_response_code(404);
    header('Content-Type: text/html; charset=utf-8');
    echo '<!DOCTYPE html><html><head><title>404 Not Found</title></head>'
        . '<body style="background:#0b0f17;color:#94a3b8;font-family:sans-serif;display:flex;align-items:center;justify-content:center;height:100vh;margin:0">'
        . '<div style="text-align:center"><h1 style="color:#e2e8f0;margin:0 0 8px">404</h1><p style="margin:0">Not Found</p></div></body></html>';
    exit;
}

function wp_current_admin(): ?array
{
    global $pdo;
    if (empty($_SESSION['wp_admin_id'])) {
        return null;
    }
    $st = $pdo->prepare('SELECT * FROM admin WHERE id_admin = ? LIMIT 1');
    $st->execute([(string) $_SESSION['wp_admin_id']]);
    $row = $st->fetch(PDO::FETCH_ASSOC);
    if (!is_array($row)) {
        unset($_SESSION['wp_admin_id']);
        return null;
    }
    return $row;
}

function wp_require_admin(bool $requireSuper = false): array
{
    $admin = wp_current_admin();
    if (!$admin) {
        http_response_code(401);
        echo json_encode(['ok' => false, 'error' => 'ابتدا وارد پنل شوید.'], JSON_UNESCAPED_UNICODE);
        exit;
    }
    if ($requireSuper && ($admin['rule'] ?? '') !== 'administrator') {
        http_response_code(403);
        echo json_encode(['ok' => false, 'error' => 'دسترسی این بخش فقط برای ادمین کل مجاز است.'], JSON_UNESCAPED_UNICODE);
        exit;
    }
    return $admin;
}

function wp_send_report(string $title, string $details, string $topicKey = 'otherreport', ?array $admin = null): void
{
    try {
        $channel = trim((string) (config_get('setting', 'Channel_Report') ?? ''));
        if ($channel === '' || $channel === '0') {
            return;
        }
        $admin = $admin ?? wp_current_admin();
        $aUser = htmlspecialchars((string) ($admin['username'] ?? '-'), ENT_QUOTES, 'UTF-8');
        $aId   = htmlspecialchars((string) ($admin['id_admin'] ?? '-'), ENT_QUOTES, 'UTF-8');
        $ip    = htmlspecialchars(wp_client_ip(), ENT_QUOTES, 'UTF-8');
        $dev   = htmlspecialchars(wp_user_agent_short(), ENT_QUOTES, 'UTF-8');
        $now   = date('Y/m/d H:i:s');

        $text = "🌐 <b>پنل وب مدیریت — {$title}</b>\n"
            . "━━━━━━━━━━━━━━━━━━━━\n"
            . $details . "\n"
            . "━━━━━━━━━━━━━━━━━━━━\n"
            . "👤 ادمین: <code>{$aUser}</code> (<code>{$aId}</code>)\n"
            . "🌍 IP: <code>{$ip}</code> | 📱 {$dev}\n"
            . "🕒 زمان: <code>{$now}</code>";

        $payload = [
            'chat_id'    => $channel,
            'text'       => $text,
            'parse_mode' => 'HTML',
        ];
        $topicId = config_get('topic', $topicKey);
        if (!empty($topicId) && intval($topicId) > 0) {
            $payload['message_thread_id'] = intval($topicId);
        }
        telegram('sendmessage', $payload);
    } catch (Throwable $e) {
        error_log('wp_send_report error: ' . $e->getMessage());
    }
}

function wp_notify_login(array $admin): void
{
    $ip  = htmlspecialchars(wp_client_ip(), ENT_QUOTES, 'UTF-8');
    $dev = htmlspecialchars(wp_user_agent_short(), ENT_QUOTES, 'UTF-8');
    $now = date('Y/m/d H:i:s');
    $usr = htmlspecialchars((string) ($admin['username'] ?? 'admin'), ENT_QUOTES, 'UTF-8');
    $role = htmlspecialchars((string) ($admin['rule'] ?? 'administrator'), ENT_QUOTES, 'UTF-8');

    $msg = "🔐 <b>ورود جدید به پنل وب مدیریت</b>\n"
        . "━━━━━━━━━━━━━━━━━━━━\n"
        . "👤 نام کاربری: <code>{$usr}</code>\n"
        . "🛡 سطح دسترسی: <b>{$role}</b>\n"
        . "🌍 آی‌پی: <code>{$ip}</code>\n"
        . "📱 دستگاه: <b>{$dev}</b>\n"
        . "🕒 زمان: <code>{$now}</code>\n\n"
        . "⚠️ <i>اگر این ورود توسط شما نبوده، فوراً از داخل ربات رمز عبور پنل وب را تغییر دهید.</i>";

    if (!empty($admin['id_admin'])) {
        @sendmessage($admin['id_admin'], $msg, null, 'HTML');
    }
    wp_send_report('ورود موفق به پنل وب', "🔐 ادمین <code>{$usr}</code> ({$role}) وارد پنل وب مدیریت شد.", 'otherreport', $admin);
}

function wp_verify_password(string $plain, string $stored, string $idAdmin): bool
{
    global $pdo;
    if ($plain === '' || $stored === '') {
        return false;
    }
    if (password_verify($plain, $stored)) {
        return true;
    }
    // Legacy plaintext fallback — automatically upgrade to bcrypt on match
    if (hash_equals($stored, $plain)) {
        $newHash = password_hash($plain, PASSWORD_BCRYPT);
        $st = $pdo->prepare('UPDATE admin SET password = ? WHERE id_admin = ?');
        $st->execute([$newHash, $idAdmin]);
        clearSelectCache('admin');
        return true;
    }
    return false;
}

function wp_login(string $username, string $password): array
{
    global $pdo;
    $ip = wp_client_ip();
    if (!wp_rate_limit_check($ip)) {
        return ['ok' => false, 'error' => 'تعداد تلاش‌های ناموفق بیش از حد مجاز است. لطفاً ۱۰ دقیقه دیگر امتحان کنید.'];
    }
    $username = trim($username);
    if ($username === '' || $password === '') {
        return ['ok' => false, 'error' => 'نام کاربری و رمز عبور را وارد کنید.'];
    }

    $st = $pdo->prepare('SELECT * FROM admin WHERE username = ? LIMIT 1');
    $st->execute([$username]);
    $admin = $st->fetch(PDO::FETCH_ASSOC);

    if (!is_array($admin) || !wp_verify_password($password, (string) ($admin['password'] ?? ''), (string) $admin['id_admin'])) {
        wp_rate_limit_hit($ip);
        return ['ok' => false, 'error' => 'نام کاربری یا رمز عبور اشتباه است.'];
    }

    wp_rate_limit_clear($ip);
    @session_regenerate_id(true);
    $_SESSION['wp_admin_id'] = (string) $admin['id_admin'];
    $_SESSION['wp_csrf'] = bin2hex(random_bytes(24));

    wp_notify_login($admin);

    return [
        'ok'    => true,
        'csrf'  => (string) $_SESSION['wp_csrf'],
        'admin' => [
            'id_admin' => (string) $admin['id_admin'],
            'username' => (string) $admin['username'],
            'rule'     => (string) ($admin['rule'] ?? 'administrator'),
            'link'     => wp_admin_link((string) $admin['username']),
        ],
    ];
}
