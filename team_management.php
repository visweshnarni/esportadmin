<?php
session_start();

include "config.php";


// 1. Authentication and Authorization Check
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'player') {
    header('Location: index.php');
    exit();
}

$user_id = $_SESSION['user_id'];
// Get the team_id from the URL
$team_id = isset($_GET['team_id']) ? intval($_GET['team_id']) : 0;
$message = null;


// Verify if the user is the CAPTAIN of this team_id
$auth_sql = "SELECT team_name, captain_user_id FROM team WHERE team_id = ?";
$auth_stmt = $conn->prepare($auth_sql);
$auth_stmt->bind_param("i", $team_id);
$auth_stmt->execute();
$auth_result = $auth_stmt->get_result();
$team_data = $auth_result->fetch_assoc();
$auth_stmt->close();

if (!$team_data || $team_data['captain_user_id'] != $user_id) {
    $_SESSION['message'] = ['type' => 'error', 'text' => 'Access Denied. You are not the captain of this team or the team does not exist.'];
    header('Location: player_teams.php');
    exit();
}

$team_name = $team_data['team_name'];

/**
 * Helper function to redirect with a session message
 * @param string $type success|error
 * @param string $text The message content
 */
function redirect_with_message($type, $text, $team_id) {
    $_SESSION['message'] = ['type' => $type, 'text' => $text];
    header('Location: team_management.php?team_id=' . $team_id);
    exit();
}


// 2. MEMBER REMOVAL LOGIC
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['remove_member'])) {
    $member_to_remove_id = intval($_POST['member_id']);
    
    $conn->begin_transaction();
    try {
        // A. Check if the member to remove is the CAPTAIN. Captain cannot remove themselves.
        if ($member_to_remove_id == $user_id) {
            throw new Exception("You cannot remove yourself while you are the Captain. To leave, you must first disband the team or transfer captaincy.");
        }
        
        // B. Check if the user being removed is the Captain of THIS team.
        $check_captain_sql = "SELECT user_id FROM team_members WHERE team_id = ? AND user_id = ? AND is_captain = 1";
        $check_captain_stmt = $conn->prepare($check_captain_sql);
        $check_captain_stmt->bind_param("ii", $team_id, $member_to_remove_id);
        $check_captain_stmt->execute();
        if ($check_captain_stmt->get_result()->num_rows > 0) {
            $check_captain_stmt->close();
            throw new Exception("Cannot remove another Captain. You can only remove non-captain members.");
        }
        $check_captain_stmt->close();
        
        // C. Get username for success message
        $name_sql = "SELECT pp.username FROM players_profile pp WHERE pp.user_id = ?";
        $name_stmt = $conn->prepare($name_sql);
        $name_stmt->bind_param("i", $member_to_remove_id);
        $name_stmt->execute();
        $member_row = $name_stmt->get_result()->fetch_assoc();
        $name_stmt->close();
        $member_username = $member_row ? htmlspecialchars($member_row['username']) : 'the player';

        // D. Delete the member from team_members table
        $delete_sql = "DELETE FROM team_members WHERE user_id = ? AND team_id = ?";
        $delete_stmt = $conn->prepare($delete_sql);
        $delete_stmt->bind_param("ii", $member_to_remove_id, $team_id);
        
        if (!$delete_stmt->execute()) {
            throw new Exception("Failed to remove member: " . $delete_stmt->error);
        }
        
        // Ensure one row was actually deleted (the member was actually in the team)
        if ($delete_stmt->affected_rows === 0) {
            $delete_stmt->close();
            throw new Exception("Member not found in this team.");
        }
        $delete_stmt->close();
        
        $conn->commit();
        redirect_with_message('success', "**$member_username** was successfully removed from **$team_name**.", $team_id);

    } catch (Exception $e) {
        $conn->rollback();
        redirect_with_message('error', 'Failed to remove member: ' . htmlspecialchars($e->getMessage()), $team_id);
    }
}


// 3. Fetch current members for display
$team_members = [];
$sql_members = "
    SELECT u.id AS user_id, pp.username, pp.ign, tm.is_captain, u.email
    FROM team_members tm
    JOIN players_profile pp ON tm.user_id = pp.user_id
    JOIN users u ON tm.user_id = u.id
    WHERE tm.team_id = ?
    ORDER BY tm.is_captain DESC, pp.username
