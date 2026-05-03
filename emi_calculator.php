<?php
$EMI = null;

if(isset($_POST['calculate'])){
    $P = floatval($_POST['amount']);
    $annual_rate = floatval($_POST['interest']);
    $N = intval($_POST['months']);

    if($P > 0 && $annual_rate > 0 && $N > 0){
        $R = $annual_rate / 12 / 100;
        $EMI = ($P * $R * pow(1+$R,$N)) / (pow(1+$R,$N)-1);
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>EMI Calculator - NB Secure Bank</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/user.css">
    <style>
        body {
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            background: #020617;
            margin: 0;
            padding: 20px;
        }
        .calc-card {
            width: 450px;
            padding: 40px;
            background: var(--card-bg);
            border: 1px solid var(--glass-border);
            border-radius: 24px;
            backdrop-filter: blur(20px);
            box-shadow: 0 20px 50px rgba(0,0,0,0.5);
            text-align: center;
        }
        .result-box {
            background: rgba(37, 99, 235, 0.1);
            border: 1px solid var(--primary-glow);
            padding: 25px;
            border-radius: 16px;
            margin-top: 30px;
            animation: fadeIn 0.5s ease-out;
        }
        @keyframes fadeIn { from { opacity: 0; transform: translateY(10px); } to { opacity: 1; transform: translateY(0); } }
    </style>
</head>
<body>
    <div id="tsparticles" style="position: fixed; top: 0; left: 0; width: 100%; height: 100%; z-index: -1; pointer-events: none;"></div>
<div class="calc-card">
    <div style="width: 60px; height: 60px; background: rgba(37,99,235,0.1); border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 20px;">
        <i class="fa-solid fa-calculator" style="color: var(--primary); font-size: 1.5rem;"></i>
    </div>
    <h2 style="color: white; margin-bottom: 8px;">EMI Calculator</h2>
    <p style="color: var(--text-muted); font-size: 0.9rem; margin-bottom: 30px;">Estimate your monthly loan repayments instantly.</p>

    <form method="POST">
        <div class="input-field" style="text-align: left;">
            <label>Loan Amount (₹)</label>
            <input type="number" name="amount" placeholder="e.g. 500000" required value="<?php echo isset($_POST['amount']) ? $_POST['amount'] : ''; ?>">
        </div>

        <div class="input-field" style="text-align: left;">
            <label>Interest Rate (% p.a.)</label>
            <input type="number" step="0.1" name="interest" placeholder="e.g. 10.5" required value="<?php echo isset($_POST['interest']) ? $_POST['interest'] : ''; ?>">
        </div>

        <div class="input-field" style="text-align: left;">
            <label>Tenure (Months)</label>
            <input type="number" name="months" placeholder="e.g. 24" required value="<?php echo isset($_POST['months']) ? $_POST['months'] : ''; ?>">
        </div>

        <button type="submit" name="calculate" class="submit-btn" style="width: 100%;">Calculate Installment</button>
        
        <a href="index.php" style="display: block; margin-top: 20px; color: var(--text-muted); text-decoration: none; font-size: 0.9rem; font-weight: 500;"><i class="fa-solid fa-arrow-left"></i> Back to Home</a>
    </form>

    <?php if($EMI !== null){ ?>
        <div class="result-box">
            <p style="color: var(--text-muted); font-size: 0.85rem; text-transform: uppercase; margin-bottom: 5px;">Your Monthly EMI</p>
            <h1 style="color: var(--secondary); margin: 0; font-size: 2rem;">₹ <?php echo number_format($EMI, 2); ?></h1>
        </div>
    <?php } ?>
</div>

    <script src="https://cdn.jsdelivr.net/npm/tsparticles@2.12.0/tsparticles.bundle.min.js"></script>
    <script src="assets/js/particles-config.js"></script>
    <script>initParticles('user');</script>
</body>
</html>