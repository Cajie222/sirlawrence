<?php
session_start();

require_once 'db.php';

header('Content-Type: application/json');

try {
    $pdo = getConnection();
    
    // Get JSON data
    $input = file_get_contents('php://input');
    $data = json_decode($input, true);
    
    if (!$data) {
        throw new Exception('Invalid JSON data');
    }
    
    // Validate required fields
    $required_fields = ['product_id', 'category_name', 'brand', 'model', 'storage', 'purchase_price', 'selling_price', 'stock_quantity'];
    foreach ($required_fields as $field) {
        if (empty($data[$field])) {
            throw new Exception("Missing required field: $field");
        }
    }

    // Determine status based on stock quantity, fallback if not provided by client
    $data['status'] = isset($data['status']) ? $data['status'] : (intval($data['stock_quantity']) > 0 ? 'available' : 'unavailable');
    
    // Handle category_id and category_name logic
    $finalCategoryId = null;
    $finalCategoryName = null;
    $categoryIdFromInput = $data['category_id'] ?? null;
    $categoryNameFromInput = $data['category_name'] ?? ''; // Use category_name as the source for the new category

    if ($categoryIdFromInput === 'others') {
        if (empty($categoryNameFromInput)) {
            throw new Exception('Category Name is required to create a new category.');
        }
        $finalCategoryName = strtoupper($categoryNameFromInput);

        // Check if new category already exists (case-insensitive)
        $checkCatQuery = "SELECT category_id FROM categories WHERE LOWER(category_name) = LOWER(?)";
        $checkCatStmt = $pdo->prepare($checkCatQuery);
        $checkCatStmt->execute([$finalCategoryName]);
        $existingCat = $checkCatStmt->fetch(PDO::FETCH_ASSOC);

        if ($existingCat) {
            $finalCategoryId = $existingCat['category_id'];
        } else {
            // --- MODIFIED LOGIC ---
            // 1. Get the current maximum category_id
            $maxIdStmt = $pdo->query("SELECT MAX(category_id) as max_id FROM categories");
            $maxId = $maxIdStmt->fetchColumn();

            // 2. Determine the new ID. Use 1010 if max is lower, otherwise increment.
            $newCatId = max(1010, (int)$maxId + 1);

            // 3. Insert the new category with the explicitly determined ID
            $insertCatQuery = "INSERT INTO categories (category_id, category_name) VALUES (?, ?)";
            $insertCatStmt = $pdo->prepare($insertCatQuery);
            $insertCatStmt->execute([$newCatId, $finalCategoryName]);
            $finalCategoryId = $newCatId; // Use our custom ID
        }
    } else {
        // If not 'others', category_id must be a valid number
        if (!is_numeric($categoryIdFromInput) || $categoryIdFromInput <= 0) {
            throw new Exception("Invalid category_id provided.");
        }
        $finalCategoryId = $categoryIdFromInput;
        // Fetch the actual category name from DB for consistency
        $getCatNameQuery = "SELECT category_name FROM categories WHERE category_id = ?";
        $getCatNameStmt = $pdo->prepare($getCatNameQuery);
        $getCatNameStmt->execute([$finalCategoryId]);
        $finalCategoryName = $getCatNameStmt->fetchColumn();
        if (!$finalCategoryName) {
            throw new Exception('Selected category not found.');
        }
    }
    
    // Check if product_id already exists
    $check_query = "SELECT product_id FROM products WHERE product_id = ?";
    $check_stmt = $pdo->prepare($check_query);
    $check_stmt->execute([$data['product_id']]);
    
    if ($check_stmt->fetch()) {
        throw new Exception('Product ID already exists');
    }
    
    // Start transaction
    $pdo->beginTransaction();
    
    // Insert product into products table
    $insert_query = "
        INSERT INTO products (
            category_id, product_id, product, brand, model, 
            storage, purchase_price, selling_price, status, stock_quantity
        ) VALUES (
            ?, ?, ?, ?, ?, ?, ?, ?, ?, ?
        )
    ";
    
    $insert_stmt = $pdo->prepare($insert_query);
    $insert_stmt->execute([
        $finalCategoryId,
        $data['product_id'],
        $finalCategoryName,
        $data['brand'],
        $data['model'],
        $data['storage'],
        $data['purchase_price'],
        $data['selling_price'],
        $data['status'],
        $data['stock_quantity']
    ]);
    
    // Log stock movement for stock in
    $stock_movement_query = "
        INSERT INTO stock_movements (
            product_id, movement_type, quantity, previous_stock, new_stock, 
            created_by, notes
        ) VALUES (?, 'IN', ?, 0, ?, ?, ?)
    ";
    
    $stock_movement_stmt = $pdo->prepare($stock_movement_query);
    $stock_movement_stmt->execute([
        $data['product_id'],
        $data['stock_quantity'],
        $data['stock_quantity'],
        'Admin User', // You can get this from session if user is logged in
        'Initial stock - Product added to inventory via add_products.php'
    ]);
    
    // Handle image uploads
    if (!empty($data['images'])) {
        $upload_dir = 'product_images/';
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0755, true);
        }
        
        foreach ($data['images'] as $image_key => $image_data) {
            if ($image_data && $image_data !== 'null') {
                // Extract base64 data
                $base64_data = $image_data;
                if (strpos($base64_data, 'data:image/') === 0) {
                    $base64_data = substr($base64_data, strpos($base64_data, ',') + 1);
                }
                
                $image_data_decoded = base64_decode($base64_data);
                $image_number = substr($image_key, -1); // Get the number from image1, image2, etc.
                $filename = $data['product_id'] . '_' . $image_number . '_' . time() . '.png';
                $filepath = $upload_dir . $filename;
                
                if (file_put_contents($filepath, $image_data_decoded)) {
                    // Update the image path in database
                    $column_to_update = 'image' . $image_number;
                    $update_image_query = "UPDATE products SET {$column_to_update} = ? WHERE product_id = ?";
                    $update_image_stmt = $pdo->prepare($update_image_query);
                    $update_image_stmt->execute([$filepath, $data['product_id']]);
                }
            }
        }
    }
    
    // Commit transaction
    $pdo->commit();
    
    echo json_encode([
        'success' => true,
        'message' => 'Product added successfully and stock movement logged!',
        'product_id' => $data['product_id'],
        'stock_added' => $data['stock_quantity']
    ]);
    
} catch (Exception $e) {
    // Rollback transaction on error
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    
    error_log("Error in save_product.php: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
?>