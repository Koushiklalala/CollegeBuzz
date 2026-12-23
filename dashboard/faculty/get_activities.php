<?php
session_start();

header('Content-Type: application/json');

$response = [];
$conn = new mysqli("localhost", "root", "", "clgbz");

if ($conn->connect_error) {
    die(json_encode(['error' => 'Connection failed: ' . $conn->connect_error]));
}

if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] != 'faculty') {
    die(json_encode(['error' => 'Unauthorized access']));
}

$query = $conn->prepare("
    SELECT 
        n.sbj as title,
        n.descpn as description,
        n.pdt as timestamp,
        CONCAT(f.first_name, ' ', f.last_name) as faculty_name
    FROM notification n
    JOIN faculty f ON n.pstby = f.f_id
    WHERE f.f_id = ?
    ORDER BY n.pdt DESC
    LIMIT 5
");

$query->bind_param('s', $_SESSION['user_id']);
$query->execute();
$result = $query->get_result();

$activities = [];
while ($row = $result->fetch_assoc()) {
    $activities[] = $row;
}

echo json_encode($activities);
$conn->close();
?>