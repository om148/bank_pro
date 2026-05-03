<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>NB Secure Bank - Digital Banking</title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<style>
:root {
    --primary: #2563eb;
    --primary-glow: rgba(37, 99, 235, 0.4);
    --secondary: #3b82f6;
    --dark-bg: #020617;
    --card-bg: rgba(15, 23, 42, 0.6);
    --text-white: #f8fafc;
    --text-muted: #94a3b8;
    --glass-border: rgba(255, 255, 255, 0.08);
}
* {
    margin: 0; padding: 0; box-sizing: border-box; font-family: 'Inter', sans-serif;
}
body {
    background-color: var(--dark-bg); color: var(--text-white); overflow-x: hidden; line-height: 1.6;
}
/* Abstract Background */
.bg-abstract {
    position: fixed; top: 0; left: 0; width: 100vw; height: 100vh; z-index: -1;
    background: radial-gradient(circle at 15% 50%, rgba(37, 99, 235, 0.15), transparent 25%),
                radial-gradient(circle at 85% 30%, rgba(59, 130, 246, 0.1), transparent 25%);
}
/* Navbar */
.navbar {
    position: fixed; top: 0; width: 100%; padding: 20px 5%;
    display: flex; justify-content: space-between; align-items: center;
    background: rgba(2, 6, 23, 0.8); backdrop-filter: blur(12px); border-bottom: 1px solid var(--glass-border);
    z-index: 1000; transition: 0.3s;
}
.logo { font-size: 1.5rem; font-weight: 700; color: white; text-decoration: none; display: flex; align-items: center; gap: 8px; }
.logo i { color: var(--secondary); }
.nav-right { display: flex; gap: 15px; align-items: center; }
.btn {
    padding: 10px 24px; border-radius: 8px; font-weight: 500; text-decoration: none;
    transition: 0.3s transform, 0.3s box-shadow; border: none; cursor: pointer; display: inline-flex; align-items: center; gap: 8px;
}
.btn-primary { background: var(--primary); color: white; box-shadow: 0 4px 15px var(--primary-glow); }
.btn-primary:hover { transform: translateY(-2px); box-shadow: 0 6px 20px var(--primary-glow); }
.btn-outline { background: rgba(255,255,255,0.05); color: white; border: 1px solid var(--glass-border); }
.btn-outline:hover { background: rgba(255,255,255,0.1); transform: translateY(-2px); }

