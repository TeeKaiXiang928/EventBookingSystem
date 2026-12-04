
<?php
require_once 'config.php';
require_admin();

$pdo = db();

// Handle booking approval and rejection
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    $id = trim($_POST['BookingID'] ?? '');
    $action = $_POST['action'] ?? '';

    $st = $pdo->prepare(
        'SELECT b.*, e.EventID AS EID, e.RegFee,
                e.EventName, s.StudentName
         FROM BOOKING b
         JOIN EVENT e ON e.EventID = b.EventID
         JOIN STUDENT s ON s.StudentID = b.StudentID
         WHERE b.BookingID = ?'
    );
    $st->execute([$id]);
    $b = $st->fetch(PDO::FETCH_ASSOC);

    if (!$b) {
        flash('error', 'Booking not found.');
        redirect('admin_bookings.php');
    }

    if (
        !in_array($action, ['approve', 'reject'], true) ||
        $b['Status'] !== 'Pending'
    ) {
        flash('error', 'This action is not available.');
        redirect('admin_bookings.php');
    }

    // Approve booking
    if ($action === 'approve') {
        $pdo->beginTransaction();

        try {
            $pdo->prepare(
                "UPDATE BOOKING SET Status = 'Approved'
                 WHERE BookingID = ? AND Status = 'Pending'"
            )->execute([$id]);

            if ((float)$b['RegFee'] <= 0) {
                // Create successful payment record for free events
                $st = $pdo->prepare(
                    'SELECT COUNT(*) FROM PAYMENT WHERE BookingID = ?'
                );
                $st->execute([$id]);

                if ((int)$st->fetchColumn() === 0) {
                    $pid = next_id('PAYMENT', 'PaymentID', 'P');

                    $pdo->prepare(
                        "INSERT INTO PAYMENT
                        (PaymentID, BookingID, Amount, PaymentDate, PaymentStatus)
                        VALUES (?, ?, 0, NOW(), 'Successful')"
                    )->execute([$pid, $id]);
                }
            }

            $pdo->commit();
            flash('success', "Booking $id approved.");

        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            flash('error', 'Could not approve booking.');
        }
    }

    // Reject booking and restore one available seat
    if ($action === 'reject') {
        $pdo->beginTransaction();

        try {
            $st = $pdo->prepare(
                "UPDATE BOOKING SET Status = 'Rejected'
                 WHERE BookingID = ? AND Status = 'Pending'"
            );
            $st->execute([$id]);

            if ($st->rowCount() > 0) {
                $pdo->prepare(
                    'UPDATE EVENT
                     SET AvailableSeats = LEAST(TotalSeats, AvailableSeats + 1)
                     WHERE EventID = ?'
                )->execute([$b['EID']]);
            }

            $pdo->commit();

            flash(
                'success',
                "Booking $id rejected and one seat restored."
            );

        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            flash('error', 'Could not reject booking.');
        }
    }

    redirect('admin_bookings.php');
}

// Booking status filter
$filter = $_GET['status'] ?? '';

$sql = '
    SELECT
        b.*,
        s.StudentName,
        e.EventName,
        e.StartDate,
        e.RegFee,
        p.PaymentStatus
    FROM BOOKING b
    JOIN STUDENT s ON s.StudentID = b.StudentID
    JOIN EVENT e ON e.EventID = b.EventID
    LEFT JOIN PAYMENT p ON p.BookingID = b.BookingID
';

$params = [];

if (in_array($filter, ['Pending', 'Approved', 'Rejected'], true)) {
    $sql .= ' WHERE b.Status = ?';
    $params[] = $filter;
}

$sql .= ' ORDER BY b.BookingDate DESC, b.BookingID DESC';

$st = $pdo->prepare($sql);
$st->execute($params);
$rows = $st->fetchAll(PDO::FETCH_ASSOC);

layout_start('Manage Bookings');
?>

