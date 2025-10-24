<?php
require_once 'config.php'; // Ensures session is started and for DB access

// Security Check: Ensure the user is a logged-in teacher
if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true || !isset($_SESSION["user_type"]) || $_SESSION["user_type"] !== "teacher") {
    header("location: login.php?type=teacher");
    exit;
}

// Get user details from session for sidebar and content
$teacher_id = $_SESSION["id"];
$is_hod = $_SESSION['is_hod'] ?? 0;
$department = $_SESSION['department'] ?? 'N/A';
$teacher_name = $_SESSION['full_name'] ?? 'Teacher';
$user_role = $is_hod ? "Head of Department" : "Faculty Advisor";

$page_title = "";
$filtered_applications = [];

// --- Filter Logic: Get values from URL ---
$filter_status = $_GET['status'] ?? '';
$filter_leave_category = $_GET['leave_category'] ?? '';
$filter_start_date = $_GET['start_date'] ?? '';
$filter_end_date = $_GET['end_date'] ?? '';
$is_filter_active = !empty($filter_status) || !empty($filter_leave_category) || !empty($filter_start_date) || !empty($filter_end_date);

// --- Base SQL and WHERE clause based on role ---
$sql_base = "
    SELECT la.id, la.start_date, la.end_date, la.status, la.leave_category, s.full_name, s.roll_number, s.section
    FROM leave_applications la
    JOIN students s ON la.student_id = s.id
";
$where_clauses = [];
$params = [];
$param_types = "";

if ($is_hod) {
    $page_title = "Filter Department Leave History";
    $where_clauses[] = "s.department = ?";
    $params[] = $department;
    $param_types .= "s";
} else {
    $page_title = "Filter Advisee Leave History";
    $where_clauses[] = "la.faculty_advisor_id = ?";
    $params[] = $teacher_id;
    $param_types .= "i";
}

// --- Fetch distinct leave categories for the filter dropdown (Role-Aware) ---
$distinct_leave_categories = [];
$sql_leave_categories = "SELECT DISTINCT la.leave_category FROM leave_applications la JOIN students s ON la.student_id = s.id WHERE " . $where_clauses[0];
if ($stmt_categories = mysqli_prepare($conn, $sql_leave_categories)) {
    $role_param = [$params[0]];
    $role_param_type = substr($param_types, 0, 1);
    mysqli_stmt_bind_param($stmt_categories, $role_param_type, ...$role_param);
    mysqli_stmt_execute($stmt_categories);
    $result_categories = mysqli_stmt_get_result($stmt_categories);
    while ($row = mysqli_fetch_assoc($result_categories)) { $distinct_leave_categories[] = $row['leave_category']; }
    mysqli_stmt_close($stmt_categories);
}

