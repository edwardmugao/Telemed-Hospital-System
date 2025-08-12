<?php
// manage_patient_records.php

require_once 'config.php';

// Check if the user is logged in and if their role is 'doctor'.
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'doctor') {
    header("location: login.php");
    exit();
}

$doctor_id = $_SESSION['user_id'];
$search_query = $_GET['query'] ?? '';
$patients = [];
$error_message = '';

// Fetch patients based on search query (username or full name)
$sql = "SELECT u.id AS user_id, u.username, pp.full_name, pp.date_of_birth, pp.gender, pp.phone_number,
               pp.medical_history, pp.allergies, pp.current_medications
        FROM users u
        JOIN patients_profile pp ON u.id = pp.user_id
        WHERE u.role = 'patient'";

$params = [];
$types = '';

if (!empty($search_query)) {
    $sql .= " AND (u.username LIKE ? OR pp.full_name LIKE ? OR pp.phone_number LIKE ?)";
    $search_param = '%' . $search_query . '%';
    $params[] = $search_param;
    $params[] = $search_param;
    $params[] = $search_param;
    $types .= 'sss';
}

$sql .= " ORDER BY pp.full_name ASC";

if ($stmt = $conn->prepare($sql)) {
    if (!empty($params)) {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $patients[] = $row;
    }
    $stmt->close();
} else {
    $error_message = "Error fetching patients: " . $conn->error;
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Patient Records - Doctor TeleMed</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Inter', sans-serif;
            background-color: #f0f2f5;
        }
        .record-card {
            background-color: white;
            padding: 1.5rem;
            border-radius: 0.75rem;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.05);
        }
    </style>
</head>
<body class="flex flex-col min-h-screen bg-gray-100">
    <header class="bg-white shadow-md py-4">
        <div class="container mx-auto px-4 flex justify-between items-center">
            <h1 class="text-2xl font-bold text-gray-800">Manage Patient Records</h1>
            <a href="doctor_dashboard.php" class="text-blue-600 hover:underline">Back to Dashboard</a>
        </div>
    </header>

    <main class="flex-grow flex flex-col items-center p-4">
        <div class="bg-white p-8 rounded-lg shadow-xl w-full max-w-6xl">
            <h2 class="text-3xl font-bold text-center text-gray-800 mb-6">Patient Records</h2>

            <?php if (!empty($error_message)): ?>
                <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded relative mb-4" role="alert">
                    <strong class="font-bold">Error!</strong>
                    <span class="block sm:inline"><?php echo $error_message; ?></span>
                </div>
            <?php endif; ?>

            <form action="manage_patient_records.php" method="GET" class="mb-8 flex flex-col sm:flex-row gap-4">
                <input type="text" name="query" placeholder="Search by patient name, username, or phone..."
                       value="<?php echo htmlspecialchars($search_query); ?>"
                       class="flex-grow shadow-sm appearance-none border rounded-lg py-2 px-3 text-gray-700 focus:outline-none focus:ring-2 focus:ring-blue-500">
                <button type="submit"
                        class="bg-blue-600 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded-lg transition duration-200">
                    Search Patients
                </button>
            </form>

            <?php if (empty($patients)): ?>
                <div class="text-center py-10 text-gray-600">
                    <p class="text-xl">No patient records found matching your criteria.</p>
                </div>
            <?php else: ?>
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                    <?php foreach ($patients as $patient): ?>
                        <div class="record-card">
                            <h3 class="text-xl font-bold text-gray-900 mb-2"><?php echo htmlspecialchars($patient['full_name'] ?? $patient['username']); ?></h3>
                            <p class="text-sm text-gray-600 mb-1">DOB: <?php echo htmlspecialchars($patient['date_of_birth'] ?? 'N/A'); ?></p>
                            <p class="text-sm text-gray-600 mb-1">Gender: <?php echo htmlspecialchars($patient['gender'] ?? 'N/A'); ?></p>
                            <p class="text-sm text-gray-600 mb-3">Phone: <?php echo htmlspecialchars($patient['phone_number'] ?? 'N/A'); ?></p>

                            <h4 class="font-semibold text-gray-800 mt-4 mb-2">Medical History:</h4>
                            <p class="text-sm text-gray-700 mb-3"><?php echo htmlspecialchars($patient['medical_history'] ?? 'No history recorded.'); ?></p>

                            <h4 class="font-semibold text-gray-800 mb-2">Allergies:</h4>
                            <p class="text-sm text-gray-700 mb-3"><?php echo htmlspecialchars($patient['allergies'] ?? 'No allergies recorded.'); ?></p>

                            <h4 class="font-semibold text-gray-800 mb-2">Current Medications:</h4>
                            <p class="text-sm text-gray-700 mb-3"><?php echo htmlspecialchars($patient['current_medications'] ?? 'No medications recorded.'); ?></p>

                            <div class="mt-4 text-right">
                                <!-- Placeholder for more actions, e.g., 'View Full Record', 'Add Note' -->
                                <a href="#" class="text-blue-600 hover:underline text-sm">View Full Record</a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </main>

    <footer class="bg-gray-800 text-gray-300 py-4 text-center text-sm">
        &copy; <?php echo date("Y"); ?> TeleMed. All rights reserved.
    </footer>
</body>
</html>
