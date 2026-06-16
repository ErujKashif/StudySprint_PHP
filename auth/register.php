<?php
include '../config/db.php';

$message = '';
$error_fields = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];

    if (empty($username) || empty($email) || empty($password)) {
        $message = '❌ All fields are required.';
        $error_fields = ['username', 'email', 'password'];
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message = '❌ Invalid email format.';
        $error_fields = ['email'];
    } else {
        $check = $conn->prepare('SELECT id FROM users WHERE email = ?');
        $check->bind_param('s', $email);
        $check->execute();
        $check->store_result();

        if ($check->num_rows > 0) {
            $message = '❌ Email already registered.';
            $error_fields = ['email'];
        } else {
            $hashed = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $conn->prepare('INSERT INTO users (username, email, password) VALUES (?, ?, ?)');
            $stmt->bind_param('sss', $username, $email, $hashed);
            if ($stmt->execute()) {
                header('Location: login.php?registered=1');
                exit;
            } else {
                $message = '❌ Registration failed. Try again.';
            }
            $stmt->close();
        }
        $check->close();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - StudySprint</title>
    <link rel="stylesheet" href="../assets/style.css">
</head>
<body class="auth-page">
    <div class="auth-container">
        <div class="auth-card animate-fade-in">
            <!-- Site title + logo added here -->
            <div class="auth-site-title">
                <span class="site-logo">📘</span>
                <span class="site-name">StudySprint</span>
            </div>

            <h2>Create Account</h2>
            <p class="auth-subtitle">Start your productivity journey</p>

            <?php if ($message): ?>
                <div class="auth-error shake"><?= htmlspecialchars($message) ?></div>
            <?php endif; ?>

            <form method="POST">
                <input type="text" name="username" placeholder="Username" 
                       class="<?= in_array('username', $error_fields) ? 'error-input' : '' ?>"
                       value="<?= htmlspecialchars($_POST['username'] ?? '') ?>" required>
                <input type="email" name="email" placeholder="Email address" 
                       class="<?= in_array('email', $error_fields) ? 'error-input' : '' ?>"
                       value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" required>
                <input type="password" name="password" placeholder="Password" 
                       class="<?= in_array('password', $error_fields) ? 'error-input' : '' ?>" required>
                <button type="submit">Sign Up →</button>
            </form>

            <div class="auth-footer">
                Already have an account? <a href="login.php">Login</a>
            </div>
        </div>
    </div>
</body>
</html>