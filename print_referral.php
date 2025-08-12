<?php
// print_referral.php

require_once 'config.php';

// Check if the user is logged in and if their role is 'doctor' or 'admin'.
// Admins should also be able to print referrals.
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], ['doctor', 'admin'])) {
    header("location: login.php");
    exit();
}

$referral_id = $_GET['id'] ?? null;
$referral_data = null;
$attachments = []; // Array to store referral attachments
$error_message = '';

if ($referral_id) {
    // Fetch referral details
    $sql_referral = "SELECT r.id, r.referral_reason, r.status, r.sent_at,
                             p.full_name AS patient_name, p.date_of_birth AS patient_dob, p.gender AS patient_gender, p.phone_number AS patient_phone,
                             dr.full_name AS referring_doctor_name, dr.specialization AS referring_doctor_specialization, dr.phone_number AS referring_doctor_phone, dr.clinic_address AS referring_doctor_clinic,
                             dt.full_name AS referred_to_doctor_name, dt.specialization AS referred_to_doctor_specialization,
                             r.external_hospital_name, r.external_hospital_address
                      FROM referrals r
                      JOIN patients_profile p ON r.patient_id = p.user_id
                      JOIN doctors_profile dr ON r.referring_doctor_id = dr.user_id
                      LEFT JOIN doctors_profile dt ON r.referred_to_doctor_id = dt.user_id
                      WHERE r.id = ?"; // Removed 'AND r.status = 'approved'' to allow admin to view all statuses

    if ($stmt_referral = $conn->prepare($sql_referral)) {
        $stmt_referral->bind_param("i", $referral_id);
        $stmt_referral->execute();
        $result_referral = $stmt_referral->get_result();
        if ($result_referral->num_rows > 0) {
            $referral_data = $result_referral->fetch_assoc();
        } else {
            $error_message = "Referral not found.";
        }
        $stmt_referral->close();
    } else {
        $error_message = "Error fetching referral data: " . $conn->error;
    }

    // Fetch referral attachments
    $sql_attachments = "SELECT file_name, file_path, file_type FROM referral_attachments WHERE referral_id = ?";
    if ($stmt_attachments = $conn->prepare($sql_attachments)) {
        $stmt_attachments->bind_param("i", $referral_id);
        $stmt_attachments->execute();
        $result_attachments = $stmt_attachments->get_result();
        while ($row = $result_attachments->fetch_assoc()) {
            $attachments[] = $row;
        }
        $stmt_attachments->close();
    } else {
        $error_message .= " Error fetching attachments: " . $conn->error;
    }

} else {
    $error_message = "No referral ID provided.";
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Referral Details - #<?php echo htmlspecialchars($referral_id); ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Inter', sans-serif;
            background-color: #f0f2f5;
            line-height: 1.6;
            color: #333;
        }
        .container {
            max-width: 800px;
            margin: 20px auto;
            background-color: #fff;
            padding: 30px;
            border-radius: 8px;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.1);
        }
        @media print {
            body {
                background-color: #fff;
            }
            .container {
                box-shadow: none;
                margin: 0;
                padding: 0;
            }
            .print-button {
                display: none;
            }
            .no-print-back-button { /* New class to hide back button on print */
                display: none;
            }
            /* Adjust page breaks for printing */
            .signature-section {
                page-break-before: always; /* Start signatures on a new page if needed */
            }
        }
        .signature-line {
            border-bottom: 1px solid #ccc;
            margin-top: 2rem;
            margin-bottom: 0.5rem;
            width: 70%; /* Adjust width as needed */
        }
    </style>
