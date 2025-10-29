<?php
session_start();

include "config.php";

// --- CONFIGURATION AND ACCESS CONTROL ---

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'organizer') {
    header('Location: login.php');
    exit();
}

$organizer_id = $_SESSION['user_id']; 
$error = '';
$success = $_SESSION['match_success'] ?? '';
unset($_SESSION['match_success']);

// --- DATA FETCHING ---

$tournament_id = isset($_GET['tournament_id']) ? (int)$_GET['tournament_id'] : 0;
$game_id = isset($_GET['game_id']) ? (int)$_GET['game_id'] : 0;
$format = isset($_GET['format']) ? $_GET['format'] : '';
$matches = [];
$tournament_name = 'N/A';
$game_name = 'N/A';

if ($tournament_id > 0 && $game_id > 0) {
    
    // 1. Fetch Tournament Name
    $sql_t = "SELECT tournament_name FROM tournaments WHERE tournament_id = ? AND organizer_user_id = ?";
    if ($stmt_t = $conn->prepare($sql_t)) {
        $stmt_t->bind_param("ii", $tournament_id, $organizer_id);
        $stmt_t->execute();
        $result_t = $stmt_t->get_result();
        if ($row_t = $result_t->fetch_assoc()) {
            $tournament_name = $row_t['tournament_name'];
        }
        $stmt_t->close();
    }
    
    // 2. Fetch Game Name
    $sql_g = "SELECT game_name FROM games WHERE game_id = ?";
    if ($stmt_g = $conn->prepare($sql_g)) {
        $stmt_g->bind_param("i", $game_id);
        $stmt_g->execute();
        $result_g = $stmt_g->get_result();
        if ($row_g = $result_g->fetch_assoc()) {
            $game_name = $row_g['game_name'];
        }
        $stmt_g->close();
    }

    // 3. Fetch Matches for Round 1 (UPDATED: Removed LEFT JOIN on tB and changed WHERE clause)
    // Simple pairing logic means every match record will have both team_a_id and team_b_id.
    $sql_matches = "
        SELECT 
            m.match_id,
            m.round_number,
            m.match_datetime,
            m.server_details,
            m.status,
            tA.team_name AS team_a_name,
            tB.team_name AS team_b_name,
            tW.team_name AS winner_name
        FROM matches m
        JOIN team tA ON m.team_a_id = tA.team_id
        JOIN team tB ON m.team_b_id = tB.team_id  /* Changed LEFT JOIN to JOIN as team_b_id should not be NULL */
        LEFT JOIN team tW ON m.winner_team_id = tW.team_id
        WHERE m.tournament_id = ? 
        AND m.game_id = ? 
        AND m.round_number = 1
        AND m.team_b_id IS NOT NULL  /* Added condition to ensure only valid match pairs are shown */
        ORDER BY m.match_id ASC
    ";
    
    if ($stmt_m = $conn->prepare($sql_matches)) {
        $stmt_m->bind_param("ii", $tournament_id, $game_id);
        $stmt_m->execute();
        $result_m = $stmt_m->get_result();
        $matches = $result_m->fetch_all(MYSQLI_ASSOC);
        $stmt_m->close();
    } else {
        $error = "Database query failed for fetching matches: " . $conn->error;
    }
} else {
    $error = "Please select a valid Tournament, Game, and Format.";
}
$conn->close();

?>

<!DOCTYPE html>
<html lang="en" class="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Matches - Organizer Panel</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css"/>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style> 
        body { font-family: 'Inter', sans-serif; }
        main { min-height: 100vh; }
        .match-card {
            min-width: 280px;
        }
    </style>
</head>
<body class="bg-gray-900 text-gray-300">

