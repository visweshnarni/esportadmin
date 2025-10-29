<?php
session_start();
include "../config.php";

// --- 1. Security Check: Only allow logged-in Admins ---
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: index.php'); 
    exit();
}


// 3. Fetch Pending Organizers (Role: organizer, Status: pending)
// Joining users and organizer_profiles tables to display necessary club info
$sql = "
    SELECT 
        u.id AS user_id, 
        u.email, 
        op.club_name, 
        op.clg_name,
        op.contact_person, 
        u.registration_date
    FROM users u
    JOIN organizer_profiles op ON u.id = op.user_id
    WHERE u.role = 'organizer' AND u.status = 'pending'
    ORDER BY u.registration_date ASC
";
$result = $conn->query($sql);
$pending_count = $result ? $result->num_rows : 0;
?>
<!DOCTYPE html>
<html lang="en" class="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Organizer Approvals - Admin Panel</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css"/>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style> 
        body { font-family: 'Inter', sans-serif; }
        .pending-list { max-height: 85vh; overflow-y: auto; }
        .approved-message { transition: opacity 0.5s ease-in-out, transform 0.5s ease; transform: translateX(-10%); }
    </style>
</head>
<body class="bg-gray-900 text-gray-300">

<div class="flex">
    <aside class="bg-gray-900/80 backdrop-blur-sm border-r border-gray-700/60 h-screen sticky top-0 flex flex-col min-w-[260px] z-20">
        <div class="flex items-center p-4 border-b border-gray-700/60 h-[65px]">
          <i class="fas fa-gamepad text-2xl text-cyan-400 mr-3"></i>
          <h1 class="text-xl font-bold text-white">Spotwon Admin</h1>
        </div>
        <nav class="flex-1 px-3 py-4">
          <a href="admin_dashboard.php" class="flex items-center gap-3 px-4 py-2.5 rounded-lg text-gray-300 hover:bg-cyan-500/10 hover:text-cyan-300 transition-colors duration-200">
            <i class="fas fa-chart-line w-5 text-center"></i> Dashboard
          </a>
          <a href="admin_panel_organizer_approvals.php" class="flex items-center gap-3 px-4 py-2.5 mt-2 rounded-lg bg-yellow-500/10 text-yellow-300 transition-colors duration-200 font-medium">
            <i class="fas fa-user-check w-5 text-center"></i> Organizer Approvals
            <?php if ($pending_count > 0): ?>
                <span class="ml-auto bg-red-600 text-white text-xs font-semibold px-2 py-0.5 rounded-full"><?php echo $pending_count; ?></span>
            <?php endif; ?>
          </a>
          <a href="admin_manage_clubs.php" class="flex items-center gap-3 px-4 py-2.5 mt-2 rounded-lg text-gray-300 hover:bg-cyan-500/10 hover:text-cyan-300 transition-colors duration-200">
            <i class="fas fa-handshake w-5 text-center"></i> Manage Clubs
          </a>
          </nav>
        <div class="p-3 border-t border-gray-700/60">
          <a href="logout.php" class="flex items-center gap-3 px-4 py-2.5 rounded-lg text-gray-300 hover:bg-red-500/20 hover:text-red-400 transition-colors duration-200">
            <i class="fas fa-sign-out-alt w-5 text-center"></i> Logout
          </a>
        </div>
    </aside>

    <main class="flex-1 p-6 lg:p-8 bg-gray-900/95">
        <div class="max-w-4xl mx-auto">
            <h1 class="text-3xl font-extrabold text-white mb-6 border-b border-gray-700 pb-3">
                <i class="fas fa-clipboard-list text-yellow-400 mr-2"></i> Organizer Approval Requests
            </h1>
            
            <div id="statusMessage" class="hidden p-4 mb-4 rounded-lg text-white font-medium" role="alert"></div>

            <div class="pending-list bg-gray-800 p-6 rounded-xl shadow-xl border border-gray-700/60">
                <h2 class="text-xl font-semibold text-yellow-400 mb-4">
                    Pending Requests (<?php echo $pending_count; ?>)
                </h2>

                <?php if ($pending_count > 0): ?>
                    <div class="space-y-4" id="requestList">
                        <?php while($row = $result->fetch_assoc()): ?>
                            <div id="request-<?php echo $row['user_id']; ?>" class="flex flex-col sm:flex-row justify-between items-start sm:items-center bg-gray-700 p-4 rounded-lg border-l-4 border-yellow-500 shadow-md">
                                <div class="flex-grow mb-3 sm:mb-0">
                                    <p class="text-xl font-bold text-white"><?php echo htmlspecialchars($row['club_name']); ?></p>
                                    <p class="text-sm text-gray-400"><i class="fas fa-university mr-1"></i> <?php echo htmlspecialchars($row['clg_name']); ?></p>
                                    <p class="text-sm text-gray-400"><i class="fas fa-user mr-1"></i> Contact: <?php echo htmlspecialchars($row['contact_person']); ?></p>
                                    <p class="text-sm text-gray-400"><i class="fas fa-envelope mr-1"></i> Email: <span class="email-address"><?php echo htmlspecialchars($row['email']); ?></span></p>
                                    <p class="text-xs text-gray-500 mt-1">Registered: <?php echo date("Y-m-d H:i", strtotime($row['registration_date'])); ?></p>
                                </div>
                                <div class="w-full sm:w-auto">
                                    <button 
                                        data-user-id="<?php echo $row['user_id']; ?>" 
                                        data-email="<?php echo htmlspecialchars($row['email']); ?>" 
                                        class="approve-btn w-full bg-green-600 text-white font-semibold py-2 px-4 rounded-lg hover:bg-green-700 transition-colors">
                                        <i class="fas fa-check"></i> Accept & Activate
                                    </button>
                                </div>
                            </div>
                        <?php endwhile; ?>
                    </div>
                <?php else: ?>
                    <p class="text-center text-lg text-gray-500 py-10">
                        <i class="fas fa-thumbs-up text-4xl mb-3 text-green-400"></i><br>
                        🎉 All pending organizer requests have been processed!
                    </p>
                <?php endif; ?>
            </div>
        </div>
    </main>
