<?php
require_once 'config.php';
require_login();

$pdo = db();
$user = current_user();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    $action = $_POST['action'] ?? '';
    $id = $_POST['EventID'] ?? '';

    // Admin: Delete event
    if ($action === 'delete' && $user['role'] === 'Admin') {
        try {
            $st = $pdo->prepare('DELETE FROM EVENT WHERE EventID = ?');
            $st->execute([$id]);

            flash('success', 'Event deleted.');
        } catch (PDOException $e) {
            flash(
                'error',
                'Could not delete this event. Check related bookings first.'
            );
        }

        redirect('events.php');
    }

    // Student: Register for event
    if ($action === 'book' && $user['role'] === 'Student') {
        $pdo->beginTransaction();

        try {
            // Lock the event row while checking available seats
            $st = $pdo->prepare(
                'SELECT * FROM EVENT WHERE EventID = ? FOR UPDATE'
            );
            $st->execute([$id]);
            $event = $st->fetch();

            if (
                !$event
                || $event['EventStatus'] !== 'Upcoming'
                || $event['AvailableSeats'] < 1
                || $event['StartDate'] < date('Y-m-d')
            ) {
                throw new RuntimeException(
                    'This event is not available for booking.'
                );
            }

            // Prevent duplicate registration
            $st = $pdo->prepare(
                'SELECT BookingID
                 FROM BOOKING
                 WHERE StudentID = ? AND EventID = ?'
            );
            $st->execute([$user['id'], $id]);

            if ($st->fetch()) {
                throw new RuntimeException(
                    'You have already registered for this event.'
                );
            }

            // Generate booking ID
            $bid = next_id('BOOKING', 'BookingID', 'B');

            // Create booking
            $st = $pdo->prepare(
                'INSERT INTO BOOKING
                    (BookingID, StudentID, EventID, BookingDate, Status)
                 VALUES (?, ?, ?, ?, ?)'
            );

            $st->execute([
                $bid,
                $user['id'],
                $id,
                date('Y-m-d'),
                'Pending'
            ]);

            // Reduce available seats
            $st = $pdo->prepare(
                'UPDATE EVENT
                 SET AvailableSeats = AvailableSeats - 1
                 WHERE EventID = ?'
            );
            $st->execute([$id]);

            $pdo->commit();

            flash(
                'success',
                "Booking $bid created. Wait for admin approval."
            );
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            flash(
                'error',
                $e instanceof RuntimeException
                    ? $e->getMessage()
                    : 'Booking failed.'
            );
        }

        redirect('events.php');
    }
}

// Search settings
$search = trim($_GET['q'] ?? '');

// Only Admin can use the expired events filter
$expiredOnly = (
    $user['role'] === 'Admin'
    && ($_GET['expired'] ?? '') === '1'
);

// Build event query
$sql = '
    SELECT e.*, s.SoftskillName
    FROM EVENT e
    LEFT JOIN SOFTSKILL s ON s.SoftskillID = e.SoftskillID
';

$conditions = [];
$params = [];

// Search by event name or venue
if ($search !== '') {
    $conditions[] = '(e.EventName LIKE ? OR e.Venue LIKE ?)';

    $params[] = '%' . $search . '%';
    $params[] = '%' . $search . '%';
}

// Show only expired events when the filter is active
if ($expiredOnly) {
    $conditions[] = 'e.EndDate < ?';
    $params[] = date('Y-m-d');
}

// Apply search conditions
if (!empty($conditions)) {
    $sql .= ' WHERE ' . implode(' AND ', $conditions);
}

$sql .= ' ORDER BY e.StartDate, e.StartTime';

$st = $pdo->prepare($sql);
$st->execute($params);
$events = $st->fetchAll();

// Get events already registered by this student
$bookedEventIds = [];

if ($user['role'] === 'Student') {
    $st = $pdo->prepare(
        'SELECT EventID
         FROM BOOKING
         WHERE StudentID = ?'
    );

    $st->execute([$user['id']]);

    $bookedEventIds = array_map(
        'strval',
        $st->fetchAll(PDO::FETCH_COLUMN)
    );
}

layout_start('Events');
?>

