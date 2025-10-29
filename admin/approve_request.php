<?php

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require 'vendor/autoload.php';
include "../config.php";
header('Content-Type: application/json');

$smtp_host = 'smtp.gmail.com';
$smtp_user = '';
$smtp_pass = '';
$smtp_port = 587; 
$from_email = 'no-reply@spotwon.com';
$from_name = 'Spotwon Admin';

$user_id = $_POST['user_id'] ?? null;
$organizer_email = $_POST['email'] ?? null; // THIS is the actual recipient

if (empty($user_id) || empty($organizer_email)) {
    echo json_encode(['success' => false, 'message' => 'Invalid user ID or email provided.']);
    exit();
}

if ($conn->connect_error) {
    echo json_encode(['success' => false, 'message' => "DB connection failed: " . $conn->connect_error]);
    exit();
}

$conn->begin_transaction();

try {
    $update_sql = "UPDATE users SET status = 'active' WHERE id = ? AND role = 'organizer' AND status = 'pending'";
    $stmt = $conn->prepare($update_sql);
    $stmt->bind_param("i", $user_id);
    $stmt->execute();

    if ($stmt->affected_rows === 0) {
        throw new Exception("User not found or status already active.");
    }
    $stmt->close();

    $mail = new PHPMailer(true);

    $mail->isSMTP();
    $mail->Host       = $smtp_host;
    $mail->SMTPAuth   = true;
    $mail->Username   = $smtp_user;
    $mail->Password   = $smtp_pass;
    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
    $mail->Port       = $smtp_port;

    $mail->setFrom($from_email, $from_name);
    
    // --- THIS IS THE CHANGE ---
    // Now sending to the email received from the admin_panel POST request (the Organizer's email)
    $mail->addAddress($organizer_email); 
    // --- END CHANGE ---
    
    $mail->isHTML(true);
    // Subject changed back to a professional title
    $mail->Subject = 'Your Spotwon Organizer Account is Approved!';
    
    $mail->Body    = "
        <html>
        <head>
            <title>Account Approved</title>
        </head>
        <body>
            <p>Dear Organizer,</p>
            <p>We are excited to inform you that your **Spotwon Organizer Account** has been reviewed and **approved** by our admin team.</p>
            
            <p>You can now log in to the platform and start creating your tournaments immediately.</p>
            
            <p style='margin-top: 20px;'>
                <a href='http://yourwebsite.com/login.html' 
                   style='display: inline-block; padding: 10px 20px; background-color: #06b6d4; color: white; text-decoration: none; border-radius: 5px; font-weight: bold;'>
                   Login Now
                </a>
            </p>
            
            <p>Welcome to the community!</p>
            <p>Thanks,<br>The Spotwon Team</p>
        </body>
        </html>
    ";
    
    $mail->AltBody = "Your Spotwon Organizer Account is Approved! Login link: http://yourwebsite.com/login.html";

    $mail->send();
    
    $conn->commit();
    $conn->close();
    
    // Success message updated to show the actual recipient
    echo json_encode(['success' => true, 'message' => "Organizer accepted. Approval email sent to {$organizer_email}."]);

} catch (Exception $e) {
    $conn->rollback();
    $conn->close();
    
    $error_source = (isset($mail) && $mail->ErrorInfo) ? "Email Error: " . $mail->ErrorInfo : "DB/Logic Error: " . $e->getMessage();
    
    echo json_encode(['success' => false, 'message' => "Approval failed. Reason: {$error_source}"]);
}
?>