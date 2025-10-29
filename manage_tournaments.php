<?php
session_start();
include "config.php";

$organizer_id = $_SESSION['user_id'] ?? 1;

$club = [];
$club_stmt = $conn->prepare("SELECT club_name, club_logo_url FROM organizer_profiles WHERE user_id = ?");
$club_stmt->bind_param("i", $organizer_id);
$club_stmt->execute();
$club_result = $club_stmt->get_result();

if ($club_result->num_rows > 0) {
    $club_data = $club_result->fetch_assoc();
    $club = [
        'club_name' => $club_data['club_name'] ?? 'Organizer Club',
        'club_logo' => $club_data['club_logo_url'] ?? 'https://placehold.co/100x100?text=C',
    ];
} else {
    $club['club_name'] = 'Default Esports Club';
    $club['club_logo'] = 'https://placehold.co/100x100?text=C';
}
$club_stmt->close();
$club_logo_src = $club['club_logo'];

$tournaments = [];
$tournaments_query = "
    SELECT 
        t.tournament_id, 
        t.tournament_name, 
        t.entry_fee, 
        t.prize_pool, 
        t.start_date,
        t.registration_deadline,
        t.status,
        t.tournament_banner_url, 
        t.max_teams AS max_teams_per_game, 
        tg.game_id, 
        g.game_name, 
        COUNT(CASE WHEN te.status = 'Payment Verified' AND te.game_id = tg.game_id THEN te.registration_id END) AS registered_teams
    FROM tournaments t
    JOIN tournament_games tg ON t.tournament_id = tg.tournament_id
    JOIN games g ON tg.game_id = g.game_id
    LEFT JOIN pending_registrations te ON te.tournament_id = t.tournament_id
    WHERE t.organizer_user_id = ? 
    GROUP BY t.tournament_id, t.max_teams, tg.game_id, g.game_name 
    ORDER BY t.start_date DESC, t.tournament_id
";

$tournaments_stmt = $conn->prepare($tournaments_query);
if ($tournaments_stmt === false) {
    die("Prepare failed: " . $conn->error);
}
$tournaments_stmt->bind_param("i", $organizer_id);
$tournaments_stmt->execute();
$tournaments_result = $tournaments_stmt->get_result();

if ($tournaments_result) {
    while($row = $tournaments_result->fetch_assoc()) {
        $tournament_id = $row['tournament_id'];
        
        if (!isset($tournaments[$tournament_id])) {
            $current_status = $row['status'];
            $today = new DateTime();
            $start_date = new DateTime($row['start_date']);
            $reg_deadline = new DateTime($row['registration_deadline']);
            
            if ($current_status == 'Completed') {
                 $current_status = 'Completed';
            } elseif ($today >= $start_date) {
                 $current_status = 'Open';
            } elseif ($today < $start_date && $today > $reg_deadline) {
                 $current_status = 'Pending';
            } else {
                 $current_status = 'Upcoming';
            }

            $tournaments[$tournament_id] = [
                'tournament_id' => $row['tournament_id'],
                'tournament_name' => $row['tournament_name'],
                'entry_fee' => $row['entry_fee'],
                'prize_pool' => $row['prize_pool'],
                'start_date' => $row['start_date'],
                'registration_deadline' => $row['registration_deadline'],
                'status' => $row['status'],
                'tournament_banner_url' => $row['tournament_banner_url'],
                'display_status' => $current_status,
                'games' => [],
                'format_names' => 'N/A'
            ];
        }
        
        $tournaments[$tournament_id]['games'][] = [
            'game_name' => $row['game_name'],
            'registered_teams' => $row['registered_teams'],
            'max_teams_per_game' => $row['max_teams_per_game']
        ];
    }
}
$tournaments_stmt->close();

$formats_list = [];
if (!empty($tournaments)) {
    $tournament_ids = array_column($tournaments, 'tournament_id');
    $id_placeholders = implode(',', array_fill(0, count($tournament_ids), '?'));
    $types = str_repeat('i', count($tournament_ids));
    
    $format_query = "
        SELECT tournament_id, GROUP_CONCAT(format_name SEPARATOR ', ') AS format_names
        FROM tournament_formats
        WHERE tournament_id IN ($id_placeholders)
        GROUP BY tournament_id
    ";
    
    $formats_stmt = $conn->prepare($format_query);
    if ($formats_stmt) {
        $formats_stmt->bind_param($types, ...$tournament_ids);
        $formats_stmt->execute();
        $formats_result = $formats_stmt->get_result();
        while($row = $formats_result->fetch_assoc()) {
            $formats_list[$row['tournament_id']] = $row['format_names'];
        }
        $formats_stmt->close();
    }
    
    foreach ($tournaments as $key => $t) {
        $tournaments[$key]['format_names'] = $formats_list[$t['tournament_id']] ?? 'N/A';
    }
}

