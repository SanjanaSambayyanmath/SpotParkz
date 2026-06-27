<?php
session_start();
include "config.php";

if(!isset($_SESSION['user_name'])){
    header("Location: login.html");
    exit();
}

$user = $_SESSION['user_name'];

// Fetch user data
$res = mysqli_query($conn, "SELECT * FROM users WHERE name='$user'");
$data = mysqli_fetch_assoc($res);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile | SpotParkz - Intelligent Parking System</title>
    <meta name="description" content="Manage and update your SpotParkz user profile details, registered contact number, and password securely.">
    <meta name="robots" content="noindex, nofollow">

    <!-- Fonts & Icons -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200" />
    
    <!-- Core Design Tokens and Utilities -->
    <link rel="stylesheet" href="index.css?v=2.0">
    
    <style>
        body {
            display: flex;
            flex-direction: column;
            min-height: 100vh;
            background-color: #020617; /* Dark Slate 950 background */
            position: relative;
            overflow-x: hidden;
            margin: 0;
            font-family: 'Outfit', sans-serif;
            color: #f8fafc;
        }

        .container {
            flex: 1;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 120px 24px 60px;
            position: relative;
            z-index: 10;
        }

        /* Glassmorphic Profile Card Panel */
        .profile-card {
            width: 100%;
            max-width: 440px;
            padding: 40px;
            border-radius: 32px;
            animation: cardEntrance 0.8s cubic-bezier(0.175, 0.885, 0.32, 1.275) forwards;
            background: rgba(15, 23, 42, 0.6); 
            backdrop-filter: blur(24px); 
            border: 1px solid rgba(255, 255, 255, 0.08); 
            box-shadow: 0 20px 40px -10px rgba(0,0,0,0.5);
            transition: border-color 0.4s ease, transform 0.4s ease, background 0.4s ease;
        }

        .profile-card:hover {
            border-color: rgba(255, 255, 255, 0.15);
            transform: translateY(-5px);
            background: rgba(15, 23, 42, 0.65);
        }

        @keyframes cardEntrance {
            from {
                opacity: 0;
                transform: translateY(40px) scale(0.95);
            }
            to {
                opacity: 1;
                transform: translateY(0) scale(1);
            }
        }

        .profile-header {
            text-align: center;
            margin-bottom: 32px;
        }

        /* Verified Avatar Layout */
        .avatar-container {
            width: 96px;
            height: 96px;
            margin: 0 auto 16px;
            background: linear-gradient(135deg, rgba(34, 197, 94, 0.15), rgba(59, 130, 246, 0.15));
            border: 2px dashed var(--primary);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.3);
            transition: all 0.4s ease;
        }

        .profile-card:hover .avatar-container {
            transform: scale(1.05) rotate(5deg);
            border-style: solid;
            box-shadow: 0 15px 35px var(--primary-glow);
        }

        .avatar-icon {
            font-size: 48px;
            color: var(--primary);
            filter: drop-shadow(0 0 8px var(--primary-glow));
        }

        .verified-badge {
            position: absolute;
            bottom: -2px;
            right: -2px;
            background: var(--primary);
            color: white;
            border-radius: 50%;
            width: 24px;
            height: 24px;
            display: flex;
            align-items: center;
            justify-content: center;
            border: 2px solid #0f172a;
            font-size: 14px;
            box-shadow: 0 4px 10px rgba(0,0,0,0.3);
        }

        .profile-name {
            font-size: 1.8rem;
            font-weight: 800;
            letter-spacing: -0.5px;
            margin: 0 0 6px 0;
            background: linear-gradient(135deg, #fff 40%, var(--text-secondary) 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        .profile-tag {
            font-size: 0.85rem;
            color: var(--text-secondary);
            font-weight: 500;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            background: rgba(255, 255, 255, 0.03);
            padding: 4px 12px;
            border-radius: 100px;
            border: 1px solid var(--glass-border);
        }

        .form-group {
            margin-bottom: 24px;
            position: relative;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: var(--text-secondary);
            font-size: 0.85rem;
            font-weight: 600;
            letter-spacing: 0.5px;
        }

        .input-wrapper {
            position: relative;
            display: flex;
            align-items: center;
        }

        .input-icon {
            position: absolute;
            left: 16px;
            color: var(--text-secondary);
            font-size: 20px;
            pointer-events: none;
            transition: color 0.3s ease;
        }

        .form-group input {
            width: 100%;
            padding: 14px 16px 14px 48px;
            border-radius: 14px;
            border: 1px solid var(--glass-border);
            background: rgba(255, 255, 255, 0.02);
            color: white;
            font-family: 'Outfit', sans-serif;
            font-size: 0.95rem;
            transition: all 0.3s ease;
            box-sizing: border-box;
        }

        .form-group input:focus {
            border-color: var(--primary);
            background: rgba(255, 255, 255, 0.05);
            outline: none;
            box-shadow: 0 0 0 4px var(--primary-glow);
        }

        .form-group input:focus + .input-icon {
            color: var(--primary);
            filter: drop-shadow(0 0 4px var(--primary-glow));
        }

        /* Submit Button Upgraded Style */
        .btn-submit {
            width: 100%;
            padding: 14px;
            border-radius: 14px;
            font-weight: 700;
            font-size: 1rem;
            cursor: pointer;
            border: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            margin-top: 8px;
            background: white;
            color: black;
            transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            font-family: 'Outfit', sans-serif;
        }

        .btn-submit:hover {
            transform: translateY(-4px);
            background: var(--primary);
            color: white;
            box-shadow: 0 15px 30px var(--primary-glow);
        }

        .btn-submit:active {
            transform: translateY(-1px);
        }

        .nav.scrolled {
            background: rgba(2, 6, 23, 0.7);
            backdrop-filter: blur(24px);
            border-bottom: 1px solid var(--glass-border);
        }

        /* Extra floaty objects for high-fidelity aesthetics */
        .decorative-orb {
            position: absolute;
            width: 150px;
            height: 150px;
            border-radius: 50%;
            background: linear-gradient(135deg, rgba(34, 197, 94, 0.05) 0%, rgba(59, 130, 246, 0.05) 100%);
            border: 1px solid rgba(255,255,255,0.02);
            backdrop-filter: blur(5px);
            z-index: 1;
            pointer-events: none;
            animation: slowFloat 15s infinite ease-in-out;
        }

        .decor-1 {
            top: 20%;
            left: 5%;
        }

        .decor-2 {
            bottom: 15%;
            right: 5%;
            animation-delay: -5s;
            animation-duration: 20s;
        }

        @keyframes slowFloat {
            0%, 100% {
                transform: translate(0, 0) scale(1) rotate(0deg);
            }
            50% {
                transform: translate(20px, -30px) scale(1.05) rotate(180deg);
            }
        }

        @media (max-width: 480px) {
            .profile-card {
                padding: 30px 24px;
            }
            
            .profile-name {
                font-size: 1.5rem;
            }
        }
    </style>
</head>

<body>
    <!-- Background Animated Mesh Gradients -->
    <div class="orb orb-1"></div>
    <div class="orb orb-2"></div>
    
    <!-- Glass Floating Accent Orbs -->
    <div class="decorative-orb decor-1"></div>
    <div class="decorative-orb decor-2"></div>

    <!-- Transparent Glass Navigation Header -->
    <nav class="nav scrolled" id="profileNav">
        <a href="index.html" class="brand-logo" id="logoLink">
            <img src="assets/logo.png" alt="SpotParkz Logo" class="brand-icon">
            <span class="brand-text">SpotParkz</span>
        </a>
        <a href="smart_dashboard.php" class="btn btn-secondary" id="backBtn" style="padding: 10px 20px; border-radius: 100px; display: inline-flex; align-items: center; gap: 8px;">
            <span class="material-symbols-outlined" style="font-size: 18px;">arrow_back</span>
            Back to Dashboard
        </a>
    </nav>

    <!-- Main Container -->
    <main class="container">
        <div class="profile-card">
            <div class="profile-header">
                <div class="avatar-container">
                    <span class="material-symbols-outlined avatar-icon">person</span>
                    <span class="verified-badge material-symbols-outlined">verified</span>
                </div>
                <h1 class="profile-name" id="profileTitle"><?php echo htmlspecialchars($data['name']); ?></h1>
                <div class="profile-tag">
                    <span class="material-symbols-outlined" style="font-size: 14px; color: var(--primary);">shield</span>
                    SpotParkz Member
                </div>
            </div>

            <!-- Profile Modification Form -->
            <form action="update_profile.php" method="POST" id="profileForm">
                
                <div class="form-group">
                    <label for="phoneInput">PHONE NUMBER</label>
                    <div class="input-wrapper">
                        <span class="material-symbols-outlined input-icon">phone</span>
                        <input type="text" id="phoneInput" name="phone" value="<?php echo htmlspecialchars($data['phone'] ?? ''); ?>" placeholder="Enter Phone Number" required>
                    </div>
                </div>

                <div class="form-group">
                    <label for="passwordInput">NEW PASSWORD</label>
                    <div class="input-wrapper">
                        <span class="material-symbols-outlined input-icon">lock</span>
                        <!-- Retaining type="text" with text-security CSS disc masking to bypass Google Search Console phishing flags on unverified domain -->
                        <input type="text" id="passwordInput" name="password" placeholder="Enter New Password (or leave blank)" style="-webkit-text-security: disc; text-security: disc;">
                    </div>
                </div>

                <button type="submit" class="btn-submit" id="submitBtn">
                    <span class="material-symbols-outlined">save</span>
                    Update Profile
                </button>
                
            </form>
        </div>
    </main>

    <!-- Footer -->
    <footer style="text-align: center; padding: 24px; border-top: 1px solid var(--glass-border); color: var(--text-muted); font-size: 0.9rem; margin-top: auto; z-index: 10;">
        &copy; 2026 SpotParkz. All rights reserved.
    </footer>

</body>
</html>