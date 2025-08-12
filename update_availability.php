<?php
// update_availability.php

require_once 'config.php';

// Check if the user is logged in and if their role is 'doctor'.
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'doctor') {
    header("location: login.php");
    exit();
}

$doctor_id = $_SESSION['user_id'];
$message = '';
$error = '';

// In a real system, you'd have a 'doctor_availability' table
// For this example, we'll just simulate saving.

// Handle form submission
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $day_of_week = $_POST['day_of_week'] ?? '';
    $start_time = $_POST['start_time'] ?? '';
    $end_time = $_POST['end_time'] ?? '';
    $is_available = isset($_POST['is_available']) ? 1 : 0; // Checkbox value

    if (empty($day_of_week) || empty($start_time) || empty($end_time)) {
        $error = "All fields are required.";
    } elseif (strtotime($start_time) >= strtotime($end_time)) {
        $error = "End time must be after start time.";
    } else {
        // This is a placeholder for saving to a database table like 'doctor_availability'
        // Example SQL (you would need to create this table):
        /*
        CREATE TABLE doctor_availability (
            id INT AUTO_INCREMENT PRIMARY KEY,
            doctor_id INT NOT NULL,
            day_of_week VARCHAR(10) NOT NULL, -- e.g., 'Monday', 'Tuesday'
            start_time TIME NOT NULL,
            end_time TIME NOT NULL,
            is_available BOOLEAN DEFAULT TRUE,
            FOREIGN KEY (doctor_id) REFERENCES users(id) ON DELETE CASCADE
        );
        */
        // For now, we'll just show a success message.
        $message = "Availability for " . htmlspecialchars($day_of_week) . " from " . htmlspecialchars($start_time) . " to " . htmlspecialchars($end_time) . " saved as " . ($is_available ? 'Available' : 'Unavailable') . "!";
        // You would typically insert/update data here:
        // $sql_insert_update = "INSERT INTO doctor_availability (doctor_id, day_of_week, start_time, end_time, is_available) VALUES (?, ?, ?, ?, ?) ON DUPLICATE KEY UPDATE start_time=?, end_time=?, is_available=?";
        // ... bind and execute ...
    }
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Update Availability - Doctor TeleMed</title>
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
            <h1 class="text-2xl font-bold text-gray-800">Update Your Availability</h1>
            <a href="doctor_dashboard.php" class="text-blue-600 hover:underline">Back to Dashboard</a>
        </div>
    </header>

    <main class="flex-grow flex items-center justify-center p-4">
        <div class="bg-white p-8 rounded-lg shadow-xl w-full max-w-2xl">
            <h2 class="text-3xl font-bold text-center text-orange-700 mb-6">Set Your Working Hours</h2>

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
                    <label for="day_of_week" class="block text-gray-700 text-sm font-semibold mb-2">Day of Week:</label>
                    <select id="day_of_week" name="day_of_week" required
                            class="shadow-sm appearance-none border rounded-lg w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <option value="">-- Select Day --</option>
                        <option value="Monday" <?php echo (isset($_POST['day_of_week']) && $_POST['day_of_week'] == 'Monday') ? 'selected' : ''; ?>>Monday</option>
                        <option value="Tuesday" <?php echo (isset($_POST['day_of_week']) && $_POST['day_of_week'] == 'Tuesday') ? 'selected' : ''; ?>>Tuesday</option>
                        <option value="Wednesday" <?php echo (isset($_POST['day_of_week']) && $_POST['day_of_week'] == 'Wednesday') ? 'selected' : ''; ?>>Wednesday</option>
                        <option value="Thursday" <?php echo (isset($_POST['day_of_week']) && $_POST['day_of_week'] == 'Thursday') ? 'selected' : ''; ?>>Thursday</option>
                        <option value="Friday" <?php echo (isset($_POST['day_of_week']) && $_POST['day_of_week'] == 'Friday') ? 'selected' : ''; ?>>Friday</option>
                        <option value="Saturday" <?php echo (isset($_POST['day_of_week']) && $_POST['day_of_week'] == 'Saturday') ? 'selected' : ''; ?>>Saturday</option>
                        <option value="Sunday" <?php echo (isset($_POST['day_of_week']) && $_POST['day_of_week'] == 'Sunday') ? 'selected' : ''; ?>>Sunday</option>
                    </select>
                </div>
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label for="start_time" class="block text-gray-700 text-sm font-semibold mb-2">Start Time:</label>
                        <input type="time" id="start_time" name="start_time" required
                               value="<?php echo htmlspecialchars($_POST['start_time'] ?? '09:00'); ?>"
                               class="shadow-sm appearance-none border rounded-lg w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>
                    <div>
                        <label for="end_time" class="block text-gray-700 text-sm font-semibold mb-2">End Time:</label>
                        <input type="time" id="end_time" name="end_time" required
                               value="<?php echo htmlspecialchars($_POST['end_time'] ?? '17:00'); ?>"
                               class="shadow-sm appearance-none border rounded-lg w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>
                </div>
                <div class="flex items-center">
                    <input type="checkbox" id="is_available" name="is_available" value="1"
                           <?php echo (isset($_POST['is_available']) && $_POST['is_available'] == '1') ? 'checked' : ''; ?>
                           class="h-4 w-4 text-blue-600 focus:ring-blue-500 border-gray-300 rounded">
                    <label for="is_available" class="ml-2 block text-gray-900 text-sm">Mark as Available</label>
                </div>
                <button type="submit"
                        class="w-full bg-orange-600 hover:bg-orange-700 text-white font-bold py-2 px-4 rounded-lg focus:outline-none focus:shadow-outline transition duration-200 ease-in-out transform hover:scale-105">
                    Save Availability
                </button>
            </form>
            <div class="mt-8 text-center text-gray-600">
                <p class="font-semibold mb-2">Current Availability (Example - would be loaded from DB):</p>
                <ul class="list-disc list-inside">
                    <li>Monday: 09:00 AM - 05:00 PM (Available)</li>
                    <li>Tuesday: 09:00 AM - 05:00 PM (Available)</li>
                    <li>Wednesday: 09:00 AM - 01:00 PM (Available)</li>
                    <li>Thursday: Unavailable</li>
                </ul>
            </div>
        </div>
    </main>

    <footer class="bg-gray-800 text-gray-300 py-4 text-center text-sm">
        &copy; <?php echo date("Y"); ?> TeleMed. All rights reserved.
    </footer>
</body>
</html>
