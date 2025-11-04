<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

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
    die("Technical difficulties. Please try again later.");
}

// Validate Admin Session
if (!isset($_SESSION['admin_id']) || !is_numeric($_SESSION['admin_id'])) {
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
    $admin_profile_picture = $admin['profile_picture'] && file_exists($admin['profile_picture']) ? $admin['profile_picture'] : null;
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

// Determine Active Section
$active_section = filter_input(INPUT_POST, 'active_section', FILTER_UNSAFE_RAW);
if ($active_section === null) {
    $active_section = filter_input(INPUT_GET, 'active_section', FILTER_UNSAFE_RAW);
}
$active_section = $active_section !== null ? trim(preg_replace('/[^a-zA-Z0-9-_]/', '', $active_section)) : 'dashboard';
if (empty($active_section)) {
    $active_section = 'dashboard';
}

// Handle Program Posting
$success_message = '';
$error_message = '';
$show_success_popup = false;

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['post_program'])) {
    $csrf_submitted = filter_input(INPUT_POST, 'csrf_token', FILTER_UNSAFE_RAW);
    $csrf_submitted = $csrf_submitted !== null ? trim(htmlspecialchars($csrf_submitted, ENT_QUOTES, 'UTF-8')) : '';
    if ($csrf_submitted !== $csrf_token) {
        $error_message = "Invalid CSRF token.";
    } else {
        $title = isset($_POST['title']) ? trim(htmlspecialchars($_POST['title'], ENT_QUOTES, 'UTF-8')) : '';
        $description = isset($_POST['description']) ? trim(htmlspecialchars($_POST['description'], ENT_QUOTES, 'UTF-8')) : '';

        if (empty($title) || empty($description)) {
            $error_message = "All fields required.";
        } elseif (!isset($_FILES['program_image']) || $_FILES['program_image']['error'] === UPLOAD_ERR_NO_FILE) {
            $error_message = "Program image is required.";
        } else {
            $image_url = '';
            if ($_FILES['program_image']['error'] === UPLOAD_ERR_OK) {
                $allowed_types = ['image/jpeg', 'image/png', 'image/gif'];
                $max_size = 5 * 1024 * 1024; // 5MB

                $file_type = mime_content_type($_FILES['program_image']['tmp_name']);
                $file_size = $_FILES['program_image']['size'];

                if (!in_array($file_type, $allowed_types)) {
                    $error_message = "Only JPEG, PNG, and GIF images are allowed.";
                } elseif ($file_size > $max_size) {
                    $error_message = "Image size must be less than 5MB.";
                } else {
                    $upload_dir = 'Uploads/';
                    if (!is_dir($upload_dir)) {
                        mkdir($upload_dir, 0755, true);
                    }

                    if (!is_writable($upload_dir)) {
                        $error_message = "Upload directory is not writable.";
                    } else {
                        $file_extension = pathinfo($_FILES['program_image']['name'], PATHINFO_EXTENSION);
                        $file_name = uniqid('program_') . '.' . $file_extension;
                        $file_path = $upload_dir . $file_name;

                        if (!move_uploaded_file($_FILES['program_image']['tmp_name'], $file_path)) {
                            $error_message = "Failed to upload image.";
                        } else {
                            $image_url = $file_path;
                        }
                    }
                }
            } else {
                $error_message = "Error uploading image.";
            }

            if (empty($error_message)) {
                try {
                    $stmt = $conn->prepare("INSERT INTO programs (title, description, image_url, created_at) VALUES (:title, :description, :image_url, NOW())");
                    $stmt->bindParam(':title', $title);
                    $stmt->bindParam(':description', $description);
                    $stmt->bindParam(':image_url', $image_url);
                    $stmt->execute();
                    $success_message = "Program successfully posted!";
                    $show_success_popup = true;
                } catch(PDOException $e) {
                    $error_message = "Failed to post program.";
                    error_log("Error posting program: " . $e->getMessage());
                }
            }
        }
    }
}

// Handle Chat Message Answer
$answer_success = $answer_error = '';
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['submit_answer'])) {
    $csrf_submitted = filter_input(INPUT_POST, 'csrf_token', FILTER_UNSAFE_RAW);
    $csrf_submitted = $csrf_submitted !== null ? trim(htmlspecialchars($csrf_submitted, ENT_QUOTES, 'UTF-8')) : '';
    if ($csrf_submitted !== $csrf_token) {
        $answer_error = "Invalid CSRF token.";
    } else {
        $message_id = filter_input(INPUT_POST, 'message_id', FILTER_VALIDATE_INT);
        $answer = filter_input(INPUT_POST, 'answer', FILTER_UNSAFE_RAW);
        $answer = $answer !== null ? trim(htmlspecialchars($answer, ENT_QUOTES, 'UTF-8')) : '';
        if (empty($answer)) {
            $answer_error = "Answer cannot be empty.";
        } elseif ($message_id === false || $message_id <= 0) {
            $answer_error = "Invalid message ID.";
        } else {
            try {
                $stmt = $conn->prepare("UPDATE chat_messages SET answer = :answer, answered_by = :admin_id, answered_at = NOW() WHERE id = :id");
                $stmt->bindParam(':answer', $answer);
                $stmt->bindParam(':admin_id', $admin_id, PDO::PARAM_INT);
                $stmt->bindParam(':id', $message_id, PDO::PARAM_INT);
                $stmt->execute();
                $answer_success = "Answer submitted.";
                $show_success_popup = true;
            } catch (PDOException $e) {
                error_log("Error submitting answer: " . $e->getMessage());
                $answer_error = "Failed to submit answer.";
            }
        }
    }
}

