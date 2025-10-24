<?php
require_once 'config.php'; // DB connection and session
require_once 'vendor/autoload.php'; // For Twilio SDK
require_once 'email_notifier.php'; // For our email function
use Twilio\Rest\Client;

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

// PASTE THIS NEW CODE IN ITS PLACE

/**
 * Calculates the total number of approved leave days for a student.
 * @param mysqli $conn The database connection.
 * @param int $student_id The ID of the student.
 * @return int The total number of approved leave days.
 */
function get_past_leave_days($conn, $student_id) {
    $total_leave_days = 0;
    $sql = "SELECT SUM(number_of_days) as total_days FROM leave_applications WHERE student_id = ? AND status = 'Approved'";
    if ($stmt = mysqli_prepare($conn, $sql)) {
        mysqli_stmt_bind_param($stmt, "i", $student_id);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_bind_result($stmt, $total_leave_days);
        mysqli_stmt_fetch($stmt);
        mysqli_stmt_close($stmt);
    }
    return $total_leave_days ?? 0;
}


/**
 * Reusable function for sending SMS notifications to parents ONLY on approval.
 * Calculates attendance dynamically to match the dashboard logic.
 *
 * NOTE: This function requires the TOTAL_WORKING_DAYS constant to be defined in config.php.
 *
 * @param mysqli $conn The database connection.
 * @param int $leave_id The ID of the leave application that was just approved.
 */
function sendParentSmsNotification($conn, $leave_id) {
    // Fetch student ID, parent phone, and student name
    $student_id = null;
    $parent_phone = null;
    $student_name = null;
    
    $sql_info = "SELECT s.id, s.parent_phone_number, s.full_name 
                 FROM students s 
                 JOIN leave_applications la ON s.id = la.student_id 
                 WHERE la.id = ?";
                 
    if($stmt_info = mysqli_prepare($conn, $sql_info)){
        mysqli_stmt_bind_param($stmt_info, "i", $leave_id);
        mysqli_stmt_execute($stmt_info);
        mysqli_stmt_bind_result($stmt_info, $student_id, $parent_phone, $student_name);
        mysqli_stmt_fetch($stmt_info);
        mysqli_stmt_close($stmt_info);
    }

    if ($parent_phone && $student_name && $student_id) {
        // --- DYNAMIC ATTENDANCE CALCULATION ---
        // The `UPDATE` query has already run, so get_past_leave_days will include the newly approved leave.
        $total_approved_days = get_past_leave_days($conn, $student_id);
        $attendance_percentage = 0; // Default value

        if (defined('TOTAL_WORKING_DAYS') && TOTAL_WORKING_DAYS > 0) {
             $attendance_percentage = ((TOTAL_WORKING_DAYS - $total_approved_days) / TOTAL_WORKING_DAYS) * 100;
        } else {
            error_log("TOTAL_WORKING_DAYS constant is not defined or is zero. Cannot calculate attendance.");
        }
        
        try {
            // Your Twilio Credentials
            $sid = 'AC9dedc38f1fbd5df6734921d4feecbb29'; // IMPORTANT: Use environment variables
            $token = 'eb7f6cb0a69fa9e4dd1cb3b1ce2fb017'; // IMPORTANT: Use environment variables
            $twilio_number = '+13365866099';
            
            $client = new Client($sid, $token);
            $formatted_phone = '+91' . preg_replace('/[^0-9]/', '', $parent_phone);

            // --- UPDATED MESSAGE BODY ---
            $message_body = "Dear Parent, the leave application for your child, " . $student_name . ", has been Approved by the HOD.";
            $message_body .= " Their updated attendance is now " . number_format($attendance_percentage, 2) . "%.";
            $message_body .= " Thank you.";
            
            $client->messages->create($formatted_phone, ['from' => $twilio_number, 'body' => $message_body]);
            error_log("SMS notification sent successfully for approved leave ID: {$leave_id}");

        } catch (Exception $e) {
            error_log("Twilio SMS Error for leave ID {$leave_id}: " . $e->getMessage());
            if (isset($_SESSION['flash_message'])) {
                 $_SESSION['flash_message'] .= " (Warning: SMS notification to parent failed.)";
            } else {
                 $_SESSION['flash_message'] = "Action successful but SMS notification to parent failed.";
            }
            $_SESSION['flash_message_type'] = "warning";
        }
    } else {
        error_log("Could not find student/parent info for leave ID: {$leave_id}. SMS not sent.");
    }
}

// --- Main Logic ---
$teacher_id = $_SESSION["id"];
$action = $_POST['action'] ?? '';
$is_hod = $_SESSION['is_hod'] ?? 0;


