
<?php
require_once 'config.php';
require_login();

$user = current_user();
$errors = [];
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    $currentPassword = $_POST['current_password'] ?? '';
    $newPassword = $_POST['new_password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';

    if (strlen($newPassword) < 8) {
        $errors[] = 'New password must contain at least 8 characters.';
    }

    if ($newPassword !== $confirmPassword) {
        $errors[] = 'New password and confirmation do not match.';
    }

    if (!$errors) {
        try {
            $pdo = db();

            // Select the correct table according to the logged-in user's role.
            if ($user['role'] === 'Admin') {
                $table = 'ADMIN';
                $idField = 'AdminID';
            } elseif ($user['role'] === 'Student') {
                $table = 'STUDENT';
                $idField = 'StudentID';
            } else {
                throw new RuntimeException('Invalid user role.');
            }

            $stmt = $pdo->prepare(
                "SELECT Password FROM `$table` WHERE `$idField` = ?"
            );
            $stmt->execute([$user['id']]);
            $account = $stmt->fetch();

            if (!$account ||
                !password_verify($currentPassword, $account['Password'])) {
                $errors[] = 'Current password is incorrect.';
            } else {
                $hashedPassword = password_hash(
                    $newPassword,
                    PASSWORD_DEFAULT
                );

                $stmt = $pdo->prepare(
                    "UPDATE `$table` SET Password = ? WHERE `$idField` = ?"
                );
                $stmt->execute([$hashedPassword, $user['id']]);

                flash('success', 'Password changed successfully.');
                redirect('change_password.php');
            }
        } catch (Throwable $e) {
            error_log('Change password error: ' . $e->getMessage());
            $errors[] = 'Unable to change password. Please try again.';
        }
    }
}

layout_start('Change Password');

foreach ($errors as $error) {
    echo '<div class="alert error">' . h($error) . '</div>';
}
?>

<form method="post" class="panel stack">
    <?= csrf_field() ?>

    <div class="field">
        <label for="current_password">Current Password</label>
        <input
            type="password"
            id="current_password"
            name="current_password"
            autocomplete="current-password"
            required
        >
    </div>

    <div class="field">
        <label for="new_password">New Password</label>
        <input
            type="password"
            id="new_password"
            name="new_password"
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

    <button type="submit">Change Password</button>
    <a href="index.php">Back to Home</a>
</form>

<?php layout_end(); ?>
