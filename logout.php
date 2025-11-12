<?php
session_start();
require_once 'db.php';

// Get user ID from the session before destroying it
$userId = $_SESSION['user_id'] ?? null;

if ($userId && $conn) {
    try {
        // Clear the current_session_id for the user in the database
        $stmt = $conn->prepare('UPDATE users SET current_session_id = NULL WHERE id = :user_id');
        $stmt->execute([':user_id' => $userId]);
    } catch (PDOException $e) {
        // Log the error, but proceed with logout anyway
        error_log('Failed to clear session ID on logout for user ' . $userId . ': ' . $e->getMessage());
    }
}

// Unset all of the session variables
$_SESSION = [];

// Destroy the session
session_destroy();

// Redirect to the login page
header("Location: login.php");
exit();