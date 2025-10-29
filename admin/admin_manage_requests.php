<?php
// admin_manage_requests.php
session_start();
include "../config.php";

// --- 1. Security Check ---
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: admin_login.php'); 
    exit();
}

// --- 3. Fetch All Pending Admin Requests ---
$sql = "
    SELECT 
        ar.id AS request_id,
        ar.club_id,
        ar.request_type,
        ar.request_data,
        ar.created_at,
        op.club_name,
        op.club_president_name AS current_president_name
    FROM admin_requests ar
    JOIN organizer_profiles op ON ar.club_id = op.user_id
    WHERE ar.status = 'pending'
    ORDER BY ar.created_at ASC
";

$result = $conn->query($sql);
$pending_requests = $result ? $result->fetch_all(MYSQLI_ASSOC) : [];

// Calculate the total count for the sidebar badge
$stats = [
    'pending_requests' => count($pending_requests),
    // You should calculate and include $stats['pending_organizers'] here for the other badge
];

// Helper function to check if the request is a name change request
function is_name_change($request_type) {
    // Checks for both string 'president_name_change' and integer 0 (based on user's database data)
    return $request_type === 'president_name_change' || $request_type == 0;
}

?>
<!DOCTYPE html>
<html lang="en" class="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Requests - Spotwon Panel</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css"/>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style> 
        body { font-family: 'Inter', sans-serif; }
        .data-table-container { max-height: 85vh; overflow-y: auto; }
        .data-table tbody tr:nth-child(even) { background-color: #374151; /* gray-700 */ }
    </style>
</head>
<body class="bg-gray-900 text-gray-300">

<div class="flex">
    <?php include 'admin_sidebar.php'; ?>

    <main class="flex-1 p-6 lg:p-8 bg-gray-900/95">
        <div class="max-w-7xl mx-auto">
            <h1 class="text-3xl font-extrabold text-white mb-6 border-b border-gray-700 pb-3">
                <i class="fas fa-file-invoice text-yellow-400 mr-2"></i> Pending Admin Requests
            </h1>
            
            <div class="bg-gray-800 p-4 rounded-xl shadow-xl border border-gray-700/60 mb-6 flex justify-between items-center">
                <p class="text-xl font-semibold text-cyan-400">Total Pending Requests:</p>
                <span class="text-3xl font-bold text-white"><?php echo count($pending_requests); ?></span>
            </div>


            <div class="data-table-container bg-gray-800 p-6 rounded-xl shadow-xl border border-gray-700/60">
                <?php if (!empty($pending_requests)): ?>
                    <table class="min-w-full divide-y divide-gray-700 data-table">
                        <thead class="bg-gray-700 sticky top-0">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-400 uppercase tracking-wider">Request ID (Club ID)</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-400 uppercase tracking-wider">Type</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-400 uppercase tracking-wider">Club Name</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-400 uppercase tracking-wider">Details</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-400 uppercase tracking-wider">Requested On</th>
                                <th class="px-6 py-3 text-center text-xs font-medium text-gray-400 uppercase tracking-wider">Action</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-700">
                            <?php foreach ($pending_requests as $row): 
                                $request_data = json_decode($row['request_data'], true);
                                $display_details = 'Details not available.';
                                $request_display_name = (is_name_change($row['request_type'])) ? 'President Name Change' : str_replace('_', ' ', ucwords($row['request_type']));
                                $new_name = '';

                                // Check if it's a known request type and format the details
                                if (is_name_change($row['request_type'])) {
                                    $new_name = $request_data['new_president_name'] ?? 'N/A';
                                    $display_details = "Change President to: <span class='font-bold text-yellow-300'>" . htmlspecialchars($new_name) . "</span> (Current: " . htmlspecialchars($row['current_president_name']) . ")";
                                } else {
                                    $display_details = 'Unrecognized Request Type: ' . htmlspecialchars(json_encode($request_data));
                                }
                            ?>
                                <tr id="request-<?php echo $row['request_id']; ?>" class="bg-gray-800 hover:bg-gray-700/50 transition-colors duration-150">
                                    <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-white">
                                        #<?php echo $row['request_id']; ?> (Club #<?php echo $row['club_id']; ?>)
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-xs font-medium text-cyan-300">
                                        <?php echo $request_display_name; ?>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-400">
                                        <?php echo htmlspecialchars($row['club_name']); ?>
                                    </td>
                                    <td class="px-6 py-4 text-sm text-gray-400">
                                        <?php echo $display_details; ?>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-xs text-gray-500">
                                        <?php echo date('Y-m-d H:i', strtotime($row['created_at'])); ?>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-center text-sm font-medium space-x-3">
                                        
                                        <?php if (is_name_change($row['request_type'])): ?>
                                            <button data-id="<?php echo $row['request_id']; ?>" data-club-id="<?php echo $row['club_id']; ?>" data-new-name="<?php echo htmlspecialchars($new_name); ?>" 
                                                class="approve-btn bg-green-600 hover:bg-green-700 text-white py-1 px-3 rounded-md transition-colors text-xs font-bold">
                                                <i class="fas fa-check"></i> Approve
                                            </button>
                                        <?php endif; ?>
                                        
                                        <button data-id="<?php echo $row['request_id']; ?>" 
                                            class="reject-btn bg-red-600 hover:bg-red-700 text-white py-1 px-3 rounded-md transition-colors text-xs font-bold">
                                            <i class="fas fa-times"></i> Reject
                                        </button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <p class="text-center text-lg text-gray-500 py-10">
                        <i class="fas fa-check-double text-4xl mb-3 text-green-400"></i><br>
                        No pending administrative requests found.
                    </p>
                <?php endif; ?>
            </div>
        </div>
    </main>
</div>
    
<?php $conn->close(); ?>

<div id="status-toast" class="fixed bottom-5 right-5 p-4 rounded-lg shadow-2xl transition-all duration-300 hidden" role="alert">
    <div class="flex items-center space-x-2">
        <i id="toast-icon" class="text-xl"></i>
        <p id="toast-message" class="font-medium"></p>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', () => {
        const approveButtons = document.querySelectorAll('.approve-btn');
        const rejectButtons = document.querySelectorAll('.reject-btn');
        const statusToast = document.getElementById('status-toast');
        const toastMessage = document.getElementById('toast-message');
        const toastIcon = document.getElementById('toast-icon');

        function showToast(message, isSuccess = true) {
            statusToast.className = 'fixed bottom-5 right-5 p-4 rounded-lg shadow-2xl transition-all duration-300';
            
            if (isSuccess) {
                statusToast.classList.add('bg-green-700', 'text-white', 'opacity-100', 'translate-x-0');
                toastIcon.className = 'fas fa-check-circle';
            } else {
                statusToast.classList.add('bg-red-700', 'text-white', 'opacity-100', 'translate-x-0');
                toastIcon.className = 'fas fa-times-circle';
            }
            
            toastMessage.textContent = message;
            statusToast.classList.remove('hidden');

            setTimeout(() => {
                statusToast.classList.add('opacity-0', 'translate-x-full');
            }, 3000);
        }

        function handleRequest(button, action) {
            const requestId = button.dataset.id;
            const clubId = button.dataset.clubId || null;
            const newName = button.dataset.newName || '';
            const clubRow = document.getElementById(`request-${requestId}`);
            
            clubRow.querySelectorAll('button').forEach(btn => btn.disabled = true);

            fetch('admin_process_approval.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `action=${action}&request_id=${requestId}&club_id=${clubId}&new_name=${encodeURIComponent(newName)}`
            })
            .then(response => {
                const contentType = response.headers.get("content-type");
                if (contentType && contentType.indexOf("application/json") !== -1) {
                    return response.json();
                } else {
                    showToast('Server error: Received unexpected response format.', false);
                    throw new TypeError("Received non-JSON response from server.");
                }
            })
            .then(data => {
                if (data.success) {
                    clubRow.remove(); 
                    showToast(data.message, true);
                } else {
                    showToast(data.message, false);
                    clubRow.querySelectorAll('button').forEach(btn => btn.disabled = false); 
                }
            })
            .catch(error => {
                console.error('Fetch error:', error);
                showToast(`Network error or server issue. Could not ${action} the request.`, false);
                clubRow.querySelectorAll('button').forEach(btn => btn.disabled = false);
            });
        }

        approveButtons.forEach(button => {
            button.addEventListener('click', () => {
                const newName = button.dataset.newName;
                if (confirm(`Confirm APPROVE name change for club ${button.dataset.clubId} to "${newName}"?`)) {
                    handleRequest(button, 'approve_president_name');
                }
            });
        });

        rejectButtons.forEach(button => {
            button.addEventListener('click', () => {
                if (confirm('Confirm REJECT this request?')) {
                    handleRequest(button, 'reject_request');
                }
            });
        });
    });
</script>
</body>
</html>