<?php
// Handles both forms on index.php: registration and login.
declare(strict_types=1);
require __DIR__ . '/connect.php';
require_form_post();

$email    = strtolower(field('email'));
$password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';

if (isset($_POST['signUp'])) {
    $form  = 'index.php?form=register';
    $first = field('firstName');
    $last  = field('lastName');

    if ($first === '' || $last === '' || mb_strlen($first) > 50 || mb_strlen($last) > 50) {
        flash('error', 'Enter a first and last name, up to 50 characters each.', $form);
    }
    if (strlen($email) > 100 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        flash('error', 'Enter a valid email address.', $form);
    }
    if (strlen($password) < 8 || strlen($password) > 72) {   // bcrypt ignores bytes past 72
        flash('error', 'Use a password of 8 to 72 characters.', $form);
    }

    $hash = password_hash($password, PASSWORD_BCRYPT);
    try {
        db()->execute_query(
            'INSERT INTO users (firstName, lastName, email, password) VALUES (?, ?, ?, ?)',
            [$first, $last, $email, $hash]
        );
    } catch (mysqli_sql_exception $e) {
        // The UNIQUE key decides, so two simultaneous sign-ups can't both succeed.
        if ($e->getCode() === 1062) {
            flash('error', 'That email is already registered.', $form);
        }
        throw $e;
    }
    flash('ok', 'Account created. Sign in to start chatting.', 'index.php');
}

$user = db()->execute_query('SELECT id, password FROM users WHERE email = ?', [$email])->fetch_assoc();

if (!$user || !password_verify($password, $user['password'])) {
    flash('error', 'Incorrect email or password.', 'index.php');
}

session_regenerate_id(true);   // a session id from before login must not stay valid
$_SESSION['user_id'] = (int) $user['id'];
redirect('chat.php');
