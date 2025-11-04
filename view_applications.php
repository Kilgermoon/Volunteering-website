<?php
session_start();

// Check if Admin is Logged In
if (!isset($_SESSION['admin_id'])) {
    header("Location: admin_login.php");
    exit();
}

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

// Fetch Applications with Program Titles
try {
    $stmt = $conn->prepare("
        SELECT a.*, p.title AS program_title 
        FROM applications a 
        JOIN programs p ON a.program_id = p.id 
        ORDER BY a.created_at DESC
    ");
    $stmt->execute();
    $applications = $stmt->fetchAll();
} catch(PDOException $e) {
    error_log("Error fetching applications: " . $e->getMessage(), 0);
    $applications = [];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="View volunteer applications in VolunteerHub admin dashboard">
    <title>View Applications - VolunteerHub Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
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
            padding: 1.5rem;
            border-bottom: 1px solid #e5e7eb;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
            display: flex;
            justify-content: space-between;
            align-items: center;
            position: relative;
        }
        .header .logo {
            font-size: 1.75rem;
            font-weight: 700;
            color: #1d4ed8;
        }
        /* Navigation Styles */
        .nav-container {
            display: flex;
            align-items: center;
        }
        .nav-menu {
            display: flex;
            gap: 1.5rem;
        }
        .nav-menu a {
            color: #1d4ed8;
            font-weight: 500;
            font-size: 1rem;
            transition: color 0.3s ease;
        }
        .nav-menu a:hover {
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
        .main-content {
            flex: 1;
            padding: 3rem 1.5rem;
        }
        .table-container {
            background: white;
            border-radius: 16px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.05);
            padding: 2rem;
            max-width: 1200px;
            margin: 0 auto;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 1.5rem;
        }
        th, td {
            padding: 1rem;
            text-align: left;
            font-size: 0.875rem;
        }
        th {
            background: #f1f5f9;
            font-weight: 600;
            color: #1f2937;
            border-bottom: 1px solid #e5e7eb;
        }
        td {
            border-bottom: 1px solid #e5e7eb;
            color: #4b5563;
        }
        tr:hover {
            background: #f8fafc;
        }
        .btn-reply {
            background: linear-gradient(90deg, #1d4ed8, #3b82f6);
            color: white;
            padding: 0.5rem 1rem;
            border-radius: 8px;
            font-weight: 600;
            font-size: 0.875rem;
            transition: transform 0.3s ease, box-shadow 0.3s ease, background 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
        }
        .btn-reply:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
            background: linear-gradient(90deg, #3b82f6, #1d4ed8);
        }
        .no-applications {
            text-align: center;
            color: #4b5563;
            font-size: 1rem;
            padding: 2rem;
        }
        .footer {
            background: white;
            padding: 1.5rem;
            border-top: 1px solid #e5e7eb;
            text-align: center;
            color: #4b5563;
            font-size: 0.875rem;
        }
        /* Mobile-Specific Styles */
        @media (max-width: 768px) {
            .header {
                padding: 1rem;
                flex-wrap: wrap;
                gap: 0.5rem;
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
            .main-content {
                padding: 2rem 1rem;
            }
            .table-container {
                padding: 1.5rem;
                border-radius: 12px;
            }
            table {
                font-size: 0.75rem;
            }
            th, td {
                padding: 0.75rem;
            }
            .btn-reply {
                padding: 0.5rem;
                font-size: 0.75rem;
            }
            .footer {
                padding: 1rem;
                font-size: 0.75rem;
            }
        }
        /* Desktop-Specific Styles */
        @media (min-width: 769px) {
            .dropdown {
                display: none;
            }
        }
    </style>
</head>
<body>
    <!-- Header -->
    <header class="header">
        <div class="logo">VolunteerHub</div>
        <div class="nav-container">
            <nav class="nav-menu">
                <a href="admin_dashboard.php">Dashboard</a>
                <a href="view_applications.php" class="active">Applications</a>
                <a href="admin_logout.php">Logout</a>
            </nav>
            <div class="dropdown">
                <button class="dropdown-toggle" aria-label="Toggle navigation menu">
                    <i class="fas fa-bars"></i>
                </button>
                <div class="dropdown-menu">
                    <a href="admin_dashboard.php">Dashboard</a>
                    <a href="view_applications.php" class="active">Applications</a>
                    <a href="admin_logout.php">Logout</a>
                </div>
            </div>
        </div>
    </header>

    <!-- Main Content -->
    <main class="main-content">
        <div class="text-center mb-12">
            <h2 class="text-3xl md:text-4xl font-bold text-gray-800">Volunteer Applications</h2>
            <p class="text-gray-600 mt-4 max-w-3xl mx-auto text-base md:text-lg">Review applications submitted by volunteers and reply to them via email.</p>
        </div>
        <div class="table-container">
            <?php if (empty($applications)): ?>
                <p class="no-applications">No applications have been submitted yet.</p>
            <?php else: ?>
                <table>
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Program</th>
                            <th>Submitted On</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($applications as $application): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($application['first_name'] . ' ' . $application['last_name']); ?></td>
                                <td><?php echo htmlspecialchars($application['email']); ?></td>
                                <td><?php echo htmlspecialchars($application['program_title']); ?></td>
                                <td><?php echo htmlspecialchars(date('F j, Y, g:i A', strtotime($application['created_at']))); ?></td>
                                <td>
                                    <a href="mailto:<?php echo htmlspecialchars($application['email']); ?>?subject=Response%20to%20Your%20VolunteerHub%20Application&body=Dear%20<?php echo htmlspecialchars($application['first_name']); ?>,%0D%0A%0D%0AThank%20you%20for%20applying%20to%20the%20<?php echo htmlspecialchars($application['program_title']); ?>%20program%20at%20VolunteerHub.%20We%20have%20received%20your%20application%20and%20would%20like%20to%20discuss%20next%20steps.%0D%0A%0D%0ABest%20regards,%0D%0A[Your%20Name]%0D%0AVolunteerHub%20Team" class="btn-reply">
                                        <i class="fas fa-envelope"></i> Reply
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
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
            dropdownMenu.classList.toggle('active');
        });

        // Close Dropdown When Clicking Outside
        document.addEventListener('click', (e) => {
            if (!dropdownToggle.contains(e.target) && !dropdownMenu.contains(e.target)) {
                dropdownMenu.classList.remove('active');
            }
        });
    </script>
</body>
</html>
<?php $conn = null; ?>