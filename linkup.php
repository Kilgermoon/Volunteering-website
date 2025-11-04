<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <meta name="description" content="Contact VolunteerHub to join our youth, microfinance, education, and medical programs">
    <title>VolunteerHub - Contact Us</title>
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css" integrity="sha512-z3gLpd7yknf1YoNbCzqRKc4qyor8gaKU1qmn+CShxbuBusANI9QpRohGBreCFkKxLhei6S9CQXFEbbKuqLg0DA==" crossorigin="anonymous" referrerpolicy="no-referrer" />
    <style>
        /* Custom Styles */
        body {
            font-family: 'Inter', sans-serif;
            background-color: #f8fafc;
            overflow-x: hidden;
        }

        /* Geometric Shapes */
        .shape-circle-blue {
            position: absolute;
            width: 30px;
            height: 30px;
            background: linear-gradient(135deg, #1d4ed8, #3b82f6);
            border-radius: 50%;
            opacity: 0.5;
            z-index: 0;
        }
        .shape-circle-teal {
            position: absolute;
            width: 30px;
            height: 30px;
            background: linear-gradient(135deg, #06b6d4, #22d3ee);
            border-radius: 50%;
            opacity: 0.4;
            z-index: 0;
        }
        .shape-ellipse {
            position: absolute;
            width: 60px;
            height: 90px;
            background: linear-gradient(135deg, #e5e7eb, #d1d5db);
            border-radius: 50%;
            transform: rotate(45deg);
            opacity: 0.3;
            z-index: 0;
        }

        /* Animations */
        .fade-in {
            animation: fadeIn 1s ease-in-out;
        }
        @keyframes fadeIn {
            0% { opacity: 0; transform: translateY(10px); }
            100% { opacity: 1; transform: translateY(0); }
        }

        /* Button Styling */
        .btn-primary {
            background: linear-gradient(90deg, #1d4ed8, #3b82f6);
            transition: transform 0.2s ease, box-shadow 0.2s ease;
            min-height: 44px;
            touch-action: manipulation;
        }
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
        }

        /* Contact Card */
        .contact-card {
            background: white;
            border-radius: 12px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.05);
            transition: transform 0.2s ease;
        }
        .contact-card:hover {
            transform: translateY(-2px);
        }

        /* Image Container (iPad/PC) */
        .image-container {
            background: white;
            border-radius: 12px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.05);
            transition: transform 0.2s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
        }
        .image-container:hover {
            transform: translateY(-2px);
        }
        .contact-img {
            object-fit: contain;
            width: 100%;
            height: 100%;
            transition: transform 0.2s ease;
        }
        .contact-img:hover {
            transform: scale(1.03);
        }

        /* Social Media Icons */
        .social-link {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            text-decoration: none;
            min-height: 44px; /* Touch-friendly */
        }
        .social-icon-container {
            width: 40px;
            height: 40px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: linear-gradient(90deg, #1d4ed8, #3b82f6);
            border-radius: 50%;
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }
        .social-icon-container:hover {
            transform: scale(1.1);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
        }
        .social-icon {
            color: white;
            width: 20px;
            height: 20px;
        }

        /* Form Styling */
        .contact-input, .contact-textarea {
            transition: border-color 0.2s ease, box-shadow 0.2s ease;
            min-height: 36px;
            border: 1px solid #d1d5db;
        }
        .contact-input:focus, .contact-textarea:focus {
            border-color: #3b82f6;
            box-shadow: 0 0 0 2px rgba(59, 130, 246, 0.2);
            outline: none;
        }
        .contact-input:invalid:focus, .contact-textarea:invalid:focus {
            border-color: #ef4444;
            box-shadow: 0 0 0 2px rgba(239, 68, 68, 0.2);
        }

        /* Responsive Adjustments */
        @media (max-width: 768px) {
            .shape-circle-blue, .shape-circle-teal {
                width: 30px;
                height: 30px;
            }
            .shape-ellipse {
                width: 60px;
                height: 90px;
            }
            #contact {
                background-image: url('images/contactus.png');
                background-size: cover;
                background-position: center;
                background-repeat: no-repeat;
                position: relative;
            }
            #contact::before {
                content: '';
                position: absolute;
                top: 0;
                left: 0;
                width: 100%;
                height: 100%;
                background: rgba(59, 130, 246, 0.4);
                z-index: 0;
            }
            .contact-section {
                flex-direction: column;
                gap: 0;
                padding: 1rem;
                max-width: 320px;
                margin: 0 auto;
                position: relative;
                z-index: 1;
            }
            .contact-card {
                padding: 1rem;
                width: 100%;
                min-height: 400px;
                margin: 0;
                opacity: 0.95;
            }
            .image-container {
                display: none;
            }
            .social-icon-container {
                width: 32px;
                height: 32px;
            }
            .social-icon {
                width: 16px;
                height: 16px;
            }
            .social-link {
                font-size: 0.75rem; /* text-xs */
                gap: 0.5rem;
            }
            .social-links {
                display: flex;
                flex-wrap: wrap;
                gap: 0.5rem;
                justify-content: center;
            }
            h2 {
                font-size: 1.25rem; /* text-xl */
            }
            p {
                font-size: 0.75rem; /* text-xs */
            }
            h3 {
                font-size: 1rem; /* text-base */
            }
            .contact-input, .contact-textarea {
                padding: 0.5rem 0.75rem;
                font-size: 0.75rem;
                border-radius: 6px;
            }
            .contact-textarea {
                min-height: 80px;
                rows: 2;
            }
            label {
                font-size: 0.75rem;
            }
            .contact-info svg {
                width: 16px;
                height: 16px;
                margin-right: 0.5rem;
            }
            .contact-info a {
                font-size: 0.75rem;
            }
            .desktop-nav {
                display: none;
            }
            .mobile-menu-btn {
                display: block;
            }
            .mobile-menu {
                width: 100%;
                padding: 0.75rem;
            }
            .mobile-menu a {
                font-size: 0.875rem;
                padding: 0.5rem 0;
            }
            .signup-btn {
                display: none;
            }
            nav {
                padding: 0.75rem;
            }
            nav img {
                height: 28px;
            }
            section {
                padding-top: 2rem;
                padding-bottom: 2rem;
            }
        }
        @media (min-width: 769px) and (max-width: 1024px) {
            .shape-circle-blue {
                width: 50px;
                height: 50px;
            }
            .shape-circle-teal {
                width: 50px;
                height: 50px;
            }
            .shape-ellipse {
                width: 120px;
                height: 160px;
            }
            .contact-section {
                flex-direction: row;
                gap: 0;
                max-width: 680px;
                padding: 1rem;
                margin: 0 auto;
                align-items: stretch;
            }
            .contact-card, .image-container {
                padding: 1.25rem;
                width: 50%;
                min-height: 450px;
                margin: 0;
            }
            .contact-img {
                border-radius: 8px;
                max-height: 400px;
            }
            .social-icon-container {
                width: 36px;
                height: 36px;
            }
            .social-icon {
                width: 18px;
                height: 18px;
            }
            .social-link {
                font-size: 0.875rem; /* text-sm */
                gap: 0.75rem;
            }
            .social-links {
                display: flex;
                flex-wrap: wrap;
                gap: 1rem;
                justify-content: flex-start;
            }
            h2 {
                font-size: 1.5rem; /* text-2xl */
            }
            p {
                font-size: 0.875rem; /* text-sm */
            }
            h3 {
                font-size: 1.125rem; /* text-lg */
            }
            .contact-input, .contact-textarea {
                padding: 0.5rem 1rem;
                font-size: 0.875rem;
                border-radius: 6px;
            }
            .contact-textarea {
                min-height: 100px;
                rows: 3;
            }
            label {
                font-size: 0.875rem;
            }
            .contact-info svg {
                width: 20px;
                height: 20px;
                margin-right: 0.75rem;
            }
            .contact-info a {
                font-size: 0.875rem;
            }
            .mobile-menu-btn, .mobile-menu {
                display: none;
            }
            .signup-btn {
                display: block;
                padding: 0.5rem 1rem;
                font-size: 0.875rem;
            }
            .desktop-nav {
                display: flex;
                gap: 1rem;
            }
            .desktop-nav a {
                font-size: 0.875rem;
            }
            nav {
                padding: 1rem;
            }
            nav img {
                height: 32px;
            }
            section {
                padding-top: 3rem;
                padding-bottom: 3rem;
            }
        }
        @media (min-width: 1025px) {
            .shape-circle-blue {
                width: 70px;
                height: 70px;
                opacity: 0.7;
            }
            .shape-circle-teal {
                width: 100px;
                height: 100px;
                opacity: 0.6;
            }
            .shape-ellipse {
                width: 200px;
                height: 250px;
                opacity: 0.5;
            }
            .contact-section {
                flex-direction: row;
                gap: 0;
                max-width: 1000px;
                padding: 2rem;
                margin: 0 auto;
                align-items: stretch;
            }
            .contact-card, .image-container {
                padding: 2rem;
                width: 50%;
                min-height: 500px;
                margin: 0;
            }
            .contact-img {
                border-radius: 12px;
                max-height: 450px;
            }
            .social-icon-container {
                width: 40px;
                height: 40px;
            }
            .social-icon {
                width: 20px;
                height: 20px;
            }
            .social-link {
                font-size: 1rem; /* text-base */
                gap: 1rem;
            }
            .social-links {
                display: flex;
                flex-wrap: wrap;
                gap: 1.5rem;
                justify-content: flex-start;
            }
            h2 {
                font-size: 2.25rem; /* text-4xl */
            }
            p {
                font-size: 1.125rem; /* text-lg */
            }
            h3 {
                font-size: 1.5rem; /* text-2xl */
            }
            .contact-input, .contact-textarea {
                padding: 0.75rem 1rem;
                font-size: 1rem;
                border-radius: 8px;
                border: 1px solid #d1d5db;
            }
            .contact-textarea {
                min-height: 120px;
                rows: 4;
            }
            label {
                font-size: 0.875rem;
            }
            .contact-info svg {
                width: 24px;
                height: 24px;
                margin-right: 1rem;
            }
            .contact-info a {
                font-size: 1rem;
            }
            .mobile-menu-btn, .mobile-menu {
                display: none;
            }
            .signup-btn {
                display: block;
                padding: 0.75rem 1.5rem;
                font-size: 1rem;
            }
            .desktop-nav {
                display: flex;
                gap: 2rem;
            }
            .desktop-nav a {
                font-size: 1rem;
            }
            nav {
                padding: 1.5rem;
            }
            nav img {
                height: 40px;
            }
            section {
                padding-top: 5rem;
                padding-bottom: 5rem;
            }
            .fade-in {
                animation: fadeIn 1.2s ease-in-out;
            }
        }
    </style>
