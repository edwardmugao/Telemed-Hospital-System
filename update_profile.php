<?php
// update_profile.php

require_once 'config.php';

// Check if the user is logged in and if their role is 'patient' or 'doctor'.
// This page is designed to be generic to serve profile updates for both roles.
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], ['patient', 'doctor'])) {
    header("location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$user_role = $_SESSION['role'];
$message = ''; // Message for successful operations
$error_message = ''; // Message for errors
$profile_data = []; // This array will hold the profile data fetched from the database
$specializations = []; // Array to hold specializations for the dropdown

// --- Fetch specializations for doctors ---
if ($user_role == 'doctor') {
    $sql_specializations = "SELECT name FROM specializations ORDER BY name ASC";
    if ($stmt_spec = $conn->prepare($sql_specializations)) {
        $stmt_spec->execute();
        $result_spec = $stmt_spec->get_result();
        while ($row = $result_spec->fetch_assoc()) {
            $specializations[] = $row['name'];
        }
        $stmt_spec->close();
    } else {
        $error_message .= "Error fetching specializations: " . $conn->error . "<br>";
    }
}


// --- Fetch existing profile data ---
// Determine which table to query based on the user's role
if ($user_role == 'patient') {
    $sql = "SELECT full_name, date_of_birth, gender, phone_number, address, medical_history, allergies, current_medications
            FROM patients_profile WHERE user_id = ?";
} else { // doctor
    $sql = "SELECT full_name, specialization, license_number, phone_number, bio, clinic_address
            FROM doctors_profile WHERE user_id = ?";
}

// Prepare and execute the SQL statement to fetch existing profile data
if ($stmt = $conn->prepare($sql)) {
    $stmt->bind_param("i", $user_id); // Bind the user ID as an integer
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result->num_rows > 0) {
        // If a profile exists, fetch it
        $profile_data = $result->fetch_assoc();
    } else {
        // If no existing profile, initialize $profile_data with empty values
        // This ensures form fields don't throw errors for undefined indices
        if ($user_role == 'patient') {
            $profile_data = [
                'full_name' => '', 'date_of_birth' => '', 'gender' => '', 'phone_number' => '',
                'address' => '', 'medical_history' => '', 'allergies' => '', 'current_medications' => ''
            ];
        } else { // doctor
            $profile_data = [
                'full_name' => '', 'specialization' => '', 'license_number' => '', 'phone_number' => '',
                'bio' => '', 'clinic_address' => ''
            ];
        }
    }
    $stmt->close(); // Close the prepared statement
} else {
    $error_message .= "Error fetching profile data: " . $conn->error;
}

// --- Handle form submission for profile update ---
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if ($user_role == 'patient') {
        // Collect and trim patient-specific fields from the POST request
        $full_name = trim($_POST['full_name'] ?? '');
        $date_of_birth = trim($_POST['date_of_birth'] ?? '');
        $gender = trim($_POST['gender'] ?? '');
        $phone_number = trim($_POST['phone_number'] ?? '');
        $address = trim($_POST['address'] ?? '');
        $medical_history = trim($_POST['medical_history'] ?? '');
        $allergies = trim($_POST['allergies'] ?? '');
        $current_medications = trim($_POST['current_medications'] ?? '');

        // Check if a profile already exists for this user_id in patients_profile
        $check_sql = "SELECT COUNT(*) FROM patients_profile WHERE user_id = ?";
        $check_stmt = $conn->prepare($check_sql);
        $check_stmt->bind_param("i", $user_id);
        $check_stmt->execute();
        $check_stmt->bind_result($count);
        $check_stmt->fetch();
        $check_stmt->close();

        if ($count > 0) {
            // If profile exists, UPDATE it
            $update_sql = "UPDATE patients_profile SET full_name=?, date_of_birth=?, gender=?, phone_number=?, address=?, medical_history=?, allergies=?, current_medications=? WHERE user_id=?";
            if ($update_stmt = $conn->prepare($update_sql)) {
                $update_stmt->bind_param("ssssssssi", $full_name, $date_of_birth, $gender, $phone_number, $address, $medical_history, $allergies, $current_medications, $user_id);
                if ($update_stmt->execute()) {
                    $message = "Patient profile updated successfully!";
                    // Update the $profile_data array with the new POSTed data
                    // so the form displays the most recent changes immediately
                    $profile_data = $_POST;
                } else {
                    $error_message = "Error updating patient profile: " . $update_stmt->error;
                }
                $update_stmt->close();
            } else {
                $error_message = "Error preparing patient update statement: " . $conn->error;
            }
        } else {
            // If no profile exists, INSERT a new one
            $insert_sql = "INSERT INTO patients_profile (user_id, full_name, date_of_birth, gender, phone_number, address, medical_history, allergies, current_medications) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
            if ($insert_stmt = $conn->prepare($insert_sql)) {
                $insert_stmt->bind_param("issssssss", $user_id, $full_name, $date_of_birth, $gender, $phone_number, $address, $medical_history, $allergies, $current_medications);
                if ($insert_stmt->execute()) {
                    $message = "Patient profile created successfully!";
                    $profile_data = $_POST;
                } else {
                    $error_message = "Error creating patient profile: " . $insert_stmt->error;
                }
                $insert_stmt->close();
            } else {
                $error_message = "Error preparing patient insert statement: " . $conn->error;
            }
        }

    } else { // doctor
        // Collect and trim doctor-specific fields from the POST request
        $full_name = trim($_POST['full_name'] ?? '');
        $specialization = trim($_POST['specialization'] ?? ''); // Now comes from dropdown
        $license_number = trim($_POST['license_number'] ?? '');
        $phone_number = trim($_POST['phone_number'] ?? '');
        $bio = trim($_POST['bio'] ?? '');
        $clinic_address = trim($_POST['clinic_address'] ?? '');

        // Check if a profile already exists for this user_id in doctors_profile
        $check_sql = "SELECT COUNT(*) FROM doctors_profile WHERE user_id = ?";
        $check_stmt = $conn->prepare($check_sql);
        $check_stmt->bind_param("i", $user_id);
        $check_stmt->execute();
        $check_stmt->bind_result($count);
        $check_stmt->fetch();
        $check_stmt->close();

        if ($count > 0) {
            // If profile exists, UPDATE it
            $update_sql = "UPDATE doctors_profile SET full_name=?, specialization=?, license_number=?, phone_number=?, bio=?, clinic_address=? WHERE user_id=?";
            if ($update_stmt = $conn->prepare($update_sql)) {
                $update_stmt->bind_param("ssssssi", $full_name, $specialization, $license_number, $phone_number, $bio, $clinic_address, $user_id);
                if ($update_stmt->execute()) {
                    $message = "Doctor profile updated successfully!";
                    $profile_data = $_POST;
                } else {
                    $error_message = "Error updating doctor profile: " . $update_stmt->error;
                }
                $update_stmt->close();
            } else {
                $error_message = "Error preparing doctor update statement: " . $conn->error;
            }
        } else {
            // If no profile exists, INSERT a new one
            $insert_sql = "INSERT INTO doctors_profile (user_id, full_name, specialization, license_number, phone_number, bio, clinic_address) VALUES (?, ?, ?, ?, ?, ?, ?)";
            if ($insert_stmt = $conn->prepare($insert_sql)) {
                $insert_stmt->bind_param("issssss", $user_id, $full_name, $specialization, $license_number, $phone_number, $bio, $clinic_address);
                if ($insert_stmt->execute()) {
                    $message = "Doctor profile created successfully!";
                    $profile_data = $_POST;
                } else {
                    $error_message = "Error creating doctor profile: " . $insert_stmt->error;
                }
                $insert_stmt->close();
            } else {
                $error_message = "Error preparing doctor insert statement: " . $conn->error;
            }
        }
    }
}

