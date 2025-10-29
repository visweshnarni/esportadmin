<?php
session_start();
include "config.php";

$db_error = false;
$player_data = null;
$notification_count = 0; // Initialize notification count

// --- 1. Security Check and Database Setup ---
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'player') {
    header('Location: index.php'); 
    exit();
}

$user_id = $_SESSION['user_id'];

if ($conn->connect_error) {
    error_log("Database connection failed: " . $conn->connect_error);
    $db_error = true;
} else {
    
    // --- 2. Profile Update Handling (POST Logic) ---
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
        
        // Sanitize and capture input data
        $full_name = htmlspecialchars(trim($_POST['full_name']));
        $ign = htmlspecialchars(trim($_POST['ign']));
        $uid = htmlspecialchars(trim($_POST['uid']));
        $phone = htmlspecialchars(trim($_POST['phone']));
        $game_preference = htmlspecialchars(trim($_POST['game_preference']));
        
        $conn->begin_transaction();

        try {
            // A. Update players_profile Table (non-image fields)
            $sql_profile = "UPDATE players_profile SET username=?, ign=?, uid=?, phone=?, game_preference=? WHERE user_id=?";
            $stmt_profile = $conn->prepare($sql_profile);
            $stmt_profile->bind_param("sssssi", $full_name, $ign, $uid, $phone, $game_preference, $user_id);
            if (!$stmt_profile->execute()) {
                throw new Exception("Profile update failed: " . $stmt_profile->error);
            }
            $stmt_profile->close();
            
            // B. Handle Image Upload and DB Path Update
            if (isset($_FILES['avatar']) && $_FILES['avatar']['error'] == 0) {
                $target_dir = "uploads/avatars/";
                
                // Create directory if it doesn't exist
                if (!is_dir($target_dir)) {
                    mkdir($target_dir, 0777, true);
                }
                
                $file_extension = strtolower(pathinfo($_FILES['avatar']['name'], PATHINFO_EXTENSION));
                $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif'];
                
                if (!in_array($file_extension, $allowed_extensions)) {
                    throw new Exception("Invalid file type. Only JPG, JPEG, PNG, GIF are allowed.");
                }

                $max_size = 5 * 1024 * 1024; // 5MB
                if ($_FILES['avatar']['size'] > $max_size) {
                    throw new Exception("File size exceeds 5MB limit.");
                }

                // Use user_id for a unique, predictable filename
                $new_file_name = $user_id . '_avatar.' . $file_extension;
                $target_file = $target_dir . $new_file_name;

                if (!move_uploaded_file($_FILES['avatar']['tmp_name'], $target_file)) {
                    throw new Exception("File upload failed. Check file size and directory permissions.");
                }
                
                // UPDATE: Store the new avatar path in the database
                $sql_avatar = "UPDATE players_profile SET avatar_path = ? WHERE user_id = ?";
                $stmt_avatar = $conn->prepare($sql_avatar);
                $stmt_avatar->bind_param("si", $target_file, $user_id);
                if (!$stmt_avatar->execute()) {
                    throw new Exception("Avatar path update failed: " . $stmt_avatar->error);
                }
                $stmt_avatar->close();
            }
            
            $conn->commit();
            $_SESSION['message'] = ['type' => 'success', 'text' => 'Profile updated successfully!'];
            header('Location: player_dashboard.php');
            exit();

        } catch (Exception $e) {
            $conn->rollback();
            error_log("Profile Update Error: " . $e->getMessage());
            $_SESSION['message'] = ['type' => 'error', 'text' => 'Update failed: ' . htmlspecialchars($e->getMessage())];
            header('Location: player_dashboard.php');
            exit();
        }
    }
    
    // --- 3. Data Fetching Logic (GET Logic) ---
    $sql = "
        SELECT 
            u.email,
            pp.username AS full_name,  
            pp.ign,
            pp.uid, 
            pp.phone, 
            pp.game_preference,
            pp.avatar_path 
        FROM users u
        LEFT JOIN players_profile pp ON u.id = pp.user_id
        WHERE u.id = ? AND u.role = 'player'
    ";

    $stmt = $conn->prepare($sql);
    
    if ($stmt === false) {
        error_log("SQL Prepare Error: " . $conn->error);
        $player_data = null;
    } else {
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 0) {
            $player_data = null;
        } else {
            $player_data = $result->fetch_assoc();
        }

        $stmt->close();
    }
    
    // --- 4. Notification Setup (Fixed) ---
    $current_user_id = $_SESSION['user_id'];
    $unread_notifications = []; 

    // A. Fetch the unread count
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
    
    // B. Fetch the actual unread notifications (n.type column REMOVED)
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
            // Add a default 'type' key to prevent errors in HTML display logic
            $row['type'] = 'general'; 
            $unread_notifications[] = $row;
        }
        $stmt_fetch->close();
    }

    // Set default values if data fetch failed or for null paths
    $default_display = [
        'full_name' => 'Player Not Found',
        'email' => 'N/A',
        'ign' => 'N/A',
        'uid' => 'N/A',
        'phone' => 'N/A',
        'game_preference' => 'N/A',
        'avatar_path' => null
    ];

    // Combine fetched data with defaults
    $display = $player_data ?: $default_display;

    // Logic to set the correct image source (path) for display
    $DEFAULT_AVATAR = 'https://placehold.co/100x100?text=P';
    $display['avatar_src'] = !empty($display['avatar_path']) 
                                ? htmlspecialchars($display['avatar_path']) 
                                : $DEFAULT_AVATAR;

    // Prepare data for JavaScript use
    $player_json = json_encode($player_data);

    // Handle and clear temporary session message
    $message = null;
    if (isset($_SESSION['message'])) {
        $message = $_SESSION['message'];
        unset($_SESSION['message']);
    }
}
?>
<!DOCTYPE html>
<html lang="en" class="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Player Dashboard - Spotwon</title>
    
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css"/>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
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
        .notification-badge { top: -5px; right: -5px; }
    </style>
