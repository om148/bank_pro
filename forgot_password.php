<?php
session_start();
include "config/database.php";
include "includes/send_mail.php";
include "includes/email_template.php";

$msg = "";
$success = false;

if(isset($_POST['send_otp'])){
    $email = $conn->real_escape_string($_POST['email']);
    $user = $conn->query("SELECT * FROM users WHERE email='$email'");

    if($user->num_rows > 0){
        $res = $user->fetch_assoc();
        $otp = rand(100000, 999999);
        $expiry = date("Y-m-d H:i:s", strtotime("+10 minutes"));

        $conn->query("UPDATE users SET otp_code='$otp', otp_expiry='$expiry' WHERE email='$email'");
        $_SESSION['reset_email'] = $email;

        /* EMAIL */
        $content = "
        <p>Dear <b>{$res['full_name']}</b>,</p>
        <p>We received a request to reset your NB Secure Bank password.</p>
        <p>Your Password Reset OTP is:</p>
        <h2 style='letter-spacing: 12px; color: #2563eb; text-align:center;'>$otp</h2>
        <p>This code is valid for 10 minutes. If you did not request this, please ignore this email.</p>
        ";
        $email_html = bankEmailTemplate("Password Reset Verification", $content);
        sendMail($email, "Reset Password OTP - NB Secure Bank", $email_html);

        $success = true;
    } else {
        $msg = "No account associated with that email address.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password - NB Secure Bank</title>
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
        .auth-container {
            position: relative;
            z-index: 10;
            width: 100%;
            max-width: 420px;
            padding: 40px;
            background: rgba(255, 255, 255, 0.03);
            border: 1px solid rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(20px);
            border-radius: 32px;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.5);
            text-align: center;
        }
        .logo-area i {
            font-size: 3rem;
            color: var(--primary);
            margin-bottom: 20px;
            filter: drop-shadow(0 0 15px var(--primary-glow));
        }
        .auth-container h2 {
            color: white;
            font-size: 2rem;
            margin-bottom: 10px;
            font-weight: 700;
        }
        .auth-container p {
            color: var(--text-muted);
            font-size: 0.95rem;
            margin-bottom: 30px;
        }
        .error-msg {
            background: rgba(239, 68, 68, 0.1);
            border: 1px solid #ef4444;
            color: #fca5a5;
            padding: 12px;
            border-radius: 12px;
            margin-bottom: 20px;
            font-size: 0.85rem;
        }
        .input-group {
            position: relative;
            margin-bottom: 20px;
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
            background: rgba(255, 255, 255, 0.08);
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
        .back-link {
            display: inline-block;
            margin-top: 25px;
            color: var(--text-muted);
            text-decoration: none;
            font-size: 0.9rem;
            transition: 0.3s;
        }
        .back-link:hover {
            color: var(--primary);
        }
    </style>
</head>
<body>
    <div id="tsparticles" style="position: fixed; top: 0; left: 0; width: 100%; height: 100%; z-index: -1; pointer-events: none;"></div>
<div class="background-glow" style="top: -10%; right: -10%;"></div>
<div class="background-glow" style="bottom: -10%; left: -10%;"></div>

<div class="auth-container">
    <div class="logo-area">
        <i class="fa-solid fa-key-skeleton"></i>
    </div>
    <h2>Forgot Password?</h2>
    <p>Don't worry! Enter your email and we'll send you a recovery code.</p>

    <?php if($msg){ ?>
        <div class="error-msg"><i class="fa-solid fa-circle-exclamation"></i> <?php echo $msg; ?></div>
    <?php } ?>

    <form method="POST">
        <div class="input-group">
            <i class="fa-solid fa-envelope"></i>
            <input type="email" name="email" placeholder="Recovery Email" required autofocus>
        </div>
        <button type="submit" name="send_otp" class="submit-btn">Send Recovery Code</button>
    </form>

    <a href="login.php" class="back-link"><i class="fa-solid fa-arrow-left"></i> Back to Login</a>
</div>

<?php if($success){ ?>
    <script>
        alert("Verification code has been sent to your email.");
        window.location="verify_otp.php";
    </script>
<?php } ?>

    <script src="https://cdn.jsdelivr.net/npm/tsparticles@2.12.0/tsparticles.bundle.min.js"></script>
    <script src="assets/js/particles-config.js"></script>
    <script>initParticles('user');</script>
</body>
</html>