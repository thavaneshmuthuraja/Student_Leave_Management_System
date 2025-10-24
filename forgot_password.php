<?php
// --- Core Includes and Setup ---
require_once 'config.php'; // Must have session_start() at its beginning

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception;

// Load Composer's autoloader - ADJUST PATH IF NEEDED
require __DIR__ . '/vendor/autoload.php';

// --- Constants for Password Reset Process ---
define('FP_OTP_CODE', 'fp_otp_code');
define('FP_OTP_EMAIL', 'fp_otp_email');
define('FP_OTP_USER_TYPE', 'fp_otp_user_type');
define('FP_OTP_EXPIRY', 'fp_otp_expiry');
define('FP_OTP_ATTEMPTS', 'fp_otp_attempts');
define('FP_CURRENT_STEP', 'fp_current_step'); // Session key for current step
define('OTP_LIFETIME_SECONDS', 600); // 10 minutes
define('MAX_OTP_ATTEMPTS', 3);

// --- PHP LOGIC (ERROR FIXED) ---
// --- Variable Initialization ---
$user_type_from_url = ''; // User type from GET parameter
$error_message = '';
$success_message = '';
$current_step = isset($_SESSION[FP_CURRENT_STEP]) ? $_SESSION[FP_CURRENT_STEP] : 'request_email';

// --- Determine User Type (Student or Teacher) ---
if (isset($_GET['type'])) {
    $user_type_from_url = htmlspecialchars(trim($_GET['type']));
    if ($user_type_from_url !== 'student' && $user_type_from_url !== 'teacher') {
        header("location: index.php?error=invalid_type_fp");
        exit;
    }
    if ($current_step == 'request_email' || !isset($_SESSION[FP_OTP_USER_TYPE])) {
        $_SESSION[FP_OTP_USER_TYPE] = $user_type_from_url;
    }
} elseif (!isset($_SESSION[FP_OTP_USER_TYPE]) && $current_step !== 'completed') {
    header("location: index.php?error=no_type_fp");
    exit;
}
$user_type = $_SESSION[FP_OTP_USER_TYPE] ?? $user_type_from_url;

// --- Helper Functions ---
function generate_otp($length = 6) { return substr(str_shuffle(str_repeat('0123456789', $length)), 0, $length); }
function clear_fp_session_data() {
    $user_type_to_keep = $_SESSION[FP_OTP_USER_TYPE] ?? null;
    $step_before_clearing = $_SESSION[FP_CURRENT_STEP] ?? null;
    unset($_SESSION[FP_OTP_CODE], $_SESSION[FP_OTP_EMAIL], $_SESSION[FP_OTP_EXPIRY], $_SESSION[FP_OTP_ATTEMPTS], $_SESSION[FP_CURRENT_STEP]);
    if ($user_type_to_keep && $step_before_clearing !== 'completed') {
        $_SESSION[FP_OTP_USER_TYPE] = $user_type_to_keep;
    }
}

