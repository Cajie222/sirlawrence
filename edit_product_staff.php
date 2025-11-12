<?php
session_start();
require_once 'db.php';

// Staff access check
if (!isset($_SESSION['staff_logged_in']) || $_SESSION['staff_logged_in'] !== true) {
    header("Location: login.php");
    exit();
}

$product_id = $_GET['product_id'] ?? null;
if (!$product_id) {
    die("Product ID is required.");
}

try {
    $stmt = $conn->prepare("SELECT * FROM products WHERE product_id = :product_id");
    $stmt->execute([':product_id' => $product_id]);
    $product = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$product) {
        die("Product not found.");
    }

    // Fetch all distinct categories for the dropdown
    $cat_stmt = $conn->query("SELECT DISTINCT product FROM products WHERE product IS NOT NULL AND product != '' ORDER BY product ASC");
    $categories = $cat_stmt->fetchAll(PDO::FETCH_COLUMN);

} catch (PDOException $e) {
    die("Database error: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Product - Staff</title>
    <script src="https://cdn.tailwindcss.com/3.4.16"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="icon" type="image/png" href="images/iCenter.png">
    <style>
        body {
            background-color: #f1f5f9;
            font-family: 'Inter', sans-serif;
        }
        .image-preview-container {
            width: 120px;
            height: 120px;
            border: 2px dashed #cbd5e1;
            position: relative;
        }
        .image-preview {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        .remove-image-btn {
            position: absolute;
            top: -8px;
            right: -8px;
            background: #ef4444;
            color: white;
            border-radius: 50%;
            width: 24px;
            height: 24px;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            font-size: 14px;
        }
    </style>
</head>
<body class="min-h-screen">
    <header class="bg-gradient-to-r from-[#1a1a1a] to-[#2d2d2d] shadow-lg border-b border-white/10 sticky top-0 z-20 backdrop-blur-sm">
      <div class="flex justify-between items-center px-4 sm:px-6 lg:px-8 py-4 sm:py-6">
        <div class="flex items-center space-x-4 lg:space-x-6 w-64">
          <div class="text-xs lg:text-sm text-white flex flex-col space-y-1">
              <span class="font-semibold text-sm lg:text-lg" id="currentDate"></span>
              <div class="text-white/80 text-xs lg:text-sm">
                <i class="fas fa-clock mr-1 lg:mr-2"></i>
                <span id="currentTime"></span>
              </div>
            </div>
          </div>
        <div class="flex-1 text-center">
            <h1 class="text-xl sm:text-2xl lg:text-3xl font-bold text-white">EDIT PRODUCT (STAFF)</h1>
        </div>
        <div class="w-64"></div> <!-- Spacer to balance the header -->
      </div>
    </header>
    <div class="container mx-auto p-4 sm:p-6 lg:p-8">
        <div class="max-w-4xl mx-auto bg-white rounded-2xl shadow-lg p-8">
            <a href="staff.php" class="bg-gray-800 text-white px-4 py-2 rounded-lg flex items-center justify-center hover:bg-gray-900 transition-colors text-sm font-semibold shadow-md hover:shadow-lg mb-6 w-max">
                <i class="fas fa-arrow-left mr-2"></i> Back to Dashboard
            </a>
            <p class="text-gray-600 mb-8">You can update the product's category and images. Other fields are restricted.</p>

            <form action="update_product_staff.php" method="POST" enctype="multipart/form-data" class="space-y-8">
                <input type="hidden" name="product_id" value="<?= htmlspecialchars($product['product_id']) ?>">

                <!-- Product Info (Read-only) -->
                <div>
                    <h3 class="text-lg font-semibold text-gray-700 border-b pb-2 mb-4">Product Information (Read-only)</h3>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <p><strong class="text-gray-600">Brand:</strong> <?= htmlspecialchars($product['brand']) ?></p>
                        <p><strong class="text-gray-600">Model:</strong> <?= htmlspecialchars($product['model']) ?></p>
                        <p><strong class="text-gray-600">Storage:</strong> <?= htmlspecialchars($product['storage']) ?></p>
                        <p><strong class="text-gray-600">Stock:</strong> <?= htmlspecialchars($product['stock_quantity']) ?></p>
                    </div>
                </div>

                <!-- Category (Editable) -->
                <div>
                    <label for="category" class="block text-sm font-medium text-gray-700 mb-2">Category</label>
                    <select id="category" name="category" class="w-full p-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?= htmlspecialchars($cat) ?>" <?= ($product['product'] == $cat) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($cat) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <!-- Images (Editable) -->
                <div>
                    <h3 class="text-lg font-semibold text-gray-700 border-b pb-2 mb-4">Product Images</h3>
                    <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-5 gap-4">
                        <?php for ($i = 1; $i <= 5; $i++): ?>
                            <div class="image-upload-wrapper">
                                <label class="block text-sm font-medium text-gray-700 mb-2">Image <?= $i ?></label>
                                <div class="image-preview-container rounded-lg flex items-center justify-center bg-gray-50" id="preview-container-<?= $i ?>">
                                    <?php if (!empty($product['image' . $i])): ?>
                                        <img src="<?= htmlspecialchars($product['image' . $i]) ?>" class="image-preview rounded-lg" id="preview-<?= $i ?>">
                                        <div class="remove-image-btn" onclick="removeImage(<?= $i ?>)">&times;</div>
                                    <?php else: ?>
                                        <i class="fas fa-image text-3xl text-gray-400"></i>
                                    <?php endif; ?>
                                </div>
                                <input type="file" name="image<?= $i ?>" id="image-input-<?= $i ?>" class="hidden" accept="image/*" onchange="previewFile(this, <?= $i ?>)">
                                <input type="hidden" name="remove_image<?= $i ?>" id="remove-image-input-<?= $i ?>" value="0">
                                <button type="button" onclick="document.getElementById('image-input-<?= $i ?>').click()" class="mt-2 w-full text-sm bg-gray-200 text-gray-700 px-3 py-1.5 rounded-md hover:bg-gray-300">
                                    Choose File
                                </button>
                            </div>
                        <?php endfor; ?>
                    </div>
                </div>

                <!-- Submit Button -->
                <div class="flex justify-end pt-6 border-t">
                    <button type="submit" class="bg-blue-600 text-white font-bold py-3 px-8 rounded-lg hover:bg-blue-700 transition-colors shadow-md hover:shadow-lg">
                        Update Product
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Update Confirmation Modal -->
    <div id="updateConfirmationModal" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center hidden z-50">
      <div class="bg-white rounded-2xl shadow-2xl p-8 max-w-md w-full mx-4">
        <div class="text-center">
          <div class="mx-auto flex items-center justify-center h-12 w-12 rounded-full bg-blue-100 mb-4">
            <i class="fas fa-save text-blue-600 text-xl"></i>
          </div>
          <h3 class="text-xl font-bold mb-4 text-gray-900">Confirm Update</h3>
          <p class="mb-8 text-gray-600">Are you sure you want to save these changes to the product?</p>
          <div class="flex justify-center space-x-4">
            <button type="button" id="cancelUpdate" class="px-6 py-3 bg-gray-200 text-gray-800 rounded-lg hover:bg-gray-300 transition-all duration-300 font-medium">Cancel</button>
            <button type="button" id="confirmUpdate" class="px-6 py-3 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition-all duration-300 font-medium shadow-md hover:shadow-lg">Confirm Update</button>
          </div>
        </div>
      </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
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
            if (timeElement) timeElement.textContent = timeString;
            const dateString = now.toLocaleDateString('en-US', { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' });
            const dateElement = document.getElementById('currentDate');
            if (dateElement) dateElement.textContent = dateString;
          }
          setInterval(updateTime, 1000);
          updateTime(); // Initial call
        });

        function previewFile(input, index) {
            const file = input.files[0];
            const previewContainer = document.getElementById(`preview-container-${index}`);
            
            if (file) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    previewContainer.innerHTML = `
                        <img src="${e.target.result}" class="image-preview rounded-lg" id="preview-${index}">
                        <div class="remove-image-btn" onclick="removeImage(${index})">&times;</div>
                    `;
                }
                reader.readAsDataURL(file);
                document.getElementById(`remove-image-input-${index}`).value = '0';
            }
        }

        function removeImage(index) {
            const previewContainer = document.getElementById(`preview-container-${index}`);
            const imageInput = document.getElementById(`image-input-${index}`);
            const removeImageInput = document.getElementById(`remove-image-input-${index}`);

            previewContainer.innerHTML = '<i class="fas fa-image text-3xl text-gray-400"></i>';
            imageInput.value = ''; // Clear the file input
            removeImageInput.value = '1'; // Mark for removal on server
        }

        document.addEventListener('DOMContentLoaded', function() {
            const form = document.querySelector('form');
            const modal = document.getElementById('updateConfirmationModal');
            const confirmBtn = document.getElementById('confirmUpdate');
            const cancelBtn = document.getElementById('cancelUpdate');

            if (form && modal && confirmBtn && cancelBtn) {
                form.addEventListener('submit', function(e) {
                    e.preventDefault(); // Prevent the form from submitting immediately
                    modal.classList.remove('hidden'); // Show the modal
                });

                confirmBtn.addEventListener('click', function() {
                    form.submit(); // Manually submit the form
                });

                cancelBtn.addEventListener('click', function() {
                    modal.classList.add('hidden'); // Hide the modal
                });
            }
        });
    </script>
</body>
</html>