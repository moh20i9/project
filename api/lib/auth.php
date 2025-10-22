<?php
// auth.php - Authentication helpers
declare(strict_types=1);

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/db.php';

function sanitize_email(string $email): string {
    return strtolower(trim($email));
}

function find_user_by_email(PDO $db, string $email): ?array {
    $stmt = $db->prepare('SELECT * FROM users WHERE email = ? LIMIT 1');
    $stmt->execute([$email]);
    $user = $stmt->fetch();
    return $user ?: null;
}

function get_user_by_id(PDO $db, int $userId): ?array {
    $stmt = $db->prepare('SELECT id, email, name, avatar_url, xp, level, created_at FROM users WHERE id = ?');
    $stmt->execute([$userId]);
    $user = $stmt->fetch();
    return $user ?: null;
}

function login_user(int $userId): array {
    $_SESSION['user_id'] = $userId;
    $db = get_db();
    $user = get_user_by_id($db, $userId);
    return $user ?? [];
}

function logout_user(): void {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
    }
    session_destroy();
}

function current_user(): ?array {
    $userId = $_SESSION['user_id'] ?? null;
    if (!$userId) {
        return null;
    }
    $db = get_db();
    return get_user_by_id($db, (int)$userId);
}

function require_login(): array {
    $user = current_user();
    if (!$user) {
        error_response('Unauthorized', 401);
    }
    return $user;
}

function ensure_password_rules(string $password): void {
    if (strlen($password) < 8) {
        error_response('Password must be at least 8 characters');
    }
}

function random_token(int $length = 32): string {
    return rtrim(strtr(base64_encode(random_bytes($length)), '+/', '-_'), '=');
}