</head>
<body class="bg-gray-900 text-gray-300">

<div class="flex">
    <?php include 'player_sidebar.php'; ?>
    <main id="main-content" class="flex-1 p-6 lg:p-8 bg-gray-900/95">
        <div class="max-w-7xl mx-auto">
            
            <div class="flex justify-between items-center mb-6">
                <h1 class="text-3xl font-bold text-white">Player Dashboard 👋</h1>
                <div class="relative">
                    <button id="notificationBtn" class="p-3 rounded-full bg-gray-800 text-gray-300 hover:bg-gray-700 focus:outline-none focus:ring-2 focus:ring-cyan-400 relative">
                        <i class="fas fa-bell text-xl"></i>
                        <?php if ($notification_count > 0): ?>
                            <span id="notificationBadge" class="notification-badge absolute inline-flex items-center justify-center px-2 py-1 text-xs font-bold leading-none text-red-100 transform bg-red-600 rounded-full">
                                <?php echo $notification_count > 9 ? '9+' : $notification_count; ?>
                            </span>
                        <?php endif; ?>
                    </button>

                    <div id="notificationDropdown" class="absolute right-0 mt-2 w-80 bg-gray-800 rounded-lg shadow-2xl z-30 hidden border border-gray-700">
                        <div class="py-2">
                            <h3 class="px-4 py-2 text-sm font-semibold text-white border-b border-gray-700">Notifications (<?php echo $notification_count; ?> New)</h3>
                            
                            <?php if (!empty($unread_notifications)): ?>
                                <?php foreach ($unread_notifications as $notif): ?>
                                    <a href="#" class="flex px-4 py-3 border-b border-gray-700 hover:bg-gray-700 transition-colors duration-150">
                                        <div class="flex-shrink-0 mr-3">
                                            <i class="fas fa-circle text-xs <?php echo $notif['type'] === 'general' ? 'text-green-500' : 'text-cyan-500'; ?>"></i>
                                        </div>
                                        <div>
                                            <p class="text-sm font-medium text-white line-clamp-2"><?php echo htmlspecialchars($notif['message']); ?></p>
                                            <p class="text-xs text-gray-500 mt-1"><?php echo (new DateTime($notif['created_at']))->format('M d, H:i'); ?></p>
                                        </div>
                                    </a>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <p class="text-center text-gray-500 py-4 text-sm">You're all caught up! (No new notifications)</p>
                            <?php endif; ?>
                            
                            <div class="p-2 border-t border-gray-700">
                                <a href="#" class="block text-center text-sm text-cyan-400 hover:text-cyan-300">View All</a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <?php if ($message): ?>
                <div id="alertMessage" class="p-4 mb-4 rounded-lg 
                    <?php echo $message['type'] === 'success' ? 'bg-green-600/30 text-green-400' : 'bg-red-600/30 text-red-400'; ?> 
                    font-medium flex justify-between items-center">
                    <?php echo htmlspecialchars($message['text']); ?>
                    <button onclick="document.getElementById('alertMessage').style.display='none';" class="text-xl leading-none">&times;</button>
                </div>
            <?php endif; ?>

            <div class="bg-gray-800 rounded-lg shadow-lg p-6 flex flex-col md:flex-row items-center gap-6 mb-8">
                <img 
                    class="w-24 h-24 rounded-full border-4 border-cyan-400 object-cover" 
                    src="<?php echo htmlspecialchars($display['avatar_src']); ?>" 
                    alt="<?php echo htmlspecialchars($display['full_name']); ?>'s Avatar"
                >
                <div>
                    <h1 id="playerFullName" class="text-3xl font-bold text-white"><?php echo htmlspecialchars($display['full_name']); ?></h1>
                    <p id="playerIGNUID" class="text-cyan-400">IGN: <?php echo htmlspecialchars($display['ign']); ?> | UID: <?php echo htmlspecialchars($display['uid']); ?></p>
                    <div class="flex items-center gap-4 mt-2 text-gray-400">
                        <span id="playerEmail"><i class="fas fa-envelope mr-1"></i> <?php echo htmlspecialchars($display['email']); ?></span>
                        <span id="playerPhone"><i class="fas fa-phone mr-1"></i> <?php echo htmlspecialchars($display['phone']); ?></span>
                    </div>
                </div>
                <?php if ($db_error): ?>
                    <div class="ml-auto p-2 bg-red-800 text-red-300 rounded-lg">Database Error. Data shown may be incomplete.</div>
                <?php endif; ?>
                <button id="editProfileBtn" class="ml-auto bg-cyan-500 text-white font-bold py-2 px-4 rounded-lg hover:bg-cyan-600 transition-colors mt-4 md:mt-0">Edit Profile</button>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
                <div class="bg-gray-800 p-5 rounded-lg">
                    <h3 class="font-semibold text-lg text-white mb-2">Game Preference</h3>
                    <div class="flex gap-2">
                        <span id="playerPref" class="bg-gray-700 text-cyan-300 text-sm font-medium px-3 py-1 rounded-full"><?php echo htmlspecialchars($display['game_preference']); ?></span>
                    </div>
                </div>
                <div class="bg-gray-800 p-5 rounded-lg">
                    <h3 class="font-semibold text-lg text-white mb-2">Total Matches</h3>
                    <p class="text-3xl font-bold text-cyan-400">42</p>
                </div>
                <div class="bg-gray-800 p-5 rounded-lg">
                    <h3 class="font-semibold text-lg text-white mb-2">Win Rate</h3>
                    <p class="text-3xl font-bold text-green-400">68%</p>
                </div>
            </div>

            <div>
                <h2 class="text-2xl font-bold text-white mb-4">Match History</h2>
                <div class="bg-gray-800 rounded-lg overflow-hidden">
                    <div class="overflow-x-auto">
                        <table class="w-full text-left">
                            <thead class="bg-gray-700/50">
                                <tr>
                                    <th class="p-4 font-semibold text-white">Tournament</th>
                                    <th class="p-4 font-semibold text-white">Date</th>
                                    <th class="p-4 font-semibold text-white">Result</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr class="border-b border-gray-700 hover:bg-gray-700/30 transition-colors duration-200">
                                    <td class="p-4">BGMI Showdown</td>
                                    <td class="p-4">2025-10-01</td>
                                    <td class="p-4"><span class="px-3 py-1 text-sm font-medium rounded-full bg-green-500/20 text-green-400">Winner</span></td>
                                </tr>
                                <tr class="border-b border-gray-700 hover:bg-gray-700/30 transition-colors duration-200">
                                    <td class="p-4">Valorant Clash</td>
                                    <td class="p-4">2025-09-15</td>
                                    <td class="p-4"><span class="px-3 py-1 text-sm font-medium rounded-full bg-yellow-500/20 text-yellow-400">Runner-up</span></td>
                                </tr>
                                <tr class="hover:bg-gray-700/30 transition-colors duration-200">
                                    <td class="p-4">Free Fire Mania</td>
                                    <td class="p-4">2025-08-20</td>
                                    <td class="p-4"><span class="px-3 py-1 text-sm font-medium rounded-full bg-red-500/20 text-red-400">Eliminated</span></td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

        </div>
    </main>
