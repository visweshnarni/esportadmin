<?php
session_start();
include "config.php";


if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'organizer') {
    header('Location: login.php'); 
    exit();
}

$organizer_user_id = $_SESSION['user_id'] ?? 2;

$current_user_id = $_SESSION['user_id'];
    $notification_count = 0;
    $unread_notifications = []; 

    // A. Fetch the unread count for the organizer
    $count_sql = "
        SELECT COUNT(id) AS unread_count
        FROM user_notifications_status
        WHERE user_id = ? AND is_read = 0
    ";
    
    $stmt_count = $conn->prepare($count_sql);
    if ($stmt_count) {
        $stmt_count->bind_param("i", $current_user_id);
        $stmt_count->execute();
        $result_count = $stmt_count->get_result();
        $row_count = $result_count->fetch_assoc();

        if ($row_count) {
            $notification_count = $row_count['unread_count']; 
        }
        $stmt_count->close();
    }
    
    // B. Fetch the actual unread notifications
    $fetch_notif_sql = "
        SELECT 
            n.message, n.created_at
        FROM notifications n
        JOIN user_notifications_status uns ON n.notification_id = uns.notification_id
        WHERE uns.user_id = ? AND uns.is_read = 0
        ORDER BY n.created_at DESC
        LIMIT 5
    ";
    
    $stmt_fetch = $conn->prepare($fetch_notif_sql);
    if ($stmt_fetch) {
        $stmt_fetch->bind_param("i", $current_user_id);
        $stmt_fetch->execute();
        $result_fetch = $stmt_fetch->get_result();
        while($row = $result_fetch->fetch_assoc()) {
            // Added default 'type' key to prevent errors in HTML display logic
            $row['type'] = 'general'; 
            $unread_notifications[] = $row;
        }
        $stmt_fetch->close();
    }

$club = [];
$player_list = [];

if ($organizer_user_id) {
    // IMPORTANT: Selecting 'id' (the club's primary key/club_id) for the AJAX request
    $stmt = $conn->prepare("
        SELECT 
            user_id, club_name, clg_name, club_president_name, club_email, 
            city, state, contact_phone, upi_id, description, 
            club_logo_url, social_media_url
        FROM organizer_profiles 
        WHERE user_id = ?
    ");
    $stmt->bind_param("i", $organizer_user_id);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $club_data = $result->fetch_assoc();
        
        $location_display = trim(($club_data['city'] ?? '') . (!empty($club_data['state']) ? ', ' . $club_data['state'] : ''));

        $club = [
            'club_id' => $club_data['user_id'] ?? 0, // Fetched Club ID
            // Registration/Required Fields
            'club_name' => $club_data['club_name'] ?? 'Organizer Club',
            'clg_name' => $club_data['clg_name'] ?? 'N/A',
            'club_president_name' => $club_data['club_president_name'] ?? 'N/A',
            'club_email' => $club_data['club_email'] ?? 'N/A',

            // Updatable Fields
            'location' => $location_display ?: 'N/A', // Display location
            'city' => $club_data['city'] ?? '', // For form field
            'state' => $club_data['state'] ?? '', // For form field
            'description' => $club_data['description'] ?? 'Please complete your club profile setup.',
            'club_logo' => $club_data['club_logo_url'] ?? 'https://placehold.co/100x100?text=C',
            'upi_id' => $club_data['upi_id'] ?? '',
            'contact_phone' => $club_data['contact_phone'] ?? '',
            'social_media_url' => $club_data['social_media_url'] ?? '',
        ];
    }
    $stmt->close();
}

// Player list fetching logic (kept the same)
$player_list_query = "
    SELECT pp.username, pp.ign, pp.uid, u.email, pp.game_preference
    FROM players_profile pp
    JOIN users u ON pp.user_id = u.id
    LIMIT 5
";
$result_players = $conn->query($player_list_query);

if ($result_players && $result_players->num_rows > 0) {
    while($row = $result_players->fetch_assoc()) {
        $player_list[] = [
            'name' => $row['username'],
            'ign_uid' => $row['ign'] . ' / ' . $row['uid'],
            'game' => $row['game_preference'],
            'email' => $row['email']
        ];
    }
}

$conn->close();

$club_logo_src = $club['club_logo'] ?? 'https://placehold.co/100x100?text=C';