<?php if ($user['role'] === 'Admin'): ?>

    <p class="bar">
        <a class="btn" href="event_form.php">
            + Create Event
        </a>

        <?php if (!$expiredOnly): ?>
            <a
                class="btn secondary"
                href="events.php?expired=1"
            >
                Search Expired Events
            </a>
        <?php else: ?>
            <a
                class="btn secondary"
                href="events.php"
            >
                Show All Events
            </a>
        <?php endif; ?>
    </p>

    <?php if ($expiredOnly): ?>
        <p>
            Showing events with an end date before
            <?= h(date('d-m-Y')) ?>.
        </p>
    <?php endif; ?>

<?php endif; ?>

<form method="get" class="bar">
    <div class="field">
        <label>Search events</label>

        <input
            name="q"
            value="<?= h($search) ?>"
            placeholder="Event name or venue"
        >
    </div>

    <?php if ($expiredOnly): ?>
        <input type="hidden" name="expired" value="1">
    <?php endif; ?>

    <button>Search</button>

    <a class="btn secondary" href="events.php">
        Reset
    </a>
</form>

<div class="table-wrap">
    <table>
        <thead>
            <tr>
                <th>Event</th>
                <th>Description</th>
                <th>Start Date</th>
                <th>End Date</th>
                <th>Start Time</th>
                <th>End Time</th>
                <th>Venue</th>
                <th>Soft Skill</th>
                <th>Available / Total Seats</th>
                <th>Fee</th>
                <th>Status</th>
                <th>Actions</th>
            </tr>
        </thead>

        <tbody>
            <?php foreach ($events as $e): ?>
                <tr>
                    <td>
                        <b><?= h($e['EventName']) ?></b>
                    </td>

                    <td>
                        <?= h($e['Description'] ?? '-') ?>
                    </td>

                    <td>
                        <?= fmt_date($e['StartDate']) ?>
                    </td>

                    <td>
                        <?= fmt_date($e['EndDate']) ?>
                    </td>

                    <td>
                        <?= h(substr($e['StartTime'], 0, 5)) ?>
                    </td>

                    <td>
                        <?= h(substr($e['EndTime'], 0, 5)) ?>
                    </td>

                    <td>
                        <?= h($e['Venue']) ?>
                    </td>

                    <td>
                        <?= h($e['SoftskillName'] ?? '-') ?>
                    </td>

                    <td>
                        <?= h((string) $e['AvailableSeats']) ?>
                        /
                        <?= h((string) $e['TotalSeats']) ?>
                    </td>

                    <td>
                        <?= money($e['RegFee']) ?>
                    </td>

                    <td>
                        <span class="badge">
                            <?= h($e['EventStatus']) ?>
                        </span>
                    </td>

                    <td>
                        <div class="actions">

                            <?php if ($user['role'] === 'Admin'): ?>

                                <a
                                    class="btn secondary small"
                                    href="event_form.php?id=<?= urlencode($e['EventID']) ?>"
                                >
                                    Edit
                                </a>

                                <form
                                    class="inline"
                                    method="post"
                                    onsubmit="return confirm('Delete this event?')"
                                >
                                    <?= csrf_field() ?>

                                    <input
                                        type="hidden"
                                        name="action"
                                        value="delete"
                                    >

                                    <input
                                        type="hidden"
                                        name="EventID"
                                        value="<?= h($e['EventID']) ?>"
                                    >

                                    <button class="btn danger small">
                                        Delete
                                    </button>
                                </form>

                            <?php else: ?>

                                <?php if (
                                    in_array(
                                        (string) $e['EventID'],
                                        $bookedEventIds,
                                        true
                                    )
                                ): ?>

                                    <button class="small" disabled>
                                        Already Registered
                                    </button>

                                <?php else: ?>

                                    <form method="post">
                                        <?= csrf_field() ?>

                                        <input
                                            type="hidden"
                                            name="action"
                                            value="book"
                                        >

                                        <input
                                            type="hidden"
                                            name="EventID"
                                            value="<?= h($e['EventID']) ?>"
                                        >

                                        <button
                                            class="small"
                                            <?= (
                                                $e['EventStatus'] !== 'Upcoming'
                                                || $e['AvailableSeats'] < 1
                                                || $e['StartDate'] < date('Y-m-d')
                                            ) ? 'disabled' : '' ?>
                                        >
                                            Book
                                        </button>
                                    </form>

                                <?php endif; ?>

                            <?php endif; ?>

                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>

            <?php if (!$events): ?>
                <tr>
                    <td colspan="12">
                        <?php if ($expiredOnly): ?>
                            No expired events found.
                        <?php else: ?>
                            No events found.
                        <?php endif; ?>

                        <a href="events.php">Show all events</a>.
                    </td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php layout_end(); ?>