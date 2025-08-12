<?php
// admin_dashboard.php

require_once 'config.php';

// Check if the user is logged in and if their role is 'admin'.
// If not, redirect them to the login page to prevent unauthorized access.
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("location: login.php");
    exit();
}

$username = htmlspecialchars($_SESSION['username']);
$user_id = $_SESSION['user_id']; // Admin user ID

// Determine which content to display in the main area
$page_content = $_GET['page'] ?? 'overview'; // Default to 'overview'

// --- Fetching Admin Dashboard Overview Data ---
$total_patients = 0;
$total_doctors = 0;
$upcoming_appointments_count = 0;
$pending_referrals_count = 0; // Assuming a 'referrals' table exists with a 'status' column

// Count Total Patients
$sql_patients = "SELECT COUNT(*) AS count FROM users WHERE role = 'patient'";
if ($result = $conn->query($sql_patients)) {
    $row = $result->fetch_assoc();
    $total_patients = $row['count'];
    $result->free();
}

// Count Total Doctors
$sql_doctors = "SELECT COUNT(*) AS count FROM users WHERE role = 'doctor'";
if ($result = $conn->query($sql_doctors)) {
    $row = $result->fetch_assoc();
    $total_doctors = $row['count'];
    $result->free();
}

// Count Upcoming Appointments (scheduled and in the future)
$sql_upcoming_appointments = "SELECT COUNT(*) AS count FROM appointments WHERE status = 'scheduled' AND appointment_date >= CURDATE()";
if ($result = $conn->query($sql_upcoming_appointments)) {
    $row = $result->fetch_assoc();
    $upcoming_appointments_count = $row['count'];
    $result->free();
}

// Count Pending Referrals (assuming 'referrals' table and 'status' column)
$sql_pending_referrals = "SELECT COUNT(*) AS count FROM referrals WHERE status = 'pending'";
if ($result = $conn->query($sql_pending_referrals)) {
    $row = $result->fetch_assoc();
    $pending_referrals_count = $row['count'];
    $result->free();
} else {
    // Handle case where 'referrals' table might not exist or query fails
    error_log("Error fetching pending referrals: " . $conn->error);
    $pending_referrals_count = "N/A (Table Error)";
}

// Fetch the latest active announcement
$current_active_announcement = null;
$sql_active_announcement = "SELECT announcement_text FROM system_announcements WHERE is_active = TRUE ORDER BY posted_at DESC LIMIT 1";
if ($result_announcement = $conn->query($sql_active_announcement)) {
    if ($result_announcement->num_rows > 0) {
        $current_active_announcement = $result_announcement->fetch_assoc()['announcement_text'];
    }
    $result_announcement->free();
}

// --- Fetch unread message count for the current admin ---
$unread_messages_count = 0;
$sql_unread_count = "SELECT COUNT(*) AS unread_count FROM messages WHERE receiver_id = ? AND is_read = FALSE";
if ($stmt_unread = $conn->prepare($sql_unread_count)) {
    $stmt_unread->bind_param("i", $user_id);
    $stmt_unread->execute();
    $result_unread = $stmt_unread->get_result();
    $row_unread = $result_unread->fetch_assoc();
    $unread_messages_count = $row_unread['unread_count'];
    $stmt_unread->close();
}


