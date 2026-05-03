<?php
session_start();
include "config/database.php";

if(!isset($_SESSION['user_id'])){
header("Location: login.php");
exit();
}

$user_id = $_SESSION['user_id'];

$loans = $conn->query("
SELECT * FROM loans
WHERE user_id=$user_id
ORDER BY created_at DESC
");
?>

<!DOCTYPE html>
<html>
<head>
<title>My Loans</title>

<style>

body{
font-family:Segoe UI;
background:#070012;
color:white;
padding:40px;
}

.loan-card{
background:rgba(255,255,255,0.05);
padding:25px;
border-radius:12px;
margin-bottom:20px;
}

button{
padding:10px 15px;
border:none;
border-radius:8px;
cursor:pointer;
}

.pay{background:#00ff9c;color:black;}
.close{background:#ffaa00;color:black;}

</style>

</head>

<body>

<h2>My Loan Information</h2>

<?php
while($loan = $loans->fetch_assoc()){
?>

<div class="loan-card">

<h3>Loan Amount: ₹<?php echo number_format($loan['amount'],2); ?></h3>

<p>EMI: ₹<?php echo number_format($loan['emi_amount'],2); ?></p>

<p>Remaining: ₹<?php echo number_format($loan['remaining_amount'],2); ?></p>

<p>Status: <?php echo strtoupper($loan['status']); ?></p>

<?php if($loan['status']=="approved"){ ?>

<form action="request_emi_otp.php" method="POST" style="display:inline;">
<input type="hidden" name="loan_id" value="<?php echo $loan['id']; ?>">
<button class="pay">Pay EMI</button>
</form>

<form action="request_close_loan_otp.php" method="POST" style="display:inline;">
<input type="hidden" name="loan_id" value="<?php echo $loan['id']; ?>">
<button class="close">Close Loan</button>
</form>

<?php } ?>

</div>

<?php } ?>

</body>
</html>