<?php
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: admin_login.php');
    exit();
}
include "../config.php";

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
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Inter', sans-serif; }
        .pending-list { max-height: 85vh; overflow-y: auto; }
        .approved-message { transition: opacity 0.6s ease, transform 0.6s ease; transform: translateX(-100%); } 
    </style>
</head>
<body class="bg-gray-950 text-gray-300">

<div class="flex min-h-screen">
    <?php
    $stats = ['pending_organizers' => $pending_count];
    include 'admin_sidebar.php';
    ?>

    <main class="flex-1 p-6 lg:p-10 bg-gray-900">
        <div class="max-w-5xl mx-auto">
            <h1 class="text-4xl font-extrabold text-white mb-8 border-b-4 border-yellow-500/50 pb-3">
                <i class="fas fa-clipboard-check text-yellow-400 mr-3"></i> Organizer Approval Requests
            </h1>
            
            <div id="statusMessage" class="hidden p-4 mb-6 rounded-xl font-semibold text-sm border-l-4" role="alert"></div>

            <div class="bg-gray-800 p-6 lg:p-8 rounded-2xl shadow-2xl pending-list">
                <h2 class="text-2xl font-bold text-yellow-400 mb-6 flex items-center">
                    <i class="fas fa-hourglass-half mr-2"></i> Pending Requests <span class="text-gray-400 text-xl ml-2" id="pendingCountDisplay">(<?php echo $pending_count; ?>)</span>
                </h2>

                <?php if ($pending_count > 0): ?>
                    <div class="space-y-6" id="requestList">
                        <?php while($row = $result->fetch_assoc()): ?>
                            <div id="request-<?php echo $row['user_id']; ?>" class="organizer-card flex flex-col xl:flex-row justify-between items-start xl:items-center bg-gray-700/70 p-5 rounded-xl border-l-8 border-yellow-600 shadow-xl hover:bg-gray-700 transition-all duration-300">
                                
                                <div class="flex-grow grid grid-cols-1 md:grid-cols-3 gap-y-3 gap-x-8 w-full xl:w-4/5">
                                    
                                    <div class="md:col-span-1">
                                        <p class="text-xs uppercase font-bold text-yellow-400 tracking-wider mb-1">Club Name</p>
                                        <p class="text-xl font-extrabold text-white leading-snug"><?php echo htmlspecialchars($row['club_name']); ?></p>
                                    </div>

                                    <div class="md:col-span-1">
                                        <p class="text-xs uppercase font-bold text-gray-400 tracking-wider mb-1">College Name</p>
                                        <p class="text-base text-gray-200"><i class="fas fa-university mr-1"></i> <?php echo htmlspecialchars($row['clg_name']); ?></p>
                                    </div>

                                    <div class="md:col-span-1">
                                        <p class="text-xs uppercase font-bold text-gray-400 tracking-wider mb-1">Contact Person</p>
                                        <p class="text-base text-gray-200"><i class="fas fa-user-circle mr-1"></i> <?php echo htmlspecialchars($row['contact_person']); ?></p>
                                    </div>

                                    <div class="md:col-span-2">
                                        <p class="text-xs uppercase font-bold text-gray-400 tracking-wider mb-1">Email Address</p>
                                        <p class="text-base text-blue-400 truncate"><i class="fas fa-envelope mr-1"></i> <?php echo htmlspecialchars($row['email']); ?></p>
                                    </div>

                                    <div class="md:col-span-1">
                                        <p class="text-xs uppercase font-bold text-gray-400 tracking-wider mb-1">Registered On</p>
                                        <p class="text-base text-gray-400"><i class="fas fa-calendar-alt mr-1"></i> <?php echo date("Y-m-d H:i", strtotime($row['registration_date'])); ?></p>
                                    </div>
                                </div>
                                
                                <div class="w-full xl:w-56 mt-4 xl:mt-0 xl:ml-6 flex-shrink-0 flex flex-col space-y-2">
                                    <button
                                        data-user-id="<?php echo $row['user_id']; ?>"
                                        data-email="<?php echo htmlspecialchars($row['email']); ?>"
                                        class="approve-btn w-full bg-green-600 text-white font-bold py-3 px-6 rounded-xl hover:bg-green-700 transition-colors shadow-lg hover:shadow-green-500/50 focus:outline-none focus:ring-2 focus:ring-green-500 focus:ring-offset-2 focus:ring-offset-gray-900"
                                    >
                                        <i class="fas fa-check-circle mr-1"></i> Approve
                                    </button>
                                    <button
                                        data-user-id="<?php echo $row['user_id']; ?>"
                                        class="reject-btn w-full bg-red-600 text-white font-bold py-3 px-6 rounded-xl hover:bg-red-700 transition-colors shadow-lg hover:shadow-red-500/50 focus:outline-none focus:ring-2 focus:ring-red-500 focus:ring-offset-2 focus:ring-offset-gray-900"
                                    >
                                        <i class="fas fa-times-circle mr-1"></i> Reject 
                                    </button>
                                </div>
                            </div>
                        <?php endwhile; ?>
                    </div>
                <?php else: ?>
                    <div class="text-center py-16 border-2 border-dashed border-gray-700 rounded-lg bg-gray-700/30">
                        <i class="fas fa-box-open text-6xl mb-4 text-gray-500"></i><br>
                        <p class="text-xl text-white font-semibold">No Pending Requests</p>
                        <p class="text-gray-400 mt-2">All organizer registration requests have been successfully processed.</p>
                    </div>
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
        const pendingCountDisplay = document.getElementById('pendingCountDisplay');

        function showStatus(message, isSuccess = true) {
            statusMessage.textContent = message;
            statusMessage.className = 'p-4 mb-6 rounded-xl font-semibold text-sm border-l-4'; 
            
            if (isSuccess) {
                statusMessage.classList.add('bg-green-800/50', 'border-green-500', 'text-green-300');
            } else {
                statusMessage.classList.add('bg-red-800/50', 'border-red-500', 'text-red-300');
            }

            statusMessage.classList.remove('hidden');
            
            setTimeout(() => {
                statusMessage.classList.add('hidden');
            }, 6000);
        }

        function updatePendingCount() {
            const currentCount = requestList.querySelectorAll('.organizer-card').length;
            pendingCountDisplay.textContent = `(${currentCount})`;

            if (currentCount === 0) {
                requestList.innerHTML = `
                    <div class="text-center py-16 border-2 border-dashed border-gray-700 rounded-lg bg-gray-700/30">
                        <i class="fas fa-box-open text-6xl mb-4 text-gray-500"></i><br>
                        <p class="text-xl text-white font-semibold">No Pending Requests</p>
                        <p class="text-gray-400 mt-2">All organizer registration requests have been successfully processed.</p>
                    </div>
                `;
            }
        }

        if (requestList) {
            requestList.addEventListener('click', function(event) {
                let button = event.target.closest('.approve-btn') || event.target.closest('.reject-btn');
                
                if (button) {
                    const userId = button.dataset.userId;
                    const requestDiv = document.getElementById(`request-${userId}`);
                    const isApprove = button.classList.contains('approve-btn');
                    const actionFile = isApprove ? 'approve_request.php' : 'reject_request.php';

                    button.disabled = true;

                    if (isApprove) {
                        button.innerHTML = '<i class="fas fa-spinner fa-spin mr-1"></i> Approving...';
                        button.classList.replace('bg-green-600', 'bg-blue-600');
                        button.classList.replace('hover:bg-green-700', 'hover:bg-blue-700');
                    } else {
                        button.innerHTML = '<i class="fas fa-spinner fa-spin mr-1"></i> Rejecting...';
                        button.classList.replace('bg-red-600', 'bg-blue-600');
                        button.classList.replace('hover:bg-red-700', 'hover:bg-blue-700');
                    }

                    const userEmail = button.dataset.email ? `&email=${encodeURIComponent(button.dataset.email)}` : '';

                    fetch(actionFile, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/x-www-form-urlencoded',
                        },
                        body: `user_id=${userId}${userEmail}`
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            requestDiv.classList.add('approved-message', 'opacity-0');
                            
                            setTimeout(() => {
                                requestDiv.remove();
                                updatePendingCount();
                            }, 600);

                            showStatus(data.message, true);

                        } else {
                            button.disabled = false;
                            
                            if (isApprove) {
                                button.innerHTML = '<i class="fas fa-check-circle mr-1"></i> Approve & Activate';
                                button.classList.replace('bg-blue-600', 'bg-green-600');
                                button.classList.replace('hover:bg-blue-700', 'hover:bg-green-700');
                            } else {
                                button.innerHTML = '<i class="fas fa-times-circle mr-1"></i> Reject & Delete';
                                button.classList.replace('bg-blue-600', 'bg-red-600');
                                button.classList.replace('hover:bg-blue-700', 'hover:bg-red-700');
                            }
                            showStatus(`Error: ${data.message}`, false);
                        }
                    })
                    .catch(error => {
                        showStatus('Network Error: Could not reach the server or invalid response.', false);
                        button.disabled = false;
                        
                        if (isApprove) {
                            button.innerHTML = '<i class="fas fa-check-circle mr-1"></i> Approve & Activate';
                            button.classList.replace('bg-blue-600', 'bg-green-600');
                            button.classList.replace('hover:bg-blue-700', 'hover:bg-green-700');
                        } else {
                            button.innerHTML = '<i class="fas fa-times-circle mr-1"></i> Reject & Delete';
                            button.classList.replace('bg-blue-600', 'bg-red-600');
                            button.classList.replace('hover:bg-blue-700', 'hover:bg-red-700');
                        }
                        console.error('Fetch error:', error);
                    });
                }
            });
        }
    });
</script>
</body>
</html>