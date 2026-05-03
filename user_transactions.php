<?php
session_start();
include "config/database.php";

if(!isset($_SESSION['user_id'])){
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

$result = $conn->query("
    SELECT * FROM transactions 
    WHERE user_id=$user_id 
    ORDER BY id DESC
");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Transaction History - NB Secure Bank</title>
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
            <a href="user_dashboard.php"><i class="fa-solid fa-house"></i> <span>Dashboard</span></a>
            <a href="transfer.php"><i class="fa-solid fa-paper-plane"></i> <span>Transfer Money</span></a>
            <a href="deposit.php"><i class="fa-solid fa-piggy-bank"></i> <span>Deposit Funds</span></a>
            <a href="withdraw.php"><i class="fa-solid fa-money-bill-wave"></i> <span>Withdraw Funds</span></a>
            <a href="user_transactions.php" class="active"><i class="fa-solid fa-list-ul"></i> <span>Transactions</span></a>
            <a href="loan_apply.php"><i class="fa-solid fa-hand-holding-dollar"></i> <span>Apply for Loan</span></a>
            <a href="card_apply.php"><i class="fa-solid fa-credit-card"></i> <span>Card Services</span></a>
            <a href="profile.php"><i class="fa-solid fa-user-gear"></i> <span>My Profile</span></a>
        </div>

        <a href="logout.php" class="sidebar-nav logout-btn" style="text-decoration: none;"><i class="fa-solid fa-right-from-bracket"></i> <span>Logout</span></a>
    </div>

    <!-- Main Content -->
    <div class="content">

        <div class="top-bar">
            <div class="welcome-msg">
                <h2>Transaction History</h2>
                <p>Complete record of all your financial activities.</p>
            </div>
            <div class="user-status">
                <a href="generate_statement.php" class="status-badge" style="background: var(--primary); color: white; text-decoration: none;"><i class="fa-solid fa-download"></i> Download Statement</a>
            </div>
        </div>

        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>Date & Time</th>
                        <th>Type</th>
                        <th>Status</th>
                        <th>Amount</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    if($result->num_rows > 0) {
                        while($row = $result->fetch_assoc()){ 
                            $type = $row['type'];
                    ?>
                    <tr>
                        <td style="color: var(--text-muted); font-size: 0.9rem;"><?php echo date('d M Y, h:i A', strtotime($row['created_at'])); ?></td>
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
                                <span><?php echo ucfirst(str_replace('_', ' ', $type)); ?></span>
                            </div>
                        </td>
                        <td>
                            <span class="status-label 
                                <?php 
                                    if($row['status'] == 'approved') echo 'status-approved';
                                    elseif($row['status'] == 'pending') echo 'status-pending';
                                    else echo 'status-rejected';
                                ?>">
                                <?php echo ucfirst($row['status']); ?>
                            </span>
                        </td>
                        <td>
                            <?php
                            $amt = floatval($row['amount']);
                            $is_negative = in_array($type, ['withdraw','transfer_out','admin_debit','loan_penalty','loan_repayment']);
                            echo '<span class="'.($is_negative ? 'amt-negative' : 'amt-positive').'" style="font-size: 1rem;">';
                            echo ($is_negative ? '- ' : '+ ').'₹ '.number_format(abs($amt), 2);
                            echo '</span>';
                            ?>
                        </td>
                    </tr>
                    <?php 
                        } 
                    } else {
                        echo "<tr><td colspan='4' style='text-align: center; padding: 60px; color: var(--text-muted);'>No transactions found.</td></tr>";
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
