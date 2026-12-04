
<?php
require_once 'config.php';
require_student();

$pdo = db();
$user = current_user();
$studentID = $user['id'];
$errors = [];
$passwordErrors = [];

// Load the logged-in student's own profile only.
$stmt = $pdo->prepare(
    'SELECT StudentID, StudentName, Email, ContactNumber, DateOfBirth, Password
     FROM STUDENT
     WHERE StudentID = ?'
);
$stmt->execute([$studentID]);
$student = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$student) {
    flash('error', 'Student profile not found.');
    redirect('index.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    $action = $_POST['action'] ?? '';

    // Update personal information.
    if ($action === 'profile') {
        $name = trim($_POST['StudentName'] ?? '');
        $email = trim($_POST['Email'] ?? '');
        $contact = trim($_POST['ContactNumber'] ?? '');
        $dob = trim($_POST['DateOfBirth'] ?? '');

        // Keep the submitted values in the form if validation fails.
        $student['StudentName'] = $name;
        $student['Email'] = $email;
        $student['ContactNumber'] = $contact;
        $student['DateOfBirth'] = $dob;

        if ($name === '') {
            $errors[] = 'Student name is required.';
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Please enter a valid email address.';
        }

        if ($dob !== '') {
            $date = DateTime::createFromFormat('!Y-m-d', $dob);

            if (!$date || $date->format('Y-m-d') !== $dob) {
                $errors[] = 'Please enter a valid date of birth.';
            } elseif ($dob > date('Y-m-d')) {
                $errors[] = 'Date of birth cannot be in the future.';
            }
        }

        if ($email !== '') {
            $check = $pdo->prepare(
                'SELECT COUNT(*) FROM STUDENT
                 WHERE Email = ? AND StudentID <> ?'
            );
            $check->execute([$email, $studentID]);

            if ((int)$check->fetchColumn() > 0) {
                $errors[] = 'This email is already used by another student.';
            }

            $check = $pdo->prepare(
                'SELECT COUNT(*) FROM ADMIN WHERE Email = ?'
            );
            $check->execute([$email]);

            if ((int)$check->fetchColumn() > 0) {
                $errors[] = 'This email is already used by an admin.';
            }
        }

        if (!$errors) {
            try {
                $update = $pdo->prepare(
                    'UPDATE STUDENT
                     SET StudentName = ?, Email = ?, ContactNumber = ?,
                         DateOfBirth = ?
                     WHERE StudentID = ?'
                );

                $update->execute([
                    $name,
                    $email,
                    $contact !== '' ? $contact : null,
                    $dob !== '' ? $dob : null,
                    $studentID
                ]);

                // Refresh the logged-in user's session details.
                $_SESSION['user']['name'] = $name;
                $_SESSION['user']['email'] = $email;

                flash('success', 'Your profile has been updated.');
                redirect('student_profile.php');
            } catch (PDOException $e) {
                $errors[] = 'Unable to update your profile. Please try again.';
            }
        }
    }

    // Change password.
    elseif ($action === 'password') {
        $currentPassword = $_POST['CurrentPassword'] ?? '';
        $newPassword = $_POST['NewPassword'] ?? '';
        $confirmPassword = $_POST['ConfirmPassword'] ?? '';

        if ($currentPassword === '') {
            $passwordErrors[] = 'Please enter your current password.';
        } elseif (!password_verify($currentPassword, $student['Password'])) {
            $passwordErrors[] = 'Your current password is incorrect.';
        }

        if (strlen($newPassword) < 8) {
            $passwordErrors[] = 'New password must contain at least 8 characters.';
        }

        if (!preg_match('/[A-Z]/', $newPassword)) {
            $passwordErrors[] = 'New password must contain an uppercase letter.';
        }

        if (!preg_match('/[a-z]/', $newPassword)) {
            $passwordErrors[] = 'New password must contain a lowercase letter.';
        }

        if (!preg_match('/[0-9]/', $newPassword)) {
            $passwordErrors[] = 'New password must contain a number.';
        }

        if ($newPassword !== $confirmPassword) {
            $passwordErrors[] = 'New password and confirmation do not match.';
        }

        if (
            $currentPassword !== '' &&
            password_verify($currentPassword, $student['Password']) &&
            $newPassword !== '' &&
            password_verify($newPassword, $student['Password'])
        ) {
            $passwordErrors[] = 'Your new password must be different from your current password.';
        }

        if (!$passwordErrors) {
            try {
                $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);

                $update = $pdo->prepare(
                    'UPDATE STUDENT SET Password = ? WHERE StudentID = ?'
                );
                $update->execute([$hashedPassword, $studentID]);

                flash('success', 'Your password has been changed successfully.');
                redirect('student_profile.php');
            } catch (PDOException $e) {
                $passwordErrors[] = 'Unable to change your password. Please try again.';
            }
        }
    } else {
        flash('error', 'Invalid request.');
        redirect('student_profile.php');
    }
}

