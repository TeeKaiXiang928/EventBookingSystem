<?php
require_once 'config.php';
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $name = trim($_POST['StudentName'] ?? '');
    $email = trim($_POST['Email'] ?? '');
    $phone = trim($_POST['ContactNumber'] ?? '');
    $dob = trim($_POST['DateOfBirth'] ?? '');
    $password = $_POST['Password'] ?? '';
    if ($name === '' || mb_strlen($name) > 100) $errors[] = 'Please enter a valid name.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 100) $errors[] = 'Please enter a valid email.';
    if ($phone !== '' && strlen($phone) > 15) $errors[] = 'Contact number must be 15 characters or fewer.';
    if (strlen($password) < 8) $errors[] = 'Password must contain at least 8 characters.';
    if (!$errors) {
        try {
            $pdo = db();
            $id = next_id('STUDENT', 'StudentID', 'S');
            $st = $pdo->prepare('INSERT INTO STUDENT (StudentID, StudentName, Email, ContactNumber, DateOfBirth, Password) VALUES (?, ?, ?, ?, ?, ?)');
            $st->execute([$id, $name, $email, $phone ?: null, $dob ?: null, password_hash($password, PASSWORD_DEFAULT)]);
            flash('success', 'Registration successful. You can now log in.');
            redirect('login.php');
        } catch (PDOException $e) { $errors[] = 'Registration failed. The email may already be registered.'; }
    }
}
layout_start('Student Registration');
foreach ($errors as $error) echo '<div class="alert error">' . h($error) . '</div>';
?>
<form method="post" class="panel stack">
<?= csrf_field() ?>
<div class="field"><label>Full Name</label><input name="StudentName" maxlength="100" required></div>
<div class="field"><label>Email</label><input type="email" name="Email" maxlength="100" required></div>
<div class="field"><label>Contact Number</label><input name="ContactNumber" maxlength="15"></div>
<div class="field"><label>Date of Birth</label><input type="date" name="DateOfBirth"></div>
<div class="field"><label>Password (minimum 8 characters)</label><input type="password" name="Password" minlength="8" required></div>
<button type="submit">Register</button>
</form>
<?php layout_end(); ?>