$conn->close();

$message = $_GET['message'] ?? null;
$status = $_GET['status'] ?? null;

function get_status_badge_class($status) {
    switch ($status) {
        case 'Live':
            return 'bg-green-500 text-white';
        case 'Upcoming':
            return 'bg-blue-500 text-white';
        case 'Completed':
            return 'bg-gray-500 text-white';
        case 'Draft':
        case 'Pending':
            return 'bg-yellow-500 text-gray-900';
        default:
            return 'bg-purple-500 text-white';
    }
}
?>
<!DOCTYPE html>
<html lang="en" class="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($club['club_name'] ?? 'Organizer'); ?> - Manage Tournaments</title>
    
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
    <main id="main-content" class="main-content flex-1 p-6 lg:p-8 ml-[260px] bg-gray-900/95">
        <div class="max-w-7xl mx-auto">
            <h1 class="text-3xl font-bold text-white mb-6">Manage My Tournaments <i class="fas fa-list-alt text-orange-400"></i></h1>

            <div class="bg-gray-800 rounded-lg shadow-lg p-4 flex items-center justify-between gap-6 mb-8 border-l-4 border-orange-400">
                <div class="flex items-center gap-4">
                     <img class="w-12 h-12 rounded-full border-2 border-gray-700 object-cover" src="<?php echo $club_logo_src; ?>" alt="Club Logo">
                    <h2 class="text-xl font-bold text-white"><?php echo htmlspecialchars($club['club_name']); ?>'s Events</h2>
                </div>
                <a href="create_tournament.php" class="bg-orange-500 text-white font-bold py-2 px-4 rounded-lg hover:bg-orange-600 transition-colors flex items-center">
                    <i class="fas fa-plus mr-2"></i> New Tournament
                </a>
            </div>

            <?php if ($message): ?>
                <div class="p-4 mb-6 rounded-lg <?php echo $status == 'success' ? 'bg-green-500/20 text-green-300 border border-green-500' : 'bg-red-500/20 text-red-300 border border-red-500'; ?>" role="alert">
                    <i class="fas <?php echo $status == 'success' ? 'fa-check-circle' : 'fa-exclamation-triangle'; ?> mr-2"></i>
                    <?php echo htmlspecialchars($message); ?>
                </div>
            <?php endif; ?>
            
            <div class="bg-gray-800 rounded-lg shadow-lg overflow-hidden">
                <?php if (count($tournaments) > 0): ?>
                <div class="overflow-x-auto">
                    <table class="min-w-full text-left">
                        <thead class="bg-gray-700/50">
                            <tr>
                                <th class="p-4 font-semibold text-white">Banner</th>
                                <th class="p-4 font-semibold text-white">Tournament Name</th>
                                <th class="p-4 font-semibold text-white">Games (Formats)</th>
                                <th class="p-4 font-semibold text-white">Registrations (Game Wise)</th> 
                                <th class="p-4 font-semibold text-white">Prize / Fee</th>
                                <th class="p-4 font-semibold text-white">Start Date</th>
                                <th class="p-4 font-semibold text-white">Status</th>
                                <th class="p-4 font-semibold text-white">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($tournaments as $tournament): 
                                $banner_url = $tournament['tournament_banner_url'] ?: 'https://placehold.co/150x80?text=No+Banner';
                            ?>
                                <tr class="border-b border-gray-700 hover:bg-gray-700/30 transition-colors duration-200">
                                    
                                    <td class="p-2">
                                        <img src="<?php echo htmlspecialchars($banner_url); ?>" alt="<?php echo htmlspecialchars($tournament['tournament_name']); ?> Banner" 
                                             class="w-24 h-12 object-cover rounded-md border border-gray-700">
                                    </td>
                                    
                                    <td class="p-4 font-medium text-white"><?php echo htmlspecialchars($tournament['tournament_name']); ?></td>
                                    
                                    <td class="p-4 text-sm">
                                        <p class="text-gray-500 text-xs mt-1 font-semibold">(<?php echo htmlspecialchars($tournament['format_names']); ?>)</p>
                                    </td>
                                    
                                    <td class="p-4 text-sm">
                                        <?php foreach ($tournament['games'] as $game_data): ?>
                                            <div class="mb-1">
                                                <p class="text-orange-400 font-semibold leading-tight"><?php echo htmlspecialchars($game_data['game_name']); ?></p>
                                                <p class="text-xs text-gray-400">
                                                    <span class="font-bold text-green-400"><?php echo $game_data['registered_teams']; ?></span> 
                                                    / <?php echo $game_data['max_teams_per_game']; ?> Teams
                                                </p>
                                            </div>
                                        <?php endforeach; ?>
                                    </td>
                                    
                                    <td class="p-4 text-sm">
                                        <p class="text-green-400">P: ₹<?php echo number_format($tournament['prize_pool']); ?></p>
                                        <p class="text-red-400">E: ₹<?php echo number_format($tournament['entry_fee']); ?></p>
                                    </td>
                                    <td class="p-4 text-sm text-gray-400"><?php echo (new DateTime($tournament['start_date']))->format('d M Y'); ?></td>
                                    <td class="p-4">
                                        <span class="px-3 py-1 text-xs font-semibold rounded-full <?php echo get_status_badge_class($tournament['display_status']); ?>">
                                            <?php echo htmlspecialchars($tournament['display_status']); ?>
                                        </span>
                                    </td>
                                    <td class="p-4">
                                        <div class="flex items-center space-x-2">
                                            <a href="edit_tournament.php?id=<?php echo $tournament['tournament_id']; ?>" 
                                                class="text-blue-400 hover:text-blue-300 p-2 rounded-full hover:bg-gray-700 transition-colors" title="Edit Tournament Details">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                            <a href="manage_matches.php?tournament_id=<?php echo $tournament['tournament_id']; ?>" 
                                                class="text-orange-400 hover:text-orange-300 p-2 rounded-full hover:bg-gray-700 transition-colors" title="Manage Matches/Brackets">
                                                <i class="fas fa-calendar-alt"></i>
                                            </a>
                                            <button type="button" onclick="confirmDelete(<?php echo $tournament['tournament_id']; ?>, '<?php echo htmlspecialchars($tournament['tournament_name']); ?>')" 
                                                class="text-red-400 hover:text-red-300 p-2 rounded-full hover:bg-gray-700 transition-colors" title="Delete Tournament">
                                                <i class="fas fa-trash-alt"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php else: ?>
                    <div class="p-10 text-center text-gray-500">
                        <i class="fas fa-exclamation-circle text-4xl mb-3 text-orange-400"></i>
                        <p class="text-xl font-semibold text-white">No Tournaments Found</p>
                        <p class="mt-2">It looks like you haven't created any tournaments yet.</p>
                        <a href="create_tournament.php" class="mt-4 inline-block bg-orange-500 text-white font-bold py-2 px-4 rounded-lg hover:bg-orange-600 transition-colors">
                            Create Your First Tournament
                        </a>
                    </div>
                <?php endif; ?>
            </div>

        </div>
    </main>