// Fallback logic for missing club data
if (empty($club) || !isset($club['club_id'])) {
    $club['club_id'] = 0; // Ensure club_id is set for the JS function
    $club['club_name'] = 'Club Name Not Found';
    $club['location'] = 'N/A';
    $club['description'] = 'Please complete your club profile setup.';
    $club['upi_id'] = '';
    $club['contact_phone'] = '';
    $club['clg_name'] = '';
    $club['club_president_name'] = '';
    $club['club_email'] = '';
    $club['social_media_url'] = '';
    $club['city'] = '';
    $club['state'] = '';
}

$message = $_GET['message'] ?? null;
$status = $_GET['status'] ?? null;
?>
<!DOCTYPE html>
<html lang="en" class="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($club['club_name'] ?? 'Organizer'); ?> - Dashboard</title>
    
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
        .modal { transition: opacity 0.2s ease-in-out; }
        .modal.hidden { opacity: 0; visibility: hidden; }
        .modal.hidden .modal-content { transform: scale(0.95); }
        .modal-content { transition: transform 0.2s ease-in-out; }
    </style>
</head>
<body class="bg-gray-900 text-gray-300">


<div class="flex">
    
    <?php include 'sidebar_menu.php'; ?>

   <main id="main-content" class="flex-1 p-6 lg:p-8 bg-gray-900/95">

        <div class="max-w-7xl mx-auto">
            
            <?php if ($message): ?>
                <div class="p-4 mb-6 rounded-lg <?php echo $status == 'success' ? 'bg-green-500/20 text-green-300 border border-green-500' : 'bg-red-500/20 text-red-300 border border-red-500'; ?>" role="alert">
                    <i class="fas <?php echo $status == 'success' ? 'fa-check-circle' : 'fa-exclamation-triangle'; ?> mr-2"></i>
                    **<?php echo htmlspecialchars(ucfirst($status)); ?>:** <?php echo htmlspecialchars($message); ?>
                </div>
            <?php endif; ?>
            <div class="flex justify-between items-center mb-6">
    <h1 class="text-3xl font-bold text-white">Club Dashboard</h1>
    
    <div class="relative">
        <button id="notificationBtn" class="p-3 rounded-full bg-gray-800 text-gray-300 hover:bg-gray-700 focus:outline-none focus:ring-2 focus:ring-orange-400 relative">
            <i class="fas fa-bell text-xl"></i>
            <?php if ($notification_count > 0): ?>
                <span id="notificationBadge" class="absolute top-0 right-0 inline-flex items-center justify-center px-2 py-1 text-xs font-bold leading-none text-red-100 transform translate-x-1/2 -translate-y-1/2 bg-red-600 rounded-full">
                    <?php echo $notification_count > 9 ? '9+' : $notification_count; ?>
                </span>
            <?php endif; ?>
        </button>

        <div id="notificationDropdown" class="absolute right-0 mt-2 w-80 bg-gray-800 rounded-xl shadow-2xl z-30 hidden border border-gray-700/60">
            <div class="py-2">
                <h3 class="px-4 py-2 text-sm font-semibold text-white border-b border-gray-700/60">Notifications (<?php echo $notification_count; ?> New)</h3>
                
                <?php if (!empty($unread_notifications)): ?>
                    <?php foreach ($unread_notifications as $notif): ?>
                        <a href="manage_tournaments.php" class="flex px-4 py-3 border-b border-gray-700/60 hover:bg-gray-700 transition-colors duration-150" title="Click to view related area">
                            <div class="flex-shrink-0 mr-3 mt-1">
                                <i class="fas fa-circle text-xs text-orange-400"></i>
                            </div>
                            <div>
                                <p class="text-sm font-medium text-white line-clamp-2"><?php echo htmlspecialchars($notif['message']); ?></p>
                                <p class="text-xs text-gray-500 mt-1"><?php echo (new DateTime($notif['created_at']))->format('M d, H:i'); ?></p>
                            </div>
                        </a>
                    <?php endforeach; ?>
                    <a href="#" id="markAllReadBtn" class="block text-center text-sm text-gray-400 hover:text-orange-400 py-2 border-t border-gray-700/60">Mark all as read</a>
                <?php else: ?>
                    <p class="text-center text-gray-500 py-4 text-sm">You're all caught up! (No new notifications)</p>
                <?php endif; ?>
                
            </div>
        </div>
    </div>
    </div>

            <div class="bg-gray-800 rounded-lg shadow-lg p-6 flex flex-col md:flex-row items-center gap-6 mb-8 border-l-4 border-orange-400">
                <img class="w-24 h-24 rounded-full border-4 border-gray-700 object-cover" src="<?php echo $club_logo_src; ?>" alt="Club Logo">
                <div class="flex-1">
                    <h2 class="text-3xl font-bold text-white"><?php echo htmlspecialchars($club['club_name']); ?></h2>
                    <p class="text-gray-400 text-lg">
                        <i class="fas fa-map-marker-alt mr-2"></i><?php echo htmlspecialchars($club['location']); ?>
                    </p>
                    <?php if (!empty($club['contact_phone'])): ?>
                    <p class="text-gray-400 text-lg">
                        <i class="fas fa-phone mr-2"></i><?php echo htmlspecialchars($club['contact_phone']); ?>
                    </p>
                    <?php endif; ?>
                    <p class="text-gray-500 mt-2 text-sm"><?php echo htmlspecialchars($club['description']); ?></p>
                </div>
                <button onclick="openModal()" class="bg-orange-500 text-white font-bold py-2 px-4 rounded-lg hover:bg-orange-600 transition-colors mt-4 md:mt-0">Edit Club Profile</button>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
                <a href="create_tournament.php" class="bg-gray-800 p-5 rounded-lg hover:ring-2 ring-orange-400 transition-shadow duration-200 cursor-pointer block">
                    <i class="fas fa-plus-circle text-3xl text-orange-400 mb-3"></i>
                    <h3 class="font-semibold text-xl text-white">Create New Tournament</h3>
                    <p class="text-gray-400 text-sm">Organize a new tournament or scrimmage.</p>
                </a>
                
                <a href="manage_tournaments.php" class="bg-gray-800 p-5 rounded-lg hover:ring-2 ring-orange-400 transition-shadow duration-200 cursor-pointer block">
                    <i class="fas fa-list-alt text-3xl text-orange-400 mb-3"></i>
                    <h3 class="font-semibold text-xl text-white">Manage My Tournaments</h3>
                    <p class="text-gray-400 text-sm">View, edit, and manage all your events.</p>
                </a>
                
                <div class="bg-gray-800 p-5 rounded-lg hover:ring-2 ring-orange-400 transition-shadow duration-200 cursor-pointer">
                   <a href="organizer_manage_matches.php">
                  <i class="fas fa-clipboard-list text-3xl text-orange-400 mb-3"></i>
                    <h3 class="font-semibold text-xl text-white">Match Registration Forms</h3>
                    <p class="text-gray-400 text-sm">View open forms and player entries.</p>
                </div>
                    </a>
            </div>
            
           <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
    <a href="organizer_club_analytics.php" 
       class="bg-gray-800 p-5 rounded-lg hover:ring-2 ring-orange-400 transition-shadow duration-200 cursor-pointer block"
       title="View detailed analytics for your club and tournaments">
        
        <i class="fas fa-chart-line text-3xl text-orange-400 mb-3"></i>
        <h3 class="font-semibold text-xl text-white">Club Analytics</h3>
        <p class="text-gray-400 text-sm">See participation trends and player activity.</p>
        
    </a>
