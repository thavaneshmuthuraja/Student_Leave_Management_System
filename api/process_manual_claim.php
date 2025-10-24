<?php
// FILE: api/process_manual_claim.php
header('Content-Type: application/json');
require_once '../config.php';

$response = ['success' => false, 'message' => 'An unknown error occurred.'];

// --- Security & Input Validation ---
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $response['message'] = 'Invalid request method.';
    echo json_encode($response);
    exit;
}
if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true || !isset($_SESSION["user_type"]) || $_SESSION["user_type"] !== "teacher") {
    $response['message'] = 'Unauthorized access.';
    echo json_encode($response);
    exit;
}
$teacher_id = $_SESSION['id'];
$is_hod = $_SESSION['is_hod'] ?? 0;

$data = json_decode(file_get_contents('php://input'), true);
$post_od_id = $data['post_od_id'] ?? null;
$action = $data['action'] ?? null;
$remarks = trim($data['remarks'] ?? '');

if (!$post_od_id || !$action) {
    $response['message'] = 'Invalid data provided.';
    echo json_encode($response);
    exit;
}

$new_status = '';
$remark_field = '';

// Determine the new status and which remark field to update based on the action and user role
switch ($action) {
    case 'advisor_approve':
        if ($is_hod) { $response['message'] = "Invalid action for your role."; echo json_encode($response); exit; }
        $new_status = 'Pending HOD';
        $remark_field = 'advisor_remarks';
        break;
    case 'advisor_reject':
        if ($is_hod) { $response['message'] = "Invalid action for your role."; echo json_encode($response); exit; }
        $new_status = 'Rejected';
        $remark_field = 'advisor_remarks';
        break;
    case 'hod_approve':
        if (!$is_hod) { $response['message'] = "Invalid action for your role."; echo json_encode($response); exit; }
        $new_status = 'Approved';
        $remark_field = 'hod_remarks';
        break;
    case 'hod_reject':
        if (!$is_hod) { $response['message'] = "Invalid action for your role."; echo json_encode($response); exit; }
        $new_status = 'Rejected';
        $remark_field = 'hod_remarks';
        break;
    default:
        $response['message'] = "Unknown action.";
        echo json_encode($response);
        exit;
}

if ($new_status === 'Rejected' && empty($remarks)) {
     $response['message'] = "Remarks are required to reject an application.";
     echo json_encode($response);
     exit;
}
if(empty($remarks)){
    $remarks = ($new_status === 'Approved') ? "Approved" : "Rejected";
}


// --- Database Update ---
$sql = "UPDATE post_od_applications SET status = ?, $remark_field = ? WHERE id = ? AND ";
$sql .= $is_hod ? "hod_id = ?" : "faculty_advisor_id = ?";

if ($stmt = mysqli_prepare($conn, $sql)) {
    mysqli_stmt_bind_param($stmt, "ssii", $new_status, $remarks, $post_od_id, $teacher_id);
    if(mysqli_stmt_execute($stmt)) {
        if(mysqli_stmt_affected_rows($stmt) > 0) {
            $response['success'] = true;
            $response['message'] = 'Application status has been updated successfully.';
        } else {
            $response['message'] = 'No application was updated. It might already be processed or not assigned to you.';
        }
    } else {
        $response['message'] = 'Database execute error: ' . mysqli_stmt_error($stmt);
    }
    mysqli_stmt_close($stmt);
} else {
    $response['message'] = 'Database prepare error: ' . mysqli_error($conn);
}

echo json_encode($response);