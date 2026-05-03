<?php
session_start();
include "config/database.php";

if(!isset($_SESSION['user_id'])){
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

$user = $conn->query("
    SELECT * FROM users 
    WHERE id=$user_id
")->fetch_assoc();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile - NB Secure Bank</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/user.css">
    <style>
        .profile-container {
            max-width: 900px;
            margin: 0 auto;
        }
        .profile-header-box {
            background: var(--card-bg);
            border: 1px solid var(--glass-border);
            border-radius: 24px;
            padding: 40px;
            display: flex;
            align-items: center;
            gap: 40px;
            margin-bottom: 30px;
            backdrop-filter: blur(10px);
        }
        .profile-avatar {
            width: 150px;
            height: 150px;
            border-radius: 50%;
            object-fit: cover;
            border: 4px solid var(--primary);
            box-shadow: 0 0 20px var(--primary-glow);
        }
        .profile-info h1 {
            font-size: 2.2rem;
            font-weight: 700;
            margin-bottom: 8px;
        }
        .profile-info p {
            color: var(--text-muted);
            font-size: 1rem;
            margin-bottom: 15px;
        }
        .info-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 20px;
        }
        .info-item {
            background: rgba(255,255,255,0.03);
            border: 1px solid var(--glass-border);
            padding: 20px;
            border-radius: 16px;
        }
        .info-item label {
            display: block;
            font-size: 0.8rem;
            color: var(--text-muted);
            text-transform: uppercase;
            letter-spacing: 1px;
            margin-bottom: 5px;
        }
        .info-item span {
            font-size: 1.05rem;
            font-weight: 600;
            color: white;
        }
        @media (max-width: 768px) {
            .profile-header-box { flex-direction: column; text-align: center; }
            .info-grid { grid-template-columns: 1fr; }
        }
    </style>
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
            <a href="user_transactions.php"><i class="fa-solid fa-list-ul"></i> <span>Transactions</span></a>
            <a href="loan_apply.php"><i class="fa-solid fa-hand-holding-dollar"></i> <span>Apply for Loan</span></a>
            <a href="card_apply.php"><i class="fa-solid fa-credit-card"></i> <span>Card Services</span></a>
            <a href="profile.php" class="active"><i class="fa-solid fa-user-gear"></i> <span>My Profile</span></a>
        </div>

        <a href="logout.php" class="sidebar-nav logout-btn" style="text-decoration: none;"><i class="fa-solid fa-right-from-bracket"></i> <span>Logout</span></a>
    </div>

    <!-- Main Content -->
    <div class="content">

        <div class="top-bar">
            <div class="welcome-msg">
                <h2>Account Profile</h2>
                <p>Manage your identity and personal preferences.</p>
            </div>
            <div class="user-status">
                <span class="status-badge active"><?php echo $user['account_status']; ?> Verified</span>
            </div>
        </div>

        <div class="profile-container">
            
            <div class="profile-header-box">
                <img src="<?php echo $user['profile_photo']; ?>" alt="Profile" class="profile-avatar">
                <div class="profile-info">
                    <h1><?php echo $user['full_name']; ?></h1>
                    <p><i class="fa-solid fa-id-card"></i> Account Number: <strong><?php echo $user['account_number']; ?></strong></p>
                    <div style="display: flex; gap: 10px;">
                        <span class="status-badge" style="background: rgba(37, 99, 235, 0.1); color: #93c5fd; border:1px solid rgba(37, 99, 235, 0.2);"><?php echo $user['account_type']; ?></span>
                    </div>
                </div>
            </div>

            <div class="info-grid">
                <div class="info-item">
                    <label>Email Address</label>
                    <span><?php echo $user['email']; ?></span>
                </div>
                <div class="info-item">
                    <label>Phone Number</label>
                    <span><?php echo $user['phone']; ?></span>
                </div>
                <div class="info-item">
                    <label>Date of Birth</label>
                    <span><?php echo date('d F Y', strtotime($user['dob'])); ?></span>
                </div>
                <div class="info-item">
                    <label>Gender</label>
                    <span><?php echo $user['gender']; ?></span>
                </div>
                <div class="info-item" style="grid-column: span 2;">
                    <label>Residential Address</label>
                    <span><?php echo $user['address']; ?>, <?php echo $user['city']; ?>, <?php echo $user['state']; ?> - <?php echo $user['pincode']; ?></span>
                </div>
                <div class="info-item">
                    <label>Aadhaar Number</label>
                    <span>XXXX-XXXX-<?php echo substr($user['aadhaar'], -4); ?></span>
                </div>
                <div class="info-item">
                    <label>PAN Card</label>
                    <span><?php echo strtoupper($user['pan']); ?></span>
                </div>
            </div>

            <div style="margin-top: 30px; padding: 20px; background: rgba(245, 158, 11, 0.05); border: 1px dashed rgba(245, 158, 11, 0.3); border-radius: 12px; text-align: center;">
                <p style="color: #fbbf24; font-size: 0.9rem;"><i class="fa-solid fa-circle-exclamation"></i> To update sensitive information, please visit your nearest branch or contact our support team.</p>
            </div>

        </div>

    </div>

</div>

    <script src="https://cdn.jsdelivr.net/npm/tsparticles@2.12.0/tsparticles.bundle.min.js"></script>
    <script src="assets/js/particles-config.js"></script>
    <script>initParticles('user');</script>
</body>
</html>
