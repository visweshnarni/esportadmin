<?php
session_start();

include "config.php";


// --- 1. Security Check ---
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'player') {
    header('Location: index.php');
    exit();
}

// --- 2. Input Validation (Tournament ID) ---
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header('Location: player_tournaments.php');
    exit();
}

$tournament_id = (int)$_GET['id'];
$user_id = $_SESSION['user_id'];

$tournament_data = null;
$games_list = [];
$formats_list = [];
$db_error = false;
$error_message = '';

if ($conn->connect_error) {
    error_log("Database connection failed: " . $conn->connect_error);
    $db_error = true;
    $error_message = "Database connection error. Please try again later.";
} else {
    // --- 3. Fetch Base Tournament Data (Added banner URL and slug) ---
    $sql_main = "
        SELECT 
            tournament_id AS id, 
            tournament_name AS name, 
            prize_pool, 
            entry_fee, 
            start_date,
            registration_deadline AS registration_end_date,
            description, 
            status,
            tournament_banner_url,
            slug
        FROM tournaments
        WHERE tournament_id = ?
        LIMIT 1
    ";

    $stmt_main = $conn->prepare($sql_main); 
    
    if ($stmt_main === false) {
        error_log("SQL Prepare Error (Main): " . $conn->error);
        $db_error = true;
        $error_message = "Database query preparation failed.";
    } else {
        $stmt_main->bind_param("i", $tournament_id);
        $stmt_main->execute();
        $result_main = $stmt_main->get_result();

        if ($result_main->num_rows > 0) {
            $tournament_data = $result_main->fetch_assoc();
            
            // Format data
            $tournament_data['start_date_formatted'] = date('M d, Y', strtotime($tournament_data['start_date']));
            $tournament_data['reg_end_formatted'] = date('M d, Y h:i A', strtotime($tournament_data['registration_end_date']));
            $tournament_data['prize_pool_formatted'] = '₹ ' . number_format($tournament_data['prize_pool'], 0, '.', ',');
            $tournament_data['entry_fee_formatted'] = '₹ ' . number_format($tournament_data['entry_fee'], 0, '.', ',');
            
            // Banner URL (Using / for root-relative path)
            $tournament_data['banner_url'] = !empty($tournament_data['tournament_banner_url']) 
                ? '/' . htmlspecialchars($tournament_data['tournament_banner_url']) 
                : 'https://via.placeholder.com/1200x400/1e293b/d1d5db?text=Spotwon+Tournament+Banner';

            $is_registration_open = (strtotime($tournament_data['registration_end_date']) >= time() && $tournament_data['status'] === 'Open');
            $tournament_data['is_registration_open'] = $is_registration_open;
            
            // --- 4. Fetch Associated Games ---
            $sql_games = "
                SELECT g.game_name 
                FROM tournament_games tg
                JOIN games g ON tg.game_id = g.game_id
                WHERE tg.tournament_id = ?
            ";
            $stmt_games = $conn->prepare($sql_games);
            if ($stmt_games) {
                $stmt_games->bind_param("i", $tournament_id);
                $stmt_games->execute();
                $result_games = $stmt_games->get_result();
                while ($row = $result_games->fetch_assoc()) {
                    $games_list[] = htmlspecialchars($row['game_name']);
                }
                $stmt_games->close();
            } else {
                error_log("SQL Prepare Error (Games): " . $conn->error);
            }

            // --- 5. Fetch Associated Formats (e.g., Solo, Duo, Squad) ---
            $sql_formats = "
                SELECT format_name
                FROM tournament_formats
                WHERE tournament_id = ?
            ";
            $stmt_formats = $conn->prepare($sql_formats);
            if ($stmt_formats) {
                $stmt_formats->bind_param("i", $tournament_id);
                $stmt_formats->execute();
                $result_formats = $stmt_formats->get_result();
                while ($row = $result_formats->fetch_assoc()) {
                    $formats_list[] = htmlspecialchars($row['format_name']);
                }
                $stmt_formats->close();
            } else {
                error_log("SQL Prepare Error (Formats): " . $conn->error);
            }

            // --- 6. Check Player Registration Status (Placeholder) ---
            $tournament_data['is_registered'] = false;


        } else {
            $error_message = "Tournament not found.";
        }

        $stmt_main->close();
    }
    
    if (isset($conn) && $conn->ping()) {
        $conn->close();
    }
}

