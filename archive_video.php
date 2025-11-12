<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);

session_start();

header('Content-Type: application/json');
require_once 'db.php';
require_once 'functions.php';

// Check if user is logged in
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    jsonError('Unauthorized access');
}

$data = json_decode(file_get_contents('php://input'), true);
$slot = validateSlot($data['slot'] ?? 0);

if (!$slot) {
    jsonError('Invalid slot provided.');
}

try {
    // Check if there's an active video in this slot
    $stmt = $conn->prepare("SELECT slot FROM promotional_videos WHERE slot = :slot AND is_archived = 0");
    $stmt->execute([':slot' => $slot]);
    if (!$stmt->fetch()) {
        jsonError('No active video found in this slot to archive.');
    }

    // Set is_archived to 1 for the specified slot
    $stmt = $conn->prepare("UPDATE promotional_videos SET is_archived = 1 WHERE slot = :slot AND is_archived = 0");
    $stmt->execute([':slot' => $slot]);

    if ($stmt->rowCount() > 0) {
        echo json_encode(['success' => true, 'message' => 'Video archived successfully']);
    } else {
        jsonError('Failed to archive video. It might have been archived already.');
    }
} catch (Exception $e) {
    jsonError('Database error: ' . $e->getMessage());
}