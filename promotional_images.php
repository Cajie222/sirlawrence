<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

session_start();
require_once 'db.php';

// Check if user is logged in as admin or staff
if (
    (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) &&
    (!isset($_SESSION['staff_logged_in']) || $_SESSION['staff_logged_in'] !== true)
) {
    header("Location: login.php");
    exit();
}

// Fetch video meta for all slots
$promoMeta = [];
$stmt = $conn->query("SELECT slot, title, description, filename, uploaded_at FROM promotional_images WHERE is_archived = 0");
while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    $promoMeta[$row['slot']] = $row;
}

// Fetch text ads
$textAds = [];
$stmt = $conn->query("SELECT id, content, is_active FROM text_ads ORDER BY created_at DESC");
while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    $textAds[] = $row;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Promotional Images - Admin</title>
    <link rel="icon" type="image/png" href="images/iCenter.png">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/remixicon/4.6.0/remixicon.min.css" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <!-- Ensure Font Awesome 6.4.0 for consistent icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.tailwindcss.com/3.4.16"></script>
    <script src="https://cdn.jsdelivr.net/npm/sortablejs@latest/Sortable.min.js"></script>
    <style>
      body {
        font-family: 'Inter', sans-serif;
        background-color: #f1f5f9;
      }
      .btn {
        transition: all 0.3s ease;
      }
      .btn:hover {
        transform: translateY(-2px);
        box-shadow: 0 4px 12px rgba(0,0,0,0.1);
      }
      .promo-card {
        background-color: white;
        border-radius: 1rem;
        box-shadow: 0 4px 6px rgba(0,0,0,0.05);
        transition: all 0.3s ease;
        border: 1px solid #e2e8f0;
      }
      .promo-card:hover {
        box-shadow: 0 10px 20px rgba(0,0,0,0.1);
        transform: translateY(-4px);
      }
      .image-placeholder {
        display: flex; align-items: center; justify-content: center;
        width: 100%; height: 100%;
        background-color: #f8fafc;
        color: #94a3b8;
        font-size: 3rem;
        border-radius: 0.75rem;
      }
      .drag-handle {
        cursor: move;
        border-radius: 0.75rem;
      }
      .spinner {
        border: 3px solid #e5e7eb; border-top: 3px solid #3b82f6; border-radius: 50%; width: 32px; height: 32px;
        animation: spin 1s linear infinite;
      }
      .ad-item:hover .ad-actions {
        opacity: 1;
        transform: translateX(0);
      }
      @keyframes spin { 100% { transform: rotate(360deg); } }
    </style>
