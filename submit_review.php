<?php
// Database connection
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "volunteerhub";

try {
    $conn = new PDO("mysql:host=$servername;dbname=$dbname", $username, $password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $conn->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    error_log("Database connection failed: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(["error" => "Connection failed: " . $e->getMessage()]);
    exit();
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $rating = filter_input(INPUT_POST, 'rating', FILTER_VALIDATE_INT);
    $comment = filter_input(INPUT_POST, 'comment', FILTER_SANITIZE_SPECIAL_CHARS);
    $name = filter_input(INPUT_POST, 'name', FILTER_SANITIZE_SPECIAL_CHARS);
    $program_id = filter_input(INPUT_POST, 'program_id', FILTER_VALIDATE_INT);
    $ip_address = $_SERVER['REMOTE_ADDR'];
    $device_info = $_SERVER['HTTP_USER_AGENT'];

    // Debug: Log all input parameters
    error_log("Review submission attempt: rating=" . ($rating ?: 'NULL') . ", comment=" . ($comment ?: 'NULL') . ", name=" . ($name ?: 'NULL') . ", program_id=" . ($program_id ?: 'NULL') . ", ip_address=$ip_address, device_info=$device_info");

    $stmt = $conn->prepare("SELECT * FROM blocked_devices WHERE ip_address = :ip_address");
    $stmt->bindParam(':ip_address', $ip_address);
    $stmt->execute();
    $is_blocked = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($is_blocked) {
        error_log("Blocked device attempted review submission: ip_address=$ip_address");
        http_response_code(403);
        echo json_encode(["error" => "Your device has been blocked from submitting reviews."]);
        exit();
    }

    if ($rating && $comment && $name && $rating >= 1 && $rating <= 5) {
        // Validate program_id if provided
        if ($program_id) {
            $stmt = $conn->prepare("SELECT id FROM programs WHERE id = :id");
            $stmt->bindParam(':id', $program_id, PDO::PARAM_INT);
            $stmt->execute();
            if (!$stmt->fetch()) {
                $program_id = null;
            }
        }

        try {
            $stmt = $conn->prepare("INSERT INTO reviews (rating, comment, name, program_id, ip_address, device_info, created_at) VALUES (:rating, :comment, :name, :program_id, :ip_address, :device_info, NOW())");
            $stmt->bindParam(':rating', $rating);
            $stmt->bindParam(':comment', $comment);
            $stmt->bindParam(':name', $name);
            $stmt->bindParam(':program_id', $program_id, PDO::PARAM_INT);
            $stmt->bindParam(':ip_address', $ip_address);
            $stmt->bindParam(':device_info', $device_info);
            $stmt->execute();

            // Fetch the newly inserted review with program details
            $new_review_id = $conn->lastInsertId();
            error_log("New review inserted with id: $new_review_id, rating=$rating, comment=$comment, name=$name, program_id=" . ($program_id ?: 'NULL'));
            $stmt = $conn->prepare("
                SELECT r.rating, r.comment, r.name, r.created_at, p.id AS program_id, p.title AS program_title, p.image_url AS program_image
                FROM reviews r
                LEFT JOIN programs p ON r.program_id = p.id
                WHERE r.id = :id
            ");
            $stmt->bindParam(':id', $new_review_id, PDO::PARAM_INT);
            $stmt->execute();
            $new_review = $stmt->fetch(PDO::FETCH_ASSOC);

            echo json_encode([
                "success" => true,
                "review" => [
                    "rating" => $new_review['rating'],
                    "comment" => htmlspecialchars($new_review['comment']),
                    "name" => htmlspecialchars($new_review['name']),
                    "created_at" => date('F j, Y', strtotime($new_review['created_at'])),
                    "program_id" => $new_review['program_id'],
                    "program_title" => $new_review['program_title'] ? htmlspecialchars($new_review['program_title']) : null,
                    "program_image" => $new_review['program_image'] ? htmlspecialchars($new_review['program_image']) : null
                ]
            ]);
        } catch(PDOException $e) {
            error_log("Failed to submit review: " . $e->getMessage());
            http_response_code(500);
            echo json_encode(["error" => "Failed to submit review: " . $e->getMessage()]);
        }
    } else {
        error_log("Invalid review input: rating=" . ($rating ?: 'NULL') . ", comment=" . ($comment ?: 'NULL') . ", name=" . ($name ?: 'NULL'));
        http_response_code(400);
        echo json_encode(["error" => "Please provide a valid rating (1-5) and fill in all fields."]);
    }
} else {
    error_log("Invalid request method: " . $_SERVER["REQUEST_METHOD"]);
    http_response_code(405);
    echo json_encode(["error" => "Method not allowed."]);
}
?>