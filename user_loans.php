<?php
session_start();
include "config/database.php";

if(!isset($_SESSION['user_id'])){
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

/* FETCH USER CREDIT SCORE (RECALCULATED) */
include "includes/balance.php";
$user_data = $conn->query("SELECT * FROM users WHERE id=$user_id")->fetch_assoc();

/* FETCH TRANSACTIONS FOR SCORE */
$deposits = $conn->query("SELECT COALESCE(SUM(amount),0) as total FROM transactions WHERE user_id=$user_id AND type='deposit' AND status='approved'")->fetch_assoc()['total'];
$withdrawals = $conn->query("SELECT COALESCE(SUM(ABS(amount)),0) as total FROM transactions WHERE user_id=$user_id AND type='withdraw' AND status='approved'")->fetch_assoc()['total'];
$loan_repayments = $conn->query("SELECT COALESCE(SUM(ABS(amount)),0) as total FROM transactions WHERE user_id=$user_id AND type='loan_repayment' AND status='approved'")->fetch_assoc()['total'];

$credit_score = 600;
$credit_score += min($deposits / 1000, 100);
$credit_score += min($loan_repayments / 500, 150);
$credit_score -= min($withdrawals / 2000, 50);

if($credit_score > 850) $credit_score = 850;
if($credit_score < 300) $credit_score = 300;


/* FETCH LOANS */
$loans = $conn->query("
    SELECT * FROM loans 
    WHERE user_id=$user_id 
    ORDER BY created_at DESC
");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Loans - NB Secure Bank</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/user.css">
    <style>
        .loan-list {
            display: grid;
            gap: 25px;
        }
        .loan-item {
            background: var(--card-bg);
            border: 1px solid var(--glass-border);
            border-radius: 20px;
            padding: 30px;
            backdrop-filter: blur(10px);
        }
        .loan-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 25px;
            padding-bottom: 20px;
            border-bottom: 1px solid var(--glass-border);
        }
        .loan-title h3 { font-size: 1.4rem; margin-bottom: 5px; color: var(--secondary); }
        .loan-stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 20px;
            margin-bottom: 25px;
        }
        .stat-box label { display: block; font-size: 0.75rem; color: var(--text-muted); text-transform: uppercase; margin-bottom: 5px; }
        .stat-box span { font-size: 1.1rem; font-weight: 600; color: white; }
        
        .emi-timeline {
            display: flex;
            gap: 5px;
            flex-wrap: wrap;
            margin-top: 15px;
        }
        .timeline-dot {
            width: 25px;
            height: 25px;
            border-radius: 6px;
            font-size: 0.6rem;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
        }
        .dot-paid { background: var(--secondary); color: white; }
        .dot-pending { background: rgba(255,255,255,0.05); color: var(--text-muted); }
        
        .loan-footer {
            display: flex;
            gap: 15px;
            margin-top: 25px;
        }
        .loan-footer form { display: inline; flex: 1; }
        .action-mini {
            padding: 10px;
            border-radius: 10px;
            border: 1px solid var(--primary);
            background: rgba(37, 99, 235, 0.1);
            color: white;
            cursor: pointer;
            width: 100%;
            font-size: 0.85rem;
            font-weight: 600;
            transition: 0.3s;
        }
        .action-mini:hover { background: var(--primary); }
    </style>
</head>
<body>
    <div id="tsparticles" style="position: fixed; top: 0; left: 0; width: 100%; height: 100%; z-index: -1; pointer-events: none;"></div>