<form method="get" class="bar">
    <div class="field">
        <label for="status">Booking Status</label>

        <select id="status" name="status">
            <option value="">All</option>

            <?php foreach (['Pending', 'Approved', 'Rejected'] as $status): ?>
                <option
                    value="<?= h($status) ?>"
                    <?= $filter === $status ? 'selected' : '' ?>
                >
                    <?= h($status) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>

    <button type="submit">Filter</button>

    <a class="btn secondary" href="admin_bookings.php">
        Reset
    </a>
</form>

<div class="table-wrap">
    <table>
        <thead>
            <tr>
                <th>Booking</th>
                <th>Student</th>
                <th>Event</th>
                <th>Event Date</th>
                <th>Booked On</th>
                <th>Approval</th>
                <th>Payment</th>
                <th>Action</th>
            </tr>
        </thead>

        <tbody>
            <?php foreach ($rows as $r): ?>
                <tr>
                    <td>
                        <b><?= h($r['BookingID']) ?></b>
                    </td>

                    <td>
                        <?= h($r['StudentName']) ?>
                        <div class="muted">
                            <?= h($r['StudentID']) ?>
                        </div>
                    </td>

                    <td>
                        <?= h($r['EventName']) ?>
                    </td>

                    <td>
                        <?= fmt_date($r['StartDate']) ?>
                    </td>

                    <td>
                        <?= fmt_date($r['BookingDate']) ?>
                    </td>

                    <td>
                        <?php
                        $statusClass = match ($r['Status']) {
                            'Approved' => 'ok',
                            'Rejected' => 'bad',
                            default => 'warn'
                        };
                        ?>

                        <span class="badge <?= h($statusClass) ?>">
                            <?= h($r['Status']) ?>
                        </span>
                    </td>

                    <td>
                        <?php
                        $paymentStatus = $r['PaymentStatus']
                            ?? ((float)$r['RegFee'] > 0 ? 'Unpaid' : 'Free');
                        ?>

                        <?php if ($paymentStatus === 'Successful'): ?>
                            <span class="badge ok">
                                <?= h($paymentStatus) ?>
                            </span>
                        <?php elseif ($paymentStatus === 'Pending'): ?>
                            <span class="badge warn">
                                <?= h($paymentStatus) ?>
                            </span>
                        <?php elseif ($paymentStatus === 'Unpaid'): ?>
                            <span class="badge warn">
                                <?= h($paymentStatus) ?>
                            </span>
                        <?php elseif ($paymentStatus === 'Free'): ?>
                            <span class="badge ok">
                                <?= h($paymentStatus) ?>
                            </span>
                        <?php else: ?>
                            <span class="badge bad">
                                <?= h($paymentStatus) ?>
                            </span>
                        <?php endif; ?>
                    </td>

                    <td>
                        <?php if ($r['Status'] === 'Pending'): ?>
                            <form
                                method="post"
                                class="actions"
                                onsubmit="return this.dataset.confirmed === 'yes' || confirm('Confirm this booking action?');"
                            >
                                <?= csrf_field() ?>

                                <input
                                    type="hidden"
                                    name="BookingID"
                                    value="<?= h($r['BookingID']) ?>"
                                >

                                <button
                                    type="submit"
                                    name="action"
                                    value="approve"
                                    class="btn success small"
                                    onclick="this.form.dataset.confirmed='yes';"
                                >
                                    Approve
                                </button>

                                <button
                                    type="submit"
                                    name="action"
                                    value="reject"
                                    class="btn danger small"
                                    onclick="if (!confirm('Reject this booking and restore a seat?')) { return false; } this.form.dataset.confirmed='yes';"
                                >
                                    Reject
                                </button>
                            </form>
                        <?php else: ?>
                            <span class="muted">No action</span>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>

            <?php if (!$rows): ?>
                <tr>
                    <td colspan="8">No bookings found.</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php layout_end(); ?>
