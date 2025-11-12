<?php
// Reusable sidebar component for staff

// The following variables are expected to be defined in the parent page before including this file:
// $conn: The database connection object.
// $currentPage: A string representing the current page's filename (e.g., 'staff.php').

// Fetch pending reservation count for notification
$pending_reservation_count = 0;
if (isset($conn)) {
    try {
        $reservationStmt = $conn->query("SELECT COUNT(*) AS pending_reservation_count FROM reservations WHERE status = 'pending' AND (archived IS NULL OR archived = 0)");
        $reservationRow = $reservationStmt->fetch(PDO::FETCH_ASSOC);
        $pending_reservation_count = $reservationRow ? (int)$reservationRow['pending_reservation_count'] : 0;
    } catch (PDOException $e) {
        // Log error, but don't break the page
        error_log("Error fetching reservation count for sidebar: " . $e->getMessage());
    }
}

// Sidebar navigation items array for staff
$sidebarItems = [
   
        [
        'href' => 'staff_inventory.php',
        'icon' => '<i class="ri-store-2-line text-xl text-orange-400"></i>',
        'text' => 'INVENTORY',
        'tooltip' => '',
        'iconBg' => 'bg-gradient-to-br from-orange-500/20 to-red-500/20',
    ],
    [
        'href' => 'reserved.php',
        'icon' => '<i class="ri-calendar-check-line text-xl text-purple-400"></i>',
        'text' => 'RESERVATIONS',
        'tooltip' => '',
        'iconBg' => 'bg-gradient-to-br from-purple-500/20 to-pink-500/20',
        'badge' => $pending_reservation_count,
    ],
    [
        'href' => 'promotional_images.php',
        'icon' => '<i class="ri-image-line text-xl text-pink-500"></i>',
        'text' => 'PROMOTIONALS',
        'tooltip' => '',
        'iconBg' => 'bg-gradient-to-br from-pink-500/20 to-yellow-500/20',
    ],
   
];
?>

<!-- Enhanced Sidebar -->
<div id="sidebar" class="w-64 h-screen fixed shadow-md flex flex-col z-40 transition-all duration-300" style="background: linear-gradient(180deg, #1a1a1a 0%, #2d2d2d 50%, #1a1a1a 100%);">
    <div class="p-6 flex items-center justify-center relative"></div>

    <div class="px-6 py-4 border-b border-white/10">
        <div class="flex flex-col items-center cursor-pointer">
            <img src="images/iCenter.png" alt="Admin Logo" class="w-20 h-20 rounded-lg border-2 border-white/50 shadow-lg">
        </div>
    </div>

    <div class="flex-1 overflow-y-auto custom-scrollbar">
    <style>
      .nav-item {
        transition: all 0.3s ease;
        border: 1px solid transparent;
      }
      .nav-item:hover {
        background: rgba(255, 255, 255, 0.05);
        border-color: rgba(255, 255, 255, 0.97);
        transform: translateY(-2px);
        box-shadow: 0 4px 12px rgba(0,0,0,0.1);
      }
    </style>
        <nav class="px-4 py-2">
            <div class="space-y-2">
                <?php foreach ($sidebarItems as $item): 
                    $isInventoryPage = ($item['href'] === 'staff_inventory.php' && in_array($currentPage, ['staff.php', 'staff_inventory.php']));
                    $isActive = (isset($currentPage) && ($currentPage === $item['href'] || $isInventoryPage)) ? 'active' : '';
                ?>
                    <a href="<?= $item['href'] ?>" class="nav-item flex items-center px-4 py-4 text-base font-medium rounded-xl text-gray-300 group <?= $isActive ?>" data-title="<?= htmlspecialchars($item['text']) ?>">
                        <div class="nav-icon w-8 h-8 flex items-center justify-center mr-4 <?= $item['iconBg'] ?> rounded-lg">
                            <?= $item['icon'] ?>
                        </div>
                        <span class="sidebar-text"><?= htmlspecialchars($item['text']) ?></span>
                        <?php if (isset($item['badge']) && $item['badge'] > 0): ?>
                            <span style="position: absolute; right: 12px; background: #ff4c4c; color: #fff; border-radius: 50%; padding: 2px 7px; font-size: 0.85em; font-weight: bold; border: 2px solid #fff; min-width: 22px; text-align: center; line-height: 1;"><?= $item['badge'] ?></span>
                        <?php endif; ?>
                        <span class="sidebar-tooltip"><?= htmlspecialchars($item['tooltip']) ?></span>
                    </a>
                <?php endforeach; ?>
            </div>
        </nav>
    </div>

    <div class="p-4 border-t border-white/10">
        <button id="logoutButton" type="button" class="nav-item flex items-center justify-center w-full px-4 py-3 text-sm font-medium text-white bg-gradient-to-r from-red-500 to-red-600 rounded-xl hover:from-red-600 hover:to-red-700 whitespace-nowrap transition-all duration-300 group shadow-lg hover:shadow-xl" data-title="Log Out">
            <div class="nav-icon w-6 h-6 flex items-center justify-center mr-3 bg-white/20 rounded-lg group-hover:bg-white/30 transition-all duration-300 overflow-hidden">
                <i class="ri-logout-box-line text-lg"></i>
            </div>
            <span class="sidebar-text">Log Out</span>
        </button>
    </div>
</div>

<!-- Sidebar Overlay for mobile -->
<div class="sidebar-overlay" id="sidebarOverlay"></div>