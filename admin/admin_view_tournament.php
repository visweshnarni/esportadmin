<?php
session_start();
include "../config.php";

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: admin_login.php'); 
    exit();
}

$tournament_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($tournament_id === 0) {
    header('Location: admin_dashboard.php'); 
    exit();
}

$tournament = null;
$sql_details = "
    SELECT 
        t.*, 
        op.club_name, op.clg_name, op.contact_person, op.contact_phone,
        u.email AS organizer_email
    FROM tournaments t
    JOIN organizer_profiles op ON t.organizer_user_id = op.user_id
    JOIN users u ON t.organizer_user_id = u.id
    WHERE t.tournament_id = ?
";

$stmt = $conn->prepare($sql_details);
$stmt->bind_param("i", $tournament_id);
$stmt->execute();
$result_details = $stmt->get_result();

if ($result_details->num_rows === 0) {
    $conn->close();
    die("<div style='padding: 20px; color: white; background: #991b1b;'>Error: Tournament not found.</div>");
}
$tournament = $result_details->fetch_assoc();
$stmt->close();

// --- FIXED QUERY TO COUNT TEAMS USING registered_entries TABLE ---
$team_count = 0;
$sql_team_count = "
    SELECT 
        COUNT(DISTINCT team_id) AS current_teams 
    FROM registered_entries
    WHERE tournament_id = ? AND team_id IS NOT NULL
";
$stmt_teams = $conn->prepare($sql_team_count);
$stmt_teams->bind_param("i", $tournament_id);
$stmt_teams->execute();
$result_teams = $stmt_teams->get_result();

$team_count_row = $result_teams->fetch_assoc();
$team_count = $team_count_row ? $team_count_row['current_teams'] : 0;
$stmt_teams->close();
// -----------------------------------------------------------------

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
?>
<!DOCTYPE html>
<html lang="en" class="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Tournament: <?php echo htmlspecialchars($tournament['tournament_name']); ?></title>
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
                <span><i class="fas fa-trophy text-yellow-400 mr-2"></i> Tournament Details</span>
                <a href="admin_dashboard.php" class="text-sm font-medium text-gray-400 hover:text-cyan-400 transition-colors">
                    <i class="fas fa-arrow-left mr-1"></i> Back to Dashboard
                </a>
            </h1>

            <div class="bg-gray-800 p-6 rounded-xl shadow-xl border border-gray-700/60 mb-8 flex flex-col sm:flex-row justify-between items-start sm:items-center">
                <h2 class="text-3xl font-bold text-white mb-2 sm:mb-0"><?php echo htmlspecialchars($tournament['tournament_name']); ?></h2>
                <span class="px-4 py-1 inline-flex text-lg leading-6 font-bold rounded-full 
                    <?php echo get_status_class($tournament['status']); ?>">
                    <?php echo htmlspecialchars($tournament['status']); ?>
                </span>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-8">
                
                <div class="lg:col-span-2 bg-gray-800 p-6 rounded-xl shadow-lg border border-gray-700/60">
                    <h3 class="text-xl font-bold text-white mb-4 border-b border-gray-700 pb-2">Key Information</h3>
                    <dl class="grid grid-cols-1 sm:grid-cols-2 gap-y-4 gap-x-8">
                        <div>
                            <dt class="text-sm font-medium text-gray-400">Tournament ID</dt>
                            <dd class="text-white"><?php echo $tournament['tournament_id']; ?></dd>
                        </div>
                        <div>
                            <dt class="text-sm font-medium text-gray-400">Start Date</dt>
                            <dd class="text-white font-semibold"><?php echo date("F j, Y", strtotime($tournament['start_date'])); ?></dd>
                        </div>
                        <div>
                            <dt class="text-sm font-medium text-gray-400">Registration Deadline</dt>
                            <dd class="text-white"><?php echo date("F j, Y", strtotime($tournament['registration_deadline'])); ?></dd>
                        </div>
                        <div>
                            <dt class="text-sm font-medium text-gray-400">Max Teams / Registered</dt>
                            <dd class="text-white">
                                <span class="text-cyan-400 font-semibold"><?php echo $team_count; ?></span> / <?php echo $tournament['max_teams']; ?>
                            </dd>
                        </div>
                        <div>
                            <dt class="text-sm font-medium text-gray-400">Entry Fee</dt>
                            <dd class="text-green-400 font-semibold">₹<?php echo number_format($tournament['entry_fee'], 2); ?></dd>
                        </div>
                        <div>
                            <dt class="text-sm font-medium text-gray-400">Prize Pool</dt>
                            <dd class="text-yellow-400 font-semibold">₹<?php echo number_format($tournament['prize_pool'], 2); ?></dd>
                        </div>
                    </dl>
                    
                    <h3 class="text-lg font-bold text-white mt-6 mb-2 border-t border-gray-700 pt-4">Description</h3>
                    <p class="text-gray-400 whitespace-pre-wrap"><?php echo htmlspecialchars($tournament['description']); ?></p>
                </div>
                
                <div class="lg:col-span-1 bg-gray-800 p-6 rounded-xl shadow-lg border border-gray-700/60">
                    <h3 class="text-xl font-bold text-white mb-4 border-b border-gray-700 pb-2">Organizer Details</h3>
                    <dl class="space-y-4">
                        <div>
                            <dt class="text-sm font-medium text-gray-400">Club Name</dt>
                            <dd class="text-white text-lg font-semibold"><?php echo htmlspecialchars($tournament['club_name']); ?></dd>
                        </div>
                        <div>
                            <dt class="text-sm font-medium text-gray-400">College/Institution</dt>
                            <dd class="text-white"><?php echo htmlspecialchars($tournament['clg_name']); ?></dd>
                        </div>
                        <div>
                            <dt class="text-sm font-medium text-gray-400">Contact Person</dt>
                            <dd class="text-white"><?php echo htmlspecialchars($tournament['contact_person']); ?></dd>
                        </div>
                        <div>
                            <dt class="text-sm font-medium text-gray-400">Email / Phone</dt>
                            <dd class="text-white">
                                <?php echo htmlspecialchars($tournament['organizer_email']); ?><br>
                                <?php echo htmlspecialchars($tournament['contact_phone'] ?? 'N/A'); ?>
                            </dd>
                        </div>
                        <div class="pt-2 border-t border-gray-700">
                            <a href="admin_view_club.php?id=<?php echo $tournament['organizer_user_id']; ?>" 
                                class="text-cyan-400 hover:text-cyan-300 font-medium transition-colors">
                                <i class="fas fa-link mr-1"></i> View Organizer Profile
                            </a>
                        </div>
                    </dl>
                </div>
            </div>

            <div class="bg-gray-800 p-6 rounded-xl shadow-xl border border-gray-700/60 mt-8">
                <h3 class="text-xl font-bold text-red-400 mb-4 border-b border-gray-700 pb-2">Admin Actions</h3>
                <div class="space-x-4">
                    <button id="delete-btn" 
                        class="bg-red-600 text-white font-semibold py-2 px-4 rounded-lg hover:bg-red-700 transition-colors">
                        <i class="fas fa-trash-alt mr-2"></i> Delete Tournament
                    </button>
                    
                    <a href="admin_force_change_status.php?id=<?php echo $tournament['tournament_id']; ?>" 
                        id="status-change-btn" 
                        class="inline-block bg-yellow-600 text-black font-semibold py-2 px-4 rounded-lg hover:bg-yellow-700 transition-colors">
                        <i class="fas fa-edit mr-2"></i> Force Change Status
                    </a>
                </div>
            </div>

        </div>
    </main>
