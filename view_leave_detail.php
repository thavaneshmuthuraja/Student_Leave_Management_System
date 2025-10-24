<?php
require_once 'config.php'; // Ensures session is started and for DB access

// Security Check: User must be logged in.
if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true) {
    header("location: login.php");
    exit;
}

// --- Fetch Leave Application Details ---
// THIS CORE PHP LOGIC REMAINS LARGELY UNCHANGED, BUT IS ENHANCED
$leave_id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$leave_data = null;
$error_message = "";
$document_url = "";

if (!$leave_id) {
    $error_message = "Invalid request. No leave application ID provided.";
} else {
    // POWERFUL QUERY V3: Now fetches action timestamps for a richer workflow view.
    // NOTE: Assumes you have `advisor_action_at` and `hod_action_at` DATETIME/TIMESTAMP columns.
    // If not, you can remove them from the SELECT and the HTML will adapt.
    $sql = "
        SELECT 
            la.*, 
            s.full_name AS student_name, s.roll_number, s.department, s.section, s.id AS student_id,
            fa.full_name AS advisor_name,
            h.full_name AS hod_name
        FROM leave_applications la
        JOIN students s ON la.student_id = s.id
        LEFT JOIN teachers fa ON la.faculty_advisor_id = fa.id
        LEFT JOIN teachers h ON la.hod_id = h.id
        WHERE la.id = ?
    ";
    
    if ($stmt = mysqli_prepare($conn, $sql)) {
        mysqli_stmt_bind_param($stmt, "i", $leave_id);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $leave_data = mysqli_fetch_assoc($result);
        mysqli_stmt_close($stmt);

        if (!$leave_data) {
            $error_message = "Leave application not found.";
        } else {
            // Logic to create a clean, web-accessible URL for the document
            if (!empty($leave_data['supporting_document_path'])) {
                $file_path = $leave_data['supporting_document_path'];
                $doc_root = $_SERVER['DOCUMENT_ROOT'];
                // Normalize slashes and remove the document root to get the relative path
                $relative_path = str_replace('\\', '/', str_replace($doc_root, '', $file_path));
                $document_url = rtrim(BASE_URL, '/') . '/' . ltrim($relative_path, '/');
            }
        }
    }
}

// --- Authorization Check ---
if (empty($error_message) && $leave_data) {
    $is_authorized = false;
    $user_id = $_SESSION['id'];
    $user_type = $_SESSION['user_type'];

    if ($user_type === 'student' && $user_id == $leave_data['student_id']) $is_authorized = true;
    elseif ($user_type === 'teacher' && ($user_id == $leave_data['faculty_advisor_id'] || $user_id == $leave_data['hod_id'])) $is_authorized = true;
    // Future-proofing for an Admin role
    // elseif ($user_type === 'admin') $is_authorized = true;

    if (!$is_authorized) {
        $error_message = "Access Denied. You are not authorized to view this application.";
        $leave_data = null;
    }
}

// --- UI HELPER FUNCTIONS ---

/**
 * Generates details for a status badge based on the application status.
 * @param string $status The status from the database.
 * @return array An array containing 'class', 'icon', and 'text'.
 */
function get_status_badge_details($status) {
    $details = ['class' => 'pending', 'icon' => 'fa-clock', 'text' => $status];
    $status_lower = strtolower($status);

    if (str_contains($status_lower, 'approved')) {
        $details = ['class' => 'approved', 'icon' => 'fa-check-circle', 'text' => 'Approved'];
    } elseif (str_contains($status_lower, 'rejected')) {
        $details = ['class' => 'rejected', 'icon' => 'fa-times-circle', 'text' => $status];
    } elseif (str_contains($status_lower, 'pending')) {
        $details = ['class' => 'pending', 'icon' => 'fa-clock', 'text' => $status];
    }
    return $details;
}

/**
 * Formats a date/time string for display in the workflow.
 * @param ?string $date_string The date string from the database.
 * @return string The formatted date or a default message.
 */
function format_action_date($date_string) {
    if (empty($date_string) || $date_string === '0000-00-00 00:00:00') {
        return 'Pending action';
    }
    return date("M d, Y @ g:i A", strtotime($date_string));
}

