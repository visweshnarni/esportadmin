<?php
session_start();

include "config.php";
 $db_error = false;


if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'player') {
    header('Location: index.php');
    exit();
}

$user_id = $_SESSION['user_id'];

if ($conn->connect_error) {
    error_log("Database connection failed: " . $conn->connect_error);
    $db_error = true;
    $team_data = null;
}

$message = null;

function redirect_with_message($type, $text) {
    $_SESSION['message'] = ['type' => $type, 'text' => $text];
    header('Location: player_teams.php');
    exit();
}

if (!$db_error && $_SERVER['REQUEST_METHOD'] === 'POST') {
    
    if (isset($_POST['create_team'])) {
        $team_name = htmlspecialchars(trim($_POST['team_name']));
        
        if (empty($team_name)) {
            redirect_with_message('error', 'Team name cannot be empty.');
        }

        $check_sql = "SELECT team_id FROM team WHERE team_name = ?";
        $check_stmt = $conn->prepare($check_sql);
        
        if (!$check_stmt) {
            error_log("Prepare statement failed (check team name): " . $conn->error);
            redirect_with_message('error', 'Internal error: Could not prepare check statement.');
        }
        
        $check_stmt->bind_param("s", $team_name);
        $check_stmt->execute();
        $check_result = $check_stmt->get_result();

        if ($check_result->num_rows > 0) {
            $check_stmt->close();
            redirect_with_message('error', 'Team name already exists. Choose a unique name.');
        }
        $check_stmt->close();
        
        
        $conn->begin_transaction();
        try {
            $sql_team = "INSERT INTO team (team_name, captain_user_id) VALUES (?, ?)";
            $stmt_team = $conn->prepare($sql_team);
            
            if (!$stmt_team) {
                throw new Exception("Team creation prepare failed: " . $conn->error);
            }
            
            $stmt_team->bind_param("si",$team_name, $user_id);
            
            if (!$stmt_team->execute()) {
                throw new Exception("Team insertion failed: " . $stmt_team->error);
            }
            $new_team_id = $conn->insert_id;
            $stmt_team->close();

            $check_member_sql = "SELECT team_id FROM team_members WHERE user_id = ?";
            $check_member_stmt = $conn->prepare($check_member_sql);
            $check_member_stmt->bind_param("i", $user_id);
            $check_member_stmt->execute();
            $member_result = $check_member_stmt->get_result();
            $check_member_stmt->close();
            
            $is_captain = 1;
            
            if ($member_result->num_rows > 0) {
                $conn->commit();
                redirect_with_message('success', 'Team **' . htmlspecialchars($team_name) . '** created successfully! You are the Captain, but you remained a member of your existing team.');
                
            } else {
                $sql_member = "INSERT INTO team_members (team_id, user_id, is_captain) VALUES (?, ?, ?)";
                $stmt_member = $conn->prepare($sql_member);
                
                if (!$stmt_member) {
                    throw new Exception("Captain membership prepare failed: " . $conn->error);
                }
                
                $stmt_member->bind_param("iii", $new_team_id, $user_id, $is_captain);
                
                if (!$stmt_member->execute()) {
                    throw new Exception("Captain membership insertion failed: " . $stmt_member->error);
                }
                $stmt_member->close();

                
                $conn->commit();
                redirect_with_message('success', 'Team **' . htmlspecialchars($team_name) . '** created successfully! You are the Captain and a member.');
            }


        } catch (Exception $e) {
            $conn->rollback();
            error_log("Team Creation Error: " . $e->getMessage());
            redirect_with_message('error', 'Failed to create team: ' . htmlspecialchars($e->getMessage()));
        }
    }
    
    if (isset($_POST['join_team'])) {
        $team_name_to_join = htmlspecialchars(trim($_POST['team_name_to_join']));
        
        $check_member_sql = "SELECT team_id FROM team_members WHERE user_id = ?";
        $check_member_stmt = $conn->prepare($check_member_sql);
        $check_member_stmt->bind_param("i", $user_id);
        $check_member_stmt->execute();
        $member_result = $check_member_stmt->get_result();
        
        if ($member_result->num_rows > 0) {
            $check_member_stmt->close();
            redirect_with_message('error', 'You must leave your current team before joining a new one.');
        }
        $check_member_stmt->close();


        $team_sql = "SELECT team_id, team_name FROM team WHERE team_name = ?";
        $team_stmt = $conn->prepare($team_sql);
        $team_stmt->bind_param("s", $team_name_to_join);
        $team_stmt->execute();
        $team_result = $team_stmt->get_result();

        if ($team_result->num_rows === 0) {
            $team_stmt->close();
            redirect_with_message('error', 'Team name not found or misspelled.');
        }

        $team = $team_result->fetch_assoc();
        $team_id = $team['team_id'];
        $team_name = $team['team_name'];
        $team_stmt->close();

        $conn->begin_transaction();
        try {
            $is_captain = 0;
            $sql_member = "INSERT INTO team_members (team_id, user_id, is_captain) VALUES (?, ?, ?)";
            $stmt_member = $conn->prepare($sql_member);
            $stmt_member->bind_param("iii", $team_id, $user_id, $is_captain);
            if (!$stmt_member->execute()) {
                throw new Exception("Membership failed: " . $stmt_member->error);
            }
            $stmt_member->close();

            $conn->commit();
            redirect_with_message('success', 'Successfully joined team **' . htmlspecialchars($team_name) . '**!');

        } catch (Exception $e) {
            $conn->rollback();
            error_log("Team Join Error: " . $e->getMessage());
            redirect_with_message('error', 'Failed to join team: ' . htmlspecialchars($e->getMessage()));
        }
    }

    if (isset($_POST['leave_team'])) {
        $team_to_leave_id = $_POST['team_id'];

        $conn->begin_transaction();
        try {
            $check_captain_sql = "SELECT captain_user_id FROM team WHERE team_id = ?";
            $check_captain_stmt = $conn->prepare($check_captain_sql);
            $check_captain_stmt->bind_param("i", $team_to_leave_id);
            $check_captain_stmt->execute();
            $captain_result = $check_captain_stmt->get_result();
            $captain_row = $captain_result->fetch_assoc();
            $check_captain_stmt->close();

            if ($captain_row && $captain_row['captain_user_id'] == $user_id) {
            }

            $delete_sql = "DELETE FROM team_members WHERE user_id = ? AND team_id = ?";
            $delete_stmt = $conn->prepare($delete_sql);
            $delete_stmt->bind_param("ii", $user_id, $team_to_leave_id);
            
            if (!$delete_stmt->execute()) {
                throw new Exception("Failed to delete membership: " . $delete_stmt->error);
            }
            $delete_stmt->close();
            
            $conn->commit();
            redirect_with_message('success', 'Successfully left the team!');
            
        } catch (Exception $e) {
            $conn->rollback();
            error_log("Leave Team Error: " . $e->getMessage());
            redirect_with_message('error', 'Failed to leave team: ' . htmlspecialchars($e->getMessage()));
        }
    }
    
    if (isset($_POST['disband_team'])) {
        $team_to_disband_id = $_POST['team_id'];
        $team_name = $_POST['team_name']; 

        $conn->begin_transaction();
        try {
            $check_captain_sql = "SELECT team_id FROM team WHERE team_id = ? AND captain_user_id = ?";
            $check_captain_stmt = $conn->prepare($check_captain_sql);
            $check_captain_stmt->bind_param("ii", $team_to_disband_id, $user_id);
            $check_captain_stmt->execute();
            
            if ($check_captain_stmt->get_result()->num_rows === 0) {
                $check_captain_stmt->close();
                throw new Exception("Authorization failed: Not the captain or team not found.");
            }
            $check_captain_stmt->close();

            $delete_members_sql = "DELETE FROM team_members WHERE team_id = ?";
            $delete_members_stmt = $conn->prepare($delete_members_sql);
            $delete_members_stmt->bind_param("i", $team_to_disband_id);
            $delete_members_stmt->execute();
            $delete_members_stmt->close();

            $delete_team_sql = "DELETE FROM team WHERE team_id = ?";
            $delete_team_stmt = $conn->prepare($delete_team_sql);
            $delete_team_stmt->bind_param("i", $team_to_disband_id);
            $delete_team_stmt->execute();
            $delete_team_stmt->close();

            $conn->commit();
            redirect_with_message('success', 'Team **' . htmlspecialchars($team_name) . '** has been successfully disbanded.');

        } catch (Exception $e) {
            $conn->rollback();
            error_log("Disband Team Error: " . $e->getMessage());
            redirect_with_message('error', 'Failed to disband team: ' . htmlspecialchars($e->getMessage()));
        }
    }

    if (isset($_POST['set_active_team'])) {
        $new_active_team_id = $_POST['team_id'];

        $conn->begin_transaction();
        try {
            $check_member_sql = "SELECT team_id FROM team_members WHERE user_id = ?";
            $check_member_stmt = $conn->prepare($check_member_sql);
            $check_member_stmt->bind_param("i", $user_id);
            $check_member_stmt->execute();
            $member_result = $check_member_stmt->get_result();
            $check_member_stmt->close();
            
            if ($member_result->num_rows > 0) {
                throw new Exception("You must leave your current active team before setting another as active.");
            }

            $check_captain_sql = "SELECT team_name FROM team WHERE team_id = ? AND captain_user_id = ?";
            $check_captain_stmt = $conn->prepare($check_captain_sql);
            $check_captain_stmt->bind_param("ii", $new_active_team_id, $user_id);
            $check_captain_stmt->execute();
            $team_row = $check_captain_stmt->get_result()->fetch_assoc();
            $check_captain_stmt->close();
            
            if (!$team_row) {
                 throw new Exception("Team not found or you are not the captain.");
            }
            $team_name = $team_row['team_name'];

            $is_captain = 1; 
            $sql_member = "INSERT INTO team_members (team_id, user_id, is_captain) VALUES (?, ?, ?)";
            $stmt_member = $conn->prepare($sql_member);
            $stmt_member->bind_param("iii", $new_active_team_id, $user_id, $is_captain);
            
            if (!$stmt_member->execute()) {
                throw new Exception("Failed to set active team membership: " . $stmt_member->error);
            }
            $stmt_member->close();

            $conn->commit();
            redirect_with_message('success', 'Successfully set **' . htmlspecialchars($team_name) . '** as your active team!');

        } catch (Exception $e) {
            $conn->rollback();
            error_log("Set Active Team Error: " . $e->getMessage());
            redirect_with_message('error', 'Failed to set active team: ' . htmlspecialchars($e->getMessage()));
        }

    }

    // --- NEW INVITATION SYSTEM LOGIC ---

    // 1. Logic for Sending an Invitation
    if (isset($_POST['send_invite'])) {
        $team_id_to_invite = (int)$_POST['team_id'];
        $member_identifier = htmlspecialchars(trim($_POST['member_identifier']));
        $team_name_for_msg = htmlspecialchars($_POST['team_name']);

        if (empty($member_identifier)) {
            redirect_with_message('error', 'Please enter the Username or Email of the player you want to invite.');
        }

        $conn->begin_transaction();
        try {
            // A. Authorization Check (Captain)
            $check_captain_sql = "SELECT team_name FROM team WHERE team_id = ? AND captain_user_id = ?";
            $check_captain_stmt = $conn->prepare($check_captain_sql);
            $check_captain_stmt->bind_param("ii", $team_id_to_invite, $user_id);
            $check_captain_stmt->execute();
            if ($check_captain_stmt->get_result()->num_rows === 0) {
                $check_captain_stmt->close();
                throw new Exception("Authorization failed: You are not the captain of this team.");
            }
            $check_captain_stmt->close();

            // B. Find Receiver User ID
            $get_member_sql = "
                SELECT u.id, pp.username
                FROM users u
                JOIN players_profile pp ON u.id = pp.user_id
                WHERE pp.username = ? OR u.email = ?
            ";
            $get_member_stmt = $conn->prepare($get_member_sql);
            $get_member_stmt->bind_param("ss", $member_identifier, $member_identifier);
            $get_member_stmt->execute();
            $member_row = $get_member_stmt->get_result()->fetch_assoc();
            $get_member_stmt->close();

            if (!$member_row) {
                throw new Exception("Player with the given Username or Email was not found.");
            }
            $member_user_id = $member_row['id'];
            $member_username = $member_row['username'];

            if ($member_user_id == $user_id) {
                throw new Exception("You cannot invite yourself.");
            }
            
            // C. Check if player is already a member of ANY team (preventing unnecessary invites)
            $check_existing_member_sql = "SELECT team_id FROM team_members WHERE user_id = ?";
            $check_existing_member_stmt = $conn->prepare($check_existing_member_sql);
            $check_existing_member_stmt->bind_param("i", $member_user_id);
            $check_existing_member_stmt->execute();
            if ($check_existing_member_stmt->get_result()->num_rows > 0) {
                $check_existing_member_stmt->close();
                throw new Exception("Player is already a member of an active team. They must leave first.");
            }
            $check_existing_member_stmt->close();


            // D. Check for Pending/Accepted Invites for THIS specific team
            $check_invite_sql = "SELECT invitation_id FROM team_invitations WHERE team_id = ? AND receiver_user_id = ? AND status = 'Pending'";
            $check_invite_stmt = $conn->prepare($check_invite_sql);
            $check_invite_stmt->bind_param("ii", $team_id_to_invite, $member_user_id);
            $check_invite_stmt->execute();
            if ($check_invite_stmt->get_result()->num_rows > 0) {
                $check_invite_stmt->close();
                throw new Exception("A pending invitation has already been sent to this player for this team.");
            }
            $check_invite_stmt->close();

            // E. Create Invitation (Generate Token)
            $token = bin2hex(random_bytes(20)); // Security token
            $status = 'Pending';
            
            $sql_invite = "INSERT INTO team_invitations (team_id, sender_user_id, receiver_user_id, token, status) VALUES (?, ?, ?, ?, ?)";
            $stmt_invite = $conn->prepare($sql_invite);
            $stmt_invite->bind_param("iiiss", $team_id_to_invite, $user_id, $member_user_id, $token, $status);

            if (!$stmt_invite->execute()) {
                throw new Exception("Failed to send invitation: " . $stmt_invite->error);
            }
            $stmt_invite->close();

            $conn->commit();
            redirect_with_message('success', 'Invitation successfully sent to **' . htmlspecialchars($member_username) . '** for team **' . $team_name_for_msg . '**! They must accept to join.');

        } catch (Exception $e) {
            $conn->rollback();
            error_log("Send Invite Error: " . $e->getMessage());
            redirect_with_message('error', 'Failed to send invitation: ' . htmlspecialchars($e->getMessage()));
        }
    }

    // 2. Logic for Accepting an Invitation
    if (isset($_POST['accept_invite'])) {
        $invitation_id = (int)$_POST['invitation_id'];

        $conn->begin_transaction();
        try {
            // A. Check if the user is already a member of ANY team
            $check_member_sql = "SELECT team_id FROM team_members WHERE user_id = ?";
            $check_member_stmt = $conn->prepare($check_member_sql);
            $check_member_stmt->bind_param("i", $user_id);
            $check_member_stmt->execute();
            if ($check_member_stmt->get_result()->num_rows > 0) {
                $check_member_stmt->close();
                throw new Exception("You must leave your current team before accepting a new invitation.");
            }
            $check_member_stmt->close();
            
            // B. Fetch invitation details
            $sql_invite = "SELECT team_id, receiver_user_id FROM team_invitations WHERE invitation_id = ? AND status = 'Pending'";
            $stmt_invite = $conn->prepare($sql_invite);
            $stmt_invite->bind_param("i", $invitation_id);
            $stmt_invite->execute();
            $invite = $stmt_invite->get_result()->fetch_assoc();
            $stmt_invite->close();

            if (!$invite || $invite['receiver_user_id'] !== $user_id) {
                throw new Exception("Invalid, expired, or unauthorized invitation.");
            }
            
            $team_id = $invite['team_id'];

            // C. Add User to team_members
            $is_captain = 0;
            $sql_join = "INSERT INTO team_members (team_id, user_id, is_captain) VALUES (?, ?, ?)";
            $stmt_join = $conn->prepare($sql_join);
            $stmt_join->bind_param("iii", $team_id, $user_id, $is_captain);
            if (!$stmt_join->execute()) {
                throw new Exception("Failed to join team: " . $stmt_join->error);
            }
            $stmt_join->close();

            // D. Update Invitation Status
            $sql_update = "UPDATE team_invitations SET status = 'Accepted' WHERE invitation_id = ?";
            $stmt_update = $conn->prepare($sql_update);
            $stmt_update->bind_param("i", $invitation_id);
            $stmt_update->execute();
            $stmt_update->close();

            $conn->commit();
            redirect_with_message('success', 'You have successfully accepted the invitation and joined the team! 🎉');

        } catch (Exception $e) {
            $conn->rollback();
            error_log("Accept Invite Error: " . $e->getMessage());
            redirect_with_message('error', 'Failed to accept invitation: ' . htmlspecialchars($e->getMessage()));
        }
    }

    // 3. Logic for Rejecting an Invitation
    if (isset($_POST['reject_invite'])) {
        $invitation_id = (int)$_POST['invitation_id'];

        $conn->begin_transaction();
        try {
            // Fetch and validate
            $sql_invite = "SELECT team_id, receiver_user_id FROM team_invitations WHERE invitation_id = ? AND status = 'Pending'";
            $stmt_invite = $conn->prepare($sql_invite);
            $stmt_invite->bind_param("i", $invitation_id);
            $stmt_invite->execute();
            $invite = $stmt_invite->get_result()->fetch_assoc();
            $stmt_invite->close();

            if (!$invite || $invite['receiver_user_id'] !== $user_id) {
                throw new Exception("Invalid or already processed invitation.");
            }

            // Update Invitation Status
            $sql_update = "UPDATE team_invitations SET status = 'Rejected' WHERE invitation_id = ?";
            $stmt_update = $conn->prepare($sql_update);
            $stmt_update->bind_param("i", $invitation_id);
            $stmt_update->execute();
            $stmt_update->close();

            $conn->commit();
            redirect_with_message('info', 'Invitation successfully rejected.');

        } catch (Exception $e) {
            $conn->rollback();
            error_log("Reject Invite Error: " . $e->getMessage());
            redirect_with_message('error', 'Failed to reject invitation: ' . htmlspecialchars($e->getMessage()));
        }
    }
    // --- END NEW INVITATION SYSTEM LOGIC ---

    // REMOVED: Old direct 'add_member' logic block.
}


