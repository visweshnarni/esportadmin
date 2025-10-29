<?php
session_start();
include "config.php";

$organizer_id = $_SESSION['user_id'] ?? 1;
// 1. Check for Tournament ID
$tournament_id = $_GET['id'] ?? null;
if (empty($tournament_id) || !is_numeric($tournament_id)) {
    header('Location: manage_tournaments.php?message=Invalid tournament ID.&status=error');
    exit;
}

$tournament = [];
$all_games = [];
$selected_game_ids = [];
$all_formats = [];
$selected_formats = [];

// 2. Fetch Basic Tournament Details
$basic_query = "SELECT * FROM tournaments WHERE tournament_id = ? AND organizer_user_id = ?";
$basic_stmt = $conn->prepare($basic_query);
$basic_stmt->bind_param("ii", $tournament_id, $organizer_id);
$basic_stmt->execute();
$basic_result = $basic_stmt->get_result();

if ($basic_result->num_rows === 0) {
    header('Location: manage_tournaments.php?message=Tournament not found or you do not have permission to edit it.&status=error');
    exit;
}
$tournament = $basic_result->fetch_assoc();
$basic_stmt->close();

// Default Banner URL set for display
$current_banner_url = !empty($tournament['tournament_banner_url']) 
    ? htmlspecialchars($tournament['tournament_banner_url']) 
    : 'https://placehold.co/800x200?text=No+Banner+Set';


// 3. Fetch All Available Games
$game_query = "SELECT game_id, game_name FROM games ORDER BY game_name";
$game_result = $conn->query($game_query);
if ($game_result) {
    while($row = $game_result->fetch_assoc()) {
        $all_games[] = $row;
    }
}

// 4. Fetch Selected Games (from joining table)
$selected_games_query = "SELECT game_id FROM tournament_games WHERE tournament_id = ?";
$selected_games_stmt = $conn->prepare($selected_games_query);
$selected_games_stmt->bind_param("i", $tournament_id);
$selected_games_stmt->execute();
$selected_games_result = $selected_games_stmt->get_result();
if ($selected_games_result) {
    while($row = $selected_games_result->fetch_assoc()) {
        $selected_game_ids[] = $row['game_id'];
    }
}
$selected_games_stmt->close();


// 5. Fetch All Available Formats (from master formats table)
$format_query = "SELECT format_name FROM team_formats ORDER BY format_name";
$format_result = $conn->query($format_query);
if ($format_result) {
    while($row = $format_result->fetch_assoc()) {
        $all_formats[] = $row['format_name'];
    }
}

// 6. Fetch Selected Formats (from joining table)
$selected_formats_query = "SELECT format_name FROM tournament_formats WHERE tournament_id = ?";
$selected_formats_stmt = $conn->prepare($selected_formats_query);
$selected_formats_stmt->bind_param("i", $tournament_id);
$selected_formats_stmt->execute();
$selected_formats_result = $selected_formats_stmt->get_result();
if ($selected_formats_result) {
    while($row = $selected_formats_result->fetch_assoc()) {
        $selected_formats[] = $row['format_name'];
    }
}
$selected_formats_stmt->close();


// 7. Fetch Club Details (for display)
$club = [];
$club_stmt = $conn->prepare("SELECT club_name, city, state, club_logo_url FROM organizer_profiles WHERE user_id = ?");
$club_stmt->bind_param("i", $organizer_id);
$club_stmt->execute();
$club_result = $club_stmt->get_result();

if ($club_result->num_rows > 0) {
    $club_data = $club_result->fetch_assoc();
    $location_display = trim(($club_data['city'] ?? '') . (!empty($club_data['state']) ? ', ' . $club_data['state'] : ''));

    $club = [
        'club_name' => $club_data['club_name'] ?? 'Organizer Club',
        'location' => $location_display ?: 'N/A',
        'club_logo' => $club_data['club_logo_url'] ?? 'https://placehold.co/100x100?text=C',
    ];
} else {
    $club = [
        'club_name' => 'Default Esports Club',
        'location' => 'Unknown',
        'club_logo' => 'https://placehold.co/100x100?text=C',
    ];
}
$club_stmt->close();

$conn->close();

