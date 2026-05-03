<?php
session_start();
include "config/database.php";

if(!isset($_SESSION['loan_otp'])){
    echo "<script>window.location='loan_apply.php';</script>";
    exit();
}

$message = "";

if(isset($_POST['verify'])){
    $otp = $_POST['otp'];
    if($otp == $_SESSION['loan_otp']){
        $user_id = $_SESSION['user_id'];
        if(!isset($_SESSION['loan_data'])){
            die("Loan session data missing.");
        }

        $data = $_SESSION['loan_data'];
        $type = $conn->real_escape_string($data['type']);
        $amount = $data['amount'];
        $months = $data['months'];
        $interest = $data['interest'];
        $credit = $data['credit_score'];
        $risk = $conn->real_escape_string($data['risk']);

        /* EMI FORMULA */
        $R = $interest / 12 / 100;
        $emi = ($amount * $R * pow(1 + $R, $months)) / (pow(1 + $R, $months) - 1);

        /* INSERT LOAN */
        $query = "
            INSERT INTO loans
            (user_id, loan_type, amount, interest_rate, emi_amount, 
            remaining_amount, total_months, credit_score, status)
            VALUES
            ($user_id, '$type', $amount, $interest, $emi, 
            $amount, $months, $credit, 'pending')
        ";

        if(!$conn->query($query)){
            die("Insert Error: " . $conn->error);
        }

        unset($_SESSION['loan_otp']);
        unset($_SESSION['loan_data']);

        echo "<script>
                alert('Loan Application Submitted Successfully');
                window.location='user_dashboard.php';
              </script>";
        exit();
    } else {
        $message = "Invalid OTP verification code.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verify Loan - NB Secure Bank</title>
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
        .error-msg { color: #fca5a5; font-size: 0.85rem; margin-bottom: 15px; }
    </style>
</head>
<body>
    <div id="tsparticles" style="position: fixed; top: 0; left: 0; width: 100%; height: 100%; z-index: -1; pointer-events: none;"></div>
<div class="otp-card">
    <div style="width: 60px; height: 60px; background: rgba(37,99,235,0.1); border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 20px;">
        <i class="fa-solid fa-signature" style="color: var(--primary); font-size: 1.5rem;"></i>
    </div>
    <h2 style="color: white; margin-bottom: 8px;">Finalize Application</h2>
    <p style="color: var(--text-muted); font-size: 0.9rem; margin-bottom: 30px;">Input the 6-digit confirmation code sent to your email to sign your loan digital application.</p>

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

        <div class="timer-text">
            Wait <span id="countdown">30</span>s for resend option
        </div>

        <button type="submit" name="verify" class="submit-btn" style="margin-top: 10px;">Authorize Application</button>
        
        <a href="loan_apply.php" id="resendBtn" style="color: var(--primary); font-weight: 600; font-size: 0.9rem; margin-top: 20px; text-decoration: none; display: none;">Re-apply (Cancel this session)</a>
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

    let timeLeft = 30;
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