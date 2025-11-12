<?php
ob_start();

/**
 * Custom error handler to catch fatal errors and return a JSON response.
 * This prevents broken HTML from being sent to the client on a fatal error.
 */
function handleFatalError() {
    $error = error_get_last();
    if ($error !== null && in_array($error['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR])) {
        // If output has already started, it's too late to send headers.
        if (headers_sent()) {
            return;
        }
        
        if (ob_get_length()) ob_clean(); // Clear any partial output.
        
        header('Content-Type: application/json', true, 500);
        echo json_encode([ //NOSONAR
            'success' => false,
            'message' => 'Fatal error: ' . $error['message'],
            'file' => $error['file'],
            'line' => $error['line']
        ]);
        exit;
    }
}
register_shutdown_function('handleFatalError');

// API endpoint for handling reservations
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Clear any previous output
    ob_clean();

    // Include PHPMailer for sending emails
    require_once 'phpmailer/PHPMailer-master/src/Exception.php';
    require_once 'phpmailer/PHPMailer-master/src/PHPMailer.php';
    require_once 'phpmailer/PHPMailer-master/src/SMTP.php';

    header('Content-Type: application/json');
    
    // Enable error logging
    error_reporting(E_ALL);
    ini_set('display_errors', 0);
    ini_set('log_errors', 1);
    ini_set('error_log', 'logs/php_errors.log'); // Ensure this directory is writable
    
    try {
        // Use PHPMailer classes
        

        // Log the incoming request
        error_log("=== RESERVATION REQUEST STARTED ===");
        
        // Check if required files exist
        if (!file_exists('db.php')) {
            throw new Exception('Database configuration file not found');
        }
        if (!file_exists('functions.php')) {
            throw new Exception('Functions file not found');
        }
        
        require_once 'db.php';
        require_once 'functions.php';
        
        // Handle FormData instead of JSON
        $data = $_POST;
        error_log("Form data received: " . print_r($data, true));
        
        // --- Robust File Upload Handling ---
        $proofOfPaymentFilename = '';
        if (isset($_FILES['proof_of_payment']) && $_FILES['proof_of_payment']['error'] === UPLOAD_ERR_OK) {
            $uploadDir = 'uploads/proof_of_payment/';
            if (!file_exists($uploadDir)) {
                if (!mkdir($uploadDir, 0775, true)) {
                    throw new Exception('Failed to create upload directory.');
                }
            }
            
            $file = $_FILES['proof_of_payment'];
            
            // Server-side file type validation
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $mimeType = finfo_file($finfo, $file['tmp_name']);
            finfo_close($finfo);
            
            $allowedMimeTypes = ['image/jpeg', 'image/png', 'image/gif'];
            if (!in_array($mimeType, $allowedMimeTypes)) {
                throw new Exception('Invalid file type. Only JPG, PNG, and GIF are allowed.');
            }
            
            $maxFileSize = 5 * 1024 * 1024; // 5MB
            if ($file['size'] > $maxFileSize) {
                throw new Exception('File size too large. Maximum size is 5MB.');
            }
            
            // Sanitize filename and create a unique name
            $safeExtension = pathinfo($file['name'], PATHINFO_EXTENSION);
            $proofOfPaymentFilename = uniqid('proof_', true) . '.' . $safeExtension;
            $uploadPath = $uploadDir . $proofOfPaymentFilename;
            
            if (!move_uploaded_file($file['tmp_name'], $uploadPath)) {
                // Provide more context for the error log
                throw new Exception('Failed to move uploaded file. Check permissions for ' . $uploadDir);
            }
        }

        // Sanitize and validate input data
        $sanitized_data = array();
        
        // Handle product_ids (comma-separated string)
        $productIdsString = isset($data['product_ids']) ? $data['product_ids'] : '';
        $sanitized_data['product_ids'] = array_filter(explode(',', $productIdsString), function($id) {
            return !empty(trim($id));
        });
        
        $sanitized_data['name'] = htmlspecialchars(trim($data['name'] ?? ''), ENT_QUOTES, 'UTF-8');
        $sanitized_data['contact_number'] = preg_replace('/[^0-9]/', '', $data['contact_number'] ?? '');
        $sanitized_data['address'] = htmlspecialchars(trim($data['address'] ?? ''), ENT_QUOTES, 'UTF-8');
        $sanitized_data['email'] = filter_var($data['email'] ?? '', FILTER_SANITIZE_EMAIL);
        $sanitized_data['reservation_fee'] = floatval($data['reservation_fee'] ?? 0);
        $sanitized_data['proof_of_payment'] = $proofOfPaymentFilename;

        // Validate product selection count (1-5 products)
        if (count($sanitized_data['product_ids']) < 1 || count($sanitized_data['product_ids']) > 5) {
            throw new Exception("Please select between 1 and 5 products for reservation");
        }

        // Additional validation
        if (!filter_var($sanitized_data['email'], FILTER_VALIDATE_EMAIL)) {
            throw new Exception("Invalid email format");
        }

        if (!preg_match('/^[0-9]{11}$/', $sanitized_data['contact_number'])) {
            throw new Exception("Invalid contact number format");
        }

        $conn = getConnection();
        if (!$conn) {
            throw new Exception('Database connection failed');
        }

        // Check if all products exist and get their details
        $placeholders = str_repeat('?,', count($sanitized_data['product_ids']) - 1) . '?';
        
        $checkProduct = $conn->prepare("SELECT product_id, product, brand, model, selling_price, image1, stock_quantity FROM products WHERE product_id IN ($placeholders) AND (archived IS NULL OR archived = 0)");
        $checkProduct->execute($sanitized_data['product_ids']);
        $result = $checkProduct->fetchAll(PDO::FETCH_ASSOC);
        
        if (count($result) !== count($sanitized_data['product_ids'])) {
            // Find which products are missing
            $found_ids = array_column($result, 'product_id');
            $missing_ids = array_diff($sanitized_data['product_ids'], $found_ids);
            throw new Exception("One or more selected products are invalid. Missing IDs: " . implode(', ', $missing_ids));
        }

        // Check for stock quantity
        $outOfStockItems = [];
        foreach ($result as $product) {
            if ((int)$product['stock_quantity'] <= 0) {
                $outOfStockItems[] = htmlspecialchars($product['product'] . ' ' . $product['model']);
            }
        }
        if (!empty($outOfStockItems)) {
            throw new Exception("The following items are out of stock and cannot be reserved: " . implode(', ', $outOfStockItems));
        }

        // Check if any product requires payment (above 1000)
        $paymentRequired = false;
        $productsAbove1000 = [];
        foreach ($result as $row) {
            if (floatval($row['selling_price']) > 1000) {
                $paymentRequired = true;
                $productsAbove1000[] = $row;
            }
        }
        $checkProduct->closeCursor();

        // Validate required fields (after determining if payment is required)
        $required_fields = ['product_ids', 'name', 'contact_number', 'address', 'email'];
        if ($paymentRequired && empty($sanitized_data['proof_of_payment'])) {
            $required_fields[] = 'proof_of_payment';
        }
        
        $missing_fields = [];
        foreach ($required_fields as $field) {
            if (empty($sanitized_data[$field])) {
                $missing_fields[] = ucwords(str_replace('_', ' ', $field));
            }
        }
        if (!empty($missing_fields)) {
            throw new Exception("Please fill in all required fields. Missing: " . implode(', ', $missing_fields));
        }

        // Validate reservation fee if payment is required
        if ($paymentRequired) {
            if (empty($sanitized_data['reservation_fee'])) {
                throw new Exception("Reservation fee is required for products above ₱1,000");
            }
            
            $reservationFee = $sanitized_data['reservation_fee'];
            $countAbove1000 = count($productsAbove1000);
            $minPayment = $countAbove1000 * 500; // ₱500 minimum per item
            $totalAmount = $countAbove1000 * 1000; // ₱1,000 total per item
            
            if ($reservationFee < $minPayment) {
                throw new Exception("Minimum reservation fee is ₱" . number_format($minPayment, 2) . " (₱500 per product × {$countAbove1000} products)");
            }
            
            if ($reservationFee > $totalAmount) {
                throw new Exception("Reservation fee cannot exceed ₱" . number_format($totalAmount, 2) . " (₱1,000 per product × {$countAbove1000} products)");
            }
        }

        // Check for existing pending reservations
        $checkReservation = $conn->prepare("
            SELECT reservation_id 
            FROM reservations 
            WHERE email = ? 
            AND status = 'pending' 
            AND reservation_date >= CURDATE() - INTERVAL 7 DAY
        ");

        $checkReservation->execute([$sanitized_data['email']]);
        $reservationResult = $checkReservation->fetchAll(PDO::FETCH_ASSOC);
        
        if (count($reservationResult) > 0) {
            echo json_encode([
                'success' => false,
                'message' => 'You already have a pending reservation. Please wait for it to be processed or contact support.',
                'show_modal' => 'existing_reservation'
            ]);
            exit;
        }
        $checkReservation->closeCursor();

        // Prepare product data for insertion
        $productData = [
            'product_id_1' => null, 'product_id_2' => null, 'product_id_3' => null, 'product_id_4' => null, 'product_id_5' => null,
            'product_name_1' => null, 'product_name_2' => null, 'product_name_3' => null, 'product_name_4' => null, 'product_name_5' => null,
            'product_brand_1' => null, 'product_brand_2' => null, 'product_brand_3' => null, 'product_brand_4' => null, 'product_brand_5' => null,
            'product_model_1' => null, 'product_model_2' => null, 'product_model_3' => null, 'product_model_4' => null, 'product_model_5' => null,
            'product_price_1' => null, 'product_price_2' => null, 'product_price_3' => null, 'product_price_4' => null, 'product_price_5' => null
        ];

        // Use the product details from the previous query
        $productDetails = $result;
        $totalProductValue = 0;

        // Fill in product data for selected products
        for ($i = 0; $i < count($productDetails) && $i < 5; $i++) {
            $product = $productDetails[$i];
            $index = $i + 1;
            
            $productData["product_id_$index"] = $product['product_id'];
            $productData["product_name_$index"] = $product['product'];
            $productData["product_brand_$index"] = $product['brand'];
            $productData["product_model_$index"] = $product['model'];
            $productData["product_price_$index"] = $product['selling_price'];
            $totalProductValue += floatval($product['selling_price']);
        }

        // Use the fee submitted by the client, which has already been validated
        $reservationFee = $sanitized_data['reservation_fee'];
        
        // Calculate remaining fee based on total value and submitted fee
        $remainingReservationFee = $totalProductValue - $reservationFee;

        // Generate next reservation_id
        $getMaxIdStmt = $conn->prepare("SELECT MAX(reservation_id) as max_id FROM reservations");
        $getMaxIdStmt->execute();
        $maxIdResult = $getMaxIdStmt->fetch(PDO::FETCH_ASSOC);
        $newReservationId = ($maxIdResult['max_id'] ?? 0) + 1;
        $getMaxIdStmt->closeCursor();

        // Insert single reservation with all products
        $stmt = $conn->prepare("
            INSERT INTO reservations (
                reservation_id,
                name,
                contact_number,
                address,
                email,
                reservation_date,
                reservation_time,
                status,
                proof_of_payment,
                reservation_fee,
                remaining_reservation_fee,
                product_count,
                product_id_1, product_id_2, product_id_3, product_id_4, product_id_5,
                product_name_1, product_name_2, product_name_3, product_name_4, product_name_5,
                product_brand_1, product_brand_2, product_brand_3, product_brand_4, product_brand_5,
                product_model_1, product_model_2, product_model_3, product_model_4, product_model_5,
                product_price_1, product_price_2, product_price_3, product_price_4, product_price_5
            ) VALUES (
                ?, ?, ?, ?, ?, ?, ?, 'pending', ?, ?, ?, ?,
                ?, ?, ?, ?, ?,
                ?, ?, ?, ?, ?,
                ?, ?, ?, ?, ?,
                ?, ?, ?, ?, ?,
                ?, ?, ?, ?, ?
            )
        ");
        
        // Format date and time
        $reservation_date = date('Y-m-d');
        $reservation_time = date('H:i:s');
        
        $params = [
            $newReservationId,
            $sanitized_data['name'],
            $sanitized_data['contact_number'],
            $sanitized_data['address'],
            $sanitized_data['email'],
            $reservation_date,
            $reservation_time,
            $sanitized_data['proof_of_payment'],
            $reservationFee,
            $remainingReservationFee,
            count($sanitized_data['product_ids']),
            // Product IDs
            $productData['product_id_1'], $productData['product_id_2'], $productData['product_id_3'], $productData['product_id_4'], $productData['product_id_5'],
            // Product names
            $productData['product_name_1'], $productData['product_name_2'], $productData['product_name_3'], $productData['product_name_4'], $productData['product_name_5'],
            // Product brands
            $productData['product_brand_1'], $productData['product_brand_2'], $productData['product_brand_3'], $productData['product_brand_4'], $productData['product_brand_5'],
            // Product models
            $productData['product_model_1'], $productData['product_model_2'], $productData['product_model_3'], $productData['product_model_4'], $productData['product_model_5'],
            // Product prices
            $productData['product_price_1'], $productData['product_price_2'], $productData['product_price_3'], $productData['product_price_4'], $productData['product_price_5']
        ];

        if (!$stmt->execute($params)) {
            $errorInfo = $stmt->errorInfo();
            throw new Exception("Database execute error: " . implode(" ", $errorInfo));
        }

        // Send confirmation email to the customer
        $emailData = [
            'reservation_id' => $newReservationId,
            'name' => $sanitized_data['name'],
            'email' => $sanitized_data['email'],
            'reservation_fee' => $reservationFee,
            'remaining_fee' => $remainingReservationFee,
        ];
        // The $productDetails array is already fetched from the product check query ($result)
        sendReservationReceivedEmail($emailData, $result);



        echo json_encode([
            'success' => true,
            'message' => 'Reservation created successfully',
            'reservation_id' => $newReservationId,
            'product_count' => count($sanitized_data['product_ids']),
            'reservation_fee' => $reservationFee,
            'remaining_fee' => $remainingReservationFee
        ]);

        $stmt->closeCursor();
        $conn = null; // Close PDO connection
        error_log("=== RESERVATION SUCCESSFUL ===");
        exit;
        
    } catch (Exception $e) {
        // Log the error
        error_log(sprintf(
            "Reservation Error: %s in %s on line %d. Data: %s",
            $e->getMessage(),
            $e->getFile(),
            $e->getLine(),
            json_encode($data ?? [])
        ));

        // Clear any output buffer
        if (ob_get_length()) ob_clean();
        
        // Ensure proper JSON response
        http_response_code(400); // Bad Request
        $response = ['success' => false, 'message' => $e->getMessage()];
        $json_response = json_encode($response);
        if ($json_response === false) {
            error_log("JSON encode error: " . json_last_error_msg());
            $json_response = json_encode([
                'success' => false,
                'message' => 'Server error occurred'
            ]);
        }
        
        echo $json_response;
        exit;
    }
}

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

/**
 * Sends a notification email to the customer when a reservation is received.
 *
 * @param array $reservation The reservation details.
 * @param array $productDetails The details of the reserved products.
 * @return void
 */
function sendReservationReceivedEmail(array $reservation, array $productDetails): void {
    $mail = new PHPMailer(true);

    try {
        // Server settings from approve_users.php
        $mail->isSMTP();
        $mail->Host = 'smtp.gmail.com';
        $mail->SMTPAuth = true;
        $mail->Username = 'bisligicenter@gmail.com';
        $mail->Password = 'bdeypqafizvwarqz'; // App-specific password
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port = 587;

        // Recipients
        $mail->setFrom('bisligicenter@gmail.com', 'Bislig iCenter');
        $mail->addAddress($reservation['email'], $reservation['name']);

        // Collect product names into an HTML list
        $productList = '<ul>';
        foreach ($productDetails as $product) {
            $productName = htmlspecialchars($product['product'] . ' ' . $product['model']);
            $productList .= '<li>' . $productName . '</li>';
        }
        $productList .= '</ul>';

        // Content
        $mail->isHTML(true);
        $mail->Subject = 'Your Reservation has been Received!';
        $safeName = htmlspecialchars($reservation['name']);
        $safeReservationId = htmlspecialchars($reservation['reservation_id']);

        $mail->Body = "
            <div style='font-family: Arial, sans-serif; line-height: 1.6;'>
                <h2>Hi {$safeName},</h2>
                <p>Thank you for your reservation! We have received it and it is now being processed. Your Reservation ID is <strong>{$safeReservationId}</strong>.</p>
                <p><strong>Reserved Items:</strong></p>
                {$productList}
                <p>We will notify you again once your reservation is confirmed and ready for collection. Please wait for our confirmation message before visiting the store.</p>
                <p>If you have any questions, feel free to reply to this email or contact our support team.</p>
                <br>
                <p>Thank you for choosing Bislig iCenter!</p>
                <p><strong>Bislig iCenter Team</strong></p>
            </div>
        ";

        $mail->send();
        error_log("Reservation received email sent successfully to " . $reservation['email']);
    } catch (Exception $e) {
        error_log("Mailer Error for new reservation {$reservation['reservation_id']}: " . $mail->ErrorInfo);
    }
}
// Ensure no further output for POST requests
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    exit;
}

require_once 'functions.php';
require_once 'db.php';

// Get existing reservations for display
$conn = getConnection();
$query = "SELECT * FROM reservations ORDER BY reservation_date DESC, reservation_time DESC";
$stmt = $conn->query($query);
$reservations = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>BiSLIG iCENTER</title>
  <script src="https://cdn.tailwindcss.com/3.4.16"></script>
    <link rel="icon" type="image/png" href="images/iCenter.png">
  <link rel="shortcut icon" type="image/png" href="images/iCenter.png">
  <link rel="apple-touch-icon" href="images/iCenter.png">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css"/>
    <link rel="stylesheet" href="kiosk.css">
    <style>
    body {
      font-family: 'Inter', sans-serif;
      background: #d7d7d7 !important;
      color: #000;
      min-height: 100vh;
            margin: 0;
            padding: 0;
    }
    
    /* Main Container */
    .reservations-container {
      max-width: 1600px;
      margin: 0 auto;
      padding: 16px 32px;
    }
    
    /* Page Header */
    .page-header {
      text-align: center;
      margin-bottom: 24px;
      background: #000;
      padding: 32px 32px;
      border-radius: 24px;
      box-shadow: 0 8px 32px rgba(0,0,0,0.08);
      border: 2px solid #000;
        }

    .page-header h1 {
      font-family: 'Inter', sans-serif;
      font-size: 46px;
      color: #fff;
      margin-bottom: 16px;
      font-weight: 700;
            position: relative;
      display: inline-block;
      padding-bottom: 16px;
        } 

    .page-header h1::after {
      content: '';
            position: absolute;
      bottom: 0;
      left: 50%;
      transform: translateX(-50%);
      width: 100px;
      height: 4px;
      background: #fff;
      border-radius: 2px;
    }
    
    .page-header p {
      font-size: 18px;
      color: #fff;
      max-width: 600px;
      margin: 0 auto;
      line-height: 1.6;
    }
    
    /* Reservation Form */
        .reservation-form {
      margin-bottom: 48px;
        }

        .reservation-form h2 {
      font-family: 'Inter', sans-serif;
            font-size: 32px;
      color: #000;
      margin-bottom: 32px;
            text-align: center;
      font-weight: 700;
            position: relative;
            padding-bottom: 16px;
        }

        .reservation-form h2::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 50%;
            transform: translateX(-50%);
            width: 80px;
      height: 3px;
      background: #000;
            border-radius: 2px;
        }

    /* Notice Section */
    .reservation-notice {
      background: #ffffff;
      padding: 40px;
      border-radius: 24px;
      margin-bottom: 48px;
      box-shadow: 0 10px 30px rgba(0,0,0,0.07);
      max-width: 1000px;
      margin-left: auto;
      margin-right: auto;
      text-align: center;
    }

    .reservation-notice h2 {
      color: #000;
      margin-bottom: 8px;
      font-size: 32px;
      font-weight: 800;
    }

    .reservation-notice > p {
      color: #555;
      font-size: 18px;
      margin-bottom: 40px;
    }

    .steps-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
      gap: 24px;
      text-align: left;
    }

    .step-card {
      background: #f8fafc;
      padding: 24px;
      border-radius: 16px;
      border: 1px solid #e2e8f0;
      transition: all 0.3s ease;
    }

    .step-card:hover {
      transform: translateY(-5px);
      box-shadow: 0 8px 20px rgba(0,0,0,0.06);
      border-color: #cbd5e1;
    }

    .step-card .step-icon {
      font-size: 16px;
      font-weight: 700;
      color: #fff;
      background: #000;
      width: 32px;
      height: 32px;
      border-radius: 50%;
      display: flex;
      align-items: center;
      justify-content: center;
      margin-bottom: 16px;
    }
    
    /* Step Indicator */
    .step-indicator {
      display: flex;
      justify-content: center;
      margin-bottom: 40px;
      gap: 24px;
      flex-wrap: wrap;
        }

    .step {
      display: flex;
      align-items: center;
      gap: 12px;
      padding: 16px 24px;
      background: #fff;
            border: 2px solid #000;
            border-radius: 16px;
      font-weight: 600;
      color: #000;
            transition: all 0.3s ease;
      cursor: default;
        }

    .step.active {
      background: #000;
      color: #fff;
      border-color: #000;
      box-shadow: 0 4px 16px rgba(0,0,0,0.15);
        }

    .step i {
      font-size: 18px;
        }

    /* Form Steps */
    .form-step {
      display: none;
        }

    .form-step.active {
      display: block;
        }

    /* Product Selector */
    .product-selector {
            background: #fff;
      border: 2px solid #000;
      border-radius: 20px;
      padding: 40px;
      box-shadow: 0 8px 24px rgba(0,0,0,0.08);
        }

    /* Selection Counter */
    #selectionCounter {
            background: #000;
            color: #fff;
      padding: 20px 32px;
      border-radius: 16px;
      margin-bottom: 24px;
      display: flex;
      justify-content: space-between;
      align-items: center;
      box-shadow: 0 6px 20px rgba(0,0,0,0.15);
        }

    /* Category Sections */
    .product-category-section {
      margin-bottom: 40px;
        }

    /* Category Buttons Container */
    .category-buttons-container {
      display: flex;
      flex-wrap: wrap;
      gap: 12px;
      margin-bottom: 24px;
      justify-content: center;
    }

    .category-heading {
      background: linear-gradient(135deg, #000 0%, #222 100%);
      color: #fff;
      border: 2px solid transparent;
      border-radius: 16px;
      padding: 8px 16px;
      font-size: 13px;
      font-weight: 700;
      cursor: pointer;
      transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
      box-shadow: 0 4px 12px rgba(0,0,0,0.25);
      position: relative;
      overflow: hidden;
      letter-spacing: 0.5px;
      display: flex;
      align-items: center;
      gap: 8px;
      white-space: nowrap;
      min-width: fit-content;
        }

    .category-heading:hover,
    .category-heading.active {
      background: linear-gradient(135deg, #222 0%, #000 100%);
      color: #fff;
      border-color: rgba(255, 255, 255, 0.2);
      transform: translateY(-2px);
      box-shadow: 0 6px 16px rgba(0, 0, 0, 0.3);
        }

    /* Product Grid */
    .product-grid {
      display: grid;
      grid-template-columns: repeat(auto-fill, minmax(420px, 1fr));
      gap: 40px;
    }
    
    /* Product Cards */
    .product-card {
      background: #fff;
      border: 2px solid #000;
      border-radius: 20px;
            padding: 40px;
      transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
      cursor: pointer;
      position: relative;
      box-shadow: 0 6px 20px rgba(0,0,0,0.08);
      overflow: hidden;
    }
    
    .product-card:hover {
      transform: translateY(-8px);
      box-shadow: 0 16px 40px rgba(0,0,0,0.15);
      border-color: #000;
    }
    
    .product-card.selected {
      border-color: #000;
      box-shadow: 0 8px 24px rgba(0,0,0,0.15);
      transform: translateY(-4px);
    }

    .product-card.selected .selection-indicator {
      opacity: 1;
      transform: scale(1);
    }

    .selection-indicator {
      position: absolute;
      top: 16px;
      left: 16px;
      font-size: 24px;
      color: #fff;
      background-color: #007dd1;
      border-radius: 50%;
      width: 32px;
      height: 32px;
      display: flex;
      align-items: center;
      justify-content: center;
      z-index: 3;
      opacity: 0;
      transform: scale(0.5);
      transition: all 0.3s cubic-bezier(0.175, 0.885, 0.32, 1.275);
        }

    /* Status Badge */
    .product-card .status-badge {
      position: absolute;
      top: 16px;
      right: 16px;
      padding: 6px 12px;
      border-radius: 12px;
      font-size: 11px;
            font-weight: 600;
      text-transform: uppercase;
      z-index: 2;
      background: #000;
      color: #fff;
        }

    .product-card.available .status-badge {
      background: #000;
      color: #fff;
        }

    .product-card.unavailable .status-badge {
      background: #fff;
            color: #000;
      border: 1px solid #000;
        }

    /* Checkbox */
    .product-card .product-checkbox {
      position: absolute;
      top: 16px;
      left: 16px;
      width: 20px;
      height: 20px;
      cursor: pointer;
      z-index: 2;
        }

    /* Product Image */
    .product-card .product-image {
      text-align: center;
      margin: 20px 0;
      display: flex;
      align-items: center;
      justify-content: center;
      height: 340px;
    }

    .product-card .product-image img {
      width: 320px;
      height: 320px;
      object-fit: contain;
      border-radius: 16px;
      background: #fff;
      padding: 16px;
      transition: transform 0.3s ease;
      display: block;
      margin: 0 auto;
    }

    .product-card:hover .product-image img {
            transform: scale(1.05);
        }

    /* Product Details */
    .product-card .product-details {
      text-align: center;
        }

    .product-card h4 {
      margin: 0 0 12px 0;
      font-size: 20px;
            font-weight: 600;
            color: #000;
    }
    
    .product-card p {
      margin: 0 0 6px 0;
      color: #222;
      font-size: 14px;
    }
    
    .product-card .price {
      background: #000;
      color: #fff;
      padding: 12px 20px;
            border-radius: 12px;
      font-weight: bold;
      font-size: 18px;
            margin-top: 16px;
      display: inline-block;
    }
    
    /* Form Sections */
    .form-section {
      background: #fff;
      border: 2px solid #000;
      border-radius: 20px;
      padding: 40px;
      margin-bottom: 32px;
      box-shadow: 0 8px 24px rgba(0,0,0,0.08);
            }

    .form-section h3 {
      color: #000;
      margin-bottom: 28px;
      font-size: 24px;
      font-weight: 700;
                text-align: center;
      border-bottom: 3px solid #000;
      padding-bottom: 16px;
            }

    /* Form Groups */
    .form-group {
      margin-bottom: 24px;
            }

    .form-group label {
      display: block;
      margin-bottom: 8px;
      font-weight: 600;
      color: #000;
      font-size: 14px; /* Slightly smaller label */
      text-transform: uppercase; /* Uppercase labels */
      letter-spacing: 0.5px; /* Add some letter spacing */
            }

            .form-group input,
            .form-group textarea,
            .form-group select {
      width: 100%;
      padding: 18px 20px; /* Increased padding for a taller field */
      border: 2px solid #d1d5db; /* Softer default border color */
      border-radius: 12px;
                font-size: 16px;
      transition: all 0.2s ease-in-out; /* Faster transition */
      background: #fff;
      color: #000;
        }

    .form-group input:focus,
    .form-group textarea:focus,
    .form-group select:focus {
      outline: none;
      border-color: #000; /* Black border on focus */
      box-shadow: 0 0 0 4px rgba(0, 0, 0, 0.05); /* Enhanced focus shadow */
    }
    
    .form-group input[readonly] {
            background: #f8f9fa;
            color: #666;
    }
    
    /* Error states for form fields */
    .form-group input.error,
    .form-group textarea.error,
    .form-group select.error {
        border-color: #dc3545 !important;
        box-shadow: 0 0 0 3px rgba(220, 53, 69, 0.1) !important;
    }
    
    .form-group .error-message {
        color: #dc3545;
        font-size: 14px;
        margin-top: 5px;
        display: none;
    }
    
    .form-group .error-message.show {
        display: block;
    }
    
    /* Form Row */
    .form-row {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
      gap: 32px;
      margin-bottom: 24px;
        }

    /* Buttons */
    .next-btn,
    .prev-btn,
    .submit-btn {
      background: #000;
      color: #fff;
            border: none;
      border-radius: 16px;
      padding: 16px 32px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
      text-transform: uppercase;
      letter-spacing: 1px;
      box-shadow: 0 6px 20px rgba(0,0,0,0.15);
      display: inline-flex;
      align-items: center;
      gap: 8px;
        }

    .next-btn:hover,
    .submit-btn:hover {
            transform: translateY(-2px);
      box-shadow: 0 8px 28px rgba(0,0,0,0.18);
      background: #222;
        }

    .prev-btn {
      background: #fff;
      color: #000;
      border: 2px solid #000;
      box-shadow: 0 6px 20px rgba(0,0,0,0.08);
        }

    .prev-btn:hover {
      background: #000;
      color: #fff;
      transform: translateY(-2px);
      box-shadow: 0 8px 28px rgba(0,0,0,0.18);
        }

    /* Checkbox Container */
    .checkbox-container {
            display: flex;
      align-items: flex-start;
      gap: 12px;
      padding: 24px;
      background: #fff;
      border-radius: 16px;
      border: 2px solid #000;
        }

    .checkbox-container input[type="checkbox"] {
      margin-top: 4px;
      transform: scale(1.2);
      accent-color: #000;
      border: 2px solid #000;
      border-radius: 4px;
      cursor: pointer;
      width: 20px;
      height: 20px;
      min-width: 20px;
      min-height: 20px;
        }

    .checkbox-container label {
            font-size: 16px;
      line-height: 1.6;
      color: #000;
      cursor: pointer;
      margin: 0;
        }

    .checkbox-container a {
            color: #000;
      text-decoration: underline;
            font-weight: 600;
    }
    
    /* Field Messages */
    .field-message {
      margin-top: 8px;
                font-size: 14px;
      color: #222;
            }

    /* Payment Messages */
    .payment-message,
    .balance-message {
      margin-top: 8px;
                font-size: 14px;
      padding: 8px 12px;
            border-radius: 8px;
      background: #fff;
      color: #000;
      border: 1px solid #000;
        }
    
    .payment-message.error,
    .balance-message.negative {
      background: #fff;
      color: #dc3545;
      border: 1px solid #dc3545;
        }

    .balance-message.positive {
      background: #fff;
      color: #28a745;
      border: 1px solid #28a745;
    }
    
    .balance-message.zero {
      background: #fff;
      color: #007dd1;
      border: 1px solid #007dd1;
        }

    /* Image Preview */
    #imagePreview {
      margin-top: 16px;
      text-align: center;
        }

    #imagePreview img {
      max-width: 200px;
      max-height: 200px;
      border-radius: 12px;
      border: 2px solid #000;
        }

    #imagePreview button {
      margin-left: 12px;
      padding: 8px 16px;
      background: #000;
      color: #fff;
            border: none;
            border-radius: 8px;
            cursor: pointer;
    }
    
    /* Confirmation List */
    #confirmationList ul {
      list-style: none;
      padding: 0;
    }
    
    #confirmationList li {
      display: flex;
      align-items: center;
      gap: 32px;
      margin-bottom: 32px; /* Increased margin */
      background: #fff;
      border-radius: 16px;
      padding: 40px; /* Increased padding to make the card bigger */
      border: 2px solid #000;
    }

    #confirmationList ul {
      display: flex;
      flex-direction: column;
      align-items: stretch; /* Allow items to fill width */
        }

    #confirmationList img {
      width: 150px; /* Increased image size */
      height: 150px; /* Increased image size */
      object-fit: contain;
      border-radius: 12px;
      background: #fff;
      border: 1px solid #000;
        }

    /* Responsive Design */
    @media (max-width: 768px) {
      .reservations-container {
        padding: 20px 16px;
        }

      .page-header {
        padding: 32px 20px;
        }

      .page-header h1 {
        font-size: 32px;
        }

      .reservation-form {
        padding: 32px 20px;
        }

      .reservation-form h2 {
        font-size: 24px;
        }

      .step-indicator {
        flex-direction: column;
        gap: 16px;
      }
      
      .step {
        justify-content: center;
            }

      .product-grid {
        grid-template-columns: 1fr;
            }

            .form-row {
                grid-template-columns: 1fr;
                gap: 20px;
            }

      .next-btn,
      .prev-btn,
            .submit-btn {
        width: 100%;
            justify-content: center;
      }
      
      .category-buttons-container {
        gap: 8px;
        margin-bottom: 20px;
      }
      
      .category-heading {
        padding: 6px 12px;
        font-size: 12px;
      }
    }
    
    @media (max-width: 480px) {
      .category-buttons-container {
        gap: 6px;
        margin-bottom: 16px;
      }
      
      .category-heading {
        padding: 5px 10px;
        font-size: 11px;
      }
    }
    
    /* Hide search container in header */
    .search-container {
      display: none !important;
    }
    
    /* Header styling to match theme */
    header {
      background: #000 !important;
      box-shadow: none !important;
      border-bottom: none !important;
        }

    .menu-wrapper {
      display: flex;
      justify-content: center;
      align-items: center;
      flex: 1;
            }
    
    .menu-wrapper ul {
      display: flex;
      justify-content: center;
      align-items: center;
      gap: 32px;
      margin: 0;
      padding: 0;
      list-style: none;
      color: #fff;
    }
    
    .menu-wrapper ul li a {
      color: #fff !important;
    }
    
    .menu-bar {
            display: flex;
            align-items: center;
      justify-content: space-between;
      padding: 0 40px;
      height: 70px;
      transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
      position: relative;
      background: #000;
    }
    
    .menu-bar .logo {
      height: 60px;
      margin-right: 30px;
      border: 2px solid #fff;
      border-radius: 15px;
      padding: 8px;
      transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
      background: rgba(255, 255, 255, 0.08);
      position: relative;
      overflow: hidden;
      box-shadow: 0 4px 16px rgba(0, 0, 0, 0.15);
    }
    
    .menu-bar .logo:hover { 
      transform: scale(1.08) translateY(-3px);
      box-shadow: none;
      border-color: #fff;
      background: rgba(255, 255, 255, 0.12);
        }

    /* Modal Styles */
    .modal {
      display: none;
      position: fixed;
      z-index: 100000;
      left: 0;
      top: 0;
      width: 100%;
      height: 100%;
      overflow: auto;
      background-color: rgba(0, 0, 0, 0.5);
      backdrop-filter: blur(5px);
      animation: modalFadeIn 0.3s ease-out;
      pointer-events: auto;
    }
    
    /* Success Modal Specific Styles */
    #successModal {
      z-index: 999999 !important;
    }
    
    #successModal.show {
      display: block !important;
    }
    
    /* Force success modal to stay visible */
    #successModal[style*="display: block"] {
      display: block !important;
      visibility: visible !important;
      opacity: 1 !important;
      pointer-events: auto !important;
    }

    @keyframes modalFadeIn {
      from { 
        opacity: 0; 
        transform: scale(0.9);
      }
      to { 
        opacity: 1; 
        transform: scale(1);
      }
    }

    .modal.show {
      display: block !important;
      animation: modalFadeIn 0.3s ease-out;
      opacity: 1;
      visibility: visible;
    }

    .modal[style*="display: block"] {
      display: block !important;
      animation: modalFadeIn 0.3s ease-out;
      opacity: 1;
      visibility: visible;
    }
    
    /* Ensure modals are always on top */
    .modal {
      z-index: 100000 !important;
    }
    
    /* Modal content animation */
    .modal-content {
      animation: modalContentPopIn 0.3s ease-out;
    }
    
    @keyframes modalContentPopIn {
      from {
        opacity: 0;
        transform: scale(0.8) translateY(-50px);
      }
      to {
        opacity: 1;
        transform: scale(1) translateY(0);
      }
    }

    .modal-content {
      background: #fff;
      margin: 5% auto;
      padding: 0;
      border: 2px solid #000;
      border-radius: 20px;
      width: 90%;
      max-width: 500px;
      position: relative;
      animation: modalPopIn 0.3s ease-out;
      box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
      overflow: hidden;
      pointer-events: auto;
    }

    @keyframes modalPopIn {
      from {
        opacity: 0;
        transform: scale(0.8) translateY(-50px);
      }
      to {
        opacity: 1;
        transform: scale(1) translateY(0);
      }
    }

    .modal-header {
      background: #000;
      color: #fff;
      padding: 20px 30px;
      border-bottom: 2px solid #000;
      position: relative;
    }

    .modal-header h2,
    .modal-header h3 {
      margin: 0;
      font-size: 24px;
      font-weight: 700;
      color: #fff;
    }

    .modal-body {
      padding: 30px;
      color: #333;
      line-height: 1.6;
    }

    .modal-footer {
      padding: 20px 30px;
      background: #f8f9fa;
      border-top: 1px solid #e9ecef;
      text-align: center;
    }

    .modal .close {
      position: absolute;
      right: 20px;
      top: 20px;
      color: #fff;
      font-size: 28px;
      font-weight: bold;
      cursor: pointer;
      background: #000;
      border: 2px solid #fff;
      border-radius: 50%;
      width: 40px;
      height: 40px;
      display: flex;
      align-items: center;
      justify-content: center;
      transition: all 0.3s ease;
      z-index: 100001;
    }

    .modal .close:hover,
    .modal .close:focus {
      color: #fff;
      background: #333;
      transform: scale(1.1) rotate(90deg);
      box-shadow: 0 4px 16px rgba(0,0,0,0.3);
    }

    .modal-btn {
      background: #000;
      color: #fff;
      border: none;
      border-radius: 12px;
      padding: 12px 24px;
      font-size: 16px;
      font-weight: 600;
      cursor: pointer;
      transition: all 0.3s ease;
      text-transform: uppercase;
      letter-spacing: 1px;
      margin: 0 8px;
      min-width: 120px;
    }

    .modal-btn:hover {
      background: #333;
      transform: translateY(-2px);
      box-shadow: 0 6px 20px rgba(0,0,0,0.2);
    }

    .modal-btn.cancel-btn {
      background: #6c757d;
    }

    .modal-btn.cancel-btn:hover {
      background: #5a6268;
    }

    .modal-btn.confirm-btn {
      background: #dc3545;
    }

    .modal-btn.confirm-btn:hover {
      background: #c82333;
    }

    /* Success Modal Specific Styles */
    .success-icon {
      color: #28a745;
      font-size: 48px;
      margin-bottom: 16px;
    }

    .warning-icon {
      color: #ffc107;
      font-size: 48px;
      margin-bottom: 16px;
    }

    .exclamation-triangle {
      color: #ffc107;
    }

    /* Responsive Modal */
    @media (max-width: 768px) {
      .modal-content {
        width: 95%;
        margin: 10% auto;
        border-radius: 16px;
      }

      .modal-header {
        padding: 16px 20px;
      }

      .modal-header h2,
      .modal-header h3 {
        font-size: 20px;
      }

      .modal-body {
        padding: 20px;
      }

      .modal-footer {
        padding: 16px 20px;
      }

      .modal .close {
        right: 15px;
        top: 15px;
        width: 35px;
        height: 35px;
        font-size: 24px;
      }

      .modal-btn {
        padding: 10px 20px;
        font-size: 14px;
        min-width: 100px;
        margin: 4px;
      }
    }
    
    /* Additional modal improvements */
    .modal-content {
      max-height: 90vh;
      overflow-y: auto;
    }
    
    .modal-body {
      max-height: 60vh;
      overflow-y: auto;
    }
    
    /* Terms modal specific styling */
    #termsModal .modal-body {
      max-height: 70vh;
      overflow-y: auto;
    }
    
    #termsModal .terms-content {
      line-height: 1.8;
    }
    
    #termsModal .terms-content h4 {
      color: #000;
      margin-top: 20px;
      margin-bottom: 10px;
      font-size: 18px;
      font-weight: 600;
    }
    
    #termsModal .terms-content ul {
      margin-bottom: 15px;
      padding-left: 20px;
    }
    
    #termsModal .terms-content li {
      margin-bottom: 8px;
      color: #333;
    }
    
    /* Form validation modal improvements */
    #formValidationModal .modal-body ul {
      max-height: 300px;
      overflow-y: auto;
    }
    
    #formValidationModal .modal-body li {
      padding: 8px 0;
      border-bottom: 1px solid #eee;
    }
    
    #formValidationModal .modal-body li:last-child {
      border-bottom: none;
    }


    </style>
