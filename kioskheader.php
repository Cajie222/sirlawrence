<?php
$currentPath = parse_url($_SERVER['REQUEST_URI'] ?? '/kiosk.php', PHP_URL_PATH);
$currentPage = basename($currentPath);
$isStoreActive = ($currentPage === 'kiosk.php');
$isReservationsActive = ($currentPage === 'reservations.php');
$isCompareActive = ($currentPage === 'compare.php');
$isHomeActive = ($currentPage === 'index.php');
?>
<header style="position: relative; z-index: 10000;">
  <!-- Hamburger Icon (visible on mobile, top right) -->
  <button type="button" class="mobile-nav-toggle" id="mobileNavToggle" aria-label="Open navigation">
    <span></span>
    <span></span>
    <span></span>
  </button>

  <!-- Mobile Navigation Modal (hidden by default) -->
  <div id="mobileNavModal" class="modal nav-modal">
    <div class="modal-content nav-modal-content">
      <span class="close" id="closeMobileNavModal">&times;</span>
      <nav class="mobile-nav-links">
        <ul>
          <li><a href="index.php"<?php if ($isHomeActive) { echo ' class="active" aria-current="page"'; } ?>>Home</a></li>
          <li><a href="kiosk.php"<?php if ($isStoreActive) { echo ' class="active" aria-current="page"'; } ?>>Store</a></li>
          <li><a href="reservations.php"<?php if ($isReservationsActive) { echo ' class="active" aria-current="page"'; } ?>>Reservations</a></li>
          <li><a href="compare.php"<?php if ($isCompareActive) { echo ' class="active" aria-current="page"'; } ?>>Compare</a></li>
          <li>
            <span class="nav-modal-section-title">Products</span>
            <ul>
              <?php
              $productCategories = getAllCategories($conn);
              $linkMap = [
                'ACCESSORIES' => 'accessories.php',
                'AIRPODS' => 'airpods.php',
                'ANDROID' => 'android.php',
                'IPAD' => 'ipad.php',
                'IPHONE' => 'iphone.php',
                'PC SET' => 'pcset.php',
                'PRINTER' => 'printer.php',
                'LAPTOP' => 'laptop.php',
              ];
              foreach($productCategories as $category) {
                // Convert array to string if needed
                $categoryName = is_array($category) ? (string)($category['category_name'] ?? $category[0] ?? '') : (string)$category;
                if(!in_array($categoryName, ['Featured', 'Best Seller']) && !empty($categoryName)) {
                  $link = isset($linkMap[$categoryName]) ? $linkMap[$categoryName] : 'get_categories.php?category=' . urlencode($categoryName);
                  $linkActive = (basename(parse_url($link, PHP_URL_PATH)) === $currentPage);
                  echo '<li><a href="' . htmlspecialchars($link) . '"' . ($linkActive ? ' class="active" aria-current="page"' : '') . '>' . htmlspecialchars($categoryName) . '</a></li>';
                }
              }
              ?>
            </ul>
          </li>
          <li>
            <span class="nav-modal-section-title">Customer Care</span>
            <ul>
              <li><a href="javascript:void(0);" class="care-modal-trigger" data-modal="contactUsModal">Contact Us</a></li>
              <li><a href="javascript:void(0);" class="care-modal-trigger" data-modal="howToOrderModal">How to Order</a></li>
              <li><a href="javascript:void(0);" class="care-modal-trigger" data-modal="returnsRefundsModal">Returns and Refunds</a></li>
              <li><a href="javascript:void(0);" class="care-modal-trigger" data-modal="warrantyModal">Warranty</a></li>
              <li><a href="javascript:void(0);" class="care-modal-trigger" data-modal="faqModal">FAQ</a></li>
            </ul>
          </li>
        </ul>
      </nav>
    </div>
  </div>

  <nav class="menu-bar" style="position: relative;">
    <div class="logo-search-container" style="display: flex; align-items: center;">
      <img src="images/iCenter.png" alt="Logo" class="logo" style="height: 70px; margin-right: 30px; border: 2px solid #ffffff; border-radius: 15px; padding: 8px; transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1); background: rgba(255, 255, 255, 0.08); position: relative; overflow: hidden; box-shadow: 0 4px 16px rgba(0, 125, 209, 0.15);" />
    </div>
    <div class="menu-wrapper" style="flex: 1; display: flex; justify-content: center;">
      <ul style="display: flex; gap: 36px; align-items: center; justify-content: center; margin: 0; padding: 0; list-style: none;">
        <li class="nav-collections">
          <a href="kiosk.php#container2"<?php if ($isStoreActive) { echo ' class="active" aria-current="page"'; } ?>>STORE</a>
        </li>
        <li class="nav-products">
          <span class="dropdown-toggle" data-target="productsDropdown" role="button" aria-haspopup="true" aria-expanded="false" aria-label="Toggle products menu">
            PRODUCTS <i class="fas fa-caret-down"></i>
          </span>
          <div id="productsDropdown" class="dropdown-menu">
            <?php
            // Define the specific products in the desired order
            $specificProducts = [
              'IPHONE' => 'iphone.php',
              'IPAD' => 'ipad.php',
              'ANDROID' => 'android.php',
              'LAPTOP' => 'laptop.php',
              'ACCESSORIES' => 'accessories.php',
              'AIRPODS' => 'airpods.php',
              'PRINTER' => 'printer.php',
              'PC SET' => 'pcset.php',
            ];
            
            foreach($specificProducts as $productName => $link) {
              $linkActive = (basename(parse_url($link, PHP_URL_PATH)) === $currentPage);
              echo '<a href="' . htmlspecialchars($link) . '"' . ($linkActive ? ' class="active" aria-current="page"' : '') . '>' . htmlspecialchars($productName) . '</a>';
            }
            ?>
          </div>
        </li>
        <li>
          <a href="reservations.php"<?php if ($isReservationsActive) { echo ' class="active" aria-current="page"'; } ?>>RESERVATION</a>
        </li>
        <li>
          <a href="compare.php"<?php if ($isCompareActive) { echo ' class="active" aria-current="page"'; } ?>>COMPARISON</a>
        </li>
        <li>
          <button class="dropdown-toggle" data-target="careDropdown" aria-haspopup="true" aria-expanded="false" aria-label="Toggle customer care menu">
            CUSTOMER CARE <i class="fas fa-caret-down"></i>
          </button>
          <div id="careDropdown" class="dropdown-menu" style="display: none;">
            <a href="javascript:void(0);" class="care-modal-trigger" data-modal="contactUsModal"><i class="fas fa-headset fa-fw mr-2"></i>Contact Us</a>
            <a href="javascript:void(0);" class="care-modal-trigger" data-modal="howToOrderModal"><i class="fas fa-shopping-cart fa-fw mr-2"></i>How to Order</a>
            <a href="javascript:void(0);" class="care-modal-trigger" data-modal="returnsRefundsModal"><i class="fas fa-undo-alt fa-fw mr-2"></i>Returns and Refunds</a>
            <a href="javascript:void(0);" class="care-modal-trigger" data-modal="warrantyModal"><i class="fas fa-shield-alt fa-fw mr-2"></i>Warranty</a>
            <a href="javascript:void(0);" class="care-modal-trigger" data-modal="faqModal"><i class="fas fa-question-circle fa-fw mr-2"></i>FAQ</a>
          </div>
        </li>
      </ul>
    </div>
    <div class="header-actions" style="position: absolute; top: 18px; right: 32px; display: flex; align-items: center; z-index: 10;">
      <div class="search-container" style="display: flex; align-items: center;">
        <button id="searchIcon" title="Search" aria-label="Open search bar" class="search-icon">
          <i class="fas fa-search"></i>
        </button>
        <input
          type="text"
          id="searchInput"
          class="search-input"
          aria-label="Search for products or brands"
          placeholder="Search for products or brands..."
        />
        <button id="clearSearchBtn" title="Clear Search" style="display:none;">&times;</button>
        <!-- Search results dropdown -->
        <div id="searchResults" class="search-results"></div>
      </div>
    </div>
  </nav>
