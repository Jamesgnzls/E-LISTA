<?php
require_once __DIR__ . '/includes/security.php';
if (!signed_in_id()) {
    header('Location: login.php');
} else {
    require_once __DIR__ . '/db.php';
    header('Location: ' . (is_admin_account($conn) ? 'admin/dashboard.php' : 'user/index.php'));
}
exit;
