<?php
// manage_referrals.php (for Admin)

require_once 'config.php';

// Check if the user is logged in and if their role is 'admin'.
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("location: login.php");
    exit();
}

$referrals = [];
$message = '';
$error = '';

// Handle referral status update
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['referral_id']) && isset($_POST['action'])) {
    $referral_id = $_POST['referral_id'];
    $action = $_POST['action']; // 'approve' or 'reject'

    if ($action == 'approve') {
        $new_status = 'approved';
    } elseif ($action == 'reject') {
        $new_status = 'rejected';
    } else {
        $error = "Invalid action.";
    }

    if (empty($error)) {
        $sql_update = "UPDATE referrals SET status = ? WHERE id = ?";
        if ($stmt_update = $conn->prepare($sql_update)) {
            $stmt_update->bind_param("si", $new_status, $referral_id);
            if ($stmt_update->execute()) {
                $message = "Referral status updated to " . $new_status . " successfully!";
            } else {
                $error = "Error updating referral status: " . $stmt_update->error;
            }
            $stmt_update->close();
        } else {
            $error = "Database error: Could not prepare update statement. " . $conn->error;
        }
    }
}

// Fetch all referrals with details of patient, referring doctor, referred doctor/external hospital,
// and count of attachments.
$sql_referrals = "SELECT r.id, r.referral_reason, r.status, r.sent_at,
                         p.full_name AS patient_name, p.phone_number AS patient_phone,
                         dr.full_name AS referring_doctor_name, dr.specialization AS referring_doctor_specialization,
                         dt.full_name AS referred_to_doctor_name, dt.specialization AS referred_to_doctor_specialization,
                         r.external_hospital_name, r.external_hospital_address,
                         COUNT(ra.id) AS attachment_count -- Count attachments for each referral
                  FROM referrals r
                  JOIN patients_profile p ON r.patient_id = p.user_id
                  JOIN doctors_profile dr ON r.referring_doctor_id = dr.user_id
                  LEFT JOIN doctors_profile dt ON r.referred_to_doctor_id = dt.user_id
                  LEFT JOIN referral_attachments ra ON r.id = ra.referral_id -- Join to attachments table
                  GROUP BY r.id -- Group by referral to count attachments
                  ORDER BY r.sent_at DESC";

