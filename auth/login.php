<?php
include '../config/db.php';

$message = '';
$error_fields = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email']);
    $password = $_POST['password'];

    if (empty($email) || empty($password)) {
        $message = '❌ Both email and password are required.';
        $error_fields = ['email', 'password'];
    } else {
        $stmt = $conn->prepare('SELECT id, username, password FROM users WHERE email = ?');
        $stmt->bind_param('s', $email);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 1) {
            $user = $result->fetch_assoc();
            if (password_verify($password, $user['password'])) {
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['username'] = $user['username'];
                header('Location: ../pages/dashboard.php');
                exit;
            } else {
                $message = '❌ Incorrect password.';
                $error_fields = ['password'];
            }
        } else {
            $message = '❌ Email not found.';
            $error_fields = ['email'];
        }
        $stmt->close();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - StudySprint</title>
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

            <h2>Welcome Back</h2>
            <p class="auth-subtitle">Log in to continue your study sprint</p>

            <?php if ($message): ?>
                <div class="auth-error shake"><?= htmlspecialchars($message) ?></div>
            <?php endif; ?>

            <form method="POST">
                <input type="email" name="email" placeholder="Email address" 
                       class="<?= in_array('email', $error_fields) ? 'error-input' : '' ?>" 
                       value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" required>
                <input type="password" name="password" placeholder="Password" 
                       class="<?= in_array('password', $error_fields) ? 'error-input' : '' ?>" required>
                <button type="submit">Login →</button>
            </form>

            <div class="auth-footer">
                No account? <a href="register.php">Create one</a>
            </div>
        </div>
    </div>
</body>
</html>