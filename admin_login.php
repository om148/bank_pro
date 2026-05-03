<?php
session_start();
include "config/database.php";

if(isset($_POST['login'])){

    $username = $_POST['username'];
    $password = $_POST['password'];

    $result = $conn->query("SELECT * FROM admins WHERE username='$username'");

    if($result->num_rows > 0){
        $admin = $result->fetch_assoc();

        if(password_verify($password, $admin['password'])){
            $_SESSION['admin_id'] = $admin['id'];
            $_SESSION['admin_name'] = $admin['username'];
            header("Location: admin_dashboard.php");
            exit();
        } else {
            echo "<script>alert('Wrong Password');</script>";
        }
    } else {
        echo "<script>alert('Admin not found');</script>";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Portal - NB Secure Bank</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/tsparticles@2/tsparticles.bundle.min.js"></script>
    <style>
        :root {
            --primary: #00c3ff;
            --primary-glow: rgba(0, 195, 255, 0.4);
            --dark-bg: #070012;
            --card-bg: rgba(255, 255, 255, 0.05);
            --glass-border: rgba(255, 255, 255, 0.1);
        }

        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Inter', sans-serif; }

        body {
            background-color: var(--dark-bg);
            color: white;
            display: flex; justify-content: center; align-items: center; min-height: 100vh;
            overflow: hidden;
        }

        #tsparticles { position: absolute; top: 0; left: 0; width: 100%; height: 100%; z-index: -1; }

        .login-box {
            width: 420px;
            background: var(--card-bg);
            backdrop-filter: blur(15px);
            border: 1px solid var(--glass-border);
            border-radius: 20px;
            padding: 40px;
            box-shadow: 0 0 30px rgba(0, 195, 255, 0.15);
            text-align: center;
            z-index: 10;
            animation: floatUp 0.6s ease-out;
        }

        .logo-icon {
            font-size: 3rem; color: var(--primary); margin-bottom: 15px;
            filter: drop-shadow(0 0 10px var(--primary-glow));
        }

        h2 { font-weight: 600; letter-spacing: 1px; margin-bottom: 5px; }
        p.subtitle { color: #888; font-size: 0.9rem; margin-bottom: 30px; }

        .input-group { position: relative; margin-bottom: 20px; }
        .input-group i {
            position: absolute; left: 16px; top: 50%; transform: translateY(-50%);
            color: #888; font-size: 1.1rem; transition: 0.3s;
        }
        
        input {
            width: 100%; padding: 15px 15px 15px 45px;
            background: rgba(0,0,0,0.2); border: 1px solid var(--glass-border);
            border-radius: 12px; color: white; font-size: 1rem; outline: none;
            transition: 0.3s;
        }
        input:focus {
            border-color: var(--primary); background: rgba(0,0,0,0.4);
            box-shadow: 0 0 0 3px rgba(0, 195, 255, 0.15);
        }
        input:focus + i { color: var(--primary); }

        .btn-submit {
            width: 100%; padding: 15px; margin-top: 10px;
            background: var(--primary); color: #000;
            border: none; border-radius: 12px; font-weight: 700; font-size: 1.05rem;
            cursor: pointer; transition: 0.3s; display: flex; align-items: center; justify-content: center; gap: 8px;
        }
        .btn-submit:hover {
            transform: translateY(-2px); box-shadow: 0 5px 20px var(--primary-glow);
        }

        .back-link {
            display: inline-block; margin-top: 25px; color: #888; text-decoration: none;
            font-size: 0.9rem; transition: 0.3s;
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
    <div class="logo-icon"><i class="fa-solid fa-user-shield"></i></div>
    <h2>ADMIN PORTAL</h2>
    <p class="subtitle">Secure System Access</p>

    <form method="POST">
        <div class="input-group">
            <input type="text" name="username" placeholder="Admin Username" required>
            <i class="fa-solid fa-user-tie"></i>
        </div>
        
        <div class="input-group">
            <input type="password" name="password" placeholder="Passcode" required>
            <i class="fa-solid fa-key"></i>
        </div>

        <button type="submit" name="login" class="btn-submit">
            Authenticate <i class="fa-solid fa-right-to-bracket"></i>
        </button>
    </form>

    <a href="index.php" class="back-link"><i class="fa-solid fa-arrow-left"></i> Return to Main Site</a>
</div>

    <script src="https://cdn.jsdelivr.net/npm/tsparticles@2.12.0/tsparticles.bundle.min.js"></script>
    <script src="assets/js/particles-config.js"></script>
    <script>initParticles('admin');</script>
</body>
</html>