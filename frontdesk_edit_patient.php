<?php
// frontdesk_edit_patient.php

require_once 'config.php';

// Ensure the user is logged in and is a 'frontdesk' user
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'frontdesk') {
    header("location: login.php");
    exit();
}

$patient_id = $_GET['id'] ?? null;
$patient_data = null;
$message = '';
$error = '';

if ($patient_id) {
    // Fetch patient data
    $sql_fetch_patient = "SELECT u.id AS user_id, u.username, u.email, u.full_name,
                                 pp.date_of_birth, pp.gender, pp.phone_number, pp.address
                          FROM users u
                          JOIN patients_profile pp ON u.id = pp.user_id
                          WHERE u.id = ? AND u.role = 'patient'";
    if ($stmt_fetch = $conn->prepare($sql_fetch_patient)) {
        $stmt_fetch->bind_param("i", $patient_id);
        $stmt_fetch->execute();
        $result_fetch = $stmt_fetch->get_result();
        if ($result_fetch->num_rows > 0) {
            $patient_data = $result_fetch->fetch_assoc();
        } else {
            $error = "Patient not found.";
        }
        $stmt_fetch->close();
    } else {
        $error = "Database error: " . $conn->error;
    }
} else {
    $error = "No patient ID provided for editing.";
}

// Handle form submission for updating patient profile
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['action']) && $_POST['action'] === 'update_patient') {
    $patient_id_to_update = $_POST['patient_id'] ?? 0;
    $full_name = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['email'] ?? ''); // Allow email update
    $username = trim($_POST['username'] ?? ''); // Allow username update
    $date_of_birth = trim($_POST['date_of_birth'] ?? '');
    $gender = trim($_POST['gender'] ?? '');
    $phone_number = trim($_POST['phone_number'] ?? '');
    $address = trim($_POST['address'] ?? '');

    if ($patient_id_to_update > 0 && !empty($full_name) && !empty($email) && !empty($username) && !empty($date_of_birth) && !empty($gender) && !empty($phone_number)) {
        $conn->begin_transaction();
        try {
            // Update users table
            $sql_update_user = "UPDATE users SET username = ?, email = ?, full_name = ? WHERE id = ?";
            if ($stmt_user = $conn->prepare($sql_update_user)) {
                $stmt_user->bind_param("sssi", $username, $email, $full_name, $patient_id_to_update);
                if (!$stmt_user->execute()) {
                    throw new Exception("Error updating user details: " . $stmt_user->error);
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
            // Re-fetch data to show updated information
            header("Location: frontdesk_edit_patient.php?id=" . $patient_id_to_update . "&message=" . urlencode($message));
            exit();

        } catch (Exception $e) {
            $conn->rollback();
            $error = "Failed to update patient profile: " . $e->getMessage();
            if ($conn->errno == 1062) { // Duplicate entry error
                $error = "Failed to update patient: Username or Email might already exist.";
            }
        }
    } else {
        $error = "All required fields must be filled for update.";
    }
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Patient - Front Desk</title>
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
            <h1 class="text-2xl font-bold text-gray-800">Edit Patient Profile</h1>
            <a href="frontdesk_manage_patients.php" class="text-blue-600 hover:underline">Back to Patients</a>
        </div>
    </header>

    <main class="flex-grow flex items-center justify-center p-4">
        <div class="bg-white p-8 rounded-lg shadow-xl w-full max-w-2xl">
            <h2 class="text-3xl font-bold text-center text-indigo-700 mb-6">Edit Patient Details</h2>

            <?php if (!empty($message) || isset($_GET['message'])): ?>
                <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded relative mb-4" role="alert">
                    <strong class="font-bold">Success!</strong>
                    <span class="block sm:inline"><?php echo htmlspecialchars($message ?? $_GET['message']); ?></span>
                </div>
            <?php endif; ?>
            <?php if (!empty($error)): ?>
                <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded relative mb-4" role="alert">
                    <strong class="font-bold">Error!</strong>
                    <span class="block sm:inline"><?php echo $error; ?></span>
                </div>
            <?php endif; ?>

            <?php if ($patient_data): ?>
                <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>?id=<?php echo htmlspecialchars($patient_id); ?>" method="post" class="space-y-4">
                    <input type="hidden" name="action" value="update_patient">
                    <input type="hidden" name="patient_id" value="<?php echo htmlspecialchars($patient_data['user_id']); ?>">

                    <h3 class="text-xl font-semibold text-gray-800 mb-2">Login Credentials</h3>
                    <div>
                        <label for="username" class="block text-gray-700 text-sm font-semibold mb-2">Username:</label>
                        <input type="text" id="username" name="username" required
                               value="<?php echo htmlspecialchars($patient_data['username']); ?>"
                               class="shadow-sm appearance-none border rounded-lg w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>
                    <div>
                        <label for="email" class="block text-gray-700 text-sm font-semibold mb-2">Email:</label>
                        <input type="email" id="email" name="email" required
                               value="<?php echo htmlspecialchars($patient_data['email']); ?>"
                               class="shadow-sm appearance-none border rounded-lg w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>
                    <!-- Password is not edited directly here for security; a separate "change password" feature would be needed -->

                    <h3 class="text-xl font-semibold text-gray-800 mt-6 mb-2">Patient Personal Details</h3>
                    <div>
                        <label for="full_name" class="block text-gray-700 text-sm font-semibold mb-2">Full Name:</label>
                        <input type="text" id="full_name" name="full_name" required
                               value="<?php echo htmlspecialchars($patient_data['full_name']); ?>"
                               class="shadow-sm appearance-none border rounded-lg w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>
                    <div>
                        <label for="date_of_birth" class="block text-gray-700 text-sm font-semibold mb-2">Date of Birth:</label>
                        <input type="date" id="date_of_birth" name="date_of_birth" required
                               value="<?php echo htmlspecialchars($patient_data['date_of_birth']); ?>"
                               class="shadow-sm appearance-none border rounded-lg w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>
                    <div>
                        <label for="gender" class="block text-gray-700 text-sm font-semibold mb-2">Gender:</label>
                        <select id="gender" name="gender" required
                                class="shadow-sm appearance-none border rounded-lg w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:ring-2 focus:ring-blue-500">
                            <option value="">Select Gender</option>
                            <option value="Male" <?php echo ($patient_data['gender'] == 'Male') ? 'selected' : ''; ?>>Male</option>
                            <option value="Female" <?php echo ($patient_data['gender'] == 'Female') ? 'selected' : ''; ?>>Female</option>
                            <option value="Other" <?php echo ($patient_data['gender'] == 'Other') ? 'selected' : ''; ?>>Other</option>
                        </select>
                    </div>
                    <div>
                        <label for="phone_number" class="block text-gray-700 text-sm font-semibold mb-2">Phone Number:</label>
                        <input type="text" id="phone_number" name="phone_number" required
                               value="<?php echo htmlspecialchars($patient_data['phone_number']); ?>"
                               class="shadow-sm appearance-none border rounded-lg w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>
                    <div>
                        <label for="address" class="block text-gray-700 text-sm font-semibold mb-2">Address:</label>
                        <textarea id="address" name="address" rows="3"
                                  class="shadow-sm appearance-none border rounded-lg w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:ring-2 focus:ring-blue-500"><?php echo htmlspecialchars($patient_data['address']); ?></textarea>
                    </div>

                    <button type="submit"
                            class="w-full bg-indigo-600 hover:bg-indigo-700 text-white font-bold py-2 px-4 rounded-lg focus:outline-none focus:shadow-outline transition duration-200 ease-in-out transform hover:scale-105">
                        Update Patient Profile
                    </button>
                </form>
            <?php else: ?>
                <div class="text-center py-10 text-gray-600">
                    <p class="text-xl">Patient not found or invalid ID.</p>
                    <a href="frontdesk_manage_patients.php" class="mt-4 inline-block bg-blue-600 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded-lg transition duration-200">
                        Back to Manage Patients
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
