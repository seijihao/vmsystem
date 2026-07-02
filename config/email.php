<?php
// EMAIL CONFIG USING PHPMAILER + GMAIL SMTP

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception;

require_once __DIR__ . '/PHPMailer/src/Exception.php';
require_once __DIR__ . '/PHPMailer/src/PHPMailer.php';
require_once __DIR__ . '/PHPMailer/src/SMTP.php';

define('MAIL_USERNAME', 'bubbleshine19@gmail.com');   // your Gmail address
define('MAIL_PASSWORD', 'mwis wzpx cnfc dfbp');   // your Gmail App Password (16 chars)
define('MAIL_FROM_NAME', 'Volunteer Management System');

function sendEmail($to, $toName, $subject, $body) {
    $mail = new PHPMailer(true);

    try {
        // Server settings
        $mail->isSMTP();
        $mail->Host       = 'smtp.gmail.com';
        $mail->SMTPAuth   = true;
        $mail->Username   = MAIL_USERNAME;
        $mail->Password   = MAIL_PASSWORD;
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = 587;

        // Sender and recipient
        $mail->setFrom(MAIL_USERNAME, MAIL_FROM_NAME);
        $mail->addAddress($to, $toName);

        // Email content
        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body    = emailTemplate($subject, $body);

        $mail->send();
        return true;

    } catch (Exception $e) {
        // Silently fail so the system keeps running even if email fails
        error_log("Email failed to $to: " . $mail->ErrorInfo);
        return false;
    }
}

// A clean HTML wrapper for all emails
function emailTemplate($title, $content) {
    return "
    <div style='font-family: Segoe UI, sans-serif; max-width: 600px; margin: auto; border: 1px solid #e0e0e0; border-radius: 8px; overflow: hidden;'>
        <div style='background: #1a73e8; padding: 20px 30px;'>
            <h2 style='color: white; margin: 0;'>Volunteer Management System</h2>
        </div>
        <div style='padding: 30px;'>
            $content
        </div>
        <div style='background: #f5f5f5; padding: 14px 30px; font-size: 12px; color: #888; text-align: center;'>
            This is an automated message. Please do not reply to this email.
        </div>
    </div>
    ";
}

// EMAIL FUNCTIONS

// Called when admin APPROVES a volunteer application
function emailApproved($to, $name) {
    $subject = "Volunteer Application Approved!";
    $body    = "
        <h3 style='color:#1a73e8'>Congratulations, $name!</h3>
        <p>Your volunteer application has been <strong style='color:green'>approved</strong> by the admin.</p>
        <p>You can now log in to the Volunteer Management System and start browsing events.</p>
        <br>
        <a href='http://localhost/vmsystem/' style='background:#1a73e8; color:white; padding:10px 20px; border-radius:6px; text-decoration:none;'>Log In Now</a>
    ";
    sendEmail($to, $name, $subject, $body);
}

// Called when admin REJECTS a volunteer application
function emailRejected($to, $name) {
    $subject = "Volunteer Application Update";
    $body    = "
        <h3 style='color:#333'>Hello, $name.</h3>
        <p>We regret to inform you that your volunteer application has been <strong style='color:red'>rejected</strong>.</p>
        <p>Thank you for your interest in volunteering. You are welcome to apply again in the future.</p>
    ";
    sendEmail($to, $name, $subject, $body);
}

// Called when organization ACCEPTS a volunteer for an event
function emailEventAccepted($to, $name, $event_title) {
    $subject = "Event Application Accepted!";
    $body    = "
        <h3 style='color:#1a73e8'>Great news, $name!</h3>
        <p>You have been <strong style='color:green'>accepted</strong> as a volunteer for:</p>
        <h4 style='background:#f0f7ff; padding:12px; border-radius:6px; color:#1a73e8'>$event_title</h4>
        <p>Please log in to the system to view your shift schedule and clock-in details.</p>
        <br>
        <a href='http://localhost/vmsystem/' style='background:#1a73e8; color:white; padding:10px 20px; border-radius:6px; text-decoration:none;'>View My Schedule</a>
    ";
    sendEmail($to, $name, $subject, $body);
}

// Called when organization REJECTS a volunteer for an event
function emailEventRejected($to, $name, $event_title) {
    $subject = "Event Application Update";
    $body    = "
        <h3 style='color:#333'>Hello, $name.</h3>
        <p>Unfortunately, your application for the event below was <strong style='color:red'>not accepted</strong> this time:</p>
        <h4 style='background:#fff3f3; padding:12px; border-radius:6px; color:#c0392b'>$event_title</h4>
        <p>Don't be discouraged! Keep an eye out for other events you can join.</p>
    ";
    sendEmail($to, $name, $subject, $body);
}

// Called when a volunteer clocks out EARLY - notifies the organization
function emailEarlyClockout($to, $org_name, $volunteer_name, $event_title) {
    $subject = "Early Clock-Out Notice";
    $body    = "
        <h3 style='color:#e67e22'>Early Clock-Out Alert</h3>
        <p>Hello <strong>$org_name</strong>,</p>
        <p>This is to notify you that volunteer <strong>$volunteer_name</strong> has clocked out <strong style='color:red'>before their shift ended</strong> for the event:</p>
        <h4 style='background:#fff8e1; padding:12px; border-radius:6px; color:#e67e22'>$event_title</h4>
        <p>Their status has been updated to <strong style='color:#1a73e8'>Vacant</strong> and they are now available for other volunteer assignments.</p>
    ";
    sendEmail($to, $org_name, $subject, $body);
}
?>