</div>
    
<?php $conn->close(); ?>

<div id="status-toast" class="fixed bottom-5 right-5 p-4 rounded-lg shadow-2xl transition-all duration-300 translate-x-full opacity-0" role="alert">
    <div class="flex items-center space-x-2">
        <i id="toast-icon" class="text-xl text-white"></i>
        <p id="toast-message" class="font-medium text-white"></p>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', () => {
        const deleteBtn = document.getElementById('delete-btn');
        const statusToast = document.getElementById('status-toast');
        const tournamentId = <?php echo $tournament_id; ?>;

        function showToast(message, isSuccess = true) {
            statusToast.className = 'fixed bottom-5 right-5 p-4 rounded-lg shadow-2xl transition-all duration-300';
            
            if (isSuccess) {
                statusToast.classList.add('bg-green-700', 'opacity-100', 'translate-x-0');
                document.getElementById('toast-icon').className = 'fas fa-check-circle';
            } else {
                statusToast.classList.add('bg-red-700', 'opacity-100', 'translate-x-0');
                document.getElementById('toast-icon').className = 'fas fa-times-circle';
            }
            
            document.getElementById('toast-message').textContent = message;
            
            setTimeout(() => {
                statusToast.classList.add('translate-x-full', 'opacity-0');
            }, 3000);
        }

        if (deleteBtn) {
            deleteBtn.addEventListener('click', () => {
                if (!confirm(`Are you sure you want to permanently DELETE the tournament '<?php echo $tournament['tournament_name']; ?>'? This action cannot be undone.`)) {
                    return;
                }

                deleteBtn.disabled = true;
                deleteBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Deleting...';
                
                fetch('admin_delete_tournament.php', { 
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: `tournament_id=${tournamentId}`
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        showToast(`Tournament '${data.name}' successfully deleted.`, true);
                        
                        setTimeout(() => {
                            window.location.href = 'admin_dashboard.php';
                        }, 1500);

                    } else {
                        showToast(`Deletion failed: ${data.message}`, false);
                        deleteBtn.disabled = false;
                        deleteBtn.innerHTML = '<i class="fas fa-trash-alt mr-2"></i> Delete Tournament';
                    }
                })
                .catch(error => {
                    console.error('Fetch error:', error);
                    showToast('Network error or server issue.', false);
                    deleteBtn.disabled = false;
                    deleteBtn.innerHTML = '<i class="fas fa-trash-alt mr-2"></i> Delete Tournament';
                });
            });
        }
    });
</script>
</body>
</html>