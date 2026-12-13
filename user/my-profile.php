<?php
require_once __DIR__ . '/../includes/security.php';
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../includes/appointments.php';
$user_id = signed_in_id();
$patient_id = owned_patient_id($conn);
if (!$user_id || !$patient_id) {
    header('Location: ../login.php');
    exit;
}
$error_message = $success_message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_write(false);
    $phone = is_string($_POST['phone'] ?? null) ? trim($_POST['phone']) : '';
    $address = is_string($_POST['address'] ?? null) ? trim($_POST['address']) : '';
    $age = filter_var($_POST['age'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 120]]);
    $gender = $_POST['gender'] ?? '';
    if (!preg_match('/^[0-9]{11}$/D', $phone) || mb_strlen($address) > 255 || !$age
        || !in_array($gender, ['male', 'female', 'other'], true)) {
        $error_message = 'Check your profile information and enter an 11-digit phone number.';
    } else {
        $conn->begin_transaction();
        try {
            $conn->execute_query('UPDATE users SET phone_number = ?, age = ?, gender = ? WHERE id = ?', [$phone, $age, $gender, $user_id]);
            $conn->execute_query('UPDATE patients SET contact = ?, address = ?, age = ?, gender = ? WHERE user_id = ?',
                [$phone, $address, $age, $gender, $user_id]);
            $conn->commit();
            $success_message = 'Profile updated successfully.';
        } catch (mysqli_sql_exception $error) {
            $conn->rollback();
            $error_message = 'Your profile could not be updated.';
        }
    }
}
$user_info = $conn->execute_query(
    'SELECT u.email, u.role, u.created_at, u.google_subject, p.first_name, p.middle_name, p.last_name,
            p.contact AS phone_number, p.age, p.gender, p.address
     FROM users u JOIN patients p ON p.user_id = u.id WHERE u.id = ?',
    [$user_id]
)->fetch_assoc();
$history = $otherAppointments = [];
foreach (appointment_records($conn, $patient_id) as $visit) {
    if ($visit['state'] === 'done') {
        $history[] = $visit;
    } else {
        $otherAppointments[] = $visit;
    }
}
$hasDoneAppt = $history !== [];
$displayName = trim($user_info['first_name'] . ' ' . $user_info['middle_name'] . ' ' . $user_info['last_name']);
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>My Profile | E-LisTa Dental</title>
    <link rel="icon" type="image/png" href="../assets/images/elista-logo.png">
