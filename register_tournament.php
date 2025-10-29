<?php
session_start();

include "config.php";

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'player') {
    header('Location: index.php');
    exit();
}
if (!isset($_GET['tournament_id']) || !is_numeric($_GET['tournament_id'])) {
    header('Location: player_tournaments.php');
    exit();
}

$tournament_id = (int)$_GET['tournament_id'];
$user_id = $_SESSION['user_id'];

$tournament_name = "Tournament Registration";
$base_entry_fee = 0;
$entry_fee_formatted = 'FREE';
$games_with_formats = [];
$active_team_data = null; 
$team_members = []; 
$is_captain = false;
$db_error = false;
$success_message = '';
$error_message = '';
$eligibility_errors = []; 

function get_required_players(string $format): int {
    $format = strtolower($format);
    if (str_contains($format, 'solo') || $format === 'n/a') return 1;
    if (str_contains($format, 'duo')) return 2;
    if (str_contains($format, 'trio')) return 3;
    if (str_contains($format, 'squad')) return 4;
    return 1; 
}

if ($conn->connect_error) {
    error_log("Database connection failed: " . $conn->connect_error);
    $db_error = true;
    $error_message = "Database connection error. Please try again later.";
} else {
    $sql_name = "SELECT tournament_name, status, registration_deadline, entry_fee FROM tournaments WHERE tournament_id = ?";
    $stmt_name = $conn->prepare($sql_name);
    if ($stmt_name) {
        $stmt_name->bind_param("i", $tournament_id);
        $stmt_name->execute();
        $result_name = $stmt_name->get_result();
        if ($row = $result_name->fetch_assoc()) {
            $tournament_name = htmlspecialchars($row['tournament_name']);
            $base_entry_fee = (float)$row['entry_fee'];
            $entry_fee_formatted = ($base_entry_fee > 0) ? '₹ ' . number_format($base_entry_fee, 0, '.', ',') . " (per person)" : 'FREE';

            if ($row['status'] !== 'Open' || strtotime($row['registration_deadline']) < time()) {
                $error_message = "Registration for this tournament is currently closed or ended.";
            }
        } else {
            $error_message = "Tournament not found.";
        }
        $stmt_name->close();
    } else {
        $error_message = "Could not fetch tournament details.";
    }
    if (!$error_message) {
        $sql_details = "
            SELECT 
                g.game_id, 
                g.game_name AS game_name, 
                tf.format_name
            FROM tournament_games tg
            JOIN games g ON tg.game_id = g.game_id
            LEFT JOIN tournament_formats tf ON tg.tournament_id = tf.tournament_id
            WHERE tg.tournament_id = ?
            ORDER BY g.game_name, tf.format_name
        ";
        $stmt_details = $conn->prepare($sql_details);
        if ($stmt_details) {
            $stmt_details->bind_param("i", $tournament_id);
            $stmt_details->execute();
            $result_details = $stmt_details->get_result();
            while ($row = $result_details->fetch_assoc()) {
                $game_key = $row['game_id'] . '_' . htmlspecialchars($row['game_name']);
                if (!isset($games_with_formats[$game_key])) {
                    $games_with_formats[$game_key] = [
                        'game_name' => htmlspecialchars($row['game_name']),
                        'game_id' => $row['game_id'],
                        'formats' => []
                    ];
                }
                if ($row['format_name']) {
                    $games_with_formats[$game_key]['formats'][] = htmlspecialchars($row['format_name']);
                }
            }
            $stmt_details->close();

            if (empty($games_with_formats)) {
                $error_message = "No games or formats found for registration in this tournament.";
            }
        }
    }
    
    if (!$error_message) {
        $active_team_sql = "
            SELECT 
                tm.team_id, 
                t.team_name, 
                tm.is_captain 
            FROM team_members tm
            JOIN team t ON tm.team_id = t.team_id
            WHERE tm.user_id = ? AND tm.is_active = 1
        ";
        $stmt_active_team = $conn->prepare($active_team_sql);
        $stmt_active_team->bind_param("i", $user_id);
        $stmt_active_team->execute();
        $result_active_team = $stmt_active_team->get_result();
        $active_team_data = $result_active_team->fetch_assoc();
        $stmt_active_team->close();

        if ($active_team_data) {
            $active_team_id = $active_team_data['team_id'];
            $is_captain = (bool)$active_team_data['is_captain'];
            
            if (!$is_captain) {
                $eligibility_errors[] = "Only the **Captain** of the Active Team can register for a tournament.";
            }
            
            $members_sql = "
                SELECT u.id AS user_id, pp.username, pp.ign, tm.is_captain, u.email
                FROM team_members tm
                JOIN players_profile pp ON tm.user_id = pp.user_id
                JOIN users u ON tm.user_id = u.id
                WHERE tm.team_id = ?
                ORDER BY tm.is_captain DESC, pp.username
            ";
            $stmt_members = $conn->prepare($members_sql);
            $stmt_members->bind_param("i", $active_team_id);
            $stmt_members->execute();
            $result_members = $stmt_members->get_result();
            while ($row = $result_members->fetch_assoc()) {
                $team_members[] = $row;
            }
            $stmt_members->close();
            
            if (count($team_members) < 1) {
                $eligibility_errors[] = "Your active team does not have any members (including yourself).";
            }
            
        } else {
            $eligibility_errors[] = "You must have an **Active Team** to register. Please create or activate one.";
        }
    }
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['register']) && empty($error_message) && empty($eligibility_errors) && $active_team_data) {
        
        $selected_game_format = $_POST['game_format'] ?? '';
        $received_fee = (float)($_POST['calculated_fee'] ?? 0);
        $player_count = count($team_members);

        if (empty($selected_game_format)) {
            $error_message = "Please select a game and format to register for.";
        } else {
            $parts = explode('_', $selected_game_format, 2);
            $selected_game_id = intval($parts[0]);
            $selected_format = $parts[1] ?? 'N/A';
            
            $required_players = get_required_players($selected_format);
            $expected_fee = $base_entry_fee * $required_players;
            if ($player_count < $required_players) {
                 $error_message = "Registration Failed! Your active team has **{$player_count}** members, but the **" . strtoupper($selected_format) . "** format requires a minimum of **{$required_players}** members.";
            } 
             elseif ($expected_fee !== $received_fee) {
                $error_message = "Fee validation failed. The calculated fee on the server does not match the submitted fee. Please reselect the format.";
            } 
            
            if (empty($error_message)) {
                $selected_game_name = 'Unknown Game'; // Default value
                $sql_game = "SELECT game_name FROM games WHERE game_id = ?";
                $stmt_game = $conn->prepare($sql_game);
                if ($stmt_game) {
                    $stmt_game->bind_param("i", $selected_game_id);
                    $stmt_game->execute();
                    $result_game = $stmt_game->get_result();
                    if ($row_game = $result_game->fetch_assoc()) {
                        $selected_game_name = htmlspecialchars($row_game['game_name']);
                    }
                    $stmt_game->close();
                }
                
                 $is_solo_with_extra = ($required_players == 1 && $player_count > 1);

                if ($expected_fee > 0) {
                    // Paid Tournament: Redirect to payment
                     $_SESSION['payment_data'] = [
                         'tournament_id' => $tournament_id,
                         'expected_fee' => $expected_fee,
                         'selected_format' => $selected_format,
                         'tournament_name' => $tournament_name,
                         'user_id' => $user_id, 
                         'selected_game_id' => $selected_game_id,
                         'selected_game_name' => $selected_game_name, // <-- ***FIXED: ADDED THIS LINE***
                         'player_count' => $required_players, 
                         'team_id' => $active_team_data['team_id'],
                         'team_name' => $active_team_data['team_name']
                     ];
                     $conn->close();
                     header('Location: payment_page.php'); 
                     exit();
                } else {
                   
                    // ***FIXED: Improved success message for FREE tournaments***
                    if ($is_solo_with_extra) {
                         $success_message = "Successfully registered for **" . $selected_game_name . "** (" . $selected_format . ") in the FREE tournament **" . $tournament_name . "**! **NOTE:** Since this is a solo format, only you (the captain) have been registered.";
                    } else {
                         $success_message = "Successfully registered for **" . $selected_game_name . "** (" . $selected_format . ") in the FREE tournament **" . $tournament_name . "**!";
                    }
                }
            }
        }
    }

    $conn->close();
}

