<?php
// find_doctor.php

require_once 'config.php';

// Ensure the user is logged in and is a patient
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'patient') {
    header("location: login.php");
    exit();
}

// Get search parameters from GET request, default to empty strings
$search_query = $_GET['query'] ?? '';
$search_specialization = $_GET['specialization'] ?? '';
$doctors = []; // Array to store fetched doctor data
$error_message = ''; // Variable to store any error messages
$available_specializations = []; // Array to store distinct specializations from DB

// --- Fetch distinct specializations for the dropdown ---
$sql_specializations = "SELECT DISTINCT specialization FROM doctors_profile ORDER BY specialization ASC";
if ($stmt_spec = $conn->prepare($sql_specializations)) {
    $stmt_spec->execute();
    $result_spec = $stmt_spec->get_result();
    while ($row_spec = $result_spec->fetch_assoc()) {
        // Ensure specialization is not null before adding
        if ($row_spec['specialization'] !== null) {
            $available_specializations[] = $row_spec['specialization'];
        }
    }
    $stmt_spec->close();
} else {
    $error_message = "Error fetching specializations: " . $conn->error;
}


// Base SQL query to fetch doctor profiles
// It joins 'users' table (for role check) with 'doctors_profile' table
$sql = "SELECT u.id AS user_id, dp.full_name, dp.specialization, dp.bio, dp.average_rating, dp.total_reviews
        FROM users u
        JOIN doctors_profile dp ON u.id = dp.user_id
        WHERE u.role = 'doctor'";

$params = []; // Array to store parameters for the prepared statement
$types = '';  // String to store parameter types for bind_param

// Add conditions based on search query
if (!empty($search_query)) {
    // Search by full name, specialization, or bio using LIKE for partial matches
    $sql .= " AND (dp.full_name LIKE ? OR dp.specialization LIKE ? OR dp.bio LIKE ?)";
    $search_param = '%' . $search_query . '%'; // Add wildcards for LIKE operator
    $params[] = $search_param;
    $params[] = $search_param;
    $params[] = $search_param;
    $types .= 'sss'; // Three string parameters
}

// Add conditions based on selected specialization
if (!empty($search_specialization)) {
    $sql .= " AND dp.specialization = ?";
    $params[] = $search_specialization;
    $types .= 's'; // One string parameter
}

// Order the results by average rating (descending) and then by full name (ascending)
$sql .= " ORDER BY dp.average_rating DESC, dp.full_name ASC";

// Prepare the SQL statement
if ($stmt = $conn->prepare($sql)) {
    // If there are parameters, bind them dynamically
    if (!empty($params)) {
        // call_user_func_array is used because bind_param doesn't accept an array directly for parameters
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute(); // Execute the query
    $result = $stmt->get_result(); // Get the result set
    while ($row = $result->fetch_assoc()) {
        $doctors[] = $row; // Store each doctor's data
    }
    $stmt->close(); // Close the prepared statement
} else {
    // Record error if statement preparation fails
    $error_message = "Error fetching doctors: " . $conn->error;
}

$conn->close(); // Close the database connection
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Find a Doctor - TeleMed</title>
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
            <h1 class="text-2xl font-bold text-gray-800">Find a Doctor</h1>
            <a href="patient_dashboard.php" class="text-blue-600 hover:underline">Back to Dashboard</a>
        </div>
    </header>

    <main class="flex-grow flex flex-col items-center p-4">
        <div class="bg-white p-8 rounded-lg shadow-xl w-full max-w-4xl">
            <h2 class="text-3xl font-bold text-center text-gray-800 mb-6">Search for a Doctor</h2>

            <?php if (!empty($error_message)): ?>
                <!-- Display error message if any occurred during fetching -->
                <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded relative mb-4" role="alert">
                    <strong class="font-bold">Error!</strong>
                    <span class="block sm:inline"><?php echo $error_message; ?></span>
                </div>
            <?php endif; ?>

            <!-- Search and Filter Form -->
            <form action="find_doctor.php" method="GET" class="mb-8 flex flex-col sm:flex-row gap-4">
                <input type="text" name="query" placeholder="Search by name, specialization, or keyword..."
                       value="<?php echo htmlspecialchars($search_query); ?>"
                       class="flex-grow shadow-sm appearance-none border rounded-lg py-2 px-3 text-gray-700 focus:outline-none focus:ring-2 focus:ring-blue-500">
                <select name="specialization"
                        class="shadow-sm appearance-none border rounded-lg py-2 px-3 text-gray-700 focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <option value="">All Specializations</option>
                    <?php
                    // Dynamically populate specializations from the database
                    foreach ($available_specializations as $spec) {
                        echo '<option value="' . htmlspecialchars($spec) . '" ' . (($search_specialization == $spec) ? 'selected' : '') . '>' . htmlspecialchars($spec) . '</option>';
                    }
                    ?>
                </select>
                <button type="submit"
                        class="bg-blue-600 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded-lg transition duration-200">
                    Search
                </button>
            </form>

            <?php if (empty($doctors)): ?>
                <!-- Message displayed if no doctors are found after search/filter -->
                <div class="text-center py-10 text-gray-600">
                    <p class="text-xl">No doctors found matching your criteria.</p>
                </div>
            <?php else: ?>
                <!-- Grid to display doctor cards -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <?php foreach ($doctors as $doctor): ?>
                        <div class="bg-gray-50 p-6 rounded-lg shadow-md hover:shadow-lg transition duration-200">
                            <h3 class="text-xl font-bold text-gray-900 mb-2"><?php echo htmlspecialchars($doctor['full_name']); ?></h3>
                            <p class="text-blue-600 font-semibold mb-2"><?php echo htmlspecialchars($doctor['specialization'] ?? 'N/A'); ?></p>
                            <p class="text-gray-700 text-sm mb-3">
                                <?php
                                    // Safely handle potentially NULL bio field
                                    $bio_text = $doctor['bio'] ?? '';
                                    echo htmlspecialchars(substr($bio_text, 0, 150)) . (strlen($bio_text) > 150 ? '...' : '');
                                ?>
                            </p>
                            <div class="flex items-center text-sm text-gray-600 mb-4">
                                <!-- Star icon for rating -->
                                <svg class="w-4 h-4 text-yellow-500 mr-1" fill="currentColor" viewBox="0 0 20 20" xmlns="http://www.w3.org/2000/svg"><path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.538 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.783.57-1.838-.197-1.538-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.92 8.72c-.783-.57-.381-1.81.588-1.81h3.462a1 1 0 00.95-.69l1.07-3.292z"></path></svg>
                                <span><?php echo number_format($doctor['average_rating'], 2); ?> (<?php echo $doctor['total_reviews']; ?> reviews)</span>
                            </div>
                            <!-- Link to book an appointment with this specific doctor -->
                            <a href="book_appointment.php?doctor_id=<?php echo $doctor['user_id']; ?>"
                               class="inline-block bg-green-600 hover:bg-green-700 text-white font-bold py-2 px-4 rounded-lg transition duration-200">
                                Book Appointment
                            </a>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </main>

    <footer class="bg-gray-800 text-gray-300 py-4 text-center text-sm">
        &copy; <?php echo date("Y"); ?> TeleMed. All rights reserved.
    </footer>
</body>
</html>
