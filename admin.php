<?php 
session_start();
require_once 'db.php'; 

// Check if user is logged in
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true || !isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// --- Enhanced Session Security Check ---
// Verify that the current session ID matches the one stored in the database.
try {
    $stmt = $conn->prepare("SELECT current_session_id FROM users WHERE id = :user_id");
    $stmt->execute([':user_id' => $_SESSION['user_id']]);
    $user_session = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user_session || $user_session['current_session_id'] !== session_id()) {
        session_destroy(); // Destroy the potentially hijacked session
        header("Location: login.php?reason=session_mismatch");
        exit();
    }
} catch (PDOException $e) {
    error_log("Session validation failed: " . $e->getMessage());
    header("Location: login.php?reason=db_error");
    exit();
}

// Welcome message logic
$show_welcome_message = false;
if (isset($_SESSION['show_welcome_message']) && $_SESSION['show_welcome_message'] === true) {
    $show_welcome_message = true;
    // Unset the session variable so it doesn't show again on refresh
    unset($_SESSION['show_welcome_message']);
}

// Cache categories for 5 minutes to reduce database queries
$cache_file = 'cache/categories_cache.json';
$cache_duration = 300; // 5 minutes

function getCachedCategories($conn, $cache_file, $cache_duration) {
    try {
        if (file_exists($cache_file) && (time() - filemtime($cache_file)) < $cache_duration) {
            $content = file_get_contents($cache_file);
            if ($content !== false) {
                $cached_data = json_decode($content, true);
                if (is_array($cached_data) && isset($cached_data['categories'])) {
                    return $cached_data['categories'];
                }
            }
        }

        // Create cache directory if it doesn't exist
        if (!is_dir(dirname($cache_file))) {
            mkdir(dirname($cache_file), 0755, true);
        }

        $stmt = $conn->query("SELECT DISTINCT product FROM products ORDER BY product ASC");
        $categories = $stmt->fetchAll(PDO::FETCH_COLUMN);
        // Remove empty/null categories
        $categories = array_values(array_filter($categories, function($c) { return trim((string)$c) !== ''; }));
        
        // Cache the results
        if (is_writable(dirname($cache_file))) {
            $json_data = json_encode([
                'categories' => $categories,
                'timestamp' => time()
            ]);
            if ($json_data !== false) {
                if (file_put_contents($cache_file, $json_data) === false) {
                    error_log("Failed to write to cache file: {$cache_file}");
                }
            }
        }
        
        return $categories;
    } catch (PDOException $e) {
        // Log the error and return an empty array to prevent page failure
        error_log("getCachedCategories Error: " . $e->getMessage());
        return [];
    }
}

// Optimized query to get all data in one go
function getOptimizedData($conn, $search = '', $category = '', $limit = 12, $offset = 0) {    
    $whereClauses = ["(archived IS NULL OR archived = 0)"];
    $params = [];
    
    // Basic input validation
    $limit = max(1, (int)$limit);
    $offset = max(0, (int)$offset);
    $search = trim($search);
    $category = trim($category);

    if ($search !== '') {
        $whereClauses[] = "(model LIKE :search OR brand LIKE :search OR storage LIKE :search)";
        $params[':search'] = '%' . $search . '%';
    }
    
    if ($category !== '') {
        $whereClauses[] = "TRIM(LOWER(product)) = :category";
        $params[':category'] = strtolower($category);
    }
    
    $whereSQL = 'WHERE ' . implode(' AND ', $whereClauses);
    
    try {
        // Get total count and products in one optimized query
        $sql = "SELECT SQL_CALC_FOUND_ROWS * FROM products $whereSQL ORDER BY product_id ASC LIMIT :limit OFFSET :offset";
        $stmt = $conn->prepare($sql);
        
        foreach ($params as $key => $val) {
            $stmt->bindValue($key, $val, PDO::PARAM_STR);
        }
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        
        $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Get total count using FOUND_ROWS()
        $totalStmt = $conn->query("SELECT FOUND_ROWS()");
        $totalProducts = $totalStmt->fetchColumn();
        
        return ['products' => $products, 'total' => $totalProducts];
    } catch (PDOException $e) {
        error_log("getOptimizedData Error: " . $e->getMessage());
        // Return a default structure on error
        return ['products' => [], 'total' => 0];
    }
}

// Get counts of non-archived products per category (case-insensitive)
function getCategoryCounts($conn) {
    try {
        $stmt = $conn->query("SELECT TRIM(LOWER(product)) as product_key, COUNT(*) as cnt FROM products WHERE (archived IS NULL OR archived = 0) AND stock_quantity > 0 GROUP BY product_key");
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $counts = [];
        foreach ($rows as $row) {
            $key = isset($row['product_key']) ? trim((string)$row['product_key']) : '';
            if ($key !== '') {
                $counts[$key] = (int)$row['cnt'];
            }
        }
        return $counts;
    } catch (PDOException $e) {
        error_log("getCategoryCounts Error: " . $e->getMessage());
        return [];
    }
}

