<?php
require_once __DIR__ . '/accounts.php';
require_once dirname(__DIR__) . '/db.php';

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_write(false);
    foreach (['first_name', 'middle_name', 'last_name', 'email', 'phone', 'address', 'age', 'gender', 'password'] as $field) {
        if (!is_string($_POST[$field] ?? '')) {
            $_POST[$field] = '';
        }
    }
    $first = trim($_POST['first_name'] ?? '');
    $middle = trim($_POST['middle_name'] ?? '');
    $last = trim($_POST['last_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $gender = $_POST['gender'] ?? 'other';
    $age = filter_var($_POST['age'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 120]]);
    $password = $_POST['password'] ?? '';
    if ($first === '' || $last === '' || max(mb_strlen($first), mb_strlen($middle), mb_strlen($last)) > 50) {
        $error = 'Enter your first and last names. Each name can have up to 50 characters.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 150) {
        $error = 'Enter a valid email address.';
    } elseif (!preg_match('/^[0-9]{11}$/D', $phone) || $age === false || mb_strlen($address) > 200
        || !in_array($gender, ['male', 'female', 'other'], true) || !isset($_POST['terms'])) {
        $error = 'Check your phone number, age, address, and acceptance of the terms.';
    } elseif (!valid_password($password)) {
        $error = PASSWORD_HELP;
    } else {
        $conn->begin_transaction();
        try {
            $conn->execute_query(
                'INSERT INTO users (first_name, middle_name, last_name, age, email, phone_number, password, gender)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
                [$first, $middle, $last, $age, $email, $phone, password_hash($password, PASSWORD_DEFAULT), $gender]
            );
            $id = $conn->insert_id;
            create_patient_profile($conn, $id);
            $conn->execute_query('UPDATE patients SET address = ? WHERE user_id = ?', [$address, $id]);
            $conn->commit();
            $account = $conn->execute_query('SELECT * FROM users WHERE id = ?', [$id])->fetch_assoc();
            header('Location: ' . $rootPrefix . establish_login($conn, $account));
            exit;
        } catch (mysqli_sql_exception $exception) {
            $conn->rollback();
            $error = $exception->getCode() === 1062 ? 'Email already exists.' : 'Account creation failed. Please try again.';
        }
    }
}