</div>

<div id="profileModal" class="fixed inset-0 bg-black bg-opacity-70 flex items-center justify-center hidden z-50 transition-opacity duration-300">
    <div class="bg-gray-800 rounded-lg shadow-xl w-full max-w-md border border-gray-700 mx-4">
        <div class="flex justify-between items-center p-4 border-b border-gray-700">
            <h5 class="text-xl font-semibold text-white">Edit Profile</h5>
            <button id="closeProfileModal" class="text-gray-400 hover:text-white text-2xl leading-none">&times;</button>
        </div>
        <div class="p-6">
            <form id="profileForm" method="POST" enctype="multipart/form-data" action="player_dashboard.php">
                <input type="hidden" name="update_profile" value="1">
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    
                    <input type="text" name="full_name" id="modal_full_name" placeholder="Full Name" required class="w-full bg-gray-700 text-white border border-gray-600 rounded-lg px-3 py-2 focus:outline-none focus:ring-2 focus:ring-cyan-500">
                    
                    <input type="email" name="email" id="modal_email" placeholder="Email" required readonly class="w-full bg-gray-700 text-gray-400 border border-gray-600 rounded-lg px-3 py-2 cursor-not-allowed">
                    
                    <input type="text" name="phone" id="modal_phone" placeholder="Phone" class="w-full bg-gray-700 text-white border border-gray-600 rounded-lg px-3 py-2 focus:outline-none focus:ring-2 focus:ring-cyan-500">
                    
                    <input type="text" name="ign" id="modal_ign" placeholder="IGN (In-Game Name)" required class="w-full bg-gray-700 text-white border border-gray-600 rounded-lg px-3 py-2 focus:outline-none focus:ring-2 focus:ring-cyan-500">
                    
                    <input type="text" name="uid" id="modal_uid" placeholder="UID (Game ID)" class="w-full bg-gray-700 text-white border border-gray-600 rounded-lg px-3 py-2 focus:outline-none focus:ring-2 focus:ring-cyan-500">
                    
                    <select name="game_preference" id="modal_game_preference" required class="w-full bg-gray-700 text-white border border-gray-600 rounded-lg px-3 py-2 focus:outline-none focus:ring-2 focus:ring-cyan-500">
                        <option value="">Select Game Preference</option>
                        <option value="BGMI">BGMI</option>
                        <option value="Free Fire">Free Fire</option>
                        <option value="Valorant">Valorant</option>
                        <option value="Other">Other</option>
                    </select>

                </div>

                <div class="mt-4">
                    <label for="avatar_upload" class="block text-gray-400 mb-2">Change Avatar (Max 5MB)</label>
                    <input type="file" name="avatar" id="avatar_upload" accept="image/png, image/jpeg" class="w-full bg-gray-700 text-white border border-gray-600 rounded-lg px-3 py-2 file:mr-4 file:py-1 file:px-4 file:rounded-full file:border-0 file:text-sm file:font-semibold file:bg-cyan-500 file:text-white hover:file:bg-cyan-600">
                </div>

                <div class="flex justify-end gap-3 mt-6">
                    <button type="button" id="cancelProfile" class="px-4 py-2 bg-gray-600 text-white rounded-lg hover:bg-gray-500 transition-colors">Cancel</button>
                    <button type="submit" class="px-4 py-2 bg-cyan-500 text-white font-semibold rounded-lg hover:bg-cyan-600 transition-colors">Save Changes</button>
                </div>
            </form>
        </div>
    </div>