<div class="flex">
    <?php include 'sidebar_menu.php'; ?>

    <main class="flex-1 p-6 lg:p-8 bg-gray-900/95">
        <div class="max-w-7xl mx-auto">
            <h1 class="text-3xl font-extrabold text-white mb-6 border-b border-gray-700 pb-3">
                <i class="fas fa-random text-cyan-400 mr-2"></i> Simple Match View
            </h1>
            
            <?php if ($error): ?>
                <div class="bg-red-900/50 border border-red-700 text-red-300 p-3 rounded-lg mb-4"><?php echo $error; ?></div>
            <?php endif; ?>
            
            <?php if ($success): ?>
                <div class="bg-green-900/50 border border-green-700 text-green-300 p-3 rounded-lg mb-4"><?php echo $success; ?></div>
            <?php endif; ?>

            <div class="bg-gray-800 p-6 rounded-xl shadow-xl border border-gray-700/60 mb-6">
                <h2 class="text-xl font-bold text-white mb-4">Match Overview (Round 1)</h2>
                <p class="text-lg mb-4">
                    <span class="font-semibold text-yellow-400">Tournament:</span> <?php echo htmlspecialchars($tournament_name); ?> <br>
                    <span class="font-semibold text-yellow-400">Game & Format:</span> <?php echo htmlspecialchars($game_name); ?> (<?php echo htmlspecialchars($format); ?>)
                </p>

                <?php if (empty($matches)): ?>
                    <p class="text-center text-lg text-yellow-400 py-6">
                        No random matches found for Round 1. Please generate matches first.
                        <br>
                        <a href="organizer_schedule_match.php?tournament_id=<?php echo $tournament_id; ?>&game_id=<?php echo $game_id; ?>&format=<?php echo $format; ?>" 
                           class="text-cyan-400 hover:text-cyan-300 font-semibold mt-2 inline-block">
                           <i class="fas fa-plus-circle mr-1"></i> Go to Schedule Match
                        </a>
                    </p>
                <?php else: ?>
                
                <div class="overflow-x-auto pb-4">
                    <div class="flex flex-wrap gap-6 justify-center">
                        <?php foreach ($matches as $match): ?>
                            <div class="match-card bg-gray-700 p-4 rounded-lg shadow-lg border-2 
                                <?php 
                                if ($match['status'] === 'completed') echo 'border-green-500'; 
                                else if ($match['status'] === 'scheduled') echo 'border-cyan-500';
                                else echo 'border-gray-500';
                                ?>">
                                <p class="text-sm font-bold text-gray-300 mb-2">Match #<?php echo $match['match_id']; ?> (Round 1)</p>
                                
                                <div class="p-2 mb-1 rounded font-semibold text-white bg-gray-600/70">
                                    <?php echo htmlspecialchars($match['team_a_name']); ?>
                                </div>
                                
                                <div class="p-2 mb-2 rounded font-semibold text-white bg-gray-600/70">
                                    <?php echo htmlspecialchars($match['team_b_name']); ?>
                                </div>
                                
                                <div class="mt-3 text-xs">
                                    <p class="font-medium text-cyan-300"><i class="far fa-clock"></i> <?php echo date('M d, H:i', strtotime($match['match_datetime'])); ?></p>
                                    <p class="text-gray-400 truncate" title="<?php echo htmlspecialchars($match['server_details']); ?>"><i class="fas fa-server"></i> <?php echo htmlspecialchars($match['server_details']); ?></p>
                                    <p class="mt-2 font-bold 
                                        <?php 
                                        if ($match['status'] === 'completed') echo 'text-green-400';
                                        else if ($match['status'] === 'scheduled') echo 'text-orange-400';
                                        else echo 'text-red-400';
                                        ?>">
                                        Status: <?php echo ucfirst($match['status']); ?>
                                    </p>
                                    <?php if ($match['winner_name']): ?>
                                        <p class="font-bold text-green-400 mt-1">Winner: <?php echo htmlspecialchars($match['winner_name']); ?></p>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                                    </div>

                <?php endif; ?>
            </div>
        </div>
    </main>
</div>
</body>
</html>