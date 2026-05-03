<?php
session_start();
include "config/database.php";
include "includes/send_mail.php";

if(!isset($_SESSION['admin_id'])){
    header("Location: admin_login.php");
    exit();
}

/* ==============================
   APPROVE CARD
============================== */
if(isset($_GET['approve'])){

    $card_id = intval($_GET['approve']);

    $card = $conn->query("
        SELECT * FROM cards 
        WHERE id=$card_id AND status='pending'
    ")->fetch_assoc();

    if($card){

        // Generate card details
        $card_number = "4".rand(1000,9999)."-".rand(1000,9999)."-".rand(1000,9999)."-".rand(1000,9999);
        $expiry_date = date("m/y", strtotime("+5 years"));
        $cvv = rand(100,999);

        $conn->query("
            UPDATE cards SET
                status='approved',
                card_number='$card_number',
                expiry_date='$expiry_date',
                cvv='$cvv'
            WHERE id=$card_id
        ");

        // Send email
        $user = $conn->query("
            SELECT email FROM users WHERE id={$card['user_id']}
        ")->fetch_assoc();

        if($user){
            sendMail(
                $user['email'],
                "Card Approved - NB Secure Bank",
                "<h3>Your Card is Ready</h3>
                 <p>Card Number: $card_number</p>
                 <p>Expiry: $expiry_date</p>"
            );
        }
    }

    header("Location: admin_cards.php");
    exit();
}


/* ==============================
   REJECT CARD
============================== */
if(isset($_GET['reject'])){

    $card_id = intval($_GET['reject']);

    $conn->query("
        UPDATE cards SET status='rejected'
        WHERE id=$card_id
    ");

    header("Location: admin_cards.php");
    exit();
}


/* ==============================
   FETCH CARD REQUESTS
============================== */
$result = $conn->query("
    SELECT c.*, u.full_name, u.account_number
    FROM cards c
    JOIN users u ON c.user_id = u.id
    ORDER BY c.created_at DESC
");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Card Requests - Admin Panel</title>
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
        <a href="admin_withdrawals.php"><i class="fa-solid fa-money-bill-wave"></i> <span>Withdraw Requests</span></a>
        <a href="admin_loans.php"><i class="fa-solid fa-hand-holding-dollar"></i> <span>Loan Requests</span></a>
        <a href="admin_cards.php" class="active"><i class="fa-solid fa-credit-card"></i> <span>Card Requests</span></a>
        <a href="admin_analytics.php"><i class="fa-solid fa-chart-line"></i> <span>Analytics</span></a>

        <a href="admin_logout.php" class="logout-btn"><i class="fa-solid fa-right-from-bracket"></i> <span>Logout</span></a>
    </div>

    <div class="content">

        <h2><i class="fa-solid fa-credit-card"></i> Card Applications</h2>

        <div class="table-wrapper">
            <table>
                <tr>
                    <th>ID</th>
                    <th>User Name</th>
                    <th>Account No</th>
                    <th>Card Type</th>
                    <th>Status</th>
                    <th>Date Applied</th>
                    <th>Actions</th>
                </tr>

                <?php 
                if($result && $result->num_rows > 0) {
                    while($row = $result->fetch_assoc()){ 
                ?>
                <tr>
                    <td>#<?php echo $row['id']; ?></td>
                    <td><?php echo $row['full_name']; ?></td>
                    <td><strong><?php echo $row['account_number']; ?></strong></td>
                    <td><i class="fa-brands fa-cc-visa"></i> <?php echo strtoupper($row['card_type']); ?></td>
                    <td><span class="status <?php echo strtolower($row['status']); ?>"><?php echo $row['status']; ?></span></td>
                    <td><?php echo date('d M Y, h:i A', strtotime($row['created_at'])); ?></td>
                    <td>
                        <?php if($row['status']=='pending'){ ?>
                            <a class="action-btn approve" href="?approve=<?php echo $row['id']; ?>" title="Approve Card"><i class="fa-solid fa-check"></i> Approve</a>
                            <a class="action-btn reject" href="?reject=<?php echo $row['id']; ?>" title="Reject Card"><i class="fa-solid fa-xmark"></i> Reject</a>
                        <?php } else { ?>
                            <span style="color: var(--text-muted); font-size: 0.85rem;">No actions</span>
                        <?php } ?>
                    </td>
                </tr>
                <?php 
                    } 
                } else {
                    echo "<tr><td colspan='7' class='no-data'><i class='fa-solid fa-folder-open'></i> No card requests found</td></tr>";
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