<link rel="stylesheet" href="../assets/css/user-style.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<style>
    /* Profile Page Specific Styles */
    body { 
        background-color: #f8fbff;
        display: flex;
        flex-direction: column;
        min-height: 100vh;
    }
    
    .profile-container {
        max-width: 800px;
        margin: 100px auto 2rem; /* Adjusted top margin to clear fixed header */
        display: grid;
        gap: 2rem;
    }

    /* Profile Header Card */
    .profile-header-card {
        background: white;
        border-radius: 20px;
        overflow: hidden;
        box-shadow: 0 10px 30px rgba(0,0,0,0.05);
        position: relative;
        border: 1px solid #edf2f7;
    }

    .profile-cover {
        height: 140px;
        background: linear-gradient(120deg, #3f9ddb, #48c279);
        position: relative;
    }
    
    .profile-cover::after {
        content: '';
        position: absolute;
        bottom: 0;
        left: 0;
        right: 0;
        height: 40px;
        background: linear-gradient(to top, rgba(255,255,255,1), transparent);
    }

    .profile-content {
        padding: 0 2.5rem 2.5rem;
        position: relative;
    }

    .avatar-wrapper {
        width: 110px;
        height: 110px;
        background: white;
        border-radius: 50%;
        padding: 5px;
        margin-top: -60px;
        box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        position: relative;
        z-index: 2;
        display: flex;
        align-items: center;
        justify-content: center;
    }

    .avatar-placeholder {
        width: 100%; height: 100%; border-radius: 50%;
        display: flex; align-items: center; justify-content: center;
        font-size: 3rem;
        /* Dynamic styles will be applied via JS/PHP */
        background: #e0f2fe; /* Default blue */
        color: #3f9ddb; /* Default blue */
    }
    .avatar-placeholder.female { background: #ffe4e6; color: #f06292; } /* Pink for female */
    .avatar-placeholder.other { background: #e6e6fa; color: #8a2be2; } /* Purple for other */

    .profile-title {
        margin-top: 1rem;
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        flex-wrap: wrap;
        gap: 1rem;
    }

    .user-name h2 {
        font-size: 1.8rem;
        color: #2b4a6f;
        margin: 0;
        font-weight: 700;
    }

    .role-badge {
        background: #e0f2fe;
        color: #0284c7;
        padding: 5px 12px;
        border-radius: 20px;
        font-size: 0.8rem;
        font-weight: 600;
        text-transform: uppercase;
        display: inline-block;
        margin-top: 5px;
    }

    .edit-profile-btn {
        background: white;
        border: 2px solid #3f9ddb;
        color: #3f9ddb;
        padding: 8px 20px;
        border-radius: 30px;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.2s;
        display: inline-flex;
        align-items: center;
        gap: 8px;
    }

    .edit-profile-btn:hover {
        background: #3f9ddb;
        color: white;
    }

    /* Info Grid */
    .info-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
        gap: 2rem;
        margin-top: 2.5rem;
        padding-top: 2rem;
        border-top: 1px solid #f0f0f0;
    }

    .info-item label {
        display: block;
        font-size: 0.85rem;
        color: #8898aa;
        margin-bottom: 0.5rem;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }

    .info-item div {
        font-size: 1.1rem;
        color: #334155;
        font-weight: 500;
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .info-item i { width: 20px; color: #cbd5e1; text-align: center; }
    
    .text-muted { color: #94a3b8; font-style: italic; }

    /* Review Section */
    .review-card {
        background: white;
        border-radius: 20px;
        padding: 2.5rem;
        box-shadow: 0 10px 30px rgba(0,0,0,0.05);
        border: 1px solid #edf2f7;
    }

    .review-header { text-align: center; margin-bottom: 2rem; }
    .review-header h3 { font-size: 1.5rem; color: #2b4a6f; }
    
    .appointment-locked {
        text-align: center;
        background: #fffbeb;
        border: 1px dashed #fbbf24;
        padding: 2rem;
        border-radius: 12px;
        color: #92400e;
    }

    /* Modal Improvements */
    .modal-overlay { 
        display: none;
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        justify-content: center;
        align-items: center;
        background: rgba(15, 23, 42, 0.6); 
        backdrop-filter: blur(4px);
        z-index: 1000;
    }
    .modal-box {
        background: white;
        border-radius: 20px;
        box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25);
        padding: 2rem;
        width: 95%;
        max-width: 450px;
        transform: scale(0.95);
        opacity: 0;
        transition: all 0.3s ease;
        position: relative;
    }
    .modal-overlay[style*="flex"] .modal-box {
        transform: scale(1);
        opacity: 1;
    }
    .modal-header h3 { font-size: 1.4rem; color: #1e293b; }
    .close-btn { 
        position: absolute; top: 20px; right: 20px;
        background: #f1f5f9; color: #64748b; border: none;
        width: 32px; height: 32px; border-radius: 50%;
        font-size: 1.2rem; cursor: pointer;
        display: flex; align-items: center; justify-content: center;
        transition: all 0.2s ease;
    }
    .close-btn:hover { background: #fee2e2; color: #ef4444; transform: rotate(90deg); }
    
    .form-group input {
        width: 100%;
        padding: 12px 15px;
        border: 2px solid #e2e8f0;
        border-radius: 10px;
        transition: 0.2s;
        font-size: 1rem;
    }
    .form-group input:focus, .form-group select:focus {
        border-color: #3f9ddb;
        outline: none;
        box-shadow: 0 0 0 3px rgba(63, 157, 219, 0.1);
    }
    .save-btn {
        background: linear-gradient(135deg, #3f9ddb, #2563eb);
        box-shadow: 0 4px 12px rgba(63, 157, 219, 0.3);
        transition: 0.3s;
    }
    .save-btn:hover { transform: translateY(-2px); box-shadow: 0 6px 16px rgba(63, 157, 219, 0.4); }

    /* Enhanced Review Styles */
    .review-textarea {
        width: 100%;
        height: 120px;
        padding: 1.2rem;
        border: 2px solid #f1f5f9;
        border-radius: 16px;
        background: #f8fafc;
        font-family: inherit;
        font-size: 0.95rem;
        resize: none;
        transition: all 0.3s ease;
        outline: none;
        margin-bottom: 1.2rem;
    }
    .review-textarea:focus {
        background: #fff;
        border-color: #3f9ddb;
        box-shadow: 0 10px 20px rgba(63, 157, 219, 0.05);
    }
    .submit-review-btn {
        height: 50px;
        border-radius: 12px;
        font-weight: 600;
        letter-spacing: 0.5px;
    }
</style>
</head>
<body>
    <header class="user-header">
        <img src="../assets/images/elista-logo.png" alt="E-LisTa Logo" class="logo">
        <h1>E-LisTa Dental</h1>
        <nav class="user-nav">
            <ul>
                <li><a href="index.php">Home</a></li>
                <li><a href="user-book.php">Book Appointment</a></li>
                <li><a href="user-services.php">Services</a></li>
                <li class="active"><a href="my-profile.php">Profile</a></li>
                <li><form action="logout.php" method="post" style="display:inline"><?= csrf_field() ?><button type="submit" style="border:0;background:none;color:inherit;font:inherit;cursor:pointer">Logout</button></form></li>
            </ul>
        </nav>
    </header>

<main class="user-content">
    <div class="profile-container">
        
        <?php if ($error_message): ?>
        <div style="background: #fee2e2; border: 1px solid #ef4444; color: #b91c1c; padding: 1rem; border-radius: 10px; margin-bottom: 1rem;">
            <i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($error_message); ?>
        </div>
        <?php endif; ?>
        <?php if ($success_message): ?>
        <div style="background: #dcfce7; border: 1px solid #22c55e; color: #15803d; padding: 1rem; border-radius: 10px; margin-bottom: 1rem;">
            <i class="fas fa-check-circle"></i> <?php echo htmlspecialchars($success_message); ?>
        </div>
        <?php endif; ?>

        <!-- Profile Info Card -->
        <div class="profile-header-card animate-up">
            <div class="profile-cover"></div>
            <div class="profile-content">
                <div class="avatar-wrapper">
                    <div class="avatar-placeholder <?php echo htmlspecialchars($user_info['gender'] ?? 'male'); ?>">
                        <i class="fas fa-user"></i>
                    </div>
                </div>
                
                <?php if ($user_info): ?>
                <div class="profile-title">
                    <div class="user-name">
                        <h2><?php echo htmlspecialchars($displayName); ?></h2>
                        <span class="role-badge"><i class="fas fa-crown"></i> <?php echo htmlspecialchars($user_info['role'] ?? 'user'); ?></span>
                    </div>
                    <button onclick="openEditModal()" class="edit-profile-btn">
                        <i class="fas fa-pen"></i> Edit Profile
                    </button>
                </div>

                <div class="info-grid">
                    <div class="info-item">
                        <label>Email Address</label>
                        <div><i class="fas fa-envelope"></i> <?php echo htmlspecialchars($user_info['email']); ?></div>
                    </div>

                    <div class="info-item">
                        <label>Phone Number</label>
                        <div>
                            <i class="fas fa-phone"></i> 
                            <?php echo $user_info['phone_number'] ? htmlspecialchars($user_info['phone_number']) : '<span class="text-muted">Not set</span>'; ?>
                        </div>
                    </div>

                    <div class="info-item">
                        <label>Address</label>
                        <div>
                            <i class="fas fa-map-marker-alt"></i> 
                            <?php echo $user_info['address'] ? htmlspecialchars($user_info['address']) : '<span class="text-muted">Not set</span>'; ?>
                        </div>
                    </div>

                    <div class="info-item">
                        <label>Age</label>
                        <div>
                            <i class="fas fa-birthday-cake"></i> 
                            <?php echo $user_info['age'] ? htmlspecialchars($user_info['age']) : '<span class="text-muted">-</span>'; ?>
                        </div>
                    </div>

                    <div class="info-item">
                        <label>Gender</label>
                        <div>
                            <i class="fas fa-user"></i> 
                            <?php echo $user_info['gender'] ? htmlspecialchars(ucfirst($user_info['gender'])) : '<span class="text-muted">Not set</span>'; ?>
                        </div>
                    </div>

                    <div class="info-item">
                        <label>Member Since</label>
                        <div><i class="fas fa-calendar-alt"></i> <?php echo htmlspecialchars(date('F j, Y', strtotime($user_info['created_at']))); ?></div>
                    </div>
                </div>
                <?php else: ?>
                <p style="padding: 2rem; text-align: center; color: #666;">Profile information unavailable.</p>
                <?php endif; ?>
            </div>
        </div>

        <!-- Appointment History Section -->
        <div class="review-card animate-up" style="margin-top: 1rem; padding: 2.5rem;">
            <div class="review-header">
                <h3><i class="fas fa-history"></i> Completed Visits</h3>
            </div>
            <div class="table-container" style="overflow-x: auto;">
                <table style="width: 100%; border-collapse: collapse; margin-top: 10px; font-size: 0.9rem;">
                    <thead>
                        <tr style="text-align: left; border-bottom: 2px solid #f0f7ff; color: #64748b;">
                            <th style="padding: 10px;">ID</th>
                            <th style="padding: 10px;">Date</th>
                            <th style="padding: 10px;">Dentist</th>
                            <th style="padding: 10px;">Service and visit details</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($history)): ?>
                            <tr><td colspan="4" style="padding: 20px; text-align: center; color: #94a3b8;">No records found.</td></tr>
                        <?php else: ?>
                            <?php foreach ($history as $h): ?>
                            <tr style="border-bottom: 1px solid #f8fafc;">
                                <td style="padding: 12px; font-weight: 600; color: #64748b;">#<?php echo $h['appointment_id']; ?></td>
                                <td style="padding: 12px; font-weight: 500;"><?php echo date('M j, Y', strtotime($h['appointment_date'])); ?></td>
                                <td style="padding: 12px;"><?php echo htmlspecialchars($h['dentist_name']); ?></td>
                                <td style="padding: 12px;"><?= htmlspecialchars(appointment_service_names($h)) ?><?php if ($h['visit_details']): ?><br><?= nl2br(htmlspecialchars($h['visit_details'])) ?><?php endif; ?></td>
                            </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <section class="review-card"><div class="review-header"><h3>Upcoming appointments and request status</h3></div>
<?php if (!$otherAppointments): ?><p>No outstanding appointment requests.</p><?php endif; ?>
<?php foreach ($otherAppointments as $visit): ?><p><strong><?= htmlspecialchars(ucfirst($visit['state'])) ?></strong> ? <?= htmlspecialchars($visit['appointment_date'] ?: '') ?> <?= htmlspecialchars(substr($visit['appointment_time'] ?: '', 0, 5)) ?> ? <?= htmlspecialchars($visit['dentist_name']) ?> ? <?= htmlspecialchars(appointment_service_names($visit)) ?></p><?php endforeach; ?>
</section>
<?php if (app_config('ELISTA_GOOGLE_CLIENT_ID') !== '' && !$user_info['google_subject']): ?>
<p><a href="../login.php">Link a Google account</a></p>
<?php endif; ?>
<!-- Leave a Review -->
        <section class="review-card animate-up" style="animation-delay: 0.1s;">
            <div class="review-header">
<h3>Write Your Review</h3>
                <p style="color:#64748b; font-size:0.95rem; margin-top:5px;">Share your experience after visiting the clinic.</p>
            </div>
            
            <?php if ($hasDoneAppt): ?>
            <form id="reviewForm" style="max-width:550px; margin:0 auto;">
                <textarea id="comment" class="review-textarea" placeholder="Write your review here..." required></textarea>
                <button type="submit" id="submitReviewBtn" class="btn save-btn submit-review-btn" style="width: 100%;">
                    <i class="fas fa-paper-plane"></i> Submit Review
                </button>
            </form>
            <script>
            document.addEventListener('DOMContentLoaded', function() {
                document.getElementById('reviewForm').addEventListener('submit', function(e) {
                    e.preventDefault();
                    const btn = document.getElementById('submitReviewBtn');
                    const originalContent = btn.innerHTML;
                    
                    // Set loading state
                    btn.disabled = true;
                    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Submitting...';

                    const formData = new FormData();
                    formData.append('comment', document.getElementById('comment').value);
                    
                    fetch('profile_review_action.php', {
                        method: 'POST',
                        headers: {'X-CSRF-Token': '<?= csrf_token() ?>'},
                        body: formData
                    }).then(res => res.json()).then(data => {
                        btn.disabled = false;
                        btn.innerHTML = originalContent;

                        if (data.success) {
                            alert(data.message);
                            document.getElementById('reviewForm').reset();
                        } else {
                            alert(data.message);
                        }
                    });
                });
            });
            </script>
            <?php else: ?>
            <div class="appointment-locked">
                <div style="background:#fef3c7; width:60px; height:60px; border-radius:50%; display:flex; align-items:center; justify-content:center; margin:0 auto 1rem;">
                    <i class="fas fa-lock" style="font-size:1.5rem; color:#d97706;"></i>
                </div>
                <h4 style="margin-bottom:0.5rem; color:#92400e; font-size:1.1rem;">Complete an appointment first</h4>
                <p style="color:#b45309; font-size:0.95rem; margin-bottom:1rem;">Finish your scheduled visit to unlock the review feature.</p>
                <a href="user-book.php" style="color:#3f9ddb; font-weight:600; text-decoration:none;">Book Appointment →</a>
            </div>
            <?php endif; ?>
        </section>
    </div>
</main>

<!-- Footer -->
<footer class="site-footer">
    <p>&copy; <?php echo date('Y'); ?> Dr. Joy F. Bernabe Dental Clinic. All rights reserved.</p>
    <p>📍 123 Smile Street, Barangay Happy | 📞 (02) 123-4567 | ✉️ info@elisadental.com</p>
    <p>🕒 Mon–Sat: 8AM–6PM | Closed Sundays</p>
</footer>

<!-- Edit Profile Modal -->
<div id="editProfileModal" class="modal-overlay">
    <div class="modal-box">
        <div class="modal-header">
            <h3>Edit Profile Details</h3>
            <button class="close-btn" onclick="closeEditModal()">&times;</button>
        </div>
        <form method="POST"><?= csrf_field() ?>
            <input type="hidden" name="action" value="update_profile">
            
            <div class="form-group">
                <label><i class="fas fa-phone"></i> Phone Number</label>
                <input type="text" name="phone" value="<?php echo htmlspecialchars($user_info['phone_number'] ?? ''); ?>" placeholder="09xxxxxxxxx" required>
            </div>
            
            <div class="form-group">
                <label><i class="fas fa-map-marker-alt"></i> Address</label>
                <input type="text" name="address" value="<?php echo htmlspecialchars($user_info['address'] ?? ''); ?>" placeholder="Complete Address">
            </div>

            <div class="form-group">
                <label><i class="fas fa-birthday-cake"></i> Age</label>
                <input type="number" name="age" value="<?php echo htmlspecialchars($user_info['age'] ?? ''); ?>" min="1" max="120">
            </div>
            
            <div class="form-group">
                <label><i class="fas fa-venus-mars"></i> Gender</label>
                <select name="gender" required>
                    <option value="male" <?php echo (($user_info['gender'] ?? 'male') === 'male') ? 'selected' : ''; ?>>Male</option>
                    <option value="female" <?php echo (($user_info['gender'] ?? 'male') === 'female') ? 'selected' : ''; ?>>Female</option>
                    <option value="other" <?php echo (($user_info['gender'] ?? 'male') === 'other') ? 'selected' : ''; ?>>Other</option>
                </select>
            </div>


            <button type="submit" class="btn save-btn" style="margin-top:1.5rem;">Save Changes</button>
        </form>
    </div>
</div>

<script>
function openEditModal() {
    document.getElementById('editProfileModal').style.display = 'flex';
}
function closeEditModal() {
    document.getElementById('editProfileModal').style.display = 'none';
}
</script>

</body>
</html>
