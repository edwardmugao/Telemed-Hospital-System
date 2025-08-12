<?php
// frontdesk_manage_patients.php

require_once 'config.php';

// Ensure the user is logged in and is a 'frontdesk' user
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'frontdesk') {
    header("location: login.php");
    exit();
}

$patients = [];
$message = '';
$error_message = '';

// Handle patient profile update (if submitted from an edit form)
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['action']) && $_POST['action'] === 'update_patient') {
    $patient_id_to_update = $_POST['patient_id'] ?? 0;
    $full_name = trim($_POST['full_name'] ?? '');
    $date_of_birth = trim($_POST['date_of_birth'] ?? '');
    $gender = trim($_POST['gender'] ?? '');
    $phone_number = trim($_POST['phone_number'] ?? '');
    $address = trim($_POST['address'] ?? '');

    if ($patient_id_to_update > 0 && !empty($full_name) && !empty($date_of_birth) && !empty($gender) && !empty($phone_number)) {
        $conn->begin_transaction();
        try {
            // Update users table (full_name might be here too)
            $sql_update_user = "UPDATE users SET full_name = ? WHERE id = ?";
            if ($stmt_user = $conn->prepare($sql_update_user)) {
                $stmt_user->bind_param("si", $full_name, $patient_id_to_update);
                if (!$stmt_user->execute()) {
                    throw new Exception("Error updating user full name: " . $stmt_user->error);
                }
                $stmt_user->close();
            } else {
                throw new Exception("Error preparing user update statement: " . $conn->error);
            }

            // Update patients_profile table
            $sql_update_profile = "UPDATE patients_profile SET full_name = ?, date_of_birth = ?, gender = ?, phone_number = ?, address = ? WHERE user_id = ?";
            if ($stmt_profile = $conn->prepare($sql_update_profile)) {
                $stmt_profile->bind_param("sssssi", $full_name, $date_of_birth, $gender, $phone_number, $address, $patient_id_to_update);
                if (!$stmt_profile->execute()) {
                    throw new Exception("Error updating patient profile: " . $stmt_profile->error);
                }
                $stmt_profile->close();
            } else {
                throw new Exception("Error preparing patient profile update statement: " . $conn->error);
            }

            $conn->commit();
            $message = "Patient profile updated successfully!";
        } catch (Exception $e) {
            $conn->rollback();
            $error_message = "Failed to update patient profile: " . $e->getMessage();
        }
    } else {
        $error_message = "Invalid input for patient update.";
    }
}


// Fetch all patients from the database
$sql_patients = "SELECT u.id AS user_id, u.username, u.email, u.full_name,
                         pp.date_of_birth, pp.gender, pp.phone_number, pp.address
                  FROM users u
                  JOIN patients_profile pp ON u.id = pp.user_id
                  WHERE u.role = 'patient'
                  ORDER BY u.full_name ASC";

if ($stmt_patients = $conn->prepare($sql_patients)) {
    $stmt_patients->execute();
    $result_patients = $stmt_patients->get_result();
    while ($row = $result_patients->fetch_assoc()) {
        $patients[] = $row;
    }
    $stmt_patients->close();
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
    <title>Manage Patients - Front Desk</title>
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
            <h1 class="text-2xl font-bold text-gray-800">Manage Patients</h1>
            <a href="frontdesk_dashboard.php" class="text-blue-600 hover:underline">Back to Dashboard</a>
        </div>
    </header>

    <main class="flex-grow flex flex-col items-center p-4">
        <div class="bg-white p-8 rounded-lg shadow-xl w-full max-w-6xl">
            <h2 class="text-3xl font-bold text-center text-gray-800 mb-6">Registered Patients</h2>

            <?php if (!empty($message)): ?>
                <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded relative mb-4" role="alert">
                    <strong class="font-bold">Success!</strong>
                    <span class="block sm:inline"><?php echo $message; ?></span>
                </div>
            <?php endif; ?>
            <?php if (!empty($error_message)): ?>
                <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded relative mb-4" role="alert">
                    <strong class="font-bold">Error!</strong>
                    <span class="block sm:inline"><?php echo $error_message; ?></span>
                </div>
            <?php endif; ?>

            <?php if (empty($patients)): ?>
                <div class="text-center py-10 text-gray-600">
                    <p class="text-xl">No patients registered yet.</p>
                    <a href="frontdesk_register_patient.php" class="mt-4 inline-block bg-blue-600 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded-lg transition duration-200">
                        Register New Patient
                    </a>
                </div>
            <?php else: ?>
                <div class="overflow-x-auto">
                    <table class="min-w-full bg-white border border-gray-200 rounded-lg">
                        <thead>
                            <tr class="bg-gray-100 text-left text-gray-600 uppercase text-sm leading-normal">
                                <th class="py-3 px-6">ID</th>
                                <th class="py-3 px-6">Full Name</th>
                                <th class="py-3 px-6">Username</th>
                                <th class="py-3 px-6">Email</th>
                                <th class="py-3 px-6">Phone</th>
                                <th class="py-3 px-6">Gender</th>
                                <th class="py-3 px-6">DOB</th>
                                <th class="py-3 px-6 text-center">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="text-gray-700 text-sm font-light">
                            <?php foreach ($patients as $patient): ?>
                                <tr class="border-b border-gray-200 hover:bg-gray-50">
                                    <td class="py-3 px-6 text-left"><?php echo htmlspecialchars($patient['user_id']); ?></td>
                                    <td class="py-3 px-6 text-left whitespace-nowrap"><?php echo htmlspecialchars($patient['full_name']); ?></td>
                                    <td class="py-3 px-6 text-left"><?php echo htmlspecialchars($patient['username']); ?></td>
                                    <td class="py-3 px-6 text-left"><?php echo htmlspecialchars($patient['email']); ?></td>
                                    <td class="py-3 px-6 text-left"><?php echo htmlspecialchars($patient['phone_number']); ?></td>
                                    <td class="py-3 px-6 text-left"><?php echo htmlspecialchars($patient['gender']); ?></td>
                                    <td class="py-3 px-6 text-left"><?php echo htmlspecialchars($patient['date_of_birth']); ?></td>
                                    <td class="py-3 px-6 text-center">
                                        <a href="frontdesk_edit_patient.php?id=<?php echo htmlspecialchars($patient['user_id']); ?>" class="text-blue-600 hover:text-blue-800 mr-3">Edit</a>
                                        <!-- Add delete functionality if desired, with a confirmation modal -->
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
