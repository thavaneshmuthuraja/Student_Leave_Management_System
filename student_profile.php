<?php
// Step 1: Include Configuration & Start Session
// This file should contain your DB connection ($conn) and session_start()
require_once 'config.php'; 

// This is a placeholder for the required constant. In a real application, this should be in config.php.
// If config.php doesn't define it, we define a default here to prevent errors.
if (!defined('TOTAL_WORKING_DAYS')) {
    // IMPORTANT: You must set this value to match your academic calendar (e.g., for the current semester).
    define('TOTAL_WORKING_DAYS', 90); 
}

// Step 2: Security Check - Ensure a student is logged in
if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true || !isset($_SESSION["user_type"]) || $_SESSION["user_type"] !== "student") {
    header("location: login.php?type=student");
    exit;
}


// Step 3: Data Fetching and Processing

// Get base data from session
$student_id = $_SESSION["id"];
$student_name = $_SESSION["name"] ?? 'Student';
$student_roll_number = $_SESSION["roll_number"] ?? 'N/A';
$student_email = $_SESSION["email"] ?? 'N/A';
$avatar_initial = strtoupper(substr($student_name, 0, 1));

// Initialize variables with default values for database fields
$department = "N/A";
$batch_year = "N/A";
$section = "N/A";
$phone_number = "N/A";
$parent_phone_number = "N/A";
$created_at_formatted = "N/A";

// Fetch detailed profile information from the database
$sql_profile = "SELECT department, batch_year, section, phone_number, parent_phone_number, created_at FROM students WHERE id = ?";
if ($stmt_profile = mysqli_prepare($conn, $sql_profile)) {
    mysqli_stmt_bind_param($stmt_profile, "i", $student_id);
    if (mysqli_stmt_execute($stmt_profile)) {
        mysqli_stmt_bind_result($stmt_profile, $db_department, $db_batch_year, $db_section, $db_phone_number, $db_parent_phone, $db_created_at);
        if (mysqli_stmt_fetch($stmt_profile)) {
            // Assign fetched data to variables, ensuring they are sanitized
            $department = !empty($db_department) ? htmlspecialchars($db_department) : "N/A";
            $batch_year = !empty($db_batch_year) ? htmlspecialchars($db_batch_year) : "N/A";
            $section = !empty($db_section) ? htmlspecialchars($db_section) : "N/A";
            $phone_number = !empty($db_phone_number) ? htmlspecialchars($db_phone_number) : "N/A";
            $parent_phone_number = !empty($db_parent_phone) ? htmlspecialchars($db_parent_phone) : "N/A";
            if (!empty($db_created_at)) {
                $created_at_formatted = date('F j, Y', strtotime($db_created_at));
            }
        }
    } else {
        error_log("Error fetching student profile: " . mysqli_stmt_error($stmt_profile));
    }
    mysqli_stmt_close($stmt_profile);
}



// Step 4: Calculate Quick Stats and Attendance

// -- Calculate Leave Stats (for the "Quick Stats" card) --
$approved_requests_days = 0;
$pending_requests_count = 0;

// Get total approved leave days (also used for attendance)
$sql_approved = "SELECT SUM(number_of_days) as total_days FROM leave_applications WHERE student_id = ? AND status = 'Approved'";
if ($stmt_approved = mysqli_prepare($conn, $sql_approved)) {
    mysqli_stmt_bind_param($stmt_approved, "i", $student_id);
    mysqli_stmt_execute($stmt_approved);
    mysqli_stmt_bind_result($stmt_approved, $approved_requests_days);
    mysqli_stmt_fetch($stmt_approved);
    mysqli_stmt_close($stmt_approved);
    $approved_requests_days = $approved_requests_days ?? 0;
}

// Get count of pending leave requests
$sql_pending = "SELECT COUNT(id) FROM leave_applications WHERE student_id = ? AND status = 'Pending'";
if ($stmt_pending = mysqli_prepare($conn, $sql_pending)) {
    mysqli_stmt_bind_param($stmt_pending, "i", $student_id);
    mysqli_stmt_execute($stmt_pending);
    mysqli_stmt_bind_result($stmt_pending, $pending_requests_count);
    mysqli_stmt_fetch($stmt_pending);
    mysqli_stmt_close($stmt_pending);
    $pending_requests_count = $pending_requests_count ?? 0;
}

