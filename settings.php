<?php
session_start();

// CSRF Token Generation
if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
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
    error_log("Connection failed: " . $e->getMessage());
    die("Technical difficulties. Try again later.");
}

// Validate Admin Session
if (!isset($_SESSION['admin_id']) || !is_numeric($_SESSION['admin_id'])) {
    header("Location: admin_login.php");
    exit();
}

$admin_id = (int)$_SESSION['admin_id'];

// Fetch Admin Details
try {
    $stmt = $conn->prepare("SELECT username, email, profile_picture, password FROM admins WHERE id = :id");
    $stmt->bindParam(':id', $admin_id, PDO::PARAM_INT);
    $stmt->execute();
    $admin = $stmt->fetch();

    if (!$admin) {
        session_destroy();
        header("Location: admin_login.php");
        exit();
    }

    $admin_username = htmlspecialchars($admin['username'], ENT_QUOTES, 'UTF-8');
    $admin_email = htmlspecialchars($admin['email'], ENT_QUOTES, 'UTF-8');
    $admin_profile_picture = $admin['profile_picture'] && file_exists($admin['profile_picture']) 
        ? htmlspecialchars($admin['profile_picture'], ENT_QUOTES, 'UTF-8') 
        : null;
    // Store in session for header
    $_SESSION['admin_username'] = $admin_username;
    $_SESSION['admin_email'] = $admin_email;
    $_SESSION['admin_profile_picture'] = $admin_profile_picture;
} catch(PDOException $e) {
    error_log("Error fetching admin: " . $e->getMessage());
    die("Error retrieving admin data.");
}

// Fetch Notification Counts
try {
    $stmt = $conn->prepare("SELECT COUNT(*) FROM applications WHERE replied = 0");
    $stmt->execute();
    $unreplied_applications_count = (int)$stmt->fetchColumn();
} catch(PDOException $e) {
    error_log("Error fetching unreplied applications count: " . $e->getMessage());
    $unreplied_applications_count = 0;
}

try {
    $stmt = $conn->prepare("SELECT COUNT(*) FROM chat_messages WHERE answer IS NULL OR answer = ''");
    $stmt->execute();
    $unanswered_messages_count = (int)$stmt->fetchColumn();
} catch(PDOException $e) {
    error_log("Error fetching unanswered messages count: " . $e->getMessage());
    $unanswered_messages_count = 0;
}

try {
    $stmt = $conn->prepare("SELECT COUNT(*) FROM program_requests");
    $stmt->execute();
    $pending_requests_count = (int)$stmt->fetchColumn();
} catch(PDOException $e) {
    error_log("Error fetching pending requests count: " . $e->getMessage());
    $pending_requests_count = 0;
}

try {
    $stmt = $conn->prepare("SELECT COUNT(*) FROM reviews WHERE viewed = 0");
    $stmt->execute();
    $unviewed_reviews_count = (int)$stmt->fetchColumn();
} catch(PDOException $e) {
    error_log("Error fetching unviewed reviews count: " . $e->getMessage());
    $unviewed_reviews_count = 0;
}

try {
    $stmt = $conn->prepare("SELECT COUNT(*) FROM blocked_devices WHERE is_new = 1");
    $stmt->execute();
    $new_blocked_devices_count = (int)$stmt->fetchColumn();
} catch(PDOException $e) {
    error_log("Error fetching new blocked devices count: " . $e->getMessage());
    $new_blocked_devices_count = 0;
}

try {
    $stmt = $conn->prepare("SELECT COUNT(*) FROM placement_questionnaire WHERE is_viewed = 0");
    $stmt->execute();
    $unviewed_questionnaires_count = (int)$stmt->fetchColumn();
} catch(PDOException $e) {
    error_log("Error fetching unviewed questionnaires count: " . $e->getMessage());
    $unviewed_questionnaires_count = 0;
}

