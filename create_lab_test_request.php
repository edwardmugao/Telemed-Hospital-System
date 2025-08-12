<?php
// create_lab_test_request.php

require_once 'config.php';

// Ensure the user is logged in and is a 'doctor'.
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'doctor') {
    header("location: login.php");
    exit();
}

$doctor_id = $_SESSION['user_id'];
$patients = [];
$message = '';
$error = '';

// Fetch patients for the dropdown
$sql_patients = "SELECT u.id, pp.full_name FROM users u JOIN patients_profile pp ON u.id = pp.user_id WHERE u.role = 'patient' ORDER BY pp.full_name ASC";
if ($stmt_patients = $conn->prepare($sql_patients)) {
    $stmt_patients->execute();
    $result_patients = $stmt_patients->get_result();
    while ($row = $result_patients->fetch_assoc()) {
        $patients[] = $row;
    }
    $stmt_patients->close();
} else {
    $error = "Error fetching patients: " . $conn->error;
}

// Handle form submission
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $patient_id = $_POST['patient_id'] ?? '';
    $test_type = trim($_POST['test_type'] ?? '');
    $clinical_notes = trim($_POST['clinical_notes'] ?? '');

    if (empty($patient_id) || empty($test_type)) {
        $error = "Patient and Test Type are required.";
    } else {
        $sql_insert = "INSERT INTO lab_test_requests (patient_id, doctor_id, test_type, clinical_notes, status) VALUES (?, ?, ?, ?, 'pending')";
        if ($stmt_insert = $conn->prepare($sql_insert)) {
            $stmt_insert->bind_param("iiss", $patient_id, $doctor_id, $test_type, $clinical_notes);
            if ($stmt_insert->execute()) {
                $message = "Lab test request created successfully!";
                // Clear form fields
                $_POST = array();
            } else {
                $error = "Error creating lab test request: " . $stmt_insert->error;
            }
            $stmt_insert->close();
        } else {
            $error = "Database error: Could not prepare request statement. " . $conn->error;
        }
    }
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Request Lab Test - TeleMed</title>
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
            <h1 class="text-2xl font-bold text-gray-800">Request Lab Test</h1>
            <a href="doctor_dashboard.php" class="text-blue-600 hover:underline">Back to Dashboard</a>
        </div>
    </header>

    <main class="flex-grow flex items-center justify-center p-4">
        <div class="bg-white p-8 rounded-lg shadow-xl w-full max-w-2xl">
            <h2 class="text-3xl font-bold text-center text-blue-700 mb-6">Create New Lab Test Request</h2>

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
                    <label for="patient_id" class="block text-gray-700 text-sm font-semibold mb-2">Select Patient:</label>
                    <select id="patient_id" name="patient_id" required
                            class="shadow-sm appearance-none border rounded-lg w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <option value="">-- Choose a Patient --</option>
                        <?php foreach ($patients as $patient): ?>
                            <option value="<?php echo htmlspecialchars($patient['id']); ?>"
                                <?php echo (isset($_POST['patient_id']) && $_POST['patient_id'] == $patient['id']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($patient['full_name']); ?> (ID: <?php echo htmlspecialchars($patient['id']); ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label for="test_type" class="block text-gray-700 text-sm font-semibold mb-2">Test Type (e.g., Blood Work, Urinalysis, X-Ray):</label>
                    <input type="text" id="test_type" name="test_type" required
                           value="<?php echo htmlspecialchars($_POST['test_type'] ?? ''); ?>"
                           class="shadow-sm appearance-none border rounded-lg w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>
                <div>
                    <label for="clinical_notes" class="block text-gray-700 text-sm font-semibold mb-2">Clinical Notes / Instructions:</label>
                    <textarea id="clinical_notes" name="clinical_notes" rows="4"
                              class="shadow-sm appearance-none border rounded-lg w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:ring-2 focus:ring-blue-500"><?php echo htmlspecialchars($_POST['clinical_notes'] ?? ''); ?></textarea>
                </div>
                <button type="submit"
                        class="w-full bg-blue-600 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded-lg focus:outline-none focus:shadow-outline transition duration-200 ease-in-out transform hover:scale-105">
                    Submit Request
                </button>
            </form>
        </div>
    </main>

    <footer class="bg-gray-800 text-gray-300 py-4 text-center text-sm">
        &copy; <?php echo date("Y"); ?> TeleMed. All rights reserved.
    </footer>
</body>
</html>
