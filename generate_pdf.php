<?php
// =================================================================
//                 LEAVE APPROVAL PDF GENERATOR
// =================================================================

// Step 1: Include necessary files
require_once 'config.php';
require_once __DIR__ . '/vendor/autoload.php';

// USE STATEMENTS FOR ENDROID/QR-CODE v3
use Endroid\QrCode\QrCode;
use Endroid\QrCode\Writer\PngWriter;

// Step 2: Security & Session Check
if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true) {
    header("location: login.php");
    exit;
}

// Step 3: Fetch and Validate Leave Application Data from URL
$leave_id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$leave_id) {
    die("Error: Invalid Request. No Leave Application ID provided.");
}

// Fetch all required data in one go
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
        die("Error: Leave application with the specified ID was not found.");
    }
} else {
    die("Database query failed.");
}

// Step 4: Authorization and Status Check (no changes)
$is_authorized = false;
$user_id = $_SESSION['id'];
$user_type = $_SESSION['user_type'];
if ($user_type === 'student' && $user_id == $leave_data['student_id']) $is_authorized = true;
elseif ($user_type === 'teacher' && ($user_id == $leave_data['faculty_advisor_id'] || $user_id == $leave_data['hod_id'])) $is_authorized = true;
if (!$is_authorized) {
    die("Access Denied: You are not authorized to download this document.");
}
if ($leave_data['status'] !== 'Approved') {
    die("PDF download is only available for 'Approved' leave applications.");
}


// =====================================================================
// == UNIVERSAL COMPATIBILITY FIX for ENDROID/QR-CODE v3, v4 and legacy ==
// =====================================================================

// Step 5: Prepare QR Code Data
$qr_data_string =
    "Leave Approval: #" . $leave_data['id'] . "\n" .
    "Student: " . $leave_data['student_name'] . " (" . $leave_data['roll_number'] . ")\n" .
    "Department: " . $leave_data['department'] . " - " . $leave_data['section'] . "\n" .
    "Period: " . date("d M Y", strtotime($leave_data['start_date'])) . " to " . date("d M Y", strtotime($leave_data['end_date'])) . "\n" .
    "Advisor Approval: " . $leave_data['advisor_name'] . "\n" .
    "HOD Final Approval: " . $leave_data['hod_name'];

try {
    // THIS IS THE CORRECT METHOD FOR VERSION 3.X
    // 1. Instantiate the QrCode class.
    $qrCode = new QrCode($qr_data_string);
    $qrCode->setSize(110);
    $qrCode->setMargin(5); // Explicitly set margin

    // 2. Instantiate a writer (e.g., PngWriter).
    $writer = new PngWriter();

    // 3. Use the writer to write the QrCode object, which returns a "Result" object.
    $result = $writer->write($qrCode);

    // 4. Get the data URI from the Result object.
    $qr_code_data_uri = $result->getDataUri();

} catch (Throwable $e) {
    // If the above fails for any reason (e.g., class not found), we add a final check.
    // This is just a safeguard. The v3 code should work given your errors.
    die(
        "FATAL QR-CODE ERROR: Could not generate the QR code. Your `endroid/qr-code` library version is incompatible." . 
        " The likely issue is a version conflict (you seem to have v3). <br><br>Error: " . $e->getMessage() .
        "<br><br><b>Suggestion:</b> Run `composer update endroid/qr-code` in your project terminal to get the latest stable version and avoid these issues."
    );
}

// =============================================================
// == END OF THE FIX                                          ==
// =============================================================


