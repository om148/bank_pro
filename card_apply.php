<?php
session_start();
include "config/database.php";

if(!isset($_SESSION['user_id'])){
    header("Location: login.php");
    exit();
}

$user_id = intval($_SESSION['user_id']);

/* ===============================
   CHECK EXISTING CARD
================================= */
$card = $conn->query("
    SELECT * FROM cards 
    WHERE user_id = $user_id
    ORDER BY id DESC
    LIMIT 1
")->fetch_assoc();

$card_status = isset($card['status']) ? $card['status'] : null;


/* ===============================
   APPLY CARD
================================= */
if(isset($_POST['apply'])){
    $type = $_POST['card_type'];

    // Prevent multiple apply
    $existing = $conn->query("
        SELECT id FROM cards 
        WHERE user_id = $user_id
        AND status IN ('pending','approved')
    ")->num_rows;

    if($existing > 0){
        echo "<script>
                alert('You have already applied for a card.');
                window.location='user_dashboard.php';
              </script>";
        exit();
    }

    $conn->query("
        INSERT INTO cards (user_id, card_type, status, created_at)
        VALUES ($user_id, '$type', 'pending', NOW())
    ");

    echo "<script>
            alert('Card Application Submitted Successfully');
            window.location='user_dashboard.php';
          </script>";
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Apply for Virtual Card - NB Secure Bank</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/user.css">
    <style>
        .card-preview-container {
            perspective: 1000px;
            margin: 30px auto;
            width: 360px;
            height: 210px;
        }
        .v-card {
            width: 100%;
            height: 100%;
            border-radius: 20px;
            padding: 25px;
            background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%);
            box-shadow: 0 15px 35px rgba(0,0,0,0.3);
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            position: relative;
            overflow: hidden;
            transition: 0.5s;
        }
        .v-card.debit { background: linear-gradient(135deg, #1e3a8a 0%, #1e40af 100%); }
        .v-card.credit { background: linear-gradient(135deg, #312e81 0%, #4338ca 100%); }
        
        .chip-ui {
            width: 45px;
            height: 35px;
            background: linear-gradient(135deg, #fbbf24 0%, #d97706 100%);
            border-radius: 6px;
        }
        .v-card-number {
            font-size: 1.3rem;
            letter-spacing: 2px;
            font-family: 'Courier New', monospace;
            font-weight: 700;
        }
        .v-card-footer {
            display: flex;
            justify-content: space-between;
            align-items: flex-end;
        }
    </style>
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
            <a href="loan_apply.php"><i class="fa-solid fa-hand-holding-dollar"></i> <span>Apply for Loan</span></a>
            <a href="card_apply.php" class="active"><i class="fa-solid fa-credit-card"></i> <span>Card Services</span></a>
            <a href="profile.php"><i class="fa-solid fa-user-gear"></i> <span>My Profile</span></a>
        </div>

        <a href="logout.php" class="sidebar-nav logout-btn" style="text-decoration: none;"><i class="fa-solid fa-right-from-bracket"></i> <span>Logout</span></a>
    </div>

    <!-- Main Content -->
    <div class="content">

        <div class="top-bar">
            <div class="welcome-msg">
                <h2>Request Virtual Card</h2>
                <p>Instantly issue secure digital cards for global payments.</p>
            </div>
            <div class="user-status">
                <?php if($card_status){ ?>
                    <span class="status-badge <?php echo ($card_status == 'approved') ? 'active' : ''; ?>" style="background: rgba(255,255,255,0.05); border: 1px solid var(--glass-border);">Status: <?php echo strtoupper($card_status); ?></span>
                <?php } ?>
            </div>
        </div>

        <div class="form-box" style="max-width: 500px;">
            <div class="card-preview-container">
                <div class="v-card" id="cardPreview">
                    <div style="display: flex; justify-content: space-between; align-items: flex-start;">
                        <div class="chip-ui"></div>
                        <i class="fa-solid fa-wifi" style="transform: rotate(90deg); opacity: 0.5;"></i>
                    </div>
                    <div class="v-card-number">XXXX XXXX XXXX XXXX</div>
                    <div class="v-card-footer">
                        <div style="font-size: 0.7rem; text-transform: uppercase;">
                            <span style="opacity: 0.6;">Holder</span><br>
                            <?php echo $_SESSION['user_name']; ?>
                        </div>
                        <div style="text-align: right; font-size: 0.7rem; text-transform: uppercase;">
                            <span style="opacity: 0.6;">Expires</span><br>
                            12/28
                        </div>
                    </div>
                </div>
            </div>

            <form method="POST">
                <div class="input-field">
                    <label>Card Product Type</label>
                    <select name="card_type" id="cardType" required onchange="updatePreview()"
                        <?php if($card_status == 'pending' || $card_status == 'approved') echo "disabled"; ?>>
                        <option value="">Choose your variant</option>
                        <option value="debit">Nexa Blue Debit - Zero Fee</option>
                        <option value="credit">Nexa Elite Credit - 5% Rewards</option>
                    </select>
                </div>

                <button type="submit" name="apply" class="submit-btn" 
                    <?php if($card_status == 'pending' || $card_status == 'approved') echo "disabled style='background: #444; box-shadow:none; cursor:not-allowed;'"; ?>>
                    <?php
                    if(!$card_status) echo "<i class='fa-solid fa-plus-circle'></i> Issue Virtual Card";
                    elseif($card_status == 'pending') echo "Verification in Progress...";
                    elseif($card_status == 'approved') echo "Card Already Discovered";
                    elseif($card_status == 'rejected') echo "Re-Submit Application";
                    ?>
                </button>
            </form>
            
            <p style="margin-top: 25px; text-align: center; font-size: 0.8rem; color: var(--text-muted); line-height: 1.6;">
                <i class="fa-solid fa-shield-halved" style="color: var(--secondary);"></i> Premium virtual cards include dynamic CVV and instant freeze/unfreeze controls. Approved cards reflect in your dashboard immediately.
            </p>
        </div>

    </div>

</div>

<script>
function updatePreview(){
    const type = document.getElementById('cardType').value;
    const card = document.getElementById('cardPreview');
    card.classList.remove('debit', 'credit');
    if(type) card.classList.add(type);
}
</script>

    <script src="https://cdn.jsdelivr.net/npm/tsparticles@2.12.0/tsparticles.bundle.min.js"></script>
    <script src="assets/js/particles-config.js"></script>
    <script>initParticles('user');</script>
</body>
</html>