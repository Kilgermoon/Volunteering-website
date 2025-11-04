<?php
header('Content-Type: application/json');

// Database Configuration
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "volunteerhub";

try {
    $conn = new PDO("mysql:host=$servername;dbname=$dbname", $username, $password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $conn->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

    // Validate id
    $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
    if ($id === false || $id <= 0) {
        echo json_encode(['error' => 'Invalid questionnaire ID']);
        exit;
    }

    // Fetch questionnaire details
    $stmt = $conn->prepare("
        SELECT project_type, motivation, goals, expectations, background_experience
        FROM placement_questionnaire
        WHERE id = :id
    ");
    $stmt->bindParam(':id', $id, PDO::PARAM_INT);
    $stmt->execute();
    $questionnaire = $stmt->fetch();

    if (!$questionnaire) {
        echo json_encode(['error' => 'Questionnaire not found']);
        exit;
    }

    // Sanitize output
    $response = [
        'project_type' => htmlspecialchars($questionnaire['project_type'] ?? '', ENT_QUOTES, 'UTF-8'),
        'motivation' => htmlspecialchars($questionnaire['motivation'] ?? '', ENT_QUOTES, 'UTF-8'),
        'goals' => htmlspecialchars($questionnaire['goals'] ?? '', ENT_QUOTES, 'UTF-8'),
        'expectations' => htmlspecialchars($questionnaire['expectations'] ?? '', ENT_QUOTES, 'UTF-8'),
        'background_experience' => htmlspecialchars($questionnaire['background_experience'] ?? '', ENT_QUOTES, 'UTF-8')
    ];

    echo json_encode($response);
} catch(PDOException $e) {
    error_log("Database error: " . $e->getMessage());
    echo json_encode(['error' => 'Database error occurred']);
} catch(Exception $e) {
    error_log("General error: " . $e->getMessage());
    echo json_encode(['error' => 'An unexpected error occurred']);
}
?>