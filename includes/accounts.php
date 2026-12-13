<?php
require_once __DIR__ . '/security.php';

const PASSWORD_HELP = 'Use 8 to 72 bytes with an uppercase letter, a number, and a symbol.';

function valid_password(string $password): bool
{
    $length = strlen($password);
    return $length >= 8 && $length <= 72 && !str_contains($password, "\0")
        && preg_match('/[A-Z]/', $password) && preg_match('/[0-9]/', $password)
        && preg_match('/[^\w\s]|_/u', $password);
}

function create_patient_profile(mysqli $db, int $userId): void
{
    $db->execute_query(
        "INSERT INTO patients (user_id, first_name, middle_name, last_name, age, contact, gender, type)
         SELECT id, first_name, middle_name, last_name, age, phone_number, gender, 'new' FROM users WHERE id = ?
         ON DUPLICATE KEY UPDATE user_id = VALUES(user_id)",
        [$userId]
    );
}

function establish_login(mysqli $db, array $account): string
{
    $role = $account['role'] === 'admin' && $account['admin_authorized'] ? 'admin' : 'user';
    if ($role === 'user') {
        create_patient_profile($db, (int) $account['id']);
    }
    session_regenerate_id(true);
    $_SESSION = [
        'loggedin' => true,
        'userid' => (int) $account['id'],
        'username' => trim(implode(' ', array_filter([$account['first_name'], $account['middle_name'], $account['last_name']]))),
        'email' => $account['email'],
        'role' => $role,
        'session_version' => (int) $account['session_version'],
    ];
    return $role === 'admin' ? 'admin/dashboard.php' : 'user/index.php';
}

