<?php
// create_referral.php

require_once 'config.php';

// Check if the user is logged in and if their role is 'doctor'.
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'doctor') {
    header("location: login.php");
    exit();
}

$referring_doctor_id = $_SESSION['user_id'];
$patients = [];
$doctors = []; // Doctors to be referred to
$message = '';
$error = '';

// Define upload directory for referral attachments
$upload_dir = 'uploads/referral_attachments/';
if (!is_dir($upload_dir)) {
    mkdir($upload_dir, 0777, true); // Create directory if it doesn't exist
}

// Fetch list of patients (for simplicity, all patients)
$sql_patients = "SELECT u.id, pp.full_name FROM users u JOIN patients_profile pp ON u.id = pp.user_id WHERE u.role = 'patient' ORDER BY pp.full_name ASC";
if ($stmt_patients = $conn->prepare($sql_patients)) {
    $stmt_patients->execute();
    $result_patients = $stmt_patients->get_result();
    while ($row = $result_patients->fetch_assoc()) {
        $patients[] = $row;
    }
    $stmt_patients->close();
} else {
    $error = "Error fetching patients: " . $conn->error;
}

// Fetch list of all doctors (excluding the referring doctor themselves) for referral
$sql_doctors = "SELECT u.id, dp.full_name, dp.specialization FROM users u JOIN doctors_profile dp ON u.id = dp.user_id WHERE u.role = 'doctor' AND u.id != ? ORDER BY dp.full_name ASC";
if ($stmt_doctors = $conn->prepare($sql_doctors)) {
    $stmt_doctors->bind_param("i", $referring_doctor_id);
    $stmt_doctors->execute();
    $result_doctors = $stmt_doctors->get_result();
    while ($row = $result_doctors->fetch_assoc()) {
        $doctors[] = $row;
    }
    $stmt_doctors->close();
} else {
    $error = "Error fetching doctors for referral: " . $conn->error;
}


