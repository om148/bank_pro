<?php
session_start();

include "config/database.php";
include "includes/send_mail.php";
include "includes/email_template.php";

if(!isset($_SESSION['admin_id'])){
    header("Location: admin_login.php");
    exit();
}

/* ===============================
   APPROVE WITHDRAW
================================= */

if(isset($_GET['approve'])){

$id = intval($_GET['approve']);

$tx = $conn->query("
SELECT t.*, u.full_name, u.email, u.account_number
FROM transactions t
JOIN users u ON t.user_id = u.id
WHERE t.id = $id
")->fetch_assoc();

if($tx){

$conn->query("UPDATE transactions SET status='approved' WHERE id=$id");

$content = "
<p>Dear <b>{$tx['full_name']}</b>,</p>

<p>Your withdrawal request of 
<b>₹".number_format($tx['amount'],2)."</b> 
has been <b style='color:green;'>approved</b>.</p>

<p>The amount has been successfully debited from your account.</p>

<p><b>Account Number:</b> {$tx['account_number']}</p>
";

$message = bankEmailTemplate(
"Withdrawal Approved",
$content
);

sendMail(
$tx['email'],
"Withdrawal Approved - NB Secure Bank",
$message
);

}

header("Location: admin_withdrawals.php");
exit();
}


/* ===============================
   REJECT WITHDRAW
================================= */

if(isset($_GET['reject'])){

$id = intval($_GET['reject']);

$tx = $conn->query("
SELECT t.*, u.full_name, u.email, u.account_number
FROM transactions t
JOIN users u ON t.user_id = u.id
WHERE t.id = $id
")->fetch_assoc();

if($tx){

$conn->query("UPDATE transactions SET status='rejected' WHERE id=$id");

$content = "
<p>Dear <b>{$tx['full_name']}</b>,</p>

<p>Your withdrawal request of 
<b>₹".number_format($tx['amount'],2)."</b> 
has been <b style='color:red;'>rejected</b>.</p>

<p>If you believe this is a mistake, please contact support.</p>

<p><b>Account Number:</b> {$tx['account_number']}</p>
";

$message = bankEmailTemplate(
"Withdrawal Rejected",
$content
);

sendMail(
$tx['email'],
"Withdrawal Rejected - NB Secure Bank",
$message
);

}

header("Location: admin_withdrawals.php");
exit();
}


/* ===============================
   FETCH WITHDRAW REQUESTS
================================= */

$result = $conn->query("
SELECT t.*, u.full_name, u.account_number
FROM transactions t
JOIN users u ON t.user_id = u.id
WHERE t.type='withdraw'
ORDER BY t.created_at DESC
");

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Withdrawal Requests - Admin Panel</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/admin.css">
</head>
<body>
    <div id="tsparticles" style="position: fixed; top: 0; left: 0; width: 100%; height: 100%; z-index: -1; pointer-events: none;"></div>
<div class="admin-container">

    <div class="sidebar">
        <h3><i class="fa-solid fa-building-columns"></i> <span>Admin Panel</span></h3>
        <p>Welcome, <?php echo $_SESSION['admin_name']; ?></p>

        <a href="admin_dashboard.php"><i class="fa-solid fa-house"></i> <span>Dashboard</span></a>
        <a href="admin_deposits.php"><i class="fa-solid fa-money-bill-transfer"></i> <span>Deposit Requests</span></a>
        <a href="admin_withdrawals.php" class="active"><i class="fa-solid fa-money-bill-wave"></i> <span>Withdraw Requests</span></a>
        <a href="admin_loans.php"><i class="fa-solid fa-hand-holding-dollar"></i> <span>Loan Requests</span></a>
        <a href="admin_cards.php"><i class="fa-solid fa-credit-card"></i> <span>Card Requests</span></a>
        <a href="admin_analytics.php"><i class="fa-solid fa-chart-line"></i> <span>Analytics</span></a>

        <a href="admin_logout.php" class="logout-btn"><i class="fa-solid fa-right-from-bracket"></i> <span>Logout</span></a>
    </div>

    <div class="content">

        <h2><i class="fa-solid fa-money-bill-wave"></i> Withdrawal Requests</h2>

        <div class="table-wrapper">
            <table>
                <tr>
                    <th>ID</th>
                    <th>User Name</th>
                    <th>Account No</th>
                    <th>Amount</th>
                    <th>Date Applied</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>

                <?php 
                if($result && $result->num_rows > 0) {
                    $i = 1;
                    while($row = $result->fetch_assoc()){ 
                ?>
                <tr>
                    <td>#<?php echo $i++; ?></td>
                    <td><?php echo $row['full_name']; ?></td>
                    <td><strong><?php echo $row['account_number']; ?></strong></td>
                    <td style="color: #fca5a5; font-weight: 600;">- ₹<?php echo number_format($row['amount'],2); ?></td>
                    <td><?php echo date('d M Y, h:i A', strtotime($row['created_at'])); ?></td>
                    <td><span class="status <?php echo strtolower($row['status']); ?>"><?php echo $row['status']; ?></span></td>
                    <td>
                        <?php if($row['status'] == 'pending'){ ?>
                            <a class="action-btn approve" href="?approve=<?php echo $row['id']; ?>" title="Approve Withdrawal"><i class="fa-solid fa-check"></i> Approve</a>
                            <a class="action-btn reject" href="?reject=<?php echo $row['id']; ?>" title="Reject Withdrawal"><i class="fa-solid fa-xmark"></i> Reject</a>
                        <?php } else { ?>
                            <span style="color: var(--text-muted); font-size: 0.85rem;"><i class="fa-solid fa-check-double"></i> Completed</span>
                        <?php } ?>
                    </td>
                </tr>
                <?php 
                    } 
                } else {
                    echo "<tr><td colspan='7' class='no-data'><i class='fa-solid fa-folder-open'></i> No withdrawal requests found</td></tr>";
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