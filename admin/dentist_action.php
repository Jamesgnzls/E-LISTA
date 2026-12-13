<?php
require_once __DIR__ . '/../includes/security.php';
require_once __DIR__ . '/../db.php';
require_admin($conn, true);
require_write();
header('Content-Type: application/json');

$data = $_POST ?: (json_decode(file_get_contents('php://input'), true) ?: []);
$action = $data['action'] ?? '';
$id = filter_var($data['id'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$photoPath = null;
$conn->begin_transaction();
try {
    $dentist = $id ? $conn->execute_query('SELECT photo FROM dentists WHERE dentist_id = ? FOR UPDATE', [$id])->fetch_assoc() : null;
    if ($id && !$dentist) {
        throw new DomainException('Dentist not found.');
    }

    if ($action === 'save') {
        foreach (['name', 'specialization', 'contact', 'email', 'status', 'schedule'] as $field) {
            if (!is_string($data[$field] ?? '')) {
                throw new DomainException('Enter valid dentist details.');
            }
        }
        $name = trim($data['name'] ?? '');
        $specialization = trim($data['specialization'] ?? '');
        $phone = trim($data['contact'] ?? '');
        $email = trim($data['email'] ?? '');
        $status = $data['status'] ?? '';
        $schedule = json_decode($data['schedule'] ?? '', true);
        if ($name === '' || mb_strlen($name) > 100 || mb_strlen($specialization) > 150 || strlen($phone) > 30
            || ($email !== '' && (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 100))
            || !in_array($status, ['Active', 'Inactive'], true) || !is_array($schedule)) {
            throw new DomainException('Check the dentist name, contact, status, and schedule.');
        }
        $windows = [];
        foreach ($schedule as $window) {
            if (!is_array($window)) {
                throw new DomainException('Enter a valid working interval.');
            }
            $day = $window['day'] ?? '';
            $start = $window['start'] ?? '';
            $end = $window['end'] ?? '';
            if (!in_array($day, ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'], true)
                || isset($windows[$day]) || !is_string($start) || !is_string($end)
                || !preg_match('/^(0[89]|1[0-8]):00$/D', $start) || !preg_match('/^(0[89]|1[0-8]):00$/D', $end)
                || $start >= $end || ($start === '12:00' && $end === '13:00')) {
                throw new DomainException('Set one working interval per day in whole hours between 8 AM and 6 PM.');
            }
            $windows[$day] = [$start . ':00', $end . ':00'];
        }
        if ($id) {
            $future = $conn->execute_query(
                "SELECT appointment_date, appointment_time FROM appointments WHERE dentist_id = ?
                 AND TIMESTAMP(appointment_date, appointment_time) > NOW() AND status IN ('pending', 'approved')",
                [$id]
            );
            foreach ($future as $visit) {
                $day = date('l', strtotime($visit['appointment_date']));
                $start = $visit['appointment_time'];
                $end = date('H:i:s', strtotime($start) + 3600);
                if ($status === 'Inactive' || !isset($windows[$day]) || $start < $windows[$day][0] || $end > $windows[$day][1]) {
                    throw new DomainException('Reschedule future appointments before changing this availability.');
                }
            }
        }
        $photo = $dentist['photo'] ?? null;
        $upload = $_FILES['photo'] ?? null;
        if ($upload && $upload['error'] !== UPLOAD_ERR_NO_FILE) {
            if ($upload['error'] !== UPLOAD_ERR_OK || $upload['size'] > 2000000) {
                throw new DomainException('Upload an image smaller than 2 MB.');
            }
            $image = @getimagesize($upload['tmp_name']);
            $extensions = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp'];
            $extension = $extensions[$image[2] ?? 0] ?? null;
            if (!$extension) {
                throw new DomainException('Upload a JPEG, PNG, or WebP image.');
            }
            $photo = bin2hex(random_bytes(16)) . '.' . $extension;
            $path = __DIR__ . '/../assets/images/' . $photo;
            if (!move_uploaded_file($upload['tmp_name'], $path)) {
                throw new RuntimeException('Upload failed.');
            }
            $photoPath = $path;
        }
        $fields = [$name, $specialization, $phone, $email, $status, $photo];
        if ($id) {
            $conn->execute_query('UPDATE dentists SET name=?, specialization=?, phone=?, email=?, status=?, photo=? WHERE dentist_id=?', [...$fields, $id]);
        } else {
            $conn->execute_query('INSERT INTO dentists (name, specialization, phone, email, status, photo) VALUES (?, ?, ?, ?, ?, ?)', $fields);
            $id = $conn->insert_id;
        }
        $conn->execute_query('DELETE FROM dentist_schedules WHERE dentist_id = ?', [$id]);
        foreach ($windows as $day => [$start, $end]) {
            $conn->execute_query('INSERT INTO dentist_schedules (dentist_id, day_of_week, start_time, end_time) VALUES (?, ?, ?, ?)', [$id, $day, $start, $end]);
        }
    } elseif ($id && in_array($action, ['archive', 'restore'], true)) {
        if ($action === 'archive' && $conn->execute_query(
            "SELECT appointment_id FROM appointments WHERE dentist_id = ? AND status IN ('pending', 'approved')
             AND TIMESTAMP(appointment_date, appointment_time) > NOW() LIMIT 1", [$id]
        )->fetch_assoc()) {
            throw new DomainException('Reschedule future appointments before deactivating this dentist.');
        }
        $conn->execute_query('UPDATE dentists SET status = ? WHERE dentist_id = ?', [$action === 'archive' ? 'Inactive' : 'Active', $id]);
    } else {
        throw new DomainException('Choose a valid dentist action.');
    }
    $conn->commit();
    echo json_encode(['success' => true, 'id' => $id]);
} catch (Throwable $error) {
    $conn->rollback();
    if ($photoPath) {
        unlink($photoPath);
    }
    reject_request($error instanceof DomainException ? 422 : 503,
        $error instanceof DomainException ? $error->getMessage() : 'The dentist record could not be saved.', true);
}
