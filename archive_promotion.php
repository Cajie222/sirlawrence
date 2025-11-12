<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);

session_start();

header('Content-Type: application/json');
require_once 'db.php';
require_once 'functions.php';

// Check if user is logged in
if (
    (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) &&
    (!isset($_SESSION['staff_logged_in']) || $_SESSION['staff_logged_in'] !== true)
) {
    jsonError('Unauthorized access');
}

$data = json_decode(file_get_contents('php://input'), true);
$slot = validateSlot($data['slot'] ?? 0);

if (!$slot) {
    jsonError('Invalid slot provided.');
}

try {
    $conn->beginTransaction();

    // 1. Find the active promotion in the given slot
    $stmt = $conn->prepare("SELECT * FROM promotional_images WHERE slot = :slot AND is_archived = 0");
    $stmt->execute([':slot' => $slot]);
    $promoToArchive = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$promoToArchive) {
        $conn->rollBack();
        jsonError('No active promotion found in this slot to archive.');
    }

    // 2. Insert it into the archive_images table
    $archiveStmt = $conn->prepare(
        "INSERT INTO archive_images (original_promo_id, slot, title, description, filename, uploaded_at) 
         VALUES (:original_promo_id, :slot, :title, :description, :filename, :uploaded_at)"
    );
    $archiveStmt->execute([
        ':original_promo_id' => $promoToArchive['id'],
        ':slot' => $promoToArchive['slot'],
        ':title' => $promoToArchive['title'],
        ':description' => $promoToArchive['description'],
        ':filename' => $promoToArchive['filename'],
        ':uploaded_at' => $promoToArchive['uploaded_at']
    ]);

    // 3. Delete it from the promotional_images table
    $deleteStmt = $conn->prepare("DELETE FROM promotional_images WHERE id = :id");
    $deleteStmt->execute([':id' => $promoToArchive['id']]);

    $conn->commit();
    echo json_encode(['success' => true, 'message' => 'Promotion archived successfully']);
} catch (Exception $e) {
    if ($conn->inTransaction()) $conn->rollBack();
    jsonError('Database error: ' . $e->getMessage());
}