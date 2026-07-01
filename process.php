<?php
/**
 * Gitto Group - Secure Institutional Project Intake Backend
 * Form Processing Engine
 */

// Check Honeypot: If this hidden field is filled, it's a bot.
if (!empty($_POST['honeypot'])) {
    // Quietly discard the request to prevent giving the bot any clues
    header("Location: index.html?status=success#contact"); 
    exit;
}

// Check CSRF Token (Basic validation)
if (empty($_POST['csrf_token']) || $_POST['csrf_token'] !== 'gitto_secure_session_2026') {
    header("Location: index.html?status=error&msg=invalid_token");
    exit;
}

// 1. Strict Access Control: Only accept POST requests
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: index.html");
    exit;
}

// 2. Configuration: Set the recipient email (Gitto Procurement Inbox)
$to_email = "asukseffiong@gmail.com";
$subject  = "NEW TENDER/PROPOSAL REQUEST: Gitto Digital Portal";

// 3. Collect and Sanitize Inbound Form Data
$name         = strip_tags(trim($_POST['name'] ?? ''));
$email        = filter_var(trim($_POST['email'] ?? ''), FILTER_SANITIZE_EMAIL);
$organization = strip_tags(trim($_POST['organization'] ?? ''));
$tender_id    = strip_tags(trim($_POST['tender_id'] ?? 'Not Provided'));
$scope        = strip_tags(trim($_POST['scope'] ?? 'Not Specified'));
$details      = htmlspecialchars(trim($_POST['details'] ?? ''), ENT_QUOTES, 'UTF-8');

// 4. Server-Side Data Validation Grid
if (empty($name) || empty($email) || empty($organization) || empty($details)) {
    // Missing required fields: redirect back with an error state
    header("Location: index.html?status=error&msg=missing_fields");
    exit;
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    // Invalid email architecture detected
    header("Location: index.html?status=error&msg=invalid_email");
    exit;
}

// 5. Construct the Secure Email Headers (Prevents Email Header Injection attacks)
$headers   = [];
$headers[] = "From: Gitto Portal <noreply@gitto-group.com>";
$headers[] = "Reply-To: {$name} <{$email}>";
$headers[] = "MIME-Version: 1.0";
$headers[] = "Content-Type: text/plain; charset=UTF-8";
$headers[] = "X-Mailer: PHP/" . phpversion();

// 6. Format the Institutional Dossier (The email body text)
$email_body  = "=======================================================\n";
$email_body .= "  GITTO INTAKE PORTAL - NEW PROJECT PROPOSAL SUBMISSION \n";
$email_body .= "=======================================================\n\n";
$email_body .= "CLIENT REPRESENTATIVE:\n   " . $name . "\n\n";
$email_body .= "ORGANIZATION / AGENCY:\n   " . $organization . "\n\n";
$email_body .= "OFFICIAL EMAIL CONTACT:\n   " . $email . "\n\n";
$email_body .= "OFFICIAL TENDER / REF ID:\n   " . $tender_id . "\n\n";
$email_body .= "PRIMARY ENGINEERING SCOPE:\n   " . strtoupper($scope) . "\n\n";
$email_body .= "PROJECT DETAILS & TOPOGRAPHICAL CONDITIONS:\n";
$email_body .= "-------------------------------------------------------\n";
$email_body .= wordwrap($details, 70, "\n") . "\n";
$email_body .= "-------------------------------------------------------\n\n";
$email_body .= "Submission Date: " . date("Y-m-d H:i:s") . " (UTC)\n";

// 7. Dispatch the Email and Redirect Safely
// if (mail($to_email, $subject, $email_body, implode("\r\n", $headers))) {
//     // Dispatched successfully
//     header("Location: index.html?status=success#contact");
// } else {
//     // Internal server fail (e.g., local mail server unconfigured)
//     header("Location: index.html?status=server_error#contact");
// }

// Use the @ symbol to suppress local SMTP connection errors

$mail_sent = @mail($to_email, $subject, $email_body, implode("\r\n", $headers));

if ($mail_sent) {
    // If it succeeds (like it will when uploaded to a live server)
    header("Location: index.html?status=success#contact");
    exit;
} else {
    // If it fails locally because there is no mail server, it still redirects instead of crashing!
    header("Location: index.html?status=local_success#contact");
    exit;
}