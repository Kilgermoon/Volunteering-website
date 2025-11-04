<?php
session_start();

// CSRF Token Generation for Logout and Form Submissions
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
    error_log("Connection failed: " . $e->getMessage(), 0);
    die("We're experiencing technical difficulties. Please try again later.");
}

// Check if admin is logged in
if (!isset($_SESSION['admin_id']) || !is_numeric($_SESSION['admin_id'])) {
    header("Location: admin_login.php");
    exit();
}

// Fetch admin details
$admin_id = (int)$_SESSION['admin_id'];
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
    error_log("Error fetching admin: " . $e->getMessage(), 0);
    die("Error fetching admin data. Please try again later.");
}

// Fetch Notification Counts
try {
    // Unreplied Applications
    $stmt = $conn->prepare("SELECT COUNT(*) as count FROM applications WHERE replied = 0");
    $stmt->execute();
    $unreplied_applications_count = (int)$stmt->fetchColumn();

    // Unanswered Chat Messages
    $stmt = $conn->prepare("SELECT COUNT(*) as count FROM chat_messages WHERE answer IS NULL OR answer = ''");
    $stmt->execute();
    $unanswered_messages_count = (int)$stmt->fetchColumn();

    // Pending Program Requests
    $stmt = $conn->prepare("SELECT COUNT(*) as count FROM program_requests");
    $stmt->execute();
    $pending_requests_count = (int)$stmt->fetchColumn();

    // Unviewed Reviews
    $stmt = $conn->prepare("SELECT COUNT(*) as count FROM reviews WHERE viewed = 0");
    $stmt->execute();
    $unviewed_reviews_count = (int)$stmt->fetchColumn();
} catch(PDOException $e) {
    error_log("Error fetching notification counts: " . $e->getMessage(), 0);
    $unreplied_applications_count = 0;
    $unanswered_messages_count = 0;
    $pending_requests_count = 0;
    $unviewed_reviews_count = 0;
}

// Handle review deletion
if (isset($_GET['delete_review'])) {
    $review_id = filter_input(INPUT_GET, 'delete_review', FILTER_VALIDATE_INT);
    if ($review_id) {
        try {
            $stmt = $conn->prepare("DELETE FROM reviews WHERE id = :id");
            $stmt->bindParam(':id', $review_id, PDO::PARAM_INT);
            $stmt->execute();
        } catch(PDOException $e) {
            error_log("Error deleting review: " . $e->getMessage(), 0);
        }
    }
    header("Location: reviews.php");
    exit();
}

// Handle device blocking
if (isset($_GET['block_device']) && isset($_GET['device_info'])) {
    $ip_address = filter_input(INPUT_GET, 'block_device', FILTER_SANITIZE_STRING);
    $device_info = filter_input(INPUT_GET, 'device_info', FILTER_SANITIZE_STRING);

    if ($ip_address && $device_info) {
        try {
            // Add to blocked_devices
            $stmt = $conn->prepare("INSERT INTO blocked_devices (ip_address, device_info) VALUES (:ip_address, :device_info)");
            $stmt->bindParam(':ip_address', $ip_address);
            $stmt->bindParam(':device_info', $device_info);
            $stmt->execute();

            // Mark reviews from this device as blocked
            $stmt = $conn->prepare("UPDATE reviews SET is_blocked = TRUE WHERE ip_address = :ip_address");
            $stmt->bindParam(':ip_address', $ip_address);
            $stmt->execute();
        } catch(PDOException $e) {
            error_log("Error blocking device: " . $e->getMessage(), 0);
        }
    }
    header("Location: reviews.php");
    exit();
}

// Mark reviews as viewed when loaded
try {
    $stmt = $conn->prepare("UPDATE reviews SET viewed = 1 WHERE viewed = 0");
    $stmt->execute();
} catch(PDOException $e) {
    error_log("Error marking reviews as viewed: " . $e->getMessage(), 0);
}

// Fetch reviews
try {
    $stmt = $conn->prepare("SELECT * FROM reviews ORDER BY created_at DESC");
    $stmt->execute();
    $reviews = $stmt->fetchAll();
} catch(PDOException $e) {
    error_log("Error fetching reviews: " . $e->getMessage(), 0);
    $reviews = [];
}

