<?php
require_once __DIR__ . '/config.php';

function send_clinic_email(string $email, string $subject, string $message): bool
{
    $key = app_config('ELISTA_SENDGRID_API_KEY');
    $sender = app_config('ELISTA_FROM_EMAIL');
    if ($key === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)
        || !filter_var($sender, FILTER_VALIDATE_EMAIL) || !function_exists('curl_init')) {
        return false;
    }
    $handle = curl_init('https://api.sendgrid.com/v3/mail/send');
    curl_setopt_array($handle, [
        CURLOPT_POST => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 3,
        CURLOPT_TIMEOUT => 7,
        CURLOPT_HTTPHEADER => ['Authorization: Bearer ' . $key, 'Content-Type: application/json'],
        CURLOPT_POSTFIELDS => json_encode([
            'personalizations' => [['to' => [['email' => $email]]]],
            'from' => ['email' => $sender],
            'subject' => $subject,
            'content' => [['type' => 'text/plain', 'value' => $message]],
            'tracking_settings' => ['click_tracking' => ['enable' => false, 'enable_text' => false], 'open_tracking' => ['enable' => false]],
        ]),
    ]);
    curl_exec($handle);
    $accepted = curl_getinfo($handle, CURLINFO_RESPONSE_CODE) === 202;
    curl_close($handle);
    if (!$accepted) {
        error_log('E-LISTA mail provider did not accept a message.');
    }
    return $accepted;
}
