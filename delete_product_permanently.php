<?php
session_start();
header('Content-Type: application/json');

// Check if the user is logged in as an admin
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized access. Please log in as an admin.']);
    exit();
}

require_once 'db.php';

$input = json_decode(file_get_contents('php://input'), true);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($input['product_id'])) {
    $productId = $input['product_id'];

    try {
        // Optional: Fetch image paths before deleting to remove files from the server
        $stmt = $conn->prepare("SELECT image1, image2, image3, image4, image5, image6, image7, image8 FROM products WHERE product_id = :product_id");
        $stmt->bindParam(':product_id', $productId, PDO::PARAM_INT);
        $stmt->execute();
        $images = $stmt->fetch(PDO::FETCH_ASSOC);

        // Delete the product from the database
        $deleteStmt = $conn->prepare("DELETE FROM products WHERE product_id = :product_id");
        $deleteStmt->bindParam(':product_id', $productId, PDO::PARAM_INT);
        
        if ($deleteStmt->execute()) {
            // If deletion is successful, unlink the image files
            if ($images) {
                foreach ($images as $imagePath) {
                    if (!empty($imagePath) && file_exists($imagePath)) {
                        unlink($imagePath);
                    }
                }
            }
            echo json_encode(['success' => true, 'message' => 'Product permanently deleted.']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to delete the product.']);
        }
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'message' => 'Database Error: ' . $e->getMessage()]);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request.']);
}