// Handle Profile Update
$success_profile = $error_profile = '';
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['update_profile'])) {
    $csrf_submitted = filter_input(INPUT_POST, 'csrf_token', FILTER_SANITIZE_STRING);
    if ($csrf_submitted !== $csrf_token) {
        $error_profile = "Invalid CSRF token. Please try again.";
    } else {
        $new_username = trim(filter_input(INPUT_POST, 'username', FILTER_SANITIZE_STRING));
        $new_email = trim(filter_input(INPUT_POST, 'email', FILTER_SANITIZE_EMAIL));
        $profile_picture = $admin_profile_picture;

        // Validate email format
        if (!filter_var($new_email, FILTER_VALIDATE_EMAIL)) {
            $error_profile = "Invalid email format.";
        } elseif (empty($new_username) || empty($new_email)) {
            $error_profile = "Please fill in all required fields.";
        } else {
            // Handle Profile Picture Upload
            if (isset($_FILES['profile_picture']) && $_FILES['profile_picture']['error'] !== UPLOAD_ERR_NO_FILE) {
                $file = $_FILES['profile_picture'];
                $allowed_types = ['image/jpeg', 'image/png', 'image/gif'];
                $max_size = 2 * 1024 * 1024;
                $upload_dir = 'Uploads/profile_pictures/';
                $file_name = uniqid() . '_' . preg_replace("/[^A-Za-z0-9._-]/", '', $file['name']);
                $file_path = $upload_dir . $file_name;

                if ($file['error'] !== UPLOAD_ERR_OK) {
                    $error_profile = "File upload error: Code " . $file['error'];
                } elseif (!in_array($file['type'], $allowed_types)) {
                    $error_profile = "Invalid file type. Only JPEG, PNG, and GIF are allowed.";
                } elseif ($file['size'] > $max_size) {
                    $error_profile = "File size exceeds 2MB limit.";
                } elseif (!is_uploaded_file($file['tmp_name']) || !getimagesize($file['tmp_name'])) {
                    $error_profile = "Invalid image file.";
                } else {
                    if (!is_dir($upload_dir)) {
                        mkdir($upload_dir, 0755, true);
                    }
                    if (move_uploaded_file($file['tmp_name'], $file_path)) {
                        $profile_picture = $file_path;
                        if ($admin_profile_picture && file_exists($admin_profile_picture)) {
                            unlink($admin_profile_picture);
                        }
                    } else {
                        $error_profile = "Failed to upload profile picture.";
                    }
                }
            }

            if (!$error_profile) {
                try {
                    $stmt = $conn->prepare("UPDATE admins SET username = :username, email = :email, profile_picture = :profile_picture WHERE id = :id");
                    $stmt->execute([
                        ':username' => $new_username,
                        ':email' => $new_email,
                        ':profile_picture' => $profile_picture,
                        ':id' => $admin_id
                    ]);
                    $success_profile = "Profile updated successfully.";
                    // Update session variables
                    $admin_username = htmlspecialchars($new_username, ENT_QUOTES, 'UTF-8');
                    $admin_email = htmlspecialchars($new_email, ENT_QUOTES, 'UTF-8');
                    $admin_profile_picture = $profile_picture;
                    $_SESSION['admin_username'] = $admin_username;
                    $_SESSION['admin_email'] = $admin_email;
                    $_SESSION['admin_profile_picture'] = $profile_picture;
                    // Regenerate CSRF token
                    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
                    $csrf_token = $_SESSION['csrf_token'];
                } catch(PDOException $e) {
                    $error_profile = "Error: Username or email may already exist.";
                    error_log("Profile update error: " . $e->getMessage());
                }
            }
        }
    }
}

