<?php
// Note: This file assumes $organizer_user_id is already defined in the main file.
?>
<aside id="sidebar" class="sidebar bg-gray-900/80 border-r border-gray-700/60 h-screen sticky top-0 flex flex-col min-w-[260px] z-20">
 <div class="flex items-center p-4 border-b border-gray-700/60 h-[65px] justify-between">
 <div class="flex items-center gap-3">
 <i class="fas fa-chess-king text-2xl text-orange-400"></i>
 <h1 id="logo-text" class="text-xl font-bold text-white transition-opacity duration-200">Organizer Panel</h1>
 </div>
 <button id="toggleBtn" class="p-2 rounded-full hover:bg-gray-700 focus:outline-none">
 <i class="fas fa-chevron-left text-gray-400"></i>
 </button>
 </div>

 <nav class="flex-1 px-3 py-4">
 <a href="organizer_dashboard.php" class="flex items-center gap-3 px-4 py-2.5 rounded-lg text-gray-300 bg-orange-500/10 text-orange-300 transition-colors duration-200">
 <i class="fas fa-tachometer-alt w-5 text-center"></i>
 <span class="sidebar-link-text font-medium">Dashboard</span>
 </a>
 <a href="create_tournament.php" class="flex items-center gap-3 px-4 py-2.5 mt-2 rounded-lg text-gray-300 hover:bg-orange-500/10 hover:text-orange-300 transition-colors duration-200">
 <i class="fas fa-trophy w-5 text-center"></i>
 <span class="sidebar-link-text font-medium">Create Tournament</span>
 </a>

 <a href="manage_tournaments.php" class="flex items-center gap-3 px-4 py-2.5 mt-2 rounded-lg text-gray-300 hover:bg-orange-500/10 hover:text-orange-300 transition-colors duration-200">
 <i class="fas fa-list-alt w-5 text-center"></i>
 <span class="sidebar-link-text font-medium">Manage My Tournaments</span>
 </a>

 <a href="verify_registrations.php" class="flex items-center gap-3 px-4 py-2.5 mt-2 rounded-lg text-gray-300 hover:bg-orange-500/10 hover:text-orange-300 transition-colors duration-200">
 <i class="fas fa-receipt w-5 text-center"></i>
 <span class="sidebar-link-text font-medium">Verify Payments</span>
 </a>

 <a href="organizer_create_notification.php" class="flex items-center gap-3 px-4 py-2.5 mt-2 rounded-lg text-gray-300 hover:bg-red-500/10 hover:text-red-400 transition-colors duration-200">
 <i class="fas fa-bullhorn w-5 text-center"></i> <span class="sidebar-link-text font-medium">Send Notification</span>
 </a>
 
 <a href="organizer_manage_matches.php" class="flex items-center gap-3 px-4 py-2.5 mt-2 rounded-lg text-gray-300 hover:bg-orange-500/10 hover:text-orange-300 transition-colors duration-200">
 <i class="fas fa-calendar-alt w-5 text-center"></i>
 <span class="sidebar-link-text font-medium">Manage Matches</span>
 </a>

 <a href="players_list.php" class="flex items-center gap-3 px-4 py-2.5 mt-2 rounded-lg text-gray-300 hover:bg-orange-500/10 hover:text-orange-300 transition-colors duration-200">
 <i class="fas fa-users w-5 text-center"></i>
 <span class="sidebar-link-text font-medium">Player List</span>
 </a>
 
 <a href="#club-profile" class="flex items-center gap-3 px-4 py-2.5 mt-2 rounded-lg text-gray-300 hover:bg-orange-500/10 hover:text-orange-300 transition-colors duration-200">
 <i class="fas fa-cog w-5 text-center"></i>
 <span class="sidebar-link-text font-medium">Club Settings</span>
 </a>
 </nav>

 <div class="p-3 border-t border-gray-700/60">
 <a href="logout.php" class="flex items-center gap-3 px-4 py-2.5 rounded-lg text-gray-300 hover:bg-red-500/20 hover:text-red-400 transition-colors duration-200">
 <i class="fas fa-sign-out-alt w-5 text-center"></i>
 <span class="sidebar-link-text font-medium">Logout</span>
 </a>
 </div>
</aside>