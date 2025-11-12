<?php
session_start();
header('Content-Type: application/json');

// Check if user is logged in (admin or staff)
if (
    (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) &&
    (!isset($_SESSION['staff_logged_in']) || $_SESSION['staff_logged_in'] !== true)
) {
    echo json_encode(['success' => false, 'message' => 'Access Denied. Please log in.']);
    exit();
}

require_once 'db.php';

$data = json_decode(file_get_contents('php://input'), true);

if (!$data || !isset($data['productId']) || !isset($data['quantity'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid input.']);
    exit();
}

$productId = filter_var($data['productId'], FILTER_SANITIZE_STRING); // Product IDs are alphanumeric, so sanitize as string
$quantitySold = filter_var($data['quantity'], FILTER_VALIDATE_INT); // Quantity should still be an integer

if ($productId === false || $quantitySold === false || $quantitySold <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid product ID or quantity.']);
    exit();
}

try {
    $conn->beginTransaction();

    // 1. Get current stock and lock the row for update
    $stmt = $conn->prepare("SELECT stock_quantity, selling_price, purchase_price FROM products WHERE product_id = ? FOR UPDATE");
    $stmt->execute([$productId]);
    $product = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$product) {
        throw new Exception('Product not found.');
    }

    $currentStock = (int)$product['stock_quantity'];

    if ($quantitySold > $currentStock) {
        throw new Exception('Sale quantity exceeds available stock.');
    }

    // 2. Update product stock
    $newStock = $currentStock - $quantitySold;
    $updateStmt = $conn->prepare("UPDATE products SET stock_quantity = ? WHERE product_id = ?");
    $updateStmt->execute([$newStock, $productId]);

    // 3. Record the sale in the 'sales' table
    $sellingPrice = (float)$product['selling_price'];
    $purchasePrice = (float)$product['purchase_price'];
    $stockRevenue = $sellingPrice * $quantitySold;
    $grossProfit = ($sellingPrice - $purchasePrice) * $quantitySold;

    $saleStmt = $conn->prepare(
        "INSERT INTO sales (product_id, quantity_sold, stock_revenue, date_of_sale) VALUES (?, ?, ?, NOW())"
    );
    $saleStmt->execute([$productId, $quantitySold, $stockRevenue]);

    $conn->commit();

    echo json_encode([
        'success' => true,
        'message' => 'Sale recorded successfully!',
        'new_stock_quantity' => $newStock,
        'product_id' => $productId
    ]);

} catch (Exception $e) {
    if ($conn->inTransaction()) {
        $conn->rollBack();
    }
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
?>