</div>

            <div id="players" class="mt-8">
                <h2 class="text-2xl font-bold text-white mb-4"><i class="fas fa-users mr-2 text-orange-400"></i> Club Registered Players (Preview)</h2>
                <div class="bg-gray-800 rounded-lg overflow-hidden">
                    <div class="overflow-x-auto">
                        <table class="w-full text-left">
                            <thead class="bg-gray-700/50">
                                <tr>
                                    <th class="p-4 font-semibold text-white">Name</th>
                                    <th class="p-4 font-semibold text-white">IGN / UID</th>
                                    <th class="p-4 font-semibold text-white">Game Preference</th>
                                    <th class="p-4 font-semibold text-white">Email</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (count($player_list) > 0): ?>
                                    <?php foreach ($player_list as $player): ?>
                                        <tr class="border-b border-gray-700 hover:bg-gray-700/30 transition-colors duration-200">
                                            <td class="p-4"><?php echo htmlspecialchars($player['name']); ?></td>
                                            <td class="p-4 text-orange-300"><?php echo htmlspecialchars($player['ign_uid']); ?></td>
                                            <td class="p-4"><?php echo htmlspecialchars($player['game']); ?></td>
                                            <td class="p-4 text-gray-500"><?php echo htmlspecialchars($player['email']); ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr class="border-b border-gray-700">
                                        <td class="p-4 text-center text-gray-500" colspan="4">No players currently associated with your club.</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                <a href="#full-player-list" class="mt-4 inline-block text-orange-400 hover:text-orange-300">View Full Player Management →</a>
            </div>

        </div>
    </main>
