<?php
session_start();
include "config.php";

if(!isset($_SESSION['user_name'])){
    header("Location: login.html");
    exit();
}

$user = $_SESSION['user_name'];
// Join with slots table to retrieve actual human-readable slot numbers (e.g. C1, B5)
$sql = "SELECT b.*, s.slot_number 
        FROM bookings b 
        LEFT JOIN slots s ON b.slot_id = s.id 
        WHERE b.user_name='$user' 
        ORDER BY b.entry_time DESC";
$result = mysqli_query($conn, $sql);
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>My Parking History | SpotParkz</title>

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
    --danger-glow: rgba(239, 68, 68, 0.3);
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
    flex-direction: column;
    position: relative;
    overflow-x: hidden;
}

/* --- Floating Mesh Gradients --- */
.orb {
    position: fixed;
    border-radius: 50%;
    filter: blur(140px);
    z-index: -1;
    opacity: 0.18;
    animation: orbDrift 25s infinite alternate ease-in-out;
}
.orb-1 { width: 650px; height: 650px; background: radial-gradient(circle, var(--primary) 0%, transparent 70%); top: -180px; right: -150px; }
.orb-2 { width: 550px; height: 550px; background: radial-gradient(circle, var(--secondary) 0%, transparent 70%); bottom: -120px; left: -120px; animation-delay: -7s; }

@keyframes orbDrift { 
    0% { transform: translate(0, 0) scale(1); } 
    100% { transform: translate(-80px, 80px) scale(1.1); } 
}

/* Extra floaty objects for high-fidelity aesthetics */
.decorative-orb {
    position: absolute;
    width: 140px;
    height: 140px;
    border-radius: 50%;
    background: linear-gradient(135deg, rgba(34, 197, 94, 0.04) 0%, rgba(59, 130, 246, 0.04) 100%);
    border: 1px solid rgba(255,255,255,0.02);
    backdrop-filter: blur(5px);
    z-index: 1;
    pointer-events: none;
    animation: slowFloat 15s infinite ease-in-out;
}
.decor-1 { top: 20%; left: 4%; }
.decor-2 { bottom: 15%; right: 4%; animation-delay: -5s; animation-duration: 20s; }

@keyframes slowFloat {
    0%, 100% { transform: translate(0, 0) scale(1) rotate(0deg); }
    50% { transform: translate(15px, -25px) scale(1.04) rotate(180deg); }
}

/* Transparent Glass Navigation Header */
.nav {
    position: fixed;
    top: 0;
    left: 0;
    right: 0;
    height: 88px;
    padding: 0 40px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    z-index: 1000;
    transition: all 0.4s ease;
    background: rgba(2, 6, 23, 0.6);
    backdrop-filter: blur(24px);
    border-bottom: 1px solid var(--border-glass);
}

.brand-logo {
    display: flex;
    align-items: center;
    gap: 12px;
    text-decoration: none;
}

.brand-icon {
    height: 38px;
    width: auto;
    filter: drop-shadow(0 0 8px var(--primary-glow));
}