// Handle Program Request Actions
$request_success = $request_error = '';
if ($_SERVER["REQUEST_METHOD"] == "POST" && (isset($_POST['accept_request']) || isset($_POST['reject_request']))) {
    $csrf_submitted = filter_input(INPUT_POST, 'csrf_token', FILTER_UNSAFE_RAW);
    $csrf_submitted = $csrf_submitted !== null ? trim(htmlspecialchars($csrf_submitted, ENT_QUOTES, 'UTF-8')) : '';
    if ($csrf_submitted !== $csrf_token) {
        $request_error = "Invalid CSRF token.";
    } elseif (!$phpmailer_available) {
        $request_error = "Email functionality unavailable.";
    } else {
        $request_id = filter_input(INPUT_POST, 'request_id', FILTER_VALIDATE_INT);
        $message = filter_input(INPUT_POST, 'message', FILTER_UNSAFE_RAW);
        $message = $message !== null ? trim(htmlspecialchars($message, ENT_QUOTES, 'UTF-8')) : '';
        $recipient_email = filter_input(INPUT_POST, 'recipient_email', FILTER_VALIDATE_EMAIL);
        $recipient_name = filter_input(INPUT_POST, 'recipient_name', FILTER_UNSAFE_RAW);
        $recipient_name = $recipient_name !== null ? trim(htmlspecialchars($recipient_name, ENT_QUOTES, 'UTF-8')) : '';
        $request_description = filter_input(INPUT_POST, 'request_description', FILTER_UNSAFE_RAW);
        $request_description = $request_description !== null ? trim(htmlspecialchars($request_description, ENT_QUOTES, 'UTF-8')) : '';

        if ($request_id === false || $request_id <= 0 || empty($message) || $recipient_email === false || empty($recipient_name) || empty($request_description)) {
            $request_error = "All fields required; valid email and ID needed.";
        } else {
            try {
                $stmt = $conn->prepare("SELECT name, email, request_description FROM program_requests WHERE id = :id");
                $stmt->bindParam(':id', $request_id, PDO::PARAM_INT);
                $stmt->execute();
                $request = $stmt->fetch();
                if (!$request) {
                    $request_error = "Request not found.";
                } else {
                    $status = isset($_POST['accept_request']) ? 'accepted' : 'rejected';
                    $subject = "VolunteerHub Program Request - " . ucfirst($status);
                    $email_body = "Dear {$request['name']},\n\nYour program request has been {$status}.\n\nAdmin Message:\n{$message}\n\n";
                    if ($status === 'accepted') {
                        $email_body .= "Apply at: https://yourdomain.com/programs.php?program_id=";
                    }
                    $email_body .= "\nBest regards,\nVolunteerHub Team";

                    if ($status === 'accepted') {
                        $title = $description = $request['request_description'];
                        $image_url = 'https://via.placeholder.com/320x200';
                        $stmt = $conn->prepare("INSERT INTO programs (title, description, image_url, created_at) VALUES (:title, :description, :image_url, NOW())");
                        $stmt->bindParam(':title', $title);
                        $stmt->bindParam(':description', $description);
                        $stmt->bindParam(':image_url', $image_url);
                        $stmt->execute();
                        $new_program_id = $conn->lastInsertId();
                        $email_body = str_replace("https://yourdomain.com/programs.php?program_id=", "https://yourdomain.com/programs.php?program_id={$new_program_id}", $email_body);
                    }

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
                    $mail->Body = nl2br(htmlspecialchars($email_body));
                    $mail->AltBody = strip_tags($email_body);
                    $mail->send();

                    $stmt = $conn->prepare("DELETE FROM program_requests WHERE id = :id");
                    $stmt->bindParam(':id', $request_id, PDO::PARAM_INT);
                    $stmt->execute();

                    $request_success = "Request {$status} and email sent.";
                    $show_success_popup = true;
                }
            } catch (Exception $e) {
                error_log("Error: " . $e->getMessage());
                $request_error = "Failed to process request.";
            }
        }
    }
}

// Handle Program Edit
$edit_program_success = $edit_program_error = '';
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['edit_program'])) {
    $csrf_submitted = filter_input(INPUT_POST, 'csrf_token', FILTER_UNSAFE_RAW);
    $csrf_submitted = $csrf_submitted !== null ? trim(htmlspecialchars($csrf_submitted, ENT_QUOTES, 'UTF-8')) : '';
    if ($csrf_submitted !== $csrf_token) {
        $edit_program_error = "Invalid CSRF token.";
    } else {
        $program_id = filter_input(INPUT_POST, 'program_id', FILTER_VALIDATE_INT);
        $title = filter_input(INPUT_POST, 'title', FILTER_UNSAFE_RAW);
        $title = $title !== null ? trim(htmlspecialchars($title, ENT_QUOTES, 'UTF-8')) : '';
        $description = filter_input(INPUT_POST, 'description', FILTER_UNSAFE_RAW);
        $description = $description !== null ? trim(htmlspecialchars($description, ENT_QUOTES, 'UTF-8')) : '';
        $image_url = filter_input(INPUT_POST, 'image_url', FILTER_VALIDATE_URL);

        if ($program_id === false || $program_id <= 0 || empty($title) || empty($description) || $image_url === false) {
            $edit_program_error = "All fields required; valid URL and ID needed.";
        } else {
            try {
                $stmt = $conn->prepare("UPDATE programs SET title = :title, description = :description, image_url = :image_url WHERE id = :id");
                $stmt->bindParam(':title', $title);
                $stmt->bindParam(':description', $description);
                $stmt->bindParam(':image_url', $image_url);
                $stmt->bindParam(':id', $program_id, PDO::PARAM_INT);
                $stmt->execute();
                $edit_program_success = "Program updated.";
                $show_success_popup = true;
            } catch (PDOException $e) {
                error_log("Error updating program: " . $e->getMessage());
                $edit_program_error = "Failed to update program.";
            }
        }
    }
}