";
$stmt_members = $conn->prepare($sql_members);
$stmt_members->bind_param("i", $team_id);
$stmt_members->execute();
$result_members = $stmt_members->get_result();
while ($row = $result_members->fetch_assoc()) {
    $row['role'] = ($row['is_captain'] == 1) ? 'Captain' : 'Member';
    $team_members[] = $row;
}
$stmt_members->close();
$conn->close();

if (isset($_SESSION['message'])) {
    $message = $_SESSION['message'];
    unset($_SESSION['message']);
}
?>

<!DOCTYPE html>
<html lang="en" class="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage <?php echo htmlspecialchars($team_name); ?> - Spotwon</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css"/>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>body { font-family: 'Inter', sans-serif; }</style>
</head>
<body class="bg-gray-900 text-gray-300">

<div class="flex h-screen bg-gray-900">

    <?php include 'player_sidebar.php'; ?>

    <div id="main-content" class="flex-1 p-6 lg:p-8 overflow-y-auto">
        <div class="max-w-7xl mx-auto">
            
            <a href="player_teams.php" class="text-cyan-400 hover:text-cyan-300 mb-6 inline-block"><i class="fas fa-arrow-left mr-2"></i> Back to My Teams</a>
            
            <h1 class="text-4xl font-extrabold text-white mt-4 mb-8">
                Manage Team: <span class="text-cyan-400"><?php echo htmlspecialchars($team_name); ?></span> ⚙️
            </h1>
            
            <?php if ($message): ?>
                <div id="alertMessage" class="p-4 mb-4 rounded-lg
                    <?php echo $message['type'] === 'success' ? 'bg-green-600/30 text-green-400' : 'bg-red-600/30 text-red-400'; ?> 
                    font-medium flex justify-between items-center">
                    <?php echo nl2br(htmlspecialchars($message['text'])); ?>
                    <button onclick="document.getElementById('alertMessage').style.display='none';" class="text-xl leading-none text-white">&times;</button>
                </div>
            <?php endif; ?>

            <div class="border-b border-cyan-500 mb-6">
                <span class="py-2 px-4 text-white border-b-2 border-cyan-500 font-semibold inline-block">Team Roster (<?php echo count($team_members); ?>)</span>
            </div>

            <div class="bg-gray-800 rounded-xl shadow-2xl p-6">
                <h2 class="text-2xl font-bold text-white mb-4 flex items-center"><i class="fas fa-list-ul text-cyan-400 mr-3"></i> Current Members</h2>
                <div class="space-y-3">
                    <?php foreach ($team_members as $member): ?>
                        <div class="flex items-center justify-between p-3 bg-gray-700 rounded-lg border border-gray-600">
                            <div class="flex flex-col">
                                <p class="font-medium text-white">
                                    <?php echo htmlspecialchars($member['username']); ?> 
                                    <span class="text-sm text-gray-400 ml-2">(<?php echo htmlspecialchars($member['ign']); ?>)</span>
                                </p>
                                <p class="text-xs text-gray-500"><?php echo htmlspecialchars($member['email']); ?></p>
                            </div>
                            <div class="flex items-center gap-4">
                                <span class="text-sm px-3 py-1 rounded-full 
                                    <?php echo $member['role'] === 'Captain' ? 'bg-yellow-500/20 text-yellow-300' : 'bg-cyan-500/20 text-cyan-300'; ?>">
                                    <?php echo htmlspecialchars($member['role']); ?>
                                </span>
                                
                                <?php 
                                    // Check if the current logged-in user is the captain AND the member is NOT a captain.
                                    if ($member['role'] !== 'Captain'): 
                                ?>
                                    <form method="POST" action="team_management.php?team_id=<?php echo $team_id; ?>" onsubmit="return confirm('Are you sure you want to remove <?php echo htmlspecialchars($member['username']); ?> from the team?');">
                                        <input type="hidden" name="remove_member" value="1">
                                        <input type="hidden" name="member_id" value="<?php echo $member['user_id']; ?>">
                                        <button type="submit" class="text-red-500 hover:text-red-400 text-sm font-medium transition-colors">
                                            <i class="fas fa-times-circle mr-1"></i> Remove
                                        </button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

        </div>
    </div>
    </div>
</body>
</html>