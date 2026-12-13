<?php
require_once __DIR__ . '/includes/accounts.php';
require_once __DIR__ . '/includes/mail.php';
require_once __DIR__ . '/db.php';
header('Referrer-Policy: no-referrer');
header('Cache-Control: no-store');
$error = $success = '';
$isVerified = false;
$input = $_SERVER['REQUEST_METHOD'] === 'POST' ? $_POST : $_GET;
$email = is_string($input['email'] ?? null) ? trim($input['email']) : '';
$token = is_string($input['token'] ?? null) ? $input['token'] : '';
$validToken = preg_match('/^[a-f0-9]{64}$/D', $token) && filter_var($email, FILTER_VALIDATE_EMAIL);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_write(false);
    if (isset($_POST['request_link'])) {
        $base = rtrim(app_config('ELISTA_BASE_URL'), '/');
        if (filter_var($email, FILTER_VALIDATE_EMAIL) && $base !== '' && time() >= ($_SESSION['reset_request_after'] ?? 0)) {
            $_SESSION['reset_request_after'] = time() + 30;
            $raw = bin2hex(random_bytes(32));
            $conn->execute_query(
                'UPDATE users SET reset_token = ?, reset_expiry = DATE_ADD(NOW(), INTERVAL 30 MINUTE)
                 WHERE email = ? AND (reset_expiry IS NULL OR reset_expiry <= DATE_ADD(NOW(), INTERVAL 29 MINUTE))',
                [hash('sha256', $raw), $email]
            );
            if ($conn->affected_rows) {
                $url = $base . '/forgotpass.php?' . http_build_query(['email' => $email, 'token' => $raw]);
                send_clinic_email($email, 'E-LISTA password reset', "Use this link within 30 minutes to reset your password:\n" . $url);
            }
        }
        $success = 'If the address is registered, a reset link will be sent.';
    } elseif (isset($_POST['reset_password'])) {
        $password = $_POST['new_password'] ?? '';
        if (!is_string($password) || !valid_password($password) || $password !== ($_POST['confirm_password'] ?? null)) {
            $error = 'Both passwords must match. ' . PASSWORD_HELP;
        } elseif ($validToken) {
            $conn->execute_query(
                'UPDATE users SET password = ?, reset_token = NULL, reset_expiry = NULL, session_version = session_version + 1
                 WHERE email = ? AND reset_token = ? AND reset_expiry > NOW()',
                [password_hash($password, PASSWORD_DEFAULT), $email, hash('sha256', $token)]
            );
            if ($conn->affected_rows) {
                end_session();
                $success = 'Password updated. Sign in with your new password.';
            } else {
                $error = 'This password reset link is invalid or expired.';
            }
        }
    }
}
if ($token !== '' && $success === '') {
    $isVerified = $validToken && (bool) $conn->execute_query(
        'SELECT id FROM users WHERE email = ? AND reset_token = ? AND reset_expiry > NOW()',
        [$email, hash('sha256', $token)]
    )->fetch_assoc();
    if (!$isVerified) {
        $error = 'This password reset link is invalid or expired.';
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>E-LisTa Forgot Password</title>
    <!-- Favicon -->
    <link rel="icon" type="image/png" href="assets/images/elista-logo.png">
    <!-- CSS -->
    <link rel="stylesheet" href="assets/css/login-style.css">
    <!-- Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600&display=swap" rel="stylesheet">
    <!-- Font Awesome for Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>

<body>

    <div class="login-container">
        <!-- Back Link -->
        <a href="login.php" class="back-top-left">&larr; Back</a>
        
        <!-- Icon and Header -->
        <img src="assets/images/forgot-pass-icon.png" alt="icon" class="icon">
        <h2><?php echo $isVerified ? 'Set New Password' : 'Reset Password'; ?></h2>
        <p>
            <?php 
                if ($isVerified) echo 'Verification successful! You can now set your new password below.';
                elseif ($success) echo 'Check your inbox if you requested a reset link.';
                else echo 'Enter your registered email to receive a secure reset link.';
            ?>
        </p>

        <!-- Message Area -->
        <div class="message-area">
            <?php 
                if ($error) echo '<div class="error">'. htmlspecialchars($error) .'</div>';
                if ($success) echo '<div class="success">'. htmlspecialchars($success) .'</div>';
            ?>
        </div>

        <!-- Form -->
        <form method="post" autocomplete="off"><?= csrf_field() ?>

            <?php if (!$isVerified && !$success): ?>
                <!-- Stage 1: Ask for Email -->
                <div class="input-group">
                    <label for="email">Enter your Email Address</label>
                    <input type="email" id="email" name="email" placeholder="registered@gmail.com" required>
                </div>
                <input type="submit" name="request_link" value="Send Verification Link">

            <?php elseif ($isVerified && !$success): ?>
                <!-- Stage 2: Reset Form (Visible only after clicking email link) -->
                <input type="hidden" name="email" value="<?php echo htmlspecialchars($email); ?>">
                <input type="hidden" name="token" value="<?php echo htmlspecialchars($token); ?>">

                <div class="input-group">
                    <label for="new_password">New Password</label>
                    <div class="password-container">
                        <input type="password" id="new_password" name="new_password" required minlength="8">
                        <i class="fas fa-eye toggle-password" data-target="new_password"></i>
                    </div>
                </div>

                <div class="input-group">
                    <label for="confirm_password">Confirm New Password</label>
                    <div class="password-container">
                        <input type="password" id="confirm_password" name="confirm_password" required minlength="8"><small><?= PASSWORD_HELP ?></small>
                        <i class="fas fa-eye toggle-password" data-target="confirm_password"></i>
                    </div>
                </div>
                <input type="submit" name="reset_password" value="Update Password">

            <?php elseif ($success): ?>
                <a href="login.php">
                    <button type="button" class="back-btn">Back to Log In</button>
                </a>
            <?php endif; ?>

        </form>

    </div>

    <!-- Firebase Configuration -->
    

    <script>
        // Toggle Password Visibility
        document.querySelectorAll('.toggle-password').forEach(icon => {
            icon.addEventListener('click', function () {
                const targetId = this.getAttribute('data-target');
                const passwordInput = document.getElementById(targetId);
                
                const type = passwordInput.getAttribute('type') === 'password' ? 'text' : 'password';
                passwordInput.setAttribute('type', type);
                
                // Toggle the eye / eye-slash icon
                this.classList.toggle('fa-eye');
                this.classList.toggle('fa-eye-slash');
            });
        });
    </script>
</body>
</html>