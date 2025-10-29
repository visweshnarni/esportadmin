<?php
session_start();
include "../config.php";

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: admin_login.php'); 
    exit();
}


$tournament_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$message = '';
$message_type = '';

if ($tournament_id === 0) {
    die("Invalid tournament ID.");
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_tournament'])) {
    $name = trim($_POST['tournament_name']);
    $start_date = $_POST['start_date'];
    $deadline = $_POST['registration_deadline'];
    $max_teams = (int)$_POST['max_teams'];
    $entry_fee = (float)$_POST['entry_fee'];
    $prize_pool = (float)$_POST['prize_pool'];
    $description = trim($_POST['description']);

    $stmt = $conn->prepare("UPDATE tournaments SET 
        tournament_name = ?, start_date = ?, registration_deadline = ?, 
        max_teams = ?, entry_fee = ?, prize_pool = ?, description = ?
        WHERE tournament_id = ?");
    
    $stmt->bind_param("sssiiddi", $name, $start_date, $deadline, 
        $max_teams, $entry_fee, $prize_pool, $description, $tournament_id);

    if ($stmt->execute()) {
        $message = "Tournament details updated successfully!";
        $message_type = 'success';
    } else {
        $message = "Error updating tournament: " . $conn->error;
        $message_type = 'error';
    }
    $stmt->close();
}

$sql = "SELECT * FROM tournaments WHERE tournament_id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $tournament_id);
$stmt->execute();
$result = $stmt->get_result();
$tournament = $result->fetch_assoc();
$stmt->close();

if (!$tournament) {
    die("Tournament not found.");
}

$pending_sql = "SELECT COUNT(id) AS pending_organizers FROM users WHERE role = 'organizer' AND status = 'pending'";
$pending_result = $conn->query($pending_sql);
$pending_organizers_count = $pending_result ? $pending_result->fetch_assoc()['pending_organizers'] : 0;
$stats = ['pending_organizers' => $pending_organizers_count];

function get_alert_classes($type) {
    return $type === 'success' ? 'bg-green-700 text-white' : 'bg-red-700 text-white';
}
?>
<!DOCTYPE html>
<html lang="en" class="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Tournament: <?php echo htmlspecialchars($tournament['tournament_name']); ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css"/>
    <style> 
        body { font-family: 'Inter', sans-serif; }
    </style>
</head>
<body class="bg-gray-900 text-gray-300">

<div class="flex">
    <?php include 'admin_sidebar.php'; ?>

    <main class="flex-1 p-6 lg:p-8 bg-gray-900/95">
        <div class="max-w-4xl mx-auto">
            <h1 class="text-3xl font-extrabold text-white mb-6 border-b border-gray-700 pb-3">
                <i class="fas fa-edit text-yellow-400 mr-2"></i> Edit Tournament: <?php echo htmlspecialchars($tournament['tournament_name']); ?>
            </h1>

            <?php if ($message): ?>
                <div class="p-4 mb-6 rounded-lg shadow-md <?php echo get_alert_classes($message_type); ?>">
                    <p class="font-medium"><?php echo $message; ?></p>
                </div>
            <?php endif; ?>

            <div class="bg-gray-800 p-8 rounded-xl shadow-xl border border-gray-700/60">
                <form method="POST" action="admin_edit_tournament.php?id=<?php echo $tournament_id; ?>">
                    
                    <input type="hidden" name="update_tournament" value="1">
                    
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        
                        <div class="col-span-1 md:col-span-2 mb-4">
                            <label for="tournament_name" class="block text-sm font-medium text-gray-400 mb-2">Tournament Name</label>
                            <input type="text" name="tournament_name" id="tournament_name" required 
                                class="w-full p-3 bg-gray-700 border border-gray-600 rounded-lg text-white"
                                value="<?php echo htmlspecialchars($tournament['tournament_name']); ?>">
                        </div>

                        <div>
                            <label for="start_date" class="block text-sm font-medium text-gray-400 mb-2">Start Date</label>
                            <input type="date" name="start_date" id="start_date" required 
                                class="w-full p-3 bg-gray-700 border border-gray-600 rounded-lg text-white"
                                value="<?php echo date('Y-m-d', strtotime($tournament['start_date'])); ?>">
                        </div>

                        <div>
                            <label for="registration_deadline" class="block text-sm font-medium text-gray-400 mb-2">Registration Deadline</label>
                            <input type="date" name="registration_deadline" id="registration_deadline" required 
                                class="w-full p-3 bg-gray-700 border border-gray-600 rounded-lg text-white"
                                value="<?php echo date('Y-m-d', strtotime($tournament['registration_deadline'])); ?>">
                        </div>

                        <div>
                            <label for="max_teams" class="block text-sm font-medium text-gray-400 mb-2">Max Teams</label>
                            <input type="number" name="max_teams" id="max_teams" required min="2"
                                class="w-full p-3 bg-gray-700 border border-gray-600 rounded-lg text-white"
                                value="<?php echo htmlspecialchars($tournament['max_teams']); ?>">
                        </div>

                        <div>
                            <label for="entry_fee" class="block text-sm font-medium text-gray-400 mb-2">Entry Fee (₹)</label>
                            <input type="number" name="entry_fee" id="entry_fee" required step="0.01" min="0"
                                class="w-full p-3 bg-gray-700 border border-gray-600 rounded-lg text-white"
                                value="<?php echo htmlspecialchars($tournament['entry_fee']); ?>">
                        </div>

                        <div class="col-span-1 md:col-span-2">
                            <label for="prize_pool" class="block text-sm font-medium text-gray-400 mb-2">Prize Pool (₹)</label>
                            <input type="number" name="prize_pool" id="prize_pool" required step="0.01" min="0"
                                class="w-full p-3 bg-gray-700 border border-gray-600 rounded-lg text-white"
                                value="<?php echo htmlspecialchars($tournament['prize_pool']); ?>">
                        </div>

                        <div class="col-span-1 md:col-span-2 mb-6">
                            <label for="description" class="block text-sm font-medium text-gray-400 mb-2">Description</label>
                            <textarea name="description" id="description" rows="5" required
                                class="w-full p-3 bg-gray-700 border border-gray-600 rounded-lg text-white"><?php echo htmlspecialchars($tournament['description']); ?></textarea>
                        </div>
                    </div>
                    
                    <div class="flex justify-end space-x-4">
                        
                        <a href="admin_manage_tournaments.php" 
                            class="bg-gray-500 text-white font-bold py-3 px-4 rounded-lg hover:bg-gray-600 transition-colors inline-flex items-center">
                            <i class="fas fa-arrow-left mr-2"></i> Back
                        </a>
                        
                        <button type="submit" 
                            class="bg-yellow-600 text-black font-bold py-3 px-4 rounded-lg hover:bg-yellow-700 transition-colors">
                            <i class="fas fa-save mr-2"></i> Save Changes
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </main>
</div>
<?php $conn->close(); ?>
</body>
</html>