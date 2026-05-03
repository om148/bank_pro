<?php
session_start();
include "config/database.php";
include "includes/send_mail.php";
include "includes/email_template.php";

if(!isset($_SESSION['user_id'])){
    echo "<script>alert('Login First'); window.location='login.php';</script>";
    exit();
}

$user_id = $_SESSION['user_id'];
$msg = "";

/* FETCH USER */
$result = $conn->query("
    SELECT full_name,email,credit_score
    FROM users
    WHERE id=$user_id
");
$user = $result->fetch_assoc();
$credit_score = $user['credit_score'];

/* CREDIT SCORE LIMIT */
if($credit_score >= 750){
    $max = 1000000;
    $risk = "Low Risk";
    $risk_color = "#10b981";
}
elseif($credit_score >= 700){
    $max = 500000;
    $risk = "Medium Risk";
    $risk_color = "#f59e0b";
}
elseif($credit_score >= 650){
    $max = 200000;
    $risk = "High Risk";
    $risk_color = "#ef4444";
}
else{
    $max = 0;
    $risk = "Not Eligible";
    $risk_color = "#64748b";
}

if(isset($_POST['apply'])){
    $loan_type = $_POST['loan_type'];
    $amount = $_POST['amount'];
    $months = $_POST['months'];

    $rates = [
        "Personal" => 14,
        "Home" => 8,
        "Car" => 10,
        "Education" => 9
    ];

    $interest = $rates[$loan_type];

    if($credit_score < 650){
        $msg = "Credit score too low for loan application.";
    }
    elseif($amount > $max){
        $msg = "Maximum loan allowed: ₹" . number_format($max);
    }

    if(!$msg){
        $otp = rand(100000, 999999);
        $_SESSION['loan_otp'] = $otp;
        $_SESSION['loan_data'] = [
            "type" => $loan_type,
            "amount" => $amount,
            "months" => $months,
            "interest" => $interest,
            "risk" => $risk,
            "credit_score" => $credit_score
        ];

        /* EMAIL */
        $content = "
        <p>Dear <b>{$user['full_name']}</b>,</p>
        <p>You have initiated a loan application on NB Secure Bank.</p>
        <p>Your Verification OTP is:</p>
        <h2 style='letter-spacing: 12px; color: #2563eb; text-align:center;'>$otp</h2>
        <p>Please enter this OTP to proceed with your application.</p>
        ";
        $email_html = bankEmailTemplate("Loan OTP Verification", $content);
        sendMail($user['email'], "Loan OTP - NB Secure Bank", $email_html);

        echo "<script>window.location='verify_loan_otp.php';</script>";
        exit();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Apply for Loan - NB Secure Bank</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/user.css">
</head>
<body>
    <div id="tsparticles" style="position: fixed; top: 0; left: 0; width: 100%; height: 100%; z-index: -1; pointer-events: none;"></div>
<div class="dashboard-container">

    <!-- Sidebar -->
    <div class="sidebar">
        <h3><i class="fa-solid fa-building-columns"></i> <span>NB Secure</span></h3>
        
        <div class="sidebar-nav">
            <a href="user_dashboard.php"><i class="fa-solid fa-house"></i> <span>Dashboard</span></a>
            <a href="transfer.php"><i class="fa-solid fa-paper-plane"></i> <span>Transfer Money</span></a>
            <a href="deposit.php"><i class="fa-solid fa-piggy-bank"></i> <span>Deposit Funds</span></a>
            <a href="withdraw.php"><i class="fa-solid fa-money-bill-wave"></i> <span>Withdraw Funds</span></a>
            <a href="user_transactions.php"><i class="fa-solid fa-list-ul"></i> <span>Transactions</span></a>
            <a href="loan_apply.php" class="active"><i class="fa-solid fa-hand-holding-dollar"></i> <span>Apply for Loan</span></a>
            <a href="card_apply.php"><i class="fa-solid fa-credit-card"></i> <span>Card Services</span></a>
            <a href="profile.php"><i class="fa-solid fa-user-gear"></i> <span>My Profile</span></a>
        </div>

        <a href="logout.php" class="sidebar-nav logout-btn" style="text-decoration: none;"><i class="fa-solid fa-right-from-bracket"></i> <span>Logout</span></a>
    </div>

    <!-- Main Content -->
    <div class="content">

        <div class="top-bar">
            <div class="welcome-msg">
                <h2>Loan Application</h2>
                <p>Digital financing with instant eligibility checks.</p>
            </div>
            <div class="user-status">
                <span class="status-badge" style="background: rgba(37,99,235,0.1); color: var(--secondary);">Credit Verified</span>
            </div>
        </div>

        <div class="form-box">
            
            <div style="background: rgba(255,255,255,0.03); border: 1px solid var(--glass-border); border-radius: 12px; padding: 20px; margin-bottom: 25px; display: flex; justify-content: space-around; text-align: center;">
                <div>
                    <p style="font-size: 0.75rem; color: var(--text-muted); text-transform: uppercase;">Credit Score</p>
                    <p style="font-size: 1.2rem; font-weight: 700; color: white;"><?php echo $credit_score; ?></p>
                </div>
                <div>
                    <p style="font-size: 0.75rem; color: var(--text-muted); text-transform: uppercase;">Risk Assessment</p>
                    <p style="font-size: 1.2rem; font-weight: 700; color: <?php echo $risk_color; ?>;"><?php echo $risk; ?></p>
                </div>
                <div>
                    <p style="font-size: 0.75rem; color: var(--text-muted); text-transform: uppercase;">Max Eligibility</p>
                    <p style="font-size: 1.2rem; font-weight: 700; color: white;">₹ <?php echo number_format($max); ?></p>
                </div>
            </div>

            <?php if($msg){ ?>
                <div style="background: rgba(239, 68, 68, 0.1); border: 1px solid var(--danger); color: #fca5a5; padding: 12px; border-radius: 10px; margin-bottom: 20px; text-align: center; font-size: 0.9rem;">
                    <i class="fa-solid fa-circle-exclamation"></i> <?php echo $msg; ?>
                </div>
            <?php } ?>

            <form method="POST">
                
                <div class="input-field">
                    <label>Loan Product</label>
                    <select name="loan_type" id="loan_type" onchange="calculateEMI()" required>
                        <option value="">Select Purpose</option>
                        <option value="Personal">Personal Loan (14% p.a.)</option>
                        <option value="Home">Home Loan (8% p.a.)</option>
                        <option value="Car">Car Loan (10% p.a.)</option>
                        <option value="Education">Education Loan (9% p.a.)</option>
                    </select>
                </div>

                <div class="input-field">
                    <label>Loan Amount (₹)</label>
                    <input type="number" name="amount" id="amount" placeholder="Min ₹10,000" onkeyup="calculateEMI()" required>
                </div>

                <div class="input-field">
                    <label>Tenure (Months)</label>
                    <input type="number" name="months" id="months" placeholder="12 to 60" onkeyup="calculateEMI()" required>
                </div>

                <div style="background: rgba(37, 99, 235, 0.05); border: 1px solid var(--primary-glow); border-radius: 12px; padding: 20px; margin-bottom: 25px;">
                    <div style="display: flex; justify-content: space-between; margin-bottom: 5px;">
                        <span style="color: var(--text-muted); font-size: 0.9rem;">Effective Interest Rate:</span>
                        <strong id="interest" style="color: white;">0%</strong>
                    </div>
                    <div style="display: flex; justify-content: space-between;">
                        <span style="color: white; font-weight: 600;">Estimated Monthly EMI:</span>
                        <strong id="emi" style="color: var(--secondary); font-size: 1.1rem;">₹ 0.00</strong>
                    </div>
                </div>

                <button type="submit" name="apply" class="submit-btn" <?php if($max == 0) echo "disabled style='background: #444; box-shadow:none; cursor:not-allowed;'"; ?>>
                    <i class="fa-solid fa-file-signature"></i> Submitting Application
                </button>
            </form>
            
            <p style="margin-top: 20px; text-align: center; font-size: 0.85rem; color: var(--text-muted); line-height: 1.5;">
                <i class="fa-solid fa-shield-halved"></i> All applications are subject to final approval by our credit committee. By clicking submit, you agree to our digital KYC and lending terms.
            </p>
        </div>

    </div>

</div>

<script>
function calculateEMI(){
    let P = document.getElementById("amount").value;
    let N = document.getElementById("months").value;
    let type = document.getElementById("loan_type").value;

    let rates = {
        Personal:14,
        Home:8,
        Car:10,
        Education:9
    };

    if(P && N && type){
        let R = rates[type]/12/100;
        let EMI = (P*R*Math.pow(1+R,N))/(Math.pow(1+R,N)-1);
        document.getElementById("interest").innerHTML = rates[type]+"% p.a.";
        document.getElementById("emi").innerHTML = "₹ " + EMI.toLocaleString('en-IN', {minimumFractionDigits: 2, maximumFractionDigits: 2});
    } else {
        document.getElementById("interest").innerHTML = "0%";
        document.getElementById("emi").innerHTML = "₹ 0.00";
    }
}
</script>

    <script src="https://cdn.jsdelivr.net/npm/tsparticles@2.12.0/tsparticles.bundle.min.js"></script>
    <script src="assets/js/particles-config.js"></script>
    <script>initParticles('user');</script>
</body>
</html>