layout_start('My Profile');
?>

<div class="panel stack">
    <div class="section-title">
        <h2>My Profile</h2>
        <p class="muted">View and update your personal information.</p>
    </div>

    <?php foreach ($errors as $error): ?>
        <div class="alert error"><?= h($error) ?></div>
    <?php endforeach; ?>

    <form method="post" class="stack">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="profile">

        <div class="field">
            <label>Student ID</label>
            <input type="text" value="<?= h($student['StudentID']) ?>" readonly>
            <small class="muted">Student ID cannot be changed.</small>
        </div>

        <div class="field">
            <label for="StudentName">Student Name</label>
            <input
                type="text"
                id="StudentName"
                name="StudentName"
                value="<?= h($student['StudentName']) ?>"
                maxlength="100"
                required
            >
        </div>

        <div class="field">
            <label for="Email">Email</label>
            <input
                type="email"
                id="Email"
                name="Email"
                value="<?= h($student['Email']) ?>"
                maxlength="150"
                required
            >
        </div>

        <div class="row2">
            <div class="field">
                <label for="ContactNumber">Contact Number</label>
                <input
                    type="text"
                    id="ContactNumber"
                    name="ContactNumber"
                    value="<?= h($student['ContactNumber'] ?? '') ?>"
                    maxlength="30"
                >
            </div>

            <div class="field">
                <label for="DateOfBirth">Date of Birth</label>
                <input
                    type="date"
                    id="DateOfBirth"
                    name="DateOfBirth"
                    value="<?= h($student['DateOfBirth'] ?? '') ?>"
                >
            </div>
        </div>

        <div class="actions">
            <button type="submit" class="btn">Save Changes</button>
        </div>
    </form>
</div>

<div class="panel stack">
    <div class="section-title">
        <h2>Change Password</h2>
        <p class="muted">
            Use your current password to set a new password.
            Your new password must contain at least 8 characters,
            including uppercase, lowercase and a number.
        </p>
    </div>

    <?php foreach ($passwordErrors as $error): ?>
        <div class="alert error"><?= h($error) ?></div>
    <?php endforeach; ?>

    <form method="post" class="stack">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="password">

        <div class="field">
            <label for="CurrentPassword">Current Password</label>
            <input
                type="password"
                id="CurrentPassword"
                name="CurrentPassword"
                autocomplete="current-password"
                required
            >
        </div>

        <div class="field">
            <label for="NewPassword">New Password</label>
            <input
                type="password"
                id="NewPassword"
                name="NewPassword"
                autocomplete="new-password"
                minlength="8"
                required
            >
        </div>

        <div class="field">
            <label for="ConfirmPassword">Confirm New Password</label>
            <input
                type="password"
                id="ConfirmPassword"
                name="ConfirmPassword"
                autocomplete="new-password"
                minlength="8"
                required
            >
        </div>

        <div class="actions">
            <button type="submit" class="btn">Change Password</button>
        </div>
    </form>
</div>

<?php layout_end(); ?>