// --- Main Logic for POST Requests ---
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (isset($_POST['submit_email']) && $current_step === 'request_email') {
        $email_input = filter_var(trim($_POST['email']), FILTER_SANITIZE_EMAIL);
        $_SESSION[FP_OTP_USER_TYPE] = $user_type;
        if (empty($email_input) || !filter_var($email_input, FILTER_VALIDATE_EMAIL)) {
            $error_message = "Please enter a valid email address.";
        } else {
            $table = ($user_type === 'student') ? "students" : "teachers";
            $sql = "SELECT id FROM $table WHERE email = ?";
            if ($stmt = mysqli_prepare($conn, $sql)) {
                mysqli_stmt_bind_param($stmt, "s", $email_input);
                mysqli_stmt_execute($stmt);
                mysqli_stmt_store_result($stmt);
                if (mysqli_stmt_num_rows($stmt) == 1) {
                    $otp = generate_otp();
                    $_SESSION[FP_OTP_CODE] = $otp; $_SESSION[FP_OTP_EMAIL] = $email_input;
                    $_SESSION[FP_OTP_EXPIRY] = time() + OTP_LIFETIME_SECONDS; $_SESSION[FP_OTP_ATTEMPTS] = 0;
                    $mail = new PHPMailer(true);
                    try {
                        $mail->isSMTP(); $mail->Host = 'smtp.gmail.com'; $mail->SMTPAuth = true;
                        $mail->Username = 'leavemanagesystemkongu@gmail.com'; $mail->Password = 'wfvv impb wkyd iytc';
                        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS; $mail->Port = 587;
                        $mail->setFrom('leavemanagesystemkongu@gmail.com', 'Leave Management System');
                        $mail->addAddress($email_input);
                        $mail->isHTML(false); $mail->Subject = "Password Reset OTP";
                        $mail->Body = "Your OTP for password reset is: $otp\nThis OTP is valid for " . (OTP_LIFETIME_SECONDS / 60) . " minutes.";
                        $mail->send();
                        $_SESSION[FP_CURRENT_STEP] = 'verify_otp'; $current_step = 'verify_otp';
                        $success_message = "An OTP has been sent to " . htmlspecialchars($email_input) . ".";
                    } catch (Exception $e) { $error_message = "Could not send OTP email. Please try again."; }
                } else { $error_message = "No account found with that email for the selected user type."; }
                mysqli_stmt_close($stmt);
            } else { $error_message = "Database error. Please try again later."; }
        }
    } elseif (isset($_POST['submit_otp']) && $current_step === 'verify_otp') {
        $submitted_otp = filter_var(trim($_POST['otp']), FILTER_SANITIZE_NUMBER_INT);
        if (empty($submitted_otp)) { $error_message = "Please enter the OTP.";
        } elseif (!isset($_SESSION[FP_OTP_CODE], $_SESSION[FP_OTP_EXPIRY])) {
            $error_message = "OTP session is invalid. Please start over.";
            clear_fp_session_data(); $_SESSION[FP_CURRENT_STEP] = 'request_email'; $current_step = 'request_email';
        } elseif (time() > $_SESSION[FP_OTP_EXPIRY]) {
            $error_message = "OTP has expired. Please request a new one.";
            clear_fp_session_data(); $_SESSION[FP_CURRENT_STEP] = 'request_email'; $current_step = 'request_email';
        } elseif (($_SESSION[FP_OTP_ATTEMPTS] ?? 0) >= MAX_OTP_ATTEMPTS) {
            $error_message = "Max OTP attempts reached. Please request a new OTP.";
            clear_fp_session_data(); $_SESSION[FP_CURRENT_STEP] = 'request_email'; $current_step = 'request_email';
        } elseif ($submitted_otp === $_SESSION[FP_OTP_CODE]) {
            $_SESSION[FP_CURRENT_STEP] = 'reset_password'; $current_step = 'reset_password';
            $success_message = "OTP verified. You can now set a new password.";
            unset($_SESSION[FP_OTP_ATTEMPTS]);
        } else {
            $_SESSION[FP_OTP_ATTEMPTS] = ($_SESSION[FP_OTP_ATTEMPTS] ?? 0) + 1;
            $remaining = MAX_OTP_ATTEMPTS - $_SESSION[FP_OTP_ATTEMPTS];
            $error_message = "Invalid OTP. " . ($remaining > 0 ? "$remaining attempts remaining." : "No attempts left. Request a new OTP.");
            if ($remaining <= 0) { clear_fp_session_data(); $_SESSION[FP_CURRENT_STEP] = 'request_email'; $current_step = 'request_email'; }
        }
    } elseif (isset($_POST['submit_password']) && $current_step === 'reset_password') {
        $new_pass = $_POST['new_password']; $confirm_pass = $_POST['confirm_password'];
        if (empty($new_pass) || empty($confirm_pass)) { $error_message = "Please enter and confirm your new password.";
        } elseif (strlen($new_pass) < 6) { $error_message = "Password must be at least 6 characters.";
        } elseif ($new_pass !== $confirm_pass) { $error_message = "Passwords do not match.";
        } elseif (!isset($_SESSION[FP_OTP_EMAIL], $_SESSION[FP_OTP_USER_TYPE])) {
            $error_message = "Session is invalid for password reset. Please start over.";
            clear_fp_session_data(); $_SESSION[FP_CURRENT_STEP] = 'request_email'; $current_step = 'request_email';
        } else {
            $hashed_pass = password_hash($new_pass, PASSWORD_DEFAULT);
            $table = ($_SESSION[FP_OTP_USER_TYPE] === 'student') ? "students" : "teachers";
            $sql = "UPDATE $table SET password = ? WHERE email = ?";
            if ($stmt = mysqli_prepare($conn, $sql)) {
                mysqli_stmt_bind_param($stmt, "ss", $hashed_pass, $_SESSION[FP_OTP_EMAIL]);
                if (mysqli_stmt_execute($stmt)) {
                    $success_message = "Your password has been successfully updated.";
                    $user_type_for_login = $_SESSION[FP_OTP_USER_TYPE];
                    clear_fp_session_data();
                    $_SESSION[FP_OTP_USER_TYPE] = $user_type_for_login;
                    $_SESSION[FP_CURRENT_STEP] = 'completed'; $current_step = 'completed';
                } else { $error_message = "Could not update password. Database error."; }
                mysqli_stmt_close($stmt);
            } else { $error_message = "Database error. Please try again."; }
        }
    }
}
if ($_SERVER["REQUEST_METHOD"] == "GET" && isset($_GET['action'])) {
    if ($_GET['action'] === 'start_over' || $_GET['action'] === 'resend_otp') {
        $user_type_for_redirect = $_SESSION[FP_OTP_USER_TYPE] ?? $user_type_from_url ?? 'student';
        clear_fp_session_data();
        $_SESSION[FP_CURRENT_STEP] = 'request_email'; $_SESSION[FP_OTP_USER_TYPE] = $user_type_for_redirect;
        $redirect_params = "?type=" . urlencode($user_type_for_redirect);
        if ($_GET['action'] === 'resend_otp') $redirect_params .= "¬ice=resend";
        header("Location: forgot_password.php" . $redirect_params); exit;
    }
}
// --- END OF PHP LOGIC ---

