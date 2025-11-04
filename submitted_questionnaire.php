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
    die("We're experiencing technical difficulties. Please try again later.");
}

// Validate Admin Session
if (!isset($_SESSION['admin_id']) || !is_numeric($_SESSION['admin_id'])) {
    session_destroy();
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
    $admin_profile_picture = $admin['profile_picture'] && file_exists($admin['profile_picture']) 
        ? htmlspecialchars($admin['profile_picture'], ENT_QUOTES, 'UTF-8') 
        : null;
    $_SESSION['admin_username'] = $admin_username;
    $_SESSION['admin_profile_picture'] = $admin_profile_picture;
} catch(PDOException $e) {
    error_log("Error fetching admin: " . $e->getMessage());
    die("Error fetching admin data.");
}

// Fetch Notification Counts with Individual Error Handling
$unreplied_applications_count = 0;
$unanswered_messages_count = 0;
$pending_requests_count = 0;
$unviewed_reviews_count = 0;
$new_blocked_devices_count = 0;
$unviewed_questionnaires_count = 0;

try {
    $stmt = $conn->prepare("SELECT COUNT(*) FROM applications WHERE replied = 0");
    $stmt->execute();
    $unreplied_applications_count = (int)$stmt->fetchColumn();
} catch(PDOException $e) {
    error_log("Error fetching unreplied applications count: " . $e->getMessage());
}

try {
    $stmt = $conn->prepare("SELECT COUNT(*) FROM chat_messages WHERE answer IS NULL OR answer = ''");
    $stmt->execute();
    $unanswered_messages_count = (int)$stmt->fetchColumn();
} catch(PDOException $e) {
    error_log("Error fetching unanswered chat messages count: " . $e->getMessage());
}

try {
    $stmt = $conn->prepare("SELECT COUNT(*) FROM program_requests");
    $stmt->execute();
    $pending_requests_count = (int)$stmt->fetchColumn();
} catch(PDOException $e) {
    error_log("Error fetching pending requests count: " . $e->getMessage());
}

try {
    $stmt = $conn->prepare("SELECT COUNT(*) FROM reviews WHERE viewed = 0");
    $stmt->execute();
    $unviewed_reviews_count = (int)$stmt->fetchColumn();
} catch(PDOException $e) {
    error_log("Error fetching unviewed reviews count: " . $e->getMessage());
}

try {
    $stmt = $conn->prepare("SELECT COUNT(*) FROM blocked_devices WHERE is_new = 1");
    $stmt->execute();
    $new_blocked_devices_count = (int)$stmt->fetchColumn();
} catch(PDOException $e) {
    error_log("Error fetching new blocked devices count: " . $e->getMessage());
}

try {
    $stmt = $conn->prepare("SELECT COUNT(*) FROM placement_questionnaire WHERE is_viewed = 0");
    $stmt->execute();
    $unviewed_questionnaires_count = (int)$stmt->fetchColumn();
} catch(PDOException $e) {
    error_log("Error fetching unviewed questionnaires count: " . $e->getMessage());
}

// Debug Notification Counts (Uncomment to Display)
// echo "<pre>";
// echo "Applications: $unreplied_applications_count\n";
// echo "Chat Messages: $unanswered_messages_count\n";
// echo "View Requests: $pending_requests_count\n";
// echo "Reviews: $unviewed_reviews_count\n";
// echo "Submitted Applications: $unviewed_questionnaires_count\n";
// echo "Blocked Devices: $new_blocked_devices_count\n";
// echo "</pre>";

// Mark Questionnaires as Viewed (After Counting)
try {
    $stmt = $conn->prepare("UPDATE placement_questionnaire SET is_viewed = 1 WHERE is_viewed = 0");
    $stmt->execute();
} catch(PDOException $e) {
    error_log("Error marking questionnaires as viewed: " . $e->getMessage());
}