// ======================== ROUTE 1: BULK APPROVAL ========================
if ($action === 'bulk_approve') {
    if (!$is_hod) { /* HOD check */ exit; }
    $leave_ids = $_POST['leave_ids'] ?? [];
    if (empty($leave_ids)) { /* empty check */ exit; }

    $approved_count = 0;
    $sql_update = "UPDATE leave_applications SET status = 'Approved', hod_remarks = 'Bulk Approved' WHERE id = ? AND hod_id = ? AND status = 'Pending HOD'";
    
    if ($stmt_update = mysqli_prepare($conn, $sql_update)) {
        foreach ($leave_ids as $leave_id) {
            $leave_id = (int)$leave_id;
            mysqli_stmt_bind_param($stmt_update, "ii", $leave_id, $teacher_id);
            if(mysqli_stmt_execute($stmt_update) && mysqli_stmt_affected_rows($stmt_update) > 0){
                $approved_count++;
                // --- SMS & EMAIL NOTIFICATION FOR EACH BULK-APPROVED LEAVE ---
                sendParentSmsNotification($conn, $leave_id); // SMS is only sent on approval
                // You could also add the email notification call here if needed
            }
        }
        mysqli_stmt_close($stmt_update);
    }
    
    $_SESSION['flash_message'] = "Successfully bulk approved " . $approved_count . " application(s).";
    $_SESSION['flash_message_type'] = "success";

} 
// ======================== ROUTE 2: ALL SINGLE ACTIONS ========================
elseif (in_array($action, ['hod_approve', 'hod_reject', 'advisor_approve', 'advisor_reject'])) {
    
    $leave_id = filter_input(INPUT_POST, 'leave_id', FILTER_VALIDATE_INT);
    $advisor_remarks = $_POST['advisor_remarks'] ?? '';
    $hod_remarks = $_POST['hod_remarks'] ?? '';

    if(!$leave_id){ /* invalid ID check */ exit; }

    $sql_update = "";
    $params = [];
    $types = "";
    $new_status = "";
    $final_remarks = "";

    // Determine the correct query, params, and remarks based on the action
    switch ($action) {
        case 'advisor_approve':
            $new_status = 'Pending HOD';
            $final_remarks = $advisor_remarks;
            $sql_update = "UPDATE leave_applications SET status = ?, advisor_remarks = ? WHERE id = ? AND faculty_advisor_id = ? AND status = 'Pending Advisor'";
            $params = [$new_status, $final_remarks, $leave_id, $teacher_id];
            $types = "ssii";
            break;
        case 'advisor_reject':
            $new_status = 'Rejected by Advisor';
            $final_remarks = $advisor_remarks;
            $sql_update = "UPDATE leave_applications SET status = ?, advisor_remarks = ? WHERE id = ? AND faculty_advisor_id = ? AND status = 'Pending Advisor'";
            $params = [$new_status, $final_remarks, $leave_id, $teacher_id];
            $types = "ssii";
            break;
        case 'hod_approve':
            $new_status = 'Approved';
            $final_remarks = $hod_remarks;
            $sql_update = "UPDATE leave_applications SET status = ?, hod_remarks = ? WHERE id = ? AND hod_id = ? AND status = 'Pending HOD'";
            $params = [$new_status, $final_remarks, $leave_id, $teacher_id];
            $types = "ssii";
            break;
        case 'hod_reject':
            $new_status = 'Rejected by HOD';
            $final_remarks = $hod_remarks;
            $sql_update = "UPDATE leave_applications SET status = ?, hod_remarks = ? WHERE id = ? AND hod_id = ? AND status = 'Pending HOD'";
            $params = [$new_status, $final_remarks, $leave_id, $teacher_id];
            $types = "ssii";
            break;
    }

    if ($stmt = mysqli_prepare($conn, $sql_update)) {
        mysqli_stmt_bind_param($stmt, $types, ...$params);
        mysqli_stmt_execute($stmt);

        if (mysqli_stmt_affected_rows($stmt) > 0) {
            $_SESSION['flash_message'] = "Application #{$leave_id} has been updated to '{$new_status}'.";
            $_SESSION['flash_message_type'] = "success";

            // --- NOTIFICATION LOGIC ---
            // Get student info for notifications
            $student_info_sql = "SELECT s.email, s.full_name FROM students s JOIN leave_applications la ON s.id = la.student_id WHERE la.id = ?";
            if($stmt_info = mysqli_prepare($conn, $student_info_sql)){
                mysqli_stmt_bind_param($stmt_info, "i", $leave_id);
                mysqli_stmt_execute($stmt_info);
                $result_info = mysqli_stmt_get_result($stmt_info);
                if($student = mysqli_fetch_assoc($result_info)){
                    
                    // Send email on ALL status changes
                    sendLeaveStatusEmail($student['email'], $student['full_name'], $new_status, $final_remarks);

                    // ***** SEND SMS ONLY ON FINAL HOD APPROVAL *****
                    if ($action === 'hod_approve') {
                        sendParentSmsNotification($conn, $leave_id);
                    }
                }
                mysqli_stmt_close($stmt_info);
            }
        } else {
            $_SESSION['flash_message'] = "Action failed. The application may have been actioned already or you are not authorized.";
            $_SESSION['flash_message_type'] = "error";
        }
        mysqli_stmt_close($stmt);
    }
} else {
    $_SESSION['flash_message'] = "Invalid action specified.";
    $_SESSION['flash_message_type'] = "error";
}

header("location: teacher_dashboard.php");
exit;
?>