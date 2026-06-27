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
<title>Verifying Transaction | ParkSmart</title>

<!-- Fonts & Icons -->
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200" />

<style>
:root {
    --primary: #22c55e;
    --primary-glow: rgba(34, 197, 94, 0.4);
    --secondary: #3b82f6;
    --secondary-glow: rgba(59, 130, 246, 0.4);
    --danger: #ef4444;
    --text-secondary: #94a3b8;
    --text-muted: #64748b;
    --border-glass: rgba(255, 255, 255, 0.08);
    --bg-card: rgba(15, 23, 42, 0.6);
}

* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
    font-family: 'Outfit', sans-serif;
}

body {
    background: #020617;
    color: white;
    min-height: 100vh;
    display: flex;
    justify-content: center;
    align-items: center;
    position: relative;
    overflow-x: hidden;
    padding: 20px;
}

/* --- Floating Mesh Gradients --- */
.orb {
    position: fixed;
    border-radius: 50%;
    filter: blur(120px);
    z-index: -1;
    opacity: 0.2;
    animation: orbMove 25s infinite alternate ease-in-out;
}
.orb-1 { width: 600px; height: 600px; background: radial-gradient(circle, var(--primary) 0%, transparent 70%); top: -150px; right: -150px; }
.orb-2 { width: 500px; height: 500px; background: radial-gradient(circle, var(--secondary) 0%, transparent 70%); bottom: -100px; left: -100px; animation-delay: -7s; }

@keyframes orbMove { 
    from { transform: translate(0, 0) scale(1); } 
    to { transform: translate(-100px, 100px) scale(1.1); } 
}

.glass-card {
    background: var(--bg-card);
    backdrop-filter: blur(24px);
    border: 1px solid var(--border-glass);
    border-radius: 32px;
    width: 100%;
    max-width: 440px;
    padding: 50px 40px;
    box-shadow: 0 30px 60px rgba(0, 0, 0, 0.6);
    position: relative;
    z-index: 10;
    text-align: center;
}

/* Spinner Animation */
.spinner-container {
    position: relative;
    width: 100px;
    height: 100px;
    margin: 0 auto 30px;
}

.spinner {
    width: 100%;
    height: 100%;
    border: 5px dashed rgba(34, 197, 94, 0.1);
    border-top: 5px solid var(--primary);
    border-right: 5px solid var(--primary);
    border-radius: 50%;
    animation: spin 1.2s cubic-bezier(0.5, 0, 0.5, 1) infinite;
    filter: drop-shadow(0 0 10px var(--primary-glow));
}

@keyframes spin {
    0% { transform: rotate(0deg); }
    100% { transform: rotate(360deg); }
}

.pulse-lock {
    position: absolute;
    top: 50%;
    left: 50%;
    transform: translate(-50%, -50%);
    font-size: 32px;
    color: var(--primary);
    animation: pulse 1.8s infinite ease-in-out;
}

@keyframes pulse {
    0%, 100% { transform: translate(-50%, -50%) scale(1); opacity: 0.8; }
    50% { transform: translate(-50%, -50%) scale(1.15); opacity: 1; filter: drop-shadow(0 0 8px var(--primary-glow)); }
}

.title {
    font-size: 1.6rem;
    font-weight: 800;
    letter-spacing: -0.5px;
    background: linear-gradient(135deg, #fff, #94a3b8);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    margin-bottom: 10px;
}

.message {
    color: var(--text-secondary);
    font-size: 0.95rem;
    line-height: 1.6;
    margin-bottom: 25px;
}

.amount {
    font-size: 1.2rem;
    color: white;
    font-weight: 700;
    background: rgba(255, 255, 255, 0.03);
    border: 1px solid var(--border-glass);
    padding: 10px 20px;
    border-radius: 12px;
    display: inline-block;
    letter-spacing: 0.5px;
}

.caution {
    color: var(--text-muted);
    font-size: 0.8rem;
    margin-top: 35px;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 6px;
}

.caution span {
    font-size: 16px;
}
</style>
</head>

<body>
    <!-- Background mesh orbs -->
    <div class="orb orb-1"></div>
    <div class="orb orb-2"></div>

    <div class="glass-card">
        <div class="spinner-container">
            <div class="spinner"></div>
            <span class="material-symbols-outlined pulse-lock">lock</span>
        </div>

        <h2 class="title">Verifying Payment</h2>
        <p class="message">Please wait while we secure your transaction details with your bank. This usually takes a few seconds.</p>

        <div class="amount">
            Transaction Amount: ₹<?php echo htmlspecialchars($price); ?>.00
        </div>

        <div class="caution">
            <span class="material-symbols-outlined">warning</span>
            Do not close, refresh, or navigate away from this window.
        </div>
    </div>

    <script>
    // ⏳ WAIT 3 SECONDS THEN DIRECT TO CONFIRM
    setTimeout(function(){
        window.location.href = "confirm_payment.php?id=<?php echo $id; ?>&price=<?php echo $price; ?>";
    }, 3000);
    </script>
    <script src="theme.js"></script>
</body>
</html>