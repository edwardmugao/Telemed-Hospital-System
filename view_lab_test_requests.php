<?php
// view_lab_test_requests.php (for Lab Technician)

require_once 'config.php';

// Check if the user is logged in and is a 'lab_technician'.
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'lab_technician') {
    header("location: login.php");
    exit();
}

$lab_technician_id = $_SESSION['user_id']; // This might not be directly used for filtering, but for context
$requests = [];
$message = '';
$error = '';

// Handle updating request status (e.g., 'in_progress', 'completed', 'cancelled')
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['request_id']) && isset($_POST['action'])) {
    $request_id = $_POST['request_id'];
    $action = $_POST['action']; // 'start_test', 'complete_test', 'cancel_test'

    $new_status = '';
    if ($action == 'start_test') {
        $new_status = 'in_progress';
    } elseif ($action == 'complete_test') {
        $new_status = 'completed';
    } elseif ($action == 'cancel_test') {
        $new_status = 'cancelled';
    } else {
        $error = "Invalid action.";
    }

    if (empty($error)) {
        $sql_update = "UPDATE lab_test_requests SET status = ? WHERE id = ?";
        if ($stmt_update = $conn->prepare($sql_update)) {
            $stmt_update->bind_param("si", $new_status, $request_id);
            if ($stmt_update->execute()) {
                $message = "Lab test request status updated to " . $new_status . " successfully!";
            } else {
                $error = "Error updating request status: " . $stmt_update->error;
            }
            $stmt_update->close();
        } else {
            $error = "Database error: Could not prepare update statement. " . $conn->error;
        }
    }
}


// Fetch all lab test requests with patient and doctor details
$sql_requests = "SELECT ltr.id, ltr.test_type, ltr.clinical_notes, ltr.request_date, ltr.status,
                        pp.full_name AS patient_name, pp.phone_number AS patient_phone,
                        dp.full_name AS doctor_name, dp.specialization AS doctor_specialization
                 FROM lab_test_requests ltr
                 JOIN patients_profile pp ON ltr.patient_id = pp.user_id
                 JOIN doctors_profile dp ON ltr.doctor_id = dp.user_id
                 ORDER BY ltr.request_date DESC";

if ($result = $conn->query($sql_requests)) {
    while ($row = $result->fetch_assoc()) {
        $requests[] = $row;
    }
    $result->free();
} else {
    $error = "Error fetching lab test requests: " . $conn->error;
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Lab Test Requests - Lab Technician</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        body {
            font-family: 'Inter', sans-serif;
            background-color: #f0f2f5;
        }
        .status-pending { background-color: #fef3c7; color: #92400e; } /* yellow-100, yellow-800 */
        .status-in_progress { background-color: #bfdbfe; color: #1e40af; } /* blue-200, blue-800 */
        .status-completed { background-color: #d1fae5; color: #065f46; } /* green-100, green-800 */
        .status-cancelled { background-color: #fee2e2; color: #991b1b; } /* red-100, red-800 */
    </style>
</head>
<body class="flex flex-col min-h-screen bg-gray-100">
    <header class="bg-white shadow-md py-4">
        <div class="container mx-auto px-4 flex justify-between items-center">
            <h1 class="text-2xl font-bold text-gray-800">Lab Test Requests</h1>
            <a href="lab_technician_dashboard.php" class="text-blue-600 hover:underline">Back to Dashboard</a>
        </div>
    </header>

    <main class="flex-grow flex flex-col items-center p-4">
        <div class="bg-white p-8 rounded-lg shadow-xl w-full max-w-6xl">
            <h2 class="text-3xl font-bold text-center text-gray-800 mb-6">Manage Lab Test Requests</h2>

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

            <?php if (empty($requests)): ?>
                <div class="text-center py-10 text-gray-600">
                    <p class="text-xl">No lab test requests found.</p>
                </div>
            <?php else: ?>
                <div class="overflow-x-auto">
                    <table class="min-w-full bg-white border border-gray-200 rounded-lg">
                        <thead>
                            <tr class="bg-gray-100 text-left text-gray-600 uppercase text-sm leading-normal">
                                <th class="py-3 px-6">Request ID</th>
                                <th class="py-3 px-6">Patient</th>
                                <th class="py-3 px-6">Requesting Doctor</th>
                                <th class="py-3 px-6">Test Type</th>
                                <th class="py-3 px-6">Notes</th>
                                <th class="py-3 px-6">Status</th>
                                <th class="py-3 px-6">Requested At</th>
                                <th class="py-3 px-6 text-center">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="text-gray-700 text-sm font-light">
                            <?php foreach ($requests as $request): ?>
                                <tr class="border-b border-gray-200 hover:bg-gray-50">
                                    <td class="py-3 px-6"><?php echo htmlspecialchars($request['id']); ?></td>
                                    <td class="py-3 px-6">
                                        <?php echo htmlspecialchars($request['patient_name']); ?>
                                        <br><span class="text-xs text-gray-500"><?php echo htmlspecialchars($request['patient_phone']); ?></span>
                                    </td>
                                    <td class="py-3 px-6">
                                        <?php echo htmlspecialchars($request['doctor_name']); ?>
                                        <br><span class="text-xs text-gray-500">(<?php echo htmlspecialchars($request['doctor_specialization']); ?>)</span>
                                    </td>
                                    <td class="py-3 px-6"><?php echo htmlspecialchars($request['test_type']); ?></td>
                                    <td class="py-3 px-6"><?php echo htmlspecialchars(substr($request['clinical_notes'], 0, 70)) . (strlen($request['clinical_notes']) > 70 ? '...' : ''); ?></td>
                                    <td class="py-3 px-6 text-center">
                                        <span class="py-1 px-3 rounded-full text-xs font-medium
                                            <?php echo 'status-' . strtolower($request['status']); ?>">
                                            <?php echo htmlspecialchars(ucfirst(str_replace('_', ' ', $request['status']))); ?>
                                        </span>
                                    </td>
                                    <td class="py-3 px-6"><?php echo htmlspecialchars(date('M d, Y H:i', strtotime($request['request_date']))); ?></td>
                                    <td class="py-3 px-6 text-center">
                                        <?php if ($request['status'] == 'pending'): ?>
                                            <form action="view_lab_test_requests.php" method="post" class="inline-block">
                                                <input type="hidden" name="request_id" value="<?php echo htmlspecialchars($request['id']); ?>">
                                                <button type="submit" name="action" value="start_test"
                                                        class="bg-blue-500 hover:bg-blue-600 text-white font-bold py-1 px-3 rounded text-xs mr-2">
                                                    Start Test
                                                </button>
                                            </form>
                                            <form action="view_lab_test_requests.php" method="post" class="inline-block">
                                                <input type="hidden" name="request_id" value="<?php echo htmlspecialchars($request['id']); ?>">
                                                <button type="submit" name="action" value="cancel_test"
                                                        class="bg-red-500 hover:bg-red-600 text-white font-bold py-1 px-3 rounded text-xs">
                                                    Cancel
                                                </button>
                                            </form>
                                        <?php elseif ($request['status'] == 'in_progress'): ?>
                                            <a href="upload_lab_results.php?request_id=<?php echo htmlspecialchars($request['id']); ?>"
                                               class="bg-green-500 hover:bg-green-600 text-white font-bold py-1 px-3 rounded text-xs">
                                                Upload Results
                                            </a>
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
