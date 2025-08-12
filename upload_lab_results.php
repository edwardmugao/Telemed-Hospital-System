<?php
// upload_lab_results.php (for Lab Technician)

require_once 'config.php';

// Check if the user is logged in and is a 'lab_technician'.
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'lab_technician') {
    header("location: login.php");
    exit();
}

$lab_technician_id = $_SESSION['user_id'];
$request_id = $_GET['request_id'] ?? null;
$request_data = null;
$message = '';
$error = '';

// Fetch request details if request_id is provided
if ($request_id) {
    $sql_request = "SELECT ltr.id, ltr.test_type, ltr.clinical_notes, ltr.status,
                           pp.full_name AS patient_name, dp.full_name AS doctor_name
                    FROM lab_test_requests ltr
                    JOIN patients_profile pp ON ltr.patient_id = pp.user_id
                    JOIN doctors_profile dp ON ltr.doctor_id = dp.user_id
                    WHERE ltr.id = ?";
    if ($stmt_request = $conn->prepare($sql_request)) {
        $stmt_request->bind_param("i", $request_id);
        $stmt_request->execute();
        $result_request = $stmt_request->get_result();
        if ($result_request->num_rows > 0) {
            $request_data = $result_request->fetch_assoc();
            // Ensure the request is not already completed or cancelled
            if ($request_data['status'] == 'completed' || $request_data['status'] == 'cancelled') {
                $error = "This request has already been " . htmlspecialchars($request_data['status']) . ". Results cannot be uploaded.";
                $request_data = null; // Prevent showing the form
            }
        } else {
            $error = "Lab test request not found.";
        }
        $stmt_request->close();
    } else {
        $error = "Database error: Could not prepare request fetch statement. " . $conn->error;
    }
} else {
    $error = "No lab test request ID provided.";
}


