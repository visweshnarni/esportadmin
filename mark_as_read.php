<?php
session_start();
include "config.php"; // Assuming your database connection is here

// 1. Security check: Ensure the user is logged in and is a player
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'player' || $_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Unauthorized access or incorrect method.']);
    exit();
}

$user_id = $_SESSION['user_id'];

// 2. Database connection check
if ($conn->connect_error) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database connection failed.']);
    exit();
}

// 3. Update the database
$sql = "UPDATE user_notifications_status SET is_read = 1 WHERE user_id = ? AND is_read = 0";

$stmt = $conn->prepare($sql);

if ($stmt) {
    $stmt->bind_param("i", $user_id);
    if ($stmt->execute()) {
        // Success: Get the number of rows updated
        $updated_rows = $stmt->affected_rows;
        $stmt->close();
        $conn->close();
        
        http_response_code(200);
        echo json_encode(['success' => true, 'count' => $updated_rows]);
    } else {
        // Execution failed
        $error = $stmt->error;
        $stmt->close();
        $conn->close();
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Execution failed: ' . $error]);
    }
} else {
    // Preparation failed
    $conn->close();
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'SQL preparation failed.']);
}
?>