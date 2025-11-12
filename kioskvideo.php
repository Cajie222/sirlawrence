<?php
require_once 'db.php';
require_once 'functions.php';
$conn = getConnection();

// Fetch promotional videos
$promotionalVideos = [];
try {
    $stmt = $conn->query("SELECT slot, title, description, filename FROM promotional_videos WHERE is_archived = 0 ORDER BY slot");
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $promotionalVideos[$row['slot']] = $row;
    }
} catch (Exception $e) {
    // Handle error silently for kiosk display
    error_log("Error fetching promotional videos: " . $e->getMessage());
}
?>
<style>
    /* Promotional Videos Slider Styles */
    .promo-videos-container {
      background: rgba(255, 255, 255, 0.05);
      padding: 40px 0;
      margin: 20px 0;
      position: relative;
      overflow: hidden;
      border-top: 1px solid rgba(255, 255, 255, 0.1);
      border-bottom: 1px solid rgba(255, 255, 255, 0.1);
    }
    
    .promo-videos-container::before {
      content: '';
      position: absolute;
      top: 0;
      left: 0;
      right: 0;
      bottom: 0;
      background: rgba(0, 0, 0, 0.1);
      z-index: 1;
    }
    
    .promo-videos-content {
      position: relative;
      z-index: 2;
      max-width: 1200px;
      margin: 0 auto;
      padding: 0 20px;
    }
    
    .promo-videos-title {
      text-align: center;
      color: #333;
      margin-bottom: 30px;
    }
    
    .promo-videos-title h2 {
      font-size: 2.5rem;
      font-weight: bold;
      margin-bottom: 10px;
      text-shadow: 1px 1px 2px rgba(0, 0, 0, 0.1);
    }
    
    .promo-videos-title p {
      font-size: 1.1rem;
      opacity: 0.8;
    }
    
    .promo-videos-slider {
      position: relative;
      max-width: 1400px;
      margin: 0 auto;
      overflow: hidden;
    }
    
    .promo-videos-track {
      display: flex;
      transition: transform 0.5s ease-in-out;
      gap: 20px;
      padding: 0 10px;
    }
    
    .promo-video-slide {
      min-width: calc(33.333% - 14px);
      flex-shrink: 0;
      background: rgba(255, 255, 255, 0.9);
      border-radius: 15px;
      padding: 20px;
      backdrop-filter: blur(10px);
      border: 1px solid rgba(0, 0, 0, 0.1);
      box-shadow: 0 8px 25px rgba(0, 0, 0, 0.1);
      transition: transform 0.3s ease;
    }
    
    .promo-video-slide:hover {
      transform: translateY(-5px);
      box-shadow: 0 12px 35px rgba(0, 0, 0, 0.15);
    }
    
    .promo-video-content {
      text-align: center;
      color: #333;
    }
    
    .promo-video-title {
      font-size: 1.3rem;
      font-weight: bold;
      margin-bottom: 10px;
      text-shadow: 1px 1px 2px rgba(0, 0, 0, 0.1);
      line-height: 1.3;
    }
    
    .promo-video-description {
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
    
    .promo-video-player {
      width: 100%;
      border-radius: 10px;
      overflow: hidden;
      box-shadow: 0 5px 15px rgba(0, 0, 0, 0.2);
      position: relative;
      background: #000;
    }
    
    .promo-video-player video {
      width: 100%;
      height: 180px;
      display: block;
      object-fit: cover;
      background: #000;
    }
    
    .promo-video-player::before {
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
    
    .promo-video-player video {
      position: relative;
      z-index: 2;
      background: #000;
      border-radius: 10px;
    }
    
    /* Video loading states */
    .promo-video-player video:not([src]) {
      background: linear-gradient(45deg, #f0f0f0 25%, transparent 25%), 
                  linear-gradient(-45deg, #f0f0f0 25%, transparent 25%), 
                  linear-gradient(45deg, transparent 75%, #f0f0f0 75%), 
                  linear-gradient(-45deg, transparent 75%, #f0f0f0 75%);
      background-size: 20px 20px;
      background-position: 0 0, 0 10px, 10px -10px, -10px 0px;
    }
    
    /* Ensure video controls are visible */
    .promo-video-player video::-webkit-media-controls {
      background: rgba(0, 0, 0, 0.7);
    }
    
    .promo-video-player video::-webkit-media-controls-panel {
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
      box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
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
    
    .promo-video-placeholder {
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
      .promo-video-slide {
        min-width: calc(50% - 10px);
      }
      
      .promo-video-title {
        font-size: 1.2rem;
      }
      
      .promo-video-description {
        font-size: 0.85rem;
      }
      
      .promo-video-player video {
        height: 160px;
      }
    }
    
    @media (max-width: 768px) {
      .promo-videos-title h2 {
        font-size: 2rem;
      }
      
      .promo-video-slide {
        min-width: calc(100% - 20px);
        padding: 15px;
      }
      
      .promo-video-title {
        font-size: 1.1rem;
      }
      
      .promo-video-description {
        font-size: 0.8rem;
        height: auto;
        -webkit-line-clamp: 3;
      }
      
      .promo-video-player video {
        height: 200px;
      }
      
      .promo-slider-controls {
        flex-direction: column;
        gap: 15px;
      }
    }
    
    @media (max-width: 480px) {
      .promo-videos-title h2 {
        font-size: 1.8rem;
      }
      
      .promo-video-title {
        font-size: 1rem;
      }
      
      .promo-video-description {
        font-size: 0.75rem;
      }
      
      .promo-video-player video {
        height: 150px;
      }
      
      .promo-video-slide {
        padding: 12px;
      }
    }
    
  </style>
<?php if (!empty($promotionalVideos)): ?>
  <div class="promo-videos-container" style="padding: 30px 0; background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%); margin: 20px 0; border-radius: 0;">
    <div class="promo-videos-content" style="max-width: 1200px; margin: 0 auto; padding: 0 20px;">
      <div class="promo-single-video-player" style="position:relative; border-radius: 20px; overflow: hidden; box-shadow: 0 20px 40px rgba(0,0,0,0.15); background: #000; max-width: 100%; height: auto;">
        <video id="promoAdVideo" controls controlsList="nodownload" autoplay muted playsinline preload="auto" style="width:100%; height: 40vw; max-height:600px; min-height:200px; object-fit: cover; display: block;">
          <source src="promotional_videos/<?= htmlspecialchars(reset($promotionalVideos)['filename']) ?>" type="video/mp4">
          Your browser does not support the video tag.
        </video>
        
        <!-- Video overlay with fade effect -->
        <div id="videoOverlay" style="position: absolute; top: 0; left: 0; right: 0; bottom: 0; background: linear-gradient(180deg, rgba(0,0,0,0.3) 0%, transparent 30%, transparent 70%, rgba(0,0,0,0.3) 100%); pointer-events: none; z-index: 1;"></div>
        
        <!-- Progress indicator -->
        <div id="videoProgress" style="position: absolute; bottom: 0; left: 0; right: 0; height: 4px; background: rgba(255,255,255,0.3); z-index: 2;">
          <div id="progressBar" style="height: 100%; background: linear-gradient(90deg, #ff6b6b, #4ecdc4); width: 0%; transition: width 0.1s ease;"></div>
        </div>
        
        <!-- Video counter -->
        <div id="videoCounter" style="position: absolute; top: 15px; right: 15px; background: rgba(0,0,0,0.7); color: white; padding: 5px 10px; border-radius: 15px; font-size: 12px; z-index: 2;">
          <span id="currentVideoNum">1</span> / <span id="totalVideos"><?= count($promotionalVideos) ?></span>
        </div>
        
        <div id="promoAdTitle" style="text-align:center;font-weight:bold;font-size:1.2em;margin-top:0.5em;color:#333;display:none;">
          <?= htmlspecialchars(reset($promotionalVideos)['title']) ?>
        </div>
        <div id="promoAdDesc" style="text-align:center;font-size:1em;color:#666;max-width:90%;margin:0.5em auto 0;display:none;">
          <?= htmlspecialchars(reset($promotionalVideos)['description']) ?>
        </div>
      </div>
    </div>
  </div>
  <script>
    document.addEventListener('DOMContentLoaded', function() {
      // PHP array to JS
      const promoVideos = <?php echo json_encode(array_values($promotionalVideos)); ?>;
      let currentIdx = 0;
      const video = document.getElementById('promoAdVideo');
      const title = document.getElementById('promoAdTitle');
      const desc = document.getElementById('promoAdDesc');
      const progressBar = document.getElementById('progressBar');
      const currentVideoNum = document.getElementById('currentVideoNum');
      const totalVideos = document.getElementById('totalVideos');
      
      // Enhanced video player with progress tracking
      function playVideo(idx) {
        if (!promoVideos[idx]) return;
        
        // Add fade transition effect
        video.style.opacity = '0.7';
        setTimeout(() => {
          video.src = 'promotional_videos/' + encodeURIComponent(promoVideos[idx].filename);
          title.textContent = promoVideos[idx].title;
          desc.textContent = promoVideos[idx].description;
          currentVideoNum.textContent = idx + 1;
          video.load();
          video.play();
          video.style.opacity = '1';
        }, 200);
      }
      
      // Progress bar update
      video.addEventListener('timeupdate', function() {
        if (video.duration) {
          const progress = (video.currentTime / video.duration) * 100;
          progressBar.style.width = progress + '%';
        }
      });
      
      // Video ended - advance to next
      video.addEventListener('ended', function() {
        currentIdx = (currentIdx + 1) % promoVideos.length;
        playVideo(currentIdx);
      });
      
      // Click to skip to next video
      video.addEventListener('click', function(e) {
        // Only skip if not clicking on controls
        if (e.target === video) {
          currentIdx = (currentIdx + 1) % promoVideos.length;
          playVideo(currentIdx);
        }
      });
      
      // Enhanced loading states
      video.addEventListener('loadstart', function() {
        progressBar.style.width = '0%';
      });
      
      video.addEventListener('canplay', function() {
        progressBar.style.width = '0%';
      });
      
      // Error handling
      video.addEventListener('error', function() {
        console.log('Video failed to load, trying next...');
        currentIdx = (currentIdx + 1) % promoVideos.length;
        playVideo(currentIdx);
      });
      
      // Keyboard shortcuts
      document.addEventListener('keydown', function(e) {
        if (e.key === 'ArrowRight' || e.key === ' ') {
          e.preventDefault();
          currentIdx = (currentIdx + 1) % promoVideos.length;
          playVideo(currentIdx);
        }
      });
      
      // Auto-restart if video gets stuck
      let stuckCheckInterval;
      video.addEventListener('play', function() {
        clearInterval(stuckCheckInterval);
        stuckCheckInterval = setInterval(() => {
          if (video.paused && !video.ended) {
            console.log('Video appears stuck, restarting...');
            video.play();
          }
        }, 5000);
      });
      
      video.addEventListener('pause', function() {
        clearInterval(stuckCheckInterval);
      });
      
      // Initialize
      playVideo(0);
    });
  </script>
  <?php endif; ?>
