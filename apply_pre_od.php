<?php
require_once 'config.php';

// Security Check: User must be a logged-in student
if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true || !isset($_SESSION["user_type"]) || $_SESSION["user_type"] !== "student") {
    header("location: login.php?type=student");
    exit;
}

$student_id = $_SESSION["id"];
$page_message = "";
$message_type = "";

// Fetch student details
$sql_student_details = "SELECT s.*, fa.full_name AS advisor_name FROM students s LEFT JOIN teachers fa ON s.faculty_advisor_id = fa.id WHERE s.id = ?";
$student_data = null;
if ($stmt_details = mysqli_prepare($conn, $sql_student_details)) {
    mysqli_stmt_bind_param($stmt_details, "i", $student_id);
    if (mysqli_stmt_execute($stmt_details)) {
        $result = mysqli_stmt_get_result($stmt_details);
        $student_data = mysqli_fetch_assoc($result);
    }
    mysqli_stmt_close($stmt_details);
}
// This is a blocking error. If no advisor, the form won't be usable.
if (!$student_data || empty($student_data['faculty_advisor_id'])) {
    $page_message = "Your profile is incomplete. Your Faculty Advisor has not been assigned, so you cannot submit a Pre-OD request. Please contact the administration office to have an advisor assigned to your profile.";
    $message_type = 'error';
}

// --- Form Variables & Errors ---
$pre_od_type = ""; 
$pre_od_date = "";
$reason = "";
$pre_od_type_err = ""; 
$pre_od_date_err = $reason_err = $file_err = "";

