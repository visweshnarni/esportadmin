<?php
// admin_process_approval.php
include "../config.php";

session_start();
// Ensure only JSON is returned
header('Content-Type: application/json');

// 1. Security Check: Only allow logged-in Admins and POST requests
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin' || $_SERVER["REQUEST_METHOD"] !== "POST") {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Unauthorized access.']);
    exit();
}

// 3. Sanitize and Validate Input
$action = $_POST['action'] ?? '';
$request_id = filter_var($_POST['request_id'] ?? 0, FILTER_VALIDATE_INT);
$club_id = filter_var($_POST['club_id'] ?? 0, FILTER_VALIDATE_INT);
$new_name = trim($_POST['new_name'] ?? '');

if (!$request_id || empty($action)) {
    echo json_encode(['success' => false, 'message' => 'Invalid request parameters.']);
    $conn->close();
    exit();
}

try {
    // Start transaction for critical updates
    $conn->begin_transaction();

    if ($action === 'approve_president_name') {
        if (!$club_id || empty($new_name)) {
            throw new Exception("Missing club ID or new name for approval.");
        }
        
        // A. Update the organizer_profiles table with the new name
        // club_id is organizer_profiles.user_id
        $update_club_stmt = $conn->prepare("UPDATE organizer_profiles SET club_president_name = ? WHERE user_id = ?");
        $update_club_stmt->bind_param("si", $new_name, $club_id);
        $update_club_stmt->execute();
        $update_club_stmt->close();
        
        // B. Set request status to 'approved'
        $status_to_set = 'approved';
        $message = "President name change approved and updated for club ID $club_id.";

    } elseif ($action === 'reject_request') {
        
        // C. Set request status to 'rejected'
        $status_to_set = 'rejected';
        $message = "Request rejected.";
        
    } else {
        throw new Exception("Invalid action specified.");
    }
    
    // D. Update the admin_requests table status
    $update_request_stmt = $conn->prepare("UPDATE admin_requests SET status = ?, admin_response_at = NOW() WHERE id = ? AND status = 'pending'");
    $update_request_stmt->bind_param("si", $status_to_set, $request_id);
    $update_request_stmt->execute();
    
    if ($update_request_stmt->affected_rows === 0) {
        throw new Exception("Request ID $request_id not found or already processed.");
    }
    $update_request_stmt->close();

    $conn->commit();
    echo json_encode(['success' => true, 'message' => $message]);

} catch (Exception $e) {
    $conn->rollback();
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}

$conn->close();
?>