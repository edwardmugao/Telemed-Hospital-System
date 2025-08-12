<?php
// doctor_dashboard.php

require_once 'config.php';

// Check if the user is logged in and if their role is 'doctor'.
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'doctor') {
    header("location: login.php");
    exit();
}

$username = htmlspecialchars($_SESSION['username']);
$user_id = $_SESSION['user_id'];

// Determine which content to display in the main area
$page_content = $_GET['page'] ?? 'overview'; // Default to 'overview'

// Initialize messages for feedback
$message = '';
$error_message = '';

// --- Handle marking lab result as read ---
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['action']) && $_POST['action'] == 'mark_lab_result_read') {
    $request_id_to_mark = $_POST['request_id'] ?? null;

    if ($request_id_to_mark) {
        // Update the is_read status for the specific lab result
        // IMPORTANT: Ensure your 'lab_test_results' table has an 'is_read' BOOLEAN column, default FALSE.
        // If not, you'll need to add it: ALTER TABLE lab_test_results ADD COLUMN is_read BOOLEAN DEFAULT FALSE;
        $sql_mark_read = "UPDATE lab_test_results SET is_read = TRUE WHERE request_id = ?";
        if ($stmt_mark_read = $conn->prepare($sql_mark_read)) {
            $stmt_mark_read->bind_param("i", $request_id_to_mark);
            if ($stmt_mark_read->execute()) {
                $message = "Lab result marked as read.";
                // Redirect to prevent form resubmission and refresh the list
                header("Location: doctor_dashboard.php?page=overview");
                exit();
            } else {
                $error_message = "Error marking lab result as read: " . $stmt_mark_read->error;
            }
            $stmt_mark_read->close();
        } else {
            $error_message = "Database error: Could not prepare mark read statement for lab result. " . $conn->error;
        }
    } else {
        $error_message = "Invalid lab result ID provided.";
    }
}

// --- Handle marking referral as read ---
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['action']) && $_POST['action'] == 'mark_referral_read') {
    $referral_id_to_mark = $_POST['referral_id'] ?? null;

    if ($referral_id_to_mark) {
        // Update the is_read status for the specific referral
        // This assumes your 'referrals' table has an 'is_read' BOOLEAN column, default FALSE.
        $sql_mark_read_referral = "UPDATE referrals SET is_read = TRUE WHERE id = ?";
        if ($stmt_mark_read_referral = $conn->prepare($sql_mark_read_referral)) {
            $stmt_mark_read_referral->bind_param("i", $referral_id_to_mark);
            if ($stmt_mark_read_referral->execute()) {
                $message = "Referral marked as read.";
                // Redirect to prevent form resubmission and refresh the list
                header("Location: doctor_dashboard.php?page=overview");
                exit();
            } else {
                $error_message = "Error marking referral as read: " . $stmt_mark_read_referral->error;
            }
            $stmt_mark_read_referral->close();
        } else {
            $error_message = "Database error: Could not prepare mark read statement for referral. " . $conn->error;
        }
    } else {
        $error_message = "Invalid referral ID provided.";
    }
}


// Fetch additional doctor data for the overview
$doctor_data = [];
$overview_error = '';
$sql_profile = "SELECT full_name, specialization, phone_number, clinic_address FROM doctors_profile WHERE user_id = ?";
if ($stmt_profile = $conn->prepare($sql_profile)) {
    $stmt_profile->bind_param("i", $user_id);
    $stmt_profile->execute();
    $result_profile = $stmt_profile->get_result();
    if ($result_profile->num_rows > 0) {
        $doctor_data = $result_profile->fetch_assoc();
    } else {
        $overview_error = "Please update your profile to see more details.";
    }
    $stmt_profile->close();
} else {
    $overview_error = "Error fetching profile data: " . $conn->error;
}

