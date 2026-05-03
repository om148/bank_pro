<?php
session_start();
include "config/database.php";

if(!isset($_SESSION['otp_verified'])){
    header("Location: forgot_password.php");
    exit();
}

$email = $_SESSION['reset_email'];
$msg = "";

if(isset($_POST['reset'])){
    $password = password_hash($_POST['password'], PASSWORD_BCRYPT);

    $conn->query("
        UPDATE users 
        SET password='$password',
            otp_code=NULL,
            otp_expiry=NULL
        WHERE email='$email'
    ");

    session_destroy();
    echo "<script>
        alert('Password Reset Successful. Please login with your new credentials.');
        window.location='login.php';
    </script>";
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Set New Password - NB Secure Bank</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/styles.css">
    <style>
        body {
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            background: #020617;
            margin: 0;
            overflow: hidden;
        }
        .auth-card {
            position: relative;
            z-index: 10;
            width: 100%;
            max-width: 420px;
            padding: 45px;
            background: rgba(255, 255, 255, 0.03);
            border: 1px solid rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(20px);
            border-radius: 32px;
            box-shadow: 0 25px 50px rgba(0, 0, 0, 0.5);
            text-align: center;
        }
        .icon-circle {
            width: 70px;
            height: 70px;
            background: rgba(37,99,235,0.1);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 25px;
        }
        .icon-circle i {
            color: var(--primary);
            font-size: 1.8rem;
        }
        .auth-card h2 {
            color: white;
            font-size: 1.8rem;
            margin-bottom: 10px;
            font-weight: 700;
        }
        .auth-card p {
            color: var(--text-muted);
            font-size: 0.95rem;
            margin-bottom: 30px;
        }
        .input-group {
            position: relative;
            margin-bottom: 25px;
            text-align: left;
        }
        .input-group i {
            position: absolute;
            left: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--primary);
            opacity: 0.7;
        }
        .input-group input {
            width: 100%;
            padding: 15px 15px 15px 45px;
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 12px;
            color: white;
            font-size: 1rem;
            transition: 0.3s;
        }
        .input-group input:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 15px var(--primary-glow);
        }
        .submit-btn {
            width: 100%;
            padding: 15px;
            background: linear-gradient(135deg, var(--primary), var(--primary-dark));
            border: none;
            border-radius: 12px;
            color: white;
            font-weight: 700;
            font-size: 1rem;
            cursor: pointer;
            transition: 0.3s;
            box-shadow: 0 10px 20px -5px var(--primary-glow);
        }
        .submit-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 15px 30px -5px var(--primary-glow);
        }
    </style>
</head>
<body>
    <div id="tsparticles" style="position: fixed; top: 0; left: 0; width: 100%; height: 100%; z-index: -1; pointer-events: none;"></div>
<div class="background-glow" style="top: -10%; right: -10%;"></div>
<div class="background-glow" style="bottom: -10%; left: -10%;"></div>

<div class="auth-card">
    <div class="icon-circle">
        <i class="fa-solid fa-lock-keyhole"></i>
    </div>
    <h2>New Password</h2>
    <p>Please enter a strong, secure password for your account.</p>

    <form method="POST">
        <div class="input-group">
            <i class="fa-solid fa-shield-keyhole"></i>
            <input type="password" name="password" placeholder="Create New Password" required minlength="8" autofocus>
        </div>
        <button type="submit" name="reset" class="submit-btn">Reset Password</button>
    </form>
</div>

    <script src="https://cdn.jsdelivr.net/npm/tsparticles@2.12.0/tsparticles.bundle.min.js"></script>
    <script src="assets/js/particles-config.js"></script>
    <script>initParticles('user');</script>
</body>
</html>