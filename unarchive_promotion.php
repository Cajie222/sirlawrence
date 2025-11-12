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
$id = $data['id'] ?? 0; // We only need the ID of the archived image.

if (!$id) {
    jsonError('Invalid ID provided.');
}

try {
    $conn->beginTransaction();

    // 1. Find an available slot (from 1 to 10)
    $occupiedSlotsStmt = $conn->query("SELECT slot FROM promotional_images WHERE is_archived = 0");
    $occupiedSlots = $occupiedSlotsStmt->fetchAll(PDO::FETCH_COLUMN);

    $availableSlot = 0;
    for ($i = 1; $i <= 10; $i++) {
        if (!in_array($i, $occupiedSlots)) {
            $availableSlot = $i;
            break;
        }
    }

    if ($availableSlot === 0) {
        // All slots are full. Send a specific error code for the frontend to handle.
        http_response_code(409); // 409 Conflict is a good choice here
        echo json_encode(['success' => false, 'message' => 'All promotional slots are full. Please archive an existing promotion to make space.', 'errorCode' => 'NO_SLOTS_AVAILABLE']);
        exit;
    }
    
    // 2. Fetch the promotion to be unarchived from the archive_images table
    $getArchivedStmt = $conn->prepare("SELECT * FROM archive_images WHERE id = :id");
    $getArchivedStmt->execute([':id' => $id]);
    $promoToUnarchive = $getArchivedStmt->fetch(PDO::FETCH_ASSOC);

    if (!$promoToUnarchive) {
        throw new Exception('Archived promotion not found.');
    }

    // 3. Insert the unarchived promotion into the first available slot
    $insertStmt = $conn->prepare(
        "INSERT INTO promotional_images (id, slot, title, description, filename, uploaded_at, is_archived) 
         VALUES (:original_promo_id, :slot, :title, :description, :filename, :uploaded_at, 0)"
    );
    $insertStmt->execute([
        ':original_promo_id' => $promoToUnarchive['original_promo_id'],
        ':slot' => $availableSlot, // Use the newly found available slot
        ':title' => $promoToUnarchive['title'],
        ':description' => $promoToUnarchive['description'],
        ':filename' => $promoToUnarchive['filename'],
        ':uploaded_at' => $promoToUnarchive['uploaded_at']
    ]);

    // 4. Delete the record from the archive_images table
    $deleteArchivedStmt = $conn->prepare("DELETE FROM archive_images WHERE id = :id");
    $deleteArchivedStmt->execute([':id' => $id]);

    $conn->commit();

    echo json_encode(['success' => true, 'message' => 'Promotion unarchived successfully']);
} catch (Exception $e) {
    if ($conn->inTransaction()) $conn->rollBack();
    jsonError('Database error: ' . $e->getMessage());
}