<?php
require_once __DIR__ . '/../includes/security.php';
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../includes/appointments.php';
$patientId = owned_patient_id($conn);
if (!$patientId) {
    reject_request(401, 'Sign in as a patient to manage appointments.', true);
}
require_write();
header('Content-Type: application/json');

$input = json_decode(file_get_contents('php://input'), true);
try {
    if (($input['action'] ?? '') === 'cancel') {
        $id = filter_var($input['id'] ?? 0, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 0;
        if (change_appointment_status($conn, $id, 'cancelled', $patientId)) {
            notify_appointment($conn, $id, 'cancelled');
        }
        echo json_encode(['success' => true, 'message' => 'Appointment cancelled.']);
    } else {
        $dentistId = filter_var($input['dentist'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
        if ($dentistId === false || !is_array($input['services'] ?? null)) {
            throw new DomainException('Select a dentist and one to three services.');
        }
        $id = book_visit($conn, $patientId, $dentistId, is_string($input['date'] ?? null) ? $input['date'] : '', is_string($input['time'] ?? null) ? $input['time'] : '', $input['services']);
        notify_appointment($conn, $id, 'requested');
        echo json_encode(['success' => true, 'id' => $id, 'message' => 'The clinic will review your request.']);
    }
} catch (DomainException $error) {
    reject_request(422, $error->getMessage(), true);
} catch (Throwable $error) {
    error_log('E-LISTA patient appointment operation failed.');
    reject_request(503, 'The appointment could not be saved. Please retry.', true);
}
