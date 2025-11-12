<?php
require_once 'db.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $productId = null;
    if (!empty($_POST['product_id'])) {
        // Handle form-data
        $productId = $_POST['product_id'];
    } else {
        // Handle JSON
        $input = json_decode(file_get_contents('php://input'), true);
        $productId = $input['product_id'] ?? null;
    }

    try {
        // Archive the product by updating its status
        $stmt = $conn->prepare("UPDATE products SET archived = 1 WHERE product_id = :product_id");
        $stmt->bindParam(':product_id', $productId, PDO::PARAM_STR);
        if ($stmt->execute()) {
            echo json_encode(['success' => true, 'message' => 'Product archived successfully.']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to archive the product.']);
        }
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request.']);
}
