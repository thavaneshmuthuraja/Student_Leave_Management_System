<?php
// chat/fetch_messages.php

require_once '../config.php';

if (!isset($_SESSION["loggedin"]) || !isset($_SESSION["id"])) { http_response_code(403); exit('Auth Error'); }

$leave_id = filter_input(INPUT_GET, 'leave_id', FILTER_VALIDATE_INT);
if (!$leave_id) { http_response_code(400); exit('Invalid ID'); }

$current_user_id = $_SESSION['id'];
$current_user_type = $_SESSION['user_type'];

$update_sql = "UPDATE leave_chat_messages SET is_read = 1 WHERE leave_application_id = ? AND (sender_id != ? OR sender_type != ?)";
if($stmt_update = mysqli_prepare($conn, $update_sql)){
    mysqli_stmt_bind_param($stmt_update, "iis", $leave_id, $current_user_id, $current_user_type);
    mysqli_stmt_execute($stmt_update);
    mysqli_stmt_close($stmt_update);
}

$sql = "
    SELECT m.*, s.full_name AS student_name, t.full_name AS teacher_name
    FROM leave_chat_messages m
    LEFT JOIN students s ON m.sender_id = s.id AND m.sender_type = 'student'
    LEFT JOIN teachers t ON m.sender_id = t.id AND m.sender_type = 'teacher'
    WHERE m.leave_application_id = ? ORDER BY m.timestamp ASC";

if ($stmt = mysqli_prepare($conn, $sql)) {
    mysqli_stmt_bind_param($stmt, "i", $leave_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    if (mysqli_num_rows($result) == 0) {
        echo '<div class="chat-no-messages">No messages yet. Start the conversation!</div>';
    } else {
        while ($msg = mysqli_fetch_assoc($result)) {
            $is_current_user = ($msg['sender_id'] == $current_user_id && $msg['sender_type'] == $current_user_type);
            $sender_name = $is_current_user ? "You" : htmlspecialchars($msg['student_name'] ?? $msg['teacher_name'] ?? 'System');
            $message_class = $is_current_user ? 'message-sent' : 'message-received';
            echo '
                <div class="chat-message ' . $message_class . '">
                    <div class="message-sender">' . $sender_name . '</div>
                    <div class="message-bubble">' . nl2br(htmlspecialchars($msg['message'])) . '</div>
                    <div class="message-time">' . date('d M, h:i A', strtotime($msg['timestamp'])) . '</div>
                </div>';
        }
    }
    mysqli_stmt_close($stmt);
}
?>