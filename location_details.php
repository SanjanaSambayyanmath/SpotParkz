<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Select Vehicle Type | SpotParkz</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200" />
    <link rel="stylesheet" href="index.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        body {
            background: #020617;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            overflow-x: hidden;
            position: relative;
            color: #fff;
        }

        .container {
            max-width: 1100px;
            margin: 90px auto 40px;
            padding: 0 24px;
            flex: 1;
            z-index: 2;
            position: relative;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }

        .header-section {
            text-align: center;
            margin-bottom: 30px;
            animation: fadeInUp 1s cubic-bezier(0.16, 1, 0.3, 1);
        }

        .header-section h1 {
            font-size: clamp(2rem, 5vw, 3rem);
            font-weight: 800;
            margin-bottom: 12px;
            letter-spacing: -1.5px;
            background: linear-gradient(135deg, #fff 40%, var(--primary) 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            line-height: 1.1;
        }

        .location-info {
            display: inline-flex;
            align-items: center;
            gap: 12px;
            background: rgba(34, 197, 94, 0.08);
            padding: 8px 20px;
            border-radius: 100px;
            border: 1px solid rgba(34, 197, 94, 0.2);
            color: var(--primary);
            font-size: 0.95rem;
            font-weight: 700;
            margin-bottom: 16px;
            backdrop-filter: blur(12px);
            box-shadow: 0 10px 30px rgba(16, 185, 129, 0.1);
        }

        .status-dot {
            width: 8px;
            height: 8px;
            background: var(--primary);
            border-radius: 50%;
            box-shadow: 0 0 12px var(--primary);
            animation: pulse 2s infinite;
        }

        .vehicle-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 24px;
            perspective: 1000px;
        }

        @media (max-width: 768px) {
            .vehicle-grid { grid-template-columns: 1fr; gap: 16px; }
            .container { margin-top: 80px; }
        }

        .vehicle-card {
            background: var(--bg-card);
            border: 1px solid var(--glass-border);
            border-radius: 24px;
            padding: 24px 32px;
            display: flex;
            align-items: center;
            gap: 24px;
            text-align: left;
            cursor: pointer;
            transition: all 0.6s cubic-bezier(0.23, 1, 0.32, 1);
            position: relative;
            overflow: hidden;
            opacity: 0;
            transform: translateY(40px) scale(0.95);
            backdrop-filter: blur(25px);
        }

        .vehicle-card.show {
            opacity: 1;
            transform: translateY(0) scale(1);
        }

        .vehicle-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: radial-gradient(circle at center, var(--primary-glow), transparent 70%);
            opacity: 0;
            transition: opacity 0.6s;
            z-index: 0;
        }

        .vehicle-card:hover {
            transform: translateY(-8px) rotateX(2deg);
            background: rgba(255, 255, 255, 0.05);
            border-color: var(--primary);
            box-shadow: 0 20px 40px -10px rgba(0, 0, 0, 0.6), 0 0 20px var(--primary-glow);
        }

        .vehicle-card:hover::before {
            opacity: 0.2;
        }

        .vehicle-card.selected {
            border-color: var(--primary);
            background: var(--primary-glow);
            box-shadow: 0 0 40px var(--primary-glow);
            transform: scale(1.02);
        }

        .vehicle-card .icon-wrapper {
            position: relative;
            width: 72px;
            height: 72px;
            margin: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            background: rgba(255, 255, 255, 0.03);
            border-radius: 18px;
            transition: all 0.5s cubic-bezier(0.23, 1, 0.32, 1);
            z-index: 1;
            flex-shrink: 0;
        }

        .vehicle-card:hover .icon-wrapper {
            background: var(--primary-glow);
            transform: scale(1.08) rotate(4deg);
        }

        .vehicle-card .icon {
            font-size: 38px;
            color: var(--text-secondary);
            transition: all 0.5s;
        }

        .vehicle-card:hover .icon, .vehicle-card.selected .icon {
            color: var(--primary);
        }

        .card-info {
            display: flex;
            flex-direction: column;
            align-items: flex-start;
            gap: 6px;
            position: relative;
            z-index: 1;
        }

        .vehicle-card h3 {
            font-size: 1.45rem;
            font-weight: 800;
            margin: 0;
            color: white;
            line-height: 1.2;
        }

        .availability-badge {
            font-size: 0.85rem;
            padding: 6px 14px;
            border-radius: 100px;
            background: rgba(255,255,255,0.05);
            color: var(--text-muted);
            font-weight: 700;
            display: none;
            transition: all 0.4s;
            position: relative;
            z-index: 1;
            border: 1px solid transparent;
        }

        .vehicle-card:hover .availability-badge {
            background: rgba(16, 185, 129, 0.1);
            border-color: rgba(16, 185, 129, 0.2);
            color: var(--primary);
        }

        .nav-back {
            position: fixed;
            top: 30px;
            left: 5%;
            color: var(--text-secondary);
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 12px;
            font-weight: 700;
            transition: all 0.4s cubic-bezier(0.23, 1, 0.32, 1);
            z-index: 100;
            padding: 10px 20px;
            border-radius: 100px;
            background: rgba(255, 255, 255, 0.03);
            border: 1px solid var(--glass-border);
            backdrop-filter: blur(15px);
        }
        .nav-back:hover { color: #fff; background: rgba(255, 255, 255, 0.08); transform: translateX(-8px); border-color: var(--primary); }

        /* Custom Swal Styles */
        .premium-swal-popup {
            border-radius: 32px !important;
            background: rgba(15, 23, 42, 0.95) !important;
            backdrop-filter: blur(20px) !important;
            border: 1px solid var(--glass-border) !important;
            color: white !important;
        }
        .premium-swal-title { color: white !important; font-weight: 800 !important; }
        .premium-confirm-btn { border-radius: 14px !important; padding: 14px 32px !important; font-weight: 700 !important; }
        .premium-cancel-btn { border-radius: 14px !important; padding: 14px 32px !important; font-weight: 700 !important; }
    </style>
</head>
<body>

    <!-- Background Elements -->
    <div class="orb orb-1"></div>
    <div class="orb orb-2"></div>

    <a href="find_parking.php" class="nav-back">
        <span class="material-symbols-outlined">arrow_back</span> Back to Locations
    </a>

    <div class="container">
        <div class="header-section fade-in-up">
            <div id="location-badge" class="location-info">
                <div class="status-dot"></div>
                <span id="location-name">Loading Location...</span>
            </div>
            <h1>Select Your <span style="color: var(--primary);">Vehicle</span></h1>
            <p style="color: var(--text-secondary); font-size: 1.1rem;">Choose your vehicle type to check real-time slot availability.</p>
        </div>

        <div class="vehicle-grid">
            <div class="vehicle-card" onclick="selectVehicle('Car', this)">
                <div class="icon-wrapper">
                    <div class="icon"><span class="material-symbols-outlined">directions_car</span></div>
                </div>
                <div class="card-info">
                    <h3>4 Wheeler</h3>
                    <div class="availability-badge" id="count-Car">Check Availability</div>
                </div>
            </div>

            <div class="vehicle-card" onclick="selectVehicle('Bike', this)">
                <div class="icon-wrapper">
                    <div class="icon" style="color: #0ea5e9;"><span class="material-symbols-outlined">two_wheeler</span></div>
                </div>
                <div class="card-info">
                    <h3>2 Wheeler</h3>
                    <div class="availability-badge" id="count-Bike">Check Availability</div>
                </div>
            </div>

            <div class="vehicle-card" onclick="selectVehicle('Truck', this)">
                <div class="icon-wrapper">
                    <div class="icon" style="color: #f59e0b;"><span class="material-symbols-outlined">local_shipping</span></div>
                </div>
                <div class="card-info">
                    <h3>Heavy Vehicle</h3>
                    <div class="availability-badge" id="count-Truck">Check Availability</div>
                </div>
            </div>

            <div class="vehicle-card" onclick="selectVehicle('EV', this)">
                <div class="icon-wrapper">
                    <div class="icon" style="color: #a855f7;"><span class="material-symbols-outlined">ev_station</span></div>
                </div>
                <div class="card-info">
                    <h3>EV Charging</h3>
                    <div class="availability-badge" id="count-EV">Check Availability</div>
                </div>
            </div>
        </div>
    </div>

    <script>
        const urlParams = new URLSearchParams(window.location.search);
        const locationId = urlParams.get('location_id');
        let selectedType = '';
        let availabilityData = null;

        if (!locationId) {
            window.location.href = 'index.html';
        }

        let locationData = null;

        async function loadLocationStats() {
            try {
                const res = await fetch(`api_location_stats.php?location_id=${locationId}`);
                const data = await res.json();
                
                if (data.success) {
                    locationData = data.location;
                    document.getElementById('location-name').innerText = data.location.name;
                    availabilityData = data.stats;
                    
                    // Support URL parameter &test_full=1 or &test_full=Car to easily test occupied states
                    const testFull = urlParams.get('test_full');
                    if (testFull) {
                        if (testFull === 'all' || testFull === '1' || testFull === 'true') {
                            availabilityData['Car'] = 0;
                            availabilityData['Bike'] = 0;
                            availabilityData['Truck'] = 0;
                            availabilityData['EV'] = 0;
                        } else if (availabilityData[testFull] !== undefined) {
                            availabilityData[testFull] = 0;
                        }
                    }
                    
                    // Update all badges and show cards with staggered animation
                    const cards = document.querySelectorAll('.vehicle-card');
                    for (let i = 0; i < cards.length; i++) {
                        const card = cards[i];
                        const type = card.getAttribute('onclick').match(/'([^']+)'/)[1];
                        const count = availabilityData[type];
                        const badge = card.querySelector('.availability-badge');
                        
                        if (count > 0) {
                            badge.innerHTML = `<span style="color: var(--primary);">${count} Slots Open</span>`;
                        } else {
                            badge.innerHTML = `<span style="color: var(--danger);">Fully Occupied</span>`;
                        }
                        
                        setTimeout(() => {
                            card.classList.add('show');
                        }, i * 150);
                    }
                } else {
                    Swal.fire('Error', data.message, 'error').then(() => window.location.href = 'index.html');
                }
            } catch (err) {
                console.error(err);
                Swal.fire('Error', 'Could not load location data', 'error');
            }
        }

        function selectVehicle(type, el) {
            // Remove previous selection
            document.querySelectorAll('.vehicle-card').forEach(c => c.classList.remove('selected'));
            
            // Set new selection
            el.classList.add('selected');
            selectedType = type;
            
            const count = availabilityData[type];
            if (count > 0) {
                const typeLabel = type === 'Car' ? '4 Wheeler' : (type === 'Bike' ? '2 Wheeler' : (type === 'Truck' ? 'Heavy Vehicle' : 'EV Charging'));
                
                Swal.fire({
                    title: 'Parking Found!',
                    html: `
                        <div style="text-align: left; margin-top: 10px;">
                            <p style="color: #94a3b8; font-size: 1.1rem; margin-bottom: 20px;">We found <b style="color: white;">${count} available slots</b> for your ${typeLabel} at:</p>
                            <div style="background: rgba(34, 197, 94, 0.08); border: 1.5px solid rgba(34, 197, 94, 0.2); border-radius: 16px; padding: 20px; box-shadow: 0 10px 30px rgba(16, 185, 129, 0.1);">
                                <h4 style="margin: 0 0 4px 0; color: var(--primary); font-size: 1.15rem; font-weight: 700;">${locationData.name}</h4>
                                <p style="margin: 0; color: #94a3b8; font-size: 0.9rem; opacity: 0.8;">${locationData.address}</p>
                            </div>
                        </div>
                    `,
                    icon: 'success',
                    showCancelButton: true,
                    confirmButtonText: 'Book Now',
                    cancelButtonText: 'Cancel',
                    confirmButtonColor: '#10b981',
                    cancelButtonColor: '#64748b',
                    reverseButtons: true,
                    customClass: {
                        popup: 'premium-swal-popup',
                        confirmButton: 'premium-confirm-btn',
                        cancelButton: 'premium-cancel-btn'
                    }
                }).then((result) => {
                    if (result.isConfirmed) {
                        proceedToBooking();
                    }
                });
            } else {
                // Fetch other location options using the API
                fetch(`api_locations.php?type=${type}`)
                    .then(r => r.json())
                    .then(locations => {
                        const currentLocId = parseInt(locationId);
                        // Filter out current location and keep those with available slots
                        const alternatives = locations.filter(l => parseInt(l.id) !== currentLocId && parseInt(l.available_count) > 0);
                        
                        if (alternatives.length > 0) {
                            const label = type === 'Car' ? '4 Wheelers' : (type === 'Bike' ? '2 Wheelers' : (type === 'Truck' ? 'Heavy Vehicles' : 'EV Charging'));
                            
                            let alternativesHtml = `
                                <div style="text-align: left; margin-top: 10px;">
                                    <p style="color: #94a3b8; font-size: 1.05rem; margin-bottom: 20px; line-height: 1.5;">
                                        Unfortunately, there are no open slots for <b>${label}</b> at <b>${locationData.name}</b> right now.
                                    </p>
                                    <h4 style="color: white; font-weight: 700; margin-bottom: 14px; font-size: 1.05rem; text-transform: uppercase; letter-spacing: 0.5px;">Recommended Nearby Sites:</h4>
                                    <div style="display: flex; flex-direction: column; gap: 12px; max-height: 240px; overflow-y: auto; padding-right: 4px;">
                            `;
                            
                            alternatives.slice(0, 3).forEach(alt => {
                                alternativesHtml += `
                                    <div style="background: rgba(255, 255, 255, 0.03); border: 1px solid rgba(255, 255, 255, 0.08); border-radius: 16px; padding: 14px 18px; display: flex; justify-content: space-between; align-items: center; transition: all 0.3s; margin-bottom: 2px;" 
                                         onmouseover="this.style.background='rgba(255, 255, 255, 0.06)'; this.style.borderColor='#22c55e'" 
                                         onmouseout="this.style.background='rgba(255, 255, 255, 0.03)'; this.style.borderColor='rgba(255, 255, 255, 0.08)'">
                                        <div>
                                            <h5 style="margin: 0 0 4px 0; color: white; font-size: 0.95rem; font-weight: 700;">${alt.name}</h5>
                                            <p style="margin: 0; color: #22c55e; font-size: 0.85rem; font-weight: 600;">🟢 ${alt.available_count} Slots Open</p>
                                        </div>
                                        <button onclick="window.location.href='location_details.php?location_id=${alt.id}'" 
                                                style="background: #22c55e; border: none; color: #020617; font-weight: 700; padding: 8px 16px; border-radius: 100px; font-size: 0.8rem; cursor: pointer; transition: all 0.3s;" 
                                                onmouseover="this.style.transform='scale(1.05)'" 
                                                onmouseout="this.style.transform='scale(1)'">
                                            Go to Site
                                        </button>
                                    </div>
                                `;
                            });
                            
                            alternativesHtml += `
                                    </div>
                                </div>
                            `;
                            
                            Swal.fire({
                                title: 'Location Fully Occupied',
                                html: alternativesHtml,
                                icon: 'warning',
                                showConfirmButton: false,
                                showCancelButton: true,
                                cancelButtonText: 'Close',
                                cancelButtonColor: '#64748b',
                                customClass: {
                                    popup: 'premium-swal-popup',
                                    cancelButton: 'premium-cancel-btn'
                                }
                            });
                        } else {
                            Swal.fire({
                                title: 'Fully Occupied',
                                text: `Sorry, there are no available slots for ${type === 'Car' ? '4 Wheelers' : type === 'Bike' ? '2 Wheelers' : type === 'Truck' ? 'Heavy Vehicles' : 'EV Charging'} at this location or any other locations in Belgaum right now.`,
                                icon: 'warning',
                                customClass: {
                                    popup: 'premium-swal-popup'
                                }
                            });
                        }
                    })
                    .catch(err => {
                        console.error('Alternatives Error:', err);
                        Swal.fire({
                            title: 'Fully Occupied',
                            text: `Sorry, there are no available slots for ${type === 'Car' ? '4 Wheelers' : type === 'Bike' ? '2 Wheelers' : type === 'Truck' ? 'Heavy Vehicles' : 'EV Charging'} at this location.`,
                            icon: 'warning',
                            customClass: {
                                popup: 'premium-swal-popup'
                            }
                        });
                    });
            }
        }

        function proceedToBooking() {
            if (!selectedType) return;
            window.location.href = `register.html?location_id=${locationId}&type=${selectedType}`;
        }

        window.onload = loadLocationStats;
    </script>
</body>
</html>
