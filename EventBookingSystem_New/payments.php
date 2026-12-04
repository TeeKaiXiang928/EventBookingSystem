
<?php
require_once 'config.php';
require_student();

$pdo = db();
$user = current_user();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $bid = $_POST['BookingID'] ?? '';

    $st = $pdo->prepare("
        SELECT b.BookingID, e.RegFee
        FROM BOOKING b
        JOIN EVENT e ON e.EventID = b.EventID
        WHERE b.BookingID = ?
          AND b.StudentID = ?
          AND b.Status = 'Approved'
    ");
    $st->execute([$bid, $user['id']]);
    $b = $st->fetch();

    if (!$b || (float)$b['RegFee'] <= 0) {
        flash('error', 'This booking is not eligible for payment.');
        redirect('payments.php');
    }

    $st = $pdo->prepare(
        'SELECT PaymentID FROM PAYMENT WHERE BookingID = ?'
    );
    $st->execute([$bid]);
    $existing = $st->fetchColumn();

    if ($existing) {
        $pdo->prepare("
            UPDATE PAYMENT
            SET Amount = ?, PaymentDate = ?, PaymentStatus = 'Successful'
            WHERE BookingID = ?
        ")->execute([
            $b['RegFee'],
            date('Y-m-d'),
            $bid
        ]);
    } else {
        $pdo->prepare("
            INSERT INTO PAYMENT
            (PaymentID, BookingID, Amount, PaymentDate, PaymentStatus)
            VALUES (?, ?, ?, ?, ?)
        ")->execute([
            next_id('PAYMENT', 'PaymentID', 'P'),
            $bid,
            $b['RegFee'],
            date('Y-m-d'),
            'Successful'
        ]);
    }

    flash('success', 'Payment recorded successfully.');
    redirect('payments.php');
}

$st = $pdo->prepare("
    SELECT
        b.BookingID,
        b.Status,
        e.EventName,
        e.RegFee,
        p.PaymentID,
        p.Amount,
        p.PaymentDate,
        p.PaymentStatus
    FROM BOOKING b
    JOIN EVENT e ON e.EventID = b.EventID
    LEFT JOIN PAYMENT p ON p.BookingID = b.BookingID
    WHERE b.StudentID = ?
    ORDER BY b.BookingDate DESC
");
$st->execute([$user['id']]);
$rows = $st->fetchAll();

layout_start('Payments');
?>

<div class="table-wrap">
    <table>
        <thead>
            <tr>
                <th>Booking</th>
                <th>Event</th>
                <th>Fee</th>
                <th>Payment Date</th>
                <th>Status</th>
                <th>Action</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($rows as $r): ?>
                <tr>
                    <td><?= h($r['BookingID']) ?></td>

                    <td><?= h($r['EventName']) ?></td>

                    <td><?= money($r['RegFee']) ?></td>

                    <td><?= fmt_date($r['PaymentDate'] ?? null) ?></td>

                    <td>
                        <?= h(
                            $r['PaymentStatus']
                            ?? ((float)$r['RegFee'] > 0 ? 'Unpaid' : 'Free')
                        ) ?>
                    </td>

                    <td>
                        <?php
                        if (
                            $r['Status'] === 'Approved'
                            && (float)$r['RegFee'] > 0
                            && $r['PaymentStatus'] !== 'Successful'
                        ):
                        ?>
                            <form
                                method="post"
                                onsubmit="return confirm('Confirm payment?')"
                            >
                                <?= csrf_field() ?>

                                <input
                                    type="hidden"
                                    name="BookingID"
                                    value="<?= h($r['BookingID']) ?>"
                                >

                                <button type="submit">Pay now</button>
                            </form>

                        <?php elseif ($r['PaymentStatus'] === 'Successful'): ?>

                            <a
                                class="btn secondary small"
                                href="receipt.php?booking=<?= urlencode($r['BookingID']) ?>"
                            >
                                Receipt
                            </a>

                        <?php else: ?>

                            <span class="muted">Approve booking first</span>

                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>

            <?php if (!$rows): ?>
                <tr>
                    <td colspan="6">No payments found.</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php layout_end(); ?>
