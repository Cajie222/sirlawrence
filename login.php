<?php
session_start(); // Start the session
// Generate jumbled letters and numbers for CAPTCHA
$_SESSION['captcha_answer'] = substr(str_shuffle('0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ'), 0, 6);

// Check if the user is already logged in (either as admin or staff)
if (isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true) {
    header("Location: admin.php"); // Redirect to the main page if already logged in
    exit();
} elseif (isset($_SESSION['staff_logged_in']) && $_SESSION['staff_logged_in'] === true) {
    header("Location: staff.php"); // Redirect staff to their dashboard
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login</title>
    <link rel="icon" type="image/png" href="images/iCenter.png">
    <link rel="shortcut icon" type="image/png" href="images/iCenter.png">
    <link rel="apple-touch-icon" href="images/iCenter.png">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css"> <!-- For password toggle -->
    <style>
        * {
            box-sizing: border-box;
        }
        
        p {
            color: white; /* golden yellow */
        }
        body {
            font-family: 'Poppins', sans-serif;
            min-height: 100vh;
            margin: 0;
            padding: 0;
            background: linear-gradient(-45deg, rgb(0, 0, 0), rgb(0, 0, 0), #16213e, #0f3460);
            background-size: 400% 400%;
            animation: gradientBG 15s ease infinite;
            box-sizing: border-box;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .main-container {
            background: rgba(20, 20, 20, 0.32); /* more transparent */
            border-radius: 32px;
            box-shadow: 0 8px 32px rgba(0,0,0,0.4);
            padding: 40px 32px;
            display: flex;
            flex-direction: row;
            gap: 24px;
            align-items: center;
            justify-content: center;
            max-width: 900px;
            margin: 48px auto;
            width: 100%;
            position: relative;
            z-index: 2;
            border: 1.5px solid rgba(255,255,255,0.08);
            backdrop-filter: blur(6px);
        }
        @media (max-width: 991px) {
            .main-container {
                flex-direction: column;
                padding: 24px 8px;
                gap: 16px;
                max-width: 98vw;
            }
        }

        .logo-container {
            flex: 0 0 400px;
            max-width: 400px;
            width: 100%;
            text-align: center;
            padding: 32px 20px 32px 20px;
            color: white;
            margin: 0;
            position: relative; /* for pseudo-element */
            min-height: 380px;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
        }
        .logo-container img {
            max-width: 100%;
            height: auto;
            max-height: 220px;
            min-height: 120px;
            margin-bottom: 28px;
            border: 2px solid white;
            border-radius: 30px;
            position: relative;
            z-index: 1;
        }

        .logo-container h1 {
            font-size: 2.8rem;
            margin-bottom: 18px;
            text-shadow: 0 2px 10px rgba(0, 0, 0, 0.7);
            font-weight: 700;
            letter-spacing: 1px;
        }

        .logo-container p {
            font-size: 1.5rem;
            text-shadow: 0 1px 5px rgba(0, 0, 0, 0.5);
            font-weight: 500;
            margin-bottom: 0;
        }

        @media (max-width: 991px) {
            .logo-container {
                min-height: 220px;
                padding: 24px 10px 24px 10px;
            }
            .logo-container img {
                max-height: 140px;
                min-height: 80px;
            }
            .logo-container h1 {
                font-size: 2.1rem;
            }
            .logo-container p {
                font-size: 1.1rem;
            }
        }
        @media (max-width: 575px) {
            .logo-container {
                min-height: 120px;
                padding: 12px 2px 12px 2px;
            }
            .logo-container img {
                max-height: 70px;
                min-height: 40px;
            }
            .logo-container h1 {
                font-size: 1.2rem;
            }
            .logo-container p {
                font-size: 0.9rem;
            }
        }
        @media (max-width: 480px) {
            .logo-container {
                min-height: 80px;
                padding: 8px 2px 8px 2px;
            }
            .logo-container img {
                max-height: 48px;
                min-height: 28px;
            }
            .logo-container h1 {
                font-size: 1rem;
            }
            .logo-container p {
                font-size: 0.75rem;
            }
        }
        @media (max-width: 375px) {
            .logo-container {
                min-height: 60px;
                padding: 4px 1px 4px 1px;
            }
            .logo-container img {
                max-height: 36px;
                min-height: 20px;
            }
            .logo-container h1 {
                font-size: 0.85rem;
            }
            .logo-container p {
                font-size: 0.65rem;
            }
        }

        .login-container {
            background: transparent;
            padding: 30px 15px;
            border-radius: 18px;
            text-align: center;
            width: 100%;
            max-width: 340px;
            min-width: 0;
            min-height: 480px;
            margin: 0;
            display: flex;
            flex-direction: column; 
            justify-content: center;
            align-items: center;
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.1);
            position: relative;
            overflow: hidden;
            z-index: 1;
        }
        #login-form-section, #register-form-section {
            width: 100%;
            min-height: 420px;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
        }

        .login-container h2 {
            font-size: 2rem;
            color: white;
            margin-bottom: 20px;
        }

        .input-container {
            position: relative;
            margin: 20px auto;
            width: 90%;
            max-width: 350px;
        }

        .input-container input {
            width: 100%;
            padding: 15px 40px 15px 45px;
            margin: 0 auto;
            border: 1px solid #ccc;
            border-radius: 20px;
            font-size: 1rem;
            background-color: #333333;
            color: #ffffff;
            transition: all 0.3s ease;
            box-sizing: border-box;
        }

        .input-container input:focus {
            outline: none;
            border-color: #0ad82a;
            background-color: #444444;
        }

        .input-container label {
            position: absolute;
            top: 50%;
            left: 45px;
            transform: translateY(-50%);
            font-size: 1rem;
            color: #aaaaaa;
            pointer-events: none;
            transition: all 0.3s ease;
        }

        .input-container input:focus + .input-label,
        .input-container input:not(:placeholder-shown) + .input-label {
            top: -10px;
            left: 45px;
            font-size: 0.85rem;
            color: #0ad82a;
            background-color: #121212;
            padding: 0 5px;
        }

        .input-icon {
            position: absolute;
            left: 15px;
            top: 50%;
            transform: translateY(-50%);
            font-size: 1.2em;
            color: #aaaaaa;
            pointer-events: none;
            transition: color 0.3s ease;
        }

        .input-container input:focus ~ .input-icon {
            color:rgb(148, 146, 146);
        }

        button {
            padding: 15px;
            background: linear-gradient(135deg,rgb(24, 162, 180), #07c926);
            border: none;
            border-radius: 5px;
            cursor: pointer;
            width: 100%;
            font-size: 1.2em;
            margin-top: 20px;
            color: white;
            font-weight: 600;
            transition: all 0.3s;
        }

        button:hover {
            background: white;
            box-shadow: 0 5px 15px rgba(10, 216, 42, 0.4);
        }

        button:active {
            transform: scale(0.98);
        }

        @keyframes gradientBG {
            0% { background-position: 0% 50%; }
            50% { background-position: 100% 50%; }
            100% { background-position: 0% 50%; }
        }

        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }

        .profile-section {
            text-align: center; /* Center the title */
            margin-bottom: 20px; /* Space below the title */
            animation: slideIn 1s; /* Slide in animation */
        }

        @keyframes slideIn {
            from { transform: translateY(-50px); opacity: 0; }
            to { transform: translateY(0); opacity: 1; }
        }

        .profile-section h1 {
            font-size: 5em; /* Increase font size */
            margin-bottom: 20px; /* Reduced space below the title */
            text-shadow: 0 2px 10px rgba(0, 0, 0, 0.7); /* Add text shadow for visibility */
        }

        .profile-section p {
            font-size: 1.5em; /* Increase font size for paragraph */
            text-shadow: 0 1px 5px rgba(0, 0, 0 , 0.5); /* Add text shadow for visibility */
        }

        .login-container {
            background: transparent;
            padding: 40px;
            border-radius: 30px;
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.3);
            text-align: center;
            width: 90%;
            max-width: 400px;
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.1);
            transform: translateY(0);
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
            z-index: 1;
        }

        .login-container::before {
            content: '';
            position: absolute;
            top: -50%;
            left: -50%;
            width: 200%;
            height: 200%;
            background: linear-gradient(
                to bottom right,
                rgba(255, 255, 255, 0.1),
                rgba(255, 255, 255, 0)
            );
            transform: rotate(30deg);
            z-index: -1;
        }

        .login-container h2 {
            font-size: 2em; /* Increase font size for the login title */
            color: #ffffff; /* Ensure color is white */
            margin-top: 0; /* Remove default margin */
        }

        .input-container {
            position: relative;
            margin: 20px auto; /* Add vertical spacing and center horizontally */
            width: 90%; /* Ensure the container doesn't stretch to the edges */
            max-width: 350px; /* Limit the maximum width for better balance */
        }

        .input-container input {
            width: 100%; /* Full width for better responsiveness */
            padding: 15px 40px 15px 45px; /* Add padding for the icon */
            margin: 0 auto; /* Center the input field horizontally */
            border: 1px solid #ccc;
            border-radius: 20px;
            font-size: 1rem;
            background-color: #333333;
            color: #ffffff;
            transition: all 0.3s ease;
            box-sizing: border-box;
        }

        .input-container input:focus {
            outline: none;
            border-color:rgb(255, 255, 255);
            background-color: #444444;
        }

        .input-container label {
            position: absolute;
            top: 50%;
            left: 45px; /* Adjust for the icon */
            transform: translateY(-50%);
            font-size: 1rem;
            color: #aaaaaa;
            pointer-events: none;
            transition: all 0.3s ease;
        }

        .input-container input:focus + .input-label,
        .input-container input:not(:placeholder-shown) + .input-label {
            top: -10px;
            left: 45px; /* Adjust for the icon */
            font-size: 0.85rem;
            color:rgb(255, 255, 255);
            background-color: #121212;
            padding: 0 5px;
        }

        .input-icon {
            position: absolute;
            left: 15px; /* Position the icon inside the input field */
            top: 50%;
            transform: translateY(-50%);
            font-size: 1.2em;
            color: #aaaaaa;
            pointer-events: none;
            transition: color 0.3s ease;
        }

        .input-container input:focus ~ .input-icon {
            color:rgb(255, 255, 255); /* Change icon color when input is focused */
        }

        .toggle-password {
            position: absolute;
            right: 15px;
            top: 50%;
            transform: translateY(-50%);
            cursor: pointer;
            color: #aaaaaa;
            transition: all 0.3s;
        }

        .toggle-password:hover {
            color: #0ad82a;
        }

        button {
            padding: 15px;
            background: black;
            border: none;
            border-radius: 15px;
            cursor: pointer;
            width: 100%;
            font-size: 1.2em;
            margin-top: 20px;
            color: white;
            font-weight: 600;
            transition: all 0.3s;
            position: relative;
            overflow: hidden;
        }

        button:hover {
            background: gray;
            box-shadow: 0 5px 15px rgb(0, 0, 0);
        }

        button:active {
            transform: scale(0.98);
        }

        button::after {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: linear-gradient(
                to right,
                transparent,
                rgba(255, 255, 255, 0.2),
                transparent
            );
            transform: translateX(-100%);
            transition: transform 0.6s ease;
        }

        button:hover::after {
            transform: translateX(100%);
        }



        .remember-me {
            display: flex;
            align-items: center; /* Center the checkbox and label vertically */
            margin-top: 10px; /* Space above the checkbox */
            color: #ffffff; /* White text color */
        }

        input[type="checkbox"] {
            width: 20px; /* Increase checkbox size */
            height: 20px; /* Increase checkbox size */
            margin-right: 10px; /* Space between checkbox and label */
        }

        .error-message {
            background-color: rgba(255, 76, 76, 0.2);
            color: #ff4c4c;
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
            text-align: center;
            border-left: 4px solid #ff4c4c;
            animation: shake 0.5s;
        }

        @keyframes shake {
            0%, 100% { transform: translateX(0); }
            20%, 60% { transform: translateX(-5px); }
            40%, 80% { transform: translateX(5px); }
        }

        .error-message p {
            margin: 0;
        }

        .success-message {
            background-color: #4CAF50;
            color: white;
            padding: 10px;
            border-radius: 5px;
            margin-bottom: 20px;
            text-align: center;
        }

        .password-strength {
            height: 4px;
            background: #333;
            border-radius: 2px;
            margin-top: 5px;
            overflow: hidden;
        }

        .strength-meter {
            height: 100%;
            width: 0;
            background: #ff4c4c;
            transition: all 0.3s;
        }

        /* Sliding Switch Styles */
        .switch-container {
            display: flex;
            justify-content: center;
            margin-bottom: 30px;
        }
        .switch-pill {
            position: relative;
            width: 320px;
            height: 48px;
            background: #000; /* Changed from #16213e to black */
            border-radius: 30px;
            display: flex;
            align-items: center;
            box-shadow: 0 2px 8px rgba(0,0,0,0.15);
            cursor: pointer;
            user-select: none;
        }
        .switch-slider {
            position: absolute;
            top: 4px;
            left: 4px;
            width: 152px;
            height: 40px;
            background: #fff; /* Changed from gradient to white */
            border-radius: 24px;
            transition: left 0.3s cubic-bezier(.4,2.08,.55,.44);
            z-index: 1;
        }
        .switch-option {
            flex: 1;
            text-align: center;
            z-index: 2;
            font-size: 1.1em;
            color: #fff;
            font-weight: 600;
            padding: 0 10px;
            transition: color 0.3s;
            line-height: 48px;
            border-radius: 30px;
            white-space: nowrap;
        }
        .switch-option.active {
            color: #000; /* Active tab text is black for contrast on white slider */
        }

        /* Responsive Design - Mobile First Approach */
        
        /* Extra Large Devices (1200px and up) */
        @media (min-width: 1200px) {
            .main-container {
                width: 80%;
                max-width: 1400px;
            }
            
            .logo-container h1 {
                font-size: 3rem;
            }
            
            .logo-container p {
                font-size: 1.4rem;
            }
        }
        
        /* Large Devices (992px to 1199px) */
        @media (max-width: 1199px) and (min-width: 992px) {
            .main-container {
                width: 95%;
                max-width: 1100px;
            }
            
            .logo-container h1 {
                font-size: 2.8rem;
            }
            
            .logo-container p {
                font-size: 1.3rem;
            }
        }
        
        /* Medium Devices (768px to 991px) */
        @media (max-width: 991px) and (min-width: 768px) {
            .main-container {
                width: 95%;
                flex-direction: column;
                gap: 30px;
                padding: 20px;
            }
            
            .logo-container {
                flex: none;
                padding: 20px;
            }
            
            .logo-container img {
                max-height: 150px;
            }
            
            .logo-container h1 {
                font-size: 2.5rem;
            }
            
            .logo-container p {
                font-size: 1.2rem;
            }
            
            .login-container {
                flex: none;
                width: 100%;
                max-width: 500px;
                margin: 0 auto;
                border-radius: 20px;
            }
        }
        
        /* Small Devices (576px to 767px) */
        @media (max-width: 767px) and (min-width: 576px) {
            .main-container {
                width: 95%;
                flex-direction: column;
                gap: 20px;
                padding: 15px;
            }
            
            .logo-container {
                flex: none;
                padding: 15px;
            }
            
            .logo-container img {
                max-height: 120px;
            }
            
            .logo-container h1 {
                font-size: 2rem;
            }
            
            .logo-container p {
                font-size: 1rem;
            }
            
            .login-container {
                flex: none;
                width: 100%;
                max-width: 450px;
                margin: 0 auto;
                padding: 30px 25px;
                border-radius: 15px;
            }
            
            .login-container h2 {
                font-size: 1.8em;
            }
            
            .input-container {
                width: 95%;
                max-width: 320px;
            }
        }
        
        /* Extra Small Devices (up to 575px) */
        @media (max-width: 575px) {
            body {
                flex-direction: column;
                gap: 0;
                padding: 10px;
                align-items: stretch;
            }
            
            .logo-container {
                max-width: 100%;
                width: 100%;
                padding: 15px 10px;
            }
            
            .logo-container img {
                max-height: 70px;
                min-height: 40px;
            }
            
            .logo-container h1 {
                font-size: 1.2rem;
            }
            
            .logo-container p {
                font-size: 0.9rem;
            }
            
            .logo-container {
                padding-top: 32px;
            }
            .login-container {
                flex: none;
                width: 100%;
                max-width: 100%;
                margin: 0 auto;
                padding: 15px 5px;
                border-radius: 15px;
            }
            
            .login-container h2 {
                font-size: 1.2em;
            }
            
            .input-container {
                width: 100%;
                max-width: none;
                margin: 10px auto;
            }
            
            .input-container input {
                width: 100%;
                padding: 10px 35px 10px 40px;
                font-size: 0.95rem;
            }
            
            .input-container label {
                font-size: 0.9rem;
            }
            
            .input-container input:focus + .input-label,
            .input-container input:not(:placeholder-shown) + .input-label {
                font-size: 0.8rem;
            }
            
            .input-icon {
                font-size: 1em;
            }
            
            .toggle-password {
                font-size: 1em;
            }
            
            button {
                padding: 10px;
                font-size: 1em;
            }
            
            .remember-me {
                font-size: 0.85rem;
            }
            
            input[type="checkbox"] {
                width: 16px;
                height: 16px;
            }
            
            .error-message {
                padding: 10px;
                font-size: 0.9rem;
            }
        }
        
        /* Very Small Devices (up to 375px) */
        @media (max-width: 375px) {
            body {
                flex-direction: column;
                gap: 0;
                padding: 5px;
                align-items: stretch;
            }
            
            .logo-container {
                max-width: 100%;
                width: 100%;
                padding: 8px 2px;
            }
            
            .logo-container img {
                max-height: 60px;
            }
            
            .logo-container h1 {
                font-size: 1.1rem;
            }
            
            .login-container {
                padding: 8px 2px;
            }
            
            .login-container h2 {
                font-size: 1.4em;
            }
            
            .input-container input {
                padding: 10px 35px 10px 40px;
                font-size: 0.9rem;
            }
            
            .input-container label {
                font-size: 0.85rem;
            }
            
            .input-icon {
                font-size: 1em;
                left: 12px;
            }
            
            .toggle-password {
                font-size: 1em;
                right: 12px;
            }
            
            button {
                padding: 10px;
                font-size: 1em;
            }
            
            .remember-me {
                font-size: 0.85rem;
            }
            
            input[type="checkbox"] {
                width: 16px;
                height: 16px;
            }
        }
        
        /* Landscape orientation for mobile devices */
        @media (max-height: 500px) and (orientation: landscape) {
            body {
                flex-direction: row;
                gap: 10px;
                padding: 5px;
            }
            .logo-container, .login-container {
                flex: 1;
                padding: 10px 5px;
            }
            .logo-container img {
                max-height: 50px;
            }
        }
        
        /* High DPI displays */
        @media (-webkit-min-device-pixel-ratio: 2), (min-resolution: 192dpi) {
            .logo-container img {
                image-rendering: -webkit-optimize-contrast;
                image-rendering: crisp-edges;
            }
        }
        
        /* Reduced motion for accessibility */
        @media (prefers-reduced-motion: reduce) {
            * {
                animation-duration: 0.01ms !important;
                animation-iteration-count: 1 !important;
                transition-duration: 0.01ms !important;
            }
        }
    </style>
    <style>
        #reg_role {
            color: #fff !important;
            background: #222 !important;
            font-weight: 600;
        }
        #reg_role option {
            color: #000;
            background: #fff;
            font-weight: 600;
        }
    </style>
