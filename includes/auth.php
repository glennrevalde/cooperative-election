<?php
/*
 * Staff authentication (master database): password, TOTP two-factor,
 * lockouts, database selection and role checks.
 */

const STAFF_MAX_FAILS = 5;
const STAFF_LOCK_MINUTES = 15;
const IP_MAX_FAILS = 20;

function staff_password_hash(string $pw): string
{
    return defined('PASSWORD_ARGON2ID') ? password_hash($pw, PASSWORD_ARGON2ID) : password_hash($pw, PASSWORD_BCRYPT);
}

function staff_user(): ?array
{
    return $_SESSION['user'] ?? null;
}

function is_superadmin(): bool
{
    return !empty($_SESSION['user']['is_superadmin']);
}

/** Roles the signed-in user holds in the current election database. */
function staff_roles(): array
{
    $u = staff_user();
    $dbRow = db_current();
    if (!$u || !$dbRow) {
        return [];
    }
    static $cache = [];
    $k = $u['id'] . '|' . $dbRow['id'];
    if (!isset($cache[$k])) {
        $cache[$k] = array_column(rows('SELECT role_code FROM user_access WHERE user_id = ? AND database_id = ?', [$u['id'], $dbRow['id']], mdb()), 'role_code');
    }
    return $cache[$k];
}

function has_role(string ...$roles): bool
{
    return roles_allow(staff_roles(), $roles);
}

/**
 * Checks username and password. Returns ['status' => ok|invalid|locked|inactive|ip_blocked, 'user' => row|null, 'until' => datetime|null]
 */
function staff_attempt_login(string $username, string $password): array
{
    $ip = client_ip();
    $since = date('Y-m-d H:i:s', time() - STAFF_LOCK_MINUTES * 60);
    $ipFails = (int) val('SELECT COUNT(*) FROM login_attempts WHERE ip = ? AND success = 0 AND created_at >= ?', [$ip, $since], mdb());
    if ($ipFails >= IP_MAX_FAILS) {
        return ['status' => 'ip_blocked', 'user' => null, 'until' => null];
    }
    $user = row('SELECT * FROM users WHERE username = ?', [$username], mdb());
    $record = function (bool $ok) use ($username, $ip) {
        insert('login_attempts', ['username' => mb_substr($username, 0, 60), 'ip' => $ip, 'success' => $ok ? 1 : 0, 'created_at' => now()], mdb());
    };
    if (!$user) {
        password_verify($password, '$2y$10$abcdefghijklmnopqrstuuJ2Xq3t0Yh3D8bQ6M0n0FQpJ1f8o5S6'); // even timing
        $record(false);
        return ['status' => 'invalid', 'user' => null, 'until' => null];
    }
    if ($user['locked_until'] && strtotime($user['locked_until']) > time()) {
        $record(false);
        return ['status' => 'locked', 'user' => $user, 'until' => $user['locked_until']];
    }
    if (!password_verify($password, $user['password_hash'])) {
        $fails = (int) $user['failed_logins'] + 1;
        $until = null;
        if ($fails >= STAFF_MAX_FAILS) {
            $until = date('Y-m-d H:i:s', time() + STAFF_LOCK_MINUTES * 60);
            $fails = 0;
        }
        update('users', ['failed_logins' => $fails, 'locked_until' => $until], 'id = ?', [$user['id']], mdb());
        $record(false);
        master_audit('login_failed', ['username' => $username, 'locked' => (bool) $until]);
        return $until ? ['status' => 'locked', 'user' => $user, 'until' => $until] : ['status' => 'invalid', 'user' => $user, 'until' => null];
    }
    if (!(int) $user['is_active']) {
        $record(false);
        return ['status' => 'inactive', 'user' => $user, 'until' => null];
    }
    $record(true);
    $data = ['failed_logins' => 0, 'locked_until' => null];
    if (password_needs_rehash($user['password_hash'], defined('PASSWORD_ARGON2ID') ? PASSWORD_ARGON2ID : PASSWORD_BCRYPT)) {
        $data['password_hash'] = staff_password_hash($password);
    }
    update('users', $data, 'id = ?', [$user['id']], mdb());
    return ['status' => 'ok', 'user' => $user, 'until' => null];
}

function staff_2fa_row(int $userId): ?array
{
    return row('SELECT * FROM user_2fa WHERE user_id = ?', [$userId], mdb());
}

/** Verifies a 2FA code for a user, preventing reuse of the same code. */
function staff_verify_totp(int $userId, string $code): bool
{
    $r = staff_2fa_row($userId);
    if (!$r) {
        return false;
    }
    $secret = secret_decrypt($r['secret_enc']);
    if (!$secret) {
        return false;
    }
    $step = totp_verify($secret, $code, (int) $r['last_used_step']);
    if (!$step) {
        return false;
    }
    $data = ['last_used_step' => $step];
    if (strpos($r['secret_enc'], 'plain:') === 0) {
        $data['secret_enc'] = secret_encrypt($secret);
    }
    update('user_2fa', $data, 'user_id = ?', [$userId], mdb());
    return true;
}

function staff_pending(): ?array
{
    $p = $_SESSION['auth_pending'] ?? null;
    if (!$p || time() - $p['at'] > 300) {
        unset($_SESSION['auth_pending']);
        return null;
    }
    return $p;
}

