<?php
declare(strict_types=1);

function current_user(): ?array
{
    static $user = false;
    if ($user !== false) return $user;
    session_boot();
    $id = (int)($_SESSION['uid'] ?? 0);
    $user = $id ? one('SELECT id, name, email, created_at, last_login_at FROM users WHERE id = ?', [$id]) : null;
    return $user;
}

function require_admin(): array
{
    $u = current_user();
    if (!$u) {
        if (is_api_request()) json_out(['error' => 'Sua sessão terminou. Entre novamente.'], 401);
        $_SESSION['_after_login'] = $_SERVER['REQUEST_URI'] ?? '';
        redirect('/admin/entrar');
    }
    return $u;
}

function login_blocked(): bool
{
    $since = time() - 15 * 60;
    q('DELETE FROM login_attempts WHERE at < ?', [time() - 86400]);
    return (int)val('SELECT COUNT(*) FROM login_attempts WHERE ip = ? AND at > ?', [client_ip(), $since]) >= 8;
}

function attempt_login(string $email, string $password, bool $remember): bool
{
    $u = one('SELECT * FROM users WHERE email = ?', [$email]);
    if (!$u || !password_verify($password, $u['password_hash'])) {
        insert('login_attempts', ['ip' => client_ip(), 'at' => time()]);
        return false;
    }
    if (password_needs_rehash($u['password_hash'], PASSWORD_DEFAULT)) {
        update('users', ['password_hash' => password_hash($password, PASSWORD_DEFAULT)], (int)$u['id']);
    }
    session_boot();
    session_regenerate_id(true);
    $_SESSION['uid'] = (int)$u['id'];
    if ($remember) {
        $p = session_get_cookie_params();
        setcookie(session_name(), session_id(), [
            'expires' => time() + 60 * 60 * 24 * 30,
            'path' => $p['path'], 'secure' => $p['secure'], 'httponly' => true, 'samesite' => 'Lax',
        ]);
    }
    update('users', ['last_login_at' => now()], (int)$u['id']);
    q('DELETE FROM login_attempts WHERE ip = ?', [client_ip()]);
    return true;
}

function logout(): void
{
    session_boot();
    $_SESSION = [];
    $p = session_get_cookie_params();
    setcookie(session_name(), '', ['expires' => time() - 3600, 'path' => $p['path'], 'secure' => $p['secure'], 'httponly' => true, 'samesite' => 'Lax']);
    session_destroy();
}

function password_problem(string $pw): ?string
{
    if (mb_strlen($pw) < 8) return 'A senha precisa ter pelo menos 8 caracteres.';
    return null;
}
