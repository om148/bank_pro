<?php
session_start();
include "config/database.php";
include "includes/send_mail.php";

if(!isset($_SESSION['admin_id'])){
header("Location: admin_login.php");
exit();
}

/* ======================
   APPROVE LOAN
====================== */

if(isset($_GET['approve'])){

$loan_id=intval($_GET['approve']);

$loan=$conn->query("SELECT * FROM loans WHERE id=$loan_id")->fetch_assoc();

if($loan){

$user_id=$loan['user_id'];
$amount=floatval($loan['amount']);
$interest=floatval($loan['interest_rate']);
$months=max(1,intval($loan['tenure'])); // prevent zero months

/* EMI CALCULATION */

$R=$interest/12/100;

if($R==0){
$emi=$amount/$months;
}else{
$emi=($amount*$R*pow(1+$R,$months))/(pow(1+$R,$months)-1);
}

/* TOTAL PAYABLE */

$total_payable=$emi*$months;

$conn->begin_transaction();

try{

$conn->query("
UPDATE loans SET
status='approved',
emi_amount='$emi',
total_months='$months',
remaining_amount='$total_payable',
next_emi_date=DATE_ADD(CURDATE(),INTERVAL 1 MONTH)
WHERE id=$loan_id
");

$conn->query("
INSERT INTO transactions(user_id,type,amount,status)
VALUES($user_id,'loan_credit',$amount,'approved')
");

$conn->query("
UPDATE users SET balance=balance+$amount
WHERE id=$user_id
");

$user=$conn->query("SELECT full_name,email FROM users WHERE id=$user_id")->fetch_assoc();

$message = "
<h2>Loan Approved</h2>

<p>Dear <b>{$user['full_name']}</b>,</p>

<p>Your loan request has been <b>approved</b>.</p>

<p><b>Loan Amount:</b> ₹".number_format($amount,2)."</p>
<p><b>Monthly EMI:</b> ₹".number_format($emi,2)."</p>
<p><b>Total Payable:</b> ₹".number_format($total_payable,2)."</p>
<p><b>Next EMI Date:</b> ".date("d M Y", strtotime("+1 month"))."</p>

<p>The loan amount has been credited to your bank account.</p>

<p>Thank you for choosing <b>NB Secure Bank</b>.</p>
";

sendMail($user['email'],"Loan Approved - NB Secure Bank",$message);

$conn->commit();

header("Location: admin_loans.php");
exit();

}catch(Exception $e){

$conn->rollback();
echo "Loan approval failed";

}

}

}

/* ==============================
   REJECT LOAN
============================== */
if(isset($_GET['reject'])){

    $loan_id = intval($_GET['reject']);

    $loan = $conn->query("
        SELECT l.*, u.full_name, u.email
        FROM loans l
        JOIN u ON l.user_id = u.id
        WHERE l.id=$loan_id
    ")->fetch_assoc();

    if($loan){

        $conn->query("UPDATE loans SET status='rejected' WHERE id=$loan_id");

        $message = "
        <h3>Loan Application Rejected</h3>
        <p>Dear {$loan['full_name']},</p>
        <p>We regret to inform you that your loan application of 
        <b>₹".number_format($loan['amount'],2)."</b> has been rejected.</p>
        <p>You may apply again later or contact support for assistance.</p>
        ";

        sendMail(
            $loan['email'],
            "Loan Rejected - NB Secure Bank",
            $message
        );

    }

    header("Location: admin_loans.php");
    exit();
}

/* ======================
   APPLY PENALTY
====================== */

if(isset($_GET['penalty'])){

$id=intval($_GET['penalty']);

$loan=$conn->query("SELECT * FROM loans WHERE id=$id")->fetch_assoc();

if($loan){

$today=date("Y-m-d");

if($today>$loan['next_emi_date']){

$penalty=500;

$conn->query("
UPDATE loans
SET penalty_amount=penalty_amount+$penalty,
remaining_amount=remaining_amount+$penalty
WHERE id=$id
");

$conn->query("
INSERT INTO transactions(user_id,type,amount,status)
VALUES({$loan['user_id']},'loan_penalty',$penalty,'approved')
");

}

}

header("Location: admin_loans.php");
exit();

}

/* ======================
   FETCH LOANS
====================== */

$search="";

if(isset($_GET['search'])){
$search=$conn->real_escape_string($_GET['search']);
}

$result=$conn->query("
SELECT l.*,u.full_name,u.account_number
FROM loans l
JOIN users u ON l.user_id=u.id
WHERE u.full_name LIKE '%$search%' 
OR u.account_number LIKE '%$search%'
ORDER BY l.created_at DESC
");

/* ======================
   STATS
====================== */

$total=$conn->query("SELECT COUNT(*) c FROM loans")->fetch_assoc()['c'];
$approved=$conn->query("SELECT COUNT(*) c FROM loans WHERE status='approved'")->fetch_assoc()['c'];
$pending=$conn->query("SELECT COUNT(*) c FROM loans WHERE status='pending'")->fetch_assoc()['c'];
$rejected=$conn->query("SELECT COUNT(*) c FROM loans WHERE status='rejected'")->fetch_assoc()['c'];

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Loan Management - Admin Panel</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/admin.css">
    <style>
        .penalty-btn {
            background: rgba(245, 158, 11, 0.15); color: #fcd34d; border: 1px solid rgba(245, 158, 11, 0.3);
            padding: 6px 10px; border-radius: 6px; font-size: 0.8rem; text-decoration: none; transition: 0.3s;
        }
        .penalty-btn:hover { background: #f59e0b; color: white; }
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
        <a href="admin_loans.php" class="active"><i class="fa-solid fa-hand-holding-dollar"></i> <span>Loan Requests</span></a>
        <a href="admin_cards.php"><i class="fa-solid fa-credit-card"></i> <span>Card Requests</span></a>
        <a href="admin_analytics.php"><i class="fa-solid fa-chart-line"></i> <span>Analytics</span></a>

        <a href="admin_logout.php" class="logout-btn"><i class="fa-solid fa-right-from-bracket"></i> <span>Logout</span></a>
    </div>

    <div class="content">

        <h2><i class="fa-solid fa-hand-holding-dollar"></i> Loan Management</h2>

        <div class="stats">
            <div class="stat-card"><h3><?php echo $total ?></h3><p>Total Loans</p></div>
            <div class="stat-card"><h3><?php echo $pending ?></h3><p>Pending Review</p></div>
            <div class="stat-card"><h3><?php echo $approved ?></h3><p>Active Loans</p></div>
            <div class="stat-card"><h3><?php echo $rejected ?></h3><p>Rejected Loans</p></div>
        </div>

        <form method="GET" id="filterForm">
            <input type="text" name="search" placeholder="Search by user or account number..." value="<?php echo htmlspecialchars($search); ?>">
            <button type="submit" class="action-btn edit" style="padding: 12px 20px; font-size: 14px;"><i class="fa-solid fa-magnifying-glass"></i> Search</button>
        </form>

        <div class="table-wrapper">
            <table>
                <tr>
                    <th>ID</th>
                    <th>User Name</th>
                    <th>Account No</th>
                    <th>Amount</th>
                    <th>Interest</th>
                    <th>EMI</th>
                    <th>Remaining</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>

                <?php 
                if($result && $result->num_rows > 0){
                    while($row=$result->fetch_assoc()){ 
                ?>
                <tr>
                    <td>#<?php echo $row['id']?></td>
                    <td><?php echo $row['full_name']?></td>
                    <td><strong><?php echo $row['account_number']?></strong></td>
                    <td>₹<?php echo number_format($row['amount'],2)?></td>
                    <td><?php echo $row['interest_rate']?>%</td>
                    <td>₹<?php echo number_format($row['emi_amount'],2)?></td>
                    <td>₹<?php echo number_format($row['remaining_amount'],2)?></td>
                    <td><span class="status <?php echo strtolower($row['status']) ?>"><?php echo $row['status'] ?></span></td>
                    <td>
                        <?php if($row['status']=="pending"){ ?>
                            <a class="action-btn approve" href="?approve=<?php echo $row['id']?>" title="Approve Loan"><i class="fa-solid fa-check"></i> Approve</a>
                            <a class="action-btn reject" href="?reject=<?php echo $row['id']?>" title="Reject Loan"><i class="fa-solid fa-xmark"></i> Reject</a>
                        <?php } ?>
                        
                        <?php if($row['status']=="approved"){ ?>
                            <a class="penalty-btn" href="?penalty=<?php echo $row['id']?>" onclick="return confirm('Apply ₹500 penalty?')"><i class="fa-solid fa-gavel"></i> Penalty</a>
                        <?php } ?>

                        <?php if($row['status']=="rejected" || $row['status']=="completed"){ ?>
                            <span style="color: var(--text-muted); font-size: 0.85rem;"><i class="fa-solid fa-circle-info"></i> Finished</span>
                        <?php } ?>
                    </td>
                </tr>
                <?php 
                    } 
                } else {
                    echo "<tr><td colspan='9' class='no-data'><i class='fa-solid fa-folder-open'></i> No loans found</td></tr>";
                }
                ?>
            </table>
        </div>

    </div>
</div>

    <script src="https://cdn.jsdelivr.net/npm/tsparticles@2.12.0/tsparticles.bundle.min.js"></script>
    <script src="assets/js/particles-config.js"></script>
    <script>initParticles('admin');</script>
</body>
</html>
```