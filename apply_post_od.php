<?php
require_once 'config.php';

// Security Checks and Initial Data Fetch
if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true || !isset($_SESSION["user_type"]) || $_SESSION["user_type"] !== "student") {
    header("location: login.php?type=student");
    exit;
}

$student_id = $_SESSION["id"];
$pre_od_id = filter_input(INPUT_GET, 'pre_od_id', FILTER_VALIDATE_INT);
$page_message = "";
$message_type = "";

if (!$pre_od_id) {
    header("location: my_pre_od_applications.php");
    exit;
}

// Fetch details of the original Pre-OD (Your original query is perfect)
$sql_pre_od = "
    SELECT 
        pre.id, pre.pre_od_date, pre.reason, pre.status, pre.faculty_advisor_id,
        s.full_name AS student_name, s.roll_number, s.department, s.section, s.hod_id,
        t_adv.full_name AS advisor_name, t_hod.full_name AS hod_name,
        post.id AS post_od_id 
    FROM pre_od_applications pre
    JOIN students s ON pre.student_id = s.id
    LEFT JOIN teachers t_adv ON pre.faculty_advisor_id = t_adv.id
    LEFT JOIN teachers t_hod ON s.hod_id = t_hod.id
    LEFT JOIN post_od_applications post ON pre.id = post.pre_od_id
    WHERE pre.id = ? AND pre.student_id = ?";

