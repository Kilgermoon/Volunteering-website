<?php
// CSRF Token Validation (Session already started in admin_dashboard.php)
if (!isset($_SESSION['csrf_token'])) {
    header("Location: admin_login.php");
    exit();
}
$csrf_token = $_SESSION['csrf_token'];

// Database Configuration
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "volunteerhub";

try {
    $conn = new PDO("mysql:host=$servername;dbname=$dbname", $username, $password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $conn->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Connection failed: " . $e->getMessage(), 0);
    die("We're experiencing technical difficulties. Please try again later.");
}

// Handle Program Posting
$success_message = '';
$error_message = '';

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['post_program'])) {
    // Validate CSRF Token
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        $error_message = "CSRF token validation failed.";
    } else {
        // Sanitize inputs
        $title = htmlspecialchars(trim($_POST['title'] ?? ''), ENT_QUOTES, 'UTF-8');
        $description = htmlspecialchars(trim($_POST['description'] ?? ''), ENT_QUOTES, 'UTF-8');

        // Validate Inputs
        if (empty($title) || empty($description)) {
            $error_message = "Program name and description are required.";
        } elseif (strlen($title) > 100) {
            $error_message = "Program name must be less than 100 characters.";
        } elseif (strlen($description) > 500) {
            $error_message = "Description must be less than 500 characters.";
        } elseif (!preg_match('/^[a-zA-Z0-9\s.,!?-]+$/', $title)) {
            $error_message = "Program name contains invalid characters.";
        } elseif (!preg_match('/^[a-zA-Z0-9\s.,!?-]+$/', $description)) {
            $error_message = "Description contains invalid characters.";
        } else {
            // Handle Image Upload
            $image_url = '';
            if (isset($_FILES['program_image']) && $_FILES['program_image']['error'] !== UPLOAD_ERR_NO_FILE) {
                $allowed_types = ['image/jpeg', 'image/png', 'image/gif'];
                $max_size = 5 * 1024 * 1024; // 5MB

                if ($_FILES['program_image']['error'] === UPLOAD_ERR_OK) {
                    $file_type = mime_content_type($_FILES['program_image']['tmp_name']);
                    $file_size = $_FILES['program_image']['size'];

                    if (!in_array($file_type, $allowed_types)) {
                        $error_message = "Only JPEG, PNG, and GIF images are allowed.";
                    } elseif ($file_size > $max_size) {
                        $error_message = "Image size must be less than 5MB.";
                    } else {
                        $upload_dir = 'uploads/';
                        if (!is_dir($upload_dir)) {
                            mkdir($upload_dir, 0755, true);
                        }

                        // Ensure upload directory is writable
                        if (!is_writable($upload_dir)) {
                            $error_message = "Upload directory is not writable.";
                        } else {
                            $file_extension = pathinfo($_FILES['program_image']['name'], PATHINFO_EXTENSION);
                            $file_name = uniqid('program_') . '.' . $file_extension;
                            $file_path = $upload_dir . $file_name;

                            if (move_uploaded_file($_FILES['program_image']['tmp_name'], $file_path)) {
                                $image_url = $file_path;
                            } else {
                                $error_message = "Failed to upload image.";
                            }
                        }
                    }
                } else {
                    $error_message = "Error uploading image.";
                }
            } else {
                $error_message = "An image is required for the program.";
            }

            // If no errors, save to database
            if (empty($error_message)) {
                try {
                    $stmt = $conn->prepare("INSERT INTO programs (title, description, image_url, created_at) VALUES (:title, :description, :image_url, NOW())");
                    $stmt->bindParam(':title', $title);
                    $stmt->bindParam(':description', $description);
                    $stmt->bindParam(':image_url', $image_url);
                    $stmt->execute();
                    $success_message = "Program posted successfully!";
                } catch (PDOException $e) {
                    error_log("Error posting program: " . $e->getMessage(), 0);
                    $error_message = "Failed to post program. Please try again.";
                }
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Post a New Program</title>
    <style>
        .form-group { margin-bottom: 1rem; }
        .form-group label { display: block; font-weight: bold; margin-bottom: 0.5rem; }
        .form-group input, .form-group textarea { width: 100%; padding: 0.5rem; border: 1px solid #ccc; border-radius: 4px; }
        .form-group textarea { height: 150px; }
        .btn-submit { background-color: #4CAF50; color: white; padding: 0.75rem 1.5rem; border: none; border-radius: 4px; cursor: pointer; }
        .btn-submit:hover { background-color: #45a049; }
        .success-message { color: green; margin-bottom: 1rem; }
        .error-message { color: red; margin-bottom: 1rem; }
    </style>
</head>
<body>
    <h2 class="text-xl font-semibold text-gray-800 mb-6">Post a New Program</h2>
    <?php if (!empty($success_message)): ?>
        <div class="success-message"><?php echo htmlspecialchars($success_message, ENT_QUOTES, 'UTF-8'); ?></div>
    <?php endif; ?>
    <?php if (!empty($error_message)): ?>
        <div class="error-message"><?php echo htmlspecialchars($error_message, ENT_QUOTES, 'UTF-8'); ?></div>
    <?php endif; ?>
    <form method="POST" enctype="multipart/form-data">
        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token, ENT_QUOTES, 'UTF-8'); ?>">
        <div class="form-group">
            <label for="title">Program Name</label>
            <input type="text" id="title" name="title" maxlength="100" required placeholder="Enter program name">
        </div>
        <div class="form-group">
            <label for="description">Program Description</label>
            <textarea id="description" name="description" maxlength="500" required placeholder="Enter program description"></textarea>
        </div>
        <div class="form-group">
            <label for="program_image">Program Image</label>
            <input type="file" id="program_image" name="program_image" accept="image/jpeg,image/png,image/gif" required>
        </div>
        <button type="submit" name="post_program" class="btn-submit">Post Program</button>
    </form>
    <?php $conn = null; ?>
</body>
</html>