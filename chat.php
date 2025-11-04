<?php
// Enable Error Reporting for Debugging
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Log Execution Start
error_log("chat.php execution started at " . date('Y-m-d H:i:s'));

// Database Configuration
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "volunteerhub";

try {
    $conn = new PDO("mysql:host=$servername;dbname=$dbname", $username, $password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $conn->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    error_log("chat.php: Database connection successful");
} catch(PDOException $e) {
    error_log("chat.php: Connection failed: " . $e->getMessage());
    die("We're experiencing technical difficulties connecting to the database. Please try again later.");
}

// Handle Question Submission
$error_message = '';
$success_message = '';
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['submit_question'])) {
    // Replaced FILTER_SANITIZE_STRING with strip_tags and FILTER_DEFAULT
    $question = trim(strip_tags(filter_input(INPUT_POST, 'question', FILTER_DEFAULT)));
    $user_ip = $_SERVER['REMOTE_ADDR'];
    $user_device = $_SERVER['HTTP_USER_AGENT'];

    if (empty($question)) {
        $error_message = "Question cannot be empty.";
    } elseif (strlen($question) > 280) {
        $error_message = "Question must be 280 characters or less.";
    } else {
        try {
            $stmt = $conn->prepare("INSERT INTO chat_messages (user_ip, user_device, question) VALUES (:user_ip, :user_device, :question)");
            $stmt->bindParam(':user_ip', $user_ip);
            $stmt->bindParam(':user_device', $user_device);
            $stmt->bindParam(':question', $question);
            $stmt->execute();
            $success_message = "Question submitted successfully! An admin will respond soon.";
            error_log("chat.php: Question submitted successfully by IP: $user_ip");
        } catch(PDOException $e) {
            error_log("chat.php: Error submitting question: " . $e->getMessage());
            $error_message = "Failed to submit question. Please try again.";
        }
    }
}