</div>

<div id="editClubModal" class="modal fixed inset-0 bg-black bg-opacity-70 flex items-center justify-center z-50 hidden">
    <div class="bg-gray-800 p-8 rounded-xl w-full max-w-3xl shadow-2xl border border-gray-700/50 modal-content">
        
        <div class="flex justify-between items-center border-b border-gray-700 pb-3 mb-4">
            <h3 class="text-2xl font-bold text-white">Edit Club Profile</h3>
            <button type="button" onclick="closeModal()" class="text-gray-400 hover:text-white p-2 rounded-full hover:bg-gray-700">
                <i class="fas fa-times"></i>
            </button>
        </div>

        <form action="process_club_edit.php" method="POST" enctype="multipart/form-data" class="space-y-4">
            <input type="hidden" name="organizer_id" value="<?php echo $organizer_user_id; ?>">
            <input type="hidden" name="existing_logo_url" value="<?php echo htmlspecialchars($club['club_logo']); ?>"> 
            <input type="hidden" name="existing_city" value="<?php echo htmlspecialchars($club['city']); ?>">
            <input type="hidden" name="existing_state" value="<?php echo htmlspecialchars($club['state']); ?>">

            <div class="grid grid-cols-1 md:grid-cols-3 gap-4 border border-gray-700/50 p-4 rounded-lg bg-gray-700/30">
                <div class="relative">
                    <label class="block text-sm font-medium text-gray-400 mb-1">President/Head</label>
                    <p class="w-full px-4 py-2 bg-gray-900/50 rounded-lg text-gray-300 text-sm border-none">
                        <?php echo htmlspecialchars($club['club_president_name']); ?>
                    </p>
                    
                    <button type="button" 
                            onclick="showPresidentRequestModal(<?php echo $organizer_user_id; ?>, <?php echo $club['club_id']; ?>, '<?php echo htmlspecialchars($club['club_president_name']); ?>')" 
                            class="absolute bottom-0 right-0 m-1 p-1 bg-blue-600 hover:bg-blue-700 text-white text-xs rounded-lg transition-colors leading-none" 
                            title="Request Admin approval to change President/Head name">
                        <i class="fas fa-edit"></i> Request Edit
                    </button>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-400 mb-1">College/Institution</label>
                    <p class="w-full px-4 py-2 bg-gray-900/50 rounded-lg text-gray-300 text-sm border-none"><?php echo htmlspecialchars($club['clg_name']); ?></p>
                </div>
                <div>
                    <label for="club_email_info" class="block text-sm font-medium text-gray-400 mb-1">Official Club Email</label>
                    <p id="club_email_info" class="w-full px-4 py-2 bg-gray-900/50 rounded-lg text-gray-300 text-sm border-none"><?php echo htmlspecialchars($club['club_email']); ?></p>
                </div>
            </div>
                
            <hr class="border-gray-700/50">

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div class="space-y-4">
                    <div>
                        <label for="club_name" class="block text-sm font-medium text-gray-400 mb-1">Club Name *</label>
                        <input type="text" id="club_name" name="club_name" required value="<?php echo htmlspecialchars($club['club_name']); ?>" class="w-full px-4 py-2 bg-gray-700 border border-gray-600 rounded-lg text-white focus:ring-orange-500 focus:border-orange-500">
                    </div>
                    
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label for="city" class="block text-sm font-medium text-gray-400 mb-1">City *</label>
                            <input type="text" id="city" name="city" required value="<?php echo htmlspecialchars($club['city']); ?>" class="w-full px-4 py-2 bg-gray-700 border border-gray-600 rounded-lg text-white focus:ring-orange-500 focus:border-orange-500">
                        </div>
                        <div>
                            <label for="state" class="block text-sm font-medium text-gray-400 mb-1">State *</label>
                            <input type="text" id="state" name="state" required value="<?php echo htmlspecialchars($club['state']); ?>" class="w-full px-4 py-2 bg-gray-700 border border-gray-600 rounded-lg text-white focus:ring-orange-500 focus:border-orange-500">
                        </div>
                    </div>

                    <div>
                        <label for="upi_id" class="block text-sm font-medium text-gray-400 mb-1">UPI ID for Payments *</label>
                        <input type="text" id="upi_id" name="upi_id" required value="<?php echo htmlspecialchars($club['upi_id']); ?>" placeholder="e.g., yourclub@upi" class="w-full px-4 py-2 bg-gray-700 border border-gray-600 rounded-lg text-white focus:ring-orange-500 focus:border-orange-500">
                        <p class="text-xs text-gray-500 mt-1">Entry fees collect करने के लिए इस्तेमाल होगा।</p>
                    </div>
                </div>

                <div class="space-y-4">
                    <div>
                        <label for="contact_phone" class="block text-sm font-medium text-gray-400 mb-1">Contact Mobile Number</label>
                        <input type="tel" id="contact_phone" name="contact_phone" value="<?php echo htmlspecialchars($club['contact_phone']); ?>" placeholder="e.g., 9876543210" maxlength="15" class="w-full px-4 py-2 bg-gray-700 border border-gray-600 rounded-lg text-white focus:ring-orange-500 focus:border-orange-500">
                        <p class="text-xs text-gray-500 mt-1">Tournament coordination के लिए इस्तेमाल होगा।</p>
                    </div>

                    <div>
                        <label for="social_media_url" class="block text-sm font-medium text-gray-400 mb-1">Social Media Link (Discord/Instagram)</label>
                        <input type="url" id="social_media_url" name="social_media_url" value="<?php echo htmlspecialchars($club['social_media_url']); ?>" placeholder="e.g., https://discord.gg/yourclub" class="w-full px-4 py-2 bg-gray-700 border border-gray-600 rounded-lg text-white focus:ring-orange-500 focus:border-orange-500">
                    </div>

                    <div>
                        <label for="club_logo_file" class="block text-sm font-medium text-gray-400 mb-1">Upload New Logo File</label>
                        <input type="file" id="club_logo_file" name="club_logo_file" accept="image/jpeg,image/png,image/gif" class="w-full text-sm text-gray-400
                            file:mr-4 file:py-2 file:px-4
                            file:rounded-full file:border-0
                            file:text-sm file:font-semibold
                            file:bg-orange-500 file:text-white
                            hover:file:bg-orange-600
                        ">
                        <p class="text-xs text-gray-500 mt-1">Logo अपलोड करें। (JPG, PNG, GIF, max 2MB)</p>
                    </div>
                </div>
            </div>
                
            <div>
                <label for="description" class="block text-sm font-medium text-gray-400 mb-1">Description</label>
                <textarea id="description" name="description" rows="3" class="w-full px-4 py-2 bg-gray-700 border border-gray-600 rounded-lg text-white focus:ring-orange-500 focus:border-orange-500"><?php echo htmlspecialchars($club['description']); ?></textarea>
            </div>
                
            <div class="pt-4 flex justify-end gap-3">
                <button type="button" onclick="closeModal()" class="bg-gray-600 text-white font-bold py-2 px-4 rounded-lg hover:bg-gray-700 transition-colors">Cancel</button>
                <button type="submit" class="bg-green-600 text-white font-bold py-2 px-4 rounded-lg hover:bg-green-700 transition-colors">Save Changes</button>
            </div>
        </form>

    </div>