</head>
<body class="min-h-screen">
    <header class="bg-gradient-to-r from-[#1a1a1a] to-[#2d2d2d] shadow-lg border-b border-white/10 sticky top-0 z-20 backdrop-blur-sm">
      <div class="flex justify-between items-center px-4 sm:px-6 lg:px-8 py-4 sm:py-6">
        <div class="flex items-center space-x-4 lg:space-x-6 w-64">
          <div class="text-xs lg:text-sm text-white flex flex-col space-y-1">
            <span id="currentDate" class="font-semibold text-sm lg:text-lg"></span>
            <div class="text-white/80 text-xs lg:text-sm">
              <i class="ri-time-line mr-1 lg:mr-2"></i>
              <span id="currentTime"></span>
            </div>
          </div>
        </div>
        <div class="flex-1 text-center">
          <h1 class="text-xl sm:text-2xl lg:text-3xl font-bold text-white">PROMOTIONAL IMAGES</h1>
        </div>
        <div class="w-64"></div> <!-- Spacer to balance the header -->
      </div>
    </header>
    <div class="container mx-auto p-6 lg:p-8">
      <div class="flex justify-between items-center mb-8">
        <?php if (isset($_SESSION['admin_logged_in'])): ?>
            <a href="admin.php" class="inline-flex items-center text-xs sm:text-sm bg-black text-white rounded-lg px-4 py-2 hover:bg-gray-800 transition-colors">
              <i class="fas fa-arrow-left mr-2"></i>
              Back to Dashboard
            </a>
        <?php else: ?>
            <a href="staff.php" class="inline-flex items-center text-xs sm:text-sm bg-black text-white rounded-lg px-4 py-2 hover:bg-gray-800 transition-colors">
              <i class="fas fa-arrow-left mr-2"></i>
              Back to Dashboard
            </a>
        <?php endif; ?>
        <a href="archived_promotions.php" class="inline-flex items-center text-xs sm:text-sm bg-orange-500 text-white rounded-lg px-4 py-2 hover:bg-orange-600 transition-colors">
          <i class="fas fa-archive mr-2"></i>
          View Archived Promotions
        </a>
      </div>
      <div class="bg-white rounded-2xl shadow-lg p-8">
        <div class="flex items-center mb-2">
          <i class="ri-image-2-line mr-3 text-2xl text-blue-600"></i>
          <h2 class="text-2xl font-bold text-gray-800">Promotional Image Slots</h2>
        </div>
        <p class="text-gray-500 mb-8">Upload, manage, or archive the images for your promotional slots.</p>
        
        <div id="promoGrid" class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 xl:grid-cols-5 gap-6">
          <?php for ($slot = 1; $slot <= 10; $slot++): ?>
            <?php
              $title = isset($promoMeta[$slot]['title']) ? htmlspecialchars($promoMeta[$slot]['title']) : 'Image ' . $slot;
              $desc = isset($promoMeta[$slot]['description']) ? htmlspecialchars($promoMeta[$slot]['description']) : 'Upload a promotional image for your store or product.';
              $filename = isset($promoMeta[$slot]['filename']) ? $promoMeta[$slot]['filename'] : '';
              $imageUrl = '';
              if ($filename) {
                $imageUrl = 'promotional_images/' . rawurlencode($filename);
              }
            ?>
            <div class="promo-card p-4 text-center relative" data-slot="<?= $slot ?>">
              <div class="drag-handle absolute top-2 left-2 text-gray-400 p-2 hover:text-black transition-colors"><i class="fas fa-grip-vertical"></i></div>
              <div class="flex items-center justify-center gap-2 mb-2">
                <span class="promo-title text-lg font-bold text-gray-800"><?= $title ?></span>
                <button class="edit-title-btn text-gray-400 hover:text-blue-600 transition-colors duration-300" aria-label="Edit title and description"><i class="fas fa-pen-to-square"></i></button>
              </div>
              <p class="promo-desc text-sm text-gray-500 mb-4 h-10"><?= $desc ?></p>
              
              <form class="edit-form hidden w-full flex flex-col items-center mb-4">
                <input type="text" class="edit-title-input border rounded-md px-2 py-1 mb-2 w-full text-center" value="<?= $title ?>" />
                <textarea class="edit-desc-input border rounded-md px-2 py-1 mb-2 w-full text-center h-20 resize-none"><?= $desc ?></textarea>
                <div class="flex gap-2">
                  <button type="button" class="save-edit-btn btn bg-blue-600 text-white font-semibold py-1 px-3 rounded-md text-sm">Save</button>
                  <button type="button" class="cancel-edit-btn btn bg-gray-200 text-gray-700 font-semibold py-1 px-3 rounded-md text-sm">Cancel</button>
                </div>
              </form>

              <div class="aspect-video w-full bg-gray-100 rounded-lg flex items-center justify-center shadow-inner border border-gray-200 relative overflow-hidden mb-4" style="min-height: 200px;">
                <?php if ($imageUrl): ?>
                  <img class="image-preview absolute inset-0 w-full h-full object-cover rounded-lg" style="min-height: 200px;" src="<?= $imageUrl ?>" alt="<?= $title ?>">
                <?php else: ?>
                  <div class="image-placeholder" style="min-height: 200px;"><i class="ri-image-add-line"></i></div>
                <?php endif; ?>
                <input type="file" class="promo-upload-input absolute inset-0 opacity-0 w-full h-full <?php echo !$imageUrl ? 'cursor-pointer' : 'pointer-events-none'; ?>" accept="image/*" />
                <div class="spinner hidden absolute"></div>
              </div>
              
              <div class="upload-progress-bar w-full h-1.5 bg-gray-200 rounded-full overflow-hidden mb-4 hidden"><div class="upload-progress-bar-inner bg-blue-500 h-full rounded-full"></div></div>

              <div class="grid grid-cols-2 gap-2 w-full">
                <button type="button" class="btn bg-blue-500 hover:bg-blue-600 text-white font-semibold py-2 px-4 rounded-lg text-sm upload-btn"><i class="ri-upload-2-line mr-1"></i> Upload</button>
                <button type="button" class="btn bg-amber-500 hover:bg-amber-600 text-white font-semibold py-2 px-4 rounded-lg text-sm archive-btn" <?= !$filename ? 'disabled' : '' ?>><i class="ri-archive-line mr-1"></i> Archive</button>
              </div>
              <?php if ($filename): ?>
              <div class="mt-2">
                <button type="button" class="btn bg-red-500 hover:bg-red-600 text-white font-semibold py-2 px-4 rounded-lg text-sm delete-btn w-full"><i class="ri-delete-bin-line mr-1"></i> Delete</button>
              </div>
              <?php endif; ?>
            </div>
          <?php endfor; ?>
        </div>
    </div>

    <!-- Text-Based Promotions Section -->
    <div class="bg-white rounded-2xl shadow-lg p-8 mt-12">
        <div class="flex items-center mb-2">
            <i class="ri-price-tag-3-line mr-3 text-2xl text-green-600"></i>
            <h2 class="text-2xl font-bold text-gray-800">Scrolling Text Promotions</h2>
        </div>
        <p class="text-gray-500 mb-6">Add or manage short promotional texts that will scroll across the top of the customer kiosk screen.</p>

        <!-- Add New Ad Form -->
        <form id="addTextAdForm" class="flex items-start sm:items-center gap-4 mb-8 flex-col sm:flex-row">
            <div class="flex-grow w-full flex items-center gap-2">
                <select id="promoType" class="border-gray-300 rounded-lg shadow-sm focus:border-green-500 focus:ring-green-500">
                    <option value="" selected>Choose type...</option>
                    <option value="🔥 Sales: ">Sales</option>
                    <option value="💰 Discounts: ">Discounts</option>
                    <option value="🎉 Promos: ">Promos</option>
                    <option value="🎁 Giveaways: ">Giveaways</option>
                    </select>
                <input type="text" name="content" id="newAdContent" class="flex-grow border-gray-300 rounded-lg shadow-sm focus:border-green-500 focus:ring-green-500" placeholder="Enter promotion details here..." required>
            </div>
            <button type="submit" class="btn bg-green-500 hover:bg-green-600 text-white font-semibold py-2 px-5 rounded-lg inline-flex items-center">
                <i class="ri-add-line mr-2"></i> Add
            </button>
        </form>

        <!-- List of Ads -->
        <div id="textAdsList" class="space-y-3">
            <?php if (empty($textAds)): ?>
                <p class="text-center text-gray-500 py-4">No text promotions have been added yet.</p>
            <?php else: ?>
                <?php foreach ($textAds as $ad): ?>
                    <div class="ad-item flex items-center justify-between bg-gray-50 p-3 rounded-lg border border-gray-200" data-id="<?= $ad['id'] ?>">
                        <p class="ad-content text-gray-700"><?= htmlspecialchars($ad['content']) ?></p>
                        <div class="ad-actions flex items-center gap-3 opacity-0 transform translateX(5px) transition-all duration-300">
                            <button class="edit-ad-btn text-gray-500 hover:text-blue-600" title="Edit"><i class="fas fa-pen"></i></button>
                            <button class="delete-ad-btn text-gray-500 hover:text-red-600" title="Delete"><i class="fas fa-trash"></i></button>
                        </div>
                        <div class="edit-ad-form hidden flex-grow flex items-center gap-2 ml-4">
                            <input type="text" class="edit-ad-input flex-grow border-gray-300 rounded-md shadow-sm text-sm" value="<?= htmlspecialchars($ad['content']) ?>">
                            <button class="save-ad-btn text-green-600 hover:text-green-800"><i class="fas fa-check"></i></button>
                            <button class="cancel-ad-edit-btn text-red-600 hover:text-red-800"><i class="fas fa-times"></i></button>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

