<?php
require_once __DIR__ . '/../includes/security.php';
require_once __DIR__ . '/../db.php';
require_admin($conn, false);
$displayName = $_SESSION['username'] ?? 'Admin';


// Fetch all reviews
$sql = "SELECT r.*, u.first_name, u.last_name, u.email 
        FROM reviews r 
        JOIN users u ON r.user_id = u.id 
        ORDER BY r.created_at DESC";
$result = $conn->query($sql);
$reviews = [];
if ($result) {
    while($row = $result->fetch_assoc()) $reviews[] = $row;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Manage Reviews | E-LisTa Admin</title>
    <link rel="stylesheet" href="../assets/css/dashboard-style.css">
    <link rel="stylesheet" href="../assets/css/patients-style.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .review-card-item {
            background: #fff; padding: 25px; border-radius: 15px; margin-bottom: 15px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.03); display: flex; justify-content: space-between;
            align-items: center; border-left: 5px solid #cbd5e1; transition: 0.3s;
        }
        .review-card-item.approved { border-left-color: #48c279; }
        .review-card-item.pending { border-left-color: #ecc529; }
        .review-info h4 { margin: 0; color: #2b4a6f; font-size: 1.1rem; }
        .review-info p { margin: 8px 0; color: #475569; font-style: italic; line-height: 1.5; }
        .review-info small { color: #94a3b8; font-size: 0.8rem; }
        .review-actions { display: flex; gap: 10px; }
        .status-badge { font-size: 10px; padding: 4px 10px; border-radius: 20px; font-weight: 700; text-transform: uppercase; margin-left: 10px; }
        .status-badge.approved { background: #dcfce7; color: #15803d; }
        .status-badge.pending { background: #fef3c7; color: #b45309; }
        .action-btn-circle { width: 40px; height: 40px; border-radius: 50%; border: none; cursor: pointer; display: flex; align-items: center; justify-content: center; transition: 0.2s; }
        .approve-btn { background: #dcfce7; color: #15803d; }
        .approve-btn:hover { background: #15803d; color: #fff; }
        .delete-btn { background: #fee2e2; color: #ef4444; }
        .delete-btn:hover { background: #ef4444; color: #fff; }
    </style>
</head>
<body>
    <div class="sidebar">
        <img src="../assets/images/user-icon.png" alt="Icon" class="icon">
        <p>Welcome, <?= htmlspecialchars($displayName); ?>!</p>
        <ul>
            <li><a href="dashboard.php"><i class="fas fa-chart-line"></i> Dashboard</a></li>
            <li><a href="patients.php"><i class="fas fa-user-injured"></i> Patients</a></li>
            <li><a href="appointments.php"><i class="fas fa-calendar-check"></i> Appointments</a></li>
            <li><a href="dentists.php"><i class="fas fa-user-md"></i> Dentists</a></li>
            <li><a href="services.php"><i class="fas fa-tooth"></i> Services</a></li>
            <li class="active"><a href="reviews.php"><i class="fas fa-star"></i> Reviews</a></li>
        </ul>
    </div>

    <div class="main-content">
        <div class="header">
            <h1>Patient Reviews</h1>
            <p><i class="fas fa-check-circle"></i> Approve or moderate reviews for the homepage</p>
        </div>

        <div class="stats-container">
            <?php if (empty($reviews)): ?>
                <div style="text-align:center; padding:50px; color:#94a3b8;">
                    <i class="fas fa-comment-slash" style="font-size:3rem; margin-bottom:15px;"></i>
                    <p>No reviews submitted yet.</p>
                </div>
            <?php else: ?>
                <?php foreach ($reviews as $r): 
                    $isApproved = $r['approved'] == 1;
                ?>
                <div class="review-card-item <?= $isApproved ? 'approved' : 'pending' ?>">
                    <div class="review-info">
                        <h4>
                            <?= htmlspecialchars($r['first_name'] . ' ' . $r['last_name']) ?>
                            <span class="status-badge <?= $isApproved ? 'approved' : 'pending' ?>">
                                <?= $isApproved ? 'Approved' : 'Pending' ?>
                            </span>
                        </h4>
                        <p>"<?= htmlspecialchars($r['comment']) ?>"</p>
                        <small><i class="far fa-clock"></i> Submitted on <?= date('M j, Y', strtotime($r['created_at'])) ?></small>
                    </div>
                    <div class="review-actions">
                        <?php if (!$isApproved): ?>
                            <button class="action-btn-circle approve-btn" onclick="updateStatus(<?= $r['id'] ?>, 'approve')" title="Approve Review">
                                <i class="fas fa-check"></i>
                            </button>
                        <?php else: ?>
                            <button class="action-btn-circle approve-btn" onclick="updateStatus(<?= $r['id'] ?>, 'disapprove')" title="Set to Pending" style="background:#f1f5f9; color:#64748b;">
                                <i class="fas fa-undo"></i>
                            </button>
                        <?php endif; ?>
                        <button class="action-btn-circle delete-btn" onclick="updateStatus(<?= $r['id'] ?>, 'delete')" title="Delete Review">
                            <i class="fas fa-trash"></i>
                        </button>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <script>
    function updateStatus(id, action) {
        const msg = action === 'delete' ? 'Delete this review?' : `Change status to ${action}?`;
        if (!confirm(msg)) return;

        fetch('reviews_action.php', {
            method: 'POST', headers: { 'Content-Type': 'application/json' , 'X-CSRF-Token': '<?= csrf_token() ?>'},
            body: JSON.stringify({ id: id, action: action })
        })
        .then(res => res.json())
        .then(data => {
            if (data.success) location.reload();
            else alert('Error: ' + data.message);
        });
    }
    </script>
</body>
</html>