$team_data = null;
$team_members = [];

if (!$db_error) {
    $sql_team = "
        SELECT 
            t.team_id, t.team_name, t.captain_user_id,
            tm.is_captain
        FROM team t
        JOIN team_members tm ON t.team_id = tm.team_id
        WHERE tm.user_id = ?
    ";

    $stmt_team = $conn->prepare($sql_team);
    if ($stmt_team) {
        $stmt_team->bind_param("i", $user_id);
        $stmt_team->execute();
        $result_team = $stmt_team->get_result();

        if ($result_team->num_rows > 0) {
            $team_data = $result_team->fetch_assoc();
            $team_id = $team_data['team_id'];
            $team_data['role'] = ($team_data['is_captain'] == 1) ? 'Captain' : 'Member';
            
            $sql_members = "
                SELECT 
                    pp.username, pp.ign, tm.is_captain, u.email
                FROM team_members tm
                JOIN players_profile pp ON tm.user_id = pp.user_id
                JOIN users u ON tm.user_id = u.id
                WHERE tm.team_id = ?
                ORDER BY tm.is_captain DESC, pp.username
            ";
            $stmt_members = $conn->prepare($sql_members);
            if ($stmt_members) {
                $stmt_members->bind_param("i", $team_id);
                $stmt_members->execute();
                $result_members = $stmt_members->get_result();
                while ($row = $result_members->fetch_assoc()) {
                    $row['role'] = ($row['is_captain'] == 1) ? 'Captain' : 'Member';
                    $team_members[] = $row;
                }
                $stmt_members->close();
            }
        }
        $stmt_team->close();
    }
}

