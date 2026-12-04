
<?php
require_once 'config.php';
require_admin();

$pdo = db();

// Search
$search = trim($_GET['search'] ?? '');

// Payment status filter
// Successful follows the example in the Data Dictionary.
// Other statuses are included only if the system actually uses them.
$allowedStatuses = [
    'Successful',
    'Pending',
    'Failed',
    'Refunded'
];

$status = trim($_GET['status'] ?? '');

if (!in_array($status, $allowedStatuses, true)) {
    $status = '';
}

// Build search conditions
$where = [];
$params = [];

if ($search !== '') {
    $where[] = "(
        p.PaymentID LIKE ?
        OR p.BookingID LIKE ?
    )";

    $keyword = '%' . $search . '%';

    $params[] = $keyword;
    $params[] = $keyword;
}

if ($status !== '') {
    $where[] = 'p.PaymentStatus = ?';
    $params[] = $status;
}

$whereSQL = $where
    ? 'WHERE ' . implode(' AND ', $where)
    : '';

// Retrieve payment records using the fields defined
// in the Payment Data Dictionary.
$sql = "
    SELECT
        PaymentID,
        BookingID,
        Amount,
        PaymentDate,
        PaymentStatus
    FROM PAYMENT p
    $whereSQL
    ORDER BY PaymentDate DESC, PaymentID DESC
";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$payments = $stmt->fetchAll(PDO::FETCH_ASSOC);

$title = 'Manage Payments';
layout_start($title);
?>

<style>
.payment-filter {
    display: grid;
    grid-template-columns: minmax(180px, 1fr)
                           minmax(150px, 220px)
                           auto;
    gap: 12px;
    align-items: end;
}

.payment-filter .field {
    margin-bottom: 0;
}

.payment-table {
    width: 100%;
    border-collapse: collapse;
}

.payment-table th,
.payment-table td {
    padding: 14px 12px;
    border-bottom: 1px solid var(--line);
    text-align: left;
    vertical-align: middle;
}

.payment-table th {
    color: var(--muted);
    font-size: 12px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: .04em;
    white-space: nowrap;
}

.payment-table td {
    font-size: 14px;
}

.payment-table tbody tr:hover {
    background: var(--bg);
}

.payment-id {
    color: var(--primary);
    font-weight: 700;
}

.payment-amount {
    font-weight: 700;
    white-space: nowrap;
}

.payment-status {
    display: inline-block;
    padding: 5px 10px;
    border-radius: 999px;
    font-size: 12px;
    font-weight: 700;
    white-space: nowrap;
}

.payment-status.successful {
    background: #dcfce7;
    color: #166534;
}

.payment-status.pending {
    background: #fef3c7;
    color: #92400e;
}

.payment-status.failed {
    background: #fee2e2;
    color: #991b1b;
}

.payment-status.refunded {
    background: #e0e7ff;
    color: #3730a3;
}

.payment-status.other {
    background: var(--soft);
    color: var(--muted);
}

.payment-empty {
    padding: 38px 20px;
    text-align: center;
    color: var(--muted);
}

.payment-empty strong {
    display: block;
    margin-bottom: 8px;
    color: var(--ink);
}

.payment-count {
    color: var(--muted);
    font-size: 13px;
}

@media (max-width: 760px) {
    .payment-filter {
        grid-template-columns: 1fr;
    }

    .payment-table {
        min-width: 650px;
    }
}
</style>

<div class="panel">
    <div class="bar">
        <div>
            <h2>Payment Records</h2>
            <p class="muted">
                View and search payment records.
            </p>
        </div>

        <span class="payment-count">
            <?= number_format(count($payments)) ?> record(s) found
        </span>
    </div>

    <form method="get" class="payment-filter">

        <div class="field">
            <label for="search">Search Payment</label>
            <input
                type="text"
                id="search"
                name="search"
                value="<?= h($search) ?>"
                placeholder="Payment ID or Booking ID"
            >
        </div>

        <div class="field">
            <label for="status">Payment Status</label>

            <select id="status" name="status">
                <option value="">All Statuses</option>

                <?php foreach ($allowedStatuses as $item): ?>
                    <option
                        value="<?= h($item) ?>"
                        <?= $status === $item ? 'selected' : '' ?>
                    >
                        <?= h($item) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="actions">
            <button type="submit" class="btn">
                Search
            </button>

            <a href="admin_payments.php" class="btn secondary">
                Reset
            </a>
        </div>

    </form>
</div>

<div class="panel">
    <div class="table-wrap">

        <?php if (!$payments): ?>

            <div class="payment-empty">
                <strong>No payment records found</strong>
                Try another search term or payment status.
            </div>

        <?php else: ?>

            <table class="payment-table">
                <thead>
                    <tr>
                        <th>Payment ID</th>
                        <th>Booking ID</th>
                        <th>Amount</th>
                        <th>Payment Date</th>
                        <th>Payment Status</th>
                    </tr>
                </thead>

                <tbody>
                    <?php foreach ($payments as $payment): ?>

                        <?php
                        $paymentStatus = trim(
                            (string) ($payment['PaymentStatus'] ?? '')
                        );

                        $statusClass = match (
                            strtolower($paymentStatus)
                        ) {
                            'successful' => 'successful',
                            'pending' => 'pending',
                            'failed' => 'failed',
                            'refunded' => 'refunded',
                            default => 'other',
                        };
                        ?>

                        <tr>
                            <td>
                                <span class="payment-id">
                                    <?= h($payment['PaymentID']) ?>
                                </span>
                            </td>

                            <td>
                                <?= h($payment['BookingID']) ?>
                            </td>

                            <td class="payment-amount">
                                <?= h(money((float) $payment['Amount'])) ?>
                            </td>

                            <td>
                                <?php
                                $paymentDate = $payment['PaymentDate'] ?? '';

                                echo $paymentDate !== ''
                                    ? h(fmt_date($paymentDate))
                                    : '—';
                                ?>
                            </td>

                            <td>
                                <span class="payment-status <?= h($statusClass) ?>">
                                    <?= h($paymentStatus !== ''
                                        ? $paymentStatus
                                        : 'Unknown') ?>
                                </span>
                            </td>
                        </tr>

                    <?php endforeach; ?>
                </tbody>
            </table>

        <?php endif; ?>

    </div>
</div>

<?php
layout_end();
?>
