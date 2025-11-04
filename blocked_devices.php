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

// Handle device unblocking
if (isset($_GET['unblock_device'])) {
    $ip_address = filter_input(INPUT_GET, 'unblock_device', FILTER_SANITIZE_STRING);
    if ($ip_address) {
        try {
            $stmt = $conn->prepare("DELETE FROM blocked_devices WHERE ip_address = :ip_address");
            $stmt->bindParam(':ip_address', $ip_address);
            $stmt->execute();

            $stmt = $conn->prepare("UPDATE reviews SET is_blocked = FALSE WHERE ip_address = :ip_address");
            $stmt->bindParam(':ip_address', $ip_address);
            $stmt->execute();
        } catch(PDOException $e) {
            error_log("Error unblocking device: " . $e->getMessage());
        }
    }
    header("Location: blocked_devices.php");
    exit();
}

// Fetch blocked devices
try {
    $stmt = $conn->prepare("SELECT * FROM blocked_devices ORDER BY blocked_at DESC");
    $stmt->execute();
    $blocked_devices = $stmt->fetchAll();
} catch(PDOException $e) {
    error_log("Error fetching blocked devices: " . $e->getMessage());
    $blocked_devices = [];
}

// Set Active Section
$active_section = 'blocked-devices';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Manage Blocked Devices - VolunteerHub Admin">
    <title>Blocked Devices - VolunteerHub Admin</title>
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
        .table-container {
            max-height: 600px;
            overflow-y: auto;
            overflow-x: auto;
            border-radius: 8px;
        }
        .blocked-table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0;
            background: white;
            border-radius: 8px;
        }
        .blocked-table th,
        .blocked-table td {
            padding: 1.25rem;
            text-align: left;
            border-bottom: 2px solid #e5e7eb;
            color: #1e293b;
            font-size: 0.95rem;
            line-height: 1.5;
            vertical-align: middle;
        }
        .blocked-table th {
            background: #f8fafc;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            border-right: 1px solid #e5e7eb;
            position: sticky;
            top: 0;
            z-index: 10;
        }
        .blocked-table th:last-child {
            border-right: none;
        }
        .blocked-table td {
            background: white;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .blocked-table tr {
            transition: background 0.2s ease;
        }
        .blocked-table tr:hover {
            background: #f1f5f9;
        }
        .blocked-table tr:last-child td {
            border-bottom: none;
        }
        .blocked-table th:nth-child(1), .blocked-table td:nth-child(1) { width: 25%; min-width: 150px; }
        .blocked-table th:nth-child(2), .blocked-table td:nth-child(2) { width: 35%; min-width: 200px; }
        .blocked-table th:nth-child(3), .blocked-table td:nth-child(3) { width: 25%; min-width: 150px; }
        .blocked-table th:nth-child(4), .blocked-table td:nth-child(4) { width: 15%; min-width: 100px; }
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
        .no-devices {
            text-align: center;
            color: #4b5563;
            font-size: 1rem;
            padding: 2rem;
            font-weight: 500;
        }
        .mobile-blocked-card {
            background: #ffffff;
            border-radius: 8px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
            padding: 1rem;
            margin-bottom: 1rem;
        }
        .mobile-blocked-card p {
            margin: 0.25rem 0;
            font-size: 0.875rem;
            color: #4b5563;
        }
        .mobile-blocked-card .actions {
            display: flex;
            gap: 0.5rem;
            margin-top: 0.5rem;
        }
        .mobile-blocked-card .actions a {
            padding: 0.5rem 1rem;
            font-size: 0.75rem;
            border-radius: 0.375rem;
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
            .blocked-table th, .blocked-table td {
                padding: 0.75rem;
                font-size: 0.85rem;
                border-right: none;
            }
            .btn {
                padding: 0.5rem 0.8rem;
                font-size: 0.85rem;
                min-width: 100px;
            }
            .desktop-table {
                display: none;
            }
            .notification-badge {
                font-size: 0.65rem;
                padding: 0.2rem 0.4rem;
            }
        }
        @media (min-width: 769px) {
            .mobile-blocked-devices {
                display: none;
            }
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
                <h1 class="text-2xl font-semibold text-gray-800">Blocked Devices</h1>
            </div>
            <div class="user-info">
                <img src="<?php echo $admin_profile_picture ? htmlspecialchars($admin_profile_picture) : 'https://via.placeholder.com/48'; ?>" alt="Admin Avatar">
                <span class="text-gray-800 font-medium"><?php echo $admin_username; ?></span>
                <a href="admin_logout.php?csrf_token=<?php echo $csrf_token; ?>" class="btn" aria-label="Logout">Logout</a>
            </div>
        </header>

        <div class="loading" id="loading"><div class="loading-spinner"></div></div>

        <section class="card">
            <h2 class="text-2xl font-semibold text-gray-800 mb-4">Blocked Devices List</h2>
            <p class="text-gray-600 mb-6">Manage devices that have been blocked from submitting reviews or other actions.</p>
            <div class="table-container desktop-table">
                <table class="blocked-table">
                    <thead>
                        <tr>
                            <th>IP Address</th>
                            <th>Device Info</th>
                            <th>Blocked At</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($blocked_devices) > 0): ?>
                            <?php foreach ($blocked_devices as $device): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($device['ip_address'] ?? 'N/A'); ?></td>
                                    <td><?php echo htmlspecialchars($device['device_info'] ?? 'N/A'); ?></td>
                                    <td><?php echo htmlspecialchars(isset($device['blocked_at']) ? date('F j, Y, g:i A', strtotime($device['blocked_at'])) : 'N/A'); ?></td>
                                    <td>
                                        <a href="?unblock_device=<?php echo urlencode($device['ip_address'] ?? ''); ?>" class="btn" onclick="return confirm('Are you sure you want to unblock this device?')">Unblock</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="4" class="no-devices">No devices blocked.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            <div class="mobile-blocked-devices">
                <?php if (count($blocked_devices) > 0): ?>
                    <?php foreach ($blocked_devices as $device): ?>
                        <div class="mobile-blocked-card">
                            <p><strong>IP Address:</strong> <?php echo htmlspecialchars($device['ip_address'] ?? 'N/A'); ?></p>
                            <p><strong>Device Info:</strong> <?php echo htmlspecialchars($device['device_info'] ?? 'N/A'); ?></p>
                            <p><strong>Blocked At:</strong> <?php echo htmlspecialchars(isset($device['blocked_at']) ? date('F j, Y, g:i A', strtotime($device['blocked_at'])) : 'N/A'); ?></p>
                            <div class="actions">
                                <a href="?unblock_device=<?php echo urlencode($device['ip_address'] ?? ''); ?>" class="btn" onclick="return confirm('Are you sure you want to unblock this device?')">Unblock</a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p class="no-devices">No devices blocked.</p>
                <?php endif; ?>
            </div>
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