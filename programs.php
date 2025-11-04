<?php
session_start();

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

// Create program_requests table if it doesn't exist
try {
    $conn->exec("
        CREATE TABLE IF NOT EXISTS program_requests (
            id INT AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(100) NOT NULL,
            email VARCHAR(100) NOT NULL,
            request_description TEXT NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )
    ");
} catch(PDOException $e) {
    error_log("Error creating program_requests table: " . $e->getMessage(), 0);
}

// Fetch Programs
try {
    $stmt = $conn->prepare("SELECT id, title, description, image_url, created_at FROM programs ORDER BY created_at DESC");
    $stmt->execute();
    $programs = $stmt->fetchAll();
} catch(PDOException $e) {
    error_log("Error fetching programs: " . $e->getMessage(), 0);
    $programs = [];
}

// Check if Admin is Logged In (for Navigation)
$admin_logged_in = isset($_SESSION['admin_id']);

// Handle Form Submission for Applications
$error_message = '';
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['submit_application'])) {
    $first_name = filter_input(INPUT_POST, 'first_name', FILTER_SANITIZE_STRING);
    $last_name = filter_input(INPUT_POST, 'last_name', FILTER_SANITIZE_STRING);
    $birth_date = filter_input(INPUT_POST, 'birth_date', FILTER_SANITIZE_STRING);
    $email = filter_input(INPUT_POST, 'email', FILTER_SANITIZE_EMAIL);
    $phone = filter_input(INPUT_POST, 'phone', FILTER_SANITIZE_STRING);
    $gender = filter_input(INPUT_POST, 'gender', FILTER_SANITIZE_STRING);
    $nationality = filter_input(INPUT_POST, 'nationality', FILTER_SANITIZE_STRING);
    $address = filter_input(INPUT_POST, 'address', FILTER_SANITIZE_STRING);
    $city = filter_input(INPUT_POST, 'city', FILTER_SANITIZE_STRING);
    $state = filter_input(INPUT_POST, 'state', FILTER_SANITIZE_STRING);
    $postal_code = filter_input(INPUT_POST, 'postal_code', FILTER_SANITIZE_STRING);
    $program_id = filter_input(INPUT_POST, 'program_id', FILTER_VALIDATE_INT);
    $start_date = filter_input(INPUT_POST, 'start_date', FILTER_SANITIZE_STRING);
    $end_date = filter_input(INPUT_POST, 'end_date', FILTER_SANITIZE_STRING);
    $days = filter_input(INPUT_POST, 'days', FILTER_VALIDATE_INT);
    $questionnaire = filter_input(INPUT_POST, 'questionnaire', FILTER_SANITIZE_STRING);

    // Handle file uploads
    $allowed_types = ['application/pdf', 'application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'];
    $max_size = 5 * 1024 * 1024; // 5MB
    $file_fields = ['cv_resume', 'cover_letter', 'recommendation'];
    $file_data = [];

    foreach ($file_fields as $field) {
        if (!isset($_FILES[$field]) || $_FILES[$field]['error'] === UPLOAD_ERR_NO_FILE) {
            $error_message = "Please upload a file for " . ucwords(str_replace('_', ' ', $field)) . ".";
            break;
        }

        $file = $_FILES[$field];
        if ($file['error'] !== UPLOAD_ERR_OK) {
            $error_message = "Error uploading " . ucwords(str_replace('_', ' ', $field)) . ".";
            break;
        }

        if (!in_array($file['type'], $allowed_types)) {
            $error_message = "Invalid file type for " . ucwords(str_replace('_', ' ', $field)) . ". Only PDF, DOC, or DOCX allowed.";
            break;
        }

        if ($file['size'] > $max_size) {
            $error_message = ucwords(str_replace('_', ' ', $field)) . " file size exceeds 5MB.";
            break;
        }

        // Read file contents
        $file_content = file_get_contents($file['tmp_name']);
        if ($file_content === false) {
            $error_message = "Failed to read " . ucwords(str_replace('_', ' ', $field)) . ".";
            break;
        }

        // Sanitize filename
        $filename = filter_var($file['name'], FILTER_SANITIZE_STRING);
        $file_data[$field . '_data'] = $file_content;
        $file_data[$field . '_filename'] = $filename;
    }

    // Validate Input
    if (empty($error_message)) {
        if (empty($first_name) || empty($last_name) || empty($birth_date) || empty($email) || empty($phone) ||
            empty($gender) || empty($nationality) || empty($address) || empty($city) || empty($state) ||
            empty($postal_code) || !$program_id || empty($start_date) || empty($end_date) || $days === false ||
            empty($questionnaire)) {
            $error_message = "Please fill in all required fields.";
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error_message = "Invalid email address.";
        } elseif (!in_array($gender, ['F', 'M'])) {
            $error_message = "Invalid gender selection.";
        } elseif (!in_array($questionnaire, ['Received', 'Not Received'])) {
            $error_message = "Invalid selection for Questionnaire.";
        } elseif (strtotime($end_date) <= strtotime($start_date)) {
            $error_message = "End date must be after start date.";
        } elseif ($days <= 0) {
            $error_message = "Days must be a positive number.";
        } elseif (strlen($first_name) > 50 || strlen($last_name) > 50 || strlen($email) > 100 || strlen($phone) > 20 ||
                 strlen($nationality) > 50 || strlen($address) > 255 || strlen($city) > 50 || strlen($state) > 50 ||
                 strlen($postal_code) > 20) {
            $error_message = "Input fields exceed maximum length.";
        } else {
            try {
                // Verify Program Exists
                $stmt = $conn->prepare("SELECT id FROM programs WHERE id = :id");
                $stmt->bindParam(':id', $program_id, PDO::PARAM_INT);
                $stmt->execute();
                if (!$stmt->fetch()) {
                    $error_message = "Selected program does not exist.";
                } else {
                    // Insert Application
                    $stmt = $conn->prepare("
                        INSERT INTO applications (
                            first_name, last_name, birth_date, email, phone, gender, nationality, address, city, state,
                            postal_code, program_id, start_date, end_date, days, questionnaire, cv_resume_data,
                            cv_resume_filename, cover_letter_data, cover_letter_filename, recommendation_data,
                            recommendation_filename
                        ) VALUES (
                            :first_name, :last_name, :birth_date, :email, :phone, :gender, :nationality, :address, :city,
                            :state, :postal_code, :program_id, :start_date, :end_date, :days, :questionnaire,
                            :cv_resume_data, :cv_resume_filename, :cover_letter_data, :cover_letter_filename,
                            :recommendation_data, :recommendation_filename
                        )
                    ");
                    $stmt->bindParam(':first_name', $first_name);
                    $stmt->bindParam(':last_name', $last_name);
                    $stmt->bindParam(':birth_date', $birth_date);
                    $stmt->bindParam(':email', $email);
                    $stmt->bindParam(':phone', $phone);
                    $stmt->bindParam(':gender', $gender);
                    $stmt->bindParam(':nationality', $nationality);
                    $stmt->bindParam(':address', $address);
                    $stmt->bindParam(':city', $city);
                    $stmt->bindParam(':state', $state);
                    $stmt->bindParam(':postal_code', $postal_code);
                    $stmt->bindParam(':program_id', $program_id, PDO::PARAM_INT);
                    $stmt->bindParam(':start_date', $start_date);
                    $stmt->bindParam(':end_date', $end_date);
                    $stmt->bindParam(':days', $days, PDO::PARAM_INT);
                    $stmt->bindParam(':questionnaire', $questionnaire);
                    $stmt->bindParam(':cv_resume_data', $file_data['cv_resume_data'], PDO::PARAM_LOB);
                    $stmt->bindParam(':cv_resume_filename', $file_data['cv_resume_filename']);
                    $stmt->bindParam(':cover_letter_data', $file_data['cover_letter_data'], PDO::PARAM_LOB);
                    $stmt->bindParam(':cover_letter_filename', $file_data['cover_letter_filename']);
                    $stmt->bindParam(':recommendation_data', $file_data['recommendation_data'], PDO::PARAM_LOB);
                    $stmt->bindParam(':recommendation_filename', $file_data['recommendation_filename']);
                    $stmt->execute();
                    // Open popup.php in a new window
                    echo "<script>
                        window.open('popup.php', 'ApplicationSuccess', 'width=400,height=400,scrollbars=no,resizable=no');
                    </script>";
                    // Clear form by resetting POST data
                    $_POST = [];
                    $_FILES = [];
                }
            } catch(PDOException $e) {
                error_log("Error submitting application: " . $e->getMessage(), 0);
                $error_message = "Failed to submit application. Try again.";
            }
        }
    }
}

// Handle Program Request Form Submission
$request_success_message = '';
$request_error_message = '';
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['submit_request'])) {
    $name = filter_input(INPUT_POST, 'request_name', FILTER_SANITIZE_STRING);
    $email = filter_input(INPUT_POST, 'request_email', FILTER_SANITIZE_EMAIL);
    $request_description = filter_input(INPUT_POST, 'request_description', FILTER_SANITIZE_STRING);

    // Validate Input
    if (empty($name) || empty($email) || empty($request_description)) {
        $request_error_message = "Please fill in all required fields.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $request_error_message = "Invalid email address.";
    } elseif (strlen($name) > 100 || strlen($email) > 100) {
        $request_error_message = "Input fields exceed maximum length.";
    } else {
        try {
            $stmt = $conn->prepare("
                INSERT INTO program_requests (name, email, request_description)
                VALUES (:name, :email, :request_description)
            ");
            $stmt->bindParam(':name', $name);
            $stmt->bindParam(':email', $email);
            $stmt->bindParam(':request_description', $request_description);
            $stmt->execute();
            $request_success_message = "Program request submitted successfully!";
        } catch(PDOException $e) {
            error_log("Error submitting program request: " . $e->getMessage(), 0);
            $request_error_message = "Failed to submit program request. Try again.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Explore volunteer programs at VolunteerHub">
    <title>Programs - VolunteerHub</title>
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        *, *::before, *::after {
            box-sizing: border-box;
        }
        body {
            font-family: 'Inter', sans-serif;
            background-color: #f8fafc;
            margin: 0;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }
        .header {
            background: white;
            padding: 1rem 1.25rem;
            border-bottom: 1px solid #e5e7eb;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
            display: flex;
            justify-content: space-between;
            align-items: center;
            position: sticky;
            top: 0;
            z-index: 1000;
        }
        .header .logo {
            font-size: 1.625rem;
            font-weight: 700;
            color: #1d4ed8;
            white-space: nowrap;
        }
        /* Navigation Styles */
        .nav-container {
            display: flex;
            align-items: center;
        }
        .nav-menu {
            display: flex;
            gap: 1rem;
        }
        .nav-menu a {
            color: #1d4ed8;
            font-weight: 500;
            font-size: 0.938rem;
            transition: color 0.3s ease;
            white-space: nowrap;
        }
        .nav-menu a:hover, .nav-menu a.active {
            color: #3b82f6;
        }
        /* Dropdown Menu */
        .dropdown {
            position: relative;
            display: none;
        }
        .dropdown-toggle {
            background: none;
            border: none;
            font-size: 1.5rem;
            color: #1d4ed8;
            cursor: pointer;
            padding: 0.5rem;
            min-width: 44px;
            min-height: 44px;
            transition: color 0.3s ease;
        }
        .dropdown-toggle:hover {
            color: #3b82f6;
        }
        .dropdown-menu {
            display: none;
            position: absolute;
            top: 100%;
            right: 0;
            background: white;
            border: 1px solid #e5e7eb;
            border-radius: 6px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
            min-width: 180px;
            z-index: 1000;
            animation: slideDown 0.3s ease-out;
        }
        .dropdown-menu.active {
            display: block;
        }
        @keyframes slideDown {
            0% { opacity: 0; transform: translateY(-10px); }
            100% { opacity: 1; transform: translateY(0); }
        }
        .dropdown-menu a {
            display: block;
            padding: 0.625rem 1rem;
            color: #1d4ed8;
            font-weight: 500;
            font-size: 0.875rem;
            transition: background 0.3s ease, color 0.3s ease;
            white-space: nowrap;
        }
        .dropdown-menu a:hover, .dropdown-menu a.active {
            background: #f1f5f9;
            color: #3b82f6;
        }
        .main-content {
            flex: 1;
            padding: 1.5rem 1rem;
        }
        /* Search and Request Container */
        .search-request-container {
            max-width: 72rem;
            margin: 0 auto 1rem;
            padding: 0 0.75rem;
            display: flex;
            gap: 0.75rem;
            align-items: center;
        }
        .search-container {
            flex: 1;
            min-width: 150px;
        }
        .search-container input {
            width: 100%;
            padding: 0.75rem 1rem;
            border: 1px solid #d1d5db;
            border-radius: 6px;
            font-size: 0.938rem;
            color: #1f2937;
            transition: border-color 0.3s ease, box-shadow 0.3s ease;
        }
        .search-container input:focus {
            outline: none;
            border-color: #3b82f6;
            box-shadow: 0 0 0 2px rgba(59, 130, 246, 0.1);
        }
        .search-container input::placeholder {
            color: #9ca3af;
        }
        .request-container {
            flex-shrink: 0;
        }
        .btn-request {
            background: linear-gradient(90deg, #1d4ed8, #3b82f6);
            color: white;
            padding: 0.75rem 1rem;
            border-radius: 6px;
            font-weight: 600;
            font-size: 0.938rem;
            transition: transform 0.3s ease, box-shadow 0.3s ease, background 0.3s ease;
            cursor: pointer;
            min-height: 44px;
            white-space: nowrap;
            width: 100%;
            text-align: center;
        }
        .btn-request:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
            background: linear-gradient(90deg, #3b82f6, #1d4ed8);
        }
        .request-form {
            display: none;
            background: white;
            border-radius: 10px;
            box-shadow: 0 2px 12px rgba(0, 0, 0, 0.05);
            padding: 1.5rem;
            margin: 0 auto 1rem;
            max-width: 72rem;
        }
        .request-form.active {
            display: block;
            animation: fadeIn 0.5s ease-in-out;
        }
        /* Program Container */
        .program-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 1.5rem;
        }
        .program-container {
            background: white;
            border-radius: 10px;
            box-shadow: 0 2px 12px rgba(0, 0, 0, 0.05);
            padding: 1.25rem;
            display: flex;
            flex-direction: column;
            gap: 1rem;
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }
        .program-container:hover {
            transform: translateY(-3px);
            box-shadow: 0 6px 20px rgba(0, 0, 0, 0.1);
        }
        .program-container.hidden {
            display: none;
        }
        /* Program Images */
        .program-img {
            width: 100%;
            height: 200px;
            object-fit: cover;
            border-radius: 8px;
            border: 1px solid #e5e7eb;
            box-shadow: 0 1px 6px rgba(0, 0, 0, 0.05);
        }
        /* Program Details */
        .program-details {
            flex: 1;
            display: flex;
            flex-direction: column;
            gap: 0.5rem;
        }
        .program-details h3 {
            font-size: 1.375rem;
            font-weight: 600;
            color: #1f2937;
            margin: 0;
            word-break: break-word;
            overflow: hidden;
            text-overflow: ellipsis;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
        }
        .program-details p {
            font-size: 0.938rem;
            color: #4b5563;
            line-height: 1.5;
            margin: 0;
            word-break: break-word;
            overflow: hidden;
            text-overflow: ellipsis;
            display: -webkit-box;
            -webkit-line-clamp: 3;
            -webkit-box-orient: vertical;
        }
        .btn-apply {
            background: linear-gradient(90deg, #1d4ed8, #3b82f6);
            color: white;
            padding: 0.625rem 1.5rem;
            border-radius: 6px;
            font-weight: 600;
            font-size: 0.938rem;
            transition: transform 0.3s ease, box-shadow 0.3s ease, background 0.3s ease;
            cursor: pointer;
            min-height: 44px;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .btn-apply:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
            background: linear-gradient(90deg, #3b82f6, #1d4ed8);
        }
        /* Application Form */
        .application-form {
            display: none;
            background: white;
            border-radius: 10px;
            box-shadow: 0 2px 12px rgba(0, 0, 0, 0.05);
            padding: 1.5rem;
            margin-top: 1rem;
        }
        .application-form.active {
            display: block;
            animation: fadeIn 0.5s ease-in-out;
        }
        @keyframes fadeIn {
            0% { opacity: 0; transform: translateY(10px); }
            100% { opacity: 1; transform: translateY(0); }
        }
        .form-group {
            margin-bottom: 1rem;
        }
        .form-group label {
            display: block;
            font-weight: 600;
            color: #1f2937;
            margin-bottom: 0.375rem;
            font-size: 0.875rem;
        }
        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 0.625rem;
            border: 1px solid #d1d5db;
            border-radius: 6px;
            font-size: 0.875rem;
            color: #1f2937;
            transition: border-color 0.3s ease, box-shadow 0.3s ease;
        }
        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: #3b82f6;
            box-shadow: 0 0 0 2px rgba(59, 130, 246, 0.1);
        }
        .form-group textarea {
            resize: vertical;
            min-height: 100px;
        }
        .form-group input[type="file"] {
            padding: 0.25rem;
        }
        .form-row {
            display: flex;
            gap: 1rem;
        }
        .form-row .form-group {
            flex: 1;
        }
        .btn-submit {
            background: linear-gradient(90deg, #1d4ed8, #3b82f6);
            color: white;
            padding: 0.625rem 1.5rem;
            border-radius: 6px;
            font-weight: 600;
            font-size: 0.938rem;
            transition: transform 0.3s ease, box-shadow 0.3s ease, background 0.3s ease;
            width: 100%;
            cursor: pointer;
            min-height: 44px;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .btn-submit:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
            background: linear-gradient(90deg, #3b82f6, #1d4ed8);
        }
        .error-message {
            background: #fee2e2;
            color: #991b1b;
            padding: 0.75rem;
            border-radius: 6px;
            margin-bottom: 1rem;
            text-align: center;
            font-size: 0.875rem;
        }
        .success-message {
            background: #dcfce7;
            color: #15803d;
            padding: 0.75rem;
            border-radius: 6px;
            margin-bottom: 1rem;
            text-align: center;
            font-size: 0.875rem;
        }
        .no-results {
            text-align: center;
            color: #4b5563;
            font-size: 0.938rem;
            padding: 1rem;
        }
        .footer {
            background: white;
            padding: 1rem;
            border-top: 1px solid #e5e7eb;
            text-align: center;
            color: #4b5563;
            font-size: 0.813rem;
        }
        /* Mobile-Specific Styles (≤768px) */
        @media (max-width: 768px) {
            .header {
                padding: 0.5rem 0.75rem;
                flex-wrap: nowrap;
                gap: 0.25rem;
            }
            .header .logo {
                font-size: 1rem;
            }
            .nav-menu {
                display: none;
            }
            .dropdown {
                display: block;
            }
            .dropdown-toggle {
                font-size: 1rem;
                padding: 0.25rem;
                min-width: 32px;
                min-height: 32px;
            }
            .dropdown-menu {
                min-width: 120px;
                right: 0.25rem;
                border-radius: 4px;
                box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
            }
            .dropdown-menu a {
                padding: 0.375rem 0.5rem;
                font-size: 0.688rem;
            }
            .main-content {
                padding: 0.5rem;
            }
            .main-content h2 {
                font-size: 1.125rem;
                line-height: 1.2;
            }
            .main-content p {
                font-size: 0.688rem;
                max-width: 100%;
                line-height: 1.3;
                margin-top: 0.375rem;
            }
            .search-request-container {
                margin-bottom: 0.5rem;
                padding: 0 0.25rem;
                flex-direction: column;
                gap: 0.25rem;
                align-items: stretch;
            }
            .search-container {
                min-width: 100%;
            }
            .search-container input {
                padding: 0.5rem 0.75rem;
                font-size: 0.688rem;
                border-radius: 4px;
                border-width: 1px;
            }
            .btn-request {
                padding: 0.5rem 0.75rem;
                font-size: 0.688rem;
                border-radius: 4px;
                min-height: 32px;
                width: 100%;
                line-height: 1.2;
            }
            .request-form {
                padding: 0.5rem;
                margin-bottom: 0.5rem;
                border-radius: 6px;
                box-shadow: 0 1px 6px rgba(0, 0, 0, 0.05);
            }
            .program-grid {
                grid-template-columns: 1fr;
                gap: 0.5rem;
            }
            .program-container {
                padding: 0.5rem;
                border-radius: 6px;
                box-shadow: 0 1px 6px rgba(0, 0, 0, 0.05);
            }
            .program-img {
                height: 100px;
                border-radius: 4px;
                border-width: 1px;
            }
            .program-details h3 {
                font-size: 0.875rem;
                line-height: 1.2;
                -webkit-line-clamp: 1;
            }
            .program-details p {
                font-size: 0.625rem;
                line-height: 1.3;
                -webkit-line-clamp: 2;
            }
            .btn-apply {
                width: 100%;
                padding: 0.375rem 0.75rem;
                font-size: 0.688rem;
                border-radius: 4px;
                min-height: 32px;
            }
            .application-form {
                padding: 0.5rem;
                margin-top: 0.5rem;
                border-radius: 6px;
                box-shadow: 0 1px 6px rgba(0, 0, 0, 0.05);
            }
            .request-form h3, .application-form h3 {
                font-size: 0.75rem;
                margin-bottom: 0.375rem;
            }
            .request-form h4, .application-form h4 {
                font-size: 0.688rem;
                margin-bottom: 0.25rem;
            }
            .form-group {
                margin-bottom: 0.375rem;
            }
            .form-group label {
                font-size: 0.625rem;
                margin-bottom: 0.125rem;
            }
            .form-group input,
            .form-group select,
            .form-group textarea {
                padding: 0.375rem;
                font-size: 0.688rem;
                border-radius: 4px;
                border-width: 1px;
            }
            .form-group input[type="file"] {
                padding: 0.125rem;
                font-size: 0.625rem;
            }
            .form-group textarea {
                min-height: 60px;
            }
            .form-row {
                flex-direction: column;
                gap: 0;
            }
            .btn-submit {
                padding: 0.375rem 0.75rem;
                font-size: 0.688rem;
                border-radius: 4px;
                min-height: 32px;
            }
            .error-message, .success-message {
                font-size: 0.625rem;
                padding: 0.375rem;
                border-radius: 4px;
                margin-bottom: 0.375rem;
            }
            .no-results {
                font-size: 0.688rem;
                padding: 0.5rem;
            }
            .footer {
                padding: 0.5rem;
                font-size: 0.625rem;
            }
        }
        /* Tablet-Specific Styles (769px–1024px) */
        @media (min-width: 769px) and (max-width: 1024px) {
            .header {
                padding: 0.75rem 1rem;
                flex-wrap: nowrap;
            }
            .header .logo {
                font-size: 1.5rem;
            }
            .nav-menu {
                display: none;
            }
            .dropdown {
                display: block;
            }
            .dropdown-toggle {
                font-size: 1.5rem;
                padding: 0.5rem;
            }
            .dropdown-menu {
                min-width: 200px;
                right: 0.75rem;
                border-radius: 6px;
            }
            .dropdown-menu a {
                padding: 0.625rem 1rem;
                font-size: 0.875rem;
            }
            .main-content {
                padding: 1.25rem 1rem;
            }
            .main-content h2 {
                font-size: 1.75rem;
                line-height: 1.3;
            }
            .main-content p {
                font-size: 0.875rem;
                max-width: 90%;
                line-height: 1.5;
            }
            .search-request-container {
                margin-bottom: 1rem;
                padding: 0 1rem;
                flex-direction: row;
                gap: 0.75rem;
            }
            .search-container input {
                padding: 0.625rem;
                font-size: 0.875rem;
                border-radius: 6px;
            }
            .btn-request {
                padding: 0.625rem 1rem;
                font-size: 0.875rem;
                border-radius: 6px;
                min-height: 44px;
            }
            .request-form {
                padding: 1.25rem;
                margin-bottom: 1rem;
                border-radius: 8px;
            }
            .program-grid {
                grid-template-columns: repeat(2, 1fr);
                gap: 1.25rem;
            }
            .program-container {
                padding: 1rem;
                border-radius: 8px;
            }
            .program-img {
                height: 160px;
                border-radius: 6px;
            }
            .program-details h3 {
                font-size: 1.25rem;
                line-height: 1.3;
                -webkit-line-clamp: 2;
            }
            .program-details p {
                font-size: 0.875rem;
                line-height: 1.5;
                -webkit-line-clamp: 3;
            }
            .btn-apply {
                max-width: 160px;
                padding: 0.625rem 1rem;
                font-size: 0.875rem;
                border-radius: 6px;
                min-height: 44px;
            }
            .application-form {
                padding: 1.25rem;
                margin-top: 1rem;
                border-radius: 8px;
            }
            .request-form h3, .application-form h3 {
                font-size: 1.125rem;
            }
            .request-form h4, .application-form h4 {
                font-size: 0.938rem;
                margin-bottom: 0.625rem;
            }
            .form-group {
                margin-bottom: 0.875rem;
            }
            .form-group label {
                font-size: 0.875rem;
                margin-bottom: 0.375rem;
            }
            .form-group input,
            .form-group select,
            .form-group textarea {
                padding: 0.625rem;
                font-size: 0.875rem;
                border-radius: 6px;
            }
            .form-group input[type="file"] {
                padding: 0.25rem;
                font-size: 0.875rem;
            }
            .form-row {
                flex-direction: row;
                gap: 1rem;
            }
            .btn-submit {
                padding: 0.625rem;
                font-size: 0.875rem;
                border-radius: 6px;
                min-height: 44px;
            }
            .error-message, .success-message {
                font-size: 0.875rem;
                padding: 0.625rem;
                border-radius: 6px;
            }
            .no-results {
                font-size: 0.875rem;
                padding: 1rem;
            }
            .footer {
                padding: 1rem;
                font-size: 0.813rem;
            }
        }
        /* Desktop-Specific Styles (>1024px) */
        @media (min-width: 1025px) {
            .dropdown {
                display: none;
            }
            .nav-menu {
                display: flex;
                gap: 1.5rem;
            }
            .nav-menu a {
                font-size: 1rem;
            }
            .header {
                padding: 1.5rem 2rem;
            }
            .header .logo {
                font-size: 2rem;
            }
            .main-content {
                padding: 3rem 2rem;
            }
            .main-content h2 {
                font-size: 2.5rem;
                line-height: 1.2;
            }
            .main-content p {
                font-size: 1rem;
                max-width: 80%;
            }
            .search-request-container {
                margin-bottom: 1.5rem;
                padding: 0 2rem;
                gap: 1rem;
            }
            .search-container input {
                padding: 0.875rem;
                font-size: 1rem;
                border-radius: 8px;
            }
            .btn-request {
                padding: 0.875rem 2rem;
                font-size: 1rem;
                border-radius: 8px;
                min-height: 48px;
            }
            .request-form {
                padding: 2rem;
                margin-bottom: 1.5rem;
                border-radius: 12px;
                box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
            }
            .program-grid {
                grid-template-columns: repeat(3, 1fr);
                gap: 2rem;
            }
            .program-container {
                border-radius: 12px;
                padding: 1.5rem;
                box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
            }
            .program-img {
                height: 220px;
                border-radius: 10px;
                border: 2px solid #e5e7eb;
                box-shadow: 0 2px 10px rgba(0, 0, 0, 0.08);
            }
            .program-details h3 {
                font-size: 1.75rem;
                line-height: 1.3;
                -webkit-line-clamp: 2;
            }
            .program-details p {
                font-size: 1rem;
                line-height: 1.6;
                -webkit-line-clamp: 4;
            }
            .btn-apply {
                max-width: 200px;
                padding: 0.875rem 2rem;
                font-size: 1rem;
                border-radius: 8px;
                min-height: 48px;
            }
            .application-form {
                padding: 2rem;
                margin-top: 1.5rem;
                border-radius: 12px;
                box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
            }
            .request-form h3, .application-form h3 {
                font-size: 1.5rem;
                margin-bottom: 1rem;
            }
            .request-form h4, .application-form h4 {
                font-size: 1.125rem;
                margin-bottom: 0.75rem;
            }
            .form-group {
                margin-bottom: 1.5rem;
            }
            .form-group label {
                font-size: 1rem;
                margin-bottom: 0.5rem;
            }
            .form-group input,
            .form-group select,
            .form-group textarea {
                padding: 0.875rem;
                font-size: 1rem;
                border-radius: 8px;
            }
            .form-group input[type="file"] {
                padding: 0.25rem;
                font-size: 1rem;
            }
            .form-row {
                gap: 1.5rem;
            }
            .btn-submit {
                padding: 0.875rem 2rem;
                font-size: 1rem;
                border-radius: 8px;
                min-height: 48px;
            }
            .error-message, .success-message {
                font-size: 1rem;
                padding: 1rem;
                border-radius: 8px;
                margin-bottom: 1.5rem;
            }
            .no-results {
                font-size: 1rem;
                padding: 1.5rem;
            }
            .footer {
                padding: 1.5rem;
                font-size: 0.875rem;
            }
            .max-w-6xl {
                max-width: 72rem;
            }
        }
    </style>
</head>
<body>
    <!-- Header -->
    <header class="header">
        <div class="logo">VolunteerHub</div>
        <div class="nav-container">
            <nav class="nav-menu" aria-label="Main navigation">
                <a href="index.php" class="<?php echo !$admin_logged_in && !isset($_GET['program_id']) ? 'active' : ''; ?>">Home</a>
                <a href="programs.php" class="active">Programs</a>
                 <a href="user_reviews.php" class="active">Reviews</a>
        
                <?php if ($admin_logged_in): ?>
                    <a href="admin_dashboard.php">Admin Dashboard</a>
                    <a href="admin_logout.php">Logout</a>
                <?php else: ?>
                    <a href="admin_login.php">Admin Login</a>
                <?php endif; ?>
            </nav>
            <div class="dropdown">
                <button class="dropdown-toggle" aria-label="Toggle navigation menu" aria-expanded="false">
                    <i class="fas fa-bars"></i>
                </button>
                <div class="dropdown-menu" role="menu">
                    <a href="index.php" class="<?php echo !$admin_logged_in && !isset($_GET['program_id']) ? 'active' : ''; ?>" role="menuitem">Home</a>
                    <a href="programs.php" class="active" role="menuitem">Programs</a>
                         <a href="user_reviews.php" class="active">Reviews</a>
                    <?php if ($admin_logged_in): ?>
                        <a href="admin_dashboard.php" role="menuitem">Admin Dashboard</a>
                        <a href="admin_logout.php" role="menuitem">Logout</a>
                    <?php else: ?>
                        <a href="admin_login.php" role="menuitem">Admin Login</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </header>

    <!-- Main Content -->
    <main class="main-content">
        <div class="text-center mb-8">
            <h2 class="text-2xl font-bold text-gray-800">Volunteer Programs</h2>
            <p class="text-gray-600 mt-3 max-w-2xl mx-auto">Join meaningful causes today.</p>
        </div>
        <div class="search-request-container">
            <div class="search-container">
                <input type="text" id="program-search" placeholder="Search programs..." aria-label="Search programs">
            </div>
            <div class="request-container">
                <button class="btn-request" id="request-btn" aria-label="Request unavailable program">Request Program</button>
            </div>
        </div>
        <div class="max-w-6xl mx-auto px-3">
            <div id="request-form" class="request-form">
                <?php if (!empty($request_success_message)): ?>
                    <div class="success-message"><?php echo htmlspecialchars($request_success_message); ?></div>
                <?php endif; ?>
                <?php if (!empty($request_error_message)): ?>
                    <div class="error-message"><?php echo htmlspecialchars($request_error_message); ?></div>
                <?php endif; ?>
                <form method="POST" action="" aria-labelledby="request-form-title">
                    <h3 id="request-form-title" class="text-base font-semibold text-gray-800 mb-3">Program Request Form</h3>
                    <div class="form-group">
                        <label for="request_name">Name <span class="text-red-500">*</span></label>
                        <input type="text" id="request_name" name="request_name" required placeholder="Your name" maxlength="100" aria-required="true">
                    </div>
                    <div class="form-group">
                        <label for="request_email">Email <span class="text-red-500">*</span></label>
                        <input type="email" id="request_email" name="request_email" required placeholder="Your email" maxlength="100" aria-required="true">
                    </div>
                    <div class="form-group">
                        <label for="request_description">Program Request Description <span class="text-red-500">*</span></label>
                        <textarea id="request_description" name="request_description" required placeholder="Describe the program you want to request..." aria-required="true"></textarea>
                    </div>
                    <button type="submit" name="submit_request" class="btn-submit" aria-label="Submit program request">Submit Request</button>
                </form>
            </div>
            <div class="program-grid" id="program-grid">
                <?php if (count($programs) > 0): ?>
                    <?php foreach ($programs as $program): ?>
                        <div class="program-container" data-title="<?php echo htmlspecialchars($program['title'] ?? 'Untitled Program'); ?>" data-description="<?php echo htmlspecialchars($program['description'] ?? 'No description available.'); ?>">
                            <img src="<?php echo htmlspecialchars($program['image_url'] ?? 'https://via.placeholder.com/320x200'); ?>" alt="<?php echo htmlspecialchars($program['title'] ?? 'Program Image'); ?>" class="program-img">
                            <div class="program-details">
                                <h3><?php echo htmlspecialchars($program['title'] ?? 'Untitled Program'); ?></h3>
                                <p><?php echo htmlspecialchars($program['description'] ?? 'No description available.'); ?></p>
                                <button class="btn-apply mt-2 apply-btn" data-program-id="<?php echo $program['id']; ?>" aria-label="Apply for <?php echo htmlspecialchars($program['title']); ?>">Apply Now</button>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p class="no-results">No programs available.</p>
                <?php endif; ?>
            </div>
            <!-- Application Form -->
            <div id="application-form" class="application-form">
                <?php if (!empty($error_message)): ?>
                    <div class="error-message"><?php echo htmlspecialchars($error_message); ?></div>
                <?php endif; ?>
                <form method="POST" action="" enctype="multipart/form-data" aria-labelledby="application-form-title">
                    <h3 id="application-form-title" class="text-base font-semibold text-gray-800 mb-3">Application Form</h3>
                    <!-- Personal Information Section -->
                    <h4 class="text-sm font-semibold text-gray-800 mb-2">Personal Info</h4>
                    <div class="form-row">
                        <div class="form-group">
                            <label for="first_name">First Name <span class="text-red-500">*</span></label>
                            <input type="text" id="first_name" name="first_name" required placeholder="First name" maxlength="50" aria-required="true">
                        </div>
                        <div class="form-group">
                            <label for="last_name">Last Name <span class="text-red-500">*</span></label>
                            <input type="text" id="last_name" name="last_name" required placeholder="Last name" maxlength="50" aria-required="true">
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="birth_date">Birth Date <span class="text-red-500">*</span></label>
                        <input type="date" id="birth_date" name="birth_date" required aria-required="true">
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label for="email">Email <span class="text-red-500">*</span></label>
                            <input type="email" id="email" name="email" required placeholder="Your email" maxlength="100" aria-required="true">
                        </div>
                        <div class="form-group">
                            <label for="phone">Phone <span class="text-red-500">*</span></label>
                            <input type="text" id="phone" name="phone" required placeholder="Your phone" maxlength="20" aria-required="true">
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="gender">Gender <span class="text-red-500">*</span></label>
                        <select id="gender" name="gender" required aria-required="true">
                            <option value="">Select</option>
                            <option value="F">Female</option>
                            <option value="M">Male</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="nationality">Nationality <span class="text-red-500">*</span></label>
                        <input type="text" id="nationality" name="nationality" required placeholder="Your nationality" maxlength="50" aria-required="true">
                    </div>
                    <!-- Address Section -->
                    <h4 class="text-sm font-semibold text-gray-800 mb-2">Address</h4>
                    <div class="form-group">
                        <label for="address">Address <span class="text-red-500">*</span></label>
                        <input type="text" id="address" name="address" required placeholder="Your address" maxlength="255" aria-required="true">
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label for="city">City <span class="text-red-500">*</span></label>
                            <input type="text" id="city" name="city" required placeholder="Your city" maxlength="50" aria-required="true">
                        </div>
                        <div class="form-group">
                            <label for="state">State <span class="text-red-500">*</span></label>
                            <input type="text" id="state" name="state" required placeholder="Your state" maxlength="50" aria-required="true">
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="postal_code">Postal Code <span class="text-red-500">*</span></label>
                        <input type="text" id="postal_code" name="postal_code" required placeholder="Postal code" maxlength="20" aria-required="true">
                    </div>
                    <!-- Program Details Section -->
                    <h4 class="text-sm font-semibold text-gray-800 mb-2">Program Details</h4>
                    <div class="form-group">
                        <label for="program_id">Program <span class="text-red-500">*</span></label>
                        <select id="program_id" name="program_id" required aria-required="true">
                            <option value="">Select Program</option>
                            <?php foreach ($programs as $program): ?>
                                <option value="<?php echo $program['id']; ?>"><?php echo htmlspecialchars($program['title'] ?? 'Untitled Program'); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label for="start_date">Start Date <span class="text-red-500">*</span></label>
                            <input type="date" id="start_date" name="start_date" required aria-required="true">
                        </div>
                        <div class="form-group">
                            <label for="end_date">End Date <span class="text-red-500">*</span></label>
                            <input type="date" id="end_date" name="end_date" required aria-required="true">
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="days">Days <span class="text-red-500">*</span></label>
                        <input type="number" id="days" name="days" required placeholder="Number of days" min="1" aria-required="true">
                    </div>
                    <!-- Additional Documents Section -->
                    <h4 class="text-sm font-semibold text-gray-800 mb-2">Documents</h4>
                    <div class="form-group">
                        <label for="cv_resume">CV/Resume (PDF, DOC, DOCX, max 5MB) <span class="text-red-500">*</span></label>
                        <input type="file" id="cv_resume" name="cv_resume" accept=".pdf,.doc,.docx" required aria-required="true">
                    </div>
                    <div class="form-group">
                        <label for="cover_letter">Cover Letter (PDF, DOC, DOCX, max 5MB) <span class="text-red-500">*</span></label>
                        <input type="file" id="cover_letter" name="cover_letter" accept=".pdf,.doc,.docx" required aria-required="true">
                    </div>
                    <div class="form-group">
                        <label for="recommendation">Recommendation Letter (PDF, DOC, DOCX, max 5MB) <span class="text-red-500">*</span></label>
                        <input type="file" id="recommendation" name="recommendation" accept=".pdf,.doc,.docx" required aria-required="true">
                    </div>
                    <div class="form-group">
                        <label for="questionnaire">Questionnaire <span class="text-red-500">*</span></label>
                        <select id="questionnaire" name="questionnaire" required aria-required="true">
                            <option value="Received">Received</option>
                            <option value="Not Received">Not Received</option>
                        </select>
                    </div>
                    <button type="submit" name="submit_application" class="btn-submit" aria-label="Submit application">Submit</button>
                </form>
            </div>
        </div>
    </main>

    <!-- Footer -->
    <footer class="footer">
        <p>© <?php echo date('Y'); ?> VolunteerHub. All rights reserved.</p>
    </footer>

    <script>
        // Dropdown Menu Toggle
        const dropdownToggle = document.querySelector('.dropdown-toggle');
        const dropdownMenu = document.querySelector('.dropdown-menu');

        dropdownToggle.addEventListener('click', () => {
            const isExpanded = dropdownMenu.classList.toggle('active');
            dropdownToggle.setAttribute('aria-expanded', isExpanded);
            if (isExpanded) {
                dropdownMenu.querySelector('a').focus();
            }
        });

        // Close Dropdown When Clicking Outside
        document.addEventListener('click', (e) => {
            if (!dropdownToggle.contains(e.target) && !dropdownMenu.contains(e.target)) {
                dropdownMenu.classList.remove('active');
                dropdownToggle.setAttribute('aria-expanded', 'false');
            }
        });

        // Apply Button Toggle for Application Form
        const applyButtons = document.querySelectorAll('.apply-btn');
        const applicationForm = document.querySelector('#application-form');
        const programSelect = document.querySelector('#program_id');

        applyButtons.forEach(button => {
            button.addEventListener('click', () => {
                applicationForm.classList.add('active');
                const programId = button.dataset.programId;
                if (programId) {
                    programSelect.value = programId;
                }
                const headerHeight = document.querySelector('.header').offsetHeight;
                const formPosition = applicationForm.getBoundingClientRect().top + window.scrollY - headerHeight - 10;
                window.scrollTo({ top: formPosition, behavior: 'smooth' });
                applicationForm.querySelector('input').focus();
            });

            // Keyboard accessibility
            button.addEventListener('keydown', (e) => {
                if (e.key === 'Enter' || e.key === ' ') {
                    e.preventDefault();
                    button.click();
                }
            });
        });

        // Dropdown Keyboard Accessibility
        const dropdownLinks = dropdownMenu.querySelectorAll('a');
        dropdownLinks.forEach((link, index) => {
            link.addEventListener('keydown', (e) => {
                if (e.key === 'ArrowDown') {
                    e.preventDefault();
                    const nextIndex = (index + 1) % dropdownLinks.length;
                    dropdownLinks[nextIndex].focus();
                } else if (e.key === 'ArrowUp') {
                    e.preventDefault();
                    const prevIndex = (index - 1 + dropdownLinks.length) % dropdownLinks.length;
                    dropdownLinks[prevIndex].focus();
                } else if (e.key === 'Escape') {
                    dropdownMenu.classList.remove('active');
                    dropdownToggle.setAttribute('aria-expanded', 'false');
                    dropdownToggle.focus();
                }
            });
        });

        // Real-Time Search Functionality
        const searchInput = document.querySelector('#program-search');
        const programGrid = document.querySelector('#program-grid');
        const programContainers = document.querySelectorAll('.program-container');
        const noResults = document.createElement('p');
        noResults.className = 'no-results';
        noResults.textContent = 'No programs match your search.';
        noResults.style.display = 'none';
        programGrid.appendChild(noResults);

        searchInput.addEventListener('input', () => {
            const searchTerm = searchInput.value.trim().toLowerCase();
            let hasVisiblePrograms = false;

            programContainers.forEach(container => {
                const title = container.dataset.title.toLowerCase();
                const description = container.dataset.description.toLowerCase();
                const matches = title.includes(searchTerm) || description.includes(searchTerm);

                if (matches) {
                    container.classList.remove('hidden');
                    hasVisiblePrograms = true;
                } else {
                    container.classList.add('hidden');
                }
            });

            noResults.style.display = hasVisiblePrograms ? 'none' : 'block';
        });

        // Search Keyboard Accessibility
        searchInput.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') {
                searchInput.value = '';
                searchInput.blur();
                programContainers.forEach(container => container.classList.remove('hidden'));
                noResults.style.display = 'none';
            }
        });

        // Program Request Form Toggle
        const requestButton = document.querySelector('#request-btn');
        const requestForm = document.querySelector('#request-form');

        requestButton.addEventListener('click', () => {
            requestForm.classList.toggle('active');
            if (requestForm.classList.contains('active')) {
                const headerHeight = document.querySelector('.header').offsetHeight;
                const formPosition = requestForm.getBoundingClientRect().top + window.scrollY - headerHeight - 10;
                window.scrollTo({ top: formPosition, behavior: 'smooth' });
                requestForm.querySelector('input').focus();
            }
        });

        // Request Button Keyboard Accessibility
        requestButton.addEventListener('keydown', (e) => {
            if (e.key === 'Enter' || e.key === ' ') {
                e.preventDefault();
                requestButton.click();
            }
        });
    </script>
</body>
</html>
<?php $conn = null; ?>