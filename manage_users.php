<?php
// manage_users.php

require_once 'config.php';

// Ensure the user is logged in and is an 'admin'
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("location: login.php");
    exit();
}

$users = [];
$message = '';
$error_message = '';

// Handle Delete User action
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['action']) && $_POST['action'] === 'delete_user') {
    $user_to_delete_id = $_POST['user_id'] ?? 0;

    if ($user_to_delete_id > 0) {
        // Start a transaction for atomicity
        $conn->begin_transaction();
        try {
            // Delete from dependent tables first (if not using ON DELETE CASCADE)
            // If foreign keys are set with ON DELETE CASCADE, these might not be strictly necessary,
            // but it's good practice for clarity or if cascade is not enabled.
            $stmt_delete_doctors_profile = $conn->prepare("DELETE FROM doctors_profile WHERE user_id = ?");
            if ($stmt_delete_doctors_profile) {
                $stmt_delete_doctors_profile->bind_param("i", $user_to_delete_id);
                $stmt_delete_doctors_profile->execute();
                $stmt_delete_doctors_profile->close();
            }

            $stmt_delete_patients_profile = $conn->prepare("DELETE FROM patients_profile WHERE user_id = ?");
            if ($stmt_delete_patients_profile) {
                $stmt_delete_patients_profile->bind_param("i", $user_to_delete_id);
                $stmt_delete_patients_profile->execute();
                $stmt_delete_patients_profile->close();
            }

            // Delete user from the main users table
            $stmt_delete_user = $conn->prepare("DELETE FROM users WHERE id = ?");
            if ($stmt_delete_user) {
                $stmt_delete_user->bind_param("i", $user_to_delete_id);
                if ($stmt_delete_user->execute()) {
                    $message = "User deleted successfully!";
                    $conn->commit(); // Commit the transaction
                } else {
                    throw new Exception("Error deleting user: " . $stmt_delete_user->error);
                }
                $stmt_delete_user->close();
            } else {
                throw new Exception("Error preparing delete user statement: " . $conn->error);
            }
        } catch (Exception $e) {
            $conn->rollback(); // Rollback on error
            $error_message = "Failed to delete user: " . $e->getMessage();
        }
    } else {
        $error_message = "Invalid user ID for deletion.";
    }
}


// Fetch all users from the database
// Updated to directly fetch full_name from the 'users' table
$sql_users = "SELECT u.id, u.username, u.email, u.role, u.created_at, u.full_name
              FROM users u
              ORDER BY u.created_at DESC";