</head>
<body>
    <div class="main-container">
        <!-- Left Side: Logo -->
        <div class="logo-container">
            <img src="images/iCenter.png" alt="Bislig iCenter Logo">
            <h1>Bislig iCenter</h1>
            <p>"No. 1 Supplier of iPhones in Mindanao"</p>
        </div>

        <!-- Right Side: Login Form -->
        <div class="login-container">
            <div class="switch-container">
                <div class="switch-pill">
                    <div class="switch-slider" id="switch-slider"></div>
                    <span id="switch-login" class="switch-option active">Log In</span>
                    <span id="switch-register" class="switch-option">Create Account</span>
                </div>
            </div>
            <div id="message-area"></div> <!-- Area for AJAX messages -->
            <div id="login-form-section">
                <h2>Login</h2>
                <form id="login-form">
                    <div class="input-container">
                        <input type="text" name="username" id="username" placeholder=" " required>
                        <label for="username" class="input-label">Username</label>
                        <i class="fas fa-user input-icon"></i>
                    </div>
                    <div class="input-container">
                        <input type="password" name="password" id="password" placeholder=" " required>
                        <label for="password" class="input-label">Password</label>
                        <i class="fas fa-lock input-icon"></i>
                        <i class="fas fa-eye toggle-password" onclick="togglePasswordVisibility('password', this)"></i>
                    </div>
                    <div class="input-container" style="display: flex; flex-direction: column; align-items: center; gap: 10px;">
                        <div style="display: flex; align-items: center; justify-content: center; gap: 15px; background: #222; padding: 5px 15px; border-radius: 8px;">
                            <div id="captcha-display" style="font-family: 'Courier New', monospace; font-size: 1.5rem; font-weight: bold; letter-spacing: 4px; user-select: none; color: #eee; text-decoration: line-through; text-shadow: 1px 1px 2px rgba(0,0,0,0.5);">
                            <?= $_SESSION['captcha_answer'] ?>
                            </div>
                            <i id="refresh-captcha-btn" class="fas fa-sync-alt" style="cursor: pointer; color: #aaaaaa; transition: all 0.3s;" title="Refresh CAPTCHA"></i>
                        </div>
                        <input type="text" name="captcha" id="captcha" placeholder="Enter CAPTCHA" required autocomplete="off" style="text-align: center; width: 100%; padding: 15px 20px; border: 1px solid #ccc; border-radius: 20px; font-size: 1rem; background-color: #333333; color: #ffffff; box-sizing: border-box;">
                    </div>
                    <div class="input-container" style="display: none;"> <!-- Keep a hidden container for structure if needed by other scripts, but it's not ideal -->
                        <i class="fas fa-robot input-icon"></i>
                    </div>
                    <div class="remember-me">
                        <input type="checkbox" name="remember_me" id="remember_me" <?php echo isset($_COOKIE['username']) ? 'checked' : ''; ?>>
                        <label for="remember_me">Remember Me</label>
                    </div>
                    <div style="text-align: center; margin-top: 15px; width: 100%;">
                        <a href="forgot-password.php" style="color: #ccc; text-decoration: none; font-size: 0.9em;">Forgot Password?</a>
                    </div>
                    <button type="submit">LOG IN</button>
                </form>
            </div>
            <div id="register-form-section" style="display:none;">
                <script>
                    document.addEventListener('DOMContentLoaded', function() {
                        const refreshBtn = document.getElementById('refresh-captcha-btn');
                        const captchaDisplay = document.getElementById('captcha-display');
                        const captchaInput = document.getElementById('captcha');

                        if (refreshBtn && captchaDisplay) {
                            refreshBtn.addEventListener('click', function() {
                                // Add a spinning animation to the icon
                                this.classList.add('fa-spin');

                                fetch('ajax_handler.php', {
                                    method: 'POST',
                                    headers: {
                                        'Content-Type': 'application/x-www-form-urlencoded',
                                    },
                                    body: 'action=refresh_captcha'
                                })
                                .then(response => response.json())
                                .then(data => {
                                    if (data.success) {
                                        captchaDisplay.textContent = data.new_captcha;
                                        if(captchaInput) captchaInput.value = ''; // Clear old answer
                                    }
                                })
                                .catch(error => console.error('Error refreshing CAPTCHA:', error))
                                .finally(() => {
                                    // Remove the spinning animation after 500ms
                                    setTimeout(() => this.classList.remove('fa-spin'), 500);
                                });
                            });
                        }
                    });
                </script>
                <h2 style="margin-top: 0;">Create Account</h2>
                <form id="register-form">
                    <div class="input-container">
                        <input type="text" name="reg_username" placeholder=" " required>
                        <label class="input-label">Username</label>
                        <i class="fas fa-user input-icon"></i>
                    </div>
                    <div class="input-container">
                        <input type="email" name="reg_email" placeholder=" " required>
                        <label class="input-label">Email</label>
                        <i class="fas fa-envelope input-icon"></i>
                    </div>
                    <div class="input-container">
                        <input type="password" name="reg_password" id="reg_password" placeholder=" " required>
                        <label class="input-label">Password</label>
                        <i class="fas fa-lock input-icon"></i>
                        <i class="fas fa-eye toggle-password" onclick="togglePasswordVisibility('reg_password', this)"></i>
                    </div>
                    <div class="input-container">
                        <input type="password" name="reg_confirm_password" id="reg_confirm_password" placeholder=" " required>
                        <label class="input-label">Confirm Password</label>
                        <i class="fas fa-lock input-icon"></i>
                        <i class="fas fa-eye toggle-password" onclick="togglePasswordVisibility('reg_confirm_password', this)"></i>
                    </div>
                    <div class="password-strength" style="width: 90%; max-width: 350px; margin: -10px auto 10px auto;">
                        <div class="strength-meter" id="strength-meter"></div>
                        <p id="password-strength-text" style="font-size: 0.8rem; text-align: right; margin-top: 4px;"></p>
                    </div>
                    <div class="input-container" style="margin-top: 10px;">
                        <select name="reg_role" id="reg_role" style="width: 100%; padding: 10px; border-radius: 10px; margin-top: 5px;">
                            <option value="" disabled selected>Select Role</option>
                            <option value="staff">Staff</option>
                            <option value="admin">Administrator</option>
                        </select>
                    </div>
                    <button type="submit">Register</button>
                </form>
            </div>
        </div>
    </div>

