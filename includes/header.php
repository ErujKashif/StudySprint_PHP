<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$current_file = basename($_SERVER['PHP_SELF']);
if (empty($_SESSION['user_id']) && !in_array($current_file, ['login.php', 'register.php'])) {
    header('Location: ../auth/login.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>StudySprint</title>
    <link rel="stylesheet" href="../assets/style.css">
    <!-- Chart.js CDN -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
</head>
<body class="<?= isset($_COOKIE['darkmode']) && $_COOKIE['darkmode'] == '1' ? 'dark-mode' : '' ?>">
<div class="navbar">
    <h2>📘 StudySprint</h2>
    <div class="nav-links">
        <a href="dashboard.php">Dashboard</a>
        <a href="tasks.php">Tasks</a>
        <a href="notes.php">Notes</a>
        <button id="darkModeToggle" class="dark-mode-btn">🌙 Dark Mode</button>
        <a href="../auth/logout.php">Logout</a>
    </div>
</div>
<div class="container">

<script>
    // Dark Mode Toggle (saves to localStorage + updates database via AJAX)
    const toggleBtn = document.getElementById('darkModeToggle');
    const body = document.body;

    function setDarkMode(enabled) {
        if (enabled) {
            body.classList.add('dark-mode');
            toggleBtn.innerHTML = '☀️ Light Mode';
        } else {
            body.classList.remove('dark-mode');
            toggleBtn.innerHTML = '🌙 Dark Mode';
        }
        localStorage.setItem('darkmode', enabled ? '1' : '0');
        // Save preference to database (only if user logged in)
        fetch('../ajax/darkmode.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: 'darkmode=' + (enabled ? 1 : 0)
        }).catch(e => console.log('DB save failed', e));
    }

    const saved = localStorage.getItem('darkmode');
    if (saved === '1') setDarkMode(true);
    else if (saved === '0') setDarkMode(false);
    else if (body.classList.contains('dark-mode')) setDarkMode(true);

    toggleBtn.addEventListener('click', () => {
        setDarkMode(!body.classList.contains('dark-mode'));
    });
</script>