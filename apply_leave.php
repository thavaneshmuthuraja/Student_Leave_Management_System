<?php
// <<< PHP LOGIC: Your robust backend logic remains untouched and is the core of this page. >>>
require_once 'config.php';

if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true || !isset($_SESSION["user_type"]) || $_SESSION["user_type"] !== "student") {
    header("location: login.php?type=student");
    exit;
}
$student_id = $_SESSION["id"];
$page_message = "";
$message_type = "";
if (isset($_SESSION['flash_message'])) {
    $page_message = $_SESSION['flash_message'];
    $message_type = 'success';
    unset($_SESSION['flash_message']);
}

// ==========================================================================================
// Dynamic Leave Balance Calculation
// ==========================================================================================
$total_leave_days = 15; // The fixed maximum number of leave days.
$used_days = 0;         // Default to 0 used days.
$sql_leave_taken = "SELECT SUM(number_of_days) AS total_days_taken FROM leave_applications WHERE student_id = ? AND status = 'Approved'";
if ($stmt_leave_taken = mysqli_prepare($conn, $sql_leave_taken)) {
    mysqli_stmt_bind_param($stmt_leave_taken, "i", $student_id);
    mysqli_stmt_execute($stmt_leave_taken);
    $result_leave_taken = mysqli_stmt_get_result($stmt_leave_taken);
    $row_leave_taken = mysqli_fetch_assoc($result_leave_taken);
    if ($row_leave_taken && $row_leave_taken['total_days_taken'] !== null) {
        $used_days = (float)$row_leave_taken['total_days_taken'];
    }
    mysqli_stmt_close($stmt_leave_taken);
}
$leave_balance = ['total' => $total_leave_days, 'used' => $used_days, 'remaining' => max(0, $total_leave_days - $used_days)];
// ========================== END DYNAMIC CALCULATION =======================================

