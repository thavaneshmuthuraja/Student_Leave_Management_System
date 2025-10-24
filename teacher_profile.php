<?php
// This file displays the teacher's profile within the main dashboard layout.
require_once 'config.php'; // Ensures session is started and for DB access

// Security Check: User must be a logged-in teacher. Redirect if not.
if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true || !isset($_SESSION["user_type"]) || $_SESSION["user_type"] !== "teacher") {
    header("location: login.php?type=teacher");
    exit;
}

// --- Get User Details from Session (Used for both Sidebar and Profile Content) ---
$teacher_id = $_SESSION["id"];
$teacher_name = $_SESSION["full_name"] ?? "Teacher";
$teacher_email = $_SESSION["email"] ?? "N/A";
$is_hod = $_SESSION['is_hod'] ?? 0;
$user_role = $is_hod ? "Head of Department" : "Faculty Advisor"; // Base role for sidebar

// --- PROFILE-SPECIFIC DATA FETCHING ---
$department = "N/A";
$designation = "N/A";
$phone_number = "N/A";
$created_at_formatted = "N/A";
$role_specific_info = ""; 
$role_icon = ""; 
$role_name = "Faculty"; // Default role name for profile card

// Fetch core teacher details
$sql = "SELECT department, designation, phone_number, created_at FROM teachers WHERE id = ?";
if ($stmt = mysqli_prepare($conn, $sql)) {
    mysqli_stmt_bind_param($stmt, "i", $teacher_id);
    if (mysqli_stmt_execute($stmt)) {
        mysqli_stmt_bind_result($stmt, $db_department, $db_designation, $db_phone_number, $db_created_at);
        if (mysqli_stmt_fetch($stmt)) {
            $department = !empty($db_department) ? htmlspecialchars($db_department) : "N/A";
            $designation = !empty($db_designation) ? htmlspecialchars($db_designation) : "N/A";
            $phone_number = !empty($db_phone_number) ? htmlspecialchars($db_phone_number) : "N/A";
            if (!empty($db_created_at)) {
                $created_at_formatted = date('F Y', strtotime($db_created_at));
            }
        }
    }
    mysqli_stmt_close($stmt);
}

