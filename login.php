<?php

require_once 'config.php';

// Initialize error variable
$error = "";

// Check if the form was submitted using POST method
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Retrieve and trim user input
    $username_or_email = trim($_POST['username_or_email']);
    $password = $_POST['password'];

    // Basic server-side validation for empty fields
    if (empty($username_or_email) || empty($password)) {
        $error = "Please enter your username/email and password.";
    } else {
        // Prepare a SQL SELECT statement to fetch user details.
        // We look for either username or email match.
        // Using prepared statements prevents SQL injection attacks.
        $sql = "SELECT id, username, password, role FROM users WHERE username = ? OR email = ?";

        if ($stmt = $conn->prepare($sql)) {
            // Bind parameters to the prepared statement. 'ss' means two string parameters.
            $stmt->bind_param("ss", $username_or_email, $username_or_email);

            // Execute the prepared statement
            $stmt->execute();

            // Store the result to check the number of rows
            $stmt->store_result();

            // Check if exactly one user was found
            if ($stmt->num_rows == 1) {
                // Bind result variables
                $stmt->bind_result($id, $username, $hashed_password, $role);

                // Fetch the results
                $stmt->fetch();

                // Verify the submitted password against the hashed password from the database
                if (password_verify($password, $hashed_password)) {
                    // Password is correct, set session variables
                    $_SESSION['user_id'] = $id;
                    $_SESSION['username'] = $username;
                    $_SESSION['role'] = $role;

                    // Redirect to the loading dashboard page
                    header("location: loading_dashboard.php");
                    exit(); // Always call exit() after header redirection
                } else {
                    // Invalid password
                    $error = "Invalid username/email or password.";
                }
            } else {
                // No user found with that username/email
                $error = "Invalid username/email or password.";
            }
            // Close the statement
            $stmt->close();
        } else {
            // Error in preparing the SQL statement
            $error = "Database error: Could not prepare statement. " . $conn->error;
        }
    }
}
// Close the database connection at the end of the script
$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Telemedicine App</title>
    <!-- Tailwind CSS CDN for quick styling -->
    <script src="https://cdn.tailwindcss.com"></script>
    <!-- Google Font for better aesthetics -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Inter', sans-serif;
            background-color:rgb(118, 160, 223);
        }
    </style>
</head>
<body class="flex items-center justify-center min-h-screen bg-gray-100">
    <div class="bg-white p-8 rounded-lg shadow-xl w-full max-w-md">
        <h2 class="text-3xl font-bold text-center text-gray-800 mb-6">Welcome to TeleMed</h2>
        <?php if (isset($error) && !empty($error)): ?>
            <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded relative mb-4" role="alert">
                <strong class="font-bold">Error!</strong>
                <span class="block sm:inline"><?php echo $error; ?></span>
            </div>
        <?php endif; ?>
        <?php if (isset($_GET['registration_success']) && $_GET['registration_success'] == 'true'): ?>
            <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded relative mb-4" role="alert">
                <strong class="font-bold">Success!</strong>
                <span class="block sm:inline">Registration successful! Please log in.</span>
            </div>
        <?php endif; ?>
        <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="post" class="space-y-4">
            <div>
                <label for="username_or_email" class="block text-gray-700 text-sm font-semibold mb-2">Username or Email:</label>
                <input type="text" id="username_or_email" name="username_or_email" required
                       class="shadow-sm appearance-none border rounded-lg w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent">
            </div>
            <div>
                <label for="password" class="block text-gray-700 text-sm font-semibold mb-2">Password:</label>
                <input type="password" id="password" name="password" required
                       class="shadow-sm appearance-none border rounded-lg w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent">
            </div>
            <button type="submit"
                    class="w-full bg-blue-600 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded-lg focus:outline-none focus:shadow-outline transition duration-200 ease-in-out transform hover:scale-105">
                Login
            </button>
        </form>
        <p class="mt-6 text-center text-gray-600 text-sm">
           Registrations are made by the Admin, Thankyou !!!
        </p>
    </div>
</body>
</html>
