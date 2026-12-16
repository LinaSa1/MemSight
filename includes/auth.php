<?php
declare(strict_types=1);

function current_user(): ?array
{
    if (empty($_SESSION['user_id'])) {
        return null;
    }

    static $cached = null;
    if ($cached !== null) {
        return $cached;
    }

    $stmt = db()->prepare('SELECT id, full_name, email, username, organization, role, is_active FROM investigators WHERE id = ? LIMIT 1');
    $stmt->execute([(int) $_SESSION['user_id']]);
    $user = $stmt->fetch();
    if (!$user || !(int) $user['is_active']) {
        logout_user();
        return null;
    }
    $cached = $user;
    return $cached;
}

function require_login(): void
{
    if (!current_user()) {
        flash('warning', 'Please sign in to access MemSight analysis tools.');
        redirect('login.php');
    }
}

function attempt_login(string $usernameOrEmail, string $password): bool
{
    $stmt = db()->prepare(
        'SELECT * FROM investigators WHERE (username = ? OR email = ?) AND is_active = 1 LIMIT 1'
    );
    $stmt->execute([$usernameOrEmail, $usernameOrEmail]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($password, $user['password_hash'])) {
        return false;
    }

    session_regenerate_id(true);
    $_SESSION['user_id'] = (int) $user['id'];
    $_SESSION['username'] = $user['username'];

    db()->prepare('UPDATE investigators SET last_login = NOW() WHERE id = ?')->execute([(int) $user['id']]);
    log_action((int) $user['id'], 'login', 'Investigator signed in');
    return true;
}

function register_user(string $fullName, string $email, string $username, string $password, ?string $organization = null): array
{
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return ['ok' => false, 'error' => 'Invalid email address.'];
    }
    if (strlen($username) < 3 || !preg_match('/^[A-Za-z0-9_.-]+$/', $username)) {
        return ['ok' => false, 'error' => 'Username must be 3+ characters (letters, numbers, ._-).'];
    }
    if (strlen($password) < 8) {
        return ['ok' => false, 'error' => 'Password must be at least 8 characters.'];
    }

    $hash = password_hash($password, PASSWORD_DEFAULT);
    try {
        $stmt = db()->prepare(
            'INSERT INTO investigators (full_name, email, username, password_hash, organization) VALUES (?, ?, ?, ?, ?)'
        );
        $stmt->execute([$fullName, $email, $username, $hash, $organization]);
        $id = (int) db()->lastInsertId();
        log_action($id, 'register', 'New investigator registered');
        return ['ok' => true, 'id' => $id];
    } catch (PDOException $e) {
        if ((int) $e->errorInfo[1] === 1062) {
            return ['ok' => false, 'error' => 'Email or username already exists.'];
        }
        return ['ok' => false, 'error' => 'Registration failed. Please try again.'];
    }
}

function logout_user(): void
{
    $uid = $_SESSION['user_id'] ?? null;
    if ($uid) {
        log_action((int) $uid, 'logout', 'Investigator signed out');
    }
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
}
