<?php
require_once 'config.php';// Essential for session variables to work

// Security Check: User must be a logged-in teacher
if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true || !isset($_SESSION["user_type"]) || $_SESSION["user_type"] !== "teacher") {
    header("location: login.php?type=teacher");
    exit;
}

// --- Get User Details from Session (Used for Sidebar) ---
$teacher_id = $_SESSION["id"];
$teacher_name = $_SESSION["full_name"] ?? "Teacher";
$is_hod = $_SESSION['is_hod'] ?? 0;
$user_role = $is_hod ? "Head of Department" : "Faculty Advisor";

// --- Handle Filtering based on URL parameter ---
$allowed_statuses = ['Pending', 'Approved', 'Rejected'];
$filter_status = $_GET['status'] ?? 'Pending';
if (!in_array($filter_status, $allowed_statuses)) {
    $filter_status = 'Pending'; // Default to a safe value
}

// --- Fetch Applications from the database ---
$applications = [];
$sql = "SELECT 
            pod.id, pod.od_type, pod.pre_od_date, pod.reason, pod.status, pod.teacher_remarks, pod.document_path, 
            s.full_name, s.roll_number 
        FROM pre_od_applications AS pod 
        JOIN students AS s ON pod.student_id = s.id 
        WHERE pod.faculty_advisor_id = ? AND pod.status = ?
        ORDER BY pod.pre_od_date DESC";

if ($stmt = mysqli_prepare($conn, $sql)) {
    mysqli_stmt_bind_param($stmt, "is", $teacher_id, $filter_status);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    while ($row = mysqli_fetch_assoc($result)) {
        $applications[] = $row;
    }
    mysqli_stmt_close($stmt);
}

