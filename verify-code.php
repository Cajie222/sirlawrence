<?php
require('db.php');
session_start();

// If the user hasn't requested a code, redirect them.
if (!isset($_SESSION['reset_email'])) {
    header("Location: forgot-password.php");
    exit();
}

$error = "";
if (isset($_POST['verification_code'])) {
    $email = $_SESSION['reset_email'];
    $verification_code = $_POST['verification_code'];

    try {
        // First, check if the code is valid, regardless of expiration
        $stmt = $conn->prepare("SELECT * FROM `users` WHERE email = :email AND reset_token = :token");
        $stmt->execute([':email' => $email, ':token' => $verification_code]);
        $user = $stmt->fetch();

        if ($user) {
            // The code is correct, now check if it has expired.
            $token_expires = strtotime($user['reset_token_expires']);
            if (time() > $token_expires) {
                $error = "Your verification code has expired. Please request a new one.";
            } else {
                // Code is correct and not expired.
                // Mark as verified for the next step.
                $_SESSION['password_reset_verified'] = true;
                header("Location: reset-password.php");
                exit();
            }
        } else {
            // The code itself is incorrect.
            $error = "The verification code you entered is invalid. Please check the code and try again.";
        }

    } catch (PDOException $e) {
        $error = "Database error. Please try again later.";
        error_log("Verify Code DB Error: " . $e->getMessage());
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verify Code</title>
    <link rel="icon" type="image/png" href="images/iCenter.png">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <style>
        body {
            font-family: 'Poppins', sans-serif;
            min-height: 100vh;
            margin: 0;
            padding: 0;
            background: linear-gradient(-45deg, rgb(0, 0, 0), rgb(0, 0, 0), #16213e, #0f3460);
            background-size: 400% 400%;
            animation: gradientBG 15s ease infinite;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .main-container {
            background: rgba(20, 20, 20, 0.32);
            border-radius: 32px;
            box-shadow: 0 8px 32px rgba(0,0,0,0.4);
            padding: 40px 32px;
            display: flex;
            flex-direction: row;
            gap: 24px;
            align-items: center;
            justify-content: center;
            max-width: 900px;
            width: 95%;
            border: 1.5px solid rgba(255,255,255,0.08);
            backdrop-filter: blur(6px);
        }
        .logo-container {
            flex: 0 0 400px;
            text-align: center;
            color: white;
        }
        .logo-container img {
            max-width: 100%;
            height: auto;
            max-height: 220px;
            margin-bottom: 28px;
            border: 2px solid white;
            border-radius: 30px;
        }
        .logo-container h1 { font-size: 2.8rem; margin-bottom: 18px; font-weight: 700; }
        .logo-container p { font-size: 1.5rem; font-weight: 500; }
        .form-container {
            background: transparent;
            padding: 30px 15px;
            border-radius: 18px;
            text-align: center;
            width: 100%;
            max-width: 340px;
            min-height: 480px;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.1);
        }
        .form-container h2 { font-size: 2rem; color: white; margin-bottom: 20px; }
        .input-container { position: relative; margin: 20px auto; width: 90%; }
        .input-container input {
            width: 100%; padding: 15px 40px 15px 45px; border: 1px solid #ccc; border-radius: 20px; font-size: 1rem; background-color: #333333; color: #ffffff;
            box-sizing: border-box; /* This ensures padding is included in the width */
        }
        .input-icon { position: absolute; left: 15px; top: 50%; transform: translateY(-50%); font-size: 1.2em; color: #aaaaaa; }
        button { padding: 15px; background: black; border: none; border-radius: 15px; cursor: pointer; width: 90%; font-size: 1.2em; margin-top: 20px; color: white; font-weight: 600; transition: all 0.3s; }
        button:hover { background: gray; }
        .link { margin-top: 15px; }
        .link a { color: #ccc; text-decoration: none; font-size: 0.9em; }
        .form-error { padding: 10px; background-color: rgba(255, 76, 76, 0.2); border-left: 3px solid #ff4c4c; color: #ff4c4c; margin-bottom: 15px; border-radius: 5px; text-align: left; font-size: 0.9em; }
        @keyframes gradientBG { 0% { background-position: 0% 50%; } 50% { background-position: 100% 50%; } 100% { background-position: 0% 50%; } }
        @media (max-width: 991px) { .main-container { flex-direction: column; } .logo-container { display: none; } }
    </style>
</head>
<body>
    <div class="main-container">
        <div class="logo-container">
            <img src="images/iCenter.png" alt="Bislig iCenter Logo">
            <h1>Bislig iCenter</h1>
            <p>"No. 1 Supplier of iPhones in Mindanao"</p>
        </div>
        <div class="form-container">
            <h2>Enter Code</h2>
            <form method="post" name="verify-code" style="width: 100%;">
                <?php if ($error) { echo "<div class='form-error'>".$error."</div>"; } ?>
                <p style="color: #ccc; font-size: 0.9em; margin-bottom: 20px;">A 6-digit code was sent to <strong><?php echo htmlspecialchars($_SESSION['reset_email']); ?></strong>.</p>
                <div class="input-container">
                    <input type="text" name="verification_code" placeholder="6-Digit Code" required autofocus />
                    <i class="fas fa-key input-icon"></i>
                </div>
                <button type="submit" name="submit">Verify Code</button>
                <p class="link"><a href="forgot-password.php">Request a new code</a></p>
            </form>
        </div>
    </div>
</body>
</html>