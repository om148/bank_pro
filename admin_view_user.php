<?php
session_start();
include "config/database.php";

if(!isset($_SESSION['admin_id'])){
    header("Location: admin_login.php");
    exit();
}

if(!isset($_GET['id'])){
    die("User ID missing");
}

$user_id = intval($_GET['id']);

/* ===============================
   FETCH USER
================================= */
$user = $conn->query("SELECT * FROM users WHERE id=$user_id")->fetch_assoc();

if(!$user){
    die("User not found");
}


/* ===============================
   FUNCTION → REAL BALANCE (LEDGER)
================================= */
function getUserBalance($conn, $uid){

    $q = $conn->query("
        SELECT COALESCE(SUM(
            CASE 
                WHEN type IN (
                    'deposit',
                    'transfer_in',
                    'admin_credit',
                    'loan_repayment'
                ) THEN amount

                WHEN type IN (
                    'withdraw',
                    'transfer_out',
                    'admin_debit',
                    'loan_credit',
                    'loan_penalty'
                ) THEN -amount

                ELSE 0
            END
        ),0) AS balance
        FROM transactions
        WHERE user_id = $uid
        AND status = 'approved'
    ");

    $row = $q->fetch_assoc();
    return floatval($row['balance']);
}


/* ===============================
   CURRENT BALANCE
================================= */
$current_balance = getUserBalance($conn, $user_id);



/* ===============================
   HANDLE BLOCK / ACTIVATE
================================= */
if(isset($_GET['block'])){
    $conn->query("UPDATE users SET account_status='blocked' WHERE id=$user_id");
    header("Location: admin_view_user.php?id=$user_id");
    exit();
}

if(isset($_GET['activate'])){
    $conn->query("UPDATE users SET account_status='active' WHERE id=$user_id");
    header("Location: admin_view_user.php?id=$user_id");
    exit();
}


/* ===============================
   HANDLE MANUAL CREDIT / DEBIT
================================= */
if(isset($_POST['manual_action'])){

    $amount = floatval($_POST['amount']);
    $action_type = $_POST['action_type'];

    if($amount <= 0){
        echo "<script>alert('Invalid amount');</script>";
    } else {

        $type = ($action_type == 'credit') ? 'admin_credit' : 'admin_debit';

        $conn->query("
            INSERT INTO transactions (user_id,type,amount,status)
            VALUES ($user_id,'$type',$amount,'approved')
        ");

        echo "<script>
                alert('Manual transaction successful');
                window.location='admin_view_user.php?id=$user_id';
              </script>";
        exit();
    }
}


/* ===============================
   FETCH TRANSACTIONS
================================= */
$transactions = $conn->query("
    SELECT * FROM transactions 
    WHERE user_id=$user_id 
    ORDER BY created_at DESC
");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View User - Admin Panel</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/admin.css">
    <style>
        /* Card specifics */
        .user-view-header {
            display: flex; justify-content: space-between; align-items: center; margin-bottom: 25px;
        }

        .user-info-grid {
            display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px; margin-bottom: 30px;
        }

        .info-box {
            background: rgba(255, 255, 255, 0.03); border: 1px solid var(--glass-border);
            padding: 20px; border-radius: 12px;
        }
        .info-box strong { color: var(--text-muted); font-size: 0.85rem; text-transform: uppercase; letter-spacing: 0.5px; }
        .info-box div { font-size: 1.1rem; margin-top: 5px; font-weight: 500; }
        .info-box .balance { font-size: 1.8rem; color: #6ee7b7; font-weight: 700; margin-top: 5px; }

        .manual-tx-form {
            background: var(--card-bg); border: 1px solid var(--glass-border);
            padding: 25px; border-radius: 16px; margin-bottom: 30px;
        }
        
        .manual-tx-form h3 { margin-bottom: 15px; font-size: 1.2rem; display: flex; align-items: center; gap: 10px; }
        
        .form-row { display: flex; gap: 15px; align-items: flex-end; }
        .form-row > div { flex: 1; }
        .form-row label { display: block; margin-bottom: 8px; font-size: 0.9rem; color: var(--text-muted); }
        .form-row select, .form-row input {
            width: 100%; padding: 12px 16px; background: rgba(255, 255, 255, 0.05);
            border: 1px solid var(--glass-border); border-radius: 10px; color: white;
            font-size: 15px; outline: none; transition: 0.3s;
        }
        .form-row select:focus, .form-row input:focus {
            background: rgba(255, 255, 255, 0.08); border-color: var(--primary);
        }
        .form-row select option { background: var(--dark-bg); color: white; }

        .btn-submit {
            padding: 12px 24px; border: none; border-radius: 10px;
            background: var(--primary); color: white; font-weight: 600; cursor: pointer; transition: 0.3s;
        }
        .btn-submit:hover { transform: translateY(-2px); box-shadow: 0 4px 15px rgba(37, 99, 235, 0.4); }

        .kyc-grid {
            display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 15px; margin-bottom: 30px;
        }
        .kyc-item {
            background: rgba(255, 255, 255, 0.02); padding: 10px; border-radius: 12px; border: 1px dashed var(--glass-border); text-align: center;
        }
        .kyc-item img {
            width: 100%; max-width: 150px; height: 150px; object-fit: cover; border-radius: 8px; margin-bottom: 10px;
            border: 1px solid var(--glass-border);
        }
        .kyc-item span { display: block; color: var(--text-muted); font-size: 0.85rem; }

        /* TX Types */
        .credit-text { color: #6ee7b7; font-weight: 600; }
        .debit-text { color: #fca5a5; font-weight: 600; }

        .top-actions { display: flex; gap: 10px; }
        .top-actions .btn {
            padding: 10px 16px; border-radius: 8px; text-decoration: none; color: white; font-size: 0.9rem; font-weight: 500;
            display: inline-flex; align-items: center; gap: 8px; transition: 0.3s; border: none; cursor: pointer;
        }
        .top-actions .btn-back { background: rgba(255, 255, 255, 0.1); }
        .top-actions .btn-back:hover { background: rgba(255, 255, 255, 0.15); }
        .top-actions .btn-edit { background: var(--primary); }
        .top-actions .btn-edit:hover { filter: brightness(1.1); }
        .top-actions .btn-block { background: #ef4444; }
        .top-actions .btn-block:hover { filter: brightness(1.1); }
        .top-actions .btn-active { background: #10b981; }
        .top-actions .btn-active:hover { filter: brightness(1.1); }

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
        <a href="admin_loans.php"><i class="fa-solid fa-hand-holding-dollar"></i> <span>Loan Requests</span></a>
        <a href="admin_cards.php"><i class="fa-solid fa-credit-card"></i> <span>Card Requests</span></a>
        <a href="admin_analytics.php"><i class="fa-solid fa-chart-line"></i> <span>Analytics</span></a>

        <a href="admin_logout.php" class="logout-btn"><i class="fa-solid fa-right-from-bracket"></i> <span>Logout</span></a>
    </div>

    <div class="content">

        <div class="user-view-header">
            <h2 style="margin: 0;"><i class="fa-regular fa-id-badge"></i> User Details <span class="status <?php echo strtolower($user['account_status']); ?>" style="margin-left: 15px; font-size: 0.8rem;"><?php echo $user['account_status']; ?></span></h2>
            
            <div class="top-actions">
                <a href="admin_dashboard.php" class="btn btn-back"><i class="fa-solid fa-arrow-left"></i> Back</a>
                <a href="admin_edit_user.php?id=<?php echo $user_id; ?>" class="btn btn-edit"><i class="fa-solid fa-pen"></i> Edit</a>
                
                <?php if($user['account_status'] == 'active'){ ?>
                    <a href="?id=<?php echo $user_id; ?>&block=1" class="btn btn-block" onclick="return confirm('Block this user?')"><i class="fa-solid fa-ban"></i> Block</a>
                <?php } else { ?>
                    <a href="?id=<?php echo $user_id; ?>&activate=1" class="btn btn-active" onclick="return confirm('Activate this user?')"><i class="fa-solid fa-check"></i> Activate</a>
                <?php } ?>
            </div>
        </div>

        <!-- INFO GRID -->
        <div class="user-info-grid">
            <div class="info-box">
                <strong>Full Name</strong>
                <div><?php echo $user['full_name']; ?></div>
            </div>
            <div class="info-box">
                <strong>Email Address</strong>
                <div><?php echo $user['email']; ?></div>
            </div>
            <div class="info-box">
                <strong>Phone Number</strong>
                <div><?php echo $user['phone']; ?></div>
            </div>
            <div class="info-box">
                <strong>Account Number</strong>
                <div><?php echo $user['account_number']; ?></div>
            </div>
            <div class="info-box" style="grid-column: span 1.5; background: rgba(16, 185, 129, 0.05); border-color: rgba(16, 185, 129, 0.2);">
                <strong>Current Balance</strong>
                <div class="balance">₹<?php echo number_format($current_balance, 2); ?></div>
            </div>
        </div>

        <!-- MANUAL TX FORM -->
        <div class="manual-tx-form">
            <h3><i class="fa-solid fa-money-bill-transfer"></i> Manual Credit / Debit</h3>
            <form method="POST" class="form-row">
                <div>
                    <label>Action Type</label>
                    <select name="action_type" required>
                        <option value="">Select Action</option>
                        <option value="credit">Credit (Add Money)</option>
                        <option value="debit">Debit (Deduct Money)</option>
                    </select>
                </div>
                <div>
                    <label>Amount (₹)</label>
                    <input type="number" name="amount" placeholder="Enter Amount" min="1" step="any" required>
                </div>
                <div>
                    <button type="submit" name="manual_action" class="btn-submit"><i class="fa-solid fa-paper-plane"></i> Execute Transaction</button>
                </div>
            </form>
        </div>

        <!-- KYC DOCUMENTS -->
        <h3 style="margin-bottom: 15px; font-size: 1.2rem;"><i class="fa-solid fa-id-card"></i> KYC Documents</h3>
        <div class="kyc-grid">
            <div class="kyc-item">
                <a href="../<?php echo $user['profile_photo']; ?>" target="_blank"><img src="../<?php echo $user['profile_photo']; ?>" alt="Profile"></a>
                <span>Profile Photo</span>
            </div>
            <div class="kyc-item">
                <a href="../<?php echo $user['aadhaar_image']; ?>" target="_blank"><img src="../<?php echo $user['aadhaar_image']; ?>" alt="Aadhaar"></a>
                <span>Aadhaar Card</span>
            </div>
            <div class="kyc-item">
                <a href="../<?php echo $user['pan_image']; ?>" target="_blank"><img src="../<?php echo $user['pan_image']; ?>" alt="PAN"></a>
                <span>PAN Card</span>
            </div>
            <div class="kyc-item">
                <a href="../<?php echo $user['signature_image']; ?>" target="_blank"><img src="../<?php echo $user['signature_image']; ?>" alt="Signature"></a>
                <span>Digital Signature</span>
            </div>
        </div>

        <!-- TX HISTORY -->
        <h3 style="margin: 30px 0 15px; font-size: 1.2rem;"><i class="fa-solid fa-list-ol"></i> Transaction History</h3>
        <div class="table-wrapper">
            <table>
                <tr>
                    <th>ID</th>
                    <th>Date & Time</th>
                    <th>Type</th>
                    <th>Amount</th>
                    <th>Status</th>
                </tr>
                <?php 
                if($transactions->num_rows > 0) {
                    while($row = $transactions->fetch_assoc()){ 
                        $type = $row['type'];
                        $is_credit = in_array($type, ['deposit', 'transfer_in', 'admin_credit', 'loan_repayment']);
                ?>
                <tr>
                    <td>#<?php echo $row['id']; ?></td>
                    <td><?php echo date('d M Y, h:i A', strtotime($row['created_at'])); ?></td>
                    <td>
                        <?php
                        switch($type){
                            case 'transfer_out': echo "<i class='fa-solid fa-arrow-up-right-from-square'></i> Sent"; break;
                            case 'transfer_in': echo "<i class='fa-solid fa-arrow-down-long'></i> Received"; break;
                            case 'loan_credit': echo "<i class='fa-solid fa-hand-holding-dollar'></i> Loan Credit"; break;
                            case 'loan_repayment': echo "<i class='fa-solid fa-money-bill-wave'></i> Loan Repayment"; break;
                            case 'admin_credit': echo "<i class='fa-solid fa-plus-circle'></i> Admin Credit"; break;
                            case 'admin_debit': echo "<i class='fa-solid fa-minus-circle'></i> Admin Debit"; break;
                            case 'deposit': echo "<i class='fa-solid fa-piggy-bank'></i> Deposit"; break;
                            case 'withdraw': echo "<i class='fa-solid fa-money-bills'></i> Withdrawal"; break;
                            default: echo ucfirst($type);
                        }
                        ?>
                    </td>
                    <td class="<?php echo $is_credit ? 'credit-text' : 'debit-text'; ?>">
                        <?php echo $is_credit ? '+' : '-'; ?> ₹<?php echo number_format($row['amount'], 2); ?>
                    </td>
                    <td><span class="status <?php echo strtolower($row['status']); ?>"><?php echo $row['status']; ?></span></td>
                </tr>
                <?php 
                    } 
                } else {
                    echo "<tr><td colspan='5' class='no-data'>No transactions recorded yet</td></tr>";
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