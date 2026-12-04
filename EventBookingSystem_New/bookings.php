```php
<?php
require_once 'config.php';
require_student();

$pdo = db();
$user = current_user();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $id = $_POST['BookingID'] ?? '';

    $st = $pdo->prepare(
        "SELECT BookingID, EventID, Status
         FROM BOOKING
         WHERE BookingID = ? AND StudentID = ?"
    );
    $st->execute([$id, $user['id']]);
    $b = $st->fetch();

    if (!$b) {
        flash('error', 'Booking not found.');
        redirect('bookings.php');
    }

    if ($b['Status'] !== 'Pending') {
        flash('error', 'Only pending bookings can be cancelled here.');
        redirect('bookings.php');
    }

    $pdo->beginTransaction();

    try {
        $pdo->prepare(
            'DELETE FROM BOOKING WHERE BookingID = ?'
        )->execute([$id]);

        $pdo->prepare(
            'UPDATE EVENT
             SET AvailableSeats = LEAST(TotalSeats, AvailableSeats + 1)
             WHERE EventID = ?'
        )->execute([$b['EventID']]);

        $pdo->commit();
        flash('success', 'Booking cancelled.');
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        flash('error', 'Could not cancel booking.');
    }

    redirect('bookings.php');
}

$st = $pdo->prepare(
    'SELECT b.*, e.EventName, e.Venue, e.RegFee,
            p.PaymentStatus
     FROM BOOKING b
     JOIN EVENT e ON e.EventID = b.EventID
     LEFT JOIN PAYMENT p ON p.BookingID = b.BookingID
     WHERE b.StudentID = ?
     ORDER BY b.BookingDate DESC'
);

$st->execute([$user['id']]);
$rows = $st->fetchAll();

layout_start('My Bookings');
?>

<div class="table-wrap">
    <table>
        <thead>
            <tr>
                <th>Booking ID</th>
                <th>Event</th>
                <th>Booked On</th>
                <th>Status</th>
                <th>Payment</th>
                <th>Actions</th>
            </tr>
        </thead>

        <tbody>
            <?php foreach ($rows as $r): ?>
                <tr>
                    <td><?= h($r['BookingID']) ?></td>

                    <td>
                        <?= h($r['EventName']) ?>
                        <div class="muted">
                            <?= h($r['Venue']) ?>
                        </div>
                    </td>

                    <td><?= fmt_date($r['BookingDate']) ?></td>

                    <td>
                        <span class="badge <?= $r['Status'] === 'Approved'
                            ? 'ok'
                            : ($r['Status'] === 'Rejected' ? 'bad' : 'warn') ?>">
                            <?= h($r['Status']) ?>
                        </span>
                    </td>

                    <td>
                        <?= h(
                            $r['PaymentStatus']
                            ?? ((float) $r['RegFee'] > 0 ? 'Unpaid' : 'Not required')
                        ) ?>
                    </td>

                    <td>
                        <div class="actions">
                            <?php if ($r['Status'] === 'Pending'): ?>
                                <form method="post"
                                      onsubmit="return confirm('Cancel this booking?')">
                                    <?= csrf_field() ?>

                                    <input type="hidden"
                                           name="BookingID"
                                           value="<?= h($r['BookingID']) ?>">

                                    <button class="btn danger small">
                                        Cancel
                                    </button>
                                </form>

                            <?php elseif (
                                $r['Status'] === 'Approved'
                                && (float) $r['RegFee'] > 0
                                && $r['PaymentStatus'] !== 'Successful'
                            ): ?>
                                <a class="btn small"
                                   href="payments.php?booking=<?= urlencode($r['BookingID']) ?>">
                                    Pay
                                </a>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>

            <?php if (!$rows): ?>
                <tr>
                    <td colspan="6">
                        You have no bookings yet.
                        <a href="events.php">Browse events</a>.
                    </td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php layout_end(); ?>