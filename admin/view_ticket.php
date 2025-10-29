<?php
session_start();
include "../config.php"; // Database connection file

// Security check: Ensure admin is logged in
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../index.php'); 
    exit();
}

// ----------------------------------------------------
// 1. Fetch Ticket Details
// ----------------------------------------------------

$ticket_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$ticket = null;

if ($ticket_id > 0) {
    // Prepare the SQL statement to prevent SQL injection
    $stmt = $conn->prepare("SELECT id, sender_name, sender_email, message, attachment_path, status, created_at FROM support_tickets WHERE id = ?");
    $stmt->bind_param("i", $ticket_id);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result && $result->num_rows === 1) {
        $ticket = $result->fetch_assoc();
    }
    $stmt->close();
}

// Check if ticket exists
if (!$ticket) {
    // Redirect back to ticket list or show a 404 message
    header('Location: admin_tickets.php'); 
    exit();
}

// ----------------------------------------------------
// 2. Handle Status Update Form Submission
// ----------------------------------------------------

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    $new_status = $_POST['new_status'] ?? $ticket['status'];

    if (in_array($new_status, ['new', 'open', 'closed'])) { // Validate status
        $update_stmt = $conn->prepare("UPDATE support_tickets SET status = ? WHERE id = ?");
        $update_stmt->bind_param("si", $new_status, $ticket_id);
        
        if ($update_stmt->execute()) {
            // Success: Update the ticket array for display and refresh the page
            $ticket['status'] = $new_status;
            $success_message = "Ticket #{$ticket_id} status updated to " . ucfirst($new_status) . ".";
        } else {
            $error_message = "Error updating ticket status: " . $conn->error;
        }
        $update_stmt->close();
    } else {
        $error_message = "Invalid status selected.";
    }
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="en" class="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Ticket #<?php echo $ticket_id; ?> | Admin Panel</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css"/>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Inter', sans-serif; }
    </style>
