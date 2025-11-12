<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);
ini_set('upload_max_filesize', '20M');
ini_set('post_max_size', '20M');

session_start();
header('Content-Type: application/json');
require_once 'db.php';
require_once 'functions.php';

// Security: Check if user is logged in as admin or staff (consistent with promotional_images.php)
if (
    (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) &&
    (!isset($_SESSION['staff_logged_in']) || $_SESSION['staff_logged_in'] !== true)
) {
    http_response_code(403);
    jsonError('Unauthorized access.');
}

if (!isset($_FILES['image'])) {
    jsonError('No image uploaded. $_FILES: ' . json_encode($_FILES));
}

if ($_FILES['image']['error'] !== UPLOAD_ERR_OK) {
    $uploadErrors = [
        UPLOAD_ERR_INI_SIZE => 'File exceeds upload_max_filesize',
        UPLOAD_ERR_FORM_SIZE => 'File exceeds MAX_FILE_SIZE',
        UPLOAD_ERR_PARTIAL => 'File was only partially uploaded',
        UPLOAD_ERR_NO_FILE => 'No file was uploaded',
        UPLOAD_ERR_NO_TMP_DIR => 'Missing temporary folder',
        UPLOAD_ERR_CANT_WRITE => 'Failed to write file to disk',
        UPLOAD_ERR_EXTENSION => 'A PHP extension stopped the file upload'
    ];
    $errorMsg = $uploadErrors[$_FILES['image']['error']] ?? 'Unknown upload error';
    jsonError('Upload error: ' . $errorMsg);
}

$slot = validateSlot($_POST['slot'] ?? 0, 10);
if (!$slot) {
    jsonError('Invalid slot');
}

// Check file size (20MB limit for images)
$maxSize = 20 * 1024 * 1024; // 20MB in bytes
if ($_FILES['image']['size'] > $maxSize) {
    jsonError('File size exceeds 20MB limit');
}

// --- Enhanced Security Validation ---
$tmp_name = $_FILES['image']['tmp_name'];

// 1. Verify it's a real image using getimagesize()
$image_info = @getimagesize($tmp_name);
if ($image_info === false) {
    jsonError('Invalid image file. The uploaded file is not a recognized image.');
}

// 2. Verify MIME type from file content, not from user-provided header
$allowed_mime_types = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
$detected_mime_type = $image_info['mime'];
if (!in_array($detected_mime_type, $allowed_mime_types, true)) {
    jsonError('Invalid image MIME type. Allowed types: JPEG, PNG, GIF, WEBP.');
}

// 3. Get the correct extension based on the detected MIME type
$ext_map = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/gif' => 'gif', 'image/webp' => 'webp'];
$ext = $ext_map[$detected_mime_type];

$uploadDir = __DIR__ . '/promotional_images';
// Create directory if it doesn't exist
if (!is_dir($uploadDir)) {
    if (!mkdir($uploadDir, 0755, true)) {
        jsonError('Failed to create upload directory.');
    }
}

// 4. Generate a new, secure filename to prevent path traversal and other attacks
$filename = bin2hex(random_bytes(16)) . '.' . $ext;
$targetPath = $uploadDir . '/' . $filename;

if (move_uploaded_file($_FILES['image']['tmp_name'], $targetPath)) {
    try {
        $conn->beginTransaction();

        // Check if there's an existing promotion in this slot and archive it
        $stmt = $conn->prepare("SELECT * FROM promotional_images WHERE slot = :slot AND is_archived = 0");
        $stmt->execute([':slot' => $slot]);
        $promoToArchive = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($promoToArchive) {
            // Move existing promotion to archive
            $archiveStmt = $conn->prepare(
                "INSERT INTO archive_images (id, slot, title, description, filename, uploaded_at) 
                 VALUES (:id, :slot, :title, :description, :filename, :uploaded_at)"
            );
            $archiveStmt->execute([
                ':id' => $promoToArchive['id'],
                ':slot' => $promoToArchive['slot'],
                ':title' => $promoToArchive['title'],
                ':description' => $promoToArchive['description'],
                ':filename' => $promoToArchive['filename'],
                ':uploaded_at' => $promoToArchive['uploaded_at']
            ]);

            // Delete from active promotions
            $deleteStmt = $conn->prepare("DELETE FROM promotional_images WHERE id = :id");
            $deleteStmt->execute([':id' => $promoToArchive['id']]);
        }

        // Insert the new promotion record
        $stmt = $conn->prepare("
            INSERT INTO promotional_images (slot, filename, title, description, is_archived)
            VALUES (:slot, :filename, :title, :description, 0)
        ");
        $stmt->execute([
            ':slot' => $slot,
            ':filename' => $filename,
            ':title' => 'Image ' . $slot, // Default title
            ':description' => 'Promotional image for slot ' . $slot . '.' // Default description
        ]);

        $conn->commit();

        $publicUrl = 'promotional_images/' . $filename;
        echo json_encode(['success' => true, 'url' => $publicUrl, 'filename' => $filename]);
    } catch (Exception $e) {
        if ($conn->inTransaction()) $conn->rollBack();
        jsonError('DB error: ' . $e->getMessage());
    }
} else {
    jsonError('Failed to move uploaded file.');
}
?>