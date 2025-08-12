<?php
// settings.php

require_once 'config.php'; // Ensure config.php is included at the very top

// Ensure the user is logged in
if (!isset($_SESSION['user_id']) || !isset($_SESSION['role'])) {
    header("location: login.php");
    exit();
}

$current_user_id = $_SESSION['user_id'];
$current_user_role = $_SESSION['role'];
$user_data = [];
$profile_data = [];
$message = '';
$error = '';

// --- Fetch User and Profile Data ---
$sql_user = "SELECT id, username, email, full_name, role FROM users WHERE id = ?";
if ($stmt_user = $conn->prepare($sql_user)) {
    $stmt_user->bind_param("i", $current_user_id);
    $stmt_user->execute();
    $result_user = $stmt_user->get_result();
    if ($result_user->num_rows > 0) {
        $user_data = $result_user->fetch_assoc();
    } else {
        $error = "User data not found.";
    }
    $stmt_user->close();
} else {
    $error = "Database error fetching user data: " . $conn->error;
}

// Fetch role-specific profile data
if (empty($error)) {
    if ($current_user_role == 'patient') {
        $sql_profile = "SELECT date_of_birth, gender, phone_number, address FROM patients_profile WHERE user_id = ?";
    } elseif ($current_user_role == 'doctor') {
        $sql_profile = "SELECT specialization, license_number, phone_number, bio, clinic_address FROM doctors_profile WHERE user_id = ?";
    }
    // Admin and Front Desk roles don't have separate profile tables in this setup,
    // their core details are in the 'users' table.

    if (isset($sql_profile)) {
        if ($stmt_profile = $conn->prepare($sql_profile)) {
            $stmt_profile->bind_param("i", $current_user_id);
            $stmt_profile->execute();
            $result_profile = $stmt_profile->get_result();
            if ($result_profile->num_rows > 0) {
                $profile_data = $result_profile->fetch_assoc();
            }
            $stmt_profile->close();
        } else {
            $error = "Database error fetching profile data: " . $conn->error;
        }
    }
}

// Handle messages from redirection (e.g., after a successful update)
if (isset($_GET['message'])) {
    $message = htmlspecialchars($_GET['message']);
}
if (isset($_GET['error'])) {
    $error = htmlspecialchars($_GET['error']);
}

