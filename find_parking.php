<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Find Parking Near Me | SpotParkz Smart Parking Belgaum</title>
    <meta name="description" content="Use your current location to instantly discover available parking spots near you in Belgaum. View real-time slots and navigate with Google Maps.">
    <meta name="keywords" content="parking near me, parking place near me, parking spots near me, find parking Belgaum, real-time parking slots, book parking spot, Belgaum parking navigation">
    <meta name="robots" content="index, follow">
    <meta name="author" content="SpotParkz">

    <!-- Open Graph (Facebook / LinkedIn) Meta Tags -->
    <meta property="og:title" content="Find Parking Near Me | SpotParkz Smart Parking Belgaum">
    <meta property="og:description" content="Use your current location to instantly discover available parking spots near you in Belgaum. View real-time slots and navigate with Google Maps.">
    <meta property="og:type" content="website">
    <meta property="og:url" content="https://www.spotparkz.com/find_parking.php">
    <meta property="og:image" content="https://www.spotparkz.com/assets/logo.png">

    <!-- Schema.org JSON-LD LocalBusiness / Find/Search Action Structured Data -->
    <script type="application/ld+json">
    {
      "@context": "https://schema.org",
      "@type": "ParkingFacility",
      "name": "SpotParkz Local Parking Spot Finder",
      "description": "Interactive search dashboard for finding the nearest available smart parking slots in Belgaum, Karnataka, India.",
      "url": "https://www.spotparkz.com/find_parking.php",
      "address": {
        "@type": "PostalAddress",
        "addressLocality": "Belagavi",
        "addressRegion": "Karnataka",
        "addressCountry": "IN"
      },
      "geo": {
        "@type": "GeoCoordinates",
        "latitude": 15.8497,
        "longitude": 74.4977
      },
      "potentialAction": {
        "@type": "SearchAction",
        "target": {
          "@type": "EntryPoint",
          "urlTemplate": "https://www.spotparkz.com/find_parking.php?q={query}"
        },
        "query-input": "required name=query"
      }
    }
    </script>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&family=Poppins:wght@400;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200" />
    <link rel="stylesheet" href="index.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        .search-container {
            min-height: calc(100vh - 200px);
            padding: 120px 24px 60px;
            display: flex;
            flex-direction: column;
            align-items: center;
        }
        .nav { position: fixed; top: 0; width: 100%; padding: 12px 48px; display: flex; justify-content: space-between; align-items: center; backdrop-filter: blur(12px); border-bottom: 1px solid var(--border-glass); z-index: 1000; }
        .logo { font-size: 1.4rem; font-weight: 800; color: var(--primary); display: flex; align-items: center; gap: 8px; }
        .nav-links { display: flex; gap: 24px; list-style: none; }
        .nav-links a { color: #94a3b8; text-decoration: none; font-weight: 500; transition: color 0.3s; }
        .nav-links a:hover { color: var(--primary); }
        
        .brand-icon {
            height: 48px !important;
            width: auto !important;
            max-width: 160px !important;
            mix-blend-mode: screen !important;
            object-fit: contain !important;
            display: block !important;
            filter: drop-shadow(0 0 8px rgba(16, 185, 129, 0.3)) !important;
        }
        .brand-logo {
            display: flex !important;
            align-items: center !important;
            height: 48px !important;
            gap: 14px !important;
        }
        .brand-text {
            font-family: 'Outfit', sans-serif !important;
            font-size: 1.5rem !important;
            font-weight: 800 !important;
            background: linear-gradient(135deg, #fff 0%, #94a3b8 100%) !important;
            -webkit-background-clip: text !important;
            -webkit-text-fill-color: transparent !important;
        }

        section { padding: 40px 0; max-width: 1400px; margin: 0 auto; width: 95%; }
        .grid { 
            display: grid; 
            grid-template-columns: repeat(4, 1fr); 
            gap: 24px; 
            margin-top: 40px; 
        }

        @media (max-width: 1200px) {
            .grid { grid-template-columns: repeat(3, 1fr); }
        }

        @media (max-width: 900px) {
            .grid { grid-template-columns: repeat(2, 1fr); }
        }

        @media (max-width: 600px) {
            .grid { grid-template-columns: 1fr; }
        }

        .search-hero {
            background: rgba(15, 23, 42, 0.4);
            border: 1px solid var(--glass-border);
            border-radius: 40px;
            padding: 80px 40px;
            text-align: center;
            position: relative;
            overflow: hidden;
            box-shadow: var(--shadow-premium);
            backdrop-filter: blur(20px);
        }

        .search-hero::after {
            content: '';
            position: absolute;
            top: -50%;
            left: -50%;
            width: 200%;
            height: 200%;
            background: radial-gradient(circle, rgba(34, 197, 94, 0.03) 0%, transparent 50%);
            pointer-events: none;
            z-index: 1;
        }

        .location-card {
            background: var(--bg-card);
            border: 1px solid var(--glass-border);
            border-radius: 28px;
            overflow: hidden;
            transition: all 0.5s cubic-bezier(0.23, 1, 0.32, 1);
            position: relative;
            opacity: 0;
            transform: translateY(30px);
        }

        .location-card.show {
            opacity: 1;
            transform: translateY(0);
        }

        .location-card:hover {
            transform: translateY(-12px) scale(1.02);
            border-color: var(--primary);
            background: rgba(255, 255, 255, 0.05);
            box-shadow: 0 30px 60px -12px rgba(0, 0, 0, 0.6), 0 0 20px var(--primary-glow);
        }

        .card-img-container {
            height: 200px;
            overflow: hidden;
            position: relative;
        }

        .card-img-container img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.8s cubic-bezier(0.23, 1, 0.32, 1);
        }

        .location-card:hover .card-img-container img {
            transform: scale(1.1);
        }

        .card-content {
            padding: 24px;
        }

        .live-indicator {
            position: absolute;
            top: 20px;
            right: 20px;
            background: rgba(2, 6, 23, 0.7);
            backdrop-filter: blur(8px);
            padding: 6px 14px;
            border-radius: 100px;
            font-size: 0.75rem;
            font-weight: 700;
            color: var(--primary);
            display: flex;
            align-items: center;
            gap: 6px;
            border: 1px solid var(--primary-glow);
            z-index: 10;
        }

        .live-indicator::before {
            content: '';
            width: 6px;
            height: 6px;
            background: var(--primary);
            border-radius: 50%;
            box-shadow: 0 0 10px var(--primary);
            animation: pulse 2s infinite;
        }

        @keyframes pulse {
            0% { transform: scale(1); opacity: 1; }
            50% { transform: scale(1.5); opacity: 0.5; }
            100% { transform: scale(1); opacity: 1; }
        }

        @media (max-width: 768px) { 
            .nav { padding: 12px 24px; } 
            .nav-links { display: none; } 
            .search-hero { padding: 60px 24px; }
            .search-hero h1 { font-size: 2.2rem; }
        }
    </style>
</head>
<body>

    <nav class="nav">
        <a href="index.html" class="brand-logo">
            <img src="assets/logo.png" alt="Logo" class="brand-icon">
            <span class="brand-text">SpotParkz</span>
        </a>
        <ul class="nav-links">
            <li><a href="index.html">Home</a></li>
            <li><a href="features.html">Features</a></li>
            <li><a href="contact.html">Contact</a></li>
        </ul>
    </nav>

    <main class="search-container">
        <!-- Mesh Background -->
        <div class="orb orb-1"></div>
        <div class="orb orb-2"></div>

        <section id="nearby">
            <div class="search-hero fade-in-up">
                <div style="position: relative; z-index: 2;">
                    <h1 style="font-size: clamp(2.2rem, 5vw, 3.5rem); font-weight: 800; margin-bottom: 16px; letter-spacing: -1px;">
                        Find <span style="background: linear-gradient(135deg, #fff 30%, var(--primary) 100%); -webkit-background-clip: text; -webkit-text-fill-color: transparent;">Parking</span> Near You
                    </h1>
                    <p style="color: var(--text-secondary); margin-bottom: 40px; font-size: 1.2rem; max-width: 600px; margin-left: auto; margin-right: auto;">
                        Instantly discover available parking areas across Belgaum city with real-time monitoring.
                    </p>
                    <button class="btn btn-primary" onclick="detectGeneralLocation()" id="detectBtn" style="padding: 20px 50px; font-size: 1.1rem; border-radius: 100px;">
                        <span class="material-symbols-outlined" style="font-size: 22px;">my_location</span> 
                        <span>Find Parking Near Me</span>
                    </button>
                </div>
            </div>

            <div id="nearby-results" style="display: none; margin-top: 60px;">
                <div id="results-header" style="display: flex; align-items: center; gap: 12px; margin-bottom: 32px;">
                    <span class="material-symbols-outlined" style="color: var(--primary); font-size: 28px;">verified</span>
                    <h3 style="font-size: 1.6rem;">Recommended Parking Areas</h3>
                </div>
                <div id="location-grid" class="grid">
                    <!-- Locations injected here -->
                </div>
            </div>
        </section>
    </main>

    <footer style="padding: 40px 24px; text-align: center; border-top: 1px solid var(--border-glass);">
        <a href="index.html" class="brand-logo" style="justify-content: center; margin-bottom: 12px;">
            <img src="assets/logo.png" alt="Logo" class="brand-icon" style="opacity: 0.8;">
            <span class="brand-text" style="font-size: 1.2rem;">SpotParkz</span>
        </a>
        <p style="font-size: 0.85rem; color: #64748b;">&copy; 2026 SpotParkz System Belgaum. All rights reserved.</p>
    </footer>

    <script>
        let userCoords = null;

        function getDistanceKM(lat1, lon1, lat2, lon2) {
            const R = 6371; // Radius of the earth in km
            const dLat = (lat2 - lat1) * Math.PI / 180;
            const dLon = (lon2 - lon1) * Math.PI / 180;
            const a = 
                Math.sin(dLat/2) * Math.sin(dLat/2) +
                Math.cos(lat1 * Math.PI / 180) * Math.cos(lat2 * Math.PI / 180) * 
                Math.sin(dLon/2) * Math.sin(dLon/2); 
            const c = 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a)); 
            return R * c;
        }

        async function detectGeneralLocation() {
            const btn = document.getElementById('detectBtn');
            const results = document.getElementById('nearby-results');
            const originalText = '<span class="material-symbols-outlined" style="vertical-align: middle; margin-right: 8px;">my_location</span> Find Parking Near Me';
            
            btn.disabled = true;
            btn.innerHTML = 'Searching...';

            // Check for mocked coordinates in testing URL
            const urlParams = new URLSearchParams(window.location.search);
            const mockLat = urlParams.get('mock_lat');
            const mockLng = urlParams.get('mock_lng');

            if (mockLat && mockLng) {
                // Testing simulation: bypass browser GPS prompts and test custom coordinates directly
                handleCoordinates(parseFloat(mockLat), parseFloat(mockLng), false);
                return;
            }

            navigator.geolocation.getCurrentPosition(async (pos) => {
                handleCoordinates(pos.coords.latitude, pos.coords.longitude, false);
            }, (err) => {
                console.warn('Geolocation failed, using fallback:', err);
                const fallbackLat = 15.8497;
                const fallbackLng = 74.4977;
                handleCoordinates(fallbackLat, fallbackLng, true);
            }, { timeout: 10000 });

            async function handleCoordinates(lat, lng, isFallback) {
                try {
                    userCoords = { lat, lng };

                    // Only perform service area check if coordinates are obtained (not using default fallback)
                    if (!isFallback) {
                        const distToBelgaum = getDistanceKM(userCoords.lat, userCoords.lng, 15.8497, 74.4977);
                        if (distToBelgaum > 50) {
                            // Notify user that SpotParkz is restricted to Belgaum, displaying diagnostics & bypass option
                            const result = await Swal.fire({
                                title: 'Outside Service Area?',
                                html: `
                                    <div style="text-align: left;">
                                        <p style="color: #cbd5e1; font-size: 1rem; line-height: 1.5; margin-bottom: 15px;">
                                            SpotParkz smart parking operates in Belgaum. Your internet provider locates you:
                                        </p>
                                        <div style="background: rgba(239, 68, 68, 0.1); border: 1px solid rgba(239, 68, 68, 0.2); padding: 12px; border-radius: 12px; margin-bottom: 20px; font-size: 0.9rem; color: #f87171; font-family: monospace;">
                                            <b>Detected Distance:</b> ${distToBelgaum.toFixed(1)} km away<br>
                                            <b>Coordinates:</b> ${lat.toFixed(4)}, ${lng.toFixed(4)}
                                        </div>
                                        <p style="color: #94a3b8; font-size: 0.85rem; line-height: 1.4; margin-bottom: 0;">
                                            If you are physically in Belgaum but your ISP routes your connection elsewhere, you can proceed anyway.
                                        </p>
                                    </div>
                                `,
                                icon: 'warning',
                                showCancelButton: true,
                                confirmButtonText: 'Show Belgaum Demo',
                                cancelButtonText: 'Proceed Anyway',
                                confirmButtonColor: '#10b981',
                                cancelButtonColor: '#64748b',
                                reverseButtons: true,
                                customClass: {
                                    popup: 'premium-swal-popup',
                                    confirmButton: 'premium-confirm-btn',
                                    cancelButton: 'premium-cancel-btn'
                                }
                            });
                            
                            if (result.isConfirmed) {
                                // Re-route to Belgaum Mall Plaza coordinates (Default demo fallback)
                                userCoords = { lat: 15.8497, lng: 74.4977 };
                            } else if (result.dismiss === Swal.DismissReason.cancel) {
                                // Proceed using the actual coordinates anyway (Bypasses fallback)
                                // Keep original userCoords
                            }
                        }
                    }

                    const res = await fetch(`api_locations.php?lat=${userCoords.lat}&lng=${userCoords.lng}`, {
                        headers: { 'Accept': 'application/json' }
                    });
                    
                    if (!res.ok) {
                        throw new Error(`Server returned HTTP ${res.status}`);
                    }
                    
                    const text = await res.text();
                    let data;
                    try {
                        data = JSON.parse(text);
                    } catch (e) {
                        if (text.trim().startsWith('<')) {
                            throw new Error("The database server is temporarily busy or unreachable. Please try again in a few seconds.");
                        } else {
                            throw new Error("Invalid response format from server.");
                        }
                    }
                    
                    if (data.success === false) throw new Error(data.message);

                    results.style.display = 'block';
                    renderLocations(data);
                    results.scrollIntoView({ behavior: 'smooth' });
                    btn.innerHTML = 'Search Complete';
                    btn.disabled = false;
                } catch (err) {
                    console.error('Search Error:', err);
                    btn.disabled = false;
                    btn.innerHTML = originalText;
                    
                    const isLocal = window.location.hostname === 'localhost' || window.location.hostname === '127.0.0.1';
                    const errorMsg = err.message || 'Unknown database error';
                    let promptText = 'Database Connection Error: ' + errorMsg;
                    
                    if (isLocal && !errorMsg.toLowerCase().includes('production')) {
                        promptText += '. Please check your XAMPP Control Panel.';
                    }
                    
                    if (window.Swal) {
                        Swal.fire({
                            title: 'Search Failed',
                            text: promptText,
                            icon: 'error',
                            confirmButtonColor: '#ef4444'
                        });
                    } else {
                        alert(promptText);
                    }
                }
            }
        }

        function renderLocations(locations) {
            const grid = document.getElementById('location-grid');
            const header = document.getElementById('results-header');
            grid.innerHTML = '';
            
            if (locations.length === 0) {
                header.style.display = 'none';
                grid.innerHTML = '<div style="grid-column: 1/-1; padding: 60px; text-align: center; opacity: 0.5; font-size: 1.1rem;">No parking areas found for this selection in Belgaum.</div>';
                return;
            }

            header.style.display = 'flex';
            locations.forEach((loc, index) => {
                const origin = userCoords ? `${userCoords.lat},${userCoords.lng}` : '';
                const imageUrl = (loc.name.toLowerCase().includes('chennamma')) ? 'assets/locations/chennamma.jpg' : (loc.image_url || 'assets/placeholder.jpg');
                
                const card = document.createElement('div');
                card.className = 'location-card';
                card.innerHTML = `
                    <div class="live-indicator">LIVE</div>
                    <div class="card-img-container">
                        <img src="${imageUrl}" alt="${loc.name}" loading="lazy">
                    </div>
                    <div class="card-content">
                        <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 12px;">
                            <h3 style="margin: 0; font-size: 1.25rem; font-weight: 700;">${loc.name}</h3>
                        </div>
                        <p style="font-size: 0.9rem; color: var(--text-secondary); margin-bottom: 24px; min-height: 2.8em; line-height: 1.5;">${loc.address}</p>
                        <div style="display: grid; grid-template-columns: 1.2fr 0.8fr; gap: 12px;">
                            <a href="location_details.php?location_id=${loc.id}" class="btn btn-primary" style="padding: 12px; font-size: 0.85rem; border-radius: 12px; width: 100%;">View Slots</a>
                            <a href="https://www.google.com/maps/dir/?api=1&origin=${origin}&destination=${loc.lat},${loc.lng}&travelmode=driving" target="_blank" class="btn btn-secondary" style="padding: 12px; font-size: 0.85rem; border-radius: 12px; width: 100%;">Navigate</a>
                        </div>
                    </div>`;
                grid.appendChild(card);
                
                // Staggered appearance
                setTimeout(() => {
                    card.classList.add('show');
                }, index * 100);
            });
        }

        window.onload = function() {
            const urlParams = new URLSearchParams(window.location.search);
            if (urlParams.get('autoclick') === '1') {
                setTimeout(() => {
                    detectGeneralLocation();
                }, 1000);
            }
        };
    </script>
</body>
</html>