// Fetch upcoming appointments for the overview (for the doctor)
$upcoming_appointments = [];
$sql_appointments = "SELECT a.appointment_date, a.appointment_time, p.full_name AS patient_name, a.reason_for_visit
                     FROM appointments a
                     JOIN patients_profile p ON a.patient_id = p.user_id
                     WHERE a.doctor_id = ? AND a.status = 'scheduled' AND a.appointment_date >= CURDATE()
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

// --- Fetch unread message count for the current doctor ---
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

// --- Fetch recently approved AND UNREAD referrals for notification ---
$approved_referrals_notification = [];
// This query fetches referrals that were approved and belong to the current doctor AND are NOT read
$sql_approved_referrals = "SELECT r.id, p.full_name AS patient_name, r.sent_at
                           FROM referrals r
                           JOIN patients_profile p ON r.patient_id = p.user_id
                           WHERE r.referring_doctor_id = ? AND r.status = 'approved' AND r.is_read = FALSE
                           ORDER BY r.sent_at DESC LIMIT 5"; // Limit to 5 most recent approved and unread
if ($stmt_approved_referrals = $conn->prepare($sql_approved_referrals)) {
    $stmt_approved_referrals->bind_param("i", $user_id);
    $stmt_approved_referrals->execute();
    $result_approved_referrals = $stmt_approved_referrals->get_result();
    while ($row = $result_approved_referrals->fetch_assoc()) {
        $approved_referrals_notification[] = $row;
    }
    $stmt_approved_referrals->close();
}

// --- Fetch recent completed AND UNREAD lab results for notification ---
$recent_lab_results = [];
$sql_recent_lab_results = "SELECT ltr.id AS request_id, ltr.test_type, ltrs.result_date, pp.full_name AS patient_name
                           FROM lab_test_requests ltr
                           JOIN lab_test_results ltrs ON ltr.id = ltrs.request_id
                           JOIN patients_profile pp ON ltr.patient_id = pp.user_id
                           WHERE ltr.doctor_id = ? AND ltr.status = 'completed' AND ltrs.is_read = FALSE
                           ORDER BY ltrs.result_date DESC LIMIT 5";
if ($stmt_lab_results = $conn->prepare($sql_recent_lab_results)) {
    $stmt_lab_results->bind_param("i", $user_id);
    $stmt_lab_results->execute();
    $result_lab_results = $stmt_lab_results->get_result();
    while ($row = $result_lab_results->fetch_assoc()) {
        $recent_lab_results[] = $row;
    }
    $stmt_lab_results->close();
} else {
    error_log("Error fetching recent lab results: " . $conn->error);
}


// Fetch the latest active announcement using the existing $conn
$current_active_announcement = null;
$sql_active_announcement = "SELECT announcement_text FROM system_announcements WHERE is_active = TRUE ORDER BY posted_at DESC LIMIT 1";
if ($result_announcement = $conn->query($sql_active_announcement)) {
    if ($result_announcement->num_rows > 0) {
        $current_active_announcement = $result_announcement->fetch_assoc()['announcement_text'];
    }
    $result_announcement->free();
} else {
    error_log("Error fetching announcements: " . $conn->error);
}

