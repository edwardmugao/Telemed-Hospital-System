<?php
// generate_reports.php

require_once 'config.php';

// Ensure the user is logged in and is an 'admin'
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("location: login.php");
    exit();
}

$report_type = $_GET['report_type'] ?? 'user_statistics'; // Default report type
$start_date = $_GET['start_date'] ?? date('Y-m-01'); // Default to start of current month
$end_date = $_GET['end_date'] ?? date('Y-m-d'); // Default to current date
$patient_name_search = trim($_GET['patient_name_search'] ?? ''); // New: Patient name search

$report_data = [];
$error_message = '';

// Sanitize dates
$start_date = htmlspecialchars($start_date);
$end_date = htmlspecialchars($end_date);
$patient_name_search = htmlspecialchars($patient_name_search);

// Validate date format (basic check)
if (!preg_match("/^\d{4}-\d{2}-\d{2}$/", $start_date) || !preg_match("/^\d{4}-\d{2}-\d{2}$/", $end_date)) {
    $error_message = "Invalid date format. Please use YYYY-MM-DD.";
} elseif (strtotime($start_date) > strtotime($end_date)) {
    $error_message = "Start date cannot be after end date.";
} else {
    // --- Report Generation Logic ---
    switch ($report_type) {
        case 'user_statistics':
            // Report: User Registration Statistics by Role
            $sql = "SELECT role, COUNT(*) AS count FROM users
                    WHERE created_at BETWEEN ? AND DATE_ADD(?, INTERVAL 1 DAY)
                    GROUP BY role ORDER BY role ASC";
            if ($stmt = $conn->prepare($sql)) {
                $stmt->bind_param("ss", $start_date, $end_date);
                $stmt->execute();
                $result = $stmt->get_result();
                while ($row = $result->fetch_assoc()) {
                    $report_data[] = $row;
                }
                $stmt->close();
            } else {
                $error_message = "Error preparing user statistics query: " . $conn->error;
            }
            break;

        case 'appointment_overview':
            // Report: Appointment Statistics by Status and Doctor
            $sql = "SELECT a.status, COUNT(a.id) AS count, d.full_name AS doctor_name, d.specialization
                    FROM appointments a
                    JOIN doctors_profile d ON a.doctor_id = d.user_id
                    WHERE a.appointment_date BETWEEN ? AND ?
                    GROUP BY a.status, d.full_name, d.specialization
                    ORDER BY d.full_name ASC, a.status ASC";
            if ($stmt = $conn->prepare($sql)) {
                $stmt->bind_param("ss", $start_date, $end_date);
                $stmt->execute();
                $result = $stmt->get_result();
                while ($row = $result->fetch_assoc()) {
                    $report_data[] = $row;
                }
                $stmt->close();
            } else {
                $error_message = "Error preparing appointment overview query: " . $conn->error;
            }
            break;

        case 'referral_summary':
            // Report: Referral Statistics by Status and Type (Internal/External)
            $sql = "SELECT status,
                           COUNT(*) AS count,
                           SUM(CASE WHEN referred_to_doctor_id IS NOT NULL THEN 1 ELSE 0 END) AS internal_count,
                           SUM(CASE WHEN external_hospital_name IS NOT NULL THEN 1 ELSE 0 END) AS external_count
                    FROM referrals
                    WHERE sent_at BETWEEN ? AND DATE_ADD(?, INTERVAL 1 DAY)
                    GROUP BY status ORDER BY status ASC";
            if ($stmt = $conn->prepare($sql)) {
                $stmt->bind_param("ss", $start_date, $end_date);
                $stmt->execute();
                $result = $stmt->get_result();
                while ($row = $result->fetch_assoc()) {
                    $report_data[] = $row;
                }
                $stmt->close();
            } else {
                $error_message = "Error preparing referral summary query: " . $conn->error;
            }
            break;

        case 'patient_records':
            // Report: Comprehensive Patient Records
            $sql = "SELECT u.id AS user_id, u.username, pp.full_name, pp.date_of_birth, pp.gender, pp.phone_number,
                           pp.address, pp.medical_history, pp.allergies, pp.current_medications
                    FROM users u
                    JOIN patients_profile pp ON u.id = pp.user_id
                    WHERE u.role = 'patient' AND u.created_at BETWEEN ? AND DATE_ADD(?, INTERVAL 1 DAY)";

            $params = [$start_date, $end_date];
            $types = "ss";

            if (!empty($patient_name_search)) {
                $sql .= " AND pp.full_name LIKE ?";
                $params[] = '%' . $patient_name_search . '%';
                $types .= 's';
            }

            $sql .= " ORDER BY pp.full_name ASC";

            if ($stmt = $conn->prepare($sql)) {
                $stmt->bind_param($types, ...$params);
                $stmt->execute();
                $result = $stmt->get_result();
                while ($row = $result->fetch_assoc()) {
                    $report_data[] = $row;
                }
                $stmt->close();
            } else {
                $error_message = "Error preparing patient records query: " . $conn->error;
            }
            break;

        default:
            $error_message = "Invalid report type selected.";
            break;
    }
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Generate Reports - Admin Panel</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        body {
            font-family: 'Inter', sans-serif;
            background-color: #f0f2f5;
        }
        .report-container {
            background-color: white;
            padding: 2rem;
            border-radius: 0.75rem;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            max-width: 900px;
            margin: 0 auto;
            line-height: 1.6;
        }
        .stat-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 0.75rem 0;
            border-bottom: 1px dashed #e2e8f0;
        }
        .stat-item:last-child {
            border-bottom: none;
        }
        .stat-label {
            font-weight: 600;
            color: #4a5568;
        }
        .stat-value {
            font-weight: 700;
            color: #1a202c;
            font-size: 1.125rem;
        }
        /* Styles for printing */
        @media print {
            body {
                background-color: white;
                padding: 0;
            }
            .report-container {
                box-shadow: none;
                border-radius: 0;
                margin: 0;
                width: 100%;
                max-width: none;
            }
            .no-print {
                display: none;
            }
            /* Ensure tables print correctly */
            table {
                width: 100%;
                border-collapse: collapse;
                margin-bottom: 1rem;
            }
            th, td {
                border: 1px solid #ccc;
                padding: 8px;
                text-align: left;
            }
            th {
                background-color: #f2f2f2;
            }
        }
    </style>
