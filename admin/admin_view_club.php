<?php
session_start();
include "../config.php";

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: admin_login.php'); 
    exit();
}

$club_user_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($club_user_id === 0) {
    header('Location: admin_manage_clubs.php');
    exit();
}

$club = null;
$sql_club = "
    SELECT  
        u.id, u.email, u.status, u.registration_date,
        op.club_name, op.clg_name, op.contact_person, op.contact_phone
    FROM users u
    JOIN organizer_profiles op ON u.id = op.user_id
    WHERE u.id = ? AND u.role = 'organizer'
";

$stmt = $conn->prepare($sql_club);
$stmt->bind_param("i", $club_user_id);
$stmt->execute();
$result_club = $stmt->get_result();

if ($result_club->num_rows === 0) {
    header('Location: admin_manage_clubs.php?status=notfound');
    exit();
}
$club = $result_club->fetch_assoc();
$stmt->close();

$tournaments = [];
$sql_tournaments = "
    SELECT  
        tournament_id, tournament_name, start_date, status, max_teams, entry_fee, prize_pool
    FROM tournaments 
    WHERE organizer_user_id = ? 
    ORDER BY start_date DESC
";

$stmt_t = $conn->prepare($sql_tournaments);
$stmt_t->bind_param("i", $club_user_id);
$stmt_t->execute();
$result_tournaments = $stmt_t->get_result();

while ($row = $result_tournaments->fetch_assoc()) {
    $tournaments[] = $row;
}
$stmt_t->close();

$pending_sql = "SELECT COUNT(id) AS pending_organizers FROM users WHERE role = 'organizer' AND status = 'pending'";
$pending_result = $conn->query($pending_sql);
$pending_organizers_count = $pending_result ? $pending_result->fetch_assoc()['pending_organizers'] : 0;

$stats = [
    'pending_organizers' => $pending_organizers_count,
];

function get_status_class($status) {
    switch ($status) {
        case 'Open': return 'bg-green-600 text-white';
        case 'In Progress': return 'bg-blue-600 text-white';
        case 'Completed': return 'bg-gray-500 text-white';
        case 'Pending': return 'bg-yellow-600 text-black';
        default: return 'bg-gray-700 text-gray-300';
    }
}

function get_club_status_class($status) {
    switch ($status) {
        case 'active': return 'text-green-400 bg-green-900/40 border-green-500';
        case 'pending': return 'text-yellow-400 bg-yellow-900/40 border-yellow-500';
        case 'deactivated': return 'text-red-400 bg-red-900/40 border-red-500';
        default: return 'text-gray-400 bg-gray-700/40 border-gray-500';
    }
}
?>
<!DOCTYPE html>
<html lang="en" class="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($club['club_name']); ?> Details</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css"/>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style> 
        body { font-family: 'Inter', sans-serif; }
    </style>
</head>
<body class="bg-gray-900 text-gray-300">

