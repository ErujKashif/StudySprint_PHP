<?php
include '../includes/header.php';
include '../config/db.php';

$user_id = $_SESSION['user_id'];

// --- Streak update (unchanged) ---
$today = date('Y-m-d');
$streak = 0;
$streakCheck = $conn->prepare('SELECT streak_count, last_active FROM streaks WHERE user_id = ?');
$streakCheck->bind_param('i', $user_id);
$streakCheck->execute();
$streakRes = $streakCheck->get_result();
if ($streakRes->num_rows === 0) {
    $insert = $conn->prepare('INSERT INTO streaks (user_id, streak_count, last_active) VALUES (?, 1, ?)');
    $insert->bind_param('is', $user_id, $today);
    $insert->execute();
    $streak = 1;
} else {
    $row = $streakRes->fetch_assoc();
    if ($row['last_active'] != $today) {
        $newStreak = $row['streak_count'] + 1;
        $update = $conn->prepare('UPDATE streaks SET streak_count = ?, last_active = ? WHERE user_id = ?');
        $update->bind_param('isi', $newStreak, $today, $user_id);
        $update->execute();
        $streak = $newStreak;
    } else {
        $streak = $row['streak_count'];
    }
}

// Task counts for progress %
$taskStmt = $conn->prepare('SELECT COUNT(*) as total, SUM(status = "completed") as completed FROM tasks WHERE user_id = ?');
$taskStmt->bind_param('i', $user_id);
$taskStmt->execute();
$taskData = $taskStmt->get_result()->fetch_assoc();
$totalTasks = $taskData['total'] ?? 0;
$completedTasks = $taskData['completed'] ?? 0;
$progressPercent = $totalTasks > 0 ? round(($completedTasks / $totalTasks) * 100) : 0;

// --- Weekly completed tasks (last 7 days) ---
$weeklyQuery = $conn->prepare("
    SELECT DATE(created_at) as date, COUNT(*) as count
    FROM tasks
    WHERE user_id = ? AND status = 'completed' AND created_at >= CURDATE() - INTERVAL 6 DAY
    GROUP BY DATE(created_at)
");
$weeklyQuery->bind_param('i', $user_id);
$weeklyQuery->execute();
$weeklyRes = $weeklyQuery->get_result();
$dates = [];
$counts = [];
for ($i = 6; $i >= 0; $i--) {
    $dates[] = date('D', strtotime("-$i days"));
    $counts[] = 0;
}
while ($row = $weeklyRes->fetch_assoc()) {
    $dayIndex = (int)((strtotime($row['date']) - strtotime('-6 days')) / 86400);
    if ($dayIndex >= 0 && $dayIndex <= 6) $counts[$dayIndex] = $row['count'];
}
$weeklyData = array_reverse($counts); // for display chronological
?>

<h2>📊 Dashboard</h2>
<div class="dashboard-grid">
    <div class="card">
        <h3>✅ Tasks Progress</h3>
        <p style="font-size: 2rem;"><?= $completedTasks ?> / <?= $totalTasks ?></p>
        <div class="progress-container">
            <div class="progress-bar" style="width: <?= $progressPercent ?>%;"><?= $progressPercent ?>%</div>
        </div>
    </div>
    <div class="card">
        <h3>📝 Notes</h3>
        <?php
        $noteCount = $conn->prepare('SELECT COUNT(*) as cnt FROM notes WHERE user_id = ?');
        $noteCount->bind_param('i', $user_id);
        $noteCount->execute();
        $noteCount = $noteCount->get_result()->fetch_assoc()['cnt'];
        ?>
        <p style="font-size: 2rem;"><?= $noteCount ?></p>
    </div>
    <div class="card">
        <h3>🔥 Study Streak</h3>
        <p style="font-size: 2rem;"><?= $streak ?> day<?= $streak != 1 ? 's' : '' ?></p>
    </div>
</div>

<!-- Chart: Weekly Completed Tasks -->
<div class="card">
    <h3>📈 Weekly Task Completion</h3>
    <canvas id="weeklyChart" style="max-height: 300px;"></canvas>
</div>

<!-- Pomodoro Timer -->
<div class="card">
    <h3>🍅 Pomodoro Timer</h3>
    <div class="timer-display" id="timerDisplay">25:00</div>
    <div class="timer-buttons">
        <button onclick="startTimer()">Start</button>
        <button onclick="resetTimer()">Reset</button>
    </div>
</div>

<script>
    // Render bar chart
    const ctx = document.getElementById('weeklyChart').getContext('2d');
    new Chart(ctx, {
        type: 'bar',
        data: {
            labels: <?= json_encode($dates) ?>,
            datasets: [{
                label: 'Tasks Completed',
                data: <?= json_encode($counts) ?>,
                backgroundColor: '#4caf50',
                borderRadius: 6
            }]
        },
        options: {
            responsive: true,
            scales: {
                y: { beginAtZero: true, stepSize: 1, title: { display: true, text: 'Tasks' } },
                x: { title: { display: true, text: 'Last 7 Days' } }
            }
        }
    });
</script>

<?php include '../includes/footer.php'; ?>