// Handle Password Change
$success_password = $error_password = '';
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['change_password'])) {
    $csrf_submitted = filter_input(INPUT_POST, 'csrf_token', FILTER_SANITIZE_STRING);
    if ($csrf_submitted !== $csrf_token) {
        $error_password = "Invalid CSRF token. Please try again.";
    } else {
        $current_password = $_POST['current_password'] ?? '';
        $new_password = $_POST['new_password'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';

        if (empty($current_password) || empty($new_password) || empty($confirm_password)) {
            $error_password = "All password fields are required.";
        } else {
            $stmt = $conn->prepare("SELECT password FROM admins WHERE id = :id");
            $stmt->bindParam(':id', $admin_id, PDO::PARAM_INT);
            $stmt->execute();
            $admin_password = $stmt->fetchColumn();

            if (!password_verify($current_password, $admin_password)) {
                $error_password = "Current password is incorrect.";
            } elseif ($new_password !== $confirm_password) {
                $error_password = "New password and confirm password do not match.";
            } elseif (strlen($new_password) < 6) {
                $error_password = "New password must be at least 6 characters long.";
            } else {
                try {
                    $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
                    $stmt = $conn->prepare("UPDATE admins SET password = :password WHERE id = :id");
                    $stmt->execute([':password' => $hashed_password, ':id' => $admin_id]);
                    $success_password = "Password changed successfully.";
                    // Regenerate CSRF token
                    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
                    $csrf_token = $_SESSION['csrf_token'];
                } catch(PDOException $e) {
                    $error_password = "Failed to change password. Please try again.";
                    error_log("Password change error: " . $e->getMessage());
                }
            }
        }
    }
}

// Set Active Section
$active_section = 'settings';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Settings - VolunteerHub Admin">
    <title>Settings - VolunteerHub Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500;700&display=sans-serif" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body {
            font-family: 'Roboto', system-ui, -apple-system, sans-serif;
            background: #f5f7fa;
            margin: 0;
            min-height: 100vh;
            display: flex;
            color: #1e293b;
        }
        .sidebar {
            background: #ffffff;
            width: 260px;
            height: 100vh;
            position: fixed;
            top: 0;
            left: 0;
            padding: 1.5rem;
            color: #1f2937;
            box-shadow: 2px 0 5px rgba(0,0,0,0.1);
            transition: transform 0.3s ease;
            z-index: 1000;
        }
        .sidebar .logo {
            font-size: 1.75rem;
            font-weight: 700;
            margin-bottom: 2rem;
            text-align: center;
            color: #1d4ed8;
        }
        .sidebar a {
            display: flex;
            align-items: center;
            color: #1f2937;
            padding: 0.75rem;
            border-radius: 8px;
            margin-bottom: 0.5rem;
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }
        .sidebar a:hover, .sidebar a.active {
            background: #e6f0ff;
            color: #1d4ed8;
            transform: translateY(-2px);
        }
        .sidebar a i {
            margin-right: 0.75rem;
            transition: color 0.3s ease;
        }
        .sidebar a:hover i, .sidebar a.active i {
            color: #1d4ed8;
        }
        .sidebar a::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 0;
            width: 100%;
            height: 2px;
            background: #3b82f6;
            transform: translateY(100%);
            transition: transform 0.3s ease;
        }
        .sidebar a:hover::after, .sidebar a.active::after {
            transform: translateY(0);
        }
        .notification-badge {
            background: #ef4444;
            color: white;
            font-size: 0.75rem;
            font-weight: 600;
            padding: 0.25rem 0.5rem;
            border-radius: 9999px;
            margin-left: 0.5rem;
        }
        .main-content {
            margin-left: 260px;
            flex: 1;
            padding: 1rem;
        }
        .header {
            background: white;
            padding: 1.25rem 2rem;
            border-radius: 6px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.05);
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
        }
        .header .user-info {
            display: flex;
            align-items: center;
            gap: 1rem;
        }
        .header .user-info img {
            width: 48px;
            height: 48px;
            border-radius: 50%;
            object-fit: cover;
            border: 2px solid #e5e7eb;
        }
        .card {
            background: white;
            border-radius: 12px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.08);
            padding: 2rem;
            margin-bottom: 2rem;
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }
        .card:hover {
            transform: translateY(-3px);
            box-shadow: 0 6px 16px rgba(0,0,0,0.1);
        }
        .loading {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(255,255,255,0.9);
            display: flex;
            justify-content: center;
            align-items: center;
            z-index: 2000;
        }
        .loading-spinner {
            border: 4px solid #e5e7eb;
            border-top: 4px solid #2563eb;
            border-radius: 50%;
            width: 36px;
            height: 36px;
            animation: spin 0.8s linear infinite;
        }
        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
        .form-group {
            margin-bottom: 1.5rem;
        }
        .form-group label {
            display: block;
            font-weight: 600;
            color: #1e293b;
            margin-bottom: 0.5rem;
            font-size: 0.95rem;
        }
        .form-group input {
            width: 100%;
            padding: 0.75rem;
            border: 1px solid #d1d5db;
            border-radius: 8px;
            font-size: 0.95rem;
            color: #1e293b;
            transition: border-color 0.3s ease, box-shadow 0.3s ease;
        }
        .form-group input:focus {
            outline: none;
            border-color: #2563eb;
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.1);
        }
        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            background: linear-gradient(90deg, #2563eb, #3b82f6);
            color: white;
            padding: 0.6rem 1rem;
            border-radius: 8px;
            font-weight: 500;
            font-size: 0.9rem;
            text-decoration: none;
            text-align: center;
            transition: transform 0.2s ease, box-shadow 0.2s ease, background 0.2s ease;
            cursor: pointer;
            border: none;
            margin: 0.2rem;
            min-width: 120px;
            box-sizing: border-box;
        }
        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
            background: linear-gradient(90deg, #3b82f6, #2563eb);
        }
        .success-message {
            background: #d1fae5;
            color: #065f46;
            padding: 1rem;
            border-radius: 8px;
            margin-bottom: 1rem;
            font-size: 0.95rem;
            text-align: center;
        }
        .error-message {
            background: #fee2e2;
            color: #991b1b;
            padding: 1rem;
            border-radius: 8px;
            margin-bottom: 1rem;
            font-size: 0.95rem;
            text-align: center;
        }
        .profile-picture-preview {
            max-width: 100px;
            max-height: 100px;
            border-radius: 50%;
            margin-top: 0.5rem;
            object-fit: cover;
        }
        @media (max-width: 768px) {
            .sidebar {
                width: 220px;
                transform: translateX(-100%);
            }
            .sidebar.active {
                transform: translateX(0);
            }
            .main-content {
                margin-left: 0;
                padding: 1rem;
            }
            .header {
                padding: 1rem;
                flex-wrap: wrap;
                gap: 0.75rem;
            }
            .header .menu-toggle {
                display: block;
            }
            .header .user-info img {
                width: 36px;
                height: 36px;
            }
            .card {
                padding: 1.5rem;
            }
            .form-group label, .form-group input {
                font-size: 0.85rem;
            }
            .form-group input {
                padding: 0.6rem;
            }
            .btn {
                padding: 0.5rem 0.8rem;
                font-size: 0.85rem;
                min-width: 100px;
            }
            .success-message, .error-message {
                font-size: 0.85rem;
            }
            .notification-badge {
                font-size: 0.65rem;
                padding: 0.2rem 0.4rem;
            }
            .profile-picture-preview {
                max-width: 80px;
                max-height: 80px;
            }
        }
        @media (min-width: 769px) {
            .header .menu-toggle {
                display: none;
            }
        }
    </style>
