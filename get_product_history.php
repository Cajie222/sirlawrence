<?php
session_start();
require_once 'db.php';

header('Content-Type: application/json');

// Check if user is logged in
if ((!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) &&
    (!isset($_SESSION['staff_logged_in']) || $_SESSION['staff_logged_in'] !== true)) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit();
}

$productId = $_GET['product_id'] ?? null;

if (!$productId) {
    http_response_code(400);
    echo json_encode(['error' => 'Product ID is required.']);
    exit();
}

try {
    $pdo = getConnection();
    $stmt = $pdo->prepare(
        "SELECT * FROM stock_movements WHERE product_id = :product_id ORDER BY created_at DESC"
    );
    $stmt->execute([':product_id' => $productId]);
    $history = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode(['success' => true, 'history' => $history]);

} catch (Exception $e) {
    http_response_code(500);
    error_log("Error in get_product_history.php: " . $e->getMessage());
    echo json_encode(['error' => 'Database error occurred.']);
}
?>