</div>
<!-- Add this modal HTML just before </body> -->
<div id="confirmModal" class="fixed inset-0 z-50 flex items-center justify-center bg-black bg-opacity-40 hidden">
  <div class="bg-white rounded-xl shadow-lg p-6 w-full max-w-md text-center">
    <div class="mb-4 text-lg font-semibold text-gray-800" id="confirmModalTitle">Confirm Action</div>
    <div class="mb-6 text-gray-600" id="confirmModalMessage">Are you sure?</div>
    <div class="flex justify-center gap-4">
      <button id="confirmModalYes" class="bg-black text-white px-4 py-2 rounded hover:bg-gray-800">Yes</button>
      <button id="confirmModalNo" class="bg-gray-300 text-gray-700 px-4 py-2 rounded hover:bg-gray-400">Cancel</button>
    </div>
  </div>
</div>
<!-- Success Modal HTML -->
<div id="successModal" class="fixed inset-0 z-50 flex items-center justify-center bg-black bg-opacity-40 hidden">
  <div class="bg-white rounded-xl shadow-lg p-6 w-full max-w-md text-center">
    <div class="mb-4 text-lg font-semibold text-green-700 flex items-center justify-center gap-2">
      <i class="ri-checkbox-circle-line text-2xl text-green-600"></i> Success
    </div>
    <div class="mb-6 text-gray-700" id="successModalMessage">Title and description updated successfully!</div>
    <button id="successModalOk" class="bg-black text-white px-4 py-2 rounded hover:bg-gray-800">OK</button>
  </div>
