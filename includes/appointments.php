<?php
require_once __DIR__ . '/mail.php';

function booking_datetime(string $date, string $time): DateTimeImmutable
{
    $value = DateTimeImmutable::createFromFormat('!Y-m-d H:i', "$date $time");
    if (!$value || $value->format('Y-m-d H:i') !== "$date $time" || $value <= new DateTimeImmutable()
        || $value->format('N') === '7' || $value->format('i') !== '00'
        || !in_array((int) $value->format('G'), [8, 9, 10, 11, 13, 14, 15, 16, 17], true)) {
        throw new DomainException('Select a future clinic time slot from Monday to Saturday.');
    }
    return $value;
}

function appointment_service_names(array $appointment): string
{
    if (($appointment['state'] ?? null) === 'done' && !empty($appointment['performed_services'])) {
        return $appointment['performed_services'];
    }
    $names = $appointment['service_list'] ?: ($appointment['current_services'] ?? '');
    if (!$names && preg_match('/Services:\s*(.+)/i', $appointment['notes'] ?? '', $match)) {
        $names = $match[1];
    }
    return $names ?: 'Service not recorded';
}

function appointment_records(mysqli $db, ?int $patientId = null): array
{
    $filter = $patientId === null ? 'WHERE a.archived = 0' : 'WHERE a.patient_id = ?';
    $result = $db->execute_query(
        "SELECT a.*, LOWER(a.status) AS state, d.name AS dentist_name, d.phone AS dentist_phone,
                CONCAT_WS(' ', p.first_name, NULLIF(p.middle_name, ''), p.last_name) AS patient_name,
                p.type AS patient_type,
                (SELECT GROUP_CONCAT(s.service_name ORDER BY s.service_id SEPARATOR ', ') FROM services s
                 WHERE FIND_IN_SET(s.service_id, REPLACE(a.service_id, ' ', ''))) AS current_services
         FROM appointments a
         JOIN patients p ON p.id = a.patient_id
         JOIN dentists d ON d.dentist_id = a.dentist_id
         $filter ORDER BY a.appointment_date DESC, a.appointment_time DESC, a.appointment_id DESC",
        $patientId === null ? [] : [$patientId]
    );
    return $result->fetch_all(MYSQLI_ASSOC);
}

function book_visit(mysqli $db, int $patientId, int $dentistId, string $date, string $time, array $services, int $rescheduleId = 0): int
{
    $when = booking_datetime($date, $time);
    $time = $when->format('H:i:s');
    $day = $when->format('l');
    if (!$rescheduleId && (count($services) < 1 || count($services) > 3)) {
        throw new DomainException('Select one to three services.');
    }
    $db->begin_transaction();
    try {
        $patient = $db->execute_query('SELECT archived FROM patients WHERE id = ? FOR UPDATE', [$patientId])->fetch_assoc();
        if (!$patient || $patient['archived']) {
            throw new DomainException('Select an active patient.');
        }
        if ($rescheduleId) {
            $visit = $db->execute_query('SELECT status, archived FROM appointments WHERE appointment_id = ? AND patient_id = ? FOR UPDATE', [$rescheduleId, $patientId])->fetch_assoc();
            if (!$visit || $visit['archived'] || !in_array(strtolower($visit['status']), ['pending', 'approved'], true)) {
                throw new DomainException('Only pending or approved visits can be rescheduled.');
            }
        }

        // Lock dentist rows in ID order. Every booking and schedule edit locks the same rows.
        $dentists = $db->execute_query(
            "SELECT dentist_id FROM dentists WHERE status = 'Active' AND (? = 0 OR dentist_id = ?)
             ORDER BY dentist_id FOR UPDATE",
            [$dentistId, $dentistId]
        )->fetch_all(MYSQLI_ASSOC);
        $existing = $db->execute_query(
            "SELECT appointment_id FROM appointments WHERE patient_id = ? AND appointment_id <> ?
             AND status IN ('pending', 'approved') FOR UPDATE",
            [$patientId, $rescheduleId]
        )->fetch_assoc();
        if ($existing) {
            throw new DomainException('The patient already has a pending or approved appointment.');
        }
        $selected = 0;
        foreach ($dentists as $dentist) {
            $id = (int) $dentist['dentist_id'];
            $slot = $db->execute_query(
                "SELECT id FROM dentist_schedules
                 WHERE dentist_id = ? AND day_of_week = ? AND start_time <= ?
                 AND end_time >= ADDTIME(?, '01:00:00') LIMIT 1 FOR UPDATE",
                [$id, $day, $time, $time]
            )->fetch_assoc();
            if (!$slot) {
                continue;
            }
            $occupied = $db->execute_query(
                "SELECT appointment_id FROM appointments WHERE dentist_id = ? AND appointment_date = ?
                 AND appointment_time < ADDTIME(?, '01:00:00') AND ADDTIME(appointment_time, '01:00:00') > ?
                 AND appointment_id <> ? AND status IN ('pending', 'approved', 'done') LIMIT 1 FOR UPDATE",
                [$id, $date, $time, $time, $rescheduleId]
            )->fetch_assoc();
            if (!$occupied) {
                $selected = $id;
                break;
            }
        }
        if (!$selected) {
            throw new DomainException('That dentist or time is unavailable. Choose another slot.');
        }
        if ($rescheduleId) {
            $db->execute_query(
                'UPDATE appointments SET dentist_id = ?, appointment_date = ?, appointment_time = ? WHERE appointment_id = ?',
                [$selected, $date, $time, $rescheduleId]
            );
            $appointmentId = $rescheduleId;
        } else {
            $serviceIds = $serviceNames = [];
            foreach ($services as $service) {
                if (!is_string($service) || $service === '' || mb_strlen($service) > 150) {
                    throw new DomainException('Choose available services from the list.');
                }
                $record = $db->execute_query(
                    'SELECT service_id, service_name FROM services WHERE service_name = ? AND archived = 0 ORDER BY service_id LIMIT 1',
                    [$service]
                )->fetch_assoc();
                if (!$record || in_array($record['service_id'], $serviceIds, true)) {
                    throw new DomainException('Choose distinct services from the list.');
                }
                $serviceIds[] = $record['service_id'];
                $serviceNames[] = $record['service_name'];
            }
            $db->execute_query(
                "INSERT INTO appointments (patient_id, dentist_id, service_id, service_list, appointment_date, appointment_time, status)
                 VALUES (?, ?, ?, ?, ?, ?, 'pending')",
                [$patientId, $selected, implode(',', $serviceIds), implode(', ', $serviceNames), $date, $time]
            );
            $appointmentId = $db->insert_id;
        }
        $db->commit();
        return $appointmentId;
    } catch (Throwable $error) {
        $db->rollback();
        throw $error;
    }
}