</head>
<body>
<?php include 'kioskheader.php'; ?>
<?php include 'kioskmodals.php'; ?>

    <div class="reservations-container">
    <!-- Page Header -->
            <div class="page-header">
        <h1>RESERVATIONS</h1>
        <p>Reserve your favorite products with ease. Select up to 5 items and complete your reservation in just a few simple steps.</p>

    </div>

                <div class="reservation-form">
            <div class="reservation-notice">
                <h2>How to Reserve</h2>
                <p>Follow these simple steps to secure your items.</p>
                <div class="steps-grid">
                    <div class="step-card">
                        <div class="step-icon">1</div>
                        <h4 class="font-bold text-lg mb-2">Select Products</h4>
                        <p class="text-sm text-gray-600">Choose 1 to 5 items. Use the search and category filters to find what you need.</p>
                    </div>
                    <div class="step-card">
                        <div class="step-icon">2</div>
                        <h4 class="font-bold text-lg mb-2">Fill in Details</h4>
                        <p class="text-sm text-gray-600">Provide your name, contact number, and email so we can reach you.</p>
                    </div>
                    <div class="step-card">
                        <div class="step-icon">3</div>
                        <h4 class="font-bold text-lg mb-2">Handle Payment</h4>
                        <p class="text-sm text-gray-600">
                            <strong class="block">Items over ₱1,000:</strong>
                            A fee of ₱500-₱1,000 per item is required. Upload proof of payment.
                            <strong class="block mt-2">Items ₱1,000 or less:</strong>
                            No fee needed!
                        </p>
                    </div>
                    <div class="step-card">
                        <div class="step-icon">4</div>
                        <h4 class="font-bold text-lg mb-2">Submit & Wait</h4>
                        <p class="text-sm text-gray-600">Agree to the terms, submit your form, and wait for our confirmation email before visiting the store.</p>
                    </div>
                </div>
            </div>

            <!-- Step Indicator -->
        <div class="step-indicator">
                <div class="step active" id="step1-indicator">
                    <i class="fas fa-shopping-cart"></i>
                    <span>Step 1: Select Products</span>
                </div>
                <div class="step" id="step2-indicator">
                    <i class="fas fa-user-edit"></i>
                    <span>Step 2: Personal Details</span>
                </div>
            </div>
            
            <form id="reservationForm" enctype="multipart/form-data">
                <!-- Step 1: Product Selection -->
                <div class="form-step active" id="step1">
                    <div class="form-group full-width" style="margin-bottom: 40px;">
                        <label style="font-size: 20px; font-weight: 700; color: #333; margin-bottom: 20px; display: block;">Select Products for Reservation</label>
                        
                        <!-- Selection Counter -->
                    <div id="selectionCounter">
                            <div style="display: flex; align-items: center; gap: 12px;">
                                <i class="fas fa-shopping-cart" style="font-size: 20px;"></i>
                                <span style="font-size: 18px; font-weight: 600;">Selected Products: <span id="selectedCount">0</span> / 5</span>
                            </div>
                            <div style="background: rgba(255,255,255,0.2); padding: 8px 16px; border-radius: 20px; font-size: 14px; font-weight: 600;">
                                <span id="selectionStatus">No products selected</span>
                            </div>
                        </div>
                        
                        <!-- Top Navigation Button -->
                        <div style="text-align: center; margin: 24px 0;">
                            <button type="button" class="next-btn" onclick="nextStep()">
                                <i class="fas fa-arrow-right" style="margin-right: 8px;"></i>
                                Next: Confirm Selection
                            </button>
                        </div>

                    <div class="product-selector">
                            <!-- Search Bar -->
                            <div class="form-group full-width" style="margin-bottom: 32px; max-width: 700px; margin-left: auto; margin-right: auto;">
                                <label for="productSearch" style="font-size: 18px; font-weight: 600; color: #333; margin-bottom: 12px; display: block; text-align: center;">
                                    <i class="fas fa-search"></i> Search for a Product
                                </label>
                                <div style="position: relative;">
                                    <input type="text" id="productSearch" placeholder="e.g., iPhone 15 Pro Max, Laptop, etc." 
                                           style="width: 100%; padding: 18px 20px; border: 2px solid #d1d5db; border-radius: 12px; font-size: 16px; transition: all 0.2s ease-in-out;">
                                    <button id="clearSearch" type="button" style="position: absolute; right: 15px; top: 50%; transform: translateY(-50%); display: none; background: none; border: none; font-size: 24px; cursor: pointer; color: #999;">&times;</button>
                                </div>
                                <div id="search-results-message" class="text-center text-gray-500 mt-4" style="display: none;"></div>
                            </div>


                            <?php
                            // First, get all products with their category information (not just available ones)
                            $productsQuery = "SELECT p.*, c.category_name 
                                             FROM products p 
                                             LEFT JOIN categories c ON p.category_id = c.category_id
                                             WHERE (p.archived IS NULL OR p.archived = 0)
                                             ORDER BY p.product, c.category_name";
                            
                            try {
                            $productsStmt = $conn->query($productsQuery);
                            $allProducts = $productsStmt->fetchAll(PDO::FETCH_ASSOC);
                                error_log("Products query executed successfully");
                            } catch (Exception $e) {
                                error_log("Error executing products query: " . $e->getMessage());
                                $allProducts = [];
                            }
                            


                            // Group products by product name
                            $productsByProduct = [];
                            foreach ($allProducts as $product) {
                                $productName = $product['product'];
                                if (!isset($productsByProduct[$productName])) {
                                    $productsByProduct[$productName] = [];
                                }
                                $productsByProduct[$productName][] = $product;
                            }

                            $selectedProductIds = isset($_GET['product_ids']) ? explode(',', $_GET['product_ids']) : [];
                            $productIndex = 0;
                            $autoOpenFound = false;
                            
                            if (empty($productsByProduct)) {
                                echo '<div style="color: #666; padding: 40px; text-align: center; background: #f8f9fa; border: 2px dashed #dee2e6; border-radius: 12px; font-size: 16px;">';
                                echo '<i class="fas fa-box-open" style="font-size: 48px; color: #ccc; margin-bottom: 16px; display: block;"></i>';
                                echo 'No products found in the database.';
                                echo '</div>';
                            } else {
                                // Create category buttons container
                                echo '<div class="category-buttons-container">';
                                
                                foreach ($productsByProduct as $productName => $products) {
                                    $productId = 'product_' . $productIndex;
                                    $isIphone = (strtoupper($productName) === 'IPHONE');
                                    $autoOpen = '';
                                    if ($isIphone && !$autoOpenFound) {
                                        $autoOpen = ' auto-open';
                                        $autoOpenFound = true;
                                    }
                                    
                                    echo '<button class="category-heading' . $autoOpen . '" data-target="' . $productId . '">';
                                    echo '<span>' . htmlspecialchars($productName) . '</span>';
                                    echo '<span style="background: rgba(255,255,255,0.2); padding: 2px 6px; border-radius: 10px; font-size: 11px;">' . count($products) . '</span>';
                                    echo '</button>';
                                    
                                    $productIndex++;
                                }
                                
                                echo '</div>';
                                
                                // Create product sections
                                $productIndex = 0;
                                foreach ($productsByProduct as $productName => $products) {
                                    $productId = 'product_' . $productIndex;
                                    $isIphone = (strtoupper($productName) === 'IPHONE');
                                    $autoOpen = '';
                                    if ($isIphone && !$autoOpenFound) {
                                        $autoOpen = ' auto-open';
                                        $autoOpenFound = true;
                                    }
                                    
                                    echo '<div class="product-category-section" style="margin-bottom: 30px;">';
                                    echo '<div class="category-products' . $autoOpen . '" id="' . $productId . '" style="display:none;">';
                                    echo '<div class="product-grid" style="display: grid; grid-template-columns: repeat(auto-fill, minmax(350px, 1fr)); gap: 20px;">';
                                    
                                    foreach ($products as $product) {
                                        $isSelected = in_array($product['product_id'], $selectedProductIds);
                                        $isAvailable = (int)$product['stock_quantity'] > 0;
                                        $statusClass = $isAvailable ? 'available' : 'unavailable';
                                        $productIdHtml = 'product-check-' . htmlspecialchars($product['product_id']);

                                        $dataAttributes = 'data-product-id="' . htmlspecialchars($product['product_id']) . '" ';
                                        $dataAttributes .= 'data-brand="' . htmlspecialchars($product['brand']) . '" ';
                                        $dataAttributes .= 'data-model="' . htmlspecialchars($product['model']) . '"';
                                        // Skip products with invalid product_id
                                        if (empty($product['product_id'])) {
                                            continue;
                                        }
                                        
                                    echo '<div class="product-card ' . $statusClass . ($isSelected ? ' selected' : '') . '" ' . $dataAttributes . (!$isAvailable ? ' title="This product is out of stock and cannot be reserved."' : '') . '>';
                                    echo '<input type="checkbox" class="product-checkbox" id="' . $productIdHtml . '" value="' . htmlspecialchars($product['product_id']) . '" data-selling-price="' . htmlspecialchars($product['selling_price']) . '" ' . ($isSelected ? 'checked' : '') . ' ' . (!$isAvailable ? 'disabled' : '') . '>';
                                    echo '<label for="' . $productIdHtml . '" class="product-card-label">'; // New label wrapper
                                        
                                        // Product image
                                    echo '<div class="product-image">';
                                        if (!empty($product['image1'])) {
                                        echo '<img src="' . htmlspecialchars($product['image1']) . '" alt="' . htmlspecialchars($product['product']) . '">';
                                        } else {
                                        echo '<div style="width: 120px; height: 120px; background: #f8f9fa; border: 1px solid #dee2e6; border-radius: 16px; display: flex; align-items: center; justify-content: center; color: #6c757d; font-size: 14px; margin: 0 auto;">No Image</div>';
                                        }
                                        echo '</div>';
                                        
                                        // Product details
                                    echo '<div class="product-details">';
                                    $productTitle = trim(htmlspecialchars($product['brand']) . ' ' . htmlspecialchars($product['model']));
                                    echo '<h4>' . $productTitle . '</h4>';
                                        
                                        if (!empty($product['category_name'])) {
                                        // Display the category in a less prominent way
                                        echo '<p style="font-size: 13px; color: #666;">Category: ' . htmlspecialchars($product['category_name']) . '</p>';
                                        }
                                        
                                        if (!empty($product['selling_price'])) {
                                        echo '<div class="price">₱' . number_format($product['selling_price'], 2) . '</div>';
                                        }
                                        echo '</label>'; // Close label wrapper
                                        echo '</div>';
                                        
                                        echo '</div>';
                                    }
                                    
                                    echo '</div>';
                                    echo '</div>';
                                    echo '</div>';
                                    $productIndex++;
                                }
                            }
                            ?>
                        </div>
                        <input type="hidden" id="product_ids" name="product_ids" value="<?php echo htmlspecialchars(implode(',', $selectedProductIds)); ?>" required>
                    </div>

                    <div style="text-align: center; margin-top: 40px;">
                        <button type="button" class="next-btn" onclick="nextStep()">
                            <i class="fas fa-arrow-right" style="margin-right: 8px;"></i>
                            Next: Confirm Selection
                        </button>
                    </div>
                </div>

                <!-- Step 3: Personal Information, Payment, etc. -->
                <div class="form-step" id="step3">
                    <div id="confirmationList" class="mb-8"></div>

                    <!-- Top Navigation Buttons -->
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 32px; gap: 16px;">
                        <button type="button" class="prev-btn" onclick="prevStep()">
                            <i class="fas fa-arrow-left"></i>
                            Back to Products
                        </button>
                        <button type="button" class="next-btn" onclick="document.getElementById('name').focus()">
                            Confirm & Proceed
                            <i class="fas fa-arrow-down" style="margin-left: 8px;"></i>
                        </button>
                    </div>

                    <div class="form-section">
                        <h3>Personal Information</h3>
                        
                    <div class="form-row">
                            <div class="form-group" id="name-group">
                            <label for="name">
                                    <i class="fas fa-user" style="color: #007dd1; margin-right: 8px;"></i>Full Name
                                </label>
                                <input type="text" id="name" name="name" required pattern="[A-Za-z\s]+" minlength="2" maxlength="100" 
                                    oninput="this.value = this.value.toUpperCase()" 
                                placeholder="Enter your full name">
                            <div class="field-message">Must be a valid name (letters and spaces only, 2-100 characters)</div>
                                <div class="error-message"></div>
                            </div>
                            <div class="form-group" id="contact_number-group">
                            <label for="contact_number">
                                    <i class="fas fa-phone" style="color: #007dd1; margin-right: 8px;"></i>Contact Number
                                </label>
                                <input type="tel" id="contact_number" name="contact_number" required 
                                    pattern="[0-9]{11}" minlength="11" maxlength="11" 
                                    oninput="this.value = this.value.replace(/[^0-9]/g, '').slice(0, 11)"
                                placeholder="Enter 11-digit number">
                            <div class="field-message">Must be a valid 11-digit phone number (e.g., 09123456789)</div>
                                <div class="error-message"></div>
                            </div>
                        </div>

                    <div class="form-group" id="address-group">
                        <label for="address">
                                <i class="fas fa-map-marker-alt" style="color: #007dd1; margin-right: 8px;"></i>Complete Address
                            </label>
                            <textarea id="address" name="address" required minlength="10" maxlength="200" 
                                oninput="this.value = this.value.toUpperCase()"
                                placeholder="Enter your complete address"
                            style="min-height: 120px; resize: vertical;"></textarea>
                        <div class="field-message">Must be a valid address (10-200 characters)</div>
                        <div class="error-message"></div>
                        </div>

                    <div class="form-group" id="email-group">
                        <label for="email">
                                <i class="fas fa-envelope" style="color: #007dd1; margin-right: 8px;"></i>Email Address
                            </label>
                            <input type="email" id="email" name="email" required 
                                pattern="[a-z0-9._%+-]+@[a-z0-9.-]+\.[a-z]{2,}$"
                            placeholder="Enter your email address">
                        <div class="field-message">Must be a valid email address (e.g., name@domain.com)</div>
                        <div class="error-message"></div>
                        </div>
                    </div>

                <div class="form-section">
                    <h3>Payment Information</h3>
                        
                    <div class="form-row">
                            <div class="form-group" id="down_payment-group">
                                <label for="down_payment">Reservation Fee (₱500-₱1,000 per item above ₱1,000):</label>
                                <input type="number" id="down_payment" name="down_payment" step="0.01" min="0">
                                <div id="paymentMessage" class="payment-message"></div>
                                <div class="error-message"></div>
                                </div>
                            <div class="form-group">
                                <label for="balance">Remaining Balance:</label>
                                <input type="number" id="balance" name="balance" step="0.01" readonly>
                                <div id="balanceMessage" class="balance-message"></div>
                            </div>
                            <div class="form-group" id="proof_of_payment-group">
                                <label for="proof_of_payment">Proof of Payment (Required for items above ₱1,000):</label>
                                <input type="file" id="proof_of_payment" name="proof_of_payment" accept="image/*" onchange="previewImage(this)" aria-label="Upload Proof of Payment">
                                <small>Upload a screenshot or photo of your payment receipt (JPG, JPEG, PNG only, max 5MB)</small>
                                <div class="error-message"></div>
                            <div id="imagePreview">
                                <img id="preview" src="#" alt="Preview">
                                <button type="button" onclick="removeImage()">Remove</button>
                                </div>
                            </div>
                        </div>
                    </div>

                <div class="form-section">
                    <h3>Terms and Agreement</h3>
                        
                    <div class="form-group" id="user_agreement-group">
                        <div class="checkbox-container">
                            <input type="checkbox" id="user_agreement" name="user_agreement" required>
                            <label for="user_agreement">
                                I agree to the <a href="#" id="termsLink">Terms and Conditions</a> for product reservations. 
                                    I understand that for products above ₱1,000, I must pay a minimum reservation fee of ₱500 per item (up to ₱1,000 per item), and the remaining balance must be paid upon collection within 7 days.
                                </label>
                            </div>
                            <div class="error-message" id="agreementError"></div>
                        </div>
                    </div>

                    <div style="display: flex; justify-content: space-between; align-items: center; margin-top: 40px; gap: 32px; flex-wrap: wrap;">
                    <!-- The "Back" button was here and has been moved to the top of Step 3 -->
                    <button type="submit" class="submit-btn" id="submitBtn" title="Please complete all required fields and agree to the terms to enable this button.">
                        <i class="fas fa-paper-plane"></i>
                            Submit Reservation
                    </button>
                    </div>
                </div>
            </form>
        </div>
    </div>
    <script src="reservations.js"></script>
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        const searchInput = document.getElementById('productSearch');
        const clearSearchBtn = document.getElementById('clearSearch');
        const searchResultsMessage = document.getElementById('search-results-message');
        const productCards = document.querySelectorAll('.product-card');
        const categorySections = document.querySelectorAll('.product-category-section');
        const categoryButtons = document.querySelectorAll('.category-heading');

        function filterProducts() {
            const searchTerm = searchInput.value.toLowerCase().trim();

            if (searchTerm.length > 0) {
                clearSearchBtn.style.display = 'block';
            } else {
                clearSearchBtn.style.display = 'none';
            }

            let visibleProducts = 0;

            // Deactivate all category buttons during search
            if (searchTerm) {
                categoryButtons.forEach(btn => btn.classList.remove('active'));
            }

            categorySections.forEach(section => {
                const sectionCards = section.querySelectorAll('.product-card');
                let sectionHasVisibleProduct = false;

                sectionCards.forEach(card => {
                    const productName = card.querySelector('h4').textContent.toLowerCase();
                    const isVisible = productName.includes(searchTerm);
                    card.style.display = isVisible ? 'block' : 'none';
                    if (isVisible) {
                        sectionHasVisibleProduct = true;
                        visibleProducts++;
                    }
                });

                // Show or hide the entire category section based on search results
                const categoryProductContainer = section.querySelector('.category-products');
                if (categoryProductContainer) {
                    categoryProductContainer.style.display = sectionHasVisibleProduct ? 'block' : 'none';
                }
            });

            // Display search result message
            if (searchTerm) {
                searchResultsMessage.textContent = `Found ${visibleProducts} product(s) matching your search.`;
                searchResultsMessage.style.display = 'block';
            } else {
                searchResultsMessage.style.display = 'none';
            }
        }

        searchInput.addEventListener('input', filterProducts);

        clearSearchBtn.addEventListener('click', function() {
            searchInput.value = '';
            filterProducts();
            // Optionally, restore the default category view
            const defaultCategory = document.querySelector('.category-heading.auto-open');
            if (defaultCategory) {
                defaultCategory.click();
            }
        });
    });
    </script>

    <!-- Success Modal -->
    <div id="successModal" class="modal">
        <div class="modal-content" style="max-width: 420px; text-align: center; padding: 40px 30px;">
            <div class="success-icon-wrapper" style="margin: 0 auto 24px auto; width: 80px; height: 80px; border-radius: 50%; background: linear-gradient(135deg, #dcfce7, #a7f3d0); display: flex; align-items: center; justify-content: center; box-shadow: 0 0 0 8px rgba(34, 197, 94, 0.1);">
                <i class="fas fa-check-circle" style="color: #16a34a; font-size: 48px;"></i>
            </div>
            <h2 id="successModalHeader" style="font-size: 28px; font-weight: 800; color: #1e293b; margin-bottom: 12px;">Reservation Successful!</h2>
            <p id="successMessage" style="font-size: 16px; color: #475569; line-height: 1.6; margin-bottom: 24px;">Your reservation has been submitted. We will contact you shortly to confirm the details.</p>
            
            <div class="countdown-info" style="margin-bottom: 24px;">
                <p style="font-size: 14px; color: #64748b;">Redirecting to homepage in <strong id="countdownTimer" style="color: #1e293b;">5</strong> seconds...</p>
                <div class="w-full bg-gray-200 h-2 rounded-full mt-2 overflow-hidden">
                    <div id="countdownProgressBar" class="bg-gradient-to-r from-green-400 to-blue-500 h-2 rounded-full" style="width: 0%; transition: width 1s linear;"></div>
                </div>
            </div>

            <div class="modal-footer" style="padding: 0; background: transparent; border: none;">
                <button class="modal-btn close" style="width: 100%; background: #1e293b; color: #fff; padding: 14px; border-radius: 12px; font-weight: 600; transition: all 0.3s ease;">
                    <i class="fas fa-home" style="margin-right: 8px;"></i>
                    Go to Homepage Now
                </button>
            </div>
        </div>
    </div>

    <!-- Product Removal Confirmation Modal -->
    <div id="productRemovalModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2 id="productRemovalModalHeader">Remove Product</h2>
                <span class="close" title="Close">&times;</span>
            </div>
            <div class="modal-body">
                <div class="product-removal-content">
                    <div class="product-image-container">
                        <img id="removalProductImage" src="" alt="Selected Product" class="removal-product-image">
                    </div>
                    <div class="product-details">
                        <h3 id="removalProductName"></h3>
                        <p id="removalProductBrand"></p>
                        <p id="removalProductModel"></p>
                        <p id="removalProductPrice"></p>
                    </div>
                    <div class="removal-message">
                        <i class="fas fa-exclamation-circle warning-icon"></i>
                        <p>Are you sure you want to remove this product from your selection?</p>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button class="modal-btn cancel-btn" onclick="hideRemoveConfirmModal()">Cancel</button>
                <button class="modal-btn confirm-btn" onclick="confirmProductRemoval()">Remove Product</button>
            </div>
        </div>
    </div>

    <!-- Terms and Conditions Modal -->
    <div id="termsModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2 id="termsModalHeader">Terms and Conditions</h2>
                <button class="close" title="Close" type="button">&times;</button>
            </div>
            <div class="modal-body">
                <div class="terms-content">
                    <h3>Terms and Conditions for Product Reservations</h3>
                    <div class="terms-content">
                        <h4>Reservation Fee Structure:</h4>
                        <ul>
                            <li><strong>Products priced ₱1,000 and below:</strong> No reservation fee required</li>
                            <li><strong>Products priced above ₱1,000:</strong> 
                                <ul>
                                    <li>Minimum reservation fee: ₱500 per item</li>
                                    <li>Maximum reservation fee: ₱1,000 per item</li>
                                    <li>Proof of payment is required</li>
                                </ul>
                            </li>
                        </ul>
                        <h4>Payment Terms:</h4>
                        <ul>
                            <li>Reservation fee must be paid within 24 hours of making the reservation</li>
                            <li>Remaining balance must be paid upon product collection</li>
                            <li>Reservation is valid for 7 days from the date of reservation</li>
                            <li>Failure to pay the remaining balance within 7 days will result in cancellation of the reservation</li>
                        </ul>
                        <h4>Reservation Process:</h4>
                        <ul>
                            <li>Submit your reservation with complete and accurate information</li>
                            <li>Pay the required reservation fee (₱500-₱1,000 per item above ₱1,000)</li>
                            <li>Upload proof of payment for verification</li>
                            <li>We will contact you within 24 hours to confirm your reservation</li>
                            <li>Collect your product within 7 days and pay the remaining balance</li>
                        </ul>
                        <h4>Cancellation Policy:</h4>
                        <ul>
                            <li>Reservations can be cancelled within 24 hours without penalty</li>
                            <li>After 24 hours, a 10% cancellation fee will be deducted from the refund</li>
                            <li>No refunds for cancellations after 7 days</li>
                        </ul>
                        <h4>Important Notes:</h4>
                        <ul>
                            <li>Products are reserved on a first-come, first-served basis</li>
                            <li>We reserve the right to cancel reservations if products become unavailable</li>
                            <li>All prices are subject to change without prior notice</li>
                            <li>Valid government-issued ID is required upon product collection</li>
                        </ul>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="modal-btn" style="background: #000; color: white;">Close</button>
            </div>
        </div>
    </div>

    <!-- FAQ Modal -->
    <div id="faqModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2 id="faqModalHeader">Frequently Asked Questions (FAQ)</h2>
                <button class="close" title="Close" type="button">&times;</button>
            </div>
            <div class="modal-body">
                <div class="terms-content">
                    <h4>What is the reservation fee?</h4>
                    <ul>
                        <li>For products priced <strong>above ₱1,000</strong>, a reservation fee of ₱500 to ₱1,000 per item is required.</li>
                        <li>For products priced <strong>₱1,000 and below</strong>, no reservation fee is needed.</li>
                    </ul>

                    <h4>How long is my reservation valid?</h4>
                    <p>Your reservation is valid for <strong>7 days</strong> from the date of confirmation. Please collect your item and pay the remaining balance within this period.</p>

                    <h4>What happens if I don't collect my item within 7 days?</h4>
                    <p>Failure to collect your item within the 7-day period will result in the cancellation of your reservation. The reservation fee is non-refundable for expired reservations.</p>

                    <h4>How do I pay the reservation fee?</h4>
                    <p>You can pay the reservation fee through our designated payment channels. You must upload a proof of payment (e.g., a screenshot of the transaction) in the reservation form.</p>

                    <h4>When do I pay the remaining balance?</h4>
                    <p>The remaining balance must be paid in full upon collection of the product at our store.</p>

                    <h4>Can I cancel my reservation?</h4>
                    <ul>
                        <li>Reservations can be cancelled within 24 hours of being made without any penalty.</li>
                        <li>For cancellations made after 24 hours, a 10% cancellation fee may be deducted from your reservation fee refund.</li>
                        <li>No refunds are provided for cancellations made after 7 days.</li>
                    </ul>

                    <h4>What do I need to bring when I collect my item?</h4>
                    <p>Please bring a valid government-issued ID for verification purposes. If you paid a reservation fee, also have a copy of your proof of payment ready.</p>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="modal-btn" style="background: #000; color: white;">Close</button>
            </div>
        </div>
    </div>


    <!-- Selection Limit Modal -->
    <div id="selectionLimitModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2 id="selectionLimitModalHeader">Selection Limit Reached</h2>
                <button class="close" title="Close" type="button">&times;</button>
            </div>
            <div class="modal-body">
                <div style="text-align: center; padding: 20px;">
                    <i class="fas fa-exclamation-triangle exclamation-triangle" style="font-size: 64px; color: #ffc107; margin-bottom: 24px;"></i>
                    <h3 style="color: #333; margin-bottom: 16px; font-size: 24px;">Maximum Products Reached</h3>
                    <p style="color: #666; font-size: 16px; line-height: 1.6; margin-bottom: 16px;">
                        You have reached the maximum limit of <strong>5 products</strong> for a single reservation.
                    </p>
                    <p style="color: #666; font-size: 16px; line-height: 1.6; margin-bottom: 20px;">
                        To add more products, please remove one of your current selections first.
                    </p>
                    <div class="info-box">
                        <p>
                            <i class="fas fa-info-circle"></i>
                            Current Selection: <span id="currentSelectionCount" class="current-count">5</span> products
                        </p>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="modal-btn" style="background: #007dd1; color: white;">Got It</button>
            </div>
        </div>
    </div>

    <!-- No Product Selected Modal -->
    <div id="noProductSelectedModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2 id="noProductSelectedModalHeader">Product Selection Required</h2>
                <button class="close" title="Close" type="button">&times;</button>
            </div>
            <div class="modal-body">
                <div style="text-align: center; padding: 20px;">
                    <i class="fas fa-exclamation-circle warning-icon" style="font-size: 64px; color: #000; margin-bottom: 24px;"></i>
                    <h3 style="color: #000; margin-bottom: 16px; font-size: 24px;">Please select at least one product to reserve.</h3>
                    <p style="color: #000; font-size: 16px; line-height: 1.6; margin-bottom: 16px;">
                        You must select at least one product before proceeding with your reservation.
                    </p>
                </div>
            </div>
            <div class="modal-footer" style="text-align: center;">
                <button type="button" class="modal-btn" style="background: #000; color: white;">OK</button>
            </div>
        </div>
    </div>

    <!-- Form Validation Error Modal -->
    <div id="formValidationModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2 id="formValidationModalHeader"><i class="fas fa-exclamation-triangle" style="color: #dc3545; margin-right: 10px;"></i>Form Validation Error</h2>
                <button class="close" type="button">&times;</button>
            </div>
            <div class="modal-body">
                <p>Please correct the following errors before submitting:</p>
                <ul id="errorList" style="margin-top: 15px; padding-left: 20px; color: #dc3545;"></ul>
            </div>
            <div class="modal-footer">
                <button type="button" class="modal-btn" style="background: #000; color: white;">Close</button>
            </div>
        </div>
    </div>

    <!-- Existing Reservation Modal -->
    <div id="existingReservationModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2 id="existingReservationModalHeader"><i class="fas fa-info-circle" style="color: #007dd1; margin-right: 10px;"></i>Existing Reservation Found</h2>
                <button class="close" title="Close" type="button">&times;</button>
            </div>
            <div class="modal-body">
                <div style="text-align: center; padding: 20px;">
                    <i class="fas fa-clock" style="font-size: 48px; color: #007dd1; margin-bottom: 20px;"></i>
                    <h4 style="color: #333; margin-bottom: 15px;">Reservation Already Exists</h4>
                    <p style="color: #666; line-height: 1.6; margin-bottom: 20px;">
                        You already have a pending reservation in our system. Please wait for it to be processed or contact our support team for assistance.
                    </p>
                    <div style="background: #f8f9fa; border: 1px solid #e0e0e0; border-radius: 12px; padding: 15px; margin: 20px 0;">
                        <h5 style="color: #333; margin-bottom: 10px;"><i class="fas fa-phone" style="color: #007dd1; margin-right: 8px;"></i>Contact Support</h5>
                        <p style="color: #666; margin: 0;">Phone: <strong>0912-345-6789</strong></p>
                        <p style="color: #666; margin: 5px 0 0 0;">Email: <strong>support@bisligicenter.com</strong></p>
                    </div>
                </div>
            </div>
            <div class="modal-footer" style="text-align: center;">
                <button type="button" class="modal-btn" style="background: #000; color: white;">Close</button>
            </div>
        </div>
    </div>


</body>
</html>