// --- Process Form on POST (only if there's no blocking error) ---
if ($_SERVER["REQUEST_METHOD"] == "POST" && $message_type !== 'error') {
    $pre_od_type = trim($_POST["pre_od_type"]);
    $pre_od_date = trim($_POST["pre_od_date"]);
    $reason = trim($_POST["reason"]);

    if (empty($pre_od_type)) {
        $pre_od_type_err = "Please select the type of Pre-OD.";
    }

    if (empty($pre_od_date)) {
        $pre_od_date_err = "Please select the date for the Pre-OD.";
    } else {
        $today = new DateTime();
        $today->setTime(0,0,0);
        $selected_date_obj = new DateTime($pre_od_date);
        if ($selected_date_obj < $today) {
            $pre_od_date_err = "Pre-OD can only be applied for current or future dates.";
        }
    }
    
    if(empty($reason)){ $reason_err = "Please provide a detailed reason for the Pre-OD request."; }

    $document_path_for_db = NULL;
    if (isset($_FILES["document"]) && $_FILES["document"]["error"] == UPLOAD_ERR_OK) {
        $upload_dir = 'uploads/pre_od_documents/';
        if (!is_dir($upload_dir)) { @mkdir($upload_dir, 0755, true); }
        
        $allowed_types = ['application/pdf', 'image/jpeg', 'image/png'];
        $max_file_size = 5 * 1024 * 1024;

        if (!in_array($_FILES["document"]["type"], $allowed_types)) { $file_err = "Invalid file type. Only PDF, JPG, PNG are allowed."; } 
        elseif ($_FILES["document"]["size"] > $max_file_size) { $file_err = "File is too large. Maximum size is 5MB."; } 
        else {
            $file_extension = pathinfo($_FILES["document"]["name"], PATHINFO_EXTENSION);
            $unique_filename = "pre_od_" . $student_id . "_" . time() . "." . $file_extension;
            $target_file = $upload_dir . $unique_filename;

            if (move_uploaded_file($_FILES["document"]["tmp_name"], $target_file)) {
                $document_path_for_db = $target_file;
            } else {
                $file_err = "There was an error uploading your file. Please try again.";
            }
        }
    } else {
        switch ($_FILES['document']['error'] ?? UPLOAD_ERR_NO_FILE) {
            case UPLOAD_ERR_INI_SIZE:
            case UPLOAD_ERR_FORM_SIZE:
                $file_err = "File is too large. Maximum size is 5MB.";
                break;
            case UPLOAD_ERR_NO_FILE:
                $file_err = "A supporting document is required for Pre-OD applications.";
                break;
            default:
                $file_err = "An unknown error occurred during file upload.";
                break;
        }
    }

    if (empty($pre_od_type_err) && empty($pre_od_date_err) && empty($reason_err) && empty($file_err)) {
        $sql_check_duplicate = "SELECT id FROM pre_od_applications WHERE student_id = ? AND pre_od_date = ?";
        if ($stmt_check = mysqli_prepare($conn, $sql_check_duplicate)) {
            mysqli_stmt_bind_param($stmt_check, "is", $student_id, $pre_od_date);
            mysqli_stmt_execute($stmt_check);
            mysqli_stmt_store_result($stmt_check);
            if (mysqli_stmt_num_rows($stmt_check) > 0) {
                $pre_od_date_err = "You have already submitted a Pre-OD request for this date.";
            }
            mysqli_stmt_close($stmt_check);
        }

        if(empty($pre_od_date_err)) {
            $sql_insert = "INSERT INTO pre_od_applications (student_id, faculty_advisor_id, pre_od_type, pre_od_date, reason, document_path, status) VALUES (?, ?, ?, ?, ?, ?, 'Pending')";
            if ($stmt_insert = mysqli_prepare($conn, $sql_insert)) {
                mysqli_stmt_bind_param($stmt_insert, "iissss", $student_id, $student_data['faculty_advisor_id'], $pre_od_type, $pre_od_date, $reason, $document_path_for_db);
                if (mysqli_stmt_execute($stmt_insert)) {
                    $_SESSION['flash_message'] = "Your Pre-OD application has been submitted successfully and is now pending approval.";
                    $_SESSION['flash_type'] = "success";
                    header("Location: student_dashboard.php");
                    exit;
                } else {
                    $page_message = "Database Error: Could not submit your application. Please contact support.";
                    $message_type = 'error';
                }
                mysqli_stmt_close($stmt_insert);
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>New Pre-On-Duty Request | Student Portal</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <style>
    :root {
        --primary-color: #4F46E5;
        --primary-dark: #4338CA;
        --primary-light: #C7D2FE;
        --text-main: #1F2937;
        --text-light: #6B7280;
        --border-color: #E5E7EB;
        --bg-main: #F9FAFB;
        --bg-white: #FFFFFF;
        --error-bg: #FEE2E2;
        --error-text: #B91C1C;
        --error-border: #FCA5A5;
        --success-bg: #D1FAE5;
        --success-text: #065F46;
        --radius-xl: 1rem;
        --radius-lg: 0.5rem;
        --radius-md: 0.375rem;
        --shadow-sm: 0 1px 2px 0 rgba(0, 0, 0, 0.05);
        --shadow-lg: 0 10px 15px -3px rgba(0, 0, 0, 0.1), 0 4px 6px -2px rgba(0, 0, 0, 0.05);
        --transition: all 0.2s ease-in-out;
    }
    * { box-sizing: border-box; margin: 0; padding: 0; }
    body { font-family: 'Inter', sans-serif; background-color: var(--bg-main); color: var(--text-main); line-height: 1.6; }
    .page-wrapper { display: flex; justify-content: center; align-items: flex-start; min-height: 100vh; padding: 2rem 1rem; }
    .form-container { display: grid; width: 100%; max-width: 960px; background: var(--bg-white); border-radius: var(--radius-xl); border: 1px solid var(--border-color); box-shadow: var(--shadow-lg); overflow: hidden; }
    .main-form-content { padding: 2.5rem; border-right: 1px solid var(--border-color); }
    .form-header h1 { font-size: 1.75rem; font-weight: 800; color: var(--text-main); margin-bottom: 0.5rem; }
    .form-header p { color: var(--text-light); font-size: 1rem; margin-bottom: 2rem; }
    .message { display: flex; align-items: flex-start; gap: 0.75rem; padding: 1rem; margin-bottom: 1.5rem; border-radius: var(--radius-md); font-weight: 500; }
    .message.error { background-color: var(--error-bg); color: var(--error-text); border-left: 4px solid var(--error-text); }
    .message i { margin-top: 0.125rem; }
    .form-group { margin-bottom: 1.5rem; }
    .field-label { display: block; font-weight: 600; margin-bottom: 0.5rem; color: var(--text-main); font-size: 0.875rem; }
    .input-wrapper { position: relative; }
    .input-icon { position: absolute; left: 1rem; top: 50%; transform: translateY(-50%); color: var(--text-light); pointer-events: none; }
    .input-field { width: 100%; padding: 0.75rem 1rem 0.75rem 2.75rem; font-family: inherit; font-size: 1rem; border: 1px solid var(--border-color); border-radius: var(--radius-md); background-color: var(--bg-white); color: var(--text-main); transition: var(--transition); appearance: none; }
    select.input-field { padding: 0.75rem 1rem; background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' fill='none' viewBox='0 0 20 20'%3e%3cpath stroke='%236b7280' stroke-linecap='round' stroke-linejoin='round' stroke-width='1.5' d='M6 8l4 4 4-4'/%3e%3c/svg%3e"); background-position: right 0.5rem center; background-repeat: no-repeat; background-size: 1.5em 1.5em; padding-right: 2.5rem; }
    .input-field:focus { outline: none; border-color: var(--primary-color); box-shadow: 0 0 0 3px var(--primary-light); }
    .input-field.is-invalid { border-color: var(--error-border); }
    .input-field.is-invalid:focus { box-shadow: 0 0 0 3px var(--error-bg); }
    textarea.input-field { padding: 0.75rem 1rem; min-height: 120px; resize: vertical; appearance: none; background-image: none; }
    .error-text { margin-top: 0.375rem; font-size: 0.875rem; color: var(--error-text); font-weight: 500; }
    
    /* ===== START: MODIFIED NAVIGATION STYLES ===== */
    .form-navigation { 
        display: flex; 
        justify-content: space-between; /* This separates the items */
        align-items: center; /* This vertically aligns them */
        margin-top: 2.5rem; 
    }
    .button-outline {
        background-color: transparent;
        color: var(--text-light);
        border: 1px solid var(--border-color);
        font-weight: 600;
        text-decoration: none; /* remove underline from link */
    }
    .button-outline:hover {
        background-color: var(--bg-main);
        color: var(--text-main);
        border-color: var(--text-light);
    }
    /* ===== END: MODIFIED NAVIGATION STYLES ===== */
    
    .button { display: inline-flex; align-items: center; justify-content: center; gap: 0.5rem; padding: 0.75rem 1.5rem; font-family: inherit; font-size: 1rem; border-radius: var(--radius-md); cursor: pointer; transition: var(--transition); }
    .button-primary { background-color: var(--primary-color); color: white; border: none; box-shadow: var(--shadow-sm); }
    .button-primary:hover { background-color: var(--primary-dark); transform: translateY(-2px); box-shadow: var(--shadow-md); }
    .button-primary:active { transform: translateY(0); }
    .button-primary:disabled { background-color: #9CA3AF; cursor: not-allowed; transform: none; box-shadow: none; }
    .info-panel { background-color: var(--bg-main); padding: 2.5rem; }
    .info-panel h4 { font-size: 1.125rem; font-weight: 700; color: var(--text-main); margin-bottom: 1.5rem; border-bottom: 1px solid var(--border-color); padding-bottom: 0.75rem; }
    .info-item { display: flex; flex-direction: column; margin-bottom: 1rem; }
    .info-item dt { font-size: 0.8rem; font-weight: 600; color: var(--text-light); text-transform: uppercase; letter-spacing: 0.05em; margin-bottom: 0.25rem; }
    .info-item dd { font-size: 1rem; font-weight: 500; color: var(--text-main); }
    .guidelines ul { list-style: none; padding-left: 0; }
    .guidelines li { position: relative; padding-left: 1.5rem; margin-bottom: 0.75rem; color: var(--text-light); }
    .guidelines li::before { content: "\f058"; font-family: "Font Awesome 6 Free"; font-weight: 900; color: var(--primary-color); position: absolute; left: 0; top: 0.125rem; }
    .button-secondary { background: none; border: 1px solid var(--border-color); color: var(--text-main); width: 100%; margin-top: 1.5rem; }
    .button-secondary:hover { background: var(--bg-white); border-color: var(--text-light); }
    .file-upload-wrapper { position: relative; }
    .file-upload-display { display: flex; align-items: center; width: 100%; padding: 0.75rem 1rem; font-size: 1rem; border: 1px solid var(--border-color); border-radius: var(--radius-md); background-color: #F9FAFB; color: var(--text-light); cursor: text; }
    .file-upload-display.has-file { color: var(--text-main); }
    .file-upload-button { position: absolute; right: 0; top: 0; height: 100%; padding: 0 1.25rem; border-radius: 0 var(--radius-md) var(--radius-md) 0; border-left: 1px solid var(--border-color); font-weight: 600; background-color: var(--bg-white); }
    input[type="file"] { display: none; }
    @media (min-width: 992px) { .form-container { grid-template-columns: 2fr 1fr; } }
    @media (max-width: 991px) { .main-form-content { border-right: none; } .info-panel { border-top: 1px solid var(--border-color); } }
  </style>
</head>
<body>
<div class="page-wrapper">
    <div class="form-container">
        
        <?php if (!empty($page_message) && $message_type === 'error' && empty($_POST)): ?>
            <div class="main-form-content" style="grid-column: 1 / -1;">
                <div class="form-header">
                    <h1>New Pre-OD Request</h1>
                </div>
                <div class="message error">
                    <i class="fas fa-times-circle"></i> 
                    <p><?php echo htmlspecialchars($page_message); ?></p>
                </div>
            </div>
        <?php else: ?>
            <main class="main-form-content">
                <div class="form-header">
                    <h1>New Pre-OD Request</h1>
                    <p>Complete the form to submit your application to your faculty advisor.</p>
                </div>
                
                <?php if(!empty($page_message) && $message_type === 'error'): ?>
                    <div class="message error">
                        <i class="fas fa-exclamation-triangle"></i> 
                        <p><?php echo htmlspecialchars($page_message); ?></p>
                    </div>
                <?php endif; ?>

                <form id="pre-od-form" action="" method="post" enctype="multipart/form-data">
                    <div class="form-group">
                        <label for="pre_od_type" class="field-label">Type of Pre-OD</label>
                        <select name="pre_od_type" id="pre_od_type" class="input-field <?php echo (!empty($pre_od_type_err)) ? 'is-invalid' : ''; ?>" required>
                            <option value="" <?php if (empty($pre_od_type)) echo 'selected'; ?>>-- Please select a type --</option>
                            <option value="Technical Symposium" <?php if ($pre_od_type == 'Technical Symposium') echo 'selected'; ?>>Technical Symposium / Workshop</option>
                            <option value="Sports Event" <?php if ($pre_od_type == 'Sports Event') echo 'selected'; ?>>Sports Event</option>
                            <option value="Cultural Event" <?php if ($pre_od_type == 'Cultural Event') echo 'selected'; ?>>Cultural Event</option>
                            <option value="Placement Drive" <?php if ($pre_od_type == 'Placement Drive') echo 'selected'; ?>>Placement / Internship Drive</option>
                            <option value="Other" <?php if ($pre_od_type == 'Other') echo 'selected'; ?>>Other</option>
                        </select>
                        <?php if(!empty($pre_od_type_err)): ?><p class="error-text"><?php echo $pre_od_type_err; ?></p><?php endif; ?>
                    </div>
                    
                    <div class="form-group">
                        <label for="pre_od_date" class="field-label">Date of Pre-OD</label>
                        <div class="input-wrapper">
                            <i class="fas fa-calendar-day input-icon"></i>
                            <input type="date" name="pre_od_date" id="pre_od_date" 
                                class="input-field <?php echo (!empty($pre_od_date_err)) ? 'is-invalid' : ''; ?>" 
                                value="<?php echo htmlspecialchars($pre_od_date); ?>" 
                                min="<?php echo date('Y-m-d'); ?>" required>
                        </div>
                        <?php if(!empty($pre_od_date_err)): ?><p class="error-text"><?php echo $pre_od_date_err; ?></p><?php endif; ?>
                    </div>
                    <div class="form-group">
                        <label for="reason" class="field-label">Reason & Details</label>
                        <textarea name="reason" id="reason" rows="5" 
                            class="input-field <?php echo (!empty($reason_err)) ? 'is-invalid' : ''; ?>" 
                            placeholder="e.g., Attending National Level Technical Symposium on AI/ML at XYZ College of Engineering." required><?php echo htmlspecialchars($reason); ?></textarea>
                        <?php if(!empty($reason_err)): ?><p class="error-text"><?php echo $reason_err; ?></p><?php endif; ?>
                    </div>
                    <div class="form-group">
                        <label for="document" class="field-label">Proof / Supporting Document</label>
                        <div class="file-upload-wrapper">
                            <label for="document" class="button file-upload-button">Browse...</label>
                            <input type="file" name="document" id="document" accept=".pdf,.jpg,.jpeg,.png" required>
                            <div id="file-name-display" class="file-upload-display <?php echo (!empty($file_err)) ? 'is-invalid' : ''; ?>">
                                No file selected...
                            </div>
                        </div>
                        <p style="font-size: 0.8rem; color: #718096; margin-top: 0.5rem;">Event brochure, invitation, etc. PDF, JPG, or PNG (Max 5MB)</p>
                        <?php if(!empty($file_err)): ?><p class="error-text"><?php echo $file_err; ?></p><?php endif; ?>
                    </div>
                    
                    <!-- ===== START: NEW BUTTON LAYOUT ===== -->
                    <div class="form-navigation">
                        <a href="student_dashboard.php" class="button button-outline">
                            <i class="fas fa-arrow-left"></i> Back to Dashboard
                        </a>
                        <button type="submit" class="button button-primary"><i class="fas fa-paper-plane"></i> Submit Request</button>
                    </div>
                    <!-- ===== END: NEW BUTTON LAYOUT ===== -->
                </form>
            </main>
            <aside class="info-panel">
                <h4>Your Information</h4>
                <dl class="info-item-list">
                    <div class="info-item">
                        <dt>Student Name</dt>
                        <dd><?php echo htmlspecialchars($student_data['full_name'] ?? 'N/A'); ?></dd>
                    </div>
                    <div class="info-item">
                        <dt>Roll Number</dt>
                        <dd><?php echo htmlspecialchars($student_data['roll_number'] ?? 'N/A'); ?></dd>
                    </div>
                    <div class="info-item">
                        <dt>Faculty Advisor</dt>
                        <dd><?php echo htmlspecialchars($student_data['advisor_name'] ?? 'Not Assigned'); ?></dd>
                    </div>
                </dl>
                
                <h4 style="margin-top: 2rem;">Guidelines</h4>
                <div class="guidelines">
                    <ul>
                        <li>Submit requests at least 3 days in advance.</li>
                        <li>A valid supporting document is mandatory.</li>
                        <li>Approval is at the discretion of your advisor.</li>
                        <li>Check your application status regularly.</li>
                    </ul>
                </div>

                <a href="my_pre_od_applications.php" class="button button-secondary">
                    <i class="fas fa-history"></i> View My Applications
                </a>
            </aside>
        <?php endif; ?>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const fileInput = document.getElementById('document');
    const fileNameDisplay = document.getElementById('file-name-display');

    if(fileInput && fileNameDisplay) {
        fileInput.addEventListener('change', function() {
            if (this.files && this.files.length > 0) {
                fileNameDisplay.textContent = this.files[0].name;
                fileNameDisplay.classList.add('has-file');
            } else {
                fileNameDisplay.textContent = 'No file selected...';
                fileNameDisplay.classList.remove('has-file');
            }
        });
    }
});
</script>

</body>
</html>