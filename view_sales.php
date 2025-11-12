<?php
require_once 'db.php';

function fetchSalesMetrics($conn, $filters = [], $recordsPerPage = 20, $offset = 0) {
    try {
        if (!$conn) {
            throw new PDOException("Database connection not available");
        }

        // --- 1. Build WHERE clause from filters ---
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

        // --- 2. Get overall metrics using the filters ---
        $metricsSQL = "
            SELECT
                COUNT(s.sales_id) AS totalOrders,
                COALESCE(SUM(s.quantity_sold * pr.selling_price), 0) AS totalRevenue,
                COALESCE(SUM((s.quantity_sold * pr.selling_price) - (s.quantity_sold * pr.purchase_price)), 0) AS totalGrossProfit,
                COALESCE(SUM(((s.quantity_sold * pr.selling_price) - (s.quantity_sold * pr.purchase_price)) - COALESCE(p.expenses, 0)), 0) AS totalNetProfit
            FROM sales s
            LEFT JOIN products pr ON s.product_id = pr.product_id
            LEFT JOIN profit p ON s.sales_id = p.sales_id
            {$whereSQL}
        ";
        $metricsStmt = $conn->prepare($metricsSQL);
        $metricsStmt->execute($params);
        $overallMetrics = $metricsStmt->fetch(PDO::FETCH_ASSOC);

        $totalOrders = $overallMetrics['totalOrders'] ?? 0;
        $totalRevenue = $overallMetrics['totalRevenue'] ?? 0;
        $totalGrossProfit = $overallMetrics['totalGrossProfit'] ?? 0;
        $totalNetProfit = $overallMetrics['totalNetProfit'] ?? 0;
        $avgOrderValue = $totalOrders > 0 ? $totalRevenue / $totalOrders : 0;

        // --- 3. Get paginated recent sales using the same filters ---
        try {
            $recentSalesStmt = $conn->prepare("
                SELECT 
                    s.*,
                    pr.product as product_name,
                    pr.brand,
                    pr.model,
                    pr.purchase_price as product_purchase_price,
                    pr.selling_price as product_selling_price,
                    (s.quantity_sold * pr.selling_price) as calculated_stock_revenue,
                    ((s.quantity_sold * pr.selling_price) - (s.quantity_sold * pr.purchase_price)) as calculated_gross_profit,
                    (((s.quantity_sold * pr.selling_price) - (s.quantity_sold * pr.purchase_price)) - COALESCE(p.expenses, 0)) as calculated_net_profit,
                    p.expenses
                FROM sales s
                LEFT JOIN products pr ON s.product_id = pr.product_id
                LEFT JOIN profit p ON s.sales_id = p.sales_id
                {$whereSQL}
                ORDER BY s.date_of_sale DESC
                LIMIT :limit OFFSET :offset
            ");
            
            // Bind WHERE params and pagination params
            foreach ($params as $key => &$val) {
                $recentSalesStmt->bindParam($key, $val);
            }
            $recentSalesStmt->bindValue(':limit', $recordsPerPage, PDO::PARAM_INT);
            $recentSalesStmt->bindValue(':offset', $offset, PDO::PARAM_INT);
            $recentSalesStmt->execute();

            $recentSales = $recentSalesStmt->fetchAll(PDO::FETCH_ASSOC);

        } catch (PDOException $e) {
            error_log("Database error: " . $e->getMessage());
            $recentSales = [];
        }

        return [
            'totalRevenue' => $totalRevenue,
            'totalOrders' => $totalOrders,
            'avgOrderValue' => $avgOrderValue,
            'totalGrossProfit' => $totalGrossProfit,
            'totalNetProfit' => $totalNetProfit,
            'recentSales' => $recentSales
        ];
    } catch (PDOException $e) {
        error_log("Error fetching sales data: " . $e->getMessage());
        return [
            'totalRevenue' => 0,
            'totalOrders' => 0,
            'avgOrderValue' => 0,
            'totalGrossProfit' => 0,
            'totalNetProfit' => 0,
            'recentSales' => []
        ];
    }
}

// Pagination setup
$isAjax = !empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest';
$recordsPerPage = 20;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $recordsPerPage;

// Get filters from GET request
$filters = [
    'search' => $_GET['search'] ?? '',
    'startDate' => $_GET['startDate'] ?? '',
    'endDate' => $_GET['endDate'] ?? '',
    'filter' => $_GET['filter'] ?? 'all',
];

// Initialize metrics
$metrics = fetchSalesMetrics($conn, $filters, $recordsPerPage, $offset);
$totalRevenue = $metrics['totalRevenue'];
$totalOrders = $metrics['totalOrders'];
$avgOrderValue = $metrics['avgOrderValue'];
$totalGrossProfit = $metrics['totalGrossProfit'];
$totalNetProfit = $metrics['totalNetProfit'];
$recentSales = $metrics['recentSales'];

// Total pages for pagination is based on total orders from the filtered query
$totalPages = ceil($totalOrders / $recordsPerPage);

// Prepare trimmed data for client-side modal rendering

// Fetch ALL sales records specifically for the modal, without pagination.
$allSalesForModalStmt = $conn->query("
    SELECT 
        s.sales_id,
        s.product_id,
        s.stock_id,
        pr.product as product_name,
        pr.brand,
        pr.model,
        pr.image1,
        s.quantity_sold,
        pr.selling_price,
        s.date_of_sale, 
        (s.quantity_sold * pr.selling_price) as calculated_stock_revenue, -- Explicit formula for stock revenue
        ((s.quantity_sold * pr.selling_price) - (s.quantity_sold * pr.purchase_price)) as gross_profit -- Explicit formula for gross profit
    FROM sales s
    LEFT JOIN products pr ON s.product_id = pr.product_id
    ORDER BY s.date_of_sale DESC
");
$allSalesForModal = $allSalesForModalStmt->fetchAll(PDO::FETCH_ASSOC);

if ($isAjax) {
    // For AJAX requests, only return the HTML for the table body and pagination
    ob_start();
    include 'view_sales_table.php'; // A new partial file for the table content
    $content = ob_get_clean();
    echo json_encode(['html' => $content, 'totalPages' => $totalPages, 'currentPage' => $page, 'totalRecords' => $totalOrders]);
    exit;
}

function resolveProductImagePath($productId) {
    global $conn; // Use the global database connection
    if (!$productId) return 'product_images/default.png';
    
    try {
        $stmt = $conn->prepare("SELECT image1 FROM products WHERE product_id = ?");
        $stmt->execute([$productId]);
        $imagePath = $stmt->fetchColumn();
        
        return !empty($imagePath) && file_exists(__DIR__ . '/' . $imagePath) ? $imagePath : 'product_images/default.png';
    } catch (PDOException $e) {
        error_log("Error resolving image path for product ID $productId: " . $e->getMessage());
        return 'product_images/default.png';
    }
}

$salesForJsModal = array_map(function($s) {
    $productId = $s['product_id'] ?? null;
    return [
        'sales_id' => $s['sales_id'] ?? null,
        'product_id' => $productId,
        'product_name' => $s['product_name'] ?? 'N/A',
        'brand' => $s['brand'] ?? '',
        'model' => $s['model'] ?? '',
        'quantity_sold' => $s['quantity_sold'] ?? 0, 
        'selling_price' => $s['selling_price'] ?? 0,
        'date_of_sale' => $s['date_of_sale'] ?? null,
        'gross_profit' => $s['gross_profit'] ?? 0,
        'image_url' => resolveProductImagePath($productId)
    ];
}, $allSalesForModal);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>View Sales - Inventory System</title>
    <link rel="icon" type="image/png" href="images/iCenter.png">
    <script src="https://cdn.tailwindcss.com/3.4.16"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/remixicon/4.6.0/remixicon.min.css" />
    <style>
        :root {
            --primary-color: #3b82f6;
            --success-color: #10b981;
            --warning-color: #f59e0b;
            --danger-color: #ef4444;
            --text-primary: #1e293b;
            --text-secondary: #64748b;
            --bg-primary: #ffffff;
            --bg-secondary: #f8fafc;
            --border-color: #e2e8f0;
        }

        * {
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background: #f8fafc;
            color: var(--text-primary);
            line-height: 1.6;
            margin: 0;
            padding: 0;
            min-height: 100vh;
        }

        .container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 2rem;
        }

        .header {
            background: var(--bg-primary);
            border-radius: 20px;
            padding: 2rem;
            margin-bottom: 2rem;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.1);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.2);
        }

        .back-button {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.75rem 1.5rem;
            background: #000000;
            color: white;
            border-radius: 12px;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.2);
        }

        .back-button:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(59, 130, 246, 0.4);
            color: white;
        }

        .metrics-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }

        .metric-card {
            background: var(--bg-primary);
            border-radius: 16px;
            padding: 1.5rem;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
            border: 1px solid var(--border-color);
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            position: relative;
            overflow: hidden;
        }

        .metric-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, var(--primary-color), #1d4ed8);
            transform: scaleX(0);
            transition: transform 0.3s ease;
        }

        .metric-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 12px 40px rgba(0, 0, 0, 0.15);
        }

        .metric-card:hover::before {
            transform: scaleX(1);
        }

        .metric-title {
            color: var(--text-secondary);
            font-size: 0.875rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            margin-bottom: 0.75rem;
        }

        .metric-value {
            color: var(--text-primary);
            font-size: 2rem;
            font-weight: 800;
            line-height: 1.2;
            margin-bottom: 0.5rem;
        }

        .metric-subtitle {
            font-size: 0.875rem;
            color: var(--text-secondary);
            margin-top: 0.5rem;
        }

        .profit-indicator {
            display: inline-flex;
            align-items: center;
            gap: 0.25rem;
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 700;
            margin-left: 0.5rem;
        }

        .profit-indicator.positive {
            background: linear-gradient(135deg, #dcfce7, #bbf7d0);
            color: #166534;
        }

        .profit-indicator.negative {
            background: linear-gradient(135deg, #fee2e2, #fecaca);
            color: #991b1b;
        }

        .charts-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(500px, 1fr));
            gap: 2rem;
            margin-bottom: 2rem;
        }

        .chart-container {
            background: var(--bg-primary);
            border-radius: 16px;
            padding: 2rem;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
            border: 1px solid var(--border-color);
        }

        .chart-title {
            font-size: 1.25rem;
            font-weight: 700;
            color: var(--text-primary);
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .table-section {
            background: var(--bg-primary);
            border-radius: 16px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
            border: 1px solid var(--border-color);
            overflow: hidden;
        }

        .table-header {
            padding: 2rem;
            border-bottom: 1px solid var(--border-color);
            background: var(--bg-secondary);
        }

        .table-title {
            font-size: 1.25rem;
            font-weight: 700;
            color: var(--text-primary);
            margin-bottom: 1rem;
        }

        .controls-row {
            display: flex;
            flex-wrap: wrap;
            gap: 1rem;
            align-items: center;
            justify-content: space-between;
        }

        .search-container {
            position: relative;
            flex: 1;
            max-width: 400px;
        }

        .search-input {
            width: 100%;
            padding: 0.75rem 1rem 0.75rem 3rem;
            border: 2px solid var(--border-color);
            border-radius: 12px;
            font-size: 0.875rem;
            transition: all 0.3s ease;
            background: var(--bg-primary);
        }

        .search-input:focus {
            outline: none;
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
        }

        .search-icon {
            position: absolute;
            left: 1rem;
            top: 50%;
            transform: translateY(-50%);
            color: var(--text-secondary);
        }

        .date-range-filter {
            display: flex;
            gap: 0.5rem;
            align-items: center;
        }

        .date-input {
            padding: 0.75rem;
            border: 2px solid var(--border-color);
            border-radius: 12px;
            font-size: 0.875rem;
            transition: all 0.3s ease;
        }

        .date-input:focus {
            outline: none;
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
        }

        .filter-buttons {
            display: flex;
            gap: 0.5rem;
            flex-wrap: wrap;
        }

        .filter-button {
            padding: 0.75rem 1.5rem;
            border-radius: 12px;
            font-size: 0.875rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            background: var(--bg-secondary);
            color: var(--text-secondary);
            border: 2px solid var(--border-color);
        }

        .filter-button:hover {
            background: var(--primary-color);
            color: white;
            border-color: var(--primary-color);
            transform: translateY(-1px);
        }

        .filter-button.active {
            background: var(--primary-color);
            color: white;
            border-color: var(--primary-color);
            box-shadow: 0 4px 15px rgba(59, 130, 246, 0.3);
        }

        .table-container {
            overflow-x: auto;
            max-height: 70vh;
            overflow-y: auto;
        }

        table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0;
        }

        th {
            background: var(--bg-secondary);
            padding: 1.25rem 1rem;
            font-weight: 700;
            font-size: 0.75rem;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: var(--text-secondary);
            border-bottom: 2px solid var(--border-color);
            position: sticky;
            top: 0;
            z-index: 10;
        }

        td {
            padding: 1.25rem 1rem;
            font-size: 0.875rem;
            color: var(--text-primary);
            border-bottom: 1px solid var(--border-color);
            transition: background-color 0.2s ease;
        }

        tbody tr {
            transition: all 0.2s ease;
        }

        tbody tr:hover {
            background: var(--bg-secondary);
            transform: scale(1.01);
        }

        .summary-row {
            background: linear-gradient(135deg, var(--bg-secondary), #f1f5f9);
            font-weight: 700;
            border-top: 2px solid var(--border-color);
        }

        .profit-positive {
            color: var(--success-color);
            font-weight: 700;
        }

        .profit-negative {
            color: var(--danger-color);
            font-weight: 700;
        }

        .loading-overlay {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            display: flex;
            align-items: center;
            justify-content: center;
            z-index: 1000;
            opacity: 0;
            visibility: hidden;
            transition: all 0.3s ease;
        }

        .loading-overlay.active {
            opacity: 1;
            visibility: visible;
        }

        .loading-spinner {
            width: 50px;
            height: 50px;
            border: 4px solid var(--border-color);
            border-top-color: var(--primary-color);
            border-radius: 50%;
            animation: spin 1s linear infinite;
        }

        @keyframes spin {
            to { transform: rotate(360deg); }
        }

        .no-results {
            text-align: center;
            padding: 3rem;
            color: var(--text-secondary);
        }

        .no-results i {
            font-size: 3rem;
            margin-bottom: 1rem;
            opacity: 0.5;
        }

        .chart-legend {
            display: flex;
            gap: 1rem;
            margin-top: 1rem;
            flex-wrap: wrap;
            justify-content: center;
        }

        .legend-item {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            font-size: 0.875rem;
            color: var(--text-secondary);
            padding: 0.5rem 1rem;
            background: var(--bg-secondary);
            border-radius: 8px;
        }

        .legend-color {
            width: 12px;
            height: 12px;
            border-radius: 3px;
        }

        .fade-in {
            animation: fadeIn 0.6s ease-out;
        }

        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .slide-in {
            animation: slideIn 0.4s ease-out;
        }

        @keyframes slideIn {
            from {
                opacity: 0;
                transform: translateX(-20px);
            }
            to {
                opacity: 1;
                transform: translateX(0);
            }
        }

        .pulse {
            animation: pulse 2s infinite;
        }

        @keyframes pulse {
            0%, 100% {
                opacity: 1;
            }
            50% {
                opacity: 0.7;
            }
        }

        @media (max-width: 768px) {
            .container {
                padding: 1rem;
            }
            
            .metrics-grid {
                grid-template-columns: 1fr;
            }
            
            .charts-grid {
                grid-template-columns: 1fr;
            }
            
            .controls-row {
                flex-direction: column;
                align-items: stretch;
            }
            
            .search-container {
                max-width: none;
            }
        }

        @media print {
            .no-print {
                display: none !important;
            }
            .metric-card {
                break-inside: avoid;
            }
        }

        /* Scroll to Top Button */
        .scroll-to-top {
            position: fixed;
            bottom: 30px;
            right: 30px;
            width: 50px;
            height: 50px;
            background: #000000;
            color: white;
            border: none;
            border-radius: 50%;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.25rem;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.3);
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            opacity: 0;
            visibility: hidden;
            z-index: 1000;
        }

        .scroll-to-top:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.4);
            background: #1a1a1a;
        }

        .scroll-to-top.show {
            opacity: 1;
            visibility: visible;
        }

        @media (max-width: 768px) {
            .scroll-to-top {
                bottom: 20px;
                right: 20px;
                width: 45px;
                height: 45px;
                font-size: 1.1rem;
            }
        }

        /* Pagination Styles */
        .pagination-container {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 1.5rem 2rem;
            background: var(--bg-secondary);
            border-top: 1px solid var(--border-color);
        }

        .pagination-info {
            color: var(--text-secondary);
            font-size: 0.875rem;
            font-weight: 500;
        }

        .pagination-controls {
            display: flex;
            gap: 0.5rem;
            align-items: center;
        }

        .pagination-btn {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 40px;
            height: 40px;
            border-radius: 8px;
            background: var(--bg-primary);
            color: var(--text-secondary);
            text-decoration: none;
            font-weight: 600;
            font-size: 0.875rem;
            border: 2px solid var(--border-color);
            transition: all 0.3s ease;
        }

        .pagination-btn:hover {
            background: var(--primary-color);
            color: white;
            border-color: var(--primary-color);
            transform: translateY(-1px);
        }

        .pagination-btn.active {
            background: var(--primary-color);
            color: white;
            border-color: var(--primary-color);
            box-shadow: 0 4px 15px rgba(59, 130, 246, 0.3);
        }

        @media (max-width: 768px) {
            .pagination-container {
                flex-direction: column;
                gap: 1rem;
                padding: 1rem;
            }
            
            .pagination-controls {
                flex-wrap: wrap;
                justify-content: center;
            }
            
            .pagination-btn {
                width: 35px;
                height: 35px;
                font-size: 0.75rem;
            }
        }
    </style>
