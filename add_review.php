<?php
session_start();
include 'db.php';

$text = trim($_POST['text'] ?? '');

if (empty($text)) {
    header("Location: index.php#reviews");
    exit;
}

// Use logged-in username if available, otherwise 'Гость'
$username = isset($_SESSION['username']) ? $_SESSION['username'] : 'Гость';

$stmt = $conn->prepare("INSERT INTO reviews (username, text) VALUES (?, ?)");
$stmt->bind_param("ss", $username, $text);
$stmt->execute();

header("Location: index.php#reviews");
exit;
?>
