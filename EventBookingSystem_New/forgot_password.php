
<?php
require_once 'config.php';

if (current_user()) {
    redirect('index.php');
}

$errors = [];
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    $email = trim($_POST['email'] ?? '');
    $dob = trim($_POST['DateOfBirth'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid email address.';
    }

    $date = DateTime::createFromFormat('!Y-m-d', $dob);

    if (!$date || $date->format('Y-m-d') !== $dob) {
        $errors[] = 'Please enter a valid date of birth.';
    }

    if (strlen($password) < 8) {
        $errors[] = 'New password must contain at least 8 characters.';
    }

    if ($password !== $confirmPassword) {
        $errors[] = 'Passwords do not match.';
    }

    if (!$errors) {
        try {
            $pdo = db();

            $stmt = $pdo->prepare(
                'SELECT StudentID
                 FROM STUDENT
                 WHERE Email = ? AND DateOfBirth = ?
                 LIMIT 1'
            );

            $stmt->execute([$email, $dob]);
            $student = $stmt->fetch();

            if ($student) {
                $hashedPassword = password_hash(
                    $password,
                    PASSWORD_DEFAULT
                );

                $update = $pdo->prepare(
                    'UPDATE STUDENT
                     SET Password = ?
                     WHERE StudentID = ?'
                );

                $update->execute([
                    $hashedPassword,
                    $student['StudentID']
                ]);

                flash(
                    'success',
                    'Password reset successfully. Please log in with your new password.'
                );

                redirect('login.php');
            } else {
                $errors[] = 'Email or date of birth is incorrect.';
            }
        } catch (Throwable $e) {
            error_log('Password reset error: ' . $e->getMessage());
            $errors[] = 'Unable to reset password. Please try again.';
        }
    }
}

layout_start('Reset Password');

foreach ($errors as $error) {
    echo '<div class="alert error">' . h($error) . '</div>';
}
?>

<form method="post" class="panel stack">
    <?= csrf_field() ?>

    <h2>Reset Password</h2>

    <p>Enter your registered email and date of birth to reset your password.</p>

    <div class="field">
        <label for="email">Registered Email</label>
        <input
            type="email"
            id="email"
            name="email"
            maxlength="100"
            value="<?= h($email) ?>"
            required
        >
    </div>

    <div class="field">
        <label for="DateOfBirth">Date of Birth</label>
        <input
            type="date"
            id="DateOfBirth"
            name="DateOfBirth"
            required
        >
    </div>

    <div class="field">
        <label for="password">New Password</label>
        <input
            type="password"
            id="password"
            name="password"
            minlength="8"
            autocomplete="new-password"
            required
        >
        <small>Minimum 8 characters.</small>
    </div>

    <div class="field">
        <label for="confirm_password">Confirm New Password</label>
        <input
            type="password"
            id="confirm_password"
            name="confirm_password"
            minlength="8"
            autocomplete="new-password"
            required
        >
    </div>

    <button type="submit">Reset Password</button>

    <p style="text-align: center; margin-bottom: 0;">
        <a href="login.php">Back to Login</a>
    </p>
</form>

<?php layout_end(); ?>
