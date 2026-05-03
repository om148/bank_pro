<?php
require('fpdf/fpdf.php');
include "config/database.php";
session_start();

if(!isset($_SESSION['user_id'])){
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

/* =========================
   FETCH USER
========================= */
$user = $conn->query("
    SELECT full_name, account_number 
    FROM users 
    WHERE id=$user_id
")->fetch_assoc();

/* =========================
   FETCH APPROVED TRANSACTIONS
========================= */
$transactions = $conn->query("
    SELECT * FROM transactions 
    WHERE user_id=$user_id 
    AND status='approved'
    ORDER BY created_at ASC
");

$running_balance = 0;
$data = [];

/* =========================
   PROCESS TRANSACTIONS
========================= */
while($row = $transactions->fetch_assoc()){

    $credit = 0;
    $debit = 0;
    $description = ucfirst(str_replace('_',' ',$row['type']));

    /* CREDIT TYPES */

if(in_array($row['type'],[
    'deposit',
    'transfer_in',
    'loan_credit',
    'admin_credit'
])){
    $credit = $row['amount'];
    $running_balance += $credit;
}

/* DEBIT TYPES */

elseif(in_array($row['type'],[
    'withdraw',
    'transfer_out',
    'loan_repayment',
    'loan_penalty',
    'admin_debit'
])){
    $debit = $row['amount'];
    $running_balance -= $debit;
}

    $data[] = [
        'date' => $row['created_at'],
        'description' => $description,
        'credit' => $credit,
        'debit' => $debit,
        'balance' => $running_balance
    ];
}


/* =========================
   PDF CLASS
========================= */
class PDF extends FPDF {

    function Header(){

    /* === Logo Centered === */
    $logoWidth = 30;
    $pageWidth = $this->GetPageWidth();
    $logoX = ($pageWidth - $logoWidth) / 2;

    $this->Image('assets/images/logo.png', $logoX, 8, $logoWidth);

    $this->Ln(25);

    /* === Bank Name === */
    $this->SetFont('Arial','B',20);
    $this->SetTextColor(0,0,128);
    $this->Cell(0,10,'NB Secure Bank',0,1,'C');

    /* === Divider Line === */
    $this->SetDrawColor(0,0,128);
    $this->SetLineWidth(0.5);
    $this->Line(10,$this->GetY(),200,$this->GetY());

    $this->Ln(10);
}


    function Footer(){
        $this->SetY(-15);
        $this->SetFont('Arial','I',8);
        $this->SetTextColor(100,100,100);
        $this->Cell(0,10,'System Generated Statement | Page '.$this->PageNo(),0,0,'C');
    }
}

/* =========================
   CREATE PDF
========================= */

$pdf = new PDF();
$pdf->AddPage();
$pdf->SetAutoPageBreak(true,20);

/* =========================
   CUSTOMER INFO
========================= */

$pdf->SetFont('Arial','B',11);
$pdf->SetTextColor(0,0,0);

$pdf->Cell(45,8,'Customer Name:');
$pdf->SetFont('Arial','',11);
$pdf->Cell(0,8,$user['full_name'],0,1);

$pdf->SetFont('Arial','B',11);
$pdf->Cell(45,8,'Account Number:');
$pdf->SetFont('Arial','',11);
$pdf->Cell(0,8,$user['account_number'],0,1);

$pdf->SetFont('Arial','B',11);
$pdf->Cell(45,8,'Statement Date:');
$pdf->SetFont('Arial','',11);
$pdf->Cell(0,8,date("d-m-Y"),0,1);

$pdf->Ln(8);

/* =========================
   TABLE HEADER
========================= */

$pdf->SetFont('Arial','B',10);
$pdf->SetFillColor(0,51,102);
$pdf->SetTextColor(255,255,255);

$pdf->Cell(28,8,'Date',1,0,'C',true);
$pdf->Cell(45,8,'Description',1,0,'C',true);
$pdf->Cell(30,8,'Credit (Rs)',1,0,'C',true);
$pdf->Cell(30,8,'Debit (Rs)',1,0,'C',true);
$pdf->Cell(37,8,'Balance (Rs)',1,1,'C',true);

/* =========================
   TABLE DATA
========================= */

$pdf->SetTextColor(0,0,0);
$pdf->SetFont('Arial','',9);

foreach($data as $row){

    $pdf->Cell(28,8,date("d-m-Y", strtotime($row['date'])),1);
    $pdf->Cell(45,8,$row['description'],1);
    $pdf->Cell(30,8,$row['credit'] ? number_format($row['credit'],2) : '-',1,0,'R');
    $pdf->Cell(30,8,$row['debit'] ? number_format($row['debit'],2) : '-',1,0,'R');
    $pdf->Cell(37,8,number_format($row['balance'],2),1,1,'R');
}

/* =========================
   OUTPUT
========================= */

$pdf->Output('D','NB_Secure_Bank_Statement.pdf');
?>
