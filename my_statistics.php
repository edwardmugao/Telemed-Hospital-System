<?php
// my_statistics.php

require_once 'config.php';

// Check if the user is logged in and if their role is 'doctor'.
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'doctor') {
    header("location: login.php");
    exit();
}

$doctor_id = $_SESSION['user_id'];

// Initialize statistics variables
$total_appointments = 0;
$completed_appointments = 0;
$scheduled_appointments = 0;
$cancelled_appointments = 0;
$total_patients_seen = 0;
$referrals_created = 0;
$referrals_approved = 0;
$referrals_pending = 0;
$referrals_rejected = 0;
$messages_sent = 0;
$messages_received = 0;
$average_rating = 0.0; // Assuming this is stored in doctors_profile

$error_message = '';

// --- Fetch Statistics ---

// 1. Fetch total appointments and their statuses
$sql_appointments_count = "SELECT status, COUNT(*) AS count FROM appointments WHERE doctor_id = ? GROUP BY status";
if ($stmt = $conn->prepare($sql_appointments_count)) {
    $stmt->bind_param("i", $doctor_id);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $total_appointments += $row['count'];
        switch ($row['status']) {
            case 'completed':
                $completed_appointments = $row['count'];
                break;
            case 'scheduled':
                $scheduled_appointments = $row['count'];
                break;
            case 'cancelled':
                $cancelled_appointments = $row['count'];
                break;
        }
    }
    $stmt->close();
} else {
    $error_message .= "Error fetching appointment counts: " . $conn->error . "<br>";
}

// 2. Count unique patients seen (from completed appointments)
$sql_patients_seen = "SELECT COUNT(DISTINCT patient_id) AS count FROM appointments WHERE doctor_id = ? AND status = 'completed'";
if ($stmt = $conn->prepare($sql_patients_seen)) {
    $stmt->bind_param("i", $doctor_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();
    $total_patients_seen = $row['count'];
    $stmt->close();
} else {
    $error_message .= "Error fetching unique patients seen: " . $conn->error . "<br>";
}

// 3. Fetch average rating (assuming doctors_profile has average_rating)
$sql_rating = "SELECT average_rating FROM doctors_profile WHERE user_id = ?";
if ($stmt = $conn->prepare($sql_rating)) {
    $stmt->bind_param("i", $doctor_id);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($row = $result->fetch_assoc()) {
        $average_rating = $row['average_rating'] ?? 0.0;
    }
    $stmt->close();
} else {
    $error_message .= "Error fetching average rating: " . $conn->error . "<br>";
}

// 4. Referrals Created and their statuses
$sql_referrals_count = "SELECT status, COUNT(*) AS count FROM referrals WHERE referring_doctor_id = ? GROUP BY status";
if ($stmt = $conn->prepare($sql_referrals_count)) {
    $stmt->bind_param("i", $doctor_id);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $referrals_created += $row['count']; // Sum up all referrals
        switch ($row['status']) {
            case 'approved':
                $referrals_approved = $row['count'];
                break;
            case 'pending':
                $referrals_pending = $row['count'];
                break;
            case 'rejected':
                $referrals_rejected = $row['count'];
                break;
        }
    }
    $stmt->close();
} else {
    $error_message .= "Error fetching referral counts: " . $conn->error . "<br>";
}