</div>

<!-- Generic Message Modal -->
<div id="messageModal" class="fixed inset-0 z-50 flex items-center justify-center bg-black bg-opacity-40 hidden">
  <div class="bg-white rounded-xl shadow-lg p-6 w-full max-w-md text-center">
    <div class="mb-4 text-lg font-semibold flex items-center justify-center gap-2" id="messageModalHeader">
      <!-- Icon and Title will be set by JS -->
    </div>
    <div class="mb-6 text-gray-700" id="messageModalMessage">Your message here.</div>
    <button id="messageModalOk" class="bg-black text-white px-4 py-2 rounded hover:bg-gray-800">OK</button>
  </div>
</div>

<script>
const existingFilenames = <?= json_encode(array_values(array_filter(array_column($promoMeta, 'filename')))) ?>;

function showConfirmModal({ message, onConfirm }) {
  const modal = document.getElementById('confirmModal');
  const msg = document.getElementById('confirmModalMessage');
  const title = document.getElementById('confirmModalTitle');
  const yesBtn = document.getElementById('confirmModalYes');
  const noBtn = document.getElementById('confirmModalNo');
  msg.textContent = message;
  modal.classList.remove('hidden');
  function cleanup() {
    modal.classList.add('hidden');
    yesBtn.removeEventListener('click', onYes);
    noBtn.removeEventListener('click', onNo);
  }
  function onYes() {
    cleanup();
    if (onConfirm) onConfirm();
  }

  function onNo() {
    cleanup();
  }

  yesBtn.addEventListener('click', onYes);
  noBtn.addEventListener('click', onNo);
  // Also close on background click
  modal.addEventListener('click', (e) => { if (e.target === modal) cleanup(); });
}

function showSuccessModal(message) {
  const modal = document.getElementById('successModal');
  const msg = document.getElementById('successModalMessage');
  const okBtn = document.getElementById('successModalOk');
  msg.textContent = message;
  modal.classList.remove('hidden');
  function cleanup() {
    modal.classList.add('hidden');
    okBtn.removeEventListener('click', onOk);
    window.location.reload(); // Reload the page on success
  }
  function onOk() {
    cleanup();
  }
  okBtn.addEventListener('click', onOk);
}

function showMessageModal({ title, message, type = 'info' }) {
  const modal = document.getElementById('messageModal');
  const header = document.getElementById('messageModalHeader');
  const msg = document.getElementById('messageModalMessage');
  const okBtn = document.getElementById('messageModalOk');

  let icon = '';
  let titleColor = 'text-gray-800';
  if (type === 'success') {
    icon = '<i class="ri-checkbox-circle-line text-2xl text-green-600"></i>';
    titleColor = 'text-green-700';
  } else if (type === 'error') {
    icon = '<i class="ri-error-warning-line text-2xl text-red-600"></i>';
    titleColor = 'text-red-700';
  }

  header.innerHTML = `${icon} <span class="${titleColor}">${title}</span>`;
  msg.textContent = message;
  modal.classList.remove('hidden');

  function cleanup() {
    modal.classList.add('hidden');
  }

  okBtn.onclick = cleanup;
}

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
  updateTime();
});

