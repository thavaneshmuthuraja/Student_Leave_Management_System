<?php
// FILE: api/auto_verify_claim.php
header('Content-Type: application/json');
require_once '../config.php'; // Adjust path if needed

$response = ['success' => false, 'message' => 'An unknown error occurred.'];

// Security & Input Validation
if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true || !isset($_SESSION["user_type"]) || $_SESSION["user_type"] !== "teacher") {
    $response['message'] = 'Unauthorized access.';
    echo json_encode($response);
    exit;
}
$teacher_id = $_SESSION['id'];
$is_hod = $_SESSION['is_hod'] ?? 0;

$data = json_decode(file_get_contents('php://input'), true);
if (!isset($data['post_od_ids']) || !is_array($data['post_od_ids'])) {
    $response['message'] = 'Invalid request data.';
    echo json_encode($response);
    exit;
}

$post_od_ids = array_map('intval', $data['post_od_ids']);
$placeholders = implode(',', array_fill(0, count($post_od_ids), '?'));
$types = str_repeat('i', count($post_od_ids));

if (empty($post_od_ids)) {
    $response['message'] = 'No applications selected.';
    echo json_encode($response);
    exit;
}

// This is the core verification query. It joins everything together.
$sql = "
    SELECT 
        po.id AS post_od_id, 
        s.roll_number,
        pre.pre_od_date,
        mp.id as master_proof_id
    FROM post_od_applications po
    JOIN students s ON po.student_id = s.id
    JOIN pre_od_applications pre ON po.pre_od_id = pre.id
    -- This LEFT JOIN is the key: try to find a matching participant record
    LEFT JOIN event_participants ep ON s.roll_number = ep.roll_number
    LEFT JOIN master_proofs mp ON ep.master_proof_id = mp.id AND pre.pre_od_date = mp.event_date
    WHERE po.id IN ($placeholders)";

// Add role-based security
if ($is_hod) {
    $sql .= " AND po.hod_id = ?";
} else {
    $sql .= " AND po.faculty_advisor_id = ?";
}
$sql .= " AND po.status = ?";

// Prepare parameters for binding
$params = $post_od_ids;
$params[] = $teacher_id;
$status_to_check = $is_hod ? 'Pending HOD' : 'Pending Advisor';
$params[] = $status_to_check;
$types .= "is";

$verified_ids = [];
if($stmt = mysqli_prepare($conn, $sql)) {
    mysqli_stmt_bind_param($stmt, $types, ...$params);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    while($row = mysqli_fetch_assoc($result)) {
        // If a master_proof_id was found, the link is valid.
        if (!empty($row['master_proof_id'])) {
            $verified_ids[] = $row['post_od_id'];
        }
    }
    mysqli_stmt_close($stmt);
} else {
    $response['message'] = 'Database query failed.';
    echo json_encode($response);
    exit;
}

$success_count = 0;
$fail_count = count($post_od_ids) - count($verified_ids);

// Update the status for the verified applications
if (!empty($verified_ids)) {
    $update_placeholders = implode(',', array_fill(0, count($verified_ids), '?'));
    $update_types = str_repeat('i', count($verified_ids));

    $new_status = $is_hod ? 'Approved' : 'Pending HOD';
    $advisor_remark_text = "Auto-verified against master proof.";
    $hod_remark_text = "Auto-verified by HOD.";
    $remark_to_set = $is_hod ? $hod_remark_text : $advisor_remark_text;
    $field_to_update = $is_hod ? 'hod_remarks' : 'advisor_remarks';

    $update_sql = "UPDATE post_od_applications SET status = ?, $field_to_update = ? WHERE id IN ($update_placeholders)";
    
    if ($update_stmt = mysqli_prepare($conn, $update_sql)) {
        $update_params = [$new_status, $remark_to_set, ...$verified_ids];
        mysqli_stmt_bind_param($update_stmt, "ss" . $update_types, ...$update_params);
        mysqli_stmt_execute($update_stmt);
        $success_count = mysqli_stmt_affected_rows($update_stmt);
        mysqli_stmt_close($update_stmt);
    }
}

// After updating counts
$success_html = "<span style='color:black; font-weight:bold;'>Successfully verified</span>";
$fail_html = "<span style='color:red; font-weight:bold;'>Failed or not found</span>";

if($success_count==1 ) {
    
$response['success'] = true;
$response['message'] = "Verification Complete. $success_html.";
}elseif($fail_count==1){
    $response['success'] = true;
$response['message'] = "Verification Complete. $fail_html.";

}

echo json_encode($response);

?>