.brand-text {
    font-size: 1.35rem;
    font-weight: 800;
    letter-spacing: -0.5px;
    color: white;
    background: linear-gradient(135deg, #fff 40%, var(--text-secondary) 100%);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
}

.btn-secondary {
    box-sizing: border-box;
    padding: 10px 20px;
    border-radius: 100px;
    cursor: pointer;
    font-weight: 600;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    transition: all 0.3s ease;
    background: rgba(255, 255, 255, 0.03);
    color: white;
    border: 1px solid var(--border-glass);
    text-decoration: none;
    font-size: 0.9rem;
}

.btn-secondary:hover {
    background: rgba(255, 255, 255, 0.08);
    transform: translateY(-2px);
    border-color: rgba(255,255,255,0.2);
}

/* Main Layout Centering */
.main {
    flex: 1;
    display: flex;
    justify-content: center;
    align-items: flex-start;
    padding: 140px 24px 60px;
    position: relative;
    z-index: 10;
    animation: fadeInUp 0.8s cubic-bezier(0.16, 1, 0.3, 1) forwards;
}

@keyframes fadeInUp {
    from { opacity: 0; transform: translateY(20px); }
    to { opacity: 1; transform: translateY(0); }
}

/* Premium Glass Container */
.container {
    width: 100%;
    max-width: 950px;
    background: var(--bg-card);
    backdrop-filter: blur(28px);
    border: 1px solid var(--border-glass);
    border-radius: 36px;
    padding: 40px;
    box-shadow: 0 30px 60px rgba(0, 0, 0, 0.6);
}

.history-header {
    display: flex;
    align-items: center;
    gap: 16px;
    margin-bottom: 35px;
    border-bottom: 1px solid var(--border-glass);
    padding-bottom: 20px;
}

.history-icon-box {
    width: 48px;
    height: 48px;
    border-radius: 14px;
    background: var(--primary-glow);
    color: var(--primary);
    display: flex;
    align-items: center;
    justify-content: center;
}

.history-header h2 {
    font-size: 1.6rem;
    font-weight: 800;
    letter-spacing: -0.5px;
    background: linear-gradient(135deg, #fff 40%, var(--text-secondary) 100%);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
}

/* High-Fidelity Table Styling */
.table-responsive {
    width: 100%;
    overflow-x: auto;
    border-radius: 18px;
    border: 1px solid var(--border-glass);
    background: rgba(255, 255, 255, 0.01);
    -ms-overflow-style: none;
    scrollbar-width: none;
}

.table-responsive::-webkit-scrollbar {
    display: none;
}

table {
    width: 100%;
    border-collapse: collapse;
    text-align: left;
}

th {
    background: rgba(15, 23, 42, 0.4);
    padding: 18px 24px;
    font-size: 0.8rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 1.5px;
    color: var(--text-secondary);
    border-bottom: 1px solid var(--border-glass);
}

td {
    padding: 20px 24px;
    font-size: 0.95rem;
    color: var(--text-primary);
    border-bottom: 1px solid rgba(255, 255, 255, 0.03);
    transition: all 0.3s ease;
}

tr {
    transition: background 0.3s ease;
}

tr:hover td {
    background: rgba(255, 255, 255, 0.02);
    color: white;
}

tr:last-child td {
    border-bottom: none;
}

/* Badge/Tag Styles */
.slot-badge {
    background: var(--secondary-glow);
    color: var(--secondary);
    border: 1px solid rgba(59, 130, 246, 0.2);
    padding: 4px 12px;
    border-radius: 8px;
    font-size: 0.8rem;
    font-weight: 700;
    letter-spacing: 0.5px;
    display: inline-flex;
    align-items: center;
    gap: 4px;
}

.vehicle-text {
    font-weight: 600;
    letter-spacing: 0.5px;
    color: #e2e8f0;
}

.time-text {
    font-size: 0.9rem;
    color: var(--text-secondary);
    display: inline-flex;
    align-items: center;
    gap: 6px;
}

/* Custom Status Badges */
.status-badge {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 6px 14px;
    border-radius: 100px;
    font-size: 0.8rem;
    font-weight: 700;
    letter-spacing: 0.3px;
}

.status-badge.completed {
    background: rgba(34, 197, 94, 0.08);
    color: var(--primary);
    border: 1px solid rgba(34, 197, 94, 0.2);
}

.btn-exit {
    background: var(--danger);
    color: white;
    padding: 8px 16px;
    border-radius: 100px;
    font-size: 0.8rem;
    font-weight: 700;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    gap: 6px;
    border: none;
    cursor: pointer;
    box-shadow: 0 4px 12px rgba(239, 68, 68, 0.2);
    transition: all 0.3s cubic-bezier(0.175, 0.885, 0.32, 1.275);
}

.btn-exit:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 20px var(--danger-glow);
    background: #ff5252;
}

.no-bookings {
    text-align: center;
    padding: 60px 20px;
    color: var(--text-secondary);
}

.no-bookings span {
    font-size: 48px;
    color: var(--text-muted);
    margin-bottom: 16px;
}

.no-bookings p {
    font-size: 1rem;
    font-weight: 500;
}

/* Footer style synchronization */
footer {
    text-align: center;
    padding: 24px;
    background: #020617;
    border-top: 1px solid var(--border-glass);
    color: var(--text-muted);
    font-size: 0.85rem;
    position: relative;
    z-index: 100;
}

@media (max-width: 768px) {
    .nav { padding: 0 20px; }
    .container { padding: 25px; border-radius: 28px; }
    th, td { padding: 16px; }
}
</style>
</head>

<body>
    <!-- Background visual mesh fields -->
    <div class="orb orb-1"></div>
    <div class="orb orb-2"></div>
    
    <!-- Float elements -->
    <div class="decorative-orb decor-1"></div>
    <div class="decorative-orb decor-2"></div>

    <!-- Navigation Header -->
    <nav class="nav">
        <a href="index.html" class="brand-logo">
            <img src="assets/logo.png" alt="SpotParkz Logo" class="brand-icon">
            <span class="brand-text">SpotParkz</span>
        </a>
        <a href="smart_dashboard.php" class="btn btn-secondary">
            <span class="material-symbols-outlined" style="font-size: 18px;">arrow_back</span>
            Back to Dashboard
        </a>
    </nav>

    <!-- Main Container Layout -->
    <main class="main">
        <div class="container">
            <div class="history-header">
                <div class="history-icon-box">
                    <span class="material-symbols-outlined" style="font-size: 24px;">history</span>
                </div>
                <h2>My Booking History</h2>
            </div>

            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>Slot</th>
                            <th>Entry Time</th>
                            <th>Phone Contact</th>
                            <th>Vehicle Number</th>
                            <th>Session Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        if(mysqli_num_rows($result) > 0) {
                            while($row = mysqli_fetch_assoc($result)){ 
                                $slot_display = htmlspecialchars($row['slot_number'] ?? '#'.$row['slot_id']);
                                $entry_display = date('d-M-Y h:i A', strtotime($row['entry_time']));
                        ?>
                        <tr>
                            <td>
                                <span class="slot-badge">
                                    <span class="material-symbols-outlined" style="font-size: 16px;">local_parking</span>
                                    <?php echo $slot_display; ?>
                                </span>
                            </td>
                            <td>
                                <span class="time-text">
                                    <span class="material-symbols-outlined" style="font-size: 16px;">schedule</span>
                                    <?php echo $entry_display; ?>
                                </span>
                            </td>
                            <td><?php echo htmlspecialchars($row['phone']); ?></td>
                            <td><span class="vehicle-text"><?php echo htmlspecialchars($row['vehicle_number']); ?></span></td>
                            <td>
                                <?php if($row['exit_time'] == NULL){ ?>
                                <a href="payment.php?id=<?php echo $row['id']; ?>" class="btn-exit">
                                    <span class="material-symbols-outlined" style="font-size: 16px;">logout</span>
                                    Exit & Pay
                                </a>
                                <?php } else { ?>
                                <span class="status-badge completed">
                                    <span class="material-symbols-outlined" style="font-size: 16px;">check_circle</span>
                                    Completed
                                </span>
                                <?php } ?>
                            </td>
                        </tr>
                        <?php 
                            }
                        } else { 
                        ?>
                        <tr>
                            <td colspan="5">
                                <div class="no-bookings">
                                    <span class="material-symbols-outlined">history_toggle_off</span>
                                    <p>No active or past bookings found in your history.</p>
                                </div>
                            </td>
                        </tr>
                        <?php } ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>

    <footer>
        &copy; 2026 SpotParkz Smart Parking System. All rights reserved.
    </footer>

    <script src="theme.js"></script>
</body>
</html>