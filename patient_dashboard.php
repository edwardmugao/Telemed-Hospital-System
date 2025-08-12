<?php
// patient_dashboard.php

// Include the configuration file to establish database connection and start session
require_once 'config.php';

// Check if the user is logged in and if their role is 'patient'.
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'patient') {
    header("location: login.php");
    exit();
}

$username = htmlspecialchars($_SESSION['username']);
$user_id = $_SESSION['user_id'];

// Determine which content to display in the main area
// Default to 'overview' if no 'page' parameter is set
$page_content = $_GET['page'] ?? 'overview';

// --- Fetch additional patient data for the overview section ---
$patient_data = [];
$overview_error = '';
// SQL to fetch patient profile details from the 'patients_profile' table
$sql_profile = "SELECT full_name, date_of_birth, gender, phone_number FROM patients_profile WHERE user_id = ?";
if ($stmt_profile = $conn->prepare($sql_profile)) {
    $stmt_profile->bind_param("i", $user_id);
    $stmt_profile->execute();
    $result_profile = $stmt_profile->get_result();
    if ($result_profile->num_rows > 0) {
        $patient_data = $result_profile->fetch_assoc();
    } else {
        // If no profile data exists, prompt the user to update their profile
        $overview_error = "Please update your profile to see more details.";
    }
    $stmt_profile->close();
} else {
    // Handle SQL preparation error
    $overview_error = "Error fetching profile data: " . $conn->error;
}


// --- Fetch upcoming appointments for the overview section ---
$upcoming_appointments = [];
// SQL to fetch the next 3 upcoming appointments for the logged-in patient
$sql_appointments = "SELECT a.appointment_date, a.appointment_time, d.full_name AS doctor_name, d.specialization
                     FROM appointments a
                     JOIN doctors_profile d ON a.doctor_id = d.user_id
                     WHERE a.patient_id = ? AND a.status = 'scheduled' AND a.appointment_date >= CURDATE()
                     ORDER BY a.appointment_date ASC, a.appointment_time ASC LIMIT 3";
if ($stmt_appointments = $conn->prepare($sql_appointments)) {
    $stmt_appointments->bind_param("i", $user_id);
    $stmt_appointments->execute();
    $result_appointments = $stmt_appointments->get_result();
    while($row = $result_appointments->fetch_assoc()) {
        $upcoming_appointments[] = $row;
    }
    $stmt_appointments->close();
}

// --- Fetch unread message count for the current patient ---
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