</header>
<style>
  .menu-bar { 
    display: flex;
    align-items: center;
    justify-content: center;
    position: relative;
    min-height: 120px;
  }
  .menu-wrapper {
    flex: 1;
    display: flex;
    justify-content: center;
  }
  .menu-wrapper ul {
    display: flex;
    gap: 36px;
    align-items: center;
    justify-content: center;
    margin: 0;
    padding: 0;
    list-style: none;
  }
  .menu-wrapper ul li a {
    position: relative;
    text-decoration: none;
  }
  .menu-wrapper ul li a::after {
    content: '';
    position: absolute;
    left: 0;
    right: 0;
    bottom: -8px;
    height: 2px;
    background: #fff;
    opacity: 0;
    transform: scaleX(0);
    transform-origin: left center;
    transition: transform 0.25s ease, opacity 0.25s ease;
  }
  .menu-wrapper ul li a:hover::after {
    opacity: 1;
    transform: scaleX(1);
  }
  .menu-wrapper ul li a.active {
    font-weight: 700;
  }
  .menu-wrapper ul li a.active::after {
    opacity: 1;
    transform: scaleX(1);
  }
  .header-actions {
    position: absolute;
    top: 18px;
    right: 32px;
    display: flex;
    align-items: center;
    z-index: 10;
  }
  @media (max-width: 768px) {
    .header-actions {
      top: 12px;
      right: 16px;
    }
    .menu-bar {
      min-height: 56px;
    }
    .menu-wrapper ul {
      gap: 18px;
    }
  }
