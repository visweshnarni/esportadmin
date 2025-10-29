<?php

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require 'admin/vendor/autoload.php';
include "config.php";


session_start();

$smtp_host = 'smtp.gmail.com';
$smtp_user = ''; 
$smtp_pass = '';        
$smtp_port = 587; 
$from_email = 'no-reply@spotwon.com';
$from_name = 'Spotwon Tournament Admin';

$smtp_config = [
    'host' => $smtp_host,
    'user' => $smtp_user,
    'pass' => $smtp_pass,
    'port' => $smtp_port,
    'from_email' => $from_email,
    'from_name' => $from_name,
];

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'organizer') {
    header('Location: login.php');
    exit();
}

$organizer_id = $_SESSION['user_id']; 
$selected_tournament_id = 0;
$selected_game_id = 0;
$selected_format = '';
$registered_teams = [];
$available_games = [];
$current_tournament = null;
$error = '';
$success = $_SESSION['match_success'] ?? '';
unset($_SESSION['match_success']);


function get_tournament_games($conn, $tournament_id) {
    $games = [];
    $sql = "SELECT tg.game_id, g.game_name 
             FROM tournament_games tg 
             JOIN games g ON tg.game_id = g.game_id 
             WHERE tg.tournament_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $tournament_id);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $games[] = $row;
    }
    $stmt->close();
    return $games;
}

function get_registered_teams($conn, $tournament_id, $game_id, $format = '') {
    $teams = [];
    $sql = "
        SELECT 
            t.team_id, 
            t.team_name,
            u.email AS captain_email 
        FROM registered_entries re
        JOIN team t ON re.team_id = t.team_id
        JOIN pending_registrations pr ON re.registration_id = pr.registration_id
        JOIN users u ON t.captain_user_id = u.id
        WHERE re.tournament_id = ? 
        AND pr.game_id = ? 
        AND re.team_id IS NOT NULL 
        " . (!empty($format) ? " AND re.format = ?" : "") . "
        ORDER BY t.team_name ASC
    ";
    
    $stmt = $conn->prepare($sql);
    
    if (!empty($format)) {
        $stmt->bind_param("iis", $tournament_id, $game_id, $format);
    } else {
        $stmt->bind_param("ii", $tournament_id, $game_id);
    }
    
    if (!$stmt->execute()) {
         return []; 
    }
    
    $result = $stmt->get_result();
    
    while ($row = $result->fetch_assoc()) {
        $teams[] = $row;
    }
    $stmt->close();
    return $teams;
}

function get_team_member_emails($conn, $team_id) {
    if (is_null($team_id)) return [];
    
    $emails = [];
    $sql = "
        SELECT u.email 
        FROM team_members tm
        JOIN users u ON tm.user_id = u.id
        WHERE tm.team_id = ?
        UNION 
        SELECT u.email 
        FROM team t 
        JOIN users u ON t.captain_user_id = u.id 
        WHERE t.team_id = ?
    ";
    
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ii", $team_id, $team_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    while ($row = $result->fetch_assoc()) {
        $emails[] = $row['email'];
    }
    $stmt->close();
    return array_unique($emails); 
}


function shuffle_and_pair_teams($teams) {
    shuffle($teams); 
    $matches = [];
    
    while (count($teams) >= 2) {
        $team_a = array_shift($teams);
        $team_b = array_shift($teams);
        
        $matches[] = [
            'team_a_id' => $team_a['team_id'],
            'team_b_id' => $team_b['team_id'],
            'team_a_name' => $team_a['team_name'],
            'team_b_name' => $team_b['team_name'],
        ];
    }
    
    if (count($teams) === 1) {
        $unmatched_team = array_shift($teams);
    }

    return $matches;
}

