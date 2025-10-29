<?php
session_start();
include "config.php"; // Assumes this establishes $conn

// Security Check: Only allow Organizers
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'organizer') {
    header('Location: index.php');
    exit();
}

$organizer_id = $_SESSION['user_id'];

// Fetch Tournaments organized by this organizer for the dropdown
$tournaments = [];
// 💡 Connection should be open here
if (isset($conn)) {
    $tournaments_sql = "SELECT tournament_id, tournament_name FROM tournaments WHERE organizer_user_id = ?";
    $stmt = $conn->prepare($tournaments_sql);
    
    if ($stmt) {
        $stmt->bind_param("i", $organizer_id);
        $stmt->execute();
        $result = $stmt->get_result();
        while($row = $result->fetch_assoc()) {
            $tournaments[] = $row;
        }
        $stmt->close();
    }
}

// Session message handling remains the same
$message = $_SESSION['message'] ?? null;
unset($_SESSION['message']);
?>

<!DOCTYPE html>
<html lang="en" class="dark">
<head>
    <meta charset="UTF-8">
    <title>Create Notification</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css"/>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    
    <style>
        body { font-family: 'Inter', sans-serif; scrollbar-width: thin; scrollbar-color: #4b5563 #1f2937; }
        ::-webkit-scrollbar { width: 8px; }
        ::-webkit-scrollbar-track { background: #111827; }
        ::-webkit-scrollbar-thumb { background: #4b5563; border-radius: 10px; }
        .sidebar { transition: all 0.3s ease-in-out; }
        .main-content { transition: all 0.3s ease-in-out; }
        .sidebar.collapsed { min-width: 80px; }
        .sidebar.collapsed .sidebar-link-text, .sidebar.collapsed #logo-text { opacity: 0; pointer-events: none; }
    </style>
</head>
<body class="bg-gray-900 text-gray-300">

<div class="flex">
    
    <?php include 'sidebar_menu.php'; ?>
    
    <main id="main-content" class="flex-1 p-6 lg:p-8 bg-gray-900/95">
        <div class="max-w-xl mx-auto bg-gray-800 p-6 rounded-lg shadow-xl border border-cyan-500/50">
            <h2 class="text-3xl font-bold text-white mb-6 border-b border-gray-700 pb-3 flex items-center">
                <i class="fas fa-bell mr-3 text-cyan-400"></i> Create Player Notification
            </h2>

            <?php if ($message): ?>
                <div class="p-4 mb-4 rounded-lg <?php echo $message['type'] === 'success' ? 'bg-green-600/30 text-green-400' : 'bg-red-600/30 text-red-400'; ?>">
                    <?php echo htmlspecialchars($message['text']); ?>
                </div>
            <?php endif; ?>

            <form action="process_create_notification.php" method="POST">
                
                <div class="mb-4">
                    <label for="tournament_id" class="block text-gray-400 mb-2">Target Tournament (Optional)</label>
                    <select name="tournament_id" id="tournament_id" class="w-full bg-gray-700 text-white border border-gray-600 rounded-lg px-3 py-2 focus:outline-none focus:ring-2 focus:ring-cyan-500">
                        <option value="">-- All Players (General Announcement) --</option>
                        <?php foreach ($tournaments as $t): ?>
                            <option value="<?php echo $t['tournament_id']; ?>">
                                <?php echo htmlspecialchars($t['tournament_name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <p class="text-xs text-gray-500 mt-1">
                        If a Tournament is selected, the notification will only be sent to its registered players.
                    </p>
                </div>
                
                <div class="mb-6">
                    <label for="message_text" class="block text-gray-400 mb-2">Notification Message</label>
                    <textarea name="message_text" id="message_text" rows="4" required maxlength="250" class="w-full bg-gray-700 text-white border border-gray-600 rounded-lg px-3 py-2 focus:outline-none focus:ring-2 focus:ring-cyan-500" placeholder="Schedule changed for Group A..."></textarea>
                    <p class="text-sm text-gray-500 mt-1">Max 250 characters.</p>
                </div>

                <div class="flex justify-end">
                    <button type="submit" class="bg-cyan-500 text-white font-semibold py-2 px-6 rounded-lg hover:bg-cyan-600 transition-colors">
                        <i class="fas fa-paper-plane mr-2"></i> Send Notification
                    </button>
                </div>
            </form>
        </div>
    </main>
</div>

<script>
    const toggleBtn = document.getElementById('toggleBtn');
    const sidebar = document.getElementById('sidebar');
    const mainContent = document.getElementById('main-content');
    
    // Simplified/Fixed JS for UI logic
    // Using CSS/Tailwind for mainContent margin is recommended over this JS
    if (toggleBtn && sidebar && mainContent) {
        toggleBtn.addEventListener('click', () => {
            sidebar.classList.toggle('collapsed');
            // Assuming CSS handles the margin change based on the 'collapsed' class
        });
    }
</script>

</body>
<?php
// 💡 FIX: Close the database connection at the end of the file
if (isset($conn)) {
    $conn->close();
}
?>
</html>