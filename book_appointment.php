<?php
// book_appointment.php

require_once 'config.php';

// Ensure the user is logged in and is a patient
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'patient') {
    header("location: login.php");
    exit();
}

$patient_id = $_SESSION['user_id'];
$doctors = []; // This array will store doctor data fetched from the database
$message = '';
$error = '';

// --- FETCHING DOCTORS FROM THE DATABASE ---
// This SQL query selects the user ID (which is the doctor's ID),
// their full name, and specialization by joining the 'users' table
// with the 'doctors_profile' table.
// It filters for users who have the 'doctor' role.
$sql_doctors = "SELECT u.id, dp.full_name, dp.specialization
                FROM users u
                JOIN doctors_profile dp ON u.id = dp.user_id
                WHERE u.role = 'doctor'
                ORDER BY dp.full_name ASC"; // Order by doctor's full name alphabetically

if ($stmt_doctors = $conn->prepare($sql_doctors)) {
    $stmt_doctors->execute();
    $result_doctors = $stmt_doctors->get_result();
    while ($row = $result_doctors->fetch_assoc()) {
        $doctors[] = $row; // Add each doctor's data to the $doctors array
    }
    $stmt_doctors->close();
} else {
    $error = "Error fetching doctors: " . $conn->error;
}

// --- HANDLE APPOINTMENT BOOKING FORM SUBMISSION ---
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $doctor_id = $_POST['doctor_id'] ?? '';
    $appointment_date = $_POST['appointment_date'] ?? '';
    $appointment_time = $_POST['appointment_time'] ?? '';
    $reason_for_visit = trim($_POST['reason_for_visit'] ?? '');

    // Basic validation
    if (empty($doctor_id) || empty($appointment_date) || empty($appointment_time) || empty($reason_for_visit)) {
        $error = "All fields are required.";
    } elseif (!in_array($doctor_id, array_column($doctors, 'id'))) {
        // Validate that the selected doctor_id actually exists in our fetched list
        $error = "Invalid doctor selected.";
    } else {
        // Check for past date/time to prevent booking old appointments
        $appointment_datetime = $appointment_date . ' ' . $appointment_time;
        if (strtotime($appointment_datetime) < time()) {
            $error = "Appointments cannot be booked in the past.";
        } else {
            // Insert appointment into the database
            $sql_insert = "INSERT INTO appointments (patient_id, doctor_id, appointment_date, appointment_time, reason_for_visit, status) VALUES (?, ?, ?, ?, ?, 'scheduled')";
            if ($stmt_insert = $conn->prepare($sql_insert)) {
                // 'iisss' specifies integer, integer, string, string, string parameters
                $stmt_insert->bind_param("iisss", $patient_id, $doctor_id, $appointment_date, $appointment_time, $reason_for_visit);
                if ($stmt_insert->execute()) {
                    $message = "Appointment booked successfully!";
                    // Clear form fields after successful submission for a fresh form
                    $_POST = array();
                } else {
                    $error = "Error booking appointment: " . $stmt_insert->error;
                }
                $stmt_insert->close();
            } else {
                $error = "Error preparing appointment statement: " . $conn->error;
            }
        }
    }
}

$conn->close(); // Close the database connection
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Book Appointment - TeleMed</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Inter', sans-serif;
            background-color: #f0f2f5;
        }
    </style>
</head>
<body class="flex flex-col min-h-screen bg-gray-100">
    <header class="bg-white shadow-md py-4">
        <div class="container mx-auto px-4 flex justify-between items-center">
            <h1 class="text-2xl font-bold text-gray-800">Book New Appointment</h1>
            <a href="patient_dashboard.php" class="text-blue-600 hover:underline">Back to Dashboard</a>
        </div>
    </header>

    <main class="flex-grow flex items-center justify-center p-4">
        <div class="bg-white p-8 rounded-lg shadow-xl w-full max-w-2xl">
            <h2 class="text-3xl font-bold text-center text-blue-700 mb-6">Schedule Your Appointment</h2>

            <?php if (!empty($message)): ?>
                <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded relative mb-4" role="alert">
                    <strong class="font-bold">Success!</strong>
                    <span class="block sm:inline"><?php echo $message; ?></span>
                </div>
            <?php endif; ?>
            <?php if (!empty($error)): ?>
                <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded relative mb-4" role="alert">
                    <strong class="font-bold">Error!</strong>
                    <span class="block sm:inline"><?php echo $error; ?></span>
                </div>
            <?php endif; ?>

            <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="post" class="space-y-4">
                <div>
                    <label for="doctor_id" class="block text-gray-700 text-sm font-semibold mb-2">Select Doctor:</label>
                    <select id="doctor_id" name="doctor_id" required
                            class="shadow-sm appearance-none border rounded-lg w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <option value="">-- Choose a Doctor --</option>
                        <?php
                        // --- DYNAMICALLY POPULATING DOCTOR DROPDOWN ---
                        // Loop through the $doctors array (fetched from the database)
                        // to create an <option> for each doctor.
                        foreach ($doctors as $doctor): ?>
                            <option value="<?php echo htmlspecialchars($doctor['id']); ?>"
                                <?php echo (isset($_POST['doctor_id']) && $_POST['doctor_id'] == $doctor['id']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($doctor['full_name']); ?> (<?php echo htmlspecialchars($doctor['specialization']); ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label for="appointment_date" class="block text-gray-700 text-sm font-semibold mb-2">Appointment Date:</label>
                    <input type="date" id="appointment_date" name="appointment_date" required
                           value="<?php echo htmlspecialchars($_POST['appointment_date'] ?? date('Y-m-d')); ?>"
                           min="<?php echo date('Y-m-d'); ?>"
                           class="shadow-sm appearance-none border rounded-lg w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>
                <div>
                    <label for="appointment_time" class="block text-gray-700 text-sm font-semibold mb-2">Appointment Time:</label>
                    <input type="time" id="appointment_time" name="appointment_time" required
                           value="<?php echo htmlspecialchars($_POST['appointment_time'] ?? date('H:i')); ?>"
                           class="shadow-sm appearance-none border rounded-lg w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>
                <div>
                    <label for="reason_for_visit" class="block text-gray-700 text-sm font-semibold mb-2">Reason for Visit:</label>
                    <textarea id="reason_for_visit" name="reason_for_visit" rows="4" required
                              class="shadow-sm appearance-none border rounded-lg w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:ring-2 focus:ring-blue-500"><?php echo htmlspecialchars($_POST['reason_for_visit'] ?? ''); ?></textarea>
                </div>
                <button type="submit"
                        class="w-full bg-blue-600 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded-lg focus:outline-none focus:shadow-outline transition duration-200 ease-in-out transform hover:scale-105">
                    Book Appointment
                </button>
            </form>
        </div>
    </main>

    <footer class="bg-gray-800 text-gray-300 py-4 text-center text-sm">
        &copy; <?php echo date("Y"); ?> TeleMed. All rights reserved.
    </footer>
</body>
</html>
