<?php
include '../includes/header.php';
include '../config/db.php';

$user_id = $_SESSION['user_id'];

// Create uploads directory if missing
if (!is_dir('../uploads')) {
    mkdir('../uploads', 0777, true);
}

// Add note + optional file
if (isset($_POST['save_note'])) {
    $content = trim($_POST['content']);
    $fileName = '';

    if (!empty($_FILES['note_file']['name'])) {
        $allowed = ['pdf', 'doc', 'docx', 'png', 'jpg', 'jpeg', 'txt'];
        $ext = strtolower(pathinfo($_FILES['note_file']['name'], PATHINFO_EXTENSION));
        if (in_array($ext, $allowed)) {
            $fileName = time() . '_' . basename($_FILES['note_file']['name']);
            $target = '../uploads/' . $fileName;
            move_uploaded_file($_FILES['note_file']['tmp_name'], $target);
        }
    }

    $stmt = $conn->prepare('INSERT INTO notes (user_id, content, file_name) VALUES (?, ?, ?)');
    $stmt->bind_param('iss', $user_id, $content, $fileName);
    $stmt->execute();
}

// Delete note and remove attached file
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    // get filename first
    $fileQuery = $conn->prepare('SELECT file_name FROM notes WHERE id = ? AND user_id = ?');
    $fileQuery->bind_param('ii', $id, $user_id);
    $fileQuery->execute();
    $fileRes = $fileQuery->get_result();
    if ($fileRow = $fileRes->fetch_assoc() && !empty($fileRow['file_name'])) {
        $filepath = '../uploads/' . $fileRow['file_name'];
        if (file_exists($filepath)) unlink($filepath);
    }

    $del = $conn->prepare('DELETE FROM notes WHERE id = ? AND user_id = ?');
    $del->bind_param('ii', $id, $user_id);
    $del->execute();
}

// Fetch notes
$notes = $conn->prepare('SELECT * FROM notes WHERE user_id = ? ORDER BY created_at DESC');
$notes->bind_param('i', $user_id);
$notes->execute();
$result = $notes->get_result();
?>

<div class="card">
    <h2>📓 My Notes</h2>
    <form method="POST" enctype="multipart/form-data">
        <textarea name="content" rows="4" placeholder="Write your note here..." required></textarea>
        <input type="file" name="note_file" accept=".pdf,.doc,.docx,.png,.jpg,.jpeg,.txt">
        <button type="submit" name="save_note">💾 Save Note</button>
    </form>

    <?php while ($note = $result->fetch_assoc()): ?>
        <div class="note-item">
            <div>
                <p><?= nl2br(htmlspecialchars($note['content'])) ?></p>
                <?php if (!empty($note['file_name'])): ?>
                    <a href="../uploads/<?= htmlspecialchars($note['file_name']) ?>" target="_blank">📎 View Attachment</a>
                <?php endif; ?>
            </div>
            <div class="note-actions">
                <a href="?delete=<?= $note['id'] ?>" class="delete-btn" onclick="return confirm('Delete this note?')">🗑 Delete</a>
            </div>
        </div>
    <?php endwhile; ?>
</div>

<?php include '../includes/footer.php'; ?>