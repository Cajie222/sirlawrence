<?php
require_once 'db.php';

header('Content-Type: application/json');

try {
    $conn = getConnection();

    // --- CONFIGURATION ---
    $itemsPerPage = 20; // Number of products per page/request
    $currentPage = isset($_GET['page']) && is_numeric($_GET['page']) ? (int)$_GET['page'] : 1;
    $offset = ($currentPage - 1) * $itemsPerPage;

    // --- FILTERS ---
    $category = isset($_GET['category']) ? strtolower(trim($_GET['category'])) : 'all';
    $search = isset($_GET['search']) ? trim($_GET['search']) : '';
    $sort = isset($_GET['sort']) ? $_GET['sort'] : 'default';
    $ids = isset($_GET['ids']) ? trim($_GET['ids']) : '';

    // --- BUILD QUERY ---
    $baseQuery = "FROM products WHERE (archived IS NULL OR archived = 0)";
    $whereConditions = [];
    $queryParams = [];

    if (!empty($ids)) {
        $idList = array_filter(explode(',', $ids), 'is_numeric');
        if (!empty($idList)) {
            $placeholders = implode(',', array_fill(0, count($idList), '?'));
            $whereConditions[] = "product_id IN ($placeholders)";
            $queryParams = array_merge($queryParams, $idList);
        } else {
            $whereConditions[] = "1=0"; // Invalid IDs, return no results
        }
    } else {
        if ($category !== 'all') {
            $whereConditions[] = "LOWER(product) = ?";
            $queryParams[] = $category;
        }
        if ($search !== '') {
            $searchTerm = '%' . strtolower($search) . '%';
            $whereConditions[] = "(LOWER(product) LIKE ? OR LOWER(brand) LIKE ? OR LOWER(model) LIKE ?)";
            $queryParams[] = $searchTerm;
            $queryParams[] = $searchTerm;
            $queryParams[] = $searchTerm;
        }
    }

    // --- SORTING ---
    $orderByClause = 'ORDER BY product_id DESC'; // Default
    $sortMap = [
        'price_asc' => 'selling_price ASC',
        'price_desc' => 'selling_price DESC',
        'stock_asc' => 'stock_quantity ASC',
        'stock_desc' => 'stock_quantity DESC',
    ];
    if (isset($sortMap[$sort])) {
        $orderByClause = 'ORDER BY ' . $sortMap[$sort];
    }

    $whereClause = !empty($whereConditions) ? 'WHERE ' . implode(' AND ', $whereConditions) : '';

    // --- EXECUTE QUERY ---
    $selectQuery = "SELECT * FROM products " . $whereClause . " " . $orderByClause . " LIMIT ? OFFSET ?";
    $stmt = $conn->prepare($selectQuery);

    $paramIndex = 1;
    foreach ($queryParams as $param) {
        $stmt->bindValue($paramIndex++, $param);
    }
    $stmt->bindValue($paramIndex++, $itemsPerPage, PDO::PARAM_INT);
    $stmt->bindValue($paramIndex++, $offset, PDO::PARAM_INT);

    $stmt->execute();
    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode(['success' => true, 'products' => $products]);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Server Error: ' . $e->getMessage()]);
}
?>