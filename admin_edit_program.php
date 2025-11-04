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
} catch(PDOException $e) {
    error_log("Connection failed: " . $e->getMessage(), 0);
    die("We're experiencing technical difficulties. Please try again later.");
}

// Fetch Programs for Posted Programs Section
try {
    $stmt = $conn->prepare("SELECT * FROM programs ORDER BY created_at DESC");
    $stmt->execute();
    $posted_programs = $stmt->fetchAll();
} catch(PDOException $e) {
    error_log("Error fetching programs: " . $e->getMessage(), 0);
    $posted_programs = [];
}

// Handle Program Deletion
$success_message = '';
$error_message = '';

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['delete_program'])) {
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        $error_message = "CSRF token validation failed.";
    } else {
        $program_id = filter_input(INPUT_POST, 'program_id', FILTER_VALIDATE_INT);
        if ($program_id === false || $program_id <= 0) {
            $error_message = "Invalid program ID.";
        } else {
            try {
                // Fetch the program to get the image path
                $stmt = $conn->prepare("SELECT image_url FROM programs WHERE id = :id");
                $stmt->bindParam(':id', $program_id, PDO::PARAM_INT);
                $stmt->execute();
                $program = $stmt->fetch();

                if ($program) {
                    // Delete the image file
                    if (file_exists($program['image_url'])) {
                        unlink($program['image_url']);
                    }

                    // Delete the program from the database
                    $stmt = $conn->prepare("DELETE FROM programs WHERE id = :id");
                    $stmt->bindParam(':id', $program_id, PDO::PARAM_INT);
                    $stmt->execute();
                    $success_message = "Delete successful!";
                    
                    // Refresh the programs list
                    $stmt = $conn->prepare("SELECT * FROM programs ORDER BY created_at DESC");
                    $stmt->execute();
                    $posted_programs = $stmt->fetchAll();

                    // Regenerate CSRF token
                    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
                    $csrf_token = $_SESSION['csrf_token'];
                } else {
                    $error_message = "Program not found.";
                }
            } catch(PDOException $e) {
                error_log("Error deleting program: " . $e->getMessage(), 0);
                $error_message = "Failed to delete program. Please try again.";
            }
        }
    }
}

// Handle Program Editing
$edit_program = null;
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['edit_program'])) {
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        $error_message = "CSRF token validation failed.";
    } else {
        $program_id = filter_input(INPUT_POST, 'program_id', FILTER_VALIDATE_INT);
        if ($program_id === false || $program_id <= 0) {
            $error_message = "Invalid program ID.";
        } else {
            try {
                $stmt = $conn->prepare("SELECT * FROM programs WHERE id = :id");
                $stmt->bindParam(':id', $program_id, PDO::PARAM_INT);
                $stmt->execute();
                $edit_program = $stmt->fetch();
                if (!$edit_program) {
                    $error_message = "Program not found.";
                }
            } catch(PDOException $e) {
                error_log("Error fetching program for editing: " . $e->getMessage(), 0);
                $error_message = "Failed to fetch program for editing. Please try again.";
            }
        }
    }
}

// Handle Program Update
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['update_program'])) {
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        $error_message = "CSRF token validation failed.";
    } else {
        $program_id = filter_input(INPUT_POST, 'program_id', FILTER_VALIDATE_INT);
        $title = trim($_POST['title'] ?? '');
        $description = trim($_POST['description'] ?? '');

        if ($program_id === false || $program_id <= 0) {
            $error_message = "Invalid program ID.";
        } elseif (empty($title) || empty($description)) {
            $error_message = "Program name and description are required.";
        } elseif (strlen($title) > 100) {
            $error_message = "Program name must be less than 100 characters.";
        } elseif (strlen($description) > 500) {
            $error_message = "Description must be less than 500 characters.";
        } else {
            try {
                // Fetch the existing program to get the current image path
                $stmt = $conn->prepare("SELECT image_url FROM programs WHERE id = :id");
                $stmt->bindParam(':id', $program_id, PDO::PARAM_INT);
                $stmt->execute();
                $program = $stmt->fetch();

                if (!$program) {
                    $error_message = "Program not found.";
                } else {
                    $image_url = $program['image_url'];

                    // Handle Image Update
                    if (isset($_FILES['program_image']) && $_FILES['program_image']['error'] !== UPLOAD_ERR_NO_FILE) {
                        $max_size = 5 * 1024 * 1024; // 5MB
                        $allowed_types = ['image/jpeg', 'image/png', 'image/gif'];

                        if ($_FILES['program_image']['error'] === UPLOAD_ERR_OK) {
                            $file_type = mime_content_type($_FILES['program_image']['tmp_name']);
                            $file_size = $_FILES['program_image']['size'];

                            // Check if the file is an image and within allowed types
                            if (!in_array($file_type, $allowed_types)) {
                                $error_message = "Only JPEG, PNG, and GIF images are allowed.";
                            } elseif ($file_size > $max_size) {
                                $error_message = "Image size must be less than 5MB.";
                            } else {
                                $upload_dir = 'Uploads/';
                                if (!is_dir($upload_dir)) {
                                    mkdir($upload_dir, 0755, true);
                                }

                                $file_extension = pathinfo($_FILES['program_image']['name'], PATHINFO_EXTENSION);
                                $file_name = uniqid('program_') . '.' . $file_extension;
                                $file_path = $upload_dir . $file_name;

                                if (move_uploaded_file($_FILES['program_image']['tmp_name'], $file_path)) {
                                    // Delete the old image
                                    if (file_exists($image_url)) {
                                        unlink($image_url);
                                    }
                                    $image_url = $file_path;
                                } else {
                                    $error_message = "Failed to upload new image.";
                                }
                            }
                        } else {
                            $error_message = "Error uploading new image.";
                        }
                    }

                    // If no errors, update the database
                    if (empty($error_message)) {
                        $stmt = $conn->prepare("UPDATE programs SET title = :title, description = :description, image_url = :image_url WHERE id = :id");
                        $stmt->bindParam(':title', $title);
                        $stmt->bindParam(':description', $description);
                        $stmt->bindParam(':image_url', $image_url);
                        $stmt->bindParam(':id', $program_id, PDO::PARAM_INT);
                        $stmt->execute();
                        $success_message = "Update successful!";
                        
                        // Refresh the programs list
                        $stmt = $conn->prepare("SELECT * FROM programs ORDER BY created_at DESC");
                        $stmt->execute();
                        $posted_programs = $stmt->fetchAll();
                        $edit_program = null; // Reset edit form

                        // Regenerate CSRF token
                        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
                        $csrf_token = $_SESSION['csrf_token'];
                    }
                }
            } catch(PDOException $e) {
                error_log("Error updating program: " . $e->getMessage(), 0);
                $error_message = "Failed to update program. Please try again.";
            }
        }
    }
}
?>

