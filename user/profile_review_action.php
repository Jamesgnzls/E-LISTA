<?php
require_once __DIR__ . '/../includes/security.php';
require_once __DIR__ . '/../db.php';
$patientId = owned_patient_id($conn);
if (!$patientId) {
    reject_request(401, 'Sign in as a patient to submit a review.', true);
}
require_write();
header('Content-Type: application/json');
$comment = is_string($_POST['comment'] ?? null) ? trim($_POST['comment']) : '';
if (mb_strlen($comment) < 10 || mb_strlen($comment) > 2000) {
    reject_request(422, 'Enter a review between 10 and 2,000 characters.', true);
}
$userId = signed_in_id();
$conn->begin_transaction();
try {
    $conn->execute_query('SELECT id FROM users WHERE id = ? FOR UPDATE', [$userId]);
    $visit = $conn->execute_query(
        "SELECT appointment_id FROM appointments WHERE patient_id = ? AND status = 'done'
         ORDER BY appointment_date DESC, appointment_id DESC LIMIT 1",
        [$patientId]
    )->fetch_assoc();
    if (!$visit) {
        $conn->rollback();
        reject_request(403, 'Complete an appointment before leaving a review.', true);
    }
    if ($conn->execute_query('SELECT id FROM reviews WHERE user_id = ? AND (appointment_id = ? OR approved = 1) LIMIT 1',
        [$userId, $visit['appointment_id']])->fetch_assoc()) {
        $conn->rollback();
        reject_request(409, 'You already submitted a review.', true);
    }
    $conn->execute_query('INSERT INTO reviews (user_id, appointment_id, comment) VALUES (?, ?, ?)', [$userId, $visit['appointment_id'], $comment]);
    $conn->commit();
    echo json_encode(['success' => true, 'message' => 'Review submitted for approval.']);
} catch (mysqli_sql_exception $error) {
    $conn->rollback();
    reject_request(503, 'The review could not be saved.', true);
}
