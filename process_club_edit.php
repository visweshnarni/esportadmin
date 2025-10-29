<?php
session_start();

include "config.php";


if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: organizer_dashboard.php?message=Invalid request method.&status=error');
    exit;
}

$organizer_id = $_POST['organizer_id'] ?? null;
$club_name = $_POST['club_name'] ?? null;

$city = $_POST['city'] ?? null;
$state = $_POST['state'] ?? null;

$description = $_POST['description'] ?? '';
$existing_logo_url = $_POST['existing_logo_url'] ?? 'https://placehold.co/100x100?text=C';
$upi_id = $_POST['upi_id'] ?? null;
$contact_phone = $_POST['contact_phone'] ?? ''; 

$social_media_url = $_POST['social_media_url'] ?? '';

if (!$organizer_id || !$club_name || !$city || !$state || !$upi_id) {
    header('Location: organizer_dashboard.php?message=All required fields (Club Name, City, State, UPI ID) must be filled.&status=error');
    exit;
}

$new_logo_path = $existing_logo_url;

if (isset($_FILES['club_logo_file']) && $_FILES['club_logo_file']['error'] === UPLOAD_ERR_OK) {
    
    $file_tmp = $_FILES['club_logo_file']['tmp_name'];
    $file_name = $_FILES['club_logo_file']['name'];
    $file_size = $_FILES['club_logo_file']['size'];
    $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));

    $allowed_extensions = array("jpg", "jpeg", "png", "gif");
    $max_file_size = 2097152;

    if (!in_array($file_ext, $allowed_extensions)) {
        $message = "Error: Only JPG, JPEG, PNG, and GIF files are allowed for logo upload.";
        $status = "error";
        $conn->close();
        header("Location: organizer_dashboard.php?message=" . urlencode($message) . "&status=" . urlencode($status));
        exit;
    }
    if ($file_size > $max_file_size) {
        $message = "Error: File size must be less than 2MB.";
        $status = "error";
        $conn->close();
        header("Location: organizer_dashboard.php?message=" . urlencode($message) . "&status=" . urlencode($status));
        exit;
    }

    $upload_dir = 'uploads/logos/'; 
    if (!is_dir($upload_dir)) {
        mkdir($upload_dir, 0777, true); 
    }
    
    $unique_filename = $organizer_id . '_' . time() . '.' . $file_ext;
    $upload_path = $upload_dir . $unique_filename;

    if (move_uploaded_file($file_tmp, $upload_path)) {
        $new_logo_path = $upload_path;
    } else {
        $message = "Error uploading file to server. Please check file permissions.";
        $status = "error";
        $conn->close();
        header("Location: organizer_dashboard.php?message=" . urlencode($message) . "&status=" . urlencode($status));
        exit;
    }
}

$sql = "UPDATE organizer_profiles 
        SET 
            club_name = ?, 
            city = ?, 
            state = ?, 
            description = ?, 
            club_logo_url = ?, 
            upi_id = ?, 
            contact_phone = ?,
            social_media_url = ?
        WHERE user_id = ?";

$stmt = $conn->prepare($sql);

$stmt->bind_param(
    "ssssssssi", 
    $club_name, 
    $city,         
    $state,        
    $description, 
    $new_logo_path, 
    $upi_id, 
    $contact_phone,
    $social_media_url, 
    $organizer_id
);

if ($stmt->execute()) {
    $message = "Club profile updated successfully!";
    $status = "success";
} else {
    $message = "Error updating profile: " . $conn->error;
    $status = "error";
}

$stmt->close();
$conn->close();

header("Location: organizer_dashboard.php?message=" . urlencode($message) . "&status=" . urlencode($status));
exit;
?>