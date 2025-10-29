<?php
session_start();

include "config.php";


if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'player') {
    header('Location: index.php');
    exit();
}

$user_id = $_SESSION['user_id'];

// The structure will be changed to group games under one tournament ID
$tournaments_raw = [];
$tournaments_grouped = [];
$db_error = false;
$error_message = ''; // Initialize error message

if ($conn->connect_error) {
    error_log("Database connection failed: " . $conn->connect_error);
    $db_error = true;
    $error_message = "Database connection error. Please try again later.";
} else {
    
    // 💡 Query remains mostly the same, but we fetch all game rows
    $sql = "
        SELECT 
            t.tournament_id AS id,
            t.tournament_name AS name,
            g.game_name AS game_name, 
            t.prize_pool, 
            t.start_date,
            t.registration_deadline AS registration_end_date,
            t.description, -- 💡 Assuming you have a description column
            t.tournament_banner_url    -- 💡 Assuming you have an image_url column
        FROM tournaments t
        JOIN tournament_games tg ON t.tournament_id = tg.tournament_id
        JOIN games g ON tg.game_id = g.game_id
        WHERE t.registration_deadline >= NOW()
        AND t.status ='Open'
        ORDER BY t.start_date ASC, t.tournament_id ASC
    ";

    $result = $conn->query($sql);

    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $tournaments_raw[] = $row;
        }

        // 🔄 PHP Logic: Group the tournaments by their ID
        foreach ($tournaments_raw as $t) {
            $tournament_id = $t['id'];

            if (!isset($tournaments_grouped[$tournament_id])) {
                // Initialize the tournament entry if it's the first time we see this ID
                $tournaments_grouped[$tournament_id] = [
                    'id' => $t['id'],
                    'name' => $t['name'],
                    'prize_pool_formatted' => '₹ ' . number_format($t['prize_pool'], 0, '.', ','),
                    'start_date_formatted' => date('M d, Y', strtotime($t['start_date'])),
                    'reg_end_formatted' => date('M d, Y h:i A', strtotime($t['registration_end_date'])),
                    // 💡 New fields for Pomphlet Style
                    'description' => htmlspecialchars($t['description'] ?? 'Join the ultimate battle! Sharpen your skills and compete for massive prizes in this grand eSports event.'),
                    'image_url' => htmlspecialchars($t['tournament_banner_url'] ?? 'https://via.placeholder.com/800x300?text=Tournament+Banner'), // Placeholder Image
                    'games' => [], // This will hold all games for this single tournament
                ];
            }
            
            // Add the game name to the list of games for this tournament
            $tournaments_grouped[$tournament_id]['games'][] = htmlspecialchars($t['game_name']);
        }

    } else {
        error_log("Tournament fetch error: " . $conn->error);
        $db_error = true;
        $error_message = "Could not fetch tournaments: " . $conn->error;
    }

    // $conn->close(); // If you use persistent connection or other includes use it, otherwise keep it here.
}

