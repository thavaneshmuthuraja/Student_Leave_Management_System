<?php
require_once 'config.php'; // Ensures session is started and for DB access

// Security Check: User must be a logged-in student
if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true || !isset($_SESSION["user_type"]) || $_SESSION["user_type"] !== "student") {
    header("location: login.php");
    exit;
}
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("location: student_leave_history.php");
    exit;
}

$student_id = $_SESSION["id"];
$leave_id = filter_input(INPUT_POST, 'leave_id', FILTER_VALIDATE_INT);

if (!$leave_id) {
    $_SESSION['flash_message'] = "Invalid request.";
    $_SESSION['flash_message_type'] = "error";
    header("location: student_leave_history.php");
    exit;
}

// CRITICAL SECURITY CHECK:
// Before deleting, verify the application belongs to THIS student and is in the correct cancellable state.
$sql_verify = "SELECT id FROM leave_applications WHERE id = ? AND student_id = ? AND status = 'Pending Advisor'";
if ($stmt_verify = mysqli_prepare($conn, $sql_verify)) {
    mysqli_stmt_bind_param($stmt_verify, "ii", $leave_id, $student_id);
    mysqli_stmt_execute($stmt_verify);
    mysqli_stmt_store_result($stmt_verify);

    if (mysqli_stmt_num_rows($stmt_verify) == 1) {
        // Verification successful, proceed with deletion
        $sql_delete = "DELETE FROM leave_applications WHERE id = ?";
        if ($stmt_delete = mysqli_prepare($conn, $sql_delete)) {
            mysqli_stmt_bind_param($stmt_delete, "i", $leave_id);
            mysqli_stmt_execute($stmt_delete);
            $_SESSION['flash_message'] = "Application #{$leave_id} has been successfully cancelled.";
            $_SESSION['flash_message_type'] = "success";
        }
    } else {
        // Verification failed
        $_SESSION['flash_message'] = "This application cannot be cancelled. It may have already been processed or does not belong to you.";
        $_SESSION['flash_message_type'] = "error";
    }
    mysqli_stmt_close($stmt_verify);
}

header("location: student_leave_history.php");
exit;
?>