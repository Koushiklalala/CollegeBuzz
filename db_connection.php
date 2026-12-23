<?php
$conn = new mysqli("localhost", "root", "", "clgbz");
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}
?>
