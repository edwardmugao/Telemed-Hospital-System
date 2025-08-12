<?php
// edit_user.php

require_once 'config.php';

// Ensure the user is logged in and is an 'admin'
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("location: login.php");
    exit();
}

$user_id = $_GET['id'] ?? 0;
$user_data = null;
$profile_data = [];
$message = '';
$error_message = '';

// Fetch user data
if ($user_id > 0) {
    $sql_user = "SELECT u.id, u.username, u.email, u.role FROM users u WHERE u.id = ?";
    if ($stmt_user = $conn->prepare($sql_user)) {
        $stmt_user->bind_param("i", $user_id);
        $stmt_user->execute();
        $result_user = $stmt_user->get_result();
        if ($result_user->num_rows > 0) {
            $user_data = $result_user->fetch_assoc();

            // Fetch profile data based on role
            if ($user_data['role'] === 'doctor') {
                $sql_profile = "SELECT full_name, specialization, phone_number, clinic_address FROM doctors_profile WHERE user_id = ?";
            } elseif ($user_data['role'] === 'patient') {
                $sql_profile = "SELECT full_name, date_of_birth, gender, phone_number FROM patients_profile WHERE user_id = ?";
            }

            if (isset($sql_profile) && $stmt_profile = $conn->prepare($sql_profile)) {
                $stmt_profile->bind_param("i", $user_id);
                $stmt_profile->execute();
                $result_profile = $stmt_profile->get_result();
                if ($result_profile->num_rows > 0) {
                    $profile_data = $result_profile->fetch_assoc();
                }
                $stmt_profile->close();
            }
        } else {
            $error_message = "User not found.";
        }
        $stmt_user->close();
    } else {
        $error_message = "Database error: Could not prepare user fetch statement. " . $conn->error;
    }
} else {
    $error_message = "No user ID provided.";
}