</head>
<body>
    <div class="loading-overlay">
        <div class="loading-spinner"></div>
    </div>
    
    <!-- Scroll to Top Button -->
    <button class="scroll-to-top" id="scrollToTop" title="Scroll to top">
        <i class="ri-arrow-up-line"></i>
    </button>

    <header class="bg-gradient-to-r from-[#1a1a1a] to-[#2d2d2d] shadow-lg border-b border-white/10 sticky top-0 z-20 backdrop-blur-sm no-print">
      <div class="flex justify-between items-center px-4 sm:px-6 lg:px-8 py-4 sm:py-6">
        <div class="flex items-center space-x-4 lg:space-x-6">
          <img src="images/iCenter.png" alt="Logo" class="h-12 lg:h-20 w-auto border-2 border-white rounded-lg shadow-lg" />
          <div class="text-xs lg:text-sm text-white flex flex-col space-y-1">
            <span class="font-semibold text-sm lg:text-lg" id="currentDate"></span>
            <div class="text-white/80 text-xs lg:text-sm">
              <i class="ri-time-line mr-1 lg:mr-2"></i>
              <span id="currentTime"></span>
            </div>
          </div>
        </div>
        <div class="flex-1 text-center">
          <h1 class="text-xl sm:text-2xl lg:text-3xl font-bold text-white">SALES</h1>
        </div>
        <div class="w-24"></div> <!-- Spacer to balance the header -->
      </div>
    </header>
    
    <div class="container">
      <!-- Header Section -->
      <a href="admin.php" class="back-button mb-6 no-print">
        <i class="ri-arrow-left-line"></i>Back to Dashboard
      </a>
        <!-- Enhanced Metrics Dashboard -->
        <div class="metrics-grid">
            <div class="metric-card slide-in" style="animation-delay: 0.1s;">
                <h3 class="metric-title">
                    <i class="ri-money-dollar-circle-line"></i>
                    Total Revenue
                </h3>
                <p class="metric-value">₱<?php echo number_format($totalRevenue, 2); ?></p>
                <p class="metric-subtitle">All-time sales revenue</p>
            </div>
            
            <div class="metric-card slide-in" id="totalOrdersCard" style="animation-delay: 0.2s; cursor: pointer;" tabindex="0" role="button" aria-label="View sold items">
                <h3 class="metric-title">
                    <i class="ri-shopping-cart-line"></i>
                    Total Orders
                </h3>
                <p class="metric-value"><?php echo number_format($totalOrders); ?></p>
                <p class="metric-subtitle">Completed transactions</p>
            </div>
            
            <div class="metric-card slide-in" style="animation-delay: 0.3s;">
                <h3 class="metric-title">
                    <i class="ri-bar-chart-line"></i>
                    Average Order Value
                </h3>
                <p class="metric-value">₱<?php echo number_format($avgOrderValue, 2); ?></p>
                <p class="metric-subtitle">Per transaction average</p>
            </div>
            
            <div class="metric-card slide-in" style="animation-delay: 0.4s;">
                <h3 class="metric-title">
                    <i class="ri-trending-up-line"></i>
                    Total Gross Profit
                </h3>
                <p class="metric-value">
                    ₱<?php echo number_format($totalGrossProfit, 2); ?>
                    <span class="profit-indicator <?php echo $totalGrossProfit >= 0 ? 'positive' : 'negative'; ?>">
                        <i class="ri-<?php echo $totalGrossProfit >= 0 ? 'arrow-up' : 'arrow-down'; ?>-line"></i>
                        <?php echo $totalRevenue > 0 ? number_format(($totalGrossProfit / $totalRevenue) * 100, 1) : '0'; ?>%
                    </span>
                </p>
                <p class="metric-subtitle">Before expenses</p>
            </div>
            
            <div class="metric-card slide-in" style="animation-delay: 0.5s;">
                <h3 class="metric-title">
                    <i class="ri-profit-line"></i>
                    Total Net Profit
                </h3>
                <p class="metric-value">
                    ₱<?php echo number_format($totalNetProfit, 2); ?>
                    <span class="profit-indicator <?php echo $totalNetProfit >= 0 ? 'positive' : 'negative'; ?>">
                        <i class="ri-<?php echo $totalNetProfit >= 0 ? 'arrow-up' : 'arrow-down'; ?>-line"></i>
                        <?php echo $totalRevenue > 0 ? number_format(($totalNetProfit / $totalRevenue) * 100, 1) : '0'; ?>%
                    </span>
                </p>
                <p class="metric-subtitle">After expenses</p>
            </div>
            
            <div class="metric-card slide-in" style="animation-delay: 0.6s;">
                <h3 class="metric-title">
                    <i class="ri-percent-line"></i>
                    Profit Margin
                </h3>
                <p class="metric-value"><?php echo $totalRevenue > 0 ? number_format(($totalGrossProfit / $totalRevenue) * 100, 2) : '0.00'; ?>%</p>
                <p class="metric-subtitle">Revenue to profit ratio</p>
            </div>
        </div>

        

        <!-- Enhanced Sales Table -->
        <div class="table-section fade-in" style="animation-delay: 0.9s;">
            <div class="table-header">
                <h3 class="table-title">
                    <i class="ri-file-list-line"></i>
                    Sales History
                </h3>
                
                <div class="controls-row">
                    <div class="search-container">
                        <i class="ri-search-line search-icon"></i>
                        <input type="text" id="searchInput" placeholder="Search products, brands, or dates..." class="search-input" />
                    </div>
                    
                    <div class="date-range-filter">
                        <input type="date" id="startDate" class="date-input" placeholder="Start Date">
                        <span style="color: var(--text-secondary);">to</span>
                        <input type="date" id="endDate" class="date-input" placeholder="End Date">
                    </div>
                </div>
                
                <div class="filter-buttons">
                    <button class="filter-button active" data-filter="all">
                        <i class="ri-list-check"></i> All Sales
                    </button>
                    <button class="filter-button" data-filter="profitable">
                        <i class="ri-trending-up-line"></i> Profitable
                    </button>
                    <button class="filter-button" data-filter="loss">
                        <i class="ri-trending-down-line"></i> Loss
                    </button>
                    <button class="filter-button" data-filter="recent">
                        <i class="ri-time-line"></i> Last 7 Days
                    </button>
                    <button id="exportCsvBtn" class="filter-button" data-filter="export">
                        <i class="ri-file-excel-2-line"></i> Export to CSV
                    </button>
                </div>
            </div>
            
            <div class="table-container">
                <table id="salesTable">
                    <thead>
                        <tr>
                            <th>Sales ID</th>
                            <th>Stock ID</th>
                            <th>Date of Sale</th>
                            <th>Product</th>
                            <th>Quantity</th>
                            <th>Selling Price</th>
                            <th>Purchase Price</th>
                            <th class="text-center">Stock Revenue<br><small class="font-normal text-gray-500">(Qty × Selling Price)</small></th>
                            <th class="text-center">Gross Profit<br><small class="font-normal text-gray-500">(Revenue - (Qty × Purchase Price))</small></th>
                            <th class="text-center">Net Profit<br><small class="font-normal text-gray-500">(Gross Profit - Expenses)</small></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($recentSales)): ?>
                            <tr>
                                <td colspan="10" class="no-results">
                                    <i class="ri-inbox-line"></i>
                                    <p>No sales data available</p>
                                    <?php if (isset($e)): ?>
                                        <p style="color: var(--danger-color); margin-top: 0.5rem;">Error: <?php echo htmlspecialchars($e->getMessage()); ?></p>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php 
                            $totalQuantity = 0;
                            $totalRevenue = 0;
                            $totalGrossProfit = 0;
                            $totalExpenses = 0;
                            $totalNetProfit = 0;
                            
                            foreach ($recentSales as $index => $sale): 
                                $totalQuantity += $sale['quantity_sold'];
                                $totalRevenue += $sale['calculated_stock_revenue']; // Sum the explicitly calculated revenue
                                $totalGrossProfit += $sale['calculated_gross_profit'];
                                $totalExpenses += $sale['expenses'] ?? 0;
                                $totalNetProfit += $sale['calculated_net_profit'];
                            endforeach;
                            ?>
                            <!-- Summary Row -->
                            <tr class="summary-row" style="text-align: center;">
                                <td colspan="4" style="text-align: left;"><strong>Total</strong></td>
                                <td><strong><?php echo number_format($totalQuantity); ?></strong></td>
                                <td>-</td>
                                <td>-</td>
                                <td><strong>₱<?php echo number_format($totalRevenue, 2); ?></strong></td>
                                <td class="<?php echo $totalGrossProfit >= 0 ? 'profit-positive' : 'profit-negative'; ?>">
                                    <strong><?php echo $totalGrossProfit >= 0 ? '+' : ''; ?>₱<?php echo number_format($totalGrossProfit, 2); ?></strong>
                                </td>
                                <td class="<?php echo $totalNetProfit >= 0 ? 'profit-positive' : 'profit-negative'; ?>">
                                    <strong><?php echo $totalNetProfit >= 0 ? '+' : ''; ?>₱<?php echo number_format($totalNetProfit, 2); ?></strong>
                                </td>
                            </tr>
                            <?php foreach ($recentSales as $index => $sale): ?>
                                <tr data-sales-id="<?php echo htmlspecialchars($sale['sales_id']); ?>" style="animation-delay: <?php echo $index * 0.05; ?>s;">
                                    <td class="font-medium">#<?php echo htmlspecialchars($sale['sales_id']); ?></td>
                                    <td>#<?php echo htmlspecialchars($sale['stock_id'] ?? 'N/A'); ?></td>
                                    <td><?php echo date('M d, Y H:i', strtotime($sale['date_of_sale'])); ?></td>
                                    <td>
                                        <div style="font-weight: 600;"><?php echo htmlspecialchars($sale['product_name'] ?? 'N/A'); ?></div>
                                        <div style="color: var(--text-secondary); font-size: 0.75rem;">
                                            <?php echo htmlspecialchars($sale['brand'] ?? 'N/A'); ?> 
                                            <?php echo htmlspecialchars($sale['model'] ?? ''); ?>
                                        </div>
                                    </td>
                                    <td><?php echo htmlspecialchars($sale['quantity_sold']); ?></td>
                                    <td>₱<?php echo number_format($sale['product_selling_price'] ?? $sale['selling_price'], 2); ?></td>
                                    <td>₱<?php echo number_format($sale['product_purchase_price'] ?? $sale['purchase_price'], 2); ?></td>
                                    <td class="text-center">₱<?php echo number_format($sale['calculated_stock_revenue'], 2); ?></td>
                                    <td class="text-center <?php echo $sale['calculated_gross_profit'] > 0 ? 'profit-positive' : 'profit-negative'; ?>">
                                        <?php echo $sale['calculated_gross_profit'] > 0 ? '+' : ''; ?>₱<?php echo number_format($sale['calculated_gross_profit'], 2); ?>
                                    </td>
                                    <td class="text-center <?php echo $sale['calculated_net_profit'] > 0 ? 'profit-positive' : 'profit-negative'; ?>">
                                        <?php echo $sale['calculated_net_profit'] > 0 ? '+' : ''; ?>₱<?php echo number_format($sale['calculated_net_profit'], 2); ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            <div class="pagination-container" id="paginationContainer">
                <div class="pagination-info">
                    Showing <?php echo $offset + 1; ?> to <?php echo min($offset + $recordsPerPage, $totalRecords); ?> of <?php echo $totalRecords; ?> records
                </div>
                <div class="pagination-controls">
                    <?php if ($page > 1): ?>
                        <a href="?page=1" class="pagination-btn">
                            <i class="ri-double-left-line"></i>
                        </a>
                        <a href="?page=<?php echo $page - 1; ?>" class="pagination-btn">
                            <i class="ri-arrow-left-line"></i>
                        </a>
                    <?php endif; ?>
                    
                    <?php
                    $startPage = max(1, $page - 2);
                    $endPage = min($totalPages, $page + 2);
                    
                    for ($i = $startPage; $i <= $endPage; $i++):
                    ?>
                        <a href="?page=<?php echo $i; ?>" class="pagination-btn <?php echo $i == $page ? 'active' : ''; ?>">
                            <?php echo $i; ?>
                        </a>
                    <?php endfor; ?>
                    
                    <?php if ($page < $totalPages): ?>
                        <a href="?page=<?php echo $page + 1; ?>" class="pagination-btn">
                            <i class="ri-arrow-right-line"></i>
                        </a>
                        <a href="?page=<?php echo $totalPages; ?>" class="pagination-btn">
                            <i class="ri-double-right-line"></i>
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Sold Items Modal -->
    <div id="soldItemsModal" class="loading-overlay" style="background: rgba(0,0,0,0.4); align-items: flex-start; padding-top: 5vh;">
        <div class="chart-container" style="max-width: 1000px; width: 92%; margin: 0 auto; background: var(--bg-primary); position: relative;">
            <button id="closeSoldItemsModal" class="pagination-btn" style="position:absolute; top:12px; right:12px; width:auto; padding:0 10px;">
                <i class="ri-close-line"></i>
            </button>
            <h3 class="chart-title" style="margin-top: 0.25rem;">
                <i class="ri-shopping-bag-3-line"></i>
                Sold Items
                <span id="soldItemsCount" style="color: var(--text-secondary); font-weight: 600; margin-left: 6px;"></span>
            </h3>
            <div id="soldItemsGrid" class="table-container" style="max-height: 65vh;">
                <div style="display:grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 1rem; padding: 0.5rem 0.5rem 1.5rem 0.5rem;">
                    <!-- Items will be injected here -->
                </div>
            </div>
        </div>
    </div>

    <!-- Generic Info/Alert Modal -->
    <div id="infoModal" class="fixed inset-0 bg-black bg-opacity-60 backdrop-blur-sm flex items-center justify-center hidden z-[9999] transition-opacity duration-300">
        <div class="bg-white rounded-2xl shadow-2xl p-8 max-w-md w-full mx-4 text-center transform transition-all duration-300 scale-95 opacity-0" id="infoModalContent">
            <div class="mx-auto flex items-center justify-center h-16 w-16 rounded-full bg-blue-100 mb-5">
                <i class="ri-information-line text-blue-600 text-3xl"></i>
            </div>
            <h3 id="infoModalTitle" class="text-2xl font-bold mb-4 text-gray-800">Notice</h3>
            <p id="infoModalMessage" class="mb-8 text-gray-600">Default message.</p>
            <button id="closeInfoModal" class="w-full px-6 py-3 bg-blue-600 text-white rounded-xl hover:bg-blue-700 transition-all duration-300 font-semibold shadow-lg hover:shadow-xl focus:outline-none focus:ring-2 focus:ring-blue-400">
                OK
            </button>
        </div>
    </div>


    <script>
        document.addEventListener("DOMContentLoaded", function () {
            // Time and Date update function for header
            function updateTime() {
                const now = new Date();
                const timeString = now.toLocaleTimeString('en-US', { 
                  hour12: true, 
                  hour: '2-digit', 
                  minute: '2-digit', 
                  second: '2-digit' 
                });
                const timeElement = document.getElementById('currentTime');
                if (timeElement) timeElement.textContent = timeString;
                
                const dateString = now.toLocaleDateString('en-US', { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' });
                const dateElement = document.getElementById('currentDate');
                if (dateElement) dateElement.textContent = dateString;
            }

            // Update time and date every second
            setInterval(updateTime, 1000);
            updateTime(); // Initial call

            // Export to CSV functionality
            const exportCsvBtn = document.getElementById('exportCsvBtn');
            if (exportCsvBtn) {
                exportCsvBtn.addEventListener('click', () => {
                    // Use current filters to generate the CSV link
                    const params = new URLSearchParams(window.location.search);
                    params.set('export', 'csv'); // Add an export flag
                    window.location.href = `export_sales.php?${params.toString()}`;
                });
            }

            // --- Server-side Filtering Logic ---
            const loadingOverlay = document.querySelector('.loading-overlay');
            const searchInput = document.getElementById('searchInput');
            const salesTableBody = document.querySelector('#salesTable tbody');
            const filterButtons = document.querySelectorAll('.filter-button');
            const startDate = document.getElementById('startDate');
            const endDate = document.getElementById('endDate');
            const paginationContainer = document.getElementById('paginationContainer');
            let debounceTimeout;

            function fetchSalesData(page = 1) {
                loadingOverlay.classList.add('active');
                const params = new URLSearchParams({
                    search: searchInput.value,
                    startDate: startDate.value,
                    endDate: endDate.value,
                    filter: document.querySelector('.filter-button.active')?.dataset.filter || 'all',
                    page: page
                });

                // Update URL without reloading
                const newUrl = `${window.location.pathname}?${params.toString()}`;
                history.pushState({ path: newUrl }, '', newUrl);

                fetch(`${window.location.pathname}?${params.toString()}`, {
                    headers: { 'X-Requested-With': 'XMLHttpRequest' }
                })
                .then(response => response.json())
                .then(data => {
                    salesTableBody.innerHTML = data.html;
                    updatePagination(data.totalPages, data.currentPage, data.totalRecords);
                })
                .catch(error => {
                    console.error('Error fetching sales data:', error);
                    salesTableBody.innerHTML = '<tr><td colspan="10" class="no-results"><p>Error loading data.</p></td></tr>';
                })
                .finally(() => {
                    loadingOverlay.classList.remove('active');
                });
            }

            function updatePagination(totalPages, currentPage, totalRecords) {
                const paginationInfo = paginationContainer.querySelector('.pagination-info');
                const paginationControls = paginationContainer.querySelector('.pagination-controls');
                
                if (totalRecords > 0) {
                    const startRecord = (currentPage - 1) * <?= $recordsPerPage ?> + 1;
                    const endRecord = Math.min(currentPage * <?= $recordsPerPage ?>, totalRecords);
                    paginationInfo.textContent = `Showing ${startRecord} to ${endRecord} of ${totalRecords} records`;
                } else {
                    paginationInfo.textContent = 'No records found';
                }

                let controlsHtml = '';
                if (totalPages > 1) {
                    // Previous buttons
                    if (currentPage > 1) {
                        controlsHtml += `<a href="#" data-page="1" class="pagination-btn"><i class="ri-double-left-line"></i></a>`;
                        controlsHtml += `<a href="#" data-page="${currentPage - 1}" class="pagination-btn"><i class="ri-arrow-left-line"></i></a>`;
                    }

                    // Page numbers
                    const startPage = Math.max(1, currentPage - 2);
                    const endPage = Math.min(totalPages, currentPage + 2);
                    for (let i = startPage; i <= endPage; i++) {
                        controlsHtml += `<a href="#" data-page="${i}" class="pagination-btn ${i === currentPage ? 'active' : ''}">${i}</a>`;
                    }

                    // Next buttons
                    if (currentPage < totalPages) {
                        controlsHtml += `<a href="#" data-page="${currentPage + 1}" class="pagination-btn"><i class="ri-arrow-right-line"></i></a>`;
                        controlsHtml += `<a href="#" data-page="${totalPages}" class="pagination-btn"><i class="ri-double-right-line"></i></a>`;
                    }
                }
                paginationControls.innerHTML = controlsHtml;
            }

            function handleFilterChange() {
                clearTimeout(debounceTimeout);
                debounceTimeout = setTimeout(() => fetchSalesData(1), 300);
            }
            
            // Event listeners for filters
            filterButtons.forEach(button => {
                button.addEventListener('click', () => {
                    if (button.id === 'exportCsvBtn') return; // Skip export button
                    filterButtons.forEach(btn => btn.classList.remove('active'));
                    button.classList.add('active');
                    handleFilterChange();
                });
            });
            
            [searchInput, startDate, endDate].forEach(element => {
                element?.addEventListener('input', handleFilterChange);
            });

            paginationContainer.addEventListener('click', (e) => {
                e.preventDefault();
                const target = e.target.closest('.pagination-btn');
                if (target && target.dataset.page) {
                    fetchSalesData(parseInt(target.dataset.page));
                }
            });

            // Hide loading overlay after everything is loaded
            setTimeout(() => {
                loadingOverlay.classList.remove('active');
            }, 800);

            // Scroll to Top functionality
            const scrollToTopBtn = document.getElementById('scrollToTop');
            
            // Show/hide scroll to top button based on scroll position
            window.addEventListener('scroll', () => {
                if (window.pageYOffset > 300) {
                    scrollToTopBtn.classList.add('show');
                } else {
                    scrollToTopBtn.classList.remove('show');
                }
            });
            
            // Smooth scroll to top when button is clicked
            scrollToTopBtn.addEventListener('click', () => {
                window.scrollTo({
                    top: 0,
                    behavior: 'smooth'
                });
            });

            // Embed recent sales data for modal
            let allSalesDataForModal = [];
            try {
                allSalesDataForModal = <?php echo json_encode($salesForJsModal, JSON_THROW_ON_ERROR); ?>;
            } catch (e) {
                console.error("Error parsing sales data:", e);
            }


            // Render sold items into modal grid
            function renderSoldItems(items) {
                const gridWrapper = document.querySelector('#soldItemsGrid > div');
                gridWrapper.innerHTML = '';
                const countEl = document.getElementById('soldItemsCount');
                if (countEl) {
                    countEl.textContent = items && items.length ? `(${items.length})` : '';
                }

                if (!items || items.length === 0) {
                    const empty = document.createElement('div');
                    empty.className = 'no-results';
                    empty.style.gridColumn = '1 / -1';
                    empty.innerHTML = '<i class="ri-inbox-line"></i><p>No sold items available</p>';
                    gridWrapper.appendChild(empty);
                    return;
                }

                items.forEach(item => {
                    const card = document.createElement('div');
                    card.className = 'metric-card flex items-start gap-4 p-4';
                    card.setAttribute('data-sales-id', item.sales_id);

                    // Image on the left
                    const imgContainer = document.createElement('div');
                    imgContainer.className = 'w-24 h-24 flex-shrink-0 bg-gray-100 rounded-lg overflow-hidden';
                    const img = document.createElement('img');
                    img.src = item.image_url || 'product_images/default.png';
                    img.alt = item.product_name || 'Product';
                    img.className = 'w-full h-full object-cover';
                    img.onerror = function() { this.src = 'product_images/default.png'; };
                    imgContainer.appendChild(img);

                    // Details on the right
                    const detailsContainer = document.createElement('div');
                    detailsContainer.className = 'flex-1';

                    const title = document.createElement('div');
                    title.className = 'font-bold text-base mb-1';
                    title.textContent = item.product_name || 'N/A';

                    const sub = document.createElement('div');
                    sub.className = 'text-sm text-gray-500 mb-2';
                    sub.textContent = [item.brand || '', item.model || ''].filter(Boolean).join(' ');

                    const metaGrid = document.createElement('div');
                    metaGrid.className = 'grid grid-cols-2 gap-2 text-xs mt-3';

                    const profitValue = Number(item.gross_profit || 0);
                    const profitClass = profitValue >= 0 ? 'text-green-600' : 'text-red-600';

                    metaGrid.innerHTML = `
                        <div><strong class="text-gray-600">Qty:</strong> ${item.quantity_sold || 0}</div>
                        <div><strong class="text-gray-600">Price:</strong> ₱${Number(item.selling_price||0).toLocaleString()}</div>
                        <div class="${profitClass}"><strong class="text-gray-600">Profit:</strong> ₱${profitValue.toLocaleString()}</div>
                        <div><strong class="text-gray-600">Date:</strong> ${new Date(item.date_of_sale).toLocaleDateString()}</div>
                    `;

                    const goToSaleBtn = document.createElement('button');
                    goToSaleBtn.className = 'mt-3 text-xs bg-gray-800 text-white px-3 py-1 rounded-md hover:bg-black transition-all';
                    goToSaleBtn.innerHTML = '<i class="ri-share-forward-line mr-1"></i> Go to Sale';
                    goToSaleBtn.onclick = () => {
                        const saleRow = document.querySelector(`tr[data-sales-id="${item.sales_id}"]`);
                        if (saleRow) {
                            closeModal();
                            saleRow.scrollIntoView({ behavior: 'smooth', block: 'center' });
                            saleRow.style.transition = 'background-color 0.5s';
                            saleRow.style.backgroundColor = 'rgba(59, 130, 246, 0.15)';
                            setTimeout(() => { saleRow.style.backgroundColor = ''; }, 2000);
                        } else {
                            showInfoModal('Sale Not Found', 'The selected sale is not on the current page. Please use the pagination to navigate to the correct page to view it.');
                        }
                    };

                    detailsContainer.appendChild(title);
                    detailsContainer.appendChild(sub);
                    detailsContainer.appendChild(metaGrid);
                    detailsContainer.appendChild(goToSaleBtn);

                    card.appendChild(imgContainer);
                    card.appendChild(detailsContainer);
                    gridWrapper.appendChild(card);
                });
            }

            // Modal open/close handlers
            const totalOrdersCard = document.getElementById('totalOrdersCard');
            const soldItemsModal = document.getElementById('soldItemsModal');
            const closeSoldItemsModal = document.getElementById('closeSoldItemsModal');

            function openSoldItemsModal() {
                // Ensure data is ready before rendering
                if (allSalesDataForModal && allSalesDataForModal.length > 0) {
                    renderSoldItems(allSalesDataForModal);
                }
                soldItemsModal.classList.add('active');
            }

            function closeModal() {
                soldItemsModal.classList.remove('active');
            }

            if (totalOrdersCard) {
                totalOrdersCard.addEventListener('click', openSoldItemsModal);
                totalOrdersCard.addEventListener('keydown', (e) => {
                    if (e.key === 'Enter' || e.key === ' ') {
                        e.preventDefault();
                        openSoldItemsModal();
                    }
                });
            }

            if (closeSoldItemsModal) {
                closeSoldItemsModal.addEventListener('click', closeModal);
            }

            // Close when clicking outside the modal card
            soldItemsModal.addEventListener('click', (e) => {
                const container = soldItemsModal.querySelector('.chart-container');
                if (!container.contains(e.target)) {
                    closeModal();
                }
            });

            // --- Generic Info Modal Logic ---
            const infoModal = document.getElementById('infoModal');
            const infoModalContent = document.getElementById('infoModalContent');
            const infoModalTitle = document.getElementById('infoModalTitle');
            const infoModalMessage = document.getElementById('infoModalMessage');
            const closeInfoModalBtn = document.getElementById('closeInfoModal');

            function showInfoModal(title, message) {
                if (infoModalTitle) infoModalTitle.textContent = title;
                if (infoModalMessage) infoModalMessage.textContent = message;
                if (infoModal) {
                    infoModal.classList.remove('hidden');
                    setTimeout(() => {
                        infoModal.style.opacity = '1';
                        if(infoModalContent) infoModalContent.style.opacity = '1';
                        if(infoModalContent) infoModalContent.style.transform = 'scale(1)';
                    }, 10);
                }
            }

            function closeInfoModal() {
                if (infoModal) {
                    infoModal.style.opacity = '0';
                    if(infoModalContent) infoModalContent.style.opacity = '0';
                    if(infoModalContent) infoModalContent.style.transform = 'scale(0.95)';
                    setTimeout(() => infoModal.classList.add('hidden'), 300);
                }
            }

            if (closeInfoModalBtn) closeInfoModalBtn.addEventListener('click', closeInfoModal);
            if (infoModal) infoModal.addEventListener('click', (e) => { if (e.target === infoModal) closeInfoModal(); });

        });
    </script>
</body>
</html>