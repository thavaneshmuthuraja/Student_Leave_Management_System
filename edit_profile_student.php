<?php
// Start the session at the very beginning to ensure session variables are available.
session_start();

// --- ALL YOUR PHP LOGIC REMAINS EXACTLY THE SAME ---
require_once 'config.php';
// The sanitize_input() function is now expected to be in config.php

// --- AUTHENTICATION & AUTHORIZATION ---
// Check if the user is logged in and is a student
if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true || !isset($_SESSION["user_type"]) || $_SESSION["user_type"] !== "student") {
    header("location: login.php?type=student");
    exit;
}

$student_id = $_SESSION["id"];

// --- INITIALIZE VARIABLES ---
$full_name = $email = $department = $batch_year = $phone_number = "";
$batch_year_err = $phone_err = "";
$success_msg = $general_err = "";

// --- FETCH CURRENT STUDENT DATA ---
// This block runs on every page load to pre-fill the form
$sql_fetch = "SELECT full_name, email, department, batch_year, phone_number FROM students WHERE id = ?";
if ($stmt_fetch = mysqli_prepare($conn, $sql_fetch)) {
    mysqli_stmt_bind_param($stmt_fetch, "i", $student_id);
    if (mysqli_stmt_execute($stmt_fetch)) {
        mysqli_stmt_bind_result($stmt_fetch, $db_full_name, $db_email, $db_department, $db_batch_year, $db_phone_number);
        if (mysqli_stmt_fetch($stmt_fetch)) {
            // Assign fetched data to variables for display
            $full_name = $db_full_name;
            $email = $db_email;
            $department = $db_department;
            $batch_year = $db_batch_year;
            // *** FIX APPLIED HERE ***
            // The phone number fetched from the database ($db_phone_number) is now correctly
            // assigned to the $phone_number variable, so it will appear in the form.
            $phone_number = $db_phone_number;
        } else {
            $general_err = "Could not retrieve your profile data.";
        }
    } else {
        $general_err = "Error fetching profile: " . mysqli_stmt_error($stmt_fetch);
    }
    mysqli_stmt_close($stmt_fetch);
} else {
    $general_err = "Database error (prepare fetch).";
}

// --- PROCESS FORM SUBMISSION ---
// This block only runs when the user submits the form via POST
if ($_SERVER["REQUEST_METHOD"] == "POST" && empty($general_err)) {

    // --- VALIDATE BATCH YEAR ---
    $batch_year_new = trim($_POST["batch_year"]);
    if (!empty($batch_year_new)) {
        if (!filter_var($batch_year_new, FILTER_VALIDATE_INT, ["options" => ["min_range" => 2000, "max_range" => date("Y") + 10]])) {
            $batch_year_err = "Please enter a valid four-digit year (e.g., " . date("Y") . ").";
        }
    } else {
        $batch_year_new = NULL; // Allow empty batch year
    }

    // --- VALIDATE PHONE NUMBER ---
    $phone_number_new = sanitize_input($_POST["phone_number"]);
    if (!empty($phone_number_new) && !preg_match('/^[6-9]\d{9}$/', $phone_number_new)) {
         $phone_err = "Please enter a valid 10-digit Indian mobile number.";
    }


    // --- UPDATE DATABASE IF NO VALIDATION ERRORS ---
    if (empty($batch_year_err) && empty($phone_err)) {
        $sql_update = "UPDATE students SET batch_year = ?, phone_number = ? WHERE id = ?";
        if ($stmt_update = mysqli_prepare($conn, $sql_update)) {
            // *** FIX APPLIED HERE: Corrected parameter binding logic ***
            // Define parameters *before* binding them to the statement.
            $param_batch = !empty($batch_year_new) ? (int)$batch_year_new : NULL;
            $param_phone = !empty($phone_number_new) ? $phone_number_new : NULL;
            $param_id = $student_id;

            mysqli_stmt_bind_param($stmt_update, "isi", $param_batch, $param_phone, $param_id);

            if (mysqli_stmt_execute($stmt_update)) {
                $success_msg = "Profile updated successfully!";
                // Refresh the variables on the page to show the newly saved data
                $batch_year = $batch_year_new;
                $phone_number = $phone_number_new;
            } else {
                $general_err = "Oops! Something went wrong updating your profile.";
            }
            mysqli_stmt_close($stmt_update);
        } else {
             $general_err = "Database error (prepare update).";
        }
    } else {
        // If there were validation errors, keep the user's submitted data in the form fields to allow for correction
        $batch_year = $batch_year_new;
        $phone_number = $phone_number_new;
    }
}

