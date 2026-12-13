<?php
require_once __DIR__ . '/../includes/security.php';
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../includes/appointments.php';
require_admin($conn, true);
require_write();
header('Content-Type: application/json');

$input = json_decode(file_get_contents('php://input'), true);
$action = $input['action'] ?? '';
$id = filter_var($input['id'] ?? 0, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 0;
try {
    switch ($action) {
        case 'add':
        case 'reschedule':
            $patientId = filter_var($input['patient_id'] ?? 0, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            $dentistId = filter_var($input['dentist_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
            if (!$patientId || $dentistId === false || ($action === 'reschedule' && !$id)) {
                throw new DomainException('Select a patient and a dentist.');
            }
            $services = is_array($input['services'] ?? null) ? $input['services'] : [];
            $id = book_visit($conn, $patientId, $dentistId, is_string($input['date'] ?? null) ? $input['date'] : '', is_string($input['time'] ?? null) ? $input['time'] : '',
                $services, $action === 'reschedule' ? $id : 0);
            notify_appointment($conn, $id, $action === 'reschedule' ? 'rescheduled' : 'requested');
            break;
        case 'status':
            $target = $input['status'] ?? '';
            $details = is_string($input['details'] ?? null) ? trim($input['details']) : '';
            $performed = is_string($input['performed'] ?? null) ? trim($input['performed']) : '';
            if (!in_array($target, ['approved', 'rejected', 'cancelled', 'done'], true) || mb_strlen($details) > 2000 || mb_strlen($performed) > 255) {
                throw new DomainException('Choose a valid status, a procedure up to 255 characters, and notes up to 2,000 characters.');
            }
            if (change_appointment_status($conn, $id, $target, null, $details, $performed) && $target !== 'done') {
                notify_appointment($conn, $id, $target);
            }
            break;
        case 'archive':
            $conn->execute_query(
                "UPDATE appointments SET archived = 1 WHERE appointment_id = ? AND status IN ('done', 'rejected', 'cancelled')",
                [$id]
            );
            if (!$conn->affected_rows) {
                throw new DomainException('Only completed, rejected, or cancelled appointments can be archived.');
            }
            break;
        default:
            throw new DomainException('Unknown appointment action.');
    }
    echo json_encode(['success' => true, 'id' => $id]);
} catch (DomainException $error) {
    reject_request(422, $error->getMessage(), true);
} catch (Throwable $error) {
    error_log('E-LISTA admin appointment operation failed.');
    reject_request(503, 'The appointment could not be saved. Please retry.', true);
}