// Handle form submission for updating user
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['update_user'])) {
    $new_username = trim($_POST['username'] ?? '');
    $new_email = trim($_POST['email'] ?? '');
    $new_role = trim($_POST['role'] ?? '');

    // Profile specific fields
    $new_full_name = trim($_POST['full_name'] ?? '');
    $new_specialization = trim($_POST['specialization'] ?? '');
    $new_phone_number = trim($_POST['phone_number'] ?? '');
    $new_clinic_address = trim($_POST['clinic_address'] ?? '');
    $new_date_of_birth = trim($_POST['date_of_birth'] ?? '');
    $new_gender = trim($_POST['gender'] ?? '');

    if (empty($new_username) || empty($new_email) || empty($new_role)) {
        $error_message = "Username, Email, and Role are required fields.";
    } else {
        $conn->begin_transaction();
        try {
            // Update users table
            $sql_update_user = "UPDATE users SET username = ?, email = ?, role = ? WHERE id = ?";
            if ($stmt_update_user = $conn->prepare($sql_update_user)) {
                $stmt_update_user->bind_param("sssi", $new_username, $new_email, $new_role, $user_id);
                $stmt_update_user->execute();
                $stmt_update_user->close();
            } else {
                throw new Exception("Error preparing user update statement: " . $conn->error);
            }

            // Update or insert into profile tables based on role
            if ($new_role === 'doctor') {
                $sql_profile_check = "SELECT user_id FROM doctors_profile WHERE user_id = ?";
                $stmt_profile_check = $conn->prepare($sql_profile_check);
                $stmt_profile_check->bind_param("i", $user_id);
                $stmt_profile_check->execute();
                $result_profile_check = $stmt_profile_check->get_result();

                if ($result_profile_check->num_rows > 0) {
                    // Update existing doctor profile
                    $sql_update_profile = "UPDATE doctors_profile SET full_name = ?, specialization = ?, phone_number = ?, clinic_address = ? WHERE user_id = ?";
                    $stmt_update_profile = $conn->prepare($sql_update_profile);
                    $stmt_update_profile->bind_param("ssssi", $new_full_name, $new_specialization, $new_phone_number, $new_clinic_address, $user_id);
                    $stmt_update_profile->execute();
                } else {
                    // Insert new doctor profile
                    $sql_insert_profile = "INSERT INTO doctors_profile (user_id, full_name, specialization, phone_number, clinic_address) VALUES (?, ?, ?, ?, ?)";
                    $stmt_insert_profile = $conn->prepare($sql_insert_profile);
                    $stmt_insert_profile->bind_param("issss", $user_id, $new_full_name, $new_specialization, $new_phone_number, $new_clinic_address);
                    $stmt_insert_profile->execute();
                }
                $stmt_profile_check->close();
                if (isset($stmt_update_profile)) $stmt_update_profile->close();
                if (isset($stmt_insert_profile)) $stmt_insert_profile->close();

                // If user was previously patient, delete patient profile
                if ($user_data['role'] === 'patient') {
                    $sql_delete_old_profile = "DELETE FROM patients_profile WHERE user_id = ?";
                    $stmt_delete_old_profile = $conn->prepare($sql_delete_old_profile);
                    $stmt_delete_old_profile->bind_param("i", $user_id);
                    $stmt_delete_old_profile->execute();
                    $stmt_delete_old_profile->close();
                }

            } elseif ($new_role === 'patient') {
                $sql_profile_check = "SELECT user_id FROM patients_profile WHERE user_id = ?";
                $stmt_profile_check = $conn->prepare($sql_profile_check);
                $stmt_profile_check->bind_param("i", $user_id);
                $stmt_profile_check->execute();
                $result_profile_check = $stmt_profile_check->get_result();

                if ($result_profile_check->num_rows > 0) {
                    // Update existing patient profile
                    $sql_update_profile = "UPDATE patients_profile SET full_name = ?, date_of_birth = ?, gender = ?, phone_number = ? WHERE user_id = ?";
                    $stmt_update_profile = $conn->prepare($sql_update_profile);
                    $stmt_update_profile->bind_param("ssssi", $new_full_name, $new_date_of_birth, $new_gender, $new_phone_number, $user_id);
                    $stmt_update_profile->execute();
                } else {
                    // Insert new patient profile
                    $sql_insert_profile = "INSERT INTO patients_profile (user_id, full_name, date_of_birth, gender, phone_number) VALUES (?, ?, ?, ?, ?)";
                    $stmt_insert_profile = $conn->prepare($sql_insert_profile);
                    $stmt_insert_profile->bind_param("issss", $user_id, $new_full_name, $new_date_of_birth, $new_gender, $new_phone_number);
                    $stmt_insert_profile->execute();
                }
                $stmt_profile_check->close();
                if (isset($stmt_update_profile)) $stmt_update_profile->close();
                if (isset($stmt_insert_profile)) $stmt_insert_profile->close();

                // If user was previously doctor, delete doctor profile
                if ($user_data['role'] === 'doctor') {
                    $sql_delete_old_profile = "DELETE FROM doctors_profile WHERE user_id = ?";
                    $stmt_delete_old_profile = $conn->prepare($sql_delete_old_profile);
                    $stmt_delete_old_profile->bind_param("i", $user_id);
                    $stmt_delete_old_profile->execute();
                    $stmt_delete_old_profile->close();
                }
            } else {
                // If role is admin, ensure no profile data exists for doctor/patient
                $sql_delete_doctor_profile = "DELETE FROM doctors_profile WHERE user_id = ?";
                $stmt_delete_doctor_profile = $conn->prepare($sql_delete_doctor_profile);
                $stmt_delete_doctor_profile->bind_param("i", $user_id);
                $stmt_delete_doctor_profile->execute();
                $stmt_delete_doctor_profile->close();

                $sql_delete_patient_profile = "DELETE FROM patients_profile WHERE user_id = ?";
                $stmt_delete_patient_profile = $conn->prepare($sql_delete_patient_profile);
                $stmt_delete_patient_profile->bind_param("i", $user_id);
                $stmt_delete_patient_profile->execute();
                $stmt_delete_patient_profile->close();
            }

            $conn->commit(); // Commit the transaction
            $message = "User details updated successfully!";
            // Re-fetch data to show updated values
            header("Location: edit_user.php?id=" . $user_id . "&message=" . urlencode($message));
            exit();

        } catch (Exception $e) {
            $conn->rollback(); // Rollback on error
            $error_message = "Failed to update user: " . $e->getMessage();
        }
    }
}

// Re-fetch data after potential update or if initial fetch failed
if ($user_id > 0 && empty($user_data)) {
    $sql_user = "SELECT u.id, u.username, u.email, u.role FROM users u WHERE u.id = ?";
    if ($stmt_user = $conn->prepare($sql_user)) {
        $stmt_user->bind_param("i", $user_id);
        $stmt_user->execute();
        $result_user = $stmt_user->get_result();
        if ($result_user->num_rows > 0) {
            $user_data = $result_user->fetch_assoc();

            if ($user_data['role'] === 'doctor') {
                $sql_profile = "SELECT full_name, specialization, phone_number, clinic_address FROM doctors_profile WHERE user_id = ?";
            } elseif ($user_data['role'] === 'patient') {
                $sql_profile = "SELECT full_name, date_of_birth, gender, phone_number FROM patients_profile WHERE user_id = ?";
            }

            if (isset($sql_profile) && $stmt_profile = $conn->prepare($sql_profile)) {
                $stmt_profile->bind_param("i", $user_id);
                $stmt_profile->execute();
                $result_profile = $stmt_profile->get_result();
                if ($result_profile->num_rows > 0) {
                    $profile_data = $result_profile->fetch_assoc();
                }
                $stmt_profile->close();
            }
        }
        $stmt_user->close();
    }
}

