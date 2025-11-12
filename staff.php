<?php
session_start();
require_once 'db.php';
 
// Check if user is logged in (as staff)
if (!isset($_SESSION['staff_logged_in']) || $_SESSION['staff_logged_in'] !== true) {
    header("Location: login.php");
    exit();
}
 
// Welcome message logic
$show_welcome_message = false;
if (isset($_SESSION['show_welcome_message']) && $_SESSION['show_welcome_message'] === true) {
    $show_welcome_message = true;
    // Unset the session variable so it doesn't show again on refresh
    unset($_SESSION['show_welcome_message']);
}

// Determine user role for conditional UI elements
$user_role = $_SESSION['role'] ?? 'staff';

// Cache categories for 5 minutes to reduce database queries
$cache_file = 'cache/categories_cache.json';
$cache_duration = 300; // 5 minutes

function getCachedCategories($conn, $cache_file, $cache_duration) {
    if (file_exists($cache_file) && (time() - filemtime($cache_file)) < $cache_duration) {
        $cached_data = json_decode(file_get_contents($cache_file), true);
        if ($cached_data && isset($cached_data['categories'])) {
            return $cached_data['categories'];
        }
    }
    
    // Create cache directory if it doesn't exist
    $cache_dir = dirname($cache_file);
    if (!is_dir($cache_dir)) {
        mkdir($cache_dir, 0755, true);
    }
    
    try {
        $stmt = $conn->query("SELECT DISTINCT product FROM products ORDER BY product ASC");
        $categories = $stmt->fetchAll(PDO::FETCH_COLUMN);
        // Remove empty/null categories
        $categories = array_values(array_filter($categories, function($c) { return trim((string)$c) !== ''; }));
        
        // Cache the results
        file_put_contents($cache_file, json_encode([
            'categories' => $categories,
            'timestamp' => time()
        ]));
        
        return $categories;
    } catch (PDOException $e) {
        return [];
    }
}

// Optimized query to get all data in one go
function getOptimizedData($conn, $search = '', $category = '', $limit = 12, $offset = 0) {
    $whereClauses = ["(archived IS NULL OR archived = 0)"];
    $params = [];
    
    if ($search !== '') {
        $whereClauses[] = "(model LIKE :search OR brand LIKE :search OR storage LIKE :search)";
        $params[':search'] = '%' . $search . '%';
    }
    
    if ($category !== '') {
        $whereClauses[] = "TRIM(LOWER(product)) = :category";
        $params[':category'] = strtolower($category);
    }
    
    $whereSQL = 'WHERE ' . implode(' AND ', $whereClauses);
    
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
        return [];
    }
}

