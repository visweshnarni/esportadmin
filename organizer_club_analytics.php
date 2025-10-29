<?php
session_start();

include "config.php";

// --- 1. Security Check (Organizer Role Required) ---
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'organizer') {
    header('Location: index.php');
    exit();
}

$organizer_id = $_SESSION['user_id'];
$db_error = false;
$error_message = '';
$analytics_data = [];

if ($conn->connect_error) {
    error_log("Database connection failed: " . $conn->connect_error);
    $db_error = true;
    $error_message = "Database connection error. Cannot fetch analytics data.";
} else {
    // --- 2. Fetching Key Metrics (Organizer Specific) ---
    
    // Total Tournaments Created by this Organizer
    $sql_total_tournaments = "SELECT COUNT(tournament_id) as total_tournaments FROM tournaments WHERE organizer_user_id = ?";
    $stmt_total_tournaments = $conn->prepare($sql_total_tournaments);
    $stmt_total_tournaments->bind_param("i", $organizer_id);
    $stmt_total_tournaments->execute();
    $result_total_tournaments = $stmt_total_tournaments->get_result();
    $analytics_data['total_tournaments'] = $result_total_tournaments->fetch_assoc()['total_tournaments'] ?? 0;
    $stmt_total_tournaments->close();
    
    // Total Registrations across ALL their Tournaments (Last 30 Days)
    $sql_regs_30_days = "
        SELECT 
            COUNT(tr.registration_id) as last_30_days_registrations 
        FROM 
            registered_entries tr
        JOIN
            tournaments t ON tr.tournament_id = t.tournament_id
        WHERE 
            t.organizer_user_id = ? AND tr.registration_date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
    ";
    $stmt_regs_30_days = $conn->prepare($sql_regs_30_days);
    $stmt_regs_30_days->bind_param("i", $organizer_id);
    $stmt_regs_30_days->execute();
    $result_regs_30_days = $stmt_regs_30_days->get_result();
    $analytics_data['last_30_days_registrations'] = $result_regs_30_days->fetch_assoc()['last_30_days_registrations'] ?? 0;
    $stmt_regs_30_days->close();

    // Total Prize Pool offered by this Organizer
    $sql_prize_pool = "SELECT SUM(prize_pool) as total_prize_pool FROM tournaments WHERE organizer_user_id = ?";
    $stmt_prize_pool = $conn->prepare($sql_prize_pool);
    $stmt_prize_pool->bind_param("i", $organizer_id);
    $stmt_prize_pool->execute();
    $result_prize_pool = $stmt_prize_pool->get_result();
    $total_prize_pool = $result_prize_pool->fetch_assoc()['total_prize_pool'] ?? 0;
    $analytics_data['total_prize_pool_formatted'] = '₹ ' . number_format($total_prize_pool, 0, '.', ',');
    $stmt_prize_pool->close();


    // --- 3. Fetch Data for Charts (Example: Tournament Status Distribution) ---
    $sql_status_chart = "
        SELECT 
            status, 
            COUNT(tournament_id) as count 
        FROM 
            tournaments 
        WHERE 
            organizer_user_id = ? 
        GROUP BY 
            status
    ";
    $stmt_status_chart = $conn->prepare($sql_status_chart);
    $stmt_status_chart->bind_param("i", $organizer_id);
    $stmt_status_chart->execute();
    $result_status_chart = $stmt_status_chart->get_result();
    
    $status_labels = [];
    $status_data = [];
    while($row = $result_status_chart->fetch_assoc()) {
        $status_labels[] = $row['status'];
        $status_data[] = $row['count'];
    }
    $stmt_status_chart->close();
    
    // --- Placeholder data for other charts (Must be replaced with real SQL queries) ---
    $chart_data_placeholder = [
        // Example: Registrations by Month (Need a complex SQL query to group by month)
        'monthly_registrations' => [
            'labels' => ['Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'], 
            'data' => [50, 80, 150, 200, 180, 250]
        ], 
        'tournament_status' => [
            'labels' => $status_labels,
            'data' => $status_data
        ],
    ];

    $conn->close();
}
?>
<!DOCTYPE html>
<html lang="en" class="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Club Analytics - Organizer Dashboard</title>
    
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
    <?php include 'sidebar_menu.php'; ?> 
    
    <main id="main-content" class="flex-1 p-6 lg:p-8 bg-gray-900/95">
        <div class="max-w-7xl mx-auto">
            <h1 class="text-4xl font-extrabold text-white mb-8 flex items-center gap-3">
                <i class="fas fa-chart-bar text-orange-400"></i> Club Analytics
            </h1>
            <p class="text-gray-400 mb-6">Insights tailored to your hosted tournaments (Organizer ID: <?php echo htmlspecialchars($organizer_id); ?>).</p>

            <?php if ($db_error): ?>
                <div class="p-4 mb-8 rounded-lg bg-red-600/30 text-red-400 font-medium">
                    <?php echo htmlspecialchars($error_message); ?>
                </div>
            <?php else: ?>
                
                <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-10">
                    
                    <div class="stat-card p-5 border-l-4 border-orange-500">
                        <p class="text-sm uppercase tracking-wider text-gray-400">Total Tournaments</p>
                        <p class="text-4xl font-extrabold text-white mt-1"><?php echo htmlspecialchars($analytics_data['total_tournaments']); ?></p>
                    </div>
                    
                    <div class="stat-card p-5 border-l-4 border-green-500">
                        <p class="text-sm uppercase tracking-wider text-gray-400">Total Prize Money Offered</p>
                        <p class="text-3xl font-extrabold text-green-400 mt-1"><?php echo htmlspecialchars($analytics_data['total_prize_pool_formatted']); ?></p>
                    </div>
                    
                    <div class="stat-card p-5 border-l-4 border-indigo-500">
                        <p class="text-sm uppercase tracking-wider text-gray-400">Registrations (Last 30 Days)</p>
                        <p class="text-4xl font-extrabold text-white mt-1"><?php echo htmlspecialchars($analytics_data['last_30_days_registrations']); ?></p>
                    </div>
                    
                    <div class="stat-card p-5 border-l-4 border-cyan-500">
                        <p class="text-sm uppercase tracking-wider text-gray-400">Avg. Registrations Per Tournament</p>
                        <?php 
                            $avg_regs = ($analytics_data['total_tournaments'] > 0) 
                                ? number_format($analytics_data['last_30_days_registrations'] / $analytics_data['total_tournaments'], 1) 
                                : 0; 
                        ?>
                        <p class="text-4xl font-extrabold text-white mt-1"><?php echo $avg_regs; ?></p> 
                    </div>
                </div>

                <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                    
                    <div class="stat-card p-6">
                        <h2 class="text-2xl font-bold text-white mb-4">Registration Trend (Your Tournaments)</h2>
                        <div class="chart-container">
                            <canvas id="registrationChart"></canvas>
                        </div>
                    </div>
                    
                    <div class="stat-card p-6">
                        <h2 class="text-2xl font-bold text-white mb-4">Your Tournament Status Distribution</h2>
                        <div class="chart-container flex items-center justify-center">
                            <canvas id="statusChart" class="max-h-80"></canvas>
                        </div>
                    </div>
                    
                </div>
            <?php endif; ?>
        </div>
    </main>
