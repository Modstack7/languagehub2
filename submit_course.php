<?php
include 'db.php';

$name   = trim($_POST['name']   ?? '');
$email  = trim($_POST['email']  ?? '');
$course = trim($_POST['course'] ?? '');

if (empty($name) || empty($email) || empty($course)) {
    header("Location: courses.php");
    exit;
}

$stmt = $conn->prepare("INSERT INTO requests (name, email, course) VALUES (?, ?, ?)");
$stmt->bind_param("sss", $name, $email, $course);
$stmt->execute();

header("Location: courses.php?enrolled=1");
exit;