<div class="dashboard-container">

    <!-- Sidebar -->
    <div class="sidebar">
        <h3><i class="fa-solid fa-building-columns"></i> <span>NB Secure</span></h3>
        
        <div class="sidebar-nav">
            <a href="user_dashboard.php"><i class="fa-solid fa-house"></i> <span>Dashboard</span></a>
            <a href="transfer.php"><i class="fa-solid fa-paper-plane"></i> <span>Transfer Money</span></a>
            <a href="deposit.php"><i class="fa-solid fa-piggy-bank"></i> <span>Deposit Funds</span></a>
            <a href="withdraw.php"><i class="fa-solid fa-money-bill-wave"></i> <span>Withdraw Funds</span></a>
            <a href="user_transactions.php"><i class="fa-solid fa-list-ul"></i> <span>Transactions</span></a>
            <a href="loan_apply.php"><i class="fa-solid fa-hand-holding-dollar"></i> <span>Apply for Loan</span></a>
            <a href="card_apply.php"><i class="fa-solid fa-credit-card"></i> <span>Card Services</span></a>
            <a href="user_loans.php" class="active"><i class="fa-solid fa-handshake-angle"></i> <span>My Loans</span></a>
        </div>

        <a href="logout.php" class="sidebar-nav logout-btn" style="text-decoration: none;"><i class="fa-solid fa-right-from-bracket"></i> <span>Logout</span></a>
    </div>

    <!-- Main Content -->
    <div class="content">

        <div class="top-bar">
            <div class="welcome-msg">
                <h2>My Active Loans</h2>
                <p>Track your credit performance and repayment schedule.</p>
            </div>
            <div class="user-status">
                <p style="font-size: 0.9rem; color: var(--text-muted);">Credit Score: <strong style="color: var(--secondary);"><?php echo round($credit_score); ?></strong></p>
            </div>
        </div>

        <div class="loan-list">
            <?php 
            if($loans->num_rows > 0) {
                while($loan = $loans->fetch_assoc()){ 
                    $percent = ($loan['total_months'] > 0) ? ($loan['paid_months'] / $loan['total_months']) * 100 : 0;
            ?>
            <div class="loan-item">
                <div class="loan-header">
                    <div class="loan-title">
                        <h3><?php echo $loan['loan_type']; ?> Loan</h3>
                        <p style="font-size: 0.85rem; color: var(--text-muted);"><i class="fa-solid fa-calendar"></i> Disbursed: <?php echo date('d M Y', strtotime($loan['created_at'])); ?></p>
                    </div>
                    <span class="status-label 
                        <?php 
                            if($loan['status'] == 'approved') echo 'status-approved';
                            elseif($loan['status'] == 'pending') echo 'status-pending';
                            elseif($loan['status'] == 'completed') echo 'status-approved';
                            else echo 'status-rejected';
                        ?>">
                        <?php echo strtoupper($loan['status']); ?>
                    </span>
                </div>

                <div class="loan-stats">
                    <div class="stat-box">
                        <label>Original Amount</label>
                        <span>₹ <?php echo number_format($loan['amount'], 2); ?></span>
                    </div>
                    <div class="stat-box">
                        <label>Monthly EMI</label>
                        <span>₹ <?php echo number_format($loan['emi_amount'], 2); ?></span>
                    </div>
                    <div class="stat-box">
                        <label>Remaining</label>
                        <span style="color: var(--danger);">₹ <?php echo number_format($loan['remaining_amount'], 2); ?></span>
                    </div>
                    <div class="stat-box">
                        <label>Next Due</label>
                        <span><?php echo ($loan['status'] == 'approved') ? date('d M Y', strtotime($loan['next_emi_date'])) : 'N/A'; ?></span>
                    </div>
                </div>

                <div class="progress-track" style="height: 10px;">
                    <div class="progress-fill" style="width: <?php echo $percent; ?>%"></div>
                </div>
                <div style="display: flex; justify-content: space-between; margin-top: 8px; font-size: 0.8rem; color: var(--text-muted);">
                    <span>Repayment Progress</span>
                    <span><?php echo $loan['paid_months']; ?> / <?php echo $loan['total_months']; ?> Months</span>
                </div>

                <div class="emi-timeline">
                    <?php 
                    for($i=1; $i<=$loan['total_months']; $i++){
                        $dotClass = ($i <= $loan['paid_months']) ? 'dot-paid' : 'dot-pending';
                        echo "<div class='timeline-dot $dotClass'>$i</div>";
                    }
                    ?>
                </div>

                <div class="loan-footer">
                    <?php if($loan['status'] == 'approved'){ ?>
                        <form action="send_emi_otp.php" method="POST">
                            <input type="hidden" name="loan_id" value="<?php echo $loan['id']; ?>">
                            <button class="action-mini"><i class="fa-solid fa-wallet"></i> Pay EMI</button>
                        </form>
                        <form action="send_close_otp.php" method="POST">
                            <input type="hidden" name="loan_id" value="<?php echo $loan['id']; ?>">
                            <button class="action-mini" style="border-color: #64748b; background: rgba(100, 116, 139, 0.1);"><i class="fa-solid fa-circle-xmark"></i> Foreclose Loan</button>
                        </form>
                    <?php } elseif($loan['status'] == 'completed') { ?>
                        <a href="loan_statement.php?id=<?php echo $loan['id']; ?>" class="action-mini" style="text-align: center; text-decoration: none;"><i class="fa-solid fa-file-pdf"></i> Download Completion Certificate</a>
                    <?php } ?>
                </div>
            </div>
            <?php 
                } 
            } else {
                echo "<div class='widget' style='text-align:center; padding: 60px;'><i class='fa-solid fa-box-open' style='font-size: 3rem; color: var(--text-muted); margin-bottom: 20px;'></i><br><p style='color: var(--text-muted);'>You don't have any loan accounts yet.</p><br><a href='loan_apply.php' class='view-all'>Apply for a Loan Now</a></div>";
            }
            ?>
        </div>

    </div>

</div>

    <script src="https://cdn.jsdelivr.net/npm/tsparticles@2.12.0/tsparticles.bundle.min.js"></script>
    <script src="assets/js/particles-config.js"></script>
    <script>initParticles('user');</script>
</body>
</html>