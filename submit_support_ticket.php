<?php
// 1. Error Suppression and Session Start
ini_set('display_errors', 0);
ini_set('display_startup_errors', 0);
error_reporting(E_ALL);

session_start();

include "config.php"; 


header('Content-Type: application/json');


$upload_directory = "uploads/support_uploads/"; 
// SIZE INCREASE: Increased the limit from 2MB to 5MB
$max_file_size = 5 * 1024 * 1024; // 5 MB
$allowed_extensions = ['jpg', 'jpeg', 'png', 'gif'];
// ---------------------

// 1. Input Data Collection (Same as before)
$sender_name = trim($_POST['name'] ?? '');
$sender_email = trim($_POST['email'] ?? '');
$message = trim($_POST['message'] ?? '');

$user_id = $_SESSION['user_id'] ?? null; 

$attachment_path = null;
$errors = [];

// 2. Input Validation (Same as before)
if (empty($sender_name)) {
    $errors[] = "Name is required.";
}
if (empty($sender_email) || !filter_var($sender_email, FILTER_VALIDATE_EMAIL)) {
    $errors[] = "A valid email address is required.";
}
if (empty($message)) {
    $errors[] = "Message cannot be empty.";
}

if (count($errors) > 0) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Validation error.', 'errors' => $errors]);
    exit();
}

// 3. Handle Image Upload
if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
    
    $file_tmp = $_FILES['image']['tmp_name'];
    $file_name = $_FILES['image']['name'];
    $file_size = $_FILES['image']['size'];
    $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));

    // Client-side check for 5MB limit
    if ($file_size > $max_file_size) {
        $errors[] = "File size exceeds the limit of 5MB.";
    }
    if (!in_array($file_ext, $allowed_extensions)) {
        $errors[] = "Only JPG, JPEG, PNG, and GIF files are allowed.";
    }

    if (count($errors) > 0) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'File upload validation error.', 'errors' => $errors]);
        exit();
    }
    
    $new_file_name = uniqid('ticket_', true) . '.' . $file_ext;
    // The correct destination path is used
    $destination = $upload_directory . $new_file_name;

    if (!is_dir($upload_directory)) {
        // Create directory if it doesn't exist
        mkdir($upload_directory, 0775, true); 
    }

    if (move_uploaded_file($file_tmp, $destination)) {
        // Success: Store the path (e.g., "uploads/support_uploads/ticket_xyz.jpg")
        $attachment_path = $destination;
    } else {
        // DEBUGGING: Show the path it failed to move to
        $errors[] = "Failed to move the uploaded file. Check directory permissions or server limits. Tried path: " . $destination; 
    }
}


// 4. Insert Ticket into Database (NULL Binding Logic)
if (count($errors) === 0) {
    $status = 'new';    
    
    $sql = "INSERT INTO support_tickets (user_id, sender_name, sender_email, message, attachment_path, status, created_at) VALUES (?, ?, ?, ?, ?, ?, NOW())";
    
    $stmt = $conn->prepare($sql);

    if ($stmt) {
        
        $param_types = '';
        $param_values = [];

        $param_types .= ($user_id === null) ? 's' : 'i'; 
        $param_values[] = $user_id;

        $param_types .= 'sss';
        $param_values[] = $sender_name;
        $param_values[] = $sender_email;
        $param_values[] = $message;

        $param_types .= 's'; 
        $param_values[] = $attachment_path;

        $param_types .= 's';
        $param_values[] = $status;
        
        $bind_params = array_merge([$param_types], $param_values);
        $bind_params_ref = [];
        foreach ($bind_params as $key => $value) {
            $bind_params_ref[$key] = &$bind_params[$key];
        }
        
        $bind_result = call_user_func_array([$stmt, 'bind_param'], $bind_params_ref);

        if (!$bind_result) {
            $error = "Binding failed: " . $stmt->error;
        } elseif ($stmt->execute()) {
            $stmt->close();
            $conn->close();
            
            http_response_code(200);
            echo json_encode(['success' => true, 'message' => 'Your support ticket has been submitted successfully. We will respond soon to your email!']);
            exit();
        } else {
            $error = $stmt->error;
            $stmt->close();
            $conn->close();
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'Database error during submission: ' . $error]);
            exit();
        }
    } else {
        $conn->close();
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'SQL statement preparation failed.']);
        exit();
    }
} else {
    // This block handles errors from file upload failure (move_uploaded_file fails)
     http_response_code(500);
     echo json_encode(['success' => false, 'message' => 'File upload processing failed.', 'errors' => $errors]);
     exit();
}
?>