// Get cached categories
$categories = getCachedCategories($conn, $cache_file, $cache_duration);
?>
<!DOCTYPE html>
<html lang="en">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Bislig iCenter - Staff Dashboard</title>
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
    <link href="https://fonts.googleapis.com/css2?family=Pacifico&display=swap" rel="stylesheet" />
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/remixicon/4.6.0/remixicon.min.css" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/echarts/5.5.0/echarts.min.js"></script>
    <style>
      body { font-family: 'Inter', sans-serif; background-color: #f1f5f9; }
      .product-card { min-height: 400px; }
      .product-card { transition: all 0.3s ease; }
      .product-card:hover { transform: translateY(-4px); box-shadow: 0 10px 20px rgba(0,0,0,0.08); }
      .status-badge.in-stock { background-color: #dcfce7; color: #166534; }
      .status-badge.low-stock { background-color: #fef3c7; color: #92400e; }
      .status-badge.out-of-stock { background-color: #fee2e2; color: #991b1b; }
    </style>
  </head>
  <body class="min-h-screen overflow-x-hidden">
    <!-- Welcome Modal -->
    <?php if ($show_welcome_message): ?>
    <div id="welcomeModal" class="fixed inset-0 bg-black/60 backdrop-blur-sm flex items-center justify-center z-[10000] transition-opacity duration-500">
      <div class="bg-white rounded-2xl shadow-2xl p-8 max-w-md w-full mx-4 text-center transform transition-all duration-500 scale-95 opacity-0" id="welcomeModalContent">
        <div class="w-20 h-20 bg-gradient-to-br from-green-400 to-emerald-500 rounded-full flex items-center justify-center mx-auto mb-6 shadow-lg">
          <i class="ri-user-line text-4xl text-white"></i>
        </div>
        <h2 class="text-3xl font-bold text-gray-800 mb-2">Welcome, <?= htmlspecialchars($_SESSION['username']) ?>!</h2>
        <p class="text-gray-600">You have successfully logged in to the Staff Dashboard.</p>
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

    <div class="flex">
      <?php 
        // Define the current page for the sidebar to highlight the active link
        $currentPage = basename($_SERVER['PHP_SELF']);
        // Include the staff-specific sidebar
        include 'staff_sidebar.php'; 
      ?>
      
      <!-- Main content wrapper -->
      <div id="mainContent" class="flex-1 flex flex-col ml-64">
        <!-- Enhanced Header -->
        <header id="mainHeader" class="bg-gradient-to-r from-[#1a1a1a] to-[#2d2d2d] shadow-lg border-b border-white/10 sticky top-0 z-20 backdrop-blur-sm w-full transition-all duration-300">
          <div class="flex items-center justify-between px-4 sm:px-6 lg:px-8 h-40">
            <!-- Left Section: Mobile Toggle & Date/Time -->
            <div class="flex items-center space-x-4">
              <button id="mobileMenuToggle" class="md:hidden text-white p-2 rounded-md focus:outline-none focus:ring-2 focus:ring-white">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                  <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
                </svg>
              </button>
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
              <a href="reserved_archive.php" class="flex flex-col items-center justify-center text-center group text-white w-20" title="Archived Reservations">
                <div class="action-button-glow bg-red-500/20 group-hover:bg-red-500/30 border border-red-400/30 rounded-xl p-3 group-hover:shadow-[0_0_15px_rgba(239,68,68,0.5)]">
                  <i class="ri-archive-line text-red-500 text-2xl"></i>
                </div>
                <span class="text-xs font-semibold mt-2 group-hover:text-red-400 transition-colors duration-300">Archived</span>
              </a>
            </div>

            <!-- Right Section: Search and User Profile -->
            <div class="flex items-center justify-end">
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
                  <a href="#" id="logoutLink" class="flex items-center px-4 py-2 text-sm text-red-600 hover:bg-red-50"><i class="ri-logout-box-line mr-3"></i>Logout</a>
                </div>
              </div>
            </div>
          </div>
         </header>

        <!-- Scrollable Dashboard content -->
        <div class="flex-1 overflow-y-auto">
          <div class="px-4 sm:px-6 lg:px-8 pb-8 pt-12">
          <!-- Page Header -->
          <div class="bg-gradient-to-br from-white to-slate-50 rounded-2xl shadow-lg p-6 sm:p-8 mb-8 border border-slate-200">
            <div class="text-center">
              <h1 class="text-3xl sm:text-4xl lg:text-5xl font-extrabold tracking-wider bg-clip-text text-transparent bg-gradient-to-r from-slate-800 to-slate-900 py-2">STAFF DASHBOARD</h1>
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
            <div class="flex flex-wrap gap-2 sm:gap-3 mb-8 justify-center px-4" id="categoryButtons">
            <?php
            $currentCategory = isset($_GET['category']) ? strtolower(trim($_GET['category'])) : '';
            $currentModelBrand = isset($_GET['model_brand']) ? strtolower(trim($_GET['model_brand'])) : 'all models';
            $search = isset($_GET['search']) ? trim($_GET['search']) : '';

            // Build category counts map to hide categories with zero items
            $categoryCounts = getCategoryCounts($conn);

            // Add "All Products" button
            renderCategoryButton('All Products', '', $currentModelBrand, $search);
            foreach ($categories as $cat) {
                renderCategoryButton($cat, $currentCategory, $currentModelBrand, $search, $categoryCounts);
            }
            ?>
          </div>
            
            <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-6 px-4 sm:px-6 lg:px-8" id="productGrid">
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
                  $productId = htmlspecialchars($product['product_id']);
                  
                  echo '<div class="product-card bg-white rounded-xl shadow-md border border-slate-200 group relative flex flex-col" data-product-id="' . $productId . '" data-category="' . htmlspecialchars($categoryLower) . '">';
                  
                  // Image container
                  echo '<div class="relative w-full h-80 bg-slate-100 overflow-hidden flex-shrink-0 rounded-t-xl">';
                  // Add a low stock badge if stock is low
                  if ($stockInfo['status'] === 'low-stock') {
                      echo '<div class="low-stock-badge absolute top-2 left-2 bg-yellow-400 text-yellow-900 text-xs font-bold px-2 py-1 rounded-full shadow-lg z-10 flex items-center">';
                      echo '<i class="fas fa-exclamation-triangle mr-1"></i> Low Stock';
                      echo '</div>';
                  }
                  if (!empty($mainImage)) {
                      echo '<img src="' . htmlspecialchars($mainImage) . '" alt="Product Image" class="w-full h-full object-contain p-4 transition-transform duration-300 group-hover:scale-105" onerror="this.style.display=\'none\'; this.parentElement.innerHTML = \'<div class.flex.items-center.justify-center.h-full.text-slate-400\'><i class.text-4xl.ri-image-off-line></i></div>\'" />';
                  } else {
                      echo '<div class="flex items-center justify-center h-full text-slate-400"><i class="text-4xl ri-image-off-line"></i></div>';
                  }
                  echo '</div>';
                  
                  // Content container
                  echo '<div class="p-4 sm:p-5 flex flex-col justify-between flex-grow">';
                  
                  // Product Title and Details
                  echo '<div class="flex-grow">';
                  echo '<h3 class="font-bold text-lg sm:text-xl text-slate-800 mb-1 truncate">' . htmlspecialchars($product['brand'] . ' ' . $product['model']) . '</h3>';
                  if ($hasStorage) {
                      echo '<p class="text-xs sm:text-sm text-slate-500 mb-4">Storage: ' . htmlspecialchars($product['storage']) . '</p>';
                  }
                  
                  // Pricing Info
                  echo '<div class="mb-4">';
                  echo '<div class="flex flex-col items-start p-3 bg-emerald-50 rounded-lg border border-emerald-200">';
                  echo '<span class="text-xs text-emerald-600">Selling Price</span>';
                  echo '<span class="font-bold text-base sm:text-lg text-emerald-700">₱' . number_format((float)$product['selling_price'], 2) . '</span>';
                  echo '</div>';
                  echo '</div>';
                  echo '</div>';

                  // Stock Status and Actions
                  echo '<div>';
                  echo '<p class="status-badge ' . $stockInfo['status'] . ' w-full block text-center text-xs sm:text-sm px-3 py-2 rounded-full font-semibold mb-4">' . $stockInfo['text'] . ' (' . (int)$product['stock_quantity'] . ')</p>';
                  
                  // Action Buttons
                  echo '<div class="flex items-stretch space-x-2">';
                  // Sold button and quantity input
                  echo '<input type="number" min="1" value="1" max="' . (int)$product['stock_quantity'] . '" class="sold-quantity-input border border-gray-300 rounded-lg px-2 py-1 w-16 text-center focus:outline-none focus:ring-2 focus:ring-green-500 focus:border-transparent" data-product-id="' . $productId . '" />';
                  echo '<button class="sold-button flex-grow bg-green-600 text-white px-3 py-2 rounded-lg hover:bg-green-700 transition-all duration-300 font-medium shadow-md hover:shadow-lg text-sm" data-product-id="' . $productId . '"><i class="fas fa-shopping-cart mr-1 sm:mr-2"></i>Sold</button>';
                  // Edit button for staff
                  $editUrl = 'edit_product_staff.php?product_id=' . urlencode($productId);
                  echo '<a href="' . $editUrl . '" class="flex items-center justify-center p-2 bg-slate-200 text-slate-600 rounded-lg hover:bg-slate-300 transition-all duration-300 text-center" title="Edit Product Images/Category">';
                  echo '<i class="ri-edit-2-line text-base sm:text-lg"></i></a>';
                  echo '</div>';
                  echo '</div>';

                  // Archive button
                  echo '<button class="trash-can-button" data-product-id="' . $productId . '" title="Archive Product" style="position: absolute; top: 12px; right: 12px; background: rgba(255, 255, 255, 0.7); backdrop-filter: blur(5px); border: 1px solid rgba(0,0,0,0.05); cursor: pointer; color: #dc3545; font-size: 16px; width: 32px; height: 32px; border-radius: 50%; transition: all 0.3s ease; display: flex; align-items: center; justify-content: center;">';
                  echo '<i class="fas fa-box"></i>';
                  echo '</button>';
                  echo '</div>';
                  echo '</div>';
              }

              // Helper function to render pagination
              function renderPagination($totalPages, $page, $search, $category) {
                  if ($totalPages <= 1) return;
                  
                  echo '<div class="col-span-full flex justify-center mt-8 space-x-1 sm:space-x-2" id="paginationControls">';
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
                      echo '<a href="?' . http_build_query($urlParams) . '" class="px-3 py-2 text-sm sm:px-4 sm:py-2"><i class="ri-arrow-left-s-line mr-1"></i> Prev</a>';
                  } else {
                      echo '<span class="inline-flex items-center px-3 py-2 text-sm sm:px-4 sm:py-2 rounded-xl border border-slate-200 bg-slate-100 text-slate-400 font-semibold cursor-not-allowed"><i class="ri-arrow-left-s-line mr-1"></i> Prev</span>';
                  }
                  
                  // Page number links
                  for ($i = 1; $i <= $totalPages; $i++) {
                      if ($i == $page) {
                          echo '<span class="inline-flex items-center justify-center w-10 h-10 text-sm rounded-xl font-semibold active-page">' . $i . '</span>';
              } else {
                          $urlParams['page'] = $i;
                          echo '<a href="?' . http_build_query($urlParams) . '" class="w-10 h-10 text-sm">' . $i . '</a>';
                      }
                  }
                  
                  // Next page link
                  if ($page < $totalPages) {
                      $urlParams['page'] = $page + 1;
                      echo '<a href="?' . http_build_query($urlParams) . '" class="px-3 py-2 text-sm sm:px-4 sm:py-2">Next <i class="ri-arrow-right-s-line ml-1"></i></a>';
                  } else {
                      echo '<span class="inline-flex items-center px-3 py-2 text-sm sm:px-4 sm:py-2 rounded-xl border border-slate-200 bg-slate-100 text-slate-400 font-semibold cursor-not-allowed">Next <i class="ri-arrow-right-s-line ml-1"></i></span>';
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

                $whereClauses = [];
                $params = [];

                // Exclude archived products
                $whereClauses[] = "(archived IS NULL OR archived = 0)";

                if ($search !== '') {
                    $whereClauses[] = "(model LIKE :search OR brand LIKE :search OR storage LIKE :search)";
                    $params[':search'] = '%' . $search . '%';
                }

                                  if ($category !== '') {
                      $whereClauses[] = "TRIM(LOWER(product)) = :category";
                      $params[':category'] = strtolower($category);
                  }

                $whereSQL = '';
                if (count($whereClauses) > 0) {
                    $whereSQL = 'WHERE ' . implode(' AND ', $whereClauses);
                }

                // Count total products
                $countStmt = $conn->prepare("SELECT COUNT(*) FROM products $whereSQL");
                $countStmt->execute($params);
                $totalProducts = $countStmt->fetchColumn();

                // Get products with pagination
                $stmt = $conn->prepare("SELECT * FROM products $whereSQL ORDER BY product_id DESC LIMIT :limit OFFSET :offset");
                $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
                $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
                foreach ($params as $key => $value) {
                    $stmt->bindValue($key, $value);
                }
                $stmt->execute();
                $products = $stmt->fetchAll(PDO::FETCH_ASSOC);

                if ($ajax) {
                    // Return only the product grid for AJAX requests
                    renderProductGridAndPagination($products, $totalProducts, $limit, $page, $search, $category);
                    exit;
                } else {
                    // Render the full page
                    renderProductGridAndPagination($products, $totalProducts, $limit, $page, $search, $category);
                }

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

    <!-- Logout Confirmation Modal -->
    <div id="logoutModal" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center hidden z-50">
      <div class="bg-white rounded-lg p-6 max-w-md w-full mx-4">
        <div class="text-center">
          <i class="fas fa-sign-out-alt text-4xl text-gray-600 mb-4"></i>
          <h3 class="text-xl font-semibold mb-2">Confirm Logout</h3>
          <p class="text-gray-500 mb-6">Are you sure you want to log out?</p>
          <div class="flex justify-center space-x-4">
            <button id="cancelLogout" class="px-4 py-2 bg-gray-300 text-gray-700 rounded-lg hover:bg-gray-400 transition-colors">Cancel</button>
            <a href="logout.php" id="confirmLogout" class="px-4 py-2 bg-red-600 text-white rounded-lg hover:bg-red-700 transition-colors">Logout</a>
          </div>
        </div>
      </div>
    </div>



    <!-- Sale Confirmation Modal -->
    <div id="saleConfirmModal" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50 hidden">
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
    <div id="saleSuccessModal" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50 hidden">
      <div class="bg-white rounded-lg p-6 max-w-md w-full mx-4">
        <div class="text-center">
          <i class="fas fa-check-circle text-green-500 text-4xl mb-4"></i>
          <h3 class="text-lg font-semibold mb-2">Sale Successful!</h3>
          <p class="text-gray-600 mb-6">The product has been sold successfully.</p>
          <button id="closeSaleSuccessModal" class="px-4 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700 transition-colors">OK</button>
        </div>
      </div>
    </div>

    <!-- Sale Error Modal -->
    <div id="saleErrorModal" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50 hidden">
      <div class="bg-white rounded-lg p-6 max-w-md w-full mx-4">
        <div class="text-center">
          <i class="fas fa-exclamation-triangle text-red-500 text-4xl mb-4"></i>
          <h3 class="text-lg font-semibold mb-2">Sale Error</h3>
          <p id="saleErrorMessage" class="text-gray-600 mb-6">An error occurred while processing the sale.</p>
          <button id="closeSaleErrorModal" class="px-4 py-2 bg-red-600 text-white rounded-lg hover:bg-red-700 transition-colors">OK</button>
        </div>
      </div>
    </div>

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
                    <li><strong>Archived Products:</strong> View products that have been archived. They are hidden from the main inventory but can be restored.</li>
                    <li><strong>Email Customers:</strong> Go to the email marketing page to send campaigns to your customers.</li>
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
                    <li><strong>Edit Button (<i class="ri-edit-2-line"></i>):</strong> Click the pencil icon to go to a page where you can edit the product's images and category.</li>
                    <li><strong>Archive Button (<i class="fas fa-box"></i>):</strong> Click the box icon in the top-right corner of a product card to archive it. This is useful for temporarily removing items from the active inventory without deleting them.</li>
                </ul>
            </div>
        </div>
    </div>


    <script>
      // Date and time display
      function updateDateTime() {
        const now = new Date();
        const dateOptions = { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' };
        document.getElementById('currentDate').textContent = now.toLocaleDateString(undefined, dateOptions);
        document.getElementById('currentTime').textContent = now.toLocaleTimeString();
      }
      setInterval(updateDateTime, 1000);
      updateDateTime();

      // --- Auto-hide Header on Scroll ---
      const header = document.getElementById('mainHeader');
      const scrollableContent = document.getElementById('mainContent');
      let lastScrollTop = 0;

      if (header && scrollableContent) {
          scrollableContent.addEventListener('scroll', function() {
              const headerHeight = header.offsetHeight;
              let scrollTop = scrollableContent.scrollTop;

              if (scrollTop > lastScrollTop && scrollTop > headerHeight) {
                  // Scrolling Down
                  header.style.transform = 'translateY(-100%)';
              } else {
                  // Scrolling Up
                  header.style.transform = 'translateY(0)';
              }
              lastScrollTop = scrollTop <= 0 ? 0 : scrollTop; // For Mobile or negative scrolling
          }, false);
      }

      // --- Enhanced Sidebar Toggle Logic (from admin.php) ---
        const sidebar = document.getElementById("sidebar");
        const sidebarOverlay = document.getElementById("sidebarOverlay");
        const body = document.body;
        const mobileMenuToggle = document.getElementById("mobileMenuToggle");

        function setMobileSidebarState(isOpen) {
            sidebar.classList.toggle("mobile-open", isOpen);
            sidebarOverlay.classList.toggle("active", isOpen);
            body.classList.toggle("sidebar-open", isOpen);
            if (mainHeader) mainHeader.classList.remove("ml-64", "ml-20");
        }

        if (sidebarOverlay) {
            sidebarOverlay.addEventListener("click", () => setMobileSidebarState(false));
        }

        // --- Initialization and Resize Handling ---
        function initializeSidebar() {
            const isMobile = window.innerWidth <= 767;
            const mainContent = document.getElementById('mainContent');
            if (isMobile) {
                setMobileSidebarState(false);
                mainContent.classList.remove('ml-64', 'ml-20');
            } else {
                mainContent.classList.add("ml-64");
            }
        }

        window.addEventListener("resize", () => {
            if (window.innerWidth > 767 && sidebar.classList.contains('mobile-open')) {
                setMobileSidebarState(false);
            }
            initializeSidebar();
        });

        if (mobileMenuToggle) {
            mobileMenuToggle.addEventListener("click", e => {
                e.stopPropagation();
                setMobileSidebarState(true);
            });
        }

        initializeSidebar();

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
            // Use a more specific selector if multiple pagination controls exist
            const oldPagination = document.getElementById('paginationControls');
            const newPagination = doc.querySelector('#paginationControls');
            if (oldPagination && newPagination) {
              oldPagination.innerHTML = newPagination.innerHTML;
            }

            const newCategoryButtons = doc.getElementById('categoryButtons');
            if (newCategoryButtons && categoryButtons) {
              categoryButtons.innerHTML = newCategoryButtons.innerHTML;
            }

            categoryButtons.style.opacity = '1';
          })
          .catch(err => {
            console.error('Error loading category:', err);
            categoryButtons.style.opacity = '1';
            productGridContainer.style.opacity = '1';
          });
      }

      // Chat toggle from header
      const adminChatToggleHeader = document.getElementById('admin-chat-toggle-header');
      if (adminChatToggleHeader) {
          adminChatToggleHeader.addEventListener('click', () => {
              const chatContainer = document.getElementById('admin-chat-container');
              if (chatContainer) {
                  const isHidden = chatContainer.style.display === 'none' || chatContainer.style.display === '';
                  chatContainer.style.display = isHidden ? 'flex' : 'none';
              }
          });
      }

      // --- MODAL AND DYNAMIC CONTENT EVENT HANDLING ---
      document.addEventListener('DOMContentLoaded', function() {
        // --- Chat Toggle from Header ---
        const adminChatToggleHeader = document.getElementById('admin-chat-toggle-header');
        if (adminChatToggleHeader) {
            adminChatToggleHeader.addEventListener('click', () => {
                const chatContainer = document.getElementById('admin-chat-container');
                if (chatContainer) {
                    const isHidden = chatContainer.style.display === 'none' || chatContainer.style.display === '';
                    chatContainer.style.display = isHidden ? 'flex' : 'none';
                }
            });
        }

        // --- Logout Modal Logic ---
        const logoutButton = document.getElementById('logoutButton');
        const logoutModal = document.getElementById('logoutModal');
        const cancelLogout = document.getElementById('cancelLogout');

        function openLogoutModal(e) {
          e.preventDefault();
          logoutModal.classList.remove('hidden');
        }

        if (logoutButton) {
            logoutButton.addEventListener('click', openLogoutModal);
        }

        cancelLogout.addEventListener('click', () => {
          logoutModal.classList.add('hidden');
        });

        confirmLogout.addEventListener('click', () => {
          // The link will handle the redirect automatically
          // No need to prevent default or add extra logic
        });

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
                    faqModal.classList.add('hidden');
                }, 300);
            };

            closeFaqModal.addEventListener('click', hideFaqModal);
            faqModal.addEventListener('click', (e) => { if (e.target === faqModal) hideFaqModal(); });
        }

        // --- Sale Modal Elements ---
        const saleConfirmModal = document.getElementById('saleConfirmModal');
        const cancelSaleConfirmBtn = document.getElementById('cancelSaleConfirm');
        const confirmSaleConfirmBtn = document.getElementById('confirmSaleConfirm');
        const saleSuccessModal = document.getElementById('saleSuccessModal');
        const closeSaleSuccessModalBtn = document.getElementById('closeSaleSuccessModal');
        const saleErrorModal = document.getElementById('saleErrorModal');
        const closeSaleErrorModalBtn = document.getElementById('closeSaleErrorModal');
        
        let pendingSale = null;

        // --- Archive Modal Elements ---
        const archiveModal = document.getElementById('archiveModal');
        const confirmArchiveBtn = document.getElementById('confirmArchive');
        const cancelArchiveBtn = document.getElementById('cancelArchive');
        let currentProductIdToArchive = null;

        // --- Event Delegation for Product Grid ---
        const productGrid = document.getElementById('productGrid');
        if (productGrid) {
            productGrid.addEventListener('click', function(e) {
                const soldButton = e.target.closest('.sold-button');
                const archiveButton = e.target.closest('.trash-can-button');

                // Handle "Sold" button click
                if (soldButton) {
                    e.preventDefault();
                    const productId = soldButton.dataset.productId;
                    const productCard = soldButton.closest('.product-card');
                    const input = productCard.querySelector('.sold-quantity-input');
                    const quantity = parseInt(input.value, 10);

                    if (isNaN(quantity) || quantity <= 0) {
                        alert('Please enter a valid quantity.');
                        return;
                    }
                    pendingSale = { productId: productId, quantity: quantity };
                    saleConfirmModal.classList.remove('hidden');
                }

                // Handle "Archive" button click
                if (archiveButton) {
                    e.preventDefault();
                    currentProductIdToArchive = archiveButton.dataset.productId;
                    archiveModal.classList.remove('hidden');
                }
            });
        }

        // --- Sale Modal Logic ---
        if (cancelSaleConfirmBtn) cancelSaleConfirmBtn.addEventListener('click', () => {
            saleConfirmModal.classList.add('hidden');
            pendingSale = null;
        });

        if (confirmSaleConfirmBtn) confirmSaleConfirmBtn.addEventListener('click', () => {
            if (!pendingSale) return;
            saleConfirmModal.classList.add('hidden');
            
            fetch('sell_product.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(pendingSale)
            })
            .then(response => response.json())
            .then(data => {
                saleConfirmModal.classList.add('hidden');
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
                            stockBadge.textContent = stockStatusText;
                            stockBadge.className = `status-badge w-full block text-center text-xs sm:text-sm px-3 py-2 rounded-full font-semibold mb-4 ${stockStatusClass}`;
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
                    showSaleErrorModal(data.message || 'An error occurred.');
                }
            })
            .catch(error => showSaleErrorModal('Network error: ' + error.message));
            
            pendingSale = null;
        });

        if (closeSaleErrorModalBtn) {
            closeSaleErrorModalBtn.addEventListener('click', () => saleErrorModal.classList.add('hidden'));
        }

        function showSaleErrorModal(message) {
            const saleErrorMessage = document.getElementById('saleErrorMessage');
            if (saleErrorMessage) saleErrorMessage.textContent = message;
            if (saleErrorModal) saleErrorModal.classList.remove('hidden');
        }

        // --- Archive Modal Logic ---
        if (cancelArchiveBtn) cancelArchiveBtn.addEventListener('click', () => {
            archiveModal.classList.add('hidden');
            currentProductIdToArchive = null;
        });

        if (confirmArchiveBtn) confirmArchiveBtn.addEventListener('click', () => {
            if (!currentProductIdToArchive) return;
            
            fetch('archive_products.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ product_id: currentProductIdToArchive })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    location.reload();
                } else {
                    alert(data.message || 'Failed to archive product.');
                }
            })
            .catch(error => alert('Network error: ' + error.message));

            archiveModal.classList.add('hidden');
            currentProductIdToArchive = null;
        });

        // --- General Input Enhancements ---
        document.addEventListener('input', function(e) {
          if (e.target.classList.contains('sold-quantity-input')) {
            const input = e.target;
            const value = parseInt(input.value);
            const max = parseInt(input.getAttribute('max'));
            
            if (value > max) {
              input.value = max;
            } else if (value < 1) {
              input.value = 1;
            }
          }
        });
        
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Enter' && e.target.classList.contains('sold-quantity-input')) {
                e.preventDefault();
                const soldButton = e.target.closest('.product-card').querySelector('.sold-button');
                if (soldButton) {
                    soldButton.click();
                }
            }
        });

        // --- Toast Notification ---
        function showToast(message) {
            const toast = document.createElement('div');
            toast.className = 'fixed top-5 right-5 bg-green-600 text-white px-6 py-3 rounded-lg shadow-lg animate-slideInRight';
            toast.innerHTML = `<i class="fas fa-check-circle mr-2"></i> ${message}`;
            document.body.appendChild(toast);
            setTimeout(() => { toast.remove(); }, 4000);
        }
    });
    </script>
    <audio id="chatNotificationSound" src="sounds/notif.mp3" preload="auto"></audio>
    <script src="admin_chat_interface.js"></script>
  </body>
</html> 