// --- Drag and Drop Reordering Logic ---
document.addEventListener('DOMContentLoaded', function () {
    const promoGrid = document.getElementById('promoGrid');
    if (promoGrid) {
        new Sortable(promoGrid, {
            animation: 150,
            handle: '.drag-handle', // Restrict dragging to the handle
            onEnd: function (evt) {
                const items = promoGrid.querySelectorAll('.promo-card');
                const newOrder = Array.from(items).map(item => parseInt(item.dataset.slot));

                // Show a saving indicator
                showMessageModal({ title: 'Saving...', message: 'Updating the order of promotions.', type: 'info' });

                fetch('reorder_promotions.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ newOrder: newOrder })
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        showSuccessModal('Order updated successfully! The page will now reload.');
                    } else {
                        showMessageModal({ title: 'Error', message: data.message || 'Failed to update order.', type: 'error' });
                    }
                })
                .catch(error => showMessageModal({ title: 'Network Error', message: 'Could not save the new order.', type: 'error' }));
            }
        });
    }
});

// Helper: Format bytes as MB
function formatBytes(bytes) {
  if (bytes === 0) return '0 MB';
  return (bytes / 1048576).toFixed(2) + ' MB';
}

// Helper: Get file extension
function getFileExtension(filename) {
  return filename.split('.').pop().toUpperCase();
}

