<?php
session_start();
include "config/database.php";

if(!isset($_SESSION['user_id'])){
    header("Location: login.php");
    exit();
}

$user_id = intval($_SESSION['user_id']);
$loan_id = intval($_POST['loan_id']);

/* FETCH LOAN */

$loan = $conn->query("
SELECT * FROM loans
WHERE id=$loan_id
AND user_id=$user_id
AND status='approved'
")->fetch_assoc();

if(!$loan){
    die("Loan not found");
}

$emi = $loan['emi_amount'];

/* INSERT EMI TRANSACTION */

$conn->query("
INSERT INTO transactions(user_id,type,amount,status)
VALUES($user_id,'loan_repayment',$emi,'approved')
");

/* UPDATE LOAN */

$conn->query("
UPDATE loans SET
paid_months = paid_months + 1,
remaining_amount = remaining_amount - $emi,
next_emi_date = DATE_ADD(next_emi_date, INTERVAL 1 MONTH)
WHERE id=$loan_id
");

/* CLOSE LOAN IF FINISHED */

$conn->query("
UPDATE loans
SET status='completed'
WHERE id=$loan_id
AND paid_months >= total_months
");

/* REDIRECT */

header("Location: user_loans.php");
exit();
?>