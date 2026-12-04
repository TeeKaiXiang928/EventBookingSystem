
<?php
// Header for Event Booking Management System

$title = isset($title) && is_string($title) && $title !== ''
    ? $title
    : 'Event Booking System';

$user = current_user();
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= h($title) ?> - Event Booking System</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>

<header class="header top">
    <a class="brand" href="index.php">Event Booking System</a>

    <nav>
        <?php if ($user): ?>

            <a href="index.php">Dashboard</a>
            <a href="events.php">Events</a>

            <?php if (($user['role'] ?? '') === 'Student'): ?>
                <a href="bookings.php">My Bookings</a>
                <a href="payments.php">Payments</a>
                <a href="softskill_requests.php">Soft Skill Requests</a>
            <?php endif; ?>

            <?php if (($user['role'] ?? '') === 'Admin'): ?>
                <a href="admin_students.php">Manage Students</a>
                <a href="admin_bookings.php">Manage Bookings</a>
                <a href="admin_payments.php">Manage Payments</a>
                <a href="softskill_requests.php">Review Requests</a>
                <a href="softskills.php">Soft Skills</a>
            <?php endif; ?>

            <span class="nav-user">
                <?= h($user['name'] ?? '') ?>
                (<?= h($user['role'] ?? '') ?>)
            </span>

            <a href="logout.php">Logout</a>

            <?php if (($user['role'] ?? '') === 'Student'): ?>
                <a href="student_profile.php"
                   class="profile-icon"
                   title="My Profile"
                   aria-label="My Profile">
                    <svg viewBox="0 0 24 24" aria-hidden="true">
                        <circle cx="12" cy="8" r="4"></circle>
                        <path d="M4 21c0-4.4 3.6-7 8-7s8 2.6 8 7"></path>
                    </svg>
                </a>
            <?php endif; ?>

        <?php else: ?>

            <a href="login.php">Login</a>
            <a href="register.php">Register</a>

        <?php endif; ?>
    </nav>
</header>

<main class="container">
    <?php show_flash(); ?>
    <h1><?= h($title) ?></h1>
