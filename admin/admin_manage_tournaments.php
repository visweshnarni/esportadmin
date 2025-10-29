<?php
session_start();
include "../config.php";

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: admin_login.php'); 
    exit();
}

$sql = "
    SELECT  
        t.tournament_id, t.tournament_name, t.start_date, t.status, t.entry_fee, t.prize_pool,
        op.club_name AS organizer_club,
        (SELECT COUNT(team_id) FROM team WHERE tournament_id = t.tournament_id) AS total_teams
    FROM tournaments t
    JOIN organizer_profiles op ON t.organizer_user_id = op.user_id
    JOIN users u ON t.organizer_user_id = u.id  /* ADDED: Join users table */
    WHERE u.status != 'deactivated'
    ORDER BY t.created_at DESC
";
$result = $conn->query($sql);
$tournament_count = $result ? $result->num_rows : 0;

function get_status_class($status) {
    switch ($status) {
        case 'Open': return 'bg-green-600 text-white';
        case 'In Progress': return 'bg-blue-600 text-white';
        case 'Completed': return 'bg-gray-500 text-white';
        case 'Pending': return 'bg-yellow-600 text-black';
        default: return 'bg-gray-700 text-gray-300';
    }
}

$pending_sql = "SELECT COUNT(id) AS pending_organizers FROM users WHERE role = 'organizer' AND status = 'pending'";
$pending_result = $conn->query($pending_sql);
$pending_organizers_count = $pending_result ? $pending_result->fetch_assoc()['pending_organizers'] : 0;
$stats = ['pending_organizers' => $pending_organizers_count];
?>
<!DOCTYPE html>
<html lang="en" class="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Tournaments - Admin Panel</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css"/>
</head>
<body class="bg-gray-900 text-gray-300">

<div class="flex">
    <?php include 'admin_sidebar.php'; ?>

    <main class="flex-1 p-6 lg:p-8 bg-gray-900/95">
        <div class="max-w-7xl mx-auto">
            <h1 class="text-3xl font-extrabold text-white mb-6 border-b border-gray-700 pb-3">
                <i class="fas fa-list-alt text-yellow-400 mr-2"></i> Manage All Tournaments
            </h1>
            
            <div class="bg-gray-800 p-4 rounded-xl shadow-xl border border-gray-700/60 mb-6 flex justify-between items-center">
                <p class="text-xl font-semibold text-yellow-400">Total Tournaments:</p>
                <span class="text-3xl font-bold text-white"><?php echo $tournament_count; ?></span>
            </div>

            <div class="bg-gray-800 p-6 rounded-xl shadow-xl border border-gray-700/60 overflow-x-auto">
                <?php if ($tournament_count > 0): ?>
                    <table class="min-w-full divide-y divide-gray-700">
                        <thead class="bg-gray-700 sticky top-0">
                            <tr>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-400 uppercase tracking-wider">Tournament Name</th>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-400 uppercase tracking-wider">Organizer Club</th>
                                <th class="px-4 py-3 text-center text-xs font-medium text-gray-400 uppercase tracking-wider">Start Date</th>
                                <th class="px-4 py-3 text-center text-xs font-medium text-gray-400 uppercase tracking-wider">Status</th>
                                <th class="px-4 py-3 text-center text-xs font-medium text-gray-400 uppercase tracking-wider">Teams</th>
                                <th class="px-4 py-3 text-center text-xs font-medium text-gray-400 uppercase tracking-wider">Action</th>
                            </tr>
                        </thead>
                       <tbody class="divide-y divide-gray-700">
                            <?php while($row = $result->fetch_assoc()): ?>
                                <tr class="bg-gray-800 hover:bg-gray-700/50 transition-colors duration-150">
                                    <td class="px-4 py-4 whitespace-nowrap text-sm font-medium text-white"><?php echo htmlspecialchars($row['tournament_name']); ?></td>
                                    <td class="px-4 py-4 whitespace-nowrap text-sm text-gray-400"><?php echo htmlspecialchars($row['organizer_club']); ?></td>
                                    <td class="px-4 py-4 whitespace-nowrap text-sm text-center text-white"><?php echo date("Y-m-d", strtotime($row['start_date'])); ?></td>
                                    <td class="px-4 py-4 whitespace-nowrap text-center">
                                        <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full <?php echo get_status_class($row['status']); ?>">
                                            <?php echo htmlspecialchars($row['status']); ?>
                                        </span>
                                    </td>
                                    <td class="px-4 py-4 whitespace-nowrap text-sm text-center text-cyan-400 font-bold"><?php echo $row['total_teams']; ?></td>
                                    <td class="px-4 py-4 whitespace-nowrap text-center text-sm font-medium space-x-2">
                                        
                                        <a href="admin_edit_tournament.php?id=<?php echo $row['tournament_id']; ?>" 
                                            class="text-yellow-400 hover:text-yellow-300 transition-colors" title="Edit Tournament">
                                            <i class="fas fa-edit"></i> Edit
                                        </a>
                                        
                                        <a href="admin_view_tournament.php?id=<?php echo $row['tournament_id']; ?>" 
                                            class="text-blue-400 hover:text-blue-300 transition-colors" title="View Details">
                                            <i class="fas fa-eye"></i> View
                                        </a>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <p class="text-center text-lg text-gray-500 py-10">
                        <i class="fas fa-info-circle text-4xl mb-3 text-cyan-400"></i><br>
                        No tournaments have been created yet.
                    </p>
                <?php endif; ?>
            </div>
        </div>
    </main>
</div>
<?php $conn->close(); ?>
</body>
</html>