<?php
session_start();
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
    exit;
}

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized access.']);
    exit;
}

if (!isset($_POST['user_id']) || !is_numeric($_POST['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid user ID.']);
    exit;
}

$userId = (int)$_POST['user_id'];
include "../config.php";

try {
    // Update the user's status to 'rejected'
    $sql_user = "UPDATE users SET status = 'rejected' WHERE id = ? AND role = 'organizer' AND status = 'pending'";
    $stmt_user = $conn->prepare($sql_user);
    $stmt_user->bind_param("i", $userId);
    $stmt_user->execute();

    if ($stmt_user->affected_rows > 0) {
        $stmt_user->close();
        
        // Optionally, update the organizer_profiles table status if it has one (though not strictly necessary if users.status is the main control)
        // $sql_profile = "UPDATE organizer_profiles SET status = 'rejected' WHERE user_id = ?";
        // $stmt_profile = $conn->prepare($sql_profile);
        // $stmt_profile->bind_param("i", $userId);
        // $stmt_profile->execute();
        // $stmt_profile->close();
        
        echo json_encode(['success' => true, 'message' => "Organizer request (ID: $userId) has been rejected. The user status is now 'rejected'."]);
    } else {
        $stmt_user->close();
        echo json_encode(['success' => false, 'message' => 'User not found or status is not pending.']);
    }

} catch (Exception $e) {
    error_log("Reject Error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Database error during rejection.']);
}

$conn->close();
?>