// --- Handle Profile Update Form Submission (for all roles) ---
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['action']) && $_POST['action'] == 'update_profile') {
    $new_username = trim($_POST['username'] ?? '');
    $new_email = trim($_POST['email'] ?? '');
    $new_full_name = trim($_POST['full_name'] ?? '');

    // Basic validation for common fields
    if (empty($new_username) || empty($new_email) || empty($new_full_name)) {
        $error = "Username, Email, and Full Name are required.";
    } elseif (!filter_var($new_email, FILTER_VALIDATE_EMAIL)) {
        $error = "Invalid email format.";
    } else {
        $conn->begin_transaction();
        try {
            // Update users table
            $sql_update_user = "UPDATE users SET username = ?, email = ?, full_name = ? WHERE id = ?";
            if ($stmt_update_user = $conn->prepare($sql_update_user)) {
                $stmt_update_user->bind_param("sssi", $new_username, $new_email, $new_full_name, $current_user_id);
                if (!$stmt_update_user->execute()) {
                    throw new Exception("Error updating user details: " . $stmt_update_user->error);
                }
                $stmt_update_user->close();
            } else {
                throw new Exception("Error preparing user update statement: " . $conn->error);
            }

            // Update role-specific profile table
            if ($current_user_role == 'patient') {
                $new_date_of_birth = trim($_POST['date_of_birth'] ?? '');
                $new_gender = trim($_POST['gender'] ?? '');
                $new_phone_number = trim($_POST['phone_number'] ?? '');
                $new_address = trim($_POST['address'] ?? '');

                $sql_update_profile = "UPDATE patients_profile SET date_of_birth = ?, gender = ?, phone_number = ?, address = ? WHERE user_id = ?";
                if ($stmt_update_profile = $conn->prepare($sql_update_profile)) {
                    $stmt_update_profile->bind_param("ssssi", $new_date_of_birth, $new_gender, $new_phone_number, $new_address, $current_user_id);
                    if (!$stmt_update_profile->execute()) {
                        throw new Exception("Error updating patient profile: " . $stmt_update_profile->error);
                    }
                    $stmt_update_profile->close();
                } else {
                    throw new Exception("Error preparing patient profile update statement: " . $conn->error);
                }
            } elseif ($current_user_role == 'doctor') {
                $new_specialization = trim($_POST['specialization'] ?? '');
                $new_license_number = trim($_POST['license_number'] ?? '');
                $new_phone_number = trim($_POST['phone_number'] ?? '');
                $new_bio = trim($_POST['bio'] ?? '');
                $new_clinic_address = trim($_POST['clinic_address'] ?? '');

                $sql_update_profile = "UPDATE doctors_profile SET specialization = ?, license_number = ?, phone_number = ?, bio = ?, clinic_address = ? WHERE user_id = ?";
                if ($stmt_update_profile = $conn->prepare($sql_update_profile)) {
                    $stmt_update_profile->bind_param("sssssi", $new_specialization, $new_license_number, $new_phone_number, $new_bio, $new_clinic_address, $current_user_id);
                    if (!$stmt_update_profile->execute()) {
                        throw new Exception("Error updating doctor profile: " . $stmt_update_profile->error);
                    }
                    $stmt_update_profile->close();
                } else {
                    throw new Exception("Error preparing doctor profile update statement: " . $conn->error);
                }
            }

            $conn->commit();
            $message = "Profile updated successfully!";
            // Update session variables if username or full_name changed
            $_SESSION['username'] = $new_username;
            // Redirect to self to clear POST data and show message
            header("Location: settings.php?message=" . urlencode($message));
            exit();

        } catch (Exception $e) {
            $conn->rollback();
            $error = "Failed to update profile: " . $e->getMessage();
            if ($conn->errno == 1062) { // Duplicate entry error
                $error = "Failed to update profile: Username or Email might already exist.";
            }
            header("Location: settings.php?error=" . urlencode($error));
            exit();
        }
    }
}

// --- Handle Password Change Form Submission ---
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['action']) && $_POST['action'] == 'change_password') {
    $current_password = $_POST['current_password'] ?? '';
    $new_password = $_POST['new_password'] ?? '';
    $confirm_new_password = $_POST['confirm_new_password'] ?? '';

    // Re-fetch current hashed password from DB for verification
    $sql_fetch_hash = "SELECT password FROM users WHERE id = ?";
    $hashed_password_from_db = '';
    if ($stmt_fetch_hash = $conn->prepare($sql_fetch_hash)) {
        $stmt_fetch_hash->bind_param("i", $current_user_id);
        $stmt_fetch_hash->execute();
        $stmt_fetch_hash->bind_result($hashed_password_from_db);
        $stmt_fetch_hash->fetch();
        $stmt_fetch_hash->close();
    }

    if (!password_verify($current_password, $hashed_password_from_db)) {
        $error = "Current password is incorrect.";
    } elseif (strlen($new_password) < 6) {
        $error = "New password must be at least 6 characters long.";
    } elseif ($new_password !== $confirm_new_password) {
        $error = "New password and confirmation do not match.";
    } else {
        $new_hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
        $sql_update_password = "UPDATE users SET password = ? WHERE id = ?";
        if ($stmt_update_password = $conn->prepare($sql_update_password)) {
            $stmt_update_password->bind_param("si", $new_hashed_password, $current_user_id);
            if ($stmt_update_password->execute()) {
                $message = "Password changed successfully!";
            } else {
                $error = "Error changing password: " . $stmt_update_password->error;
            }
            $stmt_update_password->close();
        } else {
            $error = "Database error: Could not prepare password update statement. " . $conn->error;
        }
    }
    header("Location: settings.php?message=" . urlencode($message) . "&error=" . urlencode($error));
    exit();
}

