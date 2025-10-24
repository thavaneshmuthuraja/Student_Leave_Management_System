<?php
// This script is meant to be run by a server cron job, not a user.
require_once 'config.php';

// Use statements for PHPMailer classes
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;
use PHPMailer\PHPMailer\SMTP;

// Load Composer's autoloader
require_once 'vendor/autoload.php';

/**
 * Generic function to send system emails (e.g., notifications, alerts).
 *
 * @param string $to_email Recipient's email address.
 * @param string $subject The email subject.
 * @param string $body The HTML email body.
 * @return bool True on success, false on failure.
 */
function sendSystemEmail($to_email, $subject, $body) {
    $mail = new PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->Host       = SMTP_HOST;
        $mail->SMTPAuth   = true;
        $mail->Username   = SMTP_USER;
        $mail->Password   = SMTP_PASS;
        $mail->SMTPSecure = (SMTP_SECURE === 'tls') ? PHPMailer::ENCRYPTION_STARTTLS : PHPMailer::ENCRYPTION_SMTPS;
        $mail->Port       = SMTP_PORT;

        $mail->setFrom(SMTP_FROM_EMAIL, SMTP_FROM_NAME);
        $mail->addAddress($to_email);
        
        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body    = $body;
        $mail->AltBody = strip_tags(str_replace("<br>", "\n", $body));

        $mail->send();
        return true;
    } catch (Exception $e) {
        error_log("Email (System Alert) could not be sent to {$to_email}. Mailer Error: {$mail->ErrorInfo}");
        return false;
    }
}


echo "Starting backlog notification script...\n";

// --- Notify Faculty Advisors with 5 or more pending applications ---
$sql_advisors = "
    SELECT fa.full_name, fa.email, COUNT(la.id) AS pending_count
    FROM leave_applications la
    JOIN teachers fa ON la.faculty_advisor_id = fa.id
    WHERE la.status = 'Pending Advisor'
    GROUP BY la.faculty_advisor_id
    HAVING COUNT(la.id) >= 5
";
$result_advisors = mysqli_query($conn, $sql_advisors);
while ($advisor = mysqli_fetch_assoc($result_advisors)) {
    echo "Notifying Advisor: " . $advisor['full_name'] . " (" . $advisor['pending_count'] . " pending)\n";
    $subject = "Reminder: You have pending leave applications";
    $body = "Dear " . $advisor['full_name'] . ",<br><br>This is an automated reminder that you have <b>" . $advisor['pending_count'] . "</b> leave applications awaiting your approval. Please log in to your dashboard to review them.<br><br>Thank you.";
    
    // Send the actual email
    sendSystemEmail($advisor['email'], $subject, $body);
}

// --- Notify HODs with 10 or more pending applications ---
$sql_hods = "
    SELECT h.full_name, h.email, COUNT(la.id) AS pending_count
    FROM leave_applications la
    JOIN teachers h ON la.hod_id = h.id
    WHERE la.status = 'Pending HOD'
    GROUP BY la.hod_id
    HAVING COUNT(la.id) >= 10
";
$result_hods = mysqli_query($conn, $sql_hods);
while ($hod = mysqli_fetch_assoc($result_hods)) {
    echo "Notifying HOD: " . $hod['full_name'] . " (" . $hod['pending_count'] . " pending)\n";
    $subject = "Action Required: High volume of pending leave applications";
    $body = "Dear " . $hod['full_name'] . ",<br><br>This is an automated alert. You currently have <b>" . $hod['pending_count'] . "</b> leave applications in your queue for final approval. Please log in to your dashboard to process them.<br><br>Thank you.";
    
    // Send the actual email
    sendSystemEmail($hod['email'], $subject, $body);
}

echo "Script finished.\n";
?>