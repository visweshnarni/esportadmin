<?php
session_start();

include "../config.php";

// --- 1. Security Check (Admin Role Required) ---
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: index.php');
    exit();
}

$db_error = false;
$error_message = '';
$analytics_data = [];

if ($conn->connect_error) {
    error_log("Database connection failed: " . $conn->connect_error);
    $db_error = true;
    $error_message = "Database connection error. Cannot fetch analytics data.";
} else {
    // --- 2. Fetching Key Metrics (KAISE DATA FETCH HOGA USKA EXAMPLE) ---
    
    // Total Users Count
    $sql_users = "SELECT COUNT(id) as total_users FROM users WHERE role = 'player'";
    $result_users = $conn->query($sql_users);
    $analytics_data['total_users'] = $result_users ? $result_users->fetch_assoc()['total_users'] : 0;
    
    // Total Open Tournaments Count
    $sql_tournaments = "SELECT COUNT(tournament_id) as open_tournaments FROM tournaments WHERE status = 'Open'";
    $result_tournaments = $conn->query($sql_tournaments);
    $analytics_data['open_tournaments'] = $result_tournaments ? $result_tournaments->fetch_assoc()['open_tournaments'] : 0;
    
    // Total Prize Pool (Sum of all tournaments)
    $sql_prize_pool = "SELECT SUM(prize_pool) as total_prize_pool FROM tournaments";
    $result_prize_pool = $conn->query($sql_prize_pool);
    $total_prize_pool = $result_prize_pool ? $result_prize_pool->fetch_assoc()['total_prize_pool'] : 0;
    $analytics_data['total_prize_pool_formatted'] = '₹ ' . number_format($total_prize_pool, 0, '.', ',');

// --- Fetching Registrations for Last 30 Days ---
        $sql_regs = "
            SELECT 
                COUNT(registration_id) as last_30_days_registrations 
            FROM 
                registered_entries
            WHERE 
                registration_date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
        ";

        $result_regs = $conn->query($sql_regs);

        // Result ko array mein store karna
        $analytics_data['last_30_days_registrations'] = $result_regs 
            ? $result_regs->fetch_assoc()['last_30_days_registrations'] 
            : 0;
            // --- 3. Close connection after fetching data ---
            $conn->close();
        }

// --- Placeholder Data for Charts (You must replace this with PHP data) ---
// Note: Real data would be fetched via SQL and converted to JSON here.
$chart_data_placeholder = [
    'monthly_registrations' => [150, 210, 300, 250, 350, 420], // Example data
    'game_popularity' => [
        'labels' => ['Game A', 'Game B', 'Game C', 'Game D'],
        'data' => [40, 30, 15, 15], // Example percentages
    ],
];
?>
<!DOCTYPE html>
<html lang="en" class="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Analytics Dashboard - Spotwon</title>
    
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css"/>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
    
    <style>
        body { font-family: 'Inter', sans-serif; }
        .stat-card {
            background: #1f2937;
            border-radius: 0.75rem;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -2px rgba(0, 0, 0, 0.1);
        }
        .chart-container {
            position: relative;
            height: 350px;
        }
    </style>
</head>
<body class="bg-gray-900 text-gray-300">