$active_team_id = $team_data ? $team_data['team_id'] : null;

$captained_teams = [];
if (!$db_error) {
    $sql_captained = "
        SELECT 
            t.team_id, 
            t.team_name,
            (SELECT COUNT(*) FROM team_members tm WHERE tm.team_id = t.team_id) AS member_count,
            CASE 
                WHEN EXISTS (SELECT 1 FROM team_members tm2 WHERE tm2.team_id = t.team_id AND tm2.user_id = ?) THEN 'Member'
                ELSE 'Not Member'
            END AS membership_status
        FROM team t
        WHERE t.captain_user_id = ?
        ORDER BY t.team_name
    ";

    $stmt_captained = $conn->prepare($sql_captained);
    if ($stmt_captained) {
        $stmt_captained->bind_param("ii", $user_id, $user_id);
        $stmt_captained->execute();
        $result_captained = $stmt_captained->get_result();

        while ($row = $result_captained->fetch_assoc()) {
            $captained_teams[] = $row;
        }
        $stmt_captained->close();
    }
}

$all_captained_teams_members = [];
if (!empty($captained_teams) && !$db_error) {
    foreach ($captained_teams as $team) {
        $team_id = $team['team_id'];
        $sql_members = "
            SELECT 
                pp.username, pp.ign, tm.is_captain
            FROM team_members tm
            JOIN players_profile pp ON tm.user_id = pp.user_id
            WHERE tm.team_id = ?
            ORDER BY tm.is_captain DESC, pp.username
        ";
        $stmt_members = $conn->prepare($sql_members);
        if ($stmt_members) {
            $stmt_members->bind_param("i", $team_id);
            $stmt_members->execute();
            $result_members = $stmt_members->get_result();
            
            $members_list = [];
            while ($row = $result_members->fetch_assoc()) {
                $row['role'] = ($row['is_captain'] == 1) ? 'Captain' : 'Member';
                $members_list[] = $row;
            }
            $all_captained_teams_members[$team_id] = $members_list;
            $stmt_members->close();
        }
    }
}