</div>

<div id="deleteModal" class="fixed inset-0 bg-black bg-opacity-70 flex items-center justify-center z-50 hidden">
    <div class="bg-gray-800 p-6 rounded-xl w-full max-w-sm shadow-2xl border border-red-500/50">
        <h3 class="text-xl font-bold text-white mb-4">Confirm Deletion</h3>
        <p class="text-gray-400 mb-6">Are you sure you want to delete tournament: <span id="tournamentName" class="font-semibold text-orange-400"></span>? This action cannot be undone.</p>
        
        <form id="deleteForm" action="process_delete_tournament.php" method="POST">
            <input type="hidden" name="action" value="delete_tournament">
            <input type="hidden" name="tournament_id" id="deleteTournamentId">
            <div class="flex justify-end gap-3">
                <button type="button" onclick="closeDeleteModal()" class="bg-gray-600 text-white font-bold py-2 px-4 rounded-lg hover:bg-gray-700 transition-colors">Cancel</button>
                <button type="submit" id="confirmDeleteButton" class="bg-red-600 text-white font-bold py-2 px-4 rounded-lg hover:bg-red-700 transition-colors">Delete Permanently</button>
            </div>
        </form>
    </div>
</div>

<script>
    const toggleBtn = document.getElementById('toggleBtn');
    const sidebar = document.getElementById('sidebar');
    const mainContent = document.getElementById('main-content');
    const deleteModal = document.getElementById('deleteModal');
    
    mainContent.style.marginLeft = '100px'; 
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
    
    function confirmDelete(id, name) {
        document.getElementById('tournamentName').textContent = name;
        document.getElementById('deleteTournamentId').value = id; 
        
        deleteModal.classList.remove('hidden');
        deleteModal.classList.add('flex');
    }

    function closeDeleteModal() {
        deleteModal.classList.remove('flex');
        deleteModal.classList.add('hidden');
    }
    
    window.onclick = function(event) {
        if (event.target == deleteModal) {
            closeDeleteModal();
        }
    }
</script>

</body>
</html>