function staff_finish_login(int $userId): void
{
    $u = row('SELECT * FROM users WHERE id = ?', [$userId], mdb());
    session_regenerate_id(true);
    unset($_SESSION['auth_pending']);
    $_SESSION['user'] = [
        'id' => (int) $u['id'],
        'username' => $u['username'],
        'full_name' => $u['full_name'],
        'is_superadmin' => (int) $u['is_superadmin'],
        'must_change' => (int) $u['must_change_password'],
        'last' => time(),
    ];
    $_SESSION['_csrf'] = bin2hex(random_bytes(32));
    update('users', ['last_login_at' => now()], 'id = ?', [$userId], mdb());
    master_audit('login', ['username' => $u['username']]);
    $list = staff_database_list($userId);
    if (count($list) === 1) {
        $_SESSION['db_id'] = (int) $list[0]['id'];
    }
}

/** Databases the user may open, each with 'roles'. Super Admins see every database. */
function staff_database_list(int $userId): array
{
    $u = row('SELECT is_superadmin FROM users WHERE id = ?', [$userId], mdb());
    $grants = rows('SELECT a.database_id, a.role_code FROM user_access a JOIN election_databases d ON d.id = a.database_id WHERE a.user_id = ?', [$userId], mdb());
    $roles = [];
    foreach ($grants as $g) {
        $roles[$g['database_id']][] = $g['role_code'];
    }
    $out = [];
    foreach (registry_all() as $d) {
        $has = isset($roles[$d['id']]);
        if (!$has && !(int) ($u['is_superadmin'] ?? 0)) {
            continue;
        }
        if (!(int) $d['is_active'] && !(int) ($u['is_superadmin'] ?? 0)) {
            continue;
        }
        $d['roles'] = $roles[$d['id']] ?? [];
        $out[] = $d;
    }
    return $out;
}

/** Called on every request: points db() at the staff user's chosen database. */
function staff_restore_database(): void
{
    $u = staff_user();
    if (!$u || empty($_SESSION['db_id'])) {
        return;
    }
    try {
        $row = registry_by_id((int) $_SESSION['db_id']);
    } catch (Throwable $e) {
        return;
    }
    if (!$row || (!(int) $row['is_active'] && !is_superadmin())) {
        unset($_SESSION['db_id']);
        return;
    }
    db_use($row);
}

function staff_select_database(int $dbId): bool
{
    $u = staff_user();
    foreach (staff_database_list((int) $u['id']) as $d) {
        if ((int) $d['id'] === $dbId) {
            $_SESSION['db_id'] = $dbId;
            db_use($d);
            master_audit('database_switched', ['database' => $d['code']]);
            return true;
        }
    }
    return false;
}

function staff_check_session(): void
{
    $u = staff_user();
    if (!$u) {
        $_SESSION['after_login'] = $_SERVER['REQUEST_URI'] ?? '';
        redirect('admin/login.php');
    }
    $idle = 30 * 60;
    if (db_current()) {
        try {
            $idle = max(5, (int) setting('staff_idle_minutes', '30')) * 60;
        } catch (Throwable $e) {
            $idle = 30 * 60;
        }
    }
    if (time() - (int) $u['last'] > $idle) {
        staff_logout();
        session_boot();
        flash('info', 'You were signed out after a period of inactivity.');
        redirect('admin/login.php');
    }
    $_SESSION['user']['last'] = time();
    $fresh = row('SELECT is_active, must_change_password, is_superadmin FROM users WHERE id = ?', [$u['id']], mdb());
    if (!$fresh || !(int) $fresh['is_active']) {
        staff_logout();
        redirect('admin/login.php');
    }
    $_SESSION['user']['is_superadmin'] = (int) $fresh['is_superadmin'];
    $_SESSION['user']['must_change'] = (int) $fresh['must_change_password'];
    $self = basename($_SERVER['SCRIPT_NAME'] ?? '');
    if ($_SESSION['user']['must_change'] && $self !== 'profile.php' && $self !== 'logout.php') {
        flash('info', 'Please set a new password before you continue.');
        redirect('admin/profile.php');
    }
}

/** Every staff page starts with this. An empty role list allows any role in the current database. */
function require_staff(array $roles = []): array
{
    staff_check_session();
    if (!db_current()) {
        redirect('admin/select_db.php');
    }
    if (!roles_allow(staff_roles(), $roles)) {
        audit('access_denied', ['page' => $_SERVER['SCRIPT_NAME'] ?? '', 'needs' => $roles], ['flagged' => true]);
        abort(403, 'Your account does not have access to this page.');
    }
    return staff_user();
}

function require_superadmin(): array
{
    staff_check_session();
    if (!is_superadmin()) {
        master_audit('access_denied', ['page' => $_SERVER['SCRIPT_NAME'] ?? '']);
        abort(403, 'Only the Super Admin can open this page.');
    }
    return staff_user();
}

function staff_logout(): void
{
    if (staff_user()) {
        try {
            master_audit('logout', []);
        } catch (Throwable $e) {
            error_log('[CES] logout audit: ' . $e->getMessage());
        }
    }
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'] ?? '', $p['secure'], $p['httponly']);
    }
    session_destroy();
}

/** Re-checks password and 2FA code for approvals and other sensitive steps. */
function staff_reauth(int $userId, string $password, string $code): bool
{
    $u = row('SELECT password_hash FROM users WHERE id = ?', [$userId], mdb());
    if (!$u || !password_verify($password, $u['password_hash'])) {
        return false;
    }
    return staff_verify_totp($userId, $code);
}

function user_name(?int $id): string
{
    if (!$id) {
        return '';
    }
    static $cache = [];
    if (!isset($cache[$id])) {
        $cache[$id] = (string) val('SELECT full_name FROM users WHERE id = ?', [$id], mdb());
    }
    return $cache[$id];
}