<div class="flex">
    <?php include 'admin_sidebar.php'; ?>

    <main class="flex-1 p-6 lg:p-8 bg-gray-900/95">
        <div class="max-w-7xl mx-auto">
            
            <h1 class="text-3xl font-extrabold text-white mb-6 border-b border-gray-700 pb-3 flex justify-between items-center">
                <span><i class="fas fa-eye text-cyan-400 mr-2"></i> Club Details: <?php echo htmlspecialchars($club['club_name']); ?></span>
                <a href="admin_manage_clubs.php" class="text-sm font-medium text-gray-400 hover:text-cyan-400 transition-colors">
                    <i class="fas fa-arrow-left mr-1"></i> Back to Clubs
                </a>
            </h1>

            <div class="bg-gray-800 p-6 rounded-xl shadow-xl border border-gray-700/60 mb-8 flex justify-between items-center">
                <div>
                    <span class="text-sm font-medium uppercase text-gray-400">Current Status</span>
                    <p id="club-status-display" class="text-2xl font-bold mt-1 inline-block px-3 py-1 rounded-full border-2 
                        <?php echo get_club_status_class($club['status']); ?>">
                        <?php echo strtoupper($club['status']); ?>
                    </p>
                </div>
                
                <div class="space-x-3">
                    <?php if ($club['status'] === 'active'): ?>
                        <button id="action-btn" data-action="deactivate" class="bg-red-600 text-white font-semibold py-2 px-4 rounded-lg hover:bg-red-700 transition-colors">
                            <i class="fas fa-ban mr-2"></i> Deactivate Club
                        </button>
                    <?php elseif ($club['status'] === 'deactivated'): ?>
                        <button id="action-btn" data-action="activate" class="bg-green-600 text-white font-semibold py-2 px-4 rounded-lg hover:bg-green-700 transition-colors">
                            <i class="fas fa-check mr-2"></i> Reactivate Club
                        </button>
                    <?php endif; ?>
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-8">
                
                <div class="lg:col-span-1 bg-gray-800 p-6 rounded-xl shadow-lg border border-gray-700/60">
                    <h2 class="text-xl font-bold text-white mb-4 border-b border-gray-700 pb-2">Club Profile</h2>
                    <dl class="space-y-3">
                        <div>
                            <dt class="text-sm font-medium text-gray-400">Club Name</dt>
                            <dd class="text-lg font-semibold text-white"><?php echo htmlspecialchars($club['club_name']); ?></dd>
                        </div>
                        <div>
                            <dt class="text-sm font-medium text-gray-400">College/Institution</dt>
                            <dd class="text-white"><?php echo htmlspecialchars($club['clg_name']); ?></dd>
                        </div>
                        <div>
                            <dt class="text-sm font-medium text-gray-400">Contact Person</dt>
                            <dd class="text-white"><?php echo htmlspecialchars($club['contact_person']); ?></dd>
                        </div>
                        <div>
                            <dt class="text-sm font-medium text-gray-400">Contact Phone</dt>
                            <dd class="text-white"><?php echo htmlspecialchars($club['contact_phone'] ?? 'N/A'); ?></dd>
                        </div>
                        
                    </dl>
                </div>
                
                <div class="lg:col-span-2 bg-gray-800 p-6 rounded-xl shadow-lg border border-gray-700/60">
                    <h2 class="text-xl font-bold text-white mb-4 border-b border-gray-700 pb-2">Account Details</h2>
                    <dl class="grid grid-cols-1 sm:grid-cols-2 gap-y-3 gap-x-6">
                        <div>
                            <dt class="text-sm font-medium text-gray-400">User ID</dt>
                            <dd class="text-white"><?php echo $club['id']; ?></dd>
                        </div>
                        <div>
                            <dt class="text-sm font-medium text-gray-400">Email Address</dt>
                            <dd class="text-white"><?php echo htmlspecialchars($club['email']); ?></dd>
                        </div>
                        <div>
                            <dt class="text-sm font-medium text-gray-400">Registered Since</dt>
                            <dd class="text-white"><?php echo date("Y-m-d", strtotime($club['registration_date'])); ?></dd>
                        </div>
                        <div>
                            <dt class="text-sm font-medium text-gray-400">Total Tournaments</dt>
                            <dd class="text-cyan-400 font-semibold"><?php echo count($tournaments); ?></dd>
                        </div>
                    </dl>
                </div>
            </div>

            <h2 class="text-2xl font-bold text-white mb-4 border-b border-gray-700 pb-2 mt-8">
                <i class="fas fa-trophy mr-2 text-yellow-400"></i> Organized Tournaments (<?php echo count($tournaments); ?>)
            </h2>

            <?php if (count($tournaments) > 0): ?>
                <div class="bg-gray-800 p-4 rounded-xl shadow-xl border border-gray-700/60 overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-700">
                        <thead class="bg-gray-700">
                            <tr>
                                <th class="px-4 py-2 text-left text-xs font-medium text-gray-400 uppercase tracking-wider">Tournament Name</th>
                                <th class="px-4 py-2 text-left text-xs font-medium text-gray-400 uppercase tracking-wider">Start Date</th>
                                <th class="px-4 py-2 text-center text-xs font-medium text-gray-400 uppercase tracking-wider">Status</th>
                                <th class="px-4 py-2 text-center text-xs font-medium text-gray-400 uppercase tracking-wider">Entry/Prize</th>
                                <th class="px-4 py-2 text-center text-xs font-medium text-gray-400 uppercase tracking-wider">Teams</th>
                                <th class="px-4 py-2 text-center text-xs font-medium text-gray-400 uppercase tracking-wider">Action</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-700">
                            <?php foreach ($tournaments as $t): ?>
                                <tr class="bg-gray-800 hover:bg-gray-700/50 transition-colors duration-150">
                                    <td class="px-4 py-3 whitespace-nowrap text-sm font-medium text-white"><?php echo htmlspecialchars($t['tournament_name']); ?></td>
                                    <td class="px-4 py-3 whitespace-nowrap text-sm text-gray-400"><?php echo date("Y-m-d", strtotime($t['start_date'])); ?></td>
                                    <td class="px-4 py-3 whitespace-nowrap text-center">
                                        <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full <?php echo get_status_class($t['status']); ?>">
                                            <?php echo htmlspecialchars($t['status']); ?>
                                        </span>
                                    </td>
                                    <td class="px-4 py-3 whitespace-nowrap text-sm text-center">
                                        <span class="text-green-400">₹<?php echo number_format($t['entry_fee'], 0); ?></span> / <span class="text-yellow-400">₹<?php echo number_format($t['prize_pool'], 0); ?></span>
                                    </td>
                                    <td class="px-4 py-3 whitespace-nowrap text-sm text-center text-white"><?php echo $t['max_teams']; ?></td>
                                    <td class="px-4 py-3 whitespace-nowrap text-center text-sm font-medium">
                                        <a href="admin_view_tournament.php?id=<?php echo $t['tournament_id']; ?>" 
                                            class="text-blue-400 hover:text-blue-300 transition-colors" title="View Tournament">
                                            <i class="fas fa-search"></i> View
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <p class="text-center text-lg text-gray-500 py-6">
                    <i class="fas fa-info-circle text-2xl mb-2 text-cyan-400"></i><br>
                    This club has not organized any tournaments yet.
                </p>
            <?php endif; ?>
        </div>
    </main>
