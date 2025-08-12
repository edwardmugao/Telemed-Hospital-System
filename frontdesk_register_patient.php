<?php
// frontdesk_register_patient.php

require_once 'config.php';

// Check if the user is logged in and if their role is 'frontdesk'.
// Only front desk can access this page to register new patients.
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'frontdesk') {
    header("location: login.php");
    exit();
}

$username = htmlspecialchars($_SESSION['username']);
$error = "";
$success_message = "";

// Include the registration processing logic
// This will handle the POST request and set $error or $_SESSION messages
// Ensure that register.php is designed to handle this inclusion without direct output.
include 'register.php';

// After including register.php, check for session messages
if (isset($_SESSION['registration_success_message'])) {
    $success_message = $_SESSION['registration_success_message'];
    unset($_SESSION['registration_success_message']); // Clear the message
}
if (isset($_SESSION['registration_error_message'])) {
    $error = $_SESSION['registration_error_message'];
    unset($_SESSION['registration_error_message']); // Clear the message
}

// Re-establish connection if it was closed by register.php for displaying the page
if (!$conn || $conn->connect_error) {
    require_once 'config.php';
}

$conn->close(); // Close connection at the end of this script
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Front Desk - Register New Patient</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        body {
            font-family: 'Inter', sans-serif;
            background-color: #f0f2f5;
        }
        .sidebar {
            width: 280px;
            min-width: 280px;
            background-color: #1a202c; /* dark gray */
            color: #e2e8f0; /* light gray */
            transition: transform 0.3s ease-in-out;
            transform: translateX(0);
            z-index: 40;
            box-shadow: 2px 0 5px rgba(0,0,0,0.2);
            overflow-y: auto;
        }
        .sidebar.hidden-mobile {
            transform: translateX(-100%);
            position: fixed;
            height: 100vh;
        }
        @media (min-width: 768px) {
            .sidebar.hidden-mobile {
                transform: translateX(0);
                position: relative;
            }
        }
        .sidebar-link {
            display: flex;
            align-items: center;
            padding: 1rem 1.5rem;
            border-radius: 0.5rem;
            transition: background-color 0.2s ease, color 0.2s ease;
        }
        .sidebar-link:hover {
            background-color: #2d3748;
            color: #ffffff;
        }
        .sidebar-link.active {
            background-color: #4299e1;
            color: #ffffff;
            font-weight: 600;
        }
        .sidebar-link i {
            margin-right: 1rem;
            font-size: 1.25rem;
        }
        .main-content {
            flex-grow: 1;
            padding: 1.5rem;
            background-color: #f0f2f5;
        }
        .dashboard-card {
            background-color: white;
            padding: 1.5rem;
            border-radius: 0.75rem;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }
    </style>
