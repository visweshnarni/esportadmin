<?php
// process_admin_request.php

error_reporting(0);
ini_set('display_errors', 0);

header('Content-Type: application/json');

include "config.php";


if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['action']) && $_POST['action'] === 'request_president_edit') {
    
    $organizer_id = filter_var($_POST['organizer_id'] ?? null, FILTER_VALIDATE_INT);
    $club_id = filter_var($_POST['club_id'] ?? null, FILTER_VALIDATE_INT); 
    $new_name = trim(htmlspecialchars($_POST['new_president_name'] ?? '')); 
    
    $request_type = 'president_name_change';
    $status = 'pending';
    
    if (!$organizer_id || !$club_id || empty($new_name)) {
        echo json_encode(['status' => 'error', 'message' => 'Missing or invalid required data.']);
        $conn->close();
        exit();
    }

    $request_data = json_encode(['new_president_name' => $new_name]);

    $check_stmt = $conn->prepare("SELECT id FROM admin_requests WHERE club_id = ? AND request_type = ? AND status = 'pending'");
    $check_stmt->bind_param("is", $club_id, $request_type);
    $check_stmt->execute();
    $check_result = $check_stmt->get_result();

    if ($check_result->num_rows > 0) {
        echo json_encode(['status' => 'error', 'message' => 'A pending name change request already exists for this club.']);
        $check_stmt->close();
        $conn->close();
        exit();
    }
    $check_stmt->close();
    
    $stmt = $conn->prepare("
        INSERT INTO admin_requests (club_id, organizer_id, request_type, request_data, status, created_at) 
        VALUES (?, ?, ?, ?, ?, NOW())
    ");
    // Binding: iiiss (2 integers, 3 strings)
    $stmt->bind_param("iiiss", $club_id, $organizer_id, $request_type, $request_data, $status);
    
    if ($stmt->execute()) {
        echo json_encode(['status' => 'success', 'message' => 'Request successfully submitted and awaiting admin approval.']);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Failed to save request to the database.']);
    }

    $stmt->close();

} else {
    echo json_encode(['status' => 'error', 'message' => 'Invalid request action or method.']);
}

$conn->close();