</div>

<script>
    const toggleBtn = document.getElementById('toggleBtn');
    const sidebar = document.getElementById('sidebar');
    const mainContent = document.getElementById('main-content');
    const editClubModal = document.getElementById('editClubModal');
    // --- Notification Dropdown Toggle & Mark as Read Logic ---
const notificationBtn = document.getElementById('notificationBtn');
const notificationDropdown = document.getElementById('notificationDropdown');
const notificationBadge = document.getElementById('notificationBadge'); 
const markAllReadBtn = document.getElementById('markAllReadBtn');

notificationBtn.addEventListener('click', (e) => {
    e.stopPropagation(); 
    const isCurrentlyHidden = notificationDropdown.classList.contains('hidden');
    
    // Toggle Dropdown
    notificationDropdown.classList.toggle('hidden');

    // Mark as read logic (Runs only when opening the dropdown and unread notifications exist)
    if (isCurrentlyHidden && notificationBadge) {
        // Send AJAX request to mark notifications as read to mark_organizer_read.php
        fetch('mark_organizer_read.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({}) // Empty body is fine, user ID is from session
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                console.log(`Marked ${data.count} notifications as read.`);
                
                // Visually remove the badge
                if (notificationBadge) {
                    notificationBadge.remove();
                }
                
                // Update the dropdown title and remove/disable mark read button
                const title = document.querySelector('#notificationDropdown h3');
                if (title) {
                    title.textContent = 'Notifications (0 New)';
                }
                if (markAllReadBtn) {
                    markAllReadBtn.remove();
                }
            } else {
                console.error('Failed to mark notifications as read:', data.message);
            }
        })
        .catch(error => {
            console.error('Network error during mark-as-read:', error);
        });
    }
});