$conn->close(); // Close the database connection
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - TeleMed App</title>
    <!-- Tailwind CSS CDN for modern and responsive styling -->
    <script src="https://cdn.tailwindcss.com"></script>
    <!-- Google Font "Inter" for clean typography -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
    <!-- Font Awesome for icons -->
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
        @media (min-width: 768px) { /* md breakpoint */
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
            background-color: #2d3748; /* darker gray */
            color: #ffffff;
        }
        .sidebar-link.active {
            background-color: #4299e1; /* blue-500 */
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
        /* Notification badge style */
        .notification-badge {
            background-color: #ef4444; /* Red-500 */
            color: white;
            font-size: 0.75rem; /* text-xs */
            font-weight: bold;
            border-radius: 9999px; /* full rounded */
            padding: 0.125rem 0.5rem; /* py-0.5 px-2 */
            margin-left: auto; /* Pushes to the right */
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
            <h2 class="text-3xl font-extrabold text-white">Admin Panel</h2>
            <button id="sidebar-close" class="md:hidden text-gray-400 hover:text-white focus:outline-none">
                <i class="fas fa-times text-xl"></i>
            </button>
        </div>
        <nav class="flex-grow space-y-2">
            <a href="admin_dashboard.php?page=overview" class="sidebar-link <?php echo ($page_content == 'overview' || !isset($_GET['page'])) ? 'active' : ''; ?>">
                <i class="fas fa-tachometer-alt"></i>
                <span>Dashboard Overview</span>
            </a>
            <a href="admin_register_user.php" class="sidebar-link <?php echo ($page_content == 'admin_register_user') ? 'active' : ''; ?>">
                <i class="fas fa-user-plus"></i>
                <span>Register New User</span>
            </a>
            <a href="manage_users.php" class="sidebar-link <?php echo ($page_content == 'manage_users') ? 'active' : ''; ?>">
                <i class="fas fa-users-cog"></i>
                <span>Manage Users</span>
            </a>
            <a href="manage_referrals.php" class="sidebar-link <?php echo ($page_content == 'manage_referrals') ? 'active' : ''; ?>">
                <i class="fas fa-share-square"></i>
                <span>Manage Referrals</span>
            </a>
            <a href="generate_reports.php" class="sidebar-link <?php echo ($page_content == 'generate_reports') ? 'active' : ''; ?>">
                <i class="fas fa-chart-line"></i>
                <span>Generate Reports</span>
            </a>
            <a href="messages.php" class="sidebar-link <?php echo ($page_content == 'messages') ? 'active' : ''; ?>">
                <i class="fas fa-comments"></i>
                <span>Messages</span>
                <?php if ($unread_messages_count > 0): ?>
                    <span class="notification-badge"><?php echo $unread_messages_count; ?></span>
                <?php endif; ?>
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
            <h1 class="text-3xl font-bold text-gray-800">Admin Panel</h1>
            <div class="text-right">
                <p class="text-gray-600">Welcome, <?php echo $username; ?>!</p>
                <p class="text-sm text-gray-500">Administrator Access</p>
            </div>
        </header>

        <?php if ($current_active_announcement): ?>
            <div class="bg-blue-100 border-l-4 border-blue-500 text-blue-700 p-4 mb-6 rounded-lg shadow-sm" role="alert">
                <div class="flex items-center">
                    <div class="py-1"><i class="fas fa-bullhorn text-xl mr-3"></i></div>
                    <div>
                        <p class="font-bold">System Announcement:</p>
                        <p class="text-sm"><?php echo htmlspecialchars($current_active_announcement); ?></p>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <!-- Dynamic Content Area -->
        <section class="dashboard-content">
            <?php
            switch ($page_content) {
                case 'overview':
                    ?>
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                        <!-- Admin Welcome Card -->
                        <div class="dashboard-card bg-gradient-to-r from-purple-500 to-purple-600 text-white">
                            <h3 class="text-2xl font-bold mb-2">System Overview</h3>
                            <p class="text-lg opacity-90">Manage and monitor your telemedicine platform.</p>
                            <p class="text-sm mt-4">Full administrative control.</p>
                        </div>

                        <!-- Quick Stats -->
                        <div class="dashboard-card">
                            <h3 class="text-xl font-semibold text-gray-800 mb-4">Quick Stats</h3>
                            <p class="text-gray-700 mb-2"><strong class="text-purple-700">Total Patients:</strong> <span class="font-bold"><?php echo $total_patients; ?></span></p>
                            <p class="text-gray-700 mb-2"><strong class="text-purple-700">Total Doctors:</strong> <span class="font-bold"><?php echo $total_doctors; ?></span></p>
                            <p class="text-gray-700 mb-2"><strong class="text-purple-700">Upcoming Appointments:</strong> <span class="font-bold"><?php echo $upcoming_appointments_count; ?></span></p>
                            <p class="text-gray-700"><strong class="text-purple-700">Pending Referrals:</strong> <span class="font-bold"><?php echo $pending_referrals_count; ?></span></p>
                        </div>

                        <!-- Quick Actions -->
                        <div class="dashboard-card">
                            <h3 class="text-xl font-semibold text-gray-800 mb-4">Quick Actions</h3>
                            <ul class="space-y-2">
                                <li><a href="admin_register_user.php" class="text-blue-600 hover:underline"><i class="fas fa-user-plus mr-2"></i> Register New User</a></li>
                                <li><a href="manage_users.php" class="text-blue-600 hover:underline"><i class="fas fa-users mr-2"></i> View All Users</a></li>
                                <li><a href="manage_referrals.php" class="text-blue-600 hover:underline"><i class="fas fa-check-square mr-2"></i> Review Referrals</a></li>
                                <li><a href="generate_reports.php" class="text-blue-600 hover:underline"><i class="fas fa-chart-bar mr-2"></i> Generate System Reports</a></li>
                            </ul>
                        </div>
                    </div>
                    <?php
                    break;
                default:
                    echo '<h2 class="text-3xl font-bold text-center text-gray-800 mb-6">Page Not Found</h2>';
                    echo '<p class="text-center text-gray-600">The requested page could not be found.</p>';
                    break;
            }
            ?>
        </section>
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
