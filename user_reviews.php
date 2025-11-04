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

// Fetch programs for popup
try {
    $stmt = $conn->prepare("SELECT id, title, image_url FROM programs ORDER BY title ASC");
    $stmt->execute();
    $programs = $stmt->fetchAll();
} catch(PDOException $e) {
    error_log("Error fetching programs: " . $e->getMessage(), 0);
    $programs = [];
}

// Fetch all reviews with program details
$stmt = $conn->prepare("
    SELECT r.rating, r.comment, r.name, r.created_at, p.id AS program_id, p.title AS program_title, p.image_url AS program_image
    FROM reviews r
    LEFT JOIN programs p ON r.program_id = p.id
    WHERE r.is_blocked = FALSE
    ORDER BY r.created_at DESC
");
$stmt->execute();
$reviews = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>VolunteerHub Reviews</title>
    <link rel="icon" href="images/wema.jpeg" type="image/jpeg">
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body {
            font-family: 'Inter', sans-serif;
        }
        .star-rating .star {
            color: #d1d5db;
            transition: color 0.2s ease;
        }
        .star-rating .star.filled {
            color: #1d4ed8;
        }
        html {
            scroll-behavior: smooth;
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
        .review-card {
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }
        .review-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 6px 20px rgba(0, 0, 0, 0.1);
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
            min-height: 100px;
        }
        .form-box label {
            font-weight: 600;
            color: #1f2937;
            margin-bottom: 0.5rem;
            display: block;
        }
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.5);
            z-index: 1000;
            justify-content: center;
            align-items: center;
        }
        .modal.active {
            display: flex;
        }
        .modal-content {
            background: white;
            border-radius: 8px;
            max-width: 90%;
            max-height: 80vh;
            overflow-y: auto;
            padding: 2rem;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.2);
            position: relative;
        }
        .modal-close {
            position: absolute;
            top: 1rem;
            right: 1rem;
            font-size: 1.5rem;
            cursor: pointer;
            color: #1f2937;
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
        .error-message {
            display: none;
            color: #991b1b;
            background: #fee2e2;
            padding: 0.5rem;
            border-radius: 4px;
            margin-top: 0.5rem;
            text-align: center;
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
            .modal-content {
                max-width: 95%;
                padding: 1rem;
            }
            .review-program-image {
                width: 40px;
                height: 40px;
            }
        }
    </style>
</head>
<body class="bg-gray-100">
    <!-- Navigation Bar -->
    <nav class="bg-white shadow-md p-4 md:p-6 flex justify-between items-center sticky top-0 z-50">
        <div class="flex items-center">
            <img src="images/wema.jpeg" alt="VolunteerHub Wema Logo" class="h-8 md:h-10 rounded-full">
        </div>
        <div class="nav-container">
            <ul class="desktop-nav flex space-x-6 md:space-x-8">
                <li><a href="index.php" class="text-gray-600 nav-link font-semibold text-sm md:text-base" aria-label="Navigate to Home">Home</a></li>
                <li><a href="index.php#programs" class="text-gray-600 nav-link font-semibold text-sm md:text-base" aria-label="Navigate to Programs">Programs</a></li>
                <li><a href="index.php#volunteering" class="text-gray-600 nav-link font-semibold text-sm md:text-base" aria-label="Navigate to Volunteering">Volunteering</a></li>
                <li><a href="user_reviews.php" class="text-gray-600 nav-link font-semibold text-sm md:text-base" aria-label="Navigate to Reviews">Reviews</a></li>
                <li><a href="index.php#about-us" class="text-gray-600 nav-link font-semibold text-sm md:text-base" aria-label="Navigate to About Us">About Us</a></li>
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
                    <a href="user_reviews.php" aria-label="Navigate to Reviews">Reviews</a>
                    <a href="index.php#about-us" aria-label="Navigate to About Us">About Us</a>
                    <a href="index.php#contact" aria-label="Navigate to Contact">Contact</a>
                    <a href="admin_signup.php" class="admin-signup-mobile btn-primary text-white px-6 py-2 rounded-full font-semibold text-base hidden">Admin Sign Up</a>
                </div>
            </div>
        </div>
        <a href="admin_signup.php" class="admin-signup-desktop btn-primary text-white px-4 py-2 md:px-6 md:py-3 rounded-full font-semibold text-sm md:text-base">Admin Sign Up</a>
    </nav>

    <!-- Header -->
    <header class="bg-blue-700 text-white py-6">
        <div class="container mx-auto px-4">
            <h1 class="text-3xl font-bold">VolunteerHub Reviews</h1>
            <p class="mt-2 text-lg">See what our community says about us!</p>
        </div>
    </header>

    <!-- Main Content -->
    <main class="container mx-auto px-4 py-8">
        <!-- Review Submission Form -->
        <section class="bg-white p-6 rounded-lg shadow-md mb-8">
            <h2 class="text-2xl font-semibold text-blue-700 mb-4">Leave a Review</h2>
            <div id="errorMessage" class="error-message"></div>
            <form id="reviewForm" class="space-y-6">
                <div class="form-box">
                    <label for="name" class="block text-sm font-medium text-gray-700">Your Name</label>
                    <input type="text" id="name" name="name" required class="mt-1 bg-transparent" placeholder="Enter your name">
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
                    <textarea id="comment" name="comment" rows="4" required class="mt-1 bg-transparent" placeholder="Write your review here..."></textarea>
                </div>
                <div class="form-box">
                    <label class="block text-sm font-medium text-gray-700">Program (Optional)</label>
                    <button type="button" id="selectProgramBtn" class="btn-primary text-white px-4 py-2 rounded-md mt-1 w-full sm:w-auto">Select Program</button>
                    <input type="hidden" id="program_id" name="program_id">
                    <p id="selectedProgram" class="text-sm text-gray-600 mt-2"></p>
                </div>
                <button type="submit" class="bg-blue-700 text-white px-4 py-2 rounded-md hover:bg-blue-800 transition duration-300 w-full sm:w-auto">Submit Review</button>
            </form>
        </section>

        <!-- Program Selection Modal -->
        <div id="programModal" class="modal">
            <div class="modal-content">
                <span class="modal-close">×</span>
                <h2 class="text-xl font-semibold text-blue-700 mb-4">Select a Program</h2>
                <div class="grid gap-4 md:grid-cols-2 lg:grid-cols-3">
                    <?php foreach ($programs as $program): ?>
                        <div class="program-card bg-white p-4 rounded-lg shadow-md" data-program-id="<?php echo $program['id']; ?>" data-program-title="<?php echo htmlspecialchars($program['title']); ?>">
                            <img src="<?php echo htmlspecialchars($program['image_url']); ?>" alt="<?php echo htmlspecialchars($program['title']); ?>" class="program-image">
                            <p class="text-gray-800 font-semibold text-sm mt-2 text-center"><?php echo htmlspecialchars($program['title']); ?></p>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <!-- Reviews Display -->
        <section id="reviews" class="grid gap-6 md:grid-cols-2 lg:grid-cols-3">
            <?php if (count($reviews) > 0): ?>
                <?php foreach ($reviews as $review): ?>
                    <div class="review-card bg-white p-6 rounded-lg shadow-md">
                        <div class="flex items-center mb-4">
                            <div class="star-rating flex space-x-1">
                                <?php for ($i = 1; $i <= 5; $i++): ?>
                                    <span class="star text-xl <?php echo $i <= $review['rating'] ? 'filled text-blue-700' : 'text-gray-300'; ?>">★</span>
                                <?php endfor; ?>
                            </div>
                        </div>
                        <?php if (!empty($review['program_id'])): ?>
                            <div class="flex items-center mb-2">
                                <img src="<?php echo htmlspecialchars($review['program_image']); ?>" alt="<?php echo htmlspecialchars($review['program_title']); ?>" class="review-program-image">
                                <p class="text-gray-800 font-semibold text-sm"><?php echo htmlspecialchars($review['program_title']); ?></p>
                            </div>
                        <?php endif; ?>
                        <p class="text-gray-600 text-sm md:text-base mb-2"><?php echo htmlspecialchars($review['comment']); ?></p>
                        <p class="text-sm text-gray-500"><?php echo htmlspecialchars($review['name']); ?> - <?php echo htmlspecialchars(date('F j, Y', strtotime($review['created_at']))); ?></p>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <p class="text-gray-600 text-center col-span-3">No reviews yet. Be the first to share your experience!</p>
            <?php endif; ?>
        </section>
    </main>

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
        // Dropdown menu
        const dropdownToggle = document.querySelector('.dropdown-toggle');
        const dropdownMenu = document.querySelector('.dropdown-menu');
        dropdownToggle.addEventListener('click', () => {
            dropdownMenu.classList.toggle('active');
        });
        document.addEventListener('click', (e) => {
            if (!dropdownToggle.contains(e.target) && !dropdownMenu.contains(e.target)) {
                dropdownMenu.classList.remove('active');
            }
        });

        // Star rating selection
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

        // Program modal
        const selectProgramBtn = document.getElementById('selectProgramBtn');
        const programModal = document.getElementById('programModal');
        const modalClose = document.querySelector('.modal-close');
        const programCards = document.querySelectorAll('.program-card');
        const programIdInput = document.getElementById('program_id');
        const selectedProgramText = document.getElementById('selectedProgram');

        selectProgramBtn.addEventListener('click', () => {
            programModal.classList.add('active');
        });

        modalClose.addEventListener('click', () => {
            programModal.classList.remove('active');
        });

        programCards.forEach(card => {
            card.addEventListener('click', () => {
                const programId = card.getAttribute('data-program-id');
                const programTitle = card.getAttribute('data-program-title');
                programIdInput.value = programId;
                selectedProgramText.textContent = `Selected: ${programTitle}`;
                programModal.classList.remove('active');
            });
        });

        // Close modal when clicking outside
        programModal.addEventListener('click', (e) => {
            if (e.target === programModal) {
                programModal.classList.remove('active');
            }
        });

        // AJAX review submission
        const reviewForm = document.getElementById('reviewForm');
        const errorMessage = document.getElementById('errorMessage');
        const reviewsContainer = document.getElementById('reviews');

        reviewForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            errorMessage.style.display = 'none';

            const formData = new FormData(reviewForm);

            try {
                const response = await fetch('submit_review.php', {
                    method: 'POST',
                    body: formData
                });
                const data = await response.json();

                if (data.success) {
                    // Create new review card
                    const reviewCard = document.createElement('div');
                    reviewCard.className = 'review-card bg-white p-6 rounded-lg shadow-md';
                    let reviewHTML = `
                        <div class="flex items-center mb-4">
                            <div class="star-rating flex space-x-1">
                    `;
                    for (let i = 1; i <= 5; i++) {
                        reviewHTML += `<span class="star text-xl ${i <= data.review.rating ? 'filled text-blue-700' : 'text-gray-300'}">★</span>`;
                    }
                    reviewHTML += `
                            </div>
                        </div>
                    `;
                    if (data.review.program_id) {
                        reviewHTML += `
                            <div class="flex items-center mb-2">
                                <img src="${data.review.program_image}" alt="${data.review.program_title}" class="review-program-image">
                                <p class="text-gray-800 font-semibold text-sm">${data.review.program_title}</p>
                            </div>
                        `;
                    }
                    reviewHTML += `
                        <p class="text-gray-600 text-sm md:text-base mb-2">${data.review.comment}</p>
                        <p class="text-sm text-gray-500">${data.review.name} - ${data.review.created_at}</p>
                    `;
                    reviewCard.innerHTML = reviewHTML;

                    // Remove "No reviews" message if present
                    const noReviews = document.querySelector('#reviews p');
                    if (noReviews) {
                        noReviews.remove();
                    }

                    // Prepend new review
                    reviewsContainer.prepend(reviewCard);

                    // Reset form
                    reviewForm.reset();
                    selectedProgramText.textContent = '';
                    programIdInput.value = '';
                    stars.forEach(s => s.classList.remove('filled'));
                } else {
                    errorMessage.textContent = data.error;
                    errorMessage.style.display = 'block';
                }
            } catch (error) {
                errorMessage.textContent = 'An error occurred. Please try again.';
                errorMessage.style.display = 'block';
            }
        });
    </script>
</body>
</html>
<?php $conn = null; ?>