</style>
<style>
  /* Global mobile header enforcement (overrides page-level styles) */
  @media (max-width: 1024px) {
    header, .menu-bar {
      background: #000000 !important;
      color: #ffffff !important;
      border-bottom: 1px solid #111111 !important;
      z-index: 100005 !important;
    }
    .menu-bar .logo {
      border-color: #ffffff !important;
      background: transparent !important;
    }
    .menu-wrapper ul li a,
    .menu-wrapper ul li span {
      color: #ffffff !important;
      background: transparent !important;
    }
    /* Force the hamburger (three-line) icon to be visible and white */
    header .mobile-nav-toggle {
      display: flex !important;
      position: fixed !important;
      top: 12px !important;
      right: 12px !important;
      width: 36px !important;
      height: 36px !important;
      gap: 4px !important;
      z-index: 2147483647 !important;
      cursor: pointer !important;
      pointer-events: auto !important;
    }
    header .mobile-nav-toggle span {
      display: block !important;
      width: 24px !important;
      height: 2.5px !important;
      background: #ffffff !important;
      border-radius: 2px !important;
    }
    /* Hide desktop menu on mobile */
    .menu-wrapper {
      display: none !important;
    }
  }
  /* Additional enforcement for touch devices regardless of width */
  @media (pointer: coarse) {
    header .mobile-nav-toggle {
      display: flex !important;
      position: fixed !important;
      top: 12px !important;
      right: 12px !important;
      z-index: 2147483647 !important;
    }
    header .mobile-nav-toggle span { background: #ffffff !important; }
  }
</style>
<style>
  /* Universal Header Style Enforcement */
  header, .menu-bar {
    background: #000000 !important;
    color: #ffffff !important;
    border-bottom: 1px solid #111111 !important;
  }
  .menu-wrapper ul li a,
  .menu-wrapper ul li span,
  .menu-wrapper ul li .dropdown-toggle {
    color: #ffffff !important;
    background: transparent !important;
  }
</style>


  <script>
  document.addEventListener('DOMContentLoaded', function () {
    // Search functionality is now handled entirely by kiosk.js

    // Dropdown toggle logic
    document.querySelectorAll('.dropdown-toggle').forEach(function(toggle) {
      toggle.addEventListener('click', function(e) {
        e.stopPropagation();
        var targetId = this.getAttribute('data-target');
        var dropdown = document.getElementById(targetId);

        // Close other dropdowns
        document.querySelectorAll('.dropdown-menu').forEach(function(menu) {
          if (menu.id !== targetId) {
            menu.style.display = 'none';
            menu.previousElementSibling.setAttribute('aria-expanded', 'false');
          }
        });

        if (dropdown) {
          var isVisible = dropdown.style.display === 'block';
          dropdown.style.display = isVisible ? 'none' : 'block';
          this.setAttribute('aria-expanded', !isVisible);
        }
      });
    });

    // Close dropdowns when clicking outside
    window.addEventListener('click', function() {
      document.querySelectorAll('.dropdown-menu').forEach(function(menu) {
        menu.style.display = 'none';
        menu.previousElementSibling.setAttribute('aria-expanded', 'false');
      });
    });

    // Open modal on trigger click
    document.querySelectorAll('.care-modal-trigger').forEach(function(trigger) {
      trigger.addEventListener('click', function(e) {
        e.preventDefault();
        var modalId = this.getAttribute('data-modal');
        var modal = document.getElementById(modalId);
        if (modal) {
          modal.style.display = 'block';
          setTimeout(function() {
            modal.classList.add('show');
          }, 10);
          document.body.style.overflow = 'hidden';
        } else {
          alert('Modal not found: ' + modalId);
        }
      });
    });

    // Close modal on X button or outside click
    document.querySelectorAll('.care-modal .care-modal-close, .care-modal .close').forEach(function(closeBtn) {
      closeBtn.addEventListener('click', function() {
        var modal = closeBtn.closest('.care-modal');
        if (modal) {
          modal.classList.remove('show');
          setTimeout(function() {
            modal.style.display = 'none';
            document.body.style.overflow = '';
          }, 300);
        }
      });
    });
    document.querySelectorAll('.care-modal').forEach(function(modal) {
      modal.addEventListener('click', function(e) {
        if (e.target === modal) {
          modal.classList.remove('show');
          setTimeout(function() {
            modal.style.display = 'none';
            document.body.style.overflow = '';
          }, 300);
        }
      });
    });
  });
</script>
