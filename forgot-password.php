<?php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require 'phpmailer/PHPMailer-master/src/Exception.php';
require 'phpmailer/PHPMailer-master/src/PHPMailer.php';
require 'phpmailer/PHPMailer-master/src/SMTP.php';

require('db.php');
session_start();

if (isset($_POST['email'])) {
    $email = filter_var($_POST['email'], FILTER_SANITIZE_EMAIL);

    if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
        try {
            $stmt = $conn->prepare("SELECT * FROM `users` WHERE email = :email");
            $stmt->execute([':email' => $email]);
            $user = $stmt->fetch();

            if ($user) {
                // Generate a 6-digit verification code
                $verification_code = random_int(100000, 999999);

                // Set token expiration to 15 minutes from now
                $expires = date("Y-m-d H:i:s", time() + 900);

                // Store code and expiration in the database
                $update_stmt = $conn->prepare("UPDATE `users` SET reset_token = :token, reset_token_expires = :expires WHERE email = :email");
                $update_stmt->execute([':token' => $verification_code, ':expires' => $expires, ':email' => $email]);

                // Send email using PHPMailer
                $mail = new PHPMailer(true);
                try {
                    // Server settings - **UPDATE THESE WITH YOUR SMTP DETAILS**
                    $mail->isSMTP(); // Set mailer to use SMTP
                    $mail->Host = 'smtp.gmail.com'; // Specify main and backup SMTP servers
                    $mail->SMTPAuth = true; // Enable SMTP authentication
                    $mail->Username = 'bisligicenter@gmail.com'; // SMTP username
                    $mail->Password = 'bdeypqafizvwarqz'; // SMTP password (use app password)
                    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS; // Enable TLS encryption, `ssl` also accepted
                    $mail->Port = 587; // TCP port to connect to

                    // Recipients
                    $mail->setFrom('bisligicenter@gmail.com', 'Bislig iCenter');
                    $mail->addAddress($email);

                    // Content
                    $mail->isHTML(true);
                    $mail->Subject = 'Your Password Reset Code';
                    $mail->Body    = "Your password reset code is: <b>$verification_code</b><br>This code will expire in 15 minutes.";
                    $mail->AltBody = "Your password reset code is: $verification_code. This code will expire in 15 minutes.";

                    $mail->send();

                    // Redirect to the verification page
                    $_SESSION['reset_email'] = $email;
                    header("Location: verify-code.php");
                    exit();
                } catch (Exception $e) {
                    $message = "Message could not be sent. Mailer Error: {$mail->ErrorInfo}";
                }
            } else {
                $message = "If an account with that email exists, a reset code has been sent."; // Security best practice
            }
        } catch (PDOException $e) {
            $message = "Database error. Please try again later.";
            error_log("Forgot Password DB Error: " . $e->getMessage());
        }
    } else {
        $message = "Invalid email format.";
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password</title>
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
        .form-message { padding: 10px; background-color: rgba(255, 255, 255, 0.1); border-left: 3px solid #3b82f6; color: white; margin-bottom: 15px; border-radius: 5px; text-align: left; font-size: 0.9em; }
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
            <h2>Forgot Password</h2>
            <form method="post" name="forgot-password" style="width: 100%;">
                <?php if (isset($message)) { echo "<div class='form-message'>".$message."</div>"; } ?>
                <p style="color: #ccc; font-size: 0.9em; margin-bottom: 20px;">Enter your email and we'll send a code to reset your password.</p>
                <div class="input-container">
                    <input type="email" name="email" placeholder="Your Email Address" required />
                    <i class="fas fa-envelope input-icon"></i>
                </div>
                <button type="submit" name="submit">Send Reset Code</button>
                <p class="link"><a href="login.php">Back to Login</a></p>
            </form>
        </div>
    </div>
</body>
</html>