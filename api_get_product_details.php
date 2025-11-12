<?php
header('Content-Type: application/json');
require_once 'db.php';

$response = ['success' => false, 'message' => 'An error occurred.'];

if (!isset($_GET['id'])) {
    $response['message'] = 'Product ID is missing.';
    echo json_encode($response);
    exit;
}

$productId = $_GET['id'];

try {
    $conn = getConnection();
    $stmt = $conn->prepare("SELECT * FROM products WHERE product_id = ? AND (archived IS NULL OR archived = 0)");
    $stmt->execute([$productId]);
    $product = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($product) {
        $response['success'] = true;
        $response['product'] = $product;
    } else {
        $response['message'] = 'Product not found or is not available.';
    }
} catch (Exception $e) {
    $response['message'] = 'Database error: ' . $e->getMessage();
}

echo json_encode($response);