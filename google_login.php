<?php
require_once __DIR__ . '/includes/accounts.php';
require_once __DIR__ . '/google.php';
require_write();
require_once __DIR__ . '/db.php';
header('Content-Type: application/json');
if (GOOGLE_CLIENT_ID === '') {
    reject_request(503, 'Google sign-in is not configured.', true);
}

function google_token_claims(string $token): ?array
{
    $parts = explode('.', $token);
    if (count($parts) !== 3 || strlen($token) > 8192) {
        return null;
    }
    [$encodedHeader, $encodedClaims, $encodedSignature] = $parts;
    $decode = static fn(string $part) => base64_decode(strtr($part, '-_', '+/'), true);
    $header = json_decode($decode($encodedHeader) ?: '', true);
    $claims = json_decode($decode($encodedClaims) ?: '', true);
    $signature = $decode($encodedSignature);
    if (($header['alg'] ?? '') !== 'RS256' || !is_string($header['kid'] ?? null) || !$signature
        || ($claims['aud'] ?? '') !== GOOGLE_CLIENT_ID
        || !in_array($claims['iss'] ?? '', ['accounts.google.com', 'https://accounts.google.com'], true)
        || !is_int($claims['exp'] ?? null) || $claims['exp'] <= time()
        || ($claims['nonce'] ?? '') !== csrf_token()
        || ($claims['email_verified'] ?? false) !== true
        || !is_string($claims['sub'] ?? null) || $claims['sub'] === '' || strlen($claims['sub']) > 255
        || !filter_var($claims['email'] ?? '', FILTER_VALIDATE_EMAIL) || strlen($claims['email']) > 150) {
        return null;
    }
    $context = stream_context_create(['http' => ['timeout' => 5, 'follow_location' => 0]]);
    $keys = json_decode(@file_get_contents('https://www.googleapis.com/oauth2/v1/certs', false, $context) ?: '', true);
    $cert = $keys[$header['kid']] ?? null;
    return is_string($cert) && openssl_verify("$encodedHeader.$encodedClaims", $signature, $cert, OPENSSL_ALGO_SHA256) === 1
        ? $claims : null;
}

$input = json_decode(file_get_contents('php://input'), true);
$claims = google_token_claims(is_string($input['token'] ?? null) ? $input['token'] : '');
if (!$claims) {
    reject_request(401, 'Google sign-in could not be verified.', true);
}
try {
    $email = $claims['email'];
    $subject = $claims['sub'];
    $account = $conn->execute_query('SELECT * FROM users WHERE google_subject = ?', [$subject])->fetch_assoc();
    if (!$account) {
        $account = $conn->execute_query('SELECT * FROM users WHERE email = ?', [$email])->fetch_assoc();
        $authoritative = str_ends_with(strtolower($email), '@gmail.com') || !empty($claims['hd']);
        if (!$authoritative || ($account && $account['google_subject'] !== null)) {
            reject_request(403, 'Use your email and password for this account.', true);
        }
        if ($account) {
            if (signed_in_id() !== (int) $account['id'] || !isset($_SESSION['session_version'])
                || (int) $_SESSION['session_version'] !== (int) $account['session_version']) {
                reject_request(409, 'Sign in with your password, then return to the sign-in page to link Google.', true);
            }
            $conn->execute_query('UPDATE users SET google_subject = ? WHERE id = ? AND google_subject IS NULL', [$subject, $account['id']]);
            $account = $conn->execute_query('SELECT * FROM users WHERE google_subject = ?', [$subject])->fetch_assoc();
        } else {
            $conn->execute_query(
                'INSERT INTO users (first_name, last_name, email, password, google_subject) VALUES (?, ?, ?, ?, ?)',
                [mb_substr((string) ($claims['given_name'] ?? ''), 0, 100), mb_substr((string) ($claims['family_name'] ?? ''), 0, 100),
                 $email, password_hash(bin2hex(random_bytes(32)), PASSWORD_DEFAULT), $subject]
            );
            $account = $conn->execute_query('SELECT * FROM users WHERE id = ?', [$conn->insert_id])->fetch_assoc();
        }
    }
    if (!$account) {
        reject_request(409, 'Google sign-in changed. Please try again.', true);
    }
    echo json_encode(['success' => true, 'redirect' => establish_login($conn, $account)]);
} catch (mysqli_sql_exception $error) {
    reject_request(409, 'Google sign-in could not be completed. Please try again.', true);
}