// Determine Active Section for Sidebar
$active_section = 'reviews'; // Since this is reviews.php, set as active
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Manage Reviews - VolunteerHub Admin">
    <title>Reviews - VolunteerHub Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body {
            font-family: 'Inter', sans-serif;
            background-color: #f1f5f9;
            margin: 0;
            min-height: 100vh;
            display: flex;
        }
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
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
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
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
            padding: 1.5rem;
            margin-bottom: 1.5rem;
        }
        .table-container {
            overflow-x: auto;
        }
        .table th, .table td {
            padding: 0.75rem;
            text-align: left;
            border-bottom: 1px solid #e5e7eb;
        }
        .table th {
            background: #f1f5f9;
            font-weight: 600;
            color: #1f2937;
        }
        .table tr:hover {
            background-color: #f8fafc;
        }
        .btn-danger {
            background: linear-gradient(90deg, #ef4444, #f87171);
            color: white;
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }
        .btn-danger:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
        }
        .btn-warning {
            background: linear-gradient(90deg, #f59e0b, #fbbf24);
            color: white;
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }
        .btn-warning:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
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
                padding: 1rem;
            }
            .desktop-table {
                display: none;
            }
            .mobile-review-card {
                background: #ffffff;
                border-radius: 8px;
                box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
                padding: 1rem;
                margin-bottom: 1rem;
            }
            .mobile-review-card p {
                margin: 0.25rem 0;
                font-size: 0.875rem;
                color: #4b5563;
            }
            .mobile-review-card .rating {
                display: flex;
                gap: 0.25rem;
                margin: 0.25rem 0;
            }
            .mobile-review-card .actions {
                display: flex;
                gap: 0.5rem;
                margin-top: 0.5rem;
            }
            .mobile-review-card .actions a {
                padding: 0.25rem 0.75rem;
                font-size: 0.75rem;
                border-radius: 0.375rem;
            }
            .notification-badge {
                font-size: 0.65rem;
                padding: 0.2rem 0.4rem;
            }
        }
        @media (min-width: 769px) {
            .mobile-reviews {
                display: none;
            }
            .header .menu-toggle {
                display: none;
            }
        }
    </style>