// Close the database connection at the very end of the script
$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Doctor Dashboard - Telemedicine App</title>
    <script src="https://cdn.tailwindcss.com"></script>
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
            overflow-y: auto; /* Added to make sidebar scrollable if content exceeds height */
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
        .alert-info {
            background-color: #dbeafe; /* blue-100 */
            border-color: #93c5fd; /* blue-300 */
            color: #1e40af; /* blue-800 */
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
            <h2 class="text-3xl font-extrabold text-white">TeleMed</h2>
            <button id="sidebar-close" class="md:hidden text-gray-400 hover:text-white focus:outline-none">
                <i class="fas fa-times text-xl"></i>
            </button>
        </div>
        <nav class="flex-grow space-y-2">
            <a href="doctor_dashboard.php?page=overview" class="sidebar-link <?php echo ($page_content == 'overview' || !isset($_GET['page'])) ? 'active' : ''; ?>">
                <i class="fas fa-home"></i>
                <span>Overview</span>
            </a>
            <a href="view_doctor_appointments.php" class="sidebar-link <?php echo ($page_content == 'view_doctor_appointments') ? 'active' : ''; ?>">
                <i class="fas fa-calendar-check"></i>
                <span>My Appointments</span>
            </a>
            <a href="manage_patient_records.php" class="sidebar-link <?php echo ($page_content == 'manage_patient_records') ? 'active' : ''; ?>">
                <i class="fas fa-notes-medical"></i>
                <span>Patient Records</span>
            </a>
            <a href="update_availability.php" class="sidebar-link <?php echo ($page_content == 'update_availability') ? 'active' : ''; ?>">
                <i class="fas fa-clock"></i>
                <span>Update Availability</span>
            </a>
            <a href="update_profile.php" class="sidebar-link <?php echo ($page_content == 'update_profile') ? 'active' : ''; ?>">
                <i class="fas fa-user-edit"></i>
                <span>Update Profile</span>
            </a>
            <a href="create_referral.php" class="sidebar-link <?php echo ($page_content == 'create_referral') ? 'active' : ''; ?>">
                <i class="fas fa-paper-plane"></i>
                <span>Create Referral</span>
            </a>
            <a href="create_lab_test_request.php" class="sidebar-link <?php echo ($page_content == 'create_lab_test_request') ? 'active' : ''; ?>">
                <i class="fas fa-flask"></i>
                <span>Request Lab Test</span>
            </a>
            <a href="view_lab_results.php" class="sidebar-link <?php echo ($page_content == 'view_lab_results') ? 'active' : ''; ?>">
                <i class="fas fa-microscope"></i>
                <span>View Lab Results</span>
            </a>
            <a href="messages.php" class="sidebar-link <?php echo ($page_content == 'messages') ? 'active' : ''; ?>">
                <i class="fas fa-comments"></i>
                <span>Messages</span>
                <?php if ($unread_messages_count > 0): ?>
                    <span class="notification-badge"><?php echo $unread_messages_count; ?></span>
                <?php endif; ?>
            </a>
            <a href="my_statistics.php" class="sidebar-link <?php echo ($page_content == 'my_statistics') ? 'active' : ''; ?>">
                <i class="fas fa-chart-bar"></i>
                <span>My Statistics</span>
            </a>
            <!-- New link for Generate Reports -->
            <a href="generate_doctor_report.php" class="sidebar-link <?php echo ($page_content == 'generate_reports') ? 'active' : ''; ?>">
                <i class="fas fa-chart-line"></i>
                <span>Generate Reports</span>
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
            <h1 class="text-3xl font-bold text-gray-800">Hello, Doctor <?php echo $username; ?>!</h1>
            <div class="text-right">
                <p class="text-gray-600">Doctor Dashboard</p>
                <p class="text-sm text-gray-500">Last login: <?php echo date('Y-m-d H:i'); // Placeholder ?></p>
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

        <?php if (!empty($message)): ?>
            <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded relative mb-4" role="alert">
                <strong class="font-bold">Success!</strong>
                <span class="block sm:inline"><?php echo $message; ?></span>
            </div>
        <?php endif; ?>
        <?php if (!empty($error_message)): ?>
            <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded relative mb-4" role="alert">
                <strong class="font-bold">Error!</strong>
                <span class="block sm:inline"><?php echo $error_message; ?></span>
            </div>
        <?php endif; ?>

        <!-- Dynamic Content Area -->
        <section class="dashboard-content">
            <?php
            switch ($page_content) {
                case 'overview':
                    ?>
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                        <!-- Welcome Card -->
                        <div class="dashboard-card bg-gradient-to-r from-indigo-500 to-indigo-600 text-white">
                            <h3 class="text-2xl font-bold mb-2">Welcome Back, Doctor!</h3>
                            <p class="text-lg opacity-90">Manage your practice and connect with patients.</p>
                            <p class="text-sm mt-4">Your professional health hub.</p>
                        </div>

                        <!-- Profile Summary Card -->
                        <div class="dashboard-card">
                            <h3 class="text-xl font-semibold text-gray-800 mb-4">Your Profile Summary</h3>
                            <?php if (!empty($overview_error)): ?>
                                <p class="text-red-600"><?php echo $overview_error; ?></p>
                                <a href="update_profile.php" class="text-blue-600 hover:underline">Click here to update your profile.</a>
                            <?php elseif (!empty($doctor_data)): ?>
                                <p><strong class="text-gray-700">Full Name:</strong> <?php echo htmlspecialchars($doctor_data['full_name'] ?? 'N/A'); ?></p>
                                <p><strong class="text-700">Specialization:</strong> <?php echo htmlspecialchars($doctor_data['specialization'] ?? 'N/A'); ?></p>
                                <p><strong class="text-gray-700">Phone:</strong> <?php echo htmlspecialchars($doctor_data['phone_number'] ?? 'N/A'); ?></p>
                                <p><strong class="text-gray-700">Clinic:</strong> <?php echo htmlspecialchars($doctor_data['clinic_address'] ?? 'N/A'); ?></p>
                                <a href="update_profile.php" class="mt-4 inline-block text-blue-600 hover:underline text-sm">Edit Profile</a>
                            <?php else: ?>
                                <p class="text-gray-600">No profile data available. <a href="update_profile.php" class="text-blue-600 hover:underline">Update your profile</a>.</p>
                            <?php endif; ?>
                        </div>

                        <!-- Upcoming Appointments Card (for doctor) -->
                        <div class="dashboard-card">
                            <h3 class="text-xl font-semibold text-gray-800 mb-4">Upcoming Appointments</h3>
                            <?php if (empty($upcoming_appointments)): ?>
                                <p class="text-gray-600">You have no upcoming appointments.</p>
                                <a href="update_availability.php" class="mt-4 inline-block bg-green-500 text-white py-2 px-4 rounded-lg text-sm hover:bg-green-600">Update Availability</a>
                            <?php else: ?>
                                <ul class="space-y-3">
                                    <?php foreach ($upcoming_appointments as $appt): ?>
                                        <li class="border-b pb-2 last:border-b-0">
                                            <p class="font-medium text-gray-800">Patient: <?php echo htmlspecialchars($appt['patient_name']); ?></p>
                                            <p class="text-sm text-gray-600"><?php echo htmlspecialchars(date('M d, Y', strtotime($appt['appointment_date']))); ?> at <?php echo htmlspecialchars(date('h:i A', strtotime($appt['appointment_time']))); ?></p>
                                            <p class="text-xs text-gray-500">Reason: <?php echo htmlspecialchars(substr($appt['reason_for_visit'], 0, 50)) . (strlen($appt['reason_for_visit']) > 50 ? '...' : ''); ?></p>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>
                                <a href="view_doctor_appointments.php" class="mt-4 inline-block text-blue-600 hover:underline text-sm">View All Appointments</a>
                            <?php endif; ?>
                        </div>

                        <!-- Approved Referrals Notification/Print Section -->
                        <div class="dashboard-card lg:col-span-3">
                            <h3 class="text-xl font-semibold text-gray-800 mb-4">Approved Referrals Ready for Print</h3>
                            <?php if (empty($approved_referrals_notification)): ?>
                                <p class="text-gray-600">No new approved referrals to print.</p>
                            <?php else: ?>
                                <div class="bg-blue-100 border border-blue-300 text-blue-800 px-4 py-3 rounded relative mb-4" role="alert">
                                    <strong class="font-bold">Notification:</strong>
                                    <span class="block sm:inline">You have new approved referrals ready to be printed!</span>
                                </div>
                                <ul class="space-y-3">
                                    <?php foreach ($approved_referrals_notification as $referral): ?>
                                        <li class="border-b pb-2 last:border-b-0 flex justify-between items-center">
                                            <div>
                                                <p class="font-medium text-gray-800">Referral for Patient: <?php echo htmlspecialchars($referral['patient_name']); ?></p>
                                                <p class="text-sm text-gray-600">Approved on: <?php echo htmlspecialchars(date('M d, Y H:i', strtotime($referral['sent_at']))); ?></p>
                                            </div>
                                            <div class="flex space-x-2">
                                                <a href="print_referral.php?id=<?php echo htmlspecialchars($referral['id']); ?>" target="_blank"
                                                   class="bg-blue-500 hover:bg-blue-600 text-white font-bold py-1 px-3 rounded text-sm">
                                                    <i class="fas fa-print mr-1"></i> Print Letter
                                                </a>
                                                <form action="doctor_dashboard.php" method="post" class="inline-block">
                                                    <input type="hidden" name="action" value="mark_referral_read">
                                                    <input type="hidden" name="referral_id" value="<?php echo htmlspecialchars($referral['id']); ?>">
                                                    <button type="submit"
                                                            class="bg-gray-500 hover:bg-gray-600 text-white font-bold py-1 px-3 rounded text-xs">
                                                        <i class="fas fa-check-double mr-1"></i> Mark as Read
                                                    </button>
                                                </form>
                                            </div>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>
                            <?php endif; ?>
                        </div>

                        <!-- Recent Lab Results Section -->
                        <div class="dashboard-card lg:col-span-3">
                            <h3 class="text-xl font-semibold text-gray-800 mb-4">Recent Lab Results</h3>
                            <?php if (empty($recent_lab_results)): ?>
                                <p class="text-gray-600">No new lab results for your patients.</p>
                                <a href="create_lab_test_request.php" class="mt-4 inline-block bg-purple-500 text-white py-2 px-4 rounded-lg text-sm hover:bg-purple-600">Request New Lab Test</a>
                            <?php else: ?>
                                <div class="bg-purple-100 border border-purple-300 text-purple-800 px-4 py-3 rounded relative mb-4" role="alert">
                                    <strong class="font-bold">Notification:</strong>
                                    <span class="block sm:inline">New lab results are available for your patients!</span>
                                </div>
                                <ul class="space-y-3">
                                    <?php foreach ($recent_lab_results as $result): ?>
                                        <li class="border-b pb-2 last:border-b-0 flex justify-between items-center">
                                            <div>
                                                <p class="font-medium text-gray-800">Test: <?php echo htmlspecialchars($result['test_type']); ?> for Patient: <?php echo htmlspecialchars($result['patient_name']); ?></p>
                                                <p class="text-sm text-gray-600">Completed on: <?php echo htmlspecialchars(date('M d, Y H:i', strtotime($result['result_date']))); ?></p>
                                            </div>
                                            <div class="flex space-x-2">
                                                <a href="view_lab_results.php?request_id=<?php echo htmlspecialchars($result['request_id']); ?>"
                                                   class="bg-purple-500 hover:bg-purple-600 text-white font-bold py-1 px-3 rounded text-xs">
                                                    <i class="fas fa-eye mr-1"></i> View Result
                                                </a>
                                                <form action="doctor_dashboard.php" method="post" class="inline-block">
                                                    <input type="hidden" name="action" value="mark_lab_result_read">
                                                    <input type="hidden" name="request_id" value="<?php echo htmlspecialchars($result['request_id']); ?>">
                                                    <button type="submit"
                                                            class="bg-gray-500 hover:bg-gray-600 text-white font-bold py-1 px-3 rounded text-xs">
                                                        <i class="fas fa-check-double mr-1"></i> Mark as Read
                                                    </button>
                                                </form>
                                            </div>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>
                                <a href="view_lab_results.php" class="mt-4 inline-block text-blue-600 hover:underline text-sm">View All Lab Results</a>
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
