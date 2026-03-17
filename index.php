<?php
/**
 * Kabahagi System - Dashboard
 */

$page_title = 'Dashboard';
require_once __DIR__ . '/includes/layout.php';

// Get statistics
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/consumable_crud.php';
require_once __DIR__ . '/includes/reusable_crud.php';

$consumable_items = getItemsByType('consumable');
$reusable_items = getItemsByType('reusable');
$total_items = count($consumable_items) + count($reusable_items);

// Get all items with their balances for the chart
$all_items = array_merge($consumable_items, $reusable_items);
$chart_data = [];
$chart_labels = [];
$chart_values = [];

// Calculate items needing restock (balance <= 0)
$items_needing_restock = 0;

foreach ($all_items as $item) {
    if ($item['item_type'] === 'consumable') {
        $balance = getConsumableBalance($item['id']);
    } else {
        $balance = getReusableBalance($item['id']);
    }
    
    // Count items that need restock (balance <= 0)
    if ($balance <= 0) {
        $items_needing_restock++;
    }
    
    $chart_labels[] = $item['item_name'];
    $chart_values[] = (float)$balance;
}

// Get total accounts count
require_once __DIR__ . '/includes/db.php';
$conn = getDBConnection();
$total_accounts_query = "SELECT COUNT(*) as total FROM users";
$total_accounts_result = $conn->query($total_accounts_query);
$total_accounts = 0;
if ($total_accounts_result) {
    $total_accounts = $total_accounts_result->fetch_assoc()['total'];
}

// Beneficiaries chart data (do not modify existing data, only read/aggregate)
$beneficiary_labels = [];
$beneficiary_counts = [];

