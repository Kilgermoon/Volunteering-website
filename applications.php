```php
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
    die("We're experiencing technical difficulties. Please try again later.");
}

// Validate Admin Session
if (!isset($_SESSION['admin_id']) || !is_numeric($_SESSION['admin_id'])) {
    session_destroy();
    header("Location: admin_login.php");
    exit();
}

$admin_id = (int)$_SESSION['admin_id'];

// Fetch Admin Details
try {
    $stmt = $conn->prepare("SELECT username, profile_picture FROM admins WHERE id = :id");
    $stmt->bindParam(':id', $admin_id, PDO::PARAM_INT);
    $stmt->execute();
    $admin = $stmt->fetch();

    if (!$admin) {
        session_destroy();
        header("Location: admin_login.php");
        exit();
    }

    $admin_username = htmlspecialchars($admin['username'], ENT_QUOTES, 'UTF-8');
    $admin_profile_picture = $admin['profile_picture'] && file_exists($admin['profile_picture']) 
        ? htmlspecialchars($admin['profile_picture'], ENT_QUOTES, 'UTF-8') 
        : null;
} catch(PDOException $e) {
    error_log("Error fetching admin: " . $e->getMessage());
    die("Error fetching admin data.");
}

// Include PHPMailer
$phpmailer_available = false;
if (file_exists('vendor/autoload.php')) {
    require 'vendor/autoload.php';
    $phpmailer_available = true;
}

// Handle Email Sending
$email_success = $email_error = '';
$show_success_popup = false;
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['send_email']) && $phpmailer_available) {
    $csrf_submitted = filter_input(INPUT_POST, 'csrf_token', FILTER_SANITIZE_STRING);
    if ($csrf_submitted !== $csrf_token) {
        $email_error = "Invalid CSRF token.";
    } else {
        $recipient_email = filter_input(INPUT_POST, 'recipient_email', FILTER_SANITIZE_EMAIL);
        $subject = filter_input(INPUT_POST, 'subject', FILTER_SANITIZE_STRING);
        $message = filter_input(INPUT_POST, 'message', FILTER_SANITIZE_STRING);
        $application_id = filter_input(INPUT_POST, 'application_id', FILTER_SANITIZE_NUMBER_INT);

        if (empty($recipient_email) || empty($subject) || empty($message) || empty($application_id)) {
            $email_error = "All fields required.";
        } elseif (!filter_var($recipient_email, FILTER_VALIDATE_EMAIL)) {
            $email_error = "Invalid email.";
        } else {
            try {
                $mail = new PHPMailer\PHPMailer\PHPMailer(true);
                $mail->isSMTP();
                $mail->Host = 'smtp.gmail.com';
                $mail->SMTPAuth = true;
                $mail->Username = 'wemaempowerment001@gmail.com';
                $mail->Password = 'cpkkjcmrzeuughuh';
                $mail->SMTPSecure = PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_SMTPS;
                $mail->Port = 465;
                $mail->setFrom('wemaempowerment001@gmail.com', 'VolunteerHub Admin');
                $mail->addAddress($recipient_email);
                $mail->isHTML(true);
                $mail->Subject = $subject;
                $questionnaire_link = "http://localhost/volunteering/questionnaire.php";
                $mail->Body = "
                    <div style=\"font-family: Arial, sans-serif; color: #1e293b; max-width: 600px; margin: 0 auto; padding: 20px;\">
                        <p style=\"font-size: 16px; margin-bottom: 20px;\">Dear Applicant,</p>
                        <div style=\"background: rgba(59, 130, 246, 0.1); padding: 20px; border-radius: 8px; border: 1px solid rgba(59, 130, 246, 0.3); margin-bottom: 20px;\">
                            <p style=\"font-size: 16px; line-height: 1.6;\">" . nl2br(htmlspecialchars($message)) . "</p>
                        </div>
                        <p style=\"font-size: 16px; margin-bottom: 20px;\">Please complete the Student Placement Questionnaire by clicking the button below:</p>
                        <div style=\"text-align: center;\">
                            <a href=\"$questionnaire_link\" style=\"display: inline-block; background: #2563eb; color: white; padding: 12px 24px; border-radius: 8px; text-decoration: none; font-weight: 500; font-size: 16px; transition: background 0.3s ease;\" onmouseover=\"this.style.background='#1d4ed8';\" onmouseout=\"this.style.background='#2563eb';\">Complete Questionnaire</a>
                        </div>
                        <p style=\"font-size: 14px; color: #6b7280; margin-top: 20px;\">Best regards,<br>VolunteerHub Team</p>
                    </div>
                ";
                $mail->AltBody = strip_tags($message) . "\n\nPlease complete the Questionnaire: $questionnaire_link";
                $mail->send();

                $stmt = $conn->prepare("UPDATE applications SET replied = 1 WHERE id = :id");
                $stmt->bindParam(':id', $application_id, PDO::PARAM_INT);
                $stmt->execute();

                $email_success = "Email sent to $recipient_email.";
                $show_success_popup = true;
            } catch (Exception $e) {
                error_log("Email error: " . $e->getMessage());
                $email_error = "Failed to send email.";
            }
        }
    }
} elseif ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['send_email']) && !$phpmailer_available) {
    $email_error = "Email functionality unavailable.";
}

// Fetch Applications
try {
    $stmt = $conn->prepare("SELECT a.*, p.title AS program_title FROM applications a LEFT JOIN programs p ON a.program_id = p.id ORDER BY a.created_at DESC");
    $stmt->execute();
    $applications = $stmt->fetchAll();
    foreach ($applications as &$app) {
        foreach ($app as $key => $value) {
            if (is_string($value)) {
                $app[$key] = mb_convert_encoding($value, 'UTF-8', 'UTF-8');
            }
        }
    }
} catch(PDOException $e) {
    error_log("Error fetching applications: " . $e->getMessage());
    $applications = [];
}

// Fetch Notification Counts
$unreplied_applications_count = $unanswered_messages_count = $pending_requests_count = $unviewed_reviews_count = $new_blocked_devices_count = $unviewed_questionnaires_count = 0;
try {
    $stmt = $conn->prepare("SELECT COUNT(*) FROM applications WHERE replied = 0");
    $stmt->execute();
    $unreplied_applications_count = (int)$stmt->fetchColumn();

    $stmt = $conn->prepare("SELECT COUNT(*) FROM chat_messages WHERE answer IS NULL OR answer = ''");
    $stmt->execute();
    $unanswered_messages_count = (int)$stmt->fetchColumn();

    $stmt = $conn->prepare("SELECT COUNT(*) FROM program_requests");
    $stmt->execute();
    $pending_requests_count = (int)$stmt->fetchColumn();

    $stmt = $conn->prepare("SELECT COUNT(*) FROM reviews WHERE viewed = 0");
    $stmt->execute();
    $unviewed_reviews_count = (int)$stmt->fetchColumn();

    $stmt = $conn->prepare("SELECT COUNT(*) FROM blocked_devices WHERE is_new = 1");
    $stmt->execute();
    $new_blocked_devices_count = (int)$stmt->fetchColumn();

    $stmt = $conn->prepare("SELECT COUNT(*) FROM placement_questionnaire WHERE is_viewed = 0");
    $stmt->execute();
    $unviewed_questionnaires_count = (int)$stmt->fetchColumn();
} catch(PDOException $e) {
    error_log("Error fetching notification counts: " . $e->getMessage());
}

$active_section = 'applications';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Volunteer Applications - VolunteerHub Admin">
    <title>Volunteer Applications - VolunteerHub Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        body {
            font-family: 'Inter', sans-serif;
            background: #f5f7fa;
            margin: 0;
            min-height: 100vh;
            display: flex;
            color: #1e293b;
        }
        .sidebar {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(12px);
            width: 260px;
            height: 100vh;
            position: fixed;
            top: 0;
            left: 0;
            padding: 2rem 1.5rem;
            color: #1e293b;
            box-shadow: 4px 0 10px rgba(0, 0, 0, 0.15), inset 2px 2px 5px rgba(255, 255, 255, 0.5), inset -2px -2px 5px rgba(0, 0, 0, 0.05);
            border-right: 1px solid rgba(255, 255, 255, 0.3);
            z-index: 1000;
        }
        .sidebar .logo {
            font-size: 1.75rem;
            font-weight: 700;
            margin-bottom: 2rem;
            text-align: center;
            letter-spacing: 0.05em;
            color: #2563eb;
            background: linear-gradient(90deg, #2563eb, #7dd3fc);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }
        .sidebar a {
            display: flex;
            align-items: center;
            color: #1e293b;
            padding: 0.75rem 1rem;
            border-radius: 12px;
            margin-bottom: 0.5rem;
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }
        .sidebar a:hover, .sidebar a.active {
            background: linear-gradient(90deg, #2563eb, #7dd3fc);
            color: white;
            transform: translateX(5px);
            box-shadow: 0 4px 12px rgba(37, 99, 235, 0.2);
        }
        .sidebar a::after {
            content: '';
            position: absolute;
            top: 50%;
            left: 50%;
            width: 0;
            height: 0;
            background: rgba(255, 255, 255, 0.3);
            border-radius: 50%;
            transform: translate(-50%, -50%);
            transition: width 0.4s ease, height 0.4s ease;
        }
        .sidebar a:hover::after {
            width: 300px;
            height: 300px;
        }
        .sidebar a i {
            margin-right: 0.75rem;
            font-size: 1.1rem;
        }
        .notification-badge {
            background: linear-gradient(90deg, #dc2626, #ef4444);
            color: white;
            font-size: 0.75rem;
            font-weight: 600;
            padding: 0.25rem 0.5rem;
            border-radius: 9999px;
            margin-left: 0.5rem;
            transition: transform 0.2s ease;
        }
        .sidebar a:hover .notification-badge, .sidebar a.active .notification-badge {
            background: white;
            color: #dc2626;
            transform: scale(1.1);
        }
        .main-content {
            margin-left: 260px;
            flex: 1;
            padding: 2rem;
            width: calc(100% - 260px);
        }
        .header {
            background: white;
            padding: 1.25rem 2rem;
            border-radius: 12px;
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
            font-weight: 500;
            color: #1e293b;
            margin-bottom: 0.5rem;
            font-size: 0.95rem;
        }
        .form-group input, .form-group textarea {
            width: 100%;
            padding: 0.75rem;
            border: 1px solid #d1d5db;
            border-radius: 8px;
            font-size: 0.95rem;
            color: #1e293b;
            transition: border-color 0.2s ease, box-shadow 0.2s ease;
        }
        .form-group input:focus, .form-group textarea:focus {
            outline: none;
            border-color: #2563eb;
            box-shadow: 0 0 0 3px rgba(37,99,235,0.1);
        }
        .form-group textarea {
            resize: vertical;
            min-height: 120px;
        }
        .form-group input[readonly], .form-group textarea[readonly] {
            background: #f8fafc;
            cursor: not-allowed;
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
        .btn[disabled] {
            background: #d1d5db;
            cursor: not-allowed;
            box-shadow: none;
            transform: none;
        }
        .btn-danger {
            background: linear-gradient(90deg, #dc2626, #ef4444);
        }
        .btn-danger:hover {
            background: linear-gradient(90deg, #ef4444, #dc2626);
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
        }
        .btn-close {
            background: none;
            color: #6b7280;
            font-size: 1.5rem;
            padding: 0.75rem;
            border-radius: 8px;
        }
        .btn-close:hover {
            background: #e5e7eb;
            transform: none;
            box-shadow: none;
        }
        .success-message {
            background: #d1fae5;
            color: #065f46;
            padding: 1rem;
            border-radius: 8px;
            margin-bottom: 1rem;
            font-size: 0.95rem;
        }
        .error-message {
            background: #fee2e2;
            color: #991b1b;
            padding: 1rem;
            border-radius: 8px;
            margin-bottom: 1rem;
            font-size: 0.95rem;
        }
        .table-container {
            max-height: 600px;
            overflow-y: auto;
            overflow-x: auto;
            border-radius: 8px;
            width: 100%;
        }
        .program-table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0;
            background: white;
            border-radius: 8px;
        }
        .program-table th,
        .program-table td {
            padding: 1.25rem;
            text-align: left;
            border-bottom: 2px solid #e5e7eb;
            color: #1e293b;
            font-size: 0.95rem;
            line-height: 1.5;
            vertical-align: middle;
        }
        .program-table th {
            background: #f8fafc;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            border-right: 1px solid #e5e7eb;
            position: sticky;
            top: 0;
            z-index: 10;
        }
        .program-table th:last-child {
            border-right: none;
        }
        .program-table td {
            background: white;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .program-table tr {
            transition: background 0.2s ease;
        }
        .program-table tr:hover {
            background: #f1f5f9;
        }
        .program-table tr:last-child td {
            border-bottom: none;
        }
        .program-table th:nth-child(1), .program-table td:nth-child(1) { width: 15%; min-width: 150px; }
        .program-table th:nth-child(2), .program-table td:nth-child(2) { width: 20%; min-width: 200px; }
        .program-table th:nth-child(3), .program-table td:nth-child(3) { width: 20%; min-width: 180px; }
        .program-table th:nth-child(4), .program-table td:nth-child(4) { width: 20%; min-width: 180px; }
        .program-table th:nth-child(5), .program-table td:nth-child(5) { width: 15%; min-width: 160px; }
        .program-table th:nth-child(6), .program-table td:nth-child(6) { width: 20%; min-width: 180px; }
        .action-container {
            display: flex;
            flex-direction: column;
            gap: 0.4rem;
            align-items: flex-start;
        }
        .replied-status {
            color: #6b7280;
            font-weight: 500;
            font-size: 0.9rem;
            padding: 0.6rem 1rem;
            min-width: 120px;
            text-align: center;
            box-sizing: border-box;
        }
        .no-applications {
            text-align: center;
            color: #4b5563;
            font-size: 1rem;
            padding: 2rem;
            font-weight: 500;
        }
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.6);
            z-index: 1000;
            justify-content: center;
            align-items: center;
        }
        .modal-content {
            background: white;
            border-radius: 12px;
            padding: 2rem;
            max-width: 900px;
            width: 90%;
            max-height: 85vh;
            overflow-y: auto;
            box-shadow: 0 8px 24px rgba(0,0,0,0.2);
            animation: slideIn 0.3s ease-in-out;
        }
        .modal-content h3 {
            font-size: 1.5rem;
            font-weight: 600;
            color: #1e293b;
            margin-bottom: 1.5rem;
        }
        .modal-content p {
            font-size: 0.95rem;
            color: #4b5563;
            margin-bottom: 0.75rem;
            line-height: 1.6;
        }
        .document-list {
            margin-bottom: 1.5rem;
        }
        .document-item {
            display: flex;
            align-items: center;
            gap: 1rem;
            padding: 0.75rem 0;
            border-bottom: 1px solid #e5e7eb;
        }
        .document-item:last-child {
            border-bottom: none;
        }
        .document-item span {
            flex: 1;
            font-size: 0.95rem;
            color: #1e293b;
        }
        .document-item .btn, .document-item a {
            margin: 0;
            min-width: 100px;
        }
        .success-popup {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.6);
            z-index: 1100;
            justify-content: center;
            align-items: center;
        }
        .success-popup-content {
            background: white;
            border-radius: 12px;
            padding: 2rem;
            max-width: 400px;
            width: 90%;
            text-align: center;
            box-shadow: 0 8px 24px rgba(0,0,0,0.2);
            animation: slideIn 0.3s ease-in-out;
        }
        .success-popup-content i {
            color: #10b981;
            font-size: 2.5rem;
            margin-bottom: 1rem;
        }
        .success-popup-content p {
            font-size: 1.25rem;
            font-weight: 500;
            color: #1e293b;
            margin-bottom: 1.5rem;
        }
        #pdf-viewer embed {
            border: 1px solid #e5e7eb;
            border-radius: 8px;
            width: 100%;
            height: 500px;
            margin-top: 1rem;
        }
        #no-document {
            font-weight: 500;
            color: #991b1b;
            font-size: 0.95rem;
            margin-top: 1rem;
        }
        @keyframes slideIn {
            0% { opacity: 0; transform: translateY(20px); }
            100% { opacity: 1; transform: translateY(0); }
        }
        .header .menu-toggle {
            display: none;
        }
    </style>
</head>
<body>
    <nav class="sidebar" aria-label="Main Navigation">
        <div class="logo">VolunteerHub</div>
        <nav>
            <a href="admin_dashboard.php?active_section=dashboard" class="<?php echo $active_section == 'dashboard' ? 'active' : ''; ?>">
                <i class="fas fa-tachometer-alt"></i> Dashboard
            </a>
            <a href="admin_dashboard.php?active_section=post-programs" class="<?php echo $active_section == 'post-programs' ? 'active' : ''; ?>">
                <i class="fas fa-plus-circle"></i> Post Programs
            </a>
            <a href="admin_dashboard.php?active_section=posted-programs" class="<?php echo $active_section == 'posted-programs' ? 'active' : ''; ?>">
                <i class="fas fa-list"></i> Posted Programs
            </a>
            <a href="applications.php" class="<?php echo $active_section == 'applications' ? 'active' : ''; ?>">
                <i class="fas fa-users"></i> Applications
                <?php if ($unreplied_applications_count > 0): ?>
                    <span class="notification-badge"><?php echo $unreplied_applications_count; ?></span>
                <?php endif; ?>
            </a>
            <a href="admin_dashboard.php?active_section=chat-messages" class="<?php echo $active_section == 'chat-messages' ? 'active' : ''; ?>">
                <i class="fas fa-comments"></i> Chat Messages
                <?php if ($unanswered_messages_count > 0): ?>
                    <span class="notification-badge"><?php echo $unanswered_messages_count; ?></span>
                <?php endif; ?>
            </a>
            <a href="admin_dashboard.php?active_section=program-requests" class="<?php echo $active_section == 'program-requests' ? 'active' : ''; ?>">
                <i class="fas fa-file-alt"></i> View Requests
                <?php if ($pending_requests_count > 0): ?>
                    <span class="notification-badge"><?php echo $pending_requests_count; ?></span>
                <?php endif; ?>
            </a>
            <a href="reviews.php" class="<?php echo $active_section == 'reviews' ? 'active' : ''; ?>">
                <i class="fas fa-star"></i> Reviews
                <?php if ($unviewed_reviews_count > 0): ?>
                    <span class="notification-badge"><?php echo $unviewed_reviews_count; ?></span>
                <?php endif; ?>
            </a>
            <a href="submitted_questionnaire.php" class="<?php echo $active_section == 'submitted-applications' ? 'active' : ''; ?>">
                <i class="fas fa-clipboard-list"></i> Submitted Applications
                <?php if ($unviewed_questionnaires_count > 0): ?>
                    <span class="notification-badge"><?php echo $unviewed_questionnaires_count; ?></span>
                <?php endif; ?>
            </a>
            <a href="blocked_devices.php" class="<?php echo $active_section == 'blocked-devices' ? 'active' : ''; ?>">
                <i class="fas fa-ban"></i> Blocked Devices
                <?php if ($new_blocked_devices_count > 0): ?>
                    <span class="notification-badge"><?php echo $new_blocked_devices_count; ?></span>
                <?php endif; ?>
            </a>
            <a href="settings.php" class="<?php echo $active_section == 'settings' ? 'active' : ''; ?>">
                <i class="fas fa-cog"></i> Settings
            </a>
        </nav>
    </nav>

    <main class="main-content">
        <header class="header">
            <div class="flex items-center gap-3">
                <button class="menu-toggle text-gray-600 focus:outline-none" aria-label="Toggle Sidebar">
                    <i class="fas fa-bars text-xl"></i>
                </button>
                <h1 class="text-2xl font-semibold text-gray-800">Volunteer Applications</h1>
            </div>
            <div class="user-info">
                <img src="<?php echo $admin_profile_picture ?: 'https://via.placeholder.com/48'; ?>" alt="Admin Avatar">
                <span class="text-gray-800 font-medium"><?php echo $admin_username; ?></span>
                <a href="admin_logout.php?csrf_token=<?php echo $csrf_token; ?>" class="btn btn-danger">Logout</a>
            </div>
        </header>

        <div class="loading" id="loading"><div class="loading-spinner"></div></div>

        <section class="card">
            <h2 class="text-2xl font-semibold text-gray-800 mb-4">Volunteer Applications</h2>
            <p class="text-gray-600 mb-6">Review, reply to, and manage volunteer applications, including viewing and downloading submitted documents.</p>
            <?php if ($email_success): ?>
                <div class="success-message"><?php echo htmlspecialchars($email_success); ?></div>
            <?php endif; ?>
            <?php if ($email_error): ?>
                <div class="error-message"><?php echo htmlspecialchars($email_error); ?></div>
            <?php endif; ?>
            <?php if (empty($applications)): ?>
                <p class="no-applications">No applications submitted.</p>
            <?php else: ?>
                <div class="table-container">
                    <table class="program-table">
                        <thead>
                            <tr>
                                <th>Name</th>
                                <th>Email</th>
                                <th>Program</th>
                                <th>Submitted On</th>
                                <th>Documents</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($applications as $application): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($application['first_name'] . ' ' . $application['last_name']); ?></td>
                                    <td><?php echo htmlspecialchars($application['email']); ?></td>
                                    <td><?php echo htmlspecialchars($application['program_title'] ?: 'Unknown Program'); ?></td>
                                    <td><?php echo htmlspecialchars(date('F j, Y, g:i A', strtotime($application['created_at']))); ?></td>
                                    <td>
                                        <button class="btn btn-manage-docs" data-application-id="<?php echo $application['id']; ?>">Manage Documents</button>
                                    </td>
                                    <td>
                                        <div class="action-container">
                                            <button class="btn btn-view" data-application-id="<?php echo $application['id']; ?>">View Details</button>
                                            <?php if ($application['replied']): ?>
                                                <span class="replied-status">Replied</span>
                                            <?php else: ?>
                                                <button class="btn btn-reply" data-email="<?php echo htmlspecialchars($application['email']); ?>" data-name="<?php echo htmlspecialchars($application['first_name'] . ' ' . $application['last_name']); ?>" data-application-id="<?php echo $application['id']; ?>">Reply</button>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </section>

        <div id="documents-modal" class="modal">
            <div class="modal-content">
                <button class="btn-close" aria-label="Close modal">×</button>
                <h3>Manage Documents</h3>
                <div class="document-list" id="document-list"></div>
                <div id="pdf-viewer">
                    <h4 id="pdf-title"></h4>
                    <embed id="pdf-embed" type="application/pdf" style="border: none; display: none;" />
                    <p id="no-document" style="display: none;">No document selected.</p>
                </div>
            </div>
        </div>

        <div id="view-modal" class="modal">
            <div class="modal-content">
                <button class="btn-close" aria-label="Close modal">×</button>
                <h3 id="view-modal-title">Application Details</h3>
                <div id="application-details"></div>
            </div>
        </div>

        <div id="reply-modal" class="modal">
            <div class="modal-content">
                <button class="btn-close" aria-label="Close modal">×</button>
                <h3>Reply to Applicant</h3>
                <?php if (!$phpmailer_available): ?>
                    <div class="error-message">Email functionality unavailable. Install PHPMailer.</div>
                <?php endif; ?>
                <form method="POST" action="">
                    <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                    <input type="hidden" name="application_id" id="reply_application_id">
                    <div class="form-group">
                        <label for="recipient_email">To</label>
                        <input type="email" id="recipient_email" name="recipient_email" readonly>
                    </div>
                    <div class="form-group">
                        <label for="subject">Subject <span class="text-red-500">*</span></label>
                        <input type="text" id="subject" name="subject" required>
                    </div>
                    <div class="form-group">
                        <label for="message">Message <span class="text-red-500">*</span></label>
                        <textarea id="message" name="message" required></textarea>
                    </div>
                    <button type="submit" name="send_email" class="btn" <?php echo $phpmailer_available ? '' : 'disabled'; ?>>Send Email</button>
                </form>
            </div>
        </div>

        <div id="success-popup" class="success-popup">
            <div class="success-popup-content" role="alert" aria-label="Submission Successful">
                <i class="fas fa-check-circle"></i>
                <p>Submission Successful</p>
                <button class="btn btn-success-close">Close</button>
            </div>
        </div>
    </main>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            document.getElementById('loading').style.display = 'none';
            <?php if ($show_success_popup): ?>
                const successPopup = document.querySelector('#success-popup');
                successPopup.style.display = 'flex';
                setTimeout(() => successPopup.style.display = 'none', 3000);
                document.querySelector('.btn-success-close').focus();
            <?php endif; ?>
        });

        const menuToggle = document.querySelector('.menu-toggle');
        const sidebar = document.querySelector('.sidebar');
        menuToggle.addEventListener('click', () => sidebar.classList.toggle('active'));
        document.addEventListener('click', (e) => {
            if (window.innerWidth <= 768 && sidebar.classList.contains('active') && !sidebar.contains(e.target) && !menuToggle.contains(e.target)) {
                sidebar.classList.remove('active');
            }
        });

        const viewButtons = document.querySelectorAll('.btn-view');
        const manageDocButtons = document.querySelectorAll('.btn-manage-docs');
        const documentsModal = document.querySelector('#documents-modal');
        const documentList = document.querySelector('#document-list');
        const pdfViewer = document.querySelector('#pdf-viewer');
        const pdfEmbed = document.querySelector('#pdf-embed');
        const pdfTitle = document.querySelector('#pdf-title');
        const noDocument = document.querySelector('#no-document');
        const viewModal = document.querySelector('#view-modal');
        const applicationDetails = document.querySelector('#application-details');
        const viewModalTitle = document.querySelector('#view-modal-title');

        viewButtons.forEach(button => {
            button.addEventListener('click', () => {
                const applicationId = button.dataset.applicationId;
                const application = <?php echo json_encode($applications); ?>.find(app => app.id == applicationId);
                if (application) {
                    applicationDetails.innerHTML = `
                        <p><strong>Name:</strong> ${application.first_name} ${application.last_name}</p>
                        <p><strong>Email:</strong> ${application.email}</p>
                        <p><strong>Phone:</strong> ${application.phone || 'N/A'}</p>
                        <p><strong>Birth Date:</strong> ${application.birth_date || 'N/A'}</p>
                        <p><strong>Gender:</strong> ${application.gender === 'F' ? 'Female' : application.gender === 'M' ? 'Male' : 'N/A'}</p>
                        <p><strong>Nationality:</strong> ${application.nationality || 'N/A'}</p>
                        <p><strong>Address:</strong> ${application.address ? `${application.address}, ${application.city}, ${application.state} ${application.postal_code}` : 'N/A'}</p>
                        <p><strong>Program:</strong> ${application.program_title || 'Unknown Program'}</p>
                        <p><strong>Start Date:</strong> ${application.start_date || 'N/A'}</p>
                        <p><strong>End Date:</strong> ${application.end_date || 'N/A'}</p>
                        <p><strong>Days:</strong> ${application.days || 'N/A'}</p>
                        <p><strong>Questionnaire:</strong> ${application.questionnaire || 'N/A'}</p>
                        <p><strong>Submitted:</strong> ${new Date(application.created_at).toLocaleString()}</p>
                    `;
                    viewModalTitle.textContent = 'Application Details';
                    viewModal.style.display = 'flex';
                }
            });
        });

        manageDocButtons.forEach(button => {
            button.addEventListener('click', () => {
                const applicationId = button.dataset.applicationId;
                const application = <?php echo json_encode($applications); ?>.find(app => app.id == applicationId);
                if (application) {
                    documentList.innerHTML = `
                        <div class="document-item">
                            <span>CV: ${application.cv_resume_filename || 'Not Available'}</span>
                            <button class="btn btn-view-doc" data-application-id="${application.id}" data-doc-type="cv_resume" data-filename="${application.cv_resume_filename || ''}" ${application.cv_resume_filename ? '' : 'disabled'}>View</button>
                            <a href="download_file.php?id=${application.id}&type=cv_resume&csrf_token=<?php echo $csrf_token; ?>" class="btn btn-download" ${application.cv_resume_filename ? '' : 'disabled'}>Download</a>
                        </div>
                        <div class="document-item">
                            <span>Cover Letter: ${application.cover_letter_filename || 'Not Available'}</span>
                            <button class="btn btn-view-doc" data-application-id="${application.id}" data-doc-type="cover_letter" data-filename="${application.cover_letter_filename || ''}" ${application.cover_letter_filename ? '' : 'disabled'}>View</button>
                            <a href="download_file.php?id=${application.id}&type=cover_letter&csrf_token=<?php echo $csrf_token; ?>" class="btn btn-download" ${application.cover_letter_filename ? '' : 'disabled'}>Download</a>
                        </div>
                        <div class="document-item">
                            <span>Recommendation: ${application.recommendation_filename || 'Not Available'}</span>
                            <button class="btn btn-view-doc" data-application-id="${application.id}" data-doc-type="recommendation" data-filename="${application.recommendation_filename || ''}" ${application.recommendation_filename ? '' : 'disabled'}>View</button>
                            <a href="download_file.php?id=${application.id}&type=recommendation&csrf_token=<?php echo $csrf_token; ?>" class="btn btn-download" ${application.recommendation_filename ? '' : 'disabled'}>Download</a>
                        </div>
                    `;
                    pdfViewer.style.display = 'block';
                    pdfEmbed.style.display = 'none';
                    noDocument.style.display = 'block';
                    pdfTitle.textContent = '';
                    documentsModal.style.display = 'flex';

                    // Attach view button event listeners
                    const viewDocButtons = document.querySelectorAll('.btn-view-doc');
                    viewDocButtons.forEach(viewButton => {
                        viewButton.addEventListener('click', () => {
                            const filename = viewButton.dataset.filename;
                            const docType = viewButton.dataset.docType;
                            const appId = viewButton.dataset.applicationId;
                            if (filename) {
                                const docUrl = `download_file.php?id=${appId}&type=${docType}&csrf_token=<?php echo $csrf_token; ?>`;
                                pdfTitle.textContent = `Viewing ${filename}`;
                                pdfEmbed.src = docUrl;
                                pdfEmbed.style.display = 'block';
                                noDocument.style.display = 'none';
                            } else {
                                pdfTitle.textContent = `Viewing ${docType.replace('_', ' ').replace(/\b\w/g, c => c.toUpperCase())}`;
                                pdfEmbed.style.display = 'none';
                                noDocument.style.display = 'block';
                            }
                        });
                    });
                }
            });
        });

        const replyButtons = document.querySelectorAll('.btn-reply');
        const replyModal = document.querySelector('#reply-modal');
        const recipientEmailInput = document.querySelector('#reply-modal #recipient_email');
        const subjectInput = document.querySelector('#reply-modal #subject');
        const replyApplicationIdInput = document.querySelector('#reply_application_id');

        replyButtons.forEach(button => {
            button.addEventListener('click', () => {
                recipientEmailInput.value = button.dataset.email;
                subjectInput.value = `VolunteerHub Application Response - ${button.dataset.name}`;
                replyApplicationIdInput.value = button.dataset.applicationId;
                replyModal.style.display = 'flex';
            });
        });

        const closeButtons = document.querySelectorAll('.btn-close');
        closeButtons.forEach(button => {
            button.addEventListener('click', () => {
                documentsModal.style.display = viewModal.style.display = replyModal.style.display = 'none';
                document.querySelector('#success-popup').style.display = 'none';
            });
        });

        window.addEventListener('click', (e) => {
            if ([documentsModal, viewModal, replyModal].includes(e.target)) {
                e.target.style.display = 'none';
            }
            if (e.target === document.querySelector('#success-popup')) {
                e.target.style.display = 'none';
            }
        });

        document.querySelector('.btn-success-close')?.addEventListener('click', () => {
            document.querySelector('#success-popup').style.display = 'none';
        });
    </script>
</body>
</html>
<?php $conn = null; ?>
```