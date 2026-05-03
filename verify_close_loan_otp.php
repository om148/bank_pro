<?php
session_start();
include "config/database.php";
include "includes/send_mail.php";
include "includes/email_template.php";

if(!isset($_SESSION['user_id'])){
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

if(!isset($_SESSION['close_loan_id'])){
    header("Location: user_loans.php");
    exit();
}

$loan_id = $_SESSION['close_loan_id'];
$message = "";

/* VERIFY OTP */
if(isset($_POST['verify'])){
    $otp = $_POST['otp'];
    if($otp == $_SESSION['close_loan_otp']){
        /* GET LOAN */
        $loan = $conn->query("
            SELECT remaining_amount,amount
            FROM loans
            WHERE id=$loan_id
            AND user_id=$user_id
        ");

        if($loan->num_rows == 0){
            die("Loan not found");
        }

        $data = $loan->fetch_assoc();
        $amount = $data['remaining_amount'];
        if($amount <= 0){
            $amount = $data['amount'];
        }

        /* MAKE AMOUNT NEGATIVE for ledger */
        $repay = -abs($amount);

        /* INSERT TRANSACTION */
        $conn->query("
            INSERT INTO transactions
            (user_id,type,amount,status)
            VALUES
            ($user_id,'loan_repayment',$repay,'approved')
        ");

        /* CLOSE LOAN */
        $conn->query("
            UPDATE loans
            SET status='completed',
            remaining_amount=0
            WHERE id=$loan_id
        ");

        /* CLEAR SESSION */
        unset($_SESSION['close_loan_otp']);
        unset($_SESSION['close_loan_id']);

        echo "<script>
                alert('Loan Closed Successfully');
                window.location='user_dashboard.php';
              </script>";
        exit();
    } else {
        $message = "Invalid closure authorization code.";
    }
}

/* RESEND OTP */
if(isset($_POST['resend'])){
    $result = $conn->query("SELECT full_name,email FROM users WHERE id=$user_id");
    $user = $result->fetch_assoc();
    $otp = rand(100000, 999999);
    $_SESSION['close_loan_otp'] = $otp;

    $content = "
    <p>Dear <b>{$user['full_name']}</b>,</p>
    <p>You have requested to foreclose your loan account.</p>
    <p>Your Closure Authorization OTP:</p>
    <h2 style='letter-spacing: 12px; color: #2563eb; text-align:center;'>$otp</h2>
    <p>Please enter this code to confirm complete repayment and closure of your loan.</p>
    ";
    $email_html = bankEmailTemplate("Loan Closure OTP", $content);
    sendMail($user['email'], "Loan Closure OTP", $email_html);
    $message = "New authorization code sent to your email.";
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Authorize Closure - NB Secure Bank</title>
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
        .error-msg { color: #fca5a5; font-size: 0.85rem; margin-bottom: 20px; }
    </style>
</head>
<body>
    <div id="tsparticles" style="position: fixed; top: 0; left: 0; width: 100%; height: 100%; z-index: -1; pointer-events: none;"></div>
<div class="otp-card">
    <div style="width: 60px; height: 60px; background: rgba(239, 68, 68, 0.1); border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 20px;">
        <i class="fa-solid fa-lock-open" style="color: #f87171; font-size: 1.5rem;"></i>
    </div>
    <h2 style="color: white; margin-bottom: 8px;">Foreclose Loan</h2>
    <p style="color: var(--text-muted); font-size: 0.9rem; margin-bottom: 30px;">Input the foreclosure authorization code to settle your remaining principal and close this account.</p>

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

        <button type="submit" name="verify" class="submit-btn" style="margin-top: 10px;">Confirm & Foreclose</button>
        
        <button type="submit" name="resend" style="background: none; border: none; color: var(--primary); font-weight: 600; font-size: 0.9rem; margin-top: 25px; cursor: pointer;">Didn't receive code? Resend Email</button>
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
```