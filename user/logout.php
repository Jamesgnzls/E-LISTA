<?php
require_once __DIR__ . '/../includes/security.php';
require_write(false);
end_session();
header('Location: ../login.php');
exit;
