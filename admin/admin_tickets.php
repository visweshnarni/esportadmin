<?php
session_start();
include "../config.php"; // Database connection file

// Security check: Ensure admin is logged in
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../index.php'); // Redirect to login page
    exit();
}

// ----------------------------------------------------
// 1. Data Fetching Logic
// ----------------------------------------------------

$tickets = [];

// Select all tickets, ordered by creation date (newest first)
$sql = "SELECT id, sender_name, sender_email, message, attachment_path, status, created_at 
        FROM support_tickets 
        ORDER BY created_at DESC";

$result = $conn->query($sql);

if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $tickets[] = $row;
    }
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="en" class="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Panel | Support Tickets</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css"/>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Inter', sans-serif; }
    </style>
</head>
<body class="bg-gray-1000 text-gray-300 flex h-screen">

    <?php include 'admin_sidebar.php'; ?>
    
    <main class="flex-1 ml-[260px] p-8 overflow-y-auto">

        <div class="w-full bg-gray-800 p-6 rounded-xl shadow-2xl border border-gray-700/60">
            <h1 class="text-3xl font-bold mb-6 text-white border-b border-gray-700 pb-3 flex items-center">
                <i class="fas fa-envelope-open-text text-cyan-400 mr-3"></i> Customer Support Tickets
            </h1>
            
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-700 table-fixed">
                    <thead class="bg-gray-700">
                        <tr>
                            <th class="w-[5%] px-6 py-3 text-left text-xs font-semibold text-gray-200 uppercase tracking-wider">ID</th>
                            <th class="w-[10%] px-6 py-3 text-left text-xs font-semibold text-gray-200 uppercase tracking-wider">Status</th>
                            <th class="w-[12%] px-6 py-3 text-left text-xs font-semibold text-gray-200 uppercase tracking-wider">Sender Name</th>
                            <th class="w-[18%] px-6 py-3 text-left text-xs font-semibold text-gray-200 uppercase tracking-wider">Email</th>
                            <th class="w-[25%] px-6 py-3 text-left text-xs font-semibold text-gray-200 uppercase tracking-wider">Message Snippet</th>
                            <th class="w-[10%] px-6 py-3 text-left text-xs font-semibold text-gray-200 uppercase tracking-wider">Attachment</th>
                            <th class="w-[10%] px-6 py-3 text-left text-xs font-semibold text-gray-200 uppercase tracking-wider">Received At</th>
                            <th class="w-[10%] px-6 py-3 text-left text-xs font-semibold text-gray-200 uppercase tracking-wider">Action</th>
                        </tr>
                    </thead>
                    <tbody class="bg-gray-800 divide-y divide-gray-700">
                        <?php if (count($tickets) > 0): ?>
                            <?php foreach ($tickets as $ticket): ?>
                            <tr class="<?php echo ($ticket['status'] == 'new') ? 'bg-red-900/10 hover:bg-red-900/30' : 'hover:bg-gray-700/50'; ?> transition-colors duration-150">
                                
                                <td class="px-6 py-4 text-sm font-medium text-white overflow-hidden text-ellipsis whitespace-nowrap">#<?php echo htmlspecialchars($ticket['id']); ?></td>
                                
                                <td class="px-6 py-4">
                                    <span class="px-3 py-1 inline-flex text-xs leading-5 font-semibold rounded-full shadow-md 
                                        <?php 
                                            // Status badge color logic (Dark Theme friendly colors)
                                            if ($ticket['status'] == 'new') echo 'bg-red-600 text-white';        // Urgent: Red
                                            else if ($ticket['status'] == 'open') echo 'bg-blue-600 text-white';    // Open: Blue
                                            else if ($ticket['status'] == 'closed') echo 'bg-green-600 text-white';  // Closed: Green
                                            else echo 'bg-gray-600 text-white';
                                        ?>">
                                        <?php echo htmlspecialchars(ucfirst($ticket['status'])); ?>
                                    </span>
                                </td>
                                
                                <td class="px-6 py-4 text-sm text-gray-300 overflow-hidden text-ellipsis whitespace-nowrap" title="<?php echo htmlspecialchars($ticket['sender_name']); ?>"><?php echo htmlspecialchars($ticket['sender_name']); ?></td>
                                <td class="px-6 py-4 text-sm text-gray-400 overflow-hidden text-ellipsis whitespace-nowrap" title="<?php echo htmlspecialchars($ticket['sender_email']); ?>"><?php echo htmlspecialchars($ticket['sender_email']); ?></td>
                                
                                <td class="px-6 py-4 text-sm text-gray-400 overflow-hidden truncate" title="<?php echo htmlspecialchars($ticket['message']); ?>">
                                    <?php echo htmlspecialchars(substr($ticket['message'], 0, 80)) . (strlen($ticket['message']) > 80 ? '...' : ''); ?>
                                </td>
                                
                                <td class="px-6 py-4 text-sm text-gray-400 overflow-hidden text-ellipsis whitespace-nowrap">
                                    <?php if ($ticket['attachment_path']): ?>
                                        <a href="<?php echo htmlspecialchars($ticket['attachment_path']); ?>" target="_blank" class="text-cyan-500 hover:text-cyan-400 font-medium hover:underline">
                                            <i class="fas fa-image mr-1"></i> View
                                        </a>
                                    <?php else: ?>
                                        N/A
                                    <?php endif; ?>
                                </td>
                                
                                <td class="px-6 py-4 text-sm text-gray-400 whitespace-nowrap"><?php echo date('M d, Y H:i', strtotime($ticket['created_at'])); ?></td>
                                
                                <td class="px-6 py-4 text-right text-sm font-medium">
                                    <a href="view_ticket.php?id=<?php echo $ticket['id']; ?>" class="text-cyan-500 hover:text-cyan-400 font-semibold hover:underline">
                                        View Details <i class="fas fa-arrow-right ml-1 text-xs"></i>
                                    </a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="8" class="px-6 py-4 text-center text-lg font-medium text-gray-500">
                                    🎉 All tickets are closed! No pending support requests found.
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>
</div>

</body>
</html>