// Check for messages passed via GET after a redirect
if (isset($_GET['message'])) {
    $message = htmlspecialchars($_GET['message']);
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit User - Admin Panel</title>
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
            <h1 class="text-2xl font-bold text-gray-800">Edit User</h1>
            <a href="manage_users.php" class="text-blue-600 hover:underline">Back to Manage Users</a>
        </div>
    </header>

    <main class="flex-grow flex items-center justify-center p-4">
        <div class="bg-white p-8 rounded-lg shadow-xl w-full max-w-2xl">
            <h2 class="text-3xl font-bold text-center text-gray-800 mb-6">Edit User Details</h2>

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

            <?php if ($user_data): ?>
                <form action="edit_user.php?id=<?php echo htmlspecialchars($user_id); ?>" method="post" class="space-y-4">
                    <div>
                        <label for="username" class="block text-gray-700 text-sm font-semibold mb-2">Username:</label>
                        <input type="text" id="username" name="username" value="<?php echo htmlspecialchars($user_data['username']); ?>" required
                               class="shadow-sm appearance-none border rounded-lg w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>
                    <div>
                        <label for="email" class="block text-gray-700 text-sm font-semibold mb-2">Email:</label>
                        <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($user_data['email']); ?>" required
                               class="shadow-sm appearance-none border rounded-lg w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>
                    <div>
                        <label for="role" class="block text-gray-700 text-sm font-semibold mb-2">Role:</label>
                        <select id="role" name="role" required onchange="toggleProfileFields()"
                                class="shadow-sm appearance-none border rounded-lg w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:ring-2 focus:ring-blue-500">
                            <option value="admin" <?php echo ($user_data['role'] == 'admin') ? 'selected' : ''; ?>>Admin</option>
                            <option value="doctor" <?php echo ($user_data['role'] == 'doctor') ? 'selected' : ''; ?>>Doctor</option>
                            <option value="patient" <?php echo ($user_data['role'] == 'patient') ? 'selected' : ''; ?>>Patient</option>
                        </select>
                    </div>

                    <div id="doctor-profile-fields" style="display: <?php echo ($user_data['role'] == 'doctor') ? 'block' : 'none'; ?>;" class="space-y-4 mt-4 p-4 border rounded-lg bg-gray-50">
                        <h3 class="text-lg font-semibold text-gray-800">Doctor Profile</h3>
                        <div>
                            <label for="doctor_full_name" class="block text-gray-700 text-sm font-semibold mb-2">Full Name:</label>
                            <input type="text" id="doctor_full_name" name="full_name" value="<?php echo htmlspecialchars($profile_data['full_name'] ?? ''); ?>"
                                   class="shadow-sm appearance-none border rounded-lg w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:ring-2 focus:ring-blue-500">
                        </div>
                        <div>
                            <label for="specialization" class="block text-gray-700 text-sm font-semibold mb-2">Specialization:</label>
                            <input type="text" id="specialization" name="specialization" value="<?php echo htmlspecialchars($profile_data['specialization'] ?? ''); ?>"
                                   class="shadow-sm appearance-none border rounded-lg w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:ring-2 focus:ring-blue-500">
                        </div>
                        <div>
                            <label for="doctor_phone_number" class="block text-gray-700 text-sm font-semibold mb-2">Phone Number:</label>
                            <input type="text" id="doctor_phone_number" name="phone_number" value="<?php echo htmlspecialchars($profile_data['phone_number'] ?? ''); ?>"
                                   class="shadow-sm appearance-none border rounded-lg w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:ring-2 focus:ring-blue-500">
                        </div>
                        <div>
                            <label for="clinic_address" class="block text-gray-700 text-sm font-semibold mb-2">Clinic Address:</label>
                            <input type="text" id="clinic_address" name="clinic_address" value="<?php echo htmlspecialchars($profile_data['clinic_address'] ?? ''); ?>"
                                   class="shadow-sm appearance-none border rounded-lg w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:ring-2 focus:ring-blue-500">
                        </div>
                    </div>

                    <div id="patient-profile-fields" style="display: <?php echo ($user_data['role'] == 'patient') ? 'block' : 'none'; ?>;" class="space-y-4 mt-4 p-4 border rounded-lg bg-gray-50">
                        <h3 class="text-lg font-semibold text-gray-800">Patient Profile</h3>
                        <div>
                            <label for="patient_full_name" class="block text-gray-700 text-sm font-semibold mb-2">Full Name:</label>
                            <input type="text" id="patient_full_name" name="full_name" value="<?php echo htmlspecialchars($profile_data['full_name'] ?? ''); ?>"
                                   class="shadow-sm appearance-none border rounded-lg w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:ring-2 focus:ring-blue-500">
                        </div>
                        <div>
                            <label for="date_of_birth" class="block text-gray-700 text-sm font-semibold mb-2">Date of Birth:</label>
                            <input type="date" id="date_of_birth" name="date_of_birth" value="<?php echo htmlspecialchars($profile_data['date_of_birth'] ?? ''); ?>"
                                   class="shadow-sm appearance-none border rounded-lg w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:ring-2 focus:ring-blue-500">
                        </div>
                        <div>
                            <label for="gender" class="block text-gray-700 text-sm font-semibold mb-2">Gender:</label>
                            <select id="gender" name="gender"
                                    class="shadow-sm appearance-none border rounded-lg w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:ring-2 focus:ring-blue-500">
                                <option value="">Select Gender</option>
                                <option value="Male" <?php echo (isset($profile_data['gender']) && $profile_data['gender'] == 'Male') ? 'selected' : ''; ?>>Male</option>
                                <option value="Female" <?php echo (isset($profile_data['gender']) && $profile_data['gender'] == 'Female') ? 'selected' : ''; ?>>Female</option>
                                <option value="Other" <?php echo (isset($profile_data['gender']) && $profile_data['gender'] == 'Other') ? 'selected' : ''; ?>>Other</option>
                            </select>
                        </div>
                        <div>
                            <label for="patient_phone_number" class="block text-gray-700 text-sm font-semibold mb-2">Phone Number:</label>
                            <input type="text" id="patient_phone_number" name="phone_number" value="<?php echo htmlspecialchars($profile_data['phone_number'] ?? ''); ?>"
                                   class="shadow-sm appearance-none border rounded-lg w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:ring-2 focus:ring-blue-500">
                        </div>
                    </div>

                    <button type="submit" name="update_user"
                            class="w-full bg-blue-600 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded-lg focus:outline-none focus:shadow-outline transition duration-200 ease-in-out transform hover:scale-105">
                        Update User
                    </button>
                </form>
            <?php else: ?>
                <div class="text-center py-10 text-gray-600">
                    <p class="text-xl">User details could not be loaded.</p>
                </div>
            <?php endif; ?>
        </div>
    </main>

    <footer class="bg-gray-800 text-gray-300 py-4 text-center text-sm">
        &copy; <?php echo date("Y"); ?> TeleMed. All rights reserved.
    </footer>

    <script>
        function toggleProfileFields() {
            const roleSelect = document.getElementById('role');
            const doctorFields = document.getElementById('doctor-profile-fields');
            const patientFields = document.getElementById('patient-profile-fields');

            // Reset required attributes for all profile fields
            const allProfileInputs = doctorFields.querySelectorAll('input, select, textarea');
            allProfileInputs.forEach(input => input.removeAttribute('required'));
            const allPatientInputs = patientFields.querySelectorAll('input, select, textarea');
            allPatientInputs.forEach(input => input.removeAttribute('required'));

            if (roleSelect.value === 'doctor') {
                doctorFields.style.display = 'block';
                patientFields.style.display = 'none';
                // Make doctor fields required
                document.getElementById('doctor_full_name').setAttribute('required', 'required');
                document.getElementById('specialization').setAttribute('required', 'required');
                document.getElementById('doctor_phone_number').setAttribute('required', 'required');
                document.getElementById('clinic_address').setAttribute('required', 'required');

            } else if (roleSelect.value === 'patient') {
                doctorFields.style.display = 'none';
                patientFields.style.display = 'block';
                // Make patient fields required
                document.getElementById('patient_full_name').setAttribute('required', 'required');
                document.getElementById('date_of_birth').setAttribute('required', 'required');
                document.getElementById('gender').setAttribute('required', 'required');
                document.getElementById('patient_phone_number').setAttribute('required', 'required');
            } else {
                doctorFields.style.display = 'none';
                patientFields.style.display = 'none';
            }
        }

        // Call on page load to set initial state based on current user role
        document.addEventListener('DOMContentLoaded', toggleProfileFields);
    </script>
</body>
</html>
