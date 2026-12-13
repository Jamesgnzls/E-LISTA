<?php
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
require_once dirname(__DIR__) . '/db.php';

try {
    switch ($argv[1] ?? '') {
        case 'migrate':
            $conn->multi_query(file_get_contents(__DIR__ . '/001-clinic-workflow.sql'));
            while ($conn->more_results()) {
                $conn->next_result();
            }
            echo "Migration 001 applied.\n";
            break;

        case 'grant-admin':
        case 'revoke-admin':
            $email = $argv[2] ?? '';
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                throw new InvalidArgumentException('Enter the email of an existing, verified staff account.');
            }
            $grant = $argv[1] === 'grant-admin';
            $conn->execute_query('UPDATE users SET role = ?, admin_authorized = ? WHERE email = ?', [$grant ? 'admin' : 'user', (int) $grant, $email]);
            echo $conn->affected_rows ? "Access updated.\n" : "No change. Verify the account and current role.\n";
            break;

        case 'link-patient':
            $id = filter_var($argv[2] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            $email = $argv[3] ?? '';
            if (!$id || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                throw new InvalidArgumentException('Provide a verified patient ID and account email.');
            }
            $conn->execute_query(
                'UPDATE patients p JOIN users u ON u.email = ? AND u.admin_authorized = 0
                 SET p.user_id = u.id WHERE p.id = ? AND p.user_id IS NULL',
                [$email, $id]
            );
            echo $conn->affected_rows ? "Patient linked.\n" : "No matching unlinked patient or account.\n";
            break;

        default:
            fwrite(STDERR, "Usage: php setup/clinic.php migrate | grant-admin EMAIL | revoke-admin EMAIL | link-patient PATIENT_ID EMAIL\n");
            exit(1);
    }
} catch (InvalidArgumentException $error) {
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
    exit(1);
} catch (mysqli_sql_exception $error) {
    fwrite(STDERR, 'Database operation failed (error ' . $error->getCode() . "). Verify schema, permissions, and uniqueness.\n");
    exit(1);
}