</head>
<body class="bg-gray-100">
    <div class="container">
        <div class="flex justify-between items-center mb-8">
            <h1 class="text-3xl font-bold text-blue-800">Medical Referral</h1>
            <div class="no-print">
                <button onclick="window.print()" class="print-button bg-blue-600 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded-lg shadow-md transition duration-200">
                    Print Referral
                </button>
                <!-- Back button, visible only when not printing -->
                <a href="<?php echo ($_SESSION['role'] == 'doctor') ? 'doctor_dashboard.php' : 'manage_referrals.php'; ?>" class="no-print-back-button bg-gray-300 hover:bg-gray-400 text-gray-800 font-bold py-2 px-4 rounded-lg ml-2">
                    Back
                </a>
            </div>
        </div>

        <?php if ($referral_data): ?>
            <div class="mb-8 p-6 bg-blue-50 border border-blue-200 rounded-lg">
                <h2 class="text-xl font-bold text-blue-700 mb-4">Referral Information</h2>
                <p><strong>Referral ID:</strong> <?php echo htmlspecialchars($referral_data['id']); ?></p>
                <p><strong>Date Sent:</strong> <?php echo htmlspecialchars(date('Y-m-d H:i A', strtotime($referral_data['sent_at']))); ?></p>
                <p><strong>Status:</strong> <span class="font-semibold text-green-600"><?php echo htmlspecialchars(ucfirst($referral_data['status'])); ?></span></p>
            </div>

            <div class="mb-8 grid grid-cols-1 md:grid-cols-2 gap-6">
                <div class="p-6 bg-gray-50 border border-gray-200 rounded-lg">
                    <h2 class="text-xl font-bold text-gray-800 mb-4">Referring Doctor</h2>
                    <p><strong>Name:</strong> <?php echo htmlspecialchars($referral_data['referring_doctor_name']); ?></p>
                    <p><strong>Specialization:</strong> <?php echo htmlspecialchars($referral_data['referring_doctor_specialization']); ?></p>
                    <p><strong>Phone:</strong> <?php echo htmlspecialchars($referral_data['referring_doctor_phone']); ?></p>
                    <p><strong>Clinic:</strong> <?php echo htmlspecialchars($referral_data['referring_doctor_clinic']); ?></p>
                </div>

                <div class="p-6 bg-gray-50 border border-gray-200 rounded-lg">
                    <h2 class="text-xl font-bold text-gray-800 mb-4">Referred To</h2>
                    <?php if ($referral_data['referred_to_doctor_name']): ?>
                        <p><strong>Doctor:</strong> <?php echo htmlspecialchars($referral_data['referred_to_doctor_name']); ?></p>
                        <p><strong>Specialization:</strong> <?php echo htmlspecialchars($referral_data['referred_to_doctor_specialization']); ?></p>
                    <?php else: ?>
                        <p><strong>External Hospital:</strong> <?php echo htmlspecialchars($referral_data['external_hospital_name']); ?></p>
                        <p><strong>Address:</strong> <?php echo htmlspecialchars($referral_data['external_hospital_address']); ?></p>
                    <?php endif; ?>
                </div>
            </div>

            <div class="mb-8 p-6 bg-gray-50 border border-gray-200 rounded-lg">
                <h2 class="text-xl font-bold text-gray-800 mb-4">Patient Information</h2>
                <p><strong>Name:</strong> <?php echo htmlspecialchars($referral_data['patient_name']); ?></p>
                <p><strong>Date of Birth:</strong> <?php echo htmlspecialchars($referral_data['patient_dob']); ?></p>
                <p><strong>Gender:</strong> <?php echo htmlspecialchars($referral_data['patient_gender']); ?></p>
                <p><strong>Contact:</strong> <?php echo htmlspecialchars($referral_data['patient_phone']); ?></p>
            </div>

            <div class="mb-8">
                <p class="font-semibold text-lg text-gray-800 mb-2">Reason for Referral:</p>
                <p class="border p-4 rounded-lg bg-gray-50 text-gray-700">
                    <?php echo nl2br(htmlspecialchars($referral_data['referral_reason'])); ?>
                </p>
            </div>

            <?php if (!empty($attachments)): ?>
                <div class="mb-8">
                    <p class="font-semibold text-lg text-gray-800 mb-2">Attached Media:</p>
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                        <?php foreach ($attachments as $attachment): ?>
                            <div class="border p-2 rounded-lg bg-gray-50 text-center">
                                <?php if (strpos($attachment['file_type'], 'image/') === 0): ?>
                                    <img src="<?php echo htmlspecialchars($attachment['file_path']); ?>" alt="<?php echo htmlspecialchars($attachment['file_name']); ?>" class="max-w-full h-auto rounded-md mb-2">
                                <?php else: ?>
                                    <div class="flex items-center justify-center h-24 bg-gray-200 rounded-md mb-2">
                                        <svg class="w-10 h-10 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 13h6m-3-3v6m5 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                                    </div>
                                <?php endif; ?>
                                <p class="text-sm text-gray-700 break-words"><?php echo htmlspecialchars($attachment['file_name']); ?></p>
                                <a href="<?php echo htmlspecialchars($attachment['file_path']); ?>" target="_blank" class="text-blue-600 hover:underline text-xs">View File</a>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>

            <p class="text-gray-700">
                Thank you for your attention to this patient. Please do not hesitate to contact me if you require any further information.
            </p>

            <!-- Signature Section -->
            <div class="signature-section mt-12 pt-8 border-t border-gray-200 grid grid-cols-1 md:grid-cols-3 gap-8">
                <div class="text-center">
                    <div class="signature-line mx-auto"></div>
                    <p class="font-semibold text-gray-800">Referring Doctor's Signature</p>
                    <p class="text-sm text-gray-600">(<?php echo htmlspecialchars($referral_data['referring_doctor_name']); ?>)</p>
                </div>
                <div class="text-center">
                    <div class="signature-line mx-auto"></div>
                    <p class="font-semibold text-gray-800">Patient's Signature</p>
                    <p class="text-sm text-gray-600">(<?php echo htmlspecialchars($referral_data['patient_name']); ?>)</p>
                </div>
                <div class="text-center">
                    <div class="signature-line mx-auto"></div>
                    <p class="font-semibold text-gray-800">Administrator's Signature</p>
                    <p class="text-sm text-gray-600">(TeleMed Admin)</p>
                </div>
            </div>

            <div class="mt-10 text-right">
                <p class="font-semibold text-gray-800">Sincerely,</p>
                <p class="mt-1"><?php echo htmlspecialchars($referral_data['referring_doctor_name']); ?></p>
                <p><?php echo htmlspecialchars($referral_data['referring_doctor_specialization']); ?></p>
            </div>
        <?php else: ?>
            <div class="text-center py-20 text-gray-600">
                <p class="text-xl">Error: Could not load referral details.</p>
                <p class="mt-4"><?php echo htmlspecialchars($error_message); ?></p>
                <a href="<?php echo $_SESSION['role'] == 'doctor' ? 'doctor_dashboard.php' : 'admin_dashboard.php'; ?>" class="mt-6 inline-block bg-blue-600 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded-lg transition duration-200">
                    Go Back to Dashboard
                </a>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>
