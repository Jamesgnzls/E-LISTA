<?php
$rootPrefix = '../';
require __DIR__ . '/../includes/signup-handler.php';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Create Account</title>
    <link rel="icon" type="image/png" href="assets/images/elista-logo.png">
    <link rel="stylesheet" href="assets/css/login-style.css">
    <!-- Font Awesome for Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600&display=swap" rel="stylesheet">
    <style>
        .password-hint {
            font-size: 11px;
            color: #666;
            margin-top: -10px;
            margin-bottom: 15px;
            line-height: 1.4;
        }
        /* Modal Styles */
        .modal-overlay {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.6);
            z-index: 1000;
            justify-content: center;
            align-items: center;
        }
        .modal-content {
            background: white;
            padding: 30px;
            border-radius: 15px;
            max-width: 600px;
            width: 90%;
            max-height: 80vh;
            overflow-y: auto;
            position: relative;
            box-shadow: 0 10px 30px rgba(0,0,0,0.3);
        }
        .modal-header {
            border-bottom: 1px solid #eee;
            padding-bottom: 10px;
            margin-bottom: 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .modal-header h3 { margin: 0; color: #2b4a6f; }
        .close-modal {
            background: none;
            border: none;
            font-size: 28px;
            cursor: pointer;
            color: #888;
        }
        .modal-body { line-height: 1.6; color: #444; font-size: 14px; }
        .modal-body h4 { color: #3f9ddb; margin-top: 15px; }
    </style>
</head>

<body>

    <div class="login-container">
        <!-- Back Button -->
        <a href="login.php" class="back-top-left">&larr; Back</a>
        
        <!-- Image and Header Text -->
        <img src="assets/images/signup-icon.png" alt="icon" class="icon">
        <h2>Create an Account</h2>
        <p>Please fill out the form below to sign up.</p>

        <!-- Message Area (Only Errors will show here now) -->
        <div class="message-area">
            <?php 
                if ($error) echo '<div class="error">'. htmlspecialchars($error) .'</div>';
            ?>
        </div>

        <!-- Form -->
        <form method="post"><?= csrf_field() ?>

            <div class="name-grid">
                <div class="input-group">
                    <label for="first_name">First Name</label>
                    <input type="text" id="first_name" name="first_name" required maxlength="50" value="<?php echo isset($_POST['first_name']) ? htmlspecialchars($_POST['first_name']) : ''; ?>">
                </div>
                <div class="input-group">
                    <label for="middle_name">Middle Name</label>
                    <input type="text" id="middle_name" name="middle_name" maxlength="50" value="<?php echo isset($_POST['middle_name']) ? htmlspecialchars($_POST['middle_name']) : ''; ?>">
                </div>
                <div class="input-group">
                    <label for="last_name">Last Name</label>
                    <input type="text" id="last_name" name="last_name" required maxlength="50" value="<?php echo isset($_POST['last_name']) ? htmlspecialchars($_POST['last_name']) : ''; ?>">
                </div>
                <div class="input-group">
                    <label for="age">Age</label>
                    <input type="number" id="age" name="age" required min="1" max="120" value="<?php echo isset($_POST['age']) ? htmlspecialchars($_POST['age']) : ''; ?>">
                </div>
            </div>

            <div class="input-group">
                <label for="email">Email Address</label>
                <input type="email" id="email" name="email" required value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>">
            </div>

            <div class="input-group">
                <label for="phone">Phone Number</label>
                <input type="text" id="phone" name="phone" placeholder="09xxxxxxxxx" maxlength="11" required value="<?php echo isset($_POST['phone']) ? htmlspecialchars($_POST['phone']) : ''; ?>">
            </div>

            <div class="input-group">
                <label for="address">Address</label>
                <input type="text" id="address" name="address" placeholder="e.g. Blk 5 Lot 12, Phase 2, San Roque, Antipolo City" maxlength="200" value="<?php echo isset($_POST['address']) ? htmlspecialchars($_POST['address']) : ''; ?>">
            </div>

            <div class="input-group">
                <label for="password">Create Password</label>
                <div class="password-container">
                    <input type="password" id="password" name="password" required minlength="8" maxlength="72"><small><?= PASSWORD_HELP ?></small>
                    <i class="fas fa-eye" id="togglePassword"></i>
                </div>
            </div>
            
            <div class="password-hint">
                Must be 8+ chars, with Uppercase, Number & Special Char.
            </div>

            <div class="input-group">
                <label>Gender</label>
                <div style="display:flex; gap: 20px;">
                    <label style="font-weight: normal;"><input type="radio" name="gender" value="male" required <?php echo (isset($_POST['gender']) && $_POST['gender'] === 'male') ? 'checked' : ''; ?>> Male</label>
                    <label style="font-weight: normal;"><input type="radio" name="gender" value="female" required <?php echo (isset($_POST['gender']) && $_POST['gender'] === 'female') ? 'checked' : ''; ?>> Female</label>
                    <label style="font-weight: normal;"><input type="radio" name="gender" value="other" required <?php echo (isset($_POST['gender']) && $_POST['gender'] === 'other') ? 'checked' : ''; ?>> Other</label>
                </div>
            </div>

            <div class="input-group" style="display:flex; align-items:center; gap:10px; margin-bottom: 20px;">
                <input type="checkbox" id="terms" name="terms" required style="width: auto; margin-top: 0;">
                <label for="terms" style="margin-bottom:0; font-size:12px; cursor:pointer;">I agree to the <a href="javascript:void(0)" onclick="openModal('termsModal')" style="color: #005b96; text-decoration: underline;">Terms & Conditions</a></label>
            </div>

            <input type="submit" value="Sign Up">

        </form>

    </div>

    <!-- Terms Modal -->
    <div id="termsModal" class="modal-overlay">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Terms and Conditions</h3>
                <button class="close-modal" onclick="closeModal('termsModal')">&times;</button>
            </div>
            <div class="modal-body">
                <p>Last Updated: March 2026</p>
                <h4>1. Acceptance of Terms</h4>
                <p>By creating an account or booking an appointment with Dr. Joy F. Bernabe Dental Clinic through E-LisTa, you agree to be bound by these terms and conditions.</p>
                <h4>2. Appointment Policy</h4>
                <p>Patients are encouraged to arrive 15 minutes before their scheduled time. If you are more than 15 minutes late, the clinic reserves the right to reschedule your appointment.</p>
                <h4>3. Cancellation & Rescheduling</h4>
                <p>Please notify the clinic at least 24 hours in advance if you need to cancel or reschedule. Frequent "No-Shows" may result in temporary suspension of online booking privileges.</p>
                <h4>4. Medical Records</h4>
                <p>You agree to provide accurate and complete medical history. All information provided is protected under the Data Privacy Act of 2012.</p>
                <h4>5. Treatment Consent</h4>
                <p>Formal written consent will be required for specific dental procedures during your physical visit.</p>
                <p style="margin-top: 20px; text-align: center; color: #888;">Questions? Contact us at 📞 (02) 123-4567</p>
            </div>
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

        function openModal(id) {
            document.getElementById(id).style.display = 'flex';
        }
        function closeModal(id) {
            document.getElementById(id).style.display = 'none';
        }
        window.onclick = function(event) {
            if (event.target.className === 'modal-overlay') {
                event.target.style.display = 'none';
            }
        }
    </script>

</body>
</html>