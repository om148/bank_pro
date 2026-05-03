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

$user = $conn->query("SELECT * FROM users WHERE id=$user_id")->fetch_assoc();

if(!$user){
    die("User not found");
}

if(isset($_POST['update'])){

    $full_name = $_POST['full_name'];
    $email = $_POST['email'];
    $phone = $_POST['phone'];
    $aadhaar = $_POST['aadhaar'];
    $pan = $_POST['pan'];
    $account_status = $_POST['account_status'];

    $profile_photo = $user['profile_photo'];
    $aadhaar_image = $user['aadhaar_image'];
    $pan_image = $user['pan_image'];
    $signature_image = $user['signature_image'];

    if(!empty($_FILES['profile_photo']['name'])){
        $profile_photo = "uploads/profile/".time()."_".$_FILES['profile_photo']['name'];
        move_uploaded_file($_FILES['profile_photo']['tmp_name'], "../".$profile_photo);
    }

    if(!empty($_FILES['aadhaar_image']['name'])){
        $aadhaar_image = "uploads/documents/".time()."_".$_FILES['aadhaar_image']['name'];
        move_uploaded_file($_FILES['aadhaar_image']['tmp_name'], "../".$aadhaar_image);
    }

    if(!empty($_FILES['pan_image']['name'])){
        $pan_image = "uploads/documents/".time()."_".$_FILES['pan_image']['name'];
        move_uploaded_file($_FILES['pan_image']['tmp_name'], "../".$pan_image);
    }

    if(!empty($_FILES['signature_image']['name'])){
        $signature_image = "uploads/documents/".time()."_".$_FILES['signature_image']['name'];
        move_uploaded_file($_FILES['signature_image']['tmp_name'], "../".$signature_image);
    }

    $conn->query("
        UPDATE users SET
        full_name='$full_name',
        email='$email',
        phone='$phone',
        aadhaar='$aadhaar',
        pan='$pan',
        account_status='$account_status',
        profile_photo='$profile_photo',
        aadhaar_image='$aadhaar_image',
        pan_image='$pan_image',
        signature_image='$signature_image'
        WHERE id=$user_id
    ");

    echo "<script>alert('User Updated Successfully'); window.location='admin_dashboard.php?id=$user_id';</script>";
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit User - Admin Panel</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/admin.css">

    <style>
        .edit-container {
            background: var(--card-bg);
            backdrop-filter: blur(20px);
            padding: 35px;
            border-radius: 20px;
            border: 1px solid var(--glass-border);
            max-width: 800px;
            margin: 0 auto;
        }

        form label {
            display: block; font-size: 14px; opacity: 0.8; margin-bottom: 5px; color: var(--text-muted);
        }

        form input, form select {
            width: 100%; padding: 14px 16px; margin-bottom: 20px;
            border: 1px solid var(--glass-border); border-radius: 10px;
            background: rgba(255, 255, 255, 0.03); color: white;
            font-size: 15px; outline: none; transition: 0.3s;
        }

        form input:focus, form select:focus {
            background: rgba(255, 255, 255, 0.08); border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.2);
        }
        form select option { background: var(--dark-bg); color: white; }

        .preview {
            display: flex; gap: 15px; align-items: center; margin-bottom: 20px;
            background: rgba(255, 255, 255, 0.02); padding: 15px; border-radius: 10px; border: 1px dashed var(--glass-border);
        }
        .preview img {
            width: 80px; height: 80px; object-fit: cover; border-radius: 10px;
            border: 1px solid var(--glass-border);
        }
        .preview input[type="file"] { margin: 0; padding: 5px 0; border: none; background: transparent; }

        .btn-submit {
            width: 100%; padding: 15px; border: none; border-radius: 10px;
            background: var(--primary); color: white; font-weight: 600; font-size: 16px;
            cursor: pointer; transition: 0.3s; margin-top: 10px;
        }
        .btn-submit:hover { transform: translateY(-2px); box-shadow: 0 6px 20px rgba(37, 99, 235, 0.4); }

        .btn-view {
            display: block; text-align: center; text-decoration: none;
            padding: 12px; margin-top: 15px; border-radius: 10px;
            background: rgba(255, 255, 255, 0.05); color: white; font-weight: 500;
            transition: 0.3s;
        }
        .btn-view:hover { background: rgba(255, 255, 255, 0.1); }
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

        <h2 style="margin-bottom: 25px;"><i class="fa-solid fa-user-pen"></i> Edit User Profile</h2>

        <div class="edit-container">
            <form method="POST" enctype="multipart/form-data">
                
                <div style="display: flex; gap: 20px;">
                    <div style="flex: 1;">
                        <label>Full Name</label>
                        <input type="text" name="full_name" value="<?php echo $user['full_name']; ?>" required>
                    </div>
                    <div style="flex: 1;">
                        <label>Email Address</label>
                        <input type="email" name="email" value="<?php echo $user['email']; ?>" required>
                    </div>
                </div>

                <div style="display: flex; gap: 20px;">
                    <div style="flex: 1;">
                        <label>Phone Number</label>
                        <input type="text" name="phone" value="<?php echo $user['phone']; ?>" required>
                    </div>
                    <div style="flex: 1;">
                        <label>Account Status</label>
                        <select name="account_status">
                            <option value="active" <?php if($user['account_status']=='active') echo 'selected'; ?>>Active</option>
                            <option value="blocked" <?php if($user['account_status']=='blocked') echo 'selected'; ?>>Blocked</option>
                            <option value="rejected" <?php if($user['account_status']=='rejected') echo 'selected'; ?>>Rejected</option>
                            <option value="pending" <?php if($user['account_status']=='pending') echo 'selected'; ?>>Pending</option>
                        </select>
                    </div>
                </div>

                <div style="display: flex; gap: 20px;">
                    <div style="flex: 1;">
                        <label>Aadhaar Number</label>
                        <input type="text" name="aadhaar" value="<?php echo $user['aadhaar']; ?>" required>
                    </div>
                    <div style="flex: 1;">
                        <label>PAN Number</label>
                        <input type="text" name="pan" value="<?php echo $user['pan']; ?>" required>
                    </div>
                </div>

                <h3 style="margin: 30px 0 15px; font-size: 1.2rem; display: flex; align-items: center; gap: 10px;">
                    <i class="fa-solid fa-file-shield"></i> KYC Documents
                </h3>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
                    <div class="preview">
                        <img src="../<?php echo $user['profile_photo']; ?>" alt="Profile">
                        <div>
                            <label>Update Profile Photo</label>
                            <input type="file" name="profile_photo">
                        </div>
                    </div>

                    <div class="preview">
                        <img src="../<?php echo $user['aadhaar_image']; ?>" alt="Aadhaar">
                        <div>
                            <label>Update Aadhaar Image</label>
                            <input type="file" name="aadhaar_image">
                        </div>
                    </div>

                    <div class="preview">
                        <img src="../<?php echo $user['pan_image']; ?>" alt="PAN">
                        <div>
                            <label>Update PAN Image</label>
                            <input type="file" name="pan_image">
                        </div>
                    </div>

                    <div class="preview">
                        <img src="../<?php echo $user['signature_image']; ?>" alt="Signature">
                        <div>
                            <label>Update Signature</label>
                            <input type="file" name="signature_image">
                        </div>
                    </div>
                </div>

                <button type="submit" name="update" class="btn-submit"><i class="fa-solid fa-floppy-disk"></i> Update User Record</button>
                <a href="admin_view_user.php?id=<?php echo $user_id; ?>" class="btn-view"><i class="fa-solid fa-eye"></i> View Full Profile Details</a>
            </form>
        </div>

    </div>
</div>

    <script src="https://cdn.jsdelivr.net/npm/tsparticles@2.12.0/tsparticles.bundle.min.js"></script>
    <script src="assets/js/particles-config.js"></script>
    <script>initParticles('admin');</script>
</body>
</html>