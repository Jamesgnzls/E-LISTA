<?php
require_once __DIR__ . '/../includes/security.php';
require_once __DIR__ . '/../db.php';
require_admin($conn, true);
require_write();
header('Content-Type: application/json');
try {
    $action = $_GET['action'] ?? '';
    $id = filter_var($_POST['id'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if ($action === 'archive') {
        $archived = $_POST['archived'] ?? '';
        if (!$id || !in_array($archived, ['0', '1'], true)) {
            reject_request(422, 'Select a patient and an archive action.', true);
        }
        $conn->execute_query('UPDATE patients SET archived = ? WHERE id = ?', [(int) $archived, $id]);
    } elseif ($action === 'add') {
        $values = [];
        foreach (['first_name', 'middle_name', 'last_name', 'type', 'contact', 'address', 'gender'] as $field) {
            $values[$field] = is_string($_POST[$field] ?? null) ? trim($_POST[$field]) : '';
        }
        $age = filter_var($_POST['age'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 120]]);
        if ($values['first_name'] === '' || $values['last_name'] === '' || $age === false
            || !in_array($values['type'], ['new', 'existing', 'active'], true)
            || !in_array($values['gender'], ['male', 'female', 'other'], true)
            || max(mb_strlen($values['first_name']), mb_strlen($values['middle_name']), mb_strlen($values['last_name'])) > 100
            || mb_strlen($values['contact']) > 50 || mb_strlen($values['address']) > 255) {
            reject_request(422, 'Check the patient name, age, status, and contact details.', true);
        }
        $params = [$values['first_name'], $values['middle_name'], $values['last_name'], $age,
                   $values['type'], $values['contact'], $values['address'], $values['gender']];
        if ($id) {
            $conn->execute_query(
                'UPDATE patients SET first_name=?, middle_name=?, last_name=?, age=?, type=?, contact=?, address=?, gender=? WHERE id=?',
                [...$params, $id]
            );
        } else {
            $conn->execute_query(
                'INSERT INTO patients (first_name, middle_name, last_name, age, type, contact, address, gender) VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
                $params
            );
        }
    } else {
        reject_request(400, 'Unknown patient action.', true);
    }
    echo json_encode(['success' => true]);
} catch (mysqli_sql_exception $error) {
    reject_request(503, 'The patient record could not be saved.', true);
}