$club_logo_src = $club['club_logo'];
$message = $_GET['message'] ?? null;
$status = $_GET['status'] ?? null;
?>
<!DOCTYPE html>
<html lang="en" class="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit <?php echo htmlspecialchars($tournament['tournament_name'] ?? 'Tournament'); ?></title>
    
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
        
        /* NEW: Style for banner preview in the right column */
        #banner-preview-img {
            max-height: 150px; /* Adjusted height for better fit in 1/3 column */
            width: 100%;
            object-fit: cover;
            border-radius: 4px;
        }
    </style>
</head>
<body class="bg-gray-900 text-gray-300">

<div class="flex">
    
    <?php include 'sidebar_menu.php'; ?>
    <main id="main-content" class="main-content flex-1 p-6 lg:p-8 ml-[260px] bg-gray-900/95">
        <div class="max-w-4xl mx-auto">
            <h1 class="text-3xl font-bold text-white mb-6">Edit Tournament: <span class="text-orange-400"><?php echo htmlspecialchars($tournament['tournament_name'] ?? ''); ?></span></h1>

            <div class="bg-gray-800 rounded-lg shadow-lg p-6 flex items-center gap-6 mb-8 border-l-4 border-orange-400">
                <img class="w-16 h-16 rounded-full border-2 border-gray-700 object-cover" src="<?php echo $club_logo_src; ?>" alt="Club Logo">
                <div class="flex-1">
                    <h2 class="text-xl font-bold text-white"><?php echo htmlspecialchars($club['club_name']); ?></h2>
                    <p class="text-gray-400 text-sm"><i class="fas fa-user-shield mr-1"></i>Tournament ID: **<?php echo $tournament_id; ?>**</p>
                    <p class="text-gray-500 text-xs"><i class="fas fa-map-marker-alt mr-1"></i><?php echo htmlspecialchars($club['location']); ?></p>
                </div>
            </div>

            <?php if ($message): ?>
                <div class="p-4 mb-6 rounded-lg <?php echo $status == 'success' ? 'bg-green-500/20 text-green-300 border border-green-500' : 'bg-red-500/20 text-red-300 border border-red-500'; ?>" role="alert">
                    <i class="fas <?php echo $status == 'success' ? 'fa-check-circle' : 'fa-exclamation-triangle'; ?> mr-2"></i>
                    <?php echo htmlspecialchars($message); ?>
                </div>
            <?php endif; ?>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">

                <div class="md:col-span-2 bg-gray-800 rounded-lg shadow-lg p-6 order-2 md:order-1">
                    <h2 class="text-xl font-bold text-white mb-4 border-b border-gray-700 pb-2 flex items-center">
                        <i class="fas fa-info-circle mr-2 text-orange-400"></i> Tournament General Details
                    </h2>

                    <form action="process_edit_tournament.php" method="POST" id="tournament-form">
                        <input type="hidden" name="tournament_id" value="<?php echo $tournament_id; ?>">
                        <input type="hidden" name="organizer_id" value="<?php echo $organizer_id; ?>">

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
                            <div class="sm:col-span-2">
                                <label for="tournament_name" class="block text-sm font-medium text-gray-400 mb-2">Tournament Name *</label>
                                <input type="text" id="tournament_name" name="tournament_name" required 
                                    value="<?php echo htmlspecialchars($tournament['tournament_name']); ?>"
                                    class="w-full p-3 bg-gray-700 border border-gray-600 rounded-lg focus:ring-orange-500 focus:border-orange-500 text-white">
                            </div>
                            
                            <div>
                                <label class="block text-sm font-medium text-gray-400 mb-2">Games (Select one or more) *</label>
                                <div class="bg-gray-700 border border-gray-600 rounded-lg p-3 grid grid-cols-2 gap-2 text-white h-40 overflow-y-auto">
                                    <?php if (count($all_games) > 0): ?>
                                        <?php foreach ($all_games as $game): ?>
                                            <?php 
                                                $is_checked = in_array($game['game_id'], $selected_game_ids) ? 'checked' : ''; 
                                            ?>
                                            <label class="inline-flex items-center">
                                                <input type="checkbox" name="game_ids[]" value="<?php echo htmlspecialchars($game['game_id']); ?>" 
                                                    <?php echo $is_checked; ?>
                                                    class="form-checkbox h-4 w-4 text-orange-500 bg-gray-600 border-gray-500 rounded focus:ring-orange-500">
                                                <span class="ml-2 text-sm"><?php echo htmlspecialchars($game['game_name']); ?></span>
                                            </label>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <p class="text-sm text-red-400 col-span-2">No games found in database.</p>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <div>
                                <label class="block text-sm font-medium text-gray-400 mb-2">Team Format (Select one or more) *</label>
                                <div class="bg-gray-700 border border-gray-600 rounded-lg p-3 flex flex-col gap-2 text-white h-40 overflow-y-auto">
                                    <?php if (count($all_formats) > 0): ?>
                                        <?php foreach ($all_formats as $format): ?>
                                            <?php 
                                                $is_checked = in_array($format, $selected_formats) ? 'checked' : ''; 
                                            ?>
                                            <label class="inline-flex items-center">
                                                <input type="checkbox" name="formats[]" value="<?php echo htmlspecialchars($format); ?>" 
                                                    <?php echo $is_checked; ?>
                                                    class="form-checkbox h-4 w-4 text-orange-500 bg-gray-600 border-gray-500 rounded focus:ring-orange-500">
                                                <span class="ml-2 text-sm"><?php echo htmlspecialchars($format); ?></span>
                                            </label>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <p class="text-sm text-red-400">No team formats found in database.</p>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div> <div class="grid grid-cols-3 gap-6 mt-6">
                            <div>
                                <label for="max_teams" class="block text-sm font-medium text-gray-400 mb-2">Max Teams *</label>
                                <input type="number" id="max_teams" name="max_teams" min="4" max="256" required 
                                    value="<?php echo htmlspecialchars($tournament['max_teams']); ?>"
                                    class="w-full p-3 bg-gray-700 border border-gray-600 rounded-lg focus:ring-orange-500 focus:border-orange-500 text-white">
                            </div>

                            <div>
                                <label for="entry_fee" class="block text-sm font-medium text-gray-400 mb-2">Entry Fee (INR) *</label>
                                <input type="number" id="entry_fee" name="entry_fee" min="0" required 
                                    value="<?php echo htmlspecialchars($tournament['entry_fee']); ?>"
                                    class="w-full p-3 bg-gray-700 border border-gray-600 rounded-lg focus:ring-orange-500 focus:border-orange-500 text-white">
                            </div>

                            <div>
                                <label for="prize_pool" class="block text-sm font-medium text-gray-400 mb-2">Prize Pool (INR) *</label>
                                <input type="number" id="prize_pool" name="prize_pool" min="1000" required 
                                    value="<?php echo htmlspecialchars($tournament['prize_pool']); ?>"
                                    class="w-full p-3 bg-gray-700 border border-gray-600 rounded-lg focus:ring-orange-500 focus:border-orange-500 text-white">
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-6 mt-6">
                            <div>
                                <label for="start_date" class="block text-sm font-medium text-gray-400 mb-2">Start Date *</label>
                                <input type="date" id="start_date" name="start_date" required 
                                    value="<?php echo (new DateTime($tournament['start_date']))->format('Y-m-d'); ?>"
                                    class="w-full p-3 bg-gray-700 border border-gray-600 rounded-lg focus:ring-orange-500 focus:border-orange-500 text-white">
                            </div>

                            <div>
                                <label for="reg_deadline" class="block text-sm font-medium text-gray-400 mb-2">Registration Deadline *</label>
                                <input type="date" id="reg_deadline" name="reg_deadline" required 
                                    value="<?php echo (new DateTime($tournament['registration_deadline']))->format('Y-m-d'); ?>"
                                    class="w-full p-3 bg-gray-700 border border-gray-600 rounded-lg focus:ring-orange-500 focus:border-orange-500 text-white">
                            </div>
                        </div>

                        <div class="mt-6">
                            <label for="description" class="block text-sm font-medium text-gray-400 mb-2">Tournament Description</label>
                            <textarea id="description" name="description" rows="4" class="w-full p-3 bg-gray-700 border border-gray-600 rounded-lg focus:ring-orange-500 focus:border-orange-500 text-white" placeholder="Mention rules, prize distribution, and schedule."><?php echo htmlspecialchars($tournament['description']); ?></textarea>
                        </div>

                        <div class="mt-8">
                            <button type="submit" class="w-full bg-orange-600 text-white font-bold py-3 px-4 rounded-lg hover:bg-orange-700 transition-colors duration-200 text-lg flex items-center justify-center">
                                <i class="fas fa-save mr-2"></i> Update Tournament Details
                            </button>
                        </div>
                    </form>
                </div>

                <div class="md:col-span-1 bg-gray-800 rounded-lg shadow-lg p-6 space-y-4 order-1 md:order-2 border-b border-gray-700 md:border-b-0 md:border-l md:pl-6">
                    <h2 class="text-xl font-bold text-white mb-4 border-b border-gray-700 pb-2 flex items-center">
                        <i class="fas fa-image mr-2 text-orange-400"></i> Banner
                    </h2>

                    <div>
                        <p class="text-sm font-medium text-gray-400 mb-2">Current Banner Preview</p>
                        <div class="w-full bg-gray-700 rounded-lg overflow-hidden border border-gray-600">
                            <img id="banner-preview-img" src="<?php echo $current_banner_url; ?>" alt="Tournament Banner" 
                                class="w-full h-full object-cover">
                        </div>
                    </div>

                    <form action="process_edit_tournament_banner.php" method="POST" enctype="multipart/form-data" class="space-y-4">
                        <input type="hidden" name="tournament_id" value="<?php echo $tournament_id; ?>">
                        
                        <div>
                            <label for="tournament_banner" class="block text-sm font-medium text-gray-400 mb-2">Upload New Banner</label>
                            <input type="file" id="tournament_banner" name="tournament_banner" accept="image/*" required
                                class="w-full text-sm text-gray-300
                                file:mr-4 file:py-2 file:px-4
                                file:rounded-full file:border-0
                                file:text-sm file:font-semibold
                                file:bg-orange-500 file:text-white
                                hover:file:bg-orange-600 transition duration-150">
                            <p class="mt-1 text-xs text-gray-500">JPG, PNG or GIF (Max 5MB).</p>
                        </div>

                        <button type="submit" class="w-full bg-green-600 text-white font-bold py-2 px-4 rounded-lg hover:bg-green-700 transition-colors duration-200 flex items-center justify-center">
                            <i class="fas fa-upload mr-2"></i> Update Banner
                        </button>
                    </form>
                    
                    <?php if (!empty($tournament['tournament_banner_url']) && strpos($tournament['tournament_banner_url'], 'placehold.co') === false): ?>
                    <form action="process_edit_tournament_banner.php" method="POST" onsubmit="return confirm('Are you sure you want to remove the banner?');" class="mt-3">
                        <input type="hidden" name="tournament_id" value="<?php echo $tournament_id; ?>">
                        <input type="hidden" name="action" value="remove_banner">
                        <button type="submit" class="w-full text-red-400 text-sm py-1 rounded-lg hover:text-red-500 transition-colors duration-200">
                            <i class="fas fa-trash-alt mr-1"></i> Remove Current Banner
                        </button>
                    </form>
                    <?php endif; ?>
                </div>

            </div> </div>
    </main>
</div>

<script>
    const toggleBtn = document.getElementById('toggleBtn');
    const sidebar = document.getElementById('sidebar');
    const mainContent = document.getElementById('main-content');
    
    // For Banner Image Preview
    const bannerInput = document.getElementById('tournament_banner');
    const bannerPreview = document.getElementById('banner-preview-img'); // Changed ID to match HTML

    if (bannerInput) {
        bannerInput.addEventListener('change', function(event) {
            const file = event.target.files[0];
            if (file) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    bannerPreview.src = e.target.result;
                };
                reader.readAsDataURL(file);
            }
        });
    }
    
    // Sidebar Toggle Logic
    mainContent.style.marginLeft = '260px'; 

    if (toggleBtn && sidebar && mainContent) {
        toggleBtn.addEventListener('click', () => {
            const isCollapsed = sidebar.classList.toggle('collapsed');
            
            if (isCollapsed) {
                sidebar.style.minWidth = '80px';
                mainContent.style.marginLeft = '80px';
            } else {
                sidebar.style.minWidth = '260px';
                mainContent.style.marginLeft = '260px';
            }
        });
    }

</script>

</body>
</html>