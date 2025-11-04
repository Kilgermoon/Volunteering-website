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

$token = $_SESSION['signup_data']['token'] ?? null;
$status = 'pending';

if ($token) {
    $stmt = $conn->prepare("SELECT status FROM pending_signups WHERE token = :token");
    $stmt->bindParam(':token', $token);
    $stmt->execute();
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($result) {
        $status = $result['status'];
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Waiting for Permission - VolunteerHub</title>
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
        .waiting-card {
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
            text-align: center;
        }
        @keyframes slideIn {
            0% { opacity: 0; transform: translateY(40px); }
            100% { opacity: 1; transform: translateY(0); }
        }
        .loader {
            border: 8px solid #f3f4f6;
            border-top: 8px solid #2563eb;
            border-radius: 50%;
            width: 50px;
            height: 50px;
            animation: spin 1s linear infinite;
            margin: 20px auto;
        }
        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
        .error-message {
            animation: shake 0.4s ease-in-out;
            background: rgba(239, 68, 68, 0.1);
            padding: 0.5rem;
            border-radius: 8px;
            color: #dc2626;
        }
        @keyframes shake {
            0%, 100% { transform: translateX(0); }
            25%, 75% { transform: translateX(-4px); }
            50% { transform: translateX(4px); }
        }
        @media (max-width: 640px) {
            .waiting-card {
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

    <!-- Waiting Card -->
    <div class="waiting-card">
        <?php if ($status === 'pending'): ?>
            <h2 class="text-2xl md:text-3xl font-bold text-gray-900 mb-2">Waiting for Permission</h2>
            <p class="text-gray-600 mb-6">Your signup request is pending admin approval. Please wait...</p>
            <div class="loader"></div>
            <p class="text-gray-500 mt-4">This page will update automatically.</p>
        <?php elseif ($status === 'rejected'): ?>
            <h2 class="text-2xl md:text-3xl font-bold text-gray-900 mb-2">Permission Denied</h2>
            <p class="error-message mb-6">You have not been enabled, contact support.</p>
        <?php elseif ($status === 'approved'): ?>
            <script>window.location.href = 'verify_otp.php';</script>
        <?php endif; ?>
    </div>

    <script>
        // Poll the server every 2 seconds to check status
        setInterval(function() {
            fetch('check_status.php?token=<?php echo $token; ?>')
                .then(response => response.json())
                .then(data => {
                    console.log('Status check:', data); // Debug log
                    if (data.status === 'approved') {
                        window.location.href = 'verify_otp.php';
                    } else if (data.status === 'rejected') {
                        location.reload();
                    }
                })
                .catch(error => console.error('Polling error:', error));
        }, 2000);
    </script>
</body>
</html>
<?php $conn = null; ?>