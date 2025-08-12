<?php
// add_doctor.php

require_once 'config.php';

// Ensure the user is logged in and is an 'admin'
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("location: login.php");
    exit();
}

$message = '';
$error = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Collect and sanitize form data
    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $full_name = trim($_POST['full_name'] ?? '');
    $specialization = trim($_POST['specialization'] ?? '');
    $license_number = trim($_POST['license_number'] ?? '');
    $phone_number = trim($_POST['phone_number'] ?? '');
    $bio = trim($_POST['bio'] ?? '');
    $clinic_address = trim($_POST['clinic_address'] ?? '');

    // Basic validation
    if (empty($username) || empty($email) || empty($password) || empty($full_name) || empty($specialization)) {
        $error = "Username, Email, Password, Full Name, and Specialization are required.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Invalid email format.";
    } elseif (strlen($password) < 6) {
        $error = "Password must be at least 6 characters long.";
    } else {
        // Start a transaction for atomicity (either both inserts succeed or both fail)
        $conn->begin_transaction();
        try {
            // 1. Insert into 'users' table
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            $user_role = 'doctor';
            $sql_user = "INSERT INTO users (username, email, password, role) VALUES (?, ?, ?, ?)";
            if ($stmt_user = $conn->prepare($sql_user)) {
                $stmt_user->bind_param("ssss", $username, $email, $hashed_password, $user_role);
                if (!$stmt_user->execute()) {
                    throw new Exception("Error adding user: " . $stmt_user->error);
                }
                $new_user_id = $conn->insert_id; // Get the ID of the newly inserted user
                $stmt_user->close();
            } else {
                throw new Exception("Error preparing user insert statement: " . $conn->error);
            }

            // 2. Insert into 'doctors_profile' table
            $sql_profile = "INSERT INTO doctors_profile (user_id, full_name, specialization, license_number, phone_number, bio, clinic_address) VALUES (?, ?, ?, ?, ?, ?, ?)";
            if ($stmt_profile = $conn->prepare($sql_profile)) {
                $stmt_profile->bind_param("issssss", $new_user_id, $full_name, $specialization, $license_number, $phone_number, $bio, $clinic_address);
                if (!$stmt_profile->execute()) {
                    throw new Exception("Error adding doctor profile: " . $stmt_profile->error);
                }
                $stmt_profile->close();
            } else {
                throw new Exception("Error preparing doctor profile insert statement: " . $conn->error);
            }

            // If all queries successful, commit the transaction
            $conn->commit();
            $message = "Doctor '{$full_name}' added successfully!";
            // Clear form fields
            $_POST = array();

        } catch (Exception $e) {
            // Rollback transaction on any error
            $conn->rollback();
            $error = "Failed to add doctor: " . $e->getMessage();
            // Check for duplicate entry error (e.g., unique username/email/license_number)
            if ($conn->errno == 1062) {
                $error = "Failed to add doctor: Username, Email, or License Number might already exist.";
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
    <title>Add Doctor - Admin Panel</title>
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
            <h1 class="text-2xl font-bold text-gray-800">Add New Doctor</h1>
            <a href="admin_dashboard.php" class="text-blue-600 hover:underline">Back to Dashboard</a>
        </div>
    </header>

    <main class="flex-grow flex items-center justify-center p-4">
        <div class="bg-white p-8 rounded-lg shadow-xl w-full max-w-2xl">
            <h2 class="text-3xl font-bold text-center text-indigo-700 mb-6">Add New Doctor to System</h2>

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

            <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="post" class="space-y-4">
                <h3 class="text-xl font-semibold text-gray-800 mb-2">Login Credentials</h3>
                <div>
                    <label for="username" class="block text-gray-700 text-sm font-semibold mb-2">Username:</label>
                    <input type="text" id="username" name="username" required
                           value="<?php echo htmlspecialchars($_POST['username'] ?? ''); ?>"
                           class="shadow-sm appearance-none border rounded-lg w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>
                <div>
                    <label for="email" class="block text-gray-700 text-sm font-semibold mb-2">Email:</label>
                    <input type="email" id="email" name="email" required
                           value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>"
                           class="shadow-sm appearance-none border rounded-lg w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>
                <div>
                    <label for="password" class="block text-gray-700 text-sm font-semibold mb-2">Password:</label>
                    <input type="password" id="password" name="password" required
                           class="shadow-sm appearance-none border rounded-lg w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>

                <h3 class="text-xl font-semibold text-gray-800 mt-6 mb-2">Doctor Profile Details</h3>
                <div>
                    <label for="full_name" class="block text-gray-700 text-sm font-semibold mb-2">Full Name:</label>
                    <input type="text" id="full_name" name="full_name" required
                           value="<?php echo htmlspecialchars($_POST['full_name'] ?? ''); ?>"
                           class="shadow-sm appearance-none border rounded-lg w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>
                <div>
                    <label for="specialization" class="block text-gray-700 text-sm font-semibold mb-2">Specialization:</label>
                    <select id="specialization" name="specialization" required
                            class="shadow-sm appearance-none border rounded-lg w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <option value="">-- Select Specialization --</option>
                        <?php
                        // Hardcoded list of common specializations (can be fetched from DB if needed)
                        $specializations = ['General Practice', 'Pediatrics', 'Dermatology', 'Cardiology', 'Neurology', 'Orthopedics', 'Ophthalmology', 'Psychiatry', 'Oncology', 'Gastroenterology', 'Endocrinology', 'Urology', 'Pulmonology', 'Nephrology'];
                        foreach ($specializations as $spec) {
                            echo '<option value="' . htmlspecialchars($spec) . '" ' . ((isset($_POST['specialization']) && $_POST['specialization'] == $spec) ? 'selected' : '') . '>' . htmlspecialchars($spec) . '</option>';
                        }
                        ?>
                    </select>
                </div>
                <div>
                    <label for="license_number" class="block text-gray-700 text-sm font-semibold mb-2">License Number:</label>
                    <input type="text" id="license_number" name="license_number"
                           value="<?php echo htmlspecialchars($_POST['license_number'] ?? ''); ?>"
                           class="shadow-sm appearance-none border rounded-lg w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>
                <div>
                    <label for="phone_number" class="block text-gray-700 text-sm font-semibold mb-2">Phone Number:</label>
                    <input type="text" id="phone_number" name="phone_number"
                           value="<?php echo htmlspecialchars($_POST['phone_number'] ?? ''); ?>"
                           class="shadow-sm appearance-none border rounded-lg w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>
                <div>
                    <label for="bio" class="block text-gray-700 text-sm font-semibold mb-2">Biography:</label>
                    <textarea id="bio" name="bio" rows="4"
                              class="shadow-sm appearance-none border rounded-lg w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:ring-2 focus:ring-blue-500"><?php echo htmlspecialchars($_POST['bio'] ?? ''); ?></textarea>
                </div>
                <div>
                    <label for="clinic_address" class="block text-gray-700 text-sm font-semibold mb-2">Clinic Address:</label>
                    <textarea id="clinic_address" name="clinic_address" rows="3"
                              class="shadow-sm appearance-none border rounded-lg w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:ring-2 focus:ring-blue-500"><?php echo htmlspecialchars($_POST['clinic_address'] ?? ''); ?></textarea>
                </div>

                <button type="submit"
                        class="w-full bg-indigo-600 hover:bg-indigo-700 text-white font-bold py-2 px-4 rounded-lg focus:outline-none focus:shadow-outline transition duration-200 ease-in-out transform hover:scale-105">
                    Add Doctor
                </button>
            </form>
        </div>
    </main>

    <footer class="bg-gray-800 text-gray-300 py-4 text-center text-sm">
        &copy; <?php echo date("Y"); ?> TeleMed. All rights reserved.
    </footer>
</body>
</html>
