<?php 
session_start();
require_once 'db.php'; 

// Check if user is logged in as admin or staff
if (
    (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) &&
    (!isset($_SESSION['staff_logged_in']) || $_SESSION['staff_logged_in'] !== true)
) {
    header("Location: login.php"); // Redirect to login page if not authorized
    exit();
}

// Generate and store CSRF token if it doesn't exist
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrf_token = $_SESSION['csrf_token'];

// Get customers for the dropdown from reservations table
try {
    // Only fetch customers with a valid email address
    $stmt = $conn->query("SELECT DISTINCT name, email FROM reservations WHERE name IS NOT NULL AND name != '' AND email IS NOT NULL AND email != '' ORDER BY name ASC");
    $customers = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $customers = [];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Communicate with Customers - Bislig iCenter</title>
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
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/remixicon/4.6.0/remixicon.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%);
            min-height: 100vh;
        }
        
        .email-form-container {
            background: white;
            border-radius: 16px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
            border: 1px solid rgba(0, 0, 0, 0.1);
        }
        
        .form-input {
            transition: all 0.3s ease;
            border: 2px solid #e5e7eb;
        }
        
        .form-input:focus {
            border-color: #3b82f6;
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
        }
        
        .btn-primary {
            background: linear-gradient(135deg, #3b82f6 0%, #1d4ed8 100%);
            transition: all 0.3s ease;
        }
        
        .btn-primary:hover {
            background: linear-gradient(135deg, #2563eb 0%, #1e40af 100%);
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(59, 130, 246, 0.3);
        }
        
        .btn-secondary {
            background: linear-gradient(135deg, #6b7280 0%, #4b5563 100%);
            transition: all 0.3s ease;
        }
        
        .btn-secondary:hover {
            background: linear-gradient(135deg, #4b5563 0%, #374151 100%);
            transform: translateY(-2px);
        }
        
        .customer-list {
            max-height: 300px;
            overflow-y: auto;
            border: 2px solid #e5e7eb;
            border-radius: 12px;
            background: #f9fafb;
        }
        
        .customer-item {
            transition: all 0.2s ease;
            border-bottom: 1px solid #e5e7eb;
        }
        
        .customer-item:last-child {
            border-bottom: none;
        }
        
        .customer-item:hover {
            background: #f3f4f6;
        }
        
        .success-message {
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
            color: white;
            border-radius: 12px;
            padding: 1rem;
            margin-bottom: 1rem;
            display: none;
        }
        
        .error-message {
            background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%);
            color: white;
            border-radius: 12px;
            padding: 1rem;
            margin-bottom: 1rem;
            display: none;
        }
        
        .loading-spinner {
            display: none;
            width: 20px;
            height: 20px;
            border: 2px solid #f3f4f6;
            border-top: 2px solid #3b82f6;
            border-radius: 50%;
            animation: spin 1s linear infinite;
        }
        
        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
    </style>
</head>
<body class="min-h-screen">
    <div class="min-h-screen">
        <!-- Main content -->
        <div id="mainContent" class="w-full">
            <!-- Enhanced Header -->
            <header class="bg-gradient-to-r from-[#1a1a1a] to-[#2d2d2d] shadow-lg border-b border-white/10 sticky top-0 z-20 backdrop-blur-sm">
                <div class="flex justify-between items-center px-4 sm:px-6 lg:px-8 py-4 sm:py-6">
                    <div class="flex items-center space-x-3 lg:space-x-6 w-64">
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
                        <h1 class="text-xl sm:text-2xl lg:text-3xl font-bold text-white">EMAIL CUSTOMERS</h1>
                    </div>
                    <div class="w-64"></div> <!-- Spacer to balance the header -->
                </div>
            </header>

            <!-- Email Form Content -->
            <div class="p-6 lg:p-8">
                <div class="mb-4 flex justify-between">
                    <?php if (isset($_SESSION['admin_logged_in'])): ?>
                    <a href="admin.php" class="inline-flex items-center px-4 py-2 bg-black text-white rounded-lg hover:bg-gray-800 transition-colors duration-300" title="Back to Admin Dashboard">
                        <i class="ri-arrow-left-line mr-2"></i>
                        Back to Dashboard
                    </a>
                    <?php else: ?>
                    <a href="staff.php" class="inline-flex items-center px-4 py-2 bg-black text-white rounded-lg hover:bg-gray-800 transition-colors duration-300" title="Back to Staff Dashboard">
                        <i class="ri-arrow-left-line mr-2"></i>
                        Back to Dashboard
                    </a>
                    <?php endif; ?>
                </div>
                <div class="max-w-4xl mx-auto">
                    <!-- Success/Error Messages -->
                    <div id="successMessage" class="success-message">
                        <i class="fas fa-check-circle mr-2"></i>
                        <span id="successText"></span>
                    </div>
                    
                    <div id="errorMessage" class="error-message">
                        <i class="fas fa-exclamation-circle mr-2"></i>
                        <span id="errorText"></span>
                    </div>
                    
                    <!-- Email Form -->
                    <div class="email-form-container p-8">
                
                        
                        <form id="emailForm" class="space-y-6">
                           <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token, ENT_QUOTES, 'UTF-8') ?>">
                           
                            <div id="subjectDiv">
                                <label for="emailSubject" class="block text-sm font-medium text-gray-700 mb-2">Subject *</label>
                                <select id="emailSubject" name="subject" required 
                                        class="form-input w-full px-4 py-3 rounded-lg focus:outline-none">
                                    <option value="">Select a subject...</option>
                                    <option value="New Product Arrivals">New Product Arrivals</option>
                                    <option value="Special Promotions">Special Promotions</option>
                                    <option value="Holiday Sale">Holiday Sale</option>
                                    <option value="Customer Appreciation">Customer Appreciation</option>
                                    <option value="Technical Support">Technical Support</option>
                                    <option value="Store Updates">Store Updates</option>
                                    <option value="Custom Message">Custom Message</option>
                                </select>
                            </div>
                            
                            <div id="customSubjectDiv" class="hidden">
                                <label for="customSubject" class="block text-sm font-medium text-gray-700 mb-2">Custom Subject *</label>
                                <input type="text" id="customSubject" name="customSubject" 
                                       class="form-input w-full px-4 py-3 rounded-lg focus:outline-none" 
                                       placeholder="Enter custom subject">
                            </div>
                            
                            <div>
                                <label for="emailMessage" class="block text-sm font-medium text-gray-700 mb-2">Message *</label>
                                <textarea id="emailMessage" name="message" rows="8" required 
                                          class="form-input w-full px-4 py-3 rounded-lg focus:outline-none resize-none" 
                                          placeholder="Select a subject to auto-populate the message..."></textarea>
                            </div>
                            
                            <div class="flex items-center space-x-4">
                                <label class="flex items-center">
                                    <input type="checkbox" id="sendToAll" class="mr-2 rounded border-gray-300 text-blue-600 focus:ring-blue-500">
                                    <span id="sendToAllLabel" class="text-sm text-gray-700">Send to all customers</span>
                                </label>
                            </div>
                            
                            <div id="customerSelection">
                                <div class="flex justify-between items-center mb-2">
                                    <label id="customerSelectionLabel" class="block text-sm font-medium text-gray-700">Select Customers</label>
                                    <button type="button" id="toggleSelectAll" class="text-sm text-blue-600 hover:text-blue-800 font-medium transition-colors duration-200">Select All Available</button>
                                </div>
                                <div class="customer-list p-4 mt-2">
                                    <div class="mb-2 text-xs text-gray-500">
                                        <span id="customerCount"></span>
                                    </div>
                                    <div id="customerListContainer" class="space-y-2">
                                        <!-- Customer items will be dynamically inserted here -->
                                    </div>
                                </div>
                            </div>
                            
                            <div class="flex justify-end space-x-4 pt-6">
                                <?php if (isset($_SESSION['admin_logged_in'])): ?>
                                <a href="admin.php" class="btn-secondary px-6 py-3 text-white rounded-lg font-medium shadow-md">
                                    Cancel
                                </a>
                                <?php else: ?>
                                <a href="staff.php" class="btn-secondary px-6 py-3 text-white rounded-lg font-medium shadow-md">
                                    Cancel
                                </a>
                                <?php endif; ?>
                                <button type="submit" id="sendBtn" class="btn-primary px-6 py-3 text-white rounded-lg font-medium shadow-md">
                                    <span class="flex items-center">
                                        <i id="sendIcon" class="ri-mail-send-line mr-2"></i>
                                        <span id="sendText">Send Email</span>
                                        <div id="loadingSpinner" class="loading-spinner ml-2"></div>
                                    </span>
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Send Confirmation Modal -->
    <div id="sendConfirmModal" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center hidden z-50">
        <div class="bg-white rounded-2xl shadow-2xl p-8 max-w-md w-full mx-4">
            <div class="text-center">
                <div class="mx-auto flex items-center justify-center h-12 w-12 rounded-full bg-blue-100 mb-4">
                    <i id="confirmModalIcon" class="fas fa-envelope text-blue-600 text-xl"></i>
                </div>
                <h3 id="confirmModalTitle" class="text-xl font-bold mb-4 text-gray-900">Confirm Email Send</h3>
                <p class="mb-6 text-gray-600" id="confirmMessage">Are you sure you want to send this message?</p>
                <div class="flex justify-center space-x-4">
                    <button id="cancelSend" class="px-6 py-3 bg-gray-200 text-gray-800 rounded-lg hover:bg-gray-300 transition-all duration-300 font-medium">
                        Cancel
                    </button>
                    <button id="confirmSend" class="px-6 py-3 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition-all duration-300 font-medium shadow-md hover:shadow-lg" data-channel="email">
                        Send Email
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Success Modal -->
    <div id="successModal" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center hidden z-50">
        <div class="bg-white rounded-2xl shadow-2xl p-8 max-w-md w-full mx-4">
            <div class="text-center">
                <div class="mx-auto flex items-center justify-center h-12 w-12 rounded-full bg-green-100 mb-4">
                    <i class="fas fa-check text-green-600 text-xl"></i>
                </div>
                <h3 id="successModalTitle" class="text-xl font-bold mb-4 text-green-700">Message Sent Successfully!</h3>
                <p class="mb-6 text-gray-600" id="successModalMessage">Your message has been sent successfully.</p>
                <button id="closeSuccessModal" class="px-6 py-3 bg-green-600 text-white rounded-lg hover:bg-green-700 transition-all duration-300 font-medium shadow-md hover:shadow-lg">
                    OK
                </button>
            </div>
        </div>
    </div>
    <script>const allCustomers = <?= json_encode($customers) ?>;</script>

    <script>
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

        // Email form functionality
        document.addEventListener('DOMContentLoaded', function() {
            const emailForm = document.getElementById('emailForm');
            const emailSubject = document.getElementById('emailSubject');
            const customSubjectDiv = document.getElementById('customSubjectDiv');
            const customSubject = document.getElementById('customSubject');
            const emailMessage = document.getElementById('emailMessage');
            const subjectDiv = document.getElementById('subjectDiv');
            const sendToAllCheckbox = document.getElementById('sendToAll');
            const customerSelection = document.getElementById('customerSelection');
            const sendBtn = document.getElementById('sendBtn');
            const loadingSpinner = document.getElementById('loadingSpinner');
            const sendText = document.getElementById('sendText');
            const sendIcon = document.getElementById('sendIcon');
            const successMessage = document.getElementById('successMessage');
            const errorMessage = document.getElementById('errorMessage');
            const successText = document.getElementById('successText');
            const errorText = document.getElementById('errorText');
            const customerListContainer = document.getElementById('customerListContainer');
            const customerCountSpan = document.getElementById('customerCount');
            const sendToAllLabel = document.getElementById('sendToAllLabel');
            const toggleSelectAllBtn = document.getElementById('toggleSelectAll');
            const customerSelectionLabel = document.getElementById('customerSelectionLabel');
            
            // Modal elements
            const sendConfirmModal = document.getElementById('sendConfirmModal');
            const confirmMessage = document.getElementById('confirmMessage');
            const confirmModalTitle = document.getElementById('confirmModalTitle');
            const cancelSendBtn = document.getElementById('cancelSend');
            const confirmSendBtn = document.getElementById('confirmSend');
            const closeSuccessModalBtn = document.getElementById('closeSuccessModal');
            
            // Store email data for confirmation
            let pendingMessageData = null;

            // Predefined messages for each subject
            const predefinedMessages = {
                'New Product Arrivals': `Dear Valued Customer,

We're excited to announce that we have new products available at Bislig iCenter! 

Our latest arrivals include:
• Latest smartphones and tablets
• High-quality accessories
• Gaming devices and equipment
• Professional audio equipment

Visit our store today to check out these amazing new products. Our knowledgeable staff is ready to help you find the perfect device for your needs.

Best regards,
Bislig iCenter Team`,

                'Special Promotions': `Dear Valued Customer,

Don't miss out on our exclusive special promotions at Bislig iCenter!

🎉 LIMITED TIME OFFERS:
• Up to 30% off on selected smartphones
• Buy 1 Get 1 on accessories
• Free screen protector with any phone purchase
• Special student discounts available

These offers are available for a limited time only. Visit our store or contact us to learn more about these amazing deals.

Best regards,
Bislig iCenter Team`,

                'Holiday Sale': `Dear Valued Customer,

Happy Holidays from Bislig iCenter! 🎄

We're spreading holiday cheer with our special holiday sale:

🎁 HOLIDAY SPECIALS:
• Massive discounts on all electronics
• Gift bundles with free accessories
• Extended warranty offers
• Special financing options

Make this holiday season special with the latest technology. Visit our store today!

Best regards,
Bislig iCenter Team`,

                'Customer Appreciation': `Dear Valued Customer,

Thank you for choosing Bislig iCenter! We truly appreciate your continued support and trust in our services.

As a token of our appreciation, we're offering:
• Exclusive loyalty discounts
• Priority customer service
• Early access to new products
• Special member-only events

We look forward to serving you again and providing the best technology solutions for your needs.

Best regards,
Bislig iCenter Team`,

                'Technical Support': `Dear Valued Customer,

We're here to help with any technical support you may need!

Our technical support services include:
• Device troubleshooting
• Software installation and updates
• Data recovery services
• Hardware repairs and maintenance
• Technical consultation

Contact our technical support team for assistance with any device-related issues.

Best regards,
Bislig iCenter Technical Support Team`,

                'Store Updates': `Dear Valued Customer,

We have some exciting updates about Bislig iCenter!

📢 STORE UPDATES:
• Extended business hours
• New product categories
• Enhanced customer service
• Improved store layout
• New payment options available

We're constantly working to improve your shopping experience. Visit us to see all the new improvements!

Best regards,
Bislig iCenter Team`
            };

            // Handle subject dropdown change
            if (emailSubject) {
                emailSubject.addEventListener('change', function() {
                    const selectedSubject = this.value;
                    
                    if (selectedSubject === 'Custom Message') {
                        customSubjectDiv.classList.remove('hidden');
                        emailMessage.value = '';
                        emailMessage.placeholder = 'Enter your custom message here...';
                    } else if (selectedSubject) {
                        customSubjectDiv.classList.add('hidden');
                        emailMessage.value = predefinedMessages[selectedSubject] || '';
                        emailMessage.placeholder = 'Message auto-populated based on selected subject';
                    } else {
                        customSubjectDiv.classList.add('hidden');
                        emailMessage.value = '';
                        emailMessage.placeholder = 'Select a subject to auto-populate the message...';
                    }
                });
            }

            // Handle send to all checkbox
            if (sendToAllCheckbox) {
                sendToAllCheckbox.addEventListener('change', function() {
                    customerSelection.classList.toggle('hidden', this.checked);
                });
            }

            // Handle "Select All" button
            if (toggleSelectAllBtn) {
                toggleSelectAllBtn.addEventListener('click', () => {
                    const checkboxes = customerListContainer.querySelectorAll('input[type="checkbox"]:not(:disabled)');
                    // Are all *available* checkboxes currently checked?
                    const allChecked = checkboxes.length > 0 && Array.from(checkboxes).every(cb => cb.checked);

                    checkboxes.forEach(cb => {
                        cb.checked = !allChecked;
                    });

                    toggleSelectAllBtn.textContent = allChecked ? 'Select All Available' : 'Deselect All';
                });
            }

            // Handle form submission
            if (emailForm) {
                emailForm.addEventListener('submit', function(e) {
                    e.preventDefault();
                    
                    const selectedSubject = emailSubject.value;
                    const customSubjectValue = customSubject.value.trim();
                    const message = emailMessage.value.trim();
                    const sendToAll = sendToAllCheckbox.checked;
                    
                    // Determine the final subject
                    let finalSubject = selectedSubject;
                    if (selectedSubject === 'Custom Message') {
                        if (!customSubjectValue) {
                            showError('Please enter a custom subject.');
                            return;
                        }
                        finalSubject = customSubjectValue;
                    }

                    if (!finalSubject || !message) {
                        showError('Please fill in all required fields.');
                        return;
                    }

                    // Get selected customers
                    let selectedCustomers = [];
                    if (!sendToAll) {
                        const checkboxes = customerSelection.querySelectorAll('input[type="checkbox"]:checked');
                        selectedCustomers = Array.from(checkboxes).map(cb => cb.value);
                        
                        if (selectedCustomers.length === 0) {
                            showError('Please select at least one customer.');
                            return;
                        }
                    }

                    // Store email data for confirmation
                    pendingMessageData = {
                        subject: finalSubject,
                        message: message,
                        sendToAll: sendToAll,
                        selectedCustomers: selectedCustomers,
                        csrf_token: document.querySelector('input[name="csrf_token"]').value
                    };

                    showConfirmModal(finalSubject, sendToAll, selectedCustomers.length);
                });
            }

            // Show confirmation modal
            function showConfirmModal(subject, sendToAll, customerCount) {
                const channelName = 'Email';
                let message = `Are you sure you want to send this email?\n\n`;
                message += `Subject: ${subject}\n`;
                message += `Recipients: ${sendToAll ? 'All available customers' : customerCount + ' selected customers'}`;
                
                confirmMessage.textContent = message;
                confirmModalTitle.textContent = `Confirm ${channelName} Send`;
                let iconClass = 'fa-envelope'; // Default for email
                confirmModalIcon.className = `fas text-blue-600 text-xl ${iconClass}`;
                confirmSendBtn.textContent = `Send ${channelName}`;
                sendConfirmModal.classList.remove('hidden');
            }

            // Send email function
            function sendMessage(data) {
                const endpoint = 'send_email.php';

                // Show loading state
                setLoadingState(true);
                
                // Hide confirmation modal
                sendConfirmModal.classList.add('hidden');
                
                fetch(endpoint, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify(data)
                })
                .then(response => response.json())
                .then(data => {
                    setLoadingState(false);
                    if (data.success) {
                        showSuccessModal(data.message);
                        emailForm.reset();
                        sendToAllCheckbox.checked = true;
                        sendToAllCheckbox.dispatchEvent(new Event('change'));
                        updateCustomerList();
                    } else {
                        showError(data.message || 'Failed to send email.');
                    }
                })
                .catch(error => {
                    setLoadingState(false);
                    console.error('Error sending email:', error);
                    showError('An error occurred while sending the message.');
                });
            }

            // Set loading state
            function setLoadingState(loading) {
                if (loading) {
                    sendBtn.disabled = true;
                    loadingSpinner.style.display = 'block';
                    sendText.textContent = 'Sending...';
                } else {
                    sendBtn.disabled = false;
                    loadingSpinner.style.display = 'none';
                    updateSendButton();
                }
            }

            // Show success modal
            function showSuccessModal(message) {
                successModalTitle.textContent = `Email Sent Successfully!`;
                successModalMessage.textContent = message;
                successModal.classList.remove('hidden');
            }


            // Show success message (for inline messages)
            function showSuccess(message) {
                successText.textContent = message;
                successMessage.style.display = 'block';
                errorMessage.style.display = 'none';
                
                setTimeout(() => {
                    successMessage.style.display = 'none';
                }, 5000);
            }

            // Show error message
            function showError(message) {
                errorText.textContent = message;
                errorMessage.style.display = 'block';
                successMessage.style.display = 'none';
                
                setTimeout(() => {
                    errorMessage.style.display = 'none';
                }, 5000);
            }

            // Modal event handlers
            if (cancelSendBtn) {
                cancelSendBtn.addEventListener('click', function() {
                    sendConfirmModal.classList.add('hidden');
                    pendingMessageData = null;
                });
            }

            if (confirmSendBtn) {
                confirmSendBtn.addEventListener('click', function() {
                    if (pendingMessageData) {
                        sendMessage(pendingMessageData);
                    }
                });
            }

            if (closeSuccessModalBtn) {
                closeSuccessModalBtn.addEventListener('click', function() {
                    successModal.classList.add('hidden');
                });
            }

            // Close modals when clicking outside
            sendConfirmModal.addEventListener('click', function(e) {
                if (e.target === sendConfirmModal) {
                    sendConfirmModal.classList.add('hidden');
                    pendingMessageData = null;
                }
            });

            successModal.addEventListener('click', function(e) {
                if (e.target === successModal) {
                    successModal.classList.add('hidden');
                }
            });

            function updateSendButton() {
                sendText.textContent = `Send Email`;
                sendIcon.className = `mr-2 ri-mail-send-line`;
            }

            function updateCustomerList() {
                customerListContainer.innerHTML = '';
                const eligibleCustomerCount = allCustomers.length;

                customerCountSpan.textContent = `Showing ${eligibleCustomerCount} available customers.`;
                sendToAllLabel.textContent = `Send to all ${eligibleCustomerCount} available customers`;
                customerSelectionLabel.textContent = `Select Customers (All reservations)`;

                if (allCustomers.length === 0) {
                    customerListContainer.innerHTML = `<div class="text-center py-4 text-gray-500">
                        <i class="fas fa-users text-2xl mb-2"></i>
                        <p>No customers found in reservations.</p>
                    </div>`;
                    return;
                }

                allCustomers.forEach(customer => {
                    const value = customer.email;
                    const detail = customer.email;
                    const isEligible = true; // Already filtered by PHP
                    const disabledAttr = '';
                    const itemClass = 'hover:bg-blue-50';

                    const itemHTML = `
                        <div class="customer-item p-3 rounded-lg transition-colors duration-200 ${itemClass}">
                            <label class="flex items-center space-x-3 ${isEligible ? 'cursor-pointer' : ''}">
                                <input type="checkbox" value="${htmlspecialchars(value)}" 
                                       class="rounded border-gray-300 text-blue-600 focus:ring-blue-500" ${disabledAttr}>
                                <div class="flex-1">
                                    <div class="font-medium text-gray-900"></div>
                                    <div class="text-sm text-gray-500"></div>
                                </div>
                            </label>
                        </div>`;
                    customerListContainer.insertAdjacentHTML('beforeend', itemHTML);
                    const newItem = customerListContainer.lastElementChild;
                    newItem.querySelector('.font-medium').textContent = customer.name;
                    newItem.querySelector('.text-sm').textContent = detail;
                });

                // Reset the 'Select All' button text
                if (toggleSelectAllBtn) {
                    toggleSelectAllBtn.textContent = 'Select All Available';
                }
            }
            
            function htmlspecialchars(str) {
                return str.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;').replace(/'/g, '&#039;');
            }

            // Initial UI setup
            updateSendButton();
            updateCustomerList();
        });
    </script>
</body>
</html> 