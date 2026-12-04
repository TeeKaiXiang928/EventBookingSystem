
<?php
require_once 'config.php';
require_admin();

$pdo = db();
$search = trim($_GET['q'] ?? '');

// Handle student deletion
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    if (($_POST['action'] ?? '') === 'delete') {
        $deleteID = trim($_POST['StudentID'] ?? '');

        try {
            $pdo->beginTransaction();

            $st = $pdo->prepare(
                'SELECT StudentID FROM STUDENT WHERE StudentID = ? FOR UPDATE'
            );
            $st->execute([$deleteID]);

            if (!$st->fetch()) {
                $pdo->rollBack();
                flash('error', 'Student not found.');
                redirect('admin_students.php');
            }

            $st = $pdo->prepare(
                'SELECT COUNT(*) FROM BOOKING WHERE StudentID = ?'
            );
            $st->execute([$deleteID]);

            if ((int)$st->fetchColumn() > 0) {
                $pdo->rollBack();
                flash(
                    'error',
                    'This student has booking records and cannot be deleted.'
                );
                redirect('admin_students.php');
            }

            $st = $pdo->prepare(
                'DELETE FROM STUDENT WHERE StudentID = ?'
            );
            $st->execute([$deleteID]);

            $pdo->commit();
            flash('success', 'Student deleted successfully.');
        } catch (PDOException $ex) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            flash(
                'error',
                'Could not delete this student. Check related records first.'
            );
        }

        redirect('admin_students.php');
    }
}

// Search students
$sql = 'SELECT StudentID, StudentName, Email, ContactNumber, DateOfBirth
        FROM STUDENT';
$params = [];

if ($search !== '') {
    $sql .= ' WHERE StudentID LIKE ?
              OR StudentName LIKE ?
              OR Email LIKE ?';

    $keyword = '%' . $search . '%';
    $params = [$keyword, $keyword, $keyword];
}

$sql .= ' ORDER BY StudentID';

$st = $pdo->prepare($sql);
$st->execute($params);
$students = $st->fetchAll(PDO::FETCH_ASSOC);

layout_start('Manage Students');
?>

<div class="actions">
    <a class="btn" href="student_form.php">+ Create Student</a>
</div>

<form method="get" class="bar">
    <div class="field">
        <label for="q">Search Students</label>
        <input
            id="q"
            name="q"
            value="<?= h($search) ?>"
            placeholder="Student ID, name or email"
        >
    </div>

    <button type="submit">Search</button>
    <a class="btn secondary" href="admin_students.php">Reset</a>
</form>

<div class="table-wrap">
    <table>
        <thead>
            <tr>
                <th>Student ID</th>
                <th>Student Name</th>
                <th>Email</th>
                <th>Contact Number</th>
                <th>Date of Birth</th>
                <th>Actions</th>
            </tr>
        </thead>

        <tbody>
            <?php foreach ($students as $student): ?>
                <tr>
                    <td>
                        <b><?= h($student['StudentID']) ?></b>
                    </td>

                    <td><?= h($student['StudentName']) ?></td>

                    <td><?= h($student['Email']) ?></td>

                    <td>
                        <?= h($student['ContactNumber'] ?? '-') ?>
                    </td>

                    <td>
                        <?= !empty($student['DateOfBirth'])
                            ? fmt_date($student['DateOfBirth'])
                            : '-' ?>
                    </td>

                    <td>
                        <div class="actions">
                            <a
                                class="btn secondary small"
                                href="student_form.php?id=<?= urlencode($student['StudentID']) ?>"
                            >Edit</a>

                            <form
                                class="inline"
                                method="post"
                                onsubmit="return confirm('Delete this student? Students with booking records cannot be deleted.');"
                            >
                                <?= csrf_field() ?>

                                <input
                                    type="hidden"
                                    name="action"
                                    value="delete"
                                >

                                <input
                                    type="hidden"
                                    name="StudentID"
                                    value="<?= h($student['StudentID']) ?>"
                                >

                                <button
                                    type="submit"
                                    class="btn danger small"
                                >Delete</button>
                            </form>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>

            <?php if (!$students): ?>
                <tr>
                    <td colspan="6">No students found.</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php layout_end(); ?>