// --- ROLE-SPECIFIC INFORMATION FETCH for the profile content ---
if ($is_hod) {
    $role_name = "Head of Dept.";
    $role_icon = '<svg xmlns="http://www.w3.org/2000/svg" width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2 4l3 12h14l3-12-6 7-4-7-4 7-6-7zm3 16h14"/></svg>';
    $role_specific_info = "As the <strong>Head of Department</strong>, you are empowered with final approval authority for leave requests within the <strong>" . htmlspecialchars($department) . "</strong> department.";
} else {
    $sql_advisor = "SELECT department, batch, section FROM faculty_advisor_mapping WHERE advisor_id = ?";
    if ($stmt_advisor = mysqli_prepare($conn, $sql_advisor)) {
        mysqli_stmt_bind_param($stmt_advisor, "i", $teacher_id);
        mysqli_stmt_execute($stmt_advisor);
        $result_advisor = mysqli_stmt_get_result($stmt_advisor);
        if ($class_info = mysqli_fetch_assoc($result_advisor)) {
            $role_name = "Faculty Advisor";
            $role_icon = '<svg xmlns="http://www.w3.org/2000/svg" width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"></polygon></svg>';
            $class_str = htmlspecialchars($class_info['department']) . " - " . htmlspecialchars($class_info['section']) . " (Batch " . htmlspecialchars($class_info['batch']) . ")";
            $role_specific_info = "As the designated <strong>Faculty Advisor</strong>, you play a key role in mentoring and managing the attendance of students in <strong>" . $class_str . "</strong>.";
        } else {
            // Role is already "Faculty"
            $role_icon = '<svg xmlns="http://www.w3.org/2000/svg" width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path><circle cx="12" cy="7" r="4"></circle></svg>';
            $role_specific_info = "Your primary focus is on academic excellence and student mentorship. Leave approvals are handled by designated advisors and the HOD.";
        }
        mysqli_stmt_close($stmt_advisor);
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Teacher Profile</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    
    <!-- STYLE BLOCK 1: FOR DASHBOARD & SIDEBAR LAYOUT -->
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap');

        :root {
            --primary-brand: #4A55A2; --light-brand: #A9B4E3; --success: #16A34A; --danger: #DC2626; --warning: #F59E0B; --text-warning: #B45309; --sidebar-bg: #111827; --sidebar-text: #9ca3af; --sidebar-text-hover: #ffffff; --content-bg-start: #eef2f9; --content-bg-end: #fbfaff; --card-bg: rgba(255, 255, 255, 0.8); --text-primary: #1f2937; --text-secondary: #6b7280; --border-color: #e5e7eb; --shadow: 0 10px 30px rgba(0, 0, 0, 0.07); --shadow-sm: 0 4px 20px rgba(0, 0, 0, 0.06);
        }
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: 'Poppins', sans-serif; background-color: var(--content-bg-end); color: var(--text-primary); }
        .dashboard-wrapper { display: grid; grid-template-columns: 260px 1fr; min-height: 100vh; }
        
        .dashboard-main { grid-column: 2 / -1; background-color: var(--content-bg-end); }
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
    
    <!-- STYLE BLOCK 2: FOR PROFILE PAGE CONTENT -->
    <style>
        :root {
            --font-sans: 'Inter', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
            --color-primary: #4f46e5; /* Professional Indigo */
            --color-primary-light: #eef2ff;
            --color-primary-dark: #4338ca;
            --color-text-heading: #1f2937;
            --color-text-body: #4b5563;
            --color-text-muted: #6b7280;
            --color-surface: #ffffff;
            --color-background: #f9fafb;
            --color-border: #e5e7eb;
            --radius: 0.75rem; /* 12px */
            --shadow-md: 0 4px 6px -1px rgb(0 0 0 / 0.1), 0 2px 4px -2px rgb(0 0 0 / 0.1);
            --shadow-lg: 0 10px 15px -3px rgb(0 0 0 / 0.1), 0 4px 6px -4px rgb(0 0 0 / 0.1);
            --transition: 200ms cubic-bezier(0.4, 0, 0.2, 1);
        }
        @import url('https://rsms.me/inter/inter.css');

        .profile-page-container {
            font-family: var(--font-sans);
            background-color: var(--color-background);
            color: var(--color-text-body);
            padding: 2.5rem; /* Matches main dashboard padding */
            position: relative;
            overflow-x: hidden;
            min-height: 100vh;
        }
        
        .profile-page-container::before { content: ''; position: absolute; top: 0; left: 0; width: 100%; height: 100%; z-index: 0; pointer-events: none; background: radial-gradient(circle at 15% 25%, var(--color-primary-light), transparent 50%); opacity: 0.5; }
        .profile-grid-layout { position: relative; z-index: 1; max-width: 1400px; margin: 0 auto; display: grid; grid-template-columns: 350px 1fr; gap: 2rem; }
        .profile-grid-layout .content-card { background: var(--color-surface); border: 1px solid var(--color-border); border-radius: var(--radius); box-shadow: var(--shadow-md); }
        .identity-panel { padding: 2rem; display: flex; flex-direction: column; gap: 2rem; height: fit-content; }
        .user-info { text-align: center; }
        .avatar {
            width: 120px;
            height: 120px;
            border-radius: 50%;
            /* --- MODIFIED SECTION START --- */
            background-color: var(--color-primary-light); /* WAS a dark linear-gradient */
            color: var(--color-primary);                 /* WAS white */
            /* --- MODIFIED SECTION END --- */
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 4rem;
            font-weight: 700;
            margin: 0 auto 1.5rem;
            box-shadow: var(--shadow-lg);
        }
        .user-name { font-size: 1.75rem; font-weight: 700; color: var(--color-text-heading); margin: 0; }
        .user-designation { font-size: 1rem; margin-top: 0.25rem; color: var(--color-text-muted); }
        .quick-stats { display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; }
        .stat-card { background-color: var(--color-background); padding: 1rem; border-radius: 0.75rem; text-align: center; border: 1px solid var(--color-border); }
        .stat-value { font-size: 1.1rem; font-weight: 600; color: var(--color-text-heading); }
        .stat-label { font-size: 0.8rem; text-transform: uppercase; letter-spacing: 0.5px; color: var(--color-text-muted);}
        .panel-actions { display: flex; flex-direction: column; gap: 0.75rem; }
        .btn { display: flex; align-items: center; justify-content: center; gap: 0.75rem; padding: 0.8rem 1rem; border-radius: 0.5rem; font-weight: 600; text-decoration: none; border: 1px solid transparent; transition: var(--transition); cursor: pointer; }
        .btn-primary { background-color: var(--color-primary); color: white; border-color: var(--color-primary); }
        .btn-primary:hover { background-color: var(--color-primary-dark); border-color: var(--color-primary-dark); transform: translateY(-2px); }
        .btn-secondary { background: var(--color-surface); color: var(--color-text-body); border-color: var(--color-border); }
        .btn-secondary:hover { background: var(--color-background); color: var(--color-text-heading); border-color: #d1d5db; }
        .workspace { display: flex; flex-direction: column; gap: 2rem; }
        .content-block { padding: 2.5rem; }
        .block-title { font-size: 1.5rem; font-weight: 600; color: var(--color-text-heading); margin: 0 0 2rem 0; display: flex; align-items: center; gap: 1rem; padding-bottom: 1rem; border-bottom: 1px solid var(--color-border); }
        .block-title .icon { color: var(--color-primary); }
        .role-summary { display: flex; align-items: flex-start; gap: 2rem; }
        .role-icon-lg { flex-shrink: 0; width: 64px; height: 64px; display: flex; align-items: center; justify-content: center; background-color: var(--color-primary-light); color: var(--color-primary); border-radius: 50%; }
        .role-description p { margin: 0; font-size: 1.1rem; line-height: 1.7; }
        .role-description strong { font-weight: 600; color: var(--color-text-heading); }
        .details-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 2rem; }
        .detail-item dt { font-size: 0.9rem; margin-bottom: 0.5rem; color: var(--color-text-muted); }
        .detail-item dd { margin: 0; font-size: 1.1rem; font-weight: 500; color: var(--color-text-heading); word-break: break-all; }
        @media (max-width: 1200px) { .profile-grid-layout { grid-template-columns: 1fr; } }
        @media (max-width: 768px) { .profile-page-container { padding: 1rem; } .profile-grid-layout { gap: 1rem; } .content-block { padding: 1.5rem; } }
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
                <li><a href="teacher_profile.php" class="active"><i class="fas fa-user-circle"></i> Profile</a></li>
                <li><a href="teacher_leave_history.php"><i class="fas fa-history"></i> Leave History</a></li>
                <!-- Conditional Sidebar Links -->
                <?php if (!$is_hod): ?>
                    <li><a href="teacher_view_pre_ods.php"><i class="fas fa-calendar-check"></i> Manage Pre-ODs</a></li>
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
        <!-- Main content is now the PROFILE PAGE HTML -->
        <div class="profile-page-container">
            <div class="profile-grid-layout">
                <aside class="identity-panel content-card">
                    <div class="user-info">
                        <div class="avatar"><?php echo strtoupper(substr($teacher_name, 0, 1)); ?></div>
                        <h1 class="user-name"><?php echo htmlspecialchars($teacher_name); ?></h1>
                        <p class="user-designation"><?php echo htmlspecialchars($designation); ?></p>
                    </div>
                    
                    <div class="quick-stats">
                        <div class="stat-card">
                            <div class="stat-value"><?php echo htmlspecialchars($role_name); ?></div>
                            <div class="stat-label">Role</div>
                        </div>
                        <div class="stat-card">
                            <div class="stat-value"><?php echo $created_at_formatted; ?></div>
                            <div class="stat-label">Member Since</div>
                        </div>
                    </div>

                    <div class="panel-actions">
                        <a href="edit_profile_teacher.php" class="btn btn-primary">
                            <svg xmlns="http://www.w3.org/2000/svg" width="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path></svg>
                            Edit Profile
                        </a>
                        <a href="teacher_dashboard.php" class="btn btn-secondary">
                            <svg xmlns="http://www.w3.org/2000/svg" width="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path><polyline points="9 22 9 12 15 12 15 22"></polyline></svg>
                            View Dashboard
                        </a>
                        <a href="forgot_password.php?type=teacher" class="btn btn-secondary">
                            <svg xmlns="http://www.w3.org/2000/svg" width="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect><path d="M7 11V7a5 5 0 0 1 10 0v4"></path></svg>
                            Change Password
                        </a>
                    </div>
                </aside>

                <div class="workspace">
                    <section class="content-card content-block">
                        <h2 class="block-title">
                            <span class="icon"><?php echo $role_icon; ?></span>
                            Your Role & Responsibilities
                        </h2>
                        <div class="role-summary">
                            <div class="role-icon-lg"><?php echo $role_icon; ?></div>
                            <div class="role-description">
                                <p><?php echo $role_specific_info; ?></p>
                            </div>
                        </div>
                    </section>

                    <section class="content-card content-block">
                        <h2 class="block-title">
                            <span class="icon"><svg xmlns="http://www.w3.org/2000/svg" width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M13 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V9z"></path><polyline points="13 2 13 9 20 9"></polyline></svg></span>
                            Contact & Account Details
                        </h2>
                        <dl class="details-grid">
                            <div class="detail-item">
                                <dt>Full Name</dt>
                                <dd><?php echo htmlspecialchars($teacher_name); ?></dd>
                            </div>
                            <div class="detail-item">
                                <dt>Department</dt>
                                <dd><?php echo $department; ?></dd>
                            </div>
                            <div class="detail-item">
                                <dt>Email Address</dt>
                                <dd><?php echo htmlspecialchars($teacher_email); ?></dd>
                            </div>
                            <div class="detail-item">
                                <dt>Phone Number</dt>
                                <dd><?php echo $phone_number; ?></dd>
                            </div>
                        </dl>
                    </section>
                </div>
            </div>
        </div>
    </main>
</div>
</body>
</html>