<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST');
header('Access-Control-Allow-Headers: Content-Type');

require_once 'db.php';

try {
    $conn = getConnection();

    // Get search query
    $query = isset($_GET['q']) ? trim($_GET['q']) : '';
    if (empty($query)) {
        echo json_encode([
            'success' => true,
            'suggestions' => []
        ]);
        exit;
    }

    $like = '%' . $query . '%';

    // Prepare and execute SQL query to fetch product suggestions (PDO)
    $sql = "SELECT product_id, product, brand, model 
            FROM products 
            WHERE product LIKE :q1 OR brand LIKE :q2 OR model LIKE :q3 
            LIMIT 10";
    $stmt = $conn->prepare($sql);
    $stmt->bindValue(':q1', $like, PDO::PARAM_STR);
    $stmt->bindValue(':q2', $like, PDO::PARAM_STR);
    $stmt->bindValue(':q3', $like, PDO::PARAM_STR);
    $stmt->execute();

    $suggestions = [];
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $suggestions[] = [
            'id' => $row['product_id'],
            'text' => trim(($row['brand'] ?? '') . ' ' . ($row['model'] ?? '') . ' ' . ($row['product'] ?? '')),
            'type' => 'Product'
        ];
    }

    echo json_encode([
        'success' => true,
        'suggestions' => $suggestions
    ]);
    exit;
} catch (Exception $e) {
    error_log('Search suggestions error: ' . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'Database error',
        'suggestions' => []
    ]);
    exit;
}
