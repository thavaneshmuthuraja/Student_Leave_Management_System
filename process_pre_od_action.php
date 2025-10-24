<?php
require_once 'config.php'; // DB connection and session

// Security Check: User must be a logged-in teacher
if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true || !isset($_SESSION["user_type"]) || $_SESSION["user_type"] !== "teacher") {
    header("location: login.php");
    exit;
}

// Security Check: Must be a POST request
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("location: teacher_dashboard.php");
    exit;
}

// --- Main Logic ---
$teacher_id = $_SESSION["id"];
$action = $_POST['action'] ?? '';
$pre_od_id = filter_input(INPUT_POST, 'pre_od_id', FILTER_VALIDATE_INT);
$remarks = trim($_POST['remarks'] ?? ''); // Get remarks, default to empty string

// Validate inputs to ensure they are valid before proceeding
if (!$pre_od_id || !in_array($action, ['approve', 'reject'])) {
    $_SESSION['flash_message'] = "Invalid action or application ID specified.";
    $_SESSION['flash_message_type'] = "error";
    header("location: teacher_view_pre_ods.php");
    exit;
}

// --- Handle remarks logic based on action ---
$new_status = ($action === 'approve') ? 'Approved' : 'Rejected';

// If approving and no remarks are given, provide a default value.
if ($action === 'approve' && empty($remarks)) {
    $remarks = 'Approved';
} 
// If rejecting, remarks are mandatory.
elseif ($action === 'reject' && empty($remarks)) {
    $_SESSION['flash_message'] = "A reason (remark) is required to reject an application.";
    $_SESSION['flash_message_type'] = "error";
    // Redirect back to the pending list so the user can try again
    header("location: teacher_view_pre_ods.php?status=Pending"); 
    exit;
}

// Prepare the update statement to prevent SQL injection
$sql_update = "UPDATE pre_od_applications SET status = ?, teacher_remarks = ? WHERE id = ? AND faculty_advisor_id = ? AND status = 'Pending'";

if ($stmt = mysqli_prepare($conn, $sql_update)) {
    mysqli_stmt_bind_param($stmt, "ssii", $new_status, $remarks, $pre_od_id, $teacher_id);
    
    if (mysqli_stmt_execute($stmt)) {
        // Check if the update was successful
        if (mysqli_stmt_affected_rows($stmt) > 0) {
            $_SESSION['flash_message'] = "Pre-OD application #{$pre_od_id} has been {$new_status}.";
            $_SESSION['flash_message_type'] = "success";
            
            // OPTIONAL: Add email/SMS notification logic here for the student
            // Example: sendPreODStatusEmail($student_email, $student_name, $new_status, $remarks);

        } else {
            // This happens if the application was not 'Pending' or didn't belong to the teacher
            $_SESSION['flash_message'] = "Action failed. The application may have been processed by someone else or you are not authorized.";
            $_SESSION['flash_message_type'] = "warning";
        }
    } else {
        // This indicates a database execution error
        $_SESSION['flash_message'] = "Database error during the update process.";
        $_SESSION['flash_message_type'] = "error";
    }
    mysqli_stmt_close($stmt);
} else {
    // This indicates a problem with the SQL query itself
    $_SESSION['flash_message'] = "Database error: Could not prepare the update statement.";
    $_SESSION['flash_message_type'] = "error";
}

// Redirect back to the view page, showing the status list the user was just on.
header("location: teacher_view_pre_ods.php?status=Pending");
exit;
?>