</head>
<body class="bg-gray-900 text-gray-300 flex h-screen">

    <?php include 'admin_sidebar.php'; ?>
    
    <main class="flex-1 ml-[260px] p-8 overflow-y-auto">

        <a href="admin_tickets.php" class="text-cyan-400 hover:text-cyan-300 mb-4 inline-flex items-center transition-colors">
            <i class="fas fa-arrow-left mr-2"></i> Back to All Tickets
        </a>

        <div class="w-full bg-gray-800 p-8 mt-4 rounded-xl shadow-2xl border border-gray-700/60">
            
            <header class="border-b border-gray-700 pb-4 mb-6 flex justify-between items-center">
                <h1 class="text-3xl font-bold text-white flex items-center">
                    <i class="fas fa-ticket-alt text-cyan-400 mr-3"></i> Ticket #<?php echo htmlspecialchars($ticket['id']); ?>
                </h1>
                
                <span class="px-4 py-2 inline-flex text-lg leading-5 font-semibold rounded-lg shadow-md 
                    <?php 
                        if ($ticket['status'] == 'new') echo 'bg-red-600 text-white';
                        else if ($ticket['status'] == 'open') echo 'bg-blue-600 text-white';
                        else if ($ticket['status'] == 'closed') echo 'bg-green-600 text-white';
                        else echo 'bg-gray-600 text-white';
                    ?>">
                    Status: <?php echo htmlspecialchars(ucfirst($ticket['status'])); ?>
                </span>
            </header>
            
            <?php if (isset($success_message)): ?>
                <div class="bg-green-900/50 text-green-300 p-4 rounded-lg mb-4 border border-green-600">
                    <i class="fas fa-check-circle mr-2"></i> <?php echo $success_message; ?>
                </div>
            <?php elseif (isset($error_message)): ?>
                <div class="bg-red-900/50 text-red-300 p-4 rounded-lg mb-4 border border-red-600">
                    <i class="fas fa-times-circle mr-2"></i> <?php echo $error_message; ?>
                </div>
            <?php endif; ?>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
                <div class="bg-gray-700/50 p-4 rounded-lg border border-gray-600 col-span-1">
                    <h2 class="text-xl font-semibold text-white mb-3 border-b border-gray-600 pb-2"><i class="fas fa-user-circle mr-2 text-cyan-400"></i> Sender Info</h2>
                    <p class="text-sm mb-2"><strong class="text-gray-400">Name:</strong> <?php echo htmlspecialchars($ticket['sender_name']); ?></p>
                    <p class="text-sm"><strong class="text-gray-400">Email:</strong> <a href="mailto:<?php echo htmlspecialchars($ticket['sender_email']); ?>" class="text-cyan-400 hover:underline"><?php echo htmlspecialchars($ticket['sender_email']); ?></a></p>
                </div>

                <div class="bg-gray-700/50 p-4 rounded-lg border border-gray-600 col-span-1">
                    <h2 class="text-xl font-semibold text-white mb-3 border-b border-gray-600 pb-2"><i class="fas fa-clock mr-2 text-cyan-400"></i> Metadata</h2>
                    <p class="text-sm mb-2"><strong class="text-gray-400">Received:</strong> <?php echo date('M d, Y', strtotime($ticket['created_at'])); ?></p>
                    <p class="text-sm"><strong class="text-gray-400">Time:</strong> <?php echo date('H:i:s', strtotime($ticket['created_at'])); ?></p>
                </div>
                
                <div class="bg-gray-700/50 p-4 rounded-lg border border-gray-600 col-span-1">
                    <h2 class="text-xl font-semibold text-white mb-3 border-b border-gray-600 pb-2"><i class="fas fa-paperclip mr-2 text-cyan-400"></i> Attachment</h2>
                    <?php if ($ticket['attachment_path']): ?>
                        <a href="<?php echo htmlspecialchars($ticket['attachment_path']); ?>" target="_blank" class="text-green-500 hover:text-green-400 font-semibold text-sm inline-flex items-center">
                            <i class="fas fa-file-image mr-1"></i> View Attached File
                        </a>
                    <?php else: ?>
                        <p class="text-sm text-gray-500">No attachment provided.</p>
                    <?php endif; ?>
                </div>
            </div>

            <div class="bg-gray-700 p-6 rounded-lg border border-gray-600 mb-8">
                <h2 class="text-2xl font-semibold text-white mb-4"><i class="fas fa-comment-dots mr-2 text-cyan-400"></i> Message</h2>
                <div class="p-4 bg-gray-800 rounded-md text-gray-300 whitespace-pre-wrap">
                    <?php echo htmlspecialchars($ticket['message']); ?>
                </div>
            </div>

            <div class="bg-gray-700/50 p-6 rounded-lg border border-gray-600">
                <h2 class="text-2xl font-semibold text-white mb-4"><i class="fas fa-edit mr-2 text-cyan-400"></i> Update Ticket Status</h2>
                <form method="POST" action="view_ticket.php?id=<?php echo $ticket_id; ?>" class="flex flex-col md:flex-row gap-4 items-end">
                    
                    <div class="flex-grow w-full md:w-auto">
                        <label for="new_status" class="block text-sm font-medium text-gray-400 mb-1">Select New Status</label>
                        <select name="new_status" id="new_status" required class="w-full p-2 border border-gray-600 bg-gray-900 text-white rounded-lg focus:ring-cyan-500 focus:border-cyan-500 transition-colors">
                            <option value="new" <?php echo ($ticket['status'] == 'new') ? 'selected' : ''; ?>>New</option>
                            <option value="open" <?php echo ($ticket['status'] == 'open') ? 'selected' : ''; ?>>Open</option>
                            <option value="closed" <?php echo ($ticket['status'] == 'closed') ? 'selected' : ''; ?>>Closed</option>
                        </select>
                    </div>

                    <button type="submit" name="update_status" class="w-full md:w-auto px-6 py-2 bg-cyan-600 text-white font-semibold rounded-lg shadow-md hover:bg-cyan-700 transition-colors focus:outline-none focus:ring-2 focus:ring-cyan-500 focus:ring-offset-2 focus:ring-offset-gray-800">
                        <i class="fas fa-save mr-2"></i> Save Status
                    </button>
                </form>
            </div>
        </div>
    </main>
</div>

</body>
</html>