</head>
<body>
    <nav class="sidebar" aria-label="Main Navigation">
        <div class="logo">VolunteerHub</div>
        <nav>
            <a href="admin_dashboard.php?active_section=dashboard" data-section="dashboard" class="<?php echo $active_section == 'dashboard' ? 'active' : ''; ?>">
                <i class="fas fa-tachometer-alt" aria-label="Dashboard"></i> Dashboard
            </a>
            <a href="admin_dashboard.php?active_section=post-programs" data-section="post-programs" class="<?php echo $active_section == 'post-programs' ? 'active' : ''; ?>">
                <i class="fas fa-plus-circle" aria-label="Post Programs"></i> Post Programs
            </a>
            <a href="admin_dashboard.php?active_section=posted-programs" data-section="posted-programs" class="<?php echo $active_section == 'posted-programs' ? 'active' : ''; ?>">
                <i class="fas fa-list" aria-label="Posted Programs"></i> Posted Programs
            </a>
            <a href="applications.php" class="<?php echo $active_section == 'applications' ? 'active' : ''; ?>">
                <i class="fas fa-users" aria-label="Applications"></i> Applications
                <?php if ($unreplied_applications_count > 0): ?>
                    <span class="notification-badge" aria-label="<?php echo $unreplied_applications_count; ?> unreplied applications"><?php echo $unreplied_applications_count; ?></span>
                <?php endif; ?>
            </a>
            <a href="admin_dashboard.php?active_section=chat-messages" data-section="chat-messages" class="<?php echo $active_section == 'chat-messages' ? 'active' : ''; ?>">
                <i class="fas fa-comments" aria-label="Chat Messages"></i> Chat Messages
                <?php if ($unanswered_messages_count > 0): ?>
                    <span class="notification-badge" aria-label="<?php echo $unanswered_messages_count; ?> unanswered messages"><?php echo $unanswered_messages_count; ?></span>
                <?php endif; ?>
            </a>
            <a href="admin_dashboard.php?active_section=program-requests" data-section="program-requests" class="<?php echo $active_section == 'program-requests' ? 'active' : ''; ?>">
                <i class="fas fa-file-alt" aria-label="View Requests"></i> View Requests
                <?php if ($pending_requests_count > 0): ?>
                    <span class="notification-badge" aria-label="<?php echo $pending_requests_count; ?> pending requests"><?php echo $pending_requests_count; ?></span>
                <?php endif; ?>
            </a>
            <a href="reviews.php" class="<?php echo $active_section == 'reviews' ? 'active' : ''; ?>">
                <i class="fas fa-star" aria-label="Reviews"></i> Reviews
                <?php if ($unviewed_reviews_count > 0): ?>
                    <span class="notification-badge" aria-label="<?php echo $unviewed_reviews_count; ?> unviewed reviews"><?php echo $unviewed_reviews_count; ?></span>
                <?php endif; ?>
            </a>
            <a href="submitted_questionnaire.php" class="<?php echo $active_section == 'submitted-applications' ? 'active' : ''; ?>">
                <i class="fas fa-clipboard-list" aria-label="Submitted Applications"></i> Submitted Applications
                <?php if ($unviewed_questionnaires_count > 0): ?>
                    <span class="notification-badge" aria-label="<?php echo $unviewed_questionnaires_count; ?> unviewed questionnaires"><?php echo $unviewed_questionnaires_count; ?></span>
                <?php endif; ?>
            </a>
            <a href="blocked_devices.php" class="<?php echo $active_section == 'blocked-devices' ? 'active' : ''; ?>">
                <i class="fas fa-ban" aria-label="Blocked Devices"></i> Blocked Devices
                <?php if ($new_blocked_devices_count > 0): ?>
                    <span class="notification-badge" aria-label="<?php echo $new_blocked_devices_count; ?> new blocked devices"><?php echo $new_blocked_devices_count; ?></span>
                <?php endif; ?>
            </a>
            <a href="settings.php" class="<?php echo $active_section == 'settings' ? 'active' : ''; ?>">
                <i class="fas fa-cog" aria-label="Settings"></i> Settings
            </a>
        </nav>
    </nav>

    <main class="main-content">
        <header class="header">
            <div class="flex items-center gap-3">
                <button class="menu-toggle text-gray-600 focus:outline-none" aria-label="Toggle Sidebar">
                    <i class="fas fa-bars text-xl" aria-label="Menu"></i>
                </button>
                <h1 class="text-2xl font-semibold text-gray-800">Settings</h1>
            </div>
            <div class="user-info">
                <img src="<?php echo $_SESSION['admin_profile_picture'] ?: 'https://via.placeholder.com/48'; ?>" alt="Admin Avatar">
                <span class="text-gray-800 font-medium"><?php echo $_SESSION['admin_username']; ?></span>
                <a href="admin_logout.php?csrf_token=<?php echo $csrf_token; ?>" class="btn" aria-label="Logout">Logout</a>
            </div>
        </header>

        <div class="loading" id="loading"><div class="loading-spinner"></div></div>

        <section class="card">
            <h2 class="text-2xl font-semibold text-gray-800 mb-4">Update Profile</h2>
            <?php if ($success_profile): ?>
                <div class="success-message"><?php echo htmlspecialchars($success_profile); ?></div>
            <?php endif; ?>
            <?php if ($error_profile): ?>
                <div class="error-message"><?php echo htmlspecialchars($error_profile); ?></div>
            <?php endif; ?>
            <form method="POST" action="" enctype="multipart/form-data">
                <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                <div class="form-group">
                    <label for="username">Username <span class="text-red-500">*</span></label>
                    <input type="text" id="username" name="username" value="<?php echo htmlspecialchars($admin_username); ?>" required placeholder="Enter your username" aria-required="true">
                </div>
                <div class="form-group">
                    <label for="email">Email Address <span class="text-red-500">*</span></label>
                    <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($admin_email); ?>" required placeholder="Enter your email" aria-required="true">
                </div>
                <div class="form-group">
                    <label for="profile_picture">Profile Picture</label>
                    <input type="file" id="profile_picture" name="profile_picture" accept="image/jpeg,image/png,image/gif" aria-describedby="profile-picture-help">
                    <?php if ($admin_profile_picture): ?>
                        <p class="text-gray-600 text-sm mt-2">Current picture: <img src="<?php echo htmlspecialchars($admin_profile_picture); ?>" alt="Current Profile Picture" class="profile-picture-preview"></p>
                    <?php endif; ?>
                    <p id="profile-picture-help" class="text-gray-600 text-sm mt-1">Accepted formats: JPEG, PNG, GIF. Max size: 2MB.</p>
                </div>
                <button type="submit" name="update_profile" class="btn">Update Profile</button>
            </form>
        </section>

        <section class="card">
            <h2 class="text-2xl font-semibold text-gray-800 mb-4">Change Password</h2>
            <?php if ($success_password): ?>
                <div class="success-message"><?php echo htmlspecialchars($success_password); ?></div>
            <?php endif; ?>
            <?php if ($error_password): ?>
                <div class="error-message"><?php echo htmlspecialchars($error_password); ?></div>
            <?php endif; ?>
            <form method="POST" action="">
                <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                <div class="form-group">
                    <label for="current_password">Current Password <span class="text-red-500">*</span></label>
                    <input type="password" id="current_password" name="current_password" required placeholder="Enter current password" aria-required="true">
                </div>
                <div class="form-group">
                    <label for="new_password">New Password <span class="text-red-500">*</span></label>
                    <input type="password" id="new_password" name="new_password" required placeholder="Enter new password" aria-required="true">
                </div>
                <div class="form-group">
                    <label for="confirm_password">Confirm New Password <span class="text-red-500">*</span></label>
                    <input type="password" id="confirm_password" name="confirm_password" required placeholder="Confirm new password" aria-required="true">
                </div>
                <button type="submit" name="change_password" class="btn">Change Password</button>
            </form>
        </section>
    </main>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            document.getElementById('loading').style.display = 'none';
        });

        // Sidebar toggle for mobile
        const menuToggle = document.querySelector('.menu-toggle');
        const sidebar = document.querySelector('.sidebar');
        menuToggle.addEventListener('click', () => sidebar.classList.toggle('active'));

        // Close sidebar when clicking outside on mobile
        document.addEventListener('click', (e) => {
            if (window.innerWidth <= 768 && sidebar.classList.contains('active') && !sidebar.contains(e.target) && !menuToggle.contains(e.target)) {
                sidebar.classList.remove('active');
            }
        });

        // Handle sidebar link clicks
        const sidebarLinks = document.querySelectorAll('.sidebar a[data-section]');
        sidebarLinks.forEach(link => {
            link.addEventListener('click', (e) => {
                if (!link.href.includes('admin_dashboard.php')) return;
                e.preventDefault();
                const section = link.getAttribute('data-section');
                window.location.href = `admin_dashboard.php?active_section=${section}`;
                if (window.innerWidth <= 768) sidebar.classList.remove('active');
            });
        });
    </script>
</body>
</html>
<?php $conn = null; ?>