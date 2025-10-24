<?php
// THIS PHP CODE IS UNCHANGED, AS REQUESTED
require_once 'config.php';

// Check if the user is logged in and is a teacher
if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true || !isset($_SESSION["user_type"]) || $_SESSION["user_type"] !== "teacher") {
    header("location: login.php?type=teacher");
    exit;
}

// Get teacher data from session
$teacher_id = $_SESSION["id"];
$teacher_name = $_SESSION["name"];
$teacher_username = $_SESSION["username"];
$teacher_email = $_SESSION["email"];

// Fetch additional details from the database
$department = $designation = $phone_number = $created_at_formatted = "N/A";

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
                $date = new DateTime($db_created_at);
                $created_at_formatted = $date->format('F j, Y, g:i a');
            }
        }
    } else {
        error_log("Error fetching teacher profile details: " . mysqli_stmt_error($stmt));
    }
    mysqli_stmt_close($stmt);
}

// Set a title for the header
$page_title = "Teacher Profile";
include 'partials/header.php';
?>

<!-- =================================================================== -->
<!-- NEW PROFESSIONAL UI - HTML & CSS START HERE                         -->
<!-- =================================================================== -->

<style>
    :root {
      --primary-color: #4a69bd; --primary-dark: #3c5aa6; --primary-light: #6a89cc;
      --light-gray: #f5f7fb; --medium-gray: #e1e5ee; --dark-gray: #4a5568;
      --text-color: #2d3748; --text-muted: #6c757d; --white: #ffffff;
      --success: #2ecc71; --warning: #f1c40f; --danger: #e74c3c;
      --box-shadow: 0 4px 20px rgba(0, 0, 0, 0.06); --border-radius: 12px;
    }
    body { background-color: var(--light-gray); } /* Match the app background */

    .profile-layout {
        display: flex;
        gap: 30px;
        max-width: 1400px;
        margin: 20px auto;
        padding: 0 20px;
    }

    /* --- Sidebar --- */
    .profile-sidebar {
        flex-basis: 280px;
        flex-shrink: 0;
        background-color: var(--white);
        border-radius: var(--border-radius);
        box-shadow: var(--box-shadow);
        padding: 30px 0;
        height: fit-content;
    }
    .sidebar-user-info { text-align: center; padding: 0 20px; border-bottom: 1px solid var(--medium-gray); padding-bottom: 25px; margin-bottom: 20px; }
    .sidebar-user-info .avatar-image { border: 4px solid var(--white); box-shadow: 0 4px 10px rgba(0,0,0,0.1); }
    .sidebar-user-info .user-name { font-size: 18px; font-weight: 600; margin: 15px 0 5px 0; color: var(--text-color); }
    .sidebar-user-info .user-id { font-size: 14px; color: var(--text-muted); }
    .profile-nav ul { list-style: none; padding: 0; margin: 0; }
    .profile-nav li a { display: flex; align-items: center; gap: 15px; padding: 15px 30px; text-decoration: none; color: var(--dark-gray); font-weight: 500; transition: all 0.2s ease-in-out; border-left: 3px solid transparent; }
    .profile-nav li a:hover { background-color: var(--light-gray); color: var(--primary-dark); border-left-color: var(--primary-light); }
    .profile-nav li a.active { background-color: #e9eefb; color: var(--primary-dark); font-weight: 600; border-left-color: var(--primary-color); }
    .profile-nav li a i { width: 20px; text-align: center; font-size: 16px; }

    /* --- Main Content --- */
    .profile-content { flex-grow: 1; }
    .profile-content h1 { font-size: 28px; font-weight: 700; color: var(--text-color); margin-bottom: 25px; }
    .card { background-color: var(--white); border-radius: var(--border-radius); box-shadow: var(--box-shadow); padding: 25px; margin-bottom: 30px; }
    .card-header { font-size: 18px; font-weight: 600; color: var(--text-color); margin-bottom: 25px; padding-bottom: 10px; border-bottom: 1px solid var(--medium-gray); display: flex; align-items: center; gap: 10px; }
    .card-header i { color: var(--primary-color); }
    .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 20px; text-align: center; }
    .stat-item .stat-number { font-size: 32px; font-weight: 700; color: var(--primary-dark); }
    .stat-item .stat-label { font-size: 14px; color: var(--text-muted); }
    .detail-item { display: flex; align-items: flex-start; gap: 15px; margin-bottom: 20px; font-size: 15px; }
    .detail-item:last-child { margin-bottom: 0; }
    .detail-item .icon { font-size: 18px; color: var(--primary-dark); width: 20px; text-align: center; margin-top: 2px; }
    .detail-item-content .label { font-weight: 600; color: var(--dark-gray); display: block; margin-bottom: 2px; }
    .detail-item-content .value { color: var(--text-color); }

    /* Responsive Design */
    @media (max-width: 992px) {
        .profile-layout { flex-direction: column; }
        .profile-sidebar { flex-basis: auto; }
    }