// Close the database connection at the end of the script execution
$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Patient Dashboard - Telemedicine App</title>
    <!-- Tailwind CSS CDN for modern and responsive styling -->
    <script src="https://cdn.tailwindcss.com"></script>
    <!-- Google Font "Inter" for clean typography -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
    <!-- Font Awesome for icons (used in sidebar) -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        body {
            font-family: 'Inter', sans-serif;
            background-color: #f0f2f5;
        }
        /* Sidebar styling */
        .sidebar {
            width: 280px; /* Fixed width for desktop */
            min-width: 280px; /* Ensures it doesn't shrink */
            background-color: #1a202c; /* Dark gray background */
            color: #e2e8f0; /* Light gray text color */
            transition: transform 0.3s ease-in-out; /* Smooth transition for mobile toggle */
            transform: translateX(0); /* Default visible state */
            z-index: 40; /* Ensures sidebar is above other content on mobile */
            box-shadow: 2px 0 5px rgba(0,0,0,0.2); /* Subtle shadow */
        }
        /* Hide sidebar on mobile by default */
        .sidebar.hidden-mobile {
            transform: translateX(-100%); /* Moves sidebar off-screen to the left */
            position: fixed; /* Fixed position for mobile overlay */
            height: 100vh; /* Full height on mobile */
        }
        /* Show sidebar on desktop */
        @media (min-width: 768px) { /* md breakpoint in Tailwind */
            .sidebar.hidden-mobile {
                transform: translateX(0); /* Always visible on desktop */
                position: relative; /* Restores normal flow on desktop */
            }
        }
        /* Styling for sidebar navigation links */
        .sidebar-link {
            display: flex;
            align-items: center;
            padding: 1rem 1.5rem; /* Padding for links */
            border-radius: 0.5rem; /* Rounded corners */
            transition: background-color 0.2s ease, color 0.2s ease; /* Smooth hover effects */
        }
        .sidebar-link:hover {
            background-color: #2d3748; /* Darker gray on hover */
            color: #ffffff; /* White text on hover */
        }
        .sidebar-link.active {
            background-color: #4299e1; /* Blue-500 for active link */
            color: #ffffff; /* White text for active link */
            font-weight: 600; /* Bolder text for active link */
        }
        .sidebar-link i {
            margin-right: 1rem; /* Space between icon and text */
            font-size: 1.25rem; /* Icon size */
        }
        /* Main content area styling */
        .main-content {
            flex-grow: 1; /* Allows main content to take remaining space */
            padding: 1.5rem; /* Padding around content */
            background-color: #f0f2f5; /* Light background color */
        }

        /* Card styles for dashboard overview */
        .dashboard-card {
            background-color: white;
            padding: 1.5rem;
            border-radius: 0.75rem;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1); /* Subtle shadow */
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

    <!-- Mobile Sidebar Toggle Button (visible only on small screens) -->
    <button id="sidebar-toggle" class="md:hidden fixed top-4 left-4 z-50 bg-blue-600 text-white p-3 rounded-full shadow-lg">
        <i class="fas fa-bars"></i> <!-- Hamburger icon -->
    </button>

    <!-- Sidebar Navigation -->
    <aside id="sidebar" class="sidebar hidden-mobile flex flex-col h-screen p-4">
        <div class="flex items-center justify-between mb-8 px-4">
            <h2 class="text-3xl font-extrabold text-white">TeleMed</h2>
            <!-- Close button for mobile sidebar -->
            <button id="sidebar-close" class="md:hidden text-gray-400 hover:text-white focus:outline-none">
                <i class="fas fa-times text-xl"></i> <!-- 'X' icon -->
            </button>
        </div>
        <nav class="flex-grow space-y-2">
            <!-- Sidebar Links -->
            <a href="patient_dashboard.php?page=overview" class="sidebar-link <?php echo ($page_content == 'overview' || !isset($_GET['page'])) ? 'active' : ''; ?>">
                <i class="fas fa-home"></i>
                <span>Overview</span>
            </a>
            <a href="view_appointments.php" class="sidebar-link <?php echo ($page_content == 'view_appointments') ? 'active' : ''; ?>">
                <i class="fas fa-calendar-alt"></i>
                <span>My Appointments</span>
            </a>
            <a href="book_appointment.php" class="sidebar-link <?php echo ($page_content == 'book_appointment') ? 'active' : ''; ?>">
                <i class="fas fa-calendar-plus"></i>
                <span>Book Appointment</span>
            </a>
            <a href="find_doctor.php" class="sidebar-link <?php echo ($page_content == 'find_doctor') ? 'active' : ''; ?>">
                <i class="fas fa-user-md"></i>
                <span>Find a Doctor</span>
            </a>
            <a href="update_profile.php" class="sidebar-link <?php echo ($page_content == 'update_profile') ? 'active' : ''; ?>">
                <i class="fas fa-user-edit"></i>
                <span>Update Profile</span>
            </a>
            <a href="my_health_records.php" class="sidebar-link <?php echo ($page_content == 'my_health_records') ? 'active' : ''; ?>">
                <i class="fas fa-file-medical"></i>
                <span>My Health Records</span>
            </a>
            <a href="messages.php" class="sidebar-link <?php echo ($page_content == 'messages') ? 'active' : ''; ?>">
                <i class="fas fa-comments"></i>
                <span>Messages</span>
                <?php if ($unread_messages_count > 0): ?>
                    <span class="notification-badge"><?php echo $unread_messages_count; ?></span>
                <?php endif; ?>
            </a>
        </nav>
        <div class="mt-auto pt-4 border-t border-gray-700">
            <!-- Logout Link -->
            <a href="logout.php" class="sidebar-link text-red-400 hover:bg-red-700 hover:text-white">
                <i class="fas fa-sign-out-alt"></i>
                <span>Logout</span>
            </a>
        </div>
    </aside>

    <!-- Main Content Area -->
    <div class="main-content flex-grow">
        <header class="bg-white p-6 rounded-lg shadow-md mb-6 flex justify-between items-center">
            <h1 class="text-3xl font-bold text-gray-800">Hello, <?php echo $username; ?>!</h1>
            <div class="text-right">
                <p class="text-gray-600">Patient Dashboard</p>
                <p class="text-sm text-gray-500">Last login: <?php echo date('Y-m-d H:i'); // Placeholder for actual last login time ?></p>
            </div>
        </header>

        <!-- Dynamic Content Area -->
        <section class="dashboard-content">
            <?php
            switch ($page_content) {
                case 'overview':
                    ?>
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                        <!-- Welcome Card -->
                        <div class="dashboard-card bg-gradient-to-r from-blue-500 to-blue-600 text-white">
                            <h3 class="text-2xl font-bold mb-2">Welcome Back!</h3>
                            <p class="text-lg opacity-90">Manage your health journey with ease.</p>
                            <p class="text-sm mt-4">Your personalized health hub.</p>
                        </div>

                        <!-- Profile Summary Card -->
                        <div class="dashboard-card">
                            <h3 class="text-xl font-semibold text-gray-800 mb-4">Your Profile Summary</h3>
                            <?php if (!empty($overview_error)): ?>
                                <p class="text-red-600"><?php echo $overview_error; ?></p>
                                <a href="update_profile.php" class="text-blue-600 hover:underline">Click here to update your profile.</a>
                            <?php elseif (!empty($patient_data)): ?>
                                <p><strong class="text-gray-700">Full Name:</strong> <?php echo htmlspecialchars($patient_data['full_name'] ?? 'N/A'); ?></p>
                                <p><strong class="text-gray-700">Date of Birth:</strong> <?php echo htmlspecialchars($patient_data['date_of_birth'] ?? 'N/A'); ?></p>
                                <p><strong class="text-gray-700">Gender:</strong> <?php echo htmlspecialchars($patient_data['gender'] ?? 'N/A'); ?></p>
                                <p><strong class="text-gray-700">Phone:</strong> <?php echo htmlspecialchars($patient_data['phone_number'] ?? 'N/A'); ?></p>
                                <a href="update_profile.php" class="mt-4 inline-block text-blue-600 hover:underline text-sm">Edit Profile</a>
                            <?php else: ?>
                                <p class="text-gray-600">No profile data available. <a href="update_profile.php" class="text-blue-600 hover:underline">Update your profile</a>.</p>
                            <?php endif; ?>
                        </div>

                        <!-- Upcoming Appointments Card -->
                        <div class="dashboard-card">
                            <h3 class="text-xl font-semibold text-gray-800 mb-4">Upcoming Appointments</h3>
                            <?php if (empty($upcoming_appointments)): ?>
                                <p class="text-gray-600">You have no upcoming appointments.</p>
                                <a href="book_appointment.php" class="mt-4 inline-block bg-green-500 text-white py-2 px-4 rounded-lg text-sm hover:bg-green-600">Book Now</a>
                            <?php else: ?>
                                <ul class="space-y-3">
                                    <?php foreach ($upcoming_appointments as $appt): ?>
                                        <li class="border-b pb-2 last:border-b-0">
                                            <p class="font-medium text-gray-800"><?php echo htmlspecialchars($appt['doctor_name']); ?> (<?php echo htmlspecialchars($appt['specialization']); ?>)</p>
                                            <p class="text-sm text-gray-600"><?php echo htmlspecialchars(date('M d, Y', strtotime($appt['appointment_date']))); ?> at <?php echo htmlspecialchars(date('h:i A', strtotime($appt['appointment_time']))); ?></p>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>
                                <a href="view_appointments.php" class="mt-4 inline-block text-blue-600 hover:underline text-sm">View All Appointments</a>
                            <?php endif; ?>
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

            // Toggle sidebar visibility on mobile
            sidebarToggle.addEventListener('click', function() {
                sidebar.classList.remove('hidden-mobile');
            });

            sidebarClose.addEventListener('click', function() {
                sidebar.classList.add('hidden-mobile');
            });

            // Close sidebar if clicked outside on mobile (only if sidebar is visible)
            document.addEventListener('click', function(event) {
                // Check if the click is outside the sidebar and not on the toggle button
                // And only apply this logic on screens smaller than md (768px)
                if (!sidebar.contains(event.target) && !sidebarToggle.contains(event.target) && window.innerWidth < 768) {
                    sidebar.classList.add('hidden-mobile');
                }
            });
        });
    </script>
</body>
</html>