// --- Handle Admin Action: Add Specialization ---
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['action']) && $_POST['action'] == 'add_specialization') {
    if ($current_user_role == 'admin') {
        $new_specialization_name = trim($_POST['specialization_name'] ?? '');

        if (empty($new_specialization_name)) {
            $error = "Specialization name cannot be empty.";
        } else {
            $sql_insert_spec = "INSERT INTO specializations (name) VALUES (?)";
            if ($stmt_insert_spec = $conn->prepare($sql_insert_spec)) {
                $stmt_insert_spec->bind_param("s", $new_specialization_name);
                if ($stmt_insert_spec->execute()) {
                    $message = "Specialization '{$new_specialization_name}' added successfully!";
                } else {
                    $error = "Error adding specialization: " . $stmt_insert_spec->error;
                    if ($conn->errno == 1062) { // Duplicate entry error
                        $error = "Specialization '{$new_specialization_name}' already exists.";
                    }
                }
                $stmt_insert_spec->close();
            } else {
                $error = "Database error: Could not prepare specialization insert statement. " . $conn->error;
            }
        }
    } else {
        $error = "Unauthorized action.";
    }
    header("Location: settings.php?message=" . urlencode($message) . "&error=" . urlencode($error));
    exit();
}

// --- Handle Admin Action: Post Announcement ---
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['action']) && $_POST['action'] == 'post_announcement') {
    if ($current_user_role == 'admin') {
        $announcement_text = trim($_POST['announcement_text'] ?? '');

        if (empty($announcement_text)) {
            $error = "Announcement text cannot be empty.";
        } else {
            $conn->begin_transaction();
            try {
                // Deactivate all existing announcements
                $sql_deactivate_all = "UPDATE system_announcements SET is_active = FALSE";
                if (!$conn->query($sql_deactivate_all)) {
                    throw new Exception("Error deactivating old announcements: " . $conn->error);
                }

                // Insert the new announcement as active
                $sql_insert_announcement = "INSERT INTO system_announcements (announcement_text, posted_by_user_id, is_active) VALUES (?, ?, TRUE)";
                if ($stmt_insert_announcement = $conn->prepare($sql_insert_announcement)) {
                    $stmt_insert_announcement->bind_param("si", $announcement_text, $current_user_id);
                    if (!$stmt_insert_announcement->execute()) {
                        throw new Exception("Error posting announcement: " . $stmt_insert_announcement->error);
                    }
                    $stmt_insert_announcement->close();
                } else {
                    throw new Exception("Database error: Could not prepare announcement insert statement. " . $conn->error);
                }

                $conn->commit();
                $message = "Announcement posted successfully!";
            } catch (Exception $e) {
                $conn->rollback();
                $error = "Failed to post announcement: " . $e->getMessage();
            }
        }
    } else {
        $error = "Unauthorized action.";
    }
    header("Location: settings.php?message=" . urlencode($message) . "&error=" . urlencode($error));
    exit();
}


$conn->close();

// Determine back to dashboard link
$dashboard_link = 'index.php'; // Default fallback
if ($current_user_role == 'patient') {
    $dashboard_link = 'patient_dashboard.php';
} elseif ($current_user_role == 'doctor') {
    $dashboard_link = 'doctor_dashboard.php';
} elseif ($current_user_role == 'admin') {
    $dashboard_link = 'admin_dashboard.php';
} elseif ($current_user_role == 'frontdesk') {
    $dashboard_link = 'frontdesk_dashboard.php';
}

// Fetch distinct specializations for doctor profile dropdown and admin management
// This connection is re-established because the previous one was closed.
// In a larger application, you might use a persistent connection or a class.
$available_specializations = [];
$conn_for_spec = new mysqli($servername, $username, $password, $dbname);
if ($conn_for_spec->connect_error) {
    error_log("Connection failed for specializations: " . $conn_for_spec->connect_error);
} else {
    $sql_specializations = "SELECT name FROM specializations ORDER BY name ASC";
    if ($stmt_spec = $conn_for_spec->prepare($sql_specializations)) {
        $stmt_spec->execute();
        $result_spec = $stmt_spec->get_result();
        while ($row_spec = $result_spec->fetch_assoc()) {
            $available_specializations[] = $row_spec['name'];
        }
        $stmt_spec->close();
    }
    $conn_for_spec->close();
}