</div>
<script>
    const playerData = <?php echo $player_json; ?>;

    // --- Notification Dropdown Toggle ---
    const notificationBtn = document.getElementById('notificationBtn');
    const notificationDropdown = document.getElementById('notificationDropdown');
    const notificationBadge = document.getElementById('notificationBadge'); 

    notificationBtn.addEventListener('click', (e) => {
        e.stopPropagation(); 
        const isCurrentlyHidden = notificationDropdown.classList.contains('hidden');
        notificationDropdown.classList.toggle('hidden');
        // Only mark as read if the dropdown is opening and the badge exists (i.e., count > 0)
        if (isCurrentlyHidden && notificationBadge) {
            // Send AJAX request to mark notifications as read
            fetch('mark_as_read.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                // Send an empty body as user ID is retrieved from the session
                body: JSON.stringify({}) 
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    console.log(`Marked ${data.count} notifications as read.`);
                    // Remove the badge immediately after successful mark-as-read operation
                    if (notificationBadge) {
                        notificationBadge.remove();
                    }
                    // Optionally, update the count in the dropdown title
                    const title = document.querySelector('#notificationDropdown h3');
                    if (title) {
                        title.textContent = 'Notifications (0 New)';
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
        if (!notificationDropdown.classList.contains('hidden') && !notificationBtn.contains(e.target)) {
            notificationDropdown.classList.add('hidden');
        }
    });
    // ------------------------------------------

    // --- Profile Modal Logic ---
    const profileModal = document.getElementById('profileModal');
    const editProfileBtn = document.getElementById('editProfileBtn');
    const closeProfileModalBtn = document.getElementById('closeProfileModal');
    const cancelProfileBtn = document.getElementById('cancelProfile');

    // Get modal input fields for population
    const modalFullName = document.getElementById('modal_full_name');
    const modalEmail = document.getElementById('modal_email');
    const modalPhone = document.getElementById('modal_phone');
    const modalIGN = document.getElementById('modal_ign');
    const modalUID = document.getElementById('modal_uid');
    const modalGamePref = document.getElementById('modal_game_preference');

    const openModal = () => {
        // 1. Populate the form fields with current data before opening
        if (playerData) {
            modalFullName.value = playerData.full_name || '';
            modalEmail.value = playerData.email || '';
            modalPhone.value = playerData.phone || '';
            modalIGN.value = playerData.ign || '';
            modalUID.value = playerData.uid || '';
            // Select the correct option in the dropdown
            modalGamePref.value = playerData.game_preference || '';
        }

        // 2. Open Modal
        profileModal.classList.remove('hidden');
    };

    const closeModal = () => {
        // Clear file input on close for security and clean state
        document.getElementById('avatar_upload').value = '';
        profileModal.classList.add('hidden');
    }

    editProfileBtn.addEventListener('click', openModal);
    closeProfileModalBtn.addEventListener('click', closeModal);
    cancelProfileBtn.addEventListener('click', closeModal);

    // Close modal when clicking outside
    profileModal.addEventListener('click', (event) => {
        if (event.target === profileModal) {
            closeModal();
        }
    });

</script></body>
</html>