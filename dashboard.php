<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();

if(!isset($_SESSION['user_name'])){
    header("Location: login.html");
    exit();
}

include "config.php";

mysqli_query($conn, "
    UPDATE bookings 
    SET exit_time = NOW(), price = 0
    WHERE exit_time IS NULL 
    AND entry_time < NOW() - INTERVAL 1 DAY
");

mysqli_query($conn, "
    UPDATE slots s
    JOIN bookings b ON s.id = b.slot_id
    SET s.status='available'
    WHERE b.exit_time IS NOT NULL
");

/* 📊 COUNTS */
$total_q = mysqli_query($conn, "SELECT * FROM slots");
$total = mysqli_num_rows($total_q);
$available = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM slots WHERE status='available'"));
$occupied = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM slots WHERE status='occupied'"));

// Fetch all slots for pre-rendering
$slots_data = [];
$slots_res = mysqli_query($conn, "SELECT id, slot_number, status FROM slots");
while($row = mysqli_fetch_assoc($slots_res)) {
    $slots_data[$row['slot_number']] = $row;
}

function renderSlot($label, $data) {
    $id = isset($data[$label]) ? $data[$label]['id'] : 0;
    $status = isset($data[$label]) ? $data[$label]['status'] : 'available';
    $status_class = ($status === 'occupied') ? 'occupied' : 'available';
    echo "
    <div class='parking-space $status_class' data-id='$id' data-status='$status'>
        <div class='space-label'>$label</div>
        <span class='status-text $status_class'>$status</span>
    </div>";
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Smart Parking Dashboard</title>

<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">

<style>
* { margin:0; padding:0; box-sizing:border-box; font-family:'Poppins',sans-serif; }
body { background:#020617; color:white; overflow-x:hidden; }
body::before {
    content:""; position:fixed; width:100%; height:100%;
    background: linear-gradient(rgba(2,6,23,0.88),rgba(2,6,23,0.92)),
    url("https://images.unsplash.com/photo-1506521781263-d8422e82f27a") no-repeat center center/cover;
    z-index:-10;
}

nav {
    width:100%; padding:18px 45px; display:flex; justify-content:space-between; align-items:center;
    background:rgba(255,255,255,0.05); backdrop-filter:blur(14px); border-bottom:1px solid rgba(255,255,255,0.08);
}
.logo { font-size:38px; font-weight:700; background:linear-gradient(to right,#22c55e,#60a5fa); -webkit-background-clip:text; color:transparent; }
.logout-btn { padding:13px 25px; border:none; border-radius:14px; background:#ef4444; color:white; font-size:15px; font-weight:600; cursor:pointer; transition:0.3s; }

.dashboard { padding:18px 30px; text-align:center; }
.dashboard h1 { font-size:45px; background:linear-gradient(to right,#22c55e,#60a5fa); -webkit-background-clip:text; color:transparent; }

.vehicle-tabs { display:flex; justify-content:center; gap:14px; margin:24px 0; }
.vehicle-btn { padding:14px 28px; border:none; border-radius:40px; background:rgba(255,255,255,0.08); color:white; font-size:16px; font-weight:600; cursor:pointer; transition:0.4s; border:1px solid rgba(255,255,255,0.1); }
.vehicle-btn.active { background:linear-gradient(135deg,#22c55e,#4ade80); box-shadow:0 0 25px rgba(34,197,94,0.5); }

.stats { display:flex; justify-content:center; gap:20px; margin-bottom:25px; }
.stat-box { width:170px; padding:20px; border-radius:22px; background:rgba(255,255,255,0.06); border:1px solid rgba(255,255,255,0.08); backdrop-filter:blur(14px); }
.stat-box h2 { font-size:30px; color:#4ade80; }

/* SLIDER CSS */
.slider-container { width: 100%; overflow: hidden; position: relative; }
.slider { display: flex; transition: 0.6s cubic-bezier(0.45, 0, 0.55, 1); }
.slide { min-width: 100%; flex-shrink: 0; }

.parking-lot-wrapper {
    background-color: #18181b; background-image: url('https://www.transparenttextures.com/patterns/asphalt-pattern.png');
    border: 6px solid #3f3f46; border-radius: 20px; padding: 40px 20px; margin: 20px auto;
    max-width: 95%; box-shadow: 0 20px 50px rgba(0,0,0,0.8); position: relative;
}
.parking-row { display: flex; justify-content: center; flex-wrap: wrap; gap: 10px; margin-bottom: 30px; }
.road-lane { height: 80px; width: 100%; border-top: 4px dashed #fbbf24; border-bottom: 4px dashed #fbbf24; margin: 20px 0; opacity: 0.5; }

.parking-space {
    width: 90px; height: 150px; border: 3px solid rgba(255,255,255,0.1); border-radius: 12px;
    position: relative; cursor: pointer; transition: 0.4s cubic-bezier(0.4, 0, 0.2, 1); 
    display: flex; flex-direction: column; align-items: center; padding: 15px 5px;
    background: rgba(255,255,255,0.02);
}
/* Status Colors */
.parking-space.available { 
    border-color: #22c55e !important; 
    background: rgba(34,197,94,0.05) !important; 
    box-shadow: inset 0 0 20px rgba(34,197,94,0.1), 0 0 15px rgba(34,197,94,0.1);
}
.parking-space.occupied { 
    border-color: #ef4444 !important; 
    background: rgba(239,68,68,0.1) !important; 
    box-shadow: inset 0 0 20px rgba(239,68,68,0.15), 0 0 15px rgba(239,68,68,0.2);
}

.parking-space:hover { 
    transform: translateY(-5px) scale(1.03); 
    z-index: 10; 
    box-shadow: 0 15px 35px rgba(0,0,0,0.6);
}

.parking-space.is-mine {
    border-style: dashed !important;
    border-width: 4px !important;
    border-color: #60a5fa !important;
    animation: pulse-border 2s infinite;
}

@keyframes pulse-border {
    0% { box-shadow: 0 0 5px rgba(96,165,250,0.4); }
    50% { box-shadow: 0 0 20px rgba(96,165,250,0.8); }
    100% { box-shadow: 0 0 5px rgba(96,165,250,0.4); }
}

.space-label { 
    font-size: 16px; font-weight: 800; color: #fff; opacity: 0.9;
    text-shadow: 0 0 10px rgba(0,0,0,0.5); margin-top: 10px;
}
.status-text { 
    font-size: 10px; font-weight: 800; text-transform: uppercase; 
    z-index: 5; position: absolute; bottom: 12px; width: 80%; text-align: center;
    border-radius: 6px; padding: 4px 0; letter-spacing: 0.5px;
}
.status-text.available { color: #fff; background: #22c55e; box-shadow: 0 4px 10px rgba(34,197,94,0.3); }
.status-text.occupied { color: #ffffff; background: #ef4444; box-shadow: 0 4px 10px rgba(239,68,68,0.4); }

@keyframes pulse-red {
    0% { box-shadow: 0 0 5px rgba(239,68,68,0.4); }
    50% { box-shadow: 0 0 20px rgba(239,68,68,0.8); }
    100% { box-shadow: 0 0 5px rgba(239,68,68,0.4); }
}

/* Legend */
.legend { display: flex; justify-content: center; gap: 20px; margin-bottom: 20px; }
.legend-item { display: flex; align-items: center; gap: 8px; font-size: 14px; font-weight: 500; }
.legend-color { width: 16px; height: 16px; border-radius: 4px; border: 2px solid white; }
.legend-available { background: rgba(34,197,94,0.2); border-color: #22c55e; box-shadow: 0 0 10px rgba(34,197,94,0.3); }
.legend-occupied { background: rgba(239,68,68,0.2); border-color: #ef4444; box-shadow: 0 0 10px rgba(239,68,68,0.3); }

.vehicle-wrapper {
    position: absolute; top: 22%; left: 15%; width: 70%; height: 56%; opacity: 0; transform: scale(0.8) translateY(-10px);
    transition: 0.6s cubic-bezier(0.34, 1.56, 0.64, 1); z-index: 2;
}
.parking-space.occupied .vehicle-wrapper { opacity: 1; transform: scale(1) translateY(0); }

/* Modals */
.modal-overlay {
    position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.85);
    backdrop-filter:blur(10px); display:none; justify-content:center; align-items:center; z-index:2000;
}
.modal-overlay.active { display:flex; animation: fadeIn 0.3s; }
.modal-content {
    background:#1e293b; border:1px solid rgba(255,255,255,0.1); border-radius:24px;
    padding:40px; text-align:center; width:90%; max-width:400px; box-shadow:0 25px 50px rgba(0,0,0,0.5);
}
.modal-content h2 { margin-bottom: 15px; color: #4ade80; }
.modal-content p { color: #94a3b8; margin-bottom: 25px; }
.modal-content input {
    width:100%; padding:14px; margin-bottom:15px; border-radius:12px; background:#0f172a;
    border:1px solid #334155; color:white; outline:none;
}
.qr-container img { width: 200px; height: 200px; margin: 20px 0; border-radius: 10px; border: 5px solid white; }
.btn-group { display: flex; flex-direction: column; gap: 10px; }
.btn { padding:14px; border:none; border-radius:12px; font-weight:600; cursor:pointer; transition:0.3s; }
.btn-primary { background:#22c55e; color:white; }
.btn-secondary { background:#334155; color:white; }

@keyframes fadeIn { from { opacity: 0; } to { opacity: 1; } }
</style>
</head>

<body>

<!-- NAVBAR -->

<nav>

<div class="logo">SpotParkz</div>

<a href="logout.php" style="text-decoration:none;">
    <button class="logout-btn">
    Logout
    </button>
</a>

</nav>

<!-- DASHBOARD -->

<section class="dashboard">

<h1>Welcome Test1 👋</h1>

<p>
Vehicle-wise Smart Parking Dashboard
</p>

<!-- VEHICLE BUTTONS -->

<div class="vehicle-tabs">

<button class="vehicle-btn active"
onclick="goToSlide(0)">
🚗 Cars
</button>

<button class="vehicle-btn"
onclick="goToSlide(1)">
🏍 Bikes
</button>

<button class="vehicle-btn"
onclick="goToSlide(2)">
🚚 Trucks
</button>

<button class="vehicle-btn"
onclick="goToSlide(3)">
⚡ EV
</button>

</div>

<!-- STATS -->
<div class="stats">
    <div class="stat-box">
        <h3>Total</h3>
        <h2 id="count-total"><?php echo $total; ?></h2>
    </div>
    <div class="stat-box">
        <h3>Available</h3>
        <h2 id="count-available"><?php echo $available; ?></h2>
    </div>
    <div class="stat-box">
        <h3>Occupied</h3>
        <h2 id="count-occupied"><?php echo $occupied; ?></h2>
    </div>
</div>


<!-- Legend -->
<div class="legend">
    <div class="legend-item">
        <div class="legend-color legend-available"></div>
        <span>Available</span>
    </div>
    <div class="legend-item">
        <div class="legend-color legend-occupied"></div>
        <span>Occupied</span>
    </div>
</div>


<!-- ONLY THESE SLIDES -->
<!-- NO REGISTER / NO OTHER PAGE -->

<button class="arrow left"
onclick="prevSlide()">❮</button>

<button class="arrow right"
onclick="nextSlide()">❯</button>

<div class="slider-container">

<div class="slider" id="slider">

<!-- ================= CAR ================= -->
<div class="slide">
  <div class="parking-lot-wrapper">
    <div class="parking-row top">
      <?php for($i=1;$i<=8;$i++) renderSlot("C$i", $slots_data); ?>
    </div>
    <div class="road-lane"><div class="road-lines"></div></div>
    <div class="parking-row bottom">
      <?php for($i=9;$i<=15;$i++) renderSlot("C$i", $slots_data); ?>
    </div>
  </div>
</div>

<!-- ================= BIKE ================= -->
<div class="slide">
  <div class="parking-lot-wrapper">
    <div class="parking-row top">
      <?php for($i=1;$i<=5;$i++) renderSlot("B$i", $slots_data); ?>
    </div>
    <div class="road-lane"><div class="road-lines"></div></div>
    <div class="parking-row bottom">
      <?php for($i=6;$i<=10;$i++) renderSlot("B$i", $slots_data); ?>
    </div>
  </div>
</div>

<!-- ================= TRUCK ================= -->
<div class="slide">
  <div class="parking-lot-wrapper">
    <div class="parking-row top">
      <?php for($i=1;$i<=5;$i++) renderSlot("T$i", $slots_data); ?>
    </div>
    <div class="road-lane"><div class="road-lines"></div></div>
    <div class="parking-row bottom">
      <?php for($i=6;$i<=10;$i++) renderSlot("T$i", $slots_data); ?>
    </div>
  </div>
</div>

<!-- ================= EV ================= -->
<div class="slide">
  <div class="parking-lot-wrapper">
    <div class="parking-row top">
      <?php for($i=1;$i<=5;$i++) renderSlot("EV$i", $slots_data); ?>
    </div>
    <div class="road-lane"><div class="road-lines"></div></div>
    <div class="parking-row bottom">
      <?php for($i=6;$i<=10;$i++) renderSlot("EV$i", $slots_data); ?>
    </div>
  </div>
</div>
</div>

    </div>
  </div>
</div>

</div>
</div>

</section>

<footer>
© 2026 Smart Parking System | Premium Vehicle Dashboard
</footer>

<!-- MODALS -->

<!-- BOOKING MODAL -->
<div id="bookingModal" class="modal-overlay">
    <div class="modal-content">
        <h2>Book Slot</h2>
        <p id="modalSlotName"></p>
        <form id="bookingForm">
            <input type="hidden" id="slotIdInput">
            <input type="text" id="vehicleInput" placeholder="Vehicle Number (e.g. MH-12-AB-1234)" required>
            <input type="text" id="phoneInput" placeholder="Phone Number" required>
            <div class="btn-group">
                <button type="submit" class="btn btn-primary">Reserve Now</button>
                <button type="button" class="btn btn-secondary" onclick="closeModal('bookingModal')">Cancel</button>
            </div>
        </form>
    </div>
</div>

<!-- PAYMENT MODAL -->
<div id="paymentModal" class="modal-overlay">
    <div class="modal-content">
        <h2>Payment Required</h2>
        <p id="paymentInfo">Total Amount: ₹1 (1 Hour)</p>
        <div class="qr-container">
            <img src="assets/img/qr.png" alt="QR Code">
            <p style="font-size: 12px; color: #94a3b8; margin-top: 10px;">Scan QR Code to Pay</p>
        </div>
        <div class="btn-group">
            <button class="btn btn-primary" onclick="confirmPayment()">Payment Completed</button>
            <button class="btn btn-secondary" onclick="closeModal('paymentModal')">Pay Later</button>
        </div>
    </div>
</div>

<!-- RECEIPT MODAL -->
<div id="receiptModal" class="modal-overlay">
    <div class="modal-content" style="max-width: 500px; height: 80vh; overflow: hidden; padding: 0;">
        <iframe id="receiptFrame" src="" style="width: 100%; height: 100%; border: none;"></iframe>
        <button class="btn btn-secondary" style="position: absolute; bottom: 10px; right: 10px;" onclick="closeModal('receiptModal')">Close</button>
    </div>
</div>

<script>
let currentSlide = 0;
let currentBookingId = null;

// VEHICLE SVG TEMPLATES
const carSVG = `
<div class="vehicle-wrapper">
<svg class="vehicle-svg car-svg" viewBox="0 0 100 200" xmlns="http://www.w3.org/2000/svg">
  <defs>
    <linearGradient id="carBody" x1="0%" y1="0%" x2="0%" y2="100%">
      <stop offset="0%" stop-color="#fca5a5" /><stop offset="100%" stop-color="#ef4444" />
    </linearGradient>
  </defs>
  <rect x="15" y="10" width="70" height="180" rx="22" fill="url(#carBody)"/>
  <path d="M 22 45 Q 50 32 78 45 L 75 75 L 25 75 Z" fill="#0f172a"/>
  <rect x="23" y="70" width="54" height="60" rx="12" fill="#b91c1c"/>
  <rect x="22" y="185" width="16" height="6" rx="2" fill="#f87171"/>
  <rect x="62" y="185" width="16" height="6" rx="2" fill="#f87171"/>
</svg>
</div>`;

const bikeSVG = `
<div class="vehicle-wrapper">
<svg class="vehicle-svg bike-svg" viewBox="0 0 100 200" xmlns="http://www.w3.org/2000/svg">
  <defs>
    <linearGradient id="bikeBody" x1="0%" y1="0%" x2="0%" y2="100%">
      <stop offset="0%" stop-color="#60a5fa" /><stop offset="100%" stop-color="#2563eb" />
    </linearGradient>
  </defs>
  <rect x="44" y="10" width="12" height="35" rx="6" fill="#111"/>
  <rect x="44" y="155" width="12" height="35" rx="6" fill="#111"/>
  <rect x="40" y="30" width="20" height="140" rx="10" fill="url(#bikeBody)"/>
  <rect x="20" y="55" width="60" height="8" rx="4" fill="#475569"/>
  <circle cx="50" cy="90" r="14" fill="#1e293b"/>
</svg>
</div>`;

const truckSVG = `
<div class="vehicle-wrapper">
<svg class="vehicle-svg truck-svg" viewBox="0 0 100 200" xmlns="http://www.w3.org/2000/svg">
  <defs>
    <linearGradient id="truckCab" x1="0%" y1="0%" x2="0%" y2="100%">
      <stop offset="0%" stop-color="#fb923c" /><stop offset="100%" stop-color="#ea580c" />
    </linearGradient>
    <linearGradient id="truckTrailer" x1="0%" y1="0%" x2="100%" y2="0%">
      <stop offset="0%" stop-color="#94a3b8" /><stop offset="100%" stop-color="#94a3b8" />
    </linearGradient>
  </defs>
  <rect x="12" y="50" width="76" height="145" rx="4" fill="url(#truckTrailer)" stroke="#64748b" stroke-width="2"/>
  <rect x="15" y="5" width="70" height="42" rx="8" fill="url(#truckCab)"/>
  <rect x="18" y="22" width="64" height="12" rx="3" fill="#0f172a"/>
</svg>
</div>`;

const evSVG = `
<div class="vehicle-wrapper">
<svg class="vehicle-svg ev-svg" viewBox="0 0 100 200" xmlns="http://www.w3.org/2000/svg">
  <defs>
    <linearGradient id="evBody" x1="0%" y1="0%" x2="0%" y2="100%">
      <stop offset="0%" stop-color="#c084fc" /><stop offset="100%" stop-color="#9333ea" />
    </linearGradient>
  </defs>
  <rect x="15" y="10" width="70" height="180" rx="22" fill="url(#evBody)"/>
  <path d="M 22 45 Q 50 32 78 45 L 75 75 L 25 75 Z" fill="#0f172a"/>
  <line x1="20" y1="20" x2="20" y2="180" stroke="#4ade80" stroke-width="2" opacity="0.6"/>
  <line x1="80" y1="20" x2="80" y2="180" stroke="#4ade80" stroke-width="2" opacity="0.6"/>
</svg>
</div>`;

function getVehicleSVG(label) {
    if (label.startsWith('C')) return carSVG;
    if (label.startsWith('B')) return bikeSVG;
    if (label.startsWith('T')) return truckSVG;
    if (label.startsWith('EV')) return evSVG;
    return carSVG;
}

// FETCH AND UPDATE SLOTS
function updateUI() {
    fetch('get_slots.php')
    .then(res => res.json())
    .then(slots => {
        // Update Stats
        const prefixes = ['C', 'B', 'T', 'EV'];
        const currentPrefix = prefixes[currentSlide];
        const relevantSlots = slots.filter(s => s.slot_number.startsWith(currentPrefix));
        
        const total = relevantSlots.length;
        const available = relevantSlots.filter(s => s.status === 'available').length;
        const occupied = relevantSlots.filter(s => s.status === 'occupied').length;
        
        document.getElementById('count-total').innerText = total;
        document.getElementById('count-available').innerText = available;
        document.getElementById('count-occupied').innerText = occupied;

        document.querySelectorAll('.parking-space').forEach(space => {
            const labelEl = space.querySelector('.space-label');
            if (!labelEl) return;
            const label = labelEl.innerText.trim();
            const slotData = slots.find(s => s.slot_number === label);
            
            if (slotData) {
                space.dataset.id = slotData.id;
                space.dataset.status = slotData.status;
                
                // Status Class
                space.classList.remove('available', 'occupied');
                space.classList.add(slotData.status);
                
                // My Booking logic
                if (slotData.is_mine) {
                    space.classList.add('is-mine');
                    space.dataset.bookingId = slotData.booking_id;
                } else {
                    space.classList.remove('is-mine');
                    delete space.dataset.bookingId;
                }

                // Update Status Text
                let statusEl = space.querySelector('.status-text');
                if (!statusEl) {
                    statusEl = document.createElement('span');
                    statusEl.className = 'status-text';
                    space.appendChild(statusEl);
                }
                statusEl.innerText = slotData.is_mine ? "My Slot" : slotData.status;
                statusEl.className = 'status-text ' + slotData.status;

                // Dynamic Vehicle Rendering
                let vehicleWrapper = space.querySelector('.vehicle-wrapper');
                if (slotData.status === 'occupied') {
                    if (!vehicleWrapper) {
                        space.insertAdjacentHTML('afterbegin', getVehicleSVG(label));
                    }
                } else {
                    if (vehicleWrapper) vehicleWrapper.remove();
                }
            }
        });
    });
}

function openBookingModal(id, name) {
    document.getElementById('slotIdInput').value = id;
    document.getElementById('modalSlotName').innerText = "Slot: " + name;
    document.getElementById('bookingModal').classList.add('active');
}

function closeModal(id) {
    document.getElementById(id).classList.remove('active');
}

document.getElementById('bookingForm').onsubmit = function(e) {
    e.preventDefault();
    const phone = document.getElementById('phoneInput').value.trim();
    const phoneRegex = /^[0-9]{10}$/;
    if(!phoneRegex.test(phone)) {
        alert('Please enter a valid 10-digit phone number');
        return;
    }
    const formData = new FormData();
    formData.append('slot_id', document.getElementById('slotIdInput').value);
    formData.append('vehicle', document.getElementById('vehicleInput').value);
    formData.append('phone', phone);

    fetch('book_slot.php', { method: 'POST', body: formData })
    .then(res => res.json())
    .then(data => {
        if (data.success) {
            closeModal('bookingModal');
            updateUI();
            alert('Booking Confirmed! Your car is being parked.');
            
            currentBookingId = data.booking_id;
            setTimeout(() => {
                showPaymentInfo(data.booking_id);
            }, 2000);
        } else {
            alert(data.message);
        }
    });
};

function showPaymentInfo(bookingId) {
    document.getElementById('paymentModal').classList.add('active');
}

function confirmPayment() {
    if (!currentBookingId) {
        alert('Payment session error. Please click on your booked slot again.');
        return;
    }
    const formData = new FormData();
    formData.append('booking_id', currentBookingId);

    fetch('finalize_payment.php', { method: 'POST', body: formData })
    .then(res => res.json())
    .then(data => {
        if (data.success) {
            closeModal('paymentModal');
            updateUI();
            
            // Show Receipt
            document.getElementById('receiptFrame').src = data.receipt_url;
            document.getElementById('receiptModal').classList.add('active');
            
            alert('Payment Successful! Confirmations sent.');
        } else {
            alert(data.message);
        }
    });
}

// SLIDER LOGIC
function updateSlider() {
    const slider = document.getElementById('slider');
    if (!slider) return;
    slider.style.transform = `translateX(-${currentSlide * 100}%)`;
    
    document.querySelectorAll('.vehicle-btn').forEach((btn, i) => {
        btn.classList.toggle('active', i === currentSlide);
    });
}

function goToSlide(i) { currentSlide = i; updateSlider(); updateUI(); }
function nextSlide() { currentSlide = (currentSlide + 1) % 4; updateSlider(); updateUI(); }
function prevSlide() { currentSlide = (currentSlide - 1 + 4) % 4; updateSlider(); updateUI(); }

// INIT
document.addEventListener('DOMContentLoaded', () => {
    const initialFilter = <?php echo isset($_SESSION['initial_filter']) ? json_encode($_SESSION['initial_filter']) : "null"; ?>;
    
    if (initialFilter) {
        if (initialFilter === 'Car') currentSlide = 0;
        else if (initialFilter === 'Bike') currentSlide = 1;
        else if (initialFilter === 'Truck') currentSlide = 2;
        else if (initialFilter === 'EV') currentSlide = 3;
        
        // Hide other buttons
        document.querySelectorAll('.vehicle-btn').forEach((btn, i) => {
            if (i !== currentSlide) btn.style.display = 'none';
        });
        // Hide arrows
        document.querySelectorAll('.arrow').forEach(a => a.style.display = 'none');
    }

    document.querySelectorAll('.parking-space').forEach(space => {
        space.onclick = () => {
            const id = space.dataset.id;
            const status = space.dataset.status;
            const label = space.querySelector('.space-label').innerText;
            
            if (status === 'available') {
                openBookingModal(id, label);
            } else if (space.classList.contains('is-mine')) {
                const bookingId = space.dataset.bookingId;
                if (bookingId) {
                    currentBookingId = bookingId;
                    showPaymentInfo(bookingId);
                } else {
                    updateUI(); // Try to sync if bookingId is missing
                }
            } else {
                alert('This slot is occupied by another user.');
            }
        };
    });

    updateUI();
    updateSlider();
    setInterval(updateUI, 10000); // Polling every 10s
});
</script>

</body>
</html>
