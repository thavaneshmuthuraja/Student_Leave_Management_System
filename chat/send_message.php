<?php
// FILE: chat/send_message.php

require_once '../config.php'; 
require_once __DIR__ . '/../vendor/autoload.php';

// Security: Ensure user is logged in with all necessary session data
if (!isset($_SESSION["loggedin"]) || !isset($_SESSION["id"]) || !isset($_SESSION["user_type"])) {
    http_response_code(403);
    echo json_encode(['error' => 'Authentication required.']);
    exit;
}

/**
 * Renders the HTML for a single chat message bubble.
 * @param array $msg_data - An array containing message details (sender_id, sender_type, sender_name, etc.)
 * @param array $session_data - The current user's $_SESSION array to check against.
 * @return string - The HTML string for the message.
 */
function render_chat_message($msg_data, $session_data) {
    $is_current_user = ($msg_data['sender_id'] == $session_data['id'] && $msg_data['sender_type'] == $session_data['user_type']);
    $sender_name = $is_current_user ? "You" : htmlspecialchars($msg_data['sender_name'] ?? 'System');
    $message_class = $is_current_user ? 'message-sent' : 'message-received';
    $timestamp_formatted = date('d M, h:i A', strtotime($msg_data['timestamp']));

    return '
        <div class="chat-message ' . $message_class . '">
            <div class="message-sender">' . $sender_name . '</div>
            <div class="message-bubble">' . nl2br(htmlspecialchars($msg_data['message'])) . '</div>
            <div class="message-time">' . $timestamp_formatted . '</div>
        </div>';
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // --- Input Validation ---
    $leave_id = filter_input(INPUT_POST, 'leave_id', FILTER_VALIDATE_INT);
    $message_text = sanitize_input($_POST['message'] ?? '');
    
    if (!$leave_id || empty($message_text)) {
        http_response_code(400);
        echo json_encode(['error' => 'Invalid input.']);
        exit;
    }

    $sender_id = $_SESSION['id'];
    $sender_type = $_SESSION['user_type'];

    // --- 1. Save message to database ---
    $sql = "INSERT INTO leave_chat_messages (leave_application_id, sender_id, sender_type, message) VALUES (?, ?, ?, ?)";
    if ($stmt = mysqli_prepare($conn, $sql)) {
        mysqli_stmt_bind_param($stmt, "iiss", $leave_id, $sender_id, $sender_type, $message_text);
        
        if (!mysqli_stmt_execute($stmt)) {
            http_response_code(500);
            echo json_encode(['error' => 'Failed to save message to database.']);
            exit;
        }
        mysqli_stmt_close($stmt);

        // --- 2. Push message to Pusher ---
        $options = ['cluster' => PUSHER_APP_CLUSTER, 'useTLS' => true];
        $pusher = new Pusher\Pusher(PUSHER_APP_KEY, PUSHER_APP_SECRET, PUSHER_APP_ID, $options);
        
        // Get sender's full name for display in the chat bubble
        $sender_name_sql = ($sender_type == 'student') 
            ? "SELECT full_name FROM students WHERE id = ?" 
            : "SELECT full_name FROM teachers WHERE id = ?";
        
        $sender_name = "Unknown";
        if($stmt_name = mysqli_prepare($conn, $sender_name_sql)) {
            mysqli_stmt_bind_param($stmt_name, "i", $sender_id);
            mysqli_stmt_execute($stmt_name);
            $res = mysqli_stmt_get_result($stmt_name);
            if ($row = mysqli_fetch_assoc($res)) { $sender_name = $row['full_name']; }
            mysqli_stmt_close($stmt_name);
        }

        // Prepare a full data object to be rendered and pushed
        $message_data_for_render = [
            'sender_id'   => $sender_id, 
            'sender_type' => $sender_type,
            'sender_name' => $sender_name, 
            'message'     => $message_text,
            'timestamp'   => date("Y-m-d H:i:s")
        ];
        
        // --- NEW/CORRECTED PUSHER PAYLOAD ---
        // This payload now contains BOTH the rendered HTML AND the raw sender info.
        // The sender info is used by the frontend to prevent echoing your own message.
        $payload_to_push = [
            'html'        => render_chat_message($message_data_for_render, $_SESSION),
            'sender_id'   => $sender_id,
            'sender_type' => $sender_type
        ];

        // Trigger the event on the correct channel
        $pusher->trigger('leave-chat-' . $leave_id, 'new-message', $payload_to_push);

        // Respond to the original sender's AJAX request with success
        echo json_encode([
            'success' => true, 
            'sent_message_html' => render_chat_message($message_data_for_render, $_SESSION) // For optimistic update
        ]);

    } else {
        http_response_code(500);
        echo json_encode(['error' => 'Database prepare error.']);
    }
}
?>