</div>

<script>
    // PHP data converted to JS object
    const chartData = <?php echo json_encode($chart_data_placeholder); ?>;

    // --- Chart 1: Monthly Registrations (Line Chart) ---
    const regCtx = document.getElementById('registrationChart');
    if (regCtx) {
        new Chart(regCtx, {
            type: 'line',
            data: {
                labels: chartData.monthly_registrations.labels,
                datasets: [{
                    label: 'Total Registrations',
                    data: chartData.monthly_registrations.data,
                    borderColor: '#f97316', // Orange 500
                    backgroundColor: 'rgba(249, 115, 22, 0.2)',
                    tension: 0.4,
                    pointBackgroundColor: '#f97316',
                    borderWidth: 3
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: { beginAtZero: true, grid: { color: '#374151' }, ticks: { color: '#d1d5db' } },
                    x: { grid: { display: false }, ticks: { color: '#d1d5db' } }
                },
                plugins: {
                    legend: { labels: { color: '#d1d5db' } },
                    title: { display: false }
                }
            }
        });
    }

    // --- Chart 2: Tournament Status (Doughnut Chart) ---
    const statusCtx = document.getElementById('statusChart');
    if (statusCtx) {
        new Chart(statusCtx, {
            type: 'doughnut',
            data: {
                labels: chartData.tournament_status.labels,
                datasets: [{
                    data: chartData.tournament_status.data,
                    // Dynamic colors based on labels (can be adjusted)
                    backgroundColor: chartData.tournament_status.labels.map(label => {
                        if (label === 'Open') return '#10b981'; // Green
                        if (label === 'Completed') return '#3b82f6'; // Blue
                        if (label === 'Upcoming') return '#f59e0b'; // Amber
                        if (label === 'Cancelled') return '#dc2626'; // Red
                        return '#6b7280'; // Default Gray
                    }),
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
</script>

</body>
</html>