// Get cached categories
$categories = getCachedCategories($conn, $cache_file, $cache_duration);
?>
<!DOCTYPE html
<html lang="en">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Bislig iCenter - Admin Dashboard</title>
    <link rel="icon" type="image/png" href="images/iCenter.png">
    <link rel="shortcut icon" type="image/png" href="images/iCenter.png">
    <link rel="apple-touch-icon" href="images/iCenter.png">
    <script src="https://cdn.tailwindcss.com/3.4.16"></script>
    <script>
      tailwind.config = {
        theme: {
          extend: {
            colors: { primary: "#1a1a1a", secondary: "#404040" },
            borderRadius: {
              none: "0px",
              sm: "4px",
              DEFAULT: "8px",
              md: "12px",
              lg: "16px",
              xl: "20px",
              "2xl": "24px",
              "3xl": "32px",
              full: "9999px",
              button: "8px",
            },
          },
        },
      };
    </script>
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link
      href="https://fonts.googleapis.com/css2?family=Pacifico&display=swap"
      rel="stylesheet"
    />
    <link
      href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap"
      rel="stylesheet"
    />
    <link
      rel="stylesheet"
      href="https://cdnjs.cloudflare.com/ajax/libs/remixicon/4.6.0/remixicon.min.css"
    />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/echarts/5.5.0/echarts.min.js"></script>
    <style>
      :where([class^="ri-"])::before { content: "\f3c2"; }
      body {
        font-family: 'Inter', sans-serif;
        background: linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%);
        min-height: 100vh;
      }
      
      /* Enhanced Card Hover Effects */
      .card-hover:hover {
        transform: translateY(-8px);
        box-shadow: 0 20px 40px rgba(0, 0, 0, 0.1);
        transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
      }
      
      /* Enhanced Product Card */
      .product-card {
        min-height: 380px;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        background: linear-gradient(145deg, #ffffff, #f3f4f6);
        transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
        border-radius: 16px;
        overflow: hidden;
        position: relative;
        border: 1px solid #e5e7eb;
        box-shadow: 0 8px 16px rgba(0,0,0,0.05);
      }
      .product-card p,
      .product-card a {
        margin-bottom: 0.25rem;
      }
      
      /* Enhanced Sidebar */
      #sidebar {
        background: linear-gradient(180deg, #1a1a1a 0%, #2d2d2d 50%, #1a1a1a 100%);
        box-shadow: 12px 0 32px 0 rgba(0,0,0,0.18), 0 1.5px 0 0 rgba(255,255,255,0.08) inset;
        border-right: 2px solid rgba(255,255,255,0.12);
        transition: all 0.5s cubic-bezier(0.25, 0.46, 0.45, 0.94);
        backdrop-filter: blur(12px) saturate(1.2);
        -webkit-backdrop-filter: blur(12px) saturate(1.2);
        /* glassmorphism */
        background-color: rgba(26,26,26,0.85);
        transform: translateX(0);
        will-change: transform, width;
        position: relative;
        overflow: hidden;
      }
      #sidebar::after {
        content: '';
        position: absolute;
        inset: 0;
        pointer-events: none;
        box-shadow: 0 8px 32px 0 rgba(0,0,0,0.18);
        transition: all 0.5s cubic-bezier(0.25, 0.46, 0.45, 0.94);
      }
      #sidebar.collapsed {
        width: 80px;
        min-width: 80px;
        /* max-width: 80px; */ /* This is redundant with width */
        box-shadow: 8px 0 32px 0 rgba(0,0,0,0.18);
        background: linear-gradient(180deg, #1a1a1a 0%, #23232d 50%, #1a1a1a 100%);
        background-color: rgba(26,26,26,0.92);
        /* border-right: none; */ /* Keep border for consistency or remove if desired */
        transform: translateX(0);
        transition: all 0.5s cubic-bezier(0.25, 0.46, 0.45, 0.94);
      }
      
      /* Add sliding animation for sidebar */
      #sidebar.sliding {
        transition: all 0.5s cubic-bezier(0.25, 0.46, 0.45, 0.94);
      }
      
      /* Ensure main content slides smoothly */
      #mainContent {
        transition: all 0.5s cubic-bezier(0.25, 0.46, 0.45, 0.94);
        will-change: margin-left;
        background: linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%);
        min-height: 100vh;
        position: relative;
      }
      
      /* Prevent any gaps during transitions */
      #mainContent::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        background: linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%);
        z-index: -1;
        pointer-events: none;
        transition: all 0.5s cubic-bezier(0.25, 0.46, 0.45, 0.94);
      }
      
      /* Ensure perfect alignment between sidebar and main content */
      #sidebar, #mainContent {
        transform: translateZ(0);
        backface-visibility: hidden;
        perspective: 1000px;
      }
      
      /* Prevent white flash during sidebar transitions */
      #mainContent.sliding {
        transition: all 0.5s cubic-bezier(0.25, 0.46, 0.45, 0.94);
      }
      
      /* Smooth header transitions */
      header {
        transition: all 0.5s cubic-bezier(0.25, 0.46, 0.45, 0.94);
        will-change: transform;
      }
      
      /* Ensure smooth background transition */
      body {
        overflow-x: hidden;
      }
      #sidebar.collapsed::after {
        display: none;
      }
      #sidebar .nav-icon {
        box-shadow: 0 2px 8px rgba(0,0,0,0.10);
        transition: all 0.4s cubic-bezier(0.25, 0.46, 0.45, 0.94);
      }
      
      #sidebar a:hover .nav-icon {
        box-shadow: 0 4px 16px rgba(0,0,0,0.20), 0 0 20px rgba(255,255,255,0.1);
        transform: scale(1.05);
      }

      #sidebar.collapsed .nav-item {
        justify-content: center;
        padding: 1.2rem 0.5rem;
        min-height: 3.2rem;
        transition: all 0.5s cubic-bezier(0.25, 0.46, 0.45, 0.94);
        border: none;
        box-shadow: none;
        background: transparent;
      }
      #sidebar.collapsed .nav-icon {
        margin-right: 0;
        width: 2.5rem;
        height: 2.5rem;
        border: none;
        font-size: 1.5rem;
        display: flex;
        align-items: center;
        justify-content: center;
        background: rgba(255,255,255,0.07);
        border-radius: 12px;
        transition: all 0.4s cubic-bezier(0.25, 0.46, 0.45, 0.94);
        transform: scale(1);
      }
      
      /* Different colors for each icon in collapsed mode */
      #sidebar.collapsed .nav-item:nth-child(1) .nav-icon {
        background: rgba(59, 130, 246, 0.2);
        transition: all 0.4s cubic-bezier(0.25, 0.46, 0.45, 0.94);
      }
      #sidebar.collapsed .nav-item:nth-child(2) .nav-icon {
        background: rgba(34, 197, 94, 0.2);
        transition: all 0.4s cubic-bezier(0.25, 0.46, 0.45, 0.94);
      }
      #sidebar.collapsed .nav-item:nth-child(3) .nav-icon {
        background: rgba(245, 158, 11, 0.2);
        transition: all 0.4s cubic-bezier(0.25, 0.46, 0.45, 0.94);
      }
      #sidebar.collapsed .nav-item:nth-child(4) .nav-icon {
        background: rgba(168, 85, 247, 0.2);
        transition: all 0.4s cubic-bezier(0.25, 0.46, 0.45, 0.94);
      }

      #sidebar.collapsed .sidebar-text {
        opacity: 0;
        transform: translateX(-24px);
        pointer-events: none;
        transition: all 0.5s cubic-bezier(0.25, 0.46, 0.45, 0.94);
        width: 0;
        overflow: hidden;
        white-space: nowrap;
      }
      #sidebar.collapsed .nav-item,
      #sidebar.collapsed a {
        position: relative;
      }
      
      #sidebar.collapsed .nav-item:hover .nav-icon {
        box-shadow: 0 4px 16px rgba(0,0,0,0.20);
        background: rgba(255,255,255,0.15);
        transform: scale(1.1);
        transition: all 0.4s cubic-bezier(0.25, 0.46, 0.45, 0.94);
      }

      #sidebar a {
        border-radius: 16px;
        margin: 8px 0;
        position: relative;
        overflow: hidden;
        box-shadow: 0 1.5px 0 0 rgba(255,255,255,0.04) inset;
        transition: all 0.4s cubic-bezier(0.25, 0.46, 0.45, 0.94);
        white-space: nowrap;
      }
      
      #sidebar a:hover {
        background: rgba(255,255,255,0.08);
        box-shadow: 0 4px 12px rgba(0,0,0,0.15);
        transform: translateY(-2px);
        border: 1px solid rgba(255,255,255,0.2);
      }
      #sidebar.collapsed a {
        box-shadow: none;
        border: none;
      }


      #sidebar a.active {
        background: linear-gradient(135deg, rgba(79, 70, 229, 0.32), rgba(99, 102, 241, 0.22));
        color: #fff;
        box-shadow: 0 4px 18px rgba(99,102,241,0.18);
        transition: all 0.4s cubic-bezier(0.25, 0.46, 0.45, 0.94);
      }
      
      /* Enhanced Header */
      header {
        background: linear-gradient(135deg, #1a1a1a 0%, #2d2d2d 100%);
        box-shadow: 0 4px 20px rgba(0, 0, 0, 0.15);
        border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        backdrop-filter: blur(10px);
      }
      
      /* Enhanced Stats Cards */
      .bg-\[\#1a1a1a\] {
        background: linear-gradient(135deg, #1a1a1a 0%, #2d2d2d 100%);
        box-shadow: 0 8px 25px rgba(0, 0, 0, 0.15);
        transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
        border-radius: 16px;
        border: 1px solid rgba(255, 255, 255, 0.1);
        position: relative;
        overflow: hidden;
      }
      .bg-\[\#1a1a1a\]:hover {
        transform: translateY(-8px);
        box-shadow: 0 20px 40px rgba(0, 0, 0, 0.2);
      }
      
      /* Enhanced Button Styles */
      .rounded-button {
        transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        border-radius: 12px;
        position: relative;
        overflow: hidden;
      }
      
      /* Ensure edit button has proper black styling */
      .product-card a[href*="edit_products.php"] {
        background: linear-gradient(135deg, #374151 0%, #111827 100%) !important;
        color: white !important;
        border: none !important;
        box-shadow: none !important;
      }
      
      .product-card a[href*="edit_products.php"]:hover {
        background: linear-gradient(135deg, #1f2937 0%, #111827 100%) !important;
        transform: translateY(-2px) !important;
        box-shadow: none !important;
      }
      .rounded-button::before {
        content: '';
        position: absolute;
        top: 0;
        left: -100%;
        width: 100%;
        height: 100%;
        background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.2), transparent);
        transition: left 0.5s ease;
      }
      .rounded-button:hover::before {
        left: 100%;
      }
      .rounded-button:hover {
        transform: translateY(-3px);
        box-shadow: 0 8px 25px rgba(0, 0, 0, 0.2);
      }
      
      /* Enhanced Status Badge Styles */
      .status-badge {
        padding: 8px 16px;
        border-radius: 25px;
        font-size: 0.875rem;
        font-weight: 600;
        display: inline-block;
        margin: 8px 0;
        transition: all 0.3s ease;
        position: relative;
        overflow: hidden;
      }
      .status-badge::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        background: linear-gradient(45deg, transparent, rgba(255, 255, 255, 0.1), transparent);
        transform: translateX(-100%);
        transition: transform 0.6s ease;
      }
      .status-badge:hover::before {
        transform: translateX(100%);
      }
      .status-badge.in-stock {
        background: linear-gradient(135deg, rgba(34, 197, 94, 0.15), rgba(34, 197, 94, 0.1));
        color: #22c55e;
        font-size: 1.0rem;
        font-weight: 700;
        border: 2px solid rgba(34, 197, 94, 0.3);
        box-shadow: 0 4px 15px rgba(34, 197, 94, 0.2);
      }
      .status-badge.low-stock {
        background: linear-gradient(135deg, rgba(234, 179, 8, 0.15), rgba(234, 179, 8, 0.1));
        color: #eab308;
        border: 2px solid rgba(234, 179, 8, 0.3);
        box-shadow: 0 4px 15px rgba(234, 179, 8, 0.2);
      }
      .status-badge.out-of-stock {
        background: linear-gradient(135deg, rgba(239, 68, 68, 0.15), rgba(239, 68, 68, 0.1));
        color: #ef4444;
        font-size: 1.0rem;
        font-weight: 700;
        border: 2px solid rgba(239, 68, 68, 0.3);
        box-shadow: 0 4px 15px rgba(239, 68, 68, 0.2);
      }
      
      /* Enhanced Pagination Styles */
      #paginationControls a {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        padding: 0.5rem 1rem;
        border-radius: 0.75rem; /* 12px */
        font-weight: 600;
        background-color: #fff;
        color: #334155; /* slate-700 */
        border: 1px solid #e2e8f0; /* slate-200 */
        box-shadow: 0 1px 2px rgba(0,0,0,0.05);
        transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1);
      }
      #paginationControls a:hover {
        transform: translateY(-2px);
        background-color: #f8fafc; /* slate-50 */
        color: #0f172a; /* slate-900 */
        border-color: #cbd5e1; /* slate-300 */
        box-shadow: 0 4px 10px rgba(0,0,0,0.07);
      }
      #paginationControls .active-page {
        background: #0f172a; /* slate-900 */
        color: #fff;
        border-color: #0f172a;
        box-shadow: 0 4px 15px rgba(15, 23, 42, 0.2);
        transform: translateY(-2px);
      }
      
      /* Action button glow effect */
      .action-button-glow {
        transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
      }

      /* Enhanced Category Buttons */
      #categoryButtons a {
        border: 2px solid transparent;
        border-radius: 12px;
        position: relative;
        overflow: hidden;
        -webkit-tap-highlight-color: transparent;
        -webkit-touch-callout: none;
        -webkit-user-select: none;
        -khtml-user-select: none;
        -moz-user-select: none;
        -ms-user-select: none;
        user-select: none;
      }
      #categoryButtons a::before {
        display: none;
      }
      #categoryButtons a:hover {
        border-color:rgb(2, 1, 17);
      }
      #categoryButtons a.bg-blue-600 {
        background: linear-gradient(135deg,rgb(1, 1, 15) 0%,rgb(1, 1, 21) 100%) !important;
        border-color:rgb(2, 1, 16) !important;
        color: #fff !important;
      }
      
      /* Enhanced Form Elements */
      input[type="number"]::-webkit-inner-spin-button,
      input[type="number"]::-webkit-outer-spin-button {
      -webkit-appearance: none;
      margin: 0;
      }
      
      /* Enhanced Custom Checkbox */
      .custom-checkbox {
      position: relative;
      display: inline-block;
        width: 22px;
        height: 22px;
      cursor: pointer;
      }
      .custom-checkbox input {
      opacity: 0;
      width: 0;
      height: 0;
      }
      .checkmark {
      position: absolute;
      top: 0;
      left: 0;
        width: 22px;
        height: 22px;
      background-color: #fff;
      border: 2px solid #d1d5db;
        border-radius: 6px;
        transition: all 0.3s ease;
      }
      .custom-checkbox input:checked ~ .checkmark {
        background: linear-gradient(135deg,rgb(12, 12, 12),rgb(12, 12, 12));
      border-color:rgb(12, 12, 13);
        box-shadow: 0 4px 15px rgba(79, 70, 229, 0.3);
      }
      .checkmark:after {
      content: "";
      position: absolute;
      display: none;
      }
      .custom-checkbox input:checked ~ .checkmark:after {
      display: block;
      }
      .custom-checkbox .checkmark:after {
        left: 8px;
        top: 4px;
      width: 6px;
      height: 10px;
      border: solid white;
      border-width: 0 2px 2px 0;
      transform: rotate(45deg);
      }
      
      /* Enhanced Custom Switch */
      .custom-switch {
      position: relative;
      display: inline-block;
        width: 48px;
        height: 26px;
      }
      .custom-switch input {
      opacity: 0;
      width: 0;
      height: 0;
      }
      .switch-slider {
      position: absolute;
      cursor: pointer;
      top: 0;
      left: 0;
      right: 0;
      bottom: 0;
      background-color: #e5e7eb;
      transition: .4s;
      border-radius: 34px;
        box-shadow: inset 0 2px 4px rgba(0, 0, 0, 0.1);
      }
      .switch-slider:before {
      position: absolute;
      content: "";
        height: 20px;
        width: 20px;
      left: 3px;
      bottom: 3px;
      background-color: white;
      transition: .4s;
      border-radius: 50%;
        box-shadow: 0 2px 4px rgba(0, 0, 0, 0.2);
      }
      .custom-switch input:checked + .switch-slider {
        background: linear-gradient(135deg,rgb(0, 0, 0),rgb(10, 10, 11));
        box-shadow: inset 0 2px 4px rgba(0, 0, 0, 0.1);
      }
      .custom-switch input:checked + .switch-slider:before {
        transform: translateX(22px);
      }
      
      /* Enhanced Custom Range */
      .custom-range {
      width: 100%;
        height: 8px;
        border-radius: 6px;
        background: linear-gradient(90deg, #e5e7eb 0%, #d1d5db 100%);
      outline: none;
        box-shadow: inset 0 2px 4px rgba(0, 0, 0, 0.1);
      }
      .custom-range::-webkit-slider-thumb {
      appearance: none;
        width: 22px;
        height: 22px;
      border-radius: 50%;
        background: linear-gradient(135deg,rgb(9, 9, 9),rgb(8, 8, 8));
      cursor: pointer;
        box-shadow: 0 4px 15px rgba(0, 0, 0, 0.3);
        border: 2px solid white;
      }
      .custom-range::-moz-range-thumb {
        width: 22px;
        height: 22px;
      border-radius: 50%;
        background: linear-gradient(135deg,rgb(13, 13, 13),rgb(12, 12, 13));
      cursor: pointer;
      border: none;
        box-shadow: 0 4px 15px rgba(79, 70, 229, 0.3);
      }
      
      /* Enhanced Dropdown */
      .dropdown-content {
      display: none;
      position: absolute;
      background-color: white;
        min-width: 180px;
        box-shadow: 0 10px 30px rgba(0,0,0,0.15);
      z-index: 1;
        border-radius: 12px;
        border: 1px solid rgba(0, 0, 0, 0.1);
        backdrop-filter: blur(10px);
      }
      .dropdown-content a {
      color: black;
        padding: 14px 18px;
      text-decoration: none;
      display: block;
        transition: all 0.3s ease;
        border-radius: 8px;
        margin: 2px;
      }
      .dropdown-content a:hover {
        background: linear-gradient(135deg, #f8fafc, #e2e8f0);
        transform: translateX(4px);
      }
      .show {
      display: block;
        animation: fadeInUp 0.3s ease;
      }
      
      /* Enhanced Product Card Images */
      .product-card img {
        border: none !important;
        transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
      }
      
      /* Enhanced Animations */
      @keyframes fadeIn {
        from {
          opacity: 0;
        }
        to {
          opacity: 1;
        }
      }

      @keyframes slideInRight {
        from {
          opacity: 0;
          transform: translateX(30px);
        }
        to {
          opacity: 1;
          transform: translateX(0);
        }
      }

      @keyframes slideInLeft {
        from {
          opacity: 0;
          transform: translateX(-30px);
        }
        to {
          opacity: 1;
          transform: translateX(0);
        }
      }

      @keyframes pulse {
        0%, 100% {
          opacity: 1;
        }
        50% {
          opacity: 0.5;
        }
      }

      @keyframes scaleIn {
        from {
          opacity: 0;
          transform: scale(0.8);
        }
        to {
          opacity: 1;
          transform: scale(1);
        }
      }

      @keyframes bounceIn {
        0% {
          opacity: 0;
          transform: scale(0.3);
        }
        50% {
          opacity: 1;
          transform: scale(1.05);
        }
        70% {
          transform: scale(0.9);
        }
        100% {
          opacity: 1;
          transform: scale(1);
        }
      }

      .animate-fadeIn {
        animation: fadeIn 0.5s cubic-bezier(0.25, 0.46, 0.45, 0.94);
      }

      .animate-slideInRight {
        animation: slideInRight 0.5s cubic-bezier(0.25, 0.46, 0.45, 0.94);
      }

      .animate-slideInLeft {
        animation: slideInLeft 0.5s cubic-bezier(0.25, 0.46, 0.45, 0.94);
      }

      .animate-scaleIn {
        animation: scaleIn 0.5s cubic-bezier(0.25, 0.46, 0.45, 0.94);
      }

      .animate-bounceIn {
        animation: bounceIn 0.6s cubic-bezier(0.25, 0.46, 0.45, 0.94);
      }

      .animate-pulse {
        animation: pulse 2s cubic-bezier(0.4, 0, 0.6, 1) infinite;
      }
      
      /* Enhanced Scrollbar */
      ::-webkit-scrollbar {
        width: 8px;
      }
      ::-webkit-scrollbar-track {
        background: #f1f5f9;
        border-radius: 4px;
      }
      ::-webkit-scrollbar-thumb {
        background: linear-gradient(135deg,rgba(128, 128, 130, 0.93),rgb(127, 127, 130));
        border-radius: 4px;
      }
      ::-webkit-scrollbar-thumb:hover {
        background: linear-gradient(135deg,rgb(135, 135, 137),rgb(129, 129, 129));
      }
      
      /* Enhanced Focus States */
      *:focus {
        outline: 2px solidrgb(2, 1, 20);
        outline-offset: 2px;
      }
      
      /* Enhanced Text Selection */
      ::selection {
        background: rgba(79, 70, 229, 0.2);
        color: #1a1a1a;
      }
      
      #categoryButtons a:hover:not(.bg-blue-600) {
        background: #000 !important;
        color: #fff !important;
      }
      
      #categoryButtons a.bg-blue-600:hover {
        background: linear-gradient(135deg,rgb(1, 1, 15) 0%,rgb(1, 1, 21) 100%) !important;
        color: #fff !important;
      }
      
      #categoryButtons a:active {
        /* No animation effects */
      }
      
      #categoryButtons a.bg-blue-600:active {
        background: linear-gradient(135deg,rgb(1, 1, 15) 0%,rgb(1, 1, 21) 100%) !important;
        color: #fff !important;
      }
      
      /* Enhanced Sidebar Toggle Buttons */
      #sidebarToggle, #sidebarToggleOuter {
        border-radius: 12px;
        box-shadow: 0 2px 12px rgba(0,0,0,0.18);
        border: 2px solid rgba(255,255,255,0.18);
        background: rgba(26,26,26,0.92);
        transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
      }
      #sidebarToggle:hover, #sidebarToggleOuter:hover {
        background: rgba(99,102,241,0.18);
        border-color: rgba(99,102,241,0.32);
        transform: scale(1.12);
        box-shadow: 0 6px 24px rgba(99,102,241,0.18);
      }
      
      /* Toggle button visibility management */
      #sidebarToggleOuter {
        display: block;
      }
      
      #sidebarToggle {
        display: block;
      }
      
      /* Hide outer toggle when sidebar is expanded */
      .sidebar-open #sidebarToggleOuter {
        display: none;
      }
      
      /* Hide inner toggle when sidebar is collapsed */
      .sidebar-closed #sidebarToggle {
        display: none;
      }
      
      /* Prevent white flash during sidebar transitions */
      #mainContent.sliding {
        transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
      }
      
      /* Ensure smooth background transition */
      body {
        overflow-x: hidden;
      }
      .sidebar-tooltip {
        position: absolute;
        left: 50%;
        top: 100%;
        transform: translate(-50%, 0) scale(0.95);
        transform-origin: top;
        background: rgba(30, 41, 59, 0.95);
        color: #fff;
        padding: 6px 16px;
        border-radius: 8px;
        white-space: nowrap;
        font-size: 0.95rem;
        font-weight: 500;
        opacity: 0;
        pointer-events: none;
        margin-top: 12px;
        z-index: 100;
        box-shadow: 0 4px 16px rgba(0,0,0,0.18);
        transition: all 0.2s cubic-bezier(0.25, 0.46, 0.45, 0.94);
      }
      .sidebar-tooltip::after {
        content: '';
        position: absolute;
        bottom: 100%;
        left: 50%;
        transform: translateX(-50%);
        border: 5px solid transparent;
        border-bottom-color: rgba(30, 41, 59, 0.95);
      }
      #sidebar.collapsed .nav-item:hover .sidebar-tooltip {
        opacity: 1;
        transform: translate(-50%, 0) scale(1);
        transition: all 0.2s cubic-bezier(0.25, 0.46, 0.45, 0.94);
      }
      #sidebar:not(.collapsed) .sidebar-tooltip {
        display: none;
      }

      /* Hide scrollbar but keep functionality */
      .custom-scrollbar::-webkit-scrollbar {
        display: none; /* for Chrome, Safari, and Opera */
      }
      .custom-scrollbar {
        -ms-overflow-style: none;  /* IE and Edge */
        scrollbar-width: none;  /* for Firefox */
      }

      /* ===== RESPONSIVE DESIGN ===== */
      
      /* Mobile First Approach */
      
      /* Extra Small devices (phones, 576px and down) */
      @media (max-width: 767.98px) {
        /* Sidebar adjustments for mobile */
        #sidebar {
          transform: translateX(-100%);
          z-index: 1000;
          position: fixed;
          top: 0;
          left: 0;
          height: 100vh;
          transition: transform 0.3s ease-in-out;
        }
        
        .sidebar-overlay.active {
          opacity: 1;
          visibility: visible;
        }
        
        /* Sidebar content adjustments for mobile */
        #sidebar .p-6 {
          padding: 1rem !important;
        }
        
        #sidebar .nav-item {
          padding: 0.75rem 1rem !important;
          margin: 0.25rem 0 !important;
        }
        
        #sidebar .nav-icon {
          width: 2rem !important;
          height: 2rem !important;
          font-size: 1.1rem !important;
        }
        
        #sidebar .sidebar-text {
          font-size: 0.95rem !important;
        }
        
        /* Header adjustments */
        header {
          padding: 0.75rem 1rem !important;
        }
        header .flex {
          flex-direction: column !important;
          align-items: center !important;
          gap: 0.5rem !important;
        }


        /* Date and time centered below logo */
        header .text-sm.text-white {
          text-align: center !important;
          margin-top: 0.5rem !important;
        }
        /* Date and time text consistent sizing */
        header .font-semibold.text-lg {
          font-size: 1.3rem !important;
          line-height: 1.4 !important;
        }
        header .text-white\/80.text-sm {
          font-size: 1.1rem !important;
          line-height: 1.4 !important;
        }
        .group .text-xs {
          font-size: 0.8rem !important;
        }
        /* Category bar responsive */
        #categoryButtons {
          flex-wrap: nowrap !important;
          overflow-x: auto !important;
          -webkit-overflow-scrolling: touch;
          gap: 0.5rem !important;
          padding-bottom: 0.5rem;
          margin-bottom: 1rem;
          scrollbar-width: thin;
        }
        #categoryButtons::-webkit-scrollbar {
          height: 4px;
        }
        #categoryButtons a {
          font-size: 0.85rem !important;
          padding: 0.5rem 1rem !important;
          min-width: max-content;
          border-radius: 10px !important;
        }
        
        /* Product grid adjustments */
        #productGrid {
          grid-template-columns: 1fr !important;
          gap: 1rem !important;
        }
        
        .product-card {
          flex-direction: column !important;
          min-height: auto !important;
        }
        
        .product-card > div:first-child {
          width: 100% !important;
          height: 140px !important;
          display: flex;
          align-items: center;
          justify-content: center;
          background: #f3f4f6;
        }
        
        .product-card > div:last-child {
          width: 100% !important;
          padding: 1rem !important;
        }
        
        .product-card img {
          width: auto !important;
          max-width: 100% !important;
          height: 100% !important;
          max-height: 120px !important;
          object-fit: contain !important;
          margin: 0 auto;
          display: block;
        }
        
        /* Main content padding */
        .p-8 {
          padding: 1rem !important;
        }
        
        /* Modal adjustments */
        .modal-content {
          margin: 1rem !important;
          max-width: calc(100% - 2rem) !important;
        }
        
        /* Status badges */
        .status-badge {
          font-size: 0.75rem;
          padding: 0.5rem 1rem;
        }
        
        /* Product card text */
        .product-card h3 {
          font-size: 1.25rem !important;
        }
        
        .product-card p {
          font-size: 0.875rem !important;
        }
        
        /* Sold button layout */
        .product-card .flex {
          flex-direction: column;
          gap: 0.5rem;
        }
        
        .sold-quantity-input {
          width: 100% !important;
          max-width: 120px;
        }
        /* Admin icon responsive */
        header .w-12.h-12 {
          width: 2.5rem !important;
          height: 2.5rem !important;
        }
        header .w-12.h-12 i {
          font-size: 1rem !important;
        }
        header .text-xs.font-semibold {
          font-size: 0.7rem !important;
        }
        /* Category bar responsive */
        #categoryButtons {
          flex-wrap: nowrap !important;
          overflow-x: auto !important;
          -webkit-overflow-scrolling: touch;
          gap: 0.5rem !important;
          padding-bottom: 0.5rem;
          margin-bottom: 1rem;
          scrollbar-width: thin;
        }
        #categoryButtons::-webkit-scrollbar {
          height: 4px;
        }
        #categoryButtons a {
          font-size: 0.85rem !important;
          padding: 0.5rem 1rem !important;
          min-width: max-content;
          border-radius: 10px !important;
        }
      }
      
      /* Small devices (landscape phones, 576px and up) */
      @media (min-width: 576px) and (max-width: 767.98px) {
        /* Sidebar content adjustments */
        #sidebar .nav-item {
          padding: 0.875rem 1.25rem !important;
          margin: 0.375rem 0 !important;
        }
        
      }
      
      @media (max-width: 575.98px) {
          #sidebar .nav-icon {
              width: 2rem !important;
              height: 2rem !important;
              font-size: 1.1rem !important;
          }
          
          #sidebar .sidebar-text {
              font-size: 0.95rem !important;
          }
        
        /* Header adjustments */
        header {
          padding: 0.75rem 1rem !important;
        }
        header .flex {
          flex-direction: column !important;
          align-items: flex-start !important;
          gap: 0.75rem !important;
        }

        /* Date and time text consistent sizing */
        header .font-semibold.text-lg {
          font-size: 1.3rem !important;
          line-height: 1.4 !important;
        }
        header .text-white\/80.text-sm {
          font-size: 1.1rem !important;
          line-height: 1.4 !important;
        }
        /* Category bar responsive */
        #categoryButtons {
          flex-wrap: wrap !important;
          gap: 0.5rem !important;
          margin-bottom: 1rem;
        }
        #categoryButtons a {
          font-size: 0.95rem !important;
          padding: 0.5rem 1.2rem !important;
          border-radius: 12px !important;
        }
        
        #productGrid {
          grid-template-columns: repeat(2, 1fr) !important;
          gap: 1rem !important;
        }
        
        .product-card {
          flex-direction: column !important;
        }
        
        .product-card > div:first-child {
          width: 100% !important;
          height: 180px !important;
        }
        
        .product-card > div:last-child {
          width: 100% !important;
          padding: 1rem !important;
        }
        
        .p-8 {
          padding: 1.5rem !important;
        }
        
        /* Admin icon responsive */
        header .w-12.h-12 {
          width: 3rem !important;
          height: 3rem !important;
        }
        header .w-12.h-12 i {
          font-size: 1.1rem !important;
        }
        header .text-xs.font-semibold {
          font-size: 0.75rem !important;
        }
      }

      /* Combined Mobile & Small Tablet Styles (up to 767.98px) */
      @media (max-width: 767.98px) {
        #sidebar {
          width: 280px; /* Default mobile width */
          min-width: 280px;
          max-width: 280px;
          transform: translateX(-100%);
          z-index: 1000;
          position: fixed;
          top: 0;
          left: 0;
          height: 100vh;
          transition: transform 0.3s ease-in-out;
        }

        @media (min-width: 576px) {
          #sidebar {
            width: 300px; /* Width for small tablets */
            min-width: 300px;
            max-width: 300px;
          }
        }

        #sidebar.mobile-open {
          transform: translateX(0);
        }

        .sidebar-overlay {
          position: fixed;
          top: 0;
          left: 0;
          width: 100%;
          height: 100%;
          background: rgba(0, 0, 0, 0.5);
          z-index: 999;
          opacity: 0;
          visibility: hidden;
          transition: all 0.3s ease-in-out;
        }

        #mainContent {
          margin-left: 0 !important;
          width: 100%;
        }

        #sidebarToggleOuter { display: block !important; top: 1rem; left: 1rem; z-index: 1001; }
        #sidebarToggle { display: none !important; }
        body.sidebar-open { overflow: hidden; }
      }
      
      /* Medium devices (tablets, 768px and up) */
      @media (min-width: 768px) and (max-width: 991.98px) {
        #sidebar {
          width: 240px;
          min-width: 240px;
          max-width: 240px;
          position: fixed;
          top: 0;
          left: 0;
          height: 100vh;
          transform: translateX(0);
        }
        
        #sidebar.collapsed {
          width: 80px;
          min-width: 80px;
          max-width: 80px;
        }
        
        #mainContent {
          margin-left: 240px !important;
        }
        
        #mainContent.ml-20 {
          margin-left: 80px !important;
        }
        
        /* Sidebar content adjustments */
        #sidebar .nav-item {
          padding: 1rem 1.5rem !important;
          margin: 0.5rem 0 !important;
        }
        
        #sidebar .nav-icon {
          width: 2.5rem !important;
          height: 2.5rem !important;
          font-size: 1.3rem !important;
        }
        
        #sidebar .sidebar-text {
          font-size: 1.05rem !important;
        }
        
        /* Show both toggle buttons on tablet */
        #sidebarToggleOuter {
          display: block !important;
        }
        #sidebarToggleOuter {
          display: none !important;
        }
        
        #sidebarToggle {
          display: block !important;
        }
        
        /* Header adjustments */
        header {
          padding: 1rem 2rem !important;
        }
        /* Date and time text consistent sizing */
        header .font-semibold.text-lg {
          font-size: 1.1rem !important;
          line-height: 1.4 !important;
        }
        header .text-white\/80.text-sm {
          font-size: 0.9rem !important;
          line-height: 1.4 !important;
        }
        /* Category bar responsive */
        #categoryButtons {
          flex-wrap: wrap !important;
          gap: 0.75rem !important;
        }
        #categoryButtons a {
          font-size: 1rem !important;
          padding: 0.6rem 1.3rem !important;
        }
        
        #productGrid {
          grid-template-columns: repeat(2, 1fr) !important;
          gap: 1.5rem !important;
        }
        
        .product-card {
          flex-direction: column !important;
        }
        
        .product-card > div:first-child {
          width: 100% !important;
          height: 200px !important;
        }
        
        .product-card > div:last-child {
          width: 100% !important;
          padding: 1.5rem !important;
        }
        
        .p-8 {
          padding: 2rem !important;
        }
      }
      
      /* Large devices (desktops, 992px and up) */
      @media (min-width: 992px) and (max-width: 1199.98px) {
        #sidebar {
          width: 256px;
          min-width: 256px;
          max-width: 256px;
          position: fixed;
          top: 0;
          left: 0;
          height: 100vh;
          transform: translateX(0);
        }
        
        #sidebar.collapsed {
          width: 80px;
          min-width: 80px;
          max-width: 80px;
        }
        
        #mainContent {
          margin-left: 256px !important;
        }
        
        #mainContent.ml-20 {
          margin-left: 80px !important;
        }
        
        /* Header adjustments */
        header {
          padding: 1.5rem 3rem !important;
        }
        /* Category bar responsive */
        #categoryButtons {
          flex-wrap: wrap !important;
          gap: 1rem !important;
        }
        #categoryButtons a {
          font-size: 1.05rem !important;
          padding: 0.7rem 1.5rem !important;
        }
        
        #productGrid {
          grid-template-columns: repeat(2, 1fr) !important;
        }
        
        .product-card {
          flex-direction: row !important;
        }
        
        .product-card > div:first-child {
          width: 40% !important;
          height: auto !important;
        }
        
        .product-card > div:last-child {
          width: 60% !important;
        }
      }
      
      /* Extra large devices (large desktops, 1200px and up) */
      @media (min-width: 1200px) {
        #sidebar {
          width: 256px;
          min-width: 256px;
          max-width: 256px;
          position: fixed;
          top: 0;
          left: 0;
          height: 100vh;
          transform: translateX(0);
        }
        
        #sidebar.collapsed {
          width: 80px;
          min-width: 80px;
          max-width: 80px;
        }
        
        #mainContent {
          margin-left: 256px !important;
        }
        
        #mainContent.ml-20 {
          margin-left: 80px !important;
        }
        
        /* Header adjustments */
        header {
          padding: 1.5rem 3rem !important;
        }
        /* iCenter logo consistent size */

        /* Category bar responsive */
        #categoryButtons {
          flex-wrap: wrap !important;
          gap: 1rem !important;
        }
        #categoryButtons a {
          font-size: 1.05rem !important;
          padding: 0.7rem 1.5rem !important;
        }
        
        #productGrid {
          grid-template-columns: repeat(2, 1fr) !important;
        }
        
        .product-card {
          flex-direction: row !important;
        }
        
        .product-card > div:first-child {
          width: 40% !important;
          height: auto !important;
        }
        
        .product-card > div:last-child {
          width: 60% !important;
        }
        

      }
    </style>
  </head>
      <body class="min-h-screen">
        <!-- Welcome Modal -->
        <?php if ($show_welcome_message): ?>
        <div id="welcomeModal" class="fixed inset-0 bg-black/60 backdrop-blur-sm flex items-center justify-center z-[10000] transition-opacity duration-500">
          <div class="bg-white rounded-2xl shadow-2xl p-8 max-w-md w-full mx-4 text-center transform transition-all duration-500 scale-95 opacity-0" id="welcomeModalContent">            
            <div class="w-20 h-20 bg-gradient-to-br from-blue-500 to-indigo-600 rounded-full flex items-center justify-center mx-auto mb-6 shadow-lg">
              <i class="ri-shield-star-line text-4xl text-white"></i>
            </div>
            <h2 class="text-3xl font-bold text-gray-800 mb-2">Welcome, Admin <?= htmlspecialchars($_SESSION['username']) ?>!</h2>
            <p class="text-gray-600">The Admin Dashboard is ready for you.</p>
          </div>
        </div>
        <script>
          document.addEventListener('DOMContentLoaded', function() {
            const welcomeModal = document.getElementById('welcomeModal');
            const welcomeModalContent = document.getElementById('welcomeModalContent');

            // Animate in
            setTimeout(() => {
              welcomeModal.style.opacity = '1';
              welcomeModalContent.style.transform = 'scale(1)';
              welcomeModalContent.style.opacity = '1';
            }, 100);

            // Animate out and hide after a few seconds
            setTimeout(() => {
              welcomeModal.style.opacity = '0';
              welcomeModalContent.style.transform = 'scale(0.95)';
              welcomeModalContent.style.opacity = '0';
              setTimeout(() => {
                welcomeModal.style.display = 'none';
              }, 500); // Wait for transition to finish
            }, 4000); // Modal visible for 4 seconds
          });
        </script>
        <style>
          #welcomeModal {
            opacity: 0;
          }
          #welcomeModalContent {
            transition-property: transform, opacity;
          }
        </style>
        <?php endif; ?>

      <body class="min-h-screen overflow-x-hidden">
    <div class="flex">
      <?php 
        // Define the current page for the sidebar to highlight the active link
        $currentPage = basename($_SERVER['PHP_SELF']);
        include 'sidebar.php'; 
      ?>
      
      <!-- Main content wrapper - Now a sibling to the sidebar -->
      <div id="mainContent" class="flex-1 flex flex-col ml-64">
        <!-- Enhanced Header -->
        <header id="mainHeader" class="bg-gradient-to-r from-[#1a1a1a] to-[#2d2d2d] shadow-lg border-b border-white/10 sticky top-0 z-20 backdrop-blur-sm w-full transition-all duration-300">
          <div class="flex items-center justify-between px-4 sm:px-6 lg:px-8 h-40">
            <!-- Left Section: Mobile Toggle & Date/Time -->
            <div class="flex items-center space-x-4">
              <!-- Mobile Menu Toggle -->
              <button id="mobileMenuToggle" class="md:hidden text-white p-2 rounded-md focus:outline-none focus:ring-2 focus:ring-white">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                  <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
                </svg>
              </button>
              <!-- Date and Time -->
              <div class="hidden md:flex items-center space-x-4">
                <div class="text-xs lg:text-sm text-white flex flex-col space-y-1">
                  <span class="font-semibold text-sm lg:text-lg" id="currentDate"></span>
                  <div class="text-white/80 text-xs lg:text-sm">
                    <i class="ri-time-line mr-1 lg:mr-2"></i>
                    <span id="currentTime"></span>
                  </div>
                </div>
              </div>
            </div>

            <!-- Center Section: Action Buttons -->
            <div class="absolute left-1/2 top-1/2 -translate-x-1/2 -translate-y-1/2 hidden md:flex items-center space-x-4 sm:space-x-6">
                <a href="email_customers.php" class="flex flex-col items-center justify-center text-center group text-white w-20" title="Email Customers">
                  <div class="action-button-glow bg-blue-500/20 group-hover:bg-blue-500/30 border border-blue-400/30 rounded-xl p-3 group-hover:shadow-[0_0_15px_rgba(59,130,246,0.5)]">
                    <i class="ri-mail-line text-blue-500 text-2xl"></i>
                  </div>
                  <span class="text-xs font-semibold mt-2 group-hover:text-blue-400 transition-colors duration-300">Email</span>
                </a>
                <button id="admin-chat-toggle-header" class="flex flex-col items-center justify-center text-center group text-white w-20" title="Live Chat">
                  <div class="action-button-glow relative bg-green-500/20 group-hover:bg-green-500/30 border border-green-400/30 rounded-xl p-3 group-hover:shadow-[0_0_15px_rgba(34,197,94,0.5)]">
                    <i class="fas fa-headset text-green-600 text-xl"></i>
                    <span class="admin-chat-badge-header" id="admin-chat-badge-header" style="display: none; position: absolute; top: -5px; right: -5px; background: #ff4757; color: white; border-radius: 50%; width: 18px; height: 18px; display: flex; align-items: center; justify-content: center; font-size: 10px; font-weight: bold; border: 2px solid white;">0</span>
                  </div>
                  <span class="text-xs font-semibold mt-2 group-hover:text-green-400 transition-colors duration-300">Chat</span>
                </button>
                <a href="archived_products.php" class="flex flex-col items-center justify-center text-center group text-white w-20" title="Archived Products">
                  <div class="action-button-glow bg-red-500/20 group-hover:bg-red-500/30 border border-red-400/30 rounded-xl p-3 group-hover:shadow-[0_0_15px_rgba(239,68,68,0.5)]">
                    <i class="ri-archive-line text-red-500 text-3xl"></i>
                  </div>
                  <span class="text-xs font-semibold mt-2 group-hover:text-red-400 transition-colors duration-300">Archived</span>
                </a>
            </div>

            <!-- Right Section: Search and User Profile -->
            <div class="flex items-center justify-end">
              <!-- User Profile Dropdown -->
              <div class="relative" id="profileDropdownContainer">
                <button id="profileDropdownButton" class="flex items-center space-x-3">
                  <div class="w-10 h-10 rounded-full bg-gradient-to-br from-blue-500 to-indigo-600 flex items-center justify-center text-white font-bold text-lg shadow-md border-2 border-white/50">
                    <?= strtoupper(substr($_SESSION['username'], 0, 1)) ?>
                  </div>
                  <div class="hidden sm:flex flex-col items-start">
                    <span class="text-white font-semibold text-sm"><?= htmlspecialchars($_SESSION['username']) ?></span>
                  </div>
                </button>
                <div id="profileDropdownMenu" class="absolute right-0 mt-2 w-48 bg-white rounded-xl shadow-2xl py-2 z-50 hidden animate-scaleIn">
                  <a href="reset_password.php" class="flex items-center px-4 py-2 text-sm text-gray-700 hover:bg-gray-100"><i class="ri-lock-password-line mr-3"></i>Change Password</a>
                  <button type="button" id="logoutLink" class="flex items-center w-full text-left px-4 py-2 text-sm text-red-600 hover:bg-red-50"><i class="ri-logout-box-line mr-3"></i>Logout</button>
                </div>
              </div>
            </div>
          </div>
         </header>

        <!-- Scrollable Dashboard content -->
        <div class="flex-1 overflow-y-auto">
          <div class="px-4 sm:px-6 lg:px-8 pb-8">
          <!-- Page Header -->
          <div class="bg-gradient-to-br from-white to-slate-50 rounded-2xl shadow-lg p-6 sm:p-8 mt-8 mb-8 border border-slate-200">
            <div class="text-center">
                <h1 class="text-3xl sm:text-4xl lg:text-5xl font-extrabold tracking-wider bg-clip-text text-transparent bg-gradient-to-r from-slate-800 to-slate-900 py-2">ADMIN DASHBOARD</h1>
                <button id="faqButton" class="mt-2 text-sm text-blue-600 hover:text-blue-800 font-semibold flex items-center justify-center mx-auto">
                    <i class="ri-question-line mr-1"></i>
                    How to use this dashboard?
                </button>
             </div>
          </div>
          </div>
          
          <!-- Enhanced Product inventory section -->
          <div class="mb-10">
            <?php
