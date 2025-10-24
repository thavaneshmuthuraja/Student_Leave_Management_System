<?php
// This file is the central hub for all teachers. It detects their role and displays the appropriate dashboard.
require_once 'config.php'; // Ensures session is started and for DB access

// Security Check: User must be a logged-in teacher. Redirect if not.
if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true || !isset($_SESSION["user_type"]) || $_SESSION["user_type"] !== "teacher") {
    header("location: login.php?type=teacher");
    exit;
}

// --- CONFIGURATION SPECIFIC TO THIS DASHBOARD ---
define('LOW_ATTENDANCE_THRESHOLD', 75); // Percentage below which attendance is flagged as DANGER
define('WARNING_ATTENDANCE_THRESHOLD', 85); // Percentage below which attendance is a WARNING
define('LONG_LEAVE_THRESHOLD', 5);      // Number of days considered a "long leave"

// --- Get User Details from Session ---
$teacher_id = $_SESSION["id"];
$teacher_name = $_SESSION["full_name"] ?? "Teacher";
$is_hod = $_SESSION['is_hod'] ?? 0;
$user_role = $is_hod ? "Head of Department" : "Faculty Advisor";

// --- Re-usable Helper Functions ---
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

function get_student_track_record($conn, $student_id) {
    $track_record = ['total_leaves' => 0, 'total_days' => 0];
    $sql = "SELECT COUNT(id) as total_leaves, SUM(number_of_days) as total_days FROM leave_applications WHERE student_id = ? AND status = 'Approved'";
    if ($stmt = mysqli_prepare($conn, $sql)) {
        mysqli_stmt_bind_param($stmt, "i", $student_id);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        if ($data = mysqli_fetch_assoc($result)) {
            $track_record['total_leaves'] = $data['total_leaves'] ?? 0;
            $track_record['total_days'] = $data['total_days'] ?? 0;
        }
        mysqli_stmt_close($stmt);
    }
    return $track_record;
}

function generate_attendance_bar($percentage) {
    $percentage = round($percentage, 1);
    $bar_class = 'success';
    if ($percentage < LOW_ATTENDANCE_THRESHOLD) $bar_class = 'danger';
    elseif ($percentage < WARNING_ATTENDANCE_THRESHOLD) $bar_class = 'warning';
    
    $output = '<div class="attendance-bar-wrapper" title="Attendance: ' . $percentage . '%">';
    $output .= '<span class="percentage-text text-' . $bar_class . '">' . $percentage . '%</span>';
    $output .= '<div class="progress-container"><div class="progress-bar ' . $bar_class . '" style="width: ' . max(0, min(100, $percentage)) . '%;"></div></div></div>';
    return $output;
}

