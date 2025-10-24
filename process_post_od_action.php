<?php
require_once 'config.php';

// Security Check: User must be a logged-in teacher. Redirect if not.
if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true || !isset($_SESSION["user_type"]) || $_SESSION["user_type"] !== "teacher") {
    header("location: login.php");
    exit;
}

// Security Check: Must be a POST request. Redirect if accessed directly.
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("location: teacher_dashboard.php");
    exit;
}

// --- Main Logic ---

// Get session and POST data
$teacher_id = $_SESSION["id"];
$is_hod = $_SESSION['is_hod'] ?? 0;
$action = $_POST['action'] ?? '';
$post_od_id = filter_input(INPUT_POST, 'post_od_id', FILTER_VALIDATE_INT);
$remarks = trim($_POST['remarks'] ?? '');

// --- Input Validation ---
// Remarks are required for all actions in this workflow for accountability.
if (!$post_od_id || empty($remarks) || !in_array($action, ['advisor_approve', 'advisor_reject', 'hod_approve', 'hod_reject'])) {
    $_SESSION['flash_message'] = "Invalid action, missing remarks, or application ID specified.";
    $_SESSION['flash_message_type'] = "error";
    header("location: teacher_view_post_ods.php");
    exit;
}

$sql_update = "";
$params = [];
$types = "";
$new_status = "";

// --- Build Query based on User Role and Action ---
// This switch statement now handles all four possible actions correctly.
switch($action) {
    case 'advisor_approve':
        // A regular advisor can only perform this action.
        if ($is_hod) { break; } // Safety break if an HOD somehow submits this.
        $new_status = 'Pending HOD';
        $sql_update = "UPDATE post_od_applications SET status=?, advisor_remarks=? WHERE id=? AND faculty_advisor_id=? AND status='Pending Advisor'";
        $params = [$new_status, $remarks, $post_od_id, $teacher_id];
        $types = "ssii";
        break;

    case 'advisor_reject':
        if ($is_hod) { break; } // Safety break.
        $new_status = 'Rejected by Advisor';
        $sql_update = "UPDATE post_od_applications SET status=?, advisor_remarks=? WHERE id=? AND faculty_advisor_id=? AND status='Pending Advisor'";
        $params = [$new_status, $remarks, $post_od_id, $teacher_id];
        $types = "ssii";
        break;

    case 'hod_approve':
        // An HOD can only approve applications that are 'Pending HOD'.
        if (!$is_hod) { break; } // Safety break if a non-HOD submits this.
        $new_status = 'Approved';
        $sql_update = "UPDATE post_od_applications SET status=?, hod_remarks=? WHERE id=? AND hod_id=? AND status='Pending HOD'";
        $params = [$new_status, $remarks, $post_od_id, $teacher_id];
        $types = "ssii";
        break;
        
    case 'hod_reject':
        if (!$is_hod) { break; } // Safety break.
        $new_status = 'Rejected by HOD';
        $sql_update = "UPDATE post_od_applications SET status=?, hod_remarks=? WHERE id=? AND hod_id=? AND status='Pending HOD'";
        $params = [$new_status, $remarks, $post_od_id, $teacher_id];
        $types = "ssii";
        break;
}

// --- Database Execution ---
// If $sql_update is still empty, it means the user's role didn't match the action.
if (empty($sql_update)) {
    $_SESSION['flash_message'] = "Authorization Error: You are not permitted to perform this action.";
    $_SESSION['flash_message_type'] = "error";
    header("location: teacher_view_post_ods.php");
    exit;
}

if ($stmt = mysqli_prepare($conn, $sql_update)) {
    // Dynamically bind parameters based on the built query.
    mysqli_stmt_bind_param($stmt, $types, ...$params);
    
    if (mysqli_stmt_execute($stmt)) {
        // Check if a row was actually updated.
        if (mysqli_stmt_affected_rows($stmt) > 0) {
            $_SESSION['flash_message'] = "Post-OD application #{$post_od_id} has been successfully updated to '{$new_status}'.";
            $_SESSION['flash_message_type'] = "success";
            
            // FUTURE ENHANCEMENT: Add email/SMS notification logic here for the student.
            // Example:
            // sendPostOdStatusUpdate($post_od_id, $new_status, $remarks);

        } else {
            // This happens if the application was not in the expected state (e.g., 'Pending Advisor')
            // or didn't belong to the teacher trying to action it.
            $_SESSION['flash_message'] = "Action failed. The application may have been processed already or does not meet the criteria for this action.";
            $_SESSION['flash_message_type'] = "warning";
        }
    } else {
        // This indicates a database execution error (e.g., connection issue).
        $_SESSION['flash_message'] = "Database error occurred during the update process.";
        $_SESSION['flash_message_type'] = "error";
    }
    mysqli_stmt_close($stmt);
} else {
    // This indicates a problem with the SQL query itself, which would be a coding error.
    $_SESSION['flash_message'] = "Database error: Could not prepare the update statement.";
    $_SESSION['flash_message_type'] = "error";
}

// Redirect back to the Post-OD management page after processing.
header("location: teacher_view_post_ods.php");
exit;
?>