// The total number of leave days taken is the same as approved days.
$total_leave_days_taken = $approved_requests_days;


// -- Calculate Attendance Percentage --
$days_present = TOTAL_WORKING_DAYS - $total_leave_days_taken;
$attendance_percentage = (TOTAL_WORKING_DAYS > 0) ? ($days_present / TOTAL_WORKING_DAYS) * 100 : 0;
$attendance_percentage = max(0, $attendance_percentage); // Ensure percentage is not negative

// --- Your existing PHP to calculate these variables ---
// $attendance_percentage = 85.5; // Example value
// $days_present = 171;
// $total_leave_days_taken = 29;
// $attendance_status = "Good";

// --- NEW PHP LOGIC ---
// Determine the CSS class based on the percentage
if ($attendance_percentage >= 85) {
    $attendance_class = 'attendance-high'; // Green
    $attendance_status = 'Excellent';      // The text to display
} elseif ($attendance_percentage >= 60) {
    $attendance_class = 'attendance-medium'; // Yellow
    $attendance_status = 'Good';           // The text to display
} else {
    $attendance_class = 'attendance-low';    // Red
    $attendance_status = 'At Risk';        // The text to display
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Profile Overview</title>
    <!-- Font Awesome CDN for icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary-color: #4361ee;
            --primary-dark: #3a56d4;
            --primary-light: #4f6df1;
            --secondary-color: #7209b7;
            --accent-color: #06d6a0;
            --warning-color: #ffd166;
            --danger-color: #ef476f;
            --light-gray: #f8f9fa;
            --medium-gray: #e9ecef;
            --dark-gray: #6c757d;
            --text-color: #212529;
            --text-muted: #6c757d;
            --white: #ffffff;
            --card-shadow: 0 10px 30px rgba(0, 0, 0, 0.05);
            --card-hover-shadow: 0 15px 35px rgba(0, 0, 0, 0.1);
            --border-radius: 16px;
            --transition: all 0.3s ease;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Poppins', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
            background: linear-gradient(135deg, #f5f7ff 0%, #eef2ff 100%);
            color: var(--text-color);
            line-height: 1.6;
            min-height: 100vh;
            padding: 20px;
        }

        .container {
            max-width: 1600px; /* Increased max-width for 4 cards */
            margin: 0 auto;
        }

        .profile-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            background: var(--white);
            border-radius: var(--border-radius);
            padding: 20px;
            box-shadow: var(--card-shadow);
        }

        .header-left h1 { font-size: 28px; font-weight: 700; color: var(--primary-color); }
        .header-left p { color: var(--dark-gray); font-size: 16px; margin-top: 5px; }

        .header-right { display: flex; align-items: center; gap: 20px; }
        .user-info { text-align: right; }
        .user-info h3 { font-size: 18px; font-weight: 600; }
        .user-info p { color: var(--dark-gray); font-size: 14px; }
        .user-avatar {
            width: 50px; height: 50px; border-radius: 50%;
            background: var(--primary-color); color: var(--white);
            display: flex; align-items: center; justify-content: center;
            font-size: 24px; font-weight: 600;
            box-shadow: 0 5px 15px rgba(67, 97, 238, 0.3);
        }

        .profile-layout { display: grid; grid-template-columns: 280px 1fr; gap: 30px; }
        
        /* --- Sidebar --- */
        .profile-sidebar {
            background-color: var(--white); border-radius: var(--border-radius);
            box-shadow: var(--card-shadow); overflow: hidden;
            transition: var(--transition); height: fit-content;
        }
        .profile-sidebar:hover { box-shadow: var(--card-hover-shadow); }

        .sidebar-user-info {
            text-align: center; padding: 30px 20px;
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%);
            color: var(--white);
        }
        .sidebar-user-info .avatar {
            width: 100px; height: 100px; border-radius: 50%;
            background: rgba(255, 255, 255, 0.2); color: var(--white);
            display: inline-flex; align-items: center; justify-content: center;
            font-size: 42px; font-weight: 600; margin-bottom: 15px;
            border: 3px solid rgba(255, 255, 255, 0.3);
        }
        .sidebar-user-info .user-name { font-size: 20px; font-weight: 600; margin: 0 0 5px 0; }
        .sidebar-user-info .user-id { font-size: 15px; opacity: 0.9; }

        .profile-nav ul { list-style: none; padding: 0; margin: 0; }
        .profile-nav li a {
            display: flex; align-items: center; gap: 15px; padding: 18px 30px; 
            text-decoration: none; color: var(--text-color); font-weight: 500; 
            transition: var(--transition); border-left: 4px solid transparent;
            position: relative; overflow: hidden;
        }
        .profile-nav li a:before {
            content: ''; position: absolute; top: 0; left: 0;
            width: 0; height: 100%; background: var(--primary-color);
            opacity: 0.1; transition: var(--transition); z-index: 0;
        }
        .profile-nav li a:hover:before, .profile-nav li a.active:before { width: 100%; }
        .profile-nav li a:hover, .profile-nav li a.active { color: var(--primary-dark); }
        .profile-nav li a.active { border-left-color: var(--primary-color); font-weight: 600; }
        .profile-nav li a i { width: 24px; text-align: center; font-size: 18px; z-index: 1; }
        .profile-nav li a.logout { color: var(--danger-color); }
        .profile-nav li a.logout:hover { color: var(--white); background: var(--danger-color); }
        .profile-nav li a.logout:hover:before { background: var(--danger-color); opacity: 1; }

        /* --- Main Content --- */
        .profile-content { 
            display: grid;
            /* Changed: Explicitly set 4 columns for a single row layout on large screens */
            grid-template-columns: repeat(4, 1fr);
            gap: 25px;
            align-items: stretch; /* Ensures cards have the same height */
        }

        .card {
            background-color: var(--white); border-radius: var(--border-radius);
            box-shadow: var(--card-shadow); padding: 30px; 
            transition: var(--transition); position: relative;
            overflow: hidden;
            display: flex; /* Added for vertical alignment of content */
            flex-direction: column; /* Added for vertical alignment of content */
        }
        .card:hover { transform: translateY(-5px); box-shadow: var(--card-hover-shadow); }

        .card-header {
            font-size: 18px; font-weight: 600; color: var(--text-color); 
            margin-bottom: 25px; padding-bottom: 15px; 
            border-bottom: 1px solid var(--medium-gray);
            display: flex; align-items: center; gap: 10px;
        }
        .card-header i { color: var(--primary-color); }
        .card-content { flex-grow: 1; /* Allows content to fill card height */ }

        /* Attendance Card Specifics */
        .attendance-card { text-align: center; color: var(--white); }
        .attendance-card.high { background: linear-gradient(135deg, #2ecc71, #27ae60); }
        .attendance-card.medium { background: linear-gradient(135deg, #f1c40f, #f39c12); }
        .attendance-card.low { background: linear-gradient(135deg, #e74c3c, #c0392b); }
        
        .attendance-percentage { font-size: 3.5em; font-weight: 800; }
        .attendance-status { font-size: 1.2em; font-weight: 500; margin: 5px 0 15px; }
        .attendance-details { 
            font-size: 0.95em; padding: 15px;
            background: rgba(0,0,0,0.1); border-radius: 12px; margin-top: auto;
        }

        /* Stats Card Specifics */
        .stats-grid { display: grid; gap: 15px; text-align: center; }
        .stat-item { background: var(--light-gray); padding: 15px; border-radius: 12px; }
        .stat-item .stat-number { font-size: 28px; font-weight: 700; }
        .stat-item.pending .stat-number { color: var(--warning-color); }
        .stat-item.approved .stat-number { color: var(--accent-color); }
        .stat-item .stat-label { font-size: 13px; color: var(--text-muted); margin-top: 3px; }

        /* Detail Card Specifics */
        .details-grid { display: grid; gap: 18px; }
        .detail-item {
            display: flex; align-items: flex-start; gap: 15px; 
            font-size: 15px; padding: 12px;
            background: var(--light-gray); border-radius: 12px;
        }
        .detail-item .icon { 
            font-size: 18px; color: var(--primary-color); 
            width: 36px; height: 36px; min-width: 36px;
            background: rgba(67, 97, 238, 0.1); border-radius: 10px; 
            display: flex; align-items: center; justify-content: center;
        }
        .detail-item-content .label { font-weight: 600; color: var(--dark-gray); font-size: 13px; margin-bottom: 3px; }
        .detail-item-content .value { font-weight: 500; font-size: 15px; word-break: break-all; }
        
        /* Responsive Design */
        @media (max-width: 1200px) { /* Tablet view */
             .profile-layout { grid-template-columns: 1fr; }
             .profile-content { grid-template-columns: repeat(2, 1fr); }
        }
        @media (max-width: 768px) { /* Mobile view */
            .profile-header { flex-direction: column; text-align: center; gap: 20px; }
            .header-right { flex-direction: column; text-align: center; }
            .user-info { text-align: center; }
            .profile-content { grid-template-columns: 1fr; } /* Stack cards vertically */
        }

        /* --- The Main Card --- */
.attendance-card {
    position: relative; /* Essential for positioning the water effect inside */
    overflow: hidden;   /* Hides the parts of the water that go outside the rounded corners */
    border-radius: 10px;
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
    background-color: #f8f9fa; /* The color of the 'empty' part of the tank */
    color: #333;
    padding: 0; /* Remove padding from the card itself */
    min-height: 200px; /* Give it some height */
    display: flex;
    flex-direction: column;
    justify-content: center;
}

/* --- The Water Effect (Pseudo-element) --- */
.attendance-card::before {
    content: '';
    position: absolute;
    left: 0;
    right: 0;
    bottom: 0;
    
    /* The height is controlled by the --level variable from our inline style */
    height: var(--level); 
    
    /* This will be the water color, defined by the classes below */
    background-color: #007bff; /* A default color */
    
    /* Smooth transition for the height and color change */
    transition: height 0.8s cubic-bezier(0.65, 0, 0.35, 1), background-color 0.5s ease;
    
    z-index: 1; /* Places the water behind the content */
}

/* --- Wrapper to keep content ON TOP of the water --- */
.card-content-wrapper {
    position: relative; /* Needed for z-index to work */
    z-index: 2;         /* Ensures this is above the ::before pseudo-element */
    padding: 20px;      /* Add padding here instead of the main card */
    text-align: center;
    color: #333; /* Default text color */
    transition: color 0.5s ease;
}

/* --- Color Classes --- */
/* High Attendance - Green Water */
.attendance-card.attendance-high::before {
    background-color:rgb(81, 227, 115);
}
/* When water level is high, make text white so it's readable */
.attendance-card.attendance-high {
    color: #fff;
}


/* Medium Attendance - Yellow Water */
.attendance-card.attendance-medium::before {
    background-color: #ffc107;
}
.attendance-card.attendance-medium {
    color: #212529; /* Dark text for yellow background */
}

/* Low Attendance - Red Water */
.attendance-card.attendance-low::before {
    background-color: #dc3545;
}
.attendance-card.attendance-low {
    color: #fff; /* White text for red background */
}


/* --- Styling for the content inside --- */
.attendance-card .card-header {
    font-size: 1.5rem;
    margin-bottom: 10px;
    border-bottom: none;
    background: none;
    padding: 0;
}

.attendance-card .attendance-percentage {
    font-size: 3.5rem;
    font-weight: 700;
    line-height: 1;
}

.attendance-card .attendance-status {
    font-size: 1.1rem;
    font-style: italic;
    opacity: 0.9;
    margin-bottom: 15px;
}

.attendance-card .attendance-details {
    font-size: 0.9rem;
    padding-top: 10px;
    border-top: 1px solid rgba(0, 0, 0, 0.1);
}

/* Change detail border color for better contrast on dark backgrounds */
.attendance-card.attendance-high .attendance-details,
.attendance-card.attendance-low .attendance-details {
    border-top: 1px solid rgba(255, 255, 255, 0.2);
}
    </style>
</head>
<body>
    <div class="container">
        <!-- Header -->
        <div class="profile-header">
            <div class="header-left">
                <h1>Student Profile Dashboard</h1>
                <p>Overview of your academic profile and attendance</p>
            </div>
            <div class="header-right">
                <div class="user-info">
                    <h3><?php echo htmlspecialchars($student_name); ?></h3>
                    <p><?php echo htmlspecialchars($student_roll_number); ?></p>
                </div>
                <div class="user-avatar"><?php echo htmlspecialchars($avatar_initial); ?></div>
            </div>
        </div>

        <div class="profile-layout">
            <!-- Sidebar -->
            <aside class="profile-sidebar">
                <div class="sidebar-user-info">
                    <div class="avatar"><?php echo htmlspecialchars($avatar_initial); ?></div>
                    <h3 class="user-name"><?php echo htmlspecialchars($student_name); ?></h3>
                    <p class="user-id"><?php echo htmlspecialchars($student_roll_number); ?></p>
                </div>
                <nav class="profile-nav">
                    <ul>
                        <li><a href="student_profile.php" class="active"><i class="fas fa-user-circle"></i> Overview</a></li>
                        <li><a href="edit_profile_student.php"><i class="fas fa-edit"></i> Edit Profile</a></li>
                        <li><a href="student_dashboard.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
                        <li><a href="logout.php" class="logout"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
                    </ul>
                </nav>
            </aside>

            <!-- Main Content: Now with 4 cards in one line -->
            <main class="profile-content">

               <!-- The main div now includes the dynamic class and a CSS variable for the percentage -->
<div class="attendance-card <?php echo $attendance_class; ?> card" style="--level: <?php echo number_format($attendance_percentage, 1); ?>%;">

    <div class="card-content-wrapper">
        <h3 class="card-header"><i class="fas fa-user-check"></i> Attendance</h3>
        <div class="card-content">
            <div class="attendance-percentage"><?php echo number_format($attendance_percentage, 1); ?>%</div>
            <!-- This line will now work without an error -->
            <div class="attendance-status"><?php echo $attendance_status; ?></div>
        </div>
        <div class="attendance-details">
            Present: <strong><?php echo htmlspecialchars($days_present); ?></strong> | Absent: <strong><?php echo htmlspecialchars($total_leave_days_taken); ?></strong>
        </div>
    </div>
</div>
                <!-- Card 2: Leave Statistics -->
                <div class="card">
                    <h3 class="card-header"><i class="fas fa-chart-pie"></i> Leave Statistics</h3>
                    <div class="card-content stats-grid">
                        <div class="stat-item approved">
                            <div class="stat-number"><?php echo htmlspecialchars($approved_requests_days); ?></div>
                            <div class="stat-label">Approved Days</div>
                        </div>
                        <div class="stat-item pending">
                            <div class="stat-number"><?php echo htmlspecialchars($pending_requests_count); ?></div>
                            <div class="stat-label">Pending Requests</div>
                        </div>
                    </div>
                </div>

                <!-- Card 3: Academic Details -->
                 <div class="card">
                    <h3 class="card-header"><i class="fas fa-university"></i> Academic Details</h3>
                    <div class="card-content details-grid">
                        <div class="detail-item">
                            <div class="icon"><i class="fas fa-hashtag"></i></div>
                            <div class="detail-item-content">
                                <span class="label">Roll Number</span>
                                <span class="value"><?php echo htmlspecialchars($student_roll_number); ?></span>
                            </div>
                        </div>
                        <div class="detail-item">
                            <div class="icon"><i class="fas fa-building"></i></div>
                            <div class="detail-item-content">
                                <span class="label">Department</span>
                                <span class="value"><?php echo $department; ?></span>
                            </div>
                        </div>
                        <div class="detail-item">
                            <div class="icon"><i class="fas fa-users"></i></div>
                            <div class="detail-item-content">
                                <span class="label">Batch & Section</span>
                                <span class="value"><?php echo $batch_year . ' - ' . $section; ?></span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Card 4: Contact & Account -->
                <div class="card">
                    <h3 class="card-header"><i class="fas fa-address-book"></i> Contact & Account</h3>
                    <div class="card-content details-grid">
                        <div class="detail-item">
                            <div class="icon"><i class="fas fa-envelope"></i></div>
                            <div class="detail-item-content">
                                <span class="label">Email Address</span>
                                <span class="value"><?php echo htmlspecialchars($student_email); ?></span>
                            </div>
                        </div>
                         <div class="detail-item">
                            <div class="icon"><i class="fas fa-phone"></i></div>
                            <div class="detail-item-content">
                                <span class="label">Phone Number</span>
                                <span class="value"><?php echo $phone_number; ?></span>
                            </div>
                        </div>
                        <div class="detail-item">
                            <div class="icon"><i class="fas fa-user-clock"></i></div>
                            <div class="detail-item-content">
                                <span class="label">Member Since</span>
                                <span class="value"><?php echo $created_at_formatted; ?></span>
                            </div>
                        </div>
                    </div>
                </div>
                
            </main>
        </div>
    </div>
</body>
</html>