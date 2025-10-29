<?php
session_start();
include "../config.php";

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: admin_login.php'); 
    exit();
}

function get_status_badge_class($status) {
    switch ($status) {
        case 'active': return 'bg-green-600 text-white';
        case 'deactivated': return 'bg-red-600 text-white';
        case 'rejected': return 'bg-gray-500 text-white';
        case 'pending': return 'bg-yellow-600 text-black';
        default: return 'bg-gray-700 text-gray-300';
    }
}

function get_status_button_data($status) {
    if ($status === 'active') {
        return [
            'text' => '<i class="fas fa-ban mr-1"></i> Deactivate',
            'class_str' => 'toggle-status-btn bg-red-600 hover:bg-red-700',
            'action' => 'deactivate',
            'confirm_msg' => 'Are you sure you want to DEACTIVATE this club?',
        ];
    } else {
        return [
            'text' => '<i class="fas fa-check-circle mr-1"></i> Activate',
            'class_str' => 'toggle-status-btn bg-green-600 hover:bg-green-700',
            'action' => 'activate', 
            'confirm_msg' => 'Are you sure you want to ACTIVATE this club?',
        ];
    }
}

$sql = "
    SELECT  
        u.id AS user_id, 
        u.email, 
        u.status, 
        op.club_name, 
        op.clg_name,
        op.contact_person, 
        u.registration_date,
        (SELECT COUNT(t.tournament_id) FROM tournaments t WHERE t.organizer_user_id = u.id) AS total_tournaments
    FROM users u
    JOIN organizer_profiles op ON u.id = op.user_id
    WHERE u.role = 'organizer' AND u.status IN ('active', 'deactivated')
    ORDER BY u.status ASC, u.registration_date DESC
";
$result = $conn->query($sql);
$total_clubs_count = $result ? $result->num_rows : 0;

$pending_sql = "SELECT COUNT(id) AS pending_organizers FROM users WHERE role = 'organizer' AND status = 'pending'";
$pending_result = $conn->query($pending_sql);
$pending_organizers_count = $pending_result ? $pending_result->fetch_assoc()['pending_organizers'] : 0;

$stats = [
    'pending_organizers' => $pending_organizers_count,
];