// Helper function to generate status pills
function getStatusPill($status) {
    $class = '';
    $icon = '';
    switch ($status) {
        case 'Approved':
            $class = 'success';
            $icon = 'fa-check-circle';
            break;
        case 'Pending':
            $class = 'pending';
            $icon = 'fa-hourglass-half';
            break;
        case 'Rejected':
            $class = 'danger';
            $icon = 'fa-times-circle';
            break;
    }
    return "<span class='status-pill status-{$class}'><i class='fas {$icon}'></i> " . htmlspecialchars($status) . "</span>";
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Pre-OD Applications</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    
    <!-- STYLE BLOCK 1: FOR DASHBOARD & SIDEBAR LAYOUT -->
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap');

        :root {
            /* These are for the sidebar and main layout */
            --primary-brand: #4A55A2; --light-brand: #A9B4E3; --danger: #DC2626; --sidebar-bg: #111827; --sidebar-text: #9ca3af; --sidebar-text-hover: #ffffff; --content-bg-end: #f8fafc;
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

    <!-- STYLE BLOCK 2: FOR PRE-OD PAGE CONTENT -->
    <style>
        :root {
            /* These are for the content itself */
            --success: #16a34a;
            --success-light: #f0fdf4;
            --danger-content: #dc2626; /* Renamed to avoid conflict with sidebar */
            --danger-light: #fef2f2;
            --pending: #f59e0b;
            --pending-light: #fffbeb;
            --card-bg: #ffffff;
            --text-primary: #1f2937;
            --text-secondary: #6b7280;
            --text-tertiary: #9ca3af;
            --border-color: #e5e7eb;
        }

        /* This content sits inside dashboard-main, so no extra padding needed on page-wrapper */
        .page-wrapper {
            display: grid;
            grid-template-columns: 280px 1fr;
            gap: 2rem;
            max-width: 100%;
            margin: 0 auto;
        }

        .filter-sidebar { background-color: var(--card-bg); border-radius: 16px; padding: 1.5rem; height: fit-content; box-shadow: 0 4px 6px -1px rgb(0 0 0 / 0.05), 0 2px 4px -2px rgb(0 0 0 / 0.05); }
        .filter-header { font-size: 1.1rem; font-weight: 600; padding-bottom: 1rem; margin-bottom: 1rem; border-bottom: 1px solid var(--border-color); display: flex; align-items: center; gap: 0.75rem; }
        .filter-list { list-style: none; display: flex; flex-direction: column; gap: 0.5rem; }
        .filter-list a { display: flex; align-items: center; gap: 0.75rem; padding: 0.75rem 1rem; border-radius: 8px; text-decoration: none; font-weight: 500; color: var(--text-secondary); transition: all 0.2s ease; }
        .filter-list a:hover { background-color: #f4f4f5; color: var(--text-primary); }
        .filter-list a.active { background-color: var(--light-brand); color: var(--primary-brand); }
        .filter-list a i { width: 20px; text-align: center; }
        
        .main-content { min-width: 0; }
        .page-header { display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 2rem; }
        .page-header-title h1 { font-size: 2rem; font-weight: 700; }
        .page-header-title p { font-size: 1rem; color: var(--text-secondary); }
        .btn { display: inline-flex; align-items: center; justify-content:center; gap: 0.5rem; padding: 0.6rem 1.2rem; border-radius: 8px; text-decoration: none; font-weight: 500; transition: all 0.2s; border: 1px solid var(--border-color); background-color: #fff; cursor: pointer; }
        .btn:hover { background-color: #f9fafb; border-color: #d1d5db; }
        .btn i { line-height: 1; }
        .btn-sm { padding: 0.4rem 0.8rem; font-size: 0.875rem; }
        .btn-success { background-color: var(--success); color: white; border-color: var(--success); }
        .btn-success:hover { background-color: #15803d; border-color: #15803d; }
        .btn-danger { background-color: var(--danger-content); color: white; border-color: var(--danger-content); }
        .btn-danger:hover { background-color: #b91c1c; border-color: #b91c1c; }

        .content-card { background-color: var(--card-bg); border-radius: 16px; box-shadow: 0 4px 6px -1px rgb(0 0 0 / 0.05), 0 2px 4px -2px rgb(0 0 0 / 0.05); overflow: hidden; }
        .data-table-wrapper { overflow-x: auto; }
        .data-table { width: 100%; border-collapse: collapse; }
        .data-table thead th { padding: 1rem 1.5rem; text-align: left; background-color: #f9fafb; font-size: 0.8rem; font-weight: 600; color: var(--text-secondary); text-transform: uppercase; letter-spacing: 0.05em; border-bottom: 1px solid var(--border-color); }
        .data-table tbody tr { border-bottom: 1px solid var(--border-color); }
        .data-table tbody tr:last-child { border-bottom: none; }
        .data-table tbody tr:hover { background-color: #f9fafb; }
        .data-table td { padding: 1.25rem 1.5rem; vertical-align: top; }
        .student-name { font-weight: 600; }
        .student-roll { font-size: 0.875rem; color: var(--text-secondary); }
        .event-info { font-weight: 600; }
        .event-type { font-size: 0.875rem; color: var(--text-secondary); }
        .reason-text { max-width: 350px; white-space: pre-wrap; word-wrap: break-word; font-size: 0.9rem; color: var(--text-secondary); }
        .action-cell { display: flex; gap: 0.5rem; }
        .status-pill { display: inline-flex; align-items:center; gap: 0.5rem; font-weight: 500; padding: 0.25rem 0.75rem; border-radius: 9999px; font-size: 0.8rem; }
        .status-pill.status-success { background-color: var(--success-light); color: var(--success); }
        .status-pill.status-danger { background-color: var(--danger-light); color: var(--danger-content); }
        .status-pill.status-pending { background-color: var(--pending-light); color: var(--pending); }
        .empty-state { text-align: center; padding: 4rem; }
        .empty-state .icon { font-size: 3rem; color: var(--primary-brand); background-color: var(--light-brand); width: 80px; height: 80px; line-height: 80px; border-radius: 50%; margin-bottom: 1.5rem; }
        .empty-state h3 { font-size: 1.25rem; font-weight: 600; margin-bottom: 0.5rem; }
        .empty-state p { color: var(--text-secondary); max-width: 350px; margin: 0 auto; }

        /* Modal Styles */
        .modal { display: none; position: fixed; z-index: 1000; left: 0; top: 0; width: 100%; height: 100%; overflow: auto; background-color: rgba(0,0,0,0.5); justify-content: center; align-items: center; }
        .modal-content { background-color: #fefefe; padding: 0; border-radius: 12px; width: 90%; max-width: 500px; box-shadow: 0 10px 15px -3px rgb(0 0 0 / 0.1), 0 4px 6px -4px rgb(0 0 0 / 0.1); animation: fadeIn 0.3s; }
        @keyframes fadeIn { from { opacity: 0; transform: scale(0.95); } to { opacity: 1; transform: scale(1); } }
        .modal-header { padding: 1.5rem; border-bottom: 1px solid var(--border-color); display: flex; justify-content: space-between; align-items: center; }
        .modal-header h2 { font-size: 1.25rem; }
        .modal-body { padding: 1.5rem; }
        .modal-footer { padding: 1.5rem; border-top: 1px solid var(--border-color); background-color: #f9fafb; display: flex; justify-content: flex-end; gap: 0.75rem; border-bottom-left-radius: 12px; border-bottom-right-radius: 12px; }
        textarea.form-control { width: 100%; padding: 0.75rem; border: 1px solid #ccc; border-radius: 8px; resize: vertical; min-height: 100px; font-family: 'Poppins', sans-serif; }
        button.close-btn { cursor: pointer; color: var(--text-tertiary); background: none; border: none; font-size: 1.5rem; }

        @media (max-width: 1200px) {
            .page-wrapper { grid-template-columns: 1fr; }
            .filter-sidebar { margin-bottom: 2rem; }
        }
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
                <div class="avatar"><?php echo strtoupper(substr($teacher_name, 0, 1)); ?></div>
                <h3><?php echo htmlspecialchars($teacher_name); ?></h3>
                <p><?php echo htmlspecialchars($user_role); ?></p>
            </div>
        </div>
        <!-- END: Static Top Section -->

        <!-- START: Scrollable Middle Navigation (Active link is updated) -->
        <nav class="sidebar-nav-container">
            <ul class="sidebar-nav">
                <li><a href="teacher_dashboard.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
                <li><a href="teacher_profile.php"><i class="fas fa-user-circle"></i> Profile</a></li>
                <li><a href="teacher_leave_history.php"><i class="fas fa-history"></i> Leave History</a></li>
                <!-- Conditional Sidebar Links -->
                <?php if (!$is_hod): ?>
                    <!-- THIS IS NOW THE ACTIVE LINK -->
                    <li><a href="teacher_view_pre_ods.php" class="active"><i class="fas fa-calendar-check"></i> Manage Pre-ODs</a></li>
                <?php endif; ?>
                <li><a href="teacher_view_post_ods.php"><i class="fas fa-award"></i> Manage Post-ODs</a></li>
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
        <!-- THIS IS WHERE THE ORIGINAL PAGE CONTENT GOES -->
        <div class="page-wrapper">
            <aside class="filter-sidebar">
                <div class="filter-header">
                    <i class="fas fa-filter"></i>
                    <span>Filter Applications</span>
                </div>
                <ul class="filter-list">
                    <li><a href="?status=Pending" class="<?= $filter_status == 'Pending' ? 'active' : '' ?>"><i class="fas fa-inbox"></i> Pending Review</a></li>
                    <li><a href="?status=Approved" class="<?= $filter_status == 'Approved' ? 'active' : '' ?>"><i class="fas fa-check-circle"></i> Approved</a></li>
                    <li><a href="?status=Rejected" class="<?= $filter_status == 'Rejected' ? 'active' : '' ?>"><i class="fas fa-ban"></i> Rejected</a></li>
                </ul>
            </aside>

            <div class="main-content">
                <div class="page-header">
                    <div class="page-header-title">
                        <h1>Pre-OD Applications</h1>
                        <p>Review and manage student requests for On-Duty.</p>
                    </div>
                </div>

                <div class="content-card">
                    <?php if (empty($applications)): ?>
                        <div class="empty-state">
                            <div class="icon"><i class="fas fa-folder-open"></i></div>
                            <h3>No Applications Found</h3>
                            <p>There are no applications matching the status "<?php echo htmlspecialchars($filter_status); ?>". Try a different filter.</p>
                        </div>
                    <?php else: ?>
                        <div class="data-table-wrapper">
                            <table class="data-table">
                                <thead>
                                    <tr>
                                        <th>Student</th>
                                        <th>Event Info</th>
                                        <th>Reason</th>
                                        <th>Status</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($applications as $app): ?>
                                        <tr>
                                            <td>
                                                <div class="student-name"><?php echo htmlspecialchars($app['full_name']); ?></div>
                                                <div class="student-roll"><?php echo htmlspecialchars($app['roll_number']); ?></div>
                                            </td>
                                            <td>
                                                <div class="event-info"><?php echo date("d M, Y", strtotime($app['pre_od_date'])); ?></div>
                                                <div class="event-type"><?php echo htmlspecialchars($app['od_type']); ?></div>
                                            </td>
                                            <td>
                                                <p class="reason-text"><?php echo htmlspecialchars($app['reason']); ?></p>
                                            </td>
                                            <td><?php echo getStatusPill($app['status']); ?></td>
                                            <td class="action-cell">
                                                <a href="<?php echo htmlspecialchars($app['document_path']); ?>" target="_blank" class="btn btn-sm"><i class="fas fa-file-alt"></i> Proof</a>
                                                <?php if ($filter_status === 'Pending'): ?>
                                                    <button type="button" class="btn btn-sm btn-success action-btn" title="Approve" data-id="<?php echo $app['id']; ?>" data-action="approve"><i class="fas fa-check"></i></button>
                                                    <button type="button" class="btn btn-sm btn-danger action-btn" title="Reject" data-id="<?php echo $app['id']; ?>" data-action="reject"><i class="fas fa-times"></i></button>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </main>
</div>

<!-- Reusable Action Modal (goes outside the main wrapper) -->
<div id="actionModal" class="modal">
    <div class="modal-content">
        <form action="process_pre_od_action.php" method="POST">
            <div class="modal-header">
                <h2 id="modalTitle"></h2>
                <button type="button" class="close-btn" aria-label="Close">×</button>
            </div>
            <div class="modal-body">
                <input type="hidden" name="pre_od_id" id="modal_pre_od_id">
                <input type="hidden" name="action" id="modal_action">
                <label for="modal_remarks" style="font-weight: 600; margin-bottom: 0.5rem; display: block;">Remarks</label>
                <textarea name="remarks" id="modal_remarks" rows="4" class="form-control"></textarea>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn close-btn-footer">Cancel</button>
                <button type="submit" id="modalSubmitBtn" class="btn">Confirm Action</button>
            </div>
        </form>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const modal = document.getElementById('actionModal');
    if (!modal) return;

    const modalCloseBtns = modal.querySelectorAll('.close-btn, .close-btn-footer');
    const actionBtns = document.querySelectorAll('.action-btn');

    const modalTitle = document.getElementById('modalTitle');
    const modalPreOdId = document.getElementById('modal_pre_od_id');
    const modalAction = document.getElementById('modal_action');
    const modalRemarks = document.getElementById('modal_remarks');
    const modalSubmitBtn = document.getElementById('modalSubmitBtn');

    actionBtns.forEach(btn => {
        btn.addEventListener('click', function() {
            const preOdId = this.getAttribute('data-id');
            const action = this.getAttribute('data-action');
            const isApproval = action.includes('approve');

            modalPreOdId.value = preOdId;
            modalAction.value = action;
            
            modalTitle.innerText = isApproval ? 'Approve Application' : 'Reject Application';
            modalSubmitBtn.className = 'btn'; // Reset classes
            modalSubmitBtn.classList.add(isApproval ? 'btn-success' : 'btn-danger');
            
            modalRemarks.placeholder = isApproval ? 'Optional: Add remarks for approval...' : 'A reason for rejection is required...';
            modalRemarks.required = !isApproval; // Rejection requires remarks
            modalRemarks.value = '';
            modal.style.display = 'flex';
            modalRemarks.focus();
        });
    });

    modalCloseBtns.forEach(btn => {
        btn.addEventListener('click', () => modal.style.display = 'none');
    });

    window.addEventListener('click', (event) => {
        if (event.target == modal) {
            modal.style.display = 'none';
        }
    });
});
</script>

</body>
</html>