</head>
<body>
    <!-- Sidebar -->
    <nav class="sidebar" aria-label="Main Navigation">
        <div class="logo">VolunteerHub</div>
        <nav>
            <a href="admin_dashboard.php?active_section=dashboard" data-section="dashboard" class="<?php echo $active_section == 'dashboard' ? 'active' : ''; ?>"><i class="fas fa-tachometer-alt"></i> Dashboard</a>
            <a href="admin_dashboard.php?active_section=post-programs" data-section="post-programs" class="<?php echo $active_section == 'post-programs' ? 'active' : ''; ?>"><i class="fas fa-plus-circle"></i> Post Programs</a>
            <a href="admin_dashboard.php?active_section=posted-programs" data-section="posted-programs" class="<?php echo $active_section == 'posted-programs' ? 'active' : ''; ?>"><i class="fas fa-list"></i> Posted Programs</a>
            <a href="applications.php" class="<?php echo $active_section == 'applications' ? 'active' : ''; ?>">
                <i class="fas fa-users"></i> Applications
                <?php if ($unreplied_applications_count > 0): ?>
                    <span class="notification-badge"><?php echo $unreplied_applications_count; ?></span>
                <?php endif; ?>
            </a>
            <a href="admin_dashboard.php?active_section=chat-messages" data-section="chat-messages" class="<?php echo $active_section == 'chat-messages' ? 'active' : ''; ?>">
                <i class="fas fa-comments"></i> Chat Messages
                <?php if ($unanswered_messages_count > 0): ?>
                    <span class="notification-badge"><?php echo $unanswered_messages_count; ?></span>
                <?php endif; ?>
            </a>
            <a href="admin_dashboard.php?active_section=program-requests" data-section="program-requests" class="<?php echo $active_section == 'program-requests' ? 'active' : ''; ?>">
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
            </a>
            <a href="blocked_devices.php" class="<?php echo $active_section == 'blocked-devices' ? 'active' : ''; ?>">
                <i class="fas fa-ban"></i> Blocked Devices
            </a>
            <a href="settings.php" class="<?php echo $active_section == 'settings' ? 'active' : ''; ?>"><i class="fas fa-cog"></i> Settings</a>
        </nav>
    </nav>

    <!-- Main Content -->
    <main class="main-content">
        <!-- Header -->
        <header class="header">
            <div class="flex items-center gap-3">
                <button class="menu-toggle text-gray-600 focus:outline-none" aria-label="Toggle Sidebar">
                    <i class="fas fa-bars text-xl"></i>
                </button>
                <h1 class="text-xl font-semibold text-gray-800">Manage Reviews</h1>
            </div>
            <div class="user-info">
                <img src="<?php echo $admin_profile_picture ? htmlspecialchars($admin_profile_picture) : 'https://via.placeholder.com/40'; ?>" alt="Admin Avatar">
                <span class="text-gray-800 font-medium"><?php echo $admin_username; ?></span>
                <a href="admin_logout.php?csrf_token=<?php echo $csrf_token; ?>" class="btn-danger text-white px-3 py-1 rounded-full text-sm" aria-label="Logout">Logout</a>
            </div>
        </header>

        <!-- Reviews Section -->
        <section class="card">
            <h2 class="text-xl font-semibold text-gray-800 mb-4">All Reviews</h2>
            <!-- Desktop Table -->
            <div class="table-container desktop-table">
                <table class="table w-full">
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Rating</th>
                            <th>Comment</th>
                            <th>IP Address</th>
                            <th>Device Info</th>
                            <th>Date</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($reviews) > 0): ?>
                            <?php foreach ($reviews as $review): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($review['name'] ?? 'N/A'); ?></td>
                                    <td>
                                        <?php for ($i = 1; $i <= 5; $i++): ?>
                                            <span class="text-xl <?php echo $i <= ($review['rating'] ?? 0) ? 'text-yellow-400' : 'text-gray-300'; ?>">★</span>
                                        <?php endfor; ?>
                                    </td>
                                    <td><?php echo htmlspecialchars($review['comment'] ?? 'N/A'); ?></td>
                                    <td><?php echo htmlspecialchars($review['ip_address'] ?? 'N/A'); ?></td>
                                    <td><?php echo htmlspecialchars($review['device_info'] ?? 'N/A'); ?></td>
                                    <td><?php echo htmlspecialchars(isset($review['created_at']) ? date('F j, Y', strtotime($review['created_at'])) : 'N/A'); ?></td>
                                    <td><?php echo isset($review['is_blocked']) && $review['is_blocked'] ? 'Blocked' : 'Active'; ?></td>
                                    <td class="space-x-2">
                                        <a href="?delete_review=<?php echo $review['id']; ?>" class="btn-danger text-white px-3 py-1 rounded-full text-sm" onclick="return confirm('Are you sure you want to delete this review?')">Delete</a>
                                        <?php if (!isset($review['is_blocked']) || !$review['is_blocked']): ?>
                                            <a href="?block_device=<?php echo urlencode($review['ip_address'] ?? ''); ?>&device_info=<?php echo urlencode($review['device_info'] ?? ''); ?>" class="btn-warning text-white px-3 py-1 rounded-full text-sm" onclick="return confirm('Are you sure you want to block this device?')">Block</a>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="8" class="text-center text-gray-600 py-4">No reviews available.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            <!-- Mobile Card Layout for Reviews -->
            <div class="mobile-reviews">
                <?php if (count($reviews) > 0): ?>
                    <?php foreach ($reviews as $review): ?>
                        <div class="mobile-review-card">
                            <p><strong>Name:</strong> <?php echo htmlspecialchars($review['name'] ?? 'N/A'); ?></p>
                            <div class="rating">
                                <strong>Rating:</strong>
                                <?php for ($i = 1; $i <= 5; $i++): ?>
                                    <span class="text-lg <?php echo $i <= ($review['rating'] ?? 0) ? 'text-yellow-400' : 'text-gray-300'; ?>">★</span>
                                <?php endfor; ?>
                            </div>
                            <p><strong>Comment:</strong> <?php echo htmlspecialchars($review['comment'] ?? 'N/A'); ?></p>
                            <p><strong>IP Address:</strong> <?php echo htmlspecialchars($review['ip_address'] ?? 'N/A'); ?></p>
                            <p><strong>Device Info:</strong> <?php echo htmlspecialchars($review['device_info'] ?? 'N/A'); ?></p>
                            <p><strong>Date:</strong> <?php echo htmlspecialchars(isset($review['created_at']) ? date('F j, Y', strtotime($review['created_at'])) : 'N/A'); ?></p>
                            <p><strong>Status:</strong> <?php echo isset($review['is_blocked']) && $review['is_blocked'] ? 'Blocked' : 'Active'; ?></p>
                            <div class="actions">
                                <a href="?delete_review=<?php echo $review['id']; ?>" class="btn-danger text-white" onclick="return confirm('Are you sure you want to delete this review?')">Delete</a>
                                <?php if (!isset($review['is_blocked']) || !$review['is_blocked']): ?>
                                    <a href="?block_device=<?php echo urlencode($review['ip_address'] ?? ''); ?>&device_info=<?php echo urlencode($review['device_info'] ?? ''); ?>" class="btn-warning text-white" onclick="return confirm('Are you sure you want to block this device?')">Block</a>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p class="text-center text-gray-600 py-4">No reviews available.</p>
                <?php endif; ?>
            </div>
        </section>
    </main>

    <script>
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
                // Allow direct navigation for non-dashboard links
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