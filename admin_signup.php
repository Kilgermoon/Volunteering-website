<?php
session_start();
require 'vendor/autoload.php'; // Ensure PHPMailer is installed via Composer
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

$servername = "localhost";
$username = "root";
$password = "";
$dbname = "volunteerhub";

try {
    $conn = new PDO("mysql:host=$servername;dbname=$dbname", $username, $password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    echo "Connection failed: " . $e->getMessage();
    exit();
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = filter_input(INPUT_POST, 'username', FILTER_SANITIZE_STRING);
    $email = filter_input(INPUT_POST, 'email', FILTER_SANITIZE_EMAIL);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];

    if ($password !== $confirm_password) {
        $error = "Passwords do not match.";
    } else {
        // Check if username or email already exists
        $stmt = $conn->prepare("SELECT COUNT(*) FROM admins WHERE username = :username OR email = :email");
        $stmt->bindParam(':username', $username);
        $stmt->bindParam(':email', $email);
        $stmt->execute();
        
        if ($stmt->fetchColumn() > 0) {
            $error = "Username or email already exists.";
        } else {
            // Generate a unique token for confirmation
            $token = bin2hex(random_bytes(16));
            $password = password_hash($password, PASSWORD_DEFAULT);

            // Store pending signup in a new table (e.g., pending_signups)
            try {
                $stmt = $conn->prepare("INSERT INTO pending_signups (username, email, password, token, status) VALUES (:username, :email, :password, :token, 'pending')");
                $stmt->bindParam(':username', $username);
                $stmt->bindParam(':email', $email);
                $stmt->bindParam(':password', $password);
                $stmt->bindParam(':token', $token);
                $stmt->execute();

                // Store form data in session
                $_SESSION['signup_data'] = [
                    'username' => $username,
                    'email' => $email,
                    'password' => $password,
                    'token' => $token
                ];

                // Send confirmation link to all admins
                $admins_stmt = $conn->query("SELECT email FROM admins");
                $admins = $admins_stmt->fetchAll(PDO::FETCH_COLUMN);
                $mail = new PHPMailer(true);
                try {
                    $mail->isSMTP();
                    $mail->Host = 'smtp.gmail.com';
                    $mail->SMTPAuth = true;
                    $mail->Username = 'wemaempowerment001@gmail.com';
                    $mail->Password = 'cpkkjcmrzeuughuh';
                    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
                    $mail->Port = 587;

                    foreach ($admins as $admin_email) {
                        $mail->clearAddresses();
                        $mail->setFrom('wemaempowerment001@gmail.com', 'VolunteerHub');
                        $mail->addAddress($admin_email);
                        $mail->isHTML(true);
                        $mail->Subject = 'New Signup Request - VolunteerHub';
                        $mail->Body = "A new admin signup request has been submitted. Click <a href='http://localhost/volunteering/confirm_signup.php?token=$token'>here</a> to approve or reject. Token: $token";
                        $mail->AltBody = "A new admin signup request has been submitted. Visit http://localhost/volunteering/confirm_signup.php?token=$token to approve or reject. Token: $token";
                        $mail->send();
                    }

                    header("Location: wait_for_permission.php");
                    exit();
                } catch (Exception $e) {
                    $error = "Failed to send confirmation emails. Please try again.";
                }
            } catch(PDOException $e) {
                $error = "Error storing pending signup: " . $e->getMessage();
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
    <title>Admin Signup - VolunteerHub</title>
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg, #1e3a8a, #3b82f6, #60a5fa);
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            position: relative;
            overflow: hidden;
        }
        .shape-circle {
            position: absolute;
            background: linear-gradient(135deg, rgba(59, 130, 246, 0.3), rgba(147, 197, 253, 0.2));
            border-radius: 50%;
            animation: float 10s ease-in-out infinite;
            z-index: 0;
        }
        .shape-circle-1 {
            width: 100px;
            height: 100px;
            top: 10%;
            left: 15%;
        }
        .shape-circle-2 {
            width: 140px;
            height: 140px;
            bottom: 15%;
            right: 10%;
            animation-delay: 2s;
        }
        .shape-ellipse {
            position: absolute;
            width: 180px;
            height: 240px;
            background: linear-gradient(135deg, rgba(255, 255, 255, 0.2), rgba(147, 197, 253, 0.1));
            border-radius: 50%;
            transform: rotate(30deg);
            animation: float 12s ease-in-out infinite;
            z-index: 0;
        }
        .shape-ellipse-1 {
            top: 20%;
            right: 30%;
            animation-delay: 1s;
        }
        .shape-ellipse-2 {
            bottom: 10%;
            left: 20%;
            animation-delay: 3s;
        }
        @keyframes float {
            0%, 100% { transform: translateY(0) rotate(30deg); }
            50% { transform: translateY(-20px) rotate(30deg); }
        }
        .signup-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(12px);
            border-radius: 20px;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.15), inset 2px 2px 5px rgba(255, 255, 255, 0.5), inset -2px -2px 5px rgba(0, 0, 0, 0.05);
            padding: 2.5rem;
            width: 100%;
            max-width: 440px;
            z-index: 1;
            animation: slideIn 0.6s ease-out;
            border: 1px solid rgba(255, 255, 255, 0.3);
        }
        @keyframes slideIn {
            0% { opacity: 0; transform: translateY(40px); }
            100% { opacity: 1; transform: translateY(0); }
        }
        .btn-primary {
            background: linear-gradient(90deg, #2563eb, #7dd3fc);
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }
        .btn-primary:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 20px rgba(37, 99, 235, 0.4);
            background: linear-gradient(90deg, #1e40af, #60a5fa);
        }
        .btn-primary::after {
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
        .btn-primary:hover::after {
            width: 300px;
            height: 300px;
        }
        input {
            transition: all 0.3s ease;
            background: rgba(243, 244, 246, 0.8);
            border: 1px solid rgba(209, 213, 219, 0.5);
        }
        input:focus {
            border-color: #2563eb;
            box-shadow: 0 0 0 4px rgba(37, 99, 235, 0.2);
            background: #ffffff;
        }
        .error-message {
            animation: shake 0.4s ease-in-out;
            background: rgba(239, 68, 68, 0.1);
            padding: 0.5rem;
            border-radius: 8px;
        }
        @keyframes shake {
            0%, 100% { transform: translateX(0); }
            25%, 75% { transform: translateX(-4px); }
            50% { transform: translateX(4px); }
        }
        .link {
            transition: all 0.3s ease;
            position: relative;
        }
        .link:hover {
            color: #2563eb;
        }
        .link::after {
            content: '';
            position: absolute;
            width: 0;
            height: 2px;
            bottom: -2px;
            left: 0;
            background-color: #2563eb;
            transition: width 0.3s ease;
        }
        .link:hover::after {
            width: 100%;
        }
        .password-container {
            position: relative;
        }
        .password-toggle {
            position: absolute;
            right: 12px;
            top: 60%;
            transform: translateY(-50%);
            cursor: pointer;
            color: #6b7280;
            transition: color 0.3s ease;
            padding: 2px;
        }
        .password-toggle:hover {
            color: #2563eb;
        }
        input[type="password"], input[type="text"] {
            padding-right: 35px;
        }
        @media (max-width: 640px) {
            .signup-card {
                padding: 1.75rem;
                max-width: 90%;
            }
            .shape-circle-1, .shape-circle-2 {
                width: 80px;
                height: 80px;
            }
            .shape-ellipse-1, .shape-ellipse-2 {
                width: 120px;
                height: 160px;
            }
            h2 {
                font-size: 1.75rem;
            }
        }
    </style>
</head>
<body>
    <!-- Background Shapes -->
    <div class="shape-circle shape-circle-1"></div>
    <div class="shape-circle shape-circle-2"></div>
    <div class="shape-ellipse shape-ellipse-1"></div>
    <div class="shape-ellipse shape-ellipse-2"></div>

    <!-- Signup Card -->
    <div class="signup-card">
        <h2 class="text-2xl md:text-3xl font-bold text-gray-900 mb-2 text-center">Join VolunteerHub</h2>
        <p class="text-gray-600 text-center mb-6">Create an admin account to get started</p>
        <?php if (isset($error)): ?>
            <p class="error-message text-red-600 text-center mb-4"><?php echo htmlspecialchars($error); ?></p>
        <?php endif; ?>
        <form method="POST" action="">
            <div class="mb-4">
                <label for="username" class="block text-gray-700 font-medium mb-2">Username</label>
                <input type="text" id="username" name="username" class="w-full p-3 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-600" placeholder="Choose a username" required>
            </div>
            <div class="mb-4">
                <label for="email" class="block text-gray-700 font-medium mb-2">Email</label>
                <input type="email" id="email" name="email" class="w-full p-3 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-600" placeholder="Enter your email" required>
            </div>
            <div class="mb-4 password-container">
                <label for="password" class="block text-gray-700 font-medium mb-2">Password</label>
                <input type="password" id="password" name="password" class="w-full p-3 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-600" placeholder="Create a password" required>
                <span class="password-toggle" onclick="togglePassword('password', 'eye-icon-password')">
                    <svg id="eye-icon-password" xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor">
                        <path d="M10 12a2 2 0 100-4 2 2 0 000 4z" />
                        <path fill-rule="evenodd" d="M10 3C5.5 3 1.7 6.3 0 10c1.7 3.7 5.5 7 10 7s8.3-3.3 10-7c-1.7-3.7-5.5-7-10-7zm0 12c-3.9 0-7-3.1-7-7s3.1-7 7-7 7 3.1 7 7-3.1 7-7 7z" clip-rule="evenodd" />
                    </svg>
                </span>
            </div>
            <div class="mb-6 password-container">
                <label for="confirm_password" class="block text-gray-700 font-medium mb-2">Confirm Password</label>
                <input type="password" id="confirm_password" name="confirm_password" class="w-full p-3 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-600" placeholder="Confirm your password" required>
                <span class="password-toggle" onclick="togglePassword('confirm_password', 'eye-icon-confirm')">
                    <svg id="eye-icon-confirm" xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor">
                        <path d="M10 12a2 2 0 100-4 2 2 0 000 4z" />
                        <path fill-rule="evenodd" d="M10 3C5.5 3 1.7 6.3 0 10c1.7 3.7 5.5 7 10 7s8.3-3.3 10-7c-1.7-3.7-5.5-7-10-7zm0 12c-3.9 0-7-3.1-7-7s3.1-7 7-7 7 3.1 7 7-3.1 7-7 7z" clip-rule="evenodd" />
                    </svg>
                </span>
            </div>
            <button type="submit" class="btn-primary w-full text-white px-6 py-3 rounded-lg font-semibold">Sign Up</button>
        </form>
        <p class="text-center mt-4 text-gray-600">Already have an account? <a href="admin_login.php" class="link text-blue-600 font-medium">Login</a></p>
    </div>

    <script>
        function togglePassword(inputId, eyeId) {
            const passwordInput = document.getElementById(inputId);
            const eyeIcon = document.getElementById(eyeId);
            if (passwordInput.type === 'password') {
                passwordInput.type = 'text';
                eyeIcon.innerHTML = `
                    <path fill-rule="evenodd" d="M10 3C5.5 3 1.7 6.3 0 10c1.7 3.7 5.5 7 10 7s8.3-3.3 10-7c-1.7-3.7-5.5-7-10-7zm0 12c-3.9 0-7-3.1-7-7s3.1-7 7-7 7 3.1 7 7-3.1 7-7 7z" clip-rule="evenodd" />
                    <path d="M2.5 2.5l15 15" stroke="currentColor" stroke-width="2" stroke-linecap="round" />
                `;
            } else {
                passwordInput.type = 'password';
                eyeIcon.innerHTML = `
                    <path d="M10 12a2 2 0 100-4 2 2 0 000 4z" />
                    <path fill-rule="evenodd" d="M10 3C5.5 3 1.7 6.3 0 10c1.7 3.7 5.5 7 10 7s8.3-3.3 10-7c-1.7-3.7-5.5-7-10-7zm0 12c-3.9 0-7-3.1-7-7s3.1-7 7-7 7 3.1 7 7-3.1 7-7 7z" clip-rule="evenodd" />
                `;
            }
        }
    </script>
</body>
</html>
<?php $conn = null; ?>