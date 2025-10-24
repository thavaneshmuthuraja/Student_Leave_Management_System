<?php
// --- SETUP AND PHP LOGIC (UNCHANGED) ---
require_once 'config.php';

// Session and Authentication Check
if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true || !isset($_SESSION["user_type"]) || $_SESSION["user_type"] !== "teacher") {
    header("location: login.php?type=teacher");
    exit;
}

$teacher_id = $_SESSION["id"];

// Variable Initialization
$full_name = $email = $department = $designation = $phone_number = "";
$phone_err = "";
$success_msg = $general_err = "";

// Fetch current teacher data
$sql_fetch = "SELECT full_name, email, department, designation, phone_number FROM teachers WHERE id = ?";
if ($stmt_fetch = mysqli_prepare($conn, $sql_fetch)) {
    mysqli_stmt_bind_param($stmt_fetch, "i", $teacher_id);
    if (mysqli_stmt_execute($stmt_fetch)) {
        mysqli_stmt_bind_result($stmt_fetch, $db_full_name, $db_email, $db_department, $db_designation, $db_phone_number);
        if (mysqli_stmt_fetch($stmt_fetch)) {
            $full_name = $db_full_name;
            $email = $db_email;
            $department = $db_department;
            $designation = $db_designation;
            $phone_number = $db_phone_number;
        } else {
            $general_err = "Could not retrieve profile data.";
        }
    } else {
         $general_err = "Error fetching profile: " . mysqli_stmt_error($stmt_fetch);
    }
    mysqli_stmt_close($stmt_fetch);
} else {
    $general_err = "Database error (prepare fetch).";
}

// Processing form data when form is submitted
if ($_SERVER["REQUEST_METHOD"] == "POST" && empty($general_err)) {
    $phone_number_new = sanitize_input($_POST["phone_number"]);
    
    // Example validation
    // if (!empty($phone_number_new) && !preg_match('/^[0-9\s\-\+\(\)]+$/', $phone_number_new)) {
    //     $phone_err = "Please enter a valid phone number.";
    // }

    if (empty($phone_err)) {
        $sql_update = "UPDATE teachers SET phone_number = ? WHERE id = ?";
        if ($stmt_update = mysqli_prepare($conn, $sql_update)) {
            mysqli_stmt_bind_param($stmt_update, "si", $phone_number_new_sql, $teacher_id);
            $phone_number_new_sql = !empty($phone_number_new) ? $phone_number_new : NULL;

            if (mysqli_stmt_execute($stmt_update)) {
                $success_msg = "Your phone number has been updated successfully!";
                $phone_number = $phone_number_new;
            } else {
                $general_err = "Oops! Something went wrong. Please try again later.";
            }
            mysqli_stmt_close($stmt_update);
        } else {
             $general_err = "Database error. Could not prepare update statement.";
        }
    } else {
        $phone_number = isset($phone_number_new) ? $phone_number_new : $phone_number;
    }
}

// Include header part
include 'partials/header.php';
?>

<!-- Add Google Fonts and Font Awesome for premium look -->
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">


