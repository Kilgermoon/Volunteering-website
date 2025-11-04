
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
    echo "Connection failed: " . $e->getMessage();
    exit();
}

// Fetch Programs for Dropdown and Programs Section
try {
    $stmt = $conn->prepare("SELECT id, title, description, image_url FROM programs ORDER BY title ASC");
    $stmt->execute();
    $programs = $stmt->fetchAll();
} catch(PDOException $e) {
    error_log("Error fetching programs: " . $e->getMessage(), 0);
    $programs = [];
}

// Fetch reviews (limited to 3 for display)
$stmt = $conn->prepare("
    SELECT r.rating, r.comment, r.name, r.created_at, p.id AS program_id, p.title AS program_title, p.image_url AS program_image
    FROM reviews r
    LEFT JOIN programs p ON r.program_id = p.id
    WHERE r.is_blocked = FALSE
    ORDER BY r.created_at DESC
    LIMIT 3
");
$stmt->execute();
$reviews = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Handle Form Submission for Applications
$error_message = '';
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['submit_application'])) {
    $first_name = filter_input(INPUT_POST, 'first_name', FILTER_SANITIZE_SPECIAL_CHARS);
    $last_name = filter_input(INPUT_POST, 'last_name', FILTER_SANITIZE_SPECIAL_CHARS);
    $birth_date = filter_input(INPUT_POST, 'birth_date', FILTER_SANITIZE_STRING);
    $email = filter_input(INPUT_POST, 'email', FILTER_SANITIZE_EMAIL);
    $phone = filter_input(INPUT_POST, 'phone', FILTER_SANITIZE_STRING);
    $gender = filter_input(INPUT_POST, 'gender', FILTER_SANITIZE_STRING);
    $nationality = filter_input(INPUT_POST, 'nationality', FILTER_SANITIZE_SPECIAL_CHARS);
    $address = filter_input(INPUT_POST, 'address', FILTER_SANITIZE_SPECIAL_CHARS);
    $city = filter_input(INPUT_POST, 'city', FILTER_SANITIZE_SPECIAL_CHARS);
    $state = filter_input(INPUT_POST, 'state', FILTER_SANITIZE_SPECIAL_CHARS);
    $postal_code = filter_input(INPUT_POST, 'postal_code', FILTER_SANITIZE_SPECIAL_CHARS);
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
                            recommendation_filename, created_at
                        ) VALUES (
                            :first_name, :last_name, :birth_date, :email, :phone, :gender, :nationality, :address, :city,
                            :state, :postal_code, :program_id, :start_date, :end_date, :days, :questionnaire,
                            :cv_resume_data, :cv_resume_filename, :cover_letter_data, :cover_letter_filename,
                            :recommendation_data, :recommendation_filename, NOW()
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
                    // Redirect to popup.php on success
                    header("Location: popup.php");
                    exit();
                }
            } catch(PDOException $e) {
                error_log("Error submitting application: " . $e->getMessage(), 0);
                $error_message = "Failed to submit application. Please try again.";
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
    <title>Wema Volunteering - Make a Difference</title>
    <link rel="icon" href="images/wema.jpeg" type="image/png">
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body {
            font-family: 'Inter', sans-serif;
            background-color: #f8fafc;
        }
        .shape-circle-blue {
            position: absolute;
            width: 40px;
            height: 40px;
            background: linear-gradient(135deg, #1d4ed8, #3b82f6);
            border-radius: 50%;
            opacity: 0.7;
            z-index: 0;
        }
        .shape-circle-teal {
            position: absolute;
            width: 60px;
            height: 60px;
            background: linear-gradient(135deg, #06b6d4, #22d3ee);
            border-radius: 50%;
            opacity: 0.6;
            z-index: 0;
        }
        .shape-ellipse {
            position: absolute;
            width: 100px;
            height: 120px;
            background: linear-gradient(135deg, #e5e7eb, #d1d5db);
            border-radius: 50%;
            transform: rotate(45deg);
            opacity: 0.5;
            z-index: 0;
        }
        .fade-in {
            animation: fadeIn 1.2s ease-in-out;
        }
        @keyframes fadeIn {
            0% { opacity: 0; transform: translateY(20px); }
            100% { opacity: 1; transform: translateY(0); }
        }
        .nav-link {
            position: relative;
            padding-bottom: 6px;
            transition: color 0.3s ease;
        }
        .nav-link::after {
            content: '';
            position: absolute;
            width: 0;
            height: 2px;
            bottom: 0;
            left: 0;
            background-color: #1d4ed8;
            transition: width 0.3s ease;
        }
        .nav-link:hover::after {
            width: 100%;
        }
        .nav-link:hover {
            color: #1f2937;
        }
        .btn-primary {
            background: linear-gradient(90deg, #1d4ed8, #3b82f6);
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            min-height: 44px;
            min-width: 44px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
        }
        .btn-secondary {
            background: linear-gradient(90deg, #3b82f6, #60a5fa);
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            min-height: 44px;
            min-width: 44px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }
        .btn-secondary:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
        }
        .volunteer-card, .review-card {
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }
        .volunteer-card:hover, .review-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 6px 20px rgba(0, 0, 0, 0.1);
        }
        .program-img {
            width: 200px;
            height: 200px;
            object-fit: cover;
            border-radius: 12px;
            border: 3px solid #e5e7eb;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
            cursor: pointer;
            transition: transform 0.3s ease, border-color 0.3s ease;
        }
        .program-img:hover {
            transform: scale(1.05);
            border-color: #3b82f6;
        }
        .program-details {
            display: none;
            background: linear-gradient(135deg, #ffffff, #f1f5f9);
            border-radius: 12px;
            box-shadow: 0 6px 20px rgba(0, 0, 0, 0.1);
            padding: 1.5rem;
            margin-top: 1rem;
        }
        .program-details.active {
            display: block;
            animation: fadeIn 0.5s ease-in-out;
        }
        @media (min-width: 768px) {
            .program-details {
                position: absolute;
                top: 0;
                right: 0;
                width: 50%;
                max-width: 400px;
                margin-top: 0;
            }
        }
        .application-form {
            display: none;
            background: white;
            border-radius: 16px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.05);
            padding: 2rem;
            margin-top: 1rem;
        }
        .application-form.active {
            display: block;
            animation: fadeIn 0.5s ease-in-out;
        }
        .form-group {
            margin-bottom: 1.5rem;
        }
        .form-group label {
            display: block;
            font-weight: 600;
            color: #1f2937;
            margin-bottom: 0.5rem;
        }
        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 0.75rem;
            border: 1px solid #e5e7eb;
            border-radius: 8px;
            font-size: 1rem;
            color: #4b5563;
            transition: border-color 0.3s ease;
        }
        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: #3b82f6;
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
        }
        .form-group input[type="file"] {
            padding: 0.25rem;
        }
        .form-group textarea {
            resize: vertical;
            min-height: 100px;
        }
        .form-row {
            display: flex;
            gap: 1.5rem;
        }
        .form-row .form-group {
            flex: 1;
        }
        .btn-submit {
            background: linear-gradient(90deg, #1d4ed8, #3b82f6);
            color: white;
            padding: 0.75rem 2rem;
            border-radius: 8px;
            font-weight: 600;
            font-size: 1rem;
            transition: transform 0.3s ease, box-shadow 0.3s ease, background 0.3s ease;
            width: 100%;
        }
        .btn-submit:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
            background: linear-gradient(90deg, #3b82f6, #1d4ed8);
        }
        .error-message {
            background: #fee2e2;
            color: #991b1b;
            padding: 1rem;
            border-radius: 8px;
            margin-bottom: 1.5rem;
            text-align: center;
        }
        .contact-img {
            object-fit: cover;
            border-radius: 12px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
            width: 100%;
            max-width: 400px;
            height: auto;
            transition: transform 0.3s ease;
        }
        .contact-img:hover {
            transform: scale(1.02);
        }
        .logo-round {
            border-radius: 50%;
            object-fit: cover;
        }
        .u-shaped-container {
            padding: 1rem;
            padding-bottom: 2rem;
            z-index: 10;
            background: rgba(29, 78, 216, 0.2);
            border-top-left-radius: 16px;
            border-top-right-radius: 16px;
            border-bottom-left-radius: 16px;
            border-bottom-right-radius: 16px;
        }
        .hero-box {
            border: 2px solid #e5e7eb;
            border-radius: 8px;
            padding: 1rem;
            width: 100px;
            height: 80px;
            display: flex;
            align-items: center;
            justify-content: center;
            text-align: center;
            font-size: 0.875rem;
            color: #1f2937;
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            cursor: pointer;
            position: relative;
        }
        .hero-box:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
            border-color: #3b82f6;
        }
        .hero-box-blue {
            background: linear-gradient(135deg, #1d4ed8, #3b82f6);
            color: white;
        }
        .hero-box-red {
            background: linear-gradient(135deg, #dc2626, #ef4444);
            color: white;
        }
        .hero-box-green {
            background: linear-gradient(135deg, #16a34a, #22c55e);
            color: white;
        }
        .hero-box-youth {
            height: 90px;
        }
        @media (max-width: 768px) {
            .hero-box {
                width: 80px;
                height: 60px;
                font-size: 0.75rem;
            }
            .hero-box-youth {
                height: 70px;
            }
        }
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 50%;
            top: 50%;
            transform: translate(-50%, -50%);
            background: white;
            border: 2px solid #e5e7eb;
            border-radius: 8px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.2);
            padding: 1rem;
            animation: riseUp 0.3s ease-out;
            max-width: 250px;
            text-align: center;
        }
        .modal.active {
            display: block;
        }
        @keyframes riseUp {
            0% { transform: translate(-50%, 20px); opacity: 0; }
            100% { transform: translate(-50%, -50%); opacity: 1; }
        }
        .modal-arrow {
            position: absolute;
            width: 0;
            height: 0;
            border-left: 8px solid transparent;
            border-right: 8px solid transparent;
            border-bottom: 8px solid #e5e7eb;
            top: 100%;
            left: 50%;
            transform: translateX(-50%);
        }
        .modal-content {
            position: relative;
        }
        .modal-close {
            position: absolute;
            top: 0.25rem;
            right: 0.25rem;
            font-size: 1.5rem;
            cursor: pointer;
            color: #1f2937;
        }
        @media (max-width: 768px) {
            .logo-round {
                width: 32px;
                height: 32px;
            }
            .u-shaped-container {
                background: rgba(29, 78, 216, 0.2);
                border-top-left-radius: 16px;
                border-top-right-radius: 16px;
                border-bottom-left-radius: 16px;
                border-bottom-right-radius: 16px;
                order: 0;
            }
            .modal {
                max-width: 150px;
                font-size: 0.75rem;
            }
        }
        @media (min-width: 769px) {
            .logo-round {
                width: 40px;
                height: 40px;
            }
            .modal {
                max-width: 200px;
                font-size: 0.875rem;
            }
        }
        .nav-container {
            display: flex;
            align-items: center;
            gap: 1rem;
        }
        .desktop-nav {
            display: flex;
            gap: 1.5rem;
        }
        .desktop-nav a {
            color: #1f2937;
            font-weight: 500;
            font-size: 1rem;
            transition: color 0.3s ease;
        }
        .desktop-nav a:hover {
            color: #3b82f6;
        }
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
        }
        .dropdown-menu {
            display: none;
            position: absolute;
            top: 100%;
            right: 0;
            background: white;
            border: 1px solid #e5e7eb;
            border-radius: 8px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
            min-width: 200px;
            z-index: 1000;
        }
        .dropdown-menu.active {
            display: block;
        }
        .dropdown-menu a {
            display: block;
            padding: 0.75rem 1rem;
            color: #1d4ed8;
            font-weight: 500;
            font-size: 0.875rem;
            transition: background 0.3s ease, color 0.3s ease;
        }
        .dropdown-menu a:hover {
            background: #f1f5f9;
            color: #3b82f6;
        }
        .star-rating .star {
            color: #d1d5db;
            transition: color 0.2s ease;
        }
        .star-rating .star.filled {
            color: #1d4ed8;
        }
        #about-us {
            background: linear-gradient(135deg, #1d4ed8, #3b82f6);
            color: white;
            padding: 3rem 1.5rem;
            position: relative;
            overflow: hidden;
        }
        #about-us .shape-circle {
            position: absolute;
            width: 80px;
            height: 80px;
            background: rgba(255, 255, 255, 0.2);
            border-radius: 50%;
            opacity: 0.5;
        }
        #about-us .shape-circle:nth-child(1) {
            top: 10%;
            left: 5%;
        }
        #about-us .shape-circle:nth-child(2) {
            bottom: 15%;
            right: 10%;
        }
        #about-us h2 {
            font-size: 2.5rem;
            font-weight: 700;
            margin-bottom: 1.5rem;
            text-align: center;
        }
        #about-us p {
            max-width: 800px;
            margin: 0 auto 1.5rem;
            font-size: 1.1rem;
            line-height: 1.8;
            text-align: center;
        }
        #about-us .btn-primary {
            display: inline-block;
            padding: 0.75rem 2rem;
            border-radius: 9999px;
            font-weight: 600;
            text-align: center;
            background: white;
            color: #1d4ed8;
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }
        #about-us .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.2);
        }
        .form-box {
            background: white;
            border: 1px solid #e5e7eb;
            border-radius: 8px;
            padding: 1rem;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
            transition: border-color 0.3s ease, box-shadow 0.3s ease;
        }
        .form-box:hover, .form-box:focus-within {
            border-color: #3b82f6;
            box-shadow: 0 4px 12px rgba(59, 130, 246, 0.1);
        }
        .form-box input, .form-box textarea {
            width: 100%;
            border: none;
            outline: none;
            font-size: 1rem;
            color: #4b5563;
        }
        .form-box textarea {
            resize: vertical;
            min-height: 120px;
        }
        .form-box label {
            font-weight: 600;
            color: #1f2937;
            margin-bottom: 0.5rem;
            display: block;
        }
        .program-card {
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            cursor: pointer;
        }
        .program-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
        }
        .program-image {
            width: 100%;
            height: 120px;
            object-fit: cover;
            border-radius: 8px;
        }
        .review-program-image {
            width: 60px;
            height: 60px;
            object-fit: cover;
            border-radius: 8px;
            margin-right: 1rem;
        }
        .error-message-form, .success-message {
            display: none;
            padding: 0.5rem;
            border-radius: 4px;
            margin-top: 0.5rem;
            text-align: center;
        }
        .error-message-form {
            color: #991b1b;
            background: #fee2e2;
        }
        .success-message {
            color: #15803d;
            background: #dcfce7;
        }
        .contact-card {
            background: white;
            border-radius: 12px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }
        .contact-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 6px 20px rgba(0, 0, 0, 0.15);
        }
        /* New styles for stats charts */
        .stat-chart {
            width: 40px;
            height: 40px;
            margin: 0 auto;
        }
        .stat-chart circle {
            fill: none;
            stroke-width: 8;
            stroke-linecap: round;
            transform: rotate(-90deg);
            transform-origin: center;
        }
        .stat-chart .bg-circle {
            stroke: #e5e7eb;
        }
        .stat-chart .progress-circle {
            stroke: url(#gradient);
        }
        /* Animated volunteering feature */
        .volunteer-animation {
            display: flex;
            flex-direction: row;
            align-items: center;
            gap: 0.5rem;
            width: auto;
            height: 1.5rem;
            margin-right: 1rem;
        }
        .volunteer-icon {
            font-size: 1.5rem;
            color: #dc2626; /* Default color, overridden by specific rules */
            flex-shrink: 0;
        }
        .volunteer-icon:nth-child(1) { color: #dc2626; }
        .volunteer-icon:nth-child(2) { color: #ef4444; }
        .volunteer-icon:nth-child(3) { color: #22c55e; }
        /* Media query for mobile (max-width: 768px) */
        @media (max-width: 768px) {
            .volunteer-animation {
                gap: 0.4rem;
                height: 1.2rem;
                margin-right: 0.5rem;
            }
            .volunteer-icon {
                font-size: 1.2rem;
            }
        }
        /* Media query for tablet (min-width: 769px and max-width: 1024px) */
        @media (min-width: 769px) and (max-width: 1024px) {
            .volunteer-animation {
                gap: 0.5rem;
                height: 1.5rem;
                margin-right: 1rem;
            }
            .volunteer-icon {
                font-size: 1.5rem;
            }
        }
        @media (max-width: 768px) {
            .desktop-nav {
                display: none;
            }
            .dropdown {
                display: block;
            }
            .admin-signup-mobile {
                display: block !important;
            }
            .admin-signup-desktop {
                display: none !important;
            }
            .shape-circle-blue, .shape-circle-teal, .shape-ellipse {
                width: 30px;
                height: 30px;
                opacity: 0.4;
            }
            .shape-ellipse {
                width: 60px;
                height: 80px;
            }
            .program-img {
                width: 130px;
                height: 130px;
                margin: 0 auto;
            }
            .program-details {
                width: 100%;
                margin: 0.5rem 0;
                padding: 1rem;
                max-height: 50vh;
                overflow-y: auto;
                position: relative;
            }
            .application-form {
                width: 100%;
                margin: 0.5rem 0;
                padding: 1rem;
                max-height: 60vh;
                overflow-y: auto;
            }
            .hero-section {
                flex-direction: column;
                gap: 0.75rem;
                align-items: center;
                max-width: 100%;
                padding: 0;
                margin: 0 auto;
            }
            .hero-text {
                max-width: 100%;
                padding: 0.5rem;
                text-align: center;
                order: 1;
            }
            .hero-text h1 {
                font-size: 1.125rem;
                line-height: 1.5;
            }
            .hero-text p {
                font-size: 0.7rem;
                max-width: 100%;
                margin-bottom: 0.5rem;
            }
            .hero-text .btn-primary {
                padding: 0.375rem 0.75rem;
                font-size: 0.7rem;
                min-height: 36px;
                min-width: 36px;
                order: 2;
            }
            .hero-text .stats {
                margin-top: 0.75rem;
                gap: 0.5rem;
                flex-direction: row;
                justify-content: center;
                align-items: center;
                order: 1;
            }
            .hero-text .stats div {
                flex: 1;
                min-width: 80px;
                max-width: 100px;
            }
            .hero-text .stats div h3 {
                font-size: 0.9rem;
            }
            .hero-text .stats div p {
                font-size: 0.6rem;
            }
            .contact-section {
                flex-direction: column;
                gap: 1rem;
                padding: 1rem;
                max-width: 100%;
            }
            .reviews-container {
                flex-direction: column;
                gap: 1rem;
                padding: 1rem;
                max-width: 100%;
            }
            .btn-primary, .btn-secondary {
                padding: 0.375rem 0.75rem;
                font-size: 0.8rem;
                min-height: 36px;
                min-width: 36px;
            }
            .review-program-image {
                width: 36px;
                height: 36px;
                margin-right: 0.5rem;
            }
            .contact-img {
                max-width: 250px;
                margin: 0 auto;
            }
            .form-group input,
            .form-group select,
            .form-group textarea {
                font-size: 0.9rem;
                padding: 0.5rem;
            }
            .form-row {
                flex-direction: column;
                gap: 0.75rem;
            }
            .btn-submit {
                padding: 0.5rem 1rem;
                font-size: 0.9rem;
            }
            .stat-chart {
                width: 30px;
                height: 30px;
            }
            .volunteer-animation {
                width: 32px;
                height: 32px;
                margin-right: 0.5rem;
            }
            .volunteer-icon {
                font-size: 1.2rem;
            }
        }
        @media (min-width: 769px) and (max-width: 1024px) {
            .dropdown {
                display: none;
            }
            .admin-signup-mobile {
                display: none !important;
            }
            .admin-signup-desktop {
                display: block !important;
            }
            .shape-circle-blue {
                width: 40px;
                height: 40px;
            }
            .shape-circle-teal {
                width: 60px;
                height: 60px;
            }
            .shape-ellipse {
                width: 100px;
                height: 120px;
            }
            .program-img {
                width: 160px;
                height: 160px;
                margin: 0 auto;
            }
            .program-details {
                width: 90%;
                max-width: 350px;
                padding: 1.25rem;
                margin: 0.75rem auto;
                position: relative;
                max-height: 60vh;
                overflow-y: auto;
            }
            .application-form {
                width: 90%;
                padding: 1.25rem;
                margin: 0.75rem auto;
                max-height: 70vh;
                overflow-y: auto;
            }
            .hero-section {
                flex-direction: row;
                gap: 1rem;
                align-items: center;
                max-width: 90%;
                margin: 0 auto;
                padding: 0;
            }
            .hero-text {
                flex: 1;
                max-width: 50%;
                padding: 1rem;
            }
            .hero-text h1 {
                font-size: 1.375rem;
                line-height: 1.5;
            }
            .hero-text p {
                font-size: 0.85rem;
                max-width: 100%;
                margin-bottom: 0.75rem;
            }
            .hero-text .btn-primary {
                padding: 0.5rem 1rem;
                font-size: 0.85rem;
                min-height: 40px;
                min-width: 40px;
            }
            .hero-text .stats {
                margin-top: 1rem;
                gap: 0.5rem;
                flex-wrap: wrap;
            }
            .hero-text .stats div {
                min-width: 100px;
            }
            .hero-text .stats div h3 {
                font-size: 1.125rem;
            }
            .hero-text .stats div p {
                font-size: 0.7rem;
            }
            .contact-section {
                flex-direction: column;
                gap: 1.5rem;
                max-width: 90%;
                padding: 1.5rem;
                margin: 0 auto;
            }
            .reviews-container {
                flex-direction: row;
                flex-wrap: wrap;
                gap: 1.5rem;
                max-width: 90%;
                padding: 1.5rem;
                margin: 0 auto;
            }
            .btn-primary, .btn-secondary {
                padding: 0.5rem 1.25rem;
                font-size: 0.9rem;
                min-height: 40px;
                min-width: 40px;
            }
            .form-group input,
            .form-group select,
            .form-group textarea {
                font-size: 0.95rem;
                padding: 0.6rem;
            }
            .form-row {
                flex-direction: row;
                gap: 1rem;
            }
            .btn-submit {
                padding: 0.6rem 1.5rem;
                font-size: 0.95rem;
            }
            .volunteer-animation {
                width: 40px;
                height: 40px;
                margin-right: 1rem;
            }
            .volunteer-icon {
                font-size: 1.5rem;
            }
        }
        @media (min-width: 1025px) {
            .dropdown {
                display: none;
            }
            .admin-signup-mobile {
                display: none !important;
            }
            .admin-signup-desktop {
                display: block !important;
            }
            .contact-section {
                flex-direction: column;
                max-width: 1000px;
                gap: 2rem;
                padding: 3rem;
                margin: 0 auto;
            }
            .reviews-container {
                max-width: 1000px;
                gap: 3rem;
                padding: 3rem;
            }
            .volunteer-animation {
                width: 40px;
                height: 40px;
                margin-right: 1rem;
            }
            .volunteer-icon {
                font-size: 1.5rem;
            }
        }
        /* Carousel styles */
        .carousel-container {
            position: relative;
            overflow: hidden;
            width: 100%;
        }
        .carousel {
            display: flex;
            transition: transform 0.5s ease-in-out;
        }
        .carousel-item {
            flex: 0 0 25%;
            padding: 1rem;
            box-sizing: border-box;
        }
        @media (max-width: 768px) {
            .carousel-item {
                flex: 0 0 50%;
            }
        }
        @media (max-width: 480px) {
            .carousel-item {
                flex: 0 0 100%;
            }
        }
        .carousel-controls {
            position: absolute;
            top: 50%;
            width: 100%;
            display: flex;
            justify-content: space-between;
            transform: translateY(-50%);
        }
        .carousel-control {
            background: rgba(0, 0, 0, 0.5);
            color: white;
            border: none;
            padding: 0.5rem 1rem;
            cursor: pointer;
            font-size: 1.5rem;
            border-radius: 50%;
            transition: background 0.3s ease;
        }
        .carousel-control:hover {
            background: rgba(0, 0, 0, 0.8);
        }
    </style>
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            // Counting animation for stats
            const stats = [
                { element: document.querySelector('.stats div:nth-child(1) h3'), target: 400 },
                { element: document.querySelector('.stats div:nth-child(2) h3'), target: 500 },
                { element: document.querySelector('.stats div:nth-child(3) h3'), target: 97 }
            ];

            stats.forEach(stat => {
                let start = 0;
                const duration = 2000; // 2 seconds
                const increment = stat.target / (duration / 16); // Assuming 60fps (16ms per frame)
                const updateCount = () => {
                    start += increment;
                    if (start < stat.target) {
                        stat.element.textContent = Math.floor(start) + '+';
                        requestAnimationFrame(updateCount);
                    } else {
                        stat.element.textContent = stat.target + '+';
                    }
                };
                requestAnimationFrame(updateCount);
            });

            // Modal functionality
            const boxes = document.querySelectorAll('.hero-box');
            const modals = document.querySelectorAll('.modal');

            boxes.forEach(box => {
                const modal = document.getElementById(box.getAttribute('data-modal'));
                if (modal) {
                    box.addEventListener('click', () => {
                        // Hide all modals
                        modals.forEach(m => m.classList.remove('active'));

                        const rect = box.getBoundingClientRect();
                        const scrollTop = window.pageYOffset || document.documentElement.scrollTop;
                        const centerX = window.innerWidth / 2;
                        const centerY = window.innerHeight / 2;

                        modal.style.left = `${centerX - modal.offsetWidth / 2}px`;
                        modal.style.top = `${centerY - modal.offsetHeight / 2 + scrollTop}px`;

                        // Position arrow based on box location
                        const arrow = modal.querySelector('.modal-arrow');
                        const arrowOffset = (rect.left + rect.width / 2 - centerX) / 10; // Scale factor for arrow offset
                        arrow.style.left = `50%`;
                        arrow.style.transform = `translateX(${arrowOffset}px)`;
                        modal.classList.add('active');
                    });
                }
            });

            const closeButtons = document.querySelectorAll('.modal-close');
            closeButtons.forEach(button => {
                button.addEventListener('click', () => {
                    const modal = button.closest('.modal');
                    if (modal) {
                        modal.classList.remove('active');
                    }
                });
            });

            // Close modal when clicking outside
            window.addEventListener('click', (event) => {
                modals.forEach(modal => {
                    if (event.target === modal) {
                        modal.classList.remove('active');
                    }
                });
            });
        });
    </script>
</head>
<body>
    <!-- Navigation Bar -->
    <nav class="bg-white shadow-md p-4 md:p-6 flex justify-between items-center sticky top-0 z-50">
        <div class="flex items-center">
            <img src="images/wema.jpeg" alt="VolunteerHub Wema Logo" class="h-8 md:h-10 logo-round mr-2">
            <div class="volunteer-animation">
                <i class="fas fa-heart volunteer-icon"></i>
                <i class="fas fa-graduation-cap volunteer-icon"></i>
                <i class="fas fa-hands-helping volunteer-icon"></i>
            </div>
        </div>
        <div class="nav-container">
            <ul class="desktop-nav flex space-x-6 md:space-x-8">
                <li><a href="index.php" class="text-gray-600 nav-link font-semibold text-sm md:text-base" aria-label="Navigate to Home">Home</a></li>
                <li><a href="#programs" class="text-gray-600 nav-link font-semibold text-sm md:text-base" aria-label="Navigate to Programs">Programs</a></li>
                <li><a href="#volunteering" class="text-gray-600 nav-link font-semibold text-sm md:text-base" aria-label="Navigate to Volunteering">Volunteering</a></li>
                <li><a href="user_reviews.php" class="text-gray-600 nav-link font-semibold text-sm md:text-base" aria-label="Navigate to Reviews">Reviews</a></li>
                <li><a href="#about-us" class="text-gray-600 nav-link font-semibold text-sm md:text-base" aria-label="Navigate to About Us">About Us</a></li>
                <li><a href="#contact" class="text-gray-600 nav-link font-semibold text-sm md:text-base" aria-label="Navigate to Contact">Contact</a></li>
            </ul>
            <div class="dropdown">
                <button class="dropdown-toggle" aria-label="Toggle navigation menu">
                    <i class="fas fa-bars"></i>
                </button>
                <div class="dropdown-menu">
                    <a href="index.php" aria-label="Navigate to Home">Home</a>
                    <a href="#programs" aria-label="Navigate to Programs">Programs</a>
                    <a href="#volunteering" aria-label="Navigate to Volunteering">Volunteering</a>
                    <a href="user_reviews.php" aria-label="Navigate to Reviews">Reviews</a>
                    <a href="#about-us" aria-label="Navigate to About Us">About Us</a>
                    <a href="#contact" aria-label="Navigate to Contact">Contact</a>
                    <a href="admin_signup.php" class="admin-signup-mobile btn-primary text-white px-6 py-2 rounded-full font-semibold text-base hidden">Admin Sign Up</a>
                </div>
            </div>
        </div>
        <a href="admin_signup.php" class="admin-signup-desktop btn-primary text-white px-4 py-2 md:px-6 md:py-3 rounded-full font-semibold text-sm md:text-base">Admin Sign Up</a>
    </nav>

    <!-- Hero Section -->
    <section class="bg-white py-0 md:-py-4 flex hero-section items-center justify-center relative overflow-hidden">
        <div class="shape-circle-blue top-2 right-4"></div>
        <div class="shape-circle-teal bottom-4 right-8"></div>
        <div class="shape-ellipse top-6 right-16"></div>
        <div class="shape-ellipse bottom-4 right-4"></div>
        <div class="hero-text p-3 md:p-6 z-10 fade-in">
            <div class="u-shaped-container">
                <h1 class="text-xl md:text-2xl lg:text-5xl font-extrabold text-gray-800 mb-3 md:mb-4 leading-tight">Make a Difference with Wema Volunteering</h1>
                <p class="text-xs md:text-sm lg:text-lg text-gray-600 mb-3 md:mb-4">Join our community of volunteers to create positive impact through diverse programs, from healthcare to youth initiatives.</p>
                <div class="flex flex-wrap justify-center gap-4 mb-6">
                    <div class="hero-box hero-box-blue" data-modal="modal-healthcare">
                        <p>❤️ Healthcare</p>
                    </div>
                    <div class="hero-box hero-box-red hero-box-youth" data-modal="modal-youth">
                        <p>🎓 Youth Initiatives</p>
                    </div>
                    <div class="hero-box hero-box-green" data-modal="modal-community">
                        <p>👥 Community Support</p>
                    </div>
                </div>
                <div class="flex flex-wrap justify-center stats gap-1.5 md:gap-3 lg:gap-6 mb-6">
                    <div class="text-center">
                        <svg class="stat-chart" viewBox="0 0 36 36">
                            <defs>
                                <linearGradient id="gradient" x1="0%" y1="0%" x2="100%" y2="100%">
                                    <stop offset="0%" style="stop-color:#1d4ed8;stop-opacity:1" />
                                    <stop offset="100%" style="stop-color:#3b82f6;stop-opacity:1" />
                                </linearGradient>
                            </defs>
                            <circle class="bg-circle" cx="18" cy="18" r="16" />
                            <circle class="progress-circle" cx="18" cy="18" r="16" stroke-dasharray="80, 100" />
                        </svg>
                        <h3 class="text-lg md:text-xl lg:text-3xl font-bold text-gray-800 mt-1">0+</h3>
                        <p class="text-[0.65rem] md:text-xs lg:text-sm text-gray-600">Active Volunteers</p>
                    </div>
                    <div class="text-center">
                        <svg class="stat-chart" viewBox="0 0 36 36">
                            <circle class="bg-circle" cx="18" cy="18" r="16" />
                            <circle class="progress-circle" cx="18" cy="18" r="16" stroke-dasharray="90, 100" />
                        </svg>
                        <h3 class="text-lg md:text-xl lg:text-3xl font-bold text-gray-800 mt-1">0+</h3>
                        <p class="text-[0.65rem] md:text-xs lg:text-sm text-gray-600">Communities Served</p>
                    </div>
                    <div class="text-center">
                        <svg class="stat-chart" viewBox="0 0 36 36">
                            <circle class="bg-circle" cx="18" cy="18" r="16" />
                            <circle class="progress-circle" cx="18" cy="18" r="16" stroke-dasharray="97, 100" />
                        </svg>
                        <h3 class="text-lg md:text-xl lg:text-3xl font-bold text-gray-800 mt-1">0%</h3>
                        <p class="text-[0.65rem] md:text-xs lg:text-sm text-gray-600">Volunteer Satisfaction</p>
                    </div>
                </div>
                <a href="programs.php" class="btn-primary text-white px-3 py-1.5 md:px-4 md:py-2 lg:px-8 lg:py-4 rounded-full font-semibold text-xs md:text-sm lg:text-base mt-4">Get Involved</a>
            </div>
        </div>
    </section>

    <!-- Modals -->
    <div id="modal-healthcare" class="modal">
        <div class="modal-arrow" style="left: 33.33%;"></div>
        <div class="modal-content">
            <span class="modal-close">×</span>
            <p>Join us to support medical outreach and patient care initiatives.</p>
        </div>
    </div>
    <div id="modal-youth" class="modal">
        <div class="modal-arrow" style="left: 50%;"></div>
        <div class="modal-content">
            <span class="modal-close">×</span>
            <p>Empower the next generation through education and mentorship programs.</p>
        </div>
    </div>
    <div id="modal-community" class="modal">
        <div class="modal-arrow" style="left: 66.67%;"></div>
        <div class="modal-content">
            <span class="modal-close">×</span>
            <p>Help strengthen communities with local volunteering opportunities.</p>
        </div>
    </div>

    <!-- Programs Section -->
    <section id="programs" class="bg-gray-50 py-12 md:py-20 relative">
        <div class="text-center mb-12 md:mb-16 fade-in">
            <h2 class="text-2xl md:text-4xl font-bold text-gray-800">Our Volunteering Programs</h2>
            <p class="text-gray-600 mt-4 max-w-3xl mx-auto text-base md:text-lg">Click a program to explore how you can contribute to meaningful causes.</p>
        </div>
        <div class="relative max-w-5xl mx-auto px-4 md:px-6">
            <div class="grid grid-cols-2 gap-4 md:gap-6 md:grid-cols-2 lg:flex lg:flex-row lg:flex-wrap lg:gap-8 justify-center">
                <?php foreach (array_slice($programs, 0, 4) as $index => $program): ?>
                    <div class="text-center">
                        <img src="<?php echo htmlspecialchars($program['image_url']); ?>" alt="<?php echo htmlspecialchars($program['title']); ?>" class="program-img mx-auto" data-program="program-<?php echo $program['id']; ?>" role="button" tabindex="0">
                        <p class="text-gray-800 font-semibold text-sm md:text-base mt-2"><?php echo htmlspecialchars($program['title']); ?></p>
                    </div>
                <?php endforeach; ?>
            </div>
            <?php foreach ($programs as $program): ?>
                <div id="program-<?php echo $program['id']; ?>-details" class="program-details">
                    <h3 class="text-lg md:text-xl font-semibold text-gray-800 mb-2"><?php echo htmlspecialchars($program['title']); ?></h3>
                    <p class="text-gray-600 text-sm md:text-base mb-4"><?php echo htmlspecialchars($program['description']); ?></p>
                    <div class="flex flex-col md:flex-row gap-2">
                        <button class="apply-btn btn-primary text-white px-6 py-2 rounded-full font-semibold text-sm text-center" data-program-id="<?php echo $program['id']; ?>">Join Program</button>
                        <a href="programs.php" class="btn-primary text-white px-6 py-2 rounded-full font-semibold text-sm text-center">View More Programs</a>
                    </div>
                </div>
            <?php endforeach; ?>
            <?php if (count($programs) > 4): ?>
                <div class="text-center mt-8">
                    <a href="programs.php" class="btn-primary text-white px-6 py-3 rounded-full font-semibold text-sm md:text-base">View More</a>
                </div>
            <?php endif; ?>
            <div id="application-form" class="application-form">
                <?php if (!empty($error_message)): ?>
                    <div class="error-message"><?php echo htmlspecialchars($error_message); ?></div>
                <?php endif; ?>
                <form method="POST" action="" enctype="multipart/form-data">
                    <h3 class="text-lg font-semibold text-gray-800 mb-4">Personal Information</h3>
                    <div class="form-row">
                        <div class="form-group">
                            <label for="first_name">First Name <span class="text-red-500">*</span></label>
                            <input type="text" id="first_name" name="first_name" required placeholder="Enter your first name" maxlength="50">
                        </div>
                        <div class="form-group">
                            <label for="last_name">Last Name <span class="text-red-500">*</span></label>
                            <input type="text" id="last_name" name="last_name" required placeholder="Enter your last name" maxlength="50">
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="birth_date">Birth Date <span class="text-red-500">*</span></label>
                        <input type="date" id="birth_date" name="birth_date" required>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label for="email">Email Address <span class="text-red-500">*</span></label>
                            <input type="email" id="email" name="email" required placeholder="Enter your email address" maxlength="100">
                        </div>
                        <div class="form-group">
                            <label for="phone">Phone Number <span class="text-red-500">*</span></label>
                            <input type="text" id="phone" name="phone" required placeholder="Enter your phone number" maxlength="20">
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="gender">Gender <span class="text-red-500">*</span></label>
                        <select id="gender" name="gender" required>
                            <option value="">Select</option>
                            <option value="F">Female</option>
                            <option value="M">Male</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="nationality">Nationality <span class="text-red-500">*</span></label>
                        <input type="text" id="nationality" name="nationality" required placeholder="Enter your nationality" maxlength="50">
                    </div>
                    <h3 class="text-lg font-semibold text-gray-800 mb-4 mt-6">Address</h3>
                    <div class="form-group">
                        <label for="address">Address <span class="text-red-500">*</span></label>
                        <input type="text" id="address" name="address" required placeholder="Enter your address" maxlength="255">
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label for="city">City <span class="text-red-500">*</span></label>
                            <input type="text" id="city" name="city" required placeholder="Enter your city" maxlength="50">
                        </div>
                        <div class="form-group">
                            <label for="state">State/Province <span class="text-red-500">*</span></label>
                            <input type="text" id="state" name="state" required placeholder="Enter your state" maxlength="50">
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="postal_code">Postal Code <span class="text-red-500">*</span></label>
                        <input type="text" id="postal_code" name="postal_code" required placeholder="Enter your postal code" maxlength="20">
                    </div>
                    <h3 class="text-lg font-semibold text-gray-800 mb-4 mt-6">Program Details</h3>
                    <div class="form-group">
                        <label for="program_id">Program <span class="text-red-500">*</span></label>
                        <select id="program_id" name="program_id" required>
                            <option value="">Select a Program</option>
                            <?php foreach ($programs as $program): ?>
                                <option value="<?php echo $program['id']; ?>"><?php echo htmlspecialchars($program['title']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label for="start_date">Start Date <span class="text-red-500">*</span></label>
                            <input type="date" id="start_date" name="start_date" required>
                        </div>
                        <div class="form-group">
                            <label for="end_date">End Date <span class="text-red-500">*</span></label>
                            <input type="date" id="end_date" name="end_date" required>
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="days">Number of Days <span class="text-red-500">*</span></label>
                        <input type="number" id="days" name="days" required placeholder="Enter number of days" min="1">
                    </div>
                    <h3 class="text-lg font-semibold text-gray-800 mb-4 mt-6">Documents</h3>
                    <div class="form-group">
                        <label for="cv_resume">CV/Resume (PDF, DOC, DOCX, max 5MB) <span class="text-red-500">*</span></label>
                        <input type="file" id="cv_resume" name="cv_resume" accept=".pdf,.doc,.docx" required>
                    </div>
                    <div class="form-group">
                        <label for="cover_letter">Cover Letter (PDF, DOC, DOCX, max 5MB) <span class="text-red-500">*</span></label>
                        <input type="file" id="cover_letter" name="cover_letter" accept=".pdf,.doc,.docx" required>
                    </div>
                    <div class="form-group">
                        <label for="recommendation">Recommendation Letter (PDF, DOC, DOCX, max 5MB) <span class="text-red-500">*</span></label>
                        <input type="file" id="recommendation" name="recommendation" accept=".pdf,.doc,.docx" required>
                    </div>
                    <div class="form-group">
                        <label for="questionnaire">Questionnaire <span class="text-red-500">*</span></label>
                        <select id="questionnaire" name="questionnaire" required>
                            <option value="">Select</option>
                            <option value="Received">Received</option>
                            <option value="Not Received">Not Received</option>
                        </select>
                    </div>
                    <button type="submit" name="submit_application" class="btn-submit">Submit Application</button>
                </form>
            </div>
        </div>
    </section>

    <!-- Volunteering Section -->
    <section id="volunteering" class="bg-gradient-to-b from-blue-50 to-gray-50 py-12 md:py-20 relative overflow-hidden">
        <div class="shape-circle-blue opacity-20 top-10 left-10"></div>
        <div class="shape-circle-teal opacity-20 bottom-10 right-20"></div>
        <div class="shape-ellipse opacity-10 top-20 left-40"></div>
        <div class="shape-ellipse opacity-10 bottom-10 right-10"></div>
        <div class="text-center mb-12 md:mb-16 fade-in">
            <h2 class="text-3xl md:text-5xl font-extrabold text-gray-900 mb-4 animate-slide-in">Why Volunteer with Us?</h2>
            <p class="text-gray-700 mt-4 max-w-3xl mx-auto text-base md:text-lg leading-relaxed">Discover the impact of volunteering and join a community dedicated to positive change.</p>
        </div>
        <div class="max-w-5xl mx-auto px-4 md:px-6">
            <div class="grid gap-6 md:grid-cols-2 lg:grid-cols-3">
                <div class="volunteer-card bg-white rounded-2xl shadow-lg p-6 border-2 border-blue-400 hover:border-blue-500 transform transition-all duration-300 hover:shadow-xl hover:scale-105">
                    <div class="flex items-center mb-4">
                        <i class="fas fa-users text-2xl text-blue-600 mr-4"></i>
                        <h3 class="text-lg md:text-xl font-semibold text-gray-900 mb-2">Community Impact</h3>
                    </div>
                    <p class="text-gray-600 text-sm md:text-base leading-relaxed">Your efforts directly contribute to improving lives and fostering community resilience.</p>
                </div>
                <div class="volunteer-card bg-white rounded-2xl shadow-lg p-6 border-2 border-blue-400 hover:border-blue-500 transform transition-all duration-300 hover:shadow-xl hover:scale-105">
                    <div class="flex items-center mb-4">
                        <i class="fas fa-graduation-cap text-2xl text-blue-600 mr-4"></i>
                        <h3 class="text-lg md:text-xl font-semibold text-gray-900 mb-2">Personal Growth</h3>
                    </div>
                    <p class="text-gray-600 text-sm md:text-base leading-relaxed">Develop new skills, gain valuable experiences, and grow as a leader through volunteering.</p>
                </div>
                <div class="volunteer-card bg-white rounded-2xl shadow-lg p-6 border-2 border-blue-400 hover:border-blue-500 transform transition-all duration-300 hover:shadow-xl hover:scale-105">
                    <div class="flex items-center mb-4">
                        <i class="fas fa-globe text-2xl text-blue-600 mr-4"></i>
                        <h3 class="text-lg md:text-xl font-semibold text-gray-900 mb-2">Global Network</h3>
                    </div>
                    <p class="text-gray-600 text-sm md:text-base leading-relaxed">Connect with volunteers worldwide and build lasting relationships that inspire change.</p>
                </div>
            </div>
            <div class="text-center mt-8 flex justify-center gap-4">
                <a href="programs.php" class="btn-primary text-white px-6 py-3 rounded-full font-semibold text-sm md:text-base bg-blue-700 hover:bg-blue-800 border-2 border-blue-500 transition-all duration-300 transform hover:scale-105">Explore Opportunities</a>
                <a href="chat.php" class="btn-primary text-white px-6 py-3 rounded-full font-semibold text-sm md:text-base bg-blue-700 hover:bg-blue-800 border-2 border-blue-500 transition-all duration-300 transform hover:scale-105">Ask Questions</a>
                <a href="questionnaire.php" class="btn-primary text-white px-6 py-3 rounded-full font-semibold text-sm md:text-base bg-blue-700 hover:bg-blue-800 border-2 border-blue-500 transition-all duration-300 transform hover:scale-105">Questionnaire</a>
            </div>
        </div>
    </section>
    
    <!-- Reviews Section -->
    <section id="reviews" class="bg-gradient-to-b from-blue-50 to-gray-50 py-12 md:py-20 relative overflow-hidden">
        <div class="shape-circle-blue opacity-20 top-10 left-10"></div>
        <div class="shape-circle-teal opacity-20 bottom-10 right-20"></div>
        <div class="shape-ellipse opacity-10 top-20 left-40"></div>
        <div class="shape-ellipse opacity-10 bottom-10 right-10"></div>
        <div class="max-w-5xl mx-auto px-4 md:px-6">
            <div class="text-center mb-12 md:mb-16 fade-in">
                <h2 class="text-3xl md:text-5xl font-extrabold text-gray-900 mb-4 animate-slide-in">What Our Volunteers Say</h2>
                <p class="text-gray-700 mt-4 max-w-3xl mx-auto text-base md:text-lg leading-relaxed">Read reviews from our community and share your own experience with VolunteerHub.</p>
            </div>
            <div class="reviews-container bg-white rounded-3xl shadow-2xl p-8 md:p-12 flex flex-col md:flex-row gap-6 md:gap-8 transform transition-all duration-500 hover:shadow-3xl">
                <div class="w-full md:w-1/2">
                    <div id="review-grid" class="grid gap-6">
                        <?php if (count($reviews) > 0): ?>
                            <?php foreach ($reviews as $index => $review): ?>
                                <div class="review-card bg-gray-50 rounded-2xl shadow-lg p-6 border-2 border-blue-400 hover:border-blue-500 transform transition-all duration-300 hover:scale-105 hover:shadow-xl overflow-hidden">
                                    <div class="flex items-center mb-4">
                                        <div class="star-rating flex space-x-1">
                                            <?php for ($i = 1; $i <= 5; $i++): ?>
                                                <span class="star text-xl <?php echo $i <= $review['rating'] ? 'filled text-blue-700' : 'text-gray-300'; ?>">★</span>
                                            <?php endfor; ?>
                                        </div>
                                    </div>
                                    <?php if (!empty($review['program_id'])): ?>
                                        <div class="flex items-center mb-2">
                                            <img src="<?php echo htmlspecialchars($review['program_image']); ?>" alt="<?php echo htmlspecialchars($review['program_title']); ?>" class="w-12 h-12 object-cover rounded-full mr-3 border-2 border-blue-100">
                                            <p class="text-gray-800 font-semibold text-sm truncate"><?php echo htmlspecialchars($review['program_title']); ?></p>
                                        </div>
                                    <?php endif; ?>
                                    <p class="text-gray-600 text-sm md:text-base leading-relaxed line-clamp-3"><?php echo htmlspecialchars($review['comment']); ?></p>
                                    <p class="text-sm text-gray-500 truncate"><?php echo htmlspecialchars($review['name']); ?> - <?php echo htmlspecialchars(date('F j, Y', strtotime($review['created_at']))); ?></p>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <p id="no-reviews" class="text-gray-600 text-center text-base md:text-lg">No reviews yet. Be the first to share your experience!</p>
                        <?php endif; ?>
                    </div>
                    <div class="text-center mt-6">
                        <a href="user_reviews.php" class="btn-primary text-white px-6 py-3 rounded-full font-semibold text-sm md:text-base bg-blue-700 hover:bg-blue-800 border-2 border-blue-500 transition-all duration-300 transform hover:scale-105">View More Reviews</a>
                    </div>
                </div>
                <div class="w-full md:w-1/2">
                    <div class="profile-container bg-gray-50 rounded-2xl shadow-lg p-6 border-2 border-blue-400 hover:border-blue-500 transform transition-all duration-300 hover:shadow-xl">
                        <h3 class="text-lg md:text-xl font-semibold text-gray-900 mb-4">Share Your Experience</h3>
                        <div id="errorMessageReview" class="error-message-form text-red-600 text-sm mb-4"></div>
                        <form id="reviewForm" class="space-y-6">
                            <div class="form-box">
                                <label for="name" class="block text-sm font-medium text-gray-700">Your Name</label>
                                <input type="text" id="name" name="name" required class="mt-1 block w-full bg-white border border-gray-300 rounded-lg p-2 text-sm md:text-base focus:outline-none focus:ring-2 focus:ring-blue-500" placeholder="Enter your name">
                            </div>
                            <div class="form-box">
                                <label for="rating" class="block text-sm font-medium text-gray-700">Rating</label>
                                <div class="star-rating flex space-x-1 mt-1">
                                    <?php for ($i = 1; $i <= 5; $i++): ?>
                                        <input type="radio" name="rating" id="star<?php echo $i; ?>" value="<?php echo $i; ?>" required class="hidden">
                                        <label for="star<?php echo $i; ?>" class="star cursor-pointer text-2xl" data-value="<?php echo $i; ?>">★</label>
                                    <?php endfor; ?>
                                </div>
                            </div>
                            <div class="form-box">
                                <label for="comment" class="block text-sm font-medium text-gray-700">Comment</label>
                                <textarea id="comment" name="comment" rows="4" required class="mt-1 block w-full bg-white border border-gray-300 rounded-lg p-2 text-sm md:text-base focus:outline-none focus:ring-2 focus:ring-blue-500" placeholder="Write your review here..."></textarea>
                            </div>
                            <div class="form-box">
                                <label class="block text-sm font-medium text-gray-700">Program (Optional)</label>
                                <button type="button" id="selectProgramBtn" class="btn-primary text-white px-4 py-2 rounded-md mt-1 w-full sm:w-auto bg-blue-700 hover:bg-blue-800 border-2 border-blue-500 transition-all duration-300">Select Program</button>
                                <input type="hidden" id="program_id" name="program_id">
                                <p id="selectedProgram" class="text-sm text-gray-600 mt-2"></p>
                            </div>
                            <button type="submit" class="btn-primary text-white px-6 py-3 rounded-full font-semibold text-sm md:text-base w-full sm:w-auto bg-blue-700 hover:bg-blue-800 border-2 border-blue-500 transition-all duration-300 transform hover:scale-105">Submit Review</button>
                        </form>
                    </div>
                </div>
            </div>
            <!-- Program Selection Modal -->
            <div id="programModal" class="modal" style="max-width: 400px; max-height: 80vh; overflow-y: auto;">
                <div class="modal-content bg-white rounded-2xl shadow-lg p-6 mx-auto">
                    <span class="modal-close text-2xl font-bold text-gray-700 cursor-pointer">×</span>
                    <h2 class="text-xl md:text-2xl font-semibold text-gray-900 mb-4">Select a Program</h2>
                    <div class="flex flex-col gap-4">
                        <?php foreach ($programs as $program): ?>
                            <div class="program-card bg-gray-50 rounded-lg shadow-md p-4 border-2 border-blue-400 hover:border-blue-500 transform transition-all duration-300 hover:scale-105 hover:shadow-xl cursor-pointer" data-program-id="<?php echo $program['id']; ?>" data-program-title="<?php echo htmlspecialchars($program['title']); ?>">
                                <img src="<?php echo htmlspecialchars($program['image_url']); ?>" alt="<?php echo htmlspecialchars($program['title']); ?>" class="program-image w-full h-48 object-cover rounded-lg mb-2">
                                <p class="text-gray-800 font-semibold text-sm text-center truncate"><?php echo htmlspecialchars($program['title']); ?></p>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- About Us Section -->
    <section id="about-us" class="bg-gradient-to-b from-blue-50 to-gray-50 py-12 md:py-20 relative overflow-hidden">
        <div class="shape-circle-blue opacity-20 top-10 left-10"></div>
        <div class="shape-circle-teal opacity-20 bottom-10 right-20"></div>
        <div class="shape-ellipse opacity-10 top-20 left-40"></div>
        <div class="shape-ellipse opacity-10 bottom-10 right-10"></div>
        <div class="max-w-5xl mx-auto px-4 md:px-6 bg-white rounded-3xl shadow-2xl p-8 md:p-12 transform transition-all duration-500 hover:shadow-3xl">
            <h2 class="text-3xl md:text-5xl font-extrabold text-gray-900 mb-6 text-center animate-slide-in">Who We Are</h2>
            <p class="text-base md:text-lg text-gray-700 mb-4 leading-relaxed text-center">VolunteerHub is dedicated to connecting passionate individuals with opportunities to serve communities worldwide. Founded on the belief that every act of volunteering counts, we partner with trusted organizations to deliver impactful programs.</p>
            <p class="text-base md:text-lg text-gray-700 mb-6 leading-relaxed text-center">Our team is committed professionals who support volunteers every step of the way, ensuring meaningful experiences that drive change.</p>
            <div class="text-center">
                <a href="programs.php" class="btn-primary text-white px-8 py-4 rounded-full font-semibold text-base md:text-lg bg-blue-700 hover:bg-blue-800 border-2 border-blue-500 transition-all duration-300 transform hover:scale-105">Join Our Mission</a>
            </div>
        </div>
    </section>

    <section class="bg-[#1f2a44] py-12 md:py-20 relative">
        <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
        <style>
            .container {
                display: flex;
                max-width: 1200px;
                margin: 50px auto;
                padding: 20px;
                position: relative;
            }
            .vertical-line {
                position: absolute;
                left: 0;
                top: 0;
                bottom: 0;
                width: 4px;
                background-color: #3b82f6; /* Blue line */
                height: 100%;
            }
            .header {
                font-size: 2.5em;
                font-weight: bold;
                color: #3b82f6; /* Blue text */
                margin-left: 20px;
                line-height: 1.2;
            }
            .content {
                margin-left: 40px;
                flex: 1;
            }
            .what-we-do {
                margin-top: 20px;
            }
            .what-we-do h3 {
                font-size: 1.5em;
                color: #3b82f6; /* Blue header */
                margin-bottom: 10px;
            }
            .what-we-do-item {
                display: flex;
                align-items: center;
                margin-bottom: 15px;
            }
            .what-we-do-item .icon {
                width: 30px;
                height: 30px;
                color: #3b82f6; /* Blue icon color */
                margin-right: 10px;
                display: flex;
                align-items: center;
                justify-content: center;
                font-size: 1.2em;
            }
            .what-we-do-item .text {
                font-size: 1em;
                color: #d3d3d3; /* Light gray text */
            }
            .button {
                display: inline-block;
                margin-top: 20px;
                padding: 10px 20px;
                background-color: #3b82f6; /* Blue button */
                color: #ffffff;
                text-decoration: none;
                border-radius: 5px;
                font-weight: bold;
            }
            @media (max-width: 768px) {
                .container {
                    flex-direction: column;
                    align-items: flex-start;
                }
                .vertical-line {
                    left: 20px;
                    top: 0;
                    height: auto;
                    width: 4px;
                    position: absolute;
                }
                .header {
                    margin-left: 30px;
                    margin-bottom: 20px;
                }
                .content {
                    margin-left: 30px;
                    width: 100%;
                }
                .what-we-do {
                    margin-top: 40px; /* Space below header */
                }
                .what-we-do-item {
                    margin-right: 15px; /* Space between items in row */
                }
                .what-we-do-items {
                    display: flex;
                    flex-direction: row;
                    justify-content: flex-start;
                    flex-wrap: wrap;
                }
            }
        </style>
        <div class="container">
            <div class="vertical-line"></div>
            <div class="header">Wema<br>Volunteering<br>History</div>
            <div class="content">
                <p>VolunteerHub is dedicated to connecting passionate individuals with opportunities to serve communities worldwide. Founded on the belief that every act of volunteering counts, we partner with trusted organizations to deliver impactful programs.</p>
                <div class="what-we-do">
                    <h3>What We Do</h3>
                    <div class="what-we-do-items">
                        <div class="what-we-do-item">
                            <div class="icon"><i class="fas fa-heart"></i></div>
                            <div class="text">Community Outreach<br>VolunteerHub connects individuals with local community service opportunities.</div>
                        </div>
                        <div class="what-we-do-item">
                            <div class="icon"><i class="fas fa-graduation-cap"></i></div>
                            <div class="text">Program Support<br>We support volunteers with training and resources for impactful programs.</div>
                        </div>
                        <div class="what-we-do-item">
                            <div class="icon"><i class="fas fa-globe"></i></div>
                            <div class="text">Global Initiatives<br>Partnering with organizations for worldwide volunteering efforts.</div>
                        </div>
                    </div>
                </div>
                <a href="programs.php" class="button">View Our Work</a>
            </div>
        </div>
    </section>

    <!-- Contact Section -->
    <section id="contact" class="bg-gradient-to-b from-blue-50 to-gray-50 py-12 md:py-20 relative overflow-hidden contact-section flex flex-col items-center">
        <div class="shape-circle-blue opacity-20 top-10 left-10"></div>
        <div class="shape-circle-teal opacity-20 bottom-10 right-20"></div>
        <div class="shape-ellipse opacity-10 top-20 left-40"></div>
        <div class="shape-ellipse opacity-10 bottom-10 right-0"></div>
        <div class="text-center mb-12 md:mb-16 fade-in">
            <h2 class="text-3xl md:text-5xl font-extrabold text-gray-900 mb-4 animate-slide-in">Get in Touch</h2>
            <p class="text-gray-700 mt-4 max-w-3xl mx-auto text-base md:text-lg leading-relaxed">We'd love to hear from you! Read what our volunteers say.</p>
        </div>
        <div class="w-full max-w-4xl mx-auto px-4 md:px-6 flex flex-col items-center gap-6">
            <!-- Carousel -->
            <div class="w-full max-w-4xl carousel-container bg-white rounded-3xl shadow-2xl p-6 md:p-8">
                <div class="carousel flex transition-transform duration-500 ease-in-out" id="testimonialCarousel">
                    <div class="carousel-item flex-none w-full md:w-1/3 p-4">
                        <div class="bg-gray-50 rounded-2xl shadow-lg p-6 md:p-8 border-2 border-blue-400 hover:border-blue-500 transform transition-all duration-300 hover:scale-105 hover:shadow-xl">
                            <img src="images/image1.jpeg" alt="Testimonial 1" class="w-40 h-40 md:w-48 md:h-48 object-cover rounded-full mx-auto mb-4 border-2 border-blue-100">
                            <div class="text-center">
                                <p class="text-gray-700 text-sm md:text-base italic font-medium">"Volunteering with Wema Volunteering changed my life!"</p>
                                <p class="text-gray-900 font-semibold mt-2 text-sm md:text-base">Person One</p>
                            </div>
                        </div>
                    </div>
                    <div class="carousel-item flex-none w-full md:w-1/3 p-4">
                        <div class="bg-gray-50 rounded-2xl shadow-lg p-6 md:p-8 border-2 border-blue-400 hover:border-blue-500 transform transition-all duration-300 hover:scale-105 hover:shadow-xl">
                            <img src="images/image2.jpeg" alt="Testimonial 2" class="w-40 h-40 md:w-48 md:h-48 object-cover rounded-full mx-auto mb-4 border-2 border-blue-100">
                            <div class="text-center">
                                <p class="text-gray-700 text-sm md:text-base italic font-medium">"Amazing experience and great community support."</p>
                                <p class="text-gray-900 font-semibold mt-2 text-sm md:text-base">Person Two</p>
                            </div>
                        </div>
                    </div>
                    <div class="carousel-item flex-none w-full md:w-1/3 p-4">
                        <div class="bg-gray-50 rounded-2xl shadow-lg p-6 md:p-8 border-2 border-blue-400 hover:border-blue-500 transform transition-all duration-300 hover:scale-105 hover:shadow-xl">
                            <img src="images/image3.jpeg" alt="Testimonial 3" class="w-40 h-40 md:w-48 md:h-48 object-cover rounded-full mx-auto mb-4 border-2 border-blue-100">
                            <div class="text-center">
                                <p class="text-gray-700 text-sm md:text-base italic font-medium">"Highly recommend this to everyone!"</p>
                                <p class="text-gray-900 font-semibold mt-2 text-sm md:text-base">Person Three</p>
                            </div>
                        </div>
                    </div>
                    <div class="carousel-item flex-none w-full md:w-1/3 p-4">
                        <div class="bg-gray-50 rounded-2xl shadow-lg p-6 md:p-8 border-2 border-blue-400 hover:border-blue-500 transform transition-all duration-300 hover:scale-105 hover:shadow-xl">
                            <img src="images/image4.jpeg" alt="Testimonial 4" class="w-40 h-40 md:w-48 md:h-48 object-cover rounded-full mx-auto mb-4 border-2 border-blue-100">
                            <div class="text-center">
                                <p class="text-gray-700 text-sm md:text-base italic font-medium">"A rewarding journey with wonderful people."</p>
                                <p class="text-gray-900 font-semibold mt-2 text-sm md:text-base">Person Four</p>
                            </div>
                        </div>
                    </div>
                    <!-- Duplicate items for infinite loop -->
                    <div class="carousel-item flex-none w-full md:w-1/3 p-4">
                        <div class="bg-gray-50 rounded-2xl shadow-lg p-6 md:p-8 border-2 border-blue-400 hover:border-blue-500 transform transition-all duration-300 hover:scale-105 hover:shadow-xl">
                            <img src="images/image1.jpeg" alt="Testimonial 1" class="w-40 h-40 md:w-48 md:h-48 object-cover rounded-full mx-auto mb-4 border-2 border-blue-100">
                            <div class="text-center">
                                <p class="text-gray-700 text-sm md:text-base italic font-medium">"Volunteering with Wema Volunteering changed my life!"</p>
                                <p class="text-gray-900 font-semibold mt-2 text-sm md:text-base">Person One</p>
                            </div>
                        </div>
                    </div>
                    <div class="carousel-item flex-none w-full md:w-1/3 p-4">
                        <div class="bg-gray-50 rounded-2xl shadow-lg p-6 md:p-8 border-2 border-blue-400 hover:border-blue-500 transform transition-all duration-300 hover:scale-105 hover:shadow-xl">
                            <img src="images/image2.jpeg" alt="Testimonial 2" class="w-40 h-40 md:w-48 md:h-48 object-cover rounded-full mx-auto mb-4 border-2 border-blue-100">
                            <div class="text-center">
                                <p class="text-gray-700 text-sm md:text-base italic font-medium">"Amazing experience and great community support."</p>
                                <p class="text-gray-900 font-semibold mt-2 text-sm md:text-base">Person Two</p>
                            </div>
                        </div>
                    </div>
                    <div class="carousel-item flex-none w-full md:w-1/3 p-4">
                        <div class="bg-gray-50 rounded-2xl shadow-lg p-6 md:p-8 border-2 border-blue-400 hover:border-blue-500 transform transition-all duration-300 hover:scale-105 hover:shadow-xl">
                            <img src="images/image3.jpeg" alt="Testimonial 3" class="w-40 h-40 md:w-48 md:h-48 object-cover rounded-full mx-auto mb-4 border-2 border-blue-100">
                            <div class="text-center">
                                <p class="text-gray-700 text-sm md:text-base italic font-medium">"Highly recommend this to everyone!"</p>
                                <p class="text-gray-900 font-semibold mt-2 text-sm md:text-base">Person Three</p>
                            </div>
                        </div>
                    </div>
                    <div class="carousel-item flex-none w-full md:w-1/3 p-4">
                        <div class="bg-gray-50 rounded-2xl shadow-lg p-6 md:p-8 border-2 border-blue-400 hover:border-blue-500 transform transition-all duration-300 hover:scale-105 hover:shadow-xl">
                            <img src="images/image4.jpeg" alt="Testimonial 4" class="w-40 h-40 md:w-48 md:h-48 object-cover rounded-full mx-auto mb-4 border-2 border-blue-100">
                            <div class="text-center">
                                <p class="text-gray-700 text-sm md:text-base italic font-medium">"A rewarding journey with wonderful people."</p>
                                <p class="text-gray-900 font-semibold mt-2 text-sm md:text-base">Person Four</p>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="carousel-controls absolute top-1/2 w-full flex justify-between transform -translate-y-1/2 px-4">
                    <button class="carousel-control prev bg-blue-700 hover:bg-blue-800 text-white rounded-full w-12 h-12 flex items-center justify-center shadow-md transition-all duration-300" aria-label="Previous testimonial">❮</button>
                    <button class="carousel-control next bg-blue-700 hover:bg-blue-800 text-white rounded-lg w-12 h-12 flex items-center justify-center shadow-md transition-all duration-300" aria-label="Next testimonial">❯</button>
                </div>
            </div>
            <!-- Contact Information -->
            <div class="w-full max-w-4xl mx-auto p-6 z-10 fade-in">
                <div class="contact-card bg-white rounded-2xl shadow-lg p-6 border-2 border-blue-400 hover:border-blue-500 transform transition-all duration-300 hover:shadow-xl overflow-visible">
                    <h3 class="text-lg md:text-xl font-semibold text-gray-900 mb-4 mt-4 text-center">Contact Information</h3>
                    <p class="text-gray-600 text-sm md:text-base mb-2 text-center"><strong>Email:</strong> <a href="mailto:wemaempowerment001@gmail.com" class="text-blue-600 hover:underline">WEMA VOLUNTEERING ORG</a></p>
                    <p class="text-gray-600 text-sm md:text-base mb-2 text-center"><strong>Phone:</strong> <a href="tel:+254724692863" class="text-blue-600 hover:underline">KENYA CONTACT</a></p>
                    <p class="text-gray-600 text-sm md:text-base mb-6 text-center"><strong>Address:</strong> HEADQUATERS AT NAKURU CITY-KENYA</p>
                    <div class="text-center">
                        <a href="linkup.php" class="btn-secondary text-white px-6 py-3 rounded-full font-semibold w-full md:w-auto bg-blue-700 hover:bg-blue-800 border-2 border-blue-500 transition-all duration-300 transform hover:scale-105">Connect with Us</a>
                    </div>
                </div>
            </div>
            <!-- Social Media Links -->
            <div class="w-full max-w-4xl mx-auto p-6 z-10 fade-in">
                <div class="social-media-container bg-white rounded-2xl shadow-lg p-4 border-2 border-blue-400 hover:border-blue-500 transform transition-all duration-300 hover:shadow-xl overflow-visible">
                    <h3 class="text-lg md:text-xl font-semibold text-gray-900 mb-4 text-center">Follow Us</h3>
                    <div class="flex justify-center gap-4">
                        <a href="https://www.facebook.com/volunteerhub" class="social-box bg-blue-600 hover:bg-blue-700 text-white rounded-lg p-3 w-12 h-12 flex items-center justify-center transition-all duration-300 transform hover:scale-110">
                            <i class="fab fa-facebook-f"></i>
                        </a>
                        <a href="https://x.com/volunteerhub" class="social-box bg-blue-600 hover:bg-blue-700 text-white rounded-lg p-3 w-12 h-12 flex items-center justify-center transition-all duration-300 transform hover:scale-110">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="white" xmlns="http://www.w3.org/2000/svg">
                                <path d="M18.244 2.25h3.308l-7.227 8.26 8.502 11.24H16.17l-5.214-6.817L4.99 21.75H1.68l7.73-8.835L1.254 2.25H8.08l4.713 6.231zm-1.161 17.52h1.833L7.084 4.126H5.117z"/>
                            </svg>
                        </a>
                        <a href="https://www.instagram.com/volunteerhub" class="social-box bg-gradient-to-r from-purple-500 to-pink-500 hover:from-purple-600 hover:to-pink-600 text-white rounded-lg p-3 w-12 h-12 flex items-center justify-center transition-all duration-300 transform hover:scale-110">
                            <i class="fab fa-instagram"></i>
                        </a>
                        <a href="https://www.tiktok.com/@volunteerhub" class="social-box bg-black hover:bg-gray-800 text-white rounded-lg p-3 w-12 h-12 flex items-center justify-center transition-all duration-300 transform hover:scale-110">
                            <i class="fab fa-tiktok"></i>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="bg-gray-800 py-6 md:py-8 text-center text-white">
        <p class="text-xs md:text-sm">© 2025 Wema Volunteering(Kilgermoon Tech). All rights reserved.</p>
        <div class="mt-4 flex flex-col md:flex-row justify-center space-y-2 md:space-y-0 md:space-x-6">
            <a href="#" class="text-gray-400 hover:text-white text-xs md:text-sm">Privacy Policy</a>
            <a href="#" class="text-gray-400 hover:text-white text-sm md:text-sm">Terms of Service</a>
            <a href="#contact" class="text-gray-400 hover:text-white text-xs md:text-sm">Contact Us</a>
        </div>
    </footer>

    <script>
        // Navigation Dropdown
        const dropdownToggle = document.querySelector('.dropdown-toggle');
        const dropdownMenu = document.querySelector('.dropdown-menu');
        if (dropdownToggle && dropdownMenu) {
            dropdownToggle.addEventListener('click', () => {
                dropdownMenu.classList.toggle('active');
            });
            document.addEventListener('click', (e) => {
                if (!dropdownToggle.contains(e.target) && !dropdownMenu.contains(e.target)) {
                    dropdownMenu.classList.remove('active');
                }
            });
        }

        // Program Details Toggle
        const programImages = document.querySelectorAll('.program-img');
        const programDetails = document.querySelectorAll('.program-details');
        programImages.forEach(img => {
            img.addEventListener('click', () => {
                const programId = img.getAttribute('data-program');
                programDetails.forEach(detail => {
                    detail.classList.remove('active');
                });
                const targetProgram = document.getElementById(`${programId}-details`);
                if (targetProgram) {
                    targetProgram.classList.add('active');
                }
            });
            img.addEventListener('keypress', (e) => {
                if (e.key === 'Enter') {
                    img.click();
                }
            });
        });

        // Application Form Toggle
        const applyButtons = document.querySelectorAll('.apply-btn');
        const applicationForm = document.getElementById('application-form');
        const programSelect = document.getElementById('program_id');
        applyButtons.forEach(button => {
            button.addEventListener('click', () => {
                const programId = button.getAttribute('data-program-id');
                if (programSelect) {
                    programSelect.value = programId;
                }
                if (applicationForm) {
                    applicationForm.classList.add('active');
                    programDetails.forEach(detail => {
                        detail.classList.remove('active');
                    });
                    window.scrollTo({
                        top: applicationForm.offsetTop - 100,
                        behavior: 'smooth'
                    });
                }
            });
        });

        // Star Rating
        const stars = document.querySelectorAll('.star');
        stars.forEach(star => {
            star.addEventListener('click', () => {
                const value = parseInt(star.getAttribute('data-value'));
                document.getElementById(`star${value}`).checked = true;
                stars.forEach(s => {
                    const sValue = parseInt(s.getAttribute('data-value'));
                    s.classList.toggle('filled', sValue <= value);
                });
            });
            star.addEventListener('mouseover', () => {
                const value = parseInt(star.getAttribute('data-value'));
                stars.forEach(s => {
                    const sValue = parseInt(s.getAttribute('data-value'));
                    s.classList.toggle('filled', sValue <= value);
                });
            });
            star.addEventListener('mouseout', () => {
                const checkedStar = document.querySelector('input[name="rating"]:checked');
                const selectedValue = checkedStar ? parseInt(checkedStar.value) : 0;
                stars.forEach(s => {
                    const sValue = parseInt(s.getAttribute('data-value'));
                    s.classList.toggle('filled', sValue <= selectedValue);
                });
            });
        });

        // Program Modal
        const selectProgramBtn = document.getElementById('selectProgramBtn');
        const programModal = document.getElementById('programModal');
        const modalClose = document.querySelector('.modal-close');
        const programCards = document.querySelectorAll('.program-card');
        const selectedProgramText = document.getElementById('selectedProgram');
        const programIdInput = document.getElementById('program_id');

        if (selectProgramBtn && programModal) {
            selectProgramBtn.addEventListener('click', () => {
                programModal.classList.add('active');
            });
        }

        if (modalClose) {
            modalClose.addEventListener('click', () => {
                programModal.classList.remove('active');
            });
        }

        programCards.forEach(card => {
            card.addEventListener('click', () => {
                const programId = card.getAttribute('data-program-id');
                const programTitle = card.getAttribute('data-program-title');
                programIdInput.value = programId;
                selectedProgramText.textContent = `Selected: ${programTitle}`;
                programModal.classList.remove('active');
            });
        });

        // Review Form Submission
        const reviewForm = document.getElementById('reviewForm');
        const errorMessageReview = document.getElementById('errorMessageReview');
        if (reviewForm) {
            reviewForm.addEventListener('submit', async (e) => {
                e.preventDefault();
                const formData = new FormData(reviewForm);
                try {
                    const response = await fetch('submit_review.php', {
                        method: 'POST',
                        body: formData
                    });
                    const result = await response.json();
                    if (result.success) {
                        errorMessageReview.textContent = 'Review submitted successfully!';
                        errorMessageReview.classList.remove('error-message-form');
                        errorMessageReview.classList.add('success-message');
                        errorMessageReview.style.display = 'block';
                        setTimeout(() => {
                            errorMessageReview.style.display = 'none';
                            reviewForm.reset();
                            selectedProgramText.textContent = '';
                            programIdInput.value = '';
                            stars.forEach(s => s.classList.remove('filled'));
                            window.location.reload();
                        }, 2000);
                    } else {
                        errorMessageReview.textContent = result.message || 'Failed to submit review. Please try again.';
                        errorMessageReview.classList.add('error-message-form');
                        errorMessageReview.classList.remove('success-message');
                        errorMessageReview.style.display = 'block';
                    }
                } catch (error) {
                    errorMessageReview.textContent = 'An error occurred. Please try again.';
                    errorMessageReview.classList.add('error-message-form');
                    errorMessageReview.classList.remove('success-message');
                    errorMessageReview.style.display = 'block';
                }
            });
        }

        // Carousel Functionality
        const carousel = document.getElementById('testimonialCarousel');
        const prevBtn = document.querySelector('.carousel-control.prev');
        const nextBtn = document.querySelector('.carousel-control.next');
        let currentIndex = 0;
        let autoSlideInterval;
        const totalOriginalItems = 4; // Number of unique testimonial items

        function updateCarousel() {
            const itemWidth = carousel.querySelector('.carousel-item').offsetWidth;
            carousel.style.transition = 'transform 0.5s ease-in-out';
            carousel.style.transform = `translateX(-${currentIndex * itemWidth}px)`;
        }

        function resetToStart() {
            carousel.style.transition = 'none'; // Disable transition for instant jump
            currentIndex = 0;
            carousel.style.transform = `translateX(0)`;
            // Force reflow to ensure the transition is re-enabled
            carousel.offsetHeight;
            carousel.style.transition = 'transform 0.5s ease-in-out';
        }

        function startAutoSlide() {
            autoSlideInterval = setInterval(() => {
                const isMobile = window.innerWidth <= 768;
                const visibleItems = isMobile ? 1 : 3;
                currentIndex++;
                if (currentIndex >= totalOriginalItems + visibleItems - 1) {
                    resetToStart();
                } else {
                    updateCarousel();
                }
            }, 5000);
        }

        function stopAutoSlide() {
            clearInterval(autoSlideInterval);
        }

        if (prevBtn && nextBtn && carousel) {
            prevBtn.addEventListener('click', () => {
                stopAutoSlide();
                const isMobile = window.innerWidth <= 768;
                const visibleItems = isMobile ? 1 : 3;
                currentIndex--;
                if (currentIndex < 0) {
                    currentIndex = totalOriginalItems - visibleItems; // Jump to the last set of original items
                }
                updateCarousel();
                startAutoSlide();
            });

            nextBtn.addEventListener('click', () => {
                stopAutoSlide();
                const isMobile = window.innerWidth <= 768;
                const visibleItems = isMobile ? 1 : 3;
                currentIndex++;
                if (currentIndex >= totalOriginalItems + visibleItems - 1) {
                    resetToStart();
                } else {
                    updateCarousel();
                }
                startAutoSlide();
            });

            window.addEventListener('resize', () => {
                currentIndex = 0; // Reset to first item on resize
                updateCarousel();
                stopAutoSlide();
                startAutoSlide();
            });

            startAutoSlide();
        }
    </script>
</body>
</html>