// Fetch Review Stats
try {
    $stmt = $conn->prepare("SELECT rating FROM reviews");
    $stmt->execute();
    $all_reviews = $stmt->fetchAll();
    $total_reviews = count($all_reviews);
    $good_reviews = $bad_reviews = 0;

    foreach ($all_reviews as $review) {
        $rating = (int)$review['rating'];
        if ($rating >= 4) $good_reviews++;
        elseif ($rating <= 2) $bad_reviews++;
    }

    $good_reviews_percentage = $total_reviews > 0 ? ($good_reviews / $total_reviews) * 100 : 0;
    $bad_reviews_percentage = $total_reviews > 0 ? ($bad_reviews / $total_reviews) * 100 : 0;
} catch(PDOException $e) {
    error_log("Error fetching reviews: " . $e->getMessage());
    $total_reviews = $good_reviews = $bad_reviews = $good_reviews_percentage = $bad_reviews_percentage = 0;
}

// Fetch Notification Counts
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
} catch(PDOException $e) {
    error_log("Error fetching counts: " . $e->getMessage());
    $unreplied_applications_count = $unanswered_messages_count = $pending_requests_count = $unviewed_reviews_count = 0;
}

// Fetch Blocked Devices and Admins Count
try {
    $stmt = $conn->prepare("SELECT COUNT(*) FROM blocked_devices");
    $stmt->execute();
    $blocked_devices_count = (int)$stmt->fetchColumn();

    $stmt = $conn->prepare("SELECT COUNT(*) FROM admins");
    $stmt->execute();
    $active_admins_count = (int)$stmt->fetchColumn();
} catch(PDOException $e) {
    error_log("Error fetching counts: " . $e->getMessage());
    $blocked_devices_count = $active_admins_count = 0;
}

// Fetch Unanswered Chat Messages
try {
    $stmt = $conn->prepare("SELECT * FROM chat_messages WHERE answer IS NULL OR answer = '' ORDER BY created_at DESC");
    $stmt->execute();
    $unanswered_messages = $stmt->fetchAll();
} catch(PDOException $e) {
    error_log("Error fetching messages: " . $e->getMessage());
    $unanswered_messages = [];
}

