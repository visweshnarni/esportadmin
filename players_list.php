<?php
session_start();

include "config.php";


// Ensure the user is authenticated and is an organizer if this file is meant for the Organizer Panel
// if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'organizer') {
//     header('Location: login.php');
//     exit();
// }


// 1. Fetch all REGISTERED entries and their players with full details, including Game Name
$players_query = "
    SELECT
        re.tournament_id,
        t_main.tournament_name,
        g.game_id, 
        g.game_name,        /* NEW: Game Name */
        t.team_name,
        re.format,
        pp.username AS player_name,
        pp.ign,             
        pp.uid,             
        u.email,            
        tm.is_captain,
        tm.user_id          
    FROM registered_entries re
    JOIN tournaments t_main ON re.tournament_id = t_main.tournament_id
    
    /* Join to pending_registrations to get the game_id, then to games table */
    JOIN pending_registrations pr ON re.registration_id = pr.registration_id
    JOIN games g ON pr.game_id = g.game_id
    
    LEFT JOIN team t ON re.team_id = t.team_id
    LEFT JOIN team_members tm ON t.team_id = tm.team_id
    LEFT JOIN players_profile pp ON tm.user_id = pp.user_id
    LEFT JOIN users u ON tm.user_id = u.id 
    WHERE re.status = 'REGISTERED' 
    ORDER BY t_main.tournament_name ASC, g.game_name ASC, t.team_name ASC, tm.is_captain DESC, pp.username ASC
";

$all_registered_entries = [];
$players_result = $conn->query($players_query);

if ($players_result) {
    while($row = $players_result->fetch_assoc()) {
        $all_registered_entries[] = $row;
    }
}

$conn->close();

// 2. Group data by Tournament, then by Game, and finally by Team
$tournaments_data = [];
$all_players_data_json = []; // To store ALL player data for JS/Modal lookup

foreach ($all_registered_entries as $entry) {
    $tournament_id = $entry['tournament_id'];
    $game_name = $entry['game_name'];
    $team_name = $entry['team_name'] ?: 'Solo Player';
    
    // Store player data globally for quick modal lookup by user_id
    $all_players_data_json[$entry['user_id']] = [
        'name' => $entry['player_name'],
        'email' => $entry['email'],
        'ign' => $entry['ign'],
        'uid' => $entry['uid'],
    ];

    if (!isset($tournaments_data[$tournament_id])) {
        $tournaments_data[$tournament_id] = [
            'name' => $entry['tournament_name'],
            'games' => [] // New Level: Games
        ];
    }
    
    if (!isset($tournaments_data[$tournament_id]['games'][$game_name])) {
        $tournaments_data[$tournament_id]['games'][$game_name] = [
            'teams' => []
        ];
    }
    
    if (!isset($tournaments_data[$tournament_id]['games'][$game_name]['teams'][$team_name])) {
        $tournaments_data[$tournament_id]['games'][$game_name]['teams'][$team_name] = [
            'format' => $entry['format'],
            'players' => []
        ];
    }
    
    // Add player to the team
    $tournaments_data[$tournament_id]['games'][$game_name]['teams'][$team_name]['players'][] = [
        'user_id' => $entry['user_id'],
        'name' => $entry['player_name'],
        'is_captain' => $entry['is_captain']
    ];
}