// 5. Messages Sent
$sql_messages_sent = "SELECT COUNT(*) AS count FROM messages WHERE sender_id = ?";
if ($stmt = $conn->prepare($sql_messages_sent)) {
    $stmt->bind_param("i", $doctor_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();
    $messages_sent = $row['count'];
    $stmt->close();
} else {
    $error_message .= "Error fetching messages sent: " . $conn->error . "<br>";
}

// 6. Messages Received
$sql_messages_received = "SELECT COUNT(*) AS count FROM messages WHERE receiver_id = ?";
if ($stmt = $conn->prepare($sql_messages_received)) {
    $stmt->bind_param("i", $doctor_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();
    $messages_received = $row['count'];
    $stmt->close();
} else {
    $error_message .= "Error fetching messages received: " . $conn->error . "<br>";
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Statistics - Doctor TeleMed</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        body {
            font-family: 'Inter', sans-serif;
            background-color: #f0f2f5;
        }
        .stats-card {
            background-color: white;
            padding: 1.5rem;
            border-radius: 0.75rem;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.05);
            text-align: center;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
        }
        .stats-card .icon {
            font-size: 2.5rem;
            margin-bottom: 0.5rem;
            color: #4c51bf; /* indigo-700 */
        }
        .stats-card .value {
            font-size: 2.25rem; /* text-4xl */
            font-weight: bold;
            color: #1a202c; /* gray-900 */
        }
        .stats-card .label {
            font-size: 1rem; /* text-base */
            color: #4a5568; /* gray-700 */
            margin-top: 0.25rem;
        }
    </style>
</head>
<body class="flex flex-col min-h-screen bg-gray-100">
    <header class="bg-white shadow-md py-4">
        <div class="container mx-auto px-4 flex justify-between items-center">
            <h1 class="text-2xl font-bold text-gray-800">My Statistics</h1>
            <a href="doctor_dashboard.php" class="text-blue-600 hover:underline">Back to Dashboard</a>
        </div>
    </header>

    <main class="flex-grow flex flex-col items-center p-4">
        <div class="bg-white p-8 rounded-lg shadow-xl w-full max-w-4xl">
            <h2 class="text-3xl font-bold text-center text-indigo-700 mb-6">Your Performance Overview</h2>

            <?php if (!empty($error_message)): ?>
                <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded relative mb-4" role="alert">
                    <strong class="font-bold">Error!</strong>
                    <span class="block sm:inline"><?php echo $error_message; ?></span>
                </div>
            <?php endif; ?>

            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                <div class="stats-card">
                    <i class="fas fa-calendar-check icon"></i>
                    <div class="value"><?php echo $completed_appointments; ?></div>
                    <div class="label">Appointments Completed</div>
                </div>
                <div class="stats-card">
                    <i class="fas fa-star icon"></i>
                    <div class="value"><?php echo number_format($average_rating, 2); ?> / 5.0</div>
                    <div class="label">Average Rating</div>
                </div>
                <div class="stats-card">
                    <i class="fas fa-users icon"></i>
                    <div class="value"><?php echo $total_patients_seen; ?></div>
                    <div class="label">Unique Patients Seen</div>
                </div>
                <div class="stats-card">
                    <i class="fas fa-calendar-alt icon"></i>
                    <div class="value"><?php echo $scheduled_appointments; ?></div>
                    <div class="label">Appointments Scheduled</div>
                </div>
                <div class="stats-card">
                    <i class="fas fa-ban icon"></i>
                    <div class="value"><?php echo $cancelled_appointments; ?></div>
                    <div class="label">Appointments Cancelled</div>
                </div>
                <div class="stats-card">
                    <i class="fas fa-paper-plane icon"></i>
                    <div class="value"><?php echo $referrals_created; ?></div>
                    <div class="label">Referrals Created</div>
                </div>
                <div class="stats-card">
                    <i class="fas fa-check-circle icon"></i>
                    <div class="value"><?php echo $referrals_approved; ?></div>
                    <div class="label">Referrals Approved</div>
                </div>
                <div class="stats-card">
                    <i class="fas fa-hourglass-half icon"></i>
                    <div class="value"><?php echo $referrals_pending; ?></div>
                    <div class="label">Referrals Pending</div>
                </div>
                <div class="stats-card">
                    <i class="fas fa-times-circle icon"></i>
                    <div class="value"><?php echo $referrals_rejected; ?></div>
                    <div class="label">Referrals Rejected</div>
                </div>
                <div class="stats-card">
                    <i class="fas fa-paper-plane icon"></i>
                    <div class="value"><?php echo $messages_sent; ?></div>
                    <div class="label">Messages Sent</div>
                </div>
                <div class="stats-card">
                    <i class="fas fa-inbox icon"></i>
                    <div class="value"><?php echo $messages_received; ?></div>
                    <div class="label">Messages Received</div>
                </div>
            </div>

            <div class="mt-8 text-center text-gray-600">
                <p class="text-lg">This section provides a comprehensive overview of your professional activities.</p>
            </div>
        </div>
    </main>

    <footer class="bg-gray-800 text-gray-300 py-4 text-center text-sm">
        &copy; <?php echo date("Y"); ?> TeleMed. All rights reserved.
    </footer>
</body>
</html>
