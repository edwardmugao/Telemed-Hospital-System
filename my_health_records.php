<?php
// my_health_records.php

require_once 'config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'patient') {
    header("location: login.php");
    exit();
}

// In a real application, you would fetch health records data here
// $patient_id = $_SESSION['user_id'];
// $sql_records = "SELECT * FROM health_records WHERE patient_id = ?";
// ... fetch data ...

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Health Records - TeleMed</title>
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
            <h1 class="text-2xl font-bold text-gray-800">My Health Records</h1>
            <a href="patient_dashboard.php" class="text-blue-600 hover:underline">Back to Dashboard</a>
        </div>
    </header>

    <main class="flex-grow flex items-center justify-center p-4">
        <div class="bg-white p-8 rounded-lg shadow-xl w-full max-w-2xl text-center">
            <h2 class="text-3xl font-bold text-green-700 mb-6">Your Personal Health Records</h2>
            <p class="text-lg text-gray-700 mb-8">
                This section will securely store and display your medical history, prescriptions, lab results, and other health-related documents.
            </p>
            <div class="bg-green-50 border border-green-200 p-6 rounded-lg text-green-800">
                <p class="font-semibold mb-2">Feature Under Development:</p>
                <p>Secure storage, viewing, and sharing of your health data will be available soon!</p>
            </div>
        </div>
    </main>

    <footer class="bg-gray-800 text-gray-300 py-4 text-center text-sm">
        &copy; <?php echo date("Y"); ?> TeleMed. All rights reserved.
    </footer>
</body>
</html>