// Fetch Pending Invitations for the logged-in user
$pending_invitations = [];
if (!$db_error) {
    $sql_invites = "
        SELECT 
            ti.invitation_id, t.team_id, t.team_name, pp.username AS sender_username
        FROM team_invitations ti
        JOIN team t ON ti.team_id = t.team_id
        JOIN users u ON ti.sender_user_id = u.id
        JOIN players_profile pp ON u.id = pp.user_id
        WHERE ti.receiver_user_id = ? AND ti.status = 'Pending'
    ";
    $stmt_invites = $conn->prepare($sql_invites);
    if ($stmt_invites) {
        $stmt_invites->bind_param("i", $user_id);
        $stmt_invites->execute();
        $result_invites = $stmt_invites->get_result();
        while ($row = $result_invites->fetch_assoc()) {
            $pending_invitations[] = $row;
        }
        $stmt_invites->close();
    }
}


$unread_notifications = [];
$notification_count = 0;

if (!$db_error) {
    $notification_query = "
        SELECT '1' AS id, 'Your team is registered for BGMI Showdown!' AS message, 'success' AS type, NOW() AS created_at
        UNION ALL
        SELECT '2' AS id, 'The match schedule for Valorant Clash has been released.' AS message, 'info' AS type, DATE_SUB(NOW(), INTERVAL 1 HOUR) AS created_at
        LIMIT 5
    ";
    $notification_result = $conn->query($notification_query);
    if ($notification_result) {
        while($row = $notification_result->fetch_assoc()) {
            $unread_notifications[] = $row;
        }
        $notification_count = count($unread_notifications);
    }
    if ($conn) {
        $conn->close();
    }
}