// Handle form submission for uploading results
if ($_SERVER["REQUEST_METHOD"] == "POST" && $request_data) {
    $result_text = trim($_POST['result_text'] ?? '');
    $file_path = null;

    // Handle file upload (optional)
    if (isset($_FILES['result_file']) && $_FILES['result_file']['error'] == UPLOAD_ERR_OK) {
        $target_dir = "uploads/lab_results/";
        if (!is_dir($target_dir)) {
            mkdir($target_dir, 0777, true); // Create directory if it doesn't exist
        }
        $file_name = basename($_FILES["result_file"]["name"]);
        $file_type = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
        $unique_file_name = uniqid('result_') . '.' . $file_type;
        $target_file = $target_dir . $unique_file_name;

        // Check file size (e.g., 5MB limit)
        if ($_FILES["result_file"]["size"] > 5 * 1024 * 1024) {
            $error = "Sorry, your file is too large. Max 5MB.";
        }
        // Allow certain file formats
        $allowed_types = ['pdf', 'jpg', 'jpeg', 'png'];
        if (!in_array($file_type, $allowed_types)) {
            $error = "Sorry, only PDF, JPG, JPEG, & PNG files are allowed.";
        }

        if (empty($error)) {
            if (move_uploaded_file($_FILES["result_file"]["tmp_name"], $target_file)) {
                $file_path = $target_file;
            } else {
                $error = "Sorry, there was an error uploading your file.";
            }
        }
    }

    if (empty($result_text) && empty($file_path)) {
        $error = "Either result text or a result file is required.";
    }

    if (empty($error)) {
        // Start transaction
        $conn->begin_transaction();
        try {
            // 1. Insert into lab_test_results table
            $sql_insert_result = "INSERT INTO lab_test_results (request_id, lab_technician_id, result_text, result_file_path) VALUES (?, ?, ?, ?)";
            if ($stmt_insert_result = $conn->prepare($sql_insert_result)) {
                $stmt_insert_result->bind_param("iiss", $request_id, $lab_technician_id, $result_text, $file_path);
                if (!$stmt_insert_result->execute()) {
                    throw new Exception("Error saving lab result: " . $stmt_insert_result->error);
                }
                $stmt_insert_result->close();
            } else {
                throw new Exception("Database error: Could not prepare result insert statement. " . $conn->error);
            }

            // 2. Update status of lab_test_requests to 'completed'
            $sql_update_request_status = "UPDATE lab_test_requests SET status = 'completed' WHERE id = ?";
            if ($stmt_update_status = $conn->prepare($sql_update_request_status)) {
                $stmt_update_status->bind_param("i", $request_id);
                if (!$stmt_update_status->execute()) {
                    throw new Exception("Error updating request status: " . $stmt_update_status->error);
                }
                $stmt_update_status->close();
            } else {
                throw new Exception("Database error: Could not prepare status update statement. " . $conn->error);
            }

            $conn->commit();
            $message = "Lab results uploaded successfully and request marked as completed!";
            // Redirect to view requests after successful upload
            header("Location: view_lab_test_requests.php?message=" . urlencode($message));
            exit();

        } catch (Exception $e) {
            $conn->rollback();
            $error = "Failed to upload results: " . $e->getMessage();
            // If file was uploaded but DB failed, try to delete the file
            if ($file_path && file_exists($file_path)) {
                unlink($file_path);
            }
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
    <title>Upload Lab Results - Lab Technician</title>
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
            <h1 class="text-2xl font-bold text-gray-800">Upload Lab Results</h1>
            <a href="lab_technician_dashboard.php" class="text-blue-600 hover:underline">Back to Dashboard</a>
        </div>
    </header>

    <main class="flex-grow flex items-center justify-center p-4">
        <div class="bg-white p-8 rounded-lg shadow-xl w-full max-w-2xl">
            <h2 class="text-3xl font-bold text-center text-green-700 mb-6">Upload Results for Lab Test</h2>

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

            <?php if ($request_data): ?>
                <div class="mb-6 p-4 bg-blue-50 border border-blue-200 rounded-lg">
                    <h3 class="text-lg font-semibold text-blue-800">Request Details:</h3>
                    <p><strong>Patient:</strong> <?php echo htmlspecialchars($request_data['patient_name']); ?></p>
                    <p><strong>Doctor:</strong> <?php echo htmlspecialchars($request_data['doctor_name']); ?></p>
                    <p><strong>Test Type:</strong> <?php echo htmlspecialchars($request_data['test_type']); ?></p>
                    <p><strong>Notes:</strong> <?php echo htmlspecialchars($request_data['clinical_notes'] ?? 'N/A'); ?></p>
                </div>

                <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]) . '?request_id=' . htmlspecialchars($request_id); ?>" method="post" enctype="multipart/form-data" class="space-y-4">
                    <div>
                        <label for="result_text" class="block text-gray-700 text-sm font-semibold mb-2">Results Text (e.g., findings, interpretations):</label>
                        <textarea id="result_text" name="result_text" rows="6"
                                  class="shadow-sm appearance-none border rounded-lg w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:ring-2 focus:ring-blue-500"><?php echo htmlspecialchars($_POST['result_text'] ?? ''); ?></textarea>
                    </div>
                    <div>
                        <label for="result_file" class="block text-gray-700 text-sm font-semibold mb-2">Upload Result File (Optional - PDF, JPG, PNG):</label>
                        <input type="file" id="result_file" name="result_file"
                               class="block w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-sm file:font-semibold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100">
                        <p class="mt-1 text-xs text-gray-500">Max file size: 5MB. Allowed types: PDF, JPG, JPEG, PNG.</p>
                    </div>
                    <button type="submit"
                            class="w-full bg-green-600 hover:bg-green-700 text-white font-bold py-2 px-4 rounded-lg focus:outline-none focus:shadow-outline transition duration-200 ease-in-out transform hover:scale-105">
                        Submit Lab Results
                    </button>
                </form>
            <?php else: ?>
                <div class="text-center py-10 text-gray-600">
                    <p class="text-xl">Please select a lab test request to upload results for.</p>
                    <a href="view_lab_test_requests.php" class="mt-4 inline-block bg-blue-600 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded-lg transition duration-200">
                        View Lab Test Requests
                    </a>
                </div>
            <?php endif; ?>
        </div>
    </main>

    <footer class="bg-gray-800 text-gray-300 py-4 text-center text-sm">
        &copy; <?php echo date("Y"); ?> TeleMed. All rights reserved.
    </footer>
</body>
</html>
