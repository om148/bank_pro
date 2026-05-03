<?php
session_start();
include "config/database.php";
include "includes/send_mail.php";

if(!isset($_SESSION['user_id'])){
header("Location: login.php");
exit();
}

$user_id = $_SESSION['user_id'];
$loan_id = $_POST['loan_id'];

$otp = rand(100000,999999);

$_SESSION['emi_otp'] = $otp;
$_SESSION['emi_loan_id'] = $loan_id;

/* GET USER EMAIL */

$user = $conn->query("
SELECT email,full_name
FROM users
WHERE id=$user_id
")->fetch_assoc();

/* EMAIL MESSAGE */

$message = "
<h3>EMI Payment OTP</h3>

<p>Dear {$user['full_name']},</p>

<p>Your OTP for EMI payment is:</p>

<h2>$otp</h2>
";

sendMail($user['email'],"EMI Payment OTP",$message);

/* REDIRECT */

header("Location: verify_emi_otp.php");
exit();
?>