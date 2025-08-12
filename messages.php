<?php
// messages.php

require_once 'config.php';

// Ensure the user is logged in and their role is either 'patient', 'doctor', 'admin', 'frontdesk', or 'lab_technician'.
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], ['patient', 'doctor', 'admin', 'frontdesk', 'lab_technician'])) {
    header("location: login.php");
    exit();
}

$current_user_id = $_SESSION['user_id'];
$current_user_role = $_SESSION['role'];
$selected_chat_partner_id = $_GET['chat_with'] ?? null;

$messages = [];
$chat_partners = []; // List of users the current user can chat with
$chat_partner_name = "Select a Chat";
$error_message = '';
$success_message = '';

// --- Handle sending a new message ---
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['message_text']) && isset($_POST['receiver_id'])) {
    $receiver_id = $_POST['receiver_id'];
    $message_text = trim($_POST['message_text']);

    if (empty($message_text)) {
        $error_message = "Message cannot be empty.";
    } elseif (empty($receiver_id)) {
        $error_message = "No recipient selected.";
    } else {
        $sql_insert_message = "INSERT INTO messages (sender_id, receiver_id, message_text) VALUES (?, ?, ?)";
        if ($stmt_insert = $conn->prepare($sql_insert_message)) {
            $stmt_insert->bind_param("iis", $current_user_id, $receiver_id, $message_text);
            if ($stmt_insert->execute()) {
                $success_message = "Message sent!";
                // Redirect to prevent form resubmission and show the new message
                header("Location: messages.php?chat_with=" . $receiver_id);
                exit();
            } else {
                $error_message = "Error sending message: " . $stmt_insert->error;
            }
            $stmt_insert->close();
        } else {
            $error_message = "Database error: Could not prepare message insert statement. " . $conn->error;
        }
    }
}

// --- Fetch chat partners (other doctors/patients/admins/frontdesk/lab_technician) with unread counts ---
$sql_chat_partners = "";
if ($current_user_role == 'patient') {
    // Patients can chat with doctors, admins, and lab technicians
    $sql_chat_partners = "SELECT u.id, COALESCE(dp.full_name, ltp.full_name, u.username) AS name, u.role,
                                  (SELECT COUNT(*) FROM messages WHERE sender_id = u.id AND receiver_id = ? AND is_read = FALSE) AS unread_count
                            FROM users u
                            LEFT JOIN doctors_profile dp ON u.id = dp.user_id AND u.role = 'doctor'
                            LEFT JOIN lab_technicians_profile ltp ON u.id = ltp.user_id AND u.role = 'lab_technician'
                            WHERE u.role IN ('doctor', 'admin', 'lab_technician') AND u.id != ?
                            ORDER BY name ASC";
} elseif ($current_user_role == 'doctor') {
    // Doctors can chat with patients, admins, frontdesk, and lab technicians
    $sql_chat_partners = "SELECT u.id, COALESCE(pp.full_name, ltp.full_name, u.username) AS name, u.role,
                                  (SELECT COUNT(*) FROM messages WHERE sender_id = u.id AND receiver_id = ? AND is_read = FALSE) AS unread_count
                            FROM users u
                            LEFT JOIN patients_profile pp ON u.id = pp.user_id AND u.role = 'patient'
                            LEFT JOIN lab_technicians_profile ltp ON u.id = ltp.user_id AND u.role = 'lab_technician'
                            WHERE u.role IN ('patient', 'admin', 'frontdesk', 'lab_technician') AND u.id != ?
                            ORDER BY name ASC";
} elseif ($current_user_role == 'admin') {
    // Admins can chat with doctors, patients, frontdesk, and lab technicians
    $sql_chat_partners = "SELECT u.id, COALESCE(dp.full_name, pp.full_name, ltp.full_name, u.username) AS name, u.role,
                                  (SELECT COUNT(*) FROM messages WHERE sender_id = u.id AND receiver_id = ? AND is_read = FALSE) AS unread_count
                            FROM users u
                            LEFT JOIN doctors_profile dp ON u.id = dp.user_id AND u.role = 'doctor'
                            LEFT JOIN patients_profile pp ON u.id = pp.user_id AND u.role = 'patient'
                            LEFT JOIN lab_technicians_profile ltp ON u.id = ltp.user_id AND u.role = 'lab_technician'
                            WHERE u.role IN ('patient', 'doctor', 'frontdesk', 'lab_technician') AND u.id != ?
                            ORDER BY name ASC";
} elseif ($current_user_role == 'frontdesk') {
    // Frontdesk can chat with doctors, patients, admins, and lab technicians
    $sql_chat_partners = "SELECT u.id, COALESCE(dp.full_name, pp.full_name, ltp.full_name, u.username) AS name, u.role,
                                  (SELECT COUNT(*) FROM messages WHERE sender_id = u.id AND receiver_id = ? AND is_read = FALSE) AS unread_count
                            FROM users u
                            LEFT JOIN doctors_profile dp ON u.id = dp.user_id AND u.role = 'doctor'
                            LEFT JOIN patients_profile pp ON u.id = pp.user_id AND u.role = 'patient'
                            LEFT JOIN lab_technicians_profile ltp ON u.id = ltp.user_id AND u.role = 'lab_technician'
                            WHERE u.role IN ('patient', 'doctor', 'admin', 'lab_technician') AND u.id != ?
                            ORDER BY name ASC";
} elseif ($current_user_role == 'lab_technician') { // New: Lab Technicians can chat with doctors, patients, admins, and frontdesk
    $sql_chat_partners = "SELECT u.id, COALESCE(dp.full_name, pp.full_name, u.username) AS name, u.role,
                                  (SELECT COUNT(*) FROM messages WHERE sender_id = u.id AND receiver_id = ? AND is_read = FALSE) AS unread_count
                            FROM users u
                            LEFT JOIN doctors_profile dp ON u.id = dp.user_id AND u.role = 'doctor'
                            LEFT JOIN patients_profile pp ON u.id = pp.user_id AND u.role = 'patient'
                            WHERE u.role IN ('patient', 'doctor', 'admin', 'frontdesk') AND u.id != ?
                            ORDER BY name ASC";
}