if (isset($_SESSION['message'])) {
    $message = $_SESSION['message'];
    unset($_SESSION['message']);
}
?><!DOCTYPE html>
<html lang="en" class="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Team Management - Spotwon</title>

    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css"/>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">

    <style>
        body { font-family: 'Inter', sans-serif; scrollbar-width: thin; scrollbar-color: #4b5563 #1f2937; }
        #sidebar, #main-content { transition: all 0.3s ease-in-out; }
        .sidebar-link-text { transition: opacity 0.2s ease-in-out, transform 0.2s ease-in-out; transform: translateX(0); white-space: nowrap; }
        #sidebar.collapsed .sidebar-link-text, #sidebar.collapsed #logo-text { opacity: 0; transform: translateX(-10px); pointer-events: none; }
        #toggleBtn i { transition: transform 0.3s ease; }
        #sidebar.collapsed #toggleBtn i { transform: rotate(180deg); }
        .notification-badge { top: -5px; right: -5px; }
        .modal { background-color: rgba(0, 0, 0, 0.7); }
    </style>
</head>
<body class="bg-gray-900 text-gray-300">

<div class="flex">
    <?php include 'player_sidebar.php'; ?>
      <main id="main-content" class="flex-1 p-6 lg:p-8 bg-gray-900/95">
        <div class="max-w-7xl mx-auto">

            <div class="flex justify-between items-center mb-6">
                <h1 class="text-3xl font-bold text-white">Team Management 🤝</h1>
                <button id="openCreateTeamModal" class="bg-cyan-600 hover:bg-cyan-700 text-white font-semibold py-2 px-4 rounded-lg transition-colors flex items-center shadow-lg shadow-cyan-500/30">
                    <i class="fas fa-plus-circle mr-2"></i> Create Or Join Team
                </button>
            </div>
            
            <?php if ($message): ?>
                <div id="alertMessage" class="p-4 mb-4 rounded-lg 
                    <?php echo $message['type'] === 'success' ? 'bg-green-600/30 text-green-400' : ($message['type'] === 'info' ? 'bg-blue-600/30 text-blue-400' : 'bg-red-600/30 text-red-400'); ?> 
                    font-medium flex justify-between items-center">
                    <?php echo nl2br(htmlspecialchars($message['text'])); ?>
                    <button onclick="document.getElementById('alertMessage').style.display='none';" class="text-xl leading-none text-white">&times;</button>
                </div>
            <?php endif; ?>
            
            <?php if ($db_error): ?>
                <div class="p-4 mb-4 rounded-lg bg-red-800/30 text-red-300 font-medium">
                    <i class="fas fa-exclamation-triangle mr-2"></i> Database Error. Team information cannot be loaded or saved.
                </div>
            <?php endif; ?>

            <?php if ($team_data): ?>
            <div class="mb-8">
                <h2 class="text-2xl font-bold text-white mb-4 flex items-center border-b border-cyan-700 pb-2">
                    <i class="fas fa-shield-alt text-cyan-400 mr-3"></i> Your **Active** Team: <?php echo htmlspecialchars($team_data['team_name']); ?>
                </h2>
                <div class="bg-gray-800 rounded-lg shadow-xl overflow-hidden">
                    <table class="min-w-full divide-y divide-gray-700">
                        <thead class="bg-cyan-900/40">
                            <tr>
                                <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-cyan-300 uppercase tracking-wider">Team Name</th>
                                <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-cyan-300 uppercase tracking-wider">Your Role</th>
                                <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-cyan-300 uppercase tracking-wider">Status</th>
                                <th scope="col" class="px-6 py-3 text-right text-xs font-medium text-cyan-300 uppercase tracking-wider">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-700/50">
                            <tr class="bg-gray-700/50">
                                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-white"><?php echo htmlspecialchars($team_data['team_name']); ?></td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm">
                                    <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full 
                                        <?php echo $team_data['role'] === 'Captain' ? 'bg-yellow-500/20 text-yellow-300' : 'bg-cyan-500/20 text-cyan-300'; ?>">
                                        <?php echo htmlspecialchars($team_data['role']); ?>
                                    </span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm">
                                    <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-green-500/20 text-green-300">
                                        ACTIVE
                                    </span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                    <button onclick="openMembersModal(<?php echo $team_data['team_id']; ?>, '<?php echo htmlspecialchars($team_data['team_name']); ?>')" class="text-cyan-400 hover:text-cyan-300 mr-4 font-semibold">
                                        <i class="fas fa-eye mr-1"></i> View Members
                                    </button>
                                    
                                    <form method="POST" action="player_teams.php" class="inline-block" onsubmit="return confirm('Are you sure you want to <?php echo $team_data['role'] === 'Captain' ? 'disband' : 'leave'; ?> the team <?php echo htmlspecialchars($team_data['team_name']); ?>?');">
                                        <input type="hidden" name="team_id" value="<?php echo $team_data['team_id']; ?>">
                                        <input type="hidden" name="team_name" value="<?php echo htmlspecialchars($team_data['team_name']); ?>">
                                        <?php if ($team_data['role'] === 'Captain'): ?>
                                            <button type="submit" name="disband_team" class="text-red-500 hover:text-red-400">
                                                <i class="fas fa-trash-alt mr-1"></i> Disband Team
                                            </button>
                                        <?php else: ?>
                                            <button type="submit" name="leave_team" class="text-red-500 hover:text-red-400">
                                                <i class="fas fa-sign-out-alt mr-1"></i> Leave Team
                                            </button>
                                        <?php endif; ?>
                                    </form>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
            <?php endif; ?>

            <?php if (!empty($pending_invitations)): ?>
                <div class="mb-8">
                    <h2 class="text-2xl font-bold text-white mb-4 flex items-center border-b border-orange-700 pb-2">
                        <i class="fas fa-inbox text-orange-400 mr-3"></i> Pending Team Invitations (<?php echo count($pending_invitations); ?>)
                    </h2>
                    <p class="text-gray-400 mb-4">You have received invitations. Accept one to join the team (you must not be a member of any other team).</p>
                    
                    <div class="bg-gray-800 rounded-lg shadow-xl overflow-hidden">
                        <table class="min-w-full divide-y divide-gray-700">
                            <thead class="bg-orange-900/40">
                                <tr>
                                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-orange-300 uppercase tracking-wider">Team Name</th>
                                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-orange-300 uppercase tracking-wider">Invited By</th>
                                    <th scope="col" class="px-6 py-3 text-right text-xs font-medium text-orange-300 uppercase tracking-wider">Actions</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-700/50">
                                <?php foreach ($pending_invitations as $invite): ?>
                                    <tr class="hover:bg-gray-700/50 transition-colors">
                                        <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-white"><?php echo htmlspecialchars($invite['team_name']); ?></td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-400"><?php echo htmlspecialchars($invite['sender_username']); ?></td>
                                        <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                            <?php if ($team_data): ?>
                                                <span class="text-sm text-red-500 font-medium">Cannot Accept: Active Team Found</span>
                                            <?php else: ?>
                                                <form method="POST" action="player_teams.php" class="inline-block" onsubmit="return confirm('Do you want to accept the invitation to join <?php echo htmlspecialchars($invite['team_name']); ?>?');">
                                                    <input type="hidden" name="accept_invite" value="1">
                                                    <input type="hidden" name="invitation_id" value="<?php echo $invite['invitation_id']; ?>">
                                                    <button type="submit" class="text-green-500 hover:text-green-400 mr-3 font-semibold">
                                                        <i class="fas fa-check-circle mr-1"></i> Accept
                                                    </button>
                                                </form>
                                            <?php endif; ?>

                                            <form method="POST" action="player_teams.php" class="inline-block" onsubmit="return confirm('Do you want to reject the invitation from <?php echo htmlspecialchars($invite['team_name']); ?>?');">
                                                <input type="hidden" name="reject_invite" value="1">
                                                <input type="hidden" name="invitation_id" value="<?php echo $invite['invitation_id']; ?>">
                                                <button type="submit" class="text-red-500 hover:text-red-400">
                                                    <i class="fas fa-times-circle mr-1"></i> Reject
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            <?php endif; ?>
            
            <?php if (!empty($captained_teams)): ?>
                <div class="mb-8">
                    <h2 class="text-2xl font-bold text-white mb-4 flex items-center border-b border-gray-700 pb-2">
                        <i class="fas fa-crown text-yellow-400 mr-3"></i> Teams You Captain (<?php echo count($captained_teams); ?>)
                    </h2>
                    <p class="text-gray-400 mb-4">You can set one of your Captained teams as your **Active Team** (if you are not already a member of another team).</p>
                    
                    <div class="bg-gray-800 rounded-lg shadow-xl overflow-hidden">
                        <table class="min-w-full divide-y divide-gray-700">
                            <thead class="bg-gray-700">
                                <tr>
                                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-300 uppercase tracking-wider">Team Name</th>
                                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-300 uppercase tracking-wider">Members</th>
                                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-300 uppercase tracking-wider">Status</th>
                                    <th scope="col" class="px-6 py-3 text-right text-xs font-medium text-gray-300 uppercase tracking-wider">Actions</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-700/50">
                                <?php foreach ($captained_teams as $team): ?>
                                    <tr class="hover:bg-gray-700/50 transition-colors">
                                        <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-white">
                                            <?php echo htmlspecialchars($team['team_name']); ?>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-400">
                                            <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-cyan-500/20 text-cyan-300">
                                                <?php echo htmlspecialchars($team['member_count']); ?> Members
                                            </span>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm">
                                            <?php 
                                                $is_active_captain_team = $active_team_id === $team['team_id'];
                                                $is_member_of_any_team = $team_data !== null;
                                            ?>
                                            <?php if ($is_active_captain_team): ?>
                                                <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-green-500/20 text-green-300">
                                                    ACTIVE TEAM
                                                </span>
                                            <?php elseif ($is_member_of_any_team): ?>
                                                <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-red-500/20 text-red-300">
                                                    NOT ACTIVE (Leave Current Team)
                                                </span>
                                            <?php else: ?>
                                                <form method="POST" action="player_teams.php" class="inline-block">
                                                    <input type="hidden" name="set_active_team" value="1">
                                                    <input type="hidden" name="team_id" value="<?php echo $team['team_id']; ?>">
                                                    <button type="submit" class="text-yellow-500 hover:text-yellow-400 text-xs font-semibold">
                                                        <i class="fas fa-check-square mr-1"></i> Set as Active
                                                    </button>
                                                </form>
                                            <?php endif; ?>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                            <a href="team_management.php?team_id=<?php echo $team['team_id']; ?>" class="text-cyan-400 hover:text-cyan-300 mr-4 font-semibold">
                                                <i class="fas fa-cogs mr-1"></i> Manage Team
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            <?php endif; ?>

            <?php if (!$team_data && empty($captained_teams) && empty($pending_invitations)): ?>
                <div class="bg-gray-800 p-8 rounded-xl shadow-xl border-2 border-dashed border-gray-700 text-center">
                    <i class="fas fa-users-slash text-6xl text-gray-600 mb-4"></i>
                    <h2 class="text-2xl font-semibold text-white mb-2">You are not part of any team.</h2>
                    <p class="text-gray-400">Create a new team, join an existing one, or check for invitations above to start competing!</p>
                    <button id="openFirstTeamButton" class="mt-4 bg-cyan-600 hover:bg-cyan-700 text-white font-semibold py-2 px-6 rounded-lg transition-colors">
                        <i class="fas fa-plus-circle mr-2"></i> Create Your First Team
                    </button>
                </div>
            <?php endif; ?>

        </div>
    </main>


</div>

<div id="createTeamModal" class="modal fixed inset-0 z-50 flex items-center justify-center hidden">
    <div class="bg-gray-800 rounded-xl p-8 max-w-lg w-full shadow-2xl border border-cyan-700/50 transform transition-all duration-300 scale-95 opacity-0">
        <div class="flex justify-between items-center mb-6 border-b border-gray-700 pb-3">
            <h3 class="text-2xl font-bold text-white"><i class="fas fa-users-cog text-cyan-400 mr-2"></i> Create or Join Team</h3>
            <button id="closeCreateTeamModal" class="text-gray-400 hover:text-white text-3xl leading-none">&times;</button>
        </div>
        
        <div class="flex mb-6 border-b border-gray-700">
            <button class="tab-button p-2 text-white font-semibold border-b-2 border-cyan-500 transition-colors duration-200" data-tab="create">Create Team</button>
            <button class="tab-button p-2 text-gray-400 hover:text-white font-semibold border-b-2 border-transparent hover:border-gray-500 ml-4 transition-colors duration-200" data-tab="join">Join Team</button>
        </div>

        <div id="create-tab" class="tab-content">
            <h4 class="text-xl font-semibold text-white mb-4">Create a New Team 🚀</h4>
            <form action="player_teams.php" method="POST">
                <input type="hidden" name="create_team" value="1">
                <div class="mb-4">
                    <label for="team_name_create" class="block text-sm font-medium text-gray-400 mb-2">Team Name</label>
                    <input type="text" id="team_name_create" name="team_name" required 
                           class="w-full p-3 rounded-lg bg-gray-700 border border-gray-600 focus:ring-cyan-500 focus:border-cyan-500 text-white" 
                           placeholder="e.g., Invincible Warriors" maxlength="50">
                </div>
                <button type="submit" name="create_team_submit" class="w-full bg-green-600 hover:bg-green-700 text-white font-semibold py-3 px-4 rounded-lg transition-colors flex items-center justify-center">
                    <i class="fas fa-plus mr-2"></i> Create Team
                </button>
                <p class="text-xs text-gray-500 mt-3 text-center">You will automatically be set as the Captain.</p>
            </form>
        </div>

        <div id="join-tab" class="tab-content hidden">
            <h4 class="text-xl font-semibold text-white mb-4">Join an Existing Team 🌐</h4>
            <form action="player_teams.php" method="POST">
                <input type="hidden" name="join_team" value="1">
                <div class="mb-4">
                    <label for="team_name_to_join_input" class="block text-sm font-medium text-gray-400 mb-2">Team Name to Join</label>
                    <input type="text" id="team_name_to_join_input" name="team_name_to_join" required 
                           class="w-full p-3 rounded-lg bg-gray-700 border border-gray-600 focus:ring-blue-500 focus:border-blue-500 text-white" 
                           placeholder="Enter existing team name" maxlength="50">
                </div>
                <button type="submit" name="join_team_submit" class="w-full bg-blue-600 hover:bg-blue-700 text-white font-semibold py-3 px-4 rounded-lg transition-colors flex items-center justify-center">
                    <i class="fas fa-sign-in-alt mr-2"></i> Join Team
                </button>
                <p class="text-xs text-gray-500 mt-3 text-center">You must not be a member of any other active team.</p>
            </form>
        </div>
        
    </div>
</div>
<div id="membersModal" class="modal fixed inset-0 z-50 flex items-center justify-center hidden">
    <div class="bg-gray-800 rounded-lg p-6 w-full max-w-3xl shadow-2xl border border-gray-700">
        <div class="flex justify-between items-center mb-4 border-b border-gray-700 pb-2">
            <h3 class="text-2xl font-bold text-white" id="membersModalTitle">Team Roster</h3>
            <button onclick="closeModal('membersModal')" class="text-gray-400 hover:text-white text-3xl">&times;</button>
        </div>
        
        <?php if ($team_data && $team_data['role'] === 'Captain'): ?>
        <div class="bg-gray-700/50 p-4 rounded-lg mb-4 border border-green-500/50">
            <h4 class="text-lg font-semibold text-white mb-2 flex items-center"><i class="fas fa-paper-plane text-green-400 mr-2"></i> Send Team Invitation</h4>
            <form method="POST" action="player_teams.php" class="flex gap-3">
                <input type="hidden" name="send_invite" value="1">
                <input type="hidden" name="team_id" id="inviteTeamIdInput" value="">
                <input type="hidden" name="team_name" id="inviteTeamNameInput" value="">
                <input type="text" name="member_identifier" required placeholder="Player's Username or Email"
                    class="flex-1 px-3 py-2 bg-gray-600 border border-gray-500 rounded-lg text-white focus:outline-none focus:ring-2 focus:ring-green-500 text-sm"
                >
                <button type="submit" class="bg-green-600 hover:bg-green-700 text-white font-semibold py-2 px-4 rounded-lg transition-colors shadow-md text-sm">
                    Invite
                </button>
            </form>
        </div>
        <?php endif; ?>

        <div id="membersModalContent" class="space-y-3">
            </div>

    </div>
</div>

<script>
    // Ensure these PHP variables are defined at the top of your PHP file
    const allTeamsMembersData = <?php echo json_encode($all_captained_teams_members ?? []); ?>;
    const activeTeamMembersData = <?php echo json_encode($team_members ?? []); ?>;
    const currentActiveTeamId = <?php echo json_encode($active_team_id ?? null); ?>;
    const currentUserId = <?php echo json_encode($user_id ?? null); ?>;
    
    // Legacy closeModal function (still used by membersModal)
    function closeModal(id) {
        // Use the new animated close for the main modal, otherwise use instant close
        if (id === 'createTeamModal') {
            const modalContent = document.getElementById('createTeamModal').querySelector('div:first-child');
            modalContent.classList.remove('scale-100', 'opacity-100');
            modalContent.classList.add('scale-95', 'opacity-0');
            setTimeout(() => {
                document.getElementById(id).classList.add('hidden');
            }, 300);
        } else {
            document.getElementById(id).classList.add('hidden');
        }
    }

    function openMembersModal(teamId, teamName) {
        const modal = document.getElementById('membersModal');
        const title = document.getElementById('membersModalTitle');
        const content = document.getElementById('membersModalContent');
        const inviteTeamIdInput = document.getElementById('inviteTeamIdInput');
        const inviteTeamNameInput = document.getElementById('inviteTeamNameInput');

        title.textContent = 'Team Roster: ' + teamName;
        content.innerHTML = '';
        
        // Populate Hidden Inputs for Invitation Form (only visible if captain)
        if (inviteTeamIdInput) {
            inviteTeamIdInput.value = teamId;
        }
        if (inviteTeamNameInput) {
            inviteTeamNameInput.value = teamName;
        }

        let membersList;
        if (currentActiveTeamId == teamId) {
            membersList = activeTeamMembersData;
        } else {
            membersList = allTeamsMembersData[teamId];
        }

        if (membersList) {
            membersList.forEach(member => {
                const isCaptain = member.role === 'Captain';
                const isCurrentUser = member.user_id == currentUserId;

                const memberDiv = document.createElement('div');
                memberDiv.className = 'flex items-center justify-between p-3 bg-gray-700/50 rounded-lg border border-gray-600';
                
                memberDiv.innerHTML = `
                    <div class="flex flex-col">
                        <p class="font-medium text-white">
                            ${member.username} 
                            <span class="text-sm text-gray-400 ml-2">(IGN: ${member.ign})</span>
                        </p>
                        <p class="text-xs text-gray-500">${member.email}</p>
                    </div>
                    <div class="flex items-center gap-4">
                        <span class="text-sm px-3 py-1 rounded-full ${isCaptain ? 'bg-yellow-500/20 text-yellow-300' : 'bg-cyan-500/20 text-cyan-300'}">
                            ${member.role}
                        </span>
                        </div>
                `;
                content.appendChild(memberDiv);
            });
        } else {
            content.innerHTML = '<p class="text-gray-400 text-center py-4">No member data available for this team.</p>';
        }

        modal.classList.remove('hidden');
    }

    // New/Updated JavaScript for Modal and Tab Control
    document.addEventListener('DOMContentLoaded', function() {
        const createModal = document.getElementById('createTeamModal');
        const openModalButton = document.getElementById('openCreateTeamModal');
        const closeModalButton = document.getElementById('closeCreateTeamModal');
        const modalContent = createModal.querySelector('div:first-child');
        const openFirstTeamButton = document.getElementById('openFirstTeamButton');

        // Tab functionality
        const tabButtons = document.querySelectorAll('.tab-button');
        const tabContents = document.querySelectorAll('.tab-content');

        function activateTab(tabName) {
            tabButtons.forEach(button => {
                if (button.getAttribute('data-tab') === tabName) {
                    button.classList.add('border-cyan-500', 'text-white');
                    button.classList.remove('border-transparent', 'text-gray-400', 'hover:border-gray-500');
                } else {
                    button.classList.remove('border-cyan-500', 'text-white');
                    button.classList.add('border-transparent', 'text-gray-400', 'hover:border-gray-500');
                }
            });

            tabContents.forEach(content => {
                if (content.id === tabName + '-tab') {
                    content.classList.remove('hidden');
                } else {
                    content.classList.add('hidden');
                }
            });
        }
        
        // Modal Open Function
        function openCreateTeamModal() {
            createModal.classList.remove('hidden');
            // Animate the modal
            setTimeout(() => {
                modalContent.classList.remove('scale-95', 'opacity-0');
                modalContent.classList.add('scale-100', 'opacity-100');
            }, 10);
            activateTab('create'); // Ensure 'Create Team' tab is shown by default
        }

        // Modal Close Function
        function closeCreateTeamModal() {
            modalContent.classList.remove('scale-100', 'opacity-100');
            modalContent.classList.add('scale-95', 'opacity-0');
            setTimeout(() => {
                createModal.classList.add('hidden');
            }, 300); // Match this duration with the CSS transition duration
        }

        // Tab Event Listeners
        tabButtons.forEach(button => {
            button.addEventListener('click', function() {
                activateTab(this.getAttribute('data-tab'));
            });
        });
        
        // Modal Open/Close Event Listeners
        if (openModalButton) {
            openModalButton.addEventListener('click', openCreateTeamModal);
        }
        if (closeModalButton) {
            closeModalButton.addEventListener('click', closeCreateTeamModal);
        }
        if (openFirstTeamButton) {
             openFirstTeamButton.addEventListener('click', openCreateTeamModal);
        }

        // Close when clicking outside the modal
        createModal.addEventListener('click', function(e) {
            if (e.target === createModal) {
                closeCreateTeamModal();
            }
        });
        
        // Close Members Modal on outside click (replaces old window.onclick)
        document.getElementById('membersModal').addEventListener('click', function(e) {
            if (e.target === document.getElementById('membersModal')) {
                closeModal('membersModal');
            }
        });

        // Close when pressing the escape key
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                if (!createModal.classList.contains('hidden')) {
                    closeCreateTeamModal();
                } else if (!document.getElementById('membersModal').classList.contains('hidden')) {
                     closeModal('membersModal');
                }
            }
        });
        
        // Sidebar toggle functionality
    //     document.getElementById('toggleBtn').addEventListener('click', function() {
    //         const sidebar = document.getElementById('sidebar');
    //         const mainContent = document.getElementById('main-content');
    //         sidebar.classList.toggle('collapsed');
            
    //         if (sidebar.classList.contains('collapsed')) {
    //             sidebar.style.minWidth = '65px';
    //             mainContent.style.marginLeft = '65px';
    //         } else {
    //             sidebar.style.minWidth = '260px';
    //             mainContent.style.marginLeft = '260px';
    //         }
    //     });

    //     // Initialize sidebar state based on classes
    //     const sidebar = document.getElementById('sidebar');
    //     const mainContent = document.getElementById('main-content');
    //     if (!sidebar.classList.contains('collapsed')) {
    //         sidebar.style.minWidth = '260px';
    //         mainContent.style.marginLeft = '260px';
    //     }
    // });
</script>

</body>
</html>