// Helper function for category button
function renderCategoryButton($cat, $currentCategory, $currentModelBrand, $search, $categoryCounts = []) {
                // Skip rendering if category is empty
                if (trim($cat) === '') { return; }
                $catLower = strtolower($cat);
                // Skip rendering if this category has zero available products or not present in counts
                if (!empty($categoryCounts)) {
                    if (!isset($categoryCounts[$catLower]) || (int)$categoryCounts[$catLower] <= 0) {
                        return;
                    }
                }
                $activeClass = ($catLower === $currentCategory)
                    ? 'bg-blue-600 text-white'
                    : 'bg-gray-200 text-gray-800 hover:bg-black hover:text-white';
                $urlParams = [];
  if ($catLower !== '' && $catLower !== 'all products') {
                $urlParams['category'] = $catLower;
  }
  if ($search !== '') {
    $urlParams['search'] = $search;
                }
                if ($currentModelBrand !== 'all models') {
                    $urlParams['model_brand'] = $currentModelBrand;
                }
                $urlParams['page'] = 1;
                $queryString = http_build_query($urlParams);
                echo '<a href="?' . $queryString . '" class="px-4 py-2 rounded-xl border border-transparent cursor-pointer ' . $activeClass . '" onclick="handleCategoryClick(event)">' . htmlspecialchars($cat) . '</a>';
}
?>
            <div class="flex flex-wrap gap-3 mb-8 justify-center" id="categoryButtons">
            <?php
            $currentCategory = isset($_GET['category']) ? strtolower(trim($_GET['category'])) : '';
            $currentModelBrand = isset($_GET['model_brand']) ? strtolower(trim($_GET['model_brand'])) : 'all models';
            $search = isset($_GET['search']) ? trim($_GET['search']) : '';

            // Build category counts map to hide categories with zero items
            $categoryCounts = getCategoryCounts($conn);

            // Add "All Products" button (always visible)
            renderCategoryButton('All Products', '', $currentModelBrand, $search);
            foreach ($categories as $cat) {
                renderCategoryButton($cat, $currentCategory, $currentModelBrand, $search, $categoryCounts);
            }
            ?>
          </div>
            
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-8" id="productGrid">
              <?php
              // Helper function to get stock status
              function getStockStatus($stockQuantity) {
                  $stockQuantity = (int)$stockQuantity;
                  if ($stockQuantity == 0) {
                      return ['status' => 'out-of-stock', 'text' => 'Out of Stock'];
                  } elseif ($stockQuantity > 0 && $stockQuantity <= 5) {
                      return ['status' => 'low-stock', 'text' => 'Low Stock'];
                  } else {
                      return ['status' => 'in-stock', 'text' => 'In Stock'];
                  }
              }

              // Enhanced helper function to render product card
              function renderProductCard($product) {
                  $stockInfo = getStockStatus($product['stock_quantity']);
                  $categoryLower = strtolower($product['brand']);
                  $mainImage = $product['image1'] ?? '';
                  $hasStorage = !empty($product['storage']) && strtolower(trim($product['storage'])) !== 'not available';
                  
                  echo '<div class="product-card group relative" data-category="' . htmlspecialchars($categoryLower) . '" data-product-id="' . htmlspecialchars($product['product_id']) . '">';
                  
                  // Image container
                  if (!empty($mainImage)) {
                      echo '<div class="relative w-full h-80 bg-slate-100 overflow-hidden">';
                      // Add a low stock or out of stock badge
                      if ($stockInfo['status'] === 'low-stock') {
                          echo '<div class="low-stock-badge absolute top-2 left-2 bg-yellow-400 text-yellow-900 text-xs font-bold px-2 py-1 rounded-full shadow-lg z-10 flex items-center">';
                          echo '<i class="fas fa-exclamation-triangle mr-1"></i> Low Stock';
                          echo '</div>';
                      } elseif ($stockInfo['status'] === 'out-of-stock') {
                          echo '<div class="out-of-stock-badge absolute top-2 left-2 bg-red-500 text-white text-xs font-bold px-2 py-1 rounded-full shadow-lg z-10 flex items-center">';
                          echo '<i class="fas fa-times-circle mr-1"></i> Out of Stock';
                          echo '</div>';
                      }
                      echo '<img src="' . htmlspecialchars($mainImage) . '" alt="Product Image" class="w-full h-full object-contain p-4 transition-transform duration-300 group-hover:scale-105" onerror="this.style.display=\'none\'" />';
                      echo '</div>';
                  }
                  
                  // Content container
                  echo '<div class="p-5 flex flex-col flex-grow">';
                  
                  // Product Title and Details
                  echo '<div class="flex-grow">';
                  echo '<h3 class="font-bold text-2xl text-slate-800 mb-1 text-center">' . htmlspecialchars($product['brand'] . ' ' . $product['model']) . '</h3>';
                  if ($hasStorage) {
                      echo '<p class="text-sm text-slate-500 mb-4">Storage: ' . htmlspecialchars($product['storage']) . '</p>';
                  }
                  
                  // Pricing Info - Much Bigger with Separated Borders
                  echo '<div class="space-y-3 mb-4">';
                  // Purchase Price
                  echo '<div class="text-center p-3 border border-slate-200 rounded-lg bg-slate-50">';
                  echo '<span class="text-slate-500 text-lg">Purchase Price</span>';
                  echo '<p class="font-semibold text-slate-700 text-2xl">₱' . number_format($product['purchase_price'], 2) . '</p>';
                  echo '</div>';
                  // Selling Price
                  echo '<div class="text-center p-3 border border-emerald-200 rounded-lg bg-emerald-50">';
                  echo '<span class="text-emerald-600 text-lg">Selling Price</span>';
                  echo '<p class="font-bold text-3xl text-emerald-700">₱' . number_format($product['selling_price'], 2) . '</p>';
                  echo '</div>';
                  echo '</div>';
                  echo '</div>';

                  // Stock Status and Actions
                  echo '<div>';
                  echo '<p class="status-badge ' . $stockInfo['status'] . ' w-full block text-center px-4 py-2 rounded-lg font-semibold mb-4">' . $stockInfo['text'] . ' (' . $product['stock_quantity'] . ')</p>';
                  
                  // Action Buttons
                  echo '<div class="flex items-stretch space-x-2">';

                  // Determine disabled state based on stock
                  $isDisabled = ($stockInfo['status'] === 'out-of-stock');
                  $disabledAttribute = $isDisabled ? 'disabled' : '';
                  $inputClasses = 'sold-quantity-input border border-gray-300 rounded-lg px-2 py-2 w-16 text-center focus:outline-none focus:ring-2 focus:ring-green-500 focus:border-transparent';
                  $buttonClasses = 'sold-button flex-grow text-white px-4 py-2 rounded-lg transition-all duration-300 font-medium shadow-md';

                  if ($isDisabled) {
                      $inputClasses .= ' bg-gray-100 cursor-not-allowed';
                      $buttonClasses .= ' bg-gray-400 cursor-not-allowed';
                  } else {
                      $buttonClasses .= ' bg-green-600 hover:bg-green-700 hover:shadow-lg';
                  }

                  echo '<input type="number" min="1" value="1" max="' . (int)$product['stock_quantity'] . '" class="' . $inputClasses . '" data-product-id="' . htmlspecialchars($product['product_id']) . '" ' . $disabledAttribute . ' />';
                  echo '<button class="' . $buttonClasses . '" data-product-id="' . htmlspecialchars($product['product_id']) . '" ' . $disabledAttribute . '><i class="fas fa-shopping-cart mr-2"></i>Sold</button>';
                  // Edit button
                  $editUrl = 'edit_products.php?product_id=' . urlencode($product['product_id']);
                  echo '<a href="' . $editUrl . '" class="p-2 bg-slate-200 text-slate-600 rounded-lg hover:bg-slate-300 transition-all duration-300 text-center">';
                  echo '<i class="ri-edit-2-line text-lg"></i></a>';
                  echo '</div>';
                  echo '</div>';
                  
                  // Archive button
                  echo '<button class="trash-can-button" data-product-id="' . htmlspecialchars($product['product_id']) . '" title="Archive Product" style="position: absolute; top: 12px; right: 12px; background: rgba(255, 255, 255, 0.7); backdrop-filter: blur(5px); border: 1px solid rgba(0,0,0,0.05); cursor: pointer; color: #dc3545; font-size: 16px; width: 32px; height: 32px; border-radius: 50%; transition: all 0.3s ease; display: flex; align-items: center; justify-content: center;">';
                  echo '<i class="fas fa-box"></i>';
                  echo '</button>';
                  echo '</div>';
                  echo '</div>';
              }

              // Helper function to render pagination
              function renderPagination($totalPages, $page, $search, $category) {
                  if ($totalPages <= 1) return;
                  
                  echo '<div class="col-span-full flex justify-center mt-6 space-x-2" id="paginationControls">';
                  $urlParams = [];
                  if ($search !== '') {
                      $urlParams['search'] = $search;
                  }
                  if ($category !== '') {
                      $urlParams['category'] = $category;
                  }
                  
                  // Previous page link
                  if ($page > 1) {
                      $urlParams['page'] = $page - 1;
                      echo '<a href="?' . http_build_query($urlParams) . '"><i class="ri-arrow-left-s-line mr-1"></i> Previous</a>';
                  } else {
                      echo '<span class="inline-flex items-center px-4 py-2 rounded-xl border border-slate-200 bg-slate-100 text-slate-400 font-semibold cursor-not-allowed"><i class="ri-arrow-left-s-line mr-1"></i> Previous</span>';
                  }
                  
                  // Page number links
                  for ($i = 1; $i <= $totalPages; $i++) {
                      if ($i == $page) {
                          echo '<span class="inline-flex items-center justify-center w-10 h-10 rounded-xl font-semibold active-page">' . $i . '</span>';
              } else {
                          $urlParams['page'] = $i;
                          echo '<a href="?' . http_build_query($urlParams) . '" class="w-10 h-10">' . $i . '</a>';
                      }
                  }
                  
                  // Next page link
                  if ($page < $totalPages) {
                      $urlParams['page'] = $page + 1;
                      echo '<a href="?' . http_build_query($urlParams) . '">Next <i class="ri-arrow-right-s-line ml-1"></i></a>';
                  } else {
                      echo '<span class="inline-flex items-center px-4 py-2 rounded-xl border border-slate-200 bg-slate-100 text-slate-400 font-semibold cursor-not-allowed">Next <i class="ri-arrow-right-s-line ml-1"></i></span>';
                  }
                  echo '</div>';
              }

              // Helper function to render product grid and pagination
              function renderProductGridAndPagination($products, $totalProducts, $limit, $page, $search, $category) {
                  if (count($products) === 0) {
                      echo '<div class="col-span-full text-center py-8">
                              <p class="text-gray-500">No products found in the database.</p>
                            </div>';
                  } else {
                      foreach ($products as $product) {
                          renderProductCard($product);
                      }
                  }
                  renderPagination(ceil($totalProducts / $limit), $page, $search, $category);
              }

              $limit = 12;
                $page = isset($_GET['page']) && is_numeric($_GET['page']) ? (int)$_GET['page'] : 1;
                $offset = ($page - 1) * $limit;

                try {
                $search = isset($_GET['search']) ? trim($_GET['search']) : '';
                $category = isset($_GET['category']) ? trim($_GET['category']) : '';
                $ajax = isset($_GET['ajax']) ? true : false;

                // Use optimized data fetching
                $data = getOptimizedData($conn, $search, $category, $limit, $offset);
                $products = $data['products'];
                $totalProducts = $data['total'];

                    if ($ajax) {
                        // If AJAX request, return only product grid and pagination HTML
                        ob_start();
                    renderProductGridAndPagination($products, $totalProducts, $limit, $page, $search, $category);
                        $output = ob_get_clean();
                        echo $output;
                        exit;
                    }

                renderProductGridAndPagination($products, $totalProducts, $limit, $page, $search, $category);
                  
                } catch (PDOException $e) {
                    echo '<div class="col-span-full text-center py-8">
                            <p class="text-red-500">Error loading products: ' . htmlspecialchars($e->getMessage()) . '</p>
                          </div>';
                }
                ?>
          </div>
          </div>
        </div>
          </div>
  </div>
  
  <!-- Admin Chat Interface -->
  <?php include 'admin_chat_interface.php'; ?>

  <!-- Enhanced Logout Confirmation Modal -->
    <div id="logoutModal" class="fixed inset-0 bg-black/60 backdrop-blur-sm flex items-center justify-center hidden z-[9999]">
      <div class="bg-white rounded-2xl shadow-2xl p-8 max-w-md w-full mx-4 transform transition-all duration-300 scale-95 opacity-0" id="modalContent">
        <div class="text-center">
          <div class="w-16 h-16 bg-gradient-to-br from-red-500 to-red-600 rounded-full flex items-center justify-center mx-auto mb-6">
            <i class="ri-logout-box-line text-2xl text-white"></i>
          </div>
          <h2 class="text-2xl font-bold text-gray-800 mb-4">Confirm Logout</h2>
          <p class="text-gray-600 mb-8">Are you sure you want to log out of your account?</p>
          <div class="flex space-x-4">
            <button id="cancelLogout" class="flex-1 px-6 py-3 bg-gray-100 text-gray-700 rounded-xl hover:bg-gray-200 transition-all duration-300 font-semibold focus:outline-none focus:ring-2 focus:ring-gray-300">Cancel</button>
            <a href="logout.php" id="confirmLogout" class="flex-1 px-6 py-3 bg-gradient-to-r from-red-500 to-red-600 text-white rounded-xl hover:from-red-600 hover:to-red-700 transition-all duration-300 font-semibold shadow-lg hover:shadow-xl text-center inline-block focus:outline-none focus:ring-2 focus:ring-red-300">Logout</a>
          </div>
        </div>
      </div>
    </div>

    <!-- FAQ Modal -->
    <div id="faqModal" class="fixed inset-0 bg-black/60 backdrop-blur-sm flex items-center justify-center hidden z-[9998]">
        <div class="bg-white rounded-2xl shadow-2xl p-6 sm:p-8 max-w-3xl w-full mx-4 transform transition-all duration-300 scale-95 opacity-0" id="faqModalContent">
            <div class="flex justify-between items-center mb-6">
                <h2 class="text-2xl font-bold text-gray-800 flex items-center"><i class="ri-question-answer-line mr-3 text-blue-500"></i>Dashboard Guide</h2>
                <button id="closeFaqModal" class="text-gray-400 hover:text-gray-800 text-3xl leading-none">&times;</button>
            </div>
            <div class="prose max-w-none h-[60vh] overflow-y-auto pr-4 custom-scrollbar">
                <h4>Sidebar Navigation</h4>
                <p>The sidebar on the left is your main navigation tool. You can collapse or expand it using the toggle button at the bottom.</p>
                <ul>
                    <li><strong>Dashboard:</strong> Takes you back to this main view.</li>
                    <li><strong>Add Product:</strong> Opens a form to add new products to your inventory.</li>
                    <li><strong>View Products:</strong> A detailed list view of all your products.</li>
                    <li><strong>Approve Users:</strong> Manage pending user registrations. You can approve, reject, or drop users.</li>
                    <li><strong>Promotionals:</strong> Manage the videos that appear on the customer-facing kiosk.</li>
                    <li><strong>Reservations:</strong> View and manage customer product reservations.</li>
                    <li><strong>SMS Notifications:</strong> Send out SMS blasts to your customers for promotions or announcements.</li>
                    <li><strong>Logout:</strong> Securely log out of your account.</li>
                </ul>

                <h4>Header Action Buttons</h4>
                <p>The buttons at the top of the page provide quick access to important communication and management tools.</p>
                <ul>
                    <li><strong>Email (<i class="ri-mail-line"></i>):</strong> Go to the email marketing page to send campaigns to your customers.</li>
                    <li><strong>Chat (<i class="fas fa-headset"></i>):</strong> Open the live chat interface to communicate with customers browsing your site in real-time.</li>
                    <li><strong>Archived (<i class="ri-archive-line"></i>):</strong> View products that you have archived. They are hidden from the main inventory but can be restored.</li>
                </ul>

                <h4>Product Management</h4>
                <p>The main area of the dashboard displays your products in cards.</p>
                <ul>
                    <li><strong>Category Filters:</strong> Click on categories like "IPHONE", "LAPTOP", etc., to filter the products shown. Click "All Products" to see everything.</li>
                    <li><strong>Sold Button (<i class="fas fa-shopping-cart"></i>):</strong> To record a sale, enter the quantity sold in the number input field next to the button, then click "Sold". This will deduct the stock and record the transaction.</li>
                    <li><strong>Edit Button (<i class="ri-edit-2-line"></i>):</strong> Click the pencil icon to go to a page where you can edit all the details for that specific product.</li>
                    <li><strong>Archive Button (<i class="fas fa-box"></i>):</strong> Click the box icon in the top-right corner of a product card to archive it. This is useful for temporarily removing items from the active inventory without deleting them.</li>
                </ul>

                <h4>Pagination</h4>
                <p>If you have many products, pagination controls will appear at the bottom. Use these to navigate between different pages of your inventory.</p>
            </div>
        </div>
    </div>

    <style>
        .prose h4 { font-size: 1.25rem; font-weight: 600; margin-top: 1.5rem; margin-bottom: 0.5rem; }
        .prose p { margin-bottom: 1rem; color: #4b5563; }
        .prose ul { list-style-type: disc; margin-left: 1.5rem; }
        .prose li { margin-bottom: 0.5rem; }
        .prose strong { color: #111827; }
        .prose i { vertical-align: middle; }
    </style>

          <script>
      // --- Enhanced Logout and FAQ Modal Functionality ---
      document.addEventListener('DOMContentLoaded', function() {
        const logoutButton = document.getElementById('logoutButton');
        const logoutModal = document.getElementById('logoutModal');
        const cancelLogout = document.getElementById('cancelLogout');
        const confirmLogout = document.getElementById('confirmLogout');

        if (logoutButton && logoutModal && cancelLogout) {
          const showModal = () => {
            logoutModal.classList.remove('hidden');
            setTimeout(() => {
              const modalContent = document.getElementById('modalContent');
              modalContent?.classList.remove('scale-95', 'opacity-0');
              modalContent?.classList.add('scale-100', 'opacity-100');
            }, 10);
          };

          function hideModal() {
            const modalContent = document.getElementById('modalContent');
            modalContent?.classList.add('scale-95', 'opacity-0');
            modalContent?.classList.remove('scale-100', 'opacity-100');
            setTimeout(() => {
              logoutModal.classList.add('hidden');
            }, 300);
          }

          // Attach event to all logout triggers
          document.querySelectorAll('#logoutButton, #logoutLink').forEach(btn => {
            btn.addEventListener('click', showModal);
          });

          cancelLogout.addEventListener('click', hideModal);
          logoutModal.addEventListener('click', e => { if (e.target === logoutModal) hideModal(); });
          document.addEventListener('keydown', e => { if (e.key === 'Escape' && !logoutModal.classList.contains('hidden')) hideModal(); });
        }

        // FAQ Modal Logic
        const faqButton = document.getElementById('faqButton');
        const faqModal = document.getElementById('faqModal');
        const closeFaqModal = document.getElementById('closeFaqModal');
        const faqModalContent = document.getElementById('faqModalContent');

        if (faqButton && faqModal && closeFaqModal && faqModalContent) {
            faqButton.addEventListener('click', () => {
                faqModal.classList.remove('hidden');
                setTimeout(() => {
                    faqModalContent.style.transform = 'scale(1)';
                    faqModalContent.style.opacity = '1';
                }, 10);
            });

            const hideFaqModal = () => {
                faqModalContent.style.transform = 'scale(0.95)';
                faqModalContent.style.opacity = '0';
                setTimeout(() => {
                    faqModal.classList.remove('hidden');
                }, 300);
            };

            closeFaqModal.addEventListener('click', hideFaqModal);
            faqModal.addEventListener('click', e => { if (e.target === faqModal) hideFaqModal(); });
        }
      });

      // --- Simplified Sidebar Logic (Always Expanded on Desktop) ---
        const sidebar = document.getElementById("sidebar");
        const mainContent = document.getElementById("mainContent");
        const mainHeader = document.getElementById("mainHeader");
        const sidebarOverlay = document.getElementById("sidebarOverlay");
        const body = document.body;
        const mobileMenuToggle = document.getElementById("mobileMenuToggle");

        function setMobileSidebarState(isOpen) {
            sidebar.classList.toggle("mobile-open", isOpen);
            sidebarOverlay.classList.toggle("active", isOpen);
            body.classList.toggle("sidebar-open", isOpen);
            // On mobile, the header should not have a margin
            if (mainHeader) {
                mainHeader.classList.remove("ml-64", "ml-20");
            }
        }
        
        // --- Mobile Event Listeners ---
        if (mobileMenuToggle) {
            mobileMenuToggle.addEventListener("click", e => {
                e.stopPropagation();
                setMobileSidebarState(true);
            });
        }

        if (sidebarOverlay) {
            sidebarOverlay.addEventListener("click", () => setMobileSidebarState(false));
        }

        // --- Initialization and Resize Handling ---
        function initializeSidebar() {
            const isMobile = window.innerWidth <= 767;
            if (isMobile) {
                setMobileSidebarState(false);
                mainContent.classList.remove('ml-64', 'ml-20');
            } else {
                // On desktop, the margin is handled by Tailwind classes directly
                mainContent.classList.add("ml-64");
            }
        }

        window.addEventListener("resize", () => {
            // Close mobile overlay if resizing to desktop
            if (window.innerWidth > 767 && sidebar.classList.contains('mobile-open')) {
                setMobileSidebarState(false);
            }
            initializeSidebar();
        });

        initializeSidebar();
      // Current time display
      function updateTime() {
        const now = new Date();
        const timeString = now.toLocaleTimeString('en-US', { 
          hour12: true, 
          hour: '2-digit', 
          minute: '2-digit', 
          second: '2-digit' 
        });
        const timeElement = document.getElementById('currentTime');
        if (timeElement) {
          timeElement.textContent = timeString;
        }
        // Date
        const dateString = now.toLocaleDateString('en-US', {
          weekday: 'long',
          year: 'numeric',
          month: 'long',
          day: 'numeric'
        });
        const dateElement = document.getElementById('currentDate');
        if (dateElement) {
          dateElement.textContent = dateString;
        }
      }

      // Update time and date every second
      setInterval(updateTime, 1000);
      updateTime(); // Initial call

      // Category click handler
      function handleCategoryClick(event) {
        event.preventDefault();
        const url = event.currentTarget.href;
        const categoryButtons = document.getElementById('categoryButtons');
        const productGridContainer = document.getElementById('productGrid');

        categoryButtons.style.transition = 'opacity 0.3s ease';
        categoryButtons.style.opacity = '0.5';
        productGridContainer.style.transition = 'opacity 0.3s ease';
        productGridContainer.style.opacity = '0.5';

        fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
          .then(response => response.text())
          .then(html => {
            const parser = new DOMParser();
            const doc = parser.parseFromString(html, 'text/html');

            const newProductGrid = doc.getElementById('productGrid');
            if (newProductGrid && productGridContainer) {
              productGridContainer.innerHTML = newProductGrid.innerHTML;
              productGridContainer.style.opacity = '1';
            }

            const oldPagination = document.querySelector('#paginationControls');
            const newPagination = doc.querySelector('#paginationControls');
            if (oldPagination && newPagination) {
              oldPagination.innerHTML = newPagination.innerHTML;
            }

            const newCategoryButtons = doc.getElementById('categoryButtons');
            if (newCategoryButtons && categoryButtons) {
              categoryButtons.innerHTML = newCategoryButtons.innerHTML;
            }

            attachPaginationHandlers();
            attachCategoryButtonHandlers();
            // Re-initialize event listeners for the new product cards
            initializeArchiveEventListeners();
            initializeSaleEventListeners();

            categoryButtons.style.opacity = '1';
          })
          .catch(err => {
            console.error('Error loading category:', err);
            categoryButtons.style.opacity = '1';
            productGridContainer.style.opacity = '1';
          });
      }

      // Search handler
      function handleSearch(event) {
        event.preventDefault();
        const searchInput = document.getElementById('searchInput');
        const searchTerm = searchInput.value.trim();
        const urlParams = new URLSearchParams(window.location.search);

        if (searchTerm) {
          urlParams.set('search', searchTerm);
        } else {
          urlParams.delete('search');
        }
        urlParams.set('page', 1);

        window.location.href = window.location.pathname + '?' + urlParams.toString();
        return false;
      }

      // Optimized AJAX pagination functionality with debouncing
      let fetchTimeout;
      let isFetching = false;
      
      document.addEventListener('DOMContentLoaded', () => {
        const productGridContainer = document.getElementById('productGrid');
        const categoryButtons = document.getElementById('categoryButtons');

        function fetchPage(url, pushState = true) {
          if (!productGridContainer || isFetching) return;
          
          // Clear any pending requests
          if (fetchTimeout) {
            clearTimeout(fetchTimeout);
          }
          
          // Debounce requests to prevent rapid successive calls
          fetchTimeout = setTimeout(() => {
            isFetching = true;
            productGridContainer.style.transition = 'opacity 0.1s ease';
            productGridContainer.style.opacity = '0';

            fetch(url, { 
              headers: { 
                'X-Requested-With': 'XMLHttpRequest',
                'Cache-Control': 'no-cache'
              }
            })
            .then(response => {
              if (!response.ok) throw new Error('Network response was not ok');
              return response.text();
            })
            .then(html => {
              const parser = new DOMParser();
              const doc = parser.parseFromString(html, 'text/html');

              const newProductGrid = doc.getElementById('productGrid');
              const newPagination = doc.querySelector('#paginationControls');

              if (newProductGrid && productGridContainer.parentNode) {
                // Use requestAnimationFrame for smoother transitions
                requestAnimationFrame(() => {
                  productGridContainer.innerHTML = newProductGrid.innerHTML;
                  productGridContainer.style.transition = 'opacity 0.1s ease';
                  productGridContainer.style.opacity = '1';
                  
                  // Re-initialize event listeners for Sold buttons
                  if (typeof initializeSaleEventListeners === 'function') {
                    initializeSaleEventListeners();
                  }
                });
              }

              const oldPagination = document.querySelector('#paginationControls');
              if (oldPagination && newPagination) {
                oldPagination.innerHTML = newPagination.innerHTML;
              }

              attachPaginationHandlers();
              if (pushState) {
                history.pushState(null, '', url);
              }
            })
            .catch(err => {
              console.error('Error loading page:', err);
              productGridContainer.style.opacity = '1';
            })
            .finally(() => {
              isFetching = false;
            });
          }, 150); // 150ms debounce delay
        }

            function attachPaginationHandlers() {
              const paginationLinks = document.querySelectorAll('#paginationControls a');
              paginationLinks.forEach(link => {
                link.addEventListener('click', e => {
                  e.preventDefault();
              fetchPage(link.href);
                });
              });
            }

            function attachCategoryButtonHandlers() {
              if (!categoryButtons) return;
              const categoryLinks = categoryButtons.querySelectorAll('a');
              categoryLinks.forEach(link => {
                link.removeEventListener('click', categoryButtonClickHandler);
                link.addEventListener('click', categoryButtonClickHandler);
              });
            }

            function categoryButtonClickHandler(e) {
              e.preventDefault();
          fetchPage(e.currentTarget.href);
            }

            attachCategoryButtonHandlers();
attachPaginationHandlers();

            // Handle browser back/forward buttons
            window.addEventListener('popstate', () => {
              fetchPage(location.href, false);
            });
          });
          </script>

<!-- Archive Confirmation Modal -->
<div id="archiveModal" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center hidden z-50">
  <div class="bg-white rounded-2xl shadow-2xl p-8 max-w-md w-full mx-4">
    <div class="text-center">
      <div class="mx-auto flex items-center justify-center h-12 w-12 rounded-full bg-red-100 mb-4">
        <i class="fas fa-archive text-red-600 text-xl"></i>
      </div>
      <h3 class="text-xl font-bold mb-4 text-gray-900">Confirm Archive</h3>
      <p class="mb-8 text-gray-600">Are you sure you want to archive this product? This action can be undone later.</p>
      <div class="flex justify-center space-x-4">
        <button id="cancelArchive" class="px-6 py-3 bg-gray-200 text-gray-800 rounded-lg hover:bg-gray-300 transition-all duration-300 font-medium">Cancel</button>
        <button id="confirmArchive" class="px-6 py-3 bg-red-600 text-white rounded-lg hover:bg-red-700 transition-all duration-300 font-medium shadow-md hover:shadow-lg">Archive</button>
      </div>
    </div>
  </div>
</div>

<!-- Sale Confirmation Prompt Modal -->
<div id="saleConfirmModal" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center hidden z-50">
  <div class="bg-white rounded-2xl shadow-2xl p-8 max-w-md w-full mx-4 text-center">
    <div class="mx-auto flex items-center justify-center h-12 w-12 rounded-full bg-blue-100 mb-4">
      <i class="fas fa-shopping-cart text-blue-600 text-xl"></i>
    </div>
    <h3 class="text-xl font-bold mb-4 text-gray-900">Confirm Sale</h3>
    <p class="mb-8 text-gray-600">Are you sure you want to mark this quantity as sold?</p>
    <div class="flex justify-center space-x-4">
      <button id="cancelSaleConfirm" class="px-6 py-3 bg-gray-200 text-gray-800 rounded-lg hover:bg-gray-300 transition-all duration-300 font-medium">Cancel</button>
      <button id="confirmSaleConfirm" class="px-6 py-3 bg-green-600 text-white rounded-lg hover:bg-green-700 transition-all duration-300 font-medium shadow-md hover:shadow-lg">Confirm</button>
    </div>
  </div>
</div>
<!-- Sale Success Modal -->
<div id="saleSuccessModal" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center hidden z-50">
  <div class="bg-white rounded-2xl shadow-2xl p-8 max-w-md w-full mx-4 text-center">
    <div class="mx-auto flex items-center justify-center h-12 w-12 rounded-full bg-green-100 mb-4">
      <i class="fas fa-check text-green-600 text-xl"></i>
    </div>
    <h3 class="text-xl font-bold mb-4 text-green-700">Sale Successful</h3>
    <p class="mb-8 text-gray-600">The product stock was successfully deducted and the sale was recorded.</p>
    <button id="closeSaleSuccessModal" class="px-6 py-3 bg-green-600 text-white rounded-lg hover:bg-green-700 transition-all duration-300 font-medium shadow-md hover:shadow-lg">OK</button>
  </div>
</div>

<!-- Sale Error Modal -->
<div id="saleErrorModal" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center hidden z-50">
  <div class="bg-white rounded-2xl shadow-2xl p-8 max-w-md w-full mx-4 text-center">
    <div class="mx-auto flex items-center justify-center h-12 w-12 rounded-full bg-red-100 mb-4">
      <i class="fas fa-times text-red-600 text-xl"></i>
    </div>
    <h3 class="text-xl font-bold mb-4 text-red-700">Sale Error</h3>
    <p class="mb-8 text-gray-600" id="saleErrorMessage">Quantity exceeds current stock.</p>
    <button id="closeSaleErrorModal" class="px-6 py-3 bg-red-600 text-white rounded-lg hover:bg-red-700 transition-all duration-300 font-medium shadow-md hover:shadow-lg">OK</button>
  </div>
</div>



  <script src="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/js/all.min.js"></script>
  <script>
  // --- Archive/Delete Button Logic (copied from view_products.php) ---
function initializeArchiveEventListeners() {
  const modal = document.getElementById('archiveModal');
  let currentProductId = null;

  function openModal(productId) {
    currentProductId = productId;
    modal.classList.remove('hidden');
  }

  document.querySelectorAll('.trash-can-button').forEach(button => {
    button.addEventListener('click', function () {
      const productId = this.dataset.productId;
      openModal(productId);
    });
    
    // Add hover effects
    button.addEventListener('mouseenter', function() {
      this.style.background = 'rgba(220, 53, 69, 0.2)';
      this.style.transform = 'scale(1.1)';
    });
    
    button.addEventListener('mouseleave', function() {
      this.style.background = 'rgba(220, 53, 69, 0.1)';
      this.style.transform = 'scale(1)';
    });
  });

  // This part should only run once to set up the modal's behavior
  if (!window.archiveModalInitialized) {
    const confirmBtn = document.getElementById('confirmArchive');
    const cancelBtn = document.getElementById('cancelArchive');

    function closeModal() {
      currentProductId = null;
      modal.classList.add('hidden');
    }

    if (cancelBtn) {
      cancelBtn.addEventListener('click', closeModal);
    }

    if (confirmBtn) {
      confirmBtn.addEventListener('click', function () {
        if (!currentProductId) return;
        fetch('archive_products.php', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({ product_id: currentProductId })
        })
        .then(response => response.json())
        .then(data => {
          if (data.success) {
            const confirmationMessage = document.createElement('div');
            confirmationMessage.textContent = data.message;
            confirmationMessage.style.position = 'fixed';
            confirmationMessage.style.top = '20px';
            confirmationMessage.style.right = '20px';
            confirmationMessage.style.backgroundColor = '#4caf50';
            confirmationMessage.style.color = 'white';
            confirmationMessage.style.padding = '10px 20px';
            confirmationMessage.style.borderRadius = '5px';
            confirmationMessage.style.boxShadow = '0 2px 6px rgba(0,0,0,0.3)';
            confirmationMessage.style.zIndex = '1000';
            document.body.appendChild(confirmationMessage);

            const cardToRemove = document.querySelector(`.product-card[data-product-id="${currentProductId}"]`);
            if (cardToRemove) {
                cardToRemove.style.transition = 'opacity 0.5s ease';
                cardToRemove.style.opacity = '0';
                setTimeout(() => cardToRemove.remove(), 500);
            }

            setTimeout(() => confirmationMessage.remove(), 2500);
          } else {
            alert(data.message);
          }
          closeModal();
        })
        .catch(error => {
          console.error('Error:', error);
          alert('An error occurred while archiving the product.');
          closeModal();
        });
      });
    }

    window.archiveModalInitialized = true;
  }
}

function showToast(message, type = 'success') {
    const toast = document.createElement('div');
    const bgColor = type === 'success' ? 'bg-green-600' : 'bg-red-600';
    toast.className = `fixed top-5 right-5 ${bgColor} text-white px-6 py-3 rounded-lg shadow-lg animate-slideInRight`;
    toast.innerHTML = `<i class="fas ${type === 'success' ? 'fa-check-circle' : 'fa-times-circle'} mr-2"></i> ${message}`;
    document.body.appendChild(toast);
    setTimeout(() => { toast.remove(); }, 4000);
}
// --- Sale Button Logic (copied from view_products.php) ---
function initializeSaleEventListeners() {
  // Sale confirmation modal elements and functions
  const saleSuccessModal = document.getElementById('saleSuccessModal');
  const closeSaleSuccessModalBtn = document.getElementById('closeSaleSuccessModal');

  if (closeSaleSuccessModalBtn) {
    closeSaleSuccessModalBtn.addEventListener('click', function () {
      saleSuccessModal.classList.add('hidden');
    });
  }

  // Sale confirmation prompt modal elements and functions
  const saleConfirmModal = document.getElementById('saleConfirmModal');
  const cancelSaleConfirmBtn = document.getElementById('cancelSaleConfirm');
  const confirmSaleConfirmBtn = document.getElementById('confirmSaleConfirm');

  let pendingSale = null;

  if (cancelSaleConfirmBtn) {
    cancelSaleConfirmBtn.addEventListener('click', function () {
      saleConfirmModal.classList.add('hidden');
      pendingSale = null;
    });
  }

  if (confirmSaleConfirmBtn) {
    confirmSaleConfirmBtn.addEventListener('click', function () {
      if (!pendingSale) return;
      const { productId, quantity } = pendingSale;
      saleConfirmModal.classList.add('hidden');
      pendingSale = null;

      fetch('sell_product.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ productId: productId, quantity: quantity })
      })
      .then(response => response.json())
      .then(data => {
        if (data.success) {
          // --- AJAX UPDATE LOGIC ---
          const productCard = document.querySelector(`.product-card[data-product-id='${data.product_id}']`);
          if (productCard) {
              const newStock = data.new_stock_quantity;
              
              // Update stock quantity text and badge
              const stockBadge = productCard.querySelector('.status-badge');
              const stockInput = productCard.querySelector('.sold-quantity-input');
              const soldButton = productCard.querySelector('.sold-button');

              let stockStatusText = `In Stock (${newStock})`;
              let stockStatusClass = 'in-stock';

              if (newStock <= 0) {
                  stockStatusText = 'Out of Stock (0)';
                  stockStatusClass = 'out-of-stock';
                  if(stockInput) stockInput.disabled = true;
                  if(soldButton) soldButton.disabled = true;
              } else if (newStock <= 5) {
                  stockStatusText = `Low Stock (${newStock})`;
                  stockStatusClass = 'low-stock';
              }

              if (stockBadge) {
                  stockBadge.textContent = `${stockStatusText}`;
                  // Reset classes and add the new one
                  stockBadge.classList.remove('in-stock', 'low-stock', 'out-of-stock');
                  stockBadge.classList.add(stockStatusClass);
              }

              // --- Update Low Stock Badge ---
              const imageContainer = productCard.querySelector('.relative.w-full.h-80');
              let lowStockBadge = imageContainer ? imageContainer.querySelector('.low-stock-badge') : null;

              if (newStock > 0 && newStock <= 5) {
                  // Show or create the badge if it doesn't exist
                  if (!lowStockBadge) {
                      const newBadge = document.createElement('div');
                      newBadge.className = 'low-stock-badge absolute top-2 left-2 bg-yellow-400 text-yellow-900 text-xs font-bold px-2 py-1 rounded-full shadow-lg z-10 flex items-center';
                      newBadge.innerHTML = '<i class="fas fa-exclamation-triangle mr-1"></i> Low Stock';
                      if (imageContainer) imageContainer.prepend(newBadge);
                  }
              } else if (lowStockBadge) {
                  // Remove the badge if stock is not low
                  lowStockBadge.remove();
              }

              if (stockInput) {
                  stockInput.setAttribute('max', newStock);
                  if (newStock < parseInt(stockInput.value)) {
                      stockInput.value = newStock > 0 ? 1 : 0;
                  }
              }
          }
          showToast(data.message || 'Sale successful!');
        } else {
          showSaleErrorModal(data.message || 'Quantity exceeds current stock.');
        }
      })
      .catch(error => {
        console.error('Error:', error);
        showSaleErrorModal(error.message || 'An error occurred while processing the sale.');
      });
    });
  }

  // Handle Sold button click
  document.querySelectorAll('.sold-button').forEach(button => {
    button.addEventListener('click', function () {
      const productId = this.dataset.productId;
      const productCard = this.closest('.product-card');
      if (!productCard) {
        alert('Product card not found.');
        return;
      }
      const input = productCard.querySelector('.sold-quantity-input');
      if (!input) {
        alert('Quantity input not found.');
        return;
      }
      const quantity = parseInt(input.value);
      if (isNaN(quantity) || quantity <= 0) {
        alert('Please enter a valid quantity.');
        return;
      }
      pendingSale = { productId, quantity };
      saleConfirmModal.classList.remove('hidden');
    });
  });
}

