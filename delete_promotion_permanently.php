<?php
header('Content-Type: application/json');
require_once 'db.php';
require_once 'functions.php';

session_start();

// Security check: ensure user is logged in as admin or staff
if (
    (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) &&
    (!isset($_SESSION['staff_logged_in']) || $_SESSION['staff_logged_in'] !== true)
) {
    jsonError('Unauthorized access', 403);
}

$data = json_decode(file_get_contents('php://input'), true);
$id = filter_var($data['id'] ?? 0, FILTER_VALIDATE_INT);
$filename = basename($data['filename'] ?? '');

if (!$id || empty($filename)) {
    jsonError('Invalid ID or filename provided.');
}

try {
    $conn->beginTransaction();

    // First, verify the promotion exists in the archive
    $stmt = $conn->prepare("SELECT id FROM archive_images WHERE id = :id AND filename = :filename");
    $stmt->execute([':id' => $id, ':filename' => $filename]);
    $promo = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$promo) {
        jsonError('Archived promotion not found or invalid parameters.');
    }

    // Delete the database record
    $deleteStmt = $conn->prepare("DELETE FROM archive_images WHERE id = :id");
    $deleteStmt->execute([':id' => $id]);

    if ($deleteStmt->rowCount() > 0) {
        // If DB deletion was successful, delete the file
        $filePath = __DIR__ . '/promotional_images/' . $filename;
        if (file_exists($filePath)) {
            unlink($filePath);
        }
        
        $conn->commit();
        echo json_encode(['success' => true, 'message' => 'Promotion deleted permanently.']);
    } else {
        $conn->rollBack();
        jsonError('Failed to delete promotion from the database.');
    }
} catch (Exception $e) {
    if ($conn->inTransaction()) $conn->rollBack();
    error_log("Permanent delete error: " . $e->getMessage());
    jsonError('A database error occurred. Please check server logs.');
}
?>