function send_match_schedule_email_smtp($recipient_email, $match_details, $tournament_name, $smtp_config) {
    
    if (empty($recipient_email)) return true;

    $mail = new PHPMailer(true);

    try {
        $mail->isSMTP();
        $mail->Host       = $smtp_config['host'];
        $mail->SMTPAuth   = true;
        $mail->Username   = $smtp_config['user'];
        $mail->Password   = $smtp_config['pass'];
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = $smtp_config['port'];
        $mail->setFrom($smtp_config['from_email'], $smtp_config['from_name']);

        $mail->addAddress($recipient_email); 

        $mail->isHTML(true);
        $mail->Subject = "🔥 Match Scheduled: " . $match_details['team_a_name'] . " vs " . $match_details['team_b_name'];
        
        $match_datetime_formatted = date('F j, Y, g:i a', strtotime($match_details['match_datetime']));

        $mail->Body = "
            <html>
            <body>
                <p>Dear Player,</p>
                <p>Your match has been scheduled for the <strong>{$tournament_name}</strong> tournament (Match #{$match_details['match_id']}).</p>
                
                <h3 style='color: #06b6d4;'>Match Details</h3>
                <ul style='list-style: none; padding: 0;'>
                    <li><strong>Match:</strong> {$match_details['team_a_name']} vs {$match_details['team_b_name']}</li>
                    <li><strong>Date & Time:</strong> {$match_datetime_formatted}</li>
                    <li><strong>Server Details:</strong> {$match_details['server_details']}</li>
                </ul>
                
                <p>Please coordinate with your team and join the server on time. Good luck!</p>
                <p>Thanks,<br>The Spotwon Team</p>
            </body>
            </html>
        ";
        
        $mail->AltBody = "Match Scheduled! Match: {$match_details['team_a_name']} vs {$match_details['team_b_name']} at {$match_datetime_formatted}. Server: {$match_details['server_details']}";

        $mail->send();
        return true;

    } catch (Exception $e) {
        error_log("Match Email failed to send to {$recipient_email}. Mailer Error: {$mail->ErrorInfo}");
        return false;
    }
}


$tournaments_query = "SELECT tournament_id, tournament_name, max_teams FROM tournaments WHERE organizer_user_id = ? ORDER BY tournament_id DESC";
$stmt = $conn->prepare($tournaments_query);
$stmt->bind_param("i", $organizer_id);
$stmt->execute();
$tournaments_result = $stmt->get_result();
$all_tournaments = $tournaments_result ? $tournaments_result->fetch_all(MYSQLI_ASSOC) : [];
$stmt->close();

$tournament_id = isset($_GET['tournament_id']) ? (int)$_GET['tournament_id'] : (empty($all_tournaments) ? 0 : (int)$all_tournaments[0]['tournament_id']);
$game_id = isset($_GET['game_id']) ? (int)$_GET['game_id'] : 0;
$format = isset($_GET['format']) ? $_GET['format'] : '';

foreach ($all_tournaments as $t) {
    if ($t['tournament_id'] == $tournament_id) {
        $current_tournament = $t;
        break;
    }
}

$tournament_name = $current_tournament['tournament_name'] ?? 'N/A';

if ($tournament_id > 0) {
    $available_games = get_tournament_games($conn, $tournament_id);
    if ($game_id > 0) {
        $registered_teams = get_registered_teams($conn, $tournament_id, $game_id, $format);
    }
}

$num_teams = count($registered_teams);


if (isset($_POST['generate_matches']) && $tournament_id > 0 && $game_id > 0) {
    
    $match_datetime = $_POST['match_datetime'];
    $server_details = $_POST['server_details'];

    if ($num_teams < 2) {
        $error = "At least 2 teams are required to generate matches."; 
    } elseif (empty($match_datetime) || empty($server_details)) {
        $error = "Please provide both Match Date/Time and Server/Lobby Details.";
    } else {
        
        $generated_matches = shuffle_and_pair_teams($registered_teams);
        $round_number = 1; 
        $all_emails_sent = true;
        $emails_sent_count = 0; 
        
        $conn->begin_transaction();
        try {
            
            $sql_check = "SELECT COUNT(*) FROM matches WHERE tournament_id = ? AND game_id = ? AND round_number = 1";
            $stmt_check = $conn->prepare($sql_check);
            $stmt_check->bind_param("ii", $tournament_id, $game_id);
            $stmt_check->execute();
            $stmt_check->bind_result($count);
            $stmt_check->fetch();
            $stmt_check->close();

            if ($count > 0) {
                throw new Exception("Matches for Round 1 of this Tournament/Game combination already exist. Please clear them manually first.");
            }

            $sql_insert = "INSERT INTO matches (tournament_id, game_id, round_number, team_a_id, team_b_id, match_datetime, server_details, email_sent) VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
            $stmt_insert = $conn->prepare($sql_insert);
            
            foreach ($generated_matches as $match) {
                
                $team_a_id = $match['team_a_id'];
                $team_b_id = $match['team_b_id']; 
                $email_status = 0; 
                
                $types = "iiiisssi"; 
                $stmt_insert->bind_param(
                    $types, 
                    $tournament_id, 
                    $game_id, 
                    $round_number, 
                    $team_a_id, 
                    $team_b_id, 
                    $match_datetime, 
                    $server_details, 
                    $email_status
                );
                
                $stmt_insert->execute();
                $match_id = $conn->insert_id;

                $match_email_data = [
                    'match_id' => $match_id,
                    'team_a_id' => $team_a_id,
                    'team_b_id' => $team_b_id,
                    'team_a_name' => $match['team_a_name'],
                    'team_b_name' => $match['team_b_name'],
                    'match_datetime' => $match_datetime,
                    'server_details' => $server_details,
                    'tournament_name' => $tournament_name 
                ];

                $all_emails_for_match = array_merge(
                    get_team_member_emails($conn, $team_a_id),
                    get_team_member_emails($conn, $team_b_id)
                );
                $all_emails_for_match = array_unique($all_emails_for_match);

                $match_emails_successful = true;
                $match_emails_sent_count = 0;

                foreach ($all_emails_for_match as $recipient_email) {
                    if (send_match_schedule_email_smtp($recipient_email, $match_email_data, $tournament_name, $smtp_config)) {
                        $emails_sent_count++;
                        $match_emails_sent_count++;
                    } else {
                        $match_emails_successful = false;
                        $all_emails_sent = false; 
                    }
                }
                
                if ($match_emails_sent_count > 0) {
                    $conn->query("UPDATE matches SET email_sent = 1 WHERE match_id = $match_id");
                }
            }
            
            $conn->commit();
            
            $unmatched_count = $num_teams - (count($generated_matches) * 2);
            $success_msg = count($generated_matches) . " matches successfully generated for Round 1.";
            $success_msg .= " Total " . $emails_sent_count . " player emails were attempted/sent.";
            
            if ($unmatched_count > 0) {
                 $success_msg .= " ⚠️ WARNING: 1 team was left unmatched as the total number of teams was odd.";
            }

            if (!$all_emails_sent) {
                 $success_msg .= " ⚠️ WARNING: Some emails failed to send. Check logs for details.";
            }

            $_SESSION['match_success'] = $success_msg;
            header('Location: organizer_view_bracket.php?tournament_id=' . $tournament_id . '&game_id=' . $game_id . '&format=' . $format);
            exit();

        } catch (Exception $e) {
            $conn->rollback();
            $error = "Error generating matches: " . $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en" class="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Generate Matches - Organizer Panel</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css"/>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style> 
        body { font-family: 'Inter', sans-serif; }
        main { min-height: 100vh; }
    </style>
</head>
<body class="bg-gray-900 text-gray-300">

<div class="flex">
    <?php include 'sidebar_menu.php'; ?>

    <main class="flex-1 p-6 lg:p-8 bg-gray-900/95">
        <div class="max-w-7xl mx-auto">
            <h1 class="text-3xl font-extrabold text-white mb-6 border-b border-gray-700 pb-3">
                <i class="fas fa-random text-cyan-400 mr-2"></i> Generate Simple Random Matches
            </h1>
            
            <?php if ($error): ?>
                <div class="bg-red-900/50 border border-red-700 text-red-300 p-3 rounded-lg mb-4"><?php echo $error; ?></div>
            <?php endif; ?>
            
            <?php if ($success): ?>
                <div class="bg-green-900/50 border border-green-700 text-green-300 p-3 rounded-lg mb-4"><?php echo $success; ?></div>
            <?php endif; ?>

            <div class="bg-gray-800 p-6 rounded-xl shadow-xl border border-gray-700/60 mb-6">
                <h2 class="text-xl font-bold text-white mb-4">Scheduling Overview</h2>
                
                <p class="text-lg mb-4">
                    <span class="font-semibold text-yellow-400">Tournament:</span> <?php echo htmlspecialchars($tournament_name); ?> <br>
                    <span class="font-semibold text-yellow-400">Game:</span> <?php 
                        $game_name = 'N/A';
                        if ($game_id > 0) {
                            $key = array_search($game_id, array_column($available_games, 'game_id'));
                            if ($key !== false) $game_name = $available_games[$key]['game_name'];
                        }
                        echo htmlspecialchars($game_name);
                    ?> <br>
                    <span class="font-semibold text-yellow-400">Format:</span> <?php echo htmlspecialchars($format); ?> <br>
                    <span class="font-semibold text-yellow-400">Registered Teams:</span> <span class="text-cyan-400 font-extrabold"><?php echo $num_teams; ?></span>
                </p>

                <?php 
                if ($num_teams >= 2 && !empty($format)): ?>
                <form method="POST">
                    <input type="hidden" name="tournament_id" value="<?php echo htmlspecialchars($tournament_id); ?>">
                    <input type="hidden" name="game_id" value="<?php echo htmlspecialchars($game_id); ?>">
                    <input type="hidden" name="format" value="<?php echo htmlspecialchars($format); ?>">
                
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-6">
                        <div>
                            <label for="match_datetime" class="block text-sm font-medium text-gray-400 mb-1">Match Date & Time</label>
                            <input type="datetime-local" name="match_datetime" id="match_datetime" required
                                class="bg-gray-700 border border-gray-600 text-white p-2.5 rounded-lg w-full focus:ring-cyan-500 focus:border-cyan-500">
                        </div>
                        <div>
                            <label for="server_details" class="block text-sm font-medium text-gray-400 mb-1">Server/Lobby Details (ID/Password/URL)</label>
                            <input type="text" name="server_details" id="server_details" required
                                class="bg-gray-700 border border-gray-600 text-white p-2.5 rounded-lg w-full focus:ring-cyan-500 focus:border-cyan-500"
                                placeholder="Example: Room ID: 1234, Pass: 5678 or Discord Link">
                        </div>
                    </div>
                    
                    <button type="submit" name="generate_matches"
                        class="w-full bg-indigo-600 hover:bg-indigo-700 text-white font-semibold py-3 px-4 rounded-lg text-lg transition-colors">
                        <i class="fas fa-dice mr-2"></i> Generate Random Match Pairs
                    </button>
                    <p class="text-xs text-center text-gray-400 mt-2">Note: Teams will be randomly paired. If the team count is odd, one team will be unmatched.</p>
                </form>
                <?php else: ?>
                    <p class="text-center text-lg text-red-400 py-4">
                        Cannot generate matches: At least 2 teams are required and/or a valid format must be selected.
                    </p>
                <?php endif; ?>
            </div>
            
            <h2 class="text-xl font-bold text-white mb-4 mt-6">Registered Teams List (Verification)</h2>
             <div class="data-table-container bg-gray-800 p-6 rounded-xl shadow-xl border border-gray-700/60">
                 <table class="min-w-full divide-y divide-gray-700 data-table">
                     <thead class="bg-gray-700 sticky top-0">
                         <tr>
                             <th class="px-6 py-3 text-left text-xs font-medium text-gray-400 uppercase tracking-wider">Team ID</th>
                             <th class="px-6 py-3 text-left text-xs font-medium text-gray-400 uppercase tracking-wider">Team Name</th>
                             <th class="px-6 py-3 text-left text-xs font-medium text-gray-400 uppercase tracking-wider">Captain Email</th>
                         </tr>
                     </thead>
                     <tbody class="divide-y divide-gray-700">
                         <?php foreach ($registered_teams as $team): ?>
                             <tr class="bg-gray-800 hover:bg-gray-700/50 transition-colors duration-150">
                                 <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-white"><?php echo $team['team_id']; ?></td>
                                 <td class="px-6 py-4 whitespace-nowrap text-sm text-cyan-300 font-bold"><?php echo htmlspecialchars($team['team_name']); ?></td>
                                 <td class="px-6 py-4 whitespace-nowrap text-sm text-yellow-300"><?php echo htmlspecialchars($team['captain_email'] ?? 'N/A (Check DB)'); ?></td>
                             </tr>
                         <?php endforeach; ?>
                     </tbody>
                 </table>
             </div>
        </div>
    </main>
</div>
</body>
</html>