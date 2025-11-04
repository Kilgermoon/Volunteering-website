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

if (isset($_GET['token']) && isset($_POST['action'])) {
    $token = $_GET['token'];
    $action = $_POST['action'];

    $stmt = $conn->prepare("SELECT * FROM pending_signups WHERE token = :token");
    $stmt->bindParam(':token', $token);
    $stmt->execute();
    $signup = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($signup) {
        if ($action === 'enable') {
            // Generate OTP
            $otp = rand(100000, 999999);
            $timezone = new DateTimeZone('Africa/Nairobi');
            $current_time = new DateTime('now', $timezone);
            $current_time->setTime(18, 13, 0); // Set to 06:13 PM EAT
            $otp_expiry = $current_time->modify('+10 minutes')->format('Y-m-d H:i:s');

            // Update status to approved
            $stmt = $conn->prepare("UPDATE pending_signups SET status = 'approved' WHERE token = :token");
            $stmt->bindParam(':token', $token);
            $stmt->execute();

            // Store OTP
            $stmt = $conn->prepare("INSERT INTO otp_verification (email, otp, expiry) VALUES (:email, :otp, :expiry)");
            $stmt->bindParam(':email', $signup['email']);
            $stmt->bindParam(':otp', $otp);
            $stmt->bindParam(':expiry', $otp_expiry);
            $stmt->execute();

            // Send OTP to user
            $mail = new PHPMailer(true);
            try {
                $mail->isSMTP();
                $mail->Host = 'smtp.gmail.com';
                $mail->SMTPAuth = true;
                $mail->Username = 'wemaempowerment001@gmail.com';
                $mail->Password = 'cpkkjcmrzeuughuh';
                $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
                $mail->Port = 587;

                $mail->setFrom('wemaempowerment001@gmail.com', 'VolunteerHub');
                $mail->addAddress($signup['email']);
                $mail->isHTML(true);
                $mail->Subject = 'VolunteerHub - OTP Verification';
                $mail->Body = "Your OTP for VolunteerHub signup is: <b>$otp</b><br>This OTP is valid until " . date('h:i A', strtotime($otp_expiry)) . " EAT.";
                $mail->AltBody = "Your OTP for VolunteerHub signup is: $otp\nThis OTP is valid until " . date('h:i A', strtotime($otp_expiry)) . " EAT.";
                $mail->send();
            } catch (Exception $e) {
                $error = "Failed to send OTP. Please try again.";
            }
        } elseif ($action === 'disable') {
            // Update status to rejected
            $stmt = $conn->prepare("UPDATE pending_signups SET status = 'rejected' WHERE token = :token");
            $stmt->bindParam(':token', $token);
            $stmt->execute();
        }
    } else {
        $error = "Invalid or expired token.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Confirm Signup - VolunteerHub</title>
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
        .error-message {
            animation: shake 0.4s ease-in-out;
            background: rgba(239, 68, 68, 0.1);
            padding: 0.5rem;
            border-radius: 8px;
        }
        .success-message {
            animation: fadeIn 0.4s ease-in-out;
            background: rgba(34, 197, 94, 0.1);
            padding: 0.5rem;
            border-radius: 8px;
        }
        @keyframes shake {
            0%, 100% { transform: translateX(0); }
            25%, 75% { transform: translateX(-4px); }
            50% { transform: translateX(4px); }
        }
        @keyframes fadeIn {
            0% { opacity: 0; }
            100% { opacity: 1; }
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

    <!-- Confirm Signup Card -->
    <div class="signup-card">
        <h2 class="text-2xl md:text-3xl font-bold text-gray-900 mb-2 text-center">Confirm Signup</h2>
        <p class="text-gray-600 text-center mb-6">Approve or reject the new signup request</p>
        <?php if (isset($error)): ?>
            <p class="error-message text-red-600 text-center mb-4"><?php echo htmlspecialchars($error); ?></p>
        <?php endif; ?>
        <?php if (isset($message)): ?>
            <p class="success-message text-green-600 text-center mb-4"><?php echo htmlspecialchars($message); ?></p>
        <?php endif; ?>
        <?php if (isset($_GET['token'])): ?>
            <form method="POST" action="">
                <button type="submit" name="action" value="enable" class="btn-primary w-full text-white px-6 py-3 rounded-lg font-semibold mb-4">Enable Signup</button>
                <button type="submit" name="action" value="disable" class="btn-primary w-full text-white px-6 py-3 rounded-lg font-semibold">Disable Signup</button>
            </form>
        <?php else: ?>
            <p class="text-center text-gray-600">Invalid request.</p>
        <?php endif; ?>
    </div>
</body>
</html>
<?php $conn = null; ?>