// Fetch Submitted Questionnaires
try {
    $stmt = $conn->prepare("
        SELECT pq.id, pq.email, pq.program_name, pq.submission_date,
               CONCAT(a.first_name, ' ', a.last_name) AS full_name
        FROM placement_questionnaire pq
        LEFT JOIN applications a ON pq.email = a.email
        ORDER BY pq.submission_date DESC
    ");
    $stmt->execute();
    $questionnaires = $stmt->fetchAll();
    foreach ($questionnaires as &$q) {
        foreach ($q as $key => $value) {
            if (is_string($value)) {
                $q[$key] = mb_convert_encoding($value, 'UTF-8', 'UTF-8');
            }
        }
    }
} catch(PDOException $e) {
    error_log("Error fetching questionnaires: " . $e->getMessage());
    $questionnaires = [];
}

// Set Active Section
$active_section = 'submitted-applications';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Submitted Applications - VolunteerHub Admin">
    <title>Submitted Applications - VolunteerHub Admin</title>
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
        .questionnaire-table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0;
            background: white;
        }
        .questionnaire-table th,
        .questionnaire-table td {
            padding: 0.75rem;
            text-align: left;
            border-bottom: 1px solid #e5e7eb;
            color: #1f2937;
            font-size: 0.95rem;
        }
        .questionnaire-table th {
            background: #f1f5f9;
            font-weight: 600;
            position: sticky;
            top: 0;
            z-index: 10;
        }
        .questionnaire-table td {
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .questionnaire-table tr:hover {
            background: #f8fafc;
        }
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
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            cursor: pointer;
            border: none;
        }
        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
        }
        .btn-danger {
            background: linear-gradient(90deg, #ef4444, #f87171);
            color: white;
        }
        .btn-danger:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
        }
        .btn-close {
            background: none;
            color: #4b5563;
            font-size: 20px;
            padding: 0.5rem;
            border-radius: 8px;
        }
        .btn-close:hover {
            background: #e5e7eb;
            transform: none;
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
            border-radius: 8px;
            padding: 1.5rem;
            max-width: 600px;
            width: 90%;
            max-height: 80vh;
            overflow-y: auto;
            box-shadow: 0 4px 8px rgba(0,0,0,0.2);
        }
        .modal-content h3 {
            font-size: 1.25rem;
            font-weight: 600;
            color: #1f2937;
            margin-bottom: 1rem;
        }
        .modal-content p {
            font-size: 0.95rem;
            color: #4b5563;
            margin-bottom: 0.5rem;
        }
        .no-questionnaires {
            text-align: center;
            color: #4b5563;
            font-size: 0.95rem;
            padding: 1.5rem;
        }
        .error-message {
            background: #fee2e2;
            color: #991b1b;
            padding: 0.75rem;
            border-radius: 4px;
            font-size: 0.9rem;
            margin-bottom: 1rem;
        }
        @media (max-width: 768px) {
            .sidebar {
                width: 200px;
                transform: translateX(-200px);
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
            .card {
                padding: 1rem;
            }
            .questionnaire-table th, .questionnaire-table td {
                padding: 0.5rem;
                font-size: 0.85rem;
            }
            .btn {
                padding: 0.4rem 0.8rem;
                font-size: 0.85rem;
            }
            .modal-content {
                padding: 1rem;
                width: 95%;
            }
            .notification-badge {
                font-size: 0.65rem;
                padding: 0.2rem 0.4rem;
            }
        }
        @media (min-width: 769px) {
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
                <i class="fas fa-tachometer-alt"></i> Dashboard
            </a>
            <a href="admin_dashboard.php?active_section=post-programs" data-section="post-programs" class="<?php echo $active_section == 'post-programs' ? 'active' : ''; ?>">
                <i class="fas fa-plus-circle"></i> Post Programs
            </a>
            <a href="admin_dashboard.php?active_section=posted-programs" data-section="posted-programs" class="<?php echo $active_section == 'posted-programs' ? 'active' : ''; ?>">
                <i class="fas fa-list"></i> Posted Programs
            </a>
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
                <?php if ($unviewed_questionnaires_count > 0): ?>
                    <span class="notification-badge"><?php echo $unviewed_questionnaires_count; ?></span>
                <?php endif; ?>
                <!-- Force Badge for Testing (Uncomment to Show Always) -->
                <!-- <span class="notification-badge"><?php echo $unviewed_questionnaires_count ?: '0'; ?></span> -->
            </a>
            <a href="blocked_devices.php" class="<?php echo $active_section == 'blocked-devices' ? 'active' : ''; ?>">
                <i class="fas fa-ban"></i> Blocked Devices
                <?php if ($new_blocked_devices_count > 0): ?>
                    <span class="notification-badge"><?php echo $new_blocked_devices_count; ?></span>
                <?php endif; ?>
            </a>
            <a href="settings.php" class="<?php echo $active_section == 'settings' ? 'active' : ''; ?>">
                <i class="fas fa-cog"></i> Settings
            </a>
        </nav>
    </nav>

    <main class="main-content">
        <header class="header">
            <div class="flex items-center gap-3">
                <button class="menu-toggle text-gray-600 focus:outline-none" aria-label="Toggle Sidebar">
                    <i class="fas fa-bars text-xl"></i>
                </button>
                <h1 class="text-xl font-semibold text-gray-800">Submitted Applications</h1>
            </div>
            <div class="user-info">
                <img src="<?php echo $_SESSION['admin_profile_picture'] ?: 'https://via.placeholder.com/40'; ?>" alt="Admin Avatar">
                <span class="text-gray-800 font-medium"><?php echo $_SESSION['admin_username']; ?></span>
                <a href="admin_logout.php?csrf_token=<?php echo $csrf_token; ?>" class="btn btn-danger text-white px-3 py-1 rounded-full text-sm" aria-label="Logout">Logout</a>
            </div>
        </header>

        <section class="card">
            <h2 class="text-xl font-semibold text-gray-800 mb-4">Submitted Applications</h2>
            <p class="text-gray-600 mb-4">View details of all submitted student placement questionnaires.</p>
            <?php if (empty($questionnaires)): ?>
                <p class="text-center text-gray-600 py-4">No questionnaires submitted.</p>
            <?php else: ?>
                <div class="table-container">
                    <table class="questionnaire-table w-full">
                        <thead>
                            <tr>
                                <th>Name</th>
                                <th>Email</th>
                                <th>Program</th>
                                <th>Submission Date</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($questionnaires as $questionnaire): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($questionnaire['full_name'] ?: 'N/A'); ?></td>
                                    <td><?php echo htmlspecialchars($questionnaire['email']); ?></td>
                                    <td><?php echo htmlspecialchars($questionnaire['program_name'] ?: 'Unknown Program'); ?></td>
                                    <td><?php echo htmlspecialchars(date('F j, Y, g:i A', strtotime($questionnaire['submission_date']))); ?></td>
                                    <td>
                                        <button class="btn btn-view-details" data-id="<?php echo $questionnaire['id']; ?>">View Details</button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </section>

        <div id="details-modal" class="modal">
            <div class="modal-content">
                <button class="btn-close" aria-label="Close modal">×</button>
                <h3>Questionnaire Details</h3>
                <div id="questionnaire-details"></div>
            </div>
        </div>
    </main>

    <script>
        // Sidebar toggle for mobile
        const menuToggle = document.querySelector('.menu-toggle');
        const sidebar = document.querySelector('.sidebar');
        if (menuToggle && sidebar) {
            menuToggle.addEventListener('click', () => sidebar.classList.toggle('active'));
        }

        // Close sidebar when clicking outside on mobile
        document.addEventListener('click', (e) => {
            if (window.innerWidth <= 768 && sidebar && sidebar.classList.contains('active') && !sidebar.contains(e.target) && !menuToggle.contains(e.target)) {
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
                if (window.innerWidth <= 768 && sidebar) sidebar.classList.remove('active');
            });
        });

        // Questionnaire modal handling
        const viewButtons = document.querySelectorAll('.btn-view-details');
        const detailsModal = document.querySelector('#details-modal');
        const questionnaireDetails = document.querySelector('#questionnaire-details');

        viewButtons.forEach(button => {
            button.addEventListener('click', () => {
                const id = button.dataset.id;
                fetchQuestionnaireDetails(id);
                if (detailsModal) detailsModal.style.display = 'flex';
            });
        });

        function fetchQuestionnaireDetails(id) {
            const questionnaires = <?php echo json_encode($questionnaires); ?>;
            const questionnaire = questionnaires.find(q => q.id == id);
            if (questionnaire && questionnaireDetails) {
                fetch('get_questionnaire_details.php?id=' + id)
                    .then(response => {
                        if (!response.ok) {
                            throw new Error('Network response was not ok');
                        }
                        return response.json();
                    })
                    .then(data => {
                        if (data.error) {
                            questionnaireDetails.innerHTML = `<p class="error-message">${data.error}</p>`;
                        } else {
                            questionnaireDetails.innerHTML = `
                                <p><strong>Name:</strong> ${questionnaire.full_name || 'N/A'}</p>
                                <p><strong>Email:</strong> ${questionnaire.email}</p>
                                <p><strong>Program:</strong> ${questionnaire.program_name || 'Unknown Program'}</p>
                                <p><strong>Submitted:</strong> ${new Date(questionnaire.submission_date).toLocaleString()}</p>
                                <p><strong>Project Type:</strong> ${data.project_type || 'N/A'}</p>
                                <p><strong>Motivation:</strong> ${data.motivation || 'N/A'}</p>
                                <p><strong>Goals:</strong> ${data.goals || 'N/A'}</p>
                                <p><strong>Expectations:</strong> ${data.expectations || 'N/A'}</p>
                                <p><strong>Background Experience:</strong> ${data.background_experience || 'N/A'}</p>
                            `;
                        }
                    })
                    .catch(error => {
                        console.error('Fetch error:', error);
                        questionnaireDetails.innerHTML = `<p class="error-message">Error loading details: ${error.message}</p>`;
                    });
            } else {
                if (questionnaireDetails) questionnaireDetails.innerHTML = `<p class="error-message">Questionnaire not found</p>`;
            }
        }

        const closeButtons = document.querySelectorAll('.btn-close');
        closeButtons.forEach(button => {
            button.addEventListener('click', () => {
                if (detailsModal) detailsModal.style.display = 'none';
                if (questionnaireDetails) questionnaireDetails.innerHTML = '';
            });
        });

        window.addEventListener('click', (e) => {
            if (e.target === detailsModal) {
                detailsModal.style.display = 'none';
                if (questionnaireDetails) questionnaireDetails.innerHTML = '';
            }
        });
    </script>
</body>
</html>
<?php $conn = null; ?>