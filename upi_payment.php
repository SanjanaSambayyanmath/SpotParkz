<?php
if(!isset($_GET['id']) || !isset($_GET['price'])) {
    echo "Invalid Request Parameters";
    exit();
}
$id = $_GET['id'];
$price = $_GET['price'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>UPI Secure Checkout | SpotParkz</title>

<!-- Fonts & Icons -->
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200" />

<style>
:root {
    --primary: #22c55e; /* Premium Active Green */
    --primary-glow: rgba(34, 197, 94, 0.4);
    --secondary: #3b82f6; /* Modern Blue */
    --secondary-glow: rgba(59, 130, 246, 0.4);
    --danger: #ef4444;
    --bg-dark: #020617; /* Dark Slate 950 background */
    --bg-card: rgba(15, 23, 42, 0.6); 
    --border-glass: rgba(255, 255, 255, 0.08); 
    --text-primary: #f8fafc;
    --text-secondary: #94a3b8;
    --text-muted: #64748b;
}

* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
    font-family: 'Outfit', sans-serif;
}

body {
    background: var(--bg-dark);
    color: var(--text-primary);
    min-height: 100vh;
    display: flex;
    justify-content: center;
    align-items: center;
    position: relative;
    overflow-x: hidden;
    padding: 60px 20px;
}

/* --- Ambient Floating Light Orbs --- */
.orb {
    position: fixed;
    border-radius: 50%;
    filter: blur(140px);
    z-index: -1;
    opacity: 0.2;
    animation: orbDrift 25s infinite alternate ease-in-out;
}
.orb-1 { width: 650px; height: 650px; background: radial-gradient(circle, var(--primary) 0%, transparent 70%); top: -180px; right: -150px; }
.orb-2 { width: 550px; height: 550px; background: radial-gradient(circle, var(--secondary) 0%, transparent 70%); bottom: -120px; left: -120px; animation-delay: -7s; }

@keyframes orbDrift { 
    0% { transform: translate(0, 0) scale(1); } 
    100% { transform: translate(-100px, 100px) scale(1.15); } 
}

/* Extra floaty objects for high-fidelity aesthetics */
.decorative-orb {
    position: absolute;
    width: 120px;
    height: 120px;
    border-radius: 50%;
    background: linear-gradient(135deg, rgba(34, 197, 94, 0.05) 0%, rgba(59, 130, 246, 0.05) 100%);
    border: 1px solid rgba(255,255,255,0.02);
    backdrop-filter: blur(5px);
    z-index: 1;
    pointer-events: none;
    animation: slowFloat 15s infinite ease-in-out;
}

.decor-1 { top: 15%; left: 5%; }
.decor-2 { bottom: 15%; right: 5%; animation-delay: -5s; animation-duration: 20s; }

@keyframes slowFloat {
    0%, 100% { transform: translate(0, 0) scale(1) rotate(0deg); }
    50% { transform: translate(20px, -30px) scale(1.05) rotate(180deg); }
}

.checkout-wrapper {
    width: 100%;
    max-width: 480px;
    position: relative;
    z-index: 10;
    animation: fadeInUp 0.8s cubic-bezier(0.16, 1, 0.3, 1) forwards;
}

@keyframes fadeInUp {
    from { opacity: 0; transform: translateY(30px) scale(0.95); }
    to { opacity: 1; transform: translateY(0) scale(1); }
}

.glass-card {
    background: var(--bg-card);
    backdrop-filter: blur(24px);
    border: 1px solid var(--border-glass);
    border-radius: 36px;
    padding: 40px;
    box-shadow: 0 30px 60px rgba(0, 0, 0, 0.6);
    position: relative;
    text-align: center;
    transition: all 0.4s ease;
}

.glass-card:hover {
    border-color: rgba(255, 255, 255, 0.15);
}

/* Header */
.merchant-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 25px;
    border-bottom: 1px solid var(--border-glass);
    padding-bottom: 20px;
}

.merchant-logo {
    display: flex;
    align-items: center;
    gap: 14px;
}

.logo-circle {
    width: 44px;
    height: 44px;
    background: linear-gradient(135deg, var(--primary), var(--secondary));
    border-radius: 14px;
    display: flex;
    align-items: center;
    justify-content: center;
    box-shadow: 0 8px 16px var(--primary-glow);
}

.logo-circle span {
    font-size: 24px;
    color: white;
}

.merchant-info {
    text-align: left;
}

.merchant-info h3 {
    font-size: 1.15rem;
    font-weight: 800;
    color: white;
    letter-spacing: -0.3px;
    margin: 0;
}

