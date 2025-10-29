<?php
session_start();

include "../config.php";


// Security Check: Only allow logged-in Admins
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: admin_login.php'); 
    exit();
}

$admin_username = $_SESSION['username'] ?? 'Admin';

$stats = [
    'total_tournaments' => 0,
    'total_players' => 0, 
    'active_tournaments' => 0,
    'total_registrations' => 0,
    'pending_organizers' => 0,
];
$stats_error = null;

if ($conn->connect_error) {
    $stats_error = "Database connection failed. Stats unavailable.";
} else {
    // Stat queries
    $sql_tournaments = "SELECT COUNT(*) AS total FROM tournaments"; 
    $sql_players = "SELECT COUNT(*) AS total FROM users WHERE role = 'player'"; 
    $sql_active = "SELECT COUNT(*) AS total FROM tournaments WHERE status = 'Open' AND registration_deadline >= NOW()";
    $sql_pending_organizers = "SELECT COUNT(*) AS total FROM users WHERE role = 'organizer' AND status = 'pending'";
    $sql_registrations = "SELECT COUNT(*) AS total FROM registrations";
    
    $fetch_stat = function($sql) use ($conn) {
        $result = $conn->query($sql);
        if ($result && $row = $result->fetch_assoc()) {
            return $row['total'];
        }
        return 0;
    };

    $stats['total_tournaments'] = $fetch_stat($sql_tournaments);
    $stats['total_players'] = $fetch_stat($sql_players);
    $stats['active_tournaments'] = $fetch_stat($sql_active);
    $stats['pending_organizers'] = $fetch_stat($sql_pending_organizers); 
    
    try {
        $stats['total_registrations'] = $fetch_stat($sql_registrations);
    } catch (Exception $e) {
        $stats['total_registrations'] = "N/A (Table Error)";
    }
    
    $conn->close();
}
?>
<!DOCTYPE html>
<html lang="en" class="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Spotwon</title>
    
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
    
    <main class="flex-1 p-6 lg:p-8 bg-gray-900/95">
        <div class="max-w-7xl mx-auto">
            
            <h1 class="text-3xl font-extrabold text-white mb-6">Welcome back, <?php echo htmlspecialchars($admin_username); ?>!</h1>
            
            <?php if ($stats_error): ?>
                <div class="p-4 mb-6 rounded-lg bg-red-600/30 text-red-400 border border-red-500/50 font-medium text-lg">
                    <i class="fas fa-exclamation-triangle mr-2"></i> <?php echo $stats_error; ?>
                </div>
            <?php endif; ?>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
                
                <div class="bg-gray-800 p-6 rounded-xl shadow-lg border border-gray-700/60 flex items-center justify-between">
                    <div>
                        <p class="text-sm font-medium text-cyan-400 uppercase">Total Tournaments</p>
                        <p class="text-4xl font-bold text-white mt-1"><?php echo htmlspecialchars($stats['total_tournaments']); ?></p>
                    </div>
                    <i class="fas fa-trophy text-4xl text-gray-600"></i>
                </div>
                
                <div class="bg-gray-800 p-6 rounded-xl shadow-lg border border-gray-700/60 flex items-center justify-between">
                    <div>
                        <p class="text-sm font-medium text-cyan-400 uppercase">Currently Active</p>
                        <p class="text-4xl font-bold text-green-400 mt-1"><?php echo htmlspecialchars($stats['active_tournaments']); ?></p>
                    </div>
                    <i class="fas fa-check-circle text-4xl text-gray-600"></i>
                </div>

                <div class="bg-gray-800 p-6 rounded-xl shadow-lg border border-gray-700/60 flex items-center justify-between">
                    <div>
                        <p class="text-sm font-medium text-cyan-400 uppercase">Total Player Base</p>
                        <p class="text-4xl font-bold text-yellow-400 mt-1"><?php echo htmlspecialchars($stats['total_players']); ?></p>
                    </div>
                    <i class="fas fa-users text-4xl text-gray-600"></i>
                </div>
                
                <div class="bg-gray-800 p-6 rounded-xl shadow-lg border border-gray-700/60 flex items-center justify-between">
                    <div>
                        <p class="text-sm font-medium text-cyan-400 uppercase">Pending Approvals</p>
                        <p class="text-4xl font-bold text-red-500 mt-1"><?php echo htmlspecialchars($stats['pending_organizers']); ?></p>
                    </div>
                    <i class="fas fa-user-clock text-4xl text-gray-600"></i>
                </div>

            </div>

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                
                <div class="lg:col-span-2 bg-gray-800 p-6 rounded-xl shadow-lg border border-gray-700/60">
                    <h2 class="text-xl font-bold text-white mb-4 border-b border-gray-700 pb-2">Super Admin Controls</h2>
                    <div class="space-y-4">
                        
                        <a href="admin_panel_organizer_approvals.php" class="flex items-center justify-between p-4 bg-gray-900 rounded-lg hover:bg-yellow-500/10 transition-colors border border-gray-700">
                            <span class="font-medium text-white"><i class="fas fa-user-check mr-3 text-yellow-400"></i> **Process Pending Organizer Approvals**</span>
                            <i class="fas fa-arrow-right text-gray-400"></i>
                        </a>
                        
                        <a href="admin_manage_clubs.php" class="flex items-center justify-between p-4 bg-gray-900 rounded-lg hover:bg-cyan-500/10 transition-colors border border-gray-700">
                            <span class="font-medium text-white"><i class="fas fa-building mr-3 text-cyan-400"></i> Manage Clubs (Active/Banned Status)</span>
                            <i class="fas fa-arrow-right text-gray-400"></i>
                        </a>
                        <a href="admin_manage_players.php" class="flex items-center justify-between p-4 bg-gray-900 rounded-lg hover:bg-cyan-500/10 transition-colors border border-gray-700">
                            <span class="font-medium text-white"><i class="fas fa-user-slash mr-3 text-cyan-400"></i> Player/Match Overrides (Force Cancel/Edit Results)</span>
                            <i class="fas fa-arrow-right text-gray-400"></i>
                        </a>
                        <a href="admin_notifications.php" class="flex items-center justify-between p-4 bg-gray-900 rounded-lg hover:bg-cyan-500/10 transition-colors border border-gray-700">
                            <span class="font-medium text-white"><i class="fas fa-broadcast-tower mr-3 text-cyan-400"></i> Global/Club Notifications</span>
                            <i class="fas fa-arrow-right text-gray-400"></i>
                        </a>
                    </div>
                </div>
                
                <div class="bg-gray-800 p-6 rounded-xl shadow-lg border border-gray-700/60">
                    <h2 class="text-xl font-bold text-white mb-4 border-b border-gray-700 pb-2">Analytics Summary</h2>
                    <ul class="space-y-3 text-gray-400">
                        <li><i class="fas fa-chart-line text-green-400 mr-2"></i> **Active Players:** View active session data.</li>
                        <li><i class="fas fa-fire text-cyan-400 mr-2"></i> **Popular Games:** See most registered games.</li>
                        <li><i class="fas fa-calendar-check text-yellow-400 mr-2"></i> **Matches:** Total number of matches played.</li>
                        <li class="mt-4 pt-2 border-t border-gray-700/60"><a href="admin_analytics.php" class="text-sm font-medium text-cyan-400 hover:text-cyan-300">View Full Analytics Dashboard →</a></li>
                    </ul>
                </div>
            </div>

        </div>
    </main>
</div>

</body>
</html>