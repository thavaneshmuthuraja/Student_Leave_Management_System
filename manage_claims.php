<?php
require_once 'config.php';

// Security Check & User Details Fetch
if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true || !isset($_SESSION["user_type"]) || $_SESSION["user_type"] !== "teacher") {
    header("location: login.php?type=teacher");
    exit;
}
$teacher_id = $_SESSION["id"];
$is_hod = $_SESSION['is_hod'] ?? 0;
$teacher_name = $_SESSION['full_name'] ?? 'Teacher';
$user_role = $is_hod ? "Head of Department" : "Faculty Advisor";

// Filtering Logic
$default_status = $is_hod ? 'Pending HOD' : 'Pending Advisor';
$filter_status = $_GET['status'] ?? $default_status;

// Fetch Applications
$applications = [];
$sql = "SELECT 
            post.id, post.status, post.student_remarks, post.advisor_remarks, post.hod_remarks, post.document_path AS post_od_document,
            post.claimed_event_name, pre.pre_od_date, pre.reason AS pre_od_reason,
            s.full_name AS student_name, s.roll_number
        FROM post_od_applications post
        JOIN pre_od_applications pre ON post.pre_od_id = pre.id
        JOIN students s ON post.student_id = s.id
        WHERE post.status = ? ";
$sql .= $is_hod ? " AND post.hod_id = ?" : " AND post.faculty_advisor_id = ?";
$sql .= " ORDER BY pre.pre_od_date DESC";

if ($stmt = mysqli_prepare($conn, $sql)) {
    mysqli_stmt_bind_param($stmt, "si", $filter_status, $teacher_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    while ($row = mysqli_fetch_assoc($result)) {
        $applications[] = $row;
    }
    mysqli_stmt_close($stmt);
}

function getStatusPill($status) { /* ... same as before ... */ }
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Post-OD Claims</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        /* This includes all styles for buttons, modal, tables, etc. */
        :root {
             --primary-brand: #4A55A2; --primary-light: #EBF4FF;
             --success: #2F855A; --success-bg: #C6F6D5;
             --danger: #9B2C2C; --danger-bg: #FED7D7;
             --border-color: #e2e8f0; --bg-main: #f7fafc;
        }
        body { font-family: 'Poppins', sans-serif; background-color: var(--bg-main); margin:0; }
        .page-wrapper { max-width: 1400px; margin: 0 auto; padding: 2rem; }
        .page-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem; }
        .page-header h1 { font-size: 2rem; }
        .content-card { background-color: #fff; border: 1px solid var(--border-color); border-radius: 12px; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05); overflow:hidden; }
        .filter-bar { display:flex; gap:0.5rem; padding: 1rem 1.5rem; border-bottom: 1px solid var(--border-color); }
        .filter-link { padding: 0.5rem 1rem; text-decoration: none; color: #4A5568; font-weight: 500; border-radius: 8px; }
        .filter-link.active { background-color: var(--primary-light); color: var(--primary-brand); }
        .btn { display: inline-flex; align-items:center; gap:0.5rem; padding: 0.5rem 1rem; border: none; border-radius: 8px; cursor: pointer; font-weight: 600; text-decoration: none; color: #fff; transition: all 0.2s ease;}
        .btn-secondary { background-color: #E2E8F0; color: #4A5568; }
        /* Add other button and modal styles here... a copy from teacher_view_post_ods.php is fine */
    </style>
</head>
<body>
<div class="page-wrapper">
    <div class="page-header">
        <h1>Manage Claims</h1>
        <a href="teacher_view_post_ods.php" class="btn btn-secondary">
            <i class="fas fa-history"></i> View Full History
        </a>
    </div>

    <div class="filter-bar">
        <a href="manage_claims.php?status=Pending Advisor" class="filter-link <?php if($filter_status == 'Pending Advisor') echo 'active'; ?>">Pending My Approval</a>
        <?php if($is_hod): ?>
            <a href="manage_claims.php?status=Pending HOD" class="filter-link <?php if($filter_status == 'Pending HOD') echo 'active'; ?>">Pending HOD Approval</a>
        <?php endif; ?>
    </div>
    
    <div class="content-card">
       <!-- (The rest of your table HTML and Modal HTML goes here, it is unchanged) -->
       <!-- ... -->
    </div>
</div>
<!-- (The full, combined JavaScript goes here) -->
<script>
    // The full combined script from my previous answers goes here
</script>
</body>
</html>