<style>
    /* --- KEYFRAME ANIMATIONS --- */
    @keyframes fadeIn { from { opacity: 0; } to { opacity: 1; } }
    @keyframes slideInUp { from { opacity: 0; transform: translateY(30px); } to { opacity: 1; transform: translateY(0); } }
    @keyframes shine {
        to {
            background-position: 200% center;
        }
    }
    @keyframes success-timer {
        from { width: 100%; }
        to { width: 0%; }
    }
    
    /* --- CSS VARIABLES & ROOT STYLES --- */
    :root {
        --base-color: 240; /* HSL: Hue for Blues */
        --primary-hue: 244; /* HSL: Hue for Indigo/Purple */

        --color-primary: hsl(var(--primary-hue), 81%, 59%);
        --color-primary-light: hsl(var(--primary-hue), 81%, 65%);
        --color-primary-dark: hsl(var(--primary-hue), 81%, 50%);
        --color-text-on-primary: #ffffff;
        
        --color-bg: hsl(var(--base-color), 20%, 9%); /* Very dark blue */
        --color-sidebar: hsla(var(--base-color), 20%, 12%, 0.8);
        --color-card: #FFFFFF;
        --color-card-header: #F9FAFB;
        
        --color-text-main: hsl(var(--base-color), 15%, 95%);
        --color-text-muted: hsl(var(--base-color), 10%, 65%);
        --color-form-text: hsl(var(--base-color), 10%, 45%);
        --color-form-text-dark-bg: hsl(var(--base-color), 20%, 85%);
        --color-border: hsl(var(--base-color), 20%, 20%);
        --color-input-border: #D1D5DB;

        --font-family-main: 'Manrope', sans-serif;
        --shadow-lg: 0 25px 50px -12px rgba(0, 0, 0, 0.4);
        --shadow-md: 0 10px 15px -3px rgba(0, 0, 0, 0.2), 0 4px 6px -2px rgba(0, 0, 0, 0.1);
        --radius-lg: 1rem;
        --radius-md: 0.5rem;
        --transition-speed: 0.3s;
    }
    
    body {
        background-color: var(--color-bg);
        /* Subtle textured background */
        background-image: radial-gradient(hsl(var(--base-color), 20%, 12%) 1px, transparent 1px);
        background-size: 16px 16px;
        font-family: var(--font-family-main);
        color: var(--color-text-main);
    }
    
    .profile-container {
        max-width: 1300px;
        margin: 5rem auto;
        display: grid;
        grid-template-columns: 300px 1fr;
        gap: 4rem;
        padding: 0 2rem;
        animation: fadeIn 1s ease-out;
    }
    
    /* --- SIDEBAR STYLING (GLASSMORPHISM REFINED) --- */
    .profile-sidebar {
        background: var(--color-sidebar);
        backdrop-filter: blur(16px);
        border: 1px solid var(--color-border);
        color: var(--color-text-main);
        padding: 3rem 2rem;
        border-radius: var(--radius-lg);
        text-align: center;
        align-self: start;
        position: sticky;
        top: 2rem;
        box-shadow: 0 8px 32px 0 rgba(0, 0, 0, 0.37);
        animation: slideInUp 0.8s 0.2s ease-out forwards;
        opacity: 0;
    }
    
    .profile-avatar {
        width: 100px; height: 100px; margin: 0 auto 1.5rem;
        border-radius: 50%;
        background: linear-gradient(135deg, var(--color-primary-light), var(--color-primary-dark));
        display: flex; align-items: center; justify-content: center;
        border: 2px solid rgba(255, 255, 255, 0.3);
        box-shadow: 0 0 25px hsla(var(--primary-hue), 81%, 59%, 0.5);
    }
    .profile-avatar i { font-size: 2.5rem; color: var(--color-text-on-primary); }
    .profile-sidebar h4 { font-weight: 700; font-size: 1.25rem; margin-bottom: 0.25rem; color: #FFFFFF; }
    .profile-sidebar .text-muted { color: var(--color-text-muted); font-size: 0.9rem; }
    
    .sidebar-nav { list-style: none; padding: 0; margin: 2.5rem 0 0; text-align: left; }
    .sidebar-nav li a {
        color: var(--color-text-muted); text-decoration: none; display: flex; align-items: center;
        padding: 0.85rem 1.5rem; border-radius: var(--radius-md); 
        transition: all var(--transition-speed) ease;
        font-weight: 500; margin: 0.3rem 0;
    }
    .sidebar-nav li a:hover {
        background-color: hsla(var(--primary-hue), 81%, 59%, 0.1);
        color: #FFFFFF;
        transform: translateX(5px);
    }
    .sidebar-nav li a.active {
        background-color: var(--color-primary);
        color: #FFFFFF; box-shadow: 0 4px 14px -1px hsla(var(--primary-hue), 81%, 59%, 0.4);
    }
    .sidebar-nav li a i { margin-right: 1.25rem; font-size: 1.1rem; width: 24px; text-align: center; }
    
    /* --- MAIN CONTENT STYLING --- */
    .profile-main {
        animation: slideInUp 0.8s 0.4s ease-out forwards;
        opacity: 0;
    }
    .main-header { margin-bottom: 3rem; }
    .main-header h3 { font-weight: 800; font-size: 2.75rem; letter-spacing: -1.5px; }
    .main-header p { color: var(--color-form-text-dark-bg); font-size: 1.1rem; max-width: 650px; margin-top: 0.5rem; }
    
    .form-card {
        background: var(--color-card); border-radius: var(--radius-lg);
        box-shadow: var(--shadow-lg); border: none;
        overflow: hidden;
    }
    .form-card-header { padding: 1.75rem 2.5rem; border-bottom: 1px solid #E5E7EB; background: var(--color-card-header); }
    .form-card-header h5 { margin: 0; font-weight: 700; display: flex; align-items: center; font-size: 1.1rem; color: #111827; }
    .form-card-header h5 i { color: var(--color-primary); margin-right: 1rem; font-size: 1.2rem; }
    .form-card-body { padding: 2.5rem; color: #1F2937; }
    .card-footer { padding: 1.75rem 2.5rem; background-color: var(--color-card-header); border-top: 1px solid #E5E7EB; display: flex; justify-content: flex-end; }
    
    /* --- ENHANCED FORM STYLES --- */
    .form-group { margin-bottom: 1.75rem; }
    .form-label { font-weight: 600; color: #374151; margin-bottom: 0.65rem; display: block; }
    
    .input-group { position: relative; }
    .input-group .form-icon {
        position: absolute; left: 1.25rem; top: 50%;
        transform: translateY(-50%);
        color: #9CA3AF;
        transition: color var(--transition-speed) ease;
        pointer-events: none;
    }
    .form-control {
        border: 1px solid var(--color-input-border);
        border-radius: var(--radius-md); padding: 0.85rem 1.25rem 0.85rem 3.25rem; /* Left padding for icon */
        transition: all var(--transition-speed) ease;
        background-color: #FFFFFF; font-size: 1rem; width: 100%;
        font-family: var(--font-family-main);
    }
    .input-group:focus-within .form-icon { color: var(--color-primary); }
    .form-control:focus {
        border-color: var(--color-primary);
        box-shadow: 0 0 0 3px hsla(var(--primary-hue), 81%, 59%, 0.2);
        outline: none;
    }
    
    /* Readonly and Editable styles */
    .form-control[readonly] { background-color: #F3F4F6; cursor: not-allowed; }
    .form-text { font-size: 0.8rem; color: var(--color-form-text); margin-top: 0.5rem; }
    .form-control-editable { border-width: 2px; border-color: var(--color-primary-light) !important; }

    /* --- BUTTON & ALERTS --- */
    .btn-premium {
        position: relative; overflow: hidden;
        background: linear-gradient(to right, var(--color-primary), var(--color-primary-light));
        color: white; border: none; border-radius: var(--radius-md); padding: 0.9rem 2rem;
        font-weight: 600; font-size: 1rem; transition: all var(--transition-speed) ease; cursor: pointer;
        box-shadow: var(--shadow-md);
    }
    .btn-premium:hover {
        transform: translateY(-3px);
        box-shadow: 0 12px 20px -6px hsla(var(--primary-hue), 81%, 59%, 0.5);
    }
    .btn-premium .shine {
        position: absolute; top: 0; left: -100%; width: 100%; height: 100%;
        background: linear-gradient(120deg, rgba(255,255,255,0) 20%, rgba(255,255,255,0.4) 50%, rgba(255,255,255,0) 80%);
        transition: left 0.6s ease-in-out;
    }
    .btn-premium:hover .shine { left: 100%; }
    .btn-premium i { margin-right: 0.75rem; }

    .alert { position: relative; padding: 1.25rem 1.5rem 1.25rem 3.5rem; margin-bottom: 2.5rem; border-radius: var(--radius-md); display: flex; align-items: center; font-weight: 500; gap: 1rem; border: 1px solid transparent; }
    .alert-icon { position: absolute; left: 1.25rem; top: 50%; transform: translateY(-50%); font-size: 1.5rem; }
    .alert-success { background-color: #F0FDF4; color: #15803D; border-color: #A7F3D0; }
    .alert-success .alert-icon { color: #22C55E; }
    .alert-danger { background-color: #FEF2F2; color: #B91C1C; border-color: #FECACA; }
    .alert-danger .alert-icon { color: #F87171; }
    
    .alert-success::after {
        content: ''; position: absolute; bottom: 0; left: 0; height: 4px;
        width: 100%; background-color: #22C55E;
        animation: success-timer 5s linear forwards;
    }
    .form-error { color: #DC2626; font-size: 0.875rem; margin-top: 0.5rem; display: block; font-weight: 500; }
    
    @media (max-width: 1024px) {
        .profile-container { grid-template-columns: 1fr; gap: 2.5rem; margin-top: 3rem; }
        .profile-sidebar { position: static; }
    }
</style>

<div class="profile-container">
    
    <aside class="profile-sidebar">
        <div class="profile-avatar">
            <i class="fa-solid fa-user-tie"></i>
        </div>
        <h4><?php echo htmlspecialchars($full_name ?? 'Teacher'); ?></h4>
        <p class="text-muted"><?php echo htmlspecialchars($email ?? 'No Email'); ?></p>
        
        <nav>
            <ul class="sidebar-nav">
                <li><a href="teacher_dashboard.php"><i class="fa-solid fa-grip-vertical"></i> Dashboard</a></li>
                <li><a href="teacher_profile.php"><i class="fa-solid fa-id-card-clip"></i> Profile</a></li>
                <li><a href="#" class="active"><i class="fa-solid fa-sliders"></i> Edit Settings</a></li>
                <li style="margin-top: 2.5rem; border-top: 1px solid var(--color-border); padding-top: 1.5rem;">
                    <a href="logout.php"><i class="fa-solid fa-arrow-right-from-bracket"></i> Sign Out</a>
                </li>
            </ul>
        </nav>
    </aside>

    <main class="profile-main">
        <div class="main-header">
            <h3>Account Settings</h3>
            <p>Manage and secure your account details. Your personal information is kept private and secure.</p>
        </div>

        <?php if(!empty($success_msg)): ?>
            <div class="alert alert-success">
                <i class="fa-solid fa-check-circle alert-icon"></i>
                <div><?php echo $success_msg; ?></div>
            </div>
        <?php endif; ?>
        <?php if(!empty($general_err)): ?>
            <div class="alert alert-danger">
                <i class="fa-solid fa-triangle-exclamation alert-icon"></i>
                <div><?php echo $general_err; ?></div>
            </div>
        <?php endif; ?>

        <?php if(empty($general_err)): ?>
        <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="post" novalidate>
            <div class="form-card">
                <div class="form-card-header">
                    <h5><i class="fa-solid fa-user-pen"></i> Identity & Contact Information</h5>
                </div>
                <div class="form-card-body">
                    <div class="row">
                        <div class="col-md-6 form-group">
                            <label for="full_name" class="form-label">Full Name</label>
                            <div class="input-group">
                                <i class="fa-solid fa-user form-icon"></i>
                                <input type="text" id="full_name" class="form-control" value="<?php echo htmlspecialchars($full_name ?? ''); ?>" readonly>
                            </div>
                            <p class="form-text">This field is managed by the administration.</p>
                        </div>
                        <div class="col-md-6 form-group">
                            <label for="username" class="form-label">Username</label>
                            <div class="input-group">
                                <i class="fa-solid fa-at form-icon"></i>
                                <input type="text" id="username" class="form-control" value="<?php echo htmlspecialchars($_SESSION['username'] ?? ''); ?>" readonly>
                            </div>
                            <p class="form-text">Your username cannot be changed.</p>
                        </div>
                        <div class="col-md-6 form-group">
                            <label for="email" class="form-label">Email Address</label>
                            <div class="input-group">
                                <i class="fa-solid fa-envelope form-icon"></i>
                                <input type="email" id="email" class="form-control" value="<?php echo htmlspecialchars($email ?? ''); ?>" readonly>
                            </div>
                             <p class="form-text">This field is managed by the administration.</p>
                        </div>
                         <div class="col-md-6 form-group">
                            <label for="phone_number" class="form-label">Phone Number</label>
                            <div class="input-group">
                                 <i class="fa-solid fa-phone form-icon"></i>
                                <input type="tel" name="phone_number" id="phone_number" class="form-control form-control-editable" value="<?php echo htmlspecialchars($phone_number ?? ''); ?>" placeholder="e.g., +1 (555) 123-4567">
                            </div>
                            <?php if(!empty($phone_err)): ?>
                                <span class="form-error"><?php echo $phone_err; ?></span>
                            <?php else: ?>
                                <p class="form-text">This is the only field you can edit.</p>
                            <?php endif; ?>
                        </div>
                         <div class="col-md-6 form-group">
                            <label for="department" class="form-label">Department</label>
                             <div class="input-group">
                                <i class="fa-solid fa-building-columns form-icon"></i>
                                <input type="text" id="department" class="form-control" value="<?php echo htmlspecialchars($department ?? ''); ?>" readonly>
                            </div>
                             <p class="form-text">This field is managed by the administration.</p>
                        </div>
                         <div class="col-md-6 form-group">
                            <label for="designation" class="form-label">Designation</label>
                             <div class="input-group">
                                <i class="fa-solid fa-briefcase form-icon"></i>
                                <input type="text" id="designation" class="form-control" value="<?php echo htmlspecialchars($designation ?? ''); ?>" readonly>
                            </div>
                             <p class="form-text">This field is managed by the administration.</p>
                        </div>
                    </div>
                </div>
                <div class="card-footer">
                     <button type="submit" class="btn-premium">
                        <span class="shine"></span>
                        <i class="fa-solid fa-floppy-disk"></i> Save Changes
                    </button>
                </div>
            </div>
        </form>
        <?php endif; ?>
        
    </main>
</div>
