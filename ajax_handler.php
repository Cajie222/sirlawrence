<?php
session_start();
require_once 'db.php';

header('Content-Type: application/json');

$action = $_POST['action'] ?? '';

if ($action === 'login') {
    // Check if the user is locked out
    if (isset($_SESSION['lockout_time']) && time() < $_SESSION['lockout_time']) {
        echo json_encode(['success' => false, 'message' => 'Too many login attempts. Please try again later.']);
        exit;
    }

    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';
 
    // Captcha verification
    $captcha_answer = trim($_POST['captcha'] ?? '');
    if (!isset($_SESSION['captcha_answer']) || $captcha_answer === '' || $captcha_answer !== $_SESSION['captcha_answer']) {
        // Regenerate captcha on failure to prevent reuse of the same captcha
        $_SESSION['captcha_answer'] = substr(str_shuffle('0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ'), 0, 6);
        echo json_encode(['success' => false, 'message' => 'Incorrect CAPTCHA. Please try again.']);
        exit;
    }

    $stmt = $conn->prepare('SELECT id, username, password, role, status, current_session_id FROM users WHERE username = :username');
    $stmt->execute([':username' => $username]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($user && password_verify($password, $user['password'])) {
        if ($user['status'] !== 'approved') {
            $status_message = $user['status'] === 'pending' ? 'Your account is pending approval.' : 'Your account registration was rejected.';
            echo json_encode(['success' => false, 'message' => $status_message]);
            exit;
        }

        session_regenerate_id(true);
        $new_session_id = session_id();

        $_SESSION['login_attempts'] = 0;
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['role'] = $user['role'];
        $_SESSION['show_welcome_message'] = true;

        // Add login_time and logout_time columns if they don't exist
        try {
            $conn->exec("ALTER TABLE users ADD COLUMN IF NOT EXISTS login_time DATETIME NULL, ADD COLUMN IF NOT EXISTS logout_time DATETIME NULL");
        } catch (PDOException $e) {
            // Ignore if columns already exist or other error, log it
            error_log("Could not alter users table: " . $e->getMessage());
        }

        $updateStmt = $conn->prepare('UPDATE users SET current_session_id = :session_id, login_time = NOW(), logout_time = NULL WHERE id = :user_id');
        $updateStmt->execute([':session_id' => $new_session_id, ':user_id' => $user['id']]);

        $redirect_url = null;
        if ($user['role'] === 'admin') {
            $_SESSION['admin_logged_in'] = true;
            $redirect_url = 'admin.php';
        } elseif ($user['role'] === 'staff') {
            $_SESSION['staff_logged_in'] = true;
            $redirect_url = 'staff.php';
        } else {
            $redirect_url = 'login.php'; // Fallback for other roles, though they shouldn't get here if not approved
        }

        echo json_encode(['success' => true, 'redirect' => $redirect_url]);
        exit;

    } else {
        $_SESSION['login_attempts'] = ($_SESSION['login_attempts'] ?? 0) + 1;
        if ($_SESSION['login_attempts'] >= 3) {
            $_SESSION['lockout_time'] = time() + 300; // Lock for 5 minutes
            echo json_encode(['success' => false, 'message' => 'Too many failed attempts. Please try again in 5 minutes.']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Invalid username or password.']);
        }
        exit;
    }
} elseif ($action === 'register') {
    $reg_username = trim($_POST['reg_username'] ?? '');
    $reg_email = trim($_POST['reg_email'] ?? '');
    $reg_password = (string)($_POST['reg_password'] ?? '');
    $reg_role = trim($_POST['reg_role'] ?? '');

    $allowed_roles = ['staff', 'admin'];
    if (!in_array($reg_role, $allowed_roles, true)) {
        echo json_encode(['success' => false, 'message' => 'Invalid role selected.']);
        exit;
    }

    if (empty($reg_username) || empty($reg_email) || empty($reg_password) || empty($reg_role)) {
        echo json_encode(['success' => false, 'message' => 'All fields are required.']);
        exit;
    }

    if (!filter_var($reg_email, FILTER_VALIDATE_EMAIL)) {
        echo json_encode(['success' => false, 'message' => 'Please enter a valid email address.']);
        exit;
    }

    $reg_confirm_password = (string)($_POST['reg_confirm_password'] ?? '');
    if ($reg_password !== $reg_confirm_password) {
        echo json_encode(['success' => false, 'message' => 'Passwords do not match.']);
        exit;
    }

    // Server-side password strength validation
    $password_errors = [];
    if (strlen($reg_password) < 8) {
        $password_errors[] = 'be at least 8 characters long';
    }
    if (!preg_match('/[A-Z]/', $reg_password)) {
        $password_errors[] = 'contain at least one uppercase letter';
    }
    if (!preg_match('/[a-z]/', $reg_password)) {
        $password_errors[] = 'contain at least one lowercase letter';
    }
    if (!preg_match('/[0-9]/', $reg_password)) {
        $password_errors[] = 'contain at least one number';
    }
    if (!preg_match('/[^A-Za-z0-9]/', $reg_password)) {
        $password_errors[] = 'contain at least one special character';
    }

    if (!empty($password_errors)) {
        $error_message = 'Password is too weak. It must ' . implode(', ', $password_errors) . '.';
        echo json_encode(['success' => false, 'message' => $error_message]);
        exit;
    }

    try {
        $stmt = $conn->prepare('SELECT COUNT(*) FROM users WHERE username = :username OR email = :email');
        $stmt->execute([':username' => $reg_username, ':email' => $reg_email]);
        if ($stmt->fetchColumn() > 0) {
            echo json_encode(['success' => false, 'message' => 'Username or email already exists.']);
            exit;
        }

        $hashed_password = password_hash($reg_password, PASSWORD_DEFAULT);

        $stmt = $conn->prepare('INSERT INTO users (username, password, email, role, status) VALUES (:username, :password, :email, :role, :status)');
        $stmt->execute([
            ':username' => $reg_username,
            ':password' => $hashed_password,
            ':email' => $reg_email,
            ':role' => $reg_role,
            ':status' => 'pending'
        ]);

        echo json_encode(['success' => true, 'message' => 'Account created successfully! It is now pending admin approval.']);
        exit;

    } catch (PDOException $e) {
        error_log('Registration PDOException: ' . $e->getMessage());
        echo json_encode(['success' => false, 'message' => 'A database error occurred.']);
        exit;
    }
} elseif ($action === 'refresh_captcha') {
    // Generate a new jumbled string captcha
    $new_captcha = substr(str_shuffle('0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ'), 0, 6);
    $_SESSION['captcha_answer'] = $new_captcha;
    echo json_encode(['success' => true, 'new_captcha' => $new_captcha]);
    exit;
}

echo json_encode(['success' => false, 'message' => 'Invalid action.']);
?>