// --- Page Header ---
include 'partials/header.php';
?>
<!-- V3 DESIGN STYLES -->
<style>
    :root {
        --color-approved: #27ae60; --color-approved-bg: #eaf7ec;
        --color-rejected: #e74c3c; --color-rejected-bg: #fdedec;
        --color-pending: #f39c12; --color-pending-bg: #fef5e7;
        --color-primary: #3498db; --color-primary-bg: #eaf2f8;
        --color-background: #f8f9fa;
        --color-card-bg: #ffffff;
        --color-text-primary: #34495e;
        --color-text-secondary: #7f8c8d;
        --color-border: #e8eaed;
        --shadow-subtle: 0 2px 4px rgba(0,0,0,0.04);
        --shadow-medium: 0 5px 15px rgba(0,0,0,0.08);
    }
    body { background-color: var(--color-background); font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif; color: var(--color-text-primary); }
    .container-fluid { max-width: 1100px; margin: 2rem auto; padding: 0 1.5rem; }
    
    .page-header { 
        margin-bottom: 2rem; 
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 1rem;
        flex-wrap: wrap; /* Allows button to wrap on small screens */
    }
    .page-header h1 { font-size: 2rem; font-weight: 700; margin: 0; }
    .page-header p { font-size: 1rem; color: var(--color-text-secondary); margin-top: 0.25rem; margin-bottom: 0; }
    
    .btn-back {
        display: inline-flex;
        align-items: center;
        gap: 0.5rem;
        padding: 0.6rem 1.2rem;
        background-color: var(--color-card-bg);
        color: var(--color-text-primary);
        border: 1px solid var(--color-border);
        border-radius: 8px;
        text-decoration: none;
        font-weight: 600;
        font-size: 0.9rem;
        transition: all 0.2s ease;
        box-shadow: var(--shadow-subtle);
    }
    .btn-back:hover {
        background-color: var(--color-background);
        border-color: #d1d5db; /* A slightly darker border on hover */
        transform: translateY(-1px);
    }
    .btn-back i { font-size: 0.8rem; }

    .detail-card { background-color: var(--color-card-bg); border-radius: 12px; box-shadow: var(--shadow-medium); }
    .card-header { padding: 1.5rem 2rem; border-bottom: 1px solid var(--color-border); display: flex; justify-content: space-between; align-items: center; gap: 1rem; }
    .header-info h2 { margin: 0; font-size: 1.5rem; font-weight: 600; }
    .header-info span { color: var(--color-text-secondary); font-size: 0.9rem; }
    
    .status-badge { display: inline-flex; align-items: center; gap: 0.5rem; padding: 0.5rem 1rem; border-radius: 25px; font-weight: 600; font-size: 0.85rem; }
    .status-badge.approved { background-color: var(--color-approved-bg); color: var(--color-approved); }
    .status-badge.rejected { background-color: var(--color-rejected-bg); color: var(--color-rejected); }
    .status-badge.pending { background-color: var(--color-pending-bg); color: var(--color-pending); }
    
    .card-body { padding: 2rem; }
    .card-grid { display: grid; grid-template-columns: 2fr 1fr; gap: 2.5rem; }
    @media (max-width: 992px) { .card-grid { grid-template-columns: 1fr; } }

    .section-title { font-size: 1.2rem; font-weight: 600; color: var(--color-text-primary); margin-top: 0; margin-bottom: 1.5rem; padding-bottom: 0.75rem; border-bottom: 1px solid var(--color-border); }

    .details-list { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1.5rem; }
    .detail-item .label { font-size: 0.8rem; color: var(--color-text-secondary); margin-bottom: 0.25rem; text-transform: uppercase; letter-spacing: 0.5px; }
    .detail-item .value { font-size: 1rem; font-weight: 500; }

    .reason-box { margin-top: 2rem; }
    .reason-box p { background-color: var(--color-background); padding: 1.25rem; border-radius: 8px; margin: 0; line-height: 1.6; white-space: pre-wrap; }

    .document-link { display: inline-block; background-color: var(--color-primary-bg); color: var(--color-primary); padding: 0.75rem 1.25rem; border-radius: 8px; text-decoration: none; font-weight: 600; margin-top: 2rem; transition: background-color 0.2s; }
    .document-link:hover { background-color: #d6eaf8; }
    .document-link i { margin-right: 0.5rem; }

    /* Workflow Timeline */
    .workflow-timeline { position: relative; }
    .workflow-step { position: relative; padding: 0 0 2.5rem 2rem; }
    .workflow-step:last-child { padding-bottom: 0; }
    .workflow-step::before { content: ''; position: absolute; left: 0; top: 0; bottom: 0; width: 2px; background-color: var(--color-border); }
    .workflow-step:last-child::before { display: none; }

    .workflow-icon { position: absolute; left: -10px; top: -2px; width: 24px; height: 24px; border-radius: 50%; background-color: var(--color-card-bg); display: flex; align-items: center; justify-content: center; font-size: 0.8rem; }
    .workflow-step.completed .workflow-icon { border: 2px solid var(--color-approved); color: var(--color-approved); }
    .workflow-step.rejected .workflow-icon { border: 2px solid var(--color-rejected); color: var(--color-rejected); }
    .workflow-step.active .workflow-icon { border: 2px solid var(--color-pending); color: var(--color-pending); }
    .workflow-step.pending .workflow-icon { border: 2px solid var(--color-border); color: var(--color-text-secondary); }

    .workflow-content .role { font-weight: 600; }
    .workflow-content .timestamp { font-size: 0.8rem; color: var(--color-text-secondary); }
    .workflow-remarks { background: #f8f9fa; border: 1px solid var(--color-border); padding: 1rem; border-radius: 6px; margin-top: 0.75rem; font-size: 0.9rem; line-height: 1.5; }

    /* Action Panel */
    .action-panel { background-color: var(--color-primary-bg); padding: 1.5rem; margin-top: 2rem; border-radius: 8px; }
    .action-panel h4 { margin-top: 0; color: var(--color-text-primary); font-size: 1.1rem; }
    .action-panel textarea { width: 100%; padding: 0.75rem; box-sizing: border-box; border: 1px solid #cdd4da; border-radius: 6px; font-family: inherit; font-size: 0.95rem; resize: vertical; }
    .action-buttons { display: flex; gap: 0.75rem; margin-top: 1rem; }
    .action-buttons button { flex-grow: 1; padding: 0.75rem; border: none; border-radius: 6px; cursor: pointer; font-weight: 600; transition: all 0.2s; }
    .action-buttons button:hover { opacity: 0.85; transform: translateY(-1px); }
    .btn-approve { background-color: var(--color-approved); color: white; }
    .btn-reject { background-color: var(--color-rejected); color: white; }

    .error-message { text-align: center; padding: 2rem; background-color: var(--color-rejected-bg); color: var(--color-rejected); border-radius: 8px; }

    /* Add this to your existing <style> tag in detail_view.php */
.btn-download {
    display: inline-flex;
    align-items: center;
    gap: 0.5rem;
    padding: 0.6rem 1.2rem;
    background-color: var(--color-approved); /* Green for approved action */
    color: #ffffff;
    border: 1px solid var(--color-approved);
    border-radius: 8px;
    text-decoration: none;
    font-weight: 600;
    font-size: 0.9rem;
    transition: all 0.2s ease;
    box-shadow: var(--shadow-subtle);
}
.btn-download:hover {
    background-color: #239b56; /* A slightly darker green */
    transform: translateY(-1px);
    color: #ffffff;
}
.btn-download i {
    font-size: 1rem; /* Make the PDF icon a bit bigger */
}
</style>

<div class="container-fluid">
    
    <?php if (!empty($error_message)): ?>
        <div class="error-message">
            <h3>Access Error</h3>
            <p><?php echo $error_message; ?></p>
            <a href="dashboard.php" style="margin-top: 1rem; display:inline-block;">Return to Dashboard</a>
        </div>
    <?php elseif ($leave_data): ?>
        <?php
            // Determine workflow statuses for cleaner class names in HTML
            $advisor_status = 'pending';
            if (str_contains($leave_data['status'], 'HOD') || $leave_data['status'] === 'Approved') { $advisor_status = 'completed'; }
            if ($leave_data['status'] === 'Pending Advisor') { $advisor_status = 'active'; }
            if (str_contains($leave_data['status'], 'Rejected by Advisor')) { $advisor_status = 'rejected'; }

            $hod_status = 'pending';
            if ($leave_data['status'] === 'Approved') { $hod_status = 'completed'; }
            if (str_contains($leave_data['status'], 'Rejected by HOD')) { $hod_status = 'rejected'; }
            if ($leave_data['status'] === 'Pending HOD') { $hod_status = 'active'; }
            
            $badge = get_status_badge_details($leave_data['status']);
        ?>

       <div class="page-header">
    <div>
        <h1>Leave Application Details</h1>
        <p>Application #<?php echo htmlspecialchars($leave_data['id']); ?> applied on <?php echo date("F j, Y", strtotime($leave_data['application_date'])); ?></p>
    </div>
    <div style="display: flex; gap: 0.75rem; align-items: center;">
        <!-- NEW: PDF Download Button (conditionally shown) -->
        <?php if ($leave_data['status'] === 'Approved'): ?>
            <a href="generate_pdf.php?id=<?php echo $leave_data['id']; ?>" class="btn-download" target="_blank" title="Download Official PDF Report">
                <i class="fas fa-file-pdf"></i> Download PDF
            </a>
        <?php endif; ?>

        <a href="student_dashboard.php" class="btn-back">
            <i class="fas fa-arrow-left"></i> Back to Dashboard
        </a>
    </div>
</div>

        <div class="detail-card">
            <div class="card-header">
                <div class="header-info">
                    <h2><?php echo htmlspecialchars($leave_data['student_name']); ?></h2>
                    <span><?php echo htmlspecialchars($leave_data['roll_number']); ?></span>
                </div>
                <div class="status-badge <?php echo $badge['class']; ?>">
                    <i class="fas <?php echo $badge['icon']; ?>"></i>
                    <span><?php echo htmlspecialchars($badge['text']); ?></span>
                </div>
            </div>
            
            <div class="card-body">
                <div class="card-grid">
                    <!-- Left Column: Leave Details -->
                    <div class="details-section">
                        <h3 class="section-title">Application Information</h3>
                        <div class="details-list">
                            <div class="detail-item"><div class="label">Department</div><div class="value"><?php echo htmlspecialchars($leave_data['department']); ?></div></div>
                            <div class="detail-item"><div class="label">Section</div><div class="value"><?php echo htmlspecialchars($leave_data['section']); ?></div></div>
                            <div class="detail-item"><div class="label">Leave Category</div><div class="value"><?php echo htmlspecialchars($leave_data['leave_category']); ?></div></div>
                            <div class="detail-item"><div class="label">Leave Type</div><div class="value"><?php echo htmlspecialchars($leave_data['leave_type']); ?></div></div>
                            <div class="detail-item"><div class="label">Start Date</div><div class="value"><?php echo date("D, d M Y", strtotime($leave_data['start_date'])); ?></div></div>
                            <div class="detail-item"><div class="label">End Date</div><div class="value"><?php echo date("D, d M Y", strtotime($leave_data['end_date'])); ?></div></div>
                            <div class="detail-item"><div class="label">Total Days</div><div class="value"><?php echo htmlspecialchars($leave_data['number_of_days']); ?></div></div>
                            <?php if($leave_data['leave_type'] === 'Permission'): ?>
                            <div class="detail-item"><div class="label">Permission Hours</div><div class="value"><?php echo htmlspecialchars($leave_data['permission_hours']); ?></div></div>
                            <?php endif; ?>
                        </div>

                        <div class="reason-box">
                            <h3 class="section-title">Reason for Leave</h3>
                            <p><?php echo nl2br(htmlspecialchars($leave_data['reason'])); ?></p>
                        </div>
                        
                        <?php if ($document_url): ?>
                        <a href="<?php echo htmlspecialchars($document_url); ?>" target="_blank" class="document-link">
                            <i class="fas fa-paperclip"></i> View Supporting Document
                        </a>
                        <?php endif; ?>
                    </div>

                    <!-- Right Column: Workflow & Actions -->
                    <div class="workflow-section">
                        <h3 class="section-title">Approval Workflow</h3>
                        <div class="workflow-timeline">
                            <div class="workflow-step <?php echo $advisor_status; ?>">
                                <div class="workflow-icon"><i class="fas fa-user-tie"></i></div>
                                <div class="workflow-content">
                                    <div class="role">Faculty Advisor Review</div>
                                    <div class="timestamp"><?php echo format_action_date($leave_data['advisor_action_at'] ?? null); ?></div>
                                    <?php if (!empty($leave_data['advisor_remarks'])): ?>
                                        <div class="workflow-remarks"><?php echo nl2br(htmlspecialchars($leave_data['advisor_remarks'])); ?></div>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <div class="workflow-step <?php echo $hod_status; ?>">
                                <div class="workflow-icon"><i class="fas fa-user-shield"></i></div>
                                <div class="workflow-content">
                                    <div class="role">HOD Final Approval</div>
                                    <div class="timestamp"><?php echo format_action_date($leave_data['hod_action_at'] ?? null); ?></div>
                                    <?php if (!empty($leave_data['hod_remarks'])): ?>
                                        <div class="workflow-remarks"><?php echo nl2br(htmlspecialchars($leave_data['hod_remarks'])); ?></div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>

                        <!-- Action Panel: Conditionally rendered -->
                        <?php if ($_SESSION['user_type'] === 'teacher' && ( ($leave_data['status'] === 'Pending Advisor' && $_SESSION['id'] == $leave_data['faculty_advisor_id']) || ($leave_data['status'] === 'Pending HOD' && $_SESSION['id'] == $leave_data['hod_id']) )): ?>
                            <div class="action-panel">
                                <?php if ($leave_data['status'] === 'Pending Advisor'): ?>
                                    <h4>Advisor Action</h4>
                                    <form id="advisorActionForm" action="process_leave_action.php" method="POST">
                                        <input type="hidden" name="leave_id" value="<?php echo $leave_data['id']; ?>">
                                        <input type="hidden" name="action" id="advisor_action_type">
                                        <textarea id="advisor_remarks" name="advisor_remarks" rows="3" placeholder="Add remarks... (Required for rejection)"></textarea>
                                        <div class="action-buttons">
                                            <button type="button" onclick="handleActionSubmit(event, 'advisor_approve')" class="btn-approve">Approve & Forward</button>
                                            <button type="button" onclick="handleActionSubmit(event, 'advisor_reject')" class="btn-reject">Reject</button>
                                        </div>
                                    </form>
                                <?php elseif ($leave_data['status'] === 'Pending HOD'): ?>
                                    <h4>HOD Action</h4>
                                    <form id="hodActionForm" action="process_leave_action.php" method="POST">
                                        <input type="hidden" name="leave_id" value="<?php echo $leave_data['id']; ?>">
                                        <input type="hidden" name="action" id="hod_action_type">
                                        <textarea id="hod_remarks" name="hod_remarks" rows="3" placeholder="Add final remarks... (Optional)"></textarea>
                                        <div class="action-buttons">
                                            <button type="button" onclick="handleActionSubmit(event, 'hod_approve')" class="btn-approve">Final Approve</button>
                                            <button type="button" onclick="handleActionSubmit(event, 'hod_reject')" class="btn-reject">Reject</button>
                                        </div>
                                    </form>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>

<script>
/**
 * Handles the form submission for leave actions with validation and confirmation.
 * @param {Event} event - The click event.
 * @param {string} action - The action being performed (e.g., 'advisor_approve').
 */
function handleActionSubmit(event, action) {
    event.preventDefault(); // Prevent default button behavior
    
    const form = event.target.closest('form');
    if (!form) return;

    const remarksField = form.querySelector('textarea');
    const actionTypeField = form.querySelector('input[name="action"]');
    
    // Set the hidden action field value
    actionTypeField.value = action;
    
    // --- Validation ---
    if (action.includes('reject') && remarksField.value.trim() === '') {
        alert('Remarks are required to reject an application.');
        remarksField.focus();
        return;
    }
    
    // --- Confirmation ---
    const isApproving = action.includes('approve');
    const confirmMessage = isApproving 
        ? 'Are you sure you want to approve this leave application?'
        : 'Are you sure you want to reject this leave application?';
        
    if (confirm(confirmMessage)) {
        form.submit();
    }
}
</script>