// Convert grouped array back to a simple indexed array for the HTML loop
$tournaments = array_values($tournaments_grouped);
?>
<!DOCTYPE html>
<html lang="en" class="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Open Tournaments - Spotwon</title>
    
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css"/>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    
    <style>
        body { font-family: 'Inter', sans-serif; scrollbar-width: thin; scrollbar-color: #4b5563 #1f2937; }
        ::-webkit-scrollbar { width: 8px; }
        ::-webkit-scrollbar-track { background: #111827; }
        ::-webkit-scrollbar-thumb { background: #4b5563; border-radius: 10px; }
        ::-webkit-scrollbar-thumb:hover { background: #6b7280; }
        /* Toggle feature classes kept for design consistency */
        #sidebar, #main-content { transition: all 0.3s ease-in-out; }
        .sidebar-link-text { transition: opacity 0.2s ease-in-out, transform 0.2s ease-in-out; transform: translateX(0); white-space: nowrap; }
        #sidebar.collapsed .sidebar-link-text, #sidebar.collapsed #logo-text { opacity: 0; transform: translateX(-10px); pointer-events: none; }
        #toggleBtn i { transition: transform 0.3s ease; }
        #sidebar.collapsed #toggleBtn i { transform: rotate(180deg); }
        
        /* New Pomphlet Card Styling */
        .pomphlet-card-grid {
            grid-template-columns: 2fr 1fr; /* Image takes 2/3, Details take 1/3 */
        }
        @media (max-width: 768px) {
            .pomphlet-card-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body class="bg-gray-900 text-gray-300">

<div class="flex">
   <?php include 'player_sidebar.php'; ?>
     <main id="main-content" class="flex-1 p-6 lg:p-8 bg-gray-900/95">
         <div class="max-w-7xl mx-auto">
             <h1 class="text-3xl font-bold text-white mb-6 flex items-center gap-3">
                 <i class="fas fa-trophy text-cyan-400"></i> Open Tournaments
             </h1>

             <?php if ($db_error): ?>
                 <div class="p-4 mb-4 rounded-lg bg-red-600/30 text-red-400 font-medium">
                     <?php echo htmlspecialchars($error_message); ?>
                 </div>
             <?php elseif (empty($tournaments)): ?>
                 <div class="p-8 text-center bg-gray-800 rounded-lg shadow-lg">
                     <i class="fas fa-info-circle text-4xl text-yellow-500 mb-4"></i>
                     <p class="text-xl text-white font-medium">No open tournaments are currently available.</p>
                     <p class="text-gray-400 mt-2">New tournaments will be announced soon!</p>
                 </div>
             <?php else: ?>
                
                <div class="space-y-8">
                    <?php foreach ($tournaments as $tournament): 
                        $game_list = implode(', ', $tournament['games']);
                    ?>
                        
                        <div class="bg-gray-800 rounded-xl shadow-2xl border border-gray-700/60 overflow-hidden hover:shadow-cyan-500/50 transition-shadow duration-300">
                            
                            <div class="relative h-48 md:h-64 overflow-hidden">
                                <img 
                                    src="<?php echo $tournament['image_url']; ?>" 
                                    alt="<?php echo htmlspecialchars($tournament['name']); ?> Banner" 
                                    class="w-full h-full object-cover transition-transform duration-500 hover:scale-105"
                                >
                                <div class="absolute inset-0 bg-black/40 flex items-end p-6">
                                    <h2 class="text-4xl font-extrabold text-white leading-tight drop-shadow-lg"><?php echo htmlspecialchars($tournament['name']); ?></h2>
                                </div>
                            </div>

                            <div class="grid grid-cols-1 md:grid-cols-3 gap-6 p-6">
                                
                                <div class="md:col-span-2">
                                    <h3 class="text-xl font-semibold text-white mb-2">Tournament Overview</h3>
                                    <p class="text-gray-400 mb-4 line-clamp-3">
                                        <?php echo $tournament['description']; ?>
                                    </p>
                                    
                                    <div class="flex flex-wrap gap-2 items-center">
                                        <span class="text-sm font-medium text-gray-300">Supported Games:</span>
                                        <span class="bg-cyan-500/20 text-cyan-400 text-sm font-semibold px-3 py-1 rounded-full uppercase">
                                            <?php echo htmlspecialchars($game_list); ?>
                                        </span>
                                    </div>
                                </div>

                                <div class="md:col-span-1 border-t md:border-t-0 md:border-l border-gray-700 md:pl-6 pt-6 md:pt-0">
                                    <h3 class="text-xl font-semibold text-white mb-3">Key Details</h3>
                                    <div class="space-y-3 text-gray-400">
                                        
                                        <p class="flex items-center gap-2 text-xl font-bold text-green-400">
                                            <i class="fas fa-trophy"></i> Prize Pool: <span class="text-white"><?php echo htmlspecialchars($tournament['prize_pool_formatted']); ?></span>
                                        </p>
                                        <p class="flex items-center gap-2 text-sm">
                                            <i class="fas fa-calendar-check w-5 text-cyan-400"></i> Starts: 
                                            <span class="font-medium text-white"><?php echo htmlspecialchars($tournament['start_date_formatted']); ?></span>
                                        </p>
                                        <p class="flex items-center gap-2 text-sm text-red-400">
                                            <i class="fas fa-clock w-5"></i> Reg. Ends: 
                                            <span class="font-medium text-white"><?php echo htmlspecialchars($tournament['reg_end_formatted']); ?></span>
                                        </p>
                                    </div>
                                    
                                    <div class="mt-6 flex flex-col space-y-3">
                                        <a href="register_tournament.php?tournament_id=<?php echo $tournament['id']; ?>" class="w-full text-center bg-cyan-600 text-white font-bold py-2 px-4 rounded-lg hover:bg-cyan-700 transition-colors">
                                            <i class="fas fa-sign-in-alt mr-1"></i> Register Now
                                        </a>
                                        <a href="tournament_details.php?id=<?php echo $tournament['id']; ?>" class="w-full text-center text-sm font-medium text-gray-400 hover:text-cyan-400 transition-colors">
                                            Full Rules & Details
                                        </a>
                                    </div>
                                </div>

                            </div>
                        </div>

                    <?php endforeach; ?>
                </div>

            <?php endif; ?>
        </div>
    </main>
</div>

<script>
    // Toggle feature code हटा दिया गया है, जैसा कि आपने अनुरोध किया था।
</script>

</body>
</html>