<?php
session_start();
// Database connection file (Replace with your actual path if different)
include "config.php"; 

// Set header for JSON response
header('Content-Type: application/json');

// 1. Security check: Ensure the user is logged in, is an ORGANIZER, and the request is POST
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'organizer' || $_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Unauthorized access or incorrect method.']);
    exit();
}

$user_id = $_SESSION['user_id'];

// Check database connection
if ($conn->connect_error) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database connection failed.']);
    exit();
}

// 2. Update the database (Mark all unread notifications for this organizer as read)
// We use a prepared statement to prevent SQL injection
$sql = "UPDATE user_notifications_status SET is_read = 1 WHERE user_id = ? AND is_read = 0";

$stmt = $conn->prepare($sql);

if ($stmt) {
    $stmt->bind_param("i", $user_id);
    
    if ($stmt->execute()) {
        $updated_rows = $stmt->affected_rows;
        $stmt->close();
        $conn->close();
        
        // Success response
        http_response_code(200);
        echo json_encode(['success' => true, 'count' => $updated_rows]);
    } else {
        // Execution failure
        $error = $stmt->error;
        $stmt->close();
        $conn->close();
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Execution failed: ' . $error]);
    }
} else {
    // SQL preparation failure
    $conn->close();
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'SQL statement preparation failed.']);
}
?>