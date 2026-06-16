<?php
include '../config/db.php';
if (!isset($_SESSION['user_id'])) exit;
$dark = (int)$_POST['darkmode'];
$stmt = $conn->prepare("UPDATE users SET dark_mode = ? WHERE id = ?");
$stmt->bind_param("ii", $dark, $_SESSION['user_id']);
$stmt->execute();
?>