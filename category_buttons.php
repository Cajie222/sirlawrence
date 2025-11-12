<?php
if (!function_exists('getCategoryCounts')) {
    function getCategoryCounts($conn) {
        try {
            $stmt = $conn->query("SELECT LOWER(product) as product_key, COUNT(*) as cnt FROM products WHERE (archived IS NULL OR archived = 0) GROUP BY product_key");
            return $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
        } catch (PDOException $e) {
            return [];
        }
    }
}

$categoryCounts = getCategoryCounts($conn);

echo '<div id="categoryButtons">';
// Add "All Products" button first
echo '<button class="category-btn active" data-category="all">ALL PRODUCTS</button>';

foreach ($categoryCounts as $categoryName => $count) {
  // Only show categories that have products and are not empty
  if ($count > 0 && !empty($categoryName)) {
    // Ensure data-category is lowercase for JS compatibility
    echo '<button class="category-btn" data-category="'.htmlspecialchars(strtolower($categoryName)).'">'.htmlspecialchars(strtoupper($categoryName)).'</button>';
  }
}
echo '</div>';
?>