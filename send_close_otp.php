<?php
session_start();

include "config/database.php";
include "includes/send_mail.php";
include "includes/email_template.php";
include "includes/balance.php";

if(!isset($_SESSION['user_id'])){
header("Location: login.php");
exit();
}

$user_id = $_SESSION['user_id'];

if(isset($_POST['loan_id'])){

$loan_id = intval($_POST['loan_id']);

/* FETCH LOAN */

$loan = $conn->query("
SELECT *
FROM loans
WHERE id=$loan_id
AND user_id=$user_id
")->fetch_assoc();

if(!$loan){
die("Loan not found");
}

$remaining = $loan['remaining_amount'];

/* CHECK BALANCE */

$balance = getUserBalance($conn,$user_id);

if($balance < $remaining){
die("Insufficient balance to close loan");
}

/* GENERATE OTP */

$otp = rand(100000,999999);

$_SESSION['close_loan_otp'] = $otp;
$_SESSION['close_loan_id'] = $loan_id;
$_SESSION['close_loan_amount'] = $remaining;

/* GET USER */

$user = $conn->query("
SELECT full_name,email
FROM users
WHERE id=$user_id
")->fetch_assoc();

/* EMAIL */

$content = "
<p>Dear <b>{$user['full_name']}</b></p>

<p>Your OTP to close your loan:</p>

<h2>$otp</h2>

<p>Amount to pay: ₹".number_format($remaining,2)."</p>
";

$message = bankEmailTemplate(
"Loan Closure OTP",
$content
);

sendMail(
$user['email'],
"Loan Closure OTP - NB Secure Bank",
$message
);

/* REDIRECT TO OTP PAGE */

header("Location: verify_close_loan_otp.php");
exit();

}
?>