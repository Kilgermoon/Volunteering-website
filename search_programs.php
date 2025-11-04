<?php
header('Content-Type: application/json');

try {
    // Database connection
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "volunteerhub";

    $conn = new PDO("mysql:host=$servername;dbname=$dbname", $username, $password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    $query = filter_input(INPUT_GET, 'q', FILTER_SANITIZE_STRING);
    $query = "%" . $query . "%";

    $stmt = $conn->prepare("
        SELECT id, title, description, image_url
        FROM programs
        WHERE title LIKE :query OR description LIKE :query
        ORDER BY title
        LIMIT 10
    ");
    $stmt->bindParam(':query', $query, PDO::PARAM_STR);
    $stmt->execute();
    $programs = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode(['programs' => $programs]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Server error']);
}
?>