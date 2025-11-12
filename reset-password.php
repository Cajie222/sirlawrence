<?php
require('db.php');
session_start();

$error = "";
$success = "";

// Check if user is authorized to reset password
if (!isset($_SESSION['reset_email']) || !isset($_SESSION['password_reset_verified'])) {
    header("Location: login.php");
    exit();
}

if (isset($_POST['password']) && isset($_POST['password_confirm'])) {
    $email = $_SESSION['reset_email'];

    if ($_POST['password'] !== $_POST['password_confirm']) {
        $error = "Passwords do not match.";
    } elseif (strlen($_POST['password']) < 6) {
        $error = "Password must be at least 6 characters long.";
    } else {
        try {
            // Use modern, secure password hashing
            $hashed_password = password_hash($_POST['password'], PASSWORD_DEFAULT);

            // Update password and clear the reset token
            $stmt = $conn->prepare("UPDATE `users` SET `password` = :password, `reset_token` = NULL, `reset_token_expires` = NULL WHERE `email` = :email");
            $stmt->execute([':password' => $hashed_password, ':email' => $email]);

            if ($stmt->rowCount() > 0) {
                $success = "Your password has been updated successfully! <a href='login.php'>Click here to login</a>";
                // Clean up session
                unset($_SESSION['reset_email']);
                unset($_SESSION['password_reset_verified']);
            } else {
                $error = "Error updating password. Please try again.";
            }
        } catch (PDOException $e) {
            $error = "Database error. Please try again later.";
            error_log("Reset Password DB Error: " . $e->getMessage());
        }
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password</title>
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
        .link a { color: #0ad82a; text-decoration: none; font-weight: bold; }
        .form-error { padding: 10px; background-color: rgba(255, 76, 76, 0.2); border-left: 3px solid #ff4c4c; color: #ff4c4c; margin-bottom: 15px; border-radius: 5px; text-align: left; font-size: 0.9em; }
        .form-success { padding: 15px; background-color: rgba(10, 216, 42, 0.2); border-left: 3px solid #0ad82a; color: #fff; margin-bottom: 15px; border-radius: 8px; text-align: center; font-size: 1em; width: 90%; margin-left: auto; margin-right: auto; box-sizing: border-box; }
        .form-success a {
            color: #ffffff; /* White text for the link */
            font-weight: bold;
            text-decoration: underline; /* Makes it clear it's a link */
        }
        .form-success a:hover { color: #e0e0e0; }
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
            <h2>Reset Password</h2>
            <form method="post" name="reset-password" style="width: 100%;">
                <?php if ($error) { echo "<div class='form-error'>".$error."</div>"; } ?>
                <?php if ($success) {
                    echo "<div class='form-success'>".$success."</div>";
                } else { ?>
                    <div class="input-container">
                        <input type="password" name="password" placeholder="New Password" required />
                        <i class="fas fa-lock input-icon"></i>
                    </div>
                    <div class="input-container">
                        <input type="password" name="password_confirm" placeholder="Confirm New Password" required />
                        <i class="fas fa-lock input-icon"></i>
                    </div>
                    <button type="submit" name="submit">Reset Password</button>
                <?php } ?>
            </form>
        </div>
    </div>
</body>
</html>