$beneficiary_result = executeQuery("
    SELECT DATE_FORMAT(created_at, '%Y-%m') AS period, COUNT(*) AS total
    FROM beneficiaries
    GROUP BY period
    ORDER BY period
");

if ($beneficiary_result) {
    while ($row = $beneficiary_result->fetch_assoc()) {
        $beneficiary_labels[] = $row['period'];
        $beneficiary_counts[] = (int)$row['total'];
    }
}
?>
<style>
    .welcome-banner {
        background: #28a745;
        border-radius: 8px;
        padding: 30px;
        margin-bottom: 30px;
        display: flex;
        align-items: center;
        justify-content: space-between;
    }
    
    @media (max-width: 991px) {
        .welcome-banner {
            padding: 25px;
        }
    }
    
    .welcome-banner-left {
        display: flex;
        align-items: center;
        gap: 15px;
    }
    
    .welcome-banner-icon {
        width: 50px;
        height: 50px;
        background: rgba(255, 255, 255, 0.2);
        border-radius: 8px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 24px;
    }
    
    .welcome-banner-content h1 {
        font-size: 32px;
        font-weight: 600;
        color: #ffffff;
        margin: 0 0 5px 0;
    }
    
    .welcome-banner-content p {
        font-size: 16px;
        color: rgba(255, 255, 255, 0.9);
        margin: 0;
    }
    
    .summary-cards {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 20px;
        margin-bottom: 30px;
    }
    
    @media (max-width: 1200px) {
        .summary-cards {
            grid-template-columns: repeat(2, 1fr);
        }
    }
    
    @media (max-width: 768px) {
        .summary-cards {
            grid-template-columns: 1fr;
            gap: 15px;
        }
        
        .summary-card {
            padding: 20px;
        }
        
        .summary-content h3 {
            font-size: 28px;
        }
        
        .summary-icon {
            width: 45px;
            height: 45px;
            font-size: 20px;
        }
    }
    
    @media (max-width: 575px) {
        .summary-cards {
            gap: 12px;
        }
        
        .summary-card {
            padding: 15px;
        }
        
        .summary-content h3 {
            font-size: 24px;
        }
        
        .summary-content p {
            font-size: 13px;
        }
        
        .summary-icon {
            width: 40px;
            height: 40px;
            font-size: 18px;
        }
    }
    
    .summary-card {
        background: var(--card-bg);
        border-radius: 8px;
        padding: 25px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        border: 1px solid var(--border-color);
        transition: background-color 0.3s, border-color 0.3s;
    }
    
    .summary-content {
        flex: 1;
    }
    
    .summary-content h3 {
        font-size: 36px;
        font-weight: bold;
        color: var(--text-primary);
        margin-bottom: 5px;
    }
    
    .summary-content p {
        font-size: 14px;
        color: var(--text-tertiary);
        margin: 0;
    }
    
    .summary-icon {
        width: 50px;
        height: 50px;
        border-radius: 8px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 24px;
        flex-shrink: 0;
    }
    
    .summary-icon.total-items {
        background: rgba(139, 69, 19, 0.2);
    }
    
    .summary-icon.low-stock {
        background: rgba(40, 167, 69, 0.2);
    }
    
    .summary-icon.active-requests {
        background: rgba(0, 123, 255, 0.2);
    }
    
    .charts-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 20px;
        margin-bottom: 30px;
    }

    .chart-section {
        background: var(--card-bg);
        border-radius: 8px;
        padding: 20px 22px 22px;
        border: 1px solid var(--border-color);
        transition: background-color 0.3s, border-color 0.3s, box-shadow 0.3s;
        box-shadow: 0 10px 25px rgba(0, 0, 0, 0.08);
    }
    
    .chart-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 20px;
    }
    
    .chart-title-wrapper {
        display: flex;
        align-items: center;
        gap: 10px;
    }
    
    .chart-title-icon {
        width: 30px;
        height: 30px;
        background: #28a745;
        border-radius: 5px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 16px;
    }
    
    .chart-title {
        font-size: 18px;
        font-weight: 600;
        color: var(--text-primary);
        margin: 0;
    }

    .chart-header-link {
        font-size: 13px;
        color: #16a34a;
        cursor: pointer;
        text-decoration: none;
    }

    .chart-header-link:hover {
        text-decoration: underline;
    }

    .chart-container {
        height: 300px;
        position: relative;
    }
    
    @media (max-width: 991px) {
        .charts-grid {
            grid-template-columns: 1fr;
            gap: 15px;
        }
        
        .chart-section {
            padding: 18px 20px 20px;
        }
        
        .chart-container {
            height: 280px;
        }
    }
    
    @media (max-width: 768px) {
        .welcome-banner {
            flex-direction: column;
            align-items: flex-start;
            padding: 20px;
            margin-bottom: 20px;
        }
        
        .welcome-banner-icon {
            width: 45px;
            height: 45px;
            font-size: 20px;
        }
        
        .welcome-banner-content h1 {
            font-size: 26px;
        }
        
        .welcome-banner-content p {
            font-size: 14px;
        }
        
        .chart-header {
            flex-direction: column;
            align-items: flex-start;
            gap: 12px;
        }
        
        .chart-title {
            font-size: 16px;
        }
        
        .chart-title-icon {
            width: 26px;
            height: 26px;
            font-size: 14px;
        }
        
        .chart-container {
            height: 250px;
        }
    }
    
    @media (max-width: 575px) {
        .welcome-banner {
            padding: 15px;
        }
        
        .welcome-banner-icon {
            width: 40px;
            height: 40px;
            font-size: 18px;
        }
        
        .welcome-banner-content h1 {
            font-size: 22px;
        }
        
        .chart-section {
            padding: 15px 18px 18px;
        }
        
        .chart-title {
            font-size: 15px;
        }
        
        .chart-container {
            height: 220px;
        }
    }
</style>

<!-- Welcome Banner -->
<div class="welcome-banner">
    <div class="welcome-banner-left">
        <div class="welcome-banner-icon">📊</div>
        <div class="welcome-banner-content">
            <h1>Dashboard</h1>
            <p>Hello, <?php echo htmlspecialchars($current_user['full_name']); ?></p>
        </div>
    </div>
</div>

<!-- Summary Cards -->
<div class="summary-cards">
    <div class="summary-card">
        <div class="summary-content">
            <h3><?php echo $total_items; ?></h3>
            <p>Total inventory items</p>
        </div>
        <div class="summary-icon total-items">📦</div>
    </div>
    <?php if ($items_needing_restock > 0): ?>
    <div class="summary-card">
        <div class="summary-content">
            <h3><?php echo $items_needing_restock; ?></h3>
            <p>Items needing restock</p>
        </div>
        <div class="summary-icon low-stock">⚠️</div>
    </div>
    <?php endif; ?>
    <div class="summary-card">
        <div class="summary-content">
            <h3><?php echo $total_accounts; ?></h3>
            <p>Total accounts</p>
        </div>
        <div class="summary-icon active-requests">👤</div>
    </div>
</div>