$conn->close(); // Close the database connection
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Update Profile - TeleMed</title>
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
            <h1 class="text-2xl font-bold text-gray-800">Update Your Profile</h1>
            <!-- Link back to the appropriate dashboard based on user role -->
            <a href="<?php echo $user_role == 'patient' ? 'patient_dashboard.php' : 'doctor_dashboard.php'; ?>" class="text-blue-600 hover:underline">Back to Dashboard</a>
        </div>
    </header>

    <main class="flex-grow flex items-center justify-center p-4">
        <div class="bg-white p-8 rounded-lg shadow-xl w-full max-w-2xl">
            <h2 class="text-3xl font-bold text-center text-gray-800 mb-6">
                Update <?php echo ucfirst($user_role); ?> Profile
            </h2>

            <?php if (!empty($message)): ?>
                <!-- Success message display -->
                <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded relative mb-4" role="alert">
                    <strong class="font-bold">Success!</strong>
                    <span class="block sm:inline"><?php echo $message; ?></span>
                </div>
            <?php endif; ?>
            <?php if (!empty($error_message)): ?>
                <!-- Error message display -->
                <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded relative mb-4" role="alert">
                    <strong class="font-bold">Error!</strong>
                    <span class="block sm:inline"><?php echo $error_message; ?></span>
                </div>
            <?php endif; ?>

            <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="post" class="space-y-4">
                <div>
                    <label for="full_name" class="block text-gray-700 text-sm font-semibold mb-2">Full Name:</label>
                    <input type="text" id="full_name" name="full_name"
                           value="<?php echo htmlspecialchars($profile_data['full_name'] ?? ''); ?>"
                           class="shadow-sm appearance-none border rounded-lg w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>

                <?php if ($user_role == 'patient'): ?>
                    <!-- Patient-specific fields -->
                    <div>
                        <label for="date_of_birth" class="block text-gray-700 text-sm font-semibold mb-2">Date of Birth:</label>
                        <input type="date" id="date_of_birth" name="date_of_birth"
                               value="<?php echo htmlspecialchars($profile_data['date_of_birth'] ?? ''); ?>"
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
                        <label for="phone_number" class="block text-gray-700 text-sm font-semibold mb-2">Phone Number:</label>
                        <input type="text" id="phone_number" name="phone_number"
                               value="<?php echo htmlspecialchars($profile_data['phone_number'] ?? ''); ?>"
                               class="shadow-sm appearance-none border rounded-lg w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>
                    <div>
                        <label for="address" class="block text-gray-700 text-sm font-semibold mb-2">Address:</label>
                        <textarea id="address" name="address" rows="3"
                                  class="shadow-sm appearance-none border rounded-lg w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:ring-2 focus:ring-blue-500"><?php echo htmlspecialchars($profile_data['address'] ?? ''); ?></textarea>
                    </div>
                    <div>
                        <label for="medical_history" class="block text-gray-700 text-sm font-semibold mb-2">Medical History:</label>
                        <textarea id="medical_history" name="medical_history" rows="4"
                                  class="shadow-sm appearance-none border rounded-lg w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:ring-2 focus:ring-blue-500"><?php echo htmlspecialchars($profile_data['medical_history'] ?? ''); ?></textarea>
                    </div>
                    <div>
                        <label for="allergies" class="block text-gray-700 text-sm font-semibold mb-2">Allergies:</label>
                        <textarea id="allergies" name="allergies" rows="2"
                                  class="shadow-sm appearance-none border rounded-lg w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:ring-2 focus:ring-blue-500"><?php echo htmlspecialchars($profile_data['allergies'] ?? ''); ?></textarea>
                    </div>
                    <div>
                        <label for="current_medications" class="block text-gray-700 text-sm font-semibold mb-2">Current Medications:</label>
                        <textarea id="current_medications" name="current_medications" rows="2"
                                  class="shadow-sm appearance-none border rounded-lg w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:ring-2 focus:ring-blue-500"><?php echo htmlspecialchars($profile_data['current_medications'] ?? ''); ?></textarea>
                    </div>
                <?php else: // doctor-specific fields ?>
                    <div>
                        <label for="specialization" class="block text-gray-700 text-sm font-semibold mb-2">Specialization:</label>
                        <select id="specialization" name="specialization"
                                class="shadow-sm appearance-none border rounded-lg w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:ring-2 focus:ring-blue-500">
                            <option value="">Select Specialization</option>
                            <?php foreach ($specializations as $spec): ?>
                                <option value="<?php echo htmlspecialchars($spec); ?>"
                                    <?php echo (isset($profile_data['specialization']) && $profile_data['specialization'] == $spec) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($spec); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label for="license_number" class="block text-gray-700 text-sm font-semibold mb-2">License Number:</label>
                        <input type="text" id="license_number" name="license_number"
                               value="<?php echo htmlspecialchars($profile_data['license_number'] ?? ''); ?>"
                               class="shadow-sm appearance-none border rounded-lg w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>
                    <div>
                        <label for="phone_number" class="block text-gray-700 text-sm font-semibold mb-2">Phone Number:</label>
                        <input type="text" id="phone_number" name="phone_number"
                               value="<?php echo htmlspecialchars($profile_data['phone_number'] ?? ''); ?>"
                               class="shadow-sm appearance-none border rounded-lg w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>
                    <div>
                        <label for="bio" class="block text-gray-700 text-sm font-semibold mb-2">Biography:</label>
                        <textarea id="bio" name="bio" rows="4"
                                  class="shadow-sm appearance-none border rounded-lg w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:ring-2 focus:ring-blue-500"><?php echo htmlspecialchars($profile_data['bio'] ?? ''); ?></textarea>
                    </div>
                    <div>
                        <label for="clinic_address" class="block text-gray-700 text-sm font-semibold mb-2">Clinic Address:</label>
                        <textarea id="clinic_address" name="clinic_address" rows="3"
                                  class="shadow-sm appearance-none border rounded-lg w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:ring-2 focus:ring-blue-500"><?php echo htmlspecialchars($profile_data['clinic_address'] ?? ''); ?></textarea>
                    </div>
                <?php endif; ?>

                <button type="submit"
                        class="w-full bg-blue-600 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded-lg focus:outline-none focus:shadow-outline transition duration-200 ease-in-out transform hover:scale-105">
                    Update Profile
                </button>
            </form>
        </div>
    </main>

    <footer class="bg-gray-800 text-gray-300 py-4 text-center text-sm">
        &copy; <?php echo date("Y"); ?> TeleMed. All rights reserved.
    </footer>
</body>
</html>
