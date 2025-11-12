<?php
if (session_status() === PHP_SESSION_NONE) { // Ensure session is started
    session_start();
}
// Generate CAPTCHA for chat widget
$_SESSION['chat_captcha_answer'] = substr(str_shuffle('0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ'), 0, 6);
require_once 'db.php';
require_once 'functions.php';
$conn = getConnection();

// Fetch promotional images
$promotions = [];
try {
    $stmt = $conn->query("SELECT slot, title, description, filename FROM promotional_images WHERE is_archived = 0 ORDER BY slot");
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $promotions[$row['slot']] = $row;
    }
} catch (Exception $e) {
    // Handle error silently for kiosk display
    error_log("Error fetching promotional images: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>BISLIG iCENTER</title>
  <link rel="icon" type="image/png" href="images/iCenter.png">
  <link rel="shortcut icon" type="image/png" href="images/iCenter.png">
  <link rel="apple-touch-icon" href="images/iCenter.png">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css"/>
  <link href="https://fonts.googleapis.com/css2?family=Orbitron:wght@500&family=Roboto&family=Roboto+Slab&display=swap" rel="stylesheet" />
  <link rel="stylesheet" href="kiosk.css">
  <style>
    /* --- Mobile Responsiveness Enhancements --- */
    @media (max-width: 768px) {
      #container2 h2, #container3 h2 {
        font-size: 2rem; /* Adjust heading size for mobile */
      }
      #container2 p, #container3 p {
        font-size: 0.95rem; /* Adjust paragraph size for mobile */
        padding: 0 1rem; /* Add horizontal padding */
      }
      #productGrid2 {
        grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
        gap: 1rem; /* Reduce gap on smaller screens */
      }
    }
    @media (max-width: 480px) {
      #container2 h2, #container3 h2 {
        font-size: 1.8rem;
      }
      #productGrid2 {
        grid-template-columns: repeat(2, 1fr); /* Force 2 columns on very small screens */
      }
    }
  </style>
  <style>
    /* --- Premium Product Card Styles --- */
    .product-card-enhanced {
        background: #ffffff;
        border-radius: 1rem; /* 16px */
        border: 1px solid #f3f4f6; /* Lighter border */
        box-shadow: 0 4px 16px rgba(0,0,0,0.04);
        display: flex;
        flex-direction: column;
        overflow: hidden;
        text-align: left;
        transition: transform 0.3s ease, box-shadow 0.3s ease;
    }
    .product-card-enhanced:hover {
        transform: translateY(-8px);
        box-shadow: 0 12px 32px rgba(0,0,0,0.08);
    }
    .product-card-enhanced .image-wrapper {
        overflow: hidden;
        background-color: #f9fafb; /* Slightly off-white */
        position: relative;
    }
    .product-card-enhanced .image-wrapper img {
        transition: transform 0.4s ease;
    }
    .product-card-enhanced:hover .image-wrapper img {
        transform: scale(1.08);
    }
    .product-card-enhanced .card-content {
        padding: 1.5rem;
        display: flex;
        flex-direction: column;
        flex-grow: 1;
    }
    .product-card-enhanced .card-buttons .details-btn {
        width: 100%;
        justify-content: center;
        gap: 0.5rem;
        opacity: 0;
        transform: translateY(10px);
        transition: opacity 0.3s ease, transform 0.3s ease;
    }
    .product-card-enhanced:hover .card-buttons .details-btn {
        opacity: 1;
        transform: translateY(0);
    }

    /* --- 3D Card Effect --- */
    #productGrid .card {
      transform-style: preserve-3d;
      transition: transform 0.1s ease-out, box-shadow 0.2s ease-out;
      will-change: transform;
      position: relative; /* Needed for the glow effect */
    }

    #productGrid .card .glow {
      position: absolute;
      top: 0; left: 0;
      width: 100%; height: 100%;
      background: radial-gradient(circle at 50% 50%, rgba(255, 255, 255, 0.8), transparent 70%);
      opacity: 0;
      transition: opacity 0.3s ease-out;
      pointer-events: none;
      border-radius: 0.75rem; /* Match card's border-radius */
    }

    /* --- Category Button Click Effect --- */
    .category-btn {
        position: relative;
        overflow: hidden;
        transition: transform 0.1s ease, box-shadow 0.2s ease;
    }
    .category-btn:active {
        transform: translateY(1px) scale(0.98);
        box-shadow: 0 2px 8px rgba(0,0,0,0.1);
    }
    .category-btn .ripple {
        position: absolute;
        border-radius: 50%;
        background-color: rgba(255, 255, 255, 0.6);
        transform: scale(0);
        animation: ripple-effect 0.6s linear;
        pointer-events: none;
    }
    @keyframes ripple-effect {
        to { transform: scale(4); opacity: 0; }
    }


    /* Promotional Images Slider Styles */
    .promo-images-container {
      background: rgba(255, 255, 255, 0.05);
      padding: 40px 0;
      margin: 20px 0;
      position: relative;
      overflow: hidden;
      border-top: 1px solid rgba(255, 255, 255, 0.1);
      border-bottom: 1px solid rgba(255, 255, 255, 0.1);
    }
    
    /* remove overlay to avoid overlapping shadow */
    .promo-images-container::before { display: none !important; }

    /* --- Enhanced Details Modal Styles --- */
    .details-modal-content {
      max-width: 56rem; /* 1024px, wider for landscape */
      width: 95%;
    }
    .modal-thumbnails img {
      width: 64px;
      height: 64px;
      object-fit: cover;
      border-radius: 8px;
      cursor: pointer;
      border: 2px solid transparent;
      transition: all 0.3s ease;
    }
    
    /* --- Enhanced Search Dropdown Styles --- */
    .search-results {
      background: #ffffff;
      border-radius: 12px;
      box-shadow: 0 10px 40px rgba(0,0,0,0.15);
      border: 1px solid #e5e7eb;
      overflow: hidden;
      max-height: 450px;
      overflow-y: auto;
      scrollbar-width: thin;
      scrollbar-color: #d1d5db #f9fafb;
    }
    .search-results::-webkit-scrollbar {
      width: 6px;
    }
    .search-results::-webkit-scrollbar-track {
      background: #f9fafb;
    }
    .search-results::-webkit-scrollbar-thumb {
      background-color: #d1d5db;
      border-radius: 3px;
    }

    .search-result-item {
      display: flex;
      align-items: center;
      padding: 12px 16px;
      gap: 16px;
      text-decoration: none;
      color: #111827;
      transition: background-color 0.2s ease;
      border-bottom: 1px solid #f3f4f6;
    }

    .search-result-item:last-child {
      border-bottom: none;
    }

    .search-result-item:hover {
      background-color: #f8f9fa;
    }

    .search-result-item .result-image {
      width: 50px;
      height: 50px;
      flex-shrink: 0;
      border-radius: 8px;
      overflow: hidden;
      background-color: #f1f2f4;
      border: 1px solid #e5e7eb;
    }

    .search-result-item .result-image img {
      width: 100%;
      height: 100%;
      object-fit: contain;
    }

    .search-result-item .result-info {
      flex-grow: 1;
      min-width: 0;
    }

    .search-result-item .result-title {
      font-weight: 600;
      font-size: 1rem;
      margin-bottom: 2px;
      color: #111827;
      white-space: nowrap;
      overflow: hidden;
      text-overflow: ellipsis;
    }

    .search-result-item .result-category {
      font-size: 0.8rem;
      color: #6b7280;
      font-weight: 500;
      background-color: #f3f4f6;
      padding: 2px 6px;
      border-radius: 4px;
      display: inline-block;
      margin-top: 4px;
    }

    .search-result-item .result-price {
      font-size: 0.9rem;
      color: #4b5563;
      font-weight: 500;
      margin-top: 4px;
    }

    .search-results .no-results, .search-results .search-loading {
      padding: 24px;
      text-align: center;
      color: #6b7280;
      font-size: 0.95rem;
    }

    .search-results .view-all-btn {
      display: block;
      padding: 14px 16px;
      background-color: #f8f9fa;
      text-align: center;
      font-weight: 600;
      color: #3b82f6;
      text-decoration: none;
      border-top: 1px solid #e5e7eb;
      transition: background-color 0.2s ease, color 0.2s ease;
    }
    .search-results .view-all-btn:hover {
      background-color: #eef2ff;
      color: #1d4ed8;
    }

    .care-modal-header {
      display: flex;
      align-items: center;
      gap: 12px;
      padding: 6px 6px 14px 6px;
      border-bottom: 1px solid #efefef;
    }

    .care-modal-icon {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      width: 40px;
      height: 40px;
      border-radius: 12px;
      background: #000;
      color: #fff;
      box-shadow: 0 8px 18px rgba(0,0,0,0.18);
    }

    .care-modal-title {
      font-size: 1.15rem;
      font-weight: 800;
      letter-spacing: .2px;
      color: #111;
      margin: 0;
    }

    .care-modal-close {
      margin-left: auto;
      border: none;
      width: 36px;
      height: 36px;
      border-radius: 10px;
      background: #f1f2f4;
      color: #333;
      cursor: pointer;
      transition: all .18s ease;
      display: inline-flex;
      align-items: center;
      justify-content: center;
    }

    .care-modal-close:hover {
      background: #000;
      color: #fff;
      transform: scale(1.06);
      box-shadow: 0 10px 24px rgba(0,0,0,0.2);
    }


    .care-modal-intro {
      text-align: center;
      color: #555;
      margin-bottom: 24px;
      font-size: 1.05rem;
    }
    
    .promo-images-content {
      position: relative;
      z-index: 2;
      max-width: 1200px;
      margin: 0 auto;
      padding: 0 20px;
    }
    
    .promo-images-title {
      text-align: center;
      color: #333;
      margin-bottom: 30px;
    }
    
    .promo-images-title h2 {
      font-size: 2.5rem;
      font-weight: bold;
      margin-bottom: 10px;
      text-shadow: 1px 1px 2px rgba(0, 0, 0, 0.1);
    }
    
    .promo-images-title p {
      font-size: 1.1rem;
      opacity: 0.8;
    }
    .promo-images-slider {
      position: relative;
      max-width: 1400px;
      margin: 0 auto;
      overflow: hidden;
    }
    
    .promo-images-track {
      display: flex;
      transition: transform 0.5s ease-in-out;
      gap: 20px;
      padding: 0 10px;
    }
    
    .promo-image-slide {
      min-width: calc(33.333% - 14px);
      flex-shrink: 0;
      background: rgba(255, 255, 255, 0.9);
      border-radius: 15px;
      padding: 20px;
      backdrop-filter: blur(10px);
      border: 1px solid rgba(0, 0, 0, 0.1);
      box-shadow: none !important;
      transition: transform 0.3s ease;
    }
    
    .promo-image-slide:hover {
      transform: translateY(-5px);
      box-shadow: none !important;
    }
    
    .promo-image-content {
      text-align: center;
      color: #333;
    }
    
    .promo-image-title {
      font-size: 1.3rem;
      font-weight: bold;
      margin-bottom: 10px;
      text-shadow: 1px 1px 2px rgba(0, 0, 0, 0.1);
      line-height: 1.3;
    }
    
    .promo-image-description {
      font-size: 0.9rem;
      margin-bottom: 15px;
      opacity: 0.8;
      line-height: 1.4;
      height: 2.8em;
      overflow: hidden;
      display: -webkit-box;
      -webkit-line-clamp: 2;
      -webkit-box-orient: vertical;
    }
    
    .promo-image-player {
      width: 100%;
      border-radius: 10px;
      overflow: hidden;
      box-shadow: none !important;
      position: relative;
      background: #000;
    }
    
    .promo-image-player video {
      width: 100%;
      height: 180px;
      display: block;
      object-fit: cover;
      background: #000;
    }
    
    .promo-image-player::before {
      content: '';
      position: absolute;
      top: 0;
      left: 0;
      right: 0;
      bottom: 0;
      background: linear-gradient(45deg, #f0f0f0 25%, transparent 25%), 
                  linear-gradient(-45deg, #f0f0f0 25%, transparent 25%), 
                  linear-gradient(45deg, transparent 75%, #f0f0f0 75%), 
                  linear-gradient(-45deg, transparent 75%, #f0f0f0 75%);
      background-size: 20px 20px;
      background-position: 0 0, 0 10px, 10px -10px, -10px 0px;
      opacity: 0.3;
      z-index: 1;
    }
    
    .promo-image-player video {
      position: relative;
      z-index: 2;
      background: #000;
      border-radius: 10px;
    }
    
    /* Image loading states */
    .promo-image-player video:not([src]) {
      background: linear-gradient(45deg, #f0f0f0 25%, transparent 25%), 
                  linear-gradient(-45deg, #f0f0f0 25%, transparent 25%), 
                  linear-gradient(45deg, transparent 75%, #f0f0f0 75%), 
                  linear-gradient(-45deg, transparent 75%, #f0f0f0 75%);
      background-size: 20px 20px;
      background-position: 0 0, 0 10px, 10px -10px, -10px 0px;
    }
    
    /* Ensure image controls are visible */
    .promo-image-player video::-webkit-media-controls {
      background: rgba(0, 0, 0, 0.7);
    }
    
    .promo-image-player video::-webkit-media-controls-panel {
      background: rgba(0, 0, 0, 0.7);
    }
    
    .promo-slider-controls {
      display: flex;
      justify-content: center;
      align-items: center;
      margin-top: 30px;
      gap: 20px;
    }
    
    .promo-slider-btn {
      background: rgba(0, 0, 0, 0.1);
      border: 2px solid rgba(0, 0, 0, 0.2);
      color: #333;
      padding: 12px 20px;
      border-radius: 25px;
      cursor: pointer;
      transition: all 0.3s ease;
      font-size: 1rem;
      backdrop-filter: blur(10px);
    }
    
    .promo-slider-btn:hover {
      background: rgba(0, 0, 0, 0.2);
      transform: translateY(-2px);
      box-shadow: none;
    }
    
    .promo-slider-btn:disabled {
      opacity: 0.5;
      cursor: not-allowed;
      transform: none;
    }
    
    .promo-slider-dots {
      display: flex;
      gap: 10px;
      margin: 0 20px;
    }
    
    .promo-slider-dot {
      width: 12px;
      height: 12px;
      border-radius: 50%;
      background: rgba(0, 0, 0, 0.3);
      cursor: pointer;
      transition: all 0.3s ease;
    }
    
    .promo-slider-dot.active {
      background: #333;
      transform: scale(1.2);
    }
    
    .promo-image-placeholder {
      display: flex;
      align-items: center;
      justify-content: center;
      height: 300px;
      background: rgba(255, 255, 255, 0.1);
      border-radius: 10px;
      color: white;
      font-size: 1.2rem;
      opacity: 0.7;
    }
    
    @media (max-width: 1024px) {
      .promo-image-slide {
        min-width: calc(50% - 10px);
      }
      
      .promo-image-title {
        font-size: 1.2rem;
      }
      
      .promo-image-description {
        font-size: 0.85rem;
      }
      
      .promo-image-player video {
        height: 160px;
      }
    }
    
    @media (max-width: 768px) {
      .promo-images-title h2 {
        font-size: 2rem;
      }
      
      .promo-image-slide {
        min-width: calc(100% - 20px);
        padding: 15px;
      }
      
      .promo-image-title {
        font-size: 1.1rem;
      }
      
      .promo-image-description {
        font-size: 0.8rem;
        height: auto;
        -webkit-line-clamp: 3;
      }
      
      .promo-image-player video {
        height: 200px;
      }
      
      .promo-slider-controls {
        flex-direction: column;
        gap: 15px;
      }
    }
    
    @media (max-width: 480px) {
      .promo-images-title h2 {
        font-size: 1.8rem;
      }
      
      .promo-image-title {
        font-size: 1rem;
      }
      
      .promo-image-description {
        font-size: 0.75rem;
      }
      
      .promo-image-player video {
        height: 150px;
      }
      
      .promo-image-slide {
        padding: 12px;
      }
    }
    
    /* Ensure Crisp chat widget is visible */
    #crisp-chatbox {
      z-index: 9999 !important;
    }
    
    .crisp-client {
      z-index: 9999 !important;
    }
  </style>
</head>

<body>

  <?php include 'kioskheader.php'; // The header now has an inline style for z-index ?>

  <!-- Scrolling Text Promotions Ticker -->
  <div id="newsTicker" style="display: none; background: linear-gradient(90deg, #b47d00, #f0c75a, #b47d00); color: #000; padding: 12px 0; white-space: nowrap; overflow: hidden; position: relative; z-index: 9999; font-size: 1.5rem; font-weight: 600; border-bottom: 2px solid #fff; box-shadow: 0 4px 12px rgba(0,0,0,0.3);">
      <div class="ticker-wrap">
          <div class="ticker-move">
              <!-- Content will be loaded by JS -->
          </div>
      </div>
  </div>
  <style>
      @keyframes ticker {
          0% { transform: translateX(100%); }
          100% { transform: translateX(-100%); }
      }
      .ticker-wrap {
          width: 100%;
          overflow: hidden;
          height: 100%; /* Ensure the wrapper has height */
      }
      .ticker-move {
          display: inline-block;
          /* position: absolute;  This was causing the text to be hidden */
          height: 100%;
          white-space: nowrap;
          will-change: transform;
          animation: ticker 60s linear infinite;
      }
      #newsTicker:hover .ticker-move {
          animation-play-state: paused;
      }
      .ticker-item {
          display: inline-block;
          padding: 0 2rem;
          color: #111;
      }
      .ticker-item i {
          margin-right: 0.75rem;
          color: #8a5a00;
      }
  </style>

  <!-- Promotional Image Slider -->
  <?php if (!empty($promotions)): ?>
  <div class="promo-slider-container" style="padding: 40px 0; background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%); margin: 20px 0; overflow: hidden;">
    <div class="promo-slider-content" style="max-width: 1600px; margin: 0 auto; position: relative;">
      <div id="promoImageSlider" style="position:relative; display: flex; align-items: center; transition: transform 0.5s cubic-bezier(0.25, 0.1, 0.25, 1);">
        <!-- Slides will be injected by JS -->
      </div>
      <!-- Navigation Buttons -->
      <button id="promoPrevBtn" class="carousel-btn" style="left: -180px;" aria-label="Previous Promotion"><i class="fas fa-chevron-left"></i></button>
      <button id="promoNextBtn" class="carousel-btn" style="right: -180px;" aria-label="Next Promotion"><i class="fas fa-chevron-right"></i></button>
      <div id="promoSliderDots" style="position: absolute; bottom: 20px; left: 50%; transform: translateX(-50%); display: flex; gap: 10px; z-index: 10;">
          <!-- Dots will be injected here -->
      </div>
    </div>
  </div>
  <script>
  document.addEventListener('DOMContentLoaded', function() {
    const promotions = <?php echo json_encode(array_values($promotions ?? [])); ?>;
    if (promotions && promotions.length > 0) {
        const slider = document.getElementById('promoImageSlider');
        const dotsContainer = document.getElementById('promoSliderDots');
        const prevBtn = document.getElementById('promoPrevBtn');
        const nextBtn = document.getElementById('promoNextBtn');
        let currentIndex = 0;
        let slideInterval;
        let isTransitioning = false;
        let slideWidthPercent = 60;
        let slideMarginPercent = 5;
        let touchStartX = 0;
        let touchEndX = 0;

        promotions.forEach((promo, index) => {
            const slide = document.createElement('div');
            // Initial style, will be updated by setupSlider
            slide.style.cssText = 'transition: transform 0.5s ease, opacity 0.5s ease; border-radius: 20px; overflow: hidden; box-shadow: 0 10px 30px rgba(0,0,0,0.1);';
            const img = document.createElement('img');
            img.src = 'promotional_images/' + encodeURIComponent(promo.filename);
            img.alt = promo.title;
            img.style.cssText = 'width: 100%; height: 100%; object-fit: cover; display: block;';
            slide.appendChild(img);
            slider.appendChild(slide);

            const dot = document.createElement('button');
            dot.style.cssText = 'width: 10px; height: 10px; border-radius: 50%; border: 1px solid rgb(51, 51, 51); background: transparent; cursor: pointer; transition: all 0.3s ease;';
            dot.setAttribute('aria-label', `Go to slide ${index + 1}`);
            dot.addEventListener('click', () => {
                goToSlide(index);
                resetInterval();
            });
            dotsContainer.appendChild(dot);
        });

        let slides = Array.from(slider.children);
        const dots = dotsContainer.children;
        const cloneCount = Math.min(slides.length, 3); // Number of slides to clone on each end

        // Clone slides for infinite loop effect
        for (let i = 0; i < cloneCount; i++) {
            slider.appendChild(slides[i].cloneNode(true));
        }
        for (let i = slides.length - 1; i >= slides.length - cloneCount; i--) {
            slider.insertBefore(slides[i].cloneNode(true), slides[0]);
        }

        // Update slides array and set initial position
        slides = Array.from(slider.children);
        currentIndex = cloneCount;

        function updateSlider() {
            // Responsive calculation
            const totalSlideWidth = slideWidthPercent + (slideMarginPercent * 2);
            const centerOffset = (100 - totalSlideWidth) / 2;
            const offset = -currentIndex * totalSlideWidth + centerOffset;

            slider.style.transform = `translateX(${offset}%)`;

            for (let i = 0; i < slides.length; i++) {
                const slide = slides[i];
                const dot = dots[i];
                if (i === currentIndex) {
                    slide.style.transform = 'scale(1)';
                    slide.style.opacity = '1';
                    if(dots[(i - cloneCount + promotions.length) % promotions.length]) {
                        dots[(i - cloneCount + promotions.length) % promotions.length].style.background = '#333';
                    }
                } else {
                    slide.style.transform = 'scale(0.85)';
                    slide.style.opacity = '0.5';
                    if(dots[(i - cloneCount + promotions.length) % promotions.length]) {
                        dots[(i - cloneCount + promotions.length) % promotions.length].style.background = 'transparent';
                    }
                }
            }
        }

        function goToSlide(index) {
            if (isTransitioning) return;
            isTransitioning = true;

            currentIndex = index;
            slider.style.transition = 'transform 0.5s cubic-bezier(0.25, 0.1, 0.25, 1)';
            updateSlider();
            
            // Use a timeout which is more reliable than the transitionend event
            setTimeout(() => {
                if (currentIndex >= promotions.length + cloneCount) {
                    slider.style.transition = 'none';
                    currentIndex = cloneCount;
                    updateSlider();
                }
                if (currentIndex <= cloneCount -1) {
                    slider.style.transition = 'none';
                    currentIndex = promotions.length + cloneCount - 1;
                    updateSlider();
                }
                isTransitioning = false;
            }, 500); // Must match the transition duration
        }

        function nextSlide() {
            goToSlide(currentIndex + 1);
        }

        function prevSlide() {
            goToSlide(currentIndex - 1); 
        }

        function resetInterval() {
            clearInterval(slideInterval);
            slideInterval = setInterval(nextSlide, 5000);
        }

        prevBtn.addEventListener('click', () => {
            prevSlide();
            resetInterval();
        });

        nextBtn.addEventListener('click', () => {
            nextSlide();
            resetInterval();
        });

        // --- Swipe Gesture Support for Mobile ---
        slider.addEventListener('touchstart', (e) => {
            touchStartX = e.changedTouches[0].screenX;
        }, { passive: true });

        slider.addEventListener('touchend', (e) => {
            touchEndX = e.changedTouches[0].screenX;
            handleSwipe();
        }, { passive: true });

        function handleSwipe() {
            const swipeDistance = touchEndX - touchStartX;
            const swipeThreshold = 50; // Minimum distance in pixels for a swipe

            if (Math.abs(swipeDistance) > swipeThreshold) {
                // If swipe distance is negative, it's a swipe left (next slide)
                // If positive, it's a swipe right (previous slide)
                swipeDistance < 0 ? nextSlide() : prevSlide();
                resetInterval();
            }
        }

        function setupSlider() {
            if (window.innerWidth < 768) {
                // Mobile: Show one full slide
                slideWidthPercent = 90;
                slideMarginPercent = 5;
            } else {
                // Desktop: Show peeking slides
                slideWidthPercent = 40;
                slideMarginPercent = 2;
            }
            slides.forEach(slide => {
                slide.style.flex = `0 0 ${slideWidthPercent}%`;
                slide.style.margin = `0 ${slideMarginPercent}%`;
            });
            updateSlider();
        }

        // Initial setup and on resize
        window.addEventListener('resize', setupSlider);
        setupSlider(); // Run on load

        slider.style.transition = 'none';
        updateSlider();
        slider.offsetHeight; // Trigger reflow
        resetInterval();
    }
  });
  </script>
  <?php endif; ?>

  <div id="container2">
    <h2>OUR COLLECTIONS</h2>
    <p>Explore our diverse range of collections featuring the latest accessories, gadgets, and tech essentials curated to meet your needs.</p>
    <div id="productGrid2">
      <?php include 'kioskcollections.php'; ?>
    </div>
  </div>

  <div id="container3">
    <h2>
      OUR PRODUCTS
    </h2>
    <?php include 'category_buttons.php'; ?>
    <div class="carousel-container">
      <button id="carouselPrev" class="carousel-btn carousel-prev" aria-label="Previous products">
        <i class="fas fa-chevron-left"></i>
      </button>
      <div id="productGrid" aria-live="polite" aria-atomic="true">
        <div class="loading-spinner-container">
          <div class="loading-spinner"></div>
        </div>
      </div>
      <button id="carouselNext" class="carousel-btn carousel-next" aria-label="Next products">
        <i class="fas fa-chevron-right"></i>
      </button>
    </div>
  </div>

  <?php include 'kioskmodals.php'; ?>

  <div id="container4">
    <footer>
      <p>&copy; <?php echo date("Y"); ?> BISLIG iCENTER. All rights reserved.</p>
      <p>
        Contact us: support@bisligicenter.com | 0976 003 5417
      </p>
       
      <div class="footer-icons">
        <a href="https://www.facebook.com/bisligicenter" target="_blank" title="Facebook">
          <i class="fab fa-facebook-f"></i>
        </a>
        <a href="javascript:void(0);" id="callIcon" title="Call Us">
          <i class="fas fa-phone"></i>
        </a>
        <a href="https://maps.app.goo.gl/jfV82bbHNnCWb3jXA" target="_blank" title="Google Map">
          <i class="fas fa-map-marker-alt"></i>
        </a>
      </div>
    </footer>
  </div>

  <!-- FAQ Modal -->
  <div id="faqModal" class="modal care-modal" style="align-items: center; justify-content: center; z-index: 10001;">
    <div class="modal-content care-modal-content" style="max-width: 600px;">
      <div class="care-modal-header">
        <div class="care-modal-icon">
          <i class="fas fa-question-circle"></i>
        </div>
        <h3 class="care-modal-title">Frequently Asked Questions</h3>
        <button class="care-modal-close close" aria-label="Close FAQ Modal">&times;</button>
      </div>
      <div class="care-modal-body" style="max-height: 60vh; overflow-y: auto;">
        <div class="faq-item" style="margin-bottom: 1.5rem;">
          <h4 style="font-weight: bold; font-size: 1.1rem; margin-bottom: 0.5rem;">How do I find a specific product?</h4>
          <p style="color: #555;">You can use the search bar at the top right of the page. Click the <i class="fas fa-search"></i> icon, start typing a product name, brand, or model, and matching results will appear instantly.</p>
        </div>
        <div class="faq-item" style="margin-bottom: 1.5rem;">
          <h4 style="font-weight: bold; font-size: 1.1rem; margin-bottom: 0.5rem;">How do I browse by category?</h4>
          <p style="color: #555;">Under the "OUR PRODUCTS" section, you'll find category buttons like "IPHONE", "LAPTOP", etc. Click on any of these to see all products in that category. You can use the arrow buttons to scroll through the products.</p>
        </div>
        <div class="faq-item" style="margin-bottom: 1.5rem;">
          <h4 style="font-weight: bold; font-size: 1.1rem; margin-bottom: 0.5rem;">How can I see more details about a product?</h4>
          <p style="color: #555;">Simply click the "View Details" button on any product card. A window will pop up showing more images, specifications, and pricing information.</p>
        </div>
        <div class="faq-item" style="margin-bottom: 1.5rem;">
          <h4 style="font-weight: bold; font-size: 1.1rem; margin-bottom: 0.5rem;">What is the "Compare" page for?</h4>
          <p style="color: #555;">The "Compare" page allows you to select multiple products and view their specifications side-by-side, helping you make a better decision.</p>
        </div>
        <div class="faq-item" style="margin-bottom: 1.5rem;">
          <h4 style="font-weight: bold; font-size: 1.1rem; margin-bottom: 0.5rem;">How do I reserve a product?</h4>
          <p style="color: #555;">Go to the "Reservations" page from the top menu. You can fill out the form to reserve a product. Please note that reservations are subject to stock availability and confirmation from our team.</p>
        </div>
        <div class="faq-item" style="margin-bottom: 1.5rem;">
          <h4 style="font-weight: bold; font-size: 1.1rem; margin-bottom: 0.5rem;">How can I get help?</h4>
          <p style="color: #555;">For immediate assistance, you can use the live chat widget at the bottom right of the screen. You can also find our contact number and location in the "Contact Us" section under "Customer Care".</p>
        </div>
      </div>
    </div>
  </div>

  <!-- Call Modal -->
  <div id="callModal" class="modal" style="align-items: center; justify-content: center; z-index: 10001;">
    <div class="modal-content" style="max-width: 400px; text-align: center; padding: 2rem; border-radius: 1.5rem; background: #fff; box-shadow: 0 20px 50px rgba(0,0,0,0.2);">
      <span id="closeCallModal" class="close" style="position: absolute; top: 1rem; right: 1rem; font-size: 1.5rem; color: #9ca3af; cursor: pointer;">&times;</span>
      
      <div class="mb-4">
        <div class="w-20 h-20 mx-auto bg-blue-100 rounded-full flex items-center justify-center border-4 border-blue-200">
          <i class="fas fa-phone-alt text-3xl text-blue-600"></i>
        </div>
      </div>

      <h3 class="text-2xl font-bold text-gray-800 mb-2">Contact Us</h3>
      <p class="text-gray-500 mb-6">We're here to help. Give us a call!</p>

      <div class="bg-gray-50 rounded-xl p-4 border border-gray-200">
        <p class="text-sm text-gray-600 font-medium">Ernie E. Mag-aso</p>
        <p class="text-2xl font-bold text-gray-900 tracking-wider my-2" id="contactNumber">0976 003 5417</p>
        <button id="copyNumberBtn" class="mt-3 w-full bg-blue-600 text-white font-semibold py-2 px-4 rounded-lg hover:bg-blue-700 transition-all duration-300 flex items-center justify-center gap-2">
          <i class="far fa-copy"></i>
          <span id="copyBtnText">Copy Number</span>
        </button>
      </div>

    </div>
  </div>

  <?php include 'customer_chat_widget.php'; ?>
  <script src="kiosk.js"></script>
  <script>
    // Load and display scrolling text promotions
    document.addEventListener('DOMContentLoaded', function() {
        fetch('text_ads_api.php?action=get_active')
            .then(response => response.json())
            .then(data => {
                if (data.success && data.ads.length > 0) {
                    const tickerMove = document.querySelector('#newsTicker .ticker-move');
                    if (tickerMove) {
                        let tickerContent = '';
                        // Repeat the content to ensure a seamless loop
                        const repeatedAds = [...data.ads, ...data.ads]; 
                        repeatedAds.forEach(ad => {
                            tickerContent += `<span class="ticker-item"><i class="fas fa-bullhorn"></i>${ad}</span>`;
                        });
                        tickerMove.innerHTML = tickerContent;

                        // Adjust animation duration based on content length
                        const duration = repeatedAds.length * 12; // Approx 12s per item (slower and more readable)
                        tickerMove.style.animationDuration = `${duration}s`;

                        document.getElementById('newsTicker').style.display = 'block';
                    }
                } else {
                    document.getElementById('newsTicker').style.display = 'none';
                }
            });
    });
  </script>
  <script>
    document.addEventListener('DOMContentLoaded', function() {
        const copyBtn = document.getElementById('copyNumberBtn');
        const copyBtnText = document.getElementById('copyBtnText');
        const contactNumber = document.getElementById('contactNumber').innerText;

        copyBtn.addEventListener('click', function() {
            navigator.clipboard.writeText(contactNumber).then(function() {
                copyBtnText.innerText = 'Copied!';
                setTimeout(() => {
                    copyBtnText.innerText = 'Copy Number';
                }, 2000);
            });
        });
    });
  </script>
</body>
</html>