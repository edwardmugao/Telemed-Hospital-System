<?php
// loading_dashboard.php

// Include the configuration file to establish database connection and start session
require_once 'config.php';

// Check if the user is logged in. If not, redirect to login page.
// This prevents direct access to the loading screen without a valid session.
if (!isset($_SESSION['user_id']) || !isset($_SESSION['role'])) {
    header("location: login.php");
    exit();
}

// Get the user's role from the session
$user_role = $_SESSION['role'];
$username = htmlspecialchars($_SESSION['username']);

// Determine the target dashboard based on the user's role
$target_dashboard = '';
if ($user_role == 'patient') {
    $target_dashboard = 'patient_dashboard.php';
} elseif ($user_role == 'doctor') {
    $target_dashboard = 'doctor_dashboard.php';
} elseif ($user_role == 'admin') {
    $target_dashboard = 'admin_dashboard.php';
} elseif ($user_role == 'frontdesk') {
    $target_dashboard = 'frontdesk_dashboard.php';
} elseif ($user_role == 'lab_technician') { // New redirection for lab_technician
    $target_dashboard = 'lab_technician_dashboard.php';
} else {
    // Fallback for unexpected roles or generic entry point
    $target_dashboard = 'index.php';
}

// Close the database connection as it's not needed for this page's display
$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Welcome to TeleMed!</title>
    <!-- Tailwind CSS CDN for modern and responsive styling -->
    <script src="https://cdn.tailwindcss.com"></script>
    <!-- Google Font "Inter" for clean typography -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Inter', sans-serif;
            background-color: #f0f2f5;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            overflow: hidden; /* Hide overflow from animations */
        }

        /* Shine rings animation */
        .loading-container {
            position: relative;
            width: 200px;
            height: 200px;
            display: flex;
            justify-content: center;
            align-items: center;
        }

        .ring {
            position: absolute;
            border: 8px solid transparent;
            border-radius: 50%;
            animation: rotate 2s linear infinite;
        }

        .ring:nth-child(1) {
            width: 180px;
            height: 180px;
            border-top: 8px solid #3b82f6; /* blue-500 */
            border-right: 8px solid #3b82f6;
            animation-delay: 0s;
        }

        .ring:nth-child(2) {
            width: 150px;
            height: 150px;
            border-bottom: 8px solid #22c55e; /* green-500 */
            border-left: 8px solid #22c55e;
            animation-delay: 0.5s;
        }

        .ring:nth-child(3) {
            width: 120px;
            height: 120px;
            border-top: 8px solid #8b5cf6; /* purple-500 */
            border-right: 8px solid #8b5cf6;
            animation-delay: 1s;
        }

        @keyframes rotate {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }

        .welcome-text {
            position: relative;
            z-index: 10; /* Ensure text is above rings */
            font-size: 1.5rem; /* text-2xl */
            font-weight: 600; /* font-semibold */
            color: #1f2937; /* gray-800 */
            text-align: center;
        }

        /* Fade in animation for text */
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .animate-fade-in {
            animation: fadeIn 1s ease-out forwards;
        }
    </style>
</head>
<body class="bg-gray-100">
    <div class="flex flex-col items-center justify-center min-h-screen p-4">
        <div class="loading-container mb-8">
            <div class="ring"></div>
            <div class="ring"></div>
            <div class="ring"></div>
            <span class="welcome-text animate-fade-in">Welcome, <?php echo $username; ?>!</span>
        </div>
        <p class="text-xl text-gray-600 animate-fade-in" style="animation-delay: 0.5s;">Loading your personalized dashboard...</p>
    </div>

    <script>
        // JavaScript to redirect after a delay
        document.addEventListener('DOMContentLoaded', function() {
            // Set the delay in milliseconds (e.g., 3000ms = 3 seconds)
            const delay = 3000; // 3 seconds

            setTimeout(function() {
                // Redirect to the target dashboard
                window.location.href = '<?php echo $target_dashboard; ?>';
            }, delay);
        });
    </script>
</body>
</html>