?>
<!DOCTYPE html>
<html lang="en" class="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Clubs - Admin Panel</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css"/>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style> 
        body { font-family: 'Inter', sans-serif; }
        .data-table-container { max-height: 85vh; overflow-y: auto; }
        .data-table tbody tr:nth-child(even) { background-color: #374151; }
    </style>
</head>
<body class="bg-gray-900 text-gray-300">

<div class="flex">
    <?php include 'admin_sidebar.php'; ?>

    <main class="flex-1 p-6 lg:p-8 bg-gray-900/95">
        <div class="max-w-7xl mx-auto">
            <h1 class="text-3xl font-extrabold text-white mb-6 border-b border-gray-700 pb-3">
                <i class="fas fa-handshake text-cyan-400 mr-2"></i> Manage All Clubs
            </h1>
            
            <div class="bg-gray-800 p-4 rounded-xl shadow-xl border border-gray-700/60 mb-6 flex justify-between items-center">
                <p class="text-xl font-semibold text-cyan-400">Total Managed Clubs:</p>
                <span class="text-3xl font-bold text-white"><?php echo $total_clubs_count; ?></span>
            </div>

            <div class="data-table-container bg-gray-800 p-6 rounded-xl shadow-xl border border-gray-700/60">
                <?php if ($total_clubs_count > 0): ?>
                    <table class="min-w-full divide-y divide-gray-700 data-table">
                        <thead class="bg-gray-700 sticky top-0">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-400 uppercase tracking-wider">Club Name</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-400 uppercase tracking-wider">College Name</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-400 uppercase tracking-wider">Contact Person</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-400 uppercase tracking-wider">Email</th>
                                <th class="px-6 py-3 text-center text-xs font-medium text-gray-400 uppercase tracking-wider">Tournaments</th>
                                <th class="px-6 py-3 text-center text-xs font-medium text-gray-400 uppercase tracking-wider">Status</th>
                                <th class="px-6 py-3 text-center text-xs font-medium text-gray-400 uppercase tracking-wider">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-700">
                            <?php while($row = $result->fetch_assoc()): 
                                $button_data = get_status_button_data($row['status']);
                            ?>
                                <tr id="club-<?php echo $row['user_id']; ?>" class="bg-gray-800 hover:bg-gray-700/50 transition-colors duration-150">
                                    <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-white">
                                        <?php echo htmlspecialchars($row['club_name']); ?>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-400">
                                        <?php echo htmlspecialchars($row['clg_name']); ?>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-400">
                                        <?php echo htmlspecialchars($row['contact_person']); ?>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-400">
                                        <?php echo htmlspecialchars($row['email']); ?>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-center font-bold text-cyan-300">
                                        <?php echo $row['total_tournaments']; ?>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-center">
                                         <span id="status-badge-<?php echo $row['user_id']; ?>" class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full <?php echo get_status_badge_class($row['status']); ?>">
                                            <?php echo ucfirst(htmlspecialchars($row['status'])); ?>
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-center text-sm font-medium space-x-2 flex items-center justify-center">
                                        <a href="admin_view_club.php?id=<?php echo $row['user_id']; ?>" 
                                            class="text-blue-400 hover:text-blue-300 transition-colors px-2 py-1 rounded" title="View Details">
                                            <i class="fas fa-eye"></i> View
                                        </a>
                                        <button data-user-id="<?php echo $row['user_id']; ?>" 
                                            data-club-name="<?php echo htmlspecialchars($row['club_name']); ?>"
                                            data-current-status="<?php echo htmlspecialchars($row['status']); ?>"
                                            data-action="<?php echo $button_data['action']; ?>"
                                            data-confirm-msg="<?php echo htmlspecialchars($button_data['confirm_msg']); ?>"
                                            id="button-<?php echo $row['user_id']; ?>"
                                            class="px-3 py-1 rounded-lg font-semibold text-white transition-colors duration-200 <?php echo $button_data['class_str']; ?>"
                                        >
                                            <?php echo $button_data['text']; ?>
                                        </button>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <p class="text-center text-lg text-gray-500 py-10">
                        <i class="fas fa-info-circle text-4xl mb-3 text-cyan-400"></i><br>
                        No active or deactivated clubs found.
                    </p>
                <?php endif; ?>
            </div>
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
        const statusToast = document.getElementById('status-toast');
        const toastMessage = document.getElementById('toast-message');
        const toastIcon = document.getElementById('toast-icon');
        const dataTableContainer = document.querySelector('.data-table-container');

        const badgeClasses = {
            'active': 'bg-green-600 text-white',
            'deactivated': 'bg-red-600 text-white',
        };

        function getButtonClassesArray(status) {
            if (status === 'active') {
                 return ['bg-red-600', 'hover:bg-red-700'];
            }
            return ['bg-green-600', 'hover:bg-green-700'];
        }

        function getButtonText(status) {
            return status === 'active' 
                ? '<i class="fas fa-ban mr-1"></i> Deactivate' 
                : '<i class="fas fa-check-circle mr-1"></i> Activate';
        }

        function showToast(message, isSuccess = true) {
            statusToast.className = 'fixed bottom-5 right-5 p-4 rounded-lg shadow-2xl transition-all duration-300 opacity-100 translate-x-0';
            
            statusToast.classList.remove('bg-green-700', 'bg-red-700'); // Clean previous state
            
            if (isSuccess) {
                statusToast.classList.add('bg-green-700', 'text-white');
                toastIcon.className = 'fas fa-check-circle';
            } else {
                statusToast.classList.add('bg-red-700', 'text-white');
                toastIcon.className = 'fas fa-times-circle';
            }
            
            toastMessage.textContent = message;

            setTimeout(() => {
                statusToast.classList.add('translate-x-full', 'opacity-0');
            }, 3000);
        }

        if (dataTableContainer) {
            dataTableContainer.addEventListener('click', (event) => {
                const button = event.target.closest('.toggle-status-btn');

                if (button) {
                    const userId = button.dataset.userId;
                    const clubName = button.dataset.clubName;
                    let currentStatus = button.dataset.currentStatus;
                    const action = button.dataset.action; 
                    const confirmMsg = button.dataset.confirmMsg;
                    const statusBadge = document.getElementById(`status-badge-${userId}`);
                    const currentButton = document.getElementById(`button-${userId}`);


                    if (!confirm(`${confirmMsg} Club: ${clubName}`)) {
                        return;
                    }

                    currentButton.disabled = true;
                    currentButton.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Loading...';
                    
                    const oldClasses = getButtonClassesArray(currentStatus);
                    currentButton.classList.remove(...oldClasses); 
                    currentButton.classList.add('bg-gray-500');

                    fetch('admin_update_club_status.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/x-www-form-urlencoded',
                        },
                        body: `user_id=${userId}&action=${action}`
                    })
                    .then(response => response.json())
                    .then(data => {
                        currentButton.disabled = false;
                        currentButton.classList.remove('bg-gray-500');

                        if (data.success) {
                            const newStatus = data.new_status; 
                            const nextAction = newStatus === 'active' ? 'deactivate' : 'activate';
                            
                            // 1. Update Badge
                            statusBadge.className = `px-2 inline-flex text-xs leading-5 font-semibold rounded-full ${badgeClasses[newStatus]}`;
                            statusBadge.textContent = newStatus.charAt(0).toUpperCase() + newStatus.slice(1);

                            // 2. Update Button Attributes and Visuals
                            currentButton.dataset.currentStatus = newStatus;
                            currentButton.dataset.action = nextAction;
                            currentButton.dataset.confirmMsg = nextAction === 'deactivate' 
                                ? 'Are you sure you want to DEACTIVATE this club?' 
                                : 'Are you sure you want to ACTIVATE this club?';
                            
                            const newClasses = getButtonClassesArray(newStatus);
                            currentButton.innerHTML = getButtonText(newStatus);
                            currentButton.classList.add(...newClasses); 

                            showToast(data.message, true);
                        } else {
                            // Revert button on error 
                            currentButton.innerHTML = getButtonText(currentStatus);
                            currentButton.classList.add(...oldClasses); 
                            showToast(`Failed to change status: ${data.message}`, false);
                        }
                    })
                    .catch(error => {
                        console.error('Fetch error:', error);
                        currentButton.disabled = false;
                        
                        currentButton.classList.remove('bg-gray-500');
                        currentButton.innerHTML = getButtonText(currentStatus);
                        currentButton.classList.add(...oldClasses);
                        
                        showToast('Network error or server issue.', false);
                    });
                }
            });
        }
    });
</script>
</body>
</html>