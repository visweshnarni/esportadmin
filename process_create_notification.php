<?php
session_start();
include "config.php";

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'organizer') {
    header('Location: index.php');
    exit();
}

$organizer_id = $_SESSION['user_id'];
$redirect_file = 'organizer_create_notification.php';

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header('Location: ' . $redirect_file);
    exit();
}

$tournament_id = trim($_POST['tournament_id'] ?? '');
$message_text = trim($_POST['message_text'] ?? '');

// Input Validation
if (empty($message_text) || strlen($message_text) > 250) {
    $_SESSION['message'] = ['type' => 'error', 'text' => 'Notification message is invalid or too long (Max 250 characters).'];
    header('Location: ' . $redirect_file);
    exit();
}

$target_user_ids = [];

try {
    // Start Transaction for Atomicity
    $conn->begin_transaction();
    
    // --- STEP 1: Insert the MASTER Notification into `notifications` Table ---
    $insert_master_sql = "INSERT INTO notifications (organizer_id, message, related_tournament_id, target_role, created_at) VALUES (?, ?, ?, 'player', NOW())";
    
    $stmt_master = $conn->prepare($insert_master_sql);
    $related_tournament_id_val = !empty($tournament_id) ? $tournament_id : NULL;
    
    // Bind: i (organizer_id), s (message), i/d (tournament_id)
    if (!empty($tournament_id)) {
        // Use 'i' for integer tournament ID
        $stmt_master->bind_param("isi", $organizer_id, $message_text, $related_tournament_id_val);
    } else {
        // Use 'isd' or similar to handle NULL safely
        $stmt_master->bind_param("isd", $organizer_id, $message_text, $related_tournament_id_val);
    }

    if (!$stmt_master->execute()) {
        throw new Exception("Failed to insert master notification.");
    }
    
    $notification_id = $conn->insert_id;
    $stmt_master->close();

    // --- STEP 2: Determine Target Players ---
    if (!empty($tournament_id)) {
        // Target Registered Players in a specific tournament
        $sql = "
            SELECT DISTINCT u.id AS user_id FROM users u 
            JOIN registered_entries re ON u.id = re.user_id 
            WHERE re.tournament_id = ? AND re.status = 'REGISTERED'
            
            UNION
            
            SELECT DISTINCT u.id AS user_id FROM users u
            JOIN team_members tm ON u.id = tm.user_id
            JOIN registered_entries re ON tm.team_id = re.team_id
            WHERE re.tournament_id = ? AND re.status = 'REGISTERED' AND re.team_id IS NOT NULL
        ";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ii", $tournament_id, $tournament_id);
    } else {
        // Target ALL Players
        $sql = "SELECT id AS user_id FROM users WHERE role = 'player'";
        $stmt = $conn->prepare($sql);
    }

    $stmt->execute();
    $result = $stmt->get_result();
    while($row = $result->fetch_assoc()) {
        $target_user_ids[] = $row['user_id'];
    }
    $stmt->close();
    
    if (empty($target_user_ids)) {
        $conn->rollback(); 
        $_SESSION['message'] = ['type' => 'error', 'text' => 'No target players found for this selection.'];
        header('Location: ' . $redirect_file);
        exit();
    }
    
    // --- STEP 3: Insert Read Statuses into `user_notifications_status` ---
    $insert_status_sql = "INSERT INTO user_notifications_status (user_id, notification_id, is_read) VALUES (?, ?, 0)";
    $stmt_status = $conn->prepare($insert_status_sql);
    $insert_count = 0;

    foreach ($target_user_ids as $user_id) {
        $stmt_status->bind_param("ii", $user_id, $notification_id);
        if ($stmt_status->execute()) {
            $insert_count++;
        }
    }
    
    $stmt_status->close();
    
    // --- STEP 4: Commit Transaction ---
    $conn->commit();
    
    $_SESSION['message'] = ['type' => 'success', 'text' => "Notification sent to **$insert_count** players successfully!"];

} catch (Exception $e) {
    $conn->rollback();
    error_log("Notification Error (Organizer ID $organizer_id): " . $e->getMessage()); 
    $_SESSION['message'] = ['type' => 'error', 'text' => 'Failed to send notification. Transaction rolled back.'];

} finally {
    if (isset($conn)) {
        $conn->close();
    }
    header('Location: ' . $redirect_file);
    exit();
}
?>