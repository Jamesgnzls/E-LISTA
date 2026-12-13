<?php
ini_set('display_errors', '0');
require_once __DIR__ . '/config.php';
if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.use_strict_mode', '1');
    session_set_cookie_params([
        'path' => '/',
        'secure' => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || str_starts_with(app_config('ELISTA_BASE_URL'), 'https://'),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    if (!session_start()) {
        http_response_code(503);
        exit('Sessions are temporarily unavailable.');
    }
}

function csrf_token(): string
{
    return $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . csrf_token() . '">';
}

function reject_request(int $status, string $message, bool $json = false): never
{
    http_response_code($status);
    if ($json) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => $message, 'error' => $message]);
    } else {
        echo htmlspecialchars($message, ENT_QUOTES, 'UTF-8');
    }
    exit;
}

function require_write(bool $json = true): void
{
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        header('Allow: POST');
        reject_request(405, 'Use POST for this action.', $json);
    }
    $token = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? $_POST['csrf'] ?? '';
    if (!is_string($token) || !hash_equals(csrf_token(), $token)) {
        reject_request(403, 'Your session has expired. Refresh and try again.', $json);
    }
}

function signed_in_id(): int
{
    return ($_SESSION['loggedin'] ?? false) === true ? (int) ($_SESSION['userid'] ?? 0) : 0;
}

function require_admin(mysqli $db, bool $json = false): void
{
    $userId = signed_in_id();
    if (!$userId && !$json) {
        header('Location: ../login.php');
        exit;
    }
    if (!is_admin_account($db)) {
        reject_request($userId ? 403 : 401, 'Administrator access is required.', $json);
    }
}

function is_admin_account(mysqli $db): bool
{
    $id = signed_in_id();
    if (!$id || !isset($_SESSION['session_version'])) {
        return false;
    }
    return (bool) $db->execute_query(
        "SELECT id FROM users WHERE id = ? AND role = 'admin' AND admin_authorized = 1 AND session_version = ?",
        [$id, $_SESSION['session_version']]
    )->fetch_assoc();
}

function owned_patient_id(mysqli $db): int
{
    $userId = signed_in_id();
    if (!$userId || !isset($_SESSION['session_version'])) {
        return 0;
    }
    $row = $db->execute_query('SELECT p.id FROM patients p JOIN users u ON u.id = p.user_id WHERE p.user_id = ? AND u.session_version = ?', [$userId, $_SESSION['session_version']])->fetch_assoc();
    return (int) ($row['id'] ?? 0);
}

function end_session(): void
{
    $_SESSION = [];
    $cookie = session_get_cookie_params();
    setcookie(session_name(), '', time() - 3600, $cookie['path'], $cookie['domain'], $cookie['secure'], $cookie['httponly']);
    session_destroy();
}

function json_for_html(mixed $value): string
{
    return json_encode($value, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_INVALID_UTF8_SUBSTITUTE);
}

