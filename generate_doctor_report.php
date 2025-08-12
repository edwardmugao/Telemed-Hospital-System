<?php
// generate_doctor_report.php

require_once 'config.php';

// Check if the user is logged in and if their role is 'doctor'.
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'doctor') {
    header("location: login.php");
    exit();
}

$doctor_id = $_SESSION['user_id'];
$doctor_name = htmlspecialchars($_SESSION['username']); // Assuming username is the doctor's name or can be fetched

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
$average_rating = 0.0;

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
    <title>Doctor Performance Report - TeleMed</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        body {
            font-family: 'Inter', sans-serif;
            background-color: #f0f2f5;
            padding: 2rem;
        }
        .report-container {
            background-color: white;
            padding: 2rem;
            border-radius: 0.75rem;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            max-width: 900px;
            margin: 0 auto;
            line-height: 1.6;
        }
        .stat-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 0.75rem 0;
            border-bottom: 1px dashed #e2e8f0;
        }
        .stat-item:last-child {
            border-bottom: none;
        }
        .stat-label {
            font-weight: 600;
            color: #4a5568;
        }
        .stat-value {
            font-weight: 700;
            color: #1a202c;
            font-size: 1.125rem;
        }
        @media print {
            body {
                background-color: white;
                padding: 0;
            }
            .report-container {
                box-shadow: none;
                border-radius: 0;
                margin: 0;
                width: 100%;
                max-width: none;
            }
            .no-print {
                display: none;
            }
        }
    </style>
</head>
<body>
    <div class="report-container">
        <div class="no-print mb-6 text-right">
            <button onclick="window.print()" class="bg-blue-600 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded-lg mr-2">
                <i class="fas fa-print mr-1"></i> Print Report
            </button>
            <a href="doctor_dashboard.php" class="bg-gray-300 hover:bg-gray-400 text-gray-800 font-bold py-2 px-4 rounded-lg">
                Back to Dashboard
            </a>
        </div>

        <h1 class="text-3xl font-bold text-center text-indigo-800 mb-6">Doctor Performance Report</h1>
        <p class="text-center text-gray-600 mb-8">Report for Dr. <?php echo $doctor_name; ?> (User ID: <?php echo $doctor_id; ?>) - Generated on <?php echo date('F j, Y, H:i'); ?></p>

        <?php if (!empty($error_message)): ?>
            <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded relative mb-4" role="alert">
                <strong class="font-bold">Error!</strong>
                <span class="block sm:inline"><?php echo $error_message; ?></span>
            </div>
        <?php endif; ?>

        <div class="mb-8">
            <h3 class="text-2xl font-semibold text-gray-800 mb-4 border-b pb-2">Appointment Statistics</h3>
            <div class="space-y-2">
                <div class="stat-item">
                    <span class="stat-label">Total Appointments:</span>
                    <span class="stat-value"><?php echo $total_appointments; ?></span>
                </div>
                <div class="stat-item">
                    <span class="stat-label">Completed Appointments:</span>
                    <span class="stat-value text-green-700"><?php echo $completed_appointments; ?></span>
                </div>
                <div class="stat-item">
                    <span class="stat-label">Scheduled Appointments:</span>
                    <span class="stat-value text-blue-700"><?php echo $scheduled_appointments; ?></span>
                </div>
                <div class="stat-item">
                    <span class="stat-label">Cancelled Appointments:</span>
                    <span class="stat-value text-red-700"><?php echo $cancelled_appointments; ?></span>
                </div>
                <div class="stat-item">
                    <span class="stat-label">Unique Patients Seen:</span>
                    <span class="stat-value"><?php echo $total_patients_seen; ?></span>
                </div>
            </div>
        </div>

        <div class="mb-8">
            <h3 class="text-2xl font-semibold text-gray-800 mb-4 border-b pb-2">Referral Statistics</h3>
            <div class="space-y-2">
                <div class="stat-item">
                    <span class="stat-label">Referrals Created:</span>
                    <span class="stat-value"><?php echo $referrals_created; ?></span>
                </div>
                <div class="stat-item">
                    <span class="stat-label">Referrals Approved:</span>
                    <span class="stat-value text-green-700"><?php echo $referrals_approved; ?></span>
                </div>
                <div class="stat-item">
                    <span class="stat-label">Referrals Pending:</span>
                    <span class="stat-value text-yellow-700"><?php echo $referrals_pending; ?></span>
                </div>
                <div class="stat-item">
                    <span class="stat-label">Referrals Rejected:</span>
                    <span class="stat-value text-red-700"><?php echo $referrals_rejected; ?></span>
                </div>
            </div>
        </div>

        <div class="mb-8">
            <h3 class="text-2xl font-semibold text-gray-800 mb-4 border-b pb-2">Communication & Performance</h3>
            <div class="space-y-2">
                <div class="stat-item">
                    <span class="stat-label">Messages Sent:</span>
                    <span class="stat-value"><?php echo $messages_sent; ?></span>
                </div>
                <div class="stat-item">
                    <span class="stat-label">Messages Received:</span>
                    <span class="stat-value"><?php echo $messages_received; ?></span>
                </div>
                <div class="stat-item">
                    <span class="stat-label">Average Rating:</span>
                    <span class="stat-value"><?php echo number_format($average_rating, 2); ?> / 5.0</span>
                </div>
            </div>
        </div>

        <div class="mt-10 text-center text-gray-700">
            <p>This report provides a snapshot of your activity and performance within the TeleMed system.</p>
        </div>
    </div>
</body>
</html>