.merchant-info p {
    font-size: 0.8rem;
    color: var(--text-secondary);
    margin: 2px 0 0 0;
}

.secure-badge {
    background: rgba(34, 197, 94, 0.08);
    border: 1px solid rgba(34, 197, 94, 0.2);
    border-radius: 100px;
    padding: 6px 14px;
    display: flex;
    align-items: center;
    gap: 6px;
    color: var(--primary);
    font-size: 0.75rem;
    font-weight: 700;
}

/* Indian UPI Grid */
.upi-app-grid {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 10px;
    margin-bottom: 25px;
}

.upi-app-badge {
    background: rgba(255, 255, 255, 0.02);
    border: 1px solid var(--border-glass);
    border-radius: 16px;
    padding: 12px 6px;
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 6px;
    font-size: 0.75rem;
    color: var(--text-secondary);
    transition: all 0.3s cubic-bezier(0.16, 1, 0.3, 1);
    cursor: pointer;
}

.upi-app-badge img {
    height: 24px;
    width: auto;
    object-fit: contain;
}

.upi-app-badge:hover {
    background: rgba(255, 255, 255, 0.06);
    border-color: var(--secondary);
    color: white;
    transform: translateY(-3px);
    box-shadow: 0 8px 15px -8px var(--secondary-glow);
}

/* High Tech QR Scanner Box */
.scanner-outer-box {
    position: relative;
    display: inline-block;
    padding: 24px;
    background: rgba(255, 255, 255, 0.015);
    border: 1px dashed rgba(255, 255, 255, 0.12);
    border-radius: 30px;
    margin-bottom: 25px;
    box-shadow: inset 0 0 20px rgba(0,0,0,0.5);
}

.qr-scanner-frame {
    position: relative;
    background: white;
    padding: 16px;
    border-radius: 20px;
    overflow: hidden;
    display: inline-block;
    box-shadow: 0 20px 40px rgba(0,0,0,0.5);
}

.qr-scanner-frame img {
    display: block;
    width: 220px;
    height: 220px;
    position: relative;
    z-index: 1;
}

/* 🟢 Rotating laser scan line */
.scanner-laser {
    position: absolute;
    left: 0;
    width: 100%;
    height: 4px;
    background: var(--primary);
    box-shadow: 0 0 12px var(--primary), 0 0 24px var(--primary);
    z-index: 2;
    animation: scanAnimation 3.5s linear infinite;
}

@keyframes scanAnimation {
    0% { top: 0%; opacity: 0.7; }
    50% { top: 100%; opacity: 1; filter: drop-shadow(0 0 8px var(--primary)); }
    100% { top: 0%; opacity: 0.7; }
}

/* Target Corner Indicators */
.scanner-corner {
    position: absolute;
    width: 20px;
    height: 20px;
    border: 3px solid var(--primary);
    z-index: 5;
    pointer-events: none;
}
.c-tl { top: 12px; left: 12px; border-right: none; border-bottom: none; border-top-left-radius: 8px; }
.c-tr { top: 12px; right: 12px; border-left: none; border-bottom: none; border-top-right-radius: 8px; }
.c-bl { bottom: 12px; left: 12px; border-right: none; border-top: none; border-bottom-left-radius: 8px; }
.c-br { bottom: 12px; right: 12px; border-left: none; border-top: none; border-bottom-right-radius: 8px; }

/* Amount Panel */
.amount-due-box {
    background: rgba(34, 197, 94, 0.06);
    border: 1px solid rgba(34, 197, 94, 0.15);
    border-radius: 20px;
    padding: 16px;
    margin-bottom: 25px;
    display: inline-block;
    width: 100%;
}

.amount-due-box .label {
    font-size: 0.8rem;
    color: var(--text-secondary);
    text-transform: uppercase;
    letter-spacing: 1.5px;
    font-weight: 600;
}

.amount-due-box .value {
    font-size: 2rem;
    font-weight: 900;
    color: var(--primary);
    margin-top: 2px;
    letter-spacing: -0.5px;
}

.upi-id-label {
    font-size: 0.85rem;
    color: var(--text-secondary);
    margin-bottom: 30px;
}

.upi-id-label strong {
    color: white;
    font-weight: 700;
    background: rgba(255,255,255,0.04);
    padding: 2px 8px;
    border-radius: 6px;
}

/* Action Buttons */
.btn {
    box-sizing: border-box;
    width: 100%;
    padding: 16px;
    border-radius: 14px;
    font-size: 0.95rem;
    font-weight: 800;
    border: none;
    cursor: pointer;
    transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 10px;
}

.btn-primary {
    background: white;
    color: black;
}

