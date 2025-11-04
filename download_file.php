```php
<?php
session_start();

// CSRF Token Validation
if (!isset($_SESSION['csrf_token']) || !isset($_GET['csrf_token']) || $_GET['csrf_token'] !== $_SESSION['csrf_token']) {
    http_response_code(403);
    die("Invalid CSRF token.");
}

// Database Configuration
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "volunteerhub";

try {
    $conn = new PDO("mysql:host=$servername;dbname=$dbname", $username, $password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $conn->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    error_log("Connection failed: " . $e->getMessage());
    http_response_code(500);
    die("Technical difficulties. Try again later.");
}

// Validate Admin Session
if (!isset($_SESSION['admin_id']) || !is_numeric($_SESSION['admin_id'])) {
    http_response_code(401);
    header("Location: admin_login.php");
    exit();
}

// Get Parameters
$application_id = filter_input(INPUT_GET, 'id', FILTER_SANITIZE_NUMBER_INT);
$doc_type = filter_input(INPUT_GET, 'type', FILTER_SANITIZE_STRING);

$valid_types = ['cv_resume', 'cover_letter', 'recommendation'];
if (!in_array($doc_type, $valid_types) || empty($application_id)) {
    http_response_code(400);
    die("Invalid request.");
}

try {
    $stmt = $conn->prepare("SELECT {$doc_type}_data, {$doc_type}_filename FROM applications WHERE id = :id");
    $stmt->bindParam(':id', $application_id, PDO::PARAM_INT);
    $stmt->execute();
    $application = $stmt->fetch();

    if (!$application || empty($application["{$doc_type}_data"]) || empty($application["{$doc_type}_filename"])) {
        http_response_code(404);
        die("Document not found.");
    }

    // Set headers for file viewing or download
    $disposition = isset($_GET['view']) ? 'inline' : 'attachment';
    header('Content-Type: application/pdf');
    header('Content-Disposition: ' . $disposition . '; filename="' . htmlspecialchars($application["{$doc_type}_filename"]) . '"');
    header('Content-Length: ' . strlen($application["{$doc_type}_data"]));
    header('Cache-Control: no-cache, must-revalidate');
    header('Pragma: no-cache');
    echo $application["{$doc_type}_data"];
    exit;
} catch(PDOException $e) {
    error_log("Error fetching document for ID $application_id, type $doc_type: " . $e->getMessage());
    http_response_code(500);
    die("Error retrieving document.");
}
?>
```