// Fetch current active announcement for display on admin settings page
$current_active_announcement = null;
$conn_for_announcement = new mysqli($servername, $username, $password, $dbname);
if ($conn_for_announcement->connect_error) {
    error_log("Connection failed for announcements: " . $conn_for_announcement->connect_error);
} else {
    $sql_active_announcement = "SELECT announcement_text, posted_at FROM system_announcements WHERE is_active = TRUE ORDER BY posted_at DESC LIMIT 1";
    if ($result_announcement = $conn_for_announcement->query($sql_active_announcement)) {
        if ($result_announcement->num_rows > 0) {
            $current_active_announcement = $result_announcement->fetch_assoc();
        }
        $result_announcement->free();
    }
    $conn_for_announcement->close();
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Settings - TeleMed</title>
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
            <h1 class="text-2xl font-bold text-gray-800">Account Settings</h1>
            <a href="<?php echo htmlspecialchars($dashboard_link); ?>" class="text-blue-600 hover:underline">Back to Dashboard</a>
        </div>
    </header>

    <main class="flex-grow flex items-center justify-center p-4">
        <div class="bg-white p-8 rounded-lg shadow-xl w-full max-w-2xl">
            <h2 class="text-3xl font-bold text-center text-purple-700 mb-6">Manage Your Profile</h2>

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

            <?php if (empty($user_data)): ?>
                <div class="text-center py-10 text-gray-600">
                    <p class="text-xl">Could not load user data.</p>
                </div>
            <?php else: ?>
                <!-- Profile Update Form -->
                <form action="settings.php" method="post" class="space-y-6 mb-10">
                    <input type="hidden" name="action" value="update_profile">

                    <h3 class="text-xl font-semibold text-gray-800 border-b pb-2 mb-4">Personal Information</h3>

                    <div>
                        <label for="full_name" class="block text-gray-700 text-sm font-semibold mb-2">Full Name:</label>
                        <input type="text" id="full_name" name="full_name" required
                               value="<?php echo htmlspecialchars($user_data['full_name'] ?? ''); ?>"
                               class="shadow-sm appearance-none border rounded-lg w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>
                    <div>
                        <label for="username" class="block text-gray-700 text-sm font-semibold mb-2">Username:</label>
                        <input type="text" id="username" name="username" required
                               value="<?php echo htmlspecialchars($user_data['username'] ?? ''); ?>"
                               class="shadow-sm appearance-none border rounded-lg w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>
                    <div>
                        <label for="email" class="block text-gray-700 text-sm font-semibold mb-2">Email:</label>
                        <input type="email" id="email" name="email" required
                               value="<?php echo htmlspecialchars($user_data['email'] ?? ''); ?>"
                               class="shadow-sm appearance-none border rounded-lg w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>

                    <?php if ($current_user_role == 'patient'): ?>
                        <h3 class="text-xl font-semibold text-gray-800 border-b pb-2 mb-4 mt-8">Patient Details</h3>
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
                    <?php elseif ($current_user_role == 'doctor'): ?>
                        <h3 class="text-xl font-semibold text-gray-800 border-b pb-2 mb-4 mt-8">Doctor Details</h3>
                        <div>
                            <label for="specialization" class="block text-gray-700 text-sm font-semibold mb-2">Specialization:</label>
                            <select id="specialization" name="specialization" required
                                    class="shadow-sm appearance-none border rounded-lg w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:ring-2 focus:ring-blue-500">
                                <option value="">-- Select Specialization --</option>
                                <?php foreach ($available_specializations as $spec): ?>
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

                <!-- Password Change Form -->
                <form action="settings.php" method="post" class="space-y-6 mt-10 p-6 border border-gray-200 rounded-lg bg-gray-50">
                    <input type="hidden" name="action" value="change_password">
                    <h3 class="text-xl font-semibold text-gray-800 border-b pb-2 mb-4">Change Password</h3>

                    <div>
                        <label for="current_password" class="block text-gray-700 text-sm font-semibold mb-2">Current Password:</label>
                        <input type="password" id="current_password" name="current_password" required
                               class="shadow-sm appearance-none border rounded-lg w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>
                    <div>
                        <label for="new_password" class="block text-gray-700 text-sm font-semibold mb-2">New Password:</label>
                        <input type="password" id="new_password" name="new_password" required
                               class="shadow-sm appearance-none border rounded-lg w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>
                    <div>
                        <label for="confirm_new_password" class="block text-gray-700 text-sm font-semibold mb-2">Confirm New Password:</label>
                        <input type="password" id="confirm_new_password" name="confirm_new_password" required
                               class="shadow-sm appearance-none border rounded-lg w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>

                    <button type="submit"
                            class="w-full bg-red-600 hover:bg-red-700 text-white font-bold py-2 px-4 rounded-lg focus:outline-none focus:shadow-outline transition duration-200 ease-in-out transform hover:scale-105">
                        Change Password
                    </button>
                </form>

                <?php if ($current_user_role == 'admin'): ?>
                    <!-- Admin Settings Section -->
                    <div class="mt-10 p-6 border border-gray-200 rounded-lg bg-blue-50">
                        <h3 class="text-xl font-bold text-blue-800 border-b pb-2 mb-4">Admin System Settings</h3>

                        <!-- Add New Specialization Form -->
                        <form action="settings.php" method="post" class="space-y-4 mb-8">
                            <input type="hidden" name="action" value="add_specialization">
                            <h4 class="text-lg font-semibold text-gray-800 mb-2">Manage Specializations</h4>
                            <div>
                                <label for="specialization_name" class="block text-gray-700 text-sm font-semibold mb-2">New Specialization Name:</label>
                                <input type="text" id="specialization_name" name="specialization_name" required
                                       class="shadow-sm appearance-none border rounded-lg w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:ring-2 focus:ring-blue-500">
                            </div>
                            <button type="submit"
                                    class="bg-indigo-600 hover:bg-indigo-700 text-white font-bold py-2 px-4 rounded-lg focus:outline-none focus:shadow-outline transition duration-200 ease-in-out transform hover:scale-105">
                                Add Specialization
                            </button>
                        </form>

                        <!-- System Announcements Form -->
                        <form action="settings.php" method="post" class="space-y-4 mb-8">
                            <input type="hidden" name="action" value="post_announcement">
                            <h4 class="text-lg font-semibold text-gray-800 mb-2">System Announcements</h4>
                            <p class="text-gray-700 text-sm mb-2">Post a new system-wide announcement. This will replace any existing active announcement.</p>
                            <div>
                                <label for="announcement_text" class="block text-gray-700 text-sm font-semibold mb-2">Announcement Text:</label>
                                <textarea id="announcement_text" name="announcement_text" rows="4" required
                                          class="shadow-sm appearance-none border rounded-lg w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:ring-2 focus:ring-blue-500 resize-none"></textarea>
                            </div>
                            <button type="submit"
                                    class="bg-purple-600 hover:bg-purple-700 text-white font-bold py-2 px-4 rounded-lg focus:outline-none focus:shadow-outline transition duration-200 ease-in-out transform hover:scale-105">
                                Post New Announcement
                            </button>
                        </form>

                        <?php if ($current_active_announcement): ?>
                            <div class="mb-8 p-4 bg-yellow-100 border border-yellow-300 rounded-lg">
                                <h4 class="text-lg font-semibold text-yellow-800 mb-2">Current Active Announcement:</h4>
                                <p class="text-yellow-700 mb-1"><?php echo htmlspecialchars($current_active_announcement['announcement_text']); ?></p>
                                <p class="text-xs text-yellow-600">Posted: <?php echo date('M d, Y H:i', strtotime($current_active_announcement['posted_at'])); ?></p>
                            </div>
                        <?php else: ?>
                            <div class="mb-8 p-4 bg-gray-100 border border-gray-300 rounded-lg text-gray-700">
                                <p>No active system announcement.</p>
                            </div>
                        <?php endif; ?>

                        <!-- Placeholder for General System Configuration -->
                        <div>
                            <h4 class="text-lg font-semibold text-gray-800 mb-2">General System Configuration</h4>
                            <p class="text-gray-700 text-sm">This area would contain settings like default appointment durations, system email settings, etc.</p>
                            <button class="mt-2 bg-gray-400 text-white font-bold py-2 px-4 rounded-lg cursor-not-allowed">
                                Configure System (Feature Placeholder)
                            </button>
                        </div>
                    </div>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </main>

    <footer class="bg-gray-800 text-gray-300 py-4 text-center text-sm">
        &copy; <?php echo date("Y"); ?> TeleMed. All rights reserved.
    </footer>
</body>
</html>
