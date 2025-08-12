<?php
// view_appointments.php

require_once 'config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'patient') {
    header("location: login.php");
    exit();
}

$patient_id = $_SESSION['user_id'];
$appointments = [];
$error_message = '';

// Fetch appointments for the logged-in patient
// This SQL query joins the 'appointments' table with the 'doctors_profile' table
// to retrieve the doctor's full name and specialization for each appointment.
// It orders the appointments by date (descending) and time (descending)
// to show the most recent appointments first.
$sql = "SELECT a.id, a.appointment_date, a.appointment_time, a.reason_for_visit, a.status,
               d.full_name AS doctor_name, d.specialization
        FROM appointments a
        JOIN doctors_profile d ON a.doctor_id = d.user_id
        WHERE a.patient_id = ?
        ORDER BY a.appointment_date DESC, a.appointment_time DESC";

if ($stmt = $conn->prepare($sql)) {
    // Bind the patient_id parameter to the prepared statement
    // 'i' specifies that the parameter is an integer
    $stmt->bind_param("i", $patient_id);
    $stmt->execute(); // Execute the query
    $result = $stmt->get_result(); // Get the result set
    while ($row = $result->fetch_assoc()) {
        $appointments[] = $row; // Store each row (appointment) in the $appointments array
    }
    $stmt->close(); // Close the prepared statement
} else {
    // If there's an error preparing the SQL statement, record the error message
    $error_message = "Error fetching appointments: " . $conn->error;
}

$conn->close(); // Close the database connection
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Appointments - TeleMed</title>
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
            <h1 class="text-2xl font-bold text-gray-800">My Appointments</h1>
            <a href="patient_dashboard.php" class="text-blue-600 hover:underline">Back to Dashboard</a>
        </div>
    </header>

    <main class="flex-grow flex flex-col items-center p-4">
        <div class="bg-white p-8 rounded-lg shadow-xl w-full max-w-4xl">
            <h2 class="text-3xl font-bold text-center text-gray-800 mb-6">Your Appointments</h2>

            <?php if (!empty($error_message)): ?>
                <!-- Display error message if any occurred during fetching -->
                <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded relative mb-4" role="alert">
                    <strong class="font-bold">Error!</strong>
                    <span class="block sm:inline"><?php echo $error_message; ?></span>
                </div>
            <?php endif; ?>

            <?php if (empty($appointments)): ?>
                <!-- Message displayed if no appointments are found -->
                <div class="text-center py-10 text-gray-600">
                    <p class="text-xl mb-4">You don't have any appointments yet.</p>
                    <a href="book_appointment.php" class="inline-block bg-blue-600 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded-lg transition duration-200">
                        Book Your First Appointment
                    </a>
                </div>
            <?php else: ?>
                <!-- Table to display appointments if they exist -->
                <div class="overflow-x-auto">
                    <table class="min-w-full bg-white border border-gray-200 rounded-lg">
                        <thead>
                            <tr class="bg-gray-100 text-left text-gray-600 uppercase text-sm leading-normal">
                                <th class="py-3 px-6">Doctor</th>
                                <th class="py-3 px-6">Specialization</th>
                                <th class="py-3 px-6">Date</th>
                                <th class="py-3 px-6">Time</th>
                                <th class="py-3 px-6">Reason</th>
                                <th class="py-3 px-6">Status</th>
                                <th class="py-3 px-6">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="text-gray-700 text-sm font-light">
                            <?php foreach ($appointments as $appointment): ?>
                                <tr class="border-b border-gray-200 hover:bg-gray-50">
                                    <td class="py-3 px-6 text-left whitespace-nowrap"><?php echo htmlspecialchars($appointment['doctor_name']); ?></td>
                                    <td class="py-3 px-6 text-left"><?php echo htmlspecialchars($appointment['specialization']); ?></td>
                                    <td class="py-3 px-6 text-left"><?php echo htmlspecialchars($appointment['appointment_date']); ?></td>
                                    <td class="py-3 px-6 text-left"><?php echo htmlspecialchars(date('h:i A', strtotime($appointment['appointment_time']))); ?></td>
                                    <td class="py-3 px-6 text-left"><?php echo htmlspecialchars(substr($appointment['reason_for_visit'], 0, 50)) . (strlen($appointment['reason_for_visit']) > 50 ? '...' : ''); ?></td>
                                    <td class="py-3 px-6 text-center">
                                        <span class="py-1 px-3 rounded-full text-xs font-medium
                                            <?php
                                                // Dynamically apply Tailwind classes for status badge colors
                                                echo 'status-' . strtolower($appointment['status']);
                                            ?>">
                                            <?php echo htmlspecialchars(ucfirst($appointment['status'])); ?>
                                        </span>
                                    </td>
                                    <td class="py-3 px-6 text-center">
                                        <?php if ($appointment['status'] == 'scheduled'): ?>
                                            <!-- Placeholder links for Reschedule and Cancel actions.
                                                 In a full implementation, these would trigger modals or new pages
                                                 to handle the respective actions (e.g., update appointment status). -->
                                            <a href="#" class="text-blue-600 hover:text-blue-800 mr-3">Reschedule</a>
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