<h2 class="text-xl font-semibold text-gray-800 mb-6">Posted Programs</h2>
<?php if (!empty($success_message)): ?>
    <div class="success-message"><?php echo htmlspecialchars($success_message); ?></div>
<?php endif; ?>
<?php if (!empty($error_message)): ?>
    <div class="error-message"><?php echo htmlspecialchars($error_message); ?></div>
<?php endif; ?>

<!-- Edit Program Form (Displayed Inline) -->
<?php if ($edit_program): ?>
    <div class="mb-6">
        <h3 class="text-lg font-semibold text-gray-800 mb-4">Edit Program</h3>
        <form method="POST" enctype="multipart/form-data">
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
            <input type="hidden" name="program_id" value="<?php echo htmlspecialchars($edit_program['id']); ?>">
            <div class="form-group">
                <label for="edit-title">Program Name</label>
                <input type="text" id="edit-title" name="title" maxlength="100" required value="<?php echo htmlspecialchars($edit_program['title']); ?>" placeholder="Enter program name">
            </div>
            <div class="form-group">
                <label for="edit-description">Program Description</label>
                <textarea id="edit-description" name="description" maxlength="500" required placeholder="Enter program description"><?php echo htmlspecialchars($edit_program['description']); ?></textarea>
            </div>
            <div class="form-group">
                <label for="edit-program_image">Program Image (Leave blank to keep current image)</label>
                <input type="file" id="edit-program_image" name="program_image" accept="image/jpeg,image/png,image/gif">
                <p class="text-sm text-gray-600 mt-1">Current Image: <img src="<?php echo htmlspecialchars($edit_program['image_url']); ?>" alt="Current Program Image" class="inline-block w-16 h-16 object-cover rounded-lg ml-2"></p>
            </div>
            <button type="submit" name="update_program" class="btn-submit">Update Program</button>
        </form>
    </div>
<?php endif; ?>

<!-- Programs Table -->
<?php if (count($posted_programs) > 0): ?>
    <table class="program-table">
        <thead>
            <tr>
                <th>Name</th>
                <th>Description</th>
                <th>Image</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($posted_programs as $program): ?>
                <tr>
                    <td><?php echo htmlspecialchars($program['title']); ?></td>
                    <td><?php echo htmlspecialchars($program['description']); ?></td>
                    <td><img src="<?php echo htmlspecialchars($program['image_url']); ?>" alt="<?php echo htmlspecialchars($program['title']); ?>"></td>
                    <td>
                        <form method="POST" style="display:inline;">
                            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
                            <input type="hidden" name="program_id" value="<?php echo htmlspecialchars($program['id']); ?>">
                            <button type="submit" name="edit_program" class="btn-edit">Edit</button>
                        </form>
                        <form method="POST" style="display:inline;" onsubmit="return confirm('Are you sure you want to delete this program?');">
                            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
                            <input type="hidden" name="program_id" value="<?php echo htmlspecialchars($program['id']); ?>">
                            <button type="submit" name="delete_program" class="btn-delete">Delete</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
<?php else: ?>
    <p class="text-gray-600">No programs have been posted yet.</p>
<?php endif; ?>
<?php $conn = null; ?>