include 'partials/header.php';
?>

<!-- ================================================================= -->
<!-- === START OF ENHANCED PREMIUM UI STYLES === -->
<!-- ================================================================= -->
<style>
    @keyframes fadeIn {
        from { opacity: 0; transform: translateY(10px); }
        to { opacity: 1; transform: translateY(0); }
    }

    :root {
        --primary-color: #4F46E5; /* More vibrant indigo */
        --primary-light: #6366F1;
        --primary-dark: #4338CA;
        --sidebar-bg: #1E293B; /* Cool Gray 900 */
        --body-bg: #F8FAFC; /* Cool Gray 50 lighter */
        --card-bg: #FFFFFF;
        --card-hover: #F9FAFB;
        --border-color: #E2E8F0; /* Cool Gray 200 lighter */
        --text-light: #F1F5F9; /* Cool Gray 100 lighter */
        --text-dark: #1E293B; /* Cool Gray 800 darker */
        --text-muted: #94A3B8; /* Cool Gray 400 lighter */
        --success-bg: #ECFDF5;
        --success-text: #065F46;
        --danger-bg: #FEF2F2;
        --danger-text: #B91C1C;
        --warning-bg: #FFFBEB;
        --warning-text: #92400E;
        --card-shadow: 0 1px 3px 0 rgb(0 0 0 / 0.1);
        --card-shadow-lg: 0 20px 25px -5px rgb(0 0 0 / 0.1), 0 8px 10px -6px rgb(0 0 0 / 0.1);
        --transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        --border-radius: 0.75rem;
        --sidebar-width: 300px;
    }
    
    body {
        background-color: var(--body-bg);
        font-family: 'Inter', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
        color: var(--text-dark);
        line-height: 1.6;
        -webkit-font-smoothing: antialiased;
        -moz-osx-font-smoothing: grayscale;
    }
    
    .profile-container {
        max-width: 1400px;
        margin: 3rem auto;
        display: grid;
        grid-template-columns: var(--sidebar-width) 1fr;
        gap: 2.5rem;
        padding: 0 2rem;
    }
    
    /* --- SIDEBAR STYLING --- */
    .profile-sidebar {
        background: var(--sidebar-bg);
        color: var(--text-light);
        padding: 2.5rem 1.5rem;
        border-radius: var(--border-radius);
        display: flex;
        flex-direction: column;
        text-align: center;
        align-self: start;
        box-shadow: var(--card-shadow-lg);
        position: sticky;
        top: 2rem;
        background-image: linear-gradient(to bottom, rgba(30, 41, 59, 0.9), rgba(15, 23, 42, 0.95));
        border: 1px solid rgba(255, 255, 255, 0.05);
    }
    
    .profile-avatar {
        width: 120px;
        height: 120px;
        margin: 0 auto 1.5rem;
        border-radius: 50%;
        background: linear-gradient(135deg, var(--primary-light), var(--primary-dark));
        display: flex;
        align-items: center;
        justify-content: center;
        border: 4px solid rgba(255, 255, 255, 0.1);
        outline: 2px solid var(--primary-color);
        box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
    }
    
    .profile-avatar svg { 
        width: 60px; 
        height: 60px; 
        filter: drop-shadow(0 2px 4px rgba(0, 0, 0, 0.2));
    }
    
    .profile-sidebar h4 { 
        font-weight: 600; 
        font-size: 1.35rem; 
        margin-bottom: 0.25rem; 
        color: #FFFFFF; 
        letter-spacing: -0.025em;
    }
    
    .profile-sidebar .text-muted { 
        color: var(--text-muted); 
        font-size: 0.925rem; 
        line-height: 1.5;
        word-break: break-all;
    }
    
    .sidebar-nav {
        list-style: none;
        padding: 0;
        margin: 2.5rem 0 0;
        text-align: left;
    }
    
    .sidebar-nav li a {
        color: var(--text-muted);
        text-decoration: none;
        display: flex;
        align-items: center;
        padding: 0.85rem 1.5rem;
        border-radius: 0.5rem;
        transition: var(--transition);
        font-weight: 500;
        margin: 0.25rem 0;
        font-size: 0.95rem;
        position: relative;
    }
    
    .sidebar-nav li a:hover {
        background-color: rgba(30, 41, 59, 0.8);
        color: #FFFFFF;
        transform: translateX(5px);
    }
    
    .sidebar-nav li a.active {
        background-color: var(--primary-color);
        color: #FFFFFF;
        box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
    }
    
    .sidebar-nav li a.active::before {
        content: '';
        position: absolute;
        left: 0;
        top: 0;
        bottom: 0;
        width: 3px;
        background-color: white;
        border-radius: 3px 0 0 3px;
    }
    
    .sidebar-nav li a i { 
        margin-right: 1rem; 
        font-size: 1.25rem; 
        width: 24px;
        text-align: center;
    }
    
    .logout-item { 
        margin-top: 2.5rem; 
        border-top: 1px solid rgba(71, 85, 105, 0.5); 
        padding-top: 2rem; 
    }
    
    .logout-btn { 
        color: #FECACA !important; 
    }
    
    .logout-btn:hover { 
        background-color: rgba(239, 68, 68, 0.1) !important; 
        color: #F87171 !important; 
    }
    
    /* --- MAIN CONTENT STYLING --- */
    .profile-main { 
        animation: fadeIn 0.6s ease-out; 
    }
    
    .main-header h3 { 
        font-weight: 700; 
        font-size: 2.25rem; 
        color: #0F172A; 
        letter-spacing: -0.025em;
        margin-bottom: 0.5rem;
    }
    
    .main-header p { 
        color: #64748B; 
        font-size: 1.05rem; 
        max-width: 700px; 
        line-height: 1.7;
    }
    
    .form-card {
        background: var(--card-bg);
        border-radius: var(--border-radius);
        box-shadow: var(--card-shadow);
        border: 1px solid var(--border-color);
        margin-bottom: 2rem;
        overflow: hidden;
        transition: var(--transition);
    }
    
    .form-card:hover { 
        box-shadow: var(--card-shadow-lg); 
        transform: translateY(-2px);
        background: var(--card-hover);
    }
    
    .form-card-header { 
        padding: 1.5rem 2rem; 
        border-bottom: 1px solid var(--border-color); 
        background: #F8FAFC; 
        display: flex;
        align-items: center;
    }
    
    .form-card-header h5 { 
        margin: 0; 
        font-weight: 600; 
        display: flex; 
        align-items: center; 
        font-size: 1.2rem; 
        color: var(--text-dark);
    }
    
    .form-card-header h5 i { 
        color: var(--primary-color); 
        margin-right: 1rem; 
        font-size: 1.35rem; 
    }
    
    .form-card-body { 
        padding: 2rem; 
    }
    
    .card-footer { 
        padding: 1.5rem 2rem; 
        background-color: #F8FAFC; 
        border-top: 1px solid var(--border-color);
        display: flex;
        justify-content: flex-end;
    }
    
    .form-label { 
        font-weight: 500; 
        color: var(--text-dark); 
        margin-bottom: 0.5rem; 
        font-size: 0.925rem;
        display: block;
    }
    
    .form-control, .input-group-text {
        border: 1px solid #E2E8F0;
        border-radius: 0.5rem;
        padding: 0.85rem 1.25rem;
        transition: var(--transition);
        background-color: #FFFFFF;
        font-size: 1rem;
        line-height: 1.5;
    }
    
    .form-control:focus {
        border-color: var(--primary-color);
        box-shadow: 0 0 0 3px rgba(79, 70, 229, 0.15);
        outline: none;
    }
    
    .input-group .form-control { 
        border-top-left-radius: 0; 
        border-bottom-left-radius: 0; 
    }
    
    .input-group .input-group-text { 
        border-right: 0; 
        background-color: #F8FAFC; 
        color: #64748B;
        font-weight: 500;
    }
    
    .form-control:read-only { 
        background-color: #F1F5F9; 
        cursor: not-allowed; 
    }
    
    .readonly-wrapper { 
        position: relative; 
    }
    
    .readonly-wrapper::after { 
        content: "\f47b"; 
        font-family: "bootstrap-icons"; 
        position: absolute; 
        right: 1.25rem; 
        top: 50%; 
        transform: translateY(-50%); 
        color: var(--text-muted); 
    }
    
    .btn-premium {
        background-color: var(--primary-color);
        background-image: linear-gradient(to right, var(--primary-color), var(--primary-light));
        color: white;
        border: none;
        border-radius: 0.5rem;
        padding: 0.9rem 2rem;
        font-weight: 600;
        transition: var(--transition);
        box-shadow: 0 1px 2px 0 rgba(0, 0, 0, 0.05);
        display: inline-flex;
        align-items: center;
        justify-content: center;
        letter-spacing: 0.025em;
        cursor: pointer;
    }
    
    .btn-premium:hover {
        background-image: linear-gradient(to right, var(--primary-dark), var(--primary-color));
        transform: translateY(-2px);
        box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1), 0 4px 6px -4px rgba(0, 0, 0, 0.1);
    }
    
    .btn-premium i {
        margin-right: 0.75rem;
        font-size: 1.1rem;
    }
    
    .btn-outline-premium {
        background-color: transparent;
        border: 1px solid var(--border-color);
        color: var(--text-dark);
        border-radius: 0.5rem;
        font-weight: 500;
        padding: 0.65rem 1.5rem;
        transition: var(--transition);
        display: inline-flex;
        align-items: center;
        text-decoration: none;
    }
    
    .btn-outline-premium:hover {
        background-color: #F8FAFC;
        border-color: #CBD5E1;
    }
    
    .btn-outline-premium i {
        margin-right: 0.5rem;
        font-size: 1rem;
    }
    
    .alert {
        border-radius: var(--border-radius);
        padding: 1.25rem 1.5rem;
        margin-bottom: 2rem;
        border: 1px solid transparent;
        display: flex;
        align-items: flex-start;
    }
    
    .alert i {
        margin-right: 1rem;
        font-size: 1.25rem;
        flex-shrink: 0;
    }
    
    .alert-content {
        flex: 1;
    }
    
    .alert-success { 
        background-color: var(--success-bg); 
        color: var(--success-text); 
        border-color: #A7F3D0; 
    }
    
    .alert-danger { 
        background-color: var(--danger-bg); 
        color: var(--danger-text); 
        border-color: #FECACA; 
    }
    
    .invalid-feedback {
        font-size: 0.85rem;
        margin-top: 0.5rem;
        color: var(--danger-text);
        display: block; /* Ensure it shows up */
    }
    
    .is-invalid {
        border-color: #FCA5A5 !important;
    }
    
    .is-invalid:focus {
        box-shadow: 0 0 0 3px rgba(248, 113, 113, 0.15) !important;
    }
    
    /* Responsive adjustments */
    @media (max-width: 1199px) {
        .profile-container {
            grid-template-columns: 260px 1fr;
            gap: 2rem;
        }
    }
    
    @media (max-width: 991px) {
        .profile-container { 
            grid-template-columns: 1fr; 
            gap: 1.5rem; 
            margin: 1.5rem; 
            padding: 0;
        }
        
        .profile-sidebar { 
            position: static;
            grid-row: 1; 
        }
    }
    
    @media (max-width: 767px) {
        .form-card-body {
            padding: 1.5rem;
        }
        
        .main-header h3 {
            font-size: 1.75rem;
        }
    }
