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

$user = $conn->query("
SELECT id,full_name,email,account_status,transaction_pin
FROM users
WHERE id=$user_id
")->fetch_assoc();

if(!$user){
    header("Location: logout.php");
    exit();
}

if($user['account_status']!='active'){
    die("Your account is not active.");
}

$current_balance = getUserBalance($conn,$user_id);

/* ===============================
   HANDLE WITHDRAW REQUEST
================================= */

if(isset($_POST['withdraw'])){

    $amount = floatval($_POST['amount']);
    $pin = $_POST['transaction_pin'];

    $current_balance = getUserBalance($conn,$user_id);

    /* DAILY LIMIT ₹50,000 */
    $limit = 50000;

    $today = $conn->query("
    SELECT SUM(amount) AS total
    FROM transactions
    WHERE user_id=$user_id
    AND type='withdraw'
    AND DATE(created_at)=CURDATE()
    AND status IN ('pending','approved')
    ")->fetch_assoc();

    $today_total = $today['total'] ? $today['total'] : 0;


    if(!password_verify($pin,$user['transaction_pin'])){
        echo "<script>alert('Invalid Transaction PIN');</script>";
    }
    elseif($amount <= 0){
        echo "<script>alert('Invalid Amount');</script>";
    }
    elseif($amount > $current_balance){
        echo "<script>alert('Insufficient Balance');</script>";
    }
    elseif(($today_total + $amount) > $limit){
        echo "<script>alert('Daily withdrawal limit ₹50,000 exceeded');</script>";
    }
    else{
        /* GENERATE OTP */
        $otp = rand(100000,999999);
        $_SESSION['withdraw_otp']=$otp;
        $_SESSION['withdraw_amount']=$amount;

        /* EMAIL OTP */
        $content="
        <p>Dear <b>{$user['full_name']}</b>,</p>
        <p>Your OTP for withdrawal of <b>₹".number_format($amount,2)."</b> is:</p>
        <h2 style='letter-spacing: 10px; color: #2563eb; text-align:center;'>$otp</h2>
        <p>This OTP is required to confirm your withdrawal request.</p>
        ";

        $message = bankEmailTemplate(
            "Withdraw OTP Verification",
            $content
        );

        sendMail(
            $user['email'],
            "Withdraw OTP - NB Secure Bank",
            $message
        );

        header("Location: verify_withdraw_otp.php");
        exit();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Withdraw Funds - NB Secure Bank</title>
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
            <a href="withdraw.php" class="active"><i class="fa-solid fa-money-bill-wave"></i> <span>Withdraw Funds</span></a>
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
                <h2>Secure Withdrawal</h2>
                <p>Withdraw your funds securely with OTP verification.</p>
            </div>
            <div class="user-status">
                <p style="font-size: 0.9rem; color: var(--text-muted);">Available: <strong style="color: white;">₹ <?php echo number_format($current_balance, 2); ?></strong></p>
            </div>
        </div>

        <div class="form-box">
            <form method="POST">
                
                <div class="input-field">
                    <label>Withdrawal Amount (₹)</label>
                    <input type="number" step="0.01" name="amount" placeholder="0.00" required>
                    <small style="color: var(--text-muted); font-size: 0.75rem;">Daily limit: ₹50,000</small>
                </div>

                <div class="input-field">
                    <label>Transaction PIN</label>
                    <input type="password" name="transaction_pin" placeholder="••••" required>
                </div>

                <button type="submit" name="withdraw" class="submit-btn"><i class="fa-solid fa-shield-halved"></i> Get Verification OTP</button>
            </form>
            
            <p style="margin-top: 25px; text-align: center; font-size: 0.85rem; color: var(--text-muted);">
                <i class="fa-solid fa-lock"></i> We will send a 6-digit OTP to your registered email for authentication.
            </p>
        </div>

    </div>

</div>

    <script src="https://cdn.jsdelivr.net/npm/tsparticles@2.12.0/tsparticles.bundle.min.js"></script>
    <script src="assets/js/particles-config.js"></script>
    <script>initParticles('user');</script>
</body>
</html>