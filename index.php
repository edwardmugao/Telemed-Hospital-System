<?php
// index.php
// This file serves as the home page for the Telemedicine Application.

require_once 'config.php'; // Assumes config.php handles session_start()
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
 <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">


    <title>TeleMed - Your Comprehensive Telemedicine Platform</title>
    <!-- Tailwind CSS CDN for modern and responsive styling -->
    <script src="https://cdn.tailwindcss.com"></script>
    <!-- Google Font "Inter" for clean typography -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Inter', sans-serif;
            scroll-behavior: smooth; /* Smooth scrolling for anchor links */
        }
        /* Custom styles for gradients and shadows */
        .hero-gradient {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }
        .feature-card {
            transition: transform 0.3s ease-in-out, box-shadow 0.3s ease-in-out;
        }
        .feature-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 20px rgba(0, 0, 0, 0.1);
        }
        .btn-primary {
            background-image: linear-gradient(to right, #4CAF50 0%, #2196F3 100%);
            transition: all 0.3s ease;
            background-size: 200% auto;
        }
        .btn-primary:hover {
            background-position: right center; /* change the direction of the change here */
            box-shadow: 0 4px 15px 0 rgba(0, 0, 0, 0.2);
        }
    </style>
</head>
<body class="bg-gray-50 text-gray-800">

    <!-- Navigation Bar -->
    <nav class="bg-white shadow-md py-4 sticky top-0 z-50">
        <div class="container mx-auto px-4 flex justify-between items-center">
            <!-- Logo -->
            <a href="index.php" class="flex items-center space-x-2">
                <svg class="h-8 w-8 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z"></path>
                </svg>
                <span class="text-2xl font-extrabold text-gray-900">TeleMed</span>
            </a>

            <!-- Navigation Links (Hidden on mobile, shown on larger screens) -->
            <div class="hidden md:flex space-x-6">
                <a href="#home" class="text-gray-600 hover:text-blue-600 font-medium transition duration-300">Home</a>
                <a href="#features" class="text-gray-600 hover:text-blue-600 font-medium transition duration-300">Features</a>
                <a href="#how-it-works" class="text-gray-600 hover:text-blue-600 font-medium transition duration-300">How It Works</a>
                <a href="#contact" class="text-gray-600 hover:text-blue-600 font-medium transition duration-300">Contact</a>
            </div>

            <!-- Auth Buttons -->
            <div class="space-x-4 flex items-center">
                <?php if (isset($_SESSION['user_id'])): ?>
                    <span class="text-gray-700 font-medium">Welcome, <?php echo htmlspecialchars($_SESSION['username']); ?>!</span>
                    <a href="logout.php" class="px-4 py-2 bg-red-500 text-white rounded-full hover:bg-red-600 transition duration-300 shadow-md">Logout</a>
                    <?php if ($_SESSION['role'] == 'patient'): ?>
                        <a href="patient_dashboard.php" class="px-4 py-2 bg-blue-600 text-white rounded-full hover:bg-blue-700 transition duration-300 shadow-md">Dashboard</a>
                    <?php elseif ($_SESSION['role'] == 'doctor'): ?>
                        <a href="doctor_dashboard.php" class="px-4 py-2 bg-blue-600 text-white rounded-full hover:bg-blue-700 transition duration-300 shadow-md">Dashboard</a>
                    <?php elseif ($_SESSION['role'] == 'admin'): ?>
                        <a href="admin_dashboard.php" class="px-4 py-2 bg-blue-600 text-white rounded-full hover:bg-blue-700 transition duration-300 shadow-md">Dashboard</a>
                    <?php elseif ($_SESSION['role'] == 'frontdesk'): ?>
                        <a href="frontdesk_dashboard.php" class="px-4 py-2 bg-blue-600 text-white rounded-full hover:bg-blue-700 transition duration-300 shadow-md">Dashboard</a>
                    <?php elseif ($_SESSION['role'] == 'lab_technician'): ?>
                        <a href="lab_technician_dashboard.php" class="px-4 py-2 bg-blue-600 text-white rounded-full hover:bg-blue-700 transition duration-300 shadow-md">Dashboard</a>
                    <?php endif; ?>
                <?php else: ?>
                    <a href="login.php" class="px-6 py-2 bg-blue-600 text-white rounded-full hover:bg-blue-700 transition duration-300 shadow-md font-semibold">Login</a>
                <?php endif; ?>
            </div>

            <!-- Mobile Menu Button (Hamburger) -->
            <button id="mobile-menu-button" class="md:hidden text-gray-600 hover:text-blue-600 focus:outline-none">
                <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"></path>
                </svg>
            </button>
        </div>

        <!-- Mobile Menu (Hidden by default) -->
        <div id="mobile-menu" class="hidden md:hidden bg-white py-2 shadow-lg">
            <a href="#home" class="block px-4 py-2 text-gray-700 hover:bg-gray-100">Home</a>
            <a href="#features" class="block px-4 py-2 text-gray-700 hover:bg-gray-100">Features</a>
            <a href="#how-it-works" class="block px-4 py-2 text-gray-700 hover:bg-gray-100">How It Works</a>
            <a href="#contact" class="block px-4 py-2 text-gray-700 hover:bg-gray-100">Contact</a>
            <div class="px-4 py-2 border-t border-gray-200 mt-2">
                <a href="login.php" class="block px-4 py-2 text-blue-600 hover:bg-blue-50">Login</a>
                <!-- Removed Register link from mobile menu -->
            </div>
        </div>
    </nav>

    <!-- Hero Section -->
    <section id="home" class="hero-gradient text-white py-20 md:py-32">
        <div class="container mx-auto px-4 text-center">
            <h1 class="text-4xl md:text-6xl font-extrabold leading-tight mb-6 animate-fade-in-up">
                Your Health, Our Priority: <br class="hidden md:block">Seamless Telemedicine Solutions
            </h1>
            <p class="text-lg md:text-xl mb-10 max-w-3xl mx-auto opacity-90 animate-fade-in">
                Connect with trusted healthcare providers from the comfort of your home. Book appointments, get online consultations, and manage your health records efficiently and securely.
            </p>
            <div class="space-y-4 sm:space-y-0 sm:space-x-4 flex flex-col sm:flex-row justify-center">
                <!-- Removed Get Started Today (Register) button -->
                <a href="login.php" class="btn-primary px-8 py-4 rounded-full text-lg font-semibold shadow-lg hover:shadow-xl transition duration-300 transform hover:scale-105">
                    Login Now
                </a>
                <a href="#features" class="px-8 py-4 border-2 border-white text-white rounded-full text-lg font-semibold shadow-lg hover:bg-white hover:text-blue-700 transition duration-300 transform hover:scale-105">
                    Learn More
                </a>
            </div>
        </div>
    </section>

    <!-- Features Section -->
    <section id="features" class="py-16 md:py-24 bg-white">
        <div class="container mx-auto px-4">
            <h2 class="text-4xl font-bold text-center text-gray-900 mb-12">Key Features of TeleMed</h2>
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-8">
                <!-- Feature Card 1: Appointment Booking -->
                <div class="feature-card bg-blue-50 p-6 rounded-xl shadow-lg text-center">
                    <div class="flex justify-center mb-4">
                        <svg class="h-16 w-16 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                        </svg>
                    </div>
                    <h3 class="text-xl font-bold text-gray-900 mb-3">Easy Appointment Booking</h3>
                    <p class="text-gray-700">Schedule appointments with your preferred doctors at your convenience, directly through the platform.</p>
                </div>

                <!-- Feature Card 2: Online Consultations -->
                <div class="feature-card bg-green-50 p-6 rounded-xl shadow-lg text-center">
                    <div class="flex justify-center mb-4">
                        <svg class="h-16 w-16 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"></path>
                        </svg>
                    </div>
                    <h3 class="text-xl font-bold text-gray-900 mb-3">Secure Online Consultations</h3>
                    <p class="text-gray-700">Connect with healthcare professionals via secure video calls for virtual consultations.</p>
                </div>

                <!-- Feature Card 3: Health Center Locator -->
                <div class="feature-card bg-purple-50 p-6 rounded-xl shadow-lg text-center">
                    <div class="flex justify-center mb-4">
                        <svg class="h-16 w-16 text-purple-600" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.828 0L6.343 16.657m11.314 0A8.966 8.966 0 0112 20c-2.485 0-4.73-1.001-6.343-2.657m11.314 0c1.406-1.406 2.074-3.243 2.074-5.174 0-4.601-3.69-8.333-8.25-8.333S3.75 6.225 3.75 10.826c0 1.931.668 3.768 2.074 5.174M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                        </svg>
                    </div>
                    <h3 class="text-xl font-bold text-gray-900 mb-3">Nearby Health Centers</h3>
                    <p class="text-gray-700">Easily locate nearby health centers and clinics using our integrated mapping services.</p>
                </div>

                <!-- Feature Card 4: Secure Health Records -->
                <div class="feature-card bg-yellow-50 p-6 rounded-xl shadow-lg text-center">
                    <div class="flex justify-center mb-4">
                        <svg class="h-16 w-16 text-yellow-600" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.001 12.001 0 002.928 12c0 3.072 1.243 5.86 3.243 7.959L12 22l5.829-4.041c2.001-2.099 3.243-4.887 3.243-7.959 0-3.072-1.243-5.86-3.243-7.959z"></path>
                        </svg>
                    </div>
                    <h3 class="text-xl font-bold text-gray-900 mb-3">Secure Health Records</h3>
                    <p class="text-gray-700">Access and manage your personal health records securely and efficiently within the platform.</p>
                </div>
            </div>
        </div>
    </section>

    <!-- How It Works Section -->
    <section id="how-it-works" class="py-16 md:py-24 bg-gray-100">
        <div class="container mx-auto px-4 text-center">
            <h2 class="text-4xl font-bold text-gray-900 mb-12">How TeleMed Works</h2>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-12">
                <!-- Step 1 -->
                <div class="flex flex-col items-center">
                    <div class="bg-blue-600 text-white rounded-full h-16 w-16 flex items-center justify-center text-3xl font-bold mb-6 shadow-lg">1</div>
                    <h3 class="text-2xl font-semibold text-gray-900 mb-3">Login to Your Account</h3>
                    <p class="text-gray-700 max-w-sm">Access your personalized dashboard by logging in with your credentials.</p>
                </div>
                <!-- Step 2 -->
                <div class="flex flex-col items-center">
                    <div class="bg-green-600 text-white rounded-full h-16 w-16 flex items-center justify-center text-3xl font-bold mb-6 shadow-lg">2</div>
                    <h3 class="text-2xl font-semibold text-gray-900 mb-3">Navigate Your Dashboard</h3>
                    <p class="text-gray-700 max-w-sm">Use the intuitive dashboard to find doctors, manage appointments, or access patient records.</p>
                </div>
                <!-- Step 3 -->
                <div class="flex flex-col items-center">
                    <div class="bg-purple-600 text-white rounded-full h-16 w-16 flex items-center justify-center text-3xl font-bold mb-6 shadow-lg">3</div>
                    <h3 class="text-2xl font-semibold text-gray-900 mb-3">Utilize Features</h3>
                    <p class="text-gray-700 max-w-sm">Engage in secure online consultations, request lab tests, manage referrals, and more.</p>
                </div>
            </div>
        </div>
    </section>

    <!-- Call to Action Section -->
    <section id="contact" class="bg-blue-700 text-white py-16 md:py-20">
        <div class="container mx-auto px-4 text-center">
            <h2 class="text-3xl md:text-4xl font-bold mb-6">Ready to Experience Seamless Healthcare?</h2>
            <p class="text-lg md:text-xl mb-10 max-w-3xl mx-auto opacity-90">Login today and take control of your health journey with ease and confidence.</p>
            <a href="login.php" class="btn-primary px-10 py-5 rounded-full text-xl font-semibold shadow-lg hover:shadow-xl transition duration-300 transform hover:scale-105">
                Login Now
            </a>
        </div>
    </section>

    <!-- Footer -->
    <footer class="bg-gray-800 text-gray-300 py-10">
        <div class="container mx-auto px-4 text-center">
            <div class="flex flex-col md:flex-row justify-between items-center mb-6">
                <div class="mb-4 md:mb-0">
                    <a href="index.php" class="flex items-center justify-center md:justify-start space-x-2">
                        <svg class="h-8 w-8 text-blue-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z"></path>
                        </svg>
                        <span class="text-2xl font-extrabold text-white">TeleMed</span>
                    </a>
                    <p class="text-sm mt-2">&copy; <?php echo date("Y"); ?> TeleMed. All rights reserved.</p>
                    <p></p>
                </div>
                <div class="flex space-x-6">
                    <a href="#" class="hover:text-white transition duration-300">Privacy Policy</a>
                    <a href="#" class="hover:text-white transition duration-300">Terms of Service</a>
                    <a href="#" class="hover:text-white transition duration-300">Sitemap</a>
                </div>
            </div>
        </div>
    </footer>

    <!-- JavaScript for Mobile Menu Toggle -->
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const mobileMenuButton = document.getElementById('mobile-menu-button');
            const mobileMenu = document.getElementById('mobile-menu');

            mobileMenuButton.addEventListener('click', function() {
                mobileMenu.classList.toggle('hidden');
            });

            // Close mobile menu when a link is clicked (for smooth scrolling)
            const mobileMenuLinks = mobileMenu.querySelectorAll('a');
            mobileMenuLinks.forEach(link => {
                link.addEventListener('click', () => {
                    mobileMenu.classList.add('hidden');
                });
            });
        });
    </script>
</body>
</html>
