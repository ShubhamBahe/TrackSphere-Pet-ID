<?php
declare(strict_types=1);
require_once __DIR__ . '/config.php';

if (APP_DEBUG) { ini_set('display_errors', '1'); error_reporting(E_ALL); }
else { ini_set('display_errors', '0'); }

session_set_cookie_params([
    'httponly' => true,
    'samesite' => 'Lax',
    'secure'   => !empty($_SERVER['HTTPS']),
]);
session_start();

function db(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        $pdo = new PDO(
            'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
            DB_USER, DB_PASS,
            [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]
        );
    }
    return $pdo;
}

/* ---------- output / url helpers ---------- */
function e($s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function url(string $path = ''): string { return rtrim(SITE_URL, '/') . '/' . ltrim($path, '/'); }
function redirect(string $path): void {
    header('Location: ' . (preg_match('#^https?://#', $path) ? $path : url($path)));
    exit;
}

/* ---------- flash messages ---------- */
function flash(string $msg, string $type = 'ok'): void { $_SESSION['flash'] = ['msg' => $msg, 'type' => $type]; }
function get_flash(): ?array {
    if (!empty($_SESSION['flash'])) { $f = $_SESSION['flash']; unset($_SESSION['flash']); return $f; }
    return null;
}

/* ---------- CSRF ---------- */
function csrf_token(): string {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}
function csrf_field(): string { return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">'; }
function csrf_check(): void {
    if (!hash_equals($_SESSION['csrf'] ?? '', (string)($_POST['csrf'] ?? ''))) {
        http_response_code(400);
        exit('Your session expired. Please go back, refresh the page and try again.');
    }
}

/* ---------- auth ---------- */
function current_user(): ?array {
    static $user = false;
    if ($user === false) {
        $user = null;
        if (!empty($_SESSION['user_id'])) {
            $st = db()->prepare('SELECT id, name, email, phone FROM users WHERE id = ?');
            $st->execute([$_SESSION['user_id']]);
            $user = $st->fetch() ?: null;
        }
    }
    return $user;
}
function require_login(): array {
    $u = current_user();
    if (!$u) { flash('Please log in to continue.', 'err'); redirect('login.php'); }
    return $u;
}

/* ---------- pet helpers ---------- */
function pet_code(int $id): string { return 'TS-PET-' . str_pad((string)$id, 4, '0', STR_PAD_LEFT); }

function new_token(): string {
    $alphabet = 'abcdefghjkmnpqrstuvwxyz23456789'; // no look-alike characters (i, l, o, 0, 1)
    do {
        $t = '';
        for ($i = 0; $i < 10; $i++) $t .= $alphabet[random_int(0, strlen($alphabet) - 1)];
        $st = db()->prepare('SELECT 1 FROM qr_tokens WHERE token = ?');
        $st->execute([$t]);
    } while ($st->fetch());
    return $t;
}
function public_url(string $token): string {
    return USE_PRETTY_URLS ? url('p/' . $token) : url('p.php?t=' . $token);
}
function active_token(int $petId): ?string {
    $st = db()->prepare('SELECT token FROM qr_tokens WHERE pet_id = ? AND is_active = 1 ORDER BY id DESC LIMIT 1');
    $st->execute([$petId]);
    $r = $st->fetch();
    return $r ? $r['token'] : null;
}
function pet_age(?string $dob): string {
    if (!$dob) return '';
    try { $d = new DateTime($dob); } catch (Exception $e) { return ''; }
    $n = new DateTime();
    if ($d > $n) return '';
    $i = $d->diff($n);
    if ($i->y > 0) return $i->y . ' yr' . ($i->m ? ' ' . $i->m . ' mo' : '');
    if ($i->m > 0) return $i->m . ' mo';
    return $i->d . ' days';
}
function intl_digits(string $phone): string {
    $d = preg_replace('/\D+/', '', $phone);
    $d = ltrim($d, '0');
    if (strlen($d) === 10) $d = DEFAULT_COUNTRY_CODE . $d;
    return $d;
}
function fmt_date(?string $d): string {
    if (!$d) return '';
    $t = strtotime($d);
    return $t ? date('d M Y', $t) : '';
}
function client_hash(): string {
    return hash('sha256', ($_SERVER['REMOTE_ADDR'] ?? '') . APP_SALT);
}
