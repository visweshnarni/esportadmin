<?php
session_start();
include "../config.php"; 

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: index.php'); 
    exit();
}

$admin_id = $_SESSION['user_id'];
$message = null; 

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['send_notification'])) {
    
    $notif_message = trim($_POST['notif_message']);
    $target_role = $_POST['target_role']; 
    $notif_type = 'admin_broadcast'; 

    if (empty($notif_message) || empty($target_role)) {
        $message = ['type' => 'error', 'text' => 'Message and target role are required.'];
    } else {
        
        $conn->begin_transaction();
        
        try {
            // A. Fetch the User IDs based on the target_role
            $where_clause = "";
            if ($target_role === 'player') {
                $where_clause = " WHERE role = 'player'";
            } elseif ($target_role === 'organizer') {
                $where_clause = " WHERE role = 'organizer'";
            } elseif ($target_role === 'all') {
                $where_clause = " WHERE role IN ('player', 'organizer')"; 
            } else {
                throw new Exception("Invalid target role selected.");
            }

            $sql_users = "SELECT id FROM users" . $where_clause;
            $result_users = $conn->query($sql_users);
            
            if ($result_users->num_rows === 0) {
                throw new Exception("No users found for the selected role.");
            }

            // B. Insert the main notification into the 'notifications' table
            $sql_insert_notif = "INSERT INTO notifications (organizer_id, message, target_role) VALUES (?, ?, ?)"; 
            $stmt_notif = $conn->prepare($sql_insert_notif);
            $stmt_notif->bind_param("iss", $admin_id, $notif_message, $target_role);
            
            if (!$stmt_notif->execute()) {
                throw new Exception("Failed to insert main notification: " . $stmt_notif->error);
            }
            $notification_id = $conn->insert_id;
            $stmt_notif->close();

            // C. Insert status entries into 'user_notifications_status' for each target user
            $sql_insert_status = "INSERT INTO user_notifications_status (user_id, notification_id, is_read) VALUES (?, ?, 0)";
            $stmt_status = $conn->prepare($sql_insert_status);
            $total_users = 0;

            while ($user_row = $result_users->fetch_assoc()) {
                $user_id = $user_row['id'];
                $stmt_status->bind_param("ii", $user_id, $notification_id);
                
                if (!$stmt_status->execute()) {
                    throw new Exception("Failed to insert status for user ID " . $user_id . ": " . $stmt_status->error);
                }
                $total_users++;
            }
            $stmt_status->close();
            
            $conn->commit();
            $message = ['type' => 'success', 'text' => 'Notification successfully sent to ' . $total_users . ' users.'];
            
        } catch (Exception $e) {
            $conn->rollback();
            error_log("Admin Notification Error: " . $e->getMessage());
            $message = ['type' => 'error', 'text' => 'Failed to send notification: ' . htmlspecialchars($e->getMessage())];
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en" class="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin - Send Notification</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css"/>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Inter', sans-serif; }
    </style>
</head>
<body class="bg-gray-900 text-gray-300">

<div class="flex">
    
    <?php include 'admin_sidebar.php'; ?>

    <main class="flex-1 ml-64 p-6 lg:p-8 bg-gray-900/95">
        
        <div class="w-full max-w-4xl bg-gray-800 p-6 rounded-xl shadow-lg border border-gray-700/60">
            <h1 class="text-2xl font-bold mb-6 text-white border-b border-gray-700 pb-3">Send Global Notification 📣</h1>
            
            <?php if ($message): ?>
                <div class="p-4 mb-4 rounded-lg 
                    <?php echo $message['type'] === 'success' ? 'bg-green-800/50 text-green-400 border border-green-700' : 'bg-red-800/50 text-red-400 border border-red-700'; ?> 
                    font-medium">
                    <?php echo htmlspecialchars($message['text']); ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="admin_send_notifications.php">
                
                <div class="mb-4">
                    <label for="notif_message" class="block text-sm font-medium text-gray-300 mb-2">Notification Message</label>
                    <textarea name="notif_message" id="notif_message" rows="4" required 
                        class="w-full bg-gray-700 text-white border border-gray-600 rounded-lg shadow-sm focus:border-cyan-500 focus:ring-cyan-500 p-3" 
                        placeholder="Enter your broadcast message here..."></textarea>
                </div>

                <div class="mb-6">
                    <label for="target_role" class="block text-sm font-medium text-gray-300 mb-2">Target Audience</label>
                    <select name="target_role" id="target_role" required 
                        class="w-full bg-gray-700 text-white border border-gray-600 rounded-lg shadow-sm focus:border-cyan-500 focus:ring-cyan-500 p-3">
                        <option value="" class="text-gray-400">-- Select Role --</option>
                        <option value="player">Players Only</option>
                        <option value="organizer">Club Organizers Only</option>
                        <option value="all">Players & Organizers (All Users)</option>
                    </select>
                </div>

                <button type="submit" name="send_notification" 
                    class="w-full py-2 px-4 border border-transparent rounded-lg shadow-sm text-base font-medium text-white bg-cyan-600 hover:bg-cyan-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-cyan-500 transition-colors">
                    <i class="fas fa-paper-plane mr-2"></i> Send Notification
                </button>
            </form>
        </div>
    </main>
</div>

</body>
</html>