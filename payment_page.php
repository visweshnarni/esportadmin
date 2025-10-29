<?php
session_start();

include "config.php";


// Essential security check: ensure user is logged in as a player
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'player') {
    header('Location: index.php');
    exit();
}

// Check if payment data is present and the fee is valid
if (!isset($_SESSION['payment_data']) || $_SESSION['payment_data']['expected_fee'] <= 0) {
    header('Location: player_tournaments.php');
    exit();
}

// ----------------------------------------------------
// 1. DATA RETRIEVAL (CORRECTED)
// ----------------------------------------------------
$payment_data = $_SESSION['payment_data'];
$tournament_id = $payment_data['tournament_id'];
$expected_fee = $payment_data['expected_fee'];
$selected_format = $payment_data['selected_format'];
$tournament_name = $payment_data['tournament_name'];
$user_id = $payment_data['user_id'];
$selected_game_id = $payment_data['selected_game_id'];
$team_id = $payment_data['team_id']; 
$slots_reserved = $payment_data['player_count'];
$team_name = $payment_data['team_name'];
$selected_game_name = $payment_data['selected_game_name'] ?? 'N/A'; 

$your_upi_id = "spotwon.tms@upi"; // Replace with your actual UPI ID
$qr_code_path = "assets/qr_code_image.png"; // Replace with your actual QR code path
$message = '';
$message_type = '';
$registration_successful = false;
$error_message = '';

// ----------------------------------------------------
// 2. PAYMENT SUBMISSION HANDLING (No changes needed here, your logic is good)
// ----------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_payment_id']) && empty($error_message)) {
    $transaction_id = trim($_POST['transaction_id']);
    
    // Check for duplicate transaction ID before processing
    $sql_duplicate_check = "SELECT registration_id FROM pending_registrations WHERE transaction_id = ?";
    $stmt_dup = $conn->prepare($sql_duplicate_check);
    if ($stmt_dup) {
        $stmt_dup->bind_param("s", $transaction_id);
        $stmt_dup->execute();
        $stmt_dup->store_result();
        
        if ($stmt_dup->num_rows > 0) {
            $message = "This Transaction ID (UTR) has already been submitted for verification. Please check your pending registrations.";
            $message_type = 'error';
            $stmt_dup->close();
        } else {
            $stmt_dup->close();
            
            if (empty($transaction_id) || strlen($transaction_id) < 10) {
                $message = "Please enter a valid UPI Transaction ID (UTR).";
                $message_type = 'error';
            } else {
                $status = 'Payment Pending'; // Initial status for verification
                
                // ▼▼▼ CHANGE #1: Added 'game_name' to the query ▼▼▼
                $sql_insert = "INSERT INTO pending_registrations 
                                (tournament_id, user_id, team_id, game_id, game_name, selected_format, amount_paid, slots_reserved, transaction_id, status) 
                                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
                
                $stmt_insert = $conn->prepare($sql_insert);
                if ($stmt_insert) {
                    
                    // ▼▼▼ CHANGE #2: Added 's' for game_name and the $selected_game_name variable ▼▼▼
                    $stmt_insert->bind_param("iiiissdiss", 
                        $tournament_id, 
                        $user_id, 
                        $team_id, 
                        $selected_game_id,
                        $selected_game_name, // <-- ADDED
                        $selected_format, 
                        $expected_fee, 
                        $slots_reserved, 
                        $transaction_id, 
                        $status
                    );
                    
                    if ($stmt_insert->execute()) {
                        unset($_SESSION['payment_data']); // Clear session data after successful submission
                        $registration_successful = true;
                        $message = "Your registration for **" . htmlspecialchars($tournament_name) . " / " . htmlspecialchars($selected_game_name) . " / " . htmlspecialchars($selected_format) . "** has been successfully submitted. Your Payment ID is pending verification by the administrator.";
                        $message_type = 'success';
                    } else {
                        $message = "An error occurred while submitting the form. (Error: " . $conn->error . ").";
                        $message_type = 'error';
                    }
                    $stmt_insert->close();
                } else {
                    $message = "System Error: Could not prepare the database query.";
                    $message_type = 'error';
                }
            }
        }
    } else {
        $message = "System Error: Could not prepare duplicate check query.";
        $message_type = 'error';
    }
}

if (isset($conn) && $conn->ping()) {
    $conn->close();
}

?>
<!DOCTYPE html>
<html lang="en" class="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment - <?php echo htmlspecialchars($tournament_name); ?> - Spotwon</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css"/>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Inter', sans-serif; }
    </style>
</head>
<body class="bg-gray-900 text-gray-300">

