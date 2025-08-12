<?php
// view_doctor_appointments.php

require_once 'config.php';

// Check if the user is logged in and if their role is 'doctor'.
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'doctor') {
    header("location: login.php");
    exit();
}

$doctor_id = $_SESSION['user_id'];
$appointments = [];
$error_message = '';

// Fetch appointments for the logged-in doctor
$sql = "SELECT a.id, a.appointment_date, a.appointment_time, a.reason_for_visit, a.status,
               p.full_name AS patient_name, p.phone_number AS patient_phone
        FROM appointments a
        JOIN patients_profile p ON a.patient_id = p.user_id
        WHERE a.doctor_id = ?
        ORDER BY a.appointment_date DESC, a.appointment_time DESC";

if ($stmt = $conn->prepare($sql)) {
    $stmt->bind_param("i", $doctor_id);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $appointments[] = $row;
    }
    $stmt->close();
} else {
    $error_message = "Error fetching appointments: " . $conn->error;
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Appointments - Doctor TeleMed</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Inter', sans-serif;
            background-color: #f0f2f5;
        }
        .status-scheduled { background-color: #bfdbfe; color: #1e40af; }
        .status-completed { background-color: #d1fae5; color: #065f46; }
        .status-cancelled { background-color: #fee2e2; color: #991b1b; }
        .status-rescheduled { background-color: #fef3c7; color: #92400e; }
    </style>
</head>
<body class="flex flex-col min-h-screen bg-gray-100">
    <header class="bg-white shadow-md py-4">
        <div class="container mx-auto px-4 flex justify-between items-center">
            <h1 class="text-2xl font-bold text-gray-800">My Appointments</h1>
            <a href="doctor_dashboard.php" class="text-blue-600 hover:underline">Back to Dashboard</a>
        </div>
    </header>

    <main class="flex-grow flex flex-col items-center p-4">
        <div class="bg-white p-8 rounded-lg shadow-xl w-full max-w-4xl">
            <h2 class="text-3xl font-bold text-center text-gray-800 mb-6">Your Appointments</h2>

            <?php if (!empty($error_message)): ?>
                <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded relative mb-4" role="alert">
                    <strong class="font-bold">Error!</strong>
                    <span class="block sm:inline"><?php echo $error_message; ?></span>
                </div>
            <?php endif; ?>

            <?php if (empty($appointments)): ?>
                <div class="text-center py-10 text-gray-600">
                    <p class="text-xl mb-4">You don't have any appointments scheduled.</p>
                    <a href="update_availability.php" class="inline-block bg-blue-600 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded-lg transition duration-200">
                        Update Your Availability
                    </a>
                </div>
            <?php else: ?>
                <div class="overflow-x-auto">
                    <table class="min-w-full bg-white border border-gray-200 rounded-lg">
                        <thead>
                            <tr class="bg-gray-100 text-left text-gray-600 uppercase text-sm leading-normal">
                                <th class="py-3 px-6">Patient Name</th>
                                <th class="py-3 px-6">Date</th>
                                <th class="py-3 px-6">Time</th>
                                <th class="py-3 px-6">Reason</th>
                                <th class="py-3 px-6">Status</th>
                                <th class="py-3 px-6 text-center">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="text-gray-700 text-sm font-light">
                            <?php foreach ($appointments as $appointment): ?>
                                <tr class="border-b border-gray-200 hover:bg-gray-50">
                                    <td class="py-3 px-6 text-left whitespace-nowrap">
                                        <?php echo htmlspecialchars($appointment['patient_name']); ?>
                                        <br><span class="text-xs text-gray-500"><?php echo htmlspecialchars($appointment['patient_phone']); ?></span>
                                    </td>
                                    <td class="py-3 px-6 text-left"><?php echo htmlspecialchars($appointment['appointment_date']); ?></td>
                                    <td class="py-3 px-6 text-left"><?php echo htmlspecialchars(date('h:i A', strtotime($appointment['appointment_time']))); ?></td>
                                    <td class="py-3 px-6 text-left"><?php echo htmlspecialchars(substr($appointment['reason_for_visit'], 0, 50)) . (strlen($appointment['reason_for_visit']) > 50 ? '...' : ''); ?></td>
                                    <td class="py-3 px-6 text-center">
                                        <span class="py-1 px-3 rounded-full text-xs font-medium
                                            <?php echo 'status-' . strtolower($appointment['status']); ?>">
                                            <?php echo htmlspecialchars(ucfirst($appointment['status'])); ?>
                                        </span>
                                    </td>
                                    <td class="py-3 px-6 text-center">
                                        <?php if ($appointment['status'] == 'scheduled'): ?>
                                            <a href="#" class="text-green-600 hover:text-green-800 mr-3">Mark Complete</a>
                                            <a href="#" class="text-red-600 hover:text-red-800">Cancel</a>
                                        <?php else: ?>
                                            <span class="text-gray-400">No actions</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </main>

    <footer class="bg-gray-800 text-gray-300 py-4 text-center text-sm">
        &copy; <?php echo date("Y"); ?> TeleMed. All rights reserved.
    </footer>
</body>
</html>