// Step 6: Generate the HTML Content for the PDF (no changes needed here)
ob_start();
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Leave Approval Report</title>
    <style>
        body { font-family: 'dejavusans', sans-serif; font-size: 11pt; color: #333; }
        .header { position: relative; padding-bottom: 10px; margin-bottom: 20px; border-bottom: 2px solid #0056b3; }
        .header-text { text-align: center; }
        .header .college-name { font-size: 16pt; font-weight: bold; color: #0056b3; }
        .header .report-title { font-size: 14pt; margin-top: 5px; }
        .qr-code-container { position: absolute; top: 0; right: 0; }
        .qr-code-container img { border: 2px solid #f0f0f0; padding: 4px; background-color: #fff; }
        h1 { color: #333; text-align: center; font-size: 15pt; }
        .section-title { font-size: 13pt; font-weight: bold; color: #333; margin-top: 25px; border-bottom: 1px solid #eee; padding-bottom: 5px; }
        .info-table { width: 100%; border-collapse: collapse; margin-top: 25px; }
        .info-table th, .info-table td { border: 1px solid #ccc; padding: 10px; text-align: left; vertical-align: top; }
        .info-table th { background-color: #f2f2f2; font-weight: bold; width: 30%; }
        .reason-box { border: 1px solid #ddd; background-color: #f9f9f9; padding: 15px; margin-top: 10px; min-height: 80px; }
        .footer { text-align: center; font-size: 9pt; color: #777; position: fixed; bottom: 0; width: 100%; }
    </style>
</head>
<body>
    <div class="header">
        <div class="header-text">
            <div class="college-name">kongu engineering college</div>
            <div class="report-title">Official Leave Approval Report</div>
        </div>
        <div class="qr-code-container">
            <img src="<?php echo $qr_code_data_uri; ?>" alt="Leave Approval QR Code">
        </div>
    </div>

    <h1>Leave Application Details (ID: <?php echo htmlspecialchars($leave_data['id']); ?>)</h1>

    <h2 class="section-title">Student & Application Information</h2>
    <table class="info-table">
        <tr><th>Student Name</th><td><?php echo htmlspecialchars($leave_data['student_name']); ?></td></tr>
        <tr><th>Roll Number</th><td><?php echo htmlspecialchars($leave_data['roll_number']); ?></td></tr>
        <tr><th>Department & Section</th><td><?php echo htmlspecialchars($leave_data['department']) . ' - ' . htmlspecialchars($leave_data['section']); ?></td></tr>
        <tr><th>Leave Period</th><td><?php echo date("d M, Y", strtotime($leave_data['start_date'])) . ' to ' . date("d M, Y", strtotime($leave_data['end_date'])); ?></td></tr>
        <tr><th>Total Days</th><td><?php echo htmlspecialchars($leave_data['number_of_days']); ?></td></tr>
        <tr><th>Application Date</th><td><?php echo date("d M, Y", strtotime($leave_data['application_date'])); ?></td></tr>
    </table>

    <h2 class="section-title">Reason for Leave</h2>
    <div class="reason-box"><?php echo nl2br(htmlspecialchars($leave_data['reason'])); ?></div>

    <h2 class="section-title">Approval Workflow</h2>
    <table class="info-table">
        <thead>
            <tr><th style="width: 25%;">Role</th><th style="width: 25%;">Name</th><th style="width: 25%;">Action Timestamp</th><th>Remarks</th></tr>
        </thead>
        <tbody>
            <tr><th>Faculty Advisor</th><td><?php echo htmlspecialchars($leave_data['advisor_name']); ?></td><td>(Forwarded to HOD)</td><td><?php echo htmlspecialchars($leave_data['advisor_remarks'] ?: 'N/A'); ?></td></tr>
            <tr><th>Head of Department (HOD)</th><td><?php echo htmlspecialchars($leave_data['hod_name']); ?></td><td><?php echo date("d M Y, g:i A", strtotime($leave_data['last_updated_date'])); ?></td><td><?php echo htmlspecialchars($leave_data['hod_remarks'] ?: 'N/A'); ?></td></tr>
        </tbody>
    </table>
    
    <div class="footer">This is a system-generated document. | Generated on: <?php echo date('d M Y H:i:s'); ?></div>
</body>
</html>
<?php
$html = ob_get_clean();

// Step 7: Initialize mPDF and Generate the PDF (no changes)
try {
    $mpdf = new \Mpdf\Mpdf(['mode' => 'utf-8', 'format' => 'A4']);
    $safe_student_name = preg_replace('/[^a-zA-Z0-9_-]/', '_', $leave_data['student_name']);
    $safe_hod_name = preg_replace('/[^a-zA-Z0-9_-]/', '_', $leave_data['hod_name']);
    $filename = "LeaveReport_ID{$leave_data['id']}_{$safe_student_name}_ApprovedBy_{$safe_hod_name}.pdf";
    $mpdf->WriteHTML($html);
    $mpdf->Output($filename, 'D');
} catch (\Mpdf\MpdfException $e) {
    die("mPDF Generation Error: " . $e->getMessage());
}

exit;
?>