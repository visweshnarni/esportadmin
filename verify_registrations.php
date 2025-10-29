<?php
session_start();

include "config.php";


$organizer_user_id = $_SESSION['user_id'] ?? 4;

$message = null;
$status = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'], $_POST['registration_id'])) {
        $reg_id = (int)$_POST['registration_id'];
        $action = $_POST['action']; 

        $conn->begin_transaction();
        
        try {
            $stmt = $conn->prepare("SELECT tournament_id, user_id, team_id, selected_format, amount_paid, slots_reserved FROM pending_registrations WHERE registration_id = ? AND status = 'Payment Pending'");
            $stmt->bind_param("i", $reg_id);
            $stmt->execute();
            $result = $stmt->get_result();
            $reg_data = $result->fetch_assoc();
            $stmt->close();

            if (!$reg_data) {
                throw new Exception("Registration not found or already processed.");
            }

            if ($action === 'verify') { 
                
     $stmt_update = $conn->prepare("UPDATE pending_registrations SET status = 'Payment Verified', verification_date = NOW() WHERE registration_id = ?");
                $stmt_update->bind_param("i", $reg_id);
                $stmt_update->execute();
                $stmt_update->close();

                $stmt_register = $conn->prepare("
                    INSERT INTO registered_entries 
                    (registration_id, tournament_id, organizer_id, user_id, team_id, format, entry_fee, slots, registration_date) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())
                ");
                
                $stmt_register->bind_param("iiiiisdi", 
                    $reg_id, 
                    $reg_data['tournament_id'], 
                    $organizer_user_id,         // organizer_id 
                    $reg_data['user_id'],       // user_id 
                    $reg_data['team_id'], 
                    $reg_data['selected_format'], 
                    $reg_data['amount_paid'], 
                    $reg_data['slots_reserved']
                );
                $stmt_register->execute();
                $stmt_register->close();

                $conn->commit();
                $message = "Payment ID {$reg_id} verified and player registered successfully!";
                $status = "success"; 
                
            } elseif ($action === 'reject') { 
                
                $stmt_reject = $conn->prepare("UPDATE pending_registrations SET status = 'Payment Failed', verification_date = NOW() WHERE registration_id = ?");
                $stmt_reject->bind_param("i", $reg_id);
                $stmt_reject->execute();
                $stmt_reject->close();
                
                $conn->commit();
                $message = "Payment ID {$reg_id} rejected. Status updated.";
                $status = "error"; 
            }

        } catch (Exception $e) {
            $conn->rollback();
            $message = "Database Error: " . $e->getMessage();
            $status = "error";
        }
        
        header("Location: verify_registrations.php?status=" . urlencode($status) . "&message=" . urlencode($message));
        exit;
    }
}

$message = $_GET['message'] ?? null;
$status = $_GET['status'] ?? null;


$pending_registrations = [];

$sql = "
    SELECT 
        pr.registration_id, pr.tournament_id, pr.user_id, pr.team_id, pr.selected_format, 
        pr.amount_paid, pr.slots_reserved, pr.transaction_id, pr.submission_date,
        t.tournament_name AS tournament_name, 
        pp.username AS captain_username, 
        u.email AS captain_email
    FROM pending_registrations pr
    JOIN tournaments t ON pr.tournament_id = t.tournament_id
    JOIN users u ON pr.user_id = u.id 
    LEFT JOIN players_profile pp ON pr.user_id = pp.user_id 
    WHERE pr.status = 'Payment Pending' 
    AND t.organizer_user_id = ? 
    ORDER BY pr.submission_date ASC
";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $organizer_user_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    while($row = $result->fetch_assoc()) {
        $row['captain_username'] = $row['captain_username'] ?? explode('@', $row['captain_email'])[0];
        $pending_registrations[] = $row;
    }
}
$stmt->close();
$conn->close(); 
?>

