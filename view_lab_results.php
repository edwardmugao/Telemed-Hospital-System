<?php
// view_lab_results.php (for Doctors and Patients)

require_once 'config.php';

// Check if the user is logged in and is a 'doctor' or 'patient'.
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], ['doctor', 'patient'])) {
    header("location: login.php");
    exit();
}

$current_user_id = $_SESSION['user_id'];
$current_user_role = $_SESSION['role'];

$lab_results = [];
$error_message = '';

// Determine which results to fetch based on user role
$sql_results = "";
$params = [];
$types = "";

if ($current_user_role == 'patient') {
    // Patient can see their own lab results
    $sql_results = "SELECT ltr.id AS request_id, ltr.test_type, ltr.request_date,
                           ltrs.result_text, ltrs.result_file_path, ltrs.result_date,
                           dp.full_name AS doctor_name, dp.specialization AS doctor_specialization,
                           ltp.full_name AS lab_technician_name
                    FROM lab_test_requests ltr
                    JOIN lab_test_results ltrs ON ltr.id = ltrs.request_id
                    JOIN doctors_profile dp ON ltr.doctor_id = dp.user_id
                    JOIN lab_technicians_profile ltp ON ltrs.lab_technician_id = ltp.user_id
                    WHERE ltr.patient_id = ? AND ltr.status = 'completed'
                    ORDER BY ltrs.result_date DESC";
    $params[] = $current_user_id;
    $types = "i";
} elseif ($current_user_role == 'doctor') {
    // Doctor can see lab results for requests they made that are completed
    $sql_results = "SELECT ltr.id AS request_id, ltr.test_type, ltr.request_date,
                           ltrs.result_text, ltrs.result_file_path, ltrs.result_date,
                           pp.full_name AS patient_name, pp.phone_number AS patient_phone,
                           ltp.full_name AS lab_technician_name
                    FROM lab_test_requests ltr
                    JOIN lab_test_results ltrs ON ltr.id = ltrs.request_id
                    JOIN patients_profile pp ON ltr.patient_id = pp.user_id
                    JOIN lab_technicians_profile ltp ON ltrs.lab_technician_id = ltp.user_id
                    WHERE ltr.doctor_id = ? AND ltr.status = 'completed'
                    ORDER BY ltrs.result_date DESC";
    $params[] = $current_user_id;
    $types = "i";
}

if (!empty($sql_results)) {
    if ($stmt = $conn->prepare($sql_results)) {
        if (!empty($params)) {
            $stmt->bind_param($types, ...$params);
        }
        $stmt->execute();
        $result = $stmt->get_result();
        while ($row = $result->fetch_assoc()) {
            $lab_results[] = $row;
        }
        $stmt->close();
    } else {
        $error_message = "Error fetching lab results: " . $conn->error;
    }
} else {
    $error_message = "Invalid user role for viewing lab results.";
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Lab Results - TeleMed</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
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
            <h1 class="text-2xl font-bold text-gray-800">Your Lab Results</h1>
            <a href="<?php echo ($current_user_role == 'patient') ? 'patient_dashboard.php' : 'doctor_dashboard.php'; ?>" class="text-blue-600 hover:underline">Back to Dashboard</a>
        </div>
    </header>

    <main class="flex-grow flex flex-col items-center p-4">
        <div class="bg-white p-8 rounded-lg shadow-xl w-full max-w-6xl">
            <h2 class="text-3xl font-bold text-center text-gray-800 mb-6">Overview of Your Lab Results</h2>

            <?php if (!empty($error_message)): ?>
                <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded relative mb-4" role="alert">
                    <strong class="font-bold">Error!</strong>
                    <span class="block sm:inline"><?php echo $error_message; ?></span>
                </div>
            <?php endif; ?>

            <?php if (empty($lab_results)): ?>
                <div class="text-center py-10 text-gray-600">
                    <p class="text-xl">No lab results found for you.</p>
                    <?php if ($current_user_role == 'patient'): ?>
                        <p class="mt-2 text-sm">If you've had tests, please contact your doctor or the lab for updates.</p>
                    <?php elseif ($current_user_role == 'doctor'): ?>
                        <p class="mt-2 text-sm">No completed lab results for your requested tests yet.</p>
                        <a href="create_lab_test_request.php" class="mt-4 inline-block bg-blue-600 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded-lg transition duration-200">
                            Request New Lab Test
                        </a>
                    <?php endif; ?>
                </div>
            <?php else: ?>
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                    <?php foreach ($lab_results as $result): ?>
                        <div class="bg-blue-50 p-6 rounded-lg shadow-md border border-blue-200">
                            <h3 class="text-xl font-bold text-blue-800 mb-2">Test: <?php echo htmlspecialchars($result['test_type']); ?></h3>
                            <p class="text-sm text-gray-600 mb-1">Requested on: <?php echo htmlspecialchars(date('M d, Y', strtotime($result['request_date']))); ?></p>
                            <p class="text-sm text-gray-600 mb-3">Result Date: <?php echo htmlspecialchars(date('M d, Y H:i', strtotime($result['result_date']))); ?></p>

                            <?php if ($current_user_role == 'patient'): ?>
                                <p class="text-gray-700 mb-1"><strong>Doctor:</strong> <?php echo htmlspecialchars($result['doctor_name']); ?> (<?php echo htmlspecialchars($result['doctor_specialization']); ?>)</p>
                            <?php elseif ($current_user_role == 'doctor'): ?>
                                <p class="text-gray-700 mb-1"><strong>Patient:</strong> <?php echo htmlspecialchars($result['patient_name']); ?> (<?php echo htmlspecialchars($result['patient_phone']); ?>)</p>
                            <?php endif; ?>
                            <p class="text-gray-700 mb-3"><strong>Lab Tech:</strong> <?php echo htmlspecialchars($result['lab_technician_name']); ?></p>

                            <h4 class="font-semibold text-gray-800 mt-4 mb-2">Result Details:</h4>
                            <p class="text-sm text-gray-700 mb-3"><?php echo nl2br(htmlspecialchars($result['result_text'] ?? 'No text results provided.')); ?></p>

                            <?php if (!empty($result['result_file_path'])): ?>
                                <div class="mt-4">
                                    <a href="<?php echo htmlspecialchars($result['result_file_path']); ?>" target="_blank"
                                       class="inline-block bg-blue-600 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded-lg text-sm transition duration-200">
                                        <i class="fas fa-download mr-2"></i> Download Full Report
                                    </a>
                                </div>
                            <?php endif; ?>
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
