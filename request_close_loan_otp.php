<?php
session_start();

include "config/database.php";
include "includes/send_mail.php";
include "includes/email_template.php";

$user_id=$_SESSION['user_id'];
$loan_id=intval($_POST['loan_id']);

$loan=$conn->query("SELECT * FROM loans WHERE id=$loan_id")->fetch_assoc();

$remaining=$loan['remaining_amount'];

$otp=rand(100000,999999);

$_SESSION['close_otp']=$otp;
$_SESSION['close_loan']=$loan_id;
$_SESSION['close_amount']=$remaining;

$user=$conn->query("SELECT email FROM users WHERE id=$user_id")->fetch_assoc();

$content="<h3>Loan Closure OTP</h3><h2>$otp</h2>";

$message=bankEmailTemplate("Loan Closure OTP",$content);

sendMail($user['email'],"Loan Closure OTP",$message);

header("Location: verify_close_loan_otp.php");
exit();
?>