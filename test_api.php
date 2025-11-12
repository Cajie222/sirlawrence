<?php
// Simple test to check if API is working
require_once 'db.php';
require_once 'functions.php';

echo "<h1>API Test Results</h1>";

// Test database connection
try {
    $conn = getConnection();
    if ($conn) {
        echo "<p style='color: green;'>✓ Database connection successful</p>";
        
        // Test if products table exists and has data
        $stmt = $conn->query("SELECT COUNT(*) as count FROM products WHERE (archived IS NULL OR archived = 0)");
        $result = $stmt->fetch();
        echo "<p>Products in database: " . $result['count'] . "</p>";
        
        // Test getting a few products
        $stmt = $conn->query("SELECT * FROM products WHERE (archived IS NULL OR archived = 0) LIMIT 5");
        $products = $stmt->fetchAll();
        
        echo "<h2>Sample Products:</h2>";
        if (empty($products)) {
            echo "<p style='color: red;'>No products found!</p>";
        } else {
            echo "<ul>";
            foreach ($products as $product) {
                echo "<li>" . htmlspecialchars($product['product'] ?? 'Unknown') . " - " . htmlspecialchars($product['brand'] ?? 'Unknown') . " " . htmlspecialchars($product['model'] ?? 'Unknown') . "</li>";
            }
            echo "</ul>";
        }
        
        // Test categories
        $categories = getAllCategories($conn);
        echo "<h2>Categories:</h2>";
        if (empty($categories)) {
            echo "<p style='color: red;'>No categories found!</p>";
        } else {
            echo "<ul>";
            foreach ($categories as $category) {
                echo "<li>" . htmlspecialchars($category) . "</li>";
            }
            echo "</ul>";
        }
        
    } else {
        echo "<p style='color: red;'>✗ Database connection failed</p>";
    }
} catch (Exception $e) {
    echo "<p style='color: red;'>✗ Error: " . htmlspecialchars($e->getMessage()) . "</p>";
}

// Test API endpoint
echo "<h2>API Endpoint Test:</h2>";
echo "<p><a href='api_get_products.php' target='_blank'>Test API directly</a></p>";
echo "<p><a href='api_get_products.php?category=all' target='_blank'>Test API with category=all</a></p>";
?>
