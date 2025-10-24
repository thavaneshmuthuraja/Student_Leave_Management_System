<?php
// chat/check_unread.php

require_once '../config.php';

if (!isset($_SESSION["loggedin"]) || !isset($_SESSION["id"])) { echo json_encode([]); exit; }

$user_id = $_SESSION['id'];
$user_type = $_SESSION['user_type'];
$sql = "";

if ($user_type == 'student') {
    $sql = "SELECT lc.leave_application_id FROM leave_chat_messages lc JOIN leave_applications la ON lc.leave_application_id = la.id WHERE la.student_id = ? AND lc.is_read = 0 AND (lc.sender_id != ? OR lc.sender_type != 'student') GROUP BY lc.leave_application_id";
} elseif ($user_type == 'teacher') {
    $sql = "SELECT lc.leave_application_id FROM leave_chat_messages lc JOIN leave_applications la ON lc.leave_application_id = la.id WHERE la.faculty_advisor_id = ? AND lc.is_read = 0 AND (lc.sender_id != ? OR lc.sender_type != 'teacher') GROUP BY lc.leave_application_id";
}

if (empty($sql)) { echo json_encode([]); exit; }

$stmt = mysqli_prepare($conn, $sql);
if ($user_type == 'student') {
    mysqli_stmt_bind_param($stmt, "ii", $user_id, $user_id);
} else {
    // Note: Teacher query now has 2 params
    mysqli_stmt_bind_param($stmt, "ii", $user_id, $user_id);
}

mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$unread_data = mysqli_fetch_all($result, MYSQLI_ASSOC);
mysqli_stmt_close($stmt);

header('Content-Type: application/json');
echo json_encode($unread_data);
?>