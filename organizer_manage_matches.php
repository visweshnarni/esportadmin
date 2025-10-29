<?php
// admin_manage_players.php
session_start();

// 2. Database Configuration
include "config.php";
function get_registered_teams($conn, $tournament_id) {
    $teams = [];
    
    $sql = "
        SELECT 
            t.team_id, 
            t.team_name,
            re.format,
            re.registration_date
        FROM registered_entries re
        JOIN team t ON re.team_id = t.team_id
        WHERE re.tournament_id = ? AND re.team_id IS NOT NULL 
        ORDER BY t.team_name ASC
    ";
    
    // Line 45 (where the Fatal Error was occurring)
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $tournament_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    while ($row = $result->fetch_assoc()) {
        $teams[] = $row;
    }
    $stmt->close();
    return $teams;
}


// --- 4. Main Page Logic ---

// Fetch all tournaments for the dropdown
$tournaments_query = "SELECT tournament_id, tournament_name FROM tournaments ORDER BY tournament_id DESC";
$tournaments_result = $conn->query($tournaments_query);
$all_tournaments = $tournaments_result ? $tournaments_result->fetch_all(MYSQLI_ASSOC) : [];

$selected_tournament_id = 0;
$registered_teams = [];

// Determine which tournament is currently selected
if (isset($_GET['tournament_id']) && is_numeric($_GET['tournament_id'])) {
    $selected_tournament_id = (int)$_GET['tournament_id'];
} elseif (!empty($all_tournaments)) {
    // If no selection, default to the first available tournament (FIXED: checking for 'tournament_id')
    $selected_tournament_id = (int)$all_tournaments[0]['tournament_id'];
}

// Fetch registered teams if a tournament is selected
if ($selected_tournament_id > 0) {
    // Line 67 (Where Undefined Array Key Warning was occurring)
    $registered_teams = get_registered_teams($conn, $selected_tournament_id);
}

// You might also need a $stats array if you are including an admin sidebar here
// $stats = [...]; 
?>
<!DOCTYPE html>
<html lang="en" class="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Players - Admin Panel</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css"/>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style> 
        body { font-family: 'Inter', sans-serif; }
        .data-table-container { max-height: 80vh; overflow-y: auto; }
    </style>
</head>
<body class="bg-gray-900 text-gray-300">

<div class="flex">
    <?php include 'sidebar_menu.php';?>

    <main class="flex-1 p-6 lg:p-8 bg-gray-900/95">
        <div class="max-w-7xl mx-auto">
            <h1 class="text-3xl font-extrabold text-white mb-6 border-b border-gray-700 pb-3">
                <i class="fas fa-users text-purple-400 mr-2"></i> Manage Registered Teams & Players
            </h1>
            
            <div class="bg-gray-800 p-4 rounded-xl shadow-xl border border-gray-700/60 mb-6 flex items-center space-x-4">
                <label for="tournament_select" class="text-lg font-semibold text-white">Select Tournament:</label>
                <select id="tournament_select" onchange="window.location.href='admin_manage_players.php?tournament_id=' + this.value"
                    class="bg-gray-700 border border-gray-600 text-white p-2 rounded-lg focus:ring-purple-500 focus:border-purple-500">
                    
                    <?php if (empty($all_tournaments)): ?>
                        <option value="0">-- No Tournaments Found --</option>
                    <?php endif; ?>
                    
                    <?php foreach ($all_tournaments as $t): ?>
                        <option value="<?php echo $t['tournament_id']; ?>" 
                            <?php echo ($selected_tournament_id == $t['tournament_id']) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($t['tournament_name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <span class="ml-auto text-xl font-bold text-cyan-400">Total Teams: <?php echo count($registered_teams); ?></span>
            </div>


            <div class="data-table-container bg-gray-800 p-6 rounded-xl shadow-xl border border-gray-700/60">
                <?php if ($selected_tournament_id > 0 && !empty($registered_teams)): ?>
                    <table class="min-w-full divide-y divide-gray-700 data-table">
                        <thead class="bg-gray-700 sticky top-0">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-400 uppercase tracking-wider">Team ID</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-400 uppercase tracking-wider">Team Name</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-400 uppercase tracking-wider">Format</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-400 uppercase tracking-wider">Registered On</th>
                                <th class="px-6 py-3 text-center text-xs font-medium text-gray-400 uppercase tracking-wider">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-700">
                            <?php foreach ($registered_teams as $team): ?>
                                <tr class="bg-gray-800 hover:bg-gray-700/50 transition-colors duration-150">
                                    <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-white">
                                        <?php echo $team['team_id']; ?>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-cyan-300 font-bold">
                                        <?php echo htmlspecialchars($team['team_name']); ?>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-yellow-300">
                                        <?php echo htmlspecialchars($team['format']); ?>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-xs text-gray-500">
                                        <?php echo date('Y-m-d H:i', strtotime($team['registration_date'])); ?>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-center text-sm font-medium">
                                        <a href="view_team_details.php?team_id=<?php echo $team['team_id']; ?>" 
                                            class="text-purple-400 hover:text-purple-600 transition-colors text-xs font-bold">
                                            <i class="fas fa-eye"></i> View Members
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php elseif ($selected_tournament_id > 0): ?>
                    <p class="text-center text-lg text-gray-500 py-10">
                        No registered teams have been found for this tournament yet.
                    </p>
                <?php else: ?>
                     <p class="text-center text-lg text-gray-500 py-10">
                        Please select a tournament from the dropdown above to view registered teams.
                    </p>
                <?php endif; ?>
            </div>
        </div>
    </main>
</div>
    
<?php $conn->close(); ?>