?>
<!DOCTYPE html>
<html lang="en" class="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verified Player Roster - Game View</title>
    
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
        .player-row:hover { background-color: #374151; }
        /* Custom border for Game separation */
        .game-section { border-left: 4px solid #f97316; } /* Orange border for game section */
    </style>
</head>
<body class="bg-gray-900 text-gray-300">

<div class="flex">
    
    <?php include 'sidebar_menu.php'; /* Assumes this file contains your sidebar */ ?>
    
    <main id="main-content" class="main-content flex-1 p-6 lg:p-8 ml-[260px] bg-gray-900/95">
        <div class="max-w-6xl mx-auto">
            
            <h1 class="text-4xl font-extrabold text-white mb-2 border-b-4 border-cyan-500/50 pb-3">
                <i class="fas fa-gamepad mr-3 text-cyan-400"></i> Verified Player Roster (Grouped by Game)
            </h1>
            <p class="text-gray-400 mb-8">View all verified players organized by **Tournament** and **Game Name**.</p>

            <?php if (!empty($tournaments_data)): ?>
            
            <div class="space-y-12">
                <?php foreach ($tournaments_data as $t_data): ?>
                
                <div class="bg-gray-800 rounded-xl shadow-2xl border border-gray-700">
                    
                    <div class="p-4 bg-gray-700/50 flex items-center justify-between rounded-t-xl">
                        <h2 class="text-2xl font-bold text-cyan-400 flex items-center">
                            <i class="fas fa-trophy mr-3 text-xl"></i> Tournament: <?php echo htmlspecialchars($t_data['name']); ?>
                        </h2>
                    </div>
                    
                    <div class="p-4 space-y-8">
                        <?php foreach ($t_data['games'] as $game_name => $game_info): ?>
                        
                        <div class="game-section pl-4 pb-4"> 
                            <h3 class="text-xl font-bold text-orange-400 mb-4 flex items-center">
                                <i class="fas fa-joystick mr-3 text-lg"></i> Game: <?php echo htmlspecialchars($game_name); ?>
                            </h3>
                            
                            <div class="space-y-4">
                                <?php foreach ($game_info['teams'] as $team_name => $team_info): ?>
                                    
                                    <div class="bg-gray-700 rounded-lg overflow-hidden shadow-md">
                                        <div class="flex justify-between items-center p-3 bg-gray-600/50">
                                            <h4 class="text-lg font-semibold text-white flex items-center">
                                                <i class="fas fa-users mr-3 text-yellow-400"></i>
                                                <?php echo htmlspecialchars($team_name); ?>
                                            </h4>
                                            <span class="px-3 py-1 text-xs font-semibold rounded-full bg-indigo-600 text-white">
                                                <?php echo htmlspecialchars($team_info['format']); ?>
                                            </span>
                                        </div>

                                        <div class="divide-y divide-gray-700">
                                            <?php foreach ($team_info['players'] as $player): ?>
                                            <div class="player-row flex justify-between items-center px-4 py-3 transition-colors duration-200">
                                                
                                                <div class="flex items-center space-x-3">
                                                    <span class="text-base font-medium text-gray-100">
                                                        <?php echo htmlspecialchars($player['name']); ?>
                                                    </span>
                                                    <?php if ($player['is_captain']): ?>
                                                        <span class="text-xs font-bold text-green-400 bg-green-900/50 px-2 py-0.5 rounded-full">
                                                            CAPTAIN
                                                        </span>
                                                    <?php endif; ?>
                                                </div>

                                                <div class="text-right">
                                                    <button 
                                                        data-player-id="<?php echo $player['user_id']; ?>"
                                                        class="view-details-btn bg-cyan-600 text-white text-xs py-1.5 px-3 rounded-full hover:bg-cyan-700 transition-colors"
                                                    >
                                                        <i class="fas fa-info-circle mr-1"></i> Details
                                                    </button>
                                                </div>
                                            </div>
                                            <?php endforeach; ?>
                                        </div>
                                    </div>
                                    <?php endforeach; ?>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>

            <?php else: ?>
            <div class="p-10 text-center bg-gray-800 rounded-lg shadow-lg">
                <i class="fas fa-sad-tear text-5xl mb-3 text-orange-400"></i>
                <p class="text-xl font-semibold text-white">No Verified Teams Found</p>
                <p class="mt-2 text-gray-400">There are no teams with a 'REGISTERED' status across any of your tournaments.</p>
            </div>
            <?php endif; ?>

        </div>
    </main>
</div>

<div id="playerDetailsModal" class="fixed inset-0 bg-black bg-opacity-70 flex items-center justify-center z-50 hidden transition-opacity duration-300">
    <div class="bg-gray-800 rounded-xl shadow-2xl w-full max-w-md border border-cyan-600/50 mx-4 transform transition-transform duration-300 scale-95 opacity-0">
        <div class="p-5 border-b border-gray-700 flex justify-between items-center bg-gray-700/50">
            <h5 class="text-2xl font-bold text-white flex items-center">
                <i class="fas fa-id-card-alt mr-3 text-cyan-400"></i> Player Details
            </h5>
            <button id="closeModalBtn" class="text-gray-400 hover:text-white text-3xl leading-none">&times;</button>
        </div>
        <div class="p-6">
            <div id="modal-details" class="space-y-4">
                </div>
        </div>
    </div>
</div>

<script>
    // --- PHP Data to JavaScript ---
    const allPlayersData = <?php echo json_encode($all_players_data_json); ?>;

    // --- Sidebar Logic ---
    // Note: Since 'sidebar_menu.php' is included, we assume sidebar elements and logic reside there or are properly linked. 
    // Keeping the original JS for compatibility, but assuming the HTML elements are defined elsewhere.
    const toggleBtn = document.getElementById('toggleBtn');
    const sidebar = document.getElementById('sidebar');
    const mainContent = document.getElementById('main-content');
    
    if(mainContent) {
        mainContent.style.marginLeft = '100px'; 
    }
    
    if (toggleBtn && sidebar && mainContent) {
        toggleBtn.addEventListener('click', () => {
            const isCollapsed = sidebar.classList.toggle('collapsed');
            
            if (isCollapsed) {
                sidebar.style.minWidth = '80px';
                mainContent.style.marginLeft = '80px';
            } else {
                sidebar.style.minWidth = '100px';
                mainContent.style.marginLeft = '100px';
            }
        });
    }

    // --- Modal Logic ---
    const modal = document.getElementById('playerDetailsModal');
    const modalContent = modal.querySelector('.max-w-md');
    const closeModalBtn = document.getElementById('closeModalBtn');
    const detailsContainer = document.getElementById('modal-details');

    // Function to open the modal
    const openModal = (playerData) => {
        detailsContainer.innerHTML = `
            <div class="flex justify-between items-center mb-4">
                <p class="text-xl font-bold text-cyan-400">${playerData.name}</p>
            </div>
            <div class="space-y-2">
                <div class="flex"><span class="font-semibold text-gray-400 w-20">IGN:</span> <span class="text-gray-200">${playerData.ign || 'N/A'}</span></div>
                <div class="flex"><span class="font-semibold text-gray-400 w-20">UID:</span> <span class="text-gray-200">${playerData.uid || 'N/A'}</span></div>
                <div class="flex"><span class="font-semibold text-gray-400 w-20">Email:</span> <span class="text-sm text-yellow-300 break-all">${playerData.email || 'N/A'}</span></div>
            </div>
        `;
        
        modal.classList.remove('hidden');
        setTimeout(() => {
            modalContent.classList.remove('scale-95', 'opacity-0');
            modalContent.classList.add('scale-100', 'opacity-100');
        }, 10);
    };

    // Function to close the modal
    const closeModal = () => {
        modalContent.classList.remove('scale-100', 'opacity-100');
        modalContent.classList.add('scale-95', 'opacity-0');
        setTimeout(() => {
            modal.classList.add('hidden');
            detailsContainer.innerHTML = ''; // Clear content
        }, 300);
    };

    // Event listener for all "View Details" buttons
    document.querySelectorAll('.view-details-btn').forEach(button => {
        button.addEventListener('click', (e) => {
            const playerId = e.currentTarget.getAttribute('data-player-id');
            const playerData = allPlayersData[playerId];
            if (playerData) {
                openModal(playerData);
            }
        });
    });

    // Event listeners for closing the modal
    closeModalBtn.addEventListener('click', closeModal);
    modal.addEventListener('click', (e) => {
        if (e.target === modal) {
            closeModal();
        }
    });
</script>

</body>
</html>