if ($stmt_users = $conn->prepare($sql_users)) {
    $stmt_users->execute();
    $result_users = $stmt_users->get_result();
    while ($row = $result_users->fetch_assoc()) {
        $users[] = $row;
    }
    $stmt_users->close();
} else {
    $error_message = "Error fetching users: " . $conn->error;
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Users - Admin Panel</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Inter', sans-serif;
            background-color: #f0f2f5;
        }
        .role-admin { background-color: #fefcbf; color: #92400e; } /* yellow-100, yellow-800 */
        .role-doctor { background-color: #dbeafe; color: #1e40af; } /* blue-100, blue-800 */
        .role-patient { background-color: #d1fae5; color: #065f46; } /* green-100, green-800 */
        /* Custom modal styles */
        .modal {
            display: none; /* Hidden by default */
            position: fixed; /* Stay in place */
            z-index: 1000; /* Sit on top */
            left: 0;
            top: 0;
            width: 100%; /* Full width */
            height: 100%; /* Full height */
            overflow: auto; /* Enable scroll if needed */
            background-color: rgba(0,0,0,0.4); /* Black w/ opacity */
            justify-content: center;
            align-items: center;
        }
        .modal-content {
            background-color: #fefefe;
            margin: auto;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
            width: 90%;
            max-width: 400px;
            text-align: center;
        }
        .close-button {
            color: #aaa;
            float: right;
            font-size: 28px;
            font-weight: bold;
        }
        .close-button:hover,
        .close-button:focus {
            color: black;
            text-decoration: none;
            cursor: pointer;
        }
    </style>
</head>
<body class="flex flex-col min-h-screen bg-gray-100">
    <header class="bg-white shadow-md py-4">
        <div class="container mx-auto px-4 flex justify-between items-center">
            <h1 class="text-2xl font-bold text-gray-800">Manage System Users</h1>
            <a href="admin_dashboard.php" class="text-blue-600 hover:underline">Back to Dashboard</a>
        </div>
    </header>

    <main class="flex-grow flex flex-col items-center p-4">
        <div class="bg-white p-8 rounded-lg shadow-xl w-full max-w-6xl">
            <h2 class="text-3xl font-bold text-center text-gray-800 mb-6">All Registered Users</h2>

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

            <?php if (empty($users)): ?>
                <div class="text-center py-10 text-gray-600">
                    <p class="text-xl">No users found in the system.</p>
                </div>
            <?php else: ?>
                <div class="overflow-x-auto">
                    <table class="min-w-full bg-white border border-gray-200 rounded-lg">
                        <thead>
                            <tr class="bg-gray-100 text-left text-gray-600 uppercase text-sm leading-normal">
                                <th class="py-3 px-6">ID</th>
                                <th class="py-3 px-6">Username</th>
                                <th class="py-3 px-6">Full Name</th>
                                <th class="py-3 px-6">Email</th>
                                <th class="py-3 px-6">Role</th>
                                <th class="py-3 px-6">Registered On</th>
                                <th class="py-3 px-6 text-center">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="text-gray-700 text-sm font-light">
                            <?php foreach ($users as $user): ?>
                                <tr class="border-b border-gray-200 hover:bg-gray-50">
                                    <td class="py-3 px-6 text-left"><?php echo htmlspecialchars($user['id']); ?></td>
                                    <td class="py-3 px-6 text-left whitespace-nowrap"><?php echo htmlspecialchars($user['username']); ?></td>
                                    <td class="py-3 px-6 text-left whitespace-nowrap"><?php echo htmlspecialchars($user['full_name'] ?? 'N/A'); ?></td>
                                    <td class="py-3 px-6 text-left"><?php echo htmlspecialchars($user['email']); ?></td>
                                    <td class="py-3 px-6 text-center">
                                        <span class="py-1 px-3 rounded-full text-xs font-medium
                                            <?php echo 'role-' . strtolower($user['role']); ?>">
                                            <?php echo htmlspecialchars(ucfirst($user['role'])); ?>
                                        </span>
                                    </td>
                                    <td class="py-3 px-6 text-left"><?php echo htmlspecialchars(date('Y-m-d', strtotime($user['created_at']))); ?></td>
                                    <td class="py-3 px-6 text-center">
                                        <a href="edit_user.php?id=<?php echo htmlspecialchars($user['id']); ?>" class="text-blue-600 hover:text-blue-800 mr-3">Edit</a>
                                        <form action="manage_users.php" method="post" class="inline-block" onsubmit="return confirmDelete(<?php echo htmlspecialchars($user['id']); ?>, '<?php echo htmlspecialchars($user['username']); ?>');">
                                            <input type="hidden" name="action" value="delete_user">
                                            <input type="hidden" name="user_id" value="<?php echo htmlspecialchars($user['id']); ?>">
                                            <button type="submit" class="text-red-600 hover:text-red-800 bg-transparent border-none cursor-pointer p-0">Delete</button>
                                        </form>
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

    <!-- Custom Confirmation Modal -->
    <div id="confirmationModal" class="modal">
        <div class="modal-content">
            <span class="close-button">&times;</span>
            <p class="text-lg font-semibold mb-4">Confirm Deletion</p>
            <p class="mb-6">Are you sure you want to delete user <strong id="confirmUsername"></strong> (ID: <strong id="confirmUserId"></strong>)? This action cannot be undone.</p>
            <div class="flex justify-center space-x-4">
                <button id="cancelDelete" class="bg-gray-300 hover:bg-gray-400 text-gray-800 font-bold py-2 px-4 rounded-lg">Cancel</button>
                <button id="confirmDeleteButton" class="bg-red-600 hover:bg-red-700 text-white font-bold py-2 px-4 rounded-lg">Delete</button>
            </div>
        </div>
    </div>

    <script>
        let currentForm = null;

        function confirmDelete(userId, username) {
            const modal = document.getElementById('confirmationModal');
            const confirmUsernameSpan = document.getElementById('confirmUsername');
            const confirmUserIdSpan = document.getElementById('confirmUserId');
            const confirmButton = document.getElementById('confirmDeleteButton');
            const cancelButton = document.getElementById('cancelDelete');
            const closeButton = modal.querySelector('.close-button');

            confirmUsernameSpan.textContent = username;
            confirmUserIdSpan.textContent = userId;
            modal.style.display = 'flex'; // Show the modal

            return new Promise((resolve) => {
                confirmButton.onclick = function() {
                    modal.style.display = 'none';
                    resolve(true); // Proceed with form submission
                };

                cancelButton.onclick = function() {
                    modal.style.display = 'none';
                    resolve(false); // Cancel form submission
                };

                closeButton.onclick = function() {
                    modal.style.display = 'none';
                    resolve(false); // Cancel form submission
                };

                // Close modal if clicked outside
                window.onclick = function(event) {
                    if (event.target == modal) {
                        modal.style.display = 'none';
                        resolve(false); // Cancel form submission
                    }
                };
            }).then(result => {
                // If the promise resolves to false, prevent the form's default submission.
                // This function is called by onsubmit, so returning false here will stop the form.
                if (!result) {
                    event.preventDefault(); // Prevent the form from submitting if cancelled
                }
                return result;
            });
        }
    </script>
</body>
</html>
