<?php
session_start();
header('Content-Type: application/json');

function send_response($success, $message, $redirect = null) {
    $response = ['success' => $success, 'message' => $message];
    if ($redirect) {
        $response['redirect'] = $redirect;
    }
    echo json_encode($response);
    exit();
}

include "config.php";

$login_input = isset($_POST['login_input']) ? $_POST['login_input'] : '';
$password = isset($_POST['password']) ? $_POST['password'] : '';
$role_check = isset($_POST['role_check']) ? $_POST['role_check'] : '';

if (empty($login_input) || empty($password) || empty($role_check)) {
    send_response(false, 'Please fill in all fields.');
}

$stmt = null;
$sql = '';

// --- PLAYER LOGIN (Email OR Username via JOIN) ---
if ($role_check === 'player') {
    // Correct SQL with JOIN for player_profiles
    $sql = "
        SELECT u.id, u.password_hash, u.role, u.status 
        FROM users u
        LEFT JOIN players_profile pp ON u.id = pp.user_id
        WHERE u.role = 'player' 
        AND (u.email = ? OR pp.username = ?)
    ";
    
    // FIX 1: Must prepare before checking for failure
    $stmt = $conn->prepare($sql); 
    
    // FIX 2: Check for prepare failure
    if ($stmt === false) {
        error_log("Player SQL Prepare Error: " . $conn->error);
        send_response(false, 'Internal server error (P-Prep).');
    }
    
    // BINDING is correct for the two placeholders (email OR username)
    $stmt->bind_param("ss", $login_input, $login_input); 

// --- ORGANIZER LOGIN (Email Only) ---
} elseif ($role_check === 'organizer') {
    // FIX: Simplified query. Organizers MUST log in with email from 'users' table.
    $sql = "SELECT id, password_hash, role, status FROM users WHERE email = ? AND role = 'organizer'"; 
    
    // FIX 3: Must prepare the statement
    $stmt = $conn->prepare($sql);

    // FIX 4: Check for prepare failure
    if ($stmt === false) {
        error_log("Organizer SQL Prepare Error: " . $conn->error);
        send_response(false, 'Internal server error (O-Prep).');
    }
    
    // BINDING is correct for one placeholder ('s')
    $stmt->bind_param("s", $login_input);
} else {
    send_response(false, 'Invalid role specified.');
}

if (!$stmt->execute()) {
    error_log("SQL Execute Error: " . $stmt->error);
    send_response(false, 'An internal server error occurred.');
}

$result = $stmt->get_result();

if ($result->num_rows === 0) {
    $stmt->close();
    $conn->close();
    send_response(false, 'Invalid credentials or account not found.');
}

$user = $result->fetch_assoc();
$stmt->close();
$conn->close();

// --- Password Verification and Status Check ---
if (password_verify($password, $user['password_hash'])) {
    
    if ($user['status'] === 'pending') {
        send_response(false, 'Your organizer request is still pending admin approval.');
    }

    if ($user['status'] === 'rejected') {
        send_response(false, 'Your account is rejected. Please contact support.');
    }

    $_SESSION['user_id'] = $user['id'];
    $_SESSION['role'] = $user['role'];

    $dashboard_url = ($user['role'] === 'player') ? 'player_dashboard.php' : 'organizer_dashboard.php';

    send_response(true, 'Login successful!', $dashboard_url);
} else {
    send_response(false, 'Invalid credentials or account not found.');
}
?>