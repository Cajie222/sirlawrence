<?php
session_start();
require_once 'db.php';

// Staff access check
if (!isset($_SESSION['staff_logged_in']) || $_SESSION['staff_logged_in'] !== true) {
    header("HTTP/1.1 403 Forbidden");
    exit("Access denied.");
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $product_id = $_POST['product_id'] ?? null;
    $category = $_POST['category'] ?? null;

    if (!$product_id) {
        die("Product ID is missing.");
    }

    try {
        // Fetch current product data to get existing image paths
        $stmt = $conn->prepare("SELECT image1, image2, image3, image4, image5 FROM products WHERE product_id = :product_id");
        $stmt->execute([':product_id' => $product_id]);
        $current_product = $stmt->fetch(PDO::FETCH_ASSOC);

        $update_fields = ['product = :category'];
        $params = [':product_id' => $product_id, ':category' => $category];

        $upload_dir = 'uploads/';
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0755, true);
        }

        // Handle image uploads and removals
        for ($i = 1; $i <= 5; $i++) {
            $image_key = 'image' . $i;
            $remove_key = 'remove_image' . $i;

            // Check if image should be removed
            if (isset($_POST[$remove_key]) && $_POST[$remove_key] == '1') {
                // Unlink old file if it exists
                if (!empty($current_product[$image_key]) && file_exists($current_product[$image_key])) {
                    unlink($current_product[$image_key]);
                }
                $update_fields[] = "$image_key = NULL";
            }

            // Check for new image upload
            if (isset($_FILES[$image_key]) && $_FILES[$image_key]['error'] == UPLOAD_ERR_OK) {
                // Unlink old file before uploading new one
                if (!empty($current_product[$image_key]) && file_exists($current_product[$image_key])) {
                    unlink($current_product[$image_key]);
                }

                $file_tmp = $_FILES[$image_key]['tmp_name'];
                $file_name = time() . '_' . basename($_FILES[$image_key]['name']);
                $file_path = $upload_dir . $file_name;

                if (move_uploaded_file($file_tmp, $file_path)) {
                    $update_fields[] = "$image_key = :image$i";
                    $params[":image$i"] = $file_path;
                }
            }
        }

        if (!empty($update_fields)) {
            $sql = "UPDATE products SET " . implode(', ', $update_fields) . " WHERE product_id = :product_id";
            $stmt = $conn->prepare($sql);
            $stmt->execute($params);
        }

        // Redirect back to staff dashboard with a success message
        $_SESSION['update_success'] = "Product (ID: $product_id) has been updated successfully.";
        header("Location: staff.php");
        exit();

    } catch (PDOException $e) {
        die("Database error: " . $e->getMessage());
    }
} else {
    header("Location: staff.php");
    exit();
}