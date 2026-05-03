<?php
session_start();
include "config/database.php";
include "includes/send_mail.php";
include "includes/balance.php";
include "includes/email_template.php";

if(!isset($_SESSION['user_id'])){
    header("Location: login.php");
    exit();
}

$user_id = intval($_SESSION['user_id']);

/* FETCH USER */
$user = $conn->query("
    SELECT id, full_name, email, account_number, transaction_pin 
    FROM users 
    WHERE id=$user_id
")->fetch_assoc();

if(!$user){
    header("Location: logout.php");
    exit();
}


/* ===============================
   HANDLE TRANSFER
================================= */
if(isset($_POST['transfer'])){

    $receiver_account = trim($_POST['account_number']);
    $amount = floatval($_POST['amount']);
    $entered_pin = $_POST['transaction_pin'];

    $current_balance = getUserBalance($conn, $user_id);

    if($amount <= 0){
        echo "<script>alert('Invalid Amount');</script>";
    }
    elseif($amount > $current_balance){
        echo "<script>alert('Insufficient Balance');</script>";
    }
    elseif(!password_verify($entered_pin, $user['transaction_pin'])){
        echo "<script>alert('Invalid Transaction PIN');</script>";
    }
    else{

        $receiver = $conn->query("
            SELECT id, full_name, email 
            FROM users 
            WHERE account_number='$receiver_account'
        ")->fetch_assoc();

        if(!$receiver){
            echo "<script>alert('Receiver Account Not Found');</script>";
        }
        elseif($receiver['id'] == $user_id){
            echo "<script>alert('Cannot transfer to your own account');</script>";
        }
        else{

            $conn->begin_transaction();

            try{

                /* Sender debit */
                $conn->query("
                    INSERT INTO transactions (user_id,type,amount,status)
                    VALUES ($user_id,'transfer_out',$amount,'approved')
                ");

                /* Receiver credit */
                $conn->query("
                    INSERT INTO transactions (user_id,type,amount,status)
                    VALUES ({$receiver['id']},'transfer_in',$amount,'approved')
                ");

                $conn->commit();


                /* EMAIL SENDER */
                $content1 = "
                <p>Dear <b>{$user['full_name']}</b>,</p>
                <p>Your transfer of <b>₹".number_format($amount,2)."</b> 
                has been completed successfully.</p>
                <p><b>Receiver Account:</b> {$receiver_account}</p>
                ";

                $message1 = bankEmailTemplate(
                    "Money Transfer Successful",
                    $content1
                );

                sendMail(
                    $user['email'],
                    "Transfer Successful - NB Secure Bank",
                    $message1
                );


                /* EMAIL RECEIVER */
                $content2 = "
                <p>Dear <b>{$receiver['full_name']}</b>,</p>
                <p>You have received <b>₹".number_format($amount,2)."</b>
                from {$user['full_name']}.</p>
                ";

                $message2 = bankEmailTemplate(
                    "Money Received",
                    $content2
                );

                sendMail(
                    $receiver['email'],
                    "Money Received - NB Secure Bank",
                    $message2
                );


                echo "<script>
                        alert('Transfer Successful');
                        window.location='user_dashboard.php';
                      </script>";
                exit();

            }catch(Exception $e){

                $conn->rollback();
                echo "<script>alert('Transfer Failed');</script>";
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Transfer Money - NB Secure Bank</title>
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
            <a href="transfer.php" class="active"><i class="fa-solid fa-paper-plane"></i> <span>Transfer Money</span></a>
            <a href="deposit.php"><i class="fa-solid fa-piggy-bank"></i> <span>Deposit Funds</span></a>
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
                <h2>Transfer Funds</h2>
                <p>Send money instantly to any NB Secure account.</p>
            </div>
            <div class="user-status">
                <p style="font-size: 0.9rem; color: var(--text-muted);">Current Balance: <strong style="color: white;">₹ <?php echo number_format(getUserBalance($conn, $user_id), 2); ?></strong></p>
            </div>
        </div>

        <div class="form-box">
            <form method="POST">
                
                <div class="input-field">
                    <label>Receiver Account Number</label>
                    <input type="text" name="account_number" placeholder="Enter 12-digit account number" required>
                </div>

                <div class="input-field">
                    <label>Amount (₹)</label>
                    <input type="number" step="0.01" name="amount" placeholder="0.00" required>
                </div>

                <div class="input-field">
                    <label>Transaction PIN</label>
                    <input type="password" name="transaction_pin" placeholder="••••" required>
                </div>

                <button type="submit" name="transfer" class="submit-btn"><i class="fa-solid fa-paper-plane"></i> Initialize Transfer</button>
            </form>
            
            <p style="margin-top: 20px; text-align: center; font-size: 0.85rem; color: var(--text-muted);">
                <i class="fa-solid fa-circle-info"></i> Funds will be credited instantly once the PIN is verified.
            </p>
        </div>

    </div>

</div>

    <script src="https://cdn.jsdelivr.net/npm/tsparticles@2.12.0/tsparticles.bundle.min.js"></script>
    <script src="assets/js/particles-config.js"></script>
    <script>initParticles('user');</script>
</body>
</html>