<div class="flex">
    <?php include 'admin_sidebar.php'; ?> 
    
    <main id="main-content" class="flex-1 p-6 lg:p-8 bg-gray-900/95">
        <div class="max-w-7xl mx-auto">
            <h1 class="text-4xl font-extrabold text-white mb-8 flex items-center gap-3">
                <i class="fas fa-chart-line text-green-400"></i> Analytics Dashboard
            </h1>

            <?php if ($db_error): ?>
                <div class="p-4 mb-8 rounded-lg bg-red-600/30 text-red-400 font-medium">
                    <?php echo htmlspecialchars($error_message); ?>
                </div>
            <?php else: ?>
                
                <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-10">
                    
                    <div class="stat-card p-5 border-l-4 border-cyan-500">
                        <p class="text-sm uppercase tracking-wider text-gray-400">Total Players</p>
                        <p class="text-4xl font-extrabold text-white mt-1"><?php echo htmlspecialchars($analytics_data['total_users']); ?></p>
                    </div>
                    
                    <div class="stat-card p-5 border-l-4 border-green-500">
                        <p class="text-sm uppercase tracking-wider text-gray-400">Total Prize Pool</p>
                        <p class="text-3xl font-extrabold text-green-400 mt-1"><?php echo htmlspecialchars($analytics_data['total_prize_pool_formatted']); ?></p>
                    </div>
                    
                    <div class="stat-card p-5 border-l-4 border-yellow-500">
                        <p class="text-sm uppercase tracking-wider text-gray-400">Open Tournaments</p>
                        <p class="text-4xl font-extrabold text-white mt-1"><?php echo htmlspecialchars($analytics_data['open_tournaments']); ?></p>
                    </div>
                    
                    <div class="stat-card p-5 border-l-4 border-indigo-500">
                        <p class="text-sm uppercase tracking-wider text-gray-400">Registrations (Last 30 Days)</p>
                        <p class="text-4xl font-extrabold text-white mt-1"><?php echo htmlspecialchars($analytics_data['last_30_days_registrations']); ?></p> </div>
                </div>

                <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                    
                    <div class="lg:col-span-2 stat-card p-6">
                        <h2 class="text-2xl font-bold text-white mb-4">Player Registrations Over Time</h2>
                        <div class="chart-container">
                            <canvas id="registrationChart"></canvas>
                        </div>
                    </div>
                    
                    <div class="stat-card p-6">
                        <h2 class="text-2xl font-bold text-white mb-4">Game Popularity (%)</h2>
                        <div class="chart-container flex items-center justify-center">
                            <canvas id="popularityChart" class="max-h-80"></canvas>
                        </div>
                    </div>
                    
                    <div class="lg:col-span-3 stat-card p-6">
                        <h2 class="text-2xl font-bold text-white mb-4">Tournament Status Distribution</h2>
                        <div class="chart-container h-[400px]">
                            <canvas id="statusChart"></canvas>
                        </div>
                    </div>
                    
                </div>
            <?php endif; ?>
        </div>
    </main>
</div>

<script>
    // PHP data converted to JS object (using placeholder data)
    const chartData = <?php echo json_encode($chart_data_placeholder); ?>;

    // --- Chart 1: Monthly Registrations (Line Chart) ---
    const regCtx = document.getElementById('registrationChart');
    if (regCtx) {
        new Chart(regCtx, {
            type: 'line',
            data: {
                labels: ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun'], // Replace with real months/dates
                datasets: [{
                    label: 'New Registrations',
                    data: chartData.monthly_registrations,
                    borderColor: '#06b6d4', // Cyan 500
                    backgroundColor: 'rgba(6, 182, 212, 0.2)',
                    tension: 0.4, // Smooth curve
                    pointBackgroundColor: '#06b6d4',
                    borderWidth: 3
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: {
                        beginAtZero: true,
                        grid: { color: '#374151' }, // Gray 700
                        ticks: { color: '#d1d5db' } // Gray 300
                    },
                    x: {
                        grid: { display: false },
                        ticks: { color: '#d1d5db' }
                    }
                },
                plugins: {
                    legend: { labels: { color: '#d1d5db' } },
                    title: { display: false }
                }
            }
        });
    }

    // --- Chart 2: Game Popularity (Doughnut Chart) ---
    const popCtx = document.getElementById('popularityChart');
    if (popCtx) {
        new Chart(popCtx, {
            type: 'doughnut',
            data: {
                labels: chartData.game_popularity.labels,
                datasets: [{
                    data: chartData.game_popularity.data,
                    backgroundColor: ['#06b6d4', '#4c1d95', '#fbbf24', '#ef4444'], // Cyan, Violet, Amber, Red
                    hoverOffset: 4
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { position: 'bottom', labels: { color: '#d1d5db' } },
                    title: { display: false }
                }
            }
        });
    }
    
    // --- Chart 3: Tournament Status (Bar Chart) - Placeholder for demonstration ---
    const statusCtx = document.getElementById('statusChart');
    if (statusCtx) {
        new Chart(statusCtx, {
            type: 'bar',
            data: {
                labels: ['Open', 'Completed', 'Upcoming', 'Cancelled'],
                datasets: [{
                    label: 'Number of Tournaments',
                    data: [<?php echo $analytics_data['open_tournaments']; ?>, 15, 8, 2], // Real data here
                    backgroundColor: ['#10b981', '#3b82f6', '#f59e0b', '#dc2626'], // Green, Blue, Amber, Red
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: { beginAtZero: true, grid: { color: '#374151' }, ticks: { color: '#d1d5db' } },
                    x: { grid: { display: false }, ticks: { color: '#d1d5db' } }
                },
                plugins: { legend: { labels: { color: '#d1d5db' } } }
            }
        });
    }

</script>

</body>
</html>