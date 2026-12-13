<?php
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
require_once __DIR__ . '/includes/mail.php';
$email = $argv[1] ?? '';
if (!send_clinic_email($email, 'E-LISTA configuration test', 'This is an E-LISTA configuration test.')) {
    fwrite(STDERR, "Message was not accepted. Verify the test address and configuration.\n");
    exit(1);
}
echo "The provider accepted the message. Check the test inbox for delivery.\n";
