<?php
// process_admin_request.php

header('Content-Type: application/json');

include "config.php";


// 2. Check for the correct POST method and action
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['action']) && $_POST['action'] === 'request_president_edit') {
    

    $organizer_id = filter_var($_POST['organizer_id'], FILTER_VALIDATE_INT);
    $club_id = filter_var($_POST['club_id'], FILTER_VALIDATE_INT); 
    
    // Sanitize the new name input
    $new_name = trim(htmlspecialchars($_POST['new_president_name'])); 
    
    $request_type = 'president_name_change';
    $status = 'pending';
    
    // Ensure required data is present and valid
    if (!$organizer_id || !$club_id || empty($new_name)) {
        echo json_encode(['status' => 'error', 'message' => 'Missing or invalid required data.']);
        $conn->close();
        exit();
    }

    // Prepare the request data as a JSON string
    $request_data = json_encode(['new_president_name' => $new_name]);

    // 4. Check for an existing pending request for this club (club_id = user_id)
    // This prevents the same club from flooding the admin with requests.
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
    
    // 5. Insert the request into the 'admin_requests' table
    $stmt = $conn->prepare("
        INSERT INTO admin_requests (club_id, organizer_id, request_type, request_data, status, created_at) 
        VALUES (?, ?, ?, ?, ?, NOW())
    ");
    // 'iiss' -> i: integer (club_id), i: integer (organizer_id), s: string, s: string, s: string
    $stmt->bind_param("iiss", $club_id, $organizer_id, $request_type, $request_data, $status);
    
    if ($stmt->execute()) {
        echo json_encode(['status' => 'success', 'message' => 'Request successfully submitted and awaiting admin approval.']);
    } else {
        // Debugging the database error
        // echo json_encode(['status' => 'error', 'message' => 'Failed to save request to the database: ' . $conn->error]); 
        echo json_encode(['status' => 'error', 'message' => 'Failed to save request to the database.']);
    }

    $stmt->close();

} else {
    // If action or request method is incorrect
    echo json_encode(['status' => 'error', 'message' => 'Invalid request action or method.']);
}

$conn->close();
?>