<div class="flex justify-center items-start pt-10">
    <main class="w-full max-w-xl p-6 lg:p-8 bg-gray-800/95 rounded-xl shadow-2xl border border-gray-700">
        <div class="mx-auto">
            
            <h1 class="text-3xl font-extrabold text-white mb-6 border-b border-gray-700 pb-3">
                <i class="fas fa-qrcode text-yellow-400 mr-2"></i> UPI Payment Confirmation
            </h1>

            <?php if (!empty($message)): ?>
                <div class="p-4 mb-4 rounded-lg <?php echo ($message_type === 'success') ? 'bg-green-600/30 text-green-400' : 'bg-red-600/30 text-red-400'; ?> font-medium flex items-center gap-3 text-base">
                    <i class="fas <?php echo ($message_type === 'success') ? 'fa-check-circle' : 'fa-exclamation-triangle'; ?>"></i> <?php echo $message; ?>
                </div>
                
                <?php if ($registration_successful): ?>
                    <a href="player_tournaments.php" class="inline-flex items-center justify-center w-full px-4 py-3 border border-transparent text-sm font-medium rounded-md text-white bg-cyan-600 hover:bg-cyan-700 mt-4 transition-colors">
                        <i class="fas fa-trophy mr-2"></i> Go to Tournaments List
                    </a>
                <?php endif; ?>
            <?php endif; ?>

            <?php if (!$registration_successful && empty($error_message)): ?>
            <div class="bg-gray-900 rounded-lg shadow-inner border border-gray-700/60 p-6">
                
                <div class="mb-4 p-4 rounded-lg border-2 border-yellow-500 bg-yellow-900/30 flex justify-between items-center">
                    <span class="text-lg font-semibold text-white">Total Fee to Pay:</span>
                    <span class="text-3xl font-extrabold text-yellow-400">
                        ₹<?php echo number_format($expected_fee, 0); ?>
                    </span>
                </div>

                <h2 class="text-xl font-bold text-cyan-400 mb-4 border-b border-gray-700 pb-2">Registration Details</h2>
                <div class="space-y-2 mb-6 text-base">
                    <p class="text-gray-400">Tournament: <span class="text-cyan-300 font-semibold"><?php echo htmlspecialchars($tournament_name); ?></span></p>
                    <p class="text-gray-400">Game: <span class="text-cyan-300 font-semibold"><?php echo htmlspecialchars($selected_game_name); ?></span></p>
                    <p class="text-gray-400">Team Name: <span class="text-cyan-300 font-semibold"><?php echo htmlspecialchars($team_name); ?></span></p> 
                    <p class="text-gray-400">Format: <span class="text-cyan-300 font-semibold"><?php echo htmlspecialchars($selected_format); ?></span></p>
                    <p class="text-gray-400">Slots Reserved: <span class="text-cyan-300 font-semibold"><?php echo htmlspecialchars($slots_reserved); ?> Players</span></p> 
                </div>
                
                <p class="text-lg font-medium text-white mb-4">Complete your payment using the details below:</p>

                <div class="bg-gray-800 p-6 rounded-lg text-center mb-6 border border-gray-600 shadow-md">
                    
                    <img src="<?php echo htmlspecialchars($qr_code_path); ?>" alt="Payment QR Code" 
                            class="w-48 h-48 mx-auto border-4 border-white rounded-lg shadow-xl"> 
                                    
                    <p class="text-lg text-gray-300 mt-4 font-mono select-all">
                        OR PAY TO: **UPI ID: <?php echo htmlspecialchars($your_upi_id); ?>**
                    </p>
                    <p class="text-sm text-red-400 mt-2">
                        <i class="fas fa-exclamation-circle"></i> **IMPORTANT:** Pay the **EXACT amount** of ₹<?php echo number_format($expected_fee, 0); ?>.
                    </p>
                </div>
                
                <form method="POST" action="payment_page.php">
                    <h3 class="text-lg font-bold text-white mb-3">Submit Proof of Payment</h3>
                    <p class="text-gray-400 mb-4 text-sm">After successful payment, retrieve the **Transaction ID (UTR)** from your UPI app and enter it below:</p>
                    
                    <label for="transaction_id" class="block text-sm font-medium text-gray-400 mb-2">UPI Transaction ID / UTR</label>
                    <input type="text" name="transaction_id" id="transaction_id" required maxlength="15"
                            class="w-full p-3 bg-gray-700 border border-gray-600 rounded-lg text-white mb-6 focus:ring-cyan-500 focus:border-cyan-500"
                            placeholder="UTR/Transaction ID (e.g., 512345678901)">
                    
                    <button type="submit" name="submit_payment_id"
                            class="w-full bg-green-600 text-white font-bold py-3 rounded-lg hover:bg-green-700 transition-colors text-base flex items-center justify-center gap-2">
                        <i class="fas fa-upload"></i> Submit Transaction ID
                    </button>
                </form>

            </div>
            <?php endif; ?>

        </div>
    </main>
</div>

</body>
</html>