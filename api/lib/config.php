<?php
// config.php - App configuration and utility helpers

// Enable strict types
declare(strict_types=1);

// Basic environment helper
function env(string $key, ?string $default = null): ?string {
    $val = getenv($key);
    if ($val === false || $val === '') {
        return $default;
    }
    return $val;
}

// CORS (basic for development). Use CORS_ORIGIN to restrict in production.
$origin = $_SERVER['HTTP_ORIGIN'] ?? '*';
$allowedOrigin = env('CORS_ORIGIN', '*');
header('Access-Control-Allow-Credentials: true');
header('Access-Control-Allow-Headers: Content-Type, Authorization');
header('Access-Control-Allow-Methods: GET, POST, PUT, PATCH, DELETE, OPTIONS');
header('Access-Control-Allow-Origin: ' . ($allowedOrigin === '*' ? '*' : $allowedOrigin));
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'OPTIONS') {
    http_response_code(204);
    exit;
}

// Sessions
if (session_status() === PHP_SESSION_NONE) {
    // Use secure session cookie attributes when possible
    $secure = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on';
    session_set_cookie_params([
        'lifetime' => 60 * 60 * 24 * 30,
        'path' => '/',
        'domain' => '',
        'secure' => $secure,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_name('LPSESSID');
    session_start();
}

// Database configuration
const DB_CHARSET = 'utf8mb4';
$DB_HOST = env('DB_HOST', '127.0.0.1');
$DB_PORT = env('DB_PORT', '3306');
$DB_NAME = env('DB_NAME', 'learn_platform');
$DB_USER = env('DB_USER', 'root');
$DB_PASS = env('DB_PASS', '');

// AI configuration
$OPENAI_API_KEY = env('OPENAI_API_KEY', null);
$OPENAI_MODEL = env('OPENAI_MODEL', 'gpt-4o-mini');
$OPENAI_API_BASE = env('OPENAI_API_BASE', 'https://api.openai.com/v1');

// GitHub / Google OAuth (placeholders)
$GITHUB_CLIENT_ID = env('GITHUB_CLIENT_ID', null);
$GITHUB_CLIENT_SECRET = env('GITHUB_CLIENT_SECRET', null);
$GOOGLE_CLIENT_ID = env('GOOGLE_CLIENT_ID', null);
$GOOGLE_CLIENT_SECRET = env('GOOGLE_CLIENT_SECRET', null);

// Helper: emit JSON response
function json_response($data, int $status = 200): void {
    http_response_code($status);
    header('Content-Type: application/json');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

// Helper: standard error response
function error_response(string $message, int $status = 400, array $extra = []): void {
    $payload = array_merge(['error' => $message], $extra);
    json_response($payload, $status);
}

// Helper: read JSON body
function read_json_body(): array {
    $raw = file_get_contents('php://input');
    if ($raw === false || $raw === '') {
        return [];
    }
    $data = json_decode($raw, true);
    return is_array($data) ? $data : [];
}