function change_appointment_status(mysqli $db, int $id, string $target, ?int $owner = null, string $details = '', string $performed = ''): bool
{
    $db->begin_transaction();
    try {
        $row = $db->execute_query('SELECT * FROM appointments WHERE appointment_id = ? FOR UPDATE', [$id])->fetch_assoc();
        if (!$row || ($owner !== null && $owner !== (int) $row['patient_id'])) {
            throw new DomainException('Appointment not found.');
        }
        $status = strtolower($row['status']);
        if ($status === $target) {
            $db->commit();
            return false;
        }
        $allowed = [
            'pending' => ['approved', 'rejected', 'cancelled'],
            'approved' => ['done', 'cancelled'],
        ];
        if ($row['archived'] || !in_array($target, $allowed[$status] ?? [], true)
            || ($owner !== null && $target !== 'cancelled')) {
            throw new DomainException('This appointment cannot change to the requested status.');
        }

        $scheduled = strtotime($row['appointment_date'] . ' ' . $row['appointment_time']);
        if ($owner !== null && $status === 'approved' && $scheduled < time() + 86400) {
            throw new DomainException('Please contact the clinic to cancel an approved visit within 24 hours.');
        }
        if ($target === 'done') {
            if (!$scheduled || $scheduled > time()) {
                throw new DomainException('Complete the appointment after the scheduled visit begins.');
            }
            $row['current_services'] = $db->execute_query(
                "SELECT GROUP_CONCAT(service_name ORDER BY service_id SEPARATOR ', ') AS names
                 FROM services WHERE FIND_IN_SET(service_id, REPLACE(?, ' ', ''))",
                [$row['service_id']]
            )->fetch_assoc()['names'];
            $services = appointment_service_names($row);
            $performed = $performed !== '' ? $performed : mb_substr($services, 0, 255);
            $db->execute_query(
                "UPDATE appointments SET status = 'done', completed_at = NOW(), service_list = ?, performed_services = ?, visit_details = ?
                 WHERE appointment_id = ?",
                [$services, $performed, $details, $id]
            );
            $patientType = stripos($performed, 'braces') === false ? 'existing' : 'active';
            $db->execute_query(
                "UPDATE patients SET type = ? WHERE id = ? AND (type = 'new' OR (? = 'active' AND type = 'existing'))",
                [$patientType, $row['patient_id'], $patientType]
            );
        } else {
            $db->execute_query('UPDATE appointments SET status = ? WHERE appointment_id = ?', [$target, $id]);
        }
        $db->commit();
        return true;
    } catch (Throwable $error) {
        $db->rollback();
        throw $error;
    }
}

function notify_appointment(mysqli $db, int $id, string $event): void
{
    try {
        $row = $db->execute_query(
            'SELECT u.email FROM appointments a JOIN patients p ON p.id = a.patient_id
             JOIN users u ON u.id = p.user_id WHERE a.appointment_id = ?',
            [$id]
        )->fetch_assoc();
        if ($row) {
            send_clinic_email($row['email'], 'E-LISTA appointment update', "Your appointment #$id was $event. Sign in to E-LISTA to see the details.");
        }
    } catch (Throwable $error) {
        error_log('E-LISTA could not send an appointment notification.');
    }
}

function scheduled_dentists(mysqli $db): array
{
    $dentists = [];
    $rows = $db->query("SELECT d.dentist_id, d.name, s.day_of_week, s.start_time, s.end_time
                       FROM dentists d LEFT JOIN dentist_schedules s ON s.dentist_id = d.dentist_id
                       WHERE d.status = 'Active' ORDER BY d.name, d.dentist_id");
    foreach ($rows as $row) {
        $id = (int) $row['dentist_id'];
        $dentists[$id] ??= ['dentist_id' => $id, 'name' => $row['name'], 'hours' => []];
        if ($row['day_of_week'] !== null) {
            $dentists[$id]['hours'][$row['day_of_week']][] = [
                'start' => substr($row['start_time'], 0, 5), 'end' => substr($row['end_time'], 0, 5),
            ];
        }
    }
    foreach ($dentists as &$dentist) {
        $dentist['schedule'] = array_keys($dentist['hours']);
    }
    return array_values($dentists);
}

function busy_clinic_slots(mysqli $db): array
{
    return $db->query(
        "SELECT dentist_id, CONCAT(appointment_date, ' ', appointment_time) AS datetime, LOWER(status) AS status
         FROM appointments WHERE appointment_date >= CURDATE() AND appointment_time IS NOT NULL
         AND status IN ('pending', 'approved', 'done')"
    )->fetch_all(MYSQLI_ASSOC);
}