/* Hero Section */
.hero { min-height: 100vh; display: flex; align-items: center; justify-content: center; text-align: center; padding: 120px 5% 60px; }
.hero-content { max-width: 800px; animation: fadeUp 1s ease-out; }
.hero h1 { font-size: 4rem; margin-bottom: 20px; line-height: 1.1; background: linear-gradient(to right, #fff, #93c5fd); -webkit-background-clip: text; color: transparent; }
.hero p { font-size: 1.2rem; color: var(--text-muted); margin-bottom: 40px; }
.hero-btns { display: flex; justify-content: center; gap: 20px; }

/* Sections */
.section { padding: 100px 5%; }
.section-title { text-align: center; font-size: 2.5rem; margin-bottom: 15px; }
.section-subtitle { text-align: center; color: var(--text-muted); margin-bottom: 60px; font-size: 1.1rem; }

/* Features Grid */
.features-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 30px; max-width: 1200px; margin: 0 auto; }
.card {
    background: var(--card-bg); border: 1px solid var(--glass-border); border-radius: 16px; padding: 40px 30px;
    transition: 0.4s; backdrop-filter: blur(10px);
}
.card:hover { transform: translateY(-10px); border-color: rgba(59, 130, 246, 0.3); box-shadow: 0 10px 30px rgba(0,0,0,0.5); }
.card i { font-size: 2.5rem; color: var(--secondary); margin-bottom: 20px; display: block; }
.card h3 { margin-bottom: 15px; font-size: 1.3rem; }
.card p { color: var(--text-muted); font-size: 0.95rem; }

/* About */
.about-wrap { max-width: 900px; margin: 0 auto; text-align: center; background: var(--card-bg); padding: 50px; border-radius: 20px; border: 1px solid var(--glass-border); }

/* How It Works */
.steps-container { display: flex; justify-content: space-between; max-width: 1000px; margin: 0 auto; position: relative; }
@media(min-width:768px){ .steps-container::before { content: ''; position: absolute; top: 30px; left: 10%; right: 10%; height: 2px; background: var(--glass-border); z-index: -1; } }
.step { flex: 1; text-align: center; padding: 0 20px; }
.step-num { width: 60px; height: 60px; background: var(--dark-bg); border: 2px solid var(--primary); border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 1.5rem; font-weight: bold; margin: 0 auto 20px; color: var(--secondary); transition: 0.3s; }
.step:hover .step-num { background: var(--primary); color: white; transform: scale(1.1); box-shadow: 0 0 20px var(--primary-glow); }
.step h3 { margin-bottom: 10px; }
.step p { color: var(--text-muted); font-size: 0.9rem; }

/* Footer */
footer { border-top: 1px solid var(--glass-border); padding: 60px 5% 30px; background: #01030d; }
.footer-wrap { max-width: 1200px; margin: 0 auto; display: grid; grid-template-columns: 2fr 1fr 1fr; gap: 40px; margin-bottom: 40px; }
.footer-wrap p, .footer-wrap a { color: var(--text-muted); font-size: 0.95rem; text-decoration: none; display: block; margin-bottom: 10px; transition: 0.3s; }
.footer-wrap a:hover { color: var(--secondary); }
.footer-wrap h4 { margin-bottom: 20px; font-size: 1.1rem; }
.footer-bottom { text-align: center; color: var(--text-muted); padding-top: 30px; border-top: 1px solid var(--glass-border); font-size: 0.9rem; }

@keyframes fadeUp { from { opacity: 0; transform: translateY(30px); } to { opacity: 1; transform: translateY(0); } }
@media (max-width: 768px) {
    .nav-right { display: none; } /* Simplified for mobile */
    .hero h1 { font-size: 2.5rem; }
    .hero-btns { flex-direction: column; }
    .steps-container { flex-direction: column; gap: 40px; }
    .footer-wrap { grid-template-columns: 1fr; }
}
</style>
</head>
<body>
    <div id="tsparticles" style="position: fixed; top: 0; left: 0; width: 100%; height: 100%; z-index: -1; pointer-events: none;"></div>
    <div class="bg-abstract"></div>

    <nav class="navbar">
        <a href="index.php" class="logo"><i class="fa-solid fa-building-columns"></i> NB Secure Bank</a>
        <div class="nav-right">
            <a href="admin_login.php" class="btn btn-outline"><i class="fa-solid fa-lock"></i> Admin Login</a>
            <a href="login.php" class="btn btn-outline"><i class="fa-solid fa-arrow-right-to-bracket"></i> Login</a>
            <a href="register.php" class="btn btn-primary"><i class="fa-solid fa-user-plus"></i> Register</a>
        </div>
    </nav>

    <section class="hero">
        <div class="hero-content">
            <h1>Next Generation Digital Banking</h1>
            <p>Experience secure, smart, and seamless banking designed for the modern world. Manage your finances effortlessly anywhere, anytime.</p>
            <div class="hero-btns">
                <a href="register.php" class="btn btn-primary"><i class="fa-solid fa-rocket"></i> Register Now</a>
                <a href="login.php" class="btn btn-outline"><i class="fa-solid fa-user"></i> Login to Dashboard</a>
            </div>
        </div>
    </section>

    <section class="section">
        <h2 class="section-title">Smart Banking Solutions</h2>
        <p class="section-subtitle">Everything you need to manage your money efficiently.</p>
        <div class="features-grid">
            <div class="card">
                <i class="fa-solid fa-shield-halved"></i>
                <h3>Secure Account System</h3>
                <p>Enterprise-grade security and advanced encryption keep your assets and data completely safe.</p>
            </div>
            <div class="card">
                <i class="fa-solid fa-bolt"></i>
                <h3>Easy Transactions</h3>
                <p>Transfer funds instantly across the globe with minimal fees and real-time confirmations.</p>
            </div>
            <div class="card">
                <i class="fa-solid fa-gauge-high"></i>
                <h3>Fast Banking Services</h3>
                <p>Enjoy lightning-fast, paperless banking services right from your device.</p>
            </div>
            <div class="card">
                <i class="fa-solid fa-file-invoice-dollar"></i>
                <h3>Loan Application</h3>
                <p>Apply for personal or business loans digitally and get instant approvals without branch visits.</p>
            </div>
            <div class="card">
                <i class="fa-solid fa-clock-rotate-left"></i>
                <h3>Transaction History</h3>
                <p>Keep track of every penny with our comprehensive and detailed transaction history logs.</p>
            </div>
            <div class="card">
                <i class="fa-solid fa-credit-card"></i>
                <h3>Virtual Cards</h3>
                <p>Generate virtual cards instantly for secure online shopping and spending limit control.</p>
            </div>
        </div>
    </section>

    <section class="section">
        <div class="about-wrap">
            <h2 style="font-size:2rem; margin-bottom:20px;">The Future of Finance is Here</h2>
            <p style="color:var(--text-muted); margin-bottom:20px; font-size:1.1rem;">At NB Secure Bank, we believe managing your wealth shouldn't be a chore. We've rebuilt the entire banking experience focusing on user experience, transparency, and bulletproof security.</p>
            <p style="color:var(--text-muted); font-size:1.1rem;">Our mission is to empower individuals and businesses to take control of their financial destiny through innovative technology and uncompromising trust. Join us today.</p>
        </div>
    </section>

    <section class="section">
        <h2 class="section-title">How It Works</h2>
        <p class="section-subtitle">Get started with NB Secure Bank in three simple steps.</p>
        <div class="steps-container">
            <div class="step">
                <div class="step-num">1</div>
                <h3>Register Account</h3>
                <p>Fill out our simple digital registration form online. It takes less than 3 minutes.</p>
            </div>
            <div class="step">
                <div class="step-num">2</div>
                <h3>Login to Dashboard</h3>
                <p>Access your personalized, secure dashboard to view your complete financial profile.</p>
            </div>
            <div class="step">
                <div class="step-num">3</div>
                <h3>Use Website Services</h3>
                <p>Transfer money, apply for loans, and utilize all our premium banking tools.</p>
            </div>
        </div>
    </section>

    <footer>
        <div class="footer-wrap">
            <div>
                <a href="index.php" class="logo" style="margin-bottom:20px;"><i class="fa-solid fa-building-columns"></i> NB Secure</a>
                <p>Redefining digital banking with cutting-edge technology, top-tier security, and user-centric design.</p>
                <div style="margin-top:20px; display:flex; gap:15px;">
                    <i class="fa-brands fa-twitter" style="color:white; font-size:1.2rem; cursor:pointer;"></i>
                    <i class="fa-brands fa-linkedin" style="color:white; font-size:1.2rem; cursor:pointer;"></i>
                    <i class="fa-brands fa-facebook" style="color:white; font-size:1.2rem; cursor:pointer;"></i>
                </div>
            </div>
            <div>
                <h4>Quick Links</h4>
                <a href="register.php">Register Now</a>
                <a href="login.php">User Login</a>
                <a href="admin_login.php">Admin Access</a>
                <a href="emi_calculator.php">EMI Calculator</a>
            </div>
            <div>
                <h4>Contact Us</h4>
                <p><i class="fa-solid fa-location-dot"></i> 123 Financial District, NY</p>
                <p><i class="fa-solid fa-phone"></i> +1 (800) 123-4567</p>
                <p><i class="fa-solid fa-envelope"></i> support@nbsecure.bank</p>
            </div>
        </div>
        <div class="footer-bottom">
            &copy; <?php echo date("Y"); ?> NB Secure Bank. All Rights Reserved.
        </div>
    </footer>
    <script src="https://cdn.jsdelivr.net/npm/tsparticles@2.12.0/tsparticles.bundle.min.js"></script>
    <script src="assets/js/particles-config.js"></script>
    <script>initParticles('user');</script>
</body>
</html>
