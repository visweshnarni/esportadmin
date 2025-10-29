<?php
include "config.php";

$slug = $_GET['slug'] ?? ''; 

if (empty($slug)) {
    header("HTTP/1.0 400 Bad Request");
    die("Error: Tournament identifier (slug) is missing.");
}

$tournament = null;
$games = [];
$formats = [];
$organizer_info = ['name' => 'Unknown Organizer', 'location' => 'N/A', 'logo' => ''];


// 1. Fetch Tournament Basic Details
$stmt = $conn->prepare("SELECT tournament_id, organizer_user_id, tournament_name, description, max_teams, entry_fee, prize_pool, start_date, registration_deadline, status, tournament_banner_url FROM tournaments WHERE slug = ?");
$stmt->bind_param("s", $slug);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    $tournament = $result->fetch_assoc();
    $tournament_id = $tournament['tournament_id'];
    $organizer_id = $tournament['organizer_user_id'];

    // 2. Fetch Organizer Club Details
    $org_stmt = $conn->prepare("SELECT club_name, city, state, club_logo_url FROM organizer_profiles WHERE user_id = ?");
    $org_stmt->bind_param("i", $organizer_id);
    $org_stmt->execute();
    $org_result = $org_stmt->get_result();
    
    if ($org_result->num_rows > 0) {
        $org_data = $org_result->fetch_assoc();
        $location = trim(($org_data['city'] ?? '') . (!empty($org_data['state']) ? ', ' . $org_data['state'] : ''));
        $organizer_info = [
            'name' => htmlspecialchars($org_data['club_name'] ?? 'Organizer Club'),
            'location' => htmlspecialchars($location ?: 'Global Event'),
            'logo' => htmlspecialchars($org_data['club_logo_url'] ?? 'https://placehold.co/50x50?text=O')
        ];
    }
    $org_stmt->close();
    
    // 3. Associated Games Fetch
    $game_stmt = $conn->prepare("
        SELECT g.game_name 
        FROM tournament_games tg
        JOIN games g ON tg.game_id = g.game_id
        WHERE tg.tournament_id = ?
    ");
    $game_stmt->bind_param("i", $tournament_id);
    $game_stmt->execute();
    $game_result = $game_stmt->get_result();
    while($row = $game_result->fetch_assoc()) {
        $games[] = $row['game_name'];
    }
    $game_stmt->close();
    
    // 4. Associated Formats Fetch
    $format_stmt = $conn->prepare("
        SELECT format_name 
        FROM tournament_formats 
        WHERE tournament_id = ?
    ");
    $format_stmt->bind_param("i", $tournament_id);
    $format_stmt->execute();
    $format_result = $format_stmt->get_result();
    while($row = $format_result->fetch_assoc()) {
        $formats[] = $row['format_name'];
    }
    $format_stmt->close();

} else {
    $conn->close();
    header("HTTP/1.0 404 Not Found");
    die("Error 404: Tournament not found.");
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $tournament['tournament_name']; ?> Details</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css"/>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700;800&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Poppins', sans-serif; }
        .gradient-overlay {
            background: linear-gradient(to top, rgba(17, 24, 39, 1) 0%, rgba(17, 24, 39, 0) 100%);
        }
        /* Custom card style for unique hover effect */
        .detail-card {
            transition: transform 0.2s, box-shadow 0.2s;
        }
        .detail-card:hover {
            transform: translateY(-4px); /* Slight lift animation */
            box-shadow: 0 15px 25px rgba(249, 115, 22, 0.3); /* Orange glow effect */
        }
        /* Make form elements and text slightly smaller for desktop */
        .text-sm-desktop {
            font-size: 0.875rem; /* Equivalent to text-sm */
        }
        /* Animation for the Register Button */
        .register-btn {
            animation: pulse-shadow 2s infinite;
        }
        @keyframes pulse-shadow {
            0% { box-shadow: 0 0 0 0 rgba(34, 197, 94, 0.4); }
            70% { box-shadow: 0 0 0 10px rgba(34, 197, 94, 0); }
            100% { box-shadow: 0 0 0 0 rgba(34, 197, 94, 0); }
        }
    </style>
</head>
<body class="bg-gray-900 text-gray-300">

<div class="max-w-6xl mx-auto bg-gray-800 rounded-xl shadow-2xl overflow-hidden mt-6 mb-10 text-sm-desktop">
    
    <div class="relative h-60 md:h-80 w-full">
        <?php if (!empty($tournament['tournament_banner_url'])): ?>
            <img src="<?php echo htmlspecialchars($tournament['tournament_banner_url']); ?>" 
                 alt="<?php echo $tournament['tournament_name']; ?> Banner" 
                 class="w-full h-full object-cover">
        <?php else: ?>
            <div class="flex items-center justify-center h-full text-3xl text-gray-500 bg-gray-700/70">
                Tournament Flag Missing
            </div>
        <?php endif; ?>
        
        <div class="absolute inset-0 gradient-overlay flex flex-col justify-end p-6 md:p-10">
            <h1 class="text-4xl md:text-5xl font-extrabold text-white leading-tight drop-shadow-md">
                <?php echo $tournament['tournament_name']; ?>
            </h1>
            <div class="flex items-center mt-2 text-sm md:text-base">
                <span class="px-3 py-1 bg-green-500 rounded-full font-bold text-gray-900 shadow-lg uppercase text-xs mr-3">
                    <?php echo htmlspecialchars($tournament['status']); ?>
                </span>
                <span class="text-gray-400">#ID: <?php echo $tournament_id; ?></span>
            </div>
        </div>
    </div>
    
    <div class="p-6 md:p-10">
        
        <div class="grid grid-cols-2 md:grid-cols-4 gap-6 mb-10">
            
            <div class="bg-gray-700/70 p-4 rounded-xl text-center shadow-md detail-card">
                <p class="text-xs font-semibold text-gray-400 mb-1">Total Prize Pool 🏆</p>
                <p class="text-xl font-extrabold text-yellow-400">₹ <?php echo number_format($tournament['prize_pool'] ?? 0, 0); ?></p>
            </div>
            
            <div class="bg-gray-700/70 p-4 rounded-xl text-center shadow-md detail-card">
                <p class="text-xs font-semibold text-gray-400 mb-1">Entry Fee 🎟️</p>
                <p class="text-xl font-extrabold text-white">₹ <?php echo number_format($tournament['entry_fee'] ?? 0, 0); ?></p>
            </div>

            <div class="bg-gray-700/70 p-4 rounded-xl text-center shadow-md detail-card">
                <p class="text-xs font-semibold text-gray-400 mb-1">Slots Available 👥</p>
                <p class="text-xl font-extrabold text-white"><?php echo htmlspecialchars($tournament['max_teams'] ?? 'N/A'); ?></p>
            </div>

            <div class="bg-gray-700/70 p-4 rounded-xl flex items-center shadow-md detail-card">
                <img class="w-8 h-8 rounded-full mr-3 border border-gray-600 object-cover" src="<?php echo $organizer_info['logo']; ?>" alt="Org Logo">
                <div class="truncate">
                    <p class="text-xs font-semibold text-gray-400">Organized by</p>
                    <p class="text-sm font-bold text-white truncate"><?php echo $organizer_info['name']; ?></p>
                </div>
            </div>
        </div>
        
        <div class="p-6 bg-gray-800 rounded-xl shadow-inner border border-gray-700 mb-10 flex flex-col md:flex-row justify-between items-center">
            <div class="flex-1">
                <h3 class="text-base font-bold text-white mb-2"><i class="fas fa-calendar-alt mr-2 text-orange-400"></i> Event Timeline</h3>
                <p class="text-sm mb-1"><span class="font-semibold text-gray-300">Starts:</span> <span class="text-green-300"><?php echo date('F j, Y', strtotime($tournament['start_date'])); ?></span></p>
                <p class="text-sm text-red-300"><span class="font-semibold text-gray-300">Registration Closes:</span> <?php echo date('F j, Y', strtotime($tournament['registration_deadline'])); ?></p>
            </div>
           <a href="index.php?tournament_id=<?php echo $tournament_id; ?>" class="mt-4 md:mt-0 inline-block bg-green-600 text-white font-bold py-2.5 px-6 rounded-lg hover:bg-green-700 transition-all duration-300 text-base shadow-xl register-btn">
    <i class="fas fa-sign-in-alt mr-2"></i> Register Now
</a>
        </div>

        
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
            
            <div class="lg:col-span-2">
                <h2 class="text-xl font-bold text-white mb-4 border-b border-gray-700 pb-2"><i class="fas fa-info-circle mr-2 text-blue-400"></i> Tournament Overview</h2>
                <div class="text-gray-400 leading-relaxed bg-gray-700/30 p-4 rounded-lg text-sm-desktop">
                    <?php echo nl2br(htmlspecialchars($tournament['description'])); ?>
                </div>
            </div>
            
            <div class="lg:col-span-1 space-y-6">
                
                <div class="bg-gray-700 p-4 rounded-lg shadow-md border-l-4 border-blue-500">
                    <h3 class="text-lg font-bold text-white mb-3 border-b border-gray-600 pb-2"><i class="fas fa-gamepad mr-2 text-orange-400"></i> Games</h3>
                    <ul class="space-y-2 text-sm-desktop">
                        <?php if (count($games) > 0): ?>
                            <?php foreach ($games as $game): ?>
                                <li class="text-gray-300 flex items-center"><i class="fas fa-dot-circle text-orange-500 text-xs mr-2"></i><?php echo htmlspecialchars($game); ?></li>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <li class="text-gray-500">No games specified.</li>
                        <?php endif; ?>
                    </ul>
                </div>
                
                <div class="bg-gray-700 p-4 rounded-lg shadow-md border-l-4 border-purple-500">
                    <h3 class="text-lg font-bold text-white mb-3 border-b border-gray-600 pb-2"><i class="fas fa-list-ol mr-2 text-purple-400"></i> Formats</h3>
                    <div class="flex flex-wrap gap-2 text-sm-desktop">
                        <?php if (count($formats) > 0): ?>
                            <?php foreach ($formats as $format): ?>
                                <span class="px-3 py-1 bg-purple-600 rounded-full text-xs font-semibold text-white shadow-md"><?php echo htmlspecialchars($format); ?></span>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <span class="text-gray-500 text-sm">No formats specified.</span>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
        
    </div>
</div>

</body>
</html>