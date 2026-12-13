<?php
require_once __DIR__ . '/includes/accounts.php';
require_once __DIR__ . '/google.php';
require_once __DIR__ . '/db.php';
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_write(false);
    $email = is_string($_POST['email'] ?? null) ? trim($_POST['email']) : '';
    $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
    $account = $conn->execute_query('SELECT * FROM users WHERE email = ?', [$email])->fetch_assoc();
    if ($account && password_verify($password, $account['password'])) {
        header('Location: ' . establish_login($conn, $account));
        exit;
    }
    $error = 'Invalid email or password.';
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>E-LisTa Login</title>
    <!-- Favicon -->
    <link rel="icon" type="image/png" href="assets/images/elista-logo.png">
    <!-- CSS -->
    <link rel="stylesheet" href="assets/css/login-style.css">
    <!-- Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600&display=swap" rel="stylesheet">
    <!-- Font Awesome for Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Google Identity Services -->
    <script src="https://accounts.google.com/gsi/client" async defer></script>
</head>
<body>

    <div class="login-container">
        <!-- Logo and Header -->
        <img src="assets/images/elista-logo.png" alt="Logo" class="logo">
        <h2>Welcome to E-LISTA</h2>
        <p>Please enter your details to start your session.</p>

        
        <!-- Message Area -->
        <div class="message-area">
            <?php 
                if (!empty($error)) {
                    echo '<div class="error">' . htmlspecialchars($error) . '</div>';
                }
            ?>
        </div>

        <!-- Login Form -->
        <form method="POST" autocomplete="off"><?= csrf_field() ?>
            <div class="input-group">
                <label for="email">Email Address</label>
                <!-- type="email" helps validation on mobile/browser -->
                <input type="email" id="email" name="email" required autocomplete="off">
            </div>

            <div class="input-group">
                <label for="password">Password</label>
                <div class="password-container">
                    <input type="password" id="password" name="password" required autocomplete="new-password">
                    <i class="fas fa-eye" id="togglePassword"></i>
                </div>
            </div>

            <input type="submit" value="Login">
        </form>

        <!-- Google Sign In Button -->
        <div style="margin-top: 15px; display: flex; justify-content: center;">
            <div id="g_id_onload"
                 data-client_id="<?= htmlspecialchars(GOOGLE_CLIENT_ID) ?>" data-nonce="<?= csrf_token() ?>"
                 data-callback="handleCredentialResponse"
                 data-auto_prompt="false">
            </div>
            <div class="g_id_signin"
                 data-type="standard"
                 data-size="large"
                 data-theme="outline"
                 data-text="sign_in_with"
                 data-shape="rectangular"
                 data-logo_alignment="left">
            </div>
        </div>

        <script>
        // Toggle Password Visibility
        document.getElementById('togglePassword').addEventListener('click', function () {
            const passwordInput = document.getElementById('password');
            const type = passwordInput.getAttribute('type') === 'password' ? 'text' : 'password';
            passwordInput.setAttribute('type', type);
            
            // Toggle the eye / eye-slash icon
            this.classList.toggle('fa-eye-slash');
        });

        function handleCredentialResponse(response) {
            fetch('google_login.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/json', 'X-CSRF-Token': '<?= csrf_token() ?>'},
                body: JSON.stringify({ token: response.credential })
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) { window.location.href = data.redirectUrl; } 
                else { alert(data.message); }
            });
        }
        </script>

        <!-- Extra Links -->
        <div class="extra-links">
            <a href="forgotpass.php" class="forgot">Forgot password?</a>
            <p class="signup-text">
                Don't have an account yet?
                <a href="signup.php" class="signup">Sign up here.</a>
            </p>
        </div>
    </div>

</body>
</html>