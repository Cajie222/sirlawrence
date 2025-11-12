<?php
    session_start(); // Start the session

    // Check if the user is logged in as staff or admin
    if (
        (!isset($_SESSION['staff_logged_in']) || $_SESSION['staff_logged_in'] !== true) &&
        (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true)
    ) {
        // User is not logged in, redirect to login page
        header("Location: login.php");
        exit();
    }

    require_once 'db.php';

    // Get database connection
    try {
        $pdo = getConnection();
    } catch (Exception $e) {
        die("Database connection failed: " . $e->getMessage());
    }

    date_default_timezone_set('Asia/Manila'); // Change to your desired timezone
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Products Inventory - Staff</title>
        
        <!-- Tailwind CSS -->
        <script src="https://cdn.tailwindcss.com/3.4.16"></script>
        
        <!-- Bootstrap CSS -->
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
        
        <!-- Font Awesome -->
        <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
        
        <!-- Google Fonts -->
        <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
        
        <!-- DataTables CSS -->
        <link rel="stylesheet" href="https://cdn.datatables.net/1.13.7/css/dataTables.bootstrap5.min.css">
        <link rel="stylesheet" href="https://cdn.datatables.net/buttons/2.4.1/css/buttons.bootstrap5.min.css">
        <link rel="stylesheet" href="https://cdn.datatables.net/responsive/2.5.0/css/responsive.bootstrap5.min.css">
        
        <!-- Animate.css for smooth animations -->
        <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css">
        
        <!-- Remixicon for enhanced icons -->
        <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/remixicon/4.6.0/remixicon.min.css" />
        
        <!-- Favicon -->
        <link rel="icon" type="image/png" href="images/iCenter.png">
        
        <!-- jQuery -->
        <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
        
        <!-- Bootstrap JS -->
        <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
        
        <!-- DataTables JS -->
        <script src="https://cdn.datatables.net/1.13.7/js/jquery.dataTables.min.js"></script>
        <script src="https://cdn.datatables.net/1.13.7/js/dataTables.bootstrap5.min.js"></script>
        <script src="https://cdn.datatables.net/buttons/2.4.1/js/dataTables.buttons.min.js"></script>
        <script src="https://cdn.datatables.net/buttons/2.4.1/js/buttons.bootstrap5.min.js"></script>
        <script src="https://cdn.datatables.net/buttons/2.4.1/js/buttons.html5.min.js"></script>
        <script src="https://cdn.datatables.net/buttons/2.4.1/js/buttons.print.min.js"></script>
        <script src="https://cdn.datatables.net/responsive/2.5.0/js/dataTables.responsive.min.js"></script>
        <script src="https://cdn.datatables.net/responsive/2.5.0/js/responsive.bootstrap5.min.js"></script>
        
        <!-- Additional libraries for export functionality -->
        <script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.10.1/jszip.min.js"></script>
        <script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.2.7/pdfmake.min.js"></script>
        <script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.2.7/vfs_fonts.js"></script>
        
        <style>
        /* General Body and Header Styles */
        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%);
            min-height: 100vh;
        }
        header {
            background: linear-gradient(135deg, #1a1a1a 0%, #2d2d2d 100%);
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.15);
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(10px);
        }
        .main-card {
            background: white;
            border-radius: 1.5rem; /* 24px */
            box-shadow: 0 10px 30px rgba(0,0,0,0.07);
            border: 1px solid #e2e8f0;
        }
        .table tbody td {
            padding: 16px 12px;
            vertical-align: middle;
            border: none;
            font-size: 0.875rem;
            word-wrap: break-word;
            border-right: 1px solid #e2e8f0;
            position: relative;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
            color: #000000;
        }

        /* Stock Indicator Styles */
        .stock-indicator {
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 8px 12px;
            border-radius: 20px;
            font-weight: 500;
            font-size: 0.875rem;
            position: relative;
            overflow: hidden;
        }
        .stock-high { background: #dcfce7; color: #166534; }
        .stock-low { background: #fef3c7; color: #92400e; }
        .stock-out { background: #fee2e2; color: #991b1b; }
        .stock-number { font-weight: 700; font-size: 1rem; }
        .stock-label { font-size: 0.75rem; opacity: 0.8; margin-left: 4px; }

        /* Status Badge Styles */
        .status-badge { padding: 6px 12px; border-radius: 20px; font-size: 0.75rem; font-weight: 600; text-transform: uppercase; }
        .status-active { background: #dcfce7; color: #166534; }
        .status-inactive { background: #fee2e2; color: #991b1b; }
        .status-pending { background: #fef3c7; color: #92400e; }

        .btn-back {
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 12px 20px;
            border-radius: 8px;
            font-weight: 500;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            text-decoration: none;
            background: #000;
            border: 2px solid #000;
            color: #fff;
            font-size: 1rem;
        }
        .btn-back:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 15px -3px rgb(0 0 0 / 0.1), 0 4px 6px -4px rgb(0 0 0 / 0.1);
            background: #000;
            color: white;
            border-color: #000;
        }

        /* Responsive Table Styles */
        @media (max-width: 767px) {
            .table-container {
                background-color: transparent;
                box-shadow: none;
                border: none;
            }
            #productsTable {
                display: block;
            }
            #productsTable thead {
                display: none; /* Hide table header on mobile */
            }
            #productsTable tbody, #productsTable tr, #productsTable td {
                display: block;
            }
            #productsTable tr {
                background: white;
                border-radius: 1rem; /* 16px */
                margin-bottom: 1rem;
                padding: 1rem;
                box-shadow: 0 4px 15px rgba(0,0,0,0.07);
                border: 1px solid #e2e8f0;
            }
            #productsTable td {
                padding: 0.5rem 0;
                border: none;
                white-space: normal;
                display: flex;
                justify-content: space-between;
                align-items: center;
            }
            #productsTable td::before {
                content: attr(data-label);
                font-weight: 600;
                color: #475569; /* slate-600 */
                margin-right: 1rem;
            }
            #productsTable td:last-child {
                padding-bottom: 0;
            }
            .dataTables_wrapper .dataTables_length,
            .dataTables_wrapper .dataTables_filter {
                text-align: left;
                width: 100%;
                margin-bottom: 1rem;
            }
            .dataTables_wrapper .dataTables_filter input {
                width: 100%;
            }
            .dataTables_wrapper .dataTables_paginate .paginate_button {
                padding: 0.5em 0.75em;
            }
        }
        /* Desktop Table Styles */
        @media (min-width: 768px) {
            .table thead th {
                background: #1e293b; /* slate-800 */
                color: white;
                position: sticky;
                top: 0;
            }
        }
        </style>
    </head>
    <body>

    <header class="bg-gradient-to-r from-[#1a1a1a] to-[#2d2d2d] shadow-lg border-b border-white/10 sticky top-0 z-20 backdrop-blur-sm">
        <div class="flex justify-between items-center px-4 sm:px-6 lg:px-8 py-4 sm:py-6 space-x-4">
            <div class="flex items-center space-x-4 sm:space-x-6 w-64">
                <div class="text-xs lg:text-sm text-white flex flex-col space-y-1">
                    <span id="currentDate" class="font-semibold text-sm lg:text-lg"></span>
                    <div class="text-white/80 text-xs lg:text-sm"><i class="ri-time-line mr-1 lg:mr-2"></i><span id="currentTime"></span></div>
                </div>
            </div>
            <div class="flex-1 text-center">
                <h1 class="text-xl sm:text-2xl lg:text-3xl font-bold text-white">STAFF INVENTORY</h1>
            </div>
            <div class="w-64"></div> <!-- Spacer to balance the header -->
        </div>
    </header>

    <div class="container mx-auto p-4 sm:p-6 lg:p-8">
        <div class="mb-6">
            <div class="flex flex-col sm:flex-row gap-4">
                <a href="staff.php" class="btn-back" title="Back to Staff Dashboard">
                    <i class="fas fa-arrow-left mr-2"></i>
                    <span>Back to Dashboard</span>
                </a>
                <a href="restock_product.php" class="btn-back bg-green-600 border-green-600 hover:bg-green-700 hover:border-green-700" title="Restock a Product">
                    <i class="fas fa-plus-circle mr-2"></i>
                    <span>Restock</span>
                </a>
            </div>
        </div>
        
        <div class="main-card">
            <div class="p-4 sm:p-6">
                <div class="table-container">
                    <table id="productsTable" class="w-full">
                        <thead class="text-left text-sm font-semibold text-gray-600 uppercase tracking-wider">
                            <tr>
                                <th class="p-4">Product ID</th>
                                <th class="p-4">Product Name</th>
                                <th class="p-4">Brand</th>
                                <th class="p-4">Model</th>
                                <th class="p-4">Storage</th>
                                <th class="p-4">Stock Level</th>
                                <th class="p-4">Selling Price</th>
                            </tr>
                        </thead>
                        <tbody class="text-gray-700">
                            <?php
                                    try {
                                        $query = "SELECT * FROM products WHERE (archived IS NULL OR archived = 0) ORDER BY product ASC";
                                        $stmt = $pdo->prepare($query);
                                        $stmt->execute();
                                        
                                        if ($stmt->rowCount() === 0) {
                                            echo "<tr><td colspan='7' class='text-center text-warning'>No products found.</td></tr>";
                                        } else {
                                            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                                                $productId = htmlspecialchars($row['product_id'] ?? '');
                                                $product = htmlspecialchars($row['product'] ?? '');
                                                $brand = htmlspecialchars($row['brand'] ?? '');
                                                $model = htmlspecialchars($row['model'] ?? '');
                                                $storage = htmlspecialchars($row['storage'] ?? '');
                                                $stockQty = intval($row['stock_quantity'] ?? 0);
                                                $sellingPrice = floatval($row['selling_price'] ?? 0);
                                                $status = htmlspecialchars($row['status'] ?? 'inactive');

                                                $stockClass = 'stock-high';
                                                $stockIcon = 'fas fa-check-circle';
                                                $stockLabel = 'In Stock';
                                                if ($stockQty <= 0) {
                                                    $stockClass = 'stock-out';
                                                    $stockIcon = 'fas fa-times-circle';
                                                    $stockLabel = 'Out of Stock';
                                                } elseif ($stockQty <= 5) {
                                                    $stockClass = 'stock-low';
                                                    $stockIcon = 'fas fa-exclamation-triangle';
                                                    $stockLabel = 'Low Stock';
                                                }

                                                $statusClass = 'status-badge ';
                                                switch(strtolower($status)) {
                                                    case 'active': $statusClass .= 'status-active'; break;
                                                    case 'inactive': $statusClass .= 'status-inactive'; break;
                                                    case 'pending': $statusClass .= 'status-pending'; break;
                                                    default: $statusClass .= 'status-secondary';
                                                }

                                                echo "<tr>
                                                    <td data-label='Product ID'>{$productId}</td>
                                                    <td data-label='Product Name'>{$product}</td>
                                                    <td data-label='Brand'>{$brand}</td>
                                                    <td data-label='Model'>{$model}</td>
                                                    <td data-label='Storage'>{$storage}</td>
                                                    <td data-label='Stock Level'><div class='stock-indicator {$stockClass}'><i class='{$stockIcon}'></i><span class='stock-number'>{$stockQty}</span><span class='stock-label'>{$stockLabel}</span></div></td>
                                                    <td data-label='Selling Price'><b>₱" . number_format($sellingPrice, 2) . "</b></td>
                                                </tr>";
                                            }
                                        }
                                    } catch (PDOException $e) {
                                        echo "<tr><td colspan='7' class='text-center text-danger'>Database Error: " . htmlspecialchars($e->getMessage()) . "</td></tr>";
                                    }
                                    ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <script>
    $(document).ready(function() {
        $('#productsTable').DataTable({
            responsive: false, // We are handling responsiveness with custom CSS
            autoWidth: false,
            ordering: true,
            pageLength: 15,
            lengthMenu: [[10, 15, 25, 50, -1], [10, 15, 25, 50, "All"]],
            dom: "<'flex flex-col sm:flex-row justify-between items-center mb-4 gap-4'<'w-full sm:w-auto'l><'w-full sm:w-auto'f>>" +
                 "<'row'<'col-sm-12'tr>>" +
                 "<'row'<'col-sm-12 col-md-5'i><'col-sm-12 col-md-7'p>>",
            language: {
                search: "<i class='fas fa-search'></i> Search:",
                searchPlaceholder: "Filter products...",
            }
        });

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
        setInterval(updateTime, 1000);
        updateTime();
    });
    </script>

    </body>
    </html>