</head>
<body>
    <!-- Navigation Bar -->
    <nav class="bg-white shadow-md flex justify-between items-center sticky top-0 z-50">
        <div class="flex items-center">
            <img src="images/wema.jpeg" alt="VolunteerHub Wema Logo" class="rounded-full object-cover">
        </div>
        <ul class="desktop-nav flex">
            <li><a href="index.php" class="text-gray-600 hover:text-gray-800 font-semibold transition duration-300" aria-label="Navigate to Home">Home</a></li>
            <li><a href="index.php#programs" class="text-gray-600 hover:text-gray-800 font-semibold transition duration-300" aria-label="Navigate to Programs">Programs</a></li>
            <li><a href="index.php#volunteering" class="text-gray-600 hover:text-gray-800 font-semibold transition duration-300" aria-label="Navigate to Volunteering">Volunteering</a></li>
            <li><a href="#" class="text-gray-600 hover:text-gray-800 font-semibold transition duration-300" aria-label="Navigate to About Us">About Us</a></li>
            <li><a href="#contact" class="text-gray-600 hover:text-gray-800 font-semibold transition duration-300" aria-label="Navigate to Contact">Contact</a></li>
        </ul>
        <button class="mobile-menu-btn md:hidden text-gray-600 focus:outline-none" aria-label="Toggle menu">
            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
            </svg>
        </button>
        <ul class="mobile-menu hidden flex-col space-y-2 absolute top-full left-0 right-0 bg-white shadow-md z-50">
            <li><a href="index.php" class="text-gray-600 hover:text-gray-800 font-semibold block" aria-label="Navigate to Home">Home</a></li>
            <li><a href="index.php#programs" class="text-gray-600 hover:text-gray-800 font-semibold block" aria-label="Navigate to Programs">Programs</a></li>
            <li><a href="index.php#volunteering" class="text-gray-600 hover:text-gray-800 font-semibold block" aria-label="Navigate to Volunteering">Volunteering</a></li>
            <li><a href="#" class="text-gray-600 hover:text-gray-800 font-semibold block" aria-label="Navigate to About Us">About Us</a></li>
            <li><a href="#contact" class="text-gray-600 hover:text-gray-800 font-semibold block" aria-label="Navigate to Contact">Contact</a></li>
            <li><a href="#" class="btn-primary text-white px-4 py-1.5 rounded-full font-semibold block text-center">Sign Up</a></li>
        </ul>
        <a href="#" class="signup-btn btn-primary hidden md:block text-white rounded-full font-semibold">Sign Up</a>
    </nav>

    <!-- Contact Us Section -->
    <section id="contact" class="bg-gray-50 relative overflow-hidden">
        <!-- Background Shapes -->
        <div class="shape-circle-blue top-6 left-6 md:top-10 md:left-10"></div>
        <div class="shape-circle-teal bottom-6 right-8 md:bottom-10 md:right-20"></div>
        <div class="shape-ellipse top-12 left-16 md:top-20 md:left-40"></div>
        <div class="shape-ellipse bottom-12 right-6 md:bottom-10 md:right-10"></div>

        <div class="text-center mb-6 md:mb-16 fade-in">
            <h2 class="font-bold text-gray-800">Get in Touch with VolunteerHub</h2>
            <p class="text-gray-600 mt-2 max-w-3xl mx-auto">Have questions or ready to make a difference? Reach out to our team, and let’s create impact together!</p>
        </div>
        <div class="contact-section flex flex-col md:flex-row items-stretch justify-center mx-auto">
            <div class="contact-card z-10 fade-in w-full md:w-1/2">
                <h3 class="font-semibold text-gray-800 mb-2 md:mb-4">Contact Information</h3>
                <div class="space-y-2 md:space-y-4 mb-4 md:mb-6 contact-info">
                    <div class="flex items-center">
                        <svg class="text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                        </svg>
                        <a href="mailto:wemavolunteering@gmail.com" class="text-gray-600 hover:text-blue-600 transition duration-300">wemavolunteering@gmail.com</a>
                    </div>
                    <div class="flex items-center">
                        <svg class="text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z" />
                        </svg>
                        <a href="tel:+254724692863" class="text-gray-600 hover:text-blue-600 transition duration-300">+254724692863</a>
                    </div>
                    <div class="social-links mt-2">
                        <a href="mailto:wemavolunteering@gmail.com" class="social-link text-gray-600 hover:text-blue-600" aria-label="Contact VolunteerHub via Email">
                            <span class="social-icon-container">
                                <i class="fas fa-envelope social-icon"></i>
                            </span>
                            Email Us
                        </a>
                        <a href="https://wa.me/+254724692863" class="social-link text-gray-600 hover:text-blue-600" aria-label="Message VolunteerHub on WhatsApp">
                            <span class="social-icon-container">
                                <i class="fab fa-whatsapp social-icon"></i>
                            </span>
                            WhatsApp
                        </a>
                        <a href="https://facebook.com/volunteerhub" class="social-link text-gray-600 hover:text-blue-600" aria-label="Follow VolunteerHub on Facebook">
                            <span class="social-icon-container">
                                <i class="fab fa-facebook social-icon"></i>
                            </span>
                            Facebook
                        </a>
                        <a href="https://x.com/volunteerhub" class="social-link text-gray-600 hover:text-blue-600" aria-label="Follow VolunteerHub on X">
                            <span class="social-icon-container">
                                <i class="fab fa-x social-icon"></i>
                            </span>
                            X
                        </a>
                    </div>
                </div>
                <h3 class="font-semibold text-gray-800 mb-2 md:mb-4">Send Us a Message</h3>
                <?php
                use PHPMailer\PHPMailer\PHPMailer;
                use PHPMailer\PHPMailer\Exception;

                require 'vendor/autoload.php';

                if ($_SERVER["REQUEST_METHOD"] == "POST") {
                    $mail = new PHPMailer(true);
                    try {
                        // Server settings
                        $mail->isSMTP();
                        $mail->Host = 'smtp.gmail.com';
                        $mail->SMTPAuth = true;
                        $mail->Username = 'wemaempowerment001@gmail.com';
                        $mail->Password = 'cpkkjcmrzeuughuh';
                        $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
                        $mail->Port = 465;

                        // Recipients
                        $mail->setFrom('wemaempowerment001@gmail.com', $_POST['name']);
                        $mail->addAddress('wemaempowerment001@gmail.com');

                        // Content
                        $mail->isHTML(true);
                        $mail->Subject = 'New Contact Form Submission';
                        $mail->Body = 'Name: ' . htmlspecialchars($_POST['name']) . '<br>Email: ' . htmlspecialchars($_POST['email']) . '<br>Message: ' . htmlspecialchars($_POST['message']);

                        $mail->send();
                        echo '<p class="text-green-600">Message submitted. Wait for feedback. Thank you!!</p>';
                    } catch (Exception $e) {
                        echo '<p class="text-red-600">Message could not be sent. Mailer Error: ' . $mail->ErrorInfo . '</p>';
                    }
                }
                ?>
                <form action="linkup.php" method="POST" class="space-y-3 md:space-y-6">
                    <div>
                        <label for="name" class="block font-medium text-gray-700">Name</label>
                        <input type="text" id="name" name="name" required class="contact-input mt-1 block w-full border text-gray-900 placeholder-gray-400 focus:ring-2 focus:ring-blue-500" placeholder="Your Name">
                    </div>
                    <div>
                        <label for="email" class="block font-medium text-gray-700">Email</label>
                        <input type="email" id="email" name="email" required class="contact-input mt-1 block w-full border text-gray-900 placeholder-gray-400 focus:ring-2 focus:ring-blue-500" placeholder="Your Email">
                    </div>
                    <div>
                        <label for="message" class="block font-medium text-gray-700">Message</label>
                        <textarea id="message" name="message" required class="contact-textarea mt-1 block w-full border text-gray-900 placeholder-gray-400 focus:ring-2 focus:ring-blue-500" placeholder="Your Message"></textarea>
                    </div>
                    <div>
                        <button type="submit" class="btn-primary text-white px-4 md:px-6 py-2 md:py-3 rounded-full font-semibold w-full md:w-auto" aria-label="Send message to VolunteerHub">Send</button>
                    </div>
                </form>
            </div>
            <div class="image-container z-10 fade-in w-full md:w-1/2">
                <img src="images/contactus.png" alt="VolunteerHub Contact" class="contact-img" loading="lazy">
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="bg-gray-800 py-4 md:py-6 text-center text-white">
        <p class="text-xs md:text-sm">© 2025 VolunteerHub. All rights reserved.</p>
        <div class="mt-3 flex flex-col md:flex-row justify-center space-y-2 md:space-y-0 md:space-x-6">
            <a href="#" class="text-gray-400 hover:text-white text-xs md:text-sm">Privacy Policy</a>
            <a href="#" class="text-gray-400 hover:text-white text-xs md:text-sm">Terms of Service</a>
            <a href="#contact" class="text-gray-400 hover:text-white text-xs md:text-sm">Contact Us</a>
        </div>
    </footer>

    <script>
        // Mobile Menu Toggle
        const menuBtn = document.querySelector('.mobile-menu-btn');
        const mobileMenu = document.querySelector('.mobile-menu');
        menuBtn.addEventListener('click', () => {
            mobileMenu.classList.toggle('hidden');
            const isOpen = !mobileMenu.classList.contains('hidden');
            menuBtn.innerHTML = isOpen
                ? `<svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>`
                : `<svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" /></svg>`;
        });
    </script>
</body>
</html>