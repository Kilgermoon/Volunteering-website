<?php
header('Content-Type: application/json');
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "volunteerhub";

try {
    $conn = new PDO("mysql:host=$servername;dbname=$dbname", $username, $password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    echo json_encode(['status' => 'pending', 'error' => 'Connection failed: ' . $e->getMessage()]);
    exit();
}

$token = $_GET['token'] ?? null;
if ($token) {
    $stmt = $conn->prepare("SELECT status FROM pending_signups WHERE token = :token");
    $stmt->bindParam(':token', $token);
    $stmt->execute();
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($result) {
        echo json_encode(['status' => $result['status']]);
    } else {
        echo json_encode(['status' => null]); // Return null if record is deleted (approved case)
    }
} else {
    echo json_encode(['status' => 'pending']);
}
$conn = null;
?>