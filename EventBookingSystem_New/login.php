
<?php
require_once 'config.php';

if (current_user()) {
    redirect('index.php');
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    $pdo = db();

    $stmt = $pdo->prepare(
        'SELECT AdminID AS id, AdminName AS name, Email, Password
         FROM ADMIN WHERE Email = ?'
    );
    $stmt->execute([$email]);
    $row = $stmt->fetch();
    $role = 'Admin';

    if (!$row) {
        $stmt = $pdo->prepare(
            'SELECT StudentID AS id, StudentName AS name, Email, Password
             FROM STUDENT WHERE Email = ?'
        );
        $stmt->execute([$email]);
        $row = $stmt->fetch();
        $role = 'Student';
    }

    if ($row && password_verify($password, $row['Password'])) {
        session_regenerate_id(true);

        $_SESSION['user'] = [
            'id' => $row['id'],
            'name' => $row['name'],
            'email' => $row['Email'],
            'role' => $role
        ];

        flash('success', 'Welcome back, ' . $row['name'] . '.');
        redirect('index.php');
    }

    $errors[] = 'Invalid email or password.';
}

layout_start('Login');

foreach ($errors as $error) {
    echo '<div class="alert error">' . h($error) . '</div>';
}
?>

<form method="post" class="panel stack">
    <?= csrf_field() ?>

    <div class="field">
        <label>Email</label>
        <input
            type="email"
            name="email"
            required
            autocomplete="username"
        >
    </div>

    <div class="field">
        <label>Password</label>
        <input
            type="password"
            name="password"
            required
            autocomplete="current-password"
        >
    </div>

    <button type="submit">Login</button>

    <p style="text-align: center; margin-bottom: 0;">
        <a href="forgot_password.php">Forgot Password?</a>
    </p>
</form>

<?php layout_end(); ?>