// Handle Delete Conversation
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['delete_conversation'])) {
    try {
        $stmt = $conn->prepare("DELETE FROM chat_messages");
        $stmt->execute();
        $success_message = "All conversations deleted successfully.";
        error_log("chat.php: All chat messages deleted successfully");
        // Refresh chat messages
        $stmt = $conn->prepare("
            SELECT cm.*, a.username AS answered_by_username 
            FROM chat_messages cm 
            LEFT JOIN admins a ON cm.answered_by = a.id 
            ORDER BY cm.created_at DESC 
            LIMIT 50
        ");
        $stmt->execute();
        $chat_messages = $stmt->fetchAll();
    } catch(PDOException $e) {
        error_log("chat.php: Error deleting all chat messages: " . $e->getMessage());
        $error_message = "Failed to delete conversations. Please try again.";
    }
}

// Fetch Chat Messages (Limited to 50 records)
try {
    $stmt = $conn->prepare("
        SELECT cm.*, a.username AS answered_by_username 
        FROM chat_messages cm 
        LEFT JOIN admins a ON cm.answered_by = a.id 
        ORDER BY cm.created_at DESC 
        LIMIT 50
    ");
    $stmt->execute();
    $chat_messages = $stmt->fetchAll();
    error_log("chat.php: Chat messages fetched: " . count($chat_messages) . " records");
} catch(PDOException $e) {
    error_log("chat.php: Error fetching chat messages: " . $e->getMessage());
    $chat_messages = [];
    $error_message = "Unable to load chat messages. Please try again later.";
}

error_log("chat.php PHP execution completed");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Chat with VolunteerHub to ask questions about volunteering and programs">
    <title>Chat with VolunteerHub</title>
    <link rel="icon" href="images/wema.jpeg" type="image/jpeg">
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body {
            font-family: 'Inter', sans-serif;
            background-color: #f8fafc;
            color: #1f2937;
            line-height: 1.6;
            margin: 0;
            overscroll-behavior: none;
        }

        /* Animations */
        .fade-in {
            animation: fadeIn 0.8s ease-out;
        }
        @keyframes fadeIn {
            0% { opacity: 0; transform: translateY(10px); }
            100% { opacity: 1; transform: translateY(0); }
        }

        /* Navigation Hover Effects */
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

        /* Button Styling */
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

        /* Navigation Styles */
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
            min-height: 44px;
            min-width: 44px;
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
            min-height: 44px;
            display: flex;
            align-items: center;
        }
        .dropdown-menu a:hover {
            background: #f1f5f9;
            color: #3b82f6;
        }

        /* Chat Feed */
        .chat-feed {
            max-width: 1200px;
            margin: 0 auto;
            padding: 2rem;
            position: relative;
        }
        .chat-form {
            background: white;
            border-radius: 12px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.05);
            padding: 1.5rem;
            margin-bottom: 2rem;
        }
        .chat-form textarea {
            width: 100%;
            padding: 0.75rem;
            border: 1px solid #e5e7eb;
            border-radius: 8px;
            font-size: 1rem;
            resize: none;
            min-height: 100px;
            max-height: 200px;
        }
        .chat-form textarea:focus {
            outline: none;
            border-color: #3b82f6;
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
        }
        .chat-form button {
            background: linear-gradient(90deg, #1d4ed8, #3b82f6);
            color: white;
            padding: 0.75rem 2rem;
            border-radius: 8px;
            font-weight: 600;
            font-size: 1rem;
            margin-top: 0.5rem;
            min-height: 44px;
        }
        .chat-form button:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
        }
        .chat-message-card {
            background: white;
            border-radius: 12px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
            padding: 1.5rem;
            margin-bottom: 1.5rem;
            transition: transform 0.3s ease;
            position: relative;
        }
        .chat-message-card:hover {
            transform: translateY(-3px);
        }
        .chat-message-card .question {
            font-size: 1.125rem;
            color: #1f2937;
            margin-bottom: 0.5rem;
        }
        .chat-message-card .answer {
            font-size: 1rem;
            color: #4b5563;
            margin-top: 0.75rem;
            padding-left: 1rem;
            border-left: 3px solid #1d4ed8;
        }
        .chat-message-card .waiting {
            font-size: 1rem;
            color: #6b7280;
            font-style: italic;
            margin-top: 0.75rem;
        }
        .chat-message-card .timestamp {
            font-size: 0.875rem;
            color: #6b7280;
            margin-top: 0.5rem;
        }
        .success-message {
            background: #dcfce7;
            color: #166534;
            padding: 1rem;
            border-radius: 8px;
            margin-bottom: 1rem;
            text-align: center;
        }
        .error-message {
            background: #fee2e2;
            color: #991b1b;
            padding: 1rem;
            border-radius: 8px;
            margin-bottom: 1rem;
            text-align: center;
        }
        .no-messages {
            text-align: center;
            color: #4b5563;
            font-size: 1rem;
            padding: 2rem;
            position: relative;
        }

        /* Delete Conversation Button */
        .delete-conversation {
            margin-top: 1rem;
            text-align: left;
        }
        .delete-conversation button {
            background: linear-gradient(90deg, #1d4ed8, #3b82f6);
            color: white;
            padding: 0.75rem 2rem;
            border-radius: 8px;
            font-weight: 600;
            font-size: 1rem;
            min-height: 44px;
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }
        .delete-conversation button:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
        }

        /* Responsive Adjustments */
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
            .chat-feed {
                padding: 1rem;
                max-width: 100%;
            }
            .chat-form {
                padding: 1rem;
            }
            .chat-form textarea {
                font-size: 0.875rem;
                padding: 0.5rem;
                min-height: 80px;
            }
            .chat-form button {
                font-size: 0.875rem;
                padding: 0.5rem 1rem;
            }
            .chat-message-card {
                padding: 1rem;
            }
            .chat-message-card .question {
                font-size: 1rem;
            }
            .chat-message-card .answer, .chat-message-card .waiting {
                font-size: 0.875rem;
            }
            .chat-message-card .timestamp {
                font-size: 0.75rem;
            }
            .delete-conversation button {
                font-size: 0.875rem;
                padding: 0.5rem 1rem;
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
            .chat-feed {
                padding: 1.5rem;
                max-width: 90%;
            }
            .chat-form textarea {
                font-size: 0.95rem;
            }
            .chat-form button {
                font-size: 0.95rem;
            }
            .chat-message-card .question {
                font-size: 1.05rem;
            }
            .chat-message-card .answer, .chat-message-card .waiting {
                font-size: 0.95rem;
            }
            .delete-conversation button {
                font-size: 0.95rem;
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
        }
    </style>
</head>
<body>
    <!-- Navigation Bar -->
    <nav class="bg-white shadow-md p-4 md:p-6 flex justify-between items-center sticky top-0 z-50">
        <div class="flex items-center">
            <img src="images/wema.jpeg" alt="VolunteerHub Wema Logo" class="h-8 md:h-10 rounded-full object-cover">
        </div>
        <div class="nav-container">
            <ul class="desktop-nav flex space-x-6 md:space-x-8">
                <li><a href="index.php" class="text-gray-600 nav-link font-semibold text-sm md:text-base" aria-label="Navigate to Home">Home</a></li>
                <li><a href="index.php#programs" class="text-gray-600 nav-link font-semibold text-sm md:text-base" aria-label="Navigate to Programs">Programs</a></li>
                <li><a href="index.php#volunteering" class="text-gray-600 nav-link font-semibold text-sm md:text-base" aria-label="Navigate to Volunteering">Volunteering</a></li>
                <li><a href="index.php#reviews" class="text-gray-600 nav-link font-semibold text-sm md:text-base" aria-label="Navigate to Reviews">Reviews</a></li>
                <li><a href="aboutus.php" class="text-gray-600 nav-link font-semibold text-sm md:text-base" aria-label="Navigate to About Us">About Us</a></li>
                <li><a href="index.php#contact" class="text-gray-600 nav-link font-semibold text-sm md:text-base" aria-label="Navigate to Contact">Contact</a></li>
            </ul>
            <div class="dropdown">
                <button class="dropdown-toggle" aria-label="Toggle navigation menu">
                    <i class="fas fa-bars"></i>
                </button>
                <div class="dropdown-menu">
                    <a href="index.php" aria-label="Navigate to Home">Home</a>
                    <a href="index.php#programs" aria-label="Navigate to Programs">Programs</a>
                    <a href="index.php#volunteering" aria-label="Navigate to Volunteering">Volunteering</a>
                    <a href="index.php#reviews" aria-label="Navigate to Reviews">Reviews</a>
                    <a href="aboutus.php" aria-label="Navigate to About Us">About Us</a>
                    <a href="index.php#contact" aria-label="Navigate to Contact">Contact</a>
                    <a href="admin_signup.php" class="admin-signup-mobile btn-primary text-white px-6 py-2 rounded-full font-semibold text-base hidden">Admin Sign Up</a>
                </div>
            </div>
        </div>
        <a href="admin_signup.php" class="admin-signup-desktop btn-primary text-white px-4 py-2 md:px-6 md:py-3 rounded-full font-semibold text-sm md:text-base">Admin Sign Up</a>
    </nav>

    <!-- Main Content -->
    <section class="chat-feed fade-in">
        <h1 class="text-2xl md:text-4xl font-bold text-gray-800 mb-4 text-center">Ask VolunteerHub</h1>
        <p class="text-gray-600 max-w-2xl mx-auto text-base md:text-lg mb-6 text-center">Post your questions about volunteering or our programs, and our admins will respond!</p>

        <!-- Question Form -->
        <div class="chat-form">
            <?php if (!empty($success_message)): ?>
                <div class="success-message"><?php echo htmlspecialchars($success_message); ?></div>
            <?php endif; ?>
            <?php if (!empty($error_message)): ?>
                <div class="error-message"><?php echo htmlspecialchars($error_message); ?></div>
            <?php endif; ?>
            <form method="POST" action="">
                <textarea name="question" placeholder="Ask a question (max 280 characters)" maxlength="280" required></textarea>
                <button type="submit" name="submit_question" class="btn-primary">Post Question</button>
            </form>
        </div>

        <!-- Chat Feed -->
        <?php if (empty($chat_messages)): ?>
            <p class="no-messages">
                No questions have been posted yet. Be the first to ask!
            </p>
        <?php else: ?>
            <?php foreach ($chat_messages as $index => $message): ?>
                <div class="chat-message-card">
                    <div class="question"><?php echo htmlspecialchars($message['question']); ?></div>
                    <?php if ($message['answer']): ?>
                        <div class="answer">
                            <strong>Admin Response:</strong> <?php echo htmlspecialchars($message['answer']); ?>
                            <br>
                            <small>Answered by <?php echo htmlspecialchars($message['answered_by_username'] ?: 'Admin'); ?> on <?php echo date('F j, Y, g:i A', strtotime($message['answered_at'])); ?></small>
                        </div>
                    <?php else: ?>
                        <div class="waiting">Waiting for Admin Response...</div>
                    <?php endif; ?>
                    <div class="timestamp">Posted on <?php echo date('F j, Y, g:i A', strtotime($message['created_at'])); ?></div>
                    <!-- Delete Conversation Button for Last Message (only if messages exist) -->
                    <?php if ($index === count($chat_messages) - 1): ?>
                        <div class="delete-conversation">
                            <form method="POST" action="" onsubmit="return confirm('Are you sure you want to delete all conversations? This action cannot be undone.');">
                                <button type="submit" name="delete_conversation" class="btn-primary">Delete Conversation</button>
                            </form>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </section>

    <!-- Footer -->
    <footer class="bg-gray-800 py-6 md:py-8 text-center text-white">
        <p class="text-xs md:text-sm">© 2025 VolunteerHub. All rights reserved.</p>
        <div class="mt-4 flex flex-col md:flex-row justify-center space-y-2 md:space-y-0 md:space-x-6">
            <a href="#" class="text-gray-400 hover:text-white text-xs md:text-sm">Privacy Policy</a>
            <a href="#" class="text-gray-400 hover:text-white text-xs md:text-sm">Terms of Service</a>
            <a href="index.php#contact" class="text-gray-400 hover:text-white text-xs md:text-sm">Contact Us</a>
        </div>
    </footer>

    <script>
        // Dropdown Menu Toggle
        const dropdownToggle = document.querySelector('.dropdown-toggle');
        const dropdownMenu = document.querySelector('.dropdown-menu');
        if (dropdownToggle) {
            dropdownToggle.addEventListener('click', () => {
                dropdownMenu.classList.toggle('active');
                console.log('Dropdown menu toggled');
            });
            document.addEventListener('click', (e) => {
                if (!dropdownToggle.contains(e.target) && !dropdownMenu.contains(e.target)) {
                    dropdownMenu.classList.remove('active');
                    console.log('Dropdown menu closed on outside click');
                }
            });
        }

        // Auto-hide Success/Error Messages
        document.addEventListener('DOMContentLoaded', () => {
            const successMessage = document.querySelector('.success-message');
            const errorMessage = document.querySelector('.error-message');
            if (successMessage) {
                setTimeout(() => {
                    successMessage.style.display = 'none';
                }, 3000);
            }
            if (errorMessage) {
                setTimeout(() => {
                    errorMessage.style.display = 'none';
                }, 3000);
            }
        });
    </script>
</body>
</html>

<?php $conn = null; ?>