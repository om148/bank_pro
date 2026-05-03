<?php
session_start();
include "config/database.php";
include "includes/send_mail.php";


if(!isset($_SESSION['admin_id'])){
    header("Location: admin_login.php");
    exit();
}
  // Monthly registrations
$monthlyData = [];
$resultMonth = $conn->query("
    SELECT MONTH(created_at) as month, COUNT(*) as total
    FROM users
    GROUP BY MONTH(created_at)
");

while($row = $resultMonth->fetch_assoc()){
    $monthlyData[$row['month']] = $row['total'];
}

for($i=1;$i<=12;$i++){
    if(!isset($monthlyData[$i])) $monthlyData[$i] = 0;
}

/* =======================
   ACTIONS (APPROVE/REJECT/BLOCK/DELETE)
======================= */

/* ==========================
   ACTIONS
========================== */

if(isset($_GET['approve'])){
    $id = intval($_GET['approve']);

    $conn->query("UPDATE users SET account_status='active' WHERE id=$id");

    $user = $conn->query("SELECT full_name,email FROM users WHERE id=$id")->fetch_assoc();

    if($user){
        $message = "
        <h2>Account Approved</h2>
        <p>Dear {$user['full_name']},</p>
        <p>Your bank account has been successfully approved.</p>
        <p>You can now login and access banking services.</p>
        ";

        sendMail($user['email'], "NB Secure Bank - Account Approved", $message);
    }

    header("Location: admin_dashboard.php");
    exit();
}


/* REJECT */

if(isset($_GET['reject'])){
    $id = intval($_GET['reject']);

    $conn->query("UPDATE users SET account_status='rejected' WHERE id=$id");

    $user = $conn->query("SELECT full_name,email FROM users WHERE id=$id")->fetch_assoc();

    if($user){
        $message = "
        <h2>Account Rejected</h2>
        <p>Dear {$user['full_name']},</p>
        <p>We regret to inform you that your bank account request has been rejected.</p>
        <p>Please contact support for more details.</p>
        ";

        sendMail($user['email'], "NB Secure Bank - Account Rejected", $message);
    }

    header("Location: admin_dashboard.php");
    exit();
}


/* BLOCK */

if(isset($_GET['block'])){
    $id = intval($_GET['block']);

    $conn->query("UPDATE users SET account_status='blocked' WHERE id=$id");

    $user = $conn->query("SELECT full_name,email FROM users WHERE id=$id")->fetch_assoc();

    if($user){
        $message = "
        <h2>Account Blocked</h2>
        <p>Dear {$user['full_name']},</p>
        <p>Your account has been temporarily blocked due to security reasons.</p>
        <p>Please contact bank support immediately.</p>
        ";

        sendMail($user['email'], "NB Secure Bank - Account Blocked", $message);
    }

    header("Location: admin_dashboard.php");
    exit();
}


/* DELETE */

if(isset($_GET['delete'])){
    $id = intval($_GET['delete']);

    $user = $conn->query("SELECT full_name,email FROM users WHERE id=$id")->fetch_assoc();

    $conn->query("DELETE FROM users WHERE id=$id");

    if($user){
        $message = "
        <h2>Account Deleted</h2>
        <p>Dear {$user['full_name']},</p>
        <p>Your account has been permanently removed from our system.</p>
        <p>If this was a mistake, please contact support immediately.</p>
        ";

        sendMail($user['email'], "NB Secure Bank - Account Deleted", $message);
    }

    header("Location: admin_dashboard.php");
    exit();
}

/* =======================
   STATISTICS
======================= */

$total   = $conn->query("SELECT COUNT(*) as c FROM users")->fetch_assoc()['c'];
$pending = $conn->query("SELECT COUNT(*) as c FROM users WHERE account_status='pending'")->fetch_assoc()['c'];
$active  = $conn->query("SELECT COUNT(*) as c FROM users WHERE account_status='active'")->fetch_assoc()['c'];
$blocked = $conn->query("SELECT COUNT(*) as c FROM users WHERE account_status='blocked'")->fetch_assoc()['c'];

/* =======================
   SEARCH + FILTER
======================= */

$where = "WHERE 1=1";

if(isset($_GET['search']) && $_GET['search'] != ""){
    $search = $conn->real_escape_string($_GET['search']);
    $where .= " AND (full_name LIKE '%$search%' OR email LIKE '%$search%')";
}

if(isset($_GET['status']) && $_GET['status'] != ""){
    $status = $conn->real_escape_string($_GET['status']);
    $where .= " AND account_status='$status'";
}

$query = "SELECT * FROM users $where ORDER BY id DESC";
$result = $conn->query($query);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - NB Secure Bank</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/admin.css">
</head>
<body>
    <div id="tsparticles" style="position: fixed; top: 0; left: 0; width: 100%; height: 100%; z-index: -1; pointer-events: none;"></div>
<div class="admin-container">

    <div class="sidebar">
        <h3><i class="fa-solid fa-building-columns"></i> <span>Admin Panel</span></h3>
        <p>Welcome, <?php echo $_SESSION['admin_name']; ?></p>

        <a href="admin_dashboard.php" class="active"><i class="fa-solid fa-house"></i> <span>Dashboard</span></a>
        <a href="admin_deposits.php"><i class="fa-solid fa-money-bill-transfer"></i> <span>Deposit Requests</span></a>
        <a href="admin_withdrawals.php"><i class="fa-solid fa-money-bill-wave"></i> <span>Withdraw Requests</span></a>
        <a href="admin_loans.php"><i class="fa-solid fa-hand-holding-dollar"></i> <span>Loan Requests</span></a>
        <a href="admin_cards.php"><i class="fa-solid fa-credit-card"></i> <span>Card Requests</span></a>
        <a href="admin_analytics.php"><i class="fa-solid fa-chart-line"></i> <span>Analytics</span></a>

        <a href="admin_logout.php" class="logout-btn"><i class="fa-solid fa-right-from-bracket"></i> <span>Logout</span></a>
    </div>

    <div class="content">

        <h2><i class="fa-solid fa-chart-pie"></i> Dashboard Overview</h2>

        <div class="stats">
            <div class="stat-card"><h3><?php echo $total; ?></h3><p>Total Users</p></div>
            <div class="stat-card"><h3><?php echo $pending; ?></h3><p>Pending Approvals</p></div>
            <div class="stat-card"><h3><?php echo $active; ?></h3><p>Active Users</p></div>
            <div class="stat-card"><h3><?php echo $blocked; ?></h3><p>Blocked Users</p></div>
        </div>

        <h2 style="font-size: 1.5rem; margin-top: 20px;"><i class="fa-solid fa-users"></i> All Registered Users</h2>

        <form method="GET" id="filterForm">
            <input type="text" name="search"
                placeholder="Search name or email"
                value="<?php echo isset($_GET['search']) ? $_GET['search'] : ''; ?>"
                onkeyup="autoSubmit()">

            <select name="status" onchange="autoSubmit()">
                <option value="">All Status</option>
                <option value="pending"  <?php if(isset($_GET['status']) && $_GET['status']=="pending") echo "selected"; ?>>Pending</option>
                <option value="active"   <?php if(isset($_GET['status']) && $_GET['status']=="active") echo "selected"; ?>>Active</option>
                <option value="blocked"  <?php if(isset($_GET['status']) && $_GET['status']=="blocked") echo "selected"; ?>>Blocked</option>
                <option value="rejected" <?php if(isset($_GET['status']) && $_GET['status']=="rejected") echo "selected"; ?>>Rejected</option>
            </select>
        </form>

        <div class="table-wrapper">
            <table>
                <tr>
                    <th>SR</th>
                    <th>Account No</th>
                    <th>Name</th>
                    <th>Email</th>
                    <th>Status</th>
                    <th>KYC</th>
                    <th>Actions</th>
                </tr>

                <?php 
                if($result && $result->num_rows > 0) {
                    $i = 1;
                    while($row = $result->fetch_assoc()){ 
                ?>
                <tr>
                    <td><?php echo $i++; ?></td>
                    <td><strong><?php echo $row['account_number']; ?></strong></td>
                    <td><?php echo $row['full_name']; ?></td>
                    <td><?php echo $row['email']; ?></td>
                    <td><span class="status <?php echo strtolower($row['account_status']); ?>"><?php echo $row['account_status']; ?></span></td>
                    <td>
                        <a href="<?php echo $row['profile_photo']; ?>" target="_blank" title="Photo"><i class="fa-solid fa-image"></i></a> &nbsp;
                        <a href="<?php echo $row['aadhaar_image']; ?>" target="_blank" title="Aadhaar"><i class="fa-solid fa-id-card"></i></a> &nbsp;
                        <a href="<?php echo $row['pan_image']; ?>" target="_blank" title="PAN"><i class="fa-solid fa-address-card"></i></a> &nbsp;
                        <a href="<?php echo $row['signature_image']; ?>" target="_blank" title="Signature"><i class="fa-solid fa-signature"></i></a>
                    </td>
                    <td>
                        <a class="action-btn approve" href="?approve=<?php echo $row['id']; ?>" title="Approve"><i class="fa-solid fa-check"></i></a>
                        <a class="action-btn reject" href="?reject=<?php echo $row['id']; ?>" title="Reject"><i class="fa-solid fa-xmark"></i></a>
                        <a class="action-btn block" href="?block=<?php echo $row['id']; ?>" title="Block"><i class="fa-solid fa-ban"></i></a>
                        <a class="action-btn edit" href="admin_edit_user.php?id=<?php echo $row['id']; ?>" title="Edit User"><i class="fa-solid fa-pen"></i></a>
                        <a class="action-btn delete" href="?delete=<?php echo $row['id']; ?>" onclick="return confirm('Delete this user?')" title="Delete"><i class="fa-solid fa-trash"></i></a>
                    </td>
                </tr>
                <?php 
                    } 
                } else {
                    echo "<tr><td colspan='7' class='no-data'><i class='fa-solid fa-folder-open'></i> No users found</td></tr>";
                }
                ?>
            </table>
        </div>

    </div>

</div>

<script>
function autoSubmit(){
    document.getElementById("filterForm").submit();
}
</script>

    <script src="https://cdn.jsdelivr.net/npm/tsparticles@2.12.0/tsparticles.bundle.min.js"></script>
    <script src="assets/js/particles-config.js"></script>
    <script>initParticles('admin');</script>
</body>
</html>
