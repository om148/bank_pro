<?php
session_start();
include "config/database.php";

if(!isset($_SESSION['reset_email'])){
    header("Location: forgot_password.php");
    exit();
}

$email = $_SESSION['reset_email'];
$message = "";

if(isset($_POST['verify'])){
    $otp = $_POST['otp'];
    $user = $conn->query("SELECT * FROM users WHERE email='$email'")->fetch_assoc();

    if($user && $user['otp_code'] == $otp && strtotime($user['otp_expiry']) > time()){
        $_SESSION['otp_verified'] = true;
        header("Location: reset_password.php");
        exit();
    } else {
        $message = "Invalid or expired recovery code.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verify Recovery - NB Secure Bank</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/styles.css">
    <style>
        body {
            display: flex;
            justify-content: center;
            align-items: center;
            height: 100vh;
            background: #020617;
            margin: 0;
            overflow: hidden;
        }
        .otp-card {
            position: relative;
            z-index: 10;
            width: 420px;
            padding: 45px;
            background: rgba(255, 255, 255, 0.03);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 32px;
            backdrop-filter: blur(20px);
            box-shadow: 0 25px 50px rgba(0,0,0,0.5);
            text-align: center;
        }
        .otp-inputs {
            display: flex;
            gap: 12px;
            justify-content: center;
            margin: 35px 0;
        }
        .otp-inputs input {
            width: 48px;
            height: 58px;
            text-align: center;
            font-size: 1.6rem;
            font-weight: 700;
            background: rgba(255,255,255,0.05);
            border: 1px solid rgba(255,255,255,0.1);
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
        .error-msg { color: #fca5a5; font-size: 0.85rem; margin-bottom: 20px; }
        .submit-btn {
            width: 100%;
            padding: 16px;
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
    </style>
</head>
<body>
    <div id="tsparticles" style="position: fixed; top: 0; left: 0; width: 100%; height: 100%; z-index: -1; pointer-events: none;"></div>
<div class="background-glow" style="top: -10%; right: -10%;"></div>
<div class="background-glow" style="bottom: -10%; left: -10%;"></div>

<div class="otp-card">
    <div style="width: 70px; height: 70px; background: rgba(37,99,235,0.1); border-radius: 20px; display: flex; align-items: center; justify-content: center; margin: 0 auto 25px; transform: rotate(10deg);">
        <i class="fa-solid fa-shield-check" style="color: var(--primary); font-size: 2rem;"></i>
    </div>
    <h2 style="color: white; margin-bottom: 8px; font-weight: 700; font-size: 1.8rem;">Verify Identity</h2>
    <p style="color: var(--text-muted); font-size: 0.95rem;">Enter the 6-digit recovery code sent to <b><?php echo $email; ?></b></p>

    <?php if($message){ ?>
        <p class="error-msg"><i class="fa-solid fa-circle-exclamation"></i> <?php echo $message; ?></p>
    <?php } ?>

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

        <button type="submit" name="verify" class="submit-btn" style="margin-top: 10px;">Confirm & Next</button>
        
        <p style="margin-top: 30px; font-size: 0.9rem; color: var(--text-muted);">
            Didn't receive code? <a href="forgot_password.php" style="color: var(--primary); text-decoration: none; font-weight: 600;">Resend Email</a>
        </p>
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
</script>

    <script src="https://cdn.jsdelivr.net/npm/tsparticles@2.12.0/tsparticles.bundle.min.js"></script>
    <script src="assets/js/particles-config.js"></script>
    <script>initParticles('user');</script>
</body>
</html>