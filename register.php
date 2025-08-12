<?php
// Start session safely
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once 'config.php';

// Initialize variables
$error = "";
$available_specializations = [];

// Fetch distinct specializations from the DB
$sql_specializations = "SELECT name FROM specializations ORDER BY name ASC";
if ($stmt_spec = $conn->prepare($sql_specializations)) {
    $stmt_spec->execute();
    $result_spec = $stmt_spec->get_result();
    while ($row_spec = $result_spec->fetch_assoc()) {
        $available_specializations[] = $row_spec['name'];
    }
    $stmt_spec->close();
} else {
    $error = "Error fetching specializations: " . $conn->error;
    $_SESSION['registration_error_message'] = $error;
}

// Handle form submission
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    // Retrieve and sanitize inputs
    $username       = trim($_POST['username'] ?? '');
    $email          = trim($_POST['email'] ?? '');
    $password       = $_POST['password'] ?? '';
    $role           = $_POST['role'] ?? '';
    $full_name      = trim($_POST['full_name'] ?? '');
    $specialization = ($role === 'doctor') ? trim($_POST['specialization'] ?? '') : null;

    // Validation
    if (empty($username) || empty($email) || empty($password) || empty($role) || empty($full_name)) {
        $error = "All fields (Username, Email, Password, Full Name, Role) are required.";
    } elseif ($role === 'doctor' && empty($specialization)) {
        $error = "Specialization is required for doctors.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Invalid email format.";
    } elseif (strlen($password) < 6) {
        $error = "Password must be at least 6 characters long.";
    }

    // If validation passed
    if (empty($error)) {
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        $conn->begin_transaction();

        try {
            // Insert into users table
            $sql_user = "INSERT INTO users (username, email, password, full_name, role) VALUES (?, ?, ?, ?, ?)";
            $stmt_user = $conn->prepare($sql_user);
            if (!$stmt_user) {
                throw new Exception("Error preparing user insert: " . $conn->error);
            }

            $stmt_user->bind_param("sssss", $username, $email, $hashed_password, $full_name, $role);
            $stmt_user->execute();
            $new_user_id = $conn->insert_id;
            $stmt_user->close();

            // Insert into role-specific profile table
            switch ($role) {
                case 'patient':
                    $sql_profile = "INSERT INTO patients_profile (user_id, full_name) VALUES (?, ?)";
                    $stmt_profile = $conn->prepare($sql_profile);
                    $stmt_profile->bind_param("is", $new_user_id, $full_name);
                    break;

                case 'doctor':
                    $sql_profile = "INSERT INTO doctors_profile (user_id, full_name, specialization) VALUES (?, ?, ?)";
                    $stmt_profile = $conn->prepare($sql_profile);
                    $stmt_profile->bind_param("iss", $new_user_id, $full_name, $specialization);
                    break;

                case 'lab_technician':
                    $sql_profile = "INSERT INTO lab_technicians_profile (user_id, full_name) VALUES (?, ?)";
                    $stmt_profile = $conn->prepare($sql_profile);
                    $stmt_profile->bind_param("is", $new_user_id, $full_name);
                    break;

                default:
                    throw new Exception("Invalid user role selected.");
            }

            // Execute profile insertion
            if (!$stmt_profile->execute()) {
                throw new Exception("Error creating profile: " . $stmt_profile->error);
            }
            $stmt_profile->close();

            // Commit transaction
            $conn->commit();

            $_SESSION['registration_success_message'] = "User registered successfully!";
            header("Location: admin_dashboard.php");
            exit();

        } catch (Exception $e) {
            $conn->rollback();
            $_SESSION['registration_error_message'] = $e->getMessage();
            header("Location: admin_dashboard.php");
            exit();
        }
    } else {
        // Validation failed
        $_SESSION['registration_error_message'] = $error;
        header("Location: admin_dashboard.php");
        exit();
    }
}
?>
