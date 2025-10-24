<?php
// Use statements for PHPMailer classes
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;
use PHPMailer\PHPMailer\SMTP;

// Load Composer's autoloader and our centralized configuration
require_once 'vendor/autoload.php';
require_once 'config.php';

/**
 * Sends a status update email to a student regarding their leave application.
 *
 * @param string $to_email The student's email address.
 * @param string $student_name The student's full name.
 * @param string $new_status The new status of the application (e.g., 'Approved', 'Rejected').
 * @param string $remarks Optional remarks from the faculty or HOD.
 * @return bool True if the email was sent successfully, false otherwise.
 */
function sendLeaveStatusEmail($to_email, $student_name, $new_status, $remarks = "") {
    
    $subject = "Update on your Leave Application";
    
    $body = "Dear " . htmlspecialchars($student_name) . ",<br><br>";
    $body .= "There has been an update on your leave application. The new status is: <strong>" . htmlspecialchars($new_status) . "</strong><br><br>";

    if (!empty($remarks)) {
        $body .= "The following remarks were added:<br>";
        $body .= "<blockquote style='border-left: 4px solid #ccc; padding-left: 15px; margin-left: 0; font-style: italic;'>" . nl2br(htmlspecialchars($remarks)) . "</blockquote><br>";
    }

    if ($new_status === 'Pending HOD') {
        $body .= "Your application has been approved by your Faculty Advisor and is now awaiting final approval from the Head of Department.<br>";
    }
    
    $body .= "You can view the full details by logging into your dashboard.<br><br>Thank you.<br>--<br>Leave Management System";

    $mail = new PHPMailer(true); // Passing `true` enables exceptions

    try {
        // Server settings from config.php
        // $mail->SMTPDebug = SMTP::DEBUG_SERVER;  // Enable for troubleshooting
        $mail->isSMTP();
        $mail->Host       = SMTP_HOST;
        $mail->SMTPAuth   = true;
        $mail->Username   = SMTP_USER;
        $mail->Password   = SMTP_PASS;
        $mail->SMTPSecure = (SMTP_SECURE === 'tls') ? PHPMailer::ENCRYPTION_STARTTLS : PHPMailer::ENCRYPTION_SMTPS;
        $mail->Port       = SMTP_PORT;

        // Recipients
        $mail->setFrom(SMTP_FROM_EMAIL, SMTP_FROM_NAME);
        $mail->addAddress($to_email, $student_name);

        // Content
        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body    = $body;
        $mail->AltBody = strip_tags(str_replace("<br>", "\n", $body)); 

        $mail->send();
        return true;
        
    } catch (Exception $e) {
        // Log the error for the administrator to see
        error_log("Email (Student Status) could not be sent. Mailer Error: {$mail->ErrorInfo}");
        return false;
    }
}
?>