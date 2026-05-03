<?php
session_start();
include "config/database.php";

if(!isset($_SESSION['user_id'])){
    header("Location: login.php");
    exit();
}

$user_id = intval($_SESSION['user_id']);

$user = $conn->query("SELECT * FROM users WHERE id=$user_id")->fetch_assoc();

/* ===============================
   RECENT TRANSACTIONS (ONLY APPROVED)
================================= */
$transactions = $conn->query("
    SELECT * FROM transactions 
    WHERE user_id=$user_id 
    AND status='approved'
    ORDER BY id DESC 
    LIMIT 5
");


/* ===============================
   REAL BALANCE (LEDGER SYSTEM)
================================= */
function getUserBalance($conn, $uid){

$sql = "
SELECT COALESCE(SUM(
CASE
WHEN type IN ('deposit','transfer_in','loan_credit','admin_credit')
THEN amount

WHEN type IN ('withdraw','transfer_out','admin_debit','loan_penalty','loan_repayment')
THEN -amount

ELSE 0
END
),0) AS balance
FROM transactions
WHERE user_id = $uid
AND status = 'approved'
";

$q = $conn->query($sql);

if(!$q){
return 0;
}

$row = $q->fetch_assoc();
return floatval($row['balance']);
}

$current_balance = getUserBalance($conn, $user_id);


/* TOTAL DEPOSITS */
$deposits = $conn->query("
SELECT COALESCE(SUM(amount),0) as total
FROM transactions
WHERE user_id=$user_id
AND type='deposit'
AND status='approved'
")->fetch_assoc()['total'];

/* TOTAL WITHDRAWALS */
$withdrawals = $conn->query("
SELECT COALESCE(SUM(ABS(amount)),0) as total
FROM transactions
WHERE user_id=$user_id
AND type='withdraw'
AND status='approved'
")->fetch_assoc()['total'];

/* LOAN REPAYMENTS */
$loan_repayments = $conn->query("
SELECT COALESCE(SUM(ABS(amount)),0) as total
FROM transactions
WHERE user_id=$user_id
AND type='loan_repayment'
AND status='approved'
")->fetch_assoc()['total'];

/* SIMPLE CREDIT SCORE CALCULATION */
$credit_score = 600;
$credit_score += min($deposits / 1000, 100);
$credit_score += min($loan_repayments / 500, 150);
$credit_score -= min($withdrawals / 2000, 50);

if($credit_score > 850) $credit_score = 850;
if($credit_score < 300) $credit_score = 300;

/* FETCH APPROVED CARDS */
$cards = $conn->query("
    SELECT * FROM cards 
    WHERE user_id=$user_id 
    AND status='approved'
");

/* FETCH APPROVED LOANS */
$active_loans = $conn->query("
    SELECT * FROM loans 
    WHERE user_id=$user_id 
    AND status='approved'
");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Customer Dashboard - NB Secure Bank</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/user.css">
</head>
<body>
    <div id="tsparticles" style="position: fixed; top: 0; left: 0; width: 100%; height: 100%; z-index: -1; pointer-events: none;"></div>
<div class="dashboard-container">

    <!-- Sidebar -->
    <div class="sidebar">
        <h3><i class="fa-solid fa-building-columns"></i> <span>NB Secure</span></h3>
        
        <div class="sidebar-nav">
            <a href="user_dashboard.php" class="active"><i class="fa-solid fa-house"></i> <span>Dashboard</span></a>
            <a href="transfer.php"><i class="fa-solid fa-paper-plane"></i> <span>Transfer Money</span></a>
            <a href="deposit.php"><i class="fa-solid fa-piggy-bank"></i> <span>Deposit Funds</span></a>
            <a href="withdraw.php"><i class="fa-solid fa-money-bill-wave"></i> <span>Withdraw Funds</span></a>
            <a href="user_transactions.php"><i class="fa-solid fa-list-ul"></i> <span>Transactions</span></a>
            <a href="loan_apply.php"><i class="fa-solid fa-hand-holding-dollar"></i> <span>Apply for Loan</span></a>
            <a href="card_apply.php"><i class="fa-solid fa-credit-card"></i> <span>Card Services</span></a>
            <a href="profile.php"><i class="fa-solid fa-user-gear"></i> <span>My Profile</span></a>
        </div>

        <a href="logout.php" class="logout-btn" style="text-decoration: none;"><i class="fa-solid fa-right-from-bracket"></i> <span>Logout</span></a>
    </div>

    <!-- Main Content -->
    <div class="content">

        <div class="top-bar">
            <div class="welcome-msg">
                <h2>Welcome back, <?php echo explode(' ', $user['full_name'])[0]; ?>!</h2>
                <p>Monitor your wealth and manage transactions securely.</p>
            </div>
            <div class="user-status">
                <span class="status-badge active"><?php echo $user['account_status']; ?></span>
                <p style="font-size: 0.9rem; color: var(--text-muted);">Account: <strong><?php echo $user['account_number']; ?></strong></p>
            </div>
        </div>

        <div class="dashboard-grid">
            
            <!-- Balance Widget -->
            <div class="widget">
                <p class="widget-title">Available Balance</p>
                <div class="balance-value">₹ <?php echo number_format($current_balance, 2); ?></div>
                <p style="color: var(--text-muted); font-size: 0.9rem;"><?php echo $user['account_type']; ?> Account</p>
            </div>

            <!-- Credit Score Widget -->
            <div class="widget">
                <p class="widget-title">Your Credit Health</p>
                <div class="score-container">
                    <div class="score-value"><?php echo round($credit_score); ?></div>
                    <div class="progress-track">
                        <div class="progress-fill" style="width: <?php echo (($credit_score - 300) / 550) * 100; ?>%"></div>
                    </div>
                    <p class="score-info">Status: <span class="score-status">
                        <?php
                        if($credit_score >= 750) echo "Excellent";
                        elseif($credit_score >= 650) echo "Good";
                        elseif($credit_score >= 550) echo "Average";
                        else echo "Fair";
                        ?>
                    </span></p>
                </div>
            </div>

            <!-- Quick Actions -->
            <div class="widget">
                <p class="widget-title">Quick Actions</p>
                <div class="quick-actions">
                    <a href="transfer.php" class="action-card">
                        <i class="fa-solid fa-paper-plane"></i>
                        <span>Transfer</span>
                    </a>
                    <a href="deposit.php" class="action-card">
                        <i class="fa-solid fa-plus-circle"></i>
                        <span>Deposit</span>
                    </a>
                    <a href="withdraw.php" class="action-card">
                        <i class="fa-solid fa-minus-circle"></i>
                        <span>Withdraw</span>
                    </a>
                    <a href="generate_statement.php" class="action-card">
                        <i class="fa-solid fa-file-pdf"></i>
                        <span>Statement</span>
                    </a>
                </div>
            </div>

        </div>

        <!-- My Cards Section -->
        <div class="table-container mb-4" style="margin-bottom: 30px;">
            <div class="table-header">
                <h3>My Virtual Cards</h3>
                <a href="user_cards.php" class="view-all">Manage Cards <i class="fa-solid fa-arrow-right"></i></a>
            </div>
            <div class="dashboard-cards-slider">
                <?php 
                if($cards->num_rows > 0) {
                    while($card = $cards->fetch_assoc()){ 
                ?>
                <div class="mini-card <?php echo ($card['card_type'] == 'credit') ? 'master' : 'visa'; ?>">
                    <div class="mini-card-top">
                        <i class="fa-solid fa-wifi" style="transform: rotate(90deg); font-size: 0.8rem; opacity: 0.6;"></i>
                        <i class="fa-brands <?php echo ($card['card_type'] == 'credit') ? 'fa-cc-mastercard' : 'fa-cc-visa'; ?>" style="font-size: 1.5rem;"></i>
                    </div>
                    <div class="mini-card-number">•••• •••• •••• <?php echo substr($card['card_number'], -4); ?></div>
                    <div class="mini-card-footer">
                        <span><?php echo strtoupper($_SESSION['user_name']); ?></span>
                        <span><?php echo $card['expiry_date']; ?></span>
                    </div>
                </div>
                <?php 
                    } 
                } else {
                    echo "<div style='text-align: center; width: 100%; padding: 20px; color: var(--text-muted); border: 1px dashed var(--glass-border); border-radius: 12px;'>No active cards found. <a href='card_apply.php' style='color: var(--secondary); text-decoration: none;'>Apply Now</a></div>";
                }
                ?>
            </div>
        </div>

        <!-- My Loans Section -->
        <div class="table-container mb-4" style="margin-bottom: 30px;">
            <div class="table-header">
                <h3>My Active Loans</h3>
                <a href="user_loans.php" class="view-all">View Loan Accounts <i class="fa-solid fa-arrow-right"></i></a>
            </div>
            <div class="dashboard-loans-list">
                <?php 
                if($active_loans->num_rows > 0) {
                    while($loan = $active_loans->fetch_assoc()){ 
                        $percent = ($loan['total_months'] > 0) ? ($loan['paid_months'] / $loan['total_months']) * 100 : 0;
                ?>
                <div class="compact-loan-item">
                    <div class="loan-info-main">
                        <div>
                            <p class="loan-type-label"><?php echo $loan['loan_type']; ?> Loan</p>
                            <p class="loan-id-label">#LN-<?php echo $loan['id']; ?></p>
                        </div>
                        <div style="text-align: right;">
                            <p class="loan-amount-label">₹ <?php echo number_format($loan['remaining_amount'], 2); ?></p>
                            <p class="loan-status-label">Remaining</p>
                        </div>
                    </div>
                    <div class="loan-progress-mini">
                        <div class="progress-track" style="height: 6px; margin-bottom: 5px;">
                            <div class="progress-fill" style="width: <?php echo $percent; ?>%"></div>
                        </div>
                        <div style="display: flex; justify-content: space-between; font-size: 0.7rem; color: var(--text-muted);">
                            <span>Progress: <?php echo round($percent); ?>%</span>
                            <span>Due: <?php echo date('d M', strtotime($loan['next_emi_date'])); ?></span>
                        </div>
                    </div>
                </div>
                <?php 
                    } 
                } else {
                    echo "<div style='text-align: center; width: 100%; padding: 20px; color: var(--text-muted); border: 1px dashed var(--glass-border); border-radius: 12px;'>No active loans found. <a href='loan_apply.php' style='color: var(--secondary); text-decoration: none;'>Explore Loans</a></div>";
                }
                ?>
            </div>
        </div>

        <!-- Recent Transactions -->
        <div class="table-container">
            <div class="table-header">
                <h3>Recent Transactions</h3>
                <a href="user_transactions.php" class="view-all">View All Activity <i class="fa-solid fa-arrow-right"></i></a>
            </div>
            <table>
                <thead>
                    <tr>
                        <th>Date & Time</th>
                        <th>Transaction Details</th>
                        <th>Status</th>
                        <th>Amount</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    if($transactions->num_rows > 0) {
                        while($row = $transactions->fetch_assoc()){ 
                            $type = $row['type'];
                    ?>
                    <tr>
                        <td style="color: var(--text-muted); font-size: 0.85rem;"><?php echo date('d M Y, h:i A', strtotime($row['created_at'])); ?></td>
                        <td>
                            <div class="tx-type 
                                <?php 
                                    if($type == 'deposit' || $type == 'admin_credit') echo 'type-deposit';
                                    elseif($type == 'withdraw' || $type == 'admin_debit') echo 'type-withdraw';
                                    elseif($type == 'transfer_out') echo 'type-sent';
                                    elseif($type == 'transfer_in') echo 'type-received';
                                    else echo 'type-sent';
                                ?>">
                                <i class="fa-solid 
                                    <?php 
                                        if($type == 'deposit') echo 'fa-piggy-bank';
                                        elseif($type == 'withdraw') echo 'fa-money-bill-wave';
                                        elseif($type == 'transfer_out') echo 'fa-arrow-up-right-from-square';
                                        elseif($type == 'transfer_in') echo 'fa-arrow-down-long';
                                        else echo 'fa-circle-dollar-to-slot';
                                    ?>"></i>
                                <span>
                                    <?php 
                                        if($type == 'transfer_out') echo "Sent to a/c";
                                        elseif($type == 'transfer_in') echo "Received";
                                        elseif($type == 'loan_credit') echo "Loan Disbursed";
                                        else echo ucfirst(str_replace('_', ' ', $type));
                                    ?>
                                </span>
                            </div>
                        </td>
                        <td><span class="status-label status-approved"><?php echo ucfirst($row['status']); ?></span></td>
                        <td>
                            <?php
                            $amt = floatval($row['amount']);
                            $is_negative = in_array($type, ['withdraw','transfer_out','admin_debit','loan_penalty','loan_repayment']);
                            echo '<span class="'.($is_negative ? 'amt-negative' : 'amt-positive').'">';
                            echo ($is_negative ? '- ' : '+ ').'₹ '.number_format(abs($amt), 2);
                            echo '</span>';
                            ?>
                        </td>
                    </tr>
                    <?php 
                        } 
                    } else {
                        echo "<tr><td colspan='4' style='text-align: center; padding: 40px; color: var(--text-muted);'>No transactions found yet.</td></tr>";
                    }
                    ?>
                </tbody>
            </table>
        </div>

    </div>

</div>

    <script src="https://cdn.jsdelivr.net/npm/tsparticles@2.12.0/tsparticles.bundle.min.js"></script>
    <script src="assets/js/particles-config.js"></script>
    <script>initParticles('user');</script>
</body>
</html>
