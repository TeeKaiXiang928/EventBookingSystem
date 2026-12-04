
<?php
require_once 'config.php';
require_admin();

$pdo = db();
$id = trim($_GET['id'] ?? '');
$errors = [];

$s = [
    'StudentID' => '',
    'StudentName' => '',
    'Email' => '',
    'ContactNumber' => '',
    'DateOfBirth' => ''
];

$isEdit = false;

// Load student details when editing
if ($id !== '') {
    $st = $pdo->prepare(
        'SELECT StudentID, StudentName, Email, ContactNumber, DateOfBirth
         FROM STUDENT WHERE StudentID = ?'
    );
    $st->execute([$id]);
    $found = $st->fetch(PDO::FETCH_ASSOC);

    if (!$found) {
        flash('error', 'Student not found.');
        redirect('admin_students.php');
    }

    $s = $found;
    $isEdit = true;
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    $action = $_POST['action'] ?? '';
    $postedID = trim($_POST['StudentID'] ?? '');

    if ($action === 'update' && $isEdit && $postedID === $id) {
        // Continue updating the student loaded from the URL.
    } elseif ($action === 'add' && !$isEdit && $postedID === '') {
        // Continue creating a new student.
    } else {
        flash('error', 'Invalid form submission.');
        redirect('admin_students.php');
    }

    $s['StudentName'] = trim($_POST['StudentName'] ?? '');
    $s['Email'] = trim($_POST['Email'] ?? '');
    $s['ContactNumber'] = trim($_POST['ContactNumber'] ?? '');
    $s['DateOfBirth'] = trim($_POST['DateOfBirth'] ?? '');

    $password = $_POST['Password'] ?? '';
    $confirmPassword = $_POST['ConfirmPassword'] ?? '';

    if (
        $s['StudentName'] === '' ||
        strlen($s['StudentName']) > 100
    ) {
        $errors[] = 'Student name is required (maximum 100 characters).';
    }

    if (
        $s['Email'] === '' ||
        strlen($s['Email']) > 100 ||
        !filter_var($s['Email'], FILTER_VALIDATE_EMAIL)
    ) {
        $errors[] = 'Please enter a valid email address.';
    }

    if (strlen($s['ContactNumber']) > 15) {
        $errors[] = 'Contact number cannot exceed 15 characters.';
    }

    if ($s['DateOfBirth'] !== '') {
        $date = DateTime::createFromFormat(
            '!Y-m-d',
            $s['DateOfBirth']
        );

        if (
            !$date ||
            $date->format('Y-m-d') !== $s['DateOfBirth']
        ) {
            $errors[] = 'Please enter a valid date of birth.';
        } elseif ($s['DateOfBirth'] > date('Y-m-d')) {
            $errors[] = 'Date of birth cannot be in the future.';
        }
    }

    // Validate password for new students or when changing a password
    if (!$isEdit || $password !== '') {
        if (strlen($password) < 8) {
            $errors[] = 'Password must contain at least 8 characters.';
        } elseif (
            !preg_match('/[A-Z]/', $password) ||
            !preg_match('/[a-z]/', $password) ||
            !preg_match('/[0-9]/', $password)
        ) {
            $errors[] = 'Password must contain uppercase, lowercase and numeric characters.';
        }

        if ($password !== $confirmPassword) {
            $errors[] = 'Passwords do not match.';
        }
    }

    // Check duplicate student email and admin email
    if (!$errors) {
        $st = $pdo->prepare(
            'SELECT COUNT(*) FROM STUDENT
             WHERE Email = ? AND StudentID <> ?'
        );
        $st->execute([
            $s['Email'],
            $isEdit ? $id : ''
        ]);

        if ((int)$st->fetchColumn() > 0) {
            $errors[] = 'This email address is already registered.';
        }

        $st = $pdo->prepare(
            'SELECT COUNT(*) FROM ADMIN WHERE Email = ?'
        );
        $st->execute([$s['Email']]);

        if ((int)$st->fetchColumn() > 0) {
            $errors[] = 'This email address is already used by an admin.';
        }
    }

    // Insert or update
    if (!$errors) {
        try {
            if (!$isEdit) {
                $newID = next_id('STUDENT', 'StudentID', 'S');
                $passwordHash = password_hash(
                    $password,
                    PASSWORD_DEFAULT
                );

                $st = $pdo->prepare(
                    'INSERT INTO STUDENT
                    (StudentID, StudentName, Email, ContactNumber, DateOfBirth, Password)
                    VALUES (?, ?, ?, ?, ?, ?)'
                );

                $st->execute([
                    $newID,
                    $s['StudentName'],
                    $s['Email'],
                    $s['ContactNumber'] !== ''
                        ? $s['ContactNumber'] : null,
                    $s['DateOfBirth'] !== ''
                        ? $s['DateOfBirth'] : null,
                    $passwordHash
                ]);

                flash('success', "Student $newID created successfully.");
                redirect('admin_students.php');
            }

            if ($password !== '') {
                $passwordHash = password_hash(
                    $password,
                    PASSWORD_DEFAULT
                );

                $st = $pdo->prepare(
                    'UPDATE STUDENT
                     SET StudentName = ?, Email = ?, ContactNumber = ?,
                         DateOfBirth = ?, Password = ?
                     WHERE StudentID = ?'
                );

                $st->execute([
                    $s['StudentName'],
                    $s['Email'],
                    $s['ContactNumber'] !== ''
                        ? $s['ContactNumber'] : null,
                    $s['DateOfBirth'] !== ''
                        ? $s['DateOfBirth'] : null,
                    $passwordHash,
                    $id
                ]);
            } else {
                $st = $pdo->prepare(
                    'UPDATE STUDENT
                     SET StudentName = ?, Email = ?, ContactNumber = ?,
                         DateOfBirth = ?
                     WHERE StudentID = ?'
                );

                $st->execute([
                    $s['StudentName'],
                    $s['Email'],
                    $s['ContactNumber'] !== ''
                        ? $s['ContactNumber'] : null,
                    $s['DateOfBirth'] !== ''
                        ? $s['DateOfBirth'] : null,
                    $id
                ]);
            }

            flash('success', "Student $id updated successfully.");
            redirect('admin_students.php');

        } catch (PDOException $ex) {
            $errors[] = 'Could not save the student. Check the details and database constraints.';
        }
    }
}