</head>
<body class="flex flex-col min-h-screen bg-gray-100">
    <header class="bg-white shadow-md py-4 no-print">
        <div class="container mx-auto px-4 flex justify-between items-center">
            <h1 class="text-2xl font-bold text-gray-800">Generate System Reports</h1>
            <a href="admin_dashboard.php" class="text-blue-600 hover:underline">Back to Dashboard</a>
        </div>
    </header>

    <main class="flex-grow flex flex-col items-center p-4">
        <div class="bg-white p-8 rounded-lg shadow-xl w-full max-w-4xl">
            <h2 class="text-3xl font-bold text-teal-700 mb-6 text-center">Comprehensive System Reports</h2>

            <?php if (!empty($error_message)): ?>
                <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded relative mb-4" role="alert">
                    <strong class="font-bold">Error!</strong>
                    <span class="block sm:inline"><?php echo $error_message; ?></span>
                </div>
            <?php endif; ?>

            <form action="generate_reports.php" method="GET" class="mb-8 p-4 border rounded-lg bg-gray-50 no-print">
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-4">
                    <div>
                        <label for="report_type" class="block text-gray-700 text-sm font-semibold mb-2">Select Report:</label>
                        <select id="report_type" name="report_type"
                                class="shadow-sm appearance-none border rounded-lg w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:ring-2 focus:ring-blue-500"
                                onchange="togglePatientSearchField()">
                            <option value="user_statistics" <?php echo ($report_type == 'user_statistics') ? 'selected' : ''; ?>>User Statistics</option>
                            <option value="appointment_overview" <?php echo ($report_type == 'appointment_overview') ? 'selected' : ''; ?>>Appointment Overview</option>
                            <option value="referral_summary" <?php echo ($report_type == 'referral_summary') ? 'selected' : ''; ?>>Referral Summary</option>
                            <option value="patient_records" <?php echo ($report_type == 'patient_records') ? 'selected' : ''; ?>>Patient Records</option>
                        </select>
                    </div>
                    <div>
                        <label for="start_date" class="block text-gray-700 text-sm font-semibold mb-2">Start Date:</label>
                        <input type="date" id="start_date" name="start_date" value="<?php echo htmlspecialchars($start_date); ?>"
                               class="shadow-sm appearance-none border rounded-lg w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>
                    <div>
                        <label for="end_date" class="block text-gray-700 text-sm font-semibold mb-2">End Date:</label>
                        <input type="date" id="end_date" name="end_date" value="<?php echo htmlspecialchars($end_date); ?>"
                               class="shadow-sm appearance-none border rounded-lg w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>
                </div>
                <!-- New: Patient Name Search Field -->
                <div id="patient-search-field" class="mt-4" style="display: <?php echo ($report_type == 'patient_records') ? 'block' : 'none'; ?>;">
                    <label for="patient_name_search" class="block text-gray-700 text-sm font-semibold mb-2">Search Patient Name:</label>
                    <input type="text" id="patient_name_search" name="patient_name_search"
                           value="<?php echo htmlspecialchars($patient_name_search); ?>"
                           placeholder="Enter patient name..."
                           class="shadow-sm appearance-none border rounded-lg w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>
                <button type="submit"
                        class="w-full bg-blue-600 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded-lg focus:outline-none focus:shadow-outline transition duration-200 ease-in-out transform hover:scale-105 mt-4">
                    Generate Report
                </button>
            </form>

            <div class="report-content">
                <h3 class="text-2xl font-bold text-gray-800 mb-4 text-center">
                    <?php
                    // Display report title based on selected type
                    switch ($report_type) {
                        case 'user_statistics': echo "User Registration Statistics"; break;
                        case 'appointment_overview': echo "Appointment Overview"; break;
                        case 'referral_summary': echo "Referral Summary"; break;
                        case 'patient_records': echo "Patient Records"; break;
                        default: echo "Report"; break;
                    }
                    ?>
                </h3>
                <p class="text-center text-gray-600 mb-6">
                    For the period: <?php echo date('M d, Y', strtotime($start_date)); ?> to <?php echo date('M d, Y', strtotime($end_date)); ?>
                    <?php if ($report_type == 'patient_records' && !empty($patient_name_search)): ?>
                        <br>Filtered by name: "<?php echo htmlspecialchars($patient_name_search); ?>"
                    <?php endif; ?>
                </p>

                <?php if (empty($report_data) && empty($error_message)): ?>
                    <div class="text-center py-10 text-gray-600">
                        <p class="text-xl">No data available for the selected criteria.</p>
                    </div>
                <?php elseif (!empty($report_data)): ?>
                    <?php if ($report_type == 'user_statistics'): ?>
                        <div class="overflow-x-auto">
                            <table class="min-w-full bg-white border border-gray-200 rounded-lg">
                                <thead>
                                    <tr class="bg-gray-100 text-left text-gray-600 uppercase text-sm leading-normal">
                                        <th class="py-3 px-6">User Role</th>
                                        <th class="py-3 px-6">Total Count</th>
                                    </tr>
                                </thead>
                                <tbody class="text-gray-700 text-sm font-light">
                                    <?php foreach ($report_data as $row): ?>
                                        <tr class="border-b border-gray-200 hover:bg-gray-50">
                                            <td class="py-3 px-6"><?php echo htmlspecialchars(ucfirst($row['role'])); ?></td>
                                            <td class="py-3 px-6"><?php echo htmlspecialchars($row['count']); ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php elseif ($report_type == 'appointment_overview'): ?>
                        <div class="overflow-x-auto">
                            <table class="min-w-full bg-white border border-gray-200 rounded-lg">
                                <thead>
                                    <tr class="bg-gray-100 text-left text-gray-600 uppercase text-sm leading-normal">
                                        <th class="py-3 px-6">Doctor</th>
                                        <th class="py-3 px-6">Specialization</th>
                                        <th class="py-3 px-6">Status</th>
                                        <th class="py-3 px-6">Count</th>
                                    </tr>
                                </thead>
                                <tbody class="text-gray-700 text-sm font-light">
                                    <?php foreach ($report_data as $row): ?>
                                        <tr class="border-b border-gray-200 hover:bg-gray-50">
                                            <td class="py-3 px-6"><?php echo htmlspecialchars($row['doctor_name']); ?></td>
                                            <td class="py-3 px-6"><?php echo htmlspecialchars($row['specialization']); ?></td>
                                            <td class="py-3 px-6">
                                                <span class="py-1 px-3 rounded-full text-xs font-medium
                                                    <?php
                                                        // Dynamically apply Tailwind classes for status badge colors
                                                        echo 'status-' . strtolower($row['status']);
                                                    ?>">
                                                    <?php echo htmlspecialchars(ucfirst($row['status'])); ?>
                                                </span>
                                            </td>
                                            <td class="py-3 px-6"><?php echo htmlspecialchars($row['count']); ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php elseif ($report_type == 'referral_summary'): ?>
                        <div class="overflow-x-auto">
                            <table class="min-w-full bg-white border border-gray-200 rounded-lg">
                                <thead>
                                    <tr class="bg-gray-100 text-left text-gray-600 uppercase text-sm leading-normal">
                                        <th class="py-3 px-6">Status</th>
                                        <th class="py-3 px-6">Total</th>
                                        <th class="py-3 px-6">Internal Referrals</th>
                                        <th class="py-3 px-6">External Referrals</th>
                                    </tr>
                                </thead>
                                <tbody class="text-gray-700 text-sm font-light">
                                    <?php
                                    $total_all_referrals = 0;
                                    $total_internal = 0;
                                    $total_external = 0;
                                    foreach ($report_data as $row) {
                                        $total_all_referrals += $row['count'];
                                        $total_internal += $row['internal_count'];
                                        $total_external += $row['external_count'];
                                    ?>
                                        <tr class="border-b border-gray-200 hover:bg-gray-50">
                                            <td class="py-3 px-6">
                                                <span class="py-1 px-3 rounded-full text-xs font-medium
                                                    <?php echo 'status-' . strtolower($row['status']); ?>">
                                                    <?php echo htmlspecialchars(ucfirst($row['status'])); ?>
                                                </span>
                                            </td>
                                            <td class="py-3 px-6"><?php echo htmlspecialchars($row['count']); ?></td>
                                            <td class="py-3 px-6"><?php echo htmlspecialchars($row['internal_count']); ?></td>
                                            <td class="py-3 px-6"><?php echo htmlspecialchars($row['external_count']); ?></td>
                                        </tr>
                                    <?php } ?>
                                    <tr class="bg-gray-100 font-semibold">
                                        <td class="py-3 px-6">Total</td>
                                        <td class="py-3 px-6"><?php echo $total_all_referrals; ?></td>
                                        <td class="py-3 px-6"><?php echo $total_internal; ?></td>
                                        <td class="py-3 px-6"><?php echo $total_external; ?></td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    <?php elseif ($report_type == 'patient_records'): ?>
                        <div class="overflow-x-auto">
                            <table class="min-w-full bg-white border border-gray-200 rounded-lg">
                                <thead>
                                    <tr class="bg-gray-100 text-left text-gray-600 uppercase text-sm leading-normal">
                                        <th class="py-3 px-6">Patient Name</th>
                                        <th class="py-3 px-6">Username</th>
                                        <th class="py-3 px-6">DOB</th>
                                        <th class="py-3 px-6">Gender</th>
                                        <th class="py-3 px-6">Phone</th>
                                        <th class="py-3 px-6">Address</th>
                                        <th class="py-3 px-6">Medical History</th>
                                        <th class="py-3 px-6">Allergies</th>
                                        <th class="py-3 px-6">Medications</th>
                                    </tr>
                                </thead>
                                <tbody class="text-gray-700 text-sm font-light">
                                    <?php foreach ($report_data as $row): ?>
                                        <tr class="border-b border-gray-200 hover:bg-gray-50">
                                            <td class="py-3 px-6"><?php echo htmlspecialchars($row['full_name'] ?? ''); ?></td>
                                            <td class="py-3 px-6"><?php echo htmlspecialchars($row['username'] ?? ''); ?></td>
                                            <td class="py-3 px-6"><?php echo htmlspecialchars($row['date_of_birth'] ?? ''); ?></td>
                                            <td class="py-3 px-6"><?php echo htmlspecialchars($row['gender'] ?? ''); ?></td>
                                            <td class="py-3 px-6"><?php echo htmlspecialchars($row['phone_number'] ?? ''); ?></td>
                                            <td class="py-3 px-6"><?php echo htmlspecialchars($row['address'] ?? ''); ?></td>
                                            <td class="py-3 px-6"><?php echo htmlspecialchars(substr($row['medical_history'] ?? '', 0, 70)) . (strlen($row['medical_history'] ?? '') > 70 ? '...' : ''); ?></td>
                                            <td class="py-3 px-6"><?php echo htmlspecialchars(substr($row['allergies'] ?? '', 0, 70)) . (strlen($row['allergies'] ?? '') > 70 ? '...' : ''); ?></td>
                                            <td class="py-3 px-6"><?php echo htmlspecialchars(substr($row['current_medications'] ?? '', 0, 70)) . (strlen($row['current_medications'] ?? '') > 70 ? '...' : ''); ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                    <div class="mt-8 text-center no-print">
                        <button onclick="window.print()" class="bg-indigo-600 hover:bg-indigo-700 text-white font-bold py-2 px-4 rounded-lg focus:outline-none focus:shadow-outline transition duration-200 ease-in-out transform hover:scale-105">
                            <i class="fas fa-print mr-2"></i> Print as PDF
                        </button>
                        <p class="text-sm text-gray-600 mt-2">
                            (This uses your browser's print functionality. Select "Save as PDF" as your destination.)
                        </p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </main>

    <footer class="bg-gray-800 text-gray-300 py-4 text-center text-sm no-print">
        &copy; <?php echo date("Y"); ?> TeleMed. All rights reserved.
    </footer>

    <script>
        // Function to toggle the visibility of the patient search field
        function togglePatientSearchField() {
            const reportTypeSelect = document.getElementById('report_type');
            const patientSearchField = document.getElementById('patient-search-field');
            if (reportTypeSelect.value === 'patient_records') {
                patientSearchField.style.display = 'block';
            } else {
                patientSearchField.style.display = 'none';
                // Clear the search field when it's hidden to prevent unintended filtering
                document.getElementById('patient_name_search').value = '';
            }
        }

        // Call the function on page load to set the initial state
        document.addEventListener('DOMContentLoaded', togglePatientSearchField);
    </script>
</body>
</html>