$pre_od_data = null;
if ($stmt = mysqli_prepare($conn, $sql_pre_od)) {
    mysqli_stmt_bind_param($stmt, "ii", $pre_od_id, $student_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $pre_od_data = mysqli_fetch_assoc($result);
    mysqli_stmt_close($stmt);
}

// *** CRITICAL VALIDATION LOGIC (Your original logic is untouched) ***
$can_apply = true;
// ... (Your validation logic from line 29 to 42 is perfect and remains here) ...
if (!$pre_od_data) {
    $page_message = "Error: Invalid Pre-OD application ID or it does not belong to you.";
    $can_apply = false;
} elseif ($pre_od_data['status'] !== 'Approved') {
    $page_message = "Error: You can only claim Post-OD for 'Approved' applications.";
    $can_apply = false;
} elseif (new DateTime($pre_od_data['pre_od_date']) > new DateTime('today')) {
    $page_message = "Error: You can only claim Post-OD on or after the event date.";
    $can_apply = false;
} elseif (!is_null($pre_od_data['post_od_id'])) {
    $page_message = "Error: Post-OD has already been claimed for this application.";
    $can_apply = false;
}

if(!$can_apply) {
    $message_type = 'error';
}

// ==============================================================================
// === NEW: Fetch list of verified events for the dropdown list =================
// ==============================================================================
$verified_events = [];
if ($can_apply) {
    // We select distinct event names from master_proofs that match the Pre-OD date.
    $sql_events = "SELECT DISTINCT event_name FROM master_proofs WHERE event_date = ?";
    if($stmt_events = mysqli_prepare($conn, $sql_events)) {
        mysqli_stmt_bind_param($stmt_events, "s", $pre_od_data['pre_od_date']);
        mysqli_stmt_execute($stmt_events);
        $result_events = mysqli_stmt_get_result($stmt_events);
        while($row = mysqli_fetch_assoc($result_events)){
            $verified_events[] = $row['event_name'];
        }
        mysqli_stmt_close($stmt_events);
    }
}


// --- Process Form on POST ---
if ($_SERVER["REQUEST_METHOD"] == "POST" && $can_apply) {
    // --- NEW: LOGIC TO GET THE FINAL EVENT NAME ---
    $event_selection = trim($_POST['event_selection']);
    $other_event_name = trim($_POST['other_event_name']);

    // The final event name is either the selected one or the one they typed.
    $claimed_event_name = ($event_selection === 'Other') ? $other_event_name : $event_selection;
    // --- END NEW LOGIC ---

    $student_remarks = trim($_POST['student_remarks']);
    $event_name_err = $remarks_err = $file_err = "";

    // Validation for event name
    if(empty($claimed_event_name)) { $event_name_err = "Please select an event or specify one if you choose 'Other'."; }
    
    // (Your original validation for remarks and file upload is perfect and remains here)
    if(empty($student_remarks)) { $remarks_err = "Please provide your remarks or a summary."; }

    $document_path_for_db = NULL;
    // ... (your file upload logic from line 63 to 88 of your original file is perfect and stays here)
    if (isset($_FILES["document"]) && $_FILES["document"]["error"] == UPLOAD_ERR_OK) {
        $upload_dir = 'uploads/post_od_documents/'; // Specific directory for Post-OD
        if (!is_dir($upload_dir)) { @mkdir($upload_dir, 0755, true); }
        $allowed_types = ['application/pdf', 'image/jpeg', 'image/png'];
        $max_file_size = 5 * 1024 * 1024;
        if (!in_array($_FILES["document"]["type"], $allowed_types)) { 
            $file_err = "Invalid file type. Only PDF, JPG, PNG are allowed.";
        } elseif ($_FILES["document"]["size"] > $max_file_size) { 
            $file_err = "File is too large. Maximum size is 5MB.";
        } else {
            $file_extension = pathinfo($_FILES["document"]["name"], PATHINFO_EXTENSION);
            $unique_filename = "post_od_" . $student_id . "_" . time() . "." . $file_extension;
            $target_file = $upload_dir . $unique_filename;
            if (move_uploaded_file($_FILES["document"]["tmp_name"], $target_file)) {
                $document_path_for_db = $target_file; 
            } else {
                $file_err = "There was an error uploading your file.";
            }
        }
    } else {
        $file_err = "A proof document (e.g., attendance sheet) is required.";
    }
    
    // Final check before inserting
    if (empty($event_name_err) && empty($remarks_err) && empty($file_err)) {
        // The SQL INSERT query remains exactly the same as before.
        $sql_insert = "INSERT INTO post_od_applications (pre_od_id, student_id, faculty_advisor_id, hod_id, student_remarks, claimed_event_name, document_path) VALUES (?, ?, ?, ?, ?, ?, ?)";
        if ($stmt_insert = mysqli_prepare($conn, $sql_insert)) {
            mysqli_stmt_bind_param($stmt_insert, "iiiisss", $pre_od_id, $student_id, $pre_od_data['faculty_advisor_id'], $pre_od_data['hod_id'], $student_remarks, $claimed_event_name, $document_path_for_db);
            
            if(mysqli_stmt_execute($stmt_insert)) {
                 $_SESSION['flash_message'] = "Post-OD application submitted successfully! It is now pending advisor approval.";
                 header("Location: student_dashboard.php");
                 exit;
            } else {
                 $page_message = "Database Error: " . mysqli_error($conn);
                 $message_type = "error";
            }
            mysqli_stmt_close($stmt_insert);
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <title>Claim Post-OD</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <!-- (Your CSS is untouched) -->
  <style>
    :root { --primary-color: #4A5568; --text-main: #1A202C; --text-light: #718096; --border-color: #E2E8F0; --bg-main: #F7FAFC; --bg-white: #FFFFFF; --error-bg: #FEF2F2; --error-text: #991B1B; --radius-lg: 0.75rem; }
    body { font-family: 'Inter', sans-serif; background-color: var(--bg-main); color: var(--text-main); }
    .page-wrapper { display: flex; justify-content: center; padding: 2rem; }
    .form-container { display: grid; grid-template-columns: 1fr 380px; gap: 2rem; width: 100%; max-width: 1100px; background: var(--bg-white); border-radius: var(--radius-lg); box-shadow: 0 10px 30px -10px rgba(0,0,0,0.1); }
    .main-form-content { padding: 2.5rem; }
    .form-header h1 { font-size: 1.75rem; font-weight: 700; } .form-header p { color: var(--text-light); margin-top: 0.5rem; }
    .message { padding: 1rem; margin-top: 1.5rem; border-radius: var(--radius-lg); font-weight: 500; background-color: var(--error-bg); color: var(--error-text); }
    .form-group { margin-bottom: 1.5rem; }
    .field-label { display: block; margin-bottom: 0.5rem; font-weight: 500; }
    .input-field, textarea, select { width: 100%; padding: 0.75rem; border: 1px solid var(--border-color); border-radius: var(--radius-lg); font-family:inherit; font-size: 1rem;}
    .button-primary { padding: 0.75rem 1.5rem; border-radius: var(--radius-lg); font-weight: 600; border: none; cursor: pointer; background: var(--primary-color); color: var(--bg-white); }
    .error-text { color: var(--error-text); font-size: 0.875rem; margin-top: 0.5rem; }
    .info-panel { background-color: #f8fafc; border-left: 1px solid var(--border-color); padding: 2.5rem; }
    .info-panel h3 { font-size: 1.1rem; font-weight: 600; margin-bottom: 1rem; padding-bottom: 0.5rem; border-bottom: 1px solid var(--border-color); }
    .info-item { margin-bottom: 0.75rem; } .info-item .label { color: var(--text-light); }
  </style>
</head>
<body>
<div class="page-wrapper">
    <div class="form-container">
        <main class="main-form-content">
            <div class="form-header">
                <h1>Claim Post-OD</h1>
                <p>Submit your final proof of attendance for the approved Pre-OD request.</p>
            </div>
            
            <?php if(!empty($page_message)): ?>
                <div class="message"><?php echo $page_message; ?></div>
            <?php endif; ?>

            <?php if($can_apply): ?>
            <form action="apply_post_od.php?pre_od_id=<?php echo $pre_od_id; ?>" method="post" enctype="multipart/form-data">
                
                <!-- ============================================= -->
                <!-- === NEW DYNAMIC EVENT SELECTION FIELD === -->
                <!-- ============================================= -->
                <div class="form-group">
                    <label for="event_selection" class="field-label">Select the Attended Event</label>
                    <select name="event_selection" id="event_selection" class="input-field" required>
                        <option value="">-- Please choose an event --</option>
                        <?php foreach($verified_events as $event): ?>
                            <option value="<?php echo htmlspecialchars($event); ?>"><?php echo htmlspecialchars($event); ?></option>
                        <?php endforeach; ?>
                        <option value="Other">Other (Please specify below)</option>
                    </select>
                </div>

                <!-- This text box only appears if "Other" is selected -->
                <div class="form-group" id="other_event_container" style="display: none;">
                    <label for="other_event_name" class="field-label">Official Event Name (if not in list)</label>
                    <input type="text" name="other_event_name" id="other_event_name" class="input-field" placeholder="e.g., CodeFest 2025 Finals">
                </div>
                 <!-- A single error message for the event name -->
                <?php if(!empty($event_name_err)): ?><p class="error-text"><?php echo $event_name_err; ?></p><?php endif; ?>
                <!-- ======================================== -->
                
                <div class="form-group">
                    <label for="student_remarks" class="field-label">Student Remarks</label>
                    <textarea name="student_remarks" id="student_remarks" rows="4" class="input-field" placeholder="e.g., Attended all sessions and received a participation certificate."><?php echo isset($student_remarks) ? htmlspecialchars($student_remarks) : ''; ?></textarea>
                    <?php if(!empty($remarks_err)): ?><p class="error-text"><?php echo $remarks_err; ?></p><?php endif; ?>
                </div>
                 <div class="form-group">
                    <label for="document" class="field-label">Proof Document</label>
                    <input type="file" name="document" id="document" class="input-field" required>
                    <small style="color:var(--text-light);">Required. e.g., Attendance sheet, certificate, etc.</small>
                    <?php if(!empty($file_err)): ?><p class="error-text"><?php echo $file_err; ?></p><?php endif; ?>
                </div>
                <button type="submit" class="button-primary">Submit Claim</button>
            </form>
            <?php else: ?>
                <a href="my_pre_od_applications.php" class="button-primary" style="text-decoration:none;">Go Back</a>
            <?php endif; ?>
        </main>
        <aside class="info-panel">
            <?php if($pre_od_data): ?>
                <!-- (Your original info panel is perfect and remains here) -->
                <h3>Original Pre-OD Details</h3>
                <div class="info-item"><span class="label">Event Date:</span> <strong><?php echo date("d M, Y", strtotime($pre_od_data['pre_od_date'])); ?></strong></div>
                <div class="info-item"><span class="label">Reason:</span> <?php echo htmlspecialchars($pre_od_data['reason']); ?></div>
                <h3 style="margin-top:2rem;">Your Information</h3>
                <div class="info-item"><span class="label">Name:</span> <?php echo htmlspecialchars($pre_od_data['student_name']); ?></div>
                <div class="info-item"><span class="label">Roll No:</span> <?php echo htmlspecialchars($pre_od_data['roll_number']); ?></div>
                <div class="info-item"><span class="label">Department:</span> <?php echo htmlspecialchars($pre_od_data['department'] . ' - ' . $pre_od_data['section']); ?></div>
                <h3 style="margin-top:2rem;">Approval Workflow</h3>
                <div class="info-item"><span class="label">Faculty Advisor:</span> <?php echo htmlspecialchars($pre_od_data['advisor_name'] ?? 'N/A'); ?></div>
                <div class="info-item"><span class="label">Head of Department:</span> <?php echo htmlspecialchars($pre_od_data['hod_name'] ?? 'N/A'); ?></div>
            <?php endif; ?>
        </aside>
    </div>
</div>

<!-- ========================================= -->
<!-- === NEW JAVASCRIPT LOGIC ================ -->
<!-- ========================================= -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    const eventSelect = document.getElementById('event_selection');
    const otherEventContainer = document.getElementById('other_event_container');

    if (eventSelect && otherEventContainer) {
        eventSelect.addEventListener('change', function() {
            // If the user selects the option with the value "Other", show the text box.
            if (this.value === 'Other') {
                otherEventContainer.style.display = 'block';
            } else {
                // Otherwise, hide the text box.
                otherEventContainer.style.display = 'none';
            }
        });

        // Trigger the change event on page load in case a value was preserved by the browser after a failed postback
        eventSelect.dispatchEvent(new Event('change'));
    }
});
</script>

</body>
</html>