// Fetch Program Requests
try {
    $stmt = $conn->prepare("SELECT * FROM program_requests ORDER BY created_at DESC");
    $stmt->execute();
    $program_requests = $stmt->fetchAll();
} catch(PDOException $e) {
    error_log("Error fetching requests: " . $e->getMessage());
    $program_requests = [];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - VolunteerHub</title>
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { font-family: 'Inter', sans-serif; background: #f1f5f9; margin: 0; min-height: 100vh; display: flex; }
        .sidebar {
            background: #ffffff;
            width: 250px;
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
            margin-left: 250px;
            flex: 1;
            padding: 1.5rem;
            transition: margin-left 0.3s ease;
        }
        .header {
            background: white;
            padding: 1rem 1.5rem;
            border-radius: 12px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
        }
        .header .user-info {
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }
        .header .user-info img {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            object-fit: cover;
        }
        .card {
            background: white;
            border-radius: 12px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.05);
            padding: 2rem;
            margin-bottom: 2rem;
            position: relative;
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }
        .card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 30px rgba(0,0,0,0.1);
        }
        .progress-bar {
            height: 10px;
            background: #e5e7eb;
            border-radius: 5px;
            overflow: hidden;
            margin-top: 0.5rem;
        }
        .progress-bar-fill {
            height: 100%;
            transition: width 0.5s ease-in-out;
        }
        .progress-bar-fill.good {
            background: linear-gradient(90deg, #10b981, #34d399);
        }
        .progress-bar-fill.bad {
            background: linear-gradient(90deg, #ef4444, #f87171);
        }
        .tooltip {
            position: relative;
            display: inline-block;
            cursor: pointer;
        }
        .tooltip .tooltiptext {
            visibility: hidden;
            width: 120px;
            background: #555;
            color: #fff;
            text-align: center;
            border-radius: 6px;
            padding: 5px;
            position: absolute;
            z-index: 1;
            bottom: 125%;
            left: 50%;
            margin-left: -60px;
            opacity: 0;
            transition: opacity 0.3s;
        }
        .tooltip:hover .tooltiptext {
            visibility: visible;
            opacity: 1;
        }
        .loading {
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(255,255,255,0.8);
            display: flex;
            justify-content: center;
            align-items: center;
            z-index: 10;
        }
        .loading-spinner {
            border: 4px solid #f3f3f3;
            border-top: 4px solid #3b82f6;
            border-radius: 50%;
            width: 30px;
            height: 30px;
            animation: spin 1s linear infinite;
        }
        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
        .section {
            display: none;
        }
        .section.active {
            display: block;
        }
        .form-group {
            margin-bottom: 1.5rem;
            position: relative;
        }
        .form-group label {
            display: block;
            font-weight: 600;
            color: #1f2937;
            margin-bottom: 0.5rem;
            font-size: 1rem;
        }
        .form-group input, .form-group textarea {
            width: 100%;
            padding: 0.75rem;
            border: 1px solid #d1d5db;
            border-radius: 8px;
            font-size: 1rem;
            color: #1f2937;
            transition: border-color 0.3s ease, box-shadow 0.3s ease;
        }
        .form-group input:focus, .form-group textarea:focus {
            outline: none;
            border-color: #3b82f6;
            box-shadow: 0 0 0 3px rgba(59,130,246,0.1);
        }
        .form-group textarea {
            resize: vertical;
            min-height: 120px;
        }
        .form-group input[readonly], .form-group textarea[readonly] {
            background: #f8fafc;
        }
        .form-group input:invalid, .form-group textarea:invalid {
            border-color: #ef4444;
        }
        .form-group .error-text {
            color: #ef4444;
            font-size: 0.875rem;
            margin-top: 0.25rem;
            display: none;
        }
        .form-group input:invalid + .error-text, .form-group textarea:invalid + .error-text {
            display: block;
        }
        .btn-submit, .btn-send, .btn-accept, .btn-reject {
            background: linear-gradient(90deg, #1d4ed8, #3b82f6);
            color: white;
            padding: 0.75rem 2rem;
            border-radius: 8px;
            font-weight: 600;
            font-size: 1rem;
            transition: transform 0.3s ease, box-shadow 0.3s ease, background 0.3s ease;
        }
        .btn-submit:hover, .btn-send:hover, .btn-accept:hover, .btn-reject:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
            background: linear-gradient(90deg, #3b82f6, #1d4ed8);
        }
        .btn-accept {
            background: linear-gradient(90deg, #10b981, #34d399);
        }
        .btn-accept:hover {
            background: linear-gradient(90deg, #34d399, #10b981);
        }
        .btn-reject {
            background: linear-gradient(90deg, #ef4444, #f87171);
        }
        .btn-reject:hover {
            background: linear-gradient(90deg, #f87171, #ef4444);
        }
        .success-message {
            background: #d1fae5;
            color: #065f46;
            padding: 1rem;
            border-radius: 8px;
            margin-bottom: 1rem;
        }
        .error-message {
            background: #fee2e2;
            color: #991b1b;
            padding: 1rem;
            border-radius: 8px;
            margin-bottom: 1rem;
        }
        .program-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 1rem;
        }
        .program-table th, .program-table td {
            padding: 1rem;
            text-align: left;
            border-bottom: 1px solid #e5e7eb;
        }
        .program-table th {
            background: #f8fafc;
            font-weight: 600;
            color: #1f2937;
        }
        .program-table td {
            color: #4b5563;
        }
        .program-table img {
            width: 50px;
            height: 50px;
            object-fit: cover;
            border-radius: 8px;
        }
        .btn-view, .btn-reply, .btn-delete, .btn-accept, .btn-reject {
            padding: 0.5rem 1rem;
            border-radius: 8px;
            font-weight: 600;
            font-size: 0.875rem;
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }
        .btn-view {
            background: linear-gradient(90deg, #10b981, #34d399);
            color: white;
            margin-right: 0.5rem;
        }
        .btn-view:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
        }
        .btn-reply {
            background: linear-gradient(90deg, #1d4ed8, #3b82f6);
            color: white;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            margin-right: 0.5rem;
        }
        .btn-reply:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
            background: linear-gradient(90deg, #3b82f6, #1d4ed8);
        }
        .btn-delete {
            background: linear-gradient(90deg, #ef4444, #f87171);
            color: white;
        }
        .btn-delete:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
        }
        .no-messages, .no-requests {
            text-align: center;
            color: #4b5563;
            font-size: 1rem;
            padding: 2rem;
        }
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.5);
            z-index: 1000;
            justify-content: center;
            align-items: center;
        }
        .modal-content {
            background: white;
            border-radius: 16px;
            padding: 2rem;
            max-width: 800px;
            width: 90%;
            max-height: 80vh;
            overflow-y: auto;
            position: relative;
            animation: fadeIn 0.3s ease-in-out;
        }
        .modal-content h3 {
            font-size: 1.5rem;
            font-weight: 600;
            color: #1f2937;
            margin-bottom: 1rem;
        }
        .modal-content p {
            font-size: 1rem;
            color: #4b5563;
            margin-bottom: 0.5rem;
        }
        .modal-content .form-group {
            margin-bottom: 1.5rem;
        }
        .modal-content .form-group label {
            display: block;
            font-weight: 600;
            color: #1f2937;
            margin-bottom: 0.5rem;
        }
        .modal-content .form-group input, .modal-content .form-group textarea {
            width: 100%;
            padding: 0.75rem;
            border: 1px solid #e5e7eb;
            border-radius: 8px;
            font-size: 1rem;
            color: #4b5563;
        }
        .modal-content .form-group textarea {
            resize: vertical;
            min-height: 150px;
        }
        .modal-content .form-group textarea[readonly], .modal-content .form-group input[readonly] {
            background: #f8fafc;
        }
        .btn-close {
            position: absolute;
            top: 1rem;
            right: 1rem;
            background: none;
            border: none;
            font-size: 1.5rem;
            color: #4b5563;
            cursor: pointer;
        }
        .btn-send {
            width: 100%;
        }
        .success-popup {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.5);
            z-index: 1100;
            justify-content: center;
            align-items: center;
        }
        .success-popup-content {
            background: white;
            border-radius: 8px;
            padding: 1.5rem;
            max-width: 400px;
            width: 90%;
            text-align: center;
            box-shadow: 0 4px 20px rgba(0,0,0,0.15);
            animation: fadeIn 0.3s ease-in-out;
        }
        .success-popup-content i {
            color: #10b981;
            font-size: 3rem;
            margin-bottom: 1rem;
        }
        .success-popup-content p {
            font-size: 1.25rem;
            font-weight: 600;
            color: #1f2937;
            margin-bottom: 1rem;
        }
        .btn-success-close {
            background: linear-gradient(90deg, #1d4ed8, #3b82f6);
            color: white;
            padding: 0.5rem 1.5rem;
            border-radius: 8px;
            font-weight: 600;
            font-size: 0.875rem;
            cursor: pointer;
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }
        .btn-success-close:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
        }
        .image-preview {
            max-width: 100%;
            max-height: 200px;
            object-fit: cover;
            border-radius: 8px;
            margin-top: 0.5rem;
            display: none;
        }
        .character-count {
            font-size: 0.875rem;
            color: #4b5563;
            margin-top: 0.25rem;
        }
        .character-count.warning {
            color: #f59e0b;
        }
        .character-count.error {
            color: #ef4444;
        }
        @media (max-width: 768px) {
            .sidebar {
                width: 200px;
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
                padding: 0.75rem 1rem;
                flex-wrap: wrap;
                gap: 0.5rem;
            }
            .header .menu-toggle {
                display: block;
            }
            .header .user-info img {
                width: 32px;
                height: 32px;
            }
            .header .user-info span {
                font-size: 0.875rem;
            }
            .header .user-info .btn-danger {
                padding: 0.25rem 0.75rem;
                font-size: 0.75rem;
            }
            .card {
                padding: 1.5rem;
                margin-bottom: 1.5rem;
            }
            .tooltip .tooltiptext {
                width: 100px;
                margin-left: -50px;
            }
            .form-group label, .form-group input, .form-group textarea {
                font-size: 0.875rem;
            }
            .form-group input, .form-group textarea {
                padding: 0.5rem;
            }
            .btn-submit, .btn-send, .btn-accept, .btn-reject {
                padding: 0.75rem;
                font-size: 0.875rem;
            }
            .program-table th, .program-table td {
                padding: 0.5rem;
                font-size: 0.875rem;
            }
            .program-table img {
                width: 40px;
                height: 40px;
            }
            .btn-view, .btn-reply, .btn-delete, .btn-accept, .btn-reject {
                padding: 0.5rem;
                font-size: 0.75rem;
            }
            .notification-badge {
                font-size: 0.65rem;
                padding: 0.2rem 0.4rem;
            }
            .modal-content {
                padding: 1.5rem;
                width: 95%;
            }
            .success-popup-content {
                padding: 1rem;
                max-width: 300px;
            }
            .success-popup-content i {
                font-size: 2rem;
            }
            .success-popup-content p {
                font-size: 1rem;
            }
            .btn-success-close {
                padding: 0.5rem 1rem;
                font-size: 0.75rem;
            }
            .image-preview {
                max-height: 150px;
            }
        }
        @media (min-width: 769px) {
            .header .menu-toggle {
                display: none;
            }
        }
        .btn-danger {
            background: linear-gradient(90deg, #ef4444, #f87171);
            color: white;
            padding: 0.25rem 0.75rem;
            border-radius: 9999px;
            font-size: 0.875rem;
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }
        .btn-danger:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
        }
        @keyframes fadeIn {
            0% { opacity: 0; transform: translateY(10px); }
            100% { opacity: 1; transform: translateY(0); }
        }
    </style>
</head>
<body>
    <nav class="sidebar" aria-label="Main Navigation">
        <div class="logo">VolunteerHub</div>
        <nav>
            <a href="#" data-section="dashboard" class="<?php echo $active_section == 'dashboard' ? 'active' : ''; ?>" aria-current="page"><i class="fas fa-tachometer-alt"></i> Dashboard</a>
            <a href="#" data-section="post-programs" class="<?php echo $active_section == 'post-programs' ? 'active' : ''; ?>"><i class="fas fa-plus-circle"></i> Post Programs</a>
            <a href="#" data-section="posted-programs" class="<?php echo $active_section == 'posted-programs' ? 'active' : ''; ?>"><i class="fas fa-list"></i> Posted Programs</a>
            <a href="applications.php">
                <i class="fas fa-users"></i> Applications
                <?php if ($unreplied_applications_count > 0): ?>
                    <span class="notification-badge"><?php echo $unreplied_applications_count; ?></span>
                <?php endif; ?>
            </a>
            <a href="#" data-section="chat-messages" class="<?php echo $active_section == 'chat-messages' ? 'active' : ''; ?>">
                <i class="fas fa-comments"></i> Chat Messages
                <?php if ($unanswered_messages_count > 0): ?>
                    <span class="notification-badge"><?php echo $unanswered_messages_count; ?></span>
                <?php endif; ?>
            </a>
            <a href="#" data-section="program-requests" class="<?php echo $active_section == 'program-requests' ? 'active' : ''; ?>">
                <i class="fas fa-file-alt"></i> View Requests
                <?php if ($pending_requests_count > 0): ?>
                    <span class="notification-badge"><?php echo $pending_requests_count; ?></span>
                <?php endif; ?>
            </a>
            <a href="reviews.php">
                <i class="fas fa-star"></i> Reviews
                <?php if ($unviewed_reviews_count > 0): ?>
                    <span class="notification-badge"><?php echo $unviewed_reviews_count; ?></span>
                <?php endif; ?>
            </a>
            <a href="submitted_questionnaire.php">
                <i class="fas fa-clipboard-list"></i> Submitted Applications
            </a>
            <a href="blocked_devices.php"><i class="fas fa-ban"></i> Blocked Devices</a>
            <a href="settings.php"><i class="fas fa-cog"></i> Settings</a>
        </nav>
    </nav>

    <main class="main-content">
        <header class="header">
            <div class="flex items-center gap-3">
                <button class="menu-toggle text-gray-600 focus:outline-none" aria-label="Toggle Sidebar">
                    <i class="fas fa-bars text-xl"></i>
                </button>
                <h1 class="text-xl font-semibold text-gray-800">Admin Dashboard</h1>
            </div>
            <div class="user-info">
                <img src="<?php echo $admin_profile_picture ? htmlspecialchars($admin_profile_picture) : 'https://via.placeholder.com/40'; ?>" alt="Admin Avatar">
                <span class="text-gray-800 font-medium"><?php echo $admin_username; ?></span>
                <a href="admin_logout.php?csrf_token=<?php echo $csrf_token; ?>" class="btn-danger" aria-label="Logout">Logout</a>
            </div>
        </header>

        <section id="dashboard-section" class="section card <?php echo $active_section == 'dashboard' ? 'active' : ''; ?>">
            <h2 class="text-xl font-semibold text-gray-800 mb-4">Dashboard Overview</h2>
            <div class="loading" id="loading"><div class="loading-spinner"></div></div>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
                <div class="p-4 bg-blue-50 rounded-lg"><h3 class="text-lg font-medium text-gray-800">Total Reviews</h3><p class="text-2xl font-bold text-blue-600"><?php echo $total_reviews; ?></p></div>
                <div class="p-4 bg-yellow-50 rounded-lg"><h3 class="text-lg font-medium text-gray-800">Blocked Devices</h3><p class="text-2xl font-bold text-yellow-600"><?php echo $blocked_devices_count; ?></p></div>
                <div class="p-4 bg-green-50 rounded-lg"><h3 class="text-lg font-medium text-gray-800">Active Admins</h3><p class="text-2xl font-bold text-green-600"><?php echo $active_admins_count; ?></p></div>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <h3 class="text-lg font-medium text-gray-800 mb-2">Reviews: Good vs Bad</h3>
                    <div class="mb-4">
                        <div class="flex justify-between mb-1"><span class="text-sm font-medium text-gray-600">Good Reviews (4-5 Stars)</span><span class="text-sm font-medium text-gray-600 tooltip"><?php echo $good_reviews; ?> (<?php echo round($good_reviews_percentage, 1); ?>%)<span class="tooltiptext">Reviews with 4 or 5 stars</span></span></div>
                        <div class="progress-bar"><div class="progress-bar-fill good" style="width: <?php echo $good_reviews_percentage; ?>%;"></div></div>
                    </div>
                    <div>
                        <div class="flex justify-between mb-1"><span class="text-sm font-medium text-gray-600">Bad Reviews (1-2 Stars)</span><span class="text-sm font-medium text-gray-600 tooltip"><?php echo $bad_reviews; ?> (<?php echo round($bad_reviews_percentage, 1); ?>%)<span class="tooltiptext">Reviews with 1 or 2 stars</span></span></div>
                        <div class="progress-bar"><div class="progress-bar-fill bad" style="width: <?php echo $bad_reviews_percentage; ?>%;"></div></div>
                    </div>
                </div>
                <div>
                    <h3 class="text-lg font-medium text-gray-800 mb-2">Ratings Distribution</h3>
                    <div class="mb-4">
                        <div class="flex justify-between mb-1"><span class="text-sm font-medium text-gray-600">Good Ratings (4-5 Stars)</span><span class="text-sm font-medium text-gray-600 tooltip"><?php echo round($good_reviews_percentage, 1); ?>%<span class="tooltiptext">Percentage of 4-5 star ratings</span></span></div>
                        <div class="progress-bar"><div class="progress-bar-fill good" style="width: <?php echo $good_reviews_percentage; ?>%;"></div></div>
                    </div>
                    <div>
                        <div class="flex justify-between mb-1"><span class="text-sm font-medium text-gray-600">Bad Ratings (1-2 Stars)</span><span class="text-sm font-medium text-gray-600 tooltip"><?php echo round($bad_reviews_percentage, 1); ?>%<span class="tooltiptext">Percentage of 1-2 star ratings</span></span></div>
                        <div class="progress-bar"><div class="progress-bar-fill bad" style="width: <?php echo $bad_reviews_percentage; ?>%;"></div></div>
                    </div>
                </div>
            </div>
        </section>

        <section id="post-programs-section" class="section card <?php echo $active_section == 'post-programs' ? 'active' : ''; ?>">
            <h2 class="text-xl font-semibold text-gray-800 mb-4">Post a New Program</h2>
            <p class="text-gray-600 mb-6">Create a new volunteer program by filling out the details below.</p>
            <?php if ($success_message): ?>
                <div class="success-message"><?php echo htmlspecialchars($success_message, ENT_QUOTES, 'UTF-8'); ?></div>
            <?php endif; ?>
            <?php if ($error_message): ?>
                <div class="error-message"><?php echo htmlspecialchars($error_message, ENT_QUOTES, 'UTF-8'); ?></div>
            <?php endif; ?>
            <form id="post-program-form" method="POST" enctype="multipart/form-data" class="relative">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token, ENT_QUOTES, 'UTF-8'); ?>">
                <input type="hidden" name="active_section" value="post-programs">
                <div class="form-group">
                    <label for="title">Program Name <span class="text-red-500">*</span></label>
                    <input type="text" id="title" name="title" required placeholder="Enter program name">
                </div>
                <div class="form-group">
                    <label for="description">Program Description <span class="text-red-500">*</span></label>
                    <textarea id="description" name="description" required placeholder="Enter program description"></textarea>
                </div>
                <div class="form-group">
                    <label for="program_image">Program Image <span class="text-red-500">*</span></label>
                    <input type="file" id="program_image" name="program_image" accept="image/jpeg,image/png,image/gif" required>
                </div>
                <button type="submit" name="post_program" class="btn-submit">Post Program</button>
            </form>
        </section>

        <section id="posted-programs-section" class="section card <?php echo $active_section == 'posted-programs' ? 'active' : ''; ?>">
            <?php include 'admin_edit_program.php'; ?>
        </section>

        <section id="chat-messages-section" class="section card <?php echo $active_section == 'chat-messages' ? 'active' : ''; ?>">
            <h2 class="text-xl font-semibold text-gray-800 mb-4">Chat Messages</h2>
            <p class="text-gray-600 mb-6">Respond to user questions from the chat interface.</p>
            <?php if ($answer_success): ?><div class="success-message"><?php echo htmlspecialchars($answer_success); ?></div><?php endif; ?>
            <?php if ($answer_error): ?><div class="error-message"><?php echo htmlspecialchars($answer_error); ?></div><?php endif; ?>
            <?php if (empty($unanswered_messages)): ?>
                <p class="no-messages">No unanswered questions.</p>
            <?php else: ?>
                <div class="overflow-x-auto">
                    <table class="program-table">
                        <thead><tr><th>Question</th><th>User</th><th>Posted On</th><th>Action</th></tr></thead>
                        <tbody>
                            <?php foreach ($unanswered_messages as $message): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars(substr($message['question'], 0, 50) . (strlen($message['question']) > 50 ? '...' : '')); ?></td>
                                    <td><?php echo htmlspecialchars($message['user_ip'] . ' (' . $message['user_device'] . ')'); ?></td>
                                    <td><?php echo htmlspecialchars(date('F j, Y, g:i A', strtotime($message['created_at']))); ?></td>
                                    <td><button class="btn-reply" data-message-id="<?php echo $message['id']; ?>" data-question="<?php echo htmlspecialchars($message['question']); ?>">Reply</button></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </section>

        <section id="program-requests-section" class="section card <?php echo $active_section == 'program-requests' ? 'active' : ''; ?>">
            <h2 class="text-xl font-semibold text-gray-800 mb-4">Program Requests</h2>
            <p class="text-gray-600 mb-6">Review and respond to program requests.</p>
            <?php if ($request_success): ?><div class="success-message"><?php echo htmlspecialchars($request_success); ?></div><?php endif; ?>
            <?php if ($request_error): ?><div class="error-message"><?php echo htmlspecialchars($request_error); ?></div><?php endif; ?>
            <?php if (empty($program_requests)): ?>
                <p class="no-requests">No program requests.</p>
            <?php else: ?>
                <div class="overflow-x-auto">
                    <table class="program-table">
                        <thead><tr><th>Name</th><th>Email</th><th>Request Description</th><th>Submitted On</th><th>Action</th></tr></thead>
                        <tbody>
                            <?php foreach ($program_requests as $request): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($request['name']); ?></td>
                                    <td><?php echo htmlspecialchars($request['email']); ?></td>
                                    <td><?php echo htmlspecialchars(substr($request['request_description'], 0, 50) . (strlen($request['request_description']) > 50 ? '...' : '')); ?></td>
                                    <td><?php echo htmlspecialchars(date('F j, Y, g:i A', strtotime($request['created_at']))); ?></td>
                                    <td>
                                        <button class="btn-accept" data-request-id="<?php echo $request['id']; ?>" data-email="<?php echo htmlspecialchars($request['email']); ?>" data-name="<?php echo htmlspecialchars($request['name']); ?>" data-description="<?php echo htmlspecialchars($request['request_description']); ?>">Accept</button>
                                        <button class="btn-reject" data-request-id="<?php echo $request['id']; ?>" data-email="<?php echo htmlspecialchars($request['email']); ?>" data-name="<?php echo htmlspecialchars($request['name']); ?>" data-description="<?php echo htmlspecialchars($request['request_description']); ?>">Reject</button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </section>

        <div id="reply-chat-modal" class="modal">
            <div class="modal-content">
                <button class="btn-close" aria-label="Close modal">×</button>
                <h3>Reply to User Question</h3>
                <form method="POST" action="">
                    <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                    <input type="hidden" name="message_id" id="message_id">
                    <input type="hidden" name="active_section" value="chat-messages">
                    <div class="form-group"><label for="question_display">Question</label><textarea id="question_display" readonly></textarea></div>
                    <div class="form-group"><label for="answer">Your Answer <span class="text-red-500">*</span></label><textarea id="answer" name="answer" required></textarea></div>
                    <button type="submit" name="submit_answer" class="btn-send">Submit Answer</button>
                </form>
            </div>
        </div>

        <div id="accept-request-modal" class="modal">
            <div class="modal-content">
                <button class="btn-close" aria-label="Close modal">×</button>
                <h3>Accept Program Request</h3>
                <?php if (!$phpmailer_available): ?>
                    <div class="error-message">Email functionality unavailable. Install PHPMailer.</div>
                <?php endif; ?>
                <form method="POST" action="">
                    <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                    <input type="hidden" name="request_id" id="accept_request_id">
                    <input type="hidden" name="recipient_email" id="accept_recipient_email">
                    <input type="hidden" name="recipient_name" id="accept_recipient_name">
                    <input type="hidden" name="request_description" id="accept_request_description_hidden">
                    <input type="hidden" name="active_section" value="program-requests">
                    <div class="form-group"><label for="accept_request_description">Requested Program</label><textarea id="accept_request_description" readonly></textarea></div>
                    <div class="form-group"><label for="accept_recipient_email_display">Recipient Email</label><input type="email" id="accept_recipient_email_display" readonly></div>
                    <div class="form-group"><label for="accept_message">Message to Requester <span class="text-red-500">*</span></label><textarea id="accept_message" name="message" required></textarea></div>
                    <button type="submit" name="accept_request" class="btn-send" <?php echo $phpmailer_available ? '' : 'disabled'; ?>>Send</button>
                </form>
            </div>
        </div>

        <div id="reject-request-modal" class="modal">
            <div class="modal-content">
                <button class="btn-close" aria-label="Close modal">×</button>
                <h3>Reject Program Request</h3>
                <?php if (!$phpmailer_available): ?>
                    <div class="error-message">Email functionality unavailable. Install PHPMailer.</div>
                <?php endif; ?>
                <form method="POST" action="">
                    <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                    <input type="hidden" name="request_id" id="reject_request_id">
                    <input type="hidden" name="recipient_email" id="reject_recipient_email">
                    <input type="hidden" name="recipient_name" id="reject_recipient_name">
                    <input type="hidden" name="request_description" id="reject_request_description_hidden">
                    <input type="hidden" name="active_section" value="program-requests">
                    <div class="form-group"><label for="reject_request_description">Request Description</label><textarea id="reject_request_description" readonly></textarea></div>
                    <div class="form-group"><label for="reject_message">Message to Requester <span class="text-red-500">*</span></label><textarea id="reject_message" name="message" required></textarea></div>
                    <button type="submit" name="reject_request" class="btn-reject" <?php echo $phpmailer_available ? '' : 'disabled'; ?>>Reject Program</button>
                </form>
            </div>
        </div>

        <div id="edit-program-modal" class="modal">
            <div class="modal-content">
                <button class="btn-close" aria-label="Close modal">×</button>
                <h3>Edit Program Details</h3>
                <?php if ($edit_program_success): ?><div class="success-message"><?php echo htmlspecialchars($edit_program_success); ?></div><?php endif; ?>
                <?php if ($edit_program_error): ?><div class="error-message"><?php echo htmlspecialchars($edit_program_error); ?></div><?php endif; ?>
                <form method="POST" action="">
                    <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                    <input type="hidden" name="program_id" id="edit_program_id">
                    <input type="hidden" name="active_section" value="posted-programs">
                    <div class="form-group"><label for="edit_title">Program Title <span class="text-red-500">*</span></label><input type="text" id="edit_title" name="title" required></div>
                    <div class="form-group"><label for="edit_description">Description <span class="text-red-500">*</span></label><textarea id="edit_description" name="description" required></textarea></div>
                    <div class="form-group"><label for="edit_image_url">Image URL <span class="text-red-500">*</span></label><input type="url" id="edit_image_url" name="image_url" required></div>
                    <button type="submit" name="edit_program" class="btn-send">Save Program</button>
                </form>
            </div>
        </div>

        <div id="success-popup" class="success-popup">
            <div class="success-popup-content" role="alert" aria-label="Action Successful">
                <i class="fas fa-check-circle"></i>
                <p id="success-message-text"><?php echo htmlspecialchars($success_message ?: ($answer_success ?: ($request_success ?: ($edit_program_success ?: 'Action Successful')))); ?></p>
                <button class="btn-success-close">Close</button>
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

        const sidebarLinks = document.querySelectorAll('.sidebar a[data-section]');
        const sections = document.querySelectorAll('.section');
        sidebarLinks.forEach(link => {
            link.addEventListener('click', (e) => {
                e.preventDefault();
                const section = link.getAttribute('data-section');
                sidebarLinks.forEach(l => l.classList.remove('active'));
                sections.forEach(s => s.classList.remove('active'));
                link.classList.add('active');
                document.getElementById(`${section}-section`).classList.add('active');
                history.pushState(null, '', `?active_section=${section}`);
                if (window.innerWidth <= 768) sidebar.classList.remove('active');
            });
        });

        window.addEventListener('load', setActiveSection);
        window.addEventListener('popstate', setActiveSection);
        function setActiveSection() {
            const urlParams = new URLSearchParams(window.location.search);
            const activeSection = urlParams.get('active_section') || 'dashboard';
            sidebarLinks.forEach(l => l.classList.remove('active'));
            sections.forEach(s => s.classList.remove('active'));
            const activeLink = document.querySelector(`[data-section="${activeSection}"]`);
            if (activeLink) activeLink.classList.add('active');
            const activeSectionElement = document.getElementById(`${activeSection}-section`);
            if (activeSectionElement) activeSectionElement.classList.add('active');
        }

        const replyButtons = document.querySelectorAll('.btn-reply');
        const replyChatModal = document.querySelector('#reply-chat-modal');
        const messageIdInput = document.querySelector('#message_id');
        const questionDisplay = document.querySelector('#question_display');
        const answerInput = document.querySelector('#answer');
        replyButtons.forEach(button => {
            button.addEventListener('click', () => {
                messageIdInput.value = button.dataset.messageId;
                questionDisplay.value = button.dataset.question;
                answerInput.value = '';
                replyChatModal.style.display = 'flex';
            });
        });

        const acceptButtons = document.querySelectorAll('.btn-accept');
        const acceptRequestModal = document.querySelector('#accept-request-modal');
        const acceptRequestId = document.querySelector('#accept_request_id');
        const acceptRecipientEmail = document.querySelector('#accept_recipient_email');
        const acceptRecipientEmailDisplay = document.querySelector('#accept_recipient_email_display');
        const acceptRecipientName = document.querySelector('#accept_recipient_name');
        const acceptRequestDescription = document.querySelector('#accept_request_description');
        const acceptRequestDescriptionHidden = document.querySelector('#accept_request_description_hidden');
        const acceptMessage = document.querySelector('#accept_message');
        acceptButtons.forEach(button => {
            button.addEventListener('click', () => {
                acceptRequestId.value = button.dataset.requestId;
                acceptRecipientEmail.value = acceptRecipientEmailDisplay.value = button.dataset.email;
                acceptRecipientName.value = button.dataset.name;
                acceptRequestDescription.value = acceptRequestDescriptionHidden.value = button.dataset.description;
                acceptMessage.value = '';
                acceptRequestModal.style.display = 'flex';
            });
        });

        const rejectButtons = document.querySelectorAll('.btn-reject');
        const rejectRequestModal = document.querySelector('#reject-request-modal');
        const rejectRequestId = document.querySelector('#reject_request_id');
        const rejectRecipientEmail = document.querySelector('#reject_recipient_email');
        const rejectRecipientName = document.querySelector('#reject_recipient_name');
        const rejectRequestDescription = document.querySelector('#reject_request_description');
        const rejectRequestDescriptionHidden = document.querySelector('#reject_request_description_hidden');
        const rejectMessage = document.querySelector('#reject_message');
        rejectButtons.forEach(button => {
            button.addEventListener('click', () => {
                rejectRequestId.value = button.dataset.requestId;
                rejectRecipientEmail.value = button.dataset.email;
                rejectRecipientName.value = button.dataset.name;
                rejectRequestDescription.value = rejectRequestDescriptionHidden.value = button.dataset.description;
                rejectMessage.value = '';
                rejectRequestModal.style.display = 'flex';
            });
        });

        const editProgramModal = document.querySelector('#edit-program-modal');
        const editProgramId = document.querySelector('#edit_program_id');
        const editTitle = document.querySelector('#edit_title');
        const editDescription = document.querySelector('#edit_description');
        const editImageUrl = document.querySelector('#edit_image_url');
        <?php if (!empty($request_success) && strpos($request_success, 'accepted') !== false): ?>
            editProgramModal.style.display = 'flex';
            editProgramId.value = '<?php echo isset($new_program_id) ? $new_program_id : ''; ?>';
            editTitle.value = '<?php echo isset($title) ? htmlspecialchars($title) : ''; ?>';
            editDescription.value = '<?php echo isset($description) ? htmlspecialchars($description) : ''; ?>';
            editImageUrl.value = '<?php echo isset($image_url) ? htmlspecialchars($image_url) : ''; ?>';
        <?php endif; ?>

        const closeButtons = document.querySelectorAll('.btn-close');
        closeButtons.forEach(button => {
            button.addEventListener('click', () => {
                replyChatModal.style.display = acceptRequestModal.style.display = rejectRequestModal.style.display = editProgramModal.style.display = 'none';
                document.querySelector('#success-popup').style.display = 'none';
            });
        });

        window.addEventListener('click', (e) => {
            if ([replyChatModal, acceptRequestModal, rejectRequestModal, editProgramModal].includes(e.target)) {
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