// Handle referral form submission
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $patient_id = $_POST['patient_id'] ?? '';
    $referral_type = $_POST['referral_type'] ?? ''; // 'internal' or 'external'
    $referred_to_doctor_id = null;
    $external_hospital_name = null;
    $external_hospital_address = null;
    $referral_reason = trim($_POST['referral_reason'] ?? '');

    if ($referral_type == 'internal') {
        $referred_to_doctor_id = $_POST['referred_to_doctor_id'] ?? '';
        // Set to NULL if empty string to match DB schema
        $referred_to_doctor_id = empty($referred_to_doctor_id) ? NULL : (int)$referred_to_doctor_id;
    } elseif ($referral_type == 'external') {
        $external_hospital_name = trim($_POST['external_hospital_name'] ?? '');
        $external_hospital_address = trim($_POST['external_hospital_address'] ?? '');
    }

    // Basic validation
    if (empty($patient_id) || empty($referral_reason) || empty($referral_type)) {
        $error = "All required fields are missing.";
    } elseif ($referral_type == 'internal' && empty($referred_to_doctor_id)) {
        $error = "Please select a doctor for internal referral.";
    } elseif ($referral_type == 'external' && (empty($external_hospital_name) || empty($external_hospital_address))) {
        $error = "External Hospital Name and Address are required for external referral.";
    } else {
        // Insert referral into the database with 'pending' status
        // The 'sent_at' column will be automatically populated by the database due to DEFAULT CURRENT_TIMESTAMP
        $sql_insert = "INSERT INTO referrals (patient_id, referring_doctor_id, referred_to_doctor_id, external_hospital_name, external_hospital_address, referral_reason, status) VALUES (?, ?, ?, ?, ?, ?, 'pending')";
        if ($stmt_insert = $conn->prepare($sql_insert)) {
            // Use 'iissss' for patient_id (int), referring_doctor_id (int), referred_to_doctor_id (int or null),
            // external_hospital_name (string or null), external_hospital_address (string or null), referral_reason (string)
            $stmt_insert->bind_param("iissss", $patient_id, $referring_doctor_id, $referred_to_doctor_id, $external_hospital_name, $external_hospital_address, $referral_reason);
            if ($stmt_insert->execute()) {
                $referral_id = $conn->insert_id; // Get the ID of the newly inserted referral
                $message = "Referral created successfully! It is now pending admin approval.";

                // Handle file uploads
                if (isset($_FILES['attachments']) && !empty($_FILES['attachments']['name'][0])) {
                    foreach ($_FILES['attachments']['name'] as $key => $name) {
                        $file_tmp = $_FILES['attachments']['tmp_name'][$key];
                        $file_size = $_FILES['attachments']['size'][$key];
                        $file_error = $_FILES['attachments']['error'][$key];
                        $file_type = $_FILES['attachments']['type'][$key];

                        if ($file_error === 0) {
                            $file_ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
                            $allowed_ext = ['jpg', 'jpeg', 'png', 'pdf', 'doc', 'docx'];

                            if (in_array($file_ext, $allowed_ext)) {
                                if ($file_size <= 5242880) { // 5MB limit
                                    $file_new_name = uniqid('ref_') . '.' . $file_ext;
                                    $file_destination = $upload_dir . $file_new_name;

                                    if (move_uploaded_file($file_tmp, $file_destination)) {
                                        // Insert attachment info into database
                                        $sql_insert_attachment = "INSERT INTO referral_attachments (referral_id, file_name, file_path, file_type) VALUES (?, ?, ?, ?)";
                                        if ($stmt_attach = $conn->prepare($sql_insert_attachment)) {
                                            $stmt_attach->bind_param("isss", $referral_id, $name, $file_destination, $file_type);
                                            $stmt_attach->execute();
                                            $stmt_attach->close();
                                        } else {
                                            $error .= "Error preparing attachment statement for {$name}: " . $conn->error . "<br>";
                                        }
                                    } else {
                                        $error .= "Failed to upload file {$name}.<br>";
                                    }
                                } else {
                                    $error .= "File {$name} is too large (max 5MB).<br>";
                                }
                            } else {
                                $error .= "File type not allowed for {$name}. Allowed types: " . implode(', ', $allowed_ext) . ".<br>";
                            }
                        } else {
                            $error .= "Error uploading file {$name}: Code {$file_error}.<br>";
                        }
                    }
                }

                // Clear form fields after successful submission
                $_POST = array(); // Reset POST data to clear form
            } else {
                $error = "Error creating referral: " . $stmt_insert->error;
            }
            $stmt_insert->close();
        } else {
            $error = "Error preparing referral statement: " . $conn->error;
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
    <title>Create Referral - Doctor TeleMed</title>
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
            <h1 class="text-2xl font-bold text-gray-800">Create New Referral</h1>
            <a href="doctor_dashboard.php" class="text-blue-600 hover:underline">Back to Dashboard</a>
        </div>
    </header>

    <main class="flex-grow flex items-center justify-center p-4">
        <div class="bg-white p-8 rounded-lg shadow-xl w-full max-w-2xl">
            <h2 class="text-3xl font-bold text-center text-purple-700 mb-6">Refer a Patient</h2>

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

            <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="post" enctype="multipart/form-data" class="space-y-4">
                <div>
                    <label for="patient_id" class="block text-gray-700 text-sm font-semibold mb-2">Select Patient:</label>
                    <select id="patient_id" name="patient_id" required
                            class="shadow-sm appearance-none border rounded-lg w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <option value="">-- Choose a Patient --</option>
                        <?php foreach ($patients as $patient): ?>
                            <option value="<?php echo htmlspecialchars($patient['id']); ?>"
                                <?php echo (isset($_POST['patient_id']) && $_POST['patient_id'] == $patient['id']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($patient['full_name']); ?> (ID: <?php echo htmlspecialchars($patient['id']); ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div>
                    <label class="block text-gray-700 text-sm font-semibold mb-2">Referral Type:</label>
                    <div class="flex items-center space-x-4">
                        <label class="inline-flex items-center">
                            <input type="radio" name="referral_type" value="internal" class="form-radio text-blue-600"
                                   <?php echo (isset($_POST['referral_type']) && $_POST['referral_type'] == 'internal') ? 'checked' : ''; ?> onchange="toggleReferralFields()">
                            <span class="ml-2 text-gray-700">Internal Referral (to another doctor in this system)</span>
                        </label>
                        <label class="inline-flex items-center">
                            <input type="radio" name="referral_type" value="external" class="form-radio text-blue-600"
                                   <?php echo (isset($_POST['referral_type']) && $_POST['referral_type'] == 'external') ? 'checked' : ''; ?> onchange="toggleReferralFields()">
                            <span class="ml-2 text-gray-700">External Referral (to another hospital)</span>
                        </label>
                    </div>
                </div>

                <div id="internal-referral-fields" style="display: <?php echo (isset($_POST['referral_type']) && $_POST['referral_type'] == 'internal') ? 'block' : 'none'; ?>;">
                    <label for="referred_to_doctor_id" class="block text-gray-700 text-sm font-semibold mb-2">Refer To (Specific Doctor):</label>
                    <select id="referred_to_doctor_id" name="referred_to_doctor_id"
                            class="shadow-sm appearance-none border rounded-lg w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <option value="">-- Choose a Doctor --</option>
                        <?php foreach ($doctors as $doctor): ?>
                            <option value="<?php echo htmlspecialchars($doctor['id']); ?>"
                                <?php echo (isset($_POST['referred_to_doctor_id']) && $_POST['referred_to_doctor_id'] == $doctor['id']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($doctor['full_name']); ?> (<?php echo htmlspecialchars($doctor['specialization']); ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div id="external-referral-fields" style="display: <?php echo (isset($_POST['referral_type']) && $_POST['referral_type'] == 'external') ? 'block' : 'none'; ?>;">
                    <div>
                        <label for="external_hospital_name" class="block text-gray-700 text-sm font-semibold mb-2">External Hospital Name:</label>
                        <input type="text" id="external_hospital_name" name="external_hospital_name"
                               value="<?php echo htmlspecialchars($_POST['external_hospital_name'] ?? ''); ?>"
                               class="shadow-sm appearance-none border rounded-lg w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>
                    <div class="mt-4">
                        <label for="external_hospital_address" class="block text-gray-700 text-sm font-semibold mb-2">External Hospital Address:</label>
                        <textarea id="external_hospital_address" name="external_hospital_address" rows="3"
                                  class="shadow-sm appearance-none border rounded-lg w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:ring-2 focus:ring-blue-500"><?php echo htmlspecialchars($_POST['external_hospital_address'] ?? ''); ?></textarea>
                    </div>
                </div>

                <div>
                    <label for="referral_reason" class="block text-gray-700 text-sm font-semibold mb-2">Reason for Referral:</label>
                    <textarea id="referral_reason" name="referral_reason" rows="6" required
                              class="shadow-sm appearance-none border rounded-lg w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:ring-2 focus:ring-blue-500"><?php echo htmlspecialchars($_POST['referral_reason'] ?? ''); ?></textarea>
                </div>

                <div>
                    <label for="attachments" class="block text-gray-700 text-sm font-semibold mb-2">Upload Attachments (Images, PDFs, Docs):</label>
                    <input type="file" id="attachments" name="attachments[]" multiple
                           class="block w-full text-sm text-gray-500
                                  file:mr-4 file:py-2 file:px-4
                                  file:rounded-full file:border-0
                                  file:text-sm file:font-semibold
                                  file:bg-blue-50 file:text-blue-700
                                  hover:file:bg-blue-100"/>
                    <p class="text-xs text-gray-500 mt-1">Max 5MB per file. Allowed types: JPG, JPEG, PNG, PDF, DOC, DOCX.</p>
                </div>

                <button type="submit"
                        class="w-full bg-purple-600 hover:bg-purple-700 text-white font-bold py-2 px-4 rounded-lg focus:outline-none focus:shadow-outline transition duration-200 ease-in-out transform hover:scale-105">
                    Create Referral
                </button>
            </form>
        </div>
    </main>

    <footer class="bg-gray-800 text-gray-300 py-4 text-center text-sm">
        &copy; <?php echo date("Y"); ?> TeleMed. All rights reserved.
    </footer>

    <script>
        function toggleReferralFields() {
            const referralType = document.querySelector('input[name="referral_type"]:checked');
            const internalFields = document.getElementById('internal-referral-fields');
            const externalFields = document.getElementById('external-referral-fields');

            if (referralType && referralType.value === 'internal') {
                internalFields.style.display = 'block';
                externalFields.style.display = 'none';
                // Make internal doctor select required, external fields not
                document.getElementById('referred_to_doctor_id').setAttribute('required', 'required');
                document.getElementById('external_hospital_name').removeAttribute('required');
                document.getElementById('external_hospital_address').removeAttribute('required');
            } else if (referralType && referralType.value === 'external') {
                internalFields.style.display = 'none';
                externalFields.style.display = 'block';
                // Make external fields required, internal doctor select not
                document.getElementById('referred_to_doctor_id').removeAttribute('required');
                document.getElementById('external_hospital_name').setAttribute('required', 'required');
                document.getElementById('external_hospital_address').setAttribute('required', 'required');
            } else {
                internalFields.style.display = 'none';
                externalFields.style.display = 'none';
                // Neither required if no type selected
                document.getElementById('referred_to_doctor_id').removeAttribute('required');
                document.getElementById('external_hospital_name').removeAttribute('required');
                document.getElementById('external_hospital_address').removeAttribute('required');
            }
        }

        // Call on page load to set initial state
        document.addEventListener('DOMContentLoaded', toggleReferralFields);
    </script>
</body>
</html>