// --- Add more WHERE clauses based on active filters ---
if ($is_filter_active) {
    $current_where_clauses = $where_clauses;
    $current_params = $params;
    $current_param_types = $param_types;

    if (!empty($filter_status)) {
        if ($filter_status === 'pending') $current_where_clauses[] = "la.status IN ('Pending Advisor', 'Pending HOD')";
        elseif ($filter_status === 'rejected') $current_where_clauses[] = "la.status IN ('Rejected by Advisor', 'Rejected by HOD')";
        else {
            $current_where_clauses[] = "la.status = ?";
            $current_params[] = $filter_status;
            $current_param_types .= "s";
        }
    }
    if (!empty($filter_leave_category)) {
        $current_where_clauses[] = "la.leave_category = ?";
        $current_params[] = $filter_leave_category;
        $current_param_types .= "s";
    }
    if (!empty($filter_start_date)) {
        $current_where_clauses[] = "la.end_date >= ?";
        $current_params[] = $filter_start_date;
        $current_param_types .= "s";
    }
    if (!empty($filter_end_date)) {
        $current_where_clauses[] = "la.start_date <= ?";
        $current_params[] = $filter_end_date;
        $current_param_types .= "s";
    }

    // --- Execute the final query ---
    $sql_final = $sql_base . " WHERE " . implode(" AND ", $current_where_clauses) . " ORDER BY la.last_updated_date DESC";
    if ($stmt_filtered = mysqli_prepare($conn, $sql_final)) {
        if (!empty($current_params)) {
            mysqli_stmt_bind_param($stmt_filtered, $current_param_types, ...$current_params);
        }
        mysqli_stmt_execute($stmt_filtered);
        $result_filtered = mysqli_stmt_get_result($stmt_filtered);
        while ($row = mysqli_fetch_assoc($result_filtered)) {
            $filtered_applications[] = $row;
        }
        mysqli_stmt_close($stmt_filtered);
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Advanced Leave Filter</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    
    <!-- JS Libraries for PDF Export -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js"></script>

    <!-- STYLE BLOCK 1: FOR DASHBOARD & SIDEBAR LAYOUT -->
    <style>
        :root {
            /* Sidebar and layout variables */
            --primary-brand: #4A55A2; --light-brand: #A9B4E3; --danger: #DC2626; --sidebar-bg: #111827; --sidebar-text: #9ca3af; --sidebar-text-hover: #ffffff; --content-bg-end: #f4f7fc;
        }
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: 'Poppins', sans-serif; background-color: var(--content-bg-end); }
        .dashboard-wrapper { display: grid; grid-template-columns: 260px 1fr; min-height: 100vh; }
        
        .dashboard-main { grid-column: 2 / -1; background-color: var(--content-bg-end); padding: 2.5rem; }
        .dashboard-sidebar { 
            background-color: var(--sidebar-bg); color: var(--sidebar-text); display: flex; flex-direction: column; padding: 1.5rem; position: fixed; height: 100%; width: 260px; z-index: 10; border-right: 1px solid rgba(255, 255, 255, 0.1); 
        }
        .sidebar-nav-container { flex-grow: 1; overflow-y: auto; margin-top: 1rem; padding-right: 10px; }
        .sidebar-nav-container::-webkit-scrollbar { width: 6px; }
        .sidebar-nav-container::-webkit-scrollbar-track { background: transparent; }
        .sidebar-nav-container::-webkit-scrollbar-thumb { background-color: #4b5563; border-radius: 6px; }
        .sidebar-nav-container::-webkit-scrollbar-thumb:hover { background-color: #6b7280; }
        .sidebar-header { display: flex; align-items: center; gap: 1rem; padding-bottom: 1.5rem; margin-bottom: 1.5rem; border-bottom: 1px solid rgba(255, 255, 255, 0.1); }
        .sidebar-header .logo-icon { font-size: 1.8rem; color: var(--primary-brand); }
        .sidebar-header h2 { font-size: 1.25rem; font-weight: 600; color: #fff; margin: 0; }
        .user-profile { text-align: center; }
        .user-profile .avatar { width: 80px; height: 80px; border-radius: 50%; background-color: var(--light-brand); color: var(--primary-brand); display: inline-flex; align-items: center; justify-content: center; font-size: 2rem; font-weight: 600; margin-bottom: 1rem; border: 3px solid var(--primary-brand); }
        .user-profile h3 { color: #fff; font-size: 1.1rem; font-weight: 500; margin: 0; }
        .user-profile p { font-size: 0.85rem; color: var(--light-brand); }
        .sidebar-nav { list-style: none; padding:0; }
        .sidebar-nav li a { display: flex; align-items: center; gap: 0.8rem; padding: 0.8rem 1rem; text-decoration: none; color: var(--sidebar-text); border-radius: 8px; transition: all 0.2s ease-in-out; font-weight: 500; }
        .sidebar-nav li a:hover, .sidebar-nav li a.active { background-color: var(--primary-brand); color: var(--sidebar-text-hover); }
        .sidebar-nav li a i { width: 20px; text-align: center; }
        .sidebar-footer { padding-top: 1.5rem; border-top: 1px solid rgba(255, 255, 255, 0.1); }
        .sidebar-footer .sidebar-nav li a:hover { background-color: var(--danger); }
    </style>

    <!-- STYLE BLOCK 2: FOR FILTER PAGE CONTENT (HARMONIZED) -->
    <style>
        :root {
            /* Using Inter font for content clarity */
            --font-family-content: 'Inter', sans-serif;
            --card-bg: #ffffff;
            --primary-text: #2c3e50;
            --secondary-text: #7f8c8d;
            --border-color: #ecf0f1;
            --shadow: 0 8px 25px rgba(0, 0, 0, 0.05);
            --border-radius: 12px;
        }
        .container { max-width: 1200px; margin: 0 auto; font-family: var(--font-family-content); }

        .page-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem; }
        .page-header h2 { font-size: 1.75rem; font-weight: 700; margin: 0; }
        .button { text-decoration: none; padding: 0.75rem 1.5rem; border-radius: 8px; font-weight: 600; border: none; cursor: pointer; transition: all 0.2s ease; display: inline-flex; gap: 0.5rem; align-items: center; }
        .button-primary { background-color: var(--primary-brand); color: white; }
        .button-primary:hover { background-color: #3e4a8f; }
        .button-link { background: none; color: var(--secondary-text); text-decoration: underline; border: none; padding: 0; font-size: inherit; }

        .filter-panel { background: var(--card-bg); border-radius: var(--border-radius); box-shadow: var(--shadow); margin-bottom: 2rem; }
        .filter-panel summary { font-size: 1.2rem; font-weight: 600; padding: 1.5rem; cursor: pointer; list-style: none; display: flex; justify-content: space-between; align-items: center;}
        .filter-panel summary::-webkit-details-marker { display: none; }
        .filter-panel summary::after { content: '▼'; font-size: 0.8rem; transition: transform 0.2s; }
        .filter-panel[open] summary::after { transform: rotate(180deg); }
        .filter-content { padding: 0 1.5rem 1.5rem; border-top: 1px solid var(--border-color); }
        
        .filter-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 1rem; }
        .form-group { display: flex; flex-direction: column; }
        .form-group label { margin-bottom: 0.5rem; font-weight: 500; color: var(--secondary-text); font-size: 0.9rem; }
        .form-group select, .form-group input { padding: 0.75rem; border: 1px solid #dcdfe6; border-radius: 8px; font-size: 1rem; background-color: #fff; }
        .filter-actions { margin-top: 1.5rem; display: flex; justify-content: flex-end; gap: 1rem; flex-wrap: wrap; align-items: center; }

        .results-header { margin-bottom: 1rem; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem; }
        .results-header h3 { font-size: 1.2rem; font-weight: 600; margin: 0; }
        .export-options { display: flex; gap: 0.75rem; }
        .button-export { background-color: #27ae60; color: white; }
        .button-export:hover { background-color: #229954; }
        .button-export-pdf { background-color: #c0392b; color: white; }
        .button-export-pdf:hover { background-color: #a93226; }
        
        .application-list { display: grid; gap: 1.5rem; }
        .leave-card { background: var(--card-bg); border-radius: var(--border-radius); box-shadow: var(--shadow); display: flex; flex-direction: column; }
        
        .card-header { padding: 1.25rem; display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid #f0f0f0; }
        .card-header h4 { margin: 0; font-size: 1.15rem; }
        .status-tag { padding: 0.25rem 0.75rem; border-radius: 20px; font-size: 0.8rem; font-weight: 700; text-transform: uppercase; }
        .status-approved { background-color: #d4edda; color: #155724; }
        .status-rejected-by-advisor, .status-rejected-by-hod { background-color: #f8d7da; color: #721c24; }
        .status-pending-advisor, .status-pending-hod { background-color: #fff3cd; color: #856404; }

        .card-body { padding: 1.25rem; display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 1.25rem; }
        .detail-item { display: flex; align-items: start; gap: 0.75rem; }
        .detail-item svg { flex-shrink: 0; width: 20px; height: 20px; color: var(--primary-brand); margin-top: 2px; }
        .detail-item-content strong { display: block; margin-bottom: 0.25rem; font-weight: 600; }
        .detail-item-content span { color: var(--secondary-text); }
        .detail-item-content a { color: var(--primary-brand); text-decoration: none; font-weight: 600; }
        .detail-item-content a:hover { text-decoration: underline; }

        .empty-state { text-align: center; padding: 4rem 2rem; background-color: var(--card-bg); border-radius: var(--border-radius); box-shadow: var(--shadow); }
        .empty-state svg { width: 60px; height: 60px; color: var(--primary-brand); margin-bottom: 1rem; }
        .empty-state h3 { font-size: 1.5rem; margin: 0 0 0.5rem 0; }
        .empty-state p { margin: 0; color: var(--secondary-text); }
        
        /* Hidden content for PDF generator */
        .pdf-generator { position: absolute; left: -9999px; top: -9999px; width: 800px; padding: 20px; background: white; font-family: 'Helvetica', sans-serif; }
        .pdf-header { text-align: center; margin-bottom: 20px; padding-bottom: 15px; border-bottom: 2px solid var(--primary-brand); }
        .pdf-title { font-size: 24px; color: var(--primary-brand); margin-bottom: 5px; }
        .pdf-subtitle { font-size: 14px; color: #7f8c8d; }
        .pdf-table { width: 100%; border-collapse: collapse; margin-top: 15px; }
        .pdf-table th { background-color: #f1f5ff; padding: 10px; text-align: left; border: 1px solid #dee2e6; font-size: 12px; }
        .pdf-table td { padding: 8px 10px; border: 1px solid #dee2e6; font-size: 12px; }
        .pdf-footer { margin-top: 30px; text-align: center; font-size: 12px; color: #7f8c8d; }
    </style>
</head>
<body>

<div class="dashboard-wrapper">
    <aside class="dashboard-sidebar">
        <!-- Sidebar content -->
        <div>
            <div class="sidebar-header">
                <i class="fas fa-university logo-icon"></i>
                <h2>Dashboard</h2>
            </div>
            <div class="user-profile">
                <div class="avatar"><?php echo strtoupper(substr($teacher_name, 0, 1)); ?></div>
                <h3><?php echo htmlspecialchars($teacher_name); ?></h3>
                <p><?php echo htmlspecialchars($user_role); ?></p>
            </div>
        </div>
        <nav class="sidebar-nav-container">
            <ul class="sidebar-nav">
                <li><a href="teacher_dashboard.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
                <li><a href="teacher_profile.php"><i class="fas fa-user-circle"></i> Profile</a></li>
                <li><a href="teacher_leave_history.php"><i class="fas fa-history"></i> Leave History</a></li>
                <?php if (!$is_hod): ?>
                    <li><a href="teacher_view_pre_ods.php"><i class="fas fa-calendar-check"></i> Manage Pre-ODs</a></li>
                <?php endif; ?>
                <li><a href="teacher_view_post_ods.php"><i class="fas fa-award"></i> Manage Post-ODs</a></li>
                <li><a href="view_student_attendance.php"><i class="fas fa-chart-bar"></i> Student Attendance</a></li>
                <li><a href="teacher_filter_leaves.php" class="active"><i class="fas fa-search"></i> Advanced Search</a></li>
            </ul>
        </nav>
        <div class="sidebar-footer">
            <ul class="sidebar-nav">
                <li><a href="logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
            </ul>
        </div>
    </aside>

    <main class="dashboard-main">
        <div class="container">
            <div class="page-header">
                <h2><?php echo htmlspecialchars($page_title); ?></h2>
            </div>

            <details class="filter-panel" <?php echo ($is_filter_active) ? 'open' : ''; ?>>
                <summary>Filter Options</summary>
                <div class="filter-content">
                    <form action="" method="GET">
                        <div class="filter-grid">
                            <div class="form-group">
                                <label for="status">Status</label>
                                <select name="status" id="status">
                                    <option value="">All Statuses</option>
                                    <option value="pending" <?php echo ($filter_status == 'pending') ? 'selected' : ''; ?>>All Pending</option>
                                    <option value="Approved" <?php echo ($filter_status == 'Approved') ? 'selected' : ''; ?>>Approved</option>
                                    <option value="rejected" <?php echo ($filter_status == 'rejected') ? 'selected' : ''; ?>>All Rejected</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label for="leave_category">Leave Category</label>
                                <select name="leave_category" id="leave_category">
                                    <option value="">All Categories</option>
                                    <?php foreach ($distinct_leave_categories as $category): ?>
                                        <option value="<?php echo htmlspecialchars($category); ?>" <?php echo ($filter_leave_category == $category) ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($category); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="form-group">
                                <label for="start_date">Leave From</label>
                                <input type="date" name="start_date" id="start_date" value="<?php echo htmlspecialchars($filter_start_date); ?>">
                            </div>
                            <div class="form-group">
                                <label for="end_date">Leave To</label>
                                <input type="date" name="end_date" id="end_date" value="<?php echo htmlspecialchars($filter_end_date); ?>">
                            </div>
                        </div>
                        <div class="filter-actions">
                            <a href="teacher_filter_leaves.php" class="button button-link">Clear Filters</a>
                            <button type="submit" class="button button-primary">Apply Filters</button>
                        </div>
                    </form>
                </div>
            </details>

            <?php if ($is_filter_active): ?>
                <div class="results-header">
                    <h3>Filtered Results (<?php echo count($filtered_applications); ?> found)</h3>
                    <?php if (!empty($filtered_applications)): ?>
                        <div class="export-options">
                            <button class="button button-export" onclick="exportToExcel()">
                                <i class="fas fa-file-excel"></i> Export Excel
                            </button>
                            <button class="button button-export-pdf" onclick="generatePDF()">
                                <i class="fas fa-file-pdf"></i> Export PDF
                            </button>
                        </div>
                    <?php endif; ?>
                </div>
                
                <?php if (!empty($filtered_applications)): ?>
                    <div class="application-list">
                        <?php foreach ($filtered_applications as $app): ?>
                        <div class="leave-card">
                            <div class="card-header">
                                <h4><?php echo htmlspecialchars($app['full_name']); ?></h4>
                                <?php $status_class = strtolower(str_replace(' ', '-', htmlspecialchars($app['status']))); ?>
                                <span class="status-tag status-<?php echo $status_class; ?>">
                                    <?php echo htmlspecialchars($app['status']); ?>
                                </span>
                            </div>
                            <div class="card-body">
                                <div class="detail-item">
                                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path></svg>
                                    <div class="detail-item-content">
                                        <strong>Student Info</strong>
                                        <span>Section: <?php echo htmlspecialchars($app['section']); ?> (Roll: <?php echo htmlspecialchars($app['roll_number']); ?>)</span>
                                    </div>
                                </div>
                                 <div class="detail-item">
                                     <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 4h5m-5 4h5"></path></svg>
                                    <div class="detail-item-content">
                                        <strong>Leave Category</strong>
                                        <span><?php echo htmlspecialchars($app['leave_category']); ?></span>
                                    </div>
                                </div>
                                <div class="detail-item">
                                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg>
                                    <div class="detail-item-content">
                                        <strong>Leave Dates</strong>
                                        <span>
                                            <?php echo htmlspecialchars(date("d M, Y", strtotime($app['start_date']))) . " to " . htmlspecialchars(date("d M, Y", strtotime($app['end_date']))); ?>
                                        </span>
                                    </div>
                                </div>
                                <div class="detail-item">
                                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                                    <div class="detail-item-content">
                                        <strong>Details</strong>
                                        <span><a href="view_leave_detail.php?id=<?php echo $app['id']; ?>">View Full Application</a></span>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="empty-state">
                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                        <h3>No Applications Found</h3>
                        <p>No leave applications match your current filter criteria. Try adjusting your search.</p>
                    </div>
                <?php endif; ?>
            <?php else: ?>
                <div class="empty-state">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2a1 1 0 01-1 1H4a1 1 0 01-1-1V4zM3 10a1 1 0 011-1h6a1 1 0 011 1v10a1 1 0 01-1 1H4a1 1 0 01-1-1V10zM15 10a1 1 0 011-1h2a1 1 0 011 1v10a1 1 0 01-1 1h-2a1 1 0 01-1-1V10z"></path></svg>
                    <h3>Search for Leave Applications</h3>
                    <p>Use the filter options above to begin searching through the application history.</p>
                </div>
            <?php endif; ?>
        </div>
    </main>
</div>

<!-- Hidden PDF generator container -->
<div id="pdfGenerator" class="pdf-generator">
    <div class="pdf-header">
        <h2 class="pdf-title"><?php echo htmlspecialchars($page_title); ?></h2>
        <div class="pdf-subtitle">Generated on <?php echo date('d M, Y H:i'); ?></div>
        <div class="pdf-subtitle">Generated by: <?php echo htmlspecialchars($teacher_name); ?></div>
        <div class="pdf-subtitle">Filter Criteria: 
            <?php 
                $criteria = [];
                if ($filter_status) $criteria[] = "Status: $filter_status";
                if ($filter_leave_category) $criteria[] = "Category: $filter_leave_category";
                if ($filter_start_date) $criteria[] = "From: " . date('d M Y', strtotime($filter_start_date));
                if ($filter_end_date) $criteria[] = "To: " . date('d M Y', strtotime($filter_end_date));
                echo htmlspecialchars(implode(', ', $criteria));
            ?>
        </div>
    </div>
    
    <table class="pdf-table">
        <thead>
            <tr>
                <th>Student</th>
                <th>Roll No.</th>
                <th>Section</th>
                <th>Leave Category</th>
                <th>Leave Dates</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($filtered_applications as $app): ?>
            <tr>
                <td><?php echo htmlspecialchars($app['full_name']); ?></td>
                <td><?php echo htmlspecialchars($app['roll_number']); ?></td>
                <td><?php echo htmlspecialchars($app['section']); ?></td>
                <td><?php echo htmlspecialchars($app['leave_category']); ?></td>
                <td><?php echo htmlspecialchars(date("d M, Y", strtotime($app['start_date'])) . " - " . date("d M, Y", strtotime($app['end_date']))); ?></td>
                <td><?php echo htmlspecialchars($app['status']); ?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    
    <div class="pdf-footer">
        <?php echo date('d M, Y H:i'); ?> | Page 1 of 1 | Total Records: <?php echo count($filtered_applications); ?>
    </div>
</div>

<!-- Export Functions -->
<script>
    function exportToExcel() {
        let tableHtml = `
            <html>
                <head>
                    <meta charset="UTF-8">
                    <style>
                        table { border-collapse: collapse; width: 100%; font-family: sans-serif; }
                        th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
                        th { background-color: #f2f2f2; font-weight: bold; }
                        h1, p { text-align: center; font-family: sans-serif; }
                    </style>
                </head>
                <body>
                    <h1><?php echo addslashes(htmlspecialchars($page_title)); ?></h1>
                    <p>Generated on: ${new Date().toLocaleString()}</p>
                    <p>Filter Criteria: 
                        <?php 
                            $criteria_js = [];
                            if ($filter_status) $criteria_js[] = "Status: $filter_status";
                            if ($filter_leave_category) $criteria_js[] = "Category: $filter_leave_category";
                            if ($filter_start_date) $criteria_js[] = "From: " . date('d M Y', strtotime($filter_start_date));
                            if ($filter_end_date) $criteria_js[] = "To: " . date('d M Y', strtotime($filter_end_date));
                            echo addslashes(htmlspecialchars(implode(', ', $criteria_js)));
                        ?>
                    </p>
                    <table>
                        <thead>
                            <tr>
                                <th>Student</th><th>Roll No.</th><th>Section</th><th>Leave Category</th><th>Leave Dates</th><th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
        `;
        
        <?php foreach ($filtered_applications as $app): ?>
            tableHtml += `
                <tr>
                    <td><?php echo addslashes(htmlspecialchars($app['full_name'])); ?></td>
                    <td><?php echo addslashes(htmlspecialchars($app['roll_number'])); ?></td>
                    <td><?php echo addslashes(htmlspecialchars($app['section'])); ?></td>
                    <td><?php echo addslashes(htmlspecialchars($app['leave_category'])); ?></td>
                    <td><?php echo addslashes(htmlspecialchars(date("d M, Y", strtotime($app['start_date'])) . " - " . date("d M, Y", strtotime($app['end_date'])))); ?></td>
                    <td><?php echo addslashes(htmlspecialchars($app['status'])); ?></td>
                </tr>
            `;
        <?php endforeach; ?>
        
        tableHtml += `</tbody></table></body></html>`;
        
        const blob = new Blob([tableHtml], {type: 'application/vnd.ms-excel'});
        const url = URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = url;
        a.download = 'filtered_leave_history_<?php echo date('Ymd_His'); ?>.xls';
        document.body.appendChild(a);
        a.click();
        document.body.removeChild(a);
        URL.revokeObjectURL(url);
    }
    
    function generatePDF() {
        const button = document.querySelector('.button-export-pdf');
        const originalText = button.innerHTML;
        button.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Generating...';
        button.disabled = true;
        
        setTimeout(() => {
            try {
                const { jsPDF } = window.jspdf;
                const doc = new jsPDF('p', 'mm', 'a4');
                const element = document.getElementById('pdfGenerator');
                
                html2canvas(element, { scale: 2, useCORS: true, logging: false })
                    .then(canvas => {
                        const imgData = canvas.toDataURL('image/png');
                        const imgWidth = 190; // A4 width in mm, with margins
                        const pageHeight = 295; // A4 height in mm
                        const imgHeight = (canvas.height * imgWidth) / canvas.width;
                        let heightLeft = imgHeight;
                        let position = 10; // Top margin

                        doc.addImage(imgData, 'PNG', 10, position, imgWidth, imgHeight);
                        heightLeft -= (pageHeight - 20); // 20 for top/bottom margins

                        while (heightLeft >= 0) {
                            position = heightLeft - imgHeight;
                            doc.addPage();
                            doc.addImage(imgData, 'PNG', 10, position, imgWidth, imgHeight);
                            heightLeft -= (pageHeight - 20);
                        }
                        
                        doc.save('filtered_leave_history_<?php echo date('Ymd_His'); ?>.pdf');
                        
                        button.innerHTML = originalText;
                        button.disabled = false;
                    })
                    .catch(err => {
                        console.error("html2canvas error: ", err);
                        alert('Error capturing content for PDF. See console for details.');
                        button.innerHTML = originalText;
                        button.disabled = false;
                    });
            } catch (error) {
                console.error('PDF generation error:', error);
                alert('Error generating PDF. Please try again.');
                button.innerHTML = originalText;
                button.disabled = false;
            }
        }, 200);
    }
</script>

</body>
</html>