$sql_student_details = "SELECT s.id, s.full_name, s.roll_number, s.department, s.section, s.faculty_advisor_id, fa.full_name AS advisor_name, s.hod_id, h.full_name AS hod_name FROM students s LEFT JOIN teachers fa ON s.faculty_advisor_id = fa.id LEFT JOIN teachers h ON s.hod_id = h.id WHERE s.id = ?";
$student_data = null;
if ($stmt_details = mysqli_prepare($conn, $sql_student_details)) {
    mysqli_stmt_bind_param($stmt_details, "i", $student_id);
    if(mysqli_stmt_execute($stmt_details)) {
        $result = mysqli_stmt_get_result($stmt_details);
        $student_data = mysqli_fetch_assoc($result);
    }
    mysqli_stmt_close($stmt_details);
}
if (!$student_data || empty($student_data['faculty_advisor_id']) || empty($student_data['hod_id'])) {
    $page_message = "Your profile is incomplete. Your Faculty Advisor or HOD has not been assigned. Please contact the college administration to resolve this.";
    $message_type = 'error';
}
$leave_category = ""; $leave_duration = ""; $single_date = ""; $start_date_multi = ""; $end_date_multi = ""; $is_hourly = false; $permission_hours = ""; $reason = "";
$leave_category_err = $leave_duration_err = $date_err = $permission_hours_err = $reason_err = $file_err = "";
$defined_leave_categories = ["Sick Leave", "Family Function", "Medical Appointment", "Personal Work", "On Duty", "Other"];
if ($_SERVER["REQUEST_METHOD"] == "POST" && $message_type !== 'error') {
    $leave_category = trim($_POST["leave_category"] ?? ''); $leave_duration = trim($_POST["leave_duration"] ?? '');
    $single_date = trim($_POST["single_date"] ?? ''); $start_date_multi = trim($_POST["start_date_multi"] ?? '');
    $end_date_multi = trim($_POST["end_date_multi"] ?? ''); $is_hourly = isset($_POST['is_hourly']);
    $permission_hours = trim($_POST["permission_hours"] ?? ''); $reason = trim($_POST["reason"] ?? '');
    if (empty($leave_category)) { $leave_category_err = "Please select a leave category."; }
    if (empty($leave_duration)) { $leave_duration_err = "Please select the leave duration."; }
    if (empty($reason)) { $reason_err = "Please provide a detailed reason."; }
    $leave_type_db = ""; $number_of_days = 0; $start_date = ""; $end_date = "";
    if ($leave_duration === 'single') {
        if (empty($single_date)) { $date_err = "Please select a date."; } else { $start_date = $end_date = $single_date; }
        if ($is_hourly) {
            $leave_type_db = "Permission"; $number_of_days = 0.5;
            if (empty($permission_hours)) { $permission_hours_err = "Please specify hours."; }
            elseif (!filter_var($permission_hours, FILTER_VALIDATE_INT, ["options" => ["min_range" => 1, "max_range" => 8]])) { $permission_hours_err = "Hours must be between 1 and 8."; }
        } else { $leave_type_db = "Full Day"; $number_of_days = 1; $permission_hours = null; }
    } elseif ($leave_duration === 'multi') {
        $leave_type_db = "Full Day"; $permission_hours = null;
        if (empty($start_date_multi)) { $date_err = "Please select a start date."; }
        if (empty($end_date_multi)) { $date_err .= (empty($date_err) ? "" : " ") . "Please select an end date."; }
        if (empty($date_err) && strtotime($end_date_multi) < strtotime($start_date_multi)) { $date_err = "End date cannot be before start date."; }
        if (empty($date_err)) {
            $start_date = $start_date_multi; $end_date = $end_date_multi;
            try { $d1 = new DateTime($start_date); $d2 = new DateTime($end_date); $number_of_days = $d1->diff($d2)->days + 1; } 
            catch(Exception $e) { $date_err = "Invalid date format."; }
        }
    }

    if (empty($date_err) && !empty($start_date) && !empty($end_date)) {
        $sql_check_overlap = "SELECT id FROM leave_applications WHERE student_id = ? AND status NOT IN ('Rejected', 'Cancelled') AND ? <= end_date AND ? >= start_date";
        if ($stmt_check = mysqli_prepare($conn, $sql_check_overlap)) {
            mysqli_stmt_bind_param($stmt_check, "iss", $student_id, $start_date, $end_date);
            mysqli_stmt_execute($stmt_check);
            mysqli_stmt_store_result($stmt_check);
            if (mysqli_stmt_num_rows($stmt_check) > 0) {
                $date_err = "You already have a pending or approved leave for the selected date(s).";
            }
            mysqli_stmt_close($stmt_check);
        }
    }
    
    // Check remaining leave balance
    if (empty($date_err) && $number_of_days > 15) {
        $date_err = "Leave duration cannot exceed 15 consecutive days.";
    }
    if (empty($date_err) && $leave_balance['remaining'] < $number_of_days) {
        $date_err = "You do not have enough leave balance. Remaining: " . $leave_balance['remaining'] . " days, Requested: " . $number_of_days . " days.";
    }

    $supporting_document_path_for_db = NULL;
    if (isset($_FILES["supporting_document"]) && $_FILES["supporting_document"]["error"] == UPLOAD_ERR_OK) {
        $upload_dir = 'uploads/leave_documents/'; 
        if (!is_dir($upload_dir)) { @mkdir($upload_dir, 0755, true); }
        $allowed_types = ['application/pdf', 'image/jpeg', 'image/png']; $max_file_size = 5 * 1024 * 1024;
        if (!in_array($_FILES["supporting_document"]["type"], $allowed_types)) { $file_err = "Invalid file type. Only PDF, JPG, PNG."; }
        elseif ($_FILES["supporting_document"]["size"] > $max_file_size) { $file_err = "File too large. Max 5MB."; }
        else {
            $file_extension = pathinfo($_FILES["supporting_document"]["name"], PATHINFO_EXTENSION);
            $unique_filename = "leave_" . $student_id . "_" . time() . "." . $file_extension;
            $target_file = $upload_dir . $unique_filename;
            if (move_uploaded_file($_FILES["supporting_document"]["tmp_name"], $target_file)) { $supporting_document_path_for_db = $target_file; } 
            else { $file_err = "Error uploading file."; }
        }
    }
    if (empty($leave_category_err) && empty($leave_duration_err) && empty($date_err) && empty($permission_hours_err) && empty($reason_err) && empty($file_err)) {
        $sql_insert = "INSERT INTO leave_applications (student_id, faculty_advisor_id, hod_id, leave_type, leave_category, start_date, end_date, number_of_days, permission_hours, reason, supporting_document_path, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'Pending Advisor')";
        if ($stmt_insert = mysqli_prepare($conn, $sql_insert)) {
            mysqli_stmt_bind_param($stmt_insert, "iiissssdiss", $student_id, $student_data['faculty_advisor_id'], $student_data['hod_id'], $leave_type_db, $leave_category, $start_date, $end_date, $number_of_days, $permission_hours, $reason, $supporting_document_path_for_db);
            if (mysqli_stmt_execute($stmt_insert)) {
                $_SESSION['flash_message'] = "Leave application submitted successfully!"; header("Location: apply_leave.php"); exit;
            } else { $page_message = "Database error: Could not submit application."; $message_type = 'error'; }
            mysqli_stmt_close($stmt_insert);
        } else { $page_message = "Database error: Failed to prepare statement."; $message_type = 'error'; }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>New Leave Request | Student Portal</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
  <style>
    :root {
      --primary-color: #4338CA; --primary-dark: #312E81;
      --accent-color: #14B8A6; --accent-dark: #0F766E;
      --text-main: #111827; --text-light: #6B7280; --border-color: #D1D5DB;
      --bg-main: #F9FAFB; --bg-white: #FFFFFF; --bg-sidebar: #F8F9FC;
      --success-bg: #ECFDF5; --success-text: #065F46; --error-bg: #FEF2F2; --error-text: #991B1B;
      --radius-xl: 1rem; --radius-lg: 0.75rem; --radius-md: 0.5rem;
      --shadow-sm: 0 1px 2px 0 rgba(0, 0, 0, 0.05); --shadow-md: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -2px rgba(0, 0, 0, 0.1);
      --shadow-lg: 0 10px 15px -3px rgba(0, 0, 0, 0.1), 0 4px 6px -4px rgba(0, 0, 0, 0.1);
      --shadow-xl: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 8px 10px -6px rgba(0, 0, 0, 0.1);
    }
    *, *::before, *::after { box-sizing: border-box; }
    body { 
        font-family: 'Inter', sans-serif; background-color: var(--bg-main); color: var(--text-main); 
        -webkit-font-smoothing: antialiased; -moz-osx-font-smoothing: grayscale; 
        background-image: radial-gradient(ellipse 80% 50% at 50% -20%, rgba(120, 113, 198, 0.15), rgba(255, 255, 255, 0));
    }
    .page-wrapper { display: flex; justify-content: center; align-items: flex-start; min-height: 100vh; padding: 3rem 1.5rem; }
    .form-container {
      display: grid; grid-template-columns: 1fr 380px; gap: 4rem; width: 100%; max-width: 1200px;
      background: rgba(255, 255, 255, 0.6); backdrop-filter: blur(30px); -webkit-backdrop-filter: blur(30px);
      border-radius: var(--radius-xl); border: 1px solid rgba(255, 255, 255, 0.9);
      box-shadow: var(--shadow-xl);
    }
    .main-form-content { padding: 3rem; }
    .form-header h1 { font-size: 2.25rem; font-weight: 800; letter-spacing: -0.025em; } .form-header p { color: var(--text-light); margin-top: 0.5rem; font-size: 1.125rem; }
    .message { display: flex; align-items: center; gap: 0.75rem; padding: 1rem; margin-bottom: 2rem; border-radius: var(--radius-lg); font-weight: 500; border: 1px solid; }
    .message.success { background-color: var(--success-bg); color: var(--success-text); border-color: #A7F3D0; } 
    .message.error { background-color: var(--error-bg); color: var(--error-text); border-color: #FECACA; }
    .progress-stepper { display: flex; align-items: center; margin: 3rem 0; padding: 0; list-style-type: none; }
    .step { flex: 1 1 0%; position: relative; text-align: center; }
    .step-circle { width: 2.5rem; height: 2.5rem; border-radius: 50%; background-color: var(--bg-white); border: 2px solid var(--border-color); display: flex; justify-content: center; align-items: center; font-weight: 600; transition: all 0.4s ease; margin: 0 auto; position: relative; z-index: 2; }
    .step-check { font-size: 1.2rem; } .step-label { margin-top: 0.75rem; font-size: 0.875rem; font-weight: 600; color: var(--text-light); transition: all 0.4s ease; }
    .step:not(:last-child)::after { content: ''; position: absolute; top: calc(1.25rem - 1px); left: 50%; width: 100%; height: 2px; background-color: var(--border-color); z-index: 1; transform-origin: left; transform: scaleX(1); transition: transform 0.4s ease; }
    .step.completed:not(:last-child)::after { background-color: var(--primary-color); }
    .step.active .step-circle, .step.completed .step-circle { border-color: var(--primary-color); background-color: var(--primary-color); color: var(--bg-white); transform: scale(1.1); }
    .step.active .step-label, .step.completed .step-label { color: var(--text-main); }
    .form-step { display: none; animation: fadeIn 0.5s ease-in-out; } .form-step.active { display: block; }
    @keyframes fadeIn { from { opacity: 0; transform: translateY(10px); } to { opacity: 1; transform: translateY(0); } }
    .form-group { margin-bottom: 2rem; } .field-label { display: block; margin-bottom: 0.75rem; font-weight: 600; font-size: 0.875rem; }
    .input-wrapper { position: relative; } .input-icon { position: absolute; left: 0; top: 50%; transform: translateY(-50%); color: var(--text-light); font-size: 1.125rem; }
    .input-field { width: 100%; padding: 0.875rem 0.5rem 0.875rem 0; border: none; border-bottom: 2px solid var(--border-color); border-radius: 0; background-color: transparent; transition: all 0.2s ease; font-size: 1rem; }
    .input-field.has-icon { padding-left: 2.5rem; } .input-field:focus { outline: none; border-color: var(--primary-color); background-color: rgba(249, 250, 251, 0.5); }
    .input-field::placeholder { color: #9CA3AF; }
    .error-text { color: var(--error-text); font-size: 0.875rem; margin-top: 0.5rem; }
    .segmented-control { position: relative; display: flex; background: #F3F4F6; padding: 0.375rem; border-radius: var(--radius-lg); }
    .segmented-control-indicator { position: absolute; top: 0.375rem; bottom: 0.375rem; background-color: var(--bg-white); border-radius: var(--radius-md); box-shadow: var(--shadow-sm); transition: all 0.4s cubic-bezier(0.25, 0.8, 0.25, 1); }
    .segmented-control label { flex: 1; text-align: center; padding: 0.75rem; border-radius: var(--radius-md); cursor: pointer; transition: color 0.3s ease; font-weight: 600; z-index: 1; user-select: none; }
    .segmented-control input[type="radio"] { display: none; }
    .segmented-control input:checked + span { color: var(--primary-color); }
    .checkbox-label { display: inline-flex; align-items: center; gap: 0.75rem; padding: 0.75rem 1rem; border-radius: var(--radius-lg); background: #F3F4F6; cursor: pointer; border: 1px solid #E5E7EB; }
    .file-upload-wrapper { border: 2px dashed var(--border-color); border-radius: var(--radius-lg); padding: 1rem; text-align: center; transition: all 0.3s ease; background-color: var(--bg-white); }
    .file-upload-wrapper.has-file { border-style: solid; background-color: #F0F9FF; border-color: #3B82F6; }
    .file-upload-wrapper.dragover { border-color: var(--primary-color); background-color: #F4F4F5; transform: scale(1.02); }
    .file-upload-prompt { cursor: pointer; padding: 2rem; } .file-upload-prompt .icon { font-size: 2.5rem; color: var(--primary-color); margin-bottom: 1rem; display: inline-block; }
    .file-upload-prompt p { font-weight: 600; font-size: 1.125rem; } .file-upload-prompt span { font-size: 0.875rem; color: var(--text-light); }
    .file-selected-state { display: flex; align-items: center; justify-content: space-between; padding: 0.75rem; }
    .file-info { display: flex; align-items: center; gap: 0.75rem; overflow: hidden; } .file-info .icon { font-size: 2rem; color: #3B82F6; flex-shrink: 0; }
    .file-name { font-weight: 500; font-size: 0.875rem; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; } 
    #remove-file-btn { background: none; border: none; font-size: 1.25rem; color: var(--text-light); cursor: pointer; flex-shrink: 0; transition: color 0.2s; }
    #remove-file-btn:hover { color: var(--error-text); }
    input[type="file"] { display: none; }
    .form-navigation { display: flex; justify-content: space-between; margin-top: 3rem; border-top: 1px solid var(--border-color); padding-top: 2rem; }
    .button { display: inline-flex; align-items: center; gap: 0.75rem; padding: 0.875rem 1.75rem; border-radius: var(--radius-lg); font-weight: 600; border: 2px solid transparent; cursor: pointer; transition: all 0.3s ease; user-select: none; }
    .button-primary { background-image: linear-gradient(to right, var(--primary-color), var(--primary-dark)); color: var(--bg-white); box-shadow: var(--shadow-md); } 
    .button-primary:hover { transform: translateY(-3px); box-shadow: var(--shadow-lg); }
    .button-secondary { background-color: var(--bg-white); color: var(--text-main); border-color: var(--border-color); } .button-secondary:hover { background-color: #F3F4F6; border-color: #9CA3AF; }
    .info-panel { background-color: var(--bg-sidebar); border-left: 1px solid #E5E7EB; padding: 3rem; border-top-right-radius: var(--radius-xl); border-bottom-right-radius: var(--radius-xl); }
    .info-panel .info-block { margin-bottom: 2.5rem; border-bottom: 1px solid var(--border-color); padding-bottom: 2.5rem; }
    .info-panel .info-block:last-child { border-bottom: none; margin-bottom: 0; padding-bottom: 0; }
    .info-panel h3 { font-size: 1rem; font-weight: 700; color: var(--text-main); margin-bottom: 1.5rem; display: flex; align-items: center; gap: 0.75rem; }
    .info-panel h3 .icon { color: var(--primary-color); }
    .info-item { display: flex; align-items: flex-start; gap: 1rem; margin-bottom: 1.25rem; }
    .info-item .icon { font-size: 1rem; color: var(--text-light); width: 24px; text-align: center; margin-top: 4px; }
    .info-item .details .label { font-size: 0.875rem; color: var(--text-light); } .info-item .details .value { font-weight: 600; color: var(--text-main); }
    .approval-workflow { position: relative; }
    .workflow-item { position: relative; padding-left: 2.5rem; padding-bottom: 2rem; }
    .workflow-item:last-child { padding-bottom: 0; }
    .workflow-item::before { content: ''; position: absolute; left: 0.75rem; top: 0.25rem; width: 2px; height: 100%; background-color: var(--border-color); }
    .workflow-item:last-child::before { display: none; }
    .workflow-item .icon { position: absolute; left: calc(0.75rem - 0.75rem); top: 0; width: 1.5rem; height: 1.5rem; border-radius: 50%; background-color: var(--bg-white); border: 2px solid var(--primary-color); color: var(--primary-color); display: flex; align-items: center; justify-content: center; font-size: 0.75rem; }
    .workflow-item .details .role { font-weight: 600; }
    .workflow-item .details .name { font-size: 0.875rem; color: var(--text-light); }
    .leave-balance-chart { position: relative; width: 150px; height: 150px; margin: 0 auto 1.5rem; }
    .leave-balance-chart .chart-bg { fill: none; stroke: #E5E7EB; stroke-width: 18; }
    .leave-balance-chart .chart-fg { fill: none; stroke: url(#chart-gradient); stroke-width: 18; stroke-linecap: round; transform-origin: 50% 50%; transform: rotate(-90deg); transition: stroke-dashoffset 1s cubic-bezier(0.6, 0, 0.4, 1); }
    .chart-text { position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%); text-align: center; }
    .chart-text .days { font-size: 2.5rem; font-weight: 800; line-height: 1; } .chart-text .label { font-size: 0.875rem; color: var(--text-light); font-weight: 500; text-transform: uppercase; letter-spacing: 0.05em; }
    .balance-details { text-align: center; font-size: 0.875rem; color: var(--text-light); }
    .balance-details strong { color: var(--text-main); font-weight: 600; }
    @media (max-width: 1100px) { .form-container { grid-template-columns: 1fr; } .info-panel { grid-row: 1; border-left: none; border-bottom: 1px solid #E5E7EB; border-radius: var(--radius-xl) var(--radius-xl) 0 0; } }
    @media (max-width: 640px) { .main-form-content, .info-panel { padding: 1.5rem; } .page-wrapper { padding: 1.5rem 0.5rem; } }
  </style>
</head>
<body>
<div class="page-wrapper">
    <div class="form-container">
        <main class="main-form-content">
            <div class="form-header"><h1>New Leave Request</h1><p>Complete the form to submit your application.</p></div>
            <?php if(!empty($page_message)): ?><div class="message <?php echo htmlspecialchars($message_type); ?>"><i class="fas fa-<?php echo $message_type === 'success' ? 'check-circle' : 'exclamation-triangle'; ?>"></i> <?php echo htmlspecialchars($page_message); ?></div><?php endif; ?>

            <?php if ($message_type !== 'error' || $_SERVER['REQUEST_METHOD'] === 'POST'): ?>
            <ul class="progress-stepper">
                <li class="step active" id="step-1"><div class="step-circle"><span class="step-number">1</span><i class="fas fa-check step-check" style="display:none;"></i></div><div class="step-label">Details</div></li>
                <li class="step" id="step-2"><div class="step-circle"><span class="step-number">2</span><i class="fas fa-check step-check" style="display:none;"></i></div><div class="step-label">Dates</div></li>
                <li class="step" id="step-3"><div class="step-circle"><span class="step-number">3</span><i class="fas fa-check step-check" style="display:none;"></i></div><div class="step-label">Reason</div></li>
            </ul>
            <form id="leave-form" action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="post" enctype="multipart/form-data" novalidate>
                <fieldset class="form-step active" id="form-step-1">
                    <div class="form-group"><label for="leave_category" class="field-label">Category of Leave</label><div class="input-wrapper"><i class="fas fa-tags input-icon"></i><select name="leave_category" id="leave_category" class="input-field has-icon" required><option value="">-- Select a Category --</option><?php foreach($defined_leave_categories as $cat): ?><option value="<?php echo $cat; ?>" <?php echo ($leave_category === $cat) ? 'selected' : ''; ?>><?php echo $cat; ?></option><?php endforeach; ?></select></div><p class="error-text" id="err-leave_category"><?php echo $leave_category_err; ?></p></div>
                </fieldset>
                <fieldset class="form-step" id="form-step-2">
                    <div class="form-group"><label class="field-label">Leave Duration</label><div class="segmented-control" id="duration-control"><div class="segmented-control-indicator"></div><label><input type="radio" name="leave_duration" value="single" required <?php echo ($leave_duration === 'single' || empty($leave_duration)) ? 'checked' : ''; ?>><span>Single Day</span></label><label><input type="radio" name="leave_duration" value="multi" required <?php echo ($leave_duration === 'multi') ? 'checked' : ''; ?>><span>Multiple Days</span></label></div><p class="error-text" id="err-leave_duration"><?php echo $leave_duration_err; ?></p></div>
                    <div id="single-day-group"><div class="form-group"><label for="single_date" class="field-label">Select Date</label><div class="input-wrapper"><i class="fas fa-calendar-day input-icon"></i><input type="date" name="single_date" id="single_date" class="input-field has-icon" value="<?php echo htmlspecialchars($single_date); ?>"></div><p class="error-text" id="err-date"><?php echo ($leave_duration === 'single' ? $date_err : ''); ?></p></div><div class="form-group"><label class="checkbox-label"><input type="checkbox" name="is_hourly" id="is_hourly_permission" <?php echo $is_hourly ? 'checked' : ''; ?>><span>Requesting Hourly Permission on this day?</span></label></div></div>
                    <div id="hourly-group" style="display:none;"><div class="form-group"><label for="permission_hours" class="field-label">Number of Hours (1-8)</label><div class="input-wrapper"><i class="fas fa-clock input-icon"></i><input type="number" name="permission_hours" id="permission_hours" class="input-field has-icon" min="1" max="8" value="<?php echo htmlspecialchars($permission_hours); ?>"></div><p class="error-text" id="err-permission_hours"><?php echo $permission_hours_err; ?></p></div></div>
                    <div id="multi-day-group" style="display:none;"><div class="form-group" style="display: flex; gap: 1.5rem;"><div style="flex: 1;"><label for="start_date_multi" class="field-label">Start Date</label><div class="input-wrapper"><i class="fas fa-calendar-alt input-icon"></i><input type="date" name="start_date_multi" id="start_date_multi" class="input-field has-icon" value="<?php echo htmlspecialchars($start_date_multi); ?>"></div></div><div style="flex: 1;"><label for="end_date_multi" class="field-label">End Date</label><div class="input-wrapper"><i class="fas fa-calendar-alt input-icon"></i><input type="date" name="end_date_multi" id="end_date_multi" class="input-field has-icon" value="<?php echo htmlspecialchars($end_date_multi); ?>"></div></div></div><p class="error-text" id="err-multi-date"><?php echo ($leave_duration === 'multi' ? $date_err : ''); ?></p></div>
                </fieldset>
                <fieldset class="form-step" id="form-step-3">
                    <div class="form-group"><label for="reason" class="field-label">Detailed Reason</label><textarea name="reason" id="reason" rows="5" class="input-field" placeholder="Provide a clear reason for your leave request..." required style="border-radius: var(--radius-lg); padding: 1rem;"><?php echo htmlspecialchars($reason); ?></textarea><p class="error-text" id="err-reason"><?php echo $reason_err; ?></p></div>
                    <div class="form-group"><label class="field-label">Supporting Document (Optional)</label><div class="file-upload-wrapper" id="file-upload-wrapper"><label for="supporting_document" class="file-upload-prompt" id="file-upload-prompt"><div class="icon"><i class="fas fa-cloud-upload-alt"></i></div><p>Click to upload or drag & drop</p><span>PDF, JPG, PNG (MAX. 5MB)</span></label><div class="file-selected-state" id="file-selected-state" style="display:none;"><div class="file-info"><i class="fas fa-file-invoice icon"></i><span class="file-name" id="file-name-display"></span></div><button type="button" id="remove-file-btn" title="Remove file">×</button></div></div><input type="file" name="supporting_document" id="supporting_document" accept=".pdf,.jpg,.jpeg,.png"><p class="error-text"><?php echo $file_err; ?></p></div>
                </fieldset>
                <div class="form-navigation"><button type="button" class="button button-secondary" id="prev-btn" style="display: none;"><i class="fas fa-arrow-left"></i> Previous</button><button type="button" class="button button-primary" id="next-btn">Next <i class="fas fa-arrow-right"></i></button><button type="submit" class="button button-primary" id="submit-btn" style="display: none;"><i class="fas fa-paper-plane"></i> Submit Application</button></div>
            </form>
            <?php endif; ?>
        </main>
        <aside class="info-panel">
            <?php if ($student_data): ?>
            <div class="info-block">
                <h3><i class="fas fa-chart-pie icon"></i>Leave Balance</h3>
                <div class="leave-balance-chart">
                    <svg width="150" height="150" viewBox="0 0 150 150">
                        <defs><linearGradient id="chart-gradient" x1="0%" y1="0%" x2="0%" y2="100%"><stop offset="0%" stop-color="#14B8A6"/><stop offset="100%" stop-color="#0F766E"/></linearGradient></defs>
                        <circle class="chart-bg" cx="75" cy="75" r="66"/>
                        <circle id="chart-fg" class="chart-fg" cx="75" cy="75" r="66" stroke-dasharray="415" stroke-dashoffset="415"/>
                    </svg>
                    <div class="chart-text"><div class="days" id="remaining-days"><?php echo $leave_balance['remaining']; ?></div><div class="label">Days Left</div></div>
                </div>
                <div class="balance-details">Used <strong><?php echo $leave_balance['used']; ?></strong> of <strong><?php echo $leave_balance['total']; ?></strong> days</div>
            </div>
            <div class="info-block">
                <h3><i class="fas fa-user-circle icon"></i>Your Information</h3>
                <div class="info-item"><i class="fas fa-user icon"></i><div class="details"><div class="label">Name</div><div class="value"><?php echo htmlspecialchars($student_data['full_name']); ?></div></div></div>
                <div class="info-item"><i class="fas fa-id-card icon"></i><div class="details"><div class="label">Roll No.</div><div class="value"><?php echo htmlspecialchars($student_data['roll_number']); ?></div></div></div>
                <div class="info-item"><i class="fas fa-building-columns icon"></i><div class="details"><div class="label">Department</div><div class="value"><?php echo htmlspecialchars($student_data['department'] . ' - ' . $student_data['section']); ?></div></div></div>
            </div>
            <div class="info-block">
                <h3><i class="fas fa-sitemap icon"></i>Approval Workflow</h3>
                <div class="approval-workflow">
                    <div class="workflow-item"><div class="icon"><i class="fas fa-user-tie"></i></div><div class="details"><div class="role">Faculty Advisor</div><div class="name"><?php echo htmlspecialchars($student_data['advisor_name']); ?></div></div></div>
                    <div class="workflow-item"><div class="icon"><i class="fas fa-user-graduate"></i></div><div class="details"><div class="role">Head of Department</div><div class="name"><?php echo htmlspecialchars($student_data['hod_name']); ?></div></div></div>
                </div>
            </div>
            <div class="info-block" style="margin-bottom:0;"><a href="student_dashboard.php" class="button button-secondary" style="width:100%; justify-content:center; text-decoration: none;"> <i class="fas fa-arrow-left"></i>   Back to Dashboard</a></div>
            <?php endif; ?>
        </aside>
    </div>
</div>
<script>
document.addEventListener('DOMContentLoaded', function() {
    // --- NEW: Get leave balance from PHP ---
    const remainingBalance = <?php echo (float)$leave_balance['remaining']; ?>;
    const totalDays = <?php echo (float)$leave_balance['total']; ?>;

    // --- Selectors for easier access ---
    const steps = document.querySelectorAll('.step');
    const formSteps = document.querySelectorAll('.form-step');
    const nextBtn = document.getElementById('next-btn');
    const prevBtn = document.getElementById('prev-btn');
    const submitBtn = document.getElementById('submit-btn');
    const startDateInput = document.getElementById('start_date_multi');
    const endDateInput = document.getElementById('end_date_multi');
    const multiDateErrorEl = document.getElementById('err-multi-date');
    let currentStep = 1;

    // --- NEW: Real-time validation function for multi-day leave ---
    function validateMultiDaySelection() {
        if (document.querySelector('input[name="leave_duration"]:checked').value !== 'multi') {
            multiDateErrorEl.textContent = '';
            return true;
        }

        const startDate = startDateInput.value;
        const endDate = endDateInput.value;

        if (!startDate || !endDate) {
            multiDateErrorEl.textContent = ''; // Clear errors if fields are not filled yet
            return true; // Don't block if user is still selecting
        }

        const d1 = new Date(startDate);
        const d2 = new Date(endDate);

        if (d2 < d1) {
            multiDateErrorEl.textContent = 'End date cannot be before the start date.';
            return false;
        }

        const diffTime = Math.abs(d2 - d1);
        const numberOfDays = Math.ceil(diffTime / (1000 * 60 * 60 * 24)) + 1;

        if (numberOfDays > 15) {
            multiDateErrorEl.textContent = `Leave cannot exceed 15 days. You have selected ${numberOfDays} days.`;
            return false;
        }

        if (numberOfDays > remainingBalance) {
            multiDateErrorEl.textContent = `Request for ${numberOfDays} days exceeds your available balance of ${remainingBalance} days.`;
            return false;
        }

        multiDateErrorEl.textContent = ''; // Clear error if all checks pass
        return true;
    }

    // --- UPDATED: fieldValidators object is now cleaner and uses the new validation function ---
    const fieldValidators = {
        1: () => {
            const categoryInput = document.getElementById('leave_category');
            const errorEl = document.getElementById('err-leave_category');
            if (categoryInput.value === '') {
                errorEl.textContent = 'Please select a leave category.';
                return false;
            }
            errorEl.textContent = '';
            return true;
        },
        2: () => {
            const duration = document.querySelector('input[name="leave_duration"]:checked').value;
            const singleDateErr = document.getElementById('err-date');
            const hourlyErr = document.getElementById('err-permission_hours');
            let isValid = true;
            
            // Clear all previous errors for this step
            singleDateErr.textContent = '';
            multiDateErrorEl.textContent = '';
            hourlyErr.textContent = '';

            if (duration === 'single') {
                if (document.getElementById('single_date').value === '') {
                    singleDateErr.textContent = 'Please select a date.';
                    isValid = false;
                }
                if (document.getElementById('is_hourly_permission').checked) {
                    const p = document.getElementById('permission_hours');
                    if (p.value === '' || p.value < 1 || p.value > 8) {
                        hourlyErr.textContent = 'Please enter hours between 1 and 8.';
                        isValid = false;
                    }
                }
            } else { // 'multi'
                // Re-run validation and also check for empty fields
                if (startDateInput.value === '' || endDateInput.value === '') {
                    multiDateErrorEl.textContent = 'Please select both start and end dates.';
                    isValid = false;
                } else {
                    isValid = validateMultiDaySelection();
                }
            }
            return isValid;
        },
        3: () => {
            const reasonInput = document.getElementById('reason');
            const errorEl = document.getElementById('err-reason');
            if (reasonInput.value.trim() === '') {
                errorEl.textContent = 'A detailed reason is required.';
                return false;
            }
            errorEl.textContent = '';
            return true;
        }
    };

    function updateFormState() {
        formSteps.forEach(e => e.classList.remove('active'));
        document.getElementById(`form-step-${currentStep}`).classList.add('active');
        steps.forEach((e, t) => {
            const n = e.querySelector('.step-number'), r = e.querySelector('.step-check');
            if (t + 1 < currentStep) {
                e.classList.add('completed'); e.classList.remove('active');
                n.style.display = 'none'; r.style.display = 'inline';
            } else if (t + 1 === currentStep) {
                e.classList.add('active'); e.classList.remove('completed');
                n.style.display = 'inline'; r.style.display = 'none';
            } else {
                e.classList.remove('active', 'completed');
                n.style.display = 'inline'; r.style.display = 'none';
            }
        });
        prevBtn.style.display = currentStep > 1 ? 'inline-flex' : 'none';
        nextBtn.style.display = currentStep < steps.length ? 'inline-flex' : 'none';
        submitBtn.style.display = currentStep === steps.length ? 'inline-flex' : 'none';
    }

    nextBtn.addEventListener('click', () => {
        if (!fieldValidators[currentStep] || fieldValidators[currentStep]()) {
            if (currentStep < steps.length) {
                currentStep++;
                updateFormState();
            }
        }
    });

    prevBtn.addEventListener('click', () => {
        if (currentStep > 1) {
            currentStep--;
            updateFormState();
        }
    });
    
    // --- ADDED: Event listeners for instant validation on date inputs ---
    startDateInput.addEventListener('change', validateMultiDaySelection);
    endDateInput.addEventListener('change', validateMultiDaySelection);

    // --- Duration and Hourly UI Toggles (no functional changes needed) ---
    const durationRadios = document.querySelectorAll('input[name="leave_duration"]');
    const indicator = document.querySelector('.segmented-control-indicator');
    const hourlyCheckbox = document.getElementById('is_hourly_permission');

    function updateIndicator(target) {
        const label = target.closest('label');
        if (label) {
            indicator.style.width = `${label.offsetWidth}px`;
            indicator.style.left = `${label.offsetLeft}px`;
        }
    }

    function toggleDateFields() {
        const durationValue = document.querySelector('input[name="leave_duration"]:checked').value;
        document.getElementById('single-day-group').style.display = durationValue === 'single' ? 'block' : 'none';
        document.getElementById('multi-day-group').style.display = durationValue === 'multi' ? 'block' : 'none';
        validateMultiDaySelection(); // Re-validate when switching to multi-day
        toggleHourlyField();
    }

    function toggleHourlyField() {
        const isSingleDay = document.querySelector('input[name="leave_duration"]:checked').value === 'single';
        document.getElementById('hourly-group').style.display = hourlyCheckbox.checked && isSingleDay ? 'block' : 'none';
    }

    durationRadios.forEach(radio => {
        radio.addEventListener('change', (evt) => {
            toggleDateFields();
            updateIndicator(evt.target);
        });
    });
    hourlyCheckbox.addEventListener('change', toggleHourlyField);

    // --- File Upload UI (no functional changes needed) ---
    const fileInput = document.getElementById('supporting_document'),
        fileWrapper = document.getElementById('file-upload-wrapper'),
        promptEl = document.getElementById('file-upload-prompt'),
        selectedState = document.getElementById('file-selected-state'),
        fileNameDisplay = document.getElementById('file-name-display'),
        removeBtn = document.getElementById('remove-file-btn');
    fileInput.addEventListener('change', function() {
        this.files[0] ? (fileNameDisplay.textContent = this.files[0].name, promptEl.style.display = 'none', selectedState.style.display = 'flex', fileWrapper.classList.add('has-file')) : removeFile()
    });
    removeBtn.addEventListener('click', removeFile);
    function removeFile() {
        fileInput.value = ''; fileNameDisplay.textContent = '';
        promptEl.style.display = 'block'; selectedState.style.display = 'none';
        fileWrapper.classList.remove('has-file');
    }
    ['dragenter', 'dragover', 'dragleave', 'drop'].forEach(eventName => fileWrapper.addEventListener(eventName, e => { e.preventDefault(); e.stopPropagation(); }));
    ['dragenter', 'dragover'].forEach(eventName => fileWrapper.addEventListener(eventName, () => fileWrapper.classList.add('dragover')));
    ['dragleave', 'drop'].forEach(eventName => fileWrapper.addEventListener(eventName, () => fileWrapper.classList.remove('dragover')));
    fileWrapper.addEventListener('drop', e => {
        fileInput.files = e.dataTransfer.files;
        fileInput.dispatchEvent(new Event('change'));
    });

    // --- Chart Animation (no functional changes needed) ---
    const chartFg = document.getElementById('chart-fg'),
        circumference = 2 * Math.PI * 66,
        percentage = totalDays > 0 ? Math.max(0, remainingBalance / totalDays) : 0,
        offset = circumference * (1 - percentage);
    setTimeout(() => { chartFg.style.strokeDashoffset = offset; }, 100);

    // Initialise the form state on page load
    updateFormState();
    toggleDateFields();
    updateIndicator(document.querySelector('input[name="leave_duration"]:checked'));
});
</script>
</body>
</html>