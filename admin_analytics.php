<?php
session_start();
include "config/database.php";

if(!isset($_SESSION['admin_id'])){
    header("Location: admin_login.php");
    exit();
}

/* ================= USER STATS ================= */
$total_users   = $conn->query("SELECT COUNT(*) AS t FROM users")->fetch_assoc()['t'];
$active_users  = $conn->query("SELECT COUNT(*) AS t FROM users WHERE account_status='active'")->fetch_assoc()['t'];
$blocked_users = $conn->query("SELECT COUNT(*) AS t FROM users WHERE account_status='blocked'")->fetch_assoc()['t'];
$pending_users = $conn->query("SELECT COUNT(*) AS t FROM users WHERE account_status='pending'")->fetch_assoc()['t'];

/* ================= BANK HOLDING ================= */
$bank_total = $conn->query("
SELECT COALESCE(SUM(
CASE
WHEN type IN ('deposit','transfer_in','admin_credit','loan_repayment') THEN amount
WHEN type IN ('withdraw','transfer_out','admin_debit','loan_credit') THEN -amount
ELSE 0 END
),0) AS total
FROM transactions
WHERE status='approved'
")->fetch_assoc()['total'];

/* ================= TRANSACTIONS ================= */
$total_deposit = $conn->query("SELECT COALESCE(SUM(amount),0) AS t FROM transactions WHERE type='deposit' AND status='approved'")->fetch_assoc()['t'];
$total_withdraw = $conn->query("SELECT COALESCE(SUM(amount),0) AS t FROM transactions WHERE type='withdraw' AND status='approved'")->fetch_assoc()['t'];
$total_transfer_out = $conn->query("SELECT COALESCE(SUM(amount),0) AS t FROM transactions WHERE type='transfer_out' AND status='approved'")->fetch_assoc()['t'];
$total_transfer_in = $conn->query("SELECT COALESCE(SUM(amount),0) AS t FROM transactions WHERE type='transfer_in' AND status='approved'")->fetch_assoc()['t'];

/* ================= LOANS ================= */
$total_loans_given = $conn->query("SELECT COALESCE(SUM(amount),0) AS t FROM transactions WHERE type='loan_credit' AND status='approved'")->fetch_assoc()['t'];
$total_loans_repaid = $conn->query("SELECT COALESCE(SUM(amount),0) AS t FROM transactions WHERE type='loan_repayment' AND status='approved'")->fetch_assoc()['t'];

/* ================= CARDS ================= */
$total_cards = $conn->query("SELECT COUNT(*) AS t FROM cards WHERE status='approved'")->fetch_assoc()['t'];

/* ================= BANK HEALTH ================= */
$health = "Stable";
if($total_withdraw > $total_deposit){
    $health = "At Risk";
    $health_color = "#ef4444";
}elseif($total_deposit > $total_withdraw){
    $health = "Healthy";
    $health_color = "#10b981";
} else {
    $health_color = "#3b82f6";
}

/* ================= FRAUD DETECTION ================= */
$suspicious = $conn->query("
SELECT COUNT(*) AS t
FROM transactions
WHERE amount > 50000 AND status='approved'
")->fetch_assoc()['t'];

/* ================= TOP USERS ================= */
$top_users = $conn->query("
SELECT full_name,balance
FROM users
ORDER BY balance DESC
LIMIT 5
");

/* ================= RECENT TRANSACTIONS ================= */
$recent = $conn->query("
SELECT t.type,t.amount,t.created_at,u.full_name
FROM transactions t
JOIN users u ON t.user_id=u.id
ORDER BY t.created_at DESC
LIMIT 8
");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Analytics - Admin Panel</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/admin.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        .dashboard-grid {
            display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 20px; margin-bottom: 40px;
        }

        .metric-card {
            background: var(--card-bg); backdrop-filter: blur(14px);
            border: 1px solid var(--glass-border); border-radius: 16px;
            padding: 20px; display: flex; align-items: center; gap: 20px; transition: 0.3s;
        }
        .metric-card:hover { transform: translateY(-5px); box-shadow: 0 10px 30px rgba(0,0,0,0.2); border-color: rgba(37, 99, 235, 0.3); }
        
        .metric-icon {
            width: 60px; height: 60px; border-radius: 12px; display: flex; align-items: center; justify-content: center; font-size: 1.5rem;
            background: rgba(255, 255, 255, 0.05); color: var(--text-muted); border: 1px solid rgba(255, 255, 255, 0.05);
        }
        
        .metric-info h3 { font-size: 0.9rem; color: var(--text-muted); font-weight: 500; text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 5px; }
        .metric-info .val { font-size: 1.6rem; color: white; font-weight: 700; }

        .charts-container {
            display: grid; grid-template-columns: 2fr 1fr; gap: 25px; margin-bottom: 40px;
        }

        .chart-box {
            background: var(--card-bg); backdrop-filter: blur(14px);
            border: 1px solid var(--glass-border); border-radius: 16px; padding: 25px;
        }
        .chart-box h3 { margin-bottom: 20px; font-size: 1.2rem; display: flex; align-items: center; gap: 10px; }

        .tables-container {
            display: grid; grid-template-columns: 1fr 1fr; gap: 25px;
        }

        /* Lists formatting */
        .analytics-list { list-style: none; margin: 0; padding: 0; }
        .analytics-list li {
            background: rgba(255, 255, 255, 0.02); margin-bottom: 10px; padding: 15px; border-radius: 12px; border: 1px solid rgba(255, 255, 255, 0.03);
            display: flex; justify-content: space-between; align-items: center; transition: 0.2s;
        }
        .analytics-list li:hover { background: rgba(255, 255, 255, 0.05); transform: scale(1.02); }
        .analytics-list li .name { font-weight: 500; font-size: 1rem; }
        .analytics-list li .date { font-size: 0.8rem; color: var(--text-muted); display: block; margin-top: 4px; }
        .analytics-list li .amt { font-weight: 600; font-size: 1.1rem; }

        @media(max-width: 1200px) {
            .charts-container { grid-template-columns: 1fr; }
            .tables-container { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>
    <div id="tsparticles" style="position: fixed; top: 0; left: 0; width: 100%; height: 100%; z-index: -1; pointer-events: none;"></div>
<div class="admin-container">

    <div class="sidebar">
        <h3><i class="fa-solid fa-building-columns"></i> <span>Admin Panel</span></h3>
        <p>Welcome, <?php echo $_SESSION['admin_name']; ?></p>

        <a href="admin_dashboard.php"><i class="fa-solid fa-house"></i> <span>Dashboard</span></a>
        <a href="admin_deposits.php"><i class="fa-solid fa-money-bill-transfer"></i> <span>Deposit Requests</span></a>
        <a href="admin_withdrawals.php"><i class="fa-solid fa-money-bill-wave"></i> <span>Withdraw Requests</span></a>
        <a href="admin_loans.php"><i class="fa-solid fa-hand-holding-dollar"></i> <span>Loan Requests</span></a>
        <a href="admin_cards.php"><i class="fa-solid fa-credit-card"></i> <span>Card Requests</span></a>
        <a href="admin_analytics.php" class="active"><i class="fa-solid fa-chart-line"></i> <span>Analytics</span></a>

        <a href="admin_logout.php" class="logout-btn"><i class="fa-solid fa-right-from-bracket"></i> <span>Logout</span></a>
    </div>

    <div class="content">

        <h2 style="margin-bottom: 30px;"><i class="fa-solid fa-database"></i> Bank Analytics Overview</h2>

        <div class="dashboard-grid">
            <div class="metric-card" style="border-right: 4px solid #3b82f6;">
                <div class="metric-icon" style="color: #3b82f6;"><i class="fa-solid fa-building-columns"></i></div>
                <div class="metric-info">
                    <h3>Bank Holding</h3>
                    <div class="val">₹ <?php echo number_format($bank_total, 2); ?></div>
                </div>
            </div>

            <div class="metric-card" style="border-right: 4px solid #10b981;">
                <div class="metric-icon" style="color: #10b981;"><i class="fa-solid fa-users"></i></div>
                <div class="metric-info">
                    <h3>Active Users</h3>
                    <div class="val"><?php echo $active_users; ?> <span style="font-size: 0.9rem; color: var(--text-muted); font-weight: normal;">/ <?php echo $total_users; ?> Total</span></div>
                </div>
            </div>

            <div class="metric-card" style="border-right: 4px solid <?php echo $health_color; ?>;">
                <div class="metric-icon" style="color: <?php echo $health_color; ?>;"><i class="fa-solid fa-heart-pulse"></i></div>
                <div class="metric-info">
                    <h3>Bank Health</h3>
                    <div class="val" style="color: <?php echo $health_color; ?>;"><?php echo $health; ?></div>
                </div>
            </div>

            <div class="metric-card" style="border-right: 4px solid #f59e0b;">
                <div class="metric-icon" style="color: #f59e0b;"><i class="fa-solid fa-triangle-exclamation"></i></div>
                <div class="metric-info">
                    <h3>Suspicious Txns</h3>
                    <div class="val"><?php echo $suspicious; ?></div>
                </div>
            </div>
        </div>

        <div class="charts-container">
            <div class="chart-box">
                <h3><i class="fa-solid fa-chart-simple"></i> Monetary Flow Breakdown</h3>
                <div style="height: 300px; width: 100%;"><canvas id="transactionChart"></canvas></div>
            </div>

            <div class="chart-box">
                <h3><i class="fa-solid fa-chart-pie"></i> User Status Distribution</h3>
                <div style="height: 300px; width: 100%; display: flex; justify-content: center;"><canvas id="userChart"></canvas></div>
            </div>
        </div>

        <div class="tables-container">
            <div class="chart-box">
                <h3><i class="fa-solid fa-ranking-star"></i> Top Customers by Balance</h3>
                <ul class="analytics-list">
                    <?php 
                    $rank = 1;
                    while($u = $top_users->fetch_assoc()){ 
                    ?>
                    <li>
                        <div>
                            <span style="color: var(--text-muted); font-weight: 700; margin-right: 15px;">#<?php echo $rank++; ?></span>
                            <span class="name"><?php echo $u['full_name']; ?></span>
                        </div>
                        <div class="amt" style="color: #6ee7b7;">₹ <?php echo number_format($u['balance'], 2); ?></div>
                    </li>
                    <?php } ?>
                </ul>
            </div>

            <div class="chart-box">
                <h3><i class="fa-solid fa-clock-rotate-left"></i> Recent Activity Log</h3>
                <ul class="analytics-list" style="max-height: 400px; overflow-y: auto;">
                    <?php while($r = $recent->fetch_assoc()){ 
                        $is_credit = in_array($r['type'], ['deposit', 'transfer_in', 'admin_credit', 'loan_repayment']);    
                    ?>
                    <li>
                        <div>
                            <span class="name"><?php echo $r['full_name']; ?></span>
                            <span class="date"><?php echo str_replace('_', ' ', strtoupper($r['type'])); ?> • <?php echo date('d M h:i A', strtotime($r['created_at'])); ?></span>
                        </div>
                        <div class="amt" style="color: <?php echo $is_credit ? '#6ee7b7' : '#fca5a5'; ?>;">
                            <?php echo $is_credit ? '+' : '-'; ?>₹<?php echo number_format($r['amount']); ?>
                        </div>
                    </li>
                    <?php } ?>
                </ul>
            </div>
        </div>

    </div>

</div>

<script>
    Chart.defaults.color = 'rgba(255, 255, 255, 0.7)';
    Chart.defaults.font.family = "'Inter', sans-serif";

    /* TRANSACTION CHART */
    new Chart(document.getElementById('transactionChart'),{
        type:'bar',
        data:{
            labels:['Deposits', 'Withdrawals', 'Transfer Sent', 'Transfer Received', 'Loans Given', 'Loans Repaid'],
            datasets:[{
                label: 'Total Amount (₹)',
                data:[
                    <?php echo $total_deposit;?>,
                    <?php echo $total_withdraw;?>,
                    <?php echo $total_transfer_out;?>,
                    <?php echo $total_transfer_in;?>,
                    <?php echo $total_loans_given;?>,
                    <?php echo $total_loans_repaid;?>
                ],
                backgroundColor:[
                    'rgba(16, 185, 129, 0.8)', // green
                    'rgba(239, 68, 68, 0.8)', // red
                    'rgba(245, 158, 11, 0.8)', // orange
                    'rgba(59, 130, 246, 0.8)', // blue
                    'rgba(168, 85, 247, 0.8)', // purple
                    'rgba(20, 184, 166, 0.8)' // teal
                ],
                borderRadius: 6,
                borderWidth: 0
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { display: false } },
            scales: {
                y: { grid: { color: 'rgba(255,255,255,0.05)' }, beginAtZero: true },
                x: { grid: { display: false } }
            }
        }
    });

    /* USER CHART */
    new Chart(document.getElementById('userChart'),{
        type:'doughnut',
        data:{
            labels:['Active','Blocked','Pending'],
            datasets:[{
                data:[<?php echo $active_users;?>, <?php echo $blocked_users;?>, <?php echo $pending_users;?>],
                backgroundColor:[
                    'rgba(16, 185, 129, 0.8)', // green
                    'rgba(239, 68, 68, 0.8)', // red
                    'rgba(245, 158, 11, 0.8)' // orange
                ],
                borderWidth: 0,
                hoverOffset: 4
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { position: 'bottom', labels: { padding: 20, usePointStyle: true, pointStyle: 'circle' } }
            },
            cutout: '70%'
        }
    });
</script>

    <script src="https://cdn.jsdelivr.net/npm/tsparticles@2.12.0/tsparticles.bundle.min.js"></script>
    <script src="assets/js/particles-config.js"></script>
    <script>initParticles('admin');</script>
</body>
</html>