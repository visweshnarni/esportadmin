<?php
session_start();
header('Content-Type: text/html; charset=utf-8');

include "config.php";


$organizer_id = $_SESSION['user_id'] ?? 1; 

// 1. Get Input Data and Setup
$tournament_id = $_POST['tournament_id'] ?? null;
$action = $_POST['action'] ?? 'upload'; // 'upload' or 'remove_banner'

// Setup directory details
$upload_dir = 'uploads/banners/'; // Server directory to store banners (Relative path from this script)
$base_path = __DIR__ . '/'; // Current directory path for file operations

$message = '';
$status = 'error';

// Basic ID validation
if (empty($tournament_id) || !is_numeric($tournament_id)) {
    header('Location: manage_tournaments.php?message=Invalid tournament ID provided.&status=error');
    exit;
}

// 2. Fetch Current Banner URL and check Ownership (Security)
$check_owner_stmt = $conn->prepare("SELECT tournament_banner_url FROM tournaments WHERE tournament_id = ? AND organizer_user_id = ?");
$check_owner_stmt->bind_param("ii", $tournament_id, $organizer_id);
$check_owner_stmt->execute();
$owner_result = $check_owner_stmt->get_result();
$current_data = $owner_result->fetch_assoc();
$check_owner_stmt->close();

if (!$current_data) {
    header('Location: manage_tournaments.php?message=Tournament not found or you do not have permission to edit it.&status=error');
    exit;
}

$current_banner_path_db = $current_data['tournament_banner_url'];
$redirect_url = 'edit_tournament.php?id=' . $tournament_id;

// -----------------------------------------------------------
// A. HANDLE BANNER REMOVAL
// -----------------------------------------------------------
if ($action === 'remove_banner') {
    // 1. Delete the file from the server
    // Check if the current URL is a custom file (not a placeholder/default image)
    if (!empty($current_banner_path_db) && strpos($current_banner_path_db, 'placehold.co') === false) {
        $file_path = $base_path . $current_banner_path_db;
        if (file_exists($file_path)) {
            if (unlink($file_path)) {
                $message = "File deleted from server. ";
            } else {
                $message = "Warning: Could not delete old file from server. ";
            }
        }
    }
    
    // 2. Update the database record to NULL
    $update_stmt = $conn->prepare("UPDATE tournaments SET tournament_banner_url = NULL WHERE tournament_id = ?");
    $update_stmt->bind_param("i", $tournament_id);

    if ($update_stmt->execute()) {
        $message .= "Tournament banner successfully removed.";
        $status = "success";
    } else {
        $message = "Error removing banner from database: " . $conn->error;
    }
    $update_stmt->close();
} 
// -----------------------------------------------------------
// B. HANDLE BANNER UPLOAD/UPDATE
// -----------------------------------------------------------
elseif ($action === 'upload') {
    if (!isset($_FILES['tournament_banner']) || $_FILES['tournament_banner']['error'] !== UPLOAD_ERR_OK) {
        $message = "No new file selected or upload error occurred. Please select an image.";
    } else {
        $file = $_FILES['tournament_banner'];
        $allowed_types = ['image/jpeg', 'image/png', 'image/gif'];
        $max_size = 5 * 1024 * 1024; // 5MB limit

        // File type and size validation
        if (!in_array($file['type'], $allowed_types) || $file['size'] > $max_size) {
            $message = "Invalid file type or size. Max 5MB, JPG/PNG/GIF only.";
        } else {
            // Generate unique file name and paths
            $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
            $new_file_name = uniqid('banner_') . '.' . $extension;
            $new_banner_url = $upload_dir . $new_file_name; // Relative path for DB
            $target_path = $base_path . $new_banner_url; // Absolute path for file system

            // Ensure the upload directory exists
            if (!is_dir($base_path . $upload_dir)) {
                // The 0777 permission is crucial for PHP to be able to create the directory
                mkdir($base_path . $upload_dir, 0777, true); 
            }

            // Move the uploaded file
            if (move_uploaded_file($file['tmp_name'], $target_path)) {
                
                // 1. Delete old file from server (cleanup)
                if (!empty($current_banner_path_db) && strpos($current_banner_path_db, 'placehold.co') === false) {
                    $old_file_path = $base_path . $current_banner_path_db;
                    if (file_exists($old_file_path)) {
                        unlink($old_file_path); 
                    }
                }

                // 2. Update the database with the new URL
                $update_stmt = $conn->prepare("UPDATE tournaments SET tournament_banner_url = ? WHERE tournament_id = ?");
                $update_stmt->bind_param("si", $new_banner_url, $tournament_id);

                if ($update_stmt->execute()) {
                    $message = "Tournament banner successfully updated! 🖼️";
                    $status = "success";
                } else {
                    // If DB update fails, delete the newly uploaded file too
                    unlink($target_path); 
                    $message = "Error updating banner in database.";
                }
                $update_stmt->close();

            } else {
                $message = "Error moving uploaded file. Check server permissions (0777 on 'uploads/banners' directory).";
            }
        }
    }
}
// -----------------------------------------------------------
// C. REDIRECT
// -----------------------------------------------------------
$conn->close();

// Redirect back to the edit page with a status message
header('Location: ' . $redirect_url . '&message=' . urlencode($message) . '&status=' . $status);
exit;
?>