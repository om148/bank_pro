<?php
session_start();
include "config/database.php";
include "includes/send_mail.php";
include "includes/email_template.php";
require_once "includes/balance.php";

if(!isset($_SESSION['user_id'])){
    header("Location: login.php");
    exit();
}

$user_id = intval($_SESSION['user_id']);

/* FETCH USER */
$user = $conn->query("
    SELECT full_name,email,account_status 
    FROM users 
    WHERE id=$user_id
")->fetch_assoc();

if($user['account_status'] != 'active'){
    die("Your account is not active.");
}

/* REAL BALANCE FROM LEDGER */
$current_balance = getUserBalance($conn, $user_id);


if(isset($_POST['deposit'])){

    $amount = floatval($_POST['amount']);

    if($amount <= 0){
        echo "<script>alert('Invalid Amount');</script>";
    } 
    else {

        /* INSERT PENDING DEPOSIT */
        $conn->query("
            INSERT INTO transactions (user_id,type,amount,status) 
            VALUES ($user_id,'deposit',$amount,'pending')
        ");

        /* EMAIL USING PRO TEMPLATE */
        $content = "
        <p>Dear <b>{$user['full_name']}</b>,</p>
        <p>Your deposit request of <b>₹".number_format($amount,2)."</b> has been submitted successfully.</p>
        <p>Status: <b>Pending Approval</b></p>
        <p>Once approved by the bank, the amount will reflect in your account.</p>
        ";

        $message = bankEmailTemplate(
            "Deposit Request Submitted",
            $content
        );

        sendMail(
            $user['email'],
            "Deposit Request Submitted - NB Secure Bank",
            $message
        );


        echo "<script>
                alert('Deposit Request Submitted. Wait For Admin Approval');
                window.location='user_dashboard.php';
              </script>";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Deposit Money - NB Secure Bank</title>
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
            <a href="deposit.php" class="active"><i class="fa-solid fa-piggy-bank"></i> <span>Deposit Funds</span></a>
            <a href="withdraw.php"><i class="fa-solid fa-money-bill-wave"></i> <span>Withdraw Funds</span></a>
            <a href="user_transactions.php"><i class="fa-solid fa-list-ul"></i> <span>Transactions</span></a>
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
                <h2>Deposit Assets</h2>
                <p>Submit a request to add funds to your secure vault.</p>
            </div>
            <div class="user-status">
                <p style="font-size: 0.9rem; color: var(--text-muted);">Current Balance: <strong style="color: white;">₹ <?php echo number_format($current_balance, 2); ?></strong></p>
            </div>
        </div>

        <div class="form-box">
            <form method="POST">
                
                <div class="input-field">
                    <label>Investment Amount (₹)</label>
                    <input type="number" step="0.01" name="amount" placeholder="0.00" required>
                </div>

                <button type="submit" name="deposit" class="submit-btn"><i class="fa-solid fa-piggy-bank"></i> Submit Deposit Request</button>
            </form>
            
            <p style="margin-top: 25px; text-align: center; font-size: 0.85rem; color: var(--text-muted); line-height: 1.6;">
                <i class="fa-solid fa-shield-check" style="color: var(--success);"></i> Secure Transaction Processing<br>
                All deposit requests undergo manual verification by our compliance team within 24 hours.
            </p>
        </div>

    </div>

</div>

    <script src="https://cdn.jsdelivr.net/npm/tsparticles@2.12.0/tsparticles.bundle.min.js"></script>
    <script src="assets/js/particles-config.js"></script>
    <script>initParticles('user');</script>
</body>
</html>
