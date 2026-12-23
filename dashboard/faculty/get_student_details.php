<?php
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['user_type']) || !in_array($_SESSION['user_type'], ['faculty', 'admin'])) {
    echo json_encode(['error' => 'Unauthorized access']);
    exit();
}

$conn = new mysqli("localhost", "root", "", "clgbz");
if ($conn->connect_error) {
    echo json_encode(['error' => 'Database connection failed']);
    exit();
}

if (!isset($_GET['id']) || trim($_GET['id']) === '') {
    echo json_encode(['error' => 'Missing student ID']);
    exit();
}

$stmt = $conn->prepare("SELECT * FROM student WHERE s_id = ?");
$stmt->bind_param("s", $_GET['id']);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    echo json_encode($result->fetch_assoc());
} else {
    echo json_encode(['error' => 'Student not found']);
}

$conn->close();
?>