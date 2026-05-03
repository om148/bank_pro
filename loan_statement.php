<?php
session_start();
require("fpdf/fpdf.php");
include "config/database.php";

if(!isset($_SESSION['user_id'])){
die("Login required");
}

$user_id = $_SESSION['user_id'];

if(!isset($_GET['id'])){
die("Invalid Request");
}

$loan_id = intval($_GET['id']);

$result = $conn->query("
SELECT *
FROM loans
WHERE id=$loan_id
AND user_id=$user_id
");

if(!$result || $result->num_rows==0){
die("Invalid Request");
}

$loan = $result->fetch_assoc();

/* PDF */

$pdf = new FPDF();
$pdf->AddPage();

/* HEADER */

$pdf->SetFillColor(0,150,255);
$pdf->Rect(0,0,220,30,"F");

$pdf->SetTextColor(255,255,255);
$pdf->SetFont("Arial","B",18);

$pdf->Cell(0,20,"NB Secure Bank",0,1,"C");

$pdf->SetFont("Arial","",11);
$pdf->Cell(0,-8,"Official Loan Statement",0,1,"C");

$pdf->Ln(15);

/* RESET COLOR */

$pdf->SetTextColor(0,0,0);

/* DATE */

$pdf->SetFont("Arial","",10);
$pdf->Cell(0,10,"Generated: ".date("d M Y"),0,1,"R");

$pdf->Ln(5);

/* LOAN INFO */

$pdf->SetFont("Arial","B",13);
$pdf->Cell(0,10,"Loan Details",0,1);

$pdf->SetFont("Arial","",11);

$pdf->Cell(60,8,"Loan ID");
$pdf->Cell(0,8,$loan['id'],0,1);

$pdf->Cell(60,8,"Loan Type");
$pdf->Cell(0,8,$loan['loan_type'],0,1);

$pdf->Cell(60,8,"Loan Amount");
$pdf->Cell(0,8,"Rs ".number_format($loan['amount'],2),0,1);

$pdf->Cell(60,8,"EMI Amount");
$pdf->Cell(0,8,"Rs ".number_format($loan['emi_amount'],2),0,1);

$pdf->Cell(60,8,"Total Months");
$pdf->Cell(0,8,$loan['total_months'],0,1);

$pdf->Cell(60,8,"Paid Months");
$pdf->Cell(0,8,$loan['paid_months'],0,1);

$pdf->Cell(60,8,"Remaining Amount");
$pdf->Cell(0,8,"Rs ".number_format($loan['remaining_amount'],2),0,1);

$pdf->Cell(60,8,"Loan Status");
$pdf->Cell(0,8,strtoupper($loan['status']),0,1);

$pdf->Ln(15);

/* EMI TABLE */

$pdf->SetFont("Arial","B",12);
$pdf->Cell(0,10,"EMI Payment Summary",0,1);

$pdf->SetFont("Arial","B",10);

$pdf->Cell(40,10,"EMI No",1);
$pdf->Cell(50,10,"Amount",1);
$pdf->Cell(50,10,"Status",1);
$pdf->Cell(50,10,"Remarks",1);
$pdf->Ln();

$pdf->SetFont("Arial","",10);

$total = $loan['total_months'];
$paid = $loan['paid_months'];

for($i=1;$i<=$total;$i++){

$status = ($i <= $paid) ? "Paid" : "Pending";

$pdf->Cell(40,8,"EMI ".$i,1);
$pdf->Cell(50,8,"Rs ".number_format($loan['emi_amount'],2),1);
$pdf->Cell(50,8,$status,1);
$pdf->Cell(50,8,"-",1);
$pdf->Ln();

}

$pdf->Ln(15);

/* FOOTER */

$pdf->SetFont("Arial","I",10);
$pdf->Cell(0,10,"This is a system generated document.",0,1,"C");

$pdf->Cell(0,10,"NB Secure Bank Pvt Ltd",0,1,"C");

$pdf->Output("D","Loan_Statement.pdf");