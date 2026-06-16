<?php
include '../includes/header.php';
include '../config/db.php';

$user_id = $_SESSION['user_id'];

// FORCE FIX: Convert any 'Completed' or 'PENDING' to correct case on every load
$conn->query("UPDATE tasks SET status = LOWER(status) WHERE user_id = $user_id");

// Add task
if (isset($_POST['add_task'])) {
    $title = trim($_POST['title']);
    if ($title !== '') {
        $stmt = $conn->prepare('INSERT INTO tasks (user_id, title, status) VALUES (?, ?, "pending")');
        $stmt->bind_param('is', $user_id, $title);
        $stmt->execute();
    }
    header('Location: tasks.php');
    exit;
}

// Toggle status
if (isset($_GET['toggle'])) {
    $id = (int)$_GET['toggle'];
    $flip = $conn->prepare('UPDATE tasks SET status = IF(status = "pending", "completed", "pending") WHERE id = ? AND user_id = ?');
    $flip->bind_param('ii', $id, $user_id);
    $flip->execute();
    header('Location: tasks.php');
    exit;
}

// Delete task
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $del = $conn->prepare('DELETE FROM tasks WHERE id = ? AND user_id = ?');
    $del->bind_param('ii', $id, $user_id);
    $del->execute();
    header('Location: tasks.php');
    exit;
}

// Fetch all tasks
$tasks = $conn->prepare('SELECT * FROM tasks WHERE user_id = ? ORDER BY status ASC, created_at DESC');
$tasks->bind_param('i', $user_id);
$tasks->execute();
$result = $tasks->get_result();

// Progress
$progressStmt = $conn->prepare('SELECT COUNT(*) as total, SUM(status = "completed") as done FROM tasks WHERE user_id = ?');
$progressStmt->bind_param('i', $user_id);
$progressStmt->execute();
$progress = $progressStmt->get_result()->fetch_assoc();
$total = $progress['total'] ?? 0;
$done = $progress['done'] ?? 0;
$percent = $total > 0 ? round(($done / $total) * 100) : 0;
?>

<div class="card">
    <h2>📋 Task Manager</h2>
    <form method="POST">
        <input type="text" name="title" placeholder="Enter a new task..." required>
        <button type="submit" name="add_task">+ Add Task</button>
    </form>

    <div style="margin: 20px 0;">
        <strong><?= $done ?> / <?= $total ?> Tasks Completed</strong>
        <div class="progress-container">
            <div class="progress-bar" style="width: <?= $percent ?>%;"><?= $percent ?>% Productivity</div>
        </div>
    </div>

    <?php if ($result->num_rows === 0): ?>
        <p>No tasks yet. Add one above!</p>
    <?php else: ?>
        <?php while ($task = $result->fetch_assoc()): ?>
            <div class="task-item">
                <div style="display: flex; align-items: center; gap: 12px;">
                    <a href="?toggle=<?= $task['id'] ?>" style="text-decoration: none; font-size: 1.5rem;">
                        <?= strtolower($task['status']) === 'completed' ? '✅' : '⬜' ?>
                    </a>
                    <span style="<?= strtolower($task['status']) === 'completed' ? 'text-decoration: line-through; opacity:0.7;' : '' ?>">
                        <?= htmlspecialchars($task['title']) ?>
                    </span>
                    <span class="status-badge status-<?= strtolower($task['status']) === 'completed' ? 'completed' : 'pending' ?>">
                        <?= strtolower($task['status']) === 'completed' ? '✔ Completed' : '⏳ Pending' ?>
                    </span>
                </div>
                <div class="task-actions">
                    <a href="?delete=<?= $task['id'] ?>" class="delete-btn" onclick="return confirm('Delete this task?')">🗑 Delete</a>
                </div>
            </div>
        <?php endwhile; ?>
    <?php endif; ?>
</div>

<?php include '../includes/footer.php'; ?>