<?php
// No server-side logic required for a static About Us page
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>About Us - VolunteerHub</title>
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
        .nav-link.active {
            color: #1d4ed8;
        }
        .nav-link.active::after {
            width: 100%;
        }

        /* Button Styling */
        .btn-primary {
            background: linear-gradient(90deg, #1d4ed8, #3b82f6);
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            min-height: 44px;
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
        .dropdown-menu a.active {
            color: #3b82f6;
            background: #f1f5f9;
        }

        /* Hero Section */
        .hero-section {
            background: linear-gradient(135deg, #1d4ed8, #3b82f6);
            color: white;
            padding: 3rem 1.5rem;
            position: relative;
            overflow: hidden;
            text-align: center;
        }
        .hero-section .shape-circle {
            position: absolute;
            width: 80px;
            height: 80px;
            background: rgba(255, 255, 255, 0.2);
            border-radius: 50%;
            opacity: 0.5;
        }
        .hero-section .shape-circle:nth-child(1) {
            top: 10%;
            left: 5%;
        }
        .hero-section .shape-circle:nth-child(2) {
            bottom: 15%;
            right: 10%;
        }
        .hero-section h1 {
            font-size: 2rem;
            font-weight: 700;
            margin-bottom: 1rem;
        }
        .hero-section p {
            max-width: 700px;
            margin: 0 auto;
            font-size: 1.1rem;
            font-weight: 400;
        }

        /* Image Section */
        .image-container {
            position: relative;
            display: flex;
            justify-content: center;
            margin: 2rem 1rem;
        }
        .animated-image {
            max-width: 100%;
            width: 100%;
            height: auto;
            border-radius: 12px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
            animation: float 3s ease-in-out infinite;
        }
        .image-overlay {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 123, 255, 0.2);
            border-radius: 12px;
            pointer-events: none;
        }
        @keyframes float {
            0% { transform: translateY(0); }
            50% { transform: translateY(-8px); }
            100% { transform: translateY(0); }
        }

        /* Mission & Vision Section */
        .mission-vision {
            display: flex;
            flex-direction: column;
            gap: 1.5rem;
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 1.5rem;
        }
        .mission-card, .vision-card {
            background: white;
            border-radius: 12px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
            padding: 1.5rem;
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }
        .mission-card:hover, .vision-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 6px 20px rgba(0, 0, 0, 0.15);
        }
        .mission-card h3, .vision-card h3 {
            font-size: 1.25rem;
            font-weight: 600;
            color: #1d4ed8;
            margin-bottom: 0.75rem;
        }
        .mission-card p, .vision-card p {
            font-size: 0.95rem;
            color: #4b5563;
        }

        /* Call to Action */
        .cta-section {
            text-align: center;
            padding: 2rem 1.5rem;
            background: #f1f5f9;
        }
        .cta-section h2 {
            font-size: 1.75rem;
            font-weight: 700;
            margin-bottom: 0.75rem;
        }
        .cta-section p {
            max-width: 500px;
            margin: 0 auto 1.5rem;
            font-size: 1rem;
            color: #4b5563;
        }
        .cta-section .btn-primary {
            padding: 0.75rem 2rem;
            border-radius: 9999px;
            font-weight: 600;
            color: white;
            font-size: 0.95rem;
        }

        /* Footer */
        footer {
            background: #1f2937;
            padding: 2rem 1rem;
            color: #e5e7eb;
        }
        footer p {
            font-size: 0.85rem;
        }
        footer a {
            color: #d1d5db;
            transition: color 0.3s ease;
        }
        footer a:hover {
            color: #3b82f6;
        }

        /* Mobile (≤ 768px) */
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
            .nav-link {
                font-size: 0.9rem;
            }
            .hero-section {
                padding: 2rem 1rem;
            }
            .hero-section h1 {
                font-size: 1.5rem;
            }
            .hero-section p {
                font-size: 0.95rem;
            }
            .hero-section .shape-circle {
                width: 50px;
                height: 50px;
            }
            .image-container {
                margin: 1.5rem 0.75rem;
            }
            .animated-image {
                max-width: 90vw;
            }
            .mission-vision {
                gap: 1rem;
                padding: 0 1rem;
            }
            .mission-card, .vision-card {
                padding: 1.25rem;
            }
            .mission-card h3, .vision-card h3 {
                font-size: 1.1rem;
            }
            .mission-card p, .vision-card p {
                font-size: 0.9rem;
            }
            .cta-section {
                padding: 1.5rem 1rem;
            }
            .cta-section h2 {
                font-size: 1.25rem;
            }
            .cta-section p {
                font-size: 0.9rem;
            }
            .cta-section .btn-primary {
                padding: 0.5rem 1.5rem;
                font-size: 0.9rem;
            }
            footer {
                padding: 1.5rem 1rem;
            }
            footer p, footer a {
                font-size: 0.8rem;
            }
        }

        /* iPad (769px–1024px) */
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
            .nav-link {
                font-size: 0.95rem;
            }
            .hero-section {
                padding: 2.5rem 1.5rem;
            }
            .hero-section h1 {
                font-size: 1.75rem;
            }
            .hero-section p {
                font-size: 1rem;
            }
            .hero-section .shape-circle {
                width: 70px;
                height: 70px;
            }
            .image-container {
                margin: 2rem 1.5rem;
            }
            .animated-image {
                max-width: 80%;
            }
            .mission-vision {
                flex-direction: row;
                gap: 1.5rem;
                padding: 0 1.5rem;
            }
            .mission-card, .vision-card {
                padding: 1.5rem;
                flex: 1;
            }
            .mission-card h3, .vision-card h3 {
                font-size: 1.2rem;
            }
            .mission-card p, .vision-card p {
                font-size: 0.95rem;
            }
            .cta-section {
                padding: 2rem 1.5rem;
            }
            .cta-section h2 {
                font-size: 1.5rem;
            }
            .cta-section p {
                font-size: 0.95rem;
            }
            .cta-section .btn-primary {
                padding: 0.6rem 1.75rem;
                font-size: 0.95rem;
            }
            footer {
                padding: 2rem 1.5rem;
            }
            footer p, footer a {
                font-size: 0.9rem;
            }
        }

        /* Desktop (> 1024px) */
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
            .hero-section {
                padding: 4rem 2rem;
            }
            .hero-section h1 {
                font-size: 2.5rem;
            }
            .hero-section p {
                font-size: 1.2rem;
            }
            .mission-vision {
                flex-direction: row;
                gap: 2rem;
            }
            .mission-card, .vision-card {
                padding: 2rem;
            }
            .cta-section {
                padding: 3rem 1.5rem;
            }
            .cta-section h2 {
                font-size: 2rem;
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
                <li><a href="aboutus.php" class="text-gray-600 nav-link active font-semibold text-sm md:text-base" aria-label="Navigate to About Us">About Us</a></li>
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
                    <a href="aboutus.php" class="active" aria-label="Navigate to About Us">About Us</a>
                    <a href="index.php#contact" aria-label="Navigate to Contact">Contact</a>
                    <a href="admin_signup.php" class="admin-signup-mobile btn-primary text-white px-6 py-2 rounded-full font-semibold text-base hidden">Admin Sign Up</a>
                </div>
            </div>
        </div>
        <a href="admin_signup.php" class="admin-signup-desktop btn-primary text-white px-4 py-2 md:px-6 md:py-3 rounded-full font-semibold text-sm md:text-base">Admin Sign Up</a>
    </nav>

    <!-- Hero Section -->
    <section class="hero-section fade-in">
        <div class="shape-circle"></div>
        <div class="shape-circle"></div>
        <h1>About VolunteerHub</h1>
        <p>Discover our mission, vision, and the passionate team behind VolunteerHub, dedicated to creating positive impact worldwide.</p>
    </section>

    <!-- Image Section -->
    <div class="image-container fade-in">
        <img src="images/volunteering.jpg" alt="VolunteerHub Team" class="animated-image" loading="lazy">
        <div class="image-overlay"></div>
    </div>

    <!-- Mission & Vision Section -->
    <section class="mission-vision fade-in">
        <div class="mission-card">
            <h3>Our Mission</h3>
            <p>We aim to empower communities by connecting passionate volunteers with meaningful opportunities that drive sustainable change.</p>
        </div>
        <div class="vision-card">
            <h3>Our Vision</h3>
            <p>A world where every individual has the opportunity to contribute to a thriving, inclusive, and empowered global community.</p>
        </div>
    </section>

    <!-- Call to Action -->
    <section class="cta-section fade-in">
        <h2>Join Our Mission</h2>
        <p>Become a part of VolunteerHub and help us make a difference in communities around the world.</p>
        <a href="index.php#programs" class="btn-primary text-white px-6 py-3 rounded-full font-semibold text-base">Get Involved</a>
    </section>

    <!-- Footer -->
    <footer class="fade-in">
        <p class="text-center">© 2025 VolunteerHub. All rights reserved.</p>
        <div class="mt-4 flex flex-col md:flex-row justify-center space-y-2 md:space-y-0 md:space-x-6 text-center">
            <a href="#" class="hover:text-blue-400">Privacy Policy</a>
            <a href="#" class="hover:text-blue-400">Terms of Service</a>
            <a href="index.php#contact" class="hover:text-blue-400">Contact Us</a>
        </div>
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

        // Smooth Scroll for Anchor Links
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function (e) {
                e.preventDefault();
                const target = document.querySelector(this.getAttribute('href'));
                if (target) {
                    target.scrollIntoView({ behavior: 'smooth' });
                }
            });
        });
    </script>
</body>
</html>