document.querySelectorAll('.promo-card').forEach(function(box, idx) {
  // Elements
  const editBtn = box.querySelector('.edit-title-btn');
  const titleSpan = box.querySelector('.promo-title');
  const descSpan = box.querySelector('.promo-desc');
  const form = box.querySelector('.edit-form');
  const titleInput = form.querySelector('.edit-title-input');
  const descInput = form.querySelector('.edit-desc-input');
  const saveBtn = form.querySelector('.save-edit-btn');
  const cancelBtn = form.querySelector('.cancel-edit-btn');
  const uploadInput = box.querySelector('.promo-upload-input');
  const deleteBtn = box.querySelector('.delete-btn'); // Corrected selector
  const uploadBtn = box.querySelector('.upload-btn'); // This was already correct
  const spinner = box.querySelector('.spinner');
  const progressBar = box.querySelector('.upload-progress-bar');
  const progressBarInner = box.querySelector('.upload-progress-bar-inner');

  // Edit title/desc
  if (editBtn) {
    editBtn.addEventListener('click', function() {
      form.classList.remove('hidden');
      titleSpan.style.display = 'none';
      descSpan.style.display = 'none';
      editBtn.style.display = 'none';
      titleInput.value = titleSpan.textContent;
      descInput.value = descSpan.textContent;
    });
  }

  if (saveBtn) {
    saveBtn.addEventListener('click', function() {
      showConfirmModal({
        message: 'Save changes to the title and description?',
        onConfirm: function() {
          // Client-side validation for empty title/description
          if (titleInput.value.trim() === '' || descInput.value.trim() === '') { 
            showMessageModal({
              title: 'Validation Error',
              message: 'Title and description cannot be empty.',
              type: 'error'
            });
            return;
          }

          titleSpan.textContent = titleInput.value;
          descSpan.textContent = descInput.value;
          form.classList.add('hidden');
          titleSpan.style.display = '';
          descSpan.style.display = '';
          editBtn.style.display = '';

          fetch('save_promotional_image_meta.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
              slot: idx + 1,
              title: titleInput.value,
              description: descInput.value
            })
          })
          .then(response => response.json())
          .then(data => {
            if (data.success) {
              showSuccessModal('Title and description updated successfully! The page will now reload.');
            } else {
              showMessageModal({
                title: 'Save Failed',
                message: data.message || 'An unknown error occurred while saving.',
                type: 'error'
              });
            }
          })
          .catch((error) => {
            console.error('Save Meta Error:', error);
            showMessageModal({ title: 'Error', message: 'A network error occurred while saving.', type: 'error' });
          });
        }
      });
    });
  }

  if (cancelBtn) {
    cancelBtn.addEventListener('click', function() {
      form.classList.add('hidden');
      titleSpan.style.display = '';
      descSpan.style.display = '';
      editBtn.style.display = '';
    });
  }

  // Upload video
  if (uploadBtn) {
    uploadBtn.addEventListener('click', function() {
      uploadInput.click();
    });
  }

  if (uploadInput) {
    uploadInput.addEventListener('change', function(e) {
      const file = e.target.files[0];
      if (!file) return;

      // --- DUPLICATE IMAGE CHECK ---
      // Get all file inputs on the page to check against.
      const allUploadInputs = document.querySelectorAll('.promo-upload-input');
      for (const otherInput of allUploadInputs) {
        // Skip checking the input against itself.
        if (otherInput === uploadInput) continue;

        const otherFile = otherInput.files[0];
        // If another input has a file, and it matches the name and size of the new file, it's a duplicate.
        if (otherFile && file.name === otherFile.name && file.size === otherFile.size) {
          showMessageModal({
            title: 'Duplicate Image',
            message: 'This image has already been selected for another slot. Please choose a different image.',
            type: 'error'
          });
          uploadInput.value = ''; // Clear the invalid selection.
          return; // Stop the upload process.
        }
      }

      // Client-side validation for images
      const maxImageSize = 20 * 1024 * 1024; // 20MB, to match server limit
      if (file.size > maxImageSize) {
        showMessageModal({ title: 'File Too Large', message: 'File size exceeds 20MB limit. Please choose a smaller file.', type: 'error' });
        uploadInput.value = '';
        return;
      }

      // Validate file type first
      if (!file.type.startsWith('image/')) {
        showMessageModal({ title: 'Invalid File Type', message: 'Please select a valid image file (JPG, PNG, GIF, WEBP, etc.).', type: 'error' });
        uploadInput.value = ''; // Reset input
        return;
      }

      // All upload logic goes here
      if (spinner) spinner.classList.remove('hidden');
        if (progressBar) {
          progressBar.style.display = 'block';
          progressBarInner.style.width = '0%';
        }
        uploadBtn.disabled = true;
        
        const formData = new FormData();
        formData.append('image', file);
        formData.append('slot', idx + 1);
        
        const xhr = new XMLHttpRequest();
        xhr.open('POST', 'upload_promotional_image.php', true);
        
        xhr.upload.onprogress = function(progressEvent) {
          if (progressEvent.lengthComputable && progressBarInner) {
            const percent = (progressEvent.loaded / progressEvent.total) * 100;
            progressBarInner.style.width = percent + '%';
          }
        };
        
        xhr.onload = function() {
          uploadBtn.disabled = false;
          if (spinner) spinner.classList.add('hidden');
          if (progressBar) progressBar.style.display = 'none';
          
          if (xhr.status === 200) {
            let data;
            try {
              data = JSON.parse(xhr.responseText);
            } catch (err) {
              data = { success: false, message: 'Invalid response from server.' };
            }
            
            if (data.success) {
              showSuccessModal('Image uploaded successfully! The page will now reload.');
            } else {
              alert('Upload failed: ' + (data.message || 'Unknown error'));
              uploadInput.value = ''; // Reset input on failure
            }
          } else {
            alert('An error occurred while uploading the image. Status: ' + xhr.status);
            uploadInput.value = ''; // Reset input on failure
          }
        };
        
        xhr.onerror = function() {
          uploadBtn.disabled = false;
          if (spinner) spinner.classList.add('hidden');
          if (progressBar) progressBar.style.display = 'none';
          alert('A network error occurred while uploading the image.');
          uploadInput.value = ''; // Reset input on failure
        };
        
        xhr.send(formData);
    });
  }

  // Archive video
  const archiveBtn = box.querySelector('.archive-btn'); // This was already correct
  if (archiveBtn) {
    archiveBtn.addEventListener('click', function() {
      showConfirmModal({
        message: 'Are you sure you want to archive this promotion?',
        onConfirm: function() {
          if (spinner) spinner.classList.remove('hidden');
          fetch('archive_promotion.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ slot: idx + 1 })
          })
          .then(response => response.json())
          .then(data => {
            if (spinner) spinner.classList.add('hidden');
            if (data.success) {
              showSuccessModal('Promotion archived successfully! The page will now reload.');
            } else {
              alert('Archive failed: ' + data.message);
            }
          })
          .catch(() => {
            if (spinner) spinner.classList.add('hidden');
            alert('An error occurred while archiving the promotion.');
          });
        }
      });
    });
  }

  // Delete video
  if (deleteBtn) { // This was already correct
    deleteBtn.addEventListener('click', function() {
      showConfirmModal({
        message: 'Are you sure you want to delete this promotion? This action cannot be undone.',
        onConfirm: function() {
          if (spinner) spinner.classList.remove('hidden');
          fetch('delete_promotional_image.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ slot: idx + 1 })
          })
          .then(response => response.json())
          .then(data => {
            if (spinner) spinner.classList.add('hidden');
            if (data.success) {
              showSuccessModal('Promotion deleted successfully! The page will now reload.');
            } else {
              alert('Delete failed: ' + data.message);
            }
          })
          .catch(() => {
            if (spinner) spinner.classList.add('hidden');
            alert('An error occurred while deleting the promotion.');
          });
        }
      });
    });
  }

  // Always enable the edit button
  function updateEditBtnState() {
    if (editBtn) {
      editBtn.disabled = false;
      editBtn.classList.remove('opacity-50', 'pointer-events-none');
      editBtn.title = 'Edit Title & Description';
    }
  }
  updateEditBtnState();
});