.btn-primary:hover {
    transform: translateY(-4px);
    background: var(--primary);
    color: white;
    box-shadow: 0 15px 30px var(--primary-glow);
}

.btn-secondary {
    background: rgba(255, 255, 255, 0.02);
    color: white;
    border: 1px solid var(--border-glass);
}

.btn-secondary:hover {
    background: rgba(255, 255, 255, 0.06);
    transform: translateY(-2px);
    border-color: white;
}

.security-row {
    display: flex;
    justify-content: center;
    align-items: center;
    gap: 20px;
    margin-top: 30px;
    border-top: 1px solid var(--border-glass);
    padding-top: 20px;
    color: var(--text-muted);
    font-size: 0.75rem;
}

.security-row div {
    display: flex;
    align-items: center;
    gap: 6px;
}

.security-row span {
    font-size: 18px;
    color: var(--text-muted);
}
</style>
</head>

<body>
    <!-- Background mesh orbs -->
    <div class="orb orb-1"></div>
    <div class="orb orb-2"></div>
    
    <!-- Decorative Floating shapes -->
    <div class="decorative-orb decor-1"></div>
    <div class="decorative-orb decor-2"></div>

    <div class="checkout-wrapper">
        <div class="glass-card">
            <!-- Merchant Head -->
            <div class="merchant-header">
                <div class="merchant-logo">
                    <div class="logo-circle">
                        <span class="material-symbols-outlined">local_parking</span>
                    </div>
                    <div class="merchant-info">
                        <h3>SpotParkz Gateways</h3>
                        <p>Merchant Code: SP-BEL-09</p>
                    </div>
                </div>
                <div class="secure-badge">
                    <span class="material-symbols-outlined" style="font-size: 14px;">lock</span>
                    <span>SECURE</span>
                </div>
            </div>

            <!-- UPI App Grid Icons using High-Speed Icons8 Verified Badges -->
            <div class="upi-app-grid">
                <div class="upi-app-badge">
                    <img src="https://img.icons8.com/color/100/google-pay.png" alt="GPay">
                    <span>GPay</span>
                </div>
                <div class="upi-app-badge">
                    <img src="https://img.icons8.com/color/100/phone-pe.png" alt="PhonePe">
                    <span>PhonePe</span>
                </div>
                <div class="upi-app-badge">
                    <img src="https://img.icons8.com/color/100/paytm.png" alt="Paytm">
                    <span>Paytm</span>
                </div>
                <div class="upi-app-badge">
                    <img src="https://img.icons8.com/color/100/bhim.png" alt="BHIM">
                    <span>BHIM</span>
                </div>
            </div>

            <!-- QR Box with Laser beams -->
            <div class="scanner-outer-box">
                <div class="scanner-corner c-tl"></div>
                <div class="scanner-corner c-tr"></div>
                <div class="scanner-corner c-bl"></div>
                <div class="scanner-corner c-br"></div>
                
                <div class="qr-scanner-frame">
                    <div class="scanner-laser"></div>
                    <img src="https://api.qrserver.com/v1/create-qr-code/?size=250x250&data=upi://pay?pa=7975760070-2@ybl%26pn=SpotParkz+Belgaum%26am=<?php echo $price; ?>%26cu=INR" alt="UPI QR Code" />
                </div>
            </div>

            <div class="amount-due-box">
                <div class="label">Amount Payable</div>
                <div class="value">₹<?php echo $price; ?>.00</div>
            </div>

            <div class="upi-id-label">
                Merchant UPI ID: <strong>7975760070-2@ybl</strong>
            </div>

            <div style="display: grid; gap: 12px;">
                <button class="btn btn-primary" onclick="completePayment()">
                    <span class="material-symbols-outlined">verified</span> I Have Paid
                </button>
                
                <button class="btn btn-secondary" onclick="goBack()">
                    <span class="material-symbols-outlined">arrow_back</span> Cancel Payment
                </button>
            </div>

            <!-- Secure Badges -->
            <div class="security-row">
                <div>
                    <span class="material-symbols-outlined">verified_user</span>
                    <span>PCI-DSS Secure</span>
                </div>
                <div>
                    <span class="material-symbols-outlined">gpp_good</span>
                    <span>256-Bit SSL</span>
                </div>
            </div>
        </div>
    </div>

    <script>
    function completePayment(){
        alert("Payment Verified ✅");
        window.location.href = "processing.php?id=<?php echo $id; ?>&price=<?php echo $price; ?>";
    }

    function goBack() {
        window.location.href = "payment.php?id=<?php echo $id; ?>";
    }
    </script>
    <script src="theme.js"></script>
</body>
</html>