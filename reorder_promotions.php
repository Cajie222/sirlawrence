<?php
session_start();
require_once 'db.php';

header('Content-Type: application/json');

// Security check: ensure user is logged in as admin or staff
if (
    (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) &&
    (!isset($_SESSION['staff_logged_in']) || $_SESSION['staff_logged_in'] !== true)
) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized access.']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
    exit();
}

$input = json_decode(file_get_contents('php://input'), true);
$newOrder = $input['newOrder'] ?? null;

if (!is_array($newOrder) || empty($newOrder)) {
    echo json_encode(['success' => false, 'message' => 'Invalid order data provided.']);
    exit();
}

try {
    $conn->beginTransaction();

    // Step 1: Fetch all existing promotions to re-map them
    $stmt = $conn->query("SELECT id, slot, title, filename FROM promotional_images WHERE is_archived = 0");
    $promosBySlot = [];
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $promosBySlot[$row['slot']] = $row;
    }

    // Step 2: Create a map of old slots to their new promo data
    $newSlotData = [];
    foreach ($newOrder as $index => $oldSlot) {
        $newSlot = $index + 1; // New slot is the array index + 1
        if (isset($promosBySlot[$oldSlot])) {
            $newSlotData[$newSlot] = $promosBySlot[$oldSlot];
        }
    }

    // Step 3: Clear all existing active promotions
    // This is a simple way to handle reordering without complex swaps.
    // For a high-traffic system, a more nuanced update approach might be better.
    $conn->exec("DELETE FROM promotional_images WHERE is_archived = 0");

    // Step 4: Re-insert promotions in their new order
    $insertStmt = $conn->prepare(
        "INSERT INTO promotional_images (id, slot, title, description, filename, uploaded_at, is_archived) 
         VALUES (:id, :slot, :title, :description, :filename, :uploaded_at, 0)"
    );

    foreach ($newSlotData as $slot => $promo) {
        $insertStmt->execute([
            ':id' => $promo['id'],
            ':slot' => $slot,
            ':title' => $promo['title'],
            ':description' => $promo['description'] ?? 'Upload a promotional image.', // Add default if missing
            ':filename' => $promo['filename'],
            ':uploaded_at' => $promo['uploaded_at'] ?? date('Y-m-d H:i:s') // Add default if missing
        ]);
    }

    $conn->commit();
    echo json_encode(['success' => true, 'message' => 'Promotions reordered successfully.']);

} catch (Exception $e) {
    if ($conn->inTransaction()) {
        $conn->rollBack();
    }
    // Log the detailed error for debugging, but send a generic message to the user.
    error_log('Reorder Promotions Error: ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'A database error occurred while reordering.']);
}