// Close dropdown when clicking outside
document.addEventListener('click', (e) => {
    if (!notificationDropdown.classList.contains('hidden') && !notificationBtn.contains(e.target) && !notificationDropdown.contains(e.target)) {
        notificationDropdown.classList.add('hidden');
    }
});

// If the separate 'Mark all as read' button exists, attach an event listener to prevent event conflicts
if (markAllReadBtn) {
    markAllReadBtn.addEventListener('click', (e) => {
        e.preventDefault(); 
        notificationBtn.click(); // Programmatically click the bell to trigger the mark-as-read logic
    });
}

    mainContent.style.marginLeft = '100px'; 

    toggleBtn.addEventListener('click', () => {
        const isCollapsed = sidebar.classList.toggle('collapsed');
        
        if (isCollapsed) {
            sidebar.style.minWidth = '80px';
            mainContent.style.marginLeft = '80px';
        } else {
            sidebar.style.minWidth = '100px';
            mainContent.style.marginLeft = '100px';
        }
    });

    function openModal() {
        editClubModal.classList.remove('hidden');
        editClubModal.classList.add('flex');
    }

    function closeModal() {
        editClubModal.classList.remove('flex');
        editClubModal.classList.add('hidden');
    }

    window.onclick = function(event) {
        if (event.target == editClubModal) {
            closeModal();
        }
    }


    /**
     * Handles the AJAX request to send a President/Head name change request to the Admin.
     * @param {number} organizerId - The ID of the organizer user.
     * @param {number} clubId - The ID of the club profile being edited.
     * @param {string} currentName - The current president's name.
     */
    function showPresidentRequestModal(organizerId, clubId, currentName) {
        // 1. Prompt user for the new name
        const newName = prompt(`Current President/Head: ${currentName}\n\nEnter the new name you wish to request Admin approval for:`);

        if (newName === null || newName.trim() === "") {
            alert("Request Cancelled or name is blank.");
            return;
        }

        const trimmedNewName = newName.trim();

        // 2. Confirmation
        if (confirm(`You are requesting the Admin to change the name to:\n\nNew Name: ${trimmedNewName}\n\nConfirm?`)) {
            
            // Close the main club edit modal to show success message on the main dashboard
            closeModal(); 
            
            // 3. AJAX Request using Fetch API
            fetch('process_admin_request.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                // Data sent to the backend (PHP)
                body: `action=request_president_edit&organizer_id=${organizerId}&club_id=${clubId}&new_president_name=${encodeURIComponent(trimmedNewName)}`
            })
            .then(response => {
                // Check if response is JSON, otherwise throw error
                const contentType = response.headers.get("content-type");
                if (contentType && contentType.indexOf("application/json") !== -1) {
                    return response.json();
                } else {
                    throw new Error("Received non-JSON response from server.");
                }
            })
            .then(data => {
                if(data.status === 'success') {
                    // Success pop-up
                    alert("✅ Request Sent Successfully! The name will be updated upon Admin approval.");
                } else {
                    // Error pop-up
                    alert(`❌ Error sending request: ${data.message}`);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert("❌ A network or server communication error occurred. Please try again.");
            });

        } else {
            alert("Request Cancelled.");
        }
    }
</script>

</body>
</html>