</style>

<div class="profile-layout">
    <!-- Sidebar -->
    <aside class="profile-sidebar">
        <div class="sidebar-user-info">
            <?php
            // Use the avatar function with the correct teacher name variable
            if (function_exists('generate_initial_avatar')) {
                echo generate_initial_avatar($teacher_name, 100, 'avatar-image');
            }
            ?>
            <h3 class="user-name"><?php echo htmlspecialchars($teacher_name); ?></h3>
            <p class="user-id">ID: <?php echo htmlspecialchars($teacher_username); ?></p>
        </div>
        <nav class="profile-nav">
            <ul>
                <li><a href="profile_teacher.php" class="active"><i class="fas fa-user-circle"></i> Profile Overview</a></li>
                <li><a href="teacher_dashboard.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
                <li><a href="edit_profile_teacher.php"><i class="fas fa-edit"></i> Edit Profile</a></li>
                <li><a href="logout.php" style="color: var(--danger);"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
            </ul>
        </nav>
    </aside>

    <!-- Main Content -->
    <main class="profile-content">
        <h1>Teacher Profile Overview</h1>

        <div class="card">
            <h3 class="card-header"><i class="fas fa-bullhorn"></i> Quick Stats</h3>
            <div class="stats-grid">
                <div class="stat-item">
                    <div class="stat-number" style="color: var(--warning);">12</div>
                    <div class="stat-label">Pending Requests</div>
                </div>
                <div class="stat-item">
                    <div class="stat-number">85</div>
                    <div class="stat-label">Reviewed This Month</div>
                </div>
                <div class="stat-item">
                    <div class="stat-number" style="color: var(--success);">4</div>
                    <div class="stat-label">Active Student Leaves</div>
                </div>
            </div>
        </div>

        <div class="card">
            <h3 class="card-header"><i class="fas fa-info-circle"></i> Personal & Contact Details</h3>
            <div class="detail-item">
                <i class="fas fa-user-tie icon"></i>
                <div class="detail-item-content">
                    <span class="label">Designation</span>
                    <span class="value"><?php echo $designation; ?></span>
                </div>
            </div>
            <div class="detail-item">
                <i class="fas fa-building icon"></i>
                <div class="detail-item-content">
                    <span class="label">Department</span>
                    <span class="value"><?php echo $department; ?></span>
                </div>
            </div>
            <div class="detail-item">
                <i class="fas fa-envelope icon"></i>
                <div class="detail-item-content">
                    <span class="label">Email Address</span>
                    <span class="value"><?php echo htmlspecialchars($teacher_email); ?></span>
                </div>
            </div>
            <div class="detail-item">
                <i class="fas fa-phone icon"></i>
                <div class="detail-item-content">
                    <span class="label">Phone Number</span>
                    <span class="value"><?php echo $phone_number; ?></span>
                </div>
            </div>
            <div class="detail-item">
                <i class="fas fa-user-clock icon"></i>
                <div class="detail-item-content">
                    <span class="label">Member Since</span>
                    <span class="value"><?php echo $created_at_formatted; ?></span>
                </div>
            </div>
        </div>
    </main>
</div>


<?php include 'partials/footer.php'; ?>