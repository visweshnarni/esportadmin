<aside id="sidebar" class="bg-gray-900/80 backdrop-blur-sm border-r border-gray-700/60 h-screen sticky top-0 flex flex-col min-w-[260px] z-20">
        <div class="flex items-center justify-between p-4 border-b border-gray-700/60 h-[65px]">
          <div class="flex items-center gap-3">
            <i class="fas fa-gamepad text-2xl text-cyan-400"></i>
            <h1 id="logo-text" class="text-xl font-bold text-white transition-opacity duration-200">Spotwon</h1>
          </div>
          <button id="toggleBtn" class="p-2 rounded-full hover:bg-gray-700 focus:outline-none focus:ring-2 focus:ring-cyan-400">
            <i class="fas fa-chevron-left text-gray-400"></i>
          </button>
        </div>

        <nav class="flex-1 px-3 py-4">
          <a href="player_dashboard.php" class="flex items-center gap-3 px-4 py-2.5 rounded-lg text-gray-300 hover:bg-cyan-500/10 hover:text-cyan-300 transition-colors duration-200">
            <i class="fas fa-user w-5 text-center"></i>
            <span class="sidebar-link-text font-medium">My Profile</span>
          </a>
          
          <div class="mt-4 pt-4 border-t border-gray-700/60">
            <p class="sidebar-link-text text-gray-500 font-semibold text-xs px-4 mb-2 uppercase tracking-wider">Tournament</p>
            
            <a href="player_tournaments.php" class="flex items-center gap-3 px-4 py-2.5 rounded-lg text-gray-300 bg-cyan-500/10 text-cyan-300 transition-colors duration-200">
              <i class="fas fa-trophy w-5 text-center"></i>
              <span class="sidebar-link-text font-medium">Browse Tournaments</span>
            </a>
            
            <a href="player_teams.php" class="flex items-center gap-3 px-4 py-2.5 mt-2 rounded-lg text-gray-300 hover:bg-cyan-500/10 hover:text-cyan-300 transition-colors duration-200">
              <i class="fas fa-users w-5 text-center"></i>
              <span class="sidebar-link-text font-medium">My Teams</span>
            </a>
            
            </div>
          </nav>
        
        <div class="p-3 border-t border-gray-700/60">
          <a href="logout.php" class="flex items-center gap-3 px-4 py-2.5 rounded-lg text-gray-300 hover:bg-red-500/20 hover:text-red-400 transition-colors duration-200">
            <i class="fas fa-sign-out-alt w-5 text-center"></i>
            <span class="sidebar-link-text font-medium">Logout</span>
          </a>
        </div>
    </aside>