</style>
<!-- =============================================================== -->
<!-- === END OF ENHANCED PREMIUM UI STYLES === -->
<!-- =============================================================== -->

<div class="profile-container">
    
    <!-- === PROFILE SIDEBAR (UI Improvement) === -->
    <aside class="profile-sidebar">
        <div class="profile-avatar">
            <svg xmlns="http://www.w3.org/2000/svg" fill="white" viewBox="0 0 16 16">
                <path d="M3 14s-1 0-1-1 1-4 6-4 6 3 6 4-1 1-1 1H3zm5-6a3 3 0 1 0 0-6 3 3 0 0 0 0 6z"/>
            </svg>
        </div>
        <h4><?php echo htmlspecialchars($full_name); ?></h4>
        <p class="text-muted"><?php echo htmlspecialchars($email); ?></p>
        
        <nav>
            <ul class="sidebar-nav">
                <li><a href="student_dashboard.php"><i class="bi bi-grid-1x2-fill"></i> Dashboard</a></li>
                <li><a href="student_profile.php"><i class="bi bi-person-fill"></i> My Profile</a></li>
                <li><a href="#" class="active"><i class="bi bi-pencil-square"></i> Edit Profile</a></li>
                <li class="logout-item">
                    <a href="logout.php" class="logout-btn">
                        <i class="bi bi-box-arrow-right"></i>
                        <span>Sign Out</span>
                    </a>
                </li>
            </ul>
        </nav>
    </aside>

    <!-- === MAIN CONTENT & FORM === -->
    <main class="profile-main">
        <div class="main-header mb-5">
            <h3>Profile Settings</h3>
            <p>Manage your account details, contact information, and security preferences.</p>
        </div>

        <?php if(!empty($success_msg)): ?>
            <div class="alert alert-success">
                <i class="bi bi-check-circle-fill"></i>
                <div class="alert-content"><?php echo $success_msg; ?></div>
            </div>
        <?php endif; ?>
        
        <?php if(!empty($general_err)): ?>
            <div class="alert alert-danger">
                <i class="bi bi-exclamation-triangle-fill"></i>
                <div class="alert-content"><?php echo $general_err; ?></div>
            </div>
        <?php endif; ?>

        <?php if(empty($general_err) || $_SERVER["REQUEST_METHOD"] == "POST"): ?>
        <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="post" novalidate>
            
            <!-- Account Details Card -->
            <div class="form-card">
                <div class="form-card-header">
                    <h5><i class="bi bi-person-badge"></i> Account Details</h5>
                </div>
                <div class="form-card-body">
                    <div class="row">
                        <div class="col-md-6 mb-4">
                            <label for="roll_number" class="form-label">Roll Number</label>
                            <div class="readonly-wrapper">
                                <input type="text" id="roll_number" class="form-control" value="<?php echo htmlspecialchars($_SESSION['roll_number']); ?>" readonly>
                            </div>
                        </div>
                        <div class="col-md-6 mb-4">
                            <label for="department" class="form-label">Department</label>
                             <div class="readonly-wrapper">
                                <input type="text" id="department" class="form-control" value="<?php echo htmlspecialchars($department ?? ''); ?>" readonly>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Contact & Batch Info Card -->
            <div class="form-card">
                 <div class="form-card-header">
                    <h5><i class="bi bi-info-circle-fill"></i> Contact & Academic Info</h5>
                </div>
                <div class="form-card-body">
                    <div class="row">
                        <div class="col-md-6 mb-4">
                            <label for="batch_year" class="form-label">Batch Year</label>
                            <input type="number" name="batch_year" id="batch_year" class="form-control <?php echo (!empty($batch_year_err)) ? 'is-invalid' : ''; ?>" value="<?php echo htmlspecialchars($batch_year ?? ''); ?>" min="2000" max="2050" placeholder="e.g., 2025">
                            <?php if(!empty($batch_year_err)): ?>
                                <div class="invalid-feedback"><?php echo $batch_year_err; ?></div>
                            <?php endif; ?>
                        </div>
                        <div class="col-md-6 mb-4">
                            <label for="phone_number" class="form-label">Phone Number</label>
                            <div class="input-group">
                                <span class="input-group-text">+91</span>
                                <input type="tel" name="phone_number" id="phone_number" class="form-control <?php echo (!empty($phone_err)) ? 'is-invalid' : ''; ?>" value="<?php echo htmlspecialchars($phone_number ?? ''); ?>" placeholder="9876543210" pattern="[6-9]{1}[0-9]{9}">
                            </div>
                            <?php if(!empty($phone_err)): ?>
                                <div class="invalid-feedback"><?php echo $phone_err; ?></div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <div class="card-footer">
                     <button type="submit" class="btn btn-premium">
                        <i class="bi bi-save-fill"></i>Save Changes
                    </button>
                </div>
            </div>
        </form>
        <?php endif; ?>
        
        <!-- Account Security Card -->
        <div class="form-card">
            <div class="form-card-header">
                <h5><i class="bi bi-shield-lock-fill"></i> Account Security</h5>
            </div>
            <div class="form-card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="mb-1">Password</h6>
                        <p class="small text-muted mb-0">For your security, we recommend changing your password periodically.</p>
                    </div>
                    <a href="forgot_password.php?type=student" class="btn btn-outline-premium">
                        <i class="bi bi-key-fill"></i> Change Password
                    </a>
                </div>
            </div>
        </div>

    </main>
</div>