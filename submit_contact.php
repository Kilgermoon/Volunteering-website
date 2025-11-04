<?php
header('Content-Type: application/json');

$servername = "localhost";
$username = "root";
$password = "";
$dbname = "volunteerhub";

try {
    $conn = new PDO("mysql:host=$servername;dbname=$dbname", $username, $password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $conn->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    echo json_encode(['success' => false, 'error' => 'Database connection failed']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = filter_input(INPUT_POST, 'name', FILTER_SANITIZE_SPECIAL_CHARS);
    $email = filter_input(INPUT_POST, 'email', FILTER_SANITIZE_EMAIL);
    $subject = filter_input(INPUT_POST, 'subject', FILTER_SANITIZE_SPECIAL_CHARS);
    $message = filter_input(INPUT_POST, 'message', FILTER_SANITIZE_SPECIAL_CHARS);

    // Validation
    if (empty($name) || empty($email) || empty($subject) || empty($message)) {
        echo json_encode(['success' => false, 'error' => 'All fields are required']);
        exit();
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        echo json_encode(['success' => false, 'error' => 'Invalid email address']);
        exit();
    }

    if (strlen($name) > 100 || strlen($email) > 100 || strlen($subject) > 200 || strlen($message) > 1000) {
        echo json_encode(['success' => false, 'error' => 'Input fields exceed maximum length']);
        exit();
    }

    try {
        $stmt = $conn->prepare("
            INSERT INTO contacts (name, email, subject, message, created_at)
            VALUES (:name, :email, :subject, :message, NOW())
        ");
        $stmt->bindParam(':name', $name);
        $stmt->bindParam(':email', $email);
        $stmt->bindParam(':subject', $subject);
        $stmt->bindParam(':message', $message);
        $stmt->execute();

        echo json_encode(['success' => true, 'message' => 'Your message has been sent successfully']);
    } catch(PDOException $e) {
        error_log("Error inserting contact: " . $e->getMessage(), 0);
        echo json_encode(['success' => false, 'error' => 'Failed to send message. Please try again']);
    }
} else {
    echo json_encode(['success' => false, 'error' => 'Invalid request method']);
}
?>