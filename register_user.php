<?php
header('Content-Type: application/json');

include "config.php";


function output_error($conn, $message, $field = null) {
    echo json_encode(['success' => false, 'message' => $message, 'field' => $field]);
    if ($conn) $conn->close();
    exit();
}


$role = $_POST['role'] ?? null;
$login_email = trim($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';

if (empty($role) || empty($login_email) || empty($password)) {
    output_error($conn, 'All mandatory fields are required.');
}
if (!filter_var($login_email, FILTER_VALIDATE_EMAIL)) {
    output_error($conn, 'Invalid email format.', 'o_email');
}
if (strlen($password) < 8) {
    output_error($conn, 'Password must be at least 8 characters long.', 'o_password');
}
if ($role !== 'player' && $role !== 'organizer') {
    output_error($conn, 'Invalid user role specified.');
}

$check_email_sql = "SELECT id FROM users WHERE email = ?";
$stmt = $conn->prepare($check_email_sql);
$stmt->bind_param("s", $login_email);
$stmt->execute();
$stmt->store_result();

if ($stmt->num_rows > 0) {
    output_error($conn, 'This email is already registered.', ($role === 'player' ? 'p_email' : 'o_email'));
}
$stmt->close();

$status = ($role === 'organizer') ? 'pending' : 'active';
$hashed_password = password_hash($password, PASSWORD_DEFAULT);

$conn->begin_transaction();

try {
    $insert_user_sql = "INSERT INTO users (email, password_hash, role, status) VALUES (?, ?, ?, ?)";
    $stmt = $conn->prepare($insert_user_sql);
    $stmt->bind_param("ssss", $login_email, $hashed_password, $role, $status);
    $stmt->execute();
    
    $user_id = $conn->insert_id;

    if ($role === 'player') {
        $username = trim($_POST['username'] ?? '');
        $ign = trim($_POST['ign'] ?? '');

        if (empty($username) || empty($ign)) {
            throw new Exception("Player-specific fields are missing.");
        }
        if (strlen($username) < 3) {
            throw new Exception("Username must be at least 3 characters.");
        }

        $check_username_sql = "SELECT user_id FROM players_profile WHERE username = ?";
        $stmt_check = $conn->prepare($check_username_sql);
        $stmt_check->bind_param("s", $username);
        $stmt_check->execute();
        $stmt_check->store_result();
        if ($stmt_check->num_rows > 0) {
            output_error($conn, 'This username is already taken.', 'p_username');
        }
        $stmt_check->close();

        $insert_profile_sql = "INSERT INTO players_profile (user_id, username, ign) VALUES (?, ?, ?)";
        $stmt = $conn->prepare($insert_profile_sql);
        $stmt->bind_param("iss", $user_id, $username, $ign);
        $stmt->execute();

        $success_message = "Player account registered successfully!";

    } elseif ($role === 'organizer') {
        
        $club_name = trim($_POST['club_name'] ?? '');
        $club_email = trim($_POST['club_email'] ?? '');
        $club_president_name = trim($_POST['club_president_name'] ?? '');
        $clg_name = trim($_POST['clg_name'] ?? '');
        $city = trim($_POST['city'] ?? '');
        $state = trim($_POST['state'] ?? '');
        $full_name = trim($_POST['full_name'] ?? '');
        $contact_email = $login_email;

        if (empty($club_name) || empty($full_name) || empty($club_email) || empty($city) || empty($state) || empty($club_president_name) || empty($clg_name)) {
            throw new Exception("One or more required organizer profile fields are missing.");
        }
        if (strlen($club_name) < 3) {
            throw new Exception("Club name must be at least 3 characters.");
        }
        if (!filter_var($club_email, FILTER_VALIDATE_EMAIL)) {
             throw new Exception("Official Club Email is invalid.");
        }

        $insert_profile_sql = "
            INSERT INTO organizer_profiles (
                user_id, club_name, clg_name, club_president_name, club_email, 
                contact_person, contact_email, city, state
            ) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
        ";
        
        $stmt = $conn->prepare($insert_profile_sql);
        
        $stmt->bind_param(
            "issssssss", 
            $user_id, 
            $club_name, 
            $clg_name, 
            $club_president_name, 
            $club_email,         
            $full_name,          
            $contact_email,      
            $city,               
            $state             
        );
        
        $stmt->execute();

        $success_message = "Organizer account successfully submitted for review.";
    }

    $conn->commit();
    $stmt->close();
    $conn->close();
    
    echo json_encode(['success' => true, 'message' => $success_message]);

} catch (Exception $e) {
    $conn->rollback();
    $conn->close();
    
    output_error(null, 'Registration failed due to an error: ' . $e->getMessage());
}
?>