if ($stmt_partners = $conn->prepare($sql_chat_partners)) {
    // All roles now need two parameters for the subquery and the main WHERE clause
    $stmt_partners->bind_param("ii", $current_user_id, $current_user_id);
    $stmt_partners->execute();
    $result_partners = $stmt_partners->get_result();
    while ($row = $result_partners->fetch_assoc()) {
        $chat_partners[] = $row;
    }
    $stmt_partners->close();
} else {
    $error_message = "Error fetching chat partners: " . $conn->error;
}

// --- Fetch messages for the selected chat partner ---
if ($selected_chat_partner_id) {
    // Get the name of the selected chat partner
    foreach ($chat_partners as $partner) {
        if ($partner['id'] == $selected_chat_partner_id) {
            $chat_partner_name = htmlspecialchars($partner['name']);
            break;
        }
    }

    // Fetch messages between current user and selected chat partner
    $sql_messages = "SELECT m.sender_id, m.message_text, m.sent_at, u.username AS sender_username,
                            COALESCE(dp.full_name, pp.full_name, ltp.full_name, u.username) AS sender_display_name
                     FROM messages m
                     JOIN users u ON m.sender_id = u.id
                     LEFT JOIN doctors_profile dp ON u.id = dp.user_id AND u.role = 'doctor'
                     LEFT JOIN patients_profile pp ON u.id = pp.user_id AND u.role = 'patient'
                     LEFT JOIN lab_technicians_profile ltp ON u.id = ltp.user_id AND u.role = 'lab_technician'
                     WHERE (m.sender_id = ? AND m.receiver_id = ?)
                       OR (m.sender_id = ? AND m.receiver_id = ?)
                     ORDER BY m.sent_at ASC";

    if ($stmt_messages = $conn->prepare($sql_messages)) {
        $stmt_messages->bind_param("iiii", $current_user_id, $selected_chat_partner_id, $selected_chat_partner_id, $current_user_id);
        $stmt_messages->execute();
        $result_messages = $stmt_messages->get_result();
        while ($row = $result_messages->fetch_assoc()) {
            $messages[] = $row;
        }
        $stmt_messages->close();

        // Mark messages from the selected chat partner as read
        $sql_mark_read = "UPDATE messages SET is_read = TRUE WHERE sender_id = ? AND receiver_id = ? AND is_read = FALSE";
        if ($stmt_mark_read = $conn->prepare($sql_mark_read)) {
            $stmt_mark_read->bind_param("ii", $selected_chat_partner_id, $current_user_id);
            $stmt_mark_read->execute();
            $stmt_mark_read->close();
        }
    } else {
        $error_message = "Database error: Could not prepare message fetch statement. " . $conn->error;
    }
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Messages - TeleMed</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        body {
            font-family: 'Inter', sans-serif;
            background-color: #f0f2f5;
        }
        .chat-sidebar {
            width: 280px;
            min-width: 280px;
            background-color: #f8fafc; /* gray-50 */
            border-right: 1px solid #e2e8f0; /* gray-200 */
            overflow-y: auto;
        }
        .chat-main {
            flex-grow: 1;
            display: flex;
            flex-direction: column;
            background-color: #ffffff;
        }
        .message-list {
            flex-grow: 1;
            overflow-y: auto;
            padding: 1rem;
            display: flex;
            flex-direction: column;
            gap: 0.75rem;
        }
        .message-bubble {
            max-width: 75%;
            padding: 0.75rem 1rem;
            border-radius: 1.25rem;
            word-wrap: break-word;
        }
        .message-sent {
            background-color: #3b82f6; /* blue-500 */
            color: white;
            align-self: flex-end;
            border-bottom-right-radius: 0.25rem; /* rounded-br-sm */
        }
        .message-received {
            background-color: #e2e8f0; /* gray-200 */
            color: #1a202c; /* gray-900 */
            align-self: flex-start;
            border-bottom-left-radius: 0.25rem; /* rounded-bl-sm */
        }
        .message-time {
            font-size: 0.75rem; /* text-xs */
            color: #6b7280; /* gray-500 */
            margin-top: 0.25rem;
        }
        .chat-input-area {
            border-top: 1px solid #e2e8f0; /* gray-200 */
            padding: 1rem;
            display: flex;
            gap: 0.5rem;
        }
        .chat-partner-item {
            padding: 0.75rem 1rem;
            cursor: pointer;
            border-bottom: 1px solid #f1f5f9; /* gray-100 */
        }
        .chat-partner-item:hover {
            background-color: #e2e8f0; /* gray-200 */
        }
        .chat-partner-item.active {
            background-color: #dbeafe; /* blue-100 */
            font-weight: 600;
        }
        /* Mobile specific styles for sidebar */
        @media (max-width: 767px) {
            .chat-sidebar.hidden-mobile {
                display: none;
            }
            .chat-sidebar {
                position: fixed;
                top: 0;
                left: 0;
                height: 100%;
                z-index: 50;
                box-shadow: 2px 0 10px rgba(0,0,0,0.3);
            }
            .chat-main {
                width: 100%; /* Take full width when sidebar is hidden */
            }
            .sidebar-toggle-btn {
                display: block; /* Show toggle button on mobile */
            }
        }
        @media (min-width: 768px) {
            .sidebar-toggle-btn {
                display: none; /* Hide toggle button on desktop */
            }
        }
        /* Notification badge for chat partners */
        .chat-partner-item .notification-badge {
            background-color: #ef4444; /* Red-500 */
            color: white;
            font-size: 0.75rem; /* text-xs */
            font-weight: bold;
            border-radius: 9999px; /* full rounded */
            padding: 0.125rem 0.5rem; /* py-0.5 px-2 */
            margin-left: 0.5rem; /* Space from name */
        }
    </style>
</head>
<body class="flex flex-col min-h-screen bg-gray-100">
    <header class="bg-white shadow-md py-4">
        <div class="container mx-auto px-4 flex justify-between items-center">
            <h1 class="text-2xl font-bold text-gray-800">Your Messages</h1>
            <a href="<?php
                if ($_SESSION['role'] == 'patient') {
                    echo 'patient_dashboard.php';
                } elseif ($_SESSION['role'] == 'doctor') {
                    echo 'doctor_dashboard.php';
                } elseif ($_SESSION['role'] == 'admin') {
                    echo 'admin_dashboard.php';
                } elseif ($_SESSION['role'] == 'frontdesk') {
                    echo 'frontdesk_dashboard.php';
                } elseif ($_SESSION['role'] == 'lab_technician') { // New: Redirect lab_technician to their dashboard
                    echo 'lab_technician_dashboard.php';
                }
            ?>" class="text-blue-600 hover:underline">Back to Dashboard</a>
        </div>
    </header>

    <div class="flex flex-grow">
        <!-- Mobile Sidebar Toggle -->
        <button id="chat-sidebar-toggle" class="sidebar-toggle-btn fixed top-20 left-4 z-40 bg-blue-600 text-white p-2 rounded-full shadow-lg">
            <i class="fas fa-users"></i> <!-- Users icon -->
        </button>

        <!-- Chat Sidebar (Contacts List) -->
        <aside id="chat-sidebar" class="chat-sidebar hidden-mobile md:flex flex-col h-full">
            <div class="p-4 border-b border-gray-200">
                <h3 class="text-lg font-semibold text-gray-800">Conversations</h3>
                <button id="chat-sidebar-close" class="md:hidden absolute top-2 right-2 text-gray-500 hover:text-gray-800">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <nav class="flex-grow">
                <?php if (empty($chat_partners)): ?>
                    <p class="text-gray-500 p-4 text-sm">No contacts available to chat with.</p>
                <?php else: ?>
                    <?php foreach ($chat_partners as $partner): ?>
                        <a href="messages.php?chat_with=<?php echo htmlspecialchars($partner['id']); ?>"
                           class="chat-partner-item flex items-center justify-between
                           <?php echo ($selected_chat_partner_id == $partner['id']) ? 'active' : ''; ?>">
                            <div>
                                <p class="font-medium text-gray-900"><?php echo htmlspecialchars($partner['name']); ?></p>
                                <p class="text-xs text-gray-500"><?php echo htmlspecialchars(ucfirst($partner['role'])); ?></p>
                            </div>
                            <?php if ($partner['unread_count'] > 0): ?>
                                <span class="notification-badge"><?php echo $partner['unread_count']; ?></span>
                            <?php endif; ?>
                        </a>
                    <?php endforeach; ?>
                <?php endif; ?>
            </nav>
        </aside>

        <!-- Main Chat Area -->
        <main class="chat-main">
            <div class="p-4 border-b border-gray-200 bg-gray-50">
                <h2 class="text-xl font-bold text-gray-800"><?php echo $chat_partner_name; ?></h2>
            </div>

            <?php if (!empty($error_message)): ?>
                <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded relative m-4" role="alert">
                    <strong class="font-bold">Error!</strong>
                    <span class="block sm:inline"><?php echo $error_message; ?></span>
                </div>
            <?php endif; ?>
            <?php if (!empty($success_message)): ?>
                <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded relative m-4" role="alert">
                    <strong class="font-bold">Success!</strong>
                    <span class="block sm:inline"><?php echo $success_message; ?></span>
                </div>
            <?php endif; ?>

            <div class="message-list">
                <?php if ($selected_chat_partner_id === null): ?>
                    <div class="text-center text-gray-500 mt-20">
                        <p class="text-lg">Select a conversation from the left to start chatting.</p>
                    </div>
                <?php elseif (empty($messages)): ?>
                    <div class="text-center text-gray-500 mt-20">
                        <p class="text-lg">No messages yet. Start a conversation!</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($messages as $msg): ?>
                        <div class="flex <?php echo ($msg['sender_id'] == $current_user_id) ? 'justify-end' : 'justify-start'; ?>">
                            <div class="message-bubble <?php echo ($msg['sender_id'] == $current_user_id) ? 'message-sent' : 'message-received'; ?>">
                                <p class="font-semibold text-sm mb-1"><?php echo htmlspecialchars($msg['sender_display_name']); ?></p>
                                <p><?php echo htmlspecialchars($msg['message_text']); ?></p>
                                <p class="message-time text-right"><?php echo date('M d, H:i', strtotime($msg['sent_at'])); ?></p>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>

            <?php if ($selected_chat_partner_id): ?>
                <div class="chat-input-area">
                    <form action="messages.php?chat_with=<?php echo htmlspecialchars($selected_chat_partner_id); ?>" method="post" class="flex-grow flex gap-2">
                        <input type="hidden" name="receiver_id" value="<?php echo htmlspecialchars($selected_chat_partner_id); ?>">
                        <textarea name="message_text" placeholder="Type your message..." rows="1"
                                  class="flex-grow shadow-sm appearance-none border rounded-lg py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:ring-2 focus:ring-blue-500 resize-none"></textarea>
                        <button type="submit"
                                class="bg-blue-600 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded-lg transition duration-200">
                            Send
                        </button>
                    </form>
                </div>
            <?php endif; ?>
        </main>
    </div>

    <footer class="bg-gray-800 text-gray-300 py-4 text-center text-sm">
        &copy; <?php echo date("Y"); ?> TeleMed. All rights reserved.
    </footer>

    <script>
        // JavaScript for Sidebar Toggle on mobile
        document.addEventListener('DOMContentLoaded', function() {
            const chatSidebarToggle = document.getElementById('chat-sidebar-toggle');
            const chatSidebarClose = document.getElementById('chat-sidebar-close');
            const chatSidebar = document.getElementById('chat-sidebar');
            const messageList = document.querySelector('.message-list');

            // Scroll to the bottom of the message list on load
            if (messageList) {
                messageList.scrollTop = messageList.scrollHeight;
            }

            chatSidebarToggle.addEventListener('click', function() {
                chatSidebar.classList.remove('hidden-mobile');
            });

            chatSidebarClose.addEventListener('click', function() {
                chatSidebar.classList.add('hidden-mobile');
            });

            // Close sidebar if clicked outside on mobile
            document.addEventListener('click', function(event) {
                if (window.innerWidth < 768 && !chatSidebar.contains(event.target) && !chatSidebarToggle.contains(event.target)) {
                    chatSidebar.classList.add('hidden-mobile');
                }
            });
        });
    </script>
</body>
</html>