</head>
<body class="flex min-h-screen">

    <!-- Mobile Sidebar Toggle Button -->
    <button id="sidebar-toggle" class="md:hidden fixed top-4 left-4 z-50 bg-blue-600 text-white p-3 rounded-full shadow-lg">
        <i class="fas fa-bars"></i>
    </button>

    <!-- Sidebar -->
    <aside id="sidebar" class="sidebar hidden-mobile flex flex-col h-screen p-4">
        <div class="flex items-center justify-between mb-8 px-4">
            <h2 class="text-3xl font-extrabold text-white">Front Desk</h2>
            <button id="sidebar-close" class="md:hidden text-gray-400 hover:text-white focus:outline-none">
                <i class="fas fa-times text-xl"></i>
            </button>
        </div>
        <nav class="flex-grow space-y-2">
            <a href="frontdesk_dashboard.php?page=overview" class="sidebar-link">
                <i class="fas fa-tachometer-alt"></i>
                <span>Dashboard Overview</span>
            </a>
            <a href="frontdesk_register_patient.php" class="sidebar-link active">
                <i class="fas fa-user-plus"></i>
                <span>Register New Patient</span>
            </a>
            <a href="frontdesk_manage_patients.php" class="sidebar-link">
                <i class="fas fa-users"></i>
                <span>Manage Patients</span>
            </a>
            <a href="frontdesk_view_appointments.php" class="sidebar-link">
                <i class="fas fa-calendar-alt"></i>
                <span>View Appointments</span>
            </a>
            <a href="messages.php" class="sidebar-link">
                <i class="fas fa-comments"></i>
                <span>Messages</span>
            </a>
            <a href="settings.php" class="sidebar-link">
                <i class="fas fa-cogs"></i>
                <span>Settings</span>
            </a>
        </nav>
        <div class="mt-auto pt-4 border-t border-gray-700">
            <a href="logout.php" class="sidebar-link text-red-400 hover:bg-red-700 hover:text-white">
                <i class="fas fa-sign-out-alt"></i>
                <span>Logout</span>
            </a>
        </div>
    </aside>

    <!-- Main Content Area -->
    <div class="main-content flex-grow">
        <header class="bg-white p-6 rounded-lg shadow-md mb-6 flex justify-between items-center">
            <h1 class="text-3xl font-bold text-gray-800">Register New Patient</h1>
            <div class="text-right">
                <p class="text-gray-600">Welcome, <?php echo $username; ?>!</p>
                <p class="text-sm text-gray-500">Front Desk Access</p>
            </div>
        </header>

        <div class="dashboard-card p-8">
            <h2 class="text-2xl font-bold text-gray-800 mb-6">Register New Patient Account</h2>
            <?php if (!empty($error)): ?>
                <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded relative mb-4" role="alert">
                    <strong class="font-bold">Error!</strong>
                    <span class="block sm:inline"><?php echo $error; ?></span>
                </div>
            <?php endif; ?>
            <?php if (!empty($success_message)): ?>
                <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded relative mb-4" role="alert">
                    <strong class="font-bold">Success!</strong>
                    <span class="block sm:inline"><?php echo $success_message; ?></span>
                </div>
            <?php endif; ?>
            <form action="frontdesk_register_patient.php" method="post" class="space-y-4">
                <input type="hidden" name="role" value="patient"> <!-- Fixed role for patient registration -->
                <div>
                    <label for="full_name" class="block text-gray-700 text-sm font-semibold mb-2">Full Name:</label>
                    <input type="text" id="full_name" name="full_name" required
                           value="<?php echo htmlspecialchars($_POST['full_name'] ?? ''); ?>"
                           class="shadow-sm appearance-none border rounded-lg w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                </div>
                <div>
                    <label for="username" class="block text-gray-700 text-sm font-semibold mb-2">Username:</label>
                    <input type="text" id="username" name="username" required
                           value="<?php echo htmlspecialchars($_POST['username'] ?? ''); ?>"
                           class="shadow-sm appearance-none border rounded-lg w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                </div>
                <div>
                    <label for="email" class="block text-gray-700 text-sm font-semibold mb-2">Email:</label>
                    <input type="email" id="email" name="email" required
                           value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>"
                           class="shadow-sm appearance-none border rounded-lg w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                </div>
                <div>
                    <label for="password" class="block text-gray-700 text-sm font-semibold mb-2">Password:</label>
                    <input type="password" id="password" name="password" required
                           class="shadow-sm appearance-none border rounded-lg w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                </div>
                <button type="submit"
                        class="w-full bg-blue-600 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded-lg focus:outline-none focus:shadow-outline transition duration-200 ease-in-out transform hover:scale-105">
                    Register Patient
                </button>
            </form>
        </div>
    </div>

    <!-- JavaScript for Sidebar Toggle -->
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const sidebarToggle = document.getElementById('sidebar-toggle');
            const sidebarClose = document.getElementById('sidebar-close');
            const sidebar = document.getElementById('sidebar');

            sidebarToggle.addEventListener('click', function() {
                sidebar.classList.remove('hidden-mobile');
            });

            sidebarClose.addEventListener('click', function() {
                sidebar.classList.add('hidden-mobile');
            });

            // Close sidebar if clicked outside on mobile
            document.addEventListener('click', function(event) {
                if (!sidebar.contains(event.target) && !sidebarToggle.contains(event.target) && window.innerWidth < 768) {
                    sidebar.classList.add('hidden-mobile');
                }
            });
        });
    </script>
</body>
</html>
