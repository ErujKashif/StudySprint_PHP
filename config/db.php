<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$host = 'localhost';
$user = 'root';
$pass = '';
$dbname = 'studysprint';

$conn = new mysqli("localhost", "root", "", "studysprint");

if ($conn->connect_error) {
    die('Connection failed: ' . $conn->connect_error);
}
?>