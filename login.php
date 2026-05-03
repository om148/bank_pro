<?php
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);

include "config/database.php";

if(isset($_POST['login'])){

    $email = $conn->real_escape_string($_POST['email']);
    $password = $_POST['password'];
    $captcha_input = $_POST['captcha'];

    if($captcha_input != $_SESSION['captcha']){
        echo "<script>alert('Invalid Captcha');</script>";
    } 
    else {

        $result = $conn->query("SELECT * FROM users WHERE email='$email'");

        if($result && $result->num_rows > 0){

            $user = $result->fetch_assoc();

            if(password_verify($password, $user['password'])){

                if($user['account_status'] == 'pending'){
                    echo "<script>alert('Your account is under admin verification.');</script>";
                }
                elseif($user['account_status'] == 'blocked'){
                    echo "<script>alert('Your account is blocked. Contact admin.');</script>";
                }
                else{
                    $_SESSION['user_id'] = $user['id'];
                    $_SESSION['user_name'] = $user['full_name'];
                    $_SESSION['account_number'] = $user['account_number'];

                    header("Location: user_dashboard.php");
                    exit();
                }

            } else {
                echo "<script>alert('Incorrect Password');</script>";
            }

        } else {
            echo "<script>alert('User not found');</script>";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - NB Secure Bank</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/tsparticles@2/tsparticles.bundle.min.js"></script>
    <style>
        :root {
            --primary: #2563eb;
            --primary-glow: rgba(37, 99, 235, 0.4);
            --dark-bg: #070012;
            --card-bg: rgba(255, 255, 255, 0.05);
            --glass-border: rgba(255, 255, 255, 0.1);
        }

        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Inter', sans-serif; }

        body {
            background-color: var(--dark-bg);
            color: white;
            display: flex; justify-content: center; align-items: center; min-height: 100vh;
            overflow-x: hidden;
            position: relative;
        }

        #tsparticles { position: fixed; top: 0; left: 0; width: 100%; height: 100%; z-index: -1; }

        .login-box {
            width: 440px;
            max-width: 95%;
            margin: 40px auto;
            background: var(--card-bg);
            backdrop-filter: blur(15px);
            border: 1px solid var(--glass-border);
            border-radius: 20px;
            padding: 40px;
            box-shadow: 0 0 30px rgba(37, 99, 235, 0.15);
            text-align: center;
            z-index: 10;
            animation: floatUp 0.6s ease-out;
        }

        .logo-icon {
            font-size: 3rem; color: var(--primary); margin-bottom: 15px;
            filter: drop-shadow(0 0 10px var(--primary-glow));
        }

        h2 { font-weight: 600; letter-spacing: 0.5px; margin-bottom: 5px; }
        p.subtitle { color: #888; font-size: 0.95rem; margin-bottom: 30px; }

        .input-group { position: relative; margin-bottom: 20px; text-align: left; }
        .input-group i.field-icon {
            position: absolute; left: 16px; top: 50%; transform: translateY(-50%);
            color: #888; font-size: 1.1rem; transition: 0.3s; pointer-events: none;
        }
        
        input {
            width: 100%; padding: 15px 15px 15px 45px;
            background: rgba(0,0,0,0.2); border: 1px solid var(--glass-border);
            border-radius: 12px; color: white; font-size: 1rem; outline: none;
            transition: 0.3s;
        }
        input:focus {
            border-color: var(--primary); background: rgba(0,0,0,0.4);
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.15);
        }
        input:focus + i.field-icon, input:not(:placeholder-shown) + i.field-icon { color: var(--primary); }

        .captcha-wrapper {
            display: flex; align-items: center; justify-content: space-between; gap: 10px; margin-bottom: 20px;
            background: rgba(0,0,0,0.2); border: 1px solid var(--glass-border); border-radius: 12px; padding: 5px;
        }
        .captcha-wrapper img {
            border-radius: 8px; height: 50px; flex-grow: 1; object-fit: contain; mix-blend-mode: lighten;
        }
        .refresh-btn {
            background: rgba(255,255,255,0.05); border: 1px solid var(--glass-border); color: white;
            padding: 0; width: 50px; height: 50px; border-radius: 8px; cursor: pointer; transition: 0.3s;
            display: flex; align-items: center; justify-content: center; font-size: 1.2rem;
        }
        .refresh-btn:hover { background: rgba(255,255,255,0.1); color: var(--primary); }

        .btn-submit {
            width: 100%; padding: 15px; margin-top: 10px;
            background: var(--primary); color: #fff;
            border: none; border-radius: 12px; font-weight: 700; font-size: 1.05rem;
            cursor: pointer; transition: 0.3s; display: flex; align-items: center; justify-content: center; gap: 8px;
        }
        .btn-submit:hover {
            transform: translateY(-2px); box-shadow: 0 5px 20px var(--primary-glow);
        }

        .link-group { margin-top: 25px; display: flex; flex-direction: column; gap: 10px; }
        .form-link { color: #888; text-decoration: none; font-size: 0.9rem; transition: 0.3s; }
        .form-link:hover { color: var(--primary); }

        .back-link {
            display: inline-block; margin-top: 25px; color: #666; text-decoration: none;
            font-size: 0.9rem; transition: 0.3s; padding-top: 20px; border-top: 1px solid var(--glass-border); width: 100%;
        }
        .back-link:hover { color: white; }

        @keyframes floatUp {
            from { opacity: 0; transform: translateY(30px); }
            to { opacity: 1; transform: translateY(0); }
        }
    </style>
</head>
<body>

<div id="tsparticles"></div>

<div class="login-box">
    <div class="logo-icon"><i class="fa-solid fa-building-columns"></i></div>
    <h2>WELCOME BACK</h2>
    <p class="subtitle">Secure Banking Portal</p>

    <form method="POST">
        <div class="input-group">
            <input type="email" name="email" placeholder="Email Address" required>
            <i class="fa-solid fa-envelope field-icon"></i>
        </div>
        
        <div class="input-group">
            <input type="password" name="password" placeholder="Password" required>
            <i class="fa-solid fa-lock field-icon"></i>
        </div>

        <div class="captcha-wrapper">
            <img src="captcha.php" id="captcha-img" alt="CAPTCHA">
            <button type="button" onclick="refreshCaptcha()" class="refresh-btn" title="Reload Captcha"><i class="fa-solid fa-arrows-rotate"></i></button>
        </div>
        <div class="input-group">
            <input type="text" name="captcha" placeholder="Enter Captcha Code" required autocomplete="off">
            <i class="fa-solid fa-shield-halved field-icon"></i>
        </div>

        <button type="submit" name="login" class="btn-submit">
            Login to Dashboard <i class="fa-solid fa-arrow-right-to-bracket"></i>
        </button>
    </form>

    <div class="link-group">
        <a href="forgot_password.php" class="form-link">Forgot Password?</a>
        <a href="register.php" class="form-link">Don't have an account? Register Now</a>
    </div>

    <a href="index.php" class="back-link"><i class="fa-solid fa-arrow-left"></i> Return to Main Site</a>
</div>

    <script src="https://cdn.jsdelivr.net/npm/tsparticles@2.12.0/tsparticles.bundle.min.js"></script>
    <script src="assets/js/particles-config.js"></script>
    <script>
        function refreshCaptcha(){
            document.getElementById("captcha-img").src = "captcha.php?" + Date.now();
        }
        initParticles('user');
    </script>

</body>
</html>