<!-- Charts -->
<div class="charts-grid">
    <!-- Inventory Usage Overview -->
    <div class="chart-section">
        <div class="chart-header">
            <div class="chart-title-wrapper">
                <div class="chart-title-icon">📊</div>
                <h3 class="chart-title">Inventory Usage Overview</h3>
            </div>
            <a class="chart-header-link" href="pages/inventory.php">Show All</a>
        </div>
        <div class="chart-container">
            <canvas id="inventoryUsageChart"></canvas>
        </div>
    </div>

    <!-- Beneficiaries Overview -->
    <div class="chart-section">
        <div class="chart-header">
            <div class="chart-title-wrapper">
                <div class="chart-title-icon">👥</div>
                <h3 class="chart-title">Beneficiaries Overview</h3>
            </div>
            <a class="chart-header-link" href="pages/beneficiaries.php">Show All</a>
        </div>
        <div class="chart-container">
            <canvas id="beneficiariesChart"></canvas>
        </div>
    </div>
</div>

<script>
    // Inventory Usage Chart - Based on actual inventory data
    const inventoryUsageCtx = document.getElementById('inventoryUsageChart').getContext('2d');
    
    // Get theme colors
    const getThemeColor = (property) => {
        return getComputedStyle(document.documentElement).getPropertyValue(property).trim() || '#999999';
    };
    
    const textTertiary = getThemeColor('--text-tertiary') || '#6b7280';
    const borderColor = getThemeColor('--border-color') || '#e5e7eb';
    
    const inventoryUsageChart = new Chart(inventoryUsageCtx, {
        type: 'bar',
        data: {
            labels: <?php echo json_encode($chart_labels); ?>,
            datasets: [{
                label: 'Current Balance',
                data: <?php echo json_encode($chart_values); ?>,
                backgroundColor: 'rgba(34, 197, 94, 0.85)',
                borderColor: 'rgba(22, 163, 74, 1)',
                borderWidth: 1,
                borderRadius: 4,
                maxBarThickness: 26
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    display: false
                },
                tooltip: {
                    callbacks: {
                        label: function(context) {
                            const itemIndex = context.dataIndex;
                            const item = <?php echo json_encode($all_items); ?>[itemIndex];
                            return item.item_name + ': ' + context.parsed.y + ' ' + item.unit;
                        }
                    }
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        color: textTertiary,
                        callback: function(value) {
                            return value;
                        }
                    },
                    grid: {
                        color: borderColor
                    }
                },
                x: {
                    ticks: {
                        color: textTertiary,
                        maxRotation: 45,
                        minRotation: 45
                    },
                    grid: {
                        display: false
                    }
                }
            }
        }
    });

    // Beneficiaries Chart - count per period
    const beneficiariesCtx = document.getElementById('beneficiariesChart').getContext('2d');
    const beneficiariesChart = new Chart(beneficiariesCtx, {
        type: 'line',
        data: {
            labels: <?php echo json_encode($beneficiary_labels); ?>,
            datasets: [{
                label: 'Beneficiaries',
                data: <?php echo json_encode($beneficiary_counts); ?>,
                borderColor: 'rgba(22, 163, 74, 1)',
                backgroundColor: 'rgba(34, 197, 94, 0.18)',
                tension: 0.35,
                fill: true,
                pointRadius: 4,
                pointBackgroundColor: '#22c55e',
                pointBorderColor: '#064e3b'
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    labels: {
                        color: textTertiary
                    }
                },
                tooltip: {
                    callbacks: {
                        label: function(context) {
                            return ' ' + context.parsed.y + ' beneficiaries';
                        }
                    }
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        color: textTertiary
                    },
                    grid: {
                        color: borderColor
                    }
                },
                x: {
                    ticks: {
                        color: textTertiary
                    },
                    grid: {
                        display: false
                    }
                }
            }
        }
    });
    
    // Update chart colors when theme changes
    const themeToggle = document.getElementById('themeToggle');
    if (themeToggle) {
        themeToggle.addEventListener('click', function() {
            setTimeout(function() {
                const newText = getThemeColor('--text-tertiary') || '#9CA3AF';
                const newBorder = getThemeColor('--border-color') || '#1f2933';
                inventoryUsageChart.options.scales.y.ticks.color = newText;
                inventoryUsageChart.options.scales.y.grid.color = newBorder;
                inventoryUsageChart.options.scales.x.ticks.color = newText;
                beneficiariesChart.options.scales.y.ticks.color = newText;
                beneficiariesChart.options.scales.y.grid.color = newBorder;
                beneficiariesChart.options.scales.x.ticks.color = newText;
                inventoryUsageChart.update();
                beneficiariesChart.update();
            }, 100);
        });
    }
</script>

<?php require_once __DIR__ . '/includes/layout_end.php'; ?>