layout_start($isEdit ? 'Edit Student' : 'Create Student');
?>

<?php foreach ($errors as $error): ?>
    <div class="alert error"><?= h($error) ?></div>
<?php endforeach; ?>

<form method="post" class="panel stack">
    <?= csrf_field() ?>

    <h3 class="section-title">Student Details</h3>

    <?php if ($isEdit): ?>
        <div class="field">
            <label for="StudentID">Student ID</label>
            <input
                id="StudentID"
                value="<?= h($id) ?>"
                readonly
            >
        </div>

        <input type="hidden" name="action" value="update">
        <input
            type="hidden"
            name="StudentID"
            value="<?= h($id) ?>"
        >
    <?php else: ?>
        <input type="hidden" name="action" value="add">

        <p class="muted">
            Student ID will be generated automatically after saving.
        </p>
    <?php endif; ?>

    <div class="field">
        <label for="StudentName">Student Name</label>
        <input
            id="StudentName"
            name="StudentName"
            maxlength="100"
            required
            value="<?= h($s['StudentName']) ?>"
            placeholder="Enter student name"
        >
    </div>

    <div class="field">
        <label for="Email">Email</label>
        <input
            id="Email"
            type="email"
            name="Email"
            maxlength="100"
            required
            value="<?= h($s['Email']) ?>"
            placeholder="Enter email address"
        >
    </div>

    <div class="row2">
        <div class="field">
            <label for="ContactNumber">Contact Number</label>
            <input
                id="ContactNumber"
                name="ContactNumber"
                maxlength="15"
                value="<?= h($s['ContactNumber'] ?? '') ?>"
                placeholder="Enter contact number"
            >
        </div>

        <div class="field">
            <label for="DateOfBirth">Date of Birth</label>
            <input
                id="DateOfBirth"
                type="date"
                name="DateOfBirth"
                max="<?= date('Y-m-d') ?>"
                value="<?= h($s['DateOfBirth'] ?? '') ?>"
            >
        </div>
    </div>

    <h3 class="section-title">
        <?= $isEdit ? 'Change Password (Optional)' : 'Account Password' ?>
    </h3>

    <div class="field">
        <label for="Password">
            <?= $isEdit ? 'New Password' : 'Password' ?>
        </label>
        <input
            id="Password"
            type="password"
            name="Password"
            minlength="8"
            <?= $isEdit ? '' : 'required' ?>
            autocomplete="new-password"
            placeholder="<?= $isEdit
                ? 'Leave blank to keep current password'
                : 'Enter password' ?>"
        >
        <small class="muted">
            Must contain uppercase and lowercase letters and a number.
        </small>
    </div>

    <div class="field">
        <label for="ConfirmPassword">Confirm Password</label>
        <input
            id="ConfirmPassword"
            type="password"
            name="ConfirmPassword"
            minlength="8"
            <?= $isEdit ? '' : 'required' ?>
            autocomplete="new-password"
            placeholder="Re-enter password"
        >
    </div>

    <div class="actions">
        <button type="submit">
            <?= $isEdit ? 'Update Student' : 'Save Student' ?>
        </button>

        <a class="btn secondary" href="admin_students.php">
            Cancel
        </a>
    </div>
</form>

<?php layout_end(); ?>
