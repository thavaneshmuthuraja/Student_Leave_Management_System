<?php
require_once 'config.php';
// Your standard teacher session security check here...
// ---
// Include your sidebar HTML, header, etc.

// Fetch proofs pending confirmation for this teacher
$pending_proofs = [];
$sql_pending = "SELECT * FROM master_proofs WHERE status = 'pending_confirmation' AND uploading_teacher_id = ?";
if($stmt_pending = mysqli_prepare($conn, $sql_pending)) {
    mysqli_stmt_bind_param($stmt_pending, "i", $_SESSION['id']);
    mysqli_stmt_execute($stmt_pending);
    $result = mysqli_stmt_get_result($stmt_pending);
    while($row = mysqli_fetch_assoc($result)) $pending_proofs[] = $row;
    mysqli_stmt_close($stmt_pending);
}

// Fetch confirmed proofs for viewing
$confirmed_proofs = [];
// Similar query to fetch confirmed proofs to display in a list
?>

<div class="main-content">
    <h2>Manage Event Attendance Proofs</h2>

    <!-- Upload Form -->
    <div class="card">
        <h3>1. Upload New Attendance Sheet</h3>
        <form action="process_upload_proof.php" method="POST" enctype="multipart/form-data">
             <p style="color: #c0392b;"><strong>Important:</strong> Upload text-based PDF or Excel files. Scans/Photos may not be processed correctly.</p>
            <label>Event Date: <input type="date" name="event_date" required></label>
            <label>Attendance File (.pdf, .xls, .xlsx): <input type="file" name="attendance_sheet" accept=".pdf,.xls,.xlsx" required></label>
            <button type="submit">Upload and Process File</button>
        </form>
    </div>

    <!-- Confirmation Section -->
    <?php if(!empty($pending_proofs)): ?>
    <div class="card" style="margin-top: 2rem;">
        <h3>2. Confirm Pending Event Details</h3>
        <?php foreach($pending_proofs as $proof): ?>
        <form action="confirm_event_details.php" method="POST" style="border-top: 1px solid #ddd; padding-top: 1rem; margin-top: 1rem;">
            <input type="hidden" name="master_proof_id" value="<?php echo $proof['id']; ?>">
            
            <label>Verify Event Name:</label>
            <input type="text" name="event_name" value="<?php echo htmlspecialchars($proof['event_name']); ?>" required>
            
            <label>Verify Club Name:</label>
            <input type="text" name="club_name" value="<?php echo htmlspecialchars($proof['club_name']); ?>" required>
            
            <p><strong>Original File:</strong> <a href="<?php echo htmlspecialchars($proof['file_path']); ?>" target="_blank">View</a> | 
            <strong>Participants Found:</strong> <!-- Logic to count participants for this ID -->
            </p>
            
            <button type="submit" name="action" value="confirm" style="background:green; color:white;">Confirm Event</button>
            <button type="submit" name="action" value="delete" onclick="return confirm('Are you sure?');" style="background:red; color:white;">Delete</button>
        </form>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>

     <!-- List of confirmed events can be displayed here -->
</div>