<?php
session_start();
include "config/database.php";

if(!isset($_SESSION['user_id'])){
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];


/* ================= FREEZE ================= */
if(isset($_GET['freeze'])){
    $id = intval($_GET['freeze']);
    $conn->query("UPDATE cards SET is_frozen=1 WHERE id=$id AND user_id=$user_id");
    header("Location: user_cards.php");
    exit();
}

/* ================= UNFREEZE ================= */
if(isset($_GET['unfreeze'])){
    $id = intval($_GET['unfreeze']);
    $conn->query("UPDATE cards SET is_frozen=0 WHERE id=$id AND user_id=$user_id");
    header("Location: user_cards.php");
    exit();
}

/* ================= FETCH CARDS ================= */
$cards = $conn->query("
    SELECT * FROM cards 
    WHERE user_id=$user_id 
    AND status='approved'
");

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Virtual Cards - NB Secure Bank</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/user.css">
    <style>
        .cards-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(360px, 1fr));
            gap: 40px;
            padding: 20px 0;
        }

        .card-perspective {
            perspective: 1000px;
        }

        .credit-card-ui {
            width: 380px;
            height: 230px;
            position: relative;
            transform-style: preserve-3d;
            transition: transform 0.6s cubic-bezier(0.4, 0, 0.2, 1);
            border-radius: 20px;
            cursor: pointer;
        }

        .credit-card-ui.flipped {
            transform: rotateY(180deg);
        }

        .card-front, .card-back-side {
            position: absolute;
            width: 100%;
            height: 100%;
            backface-visibility: hidden;
            border-radius: 20px;
            padding: 25px;
            box-shadow: 0 15px 35px rgba(0,0,0,0.5);
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }

        .card-front {
            background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%);
            border: 1px solid rgba(255,255,255,0.1);
            overflow: hidden;
        }

        .card-front::after {
            content: '';
            position: absolute;
            top: -50%; right: -50%;
            width: 150%; height: 150%;
            background: radial-gradient(circle, rgba(37,99,235,0.1) 0%, transparent 70%);
            z-index: 0;
        }

        .card-front.visa { background: linear-gradient(135deg, #1e3a8a 0%, #1e40af 100%); }
        .card-front.master { background: linear-gradient(135deg, #312e81 0%, #4338ca 100%); }

        .card-back-side {
            background: #1e293b;
            transform: rotateY(180deg);
        }

        .chip {
            width: 50px;
            height: 40px;
            background: linear-gradient(135deg, #fbbf24 0%, #d97706 100%);
            border-radius: 8px;
            position: relative;
            z-index: 1;
        }

        .card-number-ui {
            font-size: 1.5rem;
            letter-spacing: 3px;
            font-family: 'Courier New', monospace;
            font-weight: 700;
            z-index: 1;
            margin: 20px 0;
        }

        .card-holder {
            display: flex;
            justify-content: space-between;
            align-items: flex-end;
            z-index: 1;
        }

        .frozen-overlay {
            position: absolute;
            top: 0; left: 0; width: 100%; height: 100%;
            background: rgba(15, 23, 42, 0.6);
            backdrop-filter: grayscale(1) blur(2px);
            border-radius: 20px;
            z-index: 5;
            display: flex;
            align-items: center;
            justify-content: center;
            opacity: 0;
            transition: 0.3s;
            pointer-events: none;
        }

        .is-frozen .frozen-overlay { opacity: 1; }

        .card-actions-row {
            margin-top: 20px;
            display: flex;
            gap: 10px;
            justify-content: center;
        }

        .btn-card {
            flex: 1;
            padding: 10px;
            border-radius: 10px;
            border: none;
            font-weight: 600;
            font-size: 0.85rem;
            cursor: pointer;
            transition: 0.3s;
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
            <a href="card_apply.php"><i class="fa-solid fa-credit-card"></i> <span>Card Services</span></a>
            <a href="user_cards.php" class="active"><i class="fa-solid fa-address-card"></i> <span>My Cards</span></a>
        </div>

        <a href="logout.php" class="sidebar-nav logout-btn" style="text-decoration: none;"><i class="fa-solid fa-right-from-bracket"></i> <span>Logout</span></a>
    </div>

    <!-- Main Content -->
    <div class="content">

        <div class="top-bar">
            <div class="welcome-msg">
                <h2>Digital Cards</h2>
                <p>Manage your virtual debit and credit cards.</p>
            </div>
            <div class="user-status">
                <a href="card_apply.php" class="status-badge" style="background: var(--primary); color: white; text-decoration: none;"><i class="fa-solid fa-plus"></i> Request New Card</a>
            </div>
        </div>

        <div class="cards-grid">
            <?php 
            if($cards->num_rows > 0) {
                while($card = $cards->fetch_assoc()){ 
                    $is_frozen = $card['is_frozen'];
            ?>
            <div class="card-column">
                <div class="card-perspective">
                    <div class="credit-card-ui <?php echo $is_frozen ? 'is-frozen' : ''; ?>" id="card-<?php echo $card['id']; ?>" onclick="this.classList.toggle('flipped')">
                        
                        <div class="frozen-overlay">
                            <span class="status-badge" style="background: var(--danger);"><i class="fa-solid fa-snowflake"></i> CARD FROZEN</span>
                        </div>

                        <!-- FRONT -->
                        <div class="card-front <?php echo ($card['card_type'] == 'credit') ? 'master' : 'visa'; ?>">
                            <div style="display: flex; justify-content: space-between; align-items: flex-start;">
                                <div class="chip"></div>
                                <i class="fa-brands <?php echo ($card['card_type'] == 'credit') ? 'fa-cc-mastercard' : 'fa-cc-visa'; ?>" style="font-size: 2.5rem; color: rgba(255,255,255,0.8);"></i>
                            </div>
                            
                            <div class="card-number-ui">
                                XXXX XXXX XXXX <?php echo substr($card['card_number'], -4); ?>
                            </div>

                            <div class="card-holder">
                                <div>
                                    <p style="font-size: 0.6rem; text-transform: uppercase; color: rgba(255,255,255,0.6);">Card Holder</p>
                                    <p style="font-size: 0.9rem; font-weight: 600;"><?php echo strtoupper($_SESSION['user_name']); ?></p>
                                </div>
                                <div style="text-align: right;">
                                    <p style="font-size: 0.6rem; text-transform: uppercase; color: rgba(255,255,255,0.6);">Expires</p>
                                    <p style="font-size: 0.9rem; font-weight: 600;"><?php echo $card['expiry_date']; ?></p>
                                </div>
                            </div>
                        </div>

                        <!-- BACK -->
                        <div class="card-back-side">
                            <div style="width: 100%; height: 45px; background: #000; margin-left: -25px; width: calc(100% + 50px);"></div>
                            <div style="margin-top: 20px;">
                                <p style="font-size: 0.7rem; color: var(--text-muted); margin-bottom: 10px;">Security Details</p>
                                <div style="background: #fff; padding: 10px; color: #000; border-radius: 4px; display: flex; justify-content: space-between;">
                                    <span style="font-family: monospace;"><?php echo $card['card_number']; ?></span>
                                    <span style="font-weight: 700; background: #f3f4f6; padding: 0 5px;"><?php echo $card['cvv']; ?></span>
                                </div>
                            </div>
                            <p style="font-size: 0.6rem; color: var(--text-muted); margin-top: auto;">This is a virtual card for secure online transactions. Do not share your CVV with anyone.</p>
                        </div>

                    </div>
                </div>

                <div class="card-actions-row">
                    <button class="btn-card" style="background: rgba(255,255,255,0.05); color: white;" onclick="document.getElementById('card-<?php echo $card['id']; ?>').classList.toggle('flipped')"><i class="fa-solid fa-rotate"></i> Flip View</button>
                    
                    <?php if($is_frozen){ ?>
                        <a href="?unfreeze=<?php echo $card['id']; ?>" class="btn-card" style="background: var(--success); color: white; text-align: center; text-decoration: none;"><i class="fa-solid fa-fire-flame-curved"></i> Unfreeze</a>
                    <?php } else { ?>
                        <a href="?freeze=<?php echo $card['id']; ?>" class="btn-card" style="background: var(--danger); color: white; text-align: center; text-decoration: none;"><i class="fa-solid fa-snowflake"></i> Freeze Card</a>
                    <?php } ?>
                </div>
            </div>
            <?php 
                } 
            } else {
                echo "<div class='widget' style='width: 100%; text-align: center; padding: 60px;'><p style='color: var(--text-muted);'>No virtual cards discovered.</p><br><a href='card_apply.php' class='view-all'>Apply for Virtual Card</a></div>";
            }
            ?>
        </div>

    </div>

</div>

    <script src="https://cdn.jsdelivr.net/npm/tsparticles@2.12.0/tsparticles.bundle.min.js"></script>
    <script src="assets/js/particles-config.js"></script>
    <script>initParticles('user');</script>
</body>
</html>