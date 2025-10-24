<?php
require_once 'config.php';

// Security Check: User must be a logged-in teacher
if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true || !isset($_SESSION["user_type"]) || $_SESSION["user_type"] !== "teacher") {
    header("location: login.php?type=teacher");
    exit;
}

$teacher_name = $_SESSION["full_name"] ?? 'Teacher';
$user_role = ($_SESSION['is_hod'] ?? 0) ? "Head of Department" : "Faculty Advisor";
$page_message = $_SESSION['page_message'] ?? '';
$message_type = $_SESSION['message_type'] ?? '';
unset($_SESSION['page_message'], $_SESSION['message_type']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Upload Event Proof</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root { 
            --primary-brand: #4A55A2; 
            --bg-main: #f4f7fc;
            --card-bg: #ffffff;
            --text-primary: #1f2937; 
            --text-secondary: #6b7280;
            --border-color: #e5e7eb;
            --radius: 12px;
            --success-bg: #F0FFF4;
            --success-text: #2F855A;
            --error-bg: #FFF5F5;
            --error-text: #C53030;
        }
        body { font-family: 'Poppins', sans-serif; background-color: var(--bg-main); color: var(--text-primary); margin: 0; }
        .page-container { max-width: 800px; margin: 3rem auto; padding: 2rem; }
        .upload-card {
            background-color: var(--card-bg);
            border-radius: var(--radius);
            padding: 2.5rem;
            box-shadow: 0 10px 30px -10px rgba(0,0,0,0.07);
        }
        .form-header { text-align: center; margin-bottom: 2.5rem; }
        .form-header h1 { font-size: 2rem; margin: 0 0 0.5rem 0; color: var(--primary-brand); }
        .form-header p { font-size: 1rem; color: var(--text-secondary); }
        .form-group { margin-bottom: 1.5rem; }
        .field-label { display: block; margin-bottom: 0.5rem; font-weight: 500; }
        .input-field, .file-input {
            width: 100%;
            padding: 0.75rem 1rem;
            border: 1px solid var(--border-color);
            border-radius: var(--radius);
            font-family: inherit;
            font-size: 1rem;
        }
        .btn-submit {
            display: block; width: 100%; padding: 1rem; border: none;
            background: var(--primary-brand); color: #fff; font-size: 1.1rem;
            font-weight: 600; border-radius: var(--radius); cursor: pointer;
            transition: background 0.2s;
        }
        .btn-submit:hover { background: #3c4687; }
        .page-message { 
            padding: 1rem 1.5rem;
            border-radius: var(--radius);
            margin-bottom: 1.5rem; 
            font-weight: 500;
            border-left: 5px solid;
        }
        .message-success { background-color: var(--success-bg); color: var(--success-text); border-color: var(--success-text); }
        .message-error { background-color: var(--error-bg); color: var(--error-text); border-color: var(--error-text); }
        .back-btn {
    background-color: #4A90E2; /* Modern blue */
    color: #fff;
    border: none;
    padding: 10px 20px;
    margin: 20px;
    border-radius: 6px;
    cursor: pointer;
    font-size: 16px;
    font-weight: 500;
    transition: all 0.3s ease;
    box-shadow: 0 4px 6px rgba(0,0,0,0.1);
}

.back-btn:hover {
    background-color: #0a2a4aff; /* Slightly darker blue */
    box-shadow: 0 6px 10px rgba(0,0,0,0.15);
    transform: translateY(-2px);
}

.back-btn a {
    text-decoration: none;
    color: #fff;
    display: block;
}

.back-btn:active {
    transform: translateY(0);
    box-shadow: 0 3px 6px rgba(0,0,0,0.1);
}a.back-btn {
    display: inline-block;
    background-color: #4A90E2; /* Blue */
    color: #fff;
    padding: 10px 20px;
    border-radius: 6px;
    font-size: 16px;
    font-weight: 500;
    text-decoration: none;
    transition: all 0.3s ease;
    box-shadow: 0 4px 6px rgba(0,0,0,0.1);
}

a.back-btn:hover {
    background-color: #357ABD; /* Darker blue on hover */
    box-shadow: 0 6px 10px rgba(0,0,0,0.15);
    transform: translateY(-2px);
}

a.back-btn:active {
    transform: translateY(0);
    box-shadow: 0 3px 6px rgba(0,0,0,0.1);
}

        
    </style>
</head>
<body>

<div class="page-container">
    <div class="upload-card">
        <div class="form-header">
            <h1>Upload Master Proof</h1>
            <p>Submit a document to create a verified list of event participants.</p>
        </div>

        <?php if ($page_message): ?>
            <div class="page-message <?php echo $message_type === 'success' ? 'message-success' : 'message-error'; ?>">
                <i class="fas <?php echo $message_type === 'success' ? 'fa-check-circle' : 'fa-exclamation-triangle'; ?>"></i>
                <?php echo htmlspecialchars($page_message); ?>
            </div>
        <?php endif; ?>
        
        <form action="process_upload_proof.php" method="post" enctype="multipart/form-data">
            <div class="form-group">
                <label for="event_name" class="field-label">Official Event Name</label>
                <input type="text" id="event_name" name="event_name" class="input-field" placeholder="e.g., National Tech Symposium 2025" required>
            </div>
             <div class="form-group">
                <label for="club_name" class="field-label">Organizer / Club Name</label>
                <input type="text" id="club_name" name="club_name" class="input-field" placeholder="e.g., Computer Science Association" required>
            </div>
             <div class="form-group">
                <label for="event_date" class="field-label">Event Date</label>
                <input type="date" id="event_date" name="event_date" class="input-field" required>
            </div>
            <div class="form-group">
                <label for="proof_document" class="field-label">Attendance Sheet (PDF, Image, or Excel)</label>
                <input type="file" id="proof_document" name="proof_document" class="file-input" accept=".pdf,.png,.jpg,.jpeg,.xlsx,.xls" required>
                 <small style="color:var(--text-secondary); margin-top:5px; display:block;">Please upload a clear, high-resolution document for best results.</small>
            </div>

            <button type="submit" class="btn-submit">
                <i class="fas fa-cogs"></i> Process and Upload
            </button>
            <a href="teacher_dashboard.php">Back</a>
        </form>
    </div>
</div>

</body>
</html>