<script>
        // Function to toggle password visibility
        function togglePasswordVisibility(inputId, toggleIcon) {
            const passwordInput = document.getElementById(inputId);
            if (passwordInput.type === 'password') {
                passwordInput.type = 'text';
                toggleIcon.classList.remove('fa-eye');
                toggleIcon.classList.add('fa-eye-slash');
            } else {
                passwordInput.type = 'password';
                toggleIcon.classList.remove('fa-eye-slash');
                toggleIcon.classList.add('fa-eye');
            }
        }

        // Input validation
        document.getElementById('username').addEventListener('blur', function() {
            if (!this.value.trim()) {
                this.style.borderColor = '#ff4c4c';
            } else {
                this.style.borderColor = '#0ad82a';
            }
        });

        document.getElementById('password').addEventListener('blur', function() {
            if (!this.value.trim()) {
                this.style.borderColor = '#ff4c4c';
            } else {
                this.style.borderColor = '#0ad82a';
            }
        });

        // Responsive touch improvements
        function isTouchDevice() {
            return 'ontouchstart' in window || navigator.maxTouchPoints > 0;
        }

        // Add touch-friendly improvements
        if (isTouchDevice()) {
            // Increase touch targets for mobile
            const inputs = document.querySelectorAll('input');
            const buttons = document.querySelectorAll('button');
            
            inputs.forEach(input => {
                input.style.minHeight = '44px'; // Minimum touch target size
            });
            
            buttons.forEach(button => {
                button.style.minHeight = '44px'; // Minimum touch target size
            });
            
            // Prevent zoom on input focus for iOS
            const viewport = document.querySelector('meta[name="viewport"]');
            if (viewport) {
                viewport.setAttribute('content', 'width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no');
            }
        }

        // Handle orientation change
        window.addEventListener('orientationchange', function() {
            setTimeout(function() {
                window.scrollTo(0, 0);
            }, 100);
        });

        // Prevent form submission on Enter key for better mobile experience
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Enter' && e.target.tagName !== 'TEXTAREA') {
                // Allow form submission only if it's a proper form submit
                if (e.target.type === 'submit' || e.target.closest('form')) {
                    return;
                }
            }
        });

        // Sliding switch logic
        const switchLogin = document.getElementById('switch-login');
        const switchRegister = document.getElementById('switch-register');
        const switchSlider = document.getElementById('switch-slider');
        const loginFormSection = document.getElementById('login-form-section');
        const registerFormSection = document.getElementById('register-form-section');

        switchLogin.addEventListener('click', function() {
            switchSlider.style.left = '4px';
            switchLogin.classList.add('active');
            switchRegister.classList.remove('active');
            loginFormSection.style.display = '';
            registerFormSection.style.display = 'none';
        });
        switchRegister.addEventListener('click', function() {
            switchToRegister();
        });

        function switchToRegister() {
            switchSlider.style.left = '164px';
            switchRegister.classList.add('active');
            switchLogin.classList.remove('active');
            loginFormSection.style.display = 'none';
            registerFormSection.style.display = 'block';
        }

        function switchToLogin() {
            switchSlider.style.left = '4px';
            switchLogin.classList.add('active');
            switchRegister.classList.remove('active');
            loginFormSection.style.display = 'block';
            registerFormSection.style.display = 'none';
        }

        // AJAX form submission
        const loginForm = document.getElementById('login-form');
        const registerForm = document.getElementById('register-form');
        const messageArea = document.getElementById('message-area');

        function showMessage(message, type = 'error') {
            const messageClass = type === 'success' ? 'success-message' : 'error-message';
            messageArea.innerHTML = `<div class='${messageClass}'><p>${message}</p></div>`;
            setTimeout(() => {
                const msgDiv = messageArea.querySelector(`.${messageClass}`);
                if (msgDiv) {
                    msgDiv.style.transition = 'opacity 0.5s';
                    msgDiv.style.opacity = '0';
                    setTimeout(() => msgDiv.remove(), 500);
                }
            }, 5000);
        }

        loginForm.addEventListener('submit', function(e) {
            e.preventDefault();
            const formData = new FormData(this);
            formData.append('action', 'login');
            const button = this.querySelector('button');
            button.disabled = true;
            button.textContent = 'LOGGING IN...';

            fetch('ajax_handler.php', {
                method: 'POST',
                body: formData
            })
            .then(response => {
                if (!response.ok) {
                    // Catches HTTP errors like 404 or 500
                    return response.text().then(text => { 
                        throw new Error(`Server responded with status ${response.status}: ${text}`); 
                    });
                }
                // Tries to parse JSON, but provides raw text if it fails
                return response.text().then(text => {
                    try {
                        return JSON.parse(text);
                    } catch (e) {
                        throw new Error(`Failed to parse JSON. Server response: ${text}`);
                    }
                });
            })
            .then(data => {
                if (data.success) {
                    showMessage('Login successful! Redirecting...', 'success');
                    window.location.href = data.redirect;
                } else {
                    showMessage(data.message || 'An unknown login error occurred.', 'error');
                }
            })
            .catch(error => { console.error('Login Fetch Error:', error); showMessage('An unexpected error occurred. Check the browser console for details.', 'error'); })
            .finally(() => {
                button.disabled = false;
                button.textContent = 'LOG IN';
            });
        });

        registerForm.addEventListener('submit', function(e) {
            e.preventDefault();
            const formData = new FormData(this);
            formData.append('action', 'register');
            const button = this.querySelector('button');
            button.disabled = true;
            button.textContent = 'REGISTERING...';

            fetch('ajax_handler.php', {
                method: 'POST',
                body: formData
            })
            .then(response => {
                if (!response.ok) {
                    return response.text().then(text => { 
                        throw new Error(`Server responded with status ${response.status}: ${text}`); 
                    });
                }
                return response.text().then(text => {
                    try {
                        return JSON.parse(text);
                    } catch (e) {
                        throw new Error(`Failed to parse JSON. Server response: ${text}`);
                    }
                });
            })
            .then(data => {
                showMessage(data.message || 'An unknown registration error occurred.', data.success ? 'success' : 'error');
                if (data.success) {
                    this.reset();
                    switchToLogin();
                }
            })
            .catch(error => { console.error('Register Fetch Error:', error); showMessage('An unexpected error occurred. Check the browser console for details.', 'error'); })
            .finally(() => {
                button.disabled = false;
                button.textContent = 'Register';
            });
        });

        // Password Strength Meter Logic
        const regPasswordInput = document.getElementById('reg_password');
        const strengthMeter = document.getElementById('strength-meter');
        const strengthText = document.getElementById('password-strength-text');

        if (regPasswordInput && strengthMeter && strengthText) {
            regPasswordInput.addEventListener('input', function() {
                const password = this.value;
                let score = 0;
                let feedback = '';

                if (password.length >= 8) score++;
                if (/[A-Z]/.test(password)) score++;
                if (/[a-z]/.test(password)) score++;
                if (/[0-9]/.test(password)) score++;
                if (/[^A-Za-z0-9]/.test(password)) score++;

                let width = (score / 5) * 100;
                let color = '#ff4c4c'; // Weak
                
                switch(score) {
                    case 0:
                    case 1:
                        feedback = 'Weak';
                        break;
                    case 2:
                        feedback = 'Fair';
                        color = '#ffc107'; // Fair
                        break;
                    case 3:
                        feedback = 'Good';
                        color = '#28a745'; // Good
                        break;
                    case 4:
                    case 5:
                        feedback = 'Strong';
                        color = '#0ad82a'; // Strong
                        break;
                }

                strengthMeter.style.width = width + '%';
                strengthMeter.style.background = color;
                strengthText.textContent = password.length > 0 ? feedback : '';
            });
        }
    </script>
</body>
</html>
