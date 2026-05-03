<?php
session_start();
include "config/database.php";

if(!isset($_SESSION['admin_id'])){
    header("Location: admin_login.php");
    exit();
}

$result = $conn->query("SELECT * FROM admin_logs ORDER BY id DESC LIMIT 100");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Activity Logs - Admin Panel</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/admin.css">
    <!-- Note: admin.css might be in assets/css/admin.css. In admin_dashboard.php it was assets/css/admin.css -->
    <link rel="stylesheet" href="assets/css/admin.css">
</head>
<body class="admin-body">
    <div id="tsparticles" style="position: fixed; top: 0; left: 0; width: 100%; height: 100%; z-index: -1; pointer-events: none;"></div>
    <div class="admin-container">
        <!-- Sidebar -->
        <div class="sidebar">
            <div class="sidebar-header">
                <i class="fa-solid fa-shield-halved"></i>
                <span>Admin Portal</span>
            </div>
            
            <nav class="sidebar-nav">
                <a href="admin_dashboard.php"><i class="fa-solid fa-gauge"></i> Dashboard</a>
                <a href="admin_analytics.php"><i class="fa-solid fa-chart-line"></i> Analytics</a>
                <a href="admin_transactions.php"><i class="fa-solid fa-list-check"></i> Transactions</a>
                <a href="admin_deposits.php"><i class="fa-solid fa-money-bill-transfer"></i> Deposits</a>
                <a href="admin_withdrawals.php"><i class="fa-solid fa-money-bill-trend-up"></i> Withdrawals</a>
                <a href="admin_loans.php"><i class="fa-solid fa-hand-holding-dollar"></i> Loans</a>
                <a href="admin_cards.php"><i class="fa-solid fa-credit-card"></i> Card Requests</a>
                <a href="admin_logs.php" class="active"><i class="fa-solid fa-clock-rotate-left"></i> Activity Logs</a>
            </nav>

            <a href="admin_logout.php" class="logout-btn" style="text-decoration:none; margin-top: auto; padding: 15px; display: block; color: #ff4d4d;">
                <i class="fa-solid fa-right-from-bracket"></i> Logout
            </a>
        </div>

        <!-- Main Content -->
        <div class="main-content">
            <div class="top-bar">
                <div>
                    <h1 class="page-title">Activity Logs</h1>
                    <p style="color: #64748b; font-size: 0.9rem;">Audit trail of all administrative actions.</p>
                </div>
            </div>

            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th>Log ID</th>
                            <th>Admin ID</th>
                            <th>Target Info</th>
                            <th>Action Performed</th>
                            <th>Timestamp</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while($row = $result->fetch_assoc()){ ?>
                        <tr>
                            <td style="font-family: monospace; color: #00c3ff;">#<?php echo $row['id']; ?></td>
                            <td>
                                <div style="display: flex; align-items: center; gap: 8px;">
                                    <i class="fa-solid fa-user-shield" style="opacity: 0.6;"></i>
                                    <span>ID: <?php echo $row['admin_id']; ?></span>
                                </div>
                            </td>
                            <td>
                                <span style="font-size: 0.85rem; color: #cbd5e1;"><?php echo $row['target'] ?? 'N/A'; ?></span>
                            </td>
                            <td>
                                <div style="padding: 6px 12px; background: rgba(255,255,255,0.05); border-radius: 6px; font-size: 0.85rem;">
                                    <?php echo $row['action']; ?>
                                </div>
                            </td>
                            <td style="font-size: 0.85rem; color: #94a3b8;">
                                <i class="fa-regular fa-clock" style="margin-right: 4px;"></i>
                                <?php echo date('d M Y, H:i', strtotime($row['created_at'])); ?>
                            </td>
                        </tr>
                        <?php } ?>
                        <?php if($result->num_rows == 0){ ?>
                        <tr>
                            <td colspan="5" style="text-align: center; padding: 40px; color: #64748b;">No logs recorded yet.</td>
                        </tr>
                        <?php } ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/tsparticles@2.12.0/tsparticles.bundle.min.js"></script>
    <script src="assets/js/particles-config.js"></script>
    <script>initParticles('admin');</script>
</body>
</html>
