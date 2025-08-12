<?php
// frontdesk_view_appointments.php

require_once 'config.php';

// Ensure the user is logged in and is a 'frontdesk' user
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'frontdesk') {
    header("location: login.php");
    exit();
}

$appointments = [];
$error_message = '';

// Fetch all appointments with patient and doctor details
$sql = "SELECT a.id, a.appointment_date, a.appointment_time, a.reason_for_visit, a.status,
               p.full_name AS patient_name, p.phone_number AS patient_phone,
               d.full_name AS doctor_name, d.specialization AS doctor_specialization
        FROM appointments a
        JOIN patients_profile p ON a.patient_id = p.user_id
        JOIN doctors_profile d ON a.doctor_id = d.user_id
        ORDER BY a.appointment_date DESC, a.appointment_time DESC";

if ($stmt = $conn->prepare($sql)) {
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
    <title>View All Appointments - Front Desk</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Inter', sans-serif;
            background-color: #f0f2f5;
        }
        /* Custom status badge colors for visual distinction */
        .status-scheduled { background-color: #bfdbfe; color: #1e40af; } /* blue-200, blue-800 */
        .status-completed { background-color: #d1fae5; color: #065f46; } /* green-100, green-800 */
        .status-cancelled { background-color: #fee2e2; color: #991b1b; } /* red-100, red-800 */
        .status-rescheduled { background-color: #fef3c7; color: #92400e; } /* yellow-100, yellow-800 */
    </style>
</head>
<body class="flex flex-col min-h-screen bg-gray-100">
    <header class="bg-white shadow-md py-4">
        <div class="container mx-auto px-4 flex justify-between items-center">
            <h1 class="text-2xl font-bold text-gray-800">All System Appointments</h1>
            <a href="frontdesk_dashboard.php" class="text-blue-600 hover:underline">Back to Dashboard</a>
        </div>
    </header>

    <main class="flex-grow flex flex-col items-center p-4">
        <div class="bg-white p-8 rounded-lg shadow-xl w-full max-w-6xl">
            <h2 class="text-3xl font-bold text-center text-gray-800 mb-6">Appointments Overview</h2>

            <?php if (!empty($error_message)): ?>
                <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded relative mb-4" role="alert">
                    <strong class="font-bold">Error!</strong>
                    <span class="block sm:inline"><?php echo $error_message; ?></span>
                </div>
            <?php endif; ?>

            <?php if (empty($appointments)): ?>
                <div class="text-center py-10 text-gray-600">
                    <p class="text-xl">No appointments found in the system.</p>
                </div>
            <?php else: ?>
                <div class="overflow-x-auto">
                    <table class="min-w-full bg-white border border-gray-200 rounded-lg">
                        <thead>
                            <tr class="bg-gray-100 text-left text-gray-600 uppercase text-sm leading-normal">
                                <th class="py-3 px-6">Appointment ID</th>
                                <th class="py-3 px-6">Patient Name</th>
                                <th class="py-3 px-6">Doctor Name</th>
                                <th class="py-3 px-6">Specialization</th>
                                <th class="py-3 px-6">Date</th>
                                <th class="py-3 px-6">Time</th>
                                <th class="py-3 px-6">Reason</th>
                                <th class="py-3 px-6">Status</th>
                                <!-- Add actions like "Mark as Completed" or "Cancel" here if needed -->
                            </tr>
                        </thead>
                        <tbody class="text-gray-700 text-sm font-light">
                            <?php foreach ($appointments as $appointment): ?>
                                <tr class="border-b border-gray-200 hover:bg-gray-50">
                                    <td class="py-3 px-6 text-left"><?php echo htmlspecialchars($appointment['id']); ?></td>
                                    <td class="py-3 px-6 text-left"><?php echo htmlspecialchars($appointment['patient_name']); ?></td>
                                    <td class="py-3 px-6 text-left"><?php echo htmlspecialchars($appointment['doctor_name']); ?></td>
                                    <td class="py-3 px-6 text-left"><?php echo htmlspecialchars($appointment['doctor_specialization']); ?></td>
                                    <td class="py-3 px-6 text-left"><?php echo htmlspecialchars($appointment['appointment_date']); ?></td>
                                    <td class="py-3 px-6 text-left"><?php echo htmlspecialchars(date('h:i A', strtotime($appointment['appointment_time']))); ?></td>
                                    <td class="py-3 px-6 text-left"><?php echo htmlspecialchars(substr($appointment['reason_for_visit'], 0, 70)) . (strlen($appointment['reason_for_visit']) > 70 ? '...' : ''); ?></td>
                                    <td class="py-3 px-6 text-center">
                                        <span class="py-1 px-3 rounded-full text-xs font-medium
                                            <?php echo 'status-' . strtolower($appointment['status']); ?>">
                                            <?php echo htmlspecialchars(ucfirst($appointment['status'])); ?>
                                        </span>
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
