<?php
header('Content-Type: application/json');

$servername = "localhost";
$username = "root";
$password = "";
$dbname = "library";

$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
    echo json_encode(array());
    exit;
}

// Fetch the book with the highest ID, which implies it's the latest
$sql = "SELECT id FROM books ORDER BY id DESC LIMIT 1";
$result = $conn->query($sql);

if ($result && $result->num_rows > 0) {
    $row = $result->fetch_assoc();
    echo json_encode(array('id' => $row['id']));
} else {
    echo json_encode(array());
}

$conn->close();
?>