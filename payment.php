<?php
session_start();
include "config.php";

if(!isset($_SESSION['user_name'])){
    header("Location: login.html");
    exit();
}

if(isset($_GET['id'])){
    $id = $_GET['id'];

    // Join with slots table to get human-readable slot number and calculate elapsed seconds
    $res = mysqli_query($conn, "SELECT b.*, s.slot_number, (UNIX_TIMESTAMP(NOW()) - UNIX_TIMESTAMP(b.entry_time)) AS elapsed_seconds FROM bookings b JOIN slots s ON b.slot_id = s.id WHERE b.id='$id'");
    $row = mysqli_fetch_assoc($res);

    if(!$row){
        echo "Invalid Booking";
        exit();
    }

    $elapsed = intval($row['elapsed_seconds'] ?? 0);
    $hours = ceil($elapsed / 3600);
    if($hours < 1){ $hours = 1; }

    $price = $hours * 20; // ₹20 per hour
} else {
    echo "No booking ID specified";
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Secure Checkout | SpotParkz</title>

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

/* Simulated Ticket Receipt */
.ticket-receipt {
    background: rgba(255, 255, 255, 0.015);
    border: 1px dashed rgba(255, 255, 255, 0.12);
    border-radius: 24px;
    padding: 28px;
    margin-bottom: 30px;
    position: relative;
    overflow: hidden;
}

.ticket-receipt::before, .ticket-receipt::after {
    content: '';
    position: absolute;
    width: 16px;
    height: 16px;
    background: var(--bg-dark);
    border-radius: 50%;
    z-index: 5;
    transition: background 0.4s ease;
}
.ticket-receipt::before { top: calc(50% - 8px); left: -8px; }
.ticket-receipt::after { top: calc(50% - 8px); right: -8px; }

.receipt-header {
    text-align: center;
    margin-bottom: 20px;
}

.receipt-title {
    font-size: 0.8rem;
    color: var(--text-secondary);
    text-transform: uppercase;
    letter-spacing: 2px;
    font-weight: 800;
}

.receipt-price {
    font-size: 3rem;
    font-weight: 900;
    color: white;
    margin-top: 5px;
    letter-spacing: -1px;
    background: linear-gradient(135deg, #fff 40%, var(--text-secondary) 100%);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
}

.receipt-price span {
    font-size: 1.5rem;
    font-weight: 600;
    color: var(--text-secondary);
}

.receipt-grid {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 18px;
    margin-top: 10px;
}

.receipt-item h5 {
    font-size: 0.75rem;
    color: var(--text-muted);
    text-transform: uppercase;
    letter-spacing: 0.5px;
    font-weight: 600;
    margin: 0;
}

.receipt-item p {
    font-size: 0.95rem;
    font-weight: 700;
    color: white;
    margin: 4px 0 0 0;
}

.slot-indicator {
    color: var(--secondary) !important;
    background: var(--secondary-glow);
    padding: 2px 10px;
    border-radius: 8px;
    font-size: 0.85rem !important;
    display: inline-block;
    border: 1px solid rgba(59, 130, 246, 0.2);
}

/* Payment Methods */
.section-title {
    font-size: 0.85rem;
    font-weight: 800;
    color: var(--text-secondary);
    text-transform: uppercase;
    letter-spacing: 1.5px;
    margin-bottom: 18px;
    display: flex;
    align-items: center;
    gap: 8px;
}

.payment-btn {
    width: 100%;
    padding: 18px 22px;
    border-radius: 20px;
    border: 1px solid var(--border-glass);
    background: rgba(255, 255, 255, 0.02);
    color: white;
    cursor: pointer;
    transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 14px;
}

.payment-btn:hover {
    background: rgba(255, 255, 255, 0.05);
    border-color: var(--primary);
    transform: translateY(-4px);
    box-shadow: 0 15px 30px -10px var(--primary-glow);
}

.payment-info {
    display: flex;
    align-items: center;
    gap: 16px;
}

.payment-info span.icon {
    font-size: 30px;
    color: var(--primary);
    filter: drop-shadow(0 0 6px var(--primary-glow));
}

.payment-info h4 {
    font-size: 0.95rem;
    font-weight: 800;
    color: white;
    text-align: left;
    margin: 0;
}

.payment-info p {
    font-size: 0.75rem;
    color: var(--text-secondary);
    text-align: left;
    margin: 2px 0 0 0;
}

.payment-btn span.arrow {
    font-size: 20px;
    color: var(--text-muted);
    transition: transform 0.3s;
}

.payment-btn:hover span.arrow {
    color: white;
    transform: translateX(4px);
}

.btn-direct {
    background: rgba(255, 255, 255, 0.01);
}

.btn-direct:hover {
    border-color: var(--secondary);
    box-shadow: 0 15px 30px -10px var(--secondary-glow);
}

.btn-direct .payment-info span.icon {
    color: var(--secondary);
    filter: drop-shadow(0 0 6px var(--secondary-glow));
}

/* Security Badging */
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

.back-link {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    color: var(--text-secondary);
    text-decoration: none;
    font-size: 0.9rem;
    font-weight: 700;
    margin-top: 25px;
    padding: 12px 24px;
    border-radius: 100px;
    border: 1px solid var(--border-glass);
    background: rgba(255,255,255,0.02);
    transition: all 0.4s ease;
}

.back-link:hover {
    color: white;
    background: rgba(255,255,255,0.06);
    border-color: white;
    transform: translateY(-2px);
}

.back-link span {
    font-size: 18px;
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

            <!-- Premium Ticket Receipt -->
            <div class="ticket-receipt">
                <div class="receipt-header">
                    <div class="receipt-title">Amount Outstanding</div>
                    <div class="receipt-price">₹<?php echo $price; ?><span>.00</span></div>
                </div>

                <div style="height: 1px; background: rgba(255,255,255,0.06); margin: 18px 0; border-top: 1.5px dashed rgba(255,255,255,0.1);"></div>

                <div class="receipt-grid">
                    <div class="receipt-item">
                        <h5>Booking ID</h5>
                        <p>#<?php echo $row['id']; ?></p>
                    </div>
                    <div class="receipt-item">
                        <h5>Slot Number</h5>
                        <p><span class="slot-indicator"><?php echo htmlspecialchars($row['slot_number']); ?></span></p>
                    </div>
                    <div class="receipt-item" style="grid-column: span 2;">
                        <h5>Vehicle Number</h5>
                        <p><?php echo htmlspecialchars($row['vehicle_number']); ?></p>
                    </div>
                    <div class="receipt-item">
                        <h5>Parking Duration</h5>
                        <p><?php echo $hours; ?> Hr<?php echo $hours > 1 ? 's' : ''; ?></p>
                    </div>
                    <div class="receipt-item">
                        <h5>Hourly Rate</h5>
                        <p>₹20.00 / hr</p>
                    </div>
                </div>
            </div>

            <!-- Payment Methods Selection -->
            <div class="section-title">
                <span class="material-symbols-outlined" style="font-size: 16px;">account_balance_wallet</span>
                <span>Select Payment Method</span>
            </div>

            <!-- UPI Scan Pathway -->
            <button class="payment-btn" onclick="goToUPI()">
                <div class="payment-info">
                    <span class="material-symbols-outlined icon">qr_code_2</span>
                    <div>
                        <h4>UPI Scan & Instant Pay</h4>
                        <p>Scan QR via PhonePe, GPay, Paytm</p>
                    </div>
                </div>
                <span class="material-symbols-outlined arrow">arrow_forward</span>
            </button>

            <!-- Direct/Cash/Card Form Submission -->
            <form id="direct-payment-form" action="confirm_payment.php" method="POST">
                <input type="hidden" name="id" value="<?php echo $id; ?>">
                <input type="hidden" name="price" value="<?php echo $price; ?>">
                
                <button type="submit" class="payment-btn btn-direct">
                    <div class="payment-info">
                        <span class="material-symbols-outlined icon">payments</span>
                        <div>
                            <h4>Settle via Counter / Card</h4>
                            <p>Cash settlement / Direct Credit Card</p>
                        </div>
                    </div>
                    <span class="material-symbols-outlined arrow">arrow_forward</span>
                </button>
            </form>

            <div style="text-align: center;">
                <a href="history.php" class="back-link">
                    <span class="material-symbols-outlined">arrow_back</span> Back to Booking History
                </a>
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
    function goToUPI(){
        window.location.href = "upi_payment.php?id=<?php echo $id; ?>&price=<?php echo $price; ?>";
    }
    </script>
    <script src="theme.js"></script>
</body>
</html>