if (!$tournament_data && empty($error_message)) {
    $error_message = "Tournament data could not be loaded.";
}

// Convert lists to strings for display
$game_display = !empty($games_list) ? implode(' / ', $games_list) : 'N/A';
$format_display = !empty($formats_list) ? implode(' / ', $formats_list) : 'Not Specified';

?>
<!DOCTYPE html>
<html lang="en" class="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $tournament_data ? htmlspecialchars($tournament_data['name']) : 'Tournament Details'; ?> - Spotwon</title>
    
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css"/>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    
    <style>
        body { font-family: 'Inter', sans-serif; scrollbar-width: thin; scrollbar-color: #4b5563 #1f2937; }
        ::-webkit-scrollbar { width: 8px; }
        ::-webkit-scrollbar-track { background: #111827; }
        ::-webkit-scrollbar-thumb { background: #4b5563; border-radius: 10px; }
        ::-webkit-scrollbar-thumb:hover { background: #6b7280; }
        #sidebar, #main-content { transition: all 0.3s ease-in-out; }
        .sidebar-link-text { transition: opacity 0.2s ease-in-out, transform 0.2s ease-in-out; transform: translateX(0); white-space: nowrap; }
        #sidebar.collapsed .sidebar-link-text, #sidebar.collapsed #logo-text { opacity: 0; transform: translateX(-10px); pointer-events: none; }
        #toggleBtn i { transition: transform 0.3s ease; }
        #sidebar.collapsed #toggleBtn i { transform: rotate(180deg); }

        /* Custom Card Style for depth */
        .neon-card {
            background: #1f2937; /* Darker background */
            border: 1px solid rgba(59, 130, 246, 0.2); /* Light blue border */
            box-shadow: 0 0 10px rgba(6, 182, 212, 0.2), 0 0 5px rgba(59, 130, 246, 0.1);
        }
    </style>
</head>
<body class="bg-gray-900 text-gray-300">

<div class="flex">
    <?php include 'player_sidebar.php'; ?>
    <main id="main-content" class="flex-1 p-0 bg-gray-900/95">
        
        <?php if (!empty($error_message) || !$tournament_data): ?>
            <div class="p-6 lg:p-8 max-w-7xl mx-auto">
                <a href="player_tournaments.php" class="text-cyan-400 hover:text-cyan-300 mb-6 inline-flex items-center font-medium">
                    <i class="fas fa-arrow-left mr-2"></i> Back to Tournaments List
                </a>
                <div class="p-8 text-center bg-gray-800 rounded-xl shadow-lg mt-6">
                    <i class="fas fa-exclamation-triangle text-4xl text-red-500 mb-4"></i>
                    <p class="text-xl text-white font-medium"><?php echo htmlspecialchars($error_message); ?></p>
                </div>
            </div>
        <?php else: ?>
            
            <div class="relative bg-gray-800 shadow-2xl overflow-hidden">
                
                <div class="h-64 md:h-96 overflow-hidden">
                    <img 
                        src="<?php echo $tournament_data['tournament_banner_url']; ?>" 
                        alt="<?php echo htmlspecialchars($tournament_data['name']); ?> Banner" 
                        class="w-full h-full object-cover transform transition-transform duration-700 hover:scale-105"
                    >
                </div>
                
                <div class="absolute inset-0 bg-gradient-to-t from-gray-900/90 to-transparent flex flex-col justify-end p-6 lg:p-12">
                    <a href="player_tournaments.php" class="text-cyan-400 hover:text-cyan-300 mb-2 inline-flex items-center font-medium text-lg">
                        <i class="fas fa-arrow-left mr-3"></i> Tournaments List
                    </a>
                    <h1 class="text-5xl md:text-6xl font-extrabold text-white leading-tight drop-shadow-2xl">
                        <?php echo htmlspecialchars($tournament_data['name']); ?>
                    </h1>
                    <div class="flex flex-wrap gap-3 mt-3">
                        <span class="bg-cyan-600/20 text-cyan-400 text-sm font-semibold px-4 py-1 rounded-full border border-cyan-500/50">
                            <?php echo $game_display; ?>
                        </span>
                        <span class="bg-indigo-600/20 text-indigo-400 text-sm font-semibold px-4 py-1 rounded-full border border-indigo-500/50">
                            <?php echo $format_display; ?>
                        </span>
                    </div>
                </div>
            </div>

            <div class="max-w-7xl mx-auto p-6 lg:p-8 -mt-12 md:-mt-20 relative z-10">
                
                <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-10">
                    
                    <div class="neon-card p-5 rounded-xl border-t-4 border-cyan-500">
                        <h3 class="font-semibold text-sm text-gray-400 mb-2 uppercase tracking-widest flex items-center gap-2"><i class="fas fa-award text-cyan-400"></i> Prize Pool</h3>
                        <p class="text-3xl font-extrabold text-green-400"><?php echo htmlspecialchars($tournament_data['prize_pool_formatted']); ?></p>
                    </div>
                    
                    <div class="neon-card p-5 rounded-xl border-t-4 border-yellow-500">
                        <h3 class="font-semibold text-sm text-gray-400 mb-2 uppercase tracking-widest flex items-center gap-2"><i class="fas fa-coins text-yellow-400"></i> Entry Fee</h3>
                        <p class="text-3xl font-extrabold <?php echo ($tournament_data['entry_fee'] > 0) ? 'text-yellow-400' : 'text-green-400'; ?>">
                            <?php echo ($tournament_data['entry_fee'] > 0) ? htmlspecialchars($tournament_data['entry_fee_formatted']) : 'FREE'; ?>
                        </p>
                    </div>
                    
                    <div class="neon-card p-5 rounded-xl border-t-4 border-indigo-500">
                        <h3 class="font-semibold text-sm text-gray-400 mb-2 uppercase tracking-widest flex items-center gap-2"><i class="fas fa-calendar-day text-indigo-400"></i> Starts</h3>
                        <p class="text-2xl font-bold text-white"><?php echo htmlspecialchars($tournament_data['start_date_formatted']); ?></p>
                    </div>

                    <div class="neon-card p-5 rounded-xl border-t-4 border-red-500">
                        <h3 class="font-semibold text-sm text-gray-400 mb-2 uppercase tracking-widest flex items-center gap-2"><i class="fas fa-clock text-red-400"></i> Reg. Ends</h3>
                        <p class="text-2xl font-bold <?php echo $tournament_data['is_registration_open'] ? 'text-yellow-400' : 'text-red-400'; ?>"><?php echo htmlspecialchars($tournament_data['reg_end_formatted']); ?></p>
                    </div>
                </div>

                <div class="neon-card p-8 rounded-xl mb-10">
                    <h2 class="text-3xl font-extrabold text-white mb-4 border-b border-gray-700/50 pb-3 flex items-center gap-3">
                        <i class="fas fa-info-circle text-cyan-400"></i> Tournament Overview & Rules
                    </h2>
                    <div class="text-gray-400 leading-relaxed text-lg whitespace-pre-line">
                        <?php 
                            echo !empty($tournament_data['description']) 
                                ? nl2br(htmlspecialchars($tournament_data['description'])) 
                                : 'No detailed description or rule-set has been provided for this tournament yet. Please check back later.'; 
                        ?>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-8 mb-10">
                    <div class="neon-card p-6 rounded-xl border-l-4 border-cyan-500">
                        <h3 class="font-semibold text-2xl text-white mb-3 flex items-center gap-2"><i class="fas fa-calendar-check text-cyan-400"></i> Schedule & Timeline</h3>
                        <ul class="space-y-2 text-gray-400">
                            <li class="flex items-center gap-3"><i class="fas fa-hourglass-start text-indigo-400"></i> <span class="font-medium text-white">Start Date:</span> <?php echo htmlspecialchars($tournament_data['start_date_formatted']); ?></li>
                            <li class="flex items-center gap-3"><i class="fas fa-user-plus text-indigo-400"></i> <span class="font-medium text-white">Registration Deadline:</span> <?php echo htmlspecialchars($tournament_data['reg_end_formatted']); ?></li>
                            <li class="flex items-center gap-3"><i class="fas fa-play text-indigo-400"></i> <span class="font-medium text-white">Status:</span> <span class="uppercase font-bold text-yellow-400"><?php echo htmlspecialchars($tournament_data['status']); ?></span></li>
                        </ul>
                    </div>

                    <div class="neon-card p-6 rounded-xl border-l-4 border-cyan-500">
                        <h3 class="font-semibold text-2xl text-white mb-3 flex items-center gap-2"><i class="fas fa-info text-cyan-400"></i> Important Links</h3>
                        <ul class="space-y-2 text-gray-400">
                            <li class="text-lg"><a href="#" class="text-cyan-400 hover:text-cyan-300 font-medium"><i class="fas fa-gavel mr-2"></i> Official Rules PDF</a></li>
                            <li class="text-lg"><a href="#" class="text-cyan-400 hover:text-cyan-300 font-medium"><i class="fas fa-question-circle mr-2"></i> FAQ & Support</a></li>
                            <li class="text-lg"><a href="#" class="text-cyan-400 hover:text-cyan-300 font-medium"><i class="fas fa-users mr-2"></i> Discord Server Invite</a></li>
                        </ul>
                    </div>
                </div>
            </div>
            
            <div id="sticky-register" class="sticky bottom-0 bg-gray-900/90 backdrop-blur-md border-t border-gray-700/70 p-4 shadow-2xl z-30">
                <div class="max-w-7xl mx-auto flex justify-between items-center">
                    
                    <?php if ($tournament_data['is_registered']): ?>
                        <div class="text-xl font-bold text-green-400 flex items-center gap-3">
                            <i class="fas fa-check-circle text-3xl"></i> You are Registered!
                        </div>
                        <button disabled class="bg-gray-700 text-white font-bold py-3 px-8 rounded-lg cursor-not-allowed opacity-75 shadow-none">
                            Registered
                        </button>
                    <?php elseif (!$tournament_data['is_registration_open']): ?>
                        <div class="text-xl font-bold text-red-400 flex items-center gap-3">
                            <i class="fas fa-times-circle text-3xl"></i> Registration Closed
                        </div>
                        <button disabled class="bg-red-700 text-white font-bold py-3 px-8 rounded-lg cursor-not-allowed opacity-75 shadow-none">
                            Closed
                        </button>
                    <?php else: ?>
                        <div class="text-xl font-bold text-white">
                            <i class="fas fa-bolt text-yellow-400 mr-2"></i> Spots are limited!
                        </div>
                        <a href="register_tournament.php?tournament_id=<?php echo $tournament_data['id']; ?>" class="bg-green-600 text-white font-bold py-3 px-8 rounded-full hover:bg-green-700 transition-colors text-lg shadow-lg shadow-green-500/50 transform hover:scale-105">
                            <i class="fas fa-plus-circle mr-2"></i> Register Now
                        </a>
                    <?php endif; ?>
                </div>
            </div>

        <?php endif; ?>
    </main>
</div>

<script>
    // Sidebar Toggle Logic
    const toggleBtn = document.getElementById('toggleBtn');
    const sidebar = document.getElementById('sidebar');
    const mainContent = document.getElementById('main-content');
    const playerDashWidth = '260px';

    // 💡 Page load पर sidebar की स्थिति सेट करें
    const isCollapsed = localStorage.getItem('sidebarCollapsed') === 'true';
    if (isCollapsed) {
        sidebar.classList.add('collapsed');
        sidebar.style.minWidth = '80px';
        mainContent.style.marginLeft = '80px';
    } else {
        mainContent.style.marginLeft = playerDashWidth;
    }

    toggleBtn.addEventListener('click', () => {
        const isCurrentlyCollapsed = sidebar.classList.toggle('collapsed');
        
        if (isCurrentlyCollapsed) {
            sidebar.style.minWidth = '80px';
            mainContent.style.marginLeft = '80px';
            localStorage.setItem('sidebarCollapsed', 'true');
        } else {
            sidebar.style.minWidth = playerDashWidth;
            mainContent.style.marginLeft = playerDashWidth;
            localStorage.setItem('sidebarCollapsed', 'false');
        }
    });

</script>

</body>
</html>