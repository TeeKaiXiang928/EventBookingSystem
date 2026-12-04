
<?php
require_once 'config.php';
require_login();

$pdo = db();
$user = current_user();

layout_start('Dashboard');

if ($user['role'] === 'Admin') {
    $students = (int)$pdo->query(
        'SELECT COUNT(*) FROM STUDENT'
    )->fetchColumn();

    $events = (int)$pdo->query(
        'SELECT COUNT(*) FROM EVENT'
    )->fetchColumn();

    $bookings = (int)$pdo->query(
        'SELECT COUNT(*) FROM BOOKING'
    )->fetchColumn();

    $pending = (int)$pdo->query(
        "SELECT COUNT(*) FROM BOOKING WHERE Status = 'Pending'"
    )->fetchColumn();

    $revenue = (float)$pdo->query(
        "SELECT COALESCE(SUM(Amount), 0)
         FROM PAYMENT
         WHERE PaymentStatus = 'Successful'"
    )->fetchColumn();

    echo '<div class="cards">';

    foreach ([
        ['Students', $students],
        ['Events', $events],
        ['Bookings', $bookings],
        ['Pending approvals', $pending],
        ['Successful payments', money($revenue)]
    ] as [$label, $value]) {
        echo '<div class="card">';
        echo '<div class="muted">' . h((string)$label) . '</div>';
        echo '<div class="stat">' . h((string)$value) . '</div>';
        echo '</div>';
    }

    echo '</div>';

    echo '<div class="panel">';
    echo '<h2>Admin shortcuts</h2>';
    echo '<div class="actions">';

    echo '<a class="btn" href="event_form.php">Create event</a>';

    echo '<a class="btn secondary" href="admin_students.php">Manage students</a>';

    echo '<a class="btn secondary" href="admin_bookings.php">Manage bookings</a>';

    echo '<a class="btn secondary" href="softskills.php">Manage soft skills</a>';

    echo '<a class="btn secondary" href="softskill_requests.php">Review soft skill requests</a>';

    echo '</div>';
    echo '</div>';

} else {
    $st = $pdo->prepare(
        'SELECT COUNT(*) FROM BOOKING WHERE StudentID = ?'
    );
    $st->execute([$user['id']]);
    $myBookings = (int)$st->fetchColumn();

    $st = $pdo->prepare(
        "SELECT COUNT(*)
         FROM BOOKING b
         JOIN PAYMENT p ON p.BookingID = b.BookingID
         WHERE b.StudentID = ?
         AND p.PaymentStatus = 'Successful'"
    );
    $st->execute([$user['id']]);
    $paid = (int)$st->fetchColumn();

    echo '<div class="cards">';

    echo '<div class="card">';
    echo '<div class="muted">My bookings</div>';
    echo '<div class="stat">' . $myBookings . '</div>';
    echo '</div>';

    echo '<div class="card">';
    echo '<div class="muted">Paid bookings</div>';
    echo '<div class="stat">' . $paid . '</div>';
    echo '</div>';

    echo '</div>';

    echo '<div class="panel">';
    echo '<h2>Welcome</h2>';

    echo '<p>Browse upcoming events, register for an event, check payment status and submit a soft skill request after your booking is approved.</p>';

    echo '<div class="actions">';
    echo '<a class="btn" href="events.php">Browse events</a>';
    echo '<a class="btn secondary" href="bookings.php">My bookings</a>';
    echo '<a class="btn secondary" href="softskill_requests.php">Soft skill requests</a>';
    echo '</div>';

    echo '</div>';
}

layout_end();