</div>
    
<?php $conn->close(); ?>

<script>
    document.addEventListener('DOMContentLoaded', () => {
        const requestList = document.getElementById('requestList');
        const statusMessage = document.getElementById('statusMessage');

        // Function to display status messages
        function showStatus(message, isSuccess = true) {
            statusMessage.textContent = message;
            statusMessage.classList.remove('hidden', 'bg-red-600/30', 'bg-green-600/30', 'border-red-500/50', 'border-green-500/50', 'text-red-400', 'text-green-400');
            statusMessage.classList.add(
                isSuccess ? 'bg-green-600/30' : 'bg-red-600/30',
                isSuccess ? 'border-green-500/50' : 'border-red-500/50',
                isSuccess ? 'text-green-400' : 'text-red-400'
            );
            
            // Hide after 6 seconds
            setTimeout(() => {
                statusMessage.classList.add('hidden');
            }, 6000);
        }

        // Event listener for all 'Accept' buttons
        if (requestList) {
            requestList.addEventListener('click', function(event) {
                // Ensure we click the button or its parent
                let button = event.target.closest('.approve-btn');
                
                if (button) {
                    const userId = button.dataset.userId;
                    const userEmail = button.dataset.email;
                    const requestDiv = document.getElementById(`request-${userId}`);
                    
                    button.disabled = true;
                    button.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Processing...';

                    // AJAX call to the approval script
                    // NOTE: Assumes 'approve_request.php' is in the same directory or accessible path
                    fetch('approve_request.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/x-www-form-urlencoded',
                        },
                        // Sending both user_id and email as required by approve_request.php
                        body: `user_id=${userId}&email=${encodeURIComponent(userEmail)}`
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            // Visually remove the request and show a success message
                            requestDiv.classList.add('approved-message', 'opacity-0');
                            
                            // Delayed removal from DOM
                            setTimeout(() => {
                                requestDiv.remove();
                            }, 500); 

                            showStatus(data.message, true);

                        } else {
                            // Show server-side error
                            showStatus(`Error: ${data.message}`, false);
                            button.disabled = false;
                            button.innerHTML = '<i class="fas fa-check"></i> Accept & Activate';
                        }
                    })
                    .catch(error => {
                        showStatus('Network Error: Could not reach the server or invalid response.', false);
                        button.disabled = false;
                        button.innerHTML = '<i class="fas fa-check"></i> Accept & Activate';
                        console.error('Fetch error:', error);
                    });
                }
            });
        }
    });
</script>
</body>
</html>