// --- ROLE-BASED DATA FETCHING ---
if ($is_hod) {
    // --- HOD DATA: Fetch detailed list for the table ---
    $hod_pending_leaves = [];
    $sql_hod_pending = "
        SELECT la.id, la.number_of_days, s.id AS student_id, s.full_name AS student_name, s.roll_number, t.full_name AS advisor_name
        FROM leave_applications la
        JOIN students s ON la.student_id = s.id
        JOIN teachers t ON la.faculty_advisor_id = t.id
        WHERE la.hod_id = ? AND la.status = 'Pending HOD' ORDER BY la.last_updated_date ASC";
    if ($stmt_hod = mysqli_prepare($conn, $sql_hod_pending)) {
        mysqli_stmt_bind_param($stmt_hod, "i", $teacher_id);
        mysqli_stmt_execute($stmt_hod);
        $result = mysqli_stmt_get_result($stmt_hod);
        while ($row = mysqli_fetch_assoc($result)) {
            $hod_pending_leaves[] = $row;
        }
        mysqli_stmt_close($stmt_hod);
    }

    $kpi_total_pending = count($hod_pending_leaves);
    $kpi_long_leaves = 0;
    $kpi_low_attendance_flags = 0;
    foreach ($hod_pending_leaves as $key => $app) {
        $attendance_percentage = (defined('TOTAL_WORKING_DAYS') && TOTAL_WORKING_DAYS > 0) ? ((TOTAL_WORKING_DAYS - get_past_leave_days($conn, $app['student_id'])) / TOTAL_WORKING_DAYS) * 100 : 0;
        $hod_pending_leaves[$key]['attendance_percentage'] = $attendance_percentage;
        if ($attendance_percentage < LOW_ATTENDANCE_THRESHOLD) $kpi_low_attendance_flags++;
        if ($app['number_of_days'] >= LONG_LEAVE_THRESHOLD) $kpi_long_leaves++;
    }

    // HOD KPI for Post-ODs
    $hod_pending_post_ods_count = 0;
    $sql_hod_post_ods = "SELECT COUNT(id) FROM post_od_applications WHERE hod_id = ? AND status = 'Pending HOD'";
    if($stmt_post_od = mysqli_prepare($conn, $sql_hod_post_ods)) {
        mysqli_stmt_bind_param($stmt_post_od, "i", $teacher_id);
        mysqli_stmt_execute($stmt_post_od);
        mysqli_stmt_bind_result($stmt_post_od, $hod_pending_post_ods_count);
        mysqli_stmt_fetch($stmt_post_od);
        mysqli_stmt_close($stmt_post_od);
    }

} else {
    // --- FACULTY ADVISOR DATA ---
    $advisor_pending_leaves = [];
    $sql_advisor_pending = "SELECT la.*, s.id as student_id, s.full_name AS student_name, s.roll_number FROM leave_applications la JOIN students s ON la.student_id = s.id WHERE la.faculty_advisor_id = ? AND la.status = 'Pending Advisor' ORDER BY la.application_date ASC";
    if ($stmt_advisor = mysqli_prepare($conn, $sql_advisor_pending)) {
        mysqli_stmt_bind_param($stmt_advisor, "i", $teacher_id);
        mysqli_stmt_execute($stmt_advisor);
        $result = mysqli_stmt_get_result($stmt_advisor);
        while ($row = mysqli_fetch_assoc($result)) { $advisor_pending_leaves[] = $row; }
        mysqli_stmt_close($stmt_advisor);
    }

    // KPIs for advisor dashboard cards
    $advisor_pending_pre_ods_count = 0;
    $sql_advisor_pre_ods = "SELECT COUNT(id) FROM pre_od_applications WHERE faculty_advisor_id = ? AND status = 'Pending'";
    if($stmt = mysqli_prepare($conn, $sql_advisor_pre_ods)) {
        mysqli_stmt_bind_param($stmt, "i", $teacher_id);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_bind_result($stmt, $advisor_pending_pre_ods_count);
        mysqli_stmt_fetch($stmt);
        mysqli_stmt_close($stmt);
    }
    
    $advisor_pending_post_ods_count = 0;
    $sql_advisor_post_ods = "SELECT COUNT(id) FROM post_od_applications WHERE faculty_advisor_id = ? AND status = 'Pending Advisor'";
     if($stmt = mysqli_prepare($conn, $sql_advisor_post_ods)) {
        mysqli_stmt_bind_param($stmt, "i", $teacher_id);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_bind_result($stmt, $advisor_pending_post_ods_count);
        mysqli_stmt_close($stmt);
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($user_role); ?> Dashboard</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap');

        :root {
            --primary-brand: #4A55A2; --light-brand: #A9B4E3; --success: #16A34A; --danger: #DC2626; --warning: #F59E0B; --text-warning: #B45309; --sidebar-bg: #111827; --sidebar-text: #9ca3af; --sidebar-text-hover: #ffffff; --content-bg-start: #eef2f9; --content-bg-end: #fbfaff; --card-bg: rgba(255, 255, 255, 0.8); --text-primary: #1f2937; --text-secondary: #6b7280; --border-color: #e5e7eb; --shadow: 0 10px 30px rgba(0, 0, 0, 0.07); --shadow-sm: 0 4px 20px rgba(0, 0, 0, 0.06);
        }
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: 'Poppins', sans-serif; background-color: var(--content-bg-end); color: var(--text-primary); }
        .dashboard-wrapper { display: grid; grid-template-columns: 260px 1fr; min-height: 100vh; }
        
        .dashboard-main { grid-column: 2 / -1; padding: 2.5rem; background-color: var(--content-bg-end); }
        .content-card { background-color: var(--card-bg); padding: 2rem; border-radius: 16px; box-shadow: var(--shadow-sm); border: 1px solid rgba(255, 255, 255, 0.9); backdrop-filter: blur(10px); transition: transform 0.2s, box-shadow 0.2s; }
        .content-card:hover { transform: translateY(-5px); box-shadow: var(--shadow); }
        
        /* --- START: Sidebar Layout & Scroll --- */
        .dashboard-sidebar { 
            background-color: var(--sidebar-bg); 
            color: var(--sidebar-text); 
            display: flex; 
            flex-direction: column;
            padding: 1.5rem; 
            position: fixed; 
            height: 100%; 
            width: 260px; 
            z-index: 10; 
            border-right: 1px solid rgba(255, 255, 255, 0.1); 
        }
        .sidebar-nav-container {
            flex-grow: 1; /* Allows this container to fill available space */
            overflow-y: auto; /* Adds a scrollbar ONLY when needed */
            margin-top: 1rem;
            padding-right: 10px; /* Space for the scrollbar */
        }
        /* Simple scrollbar styling for a better look */
        .sidebar-nav-container::-webkit-scrollbar {
            width: 6px;
        }
        .sidebar-nav-container::-webkit-scrollbar-track {
            background: transparent;
        }
        .sidebar-nav-container::-webkit-scrollbar-thumb {
            background-color: #4b5563; /* A darker gray */
            border-radius: 6px;
        }
        .sidebar-nav-container::-webkit-scrollbar-thumb:hover {
            background-color: #6b7280; /* A lighter gray on hover */
        }
        /* --- END: Sidebar Layout & Scroll --- */
        
        .sidebar-header { display: flex; align-items: center; gap: 1rem; padding-bottom: 1.5rem; margin-bottom: 1.5rem; border-bottom: 1px solid rgba(255, 255, 255, 0.1); }
        .sidebar-header .logo-icon { font-size: 1.8rem; color: var(--primary-brand); }
        .sidebar-header h2 { font-size: 1.25rem; font-weight: 600; color: #fff; margin: 0; }
        .user-profile { text-align: center; }
        .user-profile .avatar { width: 80px; height: 80px; border-radius: 50%; background-color: var(--primary-brand); color: #fff; display: inline-flex; align-items: center; justify-content: center; font-size: 2rem; font-weight: 600; margin-bottom: 1rem; border: 3px solid var(--primary-brand); }
        .user-profile h3 { color: #fff; font-size: 1.1rem; font-weight: 500; margin: 0; }
        .user-profile p { font-size: 0.85rem; color: var(--light-brand); }
        .sidebar-nav { list-style: none; padding:0; }
        .sidebar-nav li a { display: flex; align-items: center; gap: 0.8rem; padding: 0.8rem 1rem; text-decoration: none; color: var(--sidebar-text); border-radius: 8px; transition: all 0.2s ease-in-out; font-weight: 500; }
        .sidebar-nav li a:hover, .sidebar-nav li a.active { background-color: var(--primary-brand); color: var(--sidebar-text-hover); }
        .sidebar-nav li a i { width: 20px; text-align: center; }
        .sidebar-footer { padding-top: 1.5rem; border-top: 1px solid rgba(255, 255, 255, 0.1); }
        .sidebar-footer .sidebar-nav li a:hover { background-color: var(--danger); }
        .main-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem; }
        .main-header h1 { font-size: 2rem; font-weight: 700; color: var(--text-primary); }
        
        /* --- START: IMPROVED KPI CARD STYLES --- */
        .kpi-grid { 
            display: grid; 
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); 
            gap: 1.5rem; 
            margin-bottom: 2.5rem; 
        }
        .stat-card {
            background-color: #fff;
            padding: 1.5rem 2rem;
            border-radius: 16px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.05);
            border: 1px solid var(--border-color);
            transition: transform 0.3s ease, box-shadow 0.3s ease, border-color 0.3s ease;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            position: relative;
            overflow: hidden;
        }
        .stat-card:before {
            content: '';
            position: absolute;
            left: 0;
            top: 0;
            bottom: 0;
            width: 6px;
            transition: width 0.3s ease;
        }
        .stat-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 12px 35px rgba(0, 0, 0, 0.08);
        }
        .stat-card:hover:before {
            width: 10px;
        }
        .stat-card.border-primary:before { background-color: var(--primary-brand); }
        .stat-card.border-success:before { background-color: var(--success); }
        .stat-card.border-warning:before { background-color: var(--warning); }
        .stat-card.border-danger:before { background-color: var(--danger); }
        .stat-card.border-info:before { background-color: #0ea5e9; }

        .stat-card-content { display: flex; align-items: flex-start; gap: 1.25rem; }
        .stat-card .icon-wrapper { flex-shrink: 0; font-size: 1.75rem; width: 60px; height: 60px; border-radius: 50%; display: inline-flex; align-items: center; justify-content: center; }
        .icon-primary { color: var(--primary-brand); background-color: rgba(74, 85, 162, 0.1); }
        .icon-success { color: var(--success); background-color: rgba(22, 163, 74, 0.1); }
        .icon-warning { color: var(--warning); background-color: rgba(245, 158, 11, 0.1); }
        .icon-danger  { color: var(--danger); background-color: rgba(220, 38, 38, 0.1); }
        .icon-info    { color: #0ea5e9; background-color: rgba(14, 165, 233, 0.1); }

        .kpi-text-area { min-width: 0; }
        .kpi-title { font-size: 0.95rem; color: var(--text-secondary); margin: 0 0 0.5rem 0; font-weight: 500; }
        .kpi-number { font-size: 2.75rem; font-weight: 700; color: var(--text-primary); line-height: 1.1; }
        .kpi-action { margin-top: 1rem; padding-top: 1rem; border-top: 1px solid var(--border-color); }
        .kpi-action a { text-decoration: none; color: var(--primary-brand); font-weight: 600; font-size: 0.9rem; transition: color 0.2s; }
        .kpi-action a:hover { color: #333d79; }
        /* --- END: IMPROVED KPI CARD STYLES --- */
        
        .card-header { display: flex; align-items: center; gap: 0.75rem; padding-bottom: 1rem; border-bottom: 1px solid var(--border-color); margin-bottom: 1.5rem; }
        .card-header h3 { font-size: 1.25rem; font-weight: 600; margin: 0; }
        .card-header .count-badge { background-color: var(--primary-brand); color: #fff; font-size: 0.8rem; font-weight: 600; padding: 0.2rem 0.6rem; border-radius: 20px; }
        .data-table-wrapper { overflow-x: auto; }
        .data-table { width: 100%; border-collapse: collapse; }
        .data-table th, .data-table td { padding: 1rem 1.25rem; text-align: left; vertical-align: middle; }
        .data-table thead th { background-color: transparent; font-weight: 600; font-size: 0.8rem; text-transform: uppercase; letter-spacing: 0.5px; color: var(--text-secondary); border-bottom: 2px solid var(--border-color); }
        .data-table tbody tr { border-bottom: 1px solid var(--border-color); transition: background-color 0.2s; }
        .data-table tbody tr:last-child { border-bottom: none; }
        .data-table tbody tr:hover { background-color: rgba(238, 242, 249, 0.7); }
        .student-info { display: flex; align-items: center; gap: 1rem; }
        .student-info .avatar { width: 45px; height: 45px; border-radius: 50%; background-color: var(--light-brand); color: var(--primary-brand); font-weight: 600; font-size: 1.1rem; display: inline-flex; align-items: center; justify-content: center; }
        .student-info .name { font-weight: 600; }
        .student-info .roll { font-size: 0.85rem; color: var(--text-secondary); }
        .student-info .track-record { font-size: 0.8rem; color: var(--text-secondary); margin-top: 4px; display: flex; align-items: center; gap: 0.4rem; }
        .status-tag { font-size: 0.8rem; font-weight: 500; padding: 0.2rem 0.6rem; border-radius: 20px; display: inline-block; }
        .status-tag.warning { background-color: #FEF9C3; color: #B45309; }
        .status-tag.danger { background-color: #FEE2E2; color: #B91C1C; }
        .attendance-bar-wrapper { display: flex; align-items: center; gap: 0.75rem; min-width: 140px; }
        .attendance-bar-wrapper .percentage-text { font-weight: 600; font-size: 0.9rem; width: 55px; text-align: right; flex-shrink: 0; }
        .percentage-text.text-success { color: var(--success); } .percentage-text.text-warning { color: var(--text-warning); } .percentage-text.text-danger  { color: var(--danger); }
        .progress-container { flex-grow: 1; background-color: var(--border-color); border-radius: 20px; height: 10px; overflow: hidden; }
        .progress-bar { height: 100%; border-radius: 20px; transition: width 0.5s ease-in-out; }
        .progress-bar.success { background-color: var(--success); } .progress-bar.warning { background-color: var(--warning); } .progress-bar.danger { background-color: var(--danger); }
        .btn { border-radius: 8px; border: 1px solid transparent; cursor: pointer; text-decoration: none; transition: all 0.2s ease; font-family: 'Poppins', sans-serif; font-weight: 500; font-size: 0.9rem; padding: 0.5rem 1rem; display: inline-flex; align-items: center; gap: 0.5rem; }
        .btn-success { background-color: var(--success); color: #fff; border-color: var(--success); } .btn-success:hover { background-color: #15803D; border-color: #15803D; }
        .btn-outline-secondary { border-color: #d1d5db; color: var(--text-secondary); background-color: #fff; } .btn-outline-secondary:hover { background-color: #f9fafb; border-color: #a0a6b1; color: var(--text-primary); }
        .application-list { display: flex; flex-direction: column; gap: 1rem; }
        .application-card { display: grid; grid-template-columns: auto 1fr auto; align-items: center; gap: 1.5rem; padding: 1.5rem; border: 1px solid var(--border-color); border-radius: 12px; background: #fff; transition: border-color 0.2s, box-shadow 0.2s; }
        .application-card:hover { border-color: var(--primary-brand); box-shadow: var(--shadow-sm); }
        .application-card .student-avatar { width: 50px; height: 50px; border-radius: 50%; font-weight: 600; display: inline-flex; align-items: center; justify-content: center; font-size: 1.2rem; }
        .application-info h4 { font-weight: 600; font-size: 1.1rem; margin: 0 0 0.25rem 0; }
        .application-meta { display: flex; flex-wrap: wrap; gap: 0.5rem 1.5rem; color: var(--text-secondary); font-size: 0.85rem; }
        .application-meta > * { display: flex; align-items: center; gap: 0.5rem; }
        .application-actions { display: flex; gap: 0.75rem; }
    </style>
</head>
<body>
<div class="dashboard-wrapper">
    <aside class="dashboard-sidebar">
        <!-- START: Static Top Section -->
        <div>
            <div class="sidebar-header">
                <i class="fas fa-university logo-icon"></i>
                <h2>Dashboard</h2>
            </div>
            <div class="user-profile">
                <div class="avatar" style="background-color:var(--light-brand); color:var(--primary-brand)"><?php echo strtoupper(substr($teacher_name, 0, 1)); ?></div>
                <h3><?php echo htmlspecialchars($teacher_name); ?></h3>
                <p><?php echo htmlspecialchars($user_role); ?></p>
            </div>
        </div>
        <!-- END: Static Top Section -->

        <!-- START: Scrollable Middle Navigation -->
        <nav class="sidebar-nav-container">
            <ul class="sidebar-nav">
                <li><a href="#" class="active"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
                <li><a href="teacher_profile.php"><i class="fas fa-user-circle"></i> Profile</a></li>
                <li><a href="teacher_leave_history.php"><i class="fas fa-history"></i> Leave History</a></li>
                <!-- Conditional Sidebar Links -->
                <?php if (!$is_hod): ?>
                    <li><a href="teacher_view_pre_ods.php"><i class="fas fa-calendar-check"></i> Manage Pre-ODs</a></li>
                <?php endif; ?>
                  <li><a href="upload_event_proof.php"><i class="fas fa-file-upload"></i> Upload Proofs</a></li>
                <li><a href="view_student_attendance.php"><i class="fas fa-chart-bar"></i> Student Attendance</a></li>
                <li><a href="teacher_filter_leaves.php"><i class="fas fa-search"></i> Advanced Search</a></li>
            </ul>
        </nav>
        <!-- END: Scrollable Middle Navigation -->

        <!-- START: Static Bottom Footer -->
        <div class="sidebar-footer">
            <ul class="sidebar-nav">
                <li><a href="logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
            </ul>
        </div>
        <!-- END: Static Bottom Footer -->
    </aside>

    <main class="dashboard-main">
        <header class="main-header"><h1><?php echo htmlspecialchars($user_role); ?> Dashboard</h1></header>

        <!-- ======================= ROLE-BASED CONTENT AREA ======================= -->
        <?php if ($is_hod): ?>
        <!-- ======================= HOD DASHBOARD (IMPROVED UI) ======================= -->
        <section class="kpi-grid">
            <div class="stat-card border-primary">
                <div class="stat-card-content">
                    <div class="icon-wrapper icon-primary"><i class="fas fa-inbox"></i></div>
                    <div class="kpi-text-area">
                        <h3 class="kpi-title">Pending Leave Approvals</h3>
                        <p class="kpi-number"><?php echo $kpi_total_pending; ?></p>
                    </div>
                </div>
            </div>
            <div class="stat-card border-success">
                <div class="stat-card-content">
                    <div class="icon-wrapper icon-success"><i class="fas fa-award"></i></div>
                    <div class="kpi-text-area">
                        <h3 class="kpi-title">Pending Post-OD Claims</h3>
                        <p class="kpi-number"><?php echo $hod_pending_post_ods_count; ?></p>
                    </div>
                </div>
            </div>
            <div class="stat-card border-warning">
                <div class="stat-card-content">
                    <div class="icon-wrapper icon-warning"><i class="fas fa-calendar-week"></i></div>
                    <div class="kpi-text-area">
                        <h3 class="kpi-title">Long Duration Leaves</h3>
                        <p class="kpi-number"><?php echo $kpi_long_leaves; ?></p>
                    </div>
                </div>
            </div>
            <div class="stat-card border-danger">
                <div class="stat-card-content">
                    <div class="icon-wrapper icon-danger"><i class="fas fa-chart-line-down"></i></div>
                    <div class="kpi-text-area">
                        <h3 class="kpi-title">Low Attendance Flags</h3>
                        <p class="kpi-number"><?php echo $kpi_low_attendance_flags; ?></p>
                    </div>
                </div>
            </div>
        </section>

        <section class="content-card">
            <div class="card-header"><i class="fas fa-tasks"></i><h3>Leave Action Queue</h3><span class="count-badge"><?php echo $kpi_total_pending; ?> Pending</span></div>
            <div class="data-table-wrapper">
                <table class="data-table">
                    <thead><tr><th>Student</th><th>Status Flags</th><th>Leave Days</th><th>Attendance</th><th>Forwarded By</th><th>Actions</th></tr></thead>
                    <tbody>
                        <?php if (empty($hod_pending_leaves)): ?>
                            <tr><td colspan="6" style="text-align:center; padding: 3rem; color: var(--text-secondary);">
                                <i class="fas fa-check-circle" style="font-size: 2rem; color: var(--success); margin-bottom: 1rem; display: block;"></i>
                                All clear! No applications are pending your approval.
                            </td></tr>
                        <?php else: foreach ($hod_pending_leaves as $app): 
                                $track_record = get_student_track_record($conn, $app['student_id']);
                            ?>
                            <tr>
                                <td>
                                    <div class="student-info">
                                        <div class="avatar"><?php echo strtoupper(substr($app['student_name'], 0, 1)); ?></div>
                                        <div>
                                            <div class="name"><?php echo htmlspecialchars($app['student_name']); ?></div>
                                            <div class="roll"><?php echo htmlspecialchars($app['roll_number']); ?></div>
                                            <div class="track-record"><i class="fas fa-history"></i><?php echo $track_record['total_leaves']; ?> leaves (<?php echo $track_record['total_days']; ?> days)</div>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <?php if ($app['number_of_days'] >= LONG_LEAVE_THRESHOLD) echo '<span class="status-tag warning">Long Leave</span> '; ?>
                                    <?php if ($app['attendance_percentage'] < LOW_ATTENDANCE_THRESHOLD) echo '<span class="status-tag danger">Low Attendance</span>'; ?>
                                </td>
                                <td style="text-align:center; font-weight:600;"><?php echo htmlspecialchars($app['number_of_days']); ?></td>
                                <td><?php echo generate_attendance_bar($app['attendance_percentage']); ?></td>
                                <td><?php echo htmlspecialchars($app['advisor_name']); ?></td>
                                <td><a href="view_leave_detail.php?id=<?php echo $app['id']; ?>" class="btn btn-outline-secondary"><i class="fas fa-eye"></i> Details</a></td>
                            </tr>
                        <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </section>
        
        <?php else: ?>
        <!-- ======================= FACULTY ADVISOR DASHBOARD (IMPROVED UI) ======================= -->
        <section class="kpi-grid">
            <div class="stat-card border-primary">
                <div class="stat-card-content">
                    <div class="icon-wrapper icon-primary"><i class="fas fa-inbox"></i></div>
                    <div class="kpi-text-area">
                        <h3 class="kpi-title">Pending Leaves</h3>
                        <p class="kpi-number"><?php echo count($advisor_pending_leaves); ?></p>
                    </div>
                </div>
            </div>
            <div class="stat-card border-info">
                <div class="stat-card-content">
                    <div class="icon-wrapper icon-info"><i class="fas fa-calendar-check"></i></div>
                    <div class="kpi-text-area">
                        <h3 class="kpi-title">Pending Pre-ODs</h3>
                        <p class="kpi-number"><?php echo $advisor_pending_pre_ods_count; ?></p>
                    </div>
                </div>
                <div class="kpi-action">
                    <a href="teacher_view_pre_ods.php?status=Pending">Review Now →</a>
                </div>
            </div>
            <div class="stat-card border-success">
                <div class="stat-card-content">
                    <div class="icon-wrapper icon-success"><i class="fas fa-award"></i></div>
                    <div class="kpi-text-area">
                        <h3 class="kpi-title">Pending Post-OD Claims</h3>
                        <p class="kpi-number"><?php echo $advisor_pending_post_ods_count; ?></p>
                    </div>
                </div>
                <div class="kpi-action">
                    <a href="teacher_view_post_ods.php?status=Pending Advisor">Review Now →</a>
                </div>
            </div>
        </section>

        <section class="content-card">
            <div class="card-header"><i class="fas fa-hourglass-half"></i><h3>Pending Leave Requests</h3><span class="count-badge"><?php echo count($advisor_pending_leaves); ?> Pending</span></div>
            <div class="application-list">
                <?php if (empty($advisor_pending_leaves)): ?>
                    <p style="text-align:center; padding: 3rem; color: var(--text-secondary);">
                        <i class="fas fa-thumbs-up" style="font-size: 2rem; color: var(--success); margin-bottom: 1rem; display: block;"></i>
                        All caught up! You have no pending applications to review.
                    </p>
                <?php else: foreach ($advisor_pending_leaves as $app): 
                        $track_record = get_student_track_record($conn, $app['student_id']);
                        $current_attendance = (TOTAL_WORKING_DAYS > 0 ? (TOTAL_WORKING_DAYS - get_past_leave_days($conn, $app['student_id'])) / TOTAL_WORKING_DAYS * 100 : 0);
                    ?>
                    <div class="application-card">
                        <div class="student-avatar" style="background-color: var(--light-brand); color: var(--primary-brand);"><?php echo strtoupper(substr($app['student_name'], 0, 1)); ?></div>
                        <div class="application-info">
                            <h4><?php echo htmlspecialchars($app['student_name'] ?? 'Unknown Student'); ?> (<?php echo htmlspecialchars($app['roll_number']); ?>)</h4>
                            <div class="application-meta">
                                <span><i class="fas fa-calendar-alt"></i> <?php echo date("d M Y", strtotime($app['start_date'])) . " to " . date("d M Y", strtotime($app['end_date'])); ?></span>
                                <span><i class="fas fa-history"></i> Record: <?php echo $track_record['total_leaves']; ?> leaves (<?php echo $track_record['total_days']; ?> days)</span>
                                <div class="meta-attendance-item" style="display:flex; align-items:center; gap:0.5rem"><i class="fas fa-user-check"></i><?php echo generate_attendance_bar($current_attendance); ?></div>
                            </div>
                        </div>
                        <div class="application-actions">
                            <a href="view_leave_detail.php?id=<?php echo $app['id']; ?>" class="btn btn-outline-secondary"><i class="fas fa-info-circle"></i> Details</a>
                            <form action="process_leave_action.php" method="post" style="display:inline;" onsubmit="return confirm('Are you sure you want to forward this to the HOD?')">
                                <input type="hidden" name="leave_id" value="<?php echo $app['id']; ?>">
                                <input type="hidden" name="action" value="advisor_approve">
                                <button type="submit" class="btn btn-success"><i class="fas fa-check"></i> Forward</button>
                            </form>
                        </div>
                    </div>
                <?php endforeach; endif; ?>
            </div>
        </section>

        <?php endif; ?>
    </main>
</div>
</body>
</html>