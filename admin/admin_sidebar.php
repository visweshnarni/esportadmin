<?php
// admin_sidebar.php
// Note: This file assumes the session is already started in the main file and
// the $stats array (especially $stats['pending_organizers'] and $stats['pending_requests']) is defined there.

// Function to check if a link is the active page
function is_active($page_name) {
    // basename($_SERVER['PHP_SELF']) fetches the current script name (e.g., 'admin_dashboard.php')
    $current_script = basename($_SERVER['PHP_SELF']);
    return $current_script === $page_name;
}

// Helper function to apply active CSS classes
function active_class($page_name) {
    if (is_active($page_name)) {
        // Special highlight for Organizer Approvals and Admin Requests
        if ($page_name === 'admin_panel_organizer_approvals.php' || $page_name === 'admin_manage_requests.php') {
            return 'bg-yellow-500/10 text-yellow-300 font-medium'; 
        }
        // Default active class
        return 'bg-cyan-500/10 text-cyan-300 font-medium';
    } else {
        // Inactive (default) classes
        return 'text-gray-300 hover:bg-cyan-500/10 hover:text-cyan-300';
    }
}
?>

<aside class="bg-gray-900/80 backdrop-blur-sm border-r border-gray-700/60 h-screen sticky top-0 flex flex-col min-w-[260px] z-20">
    <div class="flex items-center p-4 border-b border-gray-700/60 h-[65px]">
      <i class="fas fa-gamepad text-2xl text-cyan-400 mr-3"></i>
      <h1 class="text-xl font-bold text-white">Spotwon Admin</h1>
    </div>

    <nav class="flex-1 px-3 py-4">
        
      <a href="admin_dashboard.php" class="flex items-center gap-3 px-4 py-2.5 rounded-lg transition-colors duration-200 
            <?php echo active_class('admin_dashboard.php'); ?>">
        <i class="fas fa-chart-line w-5 text-center"></i> Dashboard
      </a>
      
      <a href="admin_panel_organizer_approvals.php" class="flex items-center gap-3 px-4 py-2.5 mt-2 rounded-lg transition-colors duration-200 
            <?php echo active_class('admin_panel_organizer_approvals.php'); ?>">
        <i class="fas fa-user-check w-5 text-center"></i> Organizer Approvals 
        <?php 
        // Display badge only if stat is available and count > 0
        if (isset($stats['pending_organizers']) && $stats['pending_organizers'] > 0): ?>
            <span class="ml-auto bg-red-600 text-white text-xs font-semibold px-2 py-0.5 rounded-full"><?php echo $stats['pending_organizers']; ?></span>
        <?php endif; ?>
      </a>
      
      <a href="admin_manage_requests.php" class="flex items-center gap-3 px-4 py-2.5 mt-2 rounded-lg transition-colors duration-200 
            <?php echo active_class('admin_manage_requests.php'); ?>">
        <i class="fas fa-file-invoice w-5 text-center"></i> Organizer Requests
        <?php 
        // Badge for all general admin requests (like name change)
        if (isset($stats['pending_requests']) && $stats['pending_requests'] > 0): ?>
            <span class="ml-auto bg-red-600 text-white text-xs font-semibold px-2 py-0.5 rounded-full"><?php echo $stats['pending_requests']; ?></span>
        <?php endif; ?>
      </a>
       <a href="admin_send_notifications.php" class="flex items-center gap-3 px-4 py-2.5 mt-2 rounded-lg transition-colors duration-200 
            <?php echo active_class('admin_send_notifications.php'); ?>">
        <i class="fas fa-file-invoice w-5 text-center"></i> Send Notifications
        <?php 
        // Badge for all general admin requests (like name change)
        if (isset($stats['pending_requests']) && $stats['pending_requests'] > 0): ?>
            <span class="ml-auto bg-red-600 text-white text-xs font-semibold px-2 py-0.5 rounded-full"><?php echo $stats['pending_requests']; ?></span>
        <?php endif; ?>
      </a>
      <a href="admin_tickets.php" class="flex items-center gap-3 px-4 py-2.5 mt-2 rounded-lg transition-colors duration-200 
    <?php echo active_class('admin_tickets.php'); ?>">
    <i class="fas fa-envelope-open-text w-5 text-center"></i> Support Tickets
</a>
      <a href="admin_manage_clubs.php" class="flex items-center gap-3 px-4 py-2.5 mt-2 rounded-lg transition-colors duration-200 
            <?php echo active_class('admin_manage_clubs.php'); ?>">
        <i class="fas fa-handshake w-5 text-center"></i> Manage Clubs
      </a>

      <a href="admin_manage_tournaments.php" class="flex items-center gap-3 px-4 py-2.5 mt-2 rounded-lg transition-colors duration-200 
            <?php echo active_class('admin_manage_tournaments.php'); ?>">
        <i class="fas fa-cogs w-5 text-center"></i> Manage Tournaments
      </a>
      
      <a href="admin_analytics.php" class="flex items-center gap-3 px-4 py-2.5 mt-2 rounded-lg transition-colors duration-200 
            <?php echo active_class('admin_analytics.php'); ?>">
        <i class="fas fa-chart-pie w-5 text-center"></i> View Analytics
      </a>

      
    </nav>
    
    <div class="p-3 border-t border-gray-700/60">
      <a href="logout.php" class="flex items-center gap-3 px-4 py-2.5 rounded-lg text-gray-300 hover:bg-red-500/20 hover:text-red-400 transition-colors duration-200">
        <i class="fas fa-sign-out-alt w-5 text-center"></i> Logout
      </a>
    </div>
</aside>