<?php
session_start();
include "../config.php";

// --- 1. Security Check ---
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: admin_login.php'); 
    exit();
}


$status_message = '';
$status_type = ''; // 'success' or 'error'

// --- 3. Handle Form Submission (POST Request) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['tournament_id'], $_POST['new_status'])) {
    $tournament_id = (int)$_POST['tournament_id'];
    $new_status = $_POST['new_status'];
    $admin_comment = trim($_POST['admin_comment']); // Log the reason for the change

    // Basic Validation of Status
    $allowed_statuses = ['Pending', 'Open', 'In Progress', 'Completed', 'Cancelled'];
    if (!in_array($new_status, $allowed_statuses)) {
        $status_message = "Invalid status selected.";
        $status_type = 'error';
    } elseif ($tournament_id <= 0) {
        $status_message = "Invalid Tournament ID.";
        $status_type = 'error';
    } else {
        // Prepare the Update Query
        $stmt = $conn->prepare("UPDATE tournaments SET status = ? WHERE tournament_id = ?");
        $stmt->bind_param("si", $new_status, $tournament_id);
        
        if ($stmt->execute()) {
            // Optional: Log the action in a separate admin_logs table
            // For now, we'll just show the success message
            $status_message = "Tournament ID **{$tournament_id}** status successfully changed to **{$new_status}**.";
            $status_type = 'success';
        } else {
            $status_message = "Database error: Could not update status.";
            $status_type = 'error';
        }
        $stmt->close();
    }
}

// Fetch pending organizer count for sidebar
$pending_sql = "SELECT COUNT(id) AS pending_organizers FROM users WHERE role = 'organizer' AND status = 'pending'";
$pending_result = $conn->query($pending_sql);
$pending_organizers_count = $pending_result ? $pending_result->fetch_assoc()['pending_organizers'] : 0;
$stats = ['pending_organizers' => $pending_organizers_count];

// Helper function for UI messages
function get_alert_classes($type) {
    return $type === 'success' 
        ? 'bg-green-700 text-white' 
        : 'bg-red-700 text-white';
}
?>
<!DOCTYPE html>
<html lang="en" class="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Force Change Status - Admin Panel</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css"/>
    <style> 
        body { font-family: 'Inter', sans-serif; }
    </style>
</head>
<body class="bg-gray-900 text-gray-300">

<div class="flex">
    <?php include 'admin_sidebar.php'; ?>

    <main class="flex-1 p-6 lg:p-8 bg-gray-900/95">
        <div class="max-w-4xl mx-auto">
            <h1 class="text-3xl font-extrabold text-white mb-6 border-b border-gray-700 pb-3">
                <i class="fas fa-edit text-red-500 mr-2"></i> Force Change Tournament Status
            </h1>

            <?php if ($status_message): ?>
                <div class="p-4 mb-6 rounded-lg shadow-md <?php echo get_alert_classes($status_type); ?>">
                    <p class="font-medium"><?php echo $status_message; ?></p>
                </div>
            <?php endif; ?>

            <div class="p-6 mb-6 rounded-xl bg-yellow-900/40 border border-yellow-500 text-yellow-300 shadow-lg">
                <h2 class="text-xl font-bold mb-2"><i class="fas fa-exclamation-triangle mr-2"></i> Caution: Admin Override</h2>
                <p>This action bypasses the normal system workflow. Use this feature only when the automated system fails or requires correction. Changes are immediate.</p>
            </div>

            <div class="bg-gray-800 p-8 rounded-xl shadow-xl border border-gray-700/60">
                <form method="POST" action="admin_force_change_status.php" onsubmit="return confirm('WARNING: Are you sure you want to FORCE this status change?');">
                    
                    <div class="mb-6">
                        <label for="tournament_id" class="block text-sm font-medium text-gray-400 mb-2">Tournament ID</label>
                        <input type="number" name="tournament_id" id="tournament_id" required 
                            class="w-full p-3 bg-gray-700 border border-gray-600 rounded-lg text-white placeholder-gray-500 focus:ring-red-500 focus:border-red-500"
                            placeholder="e.g., 101" min="1"
                            value="<?php echo isset($_GET['id']) ? (int)$_GET['id'] : ''; ?>">
                    </div>

                    <div class="mb-6">
                        <label for="new_status" class="block text-sm font-medium text-gray-400 mb-2">New Status</label>
                        <select name="new_status" id="new_status" required
                            class="w-full p-3 bg-gray-700 border border-gray-600 rounded-lg text-white focus:ring-red-500 focus:border-red-500">
                            <option value="">-- Select New Status --</option>
                            <option value="Pending">Pending (Not yet started)</option>
                            <option value="Open">Open (Registration is live)</option>
                            <option value="In Progress">In Progress (Tournament is running)</option>
                            <option value="Completed">Completed (Final results posted)</option>
                            <option value="Cancelled">Cancelled (Permanently closed)</option>
                        </select>
                    </div>

                    <div class="mb-6">
                        <label for="admin_comment" class="block text-sm font-medium text-gray-400 mb-2">Reason for Change (Required)</label>
                        <textarea name="admin_comment" id="admin_comment" rows="3" required
                            class="w-full p-3 bg-gray-700 border border-gray-600 rounded-lg text-white placeholder-gray-500 focus:ring-red-500 focus:border-red-500"
                            placeholder="e.g., Registration deadline passed, but automated cron job failed."></textarea>
                    </div>

                    <button type="submit" 
                        class="w-full bg-red-600 text-white font-bold py-3 px-4 rounded-lg hover:bg-red-700 transition-colors shadow-lg shadow-red-500/50">
                        <i class="fas fa-hammer mr-2"></i> Execute Force Status Change
                    </button>
                </form>
            </div>
        </div>
    </main>
</div>
<?php $conn->close(); ?>
</body>
</html>