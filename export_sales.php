<?php
require_once 'db.php';

// Get filters from GET request
$filters = [
    'search' => $_GET['search'] ?? '',
    'startDate' => $_GET['startDate'] ?? '',
    'endDate' => $_GET['endDate'] ?? '',
    'filter' => $_GET['filter'] ?? 'all',
];

$whereClauses = [];
$params = [];

if (!empty($filters['search'])) {
    $whereClauses[] = "(pr.product LIKE :search OR pr.brand LIKE :search OR pr.model LIKE :search)";
    $params[':search'] = '%' . $filters['search'] . '%';
}
if (!empty($filters['startDate'])) {
    $whereClauses[] = "s.date_of_sale >= :startDate";
    $params[':startDate'] = $filters['startDate'];
}
if (!empty($filters['endDate'])) {
    $whereClauses[] = "s.date_of_sale <= :endDate";
    $params[':endDate'] = $filters['endDate'] . ' 23:59:59';
}
if ($filters['filter'] === 'profitable') {
    $whereClauses[] = "((s.quantity_sold * pr.selling_price) - (s.quantity_sold * pr.purchase_price)) > 0";
}
if ($filters['filter'] === 'loss') {
    $whereClauses[] = "((s.quantity_sold * pr.selling_price) - (s.quantity_sold * pr.purchase_price)) <= 0";
}
if ($filters['filter'] === 'recent') {
    $whereClauses[] = "s.date_of_sale >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)";
}

$whereSQL = count($whereClauses) > 0 ? 'WHERE ' . implode(' AND ', $whereClauses) : '';

$stmt = $conn->prepare("
    SELECT 
        s.sales_id, s.stock_id, s.date_of_sale, 
        pr.product as product_name, pr.brand, pr.model,
        s.quantity_sold, 
        pr.selling_price as product_selling_price, 
        pr.purchase_price as product_purchase_price,
        (s.quantity_sold * pr.selling_price) as calculated_stock_revenue,
        ((s.quantity_sold * pr.selling_price) - (s.quantity_sold * pr.purchase_price)) as calculated_gross_profit
    FROM sales s
    LEFT JOIN products pr ON s.product_id = pr.product_id
    {$whereSQL}
    ORDER BY s.date_of_sale DESC
");

$stmt->execute($params);
$sales = $stmt->fetchAll(PDO::FETCH_ASSOC);

header('Content-Type: text/csv');
header('Content-Disposition: attachment; filename="sales_report_' . date('Y-m-d') . '.csv"');

$output = fopen('php://output', 'w');
fputcsv($output, ['Sales ID', 'Stock ID', 'Date of Sale', 'Product', 'Brand', 'Model', 'Quantity', 'Selling Price', 'Purchase Price', 'Stock Revenue', 'Gross Profit']);

foreach ($sales as $sale) {
    fputcsv($output, $sale);
}
fclose($output);
exit();