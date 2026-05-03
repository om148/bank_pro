<?php

function getUserBalance($conn, $uid){

$query = $conn->query("
SELECT COALESCE(SUM(

CASE

/* MONEY ADDED */

WHEN type IN (
'deposit',
'transfer_in',
'loan_credit',
'admin_credit'
)
AND status='approved'
THEN amount


/* MONEY DEDUCTED */

WHEN type IN (
'withdraw',
'transfer_out',
'loan_repayment',
'loan_penalty',
'admin_debit'
)
AND status='approved'
THEN -amount


ELSE 0

END

),0) AS balance

FROM transactions
WHERE user_id=$uid
");

$row = $query->fetch_assoc();

return floatval($row['balance']);

}
?>