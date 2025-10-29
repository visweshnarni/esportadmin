<?php
// admin_update_club_status.php
include "../config.php";
session_start();
header('Content-Type: application/json');

$response = ['success' => false, 'message' => 'Invalid Request.', 'new_status' => null];

// Security and method check
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin' || $_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['user_id'], $_POST['action'])) {
    echo json_encode($response);
    exit;
}

$club_user_id = (int)$_POST['user_id'];
$action = $_POST['action'];

if (!in_array($action, ['deactivate', 'activate'])) {
    $response['message'] = 'Invalid action specified.';
    echo json_encode($response);
    exit;
}

// CRITICAL: Using 'active' and 'deactivated' as confirmed for the database
$new_status = ($action === 'activate') ? 'active' : 'deactivated';


// Update user status
$stmt = $conn->prepare("UPDATE users SET status = ? WHERE id = ? AND role = 'organizer'");
$stmt->bind_param("si", $new_status, $club_user_id);

if ($stmt->execute()) {
    $response['success'] = true;
    $response['new_status'] = $new_status; // CRITICAL: Returns new status for JS
    
    $display_verb = ($new_status === 'active') ? 'activated' : 'deactivated';
    $response['message'] = "Club successfully {$display_verb}.";
} else {
    if ($stmt->affected_rows === 0) {
        $response['message'] = 'Status is already set to the requested value.';
    } else {
        $response['message'] = 'Error updating status in database.';
    }
}

$stmt->close();
$conn->close();
echo json_encode($response);
?>