// --- View Helper Logic ---
$step1_class = ($current_step === 'request_email') ? 'active' : (($current_step !== 'request_email') ? 'completed' : '');
$step2_class = ($current_step === 'verify_otp') ? 'active' : (($current_step === 'reset_password' || $current_step === 'completed') ? 'completed' : '');
$step3_class = ($current_step === 'reset_password') ? 'active' : (($current_step === 'completed') ? 'completed' : '');
$step4_class = ($current_step === 'completed') ? 'active completed' : '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Password Recovery - LMS Portal</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<style>
    :root {
        --fp-primary: #4338CA;
        --fp-primary-dark: #3730A3;
        --fp-accent: #06b6d4;
        --fp-success: #10B981;
        --fp-brand-bg: #111827;
        --fp-brand-text: #ffffff;
        --fp-brand-text-muted: #9ca3af;
        --fp-gray-50: #F9FAFB;
        --fp-gray-200: #E5E7EB;
        --fp-gray-500: #6B7280;
        --fp-gray-900: #111827;
        --fp-danger: #EF4444;
        --fp-danger-light: #FEE2E2;
        --fp-border-radius: 1rem;
        --fp-shadow: 0 10px 15px -3px rgb(0 0 0 / 0.1), 0 4px 6px -4px rgb(0 0 0 / 0.1);
        --fp-transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    }
    @keyframes fadeIn { from { opacity: 0; transform: translateY(15px); } to { opacity: 1; transform: translateY(0); } }

    *, *::before, *::after { box-sizing: border-box; }
    body, html { margin: 0; padding: 0; height: 100%; }

    body {
        background-color: var(--fp-gray-50);
        font-family: 'Inter', sans-serif;
        color: var(--fp-gray-900);
        line-height: 1.6;
    }

    .fp-page-wrapper {
        display: grid;
        min-height: 100vh;
        grid-template-columns: 1fr;
    }
    
    .fp-branding-panel {
        background-color: var(--fp-brand-bg);
        background-image: 
            radial-gradient(circle at 100% 100%, var(--fp-accent) -20%, transparent 40%),
            linear-gradient(to right, rgba(255,255,255,0.03) 1px, transparent 1px),
            linear-gradient(to bottom, rgba(255,255,255,0.03) 1px, transparent 1px);
        background-size: 100% 100%, 2rem 2rem, 2rem 2rem;
        color: var(--fp-brand-text);
        display: none;
        flex-direction: column;
        justify-content: space-between;
        padding: 4rem;
        position: relative;
    }
    
    .fp-branding-panel .logo { font-size: 1.5rem; font-weight: 800; }
    .fp-branding-panel .tagline h2 { font-size: 2.5rem; font-weight: 700; letter-spacing: -0.025em; margin-bottom: 1rem; }
    .fp-branding-panel .tagline p { font-size: 1.1rem; color: var(--fp-brand-text-muted); max-width: 400px; margin-bottom: 3rem; }
    
    .features-list { list-style: none; padding: 0; margin: 0; display: flex; flex-direction: column; gap: 1.5rem; }
    .feature-item { display: flex; align-items: center; gap: 1rem; }
    .feature-item-icon { width: 40px; height: 40px; border-radius: 50%; background-color: rgba(255,255,255,0.05); display: flex; align-items: center; justify-content: center; color: var(--fp-accent); }
    .feature-item-text { font-weight: 500; }

    .fp-form-panel {
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 2rem;
    }

    .fp-container { width: 100%; max-width: 500px; }
    .fp-card {
        background: #ffffff;
        border-radius: var(--fp-border-radius);
        box-shadow: var(--fp-shadow);
        border: 1px solid var(--fp-gray-200);
        overflow: hidden;
        animation: fadeIn 0.6s ease-out;
    }
    
    .fp-progress-bar { display: flex; padding: 2rem 3rem; background-color: var(--fp-gray-50); border-bottom: 1px solid var(--fp-gray-200); }
    .fp-step { display: flex; align-items: center; flex-grow: 1; position: relative; }
    .fp-step:not(:last-child)::after {
        content: ''; position: absolute; left: calc(20px + 1rem); top: 20px;
        height: 2px; width: calc(100% - 40px - 2rem); background-color: var(--fp-gray-200); z-index: 1;
    }
    .line-fill {
        position: absolute; left: calc(20px + 1rem); top: 20px;
        height: 2px; width: calc(100% - 40px - 2rem); background: var(--fp-primary);
        transform: scaleX(0); transform-origin: left; transition: transform 0.4s ease-in-out; z-index: 2;
    }
    .fp-step.completed .line-fill { transform: scaleX(1); }

    .fp-step-icon {
        width: 40px; height: 40px; border-radius: 50%; background-color: #ffffff;
        border: 2px solid var(--fp-gray-200); display: flex; align-items: center;
        justify-content: center; font-size: 1.25rem; transition: var(--fp-transition);
        color: var(--fp-gray-500); z-index: 3;
    }
    .fp-step.active .fp-step-icon { border-color: var(--fp-primary); color: var(--fp-primary); }
    .fp-step.completed .fp-step-icon { border-color: var(--fp-primary); background-color: var(--fp-primary); color: white; }
    
    /* IMPROVED SPACING */
    .fp-card-body { padding: 3rem; }
    .form-header h4 { font-weight: 700; color: var(--fp-gray-900); margin-bottom: 0.75rem; }
    .form-header p { color: var(--fp-gray-500); margin-bottom: 2.5rem; } /* Increased margin */
    
    .fp-input-group { position: relative; margin-bottom: 1.5rem; }
    .fp-input-group .icon { position: absolute; left: 1rem; top: 50%; transform: translateY(-50%); color: var(--fp-gray-500); }
    .form-control-fp {
        padding: 1rem 1rem 1rem 3.25rem; font-size: 1rem; border: 1px solid var(--fp-gray-200);
        border-radius: 0.5rem; width: 100%; transition: var(--fp-transition);
    }
    .form-control-fp:focus { border-color: var(--fp-primary); box-shadow: 0 0 0 3px rgba(79, 70, 229, 0.15); outline: none; }
    .form-control-fp:focus + .icon { color: var(--fp-primary); }

    .btn-primary-fp {
        width: 100%; padding: 1rem 1.5rem; font-weight: 600; font-size: 1rem;
        background-color: var(--fp-primary); color: white; border: none;
        border-radius: 0.5rem; cursor: pointer; transition: var(--fp-transition);
    }
    .btn-primary-fp:hover { background-color: var(--fp-primary-dark); transform: translateY(-2px); box-shadow: var(--fp-shadow); }

    .alert-fp { padding: 1rem 1.5rem; border-radius: 0.5rem; margin-bottom: 2rem; display: flex; align-items: center; gap: 0.75rem; font-weight: 500; }
    .alert-fp-danger { background-color: var(--fp-danger-light); color: #991B1B; }
    .alert-fp-success { background-color: #ECFDF5; color: #065F46; }

    /* IMPROVED SPACING */
    .fp-footer-links { display: flex; justify-content: space-between; margin-top: 2rem; }
    .fp-login-link { text-align:center; margin-top: 2rem; }
    .fp-footer-links a, .fp-login-link a { color: var(--fp-primary); text-decoration: none; font-weight: 500; }
    .fp-footer-links a:hover, .fp-login-link a:hover { text-decoration: underline; }

    /* IMPROVED SPACING */
    .completed-icon-wrapper { margin-left: auto; margin-right: auto; margin-bottom: 2rem; width: 100px; }
    .completed-icon-wrapper .checkmark {
        width: 100px; height: 100px; border-radius: 50%; display: block;
        stroke-width: 3; stroke: white; stroke-miterlimit: 10;
        box-shadow: inset 0px 0px 0px var(--fp-success);
        animation: fill .4s ease-in-out .4s forwards, scale .3s ease-in-out .9s both;
    }
    .completed-icon-wrapper .checkmark__circle { stroke-dasharray: 166; stroke-dashoffset: 166; stroke-width: 2; stroke: var(--fp-success); animation: stroke 0.6s cubic-bezier(0.65, 0, 0.45, 1) forwards; }
    .completed-icon-wrapper .checkmark__check { transform-origin: 50% 50%; stroke-dasharray: 48; stroke-dashoffset: 48; animation: stroke 0.3s cubic-bezier(0.65, 0, 0.45, 1) 0.8s forwards; }
    @keyframes stroke { 100% { stroke-dashoffset: 0; } }
    @keyframes scale { 0%, 100% { transform: none; } 50% { transform: scale3d(1.1, 1.1, 1); } }
    @keyframes fill { 100% { box-shadow: inset 0px 0px 0px 50px var(--fp-success); } }

    @media (min-width: 992px) {
        .fp-page-wrapper { grid-template-columns: 450px 1fr; }
        .fp-branding-panel { display: flex; }
    }
    @media (max-width: 480px) {
        .fp-card-body { padding: 2rem; }
        .fp-progress-bar { padding: 1.5rem; }
    }
</style>
</head>
<body>

<div class="fp-page-wrapper">
    <div class="fp-branding-panel">
        <div>
            <div class="logo">LMS Portal</div>
            <div class="tagline">
                <h2>Secure & Simple Recovery</h2>
                <p>Regain access to your account through our streamlined and secure password recovery process.</p>
                <ul class="features-list">
                    <li class="feature-item">
                        <div class="feature-item-icon"><i class="bi bi-shield-lock-fill"></i></div>
                        <span class="feature-item-text">Secure Encryption</span>
                    </li>
                    <li class="feature-item">
                        <div class="feature-item-icon"><i class="bi bi-clock-history"></i></div>
                        <span class="feature-item-text">Instant OTP Alerts</span>
                    </li>
                    <li class="feature-item">
                        <div class="feature-item-icon"><i class="bi bi-headset"></i></div>
                        <span class="feature-item-text">24/7 Reliable Service</span>
                    </li>
                </ul>
            </div>
        </div>
        <div class="footer-note">© <?php echo date("Y"); ?> Leave Management System</div>
    </div>
    <div class="fp-form-panel">
        <main class="fp-container">
            <div class="fp-card">
                <div class="fp-progress-bar">
                    <div class="fp-step <?php echo $step1_class; ?>">
                        <div class="fp-step-icon"><i class="bi bi-envelope-at"></i></div>
                        <div class="line-fill"></div>
                    </div>
                    <div class="fp-step <?php echo $step2_class; ?>">
                        <div class="fp-step-icon"><i class="bi bi-shield-check"></i></div>
                        <div class="line-fill"></div>
                    </div>
                    <div class="fp-step <?php echo $step3_class; ?>">
                        <div class="fp-step-icon"><i class="bi bi-key-fill"></i></div>
                        <div class="line-fill"></div>
                    </div>
                    <div class="fp-step <?php echo $step4_class; ?>">
                        <div class="fp-step-icon"><i class="bi bi-check2-circle"></i></div>
                    </div>
                </div>

                <div class="fp-card-body">
                    <?php if (!empty($error_message)): ?>
                        <div class="alert-fp alert-fp-danger"><i class="bi bi-x-circle-fill"></i> <?php echo htmlspecialchars($error_message); ?></div>
                    <?php endif; ?>
                    <?php if (!empty($success_message) && $current_step !== 'completed'): ?>
                        <div class="alert-fp alert-fp-success"><i class="bi bi-check-circle-fill"></i> <?php echo htmlspecialchars($success_message); ?></div>
                    <?php endif; ?>

                    <?php if ($current_step === 'request_email'): ?>
                        <div class="form-header">
                            <h4>Enter Your Account Email</h4>
                            <p>We'll send a one-time password (OTP) to your registered email to begin the recovery process.</p>
                        </div>
                        <form action="forgot_password.php?type=<?php echo htmlspecialchars($user_type); ?>" method="post" novalidate>
                            <div class="fp-input-group">
                                <input type="email" name="email" id="email" class="form-control-fp" required placeholder="your.email@example.com" autofocus>
                                <i class="icon bi bi-at"></i>
                            </div>
                            <button type="submit" name="submit_email" class="btn-primary-fp">Send Recovery Code</button>
                        </form>
                        <div class="fp-login-link">
                            <a href="login.php?type=<?php echo htmlspecialchars($user_type); ?>">Remembered your password? Login</a>
                        </div>

                    <?php elseif ($current_step === 'verify_otp'): ?>
                        <div class="form-header">
                            <h4>Verify Your Identity</h4>
                            <p>An OTP was sent to <strong><?php echo htmlspecialchars($_SESSION[FP_OTP_EMAIL] ?? ''); ?></strong>. Please check your inbox.</p>
                        </div>
                        <form action="forgot_password.php?type=<?php echo htmlspecialchars($user_type); ?>" method="post" novalidate>
                            <div class="fp-input-group">
                                <input type="text" name="otp" id="otp" class="form-control-fp" placeholder="Enter 6-digit OTP" pattern="\d{6}" title="Enter 6-digit OTP" required autofocus>
                                <i class="icon bi bi-hash"></i>
                            </div>
                            <button type="submit" name="submit_otp" class="btn-primary-fp">Verify Code</button>
                        </form>
                        <div class="fp-footer-links">
                            <a href="forgot_password.php?type=<?php echo htmlspecialchars($user_type); ?>&action=resend_otp">Resend Code</a>
                            <a href="forgot_password.php?type=<?php echo htmlspecialchars($user_type); ?>&action=start_over">Use a Different Email</a>
                        </div>

                    <?php elseif ($current_step === 'reset_password'): ?>
                        <div class="form-header">
                            <h4>Set a New Password</h4>
                            <p>Create a strong, new password for your account. Please make it at least 6 characters long.</p>
                        </div>
                        <form action="forgot_password.php?type=<?php echo htmlspecialchars($user_type); ?>" method="post" novalidate>
                            <div class="fp-input-group">
                                <input type="password" name="new_password" id="new_password" class="form-control-fp" placeholder="New Password" minlength="6" required autofocus>
                                <i class="icon bi bi-lock-fill"></i>
                            </div>
                            <div class="fp-input-group">
                                <input type="password" name="confirm_password" id="confirm_password" class="form-control-fp" placeholder="Confirm New Password" minlength="6" required>
                                 <i class="icon bi bi-check2-all"></i>
                            </div>
                            <button type="submit" name="submit_password" class="btn-primary-fp">Update Password</button>
                        </form>

                    <?php elseif ($current_step === 'completed'): ?>
                        <div class="text-center">
                            <div class="completed-icon-wrapper">
                                <svg class="checkmark" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 52 52">
                                    <circle class="checkmark__circle" cx="26" cy="26" r="25" fill="none"/>
                                    <path class="checkmark__check" fill="none" d="M14.1 27.2l7.1 7.2 16.7-16.8"/>
                                </svg>
                            </div>
                            <div class="form-header mt-3">
                                <h4>Password Reset!</h4>
                                <p><?php echo htmlspecialchars($success_message); ?> You can now log in with your new credentials.</p>
                            </div>
                            <a href="login.php?type=<?php echo htmlspecialchars($_SESSION[FP_OTP_USER_TYPE] ?? $user_type); ?>" class="btn-primary-fp" style="width: auto; display: inline-block; padding: 0.8rem 2rem;">Proceed to Login</a>
                        </div>
                        <?php if (isset($_SESSION[FP_OTP_USER_TYPE])) unset($_SESSION[FP_OTP_USER_TYPE]); ?>
                    <?php endif; ?>
                </div>
            </div>
        </main>
    </div>
</div>

</body>
</html>