// --- Text Ad Management Logic ---
document.addEventListener('DOMContentLoaded', function() {
    const addForm = document.getElementById('addTextAdForm');
    const adsList = document.getElementById('textAdsList');

    const promoTypeSelect = document.getElementById('promoType');
    const newAdContentInput = document.getElementById('newAdContent');

    if (promoTypeSelect && newAdContentInput) {
        promoTypeSelect.addEventListener('change', function() {
            const selectedValue = this.value;
            const currentContent = newAdContentInput.value;
            // Regex to find and replace any existing prefix
            const prefixRegex = /^(🔥 Sales: |💰 Discounts: |🎉 Promos: |🎁 Giveaways: |⚙️ Specifications: )/;
            
            newAdContentInput.value = selectedValue + currentContent.replace(prefixRegex, '');
            newAdContentInput.focus();
        });
    }

    // Add new ad
    addForm.addEventListener('submit', function(e) {
        e.preventDefault();
        const contentInput = document.getElementById('newAdContent');
        const content = contentInput.value.trim();
        if (!content) return;

        const formData = new FormData();
        formData.append('action', 'add');
        formData.append('content', content);

        fetch('text_ads_api.php', { method: 'POST', body: formData })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    showSuccessModal('Promotion added successfully! The page will now reload.');
                } else {
                    alert('Error: ' + data.message);
                }
            });
    });

    // Edit and Delete ad event delegation
    adsList.addEventListener('click', function(e) {
        const adItem = e.target.closest('.ad-item');
        if (!adItem) return;
        const adId = adItem.dataset.id;

        // Edit button clicked
        if (e.target.closest('.edit-ad-btn')) {
            adItem.querySelector('.ad-content').classList.add('hidden');
            adItem.querySelector('.ad-actions').classList.add('hidden');
            adItem.querySelector('.edit-ad-form').classList.remove('hidden');
        }

        // Cancel edit
        if (e.target.closest('.cancel-ad-edit-btn')) {
            adItem.querySelector('.ad-content').classList.remove('hidden');
            adItem.querySelector('.ad-actions').classList.remove('hidden');
            adItem.querySelector('.edit-ad-form').classList.add('hidden');
        }

        // Save edit
        if (e.target.closest('.save-ad-btn')) {
            const newContent = adItem.querySelector('.edit-ad-input').value.trim();
            if (!newContent) return;

            const formData = new FormData();
            formData.append('action', 'update');
            formData.append('id', adId);
            formData.append('content', newContent);

            fetch('text_ads_api.php', { method: 'POST', body: formData })
                .then(res => res.json())
                .then(data => {
                    if (data.success) {
                        adItem.querySelector('.ad-content').textContent = newContent;
                        adItem.querySelector('.ad-content').classList.remove('hidden');
                        adItem.querySelector('.ad-actions').classList.remove('hidden');
                        adItem.querySelector('.edit-ad-form').classList.add('hidden');
                        showSuccessModal('Promotion updated!');
                    } else {
                        alert('Error: ' + data.message);
                    }
                });
        }

        // Delete button clicked
        if (e.target.closest('.delete-ad-btn')) {
            showConfirmModal({
                message: 'Are you sure you want to permanently delete this promotion?',
                onConfirm: () => {
                    const formData = new FormData();
                    formData.append('action', 'delete');
                    formData.append('id', adId);

                    fetch('text_ads_api.php', { method: 'POST', body: formData })
                        .then(res => res.json())
                        .then(data => {
                            if (data.success) {
                                adItem.style.transition = 'opacity 0.3s ease';
                                adItem.style.opacity = '0';
                                setTimeout(() => adItem.remove(), 300);
                                showSuccessModal('Promotion deleted!');
                            } else {
                                alert('Error: ' + data.message);
                            }
                        });
                }
            });
        }
    });
});

</script>
</body>
</html>