function showSaleErrorModal(message) {
  const saleErrorModal = document.getElementById('saleErrorModal');
  const saleErrorMessage = document.getElementById('saleErrorMessage');
  if (saleErrorMessage) saleErrorMessage.textContent = message;
  if (saleErrorModal) saleErrorModal.classList.remove('hidden');
}

document.addEventListener('DOMContentLoaded', function () {
  initializeArchiveEventListeners();
  initializeSaleEventListeners();
  // Sale error modal close button
  const closeSaleErrorModalBtn = document.getElementById('closeSaleErrorModal');
  if (closeSaleErrorModalBtn) {
    closeSaleErrorModalBtn.addEventListener('click', function () {
      document.getElementById('saleErrorModal').classList.add('hidden');
    });
  }
});
</script>

<script>
function playChatNotification() {
  const audio = document.getElementById('chatNotificationSound');
  if (audio) {
    audio.currentTime = 0;
    audio.play();
  }
}
</script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Function to fetch and update the pending user count badge
    function updatePendingUserBadge() {
        fetch('approve_users.php?action=get_pending_count')
            .then(response => {
                if (!response.ok) {
                    throw new Error('Network response was not ok');
                }
                return response.json();
            })
            .then(data => {
                if (data.success) {
                    const badge = document.getElementById('pending-users-badge');
                    if (badge) {
                        if (data.count > 0) {
                            badge.textContent = data.count;
                            badge.style.display = 'block';
                        } else {
                            badge.style.display = 'none';
                        }
                    }
                } else {
                    // Silently fail or log error, to not interrupt the admin
                    console.error('Could not fetch pending user count:', data.error);
                }
            })
            .catch(error => {
                console.error('Error polling for pending users:', error);
            });
    }

    // Poll every 15 seconds
    setInterval(updatePendingUserBadge, 15000);
});
</script>
<!-- Add this to your HTML, preferably near the end of <body> -->
<audio id="chatNotificationSound" src="sounds/notif.mp3" preload="auto"></audio>
      </body>
    </html>