?>
<!DOCTYPE html>
<html lang="en" class="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - <?php echo $tournament_name; ?> - Spotwon</title>
    
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css"/>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    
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
    </style>
</head>
<body class="bg-gray-900 text-gray-300">

<div class="flex">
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
          <a href="player_tournaments.php" class="flex items-center gap-3 px-4 py-2.5 mt-2 rounded-lg text-gray-300 bg-cyan-500/10 text-cyan-300 transition-colors duration-200">
            <i class="fas fa-trophy w-5 text-center"></i>
            <span class="sidebar-link-text font-medium">Tournaments</span>
          </a>
        </nav>
        
        <div class="p-3 border-t border-gray-700/60">
          <a href="logout.php" class="flex items-center gap-3 px-4 py-2.5 rounded-lg text-gray-300 hover:bg-red-500/20 hover:text-red-400 transition-colors duration-200">
            <i class="fas fa-sign-out-alt w-5 text-center"></i>
            <span class="sidebar-link-text font-medium">Logout</span>
          </a>
        </div>
    </aside>

    <main id="main-content" class="flex-1 p-6 lg:p-8 ml-[260px] bg-gray-900/95">
        <div class="max-w-5xl mx-auto">
            
            <a href="tournament_details.php?id=<?php echo $tournament_id; ?>" class="text-cyan-400 hover:text-cyan-300 mb-4 inline-flex items-center text-sm">
                <i class="fas fa-arrow-left mr-2"></i> Back to Tournament Details
            </a>

            <h1 class="text-3xl font-bold text-white mb-8 mt-4 border-b border-gray-700 pb-3">
                Register Team for: <span class="text-cyan-400"><?php echo $tournament_name; ?></span>
            </h1>

            <?php if ($db_error || !empty($error_message)): ?>
                <div class="p-4 mb-4 rounded-lg bg-red-600/30 text-red-400 font-medium flex items-center gap-3 text-base">
                    <i class="fas fa-exclamation-triangle"></i> <?php echo $error_message; // Don't escape, as it might contain bold tags ?>
                </div>
            <?php elseif (!empty($success_message)): ?>
                <div class="p-4 mb-4 rounded-lg bg-green-600/30 text-green-400 font-medium flex items-center gap-3 text-base">
                    <i class="fas fa-check-circle"></i> <?php echo $success_message; // Don't escape, contains bold tags ?>
                </div>
            <?php else: ?>
                
                <div class="grid grid-cols-1 lg:grid-cols-5 gap-6">
                    
                    <div class="lg:col-span-2 bg-gray-800 rounded-xl shadow-lg border border-gray-700/60 p-5 h-fit lg:sticky lg:top-8">
                        <h2 class="text-xl font-bold text-white mb-4 border-b border-gray-700 pb-2 flex items-center gap-2">
                            <i class="fas fa-users-cog text-yellow-400"></i> Your Active Roster
                        </h2>
                        
                        <?php if ($active_team_data): ?>
                            <p class="text-lg font-extrabold text-white mb-3 flex justify-between items-center">
                                Team Name: <span class="text-cyan-400"><?php echo htmlspecialchars($active_team_data['team_name']); ?></span>
                            </p>
                            
                            <div class="mb-4 text-sm font-semibold text-gray-400">Total Members: <span class="text-white text-base"><?php echo count($team_members); ?></span></div>

                            <ul class="space-y-3 max-h-64 overflow-y-auto pr-2">
                                <?php foreach ($team_members as $member): 
                                    $is_captain_member = (bool)$member['is_captain'];
                                ?>
                                    <li class="flex items-center justify-between p-3 rounded-lg shadow-md transition-all 
                                        <?php echo $is_captain_member ? 'bg-yellow-900/40 border border-yellow-700' : 'bg-gray-700/50 border border-gray-600'; ?>">
                                        <div class="flex flex-col">
                                            <span class="font-medium text-white text-sm flex items-center">
                                                <i class="fas <?php echo $is_captain_member ? 'fa-crown text-yellow-400' : 'fa-user text-cyan-400'; ?> mr-2"></i>
                                                <?php echo htmlspecialchars($member['username']); ?>
                                            </span>
                                            <span class="text-xs text-gray-400 ml-5">IGN: <?php echo htmlspecialchars($member['ign']); ?></span>
                                        </div>
                                        <span class="text-xs font-bold px-3 py-1 rounded-full 
                                            <?php echo $is_captain_member ? 'bg-yellow-500/20 text-yellow-300' : 'bg-cyan-500/20 text-cyan-300'; ?>">
                                            <?php echo $is_captain_member ? 'CAPTAIN' : 'MEMBER'; ?>
                                        </span>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                            
                            <?php if (!empty($eligibility_errors)): ?>
                                <div class="mt-4 p-3 bg-red-900/30 text-red-300 text-sm rounded-lg border border-red-700">
                                    <p class="font-semibold mb-1 flex items-center gap-2"><i class="fas fa-times-circle"></i> Registration Blocked</p>
                                    <ul class="list-disc list-inside ml-2 space-y-1 text-xs">
                                        <?php foreach ($eligibility_errors as $err): ?>
                                            <li><?php echo $err; // Don't escape, contains bold tags ?></li>
                                        <?php endforeach; ?>
                                    </ul>
                                </div>
                            <?php else: ?>
                                <div class="mt-4 p-3 bg-green-900/30 text-green-300 text-sm rounded-lg border border-green-700">
                                    <p class="font-semibold flex items-center gap-2"><i class="fas fa-check-circle"></i> Team is ready to register!</p>
                                    <p class="text-xs mt-1">Select a game format to check final requirements and proceed.</p>
                                </div>
                            <?php endif; ?>
                            
                        <?php else: ?>
                            <div class="p-4 text-center bg-red-900/30 rounded-lg border border-red-700">
                                <i class="fas fa-exclamation-circle text-red-400 mb-2"></i>
                                <p class="text-red-300 font-medium">No Active Team Found.</p>
                                <a href="player_teams.php" class="text-cyan-400 text-sm mt-2 inline-block hover:text-cyan-300 font-semibold">Create / Activate a Team</a>
                            </div>
                        <?php endif; ?>
                    </div>
                    
                    <div class="lg:col-span-3 bg-gray-800 rounded-xl shadow-lg border border-gray-700/60 p-6">
                        <h2 class="text-xl font-bold text-white mb-4 border-b border-gray-700 pb-2 flex items-center gap-2">
                            <i class="fas fa-list-ul text-cyan-400"></i> Select Game Format
                        </h2>
                        
                        <div id="format-status-message" class="hidden p-4 mb-4 rounded-lg font-medium flex items-center gap-3 text-base transition-all duration-300">
                               </div>
                        
                        <div class="mb-6 p-4 rounded-lg border-2 border-yellow-500 bg-yellow-900/30 flex justify-between items-center">
                            <span class="text-base font-semibold text-white flex items-center gap-2">
                                <i class="fas fa-money-check-alt text-yellow-400"></i> Base Entry Fee (per person):
                            </span>
                            <span class="text-xl font-extrabold <?php echo ($base_entry_fee > 0) ? 'text-yellow-400' : 'text-green-400'; ?>">
                                <?php echo $entry_fee_formatted; ?>
                            </span>
                        </div>
                        
                        <?php if ($active_team_data && empty($eligibility_errors)): ?>
                            <form method="POST" action="register_tournament.php?tournament_id=<?php echo $tournament_id; ?>">
                                <div class="space-y-4" id="format-selection">
                                    <?php foreach ($games_with_formats as $game_key => $game_data): ?>
                                        <div class="p-3 border border-gray-700 rounded-lg bg-gray-900/50">
                                            <h3 class="text-lg font-bold text-white mb-2 flex items-center gap-2">
                                                <i class="fas fa-gamepad text-cyan-400 text-sm"></i> <?php echo $game_data['game_name']; ?>
                                            </h3>
                                            
                                            <div class="mt-2 grid grid-cols-1 sm:grid-cols-2 gap-3">
                                                <?php $formats = empty($game_data['formats']) ? ['N/A'] : $game_data['formats']; ?>
                                                <?php foreach ($formats as $format): ?>
                                                    <?php 
                                                        $format_value = $game_data['game_id'] . '_' . $format;
                                                        $data_format = strtolower($format);
                                                        $display_name = ($format === 'N/A') ? 'Default Format (Solo)' : $format;
                                                    ?>
                                                    <label class="flex items-center p-3 border-2 border-gray-600 rounded-md cursor-pointer hover:bg-gray-700 transition-all has-[:checked]:bg-green-600/20 has-[:checked]:border-green-400">
                                                        <input type="radio" name="game_format" value="<?php echo $format_value; ?>" class="format-radio form-radio h-5 w-5 text-green-500 focus:ring-green-500" data-format="<?php echo $data_format; ?>" required>
                                                    
                                                        <span class="ml-3 text-base font-medium text-white"><?php echo $display_name; ?></span>
                                                    </label>
                                                <?php endforeach; ?>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                        
    <input type="hidden" name="calculated_fee" id="calculated_fee_input" value="0">
    
                                
                                <?php if ($base_entry_fee > 0): ?>
                                    <div class="mt-6 p-4 bg-gray-700 rounded-lg flex justify-between items-center border border-cyan-600">
                                        <span class="text-xl font-semibold text-white">
                                            Total Fee (Team):
                                        </span>
                                        <span id="total_fee_display" class="text-3xl font-extrabold text-green-400">
                                            ₹0
                                        </span>
                                    </div>
                                <?php endif; ?>

                                <div class="mt-8 pt-6 border-t border-gray-700">
                                    <?php if ($base_entry_fee > 0): ?>
                                        <p class="text-base text-red-400 mb-3 flex items-center gap-2">
                                            <i class="fas fa-exclamation-circle"></i> Payment must be completed by the **Captain**.
                                        </p>
                                    <?php endif; ?>
                                    
                                    <button type="submit" name="register" id="register-button" class="w-full bg-green-600 text-white font-bold py-3 rounded-lg hover:bg-green-700 transition-colors text-base flex items-center justify-center gap-2" disabled>
                                        <i class="fas fa-lock"></i> Select Format to Proceed
                                    </button>
                                </div>
                            </form>
                        <?php endif; ?>
                    </div>
                    
                </div>
                
            <?php endif; ?>
        </div>
    </main>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        // Sidebar Toggle Logic (No Change)
        const toggleBtn = document.getElementById('toggleBtn');
        const sidebar = document.getElementById('sidebar');
        const mainContent = document.getElementById('main-content');
        const playerDashWidth = '260px';

        const isCollapsed = localStorage.getItem('sidebarCollapsed') === 'true';
        if (isCollapsed) {
            sidebar.classList.add('collapsed');
            sidebar.style.minWidth = '80px';
            mainContent.style.marginLeft = '80px';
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
        
        // **Team Registration Logic**
        const formatRadios = document.querySelectorAll('.format-radio');
        const totalFeeDisplay = document.getElementById('total_fee_display');
        const calculatedFeeInput = document.getElementById('calculated_fee_input');
        const registerButton = document.getElementById('register-button');
        const statusMessageBox = document.getElementById('format-status-message'); // NEW ELEMENT
        
        // PHP variables passed to JS
        const baseFeePerPerson = <?php echo $base_entry_fee; ?>;
        const currentMembers = <?php echo count($team_members); ?>;
        const isCaptainEligible = <?php echo empty($eligibility_errors) ? 'true' : 'false'; ?>;

        function getRequiredPlayers(format) {
            format = format.toLowerCase();
            if (format.includes('solo') || format === 'n/a') return 1;
            if (format.includes('duo')) return 2;
            if (format.includes('trio')) return 3;
            if (format.includes('squad')) return 4;
            return 1; 
        }

        function setStatusMessage(message, type = 'info') {
            statusMessageBox.innerHTML = '';
            // Reset classes
            statusMessageBox.classList.remove('hidden', 'bg-red-900/30', 'text-red-300', 'border-red-700', 'bg-yellow-900/30', 'text-yellow-300', 'border-yellow-700', 'bg-cyan-900/30', 'text-cyan-300', 'border-cyan-700');
            statusMessageBox.classList.add('flex');

            let iconClass = '';
            let colorClass = '';

            if (type === 'error') {
                iconClass = 'fa-times-circle';
                colorClass = 'bg-red-900/30 text-red-300 border border-red-700';
            } else if (type === 'warning') {
                iconClass = 'fa-exclamation-triangle';
                colorClass = 'bg-yellow-900/30 text-yellow-300 border border-yellow-700';
            } else { // info
                iconClass = 'fa-info-circle';
                colorClass = 'bg-cyan-900/30 text-cyan-300 border border-cyan-700';
            }
            statusMessageBox.classList.add(...colorClass.split(' '));
            statusMessageBox.innerHTML = `<i class="fas ${iconClass} mr-2"></i> ${message}`;
        }
        function clearStatusMessage() {
            statusMessageBox.classList.add('hidden');
            statusMessageBox.innerHTML = '';
        }
        function calculateFee() {
            const selectedRadio = document.querySelector('.format-radio:checked');
            let totalFee = 0;
            let required_players = 0;
            let buttonText = '<i class="fas fa-lock"></i> Select Format to Proceed';
            let feeFormatted = '₹0';
            
            clearStatusMessage();

            if (!isCaptainEligible) {
                registerButton.innerHTML = `<i class="fas fa-ban"></i> Registration Blocked`;
                registerButton.disabled = true;
                return;
            }

            if (selectedRadio) {
                const selectedFormat = selectedRadio.getAttribute('data-format').toLowerCase();
                required_players = getRequiredPlayers(selectedFormat);
                
                if (currentMembers < required_players) {
                    registerButton.disabled = true;
                    setStatusMessage(`**Team Size Error!** The **${selectedFormat.toUpperCase()}** format requires **${required_players}** members, but your team has only **${currentMembers}**.`, 'error');
                    registerButton.innerHTML = `<i class="fas fa-users-slash"></i> Team Too Small (${required_players} required)`;
                    if(totalFeeDisplay) totalFeeDisplay.textContent = '₹0';
                    calculatedFeeInput.value = 0;
                    return; 
                }
                
                if (required_players === 1 && currentMembers > 1) {
                    setStatusMessage(`**Solo Format Warning:** Your team has **${currentMembers}** members, but only the **Captain** will be registered to play this format.`, 'warning');
                }
                
                if (baseFeePerPerson > 0) {
                    totalFee = baseFeePerPerson * required_players;
                    feeFormatted = '₹ ' + totalFee.toLocaleString('en-IN');
                    buttonText = `<i class="fas fa-credit-card"></i> Proceed to Payment (${feeFormatted})`;
                    registerButton.disabled = false;
                } else {
                    totalFee = 0;
                    feeFormatted = 'FREE';
                    buttonText = `<i class="fas fa-sign-in-alt"></i> Confirm FREE Registration`;
                    registerButton.disabled = false;
                }
                
                if (totalFeeDisplay) {
                    // Update the total fee display (if it exists)
                    totalFeeDisplay.textContent = feeFormatted;  
                }
                calculatedFeeInput.value = totalFee;
                registerButton.innerHTML = buttonText;
            } else {
                // No format selected
                if(totalFeeDisplay) totalFeeDisplay.textContent = '₹0';
                calculatedFeeInput.value = 0;
                registerButton.innerHTML = '<i class="fas fa-lock"></i> Select Format to Proceed';
                registerButton.disabled = true;
            }
        }
        formatRadios.forEach(radio => {
            radio.addEventListener('change', calculateFee);
        });
    calculateFee(); 
    });
</script>
</body>
</html>