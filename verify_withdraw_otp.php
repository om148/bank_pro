<?php
session_start();
include "config/database.php";
include "includes/send_mail.php";
include "includes/email_template.php";

if(!isset($_SESSION['withdraw_otp'])){
    header("Location: withdraw.php");
    exit();
}

/* ===============================
   VERIFY OTP
================================= */
if(isset($_POST['verify'])){
    $entered = $_POST['otp'];
    if($entered == $_SESSION['withdraw_otp']){
        $user_id = $_SESSION['user_id'];
        $amount = $_SESSION['withdraw_amount'];

        $conn->query("
            INSERT INTO transactions (user_id,type,amount,status)
            VALUES ($user_id,'withdraw',$amount,'pending')
        ");

        unset($_SESSION['withdraw_otp']);
        unset($_SESSION['withdraw_amount']);

        echo "<script>
                alert('Withdrawal Request Submitted');
                window.location='user_dashboard.php';
              </script>";
        exit();
    } else {
        echo "<script>alert('Invalid OTP');</script>";
    }
}

/* ===============================
   RESEND OTP
================================= */
if(isset($_POST['resend'])){
    $user_id = $_SESSION['user_id'];
    $user = $conn->query("SELECT full_name,email FROM users WHERE id=$user_id")->fetch_assoc();
    $otp = rand(100000, 999999);
    $_SESSION['withdraw_otp'] = $otp;

    $content = "
    <p>Dear <b>{$user['full_name']}</b>,</p>
    <p>Your new withdrawal OTP is:</p>
    <h2 style='letter-spacing: 12px; color: #2563eb; text-align:center;'>$otp</h2>
    <p>Please use this OTP to verify your withdrawal request.</p>
    ";
    $message = bankEmailTemplate("Withdraw OTP Verification", $content);
    sendMail($user['email'], "Withdraw OTP - NB Secure Bank", $message);
    echo "<script>alert('New OTP Sent to Email');</script>";
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verify Transaction - NB Secure Bank</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/user.css">
    <style>
        body {
            display: flex;
            justify-content: center;
            align-items: center;
            height: 100vh;
            background: #020617;
            margin: 0;
        }
        .otp-card {
            width: 400px;
            padding: 40px;
            background: var(--card-bg);
            border: 1px solid var(--glass-border);
            border-radius: 24px;
            backdrop-filter: blur(20px);
            box-shadow: 0 20px 50px rgba(0,0,0,0.5);
            text-align: center;
        }
        .otp-inputs {
            display: flex;
            gap: 12px;
            justify-content: center;
            margin: 30px 0;
        }
        .otp-inputs input {
            width: 45px;
            height: 55px;
            text-align: center;
            font-size: 1.5rem;
            font-weight: 700;
            background: rgba(255,255,255,0.05);
            border: 1px solid var(--glass-border);
            border-radius: 12px;
            color: white;
            transition: 0.3s;
        }
        .otp-inputs input:focus {
            border-color: var(--primary);
            background: rgba(37, 99, 235, 0.1);
            outline: none;
            box-shadow: 0 0 15px var(--primary-glow);
        }
        .timer-text {
            color: var(--text-muted);
            font-size: 0.9rem;
            margin-bottom: 25px;
        }
        .timer-text span { color: var(--secondary); font-weight: 600; }
    </style>
</head>
<body>
    <div id="tsparticles" style="position: fixed; top: 0; left: 0; width: 100%; height: 100%; z-index: -1; pointer-events: none;"></div>
<div class="otp-card">
    <div style="width: 60px; height: 60px; background: rgba(37,99,235,0.1); border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 20px;">
        <i class="fa-solid fa-shield-check" style="color: var(--primary); font-size: 1.5rem;"></i>
    </div>
    <h2 style="color: white; margin-bottom: 8px;">Security Verification</h2>
    <p style="color: var(--text-muted); font-size: 0.9rem; margin-bottom: 30px;">We've sent a 6-digit code to your email.<br>Please enter it below to authorize this withdrawal.</p>

    <form method="POST" id="otpForm">
        <div class="otp-inputs">
            <input type="text" maxlength="1" class="otp-digit" required autofocus>
            <input type="text" maxlength="1" class="otp-digit" required>
            <input type="text" maxlength="1" class="otp-digit" required>
            <input type="text" maxlength="1" class="otp-digit" required>
            <input type="text" maxlength="1" class="otp-digit" required>
            <input type="text" maxlength="1" class="otp-digit" required>
        </div>
        <input type="hidden" name="otp" id="fullOtp">

        <div class="timer-text">
            Code expires in <span id="countdown">60</span> seconds
        </div>

        <button type="submit" name="verify" class="submit-btn">Verify and Withdraw</button>
        
        <button type="submit" name="resend" id="resendBtn" style="background: none; border: none; color: var(--primary); font-weight: 600; font-size: 0.9rem; margin-top: 20px; cursor: pointer; display: none;">Didn't receive code? Resend Email</button>
    </form>
</div>

<script>
    const inputs = document.querySelectorAll('.otp-digit');
    const fullOtp = document.getElementById('fullOtp');

    inputs.forEach((input, index) => {
        input.addEventListener('input', (e) => {
            if (e.target.value.length === 1 && index < inputs.length - 1) {
                inputs[index + 1].focus();
            }
            updateFullOtp();
        });

        input.addEventListener('keydown', (e) => {
            if (e.key === 'Backspace' && e.target.value === '' && index > 0) {
                inputs[index - 1].focus();
            }
        });
    });

    function updateFullOtp() {
        let code = '';
        inputs.forEach(i => code += i.value);
        fullOtp.value = code;
    }

    let timeLeft = 60;
    const timerElement = document.getElementById('countdown');
    const resendBtn = document.getElementById('resendBtn');

    const interval = setInterval(() => {
        timeLeft--;
        timerElement.innerText = timeLeft;
        if (timeLeft <= 0) {
            clearInterval(interval);
            timerElement.parentElement.style.display = 'none';
            resendBtn.style.display = 'inline-block';
        }
    }, 1000);
</script>

    <script src="https://cdn.jsdelivr.net/npm/tsparticles@2.12.0/tsparticles.bundle.min.js"></script>
    <script src="assets/js/particles-config.js"></script>
    <script>initParticles('user');</script>
</body>
</html>