if ($result = $conn->query($sql_referrals)) {
    while ($row = $result->fetch_assoc()) {
        $referrals[] = $row;
    }
    $result->free();
} else {
    $error = "Error fetching referrals: " . $conn->error;
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Referrals - Admin TeleMed</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        body {
            font-family: 'Inter', sans-serif;
            background-color: #f0f2f5;
        }
        .status-pending { background-color: #fef3c7; color: #92400e; } /* yellow-100, yellow-800 */
        .status-approved { background-color: #d1fae5; color: #065f46; } /* green-100, green-800 */
        .status-rejected { background-color: #fee2e2; color: #991b1b; } /* red-100, red-800 */
        .status-completed { background-color: #e0e7ff; color: #3730a3; } /* indigo-100, indigo-800 */
    </style>
</head>
<body class="flex flex-col min-h-screen bg-gray-100">
    <header class="bg-white shadow-md py-4">
        <div class="container mx-auto px-4 flex justify-between items-center">
            <h1 class="text-2xl font-bold text-gray-800">Manage Referrals</h1>
            <a href="admin_dashboard.php" class="text-blue-600 hover:underline">Back to Dashboard</a>
        </div>
    </header>

    <main class="flex-grow flex flex-col items-center p-4">
        <div class="bg-white p-8 rounded-lg shadow-xl w-full max-w-6xl">
            <h2 class="text-3xl font-bold text-center text-gray-800 mb-6">Referral Management</h2>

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

            <?php if (empty($referrals)): ?>
                <div class="text-center py-10 text-gray-600">
                    <p class="text-xl">No referrals found.</p>
                </div>
            <?php else: ?>
                <div class="overflow-x-auto">
                    <table class="min-w-full bg-white border border-gray-200 rounded-lg">
                        <thead>
                            <tr class="bg-gray-100 text-left text-gray-600 uppercase text-sm leading-normal">
                                <th class="py-3 px-6">Referral ID</th>
                                <th class="py-3 px-6">Patient</th>
                                <th class="py-3 px-6">Referring Doctor</th>
                                <th class="py-3 px-6">Referred To</th>
                                <th class="py-3 px-6">Reason</th>
                                <th class="py-3 px-6">Status</th>
                                <th class="py-3 px-6 text-center">Attachments</th> <!-- New column header -->
                                <th class="py-3 px-6 text-center">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="text-gray-700 text-sm font-light">
                            <?php foreach ($referrals as $referral): ?>
                                <tr class="border-b border-gray-200 hover:bg-gray-50">
                                    <td class="py-3 px-6"><?php echo htmlspecialchars($referral['id']); ?></td>
                                    <td class="py-3 px-6">
                                        <?php echo htmlspecialchars($referral['patient_name']); ?>
                                        <br><span class="text-xs text-gray-500"><?php echo htmlspecialchars($referral['patient_phone']); ?></span>
                                    </td>
                                    <td class="py-3 px-6">
                                        <?php echo htmlspecialchars($referral['referring_doctor_name']); ?>
                                        <br><span class="text-xs text-gray-500">(<?php echo htmlspecialchars($referral['referring_doctor_specialization']); ?>)</span>
                                    </td>
                                    <td class="py-3 px-6">
                                        <?php if (!empty($referral['referred_to_doctor_name'])): ?>
                                            <?php echo htmlspecialchars($referral['referred_to_doctor_name']); ?>
                                            <br><span class="text-xs text-gray-500">(<?php echo htmlspecialchars($referral['referred_to_doctor_specialization']); ?>)</span>
                                        <?php elseif (!empty($referral['external_hospital_name'])): ?>
                                            <?php echo htmlspecialchars($referral['external_hospital_name']); ?>
                                            <br><span class="text-xs text-gray-500">(<?php echo htmlspecialchars($referral['external_hospital_address']); ?>)</span>
                                        <?php else: ?>
                                            N/A
                                        <?php endif; ?>
                                    </td>
                                    <td class="py-3 px-6"><?php echo htmlspecialchars(substr($referral['referral_reason'], 0, 70)) . (strlen($referral['referral_reason']) > 70 ? '...' : ''); ?></td>
                                    <td class="py-3 px-6 text-center">
                                        <span class="py-1 px-3 rounded-full text-xs font-medium
                                            <?php echo 'status-' . strtolower($referral['status']); ?>">
                                            <?php echo htmlspecialchars(ucfirst($referral['status'])); ?>
                                        </span>
                                    </td>
                                    <td class="py-3 px-6 text-center">
                                        <?php if ($referral['attachment_count'] > 0): ?>
                                            <a href="print_referral.php?id=<?php echo htmlspecialchars($referral['id']); ?>" target="_blank" title="View Attachments (<?php echo $referral['attachment_count']; ?>)">
                                                <i class="fas fa-paperclip text-blue-500 hover:text-blue-700"></i> (<?php echo $referral['attachment_count']; ?>)
                                            </a>
                                        <?php else: ?>
                                            <span class="text-gray-400">N/A</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="py-3 px-6 text-center">
                                        <?php if ($referral['status'] == 'pending'): ?>
                                            <form action="manage_referrals.php" method="post" class="inline-block">
                                                <input type="hidden" name="referral_id" value="<?php echo htmlspecialchars($referral['id']); ?>">
                                                <button type="submit" name="action" value="approve"
                                                        class="bg-green-500 hover:bg-green-600 text-white font-bold py-1 px-3 rounded text-xs mr-2">
                                                    Approve
                                                </button>
                                            </form>
                                            <form action="manage_referrals.php" method="post" class="inline-block">
                                                <input type="hidden" name="referral_id" value="<?php echo htmlspecialchars($referral['id']); ?>">
                                                <button type="submit" name="action" value="reject"
                                                        class="bg-red-500 hover:bg-red-600 text-white font-bold py-1 px-3 rounded text-xs">
                                                    Reject
                                                </button>
                                            </form>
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