</div>
    
<?php $conn->close(); ?>

<div id="status-toast" class="fixed bottom-5 right-5 p-4 rounded-lg shadow-2xl transition-all duration-300 translate-x-full opacity-0" role="alert">
    <div class="flex items-center space-x-2">
        <i id="toast-icon" class="text-xl"></i>
        <p id="toast-message" class="font-medium"></p>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', () => {
        const actionBtn = document.getElementById('action-btn');
        const statusToast = document.getElementById('status-toast');
        const clubStatusDisplay = document.getElementById('club-status-display');
        const clubUserId = <?php echo $club_user_id; ?>;
        const clubName = '<?php echo $club['club_name']; ?>';

        function getClubStatusClasses(status) {
            switch (status) {
                case 'active': return ['text-green-400', 'bg-green-900/40', 'border-green-500'];
                case 'pending': return ['text-yellow-400', 'bg-yellow-900/40', 'border-yellow-500'];
                case 'deactivated': return ['text-red-400', 'bg-red-900/40', 'border-red-500'];
                default: return ['text-gray-400', 'bg-gray-700/40', 'border-gray-500'];
            }
        }

        function getButtonClasses(action) {
            if (action === 'deactivate') {
                return ['bg-red-600', 'hover:bg-red-700'];
            }
            return ['bg-green-600', 'hover:bg-green-700'];
        }

        function getButtonText(action) {
            if (action === 'deactivate') {
                return '<i class="fas fa-ban mr-2"></i> Deactivate Club';
            }
            return '<i class="fas fa-check mr-2"></i> Reactivate Club';
        }
        
        function showToast(message, isSuccess = true) {
            statusToast.className = 'fixed bottom-5 right-5 p-4 rounded-lg shadow-2xl transition-all duration-300';
            
            const toastIcon = document.getElementById('toast-icon');
            const toastMessage = document.getElementById('toast-message');

            statusToast.classList.remove('bg-green-700', 'bg-red-700', 'text-white', 'opacity-100', 'translate-x-full');
            
            if (isSuccess) {
                statusToast.classList.add('bg-green-700', 'text-white', 'opacity-100', 'translate-x-0');
                toastIcon.className = 'fas fa-check-circle';
            } else {
                statusToast.classList.add('bg-red-700', 'text-white', 'opacity-100', 'translate-x-0');
                toastIcon.className = 'fas fa-times-circle';
            }
            
            toastMessage.textContent = message;

            setTimeout(() => {
                statusToast.classList.add('translate-x-full', 'opacity-0');
            }, 3000);
        }

        if (actionBtn) {
            actionBtn.addEventListener('click', () => {
                let currentAction = actionBtn.dataset.action;
                let currentStatus = currentAction === 'deactivate' ? 'active' : 'deactivated';
                let nextAction = currentAction === 'deactivate' ? 'activate' : 'deactivate';

                const confirmMsg = currentAction === 'deactivate'  
                    ? `Are you sure you want to DEACTIVATE the club '${clubName}'?`
                    : `Are you sure you want to REACTIVATE the club '${clubName}'?`;

                if (!confirm(confirmMsg)) {
                    return;
                }

                const oldButtonClasses = getButtonClasses(currentAction);

                actionBtn.disabled = true;
                actionBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Processing...';
                actionBtn.classList.remove(...oldButtonClasses);
                actionBtn.classList.add('bg-gray-500');
                
                fetch('admin_update_club_status.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: `user_id=${clubUserId}&action=${currentAction}`
                })
                .then(response => {
                    if (!response.ok) {
                        throw new Error('Server returned non-200 status');
                    }
                    return response.json();
                })
                .then(data => {
                    actionBtn.classList.remove('bg-gray-500');
                    
                    if (data.success) {
                        const newStatus = data.new_status;
                        
                        const oldStatusClasses = getClubStatusClasses(currentStatus);
                        const newStatusClasses = getClubStatusClasses(newStatus);

                        clubStatusDisplay.classList.remove(...oldStatusClasses);
                        clubStatusDisplay.classList.add(...newStatusClasses);
                        clubStatusDisplay.textContent = newStatus.toUpperCase();
                        
                        const newButtonClasses = getButtonClasses(nextAction);
                        actionBtn.dataset.action = nextAction;
                        actionBtn.innerHTML = getButtonText(nextAction);
                        actionBtn.classList.add(...newButtonClasses);
                        
                        showToast(data.message, true);
                    } else {
                        actionBtn.dataset.action = currentAction;
                        actionBtn.innerHTML = getButtonText(currentAction);
                        actionBtn.classList.add(...oldButtonClasses);
                        showToast(`Action failed: ${data.message}`, false);
                    }
                    actionBtn.disabled = false;
                })
                .catch(error => {
                    console.error('Fetch error:', error);
                    showToast('Network error or server issue.', false);
                    
                    actionBtn.disabled = false;
                    actionBtn.classList.remove('bg-gray-500');
                    actionBtn.classList.add(...getButtonClasses(currentAction));
                    actionBtn.innerHTML = getButtonText(currentAction);
                });
            });
        }
    });
</script>
</body>
</html>