<?php
session_start();
include "config/database.php";

if(!isset($_SESSION['user_id'])){
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$msg = "";

if(isset($_POST['add'])){
    $name = $conn->real_escape_string($_POST['name']);
    $account = $conn->real_escape_string($_POST['account']);

    $conn->query("
        INSERT INTO beneficiaries (user_id, beneficiary_name, account_number)
        VALUES ($user_id,'$name','$account')
    ");

    $msg = "Beneficiary '$name' added successfully.";
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Beneficiary - NB Secure Bank</title>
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
                <h2>Manage Beneficiaries</h2>
                <p>Register trusted accounts for faster fund transfers.</p>
            </div>
            <div class="user-status">
                <a href="transfer.php" class="view-all" style="text-decoration: none;"><i class="fa-solid fa-arrow-left"></i> Back to Transfer</a>
            </div>
        </div>

        <div class="form-box" style="max-width: 500px;">
            <div style="width: 60px; height: 60px; background: rgba(37,99,235,0.1); border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 20px;">
                <i class="fa-solid fa-user-plus" style="color: var(--primary); font-size: 1.5rem;"></i>
            </div>
            
            <h3 style="color: white; text-align: center; margin-bottom: 25px;">Add New Recipient</h3>

            <?php if($msg){ ?>
                <div style="background: rgba(16, 185, 129, 0.1); border: 1px solid #10b981; color: #6ee7b7; padding: 12px; border-radius: 12px; margin-bottom: 25px; text-align: center; font-size: 0.9rem;">
                    <i class="fa-solid fa-circle-check"></i> <?php echo $msg; ?>
                </div>
            <?php } ?>

            <form method="POST">
                <div class="input-field">
                    <label>Account Holder Name</label>
                    <input type="text" name="name" placeholder="Full name of beneficiary" required autofocus>
                </div>

                <div class="input-field">
                    <label>Account Number</label>
                    <input type="text" name="account" placeholder="Enter recipient's account number" required>
                </div>

                <button type="submit" name="add" class="submit-btn" style="width: 100%;">
                    <i class="fa-solid fa-plus"></i> Save Beneficiary
                </button>
            </form>
            
            <p style="margin-top: 25px; text-align: center; font-size: 0.8rem; color: var(--text-muted); line-height: 1.6;">
                <i class="fa-solid fa-shield-halved" style="color: var(--secondary);"></i> Registered beneficiaries allow you to bypass manual account entry during transfers. Security protocols apply to all transactions.
            </p>
        </div>

    </div>

</div>

    <script src="https://cdn.jsdelivr.net/npm/tsparticles@2.12.0/tsparticles.bundle.min.js"></script>
    <script src="assets/js/particles-config.js"></script>
    <script>initParticles('user');</script>
</body>
</html>
