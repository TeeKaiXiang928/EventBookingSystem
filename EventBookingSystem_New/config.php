
<?php

session_start();

/* =========================
   Database Configuration
========================= */
const DB_HOST = '127.0.0.1';
const DB_NAME = 'eventmanagementsystem_new';
const DB_USER = 'root';
const DB_PASS = '';

/* =========================
   Database Connection
========================= */
function db(): PDO {
    static $pdo = null;

    if ($pdo === null) {
        $pdo = new PDO(
            'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
            DB_USER,
            DB_PASS,
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false
            ]
        );
    }

    return $pdo;
}

/* =========================
   Helper Functions
========================= */
function h(?string $value): string {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function redirect(string $url): never {
    header('Location: ' . $url);
    exit;
}

function flash(string $type, string $message): void {
    $_SESSION['flash'] = [
        'type' => $type,
        'message' => $message
    ];
}

function show_flash(): void {
    if (!empty($_SESSION['flash'])) {
        $f = $_SESSION['flash'];

        echo '<div class="alert ' . h($f['type']) . '">'
            . h($f['message'])
            . '</div>';

        unset($_SESSION['flash']);
    }
}

/* =========================
   CSRF Security
========================= */
function csrf_field(): string {
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }

    return '<input type="hidden" name="csrf" value="'
        . h($_SESSION['csrf']) . '">';
}

function csrf_check(): void {
    if (!hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) {
        http_response_code(403);
        exit('Invalid security token. Please go back and try again.');
    }
}

/* =========================
   User Authentication
========================= */
function current_user(): ?array {
    return $_SESSION['user'] ?? null;
}

function require_login(): void {
    if (!current_user()) {
        flash('error', 'Please log in first.');
        redirect('login.php');
    }
}

function require_admin(): void {
    require_login();

    if (($_SESSION['user']['role'] ?? '') !== 'Admin') {
        http_response_code(403);
        exit('Admin access required.');
    }
}

function require_student(): void {
    require_login();

    if (($_SESSION['user']['role'] ?? '') !== 'Student') {
        http_response_code(403);
        exit('Student access required.');
    }
}

/* =========================
   Formatting Functions
========================= */
function money($n): string {
    return 'RM ' . number_format((float)$n, 2);
}

function fmt_date(?string $date): string {
    return $date ? date('d-m-Y', strtotime($date)) : '-';
}

/* =========================
   Generate Next ID
========================= */
function next_id(string $table, string $field, string $prefix): string {
    $pdo = db();

    $allowed = [
        'STUDENT' => 'StudentID',
        'ADMIN' => 'AdminID',
        'EVENT' => 'EventID',
        'BOOKING' => 'BookingID',
        'PAYMENT' => 'PaymentID',
        'STUDENT_SOFTSKILL' => 'Student_SoftskillID',
        'SOFTSKILL' => 'SoftskillID'
    ];

    if (!isset($allowed[$table]) || $allowed[$table] !== $field) {
        throw new InvalidArgumentException('Invalid ID field.');
    }

    $stmt = $pdo->query(
        "SELECT `$field`
         FROM `$table`
         WHERE `$field` LIKE " . $pdo->quote($prefix . '%') . "
         ORDER BY `$field` DESC
         LIMIT 1"
    );

    $last = $stmt->fetchColumn();

    $number = $last
        ? ((int)substr((string)$last, strlen($prefix)) + 1)
        : 1;

    return $prefix . str_pad((string)$number, 4, '0', STR_PAD_LEFT);
}

/* =========================
   Header Layout
========================= */
function layout_start(string $title): void {
    require __DIR__ . '/header.php';
}

/* =========================
   Footer Layout
========================= */
function layout_end(): void {
    require __DIR__ . '/footer.php';
}
