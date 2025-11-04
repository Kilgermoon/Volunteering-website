<?php
session_start();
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
    $password = $_POST['password'];

    $stmt = $conn->prepare("SELECT id, password FROM admins WHERE username = :username");
    $stmt->bindParam(':username', $username);
    $stmt->execute();
    $admin = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($admin && password_verify($password, $admin['password'])) {
        $_SESSION['admin_id'] = $admin['id'];
        header("Location: admin_dashboard.php");
        exit();
    } else {
        $error = "Invalid username or password.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login - VolunteerHub</title>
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
        /* Enhanced Background Shapes with Subtle Animation */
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
        /* Login Card with Neumorphic Touch */
        .login-card {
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
        /* Button with Gradient and Micro-Interaction */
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
        /* Input Fields with Modern Focus States */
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
        /* Error Message with Subtle Animation */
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
        /* Link Hover Effect */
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
        /* Responsive Design */
        @media (max-width: 640px) {
            .login-card {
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

    <!-- Login Card -->
    <div class="login-card">
        <h2 class="text-2xl md:text-3xl font-bold text-gray-900 mb-2 text-center">Welcome Back</h2>
        <p class="text-gray-600 text-center mb-6">Login to manage VolunteerHub</p>
        <?php if (isset($error)): ?>
            <p class="error-message text-red-600 text-center mb-4"><?php echo htmlspecialchars($error); ?></p>
        <?php endif; ?>
        <form method="POST" action="">
            <div class="mb-4">
                <label for="username" class="block text-gray-700 font-medium mb-2">Username</label>
                <input type="text" id="username" name="username" class="w-full p-3 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-600" placeholder="Enter your username" required>
            </div>
            <div class="mb-6">
                <label for="password" class="block text-gray-700 font-medium mb-2">Password</label>
                <input type="password" id="password" name="password" class="w-full p-3 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-600" placeholder="Enter your password" required>
            </div>
            <button type="submit" class="btn-primary w-full text-white px-6 py-3 rounded-lg font-semibold">Login</button>
        </form>
        <p class="text-center mt-4 text-gray-600">Don't have an account? <a href="admin_signup.php" class="link text-blue-600 font-medium">Sign Up</a></p>
    </div>
</body>
</html>
<?php $conn = null; ?>