<!DOCTYPE html>
<html lang="en" class="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verify Tournament Registrations</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { 
            font-family: 'Inter', sans-serif; 
            scrollbar-width: thin; 
            scrollbar-color: #4b5563 #111827; 
        }
        ::-webkit-scrollbar { width: 8px; }
        ::-webkit-scrollbar-track { background: #111827; }
        ::-webkit-scrollbar-thumb { background: #4b5563; border-radius: 10px; }
        .sidebar { transition: all 0.3s ease-in-out; }
        .main-content { transition: all 0.3s ease-in-out; }
        .modal { transition: opacity 0.2s ease-in-out; }
        .modal.hidden { opacity: 0; visibility: hidden; }
    </style>
</head>
<body class="bg-gray-900 text-gray-300 flex">

<div class="flex w-full">
    
    <?php include 'sidebar_menu.php'; ?> 

    <main id="main-content" class="main-content flex-1 p-6 lg:p-8 ml-[260px] bg-gray-900/95">
        <div class="max-w-7xl mx-auto">
            <h1 class="text-3xl font-bold text-white mb-6 border-b border-gray-700 pb-3 flex items-center">
                <i class="fas fa-check-circle text-orange-400 mr-3"></i> Payment Verification
            </h1>

            <?php if ($message): ?>
                <div class="p-4 mb-6 rounded-lg <?php echo $status == 'success' ? 'bg-green-600/30 text-green-300 border border-green-500' : 'bg-red-600/30 text-red-300 border border-red-500'; ?>" role="alert">
                    <i class="fas <?php echo $status == 'success' ? 'fa-check-circle' : 'fa-exclamation-triangle'; ?> mr-2"></i>
                    <span class="font-bold"><?php echo htmlspecialchars(ucfirst($status)); ?>:</span> <?php echo htmlspecialchars($message); ?>
                </div>
            <?php endif; ?>
            
            <?php if (empty($pending_registrations)): ?>
                <div class="bg-blue-600/30 border-l-4 border-blue-500 text-blue-300 p-6 rounded-lg shadow-md mt-8">
                    <p class="font-semibold text-lg flex items-center">
                        <i class="fas fa-info-circle mr-3"></i> Great Job!
                    </p>
                    <p class="mt-2">Currently, there are no pending payments requiring verification for your tournaments.</p>
                </div>
            <?php else: ?>
                <p class="text-lg text-gray-400 mb-4">You have **<?= count($pending_registrations) ?>** payments pending verification.</p>

                <div class="shadow-xl rounded-lg overflow-hidden bg-gray-800 border border-gray-700">
                    <div class="overflow-x-auto">
                        <table class="min-w-full leading-normal">
                            <thead>
                                <tr class="bg-gray-700 text-gray-400 uppercase text-xs font-semibold border-b border-gray-600">
                                    <th class="py-3 px-4 text-left">Reg ID / Captain</th>
                                    <th class="py-3 px-4 text-left">Tournament / Format</th>
                                    <th class="py-3 px-4 text-left">Amount Paid / Slots</th>
                                    <th class="py-3 px-4 text-left">UTR / Transaction ID</th>
                                    <th class="py-3 px-4 text-center">Submitted On</th>
                                    <th class="py-3 px-4 text-center">Actions</th>
                                </tr>
                            </thead>
                            <tbody class="text-gray-300 text-sm">
                                <?php foreach ($pending_registrations as $reg): ?>
                                <tr class="border-b border-gray-700 hover:bg-gray-700/50 transition-colors">
                                    <td class="py-3 px-4 text-left whitespace-nowrap">
                                        <span class="font-bold text-white block">#<?= htmlspecialchars($reg['registration_id']) ?></span>
                                        <span class="text-sm text-orange-400 font-medium"><?= htmlspecialchars($reg['captain_username']) ?></span>
                                        <span class="text-xs text-gray-500 block"><?= htmlspecialchars($reg['captain_email']) ?></span>
                                    </td>
                                    <td class="py-3 px-4 text-left">
                                        <p class="font-medium text-white"><?= htmlspecialchars($reg['tournament_name']) ?></p>
                                        <span class="text-xs font-semibold px-2 py-0.5 rounded-full bg-orange-800/50 text-orange-300"><?= htmlspecialchars($reg['selected_format']) ?></span>
                                    </td>
                                    <td class="py-3 px-4 text-left">
                                        <p class="font-bold text-green-500">₹ <?= htmlspecialchars(number_format($reg['amount_paid'], 2)) ?></p>
                                        <span class="text-xs text-gray-500">Slots: <?= htmlspecialchars($reg['slots_reserved']) ?></span>
                                    </td>
                                    <td class="py-3 px-4 text-left font-mono text-xs">
                                        <span class="bg-gray-700 p-1 rounded font-semibold text-gray-300"><?= htmlspecialchars($reg['transaction_id']) ?></span>
                                    </td>
                                    <td class="py-3 px-4 text-center text-xs text-gray-400">
                                        <?= date('Y-m-d', strtotime($reg['submission_date'])) ?><br>
                                        <span class="text-gray-500"><?= date('h:i A', strtotime($reg['submission_date'])) ?></span>
                                    </td>
                                    <td class="py-3 px-4 text-center whitespace-nowrap">
                                        <form method="POST" class="flex gap-2 justify-center" onsubmit="return confirm('Are you sure you want to verify and register this payment? This action is irreversible.');">
                                            <input type="hidden" name="registration_id" value="<?= $reg['registration_id'] ?>">
                                            
                                            <button type="submit" name="action" value="verify" 
                                                class="bg-green-600 hover:bg-green-700 text-white font-bold py-1.5 px-3 rounded-lg text-xs transition duration-150 flex items-center shadow-md">
                                                <i class="fas fa-check mr-1"></i> Verify
                                            </button>
                                            
                                            <button type="submit" name="action" value="reject" 
                                                class="bg-red-500 hover:bg-red-600 text-white font-bold py-1.5 px-3 rounded-lg text-xs transition duration-150 flex items-center shadow-md"
                                                onclick="return confirm('Are you sure you want to reject this payment?');">
                                                <i class="fas fa-times mr-1"></i> Reject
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

        </div>
    </main>
</div>

<script>
    const toggleBtn = document.getElementById('toggleBtn');
    const sidebar = document.getElementById('sidebar');
    const mainContent = document.getElementById('main-content');

    mainContent.style.marginLeft = '260px'; 

    toggleBtn.addEventListener('click', () => {
        const isCollapsed = sidebar.classList.toggle('collapsed');
        
        const icon = toggleBtn.querySelector('.fa-chevron-left');
        icon.classList.toggle('fa-chevron-right');

        if (isCollapsed) {
            sidebar.style.minWidth = '80px';
            mainContent.style.marginLeft = '80px';
        } else {
            sidebar.style.minWidth = '260px';
            mainContent.style.marginLeft = '260px';
        }
    });

</script>

</body>
</html>