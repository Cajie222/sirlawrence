/**
 * Standalone function to perform a global product search.
 * It redirects the user to the main store page with the search query.
 * This function can be called from anywhere in the application.
 *
 * @param {string} term The search term.
 */
function performGlobalSearch(term) {
    if (typeof term !== 'string' || term.trim() === '') {
        return; // Do nothing if the term is invalid
    }
    window.location.href = `kiosk.php?search=${encodeURIComponent(term.trim())}`;
}

document.addEventListener('DOMContentLoaded', function () {
  console.log('DOM Content Loaded'); // Debug log

  // Central state for filters
  const state = {
    category: 'all',
    search: '',
    sort: 'default',
    page: 1
  };

  // Initialize all UI components
  initModals();
  initAjaxFiltering();
  initSearch();
  initVideoControls();
  initScrollToTop();
  initProductCardCarousels(); // Add this new initialization
  initCollectionsEnhancements();
  initCarousel();
  initProfileIcon();
  initCartIcon();


  // Initial loadz
  const initialParams = new URLSearchParams(window.location.search);
  state.category = initialParams.get('category') || 'all';
  state.search = initialParams.get('search') || '';
  state.sort = initialParams.get('sort') || 'default';
  state.page = parseInt(initialParams.get('page')) || 1;

  // Centralized event listener for product grid
  initProductGridActions(document.body); // Use document body to capture all clicks
  initProductGridHoverEffects(document.getElementById('productGrid'));

  // Update UI to match initial state (e.g., active buttons)
  document.querySelectorAll('.category-btn').forEach(btn => {
    btn.classList.toggle('active', btn.getAttribute('data-category') === state.category);
  });

  fetchAndRenderProducts();

  // Handle browser back/forward buttons
  window.addEventListener('popstate', (event) => {
    if (event.state) {
      Object.assign(state, event.state);
      // Update UI to reflect state (e.g., active buttons)
      // ...
      fetchAndRenderProducts(false); // false to not push state again
    } else {
      // Handle initial state on back button
      state.category = 'all';
      state.search = '';
      state.sort = 'default';
      state.page = 1;
      fetchAndRenderProducts(false);
    }
  });

  // --- AJAX and Rendering Functions ---

  async function fetchAndRenderProducts(updateHistory = true) {
    const productGrid = document.getElementById('productGrid');
    if (!productGrid) return;

    // Show loading spinner
    productGrid.innerHTML = '<div class="loading-spinner-container"><div class="loading-spinner"></div></div>';

    const params = new URLSearchParams(state);
    try {
      const response = await fetch(`api_get_products.php?${params.toString()}`);
      if (!response.ok) throw new Error('Network response was not ok');
      
      const data = await response.json();

      if (data.success) {
        renderProducts(data.products);
        // renderPagination(data.pagination); // Pagination can be added here
        if (updateHistory) {
          updateURL();
        }
      } else {
        productGrid.innerHTML = '<p class="no-results">Error loading products.</p>';
      }
    } catch (error) {
      console.error('Fetch error:', error);
      productGrid.innerHTML = '<p class="no-results">Could not load products. Please try again later.</p>';
    }
  }

  function renderProducts(products) {
    const productGrid = document.getElementById('productGrid');
    productGrid.innerHTML = ''; // Clear existing content

    if (products.length === 0) {
      productGrid.innerHTML = '<p class="no-results" style="width: 100%; text-align: center;">No products found for the selected criteria.</p>';
      return;
    }

    products.forEach(product => {
      // Skip rendering if the product is archived
      if (parseInt(product.archived) === 1) {
        return;
      }
      const stockStatus = getStockStatus(product.stock_quantity);
      const price = product.selling_price ? `₱${parseFloat(product.selling_price).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}` : 'Price not available';
      const imagePath = product.image1 || 'images/default.png';
      const brandModel = `${product.brand || ''} ${product.model || ''}`.trim();
      const hasStorage = product.storage && product.storage.trim().toLowerCase() !== 'not available';
      const categoryName = (product.category_name || product.product || 'General').trim();

      // --- New: Prepare images and dots for the mini-carousel ---
      const images = [product.image1, product.image2, product.image3, product.image4, product.image5, product.image6, product.image7, product.image8].filter(Boolean);
      const imageSlides = images.map((img, index) => 
        `<div class="product-card-slide ${index === 0 ? 'active' : ''}" style="background-image: url('${img}');"></div>`
      ).join('');
      const carouselDots = images.length > 1 ? `
        <div class="product-card-dots">
          ${images.map((_, index) => `<span class="dot ${index === 0 ? 'active' : ''}" data-slide="${index}"></span>`).join('')}
        </div>
      ` : '';

      const cardHTML = `
        <div class="card product-card-enhanced" data-product-id="${product.product_id}"
             data-category="${(product.category_name || product.product || '').toLowerCase()}" 
             data-brand="${(product.brand || '').toLowerCase()}" 
             data-model="${(product.model || '').toLowerCase()}" 
             data-storage="${hasStorage ? (product.storage || '') : ''}"
             data-description="${product.description || ''}" data-price="${price}" data-images='${JSON.stringify(images)}' data-water-resistance="${product.water_resistance || ''}" data-display-output="${product.display_output || ''}" data-screen-size="${product.screen_size || ''}" data-charging-port="${product.charging_port || ''}" data-material="${product.material || ''}" data-chip="${product.chip || ''}" data-camera-feature="${product.camera_feature || ''}">
          
          <div class="image-wrapper" style="height: 400px; width: 100%;">
            <img src="${imagePath}" alt="${brandModel}" class="product-card-image" style="position: absolute; top: 0; left: 0; width: 100%; height: 100%; object-fit: contain; transition: opacity 0.3s; z-index: 1;">
            <div class="product-card-carousel" style="z-index: 2;">${imageSlides}</div>
            ${carouselDots}
            <div class="status-badge absolute top-4 right-4 text-xs font-bold py-1 px-3 rounded-full ${stockStatus.class}">
              ${stockStatus.text}
            </div>
          </div>

          <div class="card-content">
            <div class="flex-grow">
              <p class="text-sm font-semibold text-indigo-600 mb-2">${categoryName}</p>
              <h3 class="card-link text-xl font-bold text-gray-900 mb-3 h-14 overflow-hidden" title="${brandModel}">${brandModel}</h3>
              <div class="card-price text-2xl font-extrabold text-gray-800 mb-4">${price}</div>
            </div>
            <div class="card-buttons mt-auto pt-4 border-t border-gray-100">
              <button class="details-btn flex items-center bg-gray-900 text-white font-semibold py-2.5 px-4 rounded-lg hover:bg-gray-700">
                <i class="fas fa-search-plus mr-2"></i>
                See Details
              </button>
            </div>
          </div>
        </div>
      `;
      productGrid.insertAdjacentHTML('beforeend', cardHTML);
    });

    // Re-initialize UI adjustments for new cards
    centerProductsIfFit();
  }

  function getStockStatus(stock) {
    const stockNum = parseInt(stock, 10);
    if (stockNum <= 0) return { text: 'Out of Stock', class: 'out-of-stock' };
    if (stockNum <= 5) return { text: `Low Stock`, class: 'low-stock' };
    return { text: 'In Stock', class: 'in-stock' };
  }

  function updateURL() {
    const params = new URLSearchParams();
    if (state.category && state.category !== 'all') params.set('category', state.category);
    if (state.search) params.set('search', state.search);
    if (state.sort && state.sort !== 'default') params.set('sort', state.sort);
    if (state.page > 1) params.set('page', state.page);

    const newUrl = `${window.location.pathname}?${params.toString()}`;
    history.pushState(state, '', newUrl);
  }
  
  // Initial UI setup
  centerProductsIfFit();

  // === COMPONENT INITIALIZATION FUNCTIONS ===

  /**
   * Center products if they fit in the container
   */
  function centerProductsIfFit() {
    const productGridContainer = document.getElementById('productGrid');
    if (!productGridContainer) return;
    
    setTimeout(() => {
      // Get visible cards
      const productCards = productGridContainer.querySelectorAll('.card');
      const visibleCards = Array.from(productCards).filter(card => card.style.display !== 'none');
      
      // Calculate dimensions
      const containerWidth = productGridContainer.clientWidth;
      const cardWidth = visibleCards.length > 0 ? visibleCards[0].offsetWidth + 30 : 0; // card width + gap
      const totalWidth = cardWidth * visibleCards.length;

      if (totalWidth <= containerWidth) {
        // Center the products if they fit
        productGridContainer.style.justifyContent = 'center';
        productGridContainer.style.overflowX = 'hidden';
        productGridContainer.scrollLeft = 0;
      } else {
        // Use scroll if they don't fit
        productGridContainer.style.justifyContent = 'flex-start';
        productGridContainer.style.overflowX = 'auto';
      }
      
      // Check if carousel is needed
      const carouselContainer = document.querySelector('.carousel-container');
      const prevBtn = document.getElementById('carouselPrev');
      const nextBtn = document.getElementById('carouselNext');
      
      if (carouselContainer && prevBtn && nextBtn) {
        if (totalWidth <= containerWidth) {
          // Hide carousel buttons if products fit
          prevBtn.style.display = 'none';
          nextBtn.style.display = 'none';
        } else {
          // Show carousel buttons if products don't fit
          prevBtn.style.display = 'flex';
          nextBtn.style.display = 'flex';
        }
      }

    }, 100);
  }

  /**
   * Initialize all modal dialogs
   */
  function initModals() {
    console.log('Initializing modals'); // Debug log

    // Call modal specific handlers
    const callModal = document.getElementById('callModal');
    const callIcon = document.getElementById('callIcon');
    const closeCallModal = document.getElementById('closeCallModal');

    if (callIcon && callModal) {
      callIcon.addEventListener('click', () => {
        openModal(callModal);
      });
    }

    if (closeCallModal && callModal) {
      closeCallModal.addEventListener('click', () => {
        closeModal(callModal);
      });
    }

    // Customer care modals are handled by kioskmodals.php
    // No initialization needed here to prevent conflicts
  }
  document.querySelectorAll('.modal .close').forEach(function(closeBtn) {
    closeBtn.addEventListener('click', function() {
      const modal = this.closest('.modal');
      if (modal) {
        // Use the centralized closeModal function
        if (typeof closeModal === 'function') {
          closeModal(modal);
        } else {
          // Fallback for pages where closeModal might not be defined
          modal.style.display = 'none';
        }
      }
    });
  });

  /**
   * Open a modal with animation
   * @param {HTMLElement} modal - The modal element to open
   */
  function openModal(modal) {
    if (!modal) {
      console.error('Modal element not found');
      return;
    }
    
    // Skip customer care modals - they are handled by kioskmodals.php
    if (modal.classList.contains('care-modal')) {
      console.log('Skipping customer care modal - handled by kioskmodals.php');
      return;
    }
    
    console.log('Opening modal:', modal); // Debug log
    
    // Prevent body scrolling
    document.body.style.overflow = 'hidden';
    
    // Show modal centered immediately without jump (no transition)
    modal.style.display = 'block';
    modal.classList.add('show');
    
    // Focus trap
    const focusableElements = modal.querySelectorAll(
      'button, [href], input, select, textarea, [tabindex]:not([tabindex="-1"])'
    );
    
    if (modal && typeof modal.focus === 'function') {
      try { modal.setAttribute('tabindex','-1'); modal.focus({ preventScroll: true }); } catch (e) {}
    }
    if (focusableElements.length) {
      const firstFocusable = focusableElements[0];
      const lastFocusable = focusableElements[focusableElements.length - 1];
      
      // Focus first element without scrolling viewport
      try { firstFocusable.focus({ preventScroll: true }); } catch (e) { try { firstFocusable.focus(); } catch (e2) {} }
      
      // Handle tab key
      modal.addEventListener('keydown', function(e) {
        if (e.key === 'Tab') {
          if (e.shiftKey) {
            if (document.activeElement === firstFocusable) {
              e.preventDefault();
              lastFocusable.focus();
            }
          } else {
            if (document.activeElement === lastFocusable) {
              e.preventDefault();
              firstFocusable.focus();
            }
          }
        }
      });
    }

    // Add ESC key handler
    const escHandler = function(e) {
      if (e.key === 'Escape') {
        closeModal(modal);
      }
    };
    document.addEventListener('keydown', escHandler);
    modal._escHandler = escHandler;

    // Add click outside handler
    const clickOutsideHandler = function(e) {
      if (e.target === modal) {
        closeModal(modal);
      }
    };
    modal.addEventListener('click', clickOutsideHandler);
    modal._clickOutsideHandler = clickOutsideHandler;
  }

  /**
   * Close a modal with animation
   * @param {HTMLElement} modal - The modal element to close
   */
  function closeModal(modal) {
    if (!modal) {
      console.error('Modal element not found');
      return;
    }
    
    // Skip customer care modals - they are handled by kioskmodals.php
    if (modal.classList.contains('care-modal')) {
      console.log('Skipping customer care modal - handled by kioskmodals.php');
      return;
    }
    
    console.log('Closing modal:', modal); // Debug log
    
    // Remove show class for animation
    modal.classList.remove('show');
    
    // Remove event listeners
    if (modal._escHandler) {
      document.removeEventListener('keydown', modal._escHandler);
      delete modal._escHandler;
    }
    if (modal._clickOutsideHandler) {
      modal.removeEventListener('click', modal._clickOutsideHandler);
      delete modal._clickOutsideHandler;
    }
    
    // Wait for animation to complete
    setTimeout(() => {
      modal.style.display = 'none';
      // Restore body scrolling
      document.body.style.overflow = '';
    }, 300);
  }

  /**
   * Initialize category filtering buttons
   */
  function initAjaxFiltering() {
    const categoryButtons = document.querySelectorAll('.category-btn');
    categoryButtons.forEach(btn => {
      btn.addEventListener('click', function(e) {
        e.preventDefault();

        // --- Ripple Effect ---
        const ripple = document.createElement('span');
        const rect = btn.getBoundingClientRect();
        const size = Math.max(rect.width, rect.height);
        const x = e.clientX - rect.left - size / 2;
        const y = e.clientY - rect.top - size / 2;

        ripple.style.width = ripple.style.height = `${size}px`;
        ripple.style.left = `${x}px`;
        ripple.style.top = `${y}px`;
        ripple.classList.add('ripple');
        
        // Remove any existing ripple to prevent multiple animations
        btn.querySelector('.ripple')?.remove();
        btn.appendChild(ripple);

        state.category = this.getAttribute('data-category');
        state.page = 1;

        categoryButtons.forEach(b => b.classList.remove('active'));
        this.classList.add('active');

        fetchAndRenderProducts();
      });
    });
  }

  /**
   * Show no results message when filtering returns no products
   */
  function showNoResultsMessage(show, category) {
    const productGrid = document.getElementById('productGrid');
    if (!productGrid) return;
    
    // Remove existing no results message
    const existingMessage = productGrid.querySelector('.no-results-message');
    if (existingMessage) {
      existingMessage.remove();
    }
    
    if (show) {
      const noResultsMessage = document.createElement('div');
      noResultsMessage.className = 'no-results-message';
      noResultsMessage.style.cssText = `
        width: 100%;
        text-align: center;
        padding: 60px 20px;
        color: #666;
        font-size: 18px;
        font-weight: 500;
        background: #f8f9fa;
        border-radius: 16px;
        margin: 20px 0;
        border: 2px dashed #ddd;
      `;
      
      noResultsMessage.innerHTML = `
        <i class="fas fa-search" style="font-size: 48px; color: #ccc; margin-bottom: 20px; display: block;"></i>
        <h3 style="margin: 0 0 10px 0; color: #333;">No products found</h3>
        <p style="margin: 0; color: #666;">
          No products found in the "${category}" category.
          <br>Try selecting a different category or browse all products.
        </p>
        <button class="show-all-btn" style="
          margin-top: 20px;
          padding: 12px 24px;
          background: #111;
          color: #fff;
          border: none;
          border-radius: 8px;
          font-weight: 600;
          cursor: pointer;
          transition: all 0.3s ease;
        ">Show All Products</button>
      `;
      
      productGrid.appendChild(noResultsMessage);
      
      // Add click handler to "Show All Products" button
      const showAllBtn = noResultsMessage.querySelector('.show-all-btn');
      if (showAllBtn) {
        showAllBtn.addEventListener('click', () => {
          const allBtn = document.querySelector('.category-btn[data-category="all"]');
          if (allBtn) {
            allBtn.click();
          }
        });
        
        // Add hover effect
        showAllBtn.addEventListener('mouseenter', () => {
          showAllBtn.style.background = '#333';
          showAllBtn.style.transform = 'translateY(-2px)';
        });
        
        showAllBtn.addEventListener('mouseleave', () => {
          showAllBtn.style.background = '#111';
          showAllBtn.style.transform = 'translateY(0)';
        });
      }
    }
  }

  /**
   * Update carousel controls based on visible products
   */
  function updateCarouselControls() {
    const productGrid = document.getElementById('productGrid');
    const carouselContainer = document.querySelector('.carousel-container');
    const prevBtn = document.getElementById('carouselPrev');
    const nextBtn = document.getElementById('carouselNext');
    
    if (!productGrid || !carouselContainer || !prevBtn || !nextBtn) return;
    
    const visibleCards = Array.from(productGrid.querySelectorAll('.card')).filter(card => 
      card.style.display !== 'none'
    );
    
    // Calculate if carousel is needed
    const containerWidth = productGrid.clientWidth;
    const cardWidth = visibleCards.length > 0 ? visibleCards[0].offsetWidth + 30 : 0;
    const totalWidth = cardWidth * visibleCards.length;
    
    if (totalWidth <= containerWidth) {
      // Hide carousel buttons if products fit
      prevBtn.style.display = 'none';
      nextBtn.style.display = 'none';
    } else {
      // Show carousel buttons if products don't fit
      prevBtn.style.display = 'flex';
      nextBtn.style.display = 'flex';
    }
  }

  /**
   * Initialize search functionality
   */
  function initSearch() {
    const searchInput = document.getElementById('searchInput');
    const searchIcon = document.getElementById('searchIcon');
    const searchResultsContainer = document.getElementById('searchResults');
    const clearBtn = document.getElementById('clearSearchBtn');
    let searchTimeout;

    if (!searchInput || !searchIcon || !searchResultsContainer || !clearBtn) {
        console.error('Search elements not found');
        return;
    }

    // This function will execute the final search on the main product grid
    const executeProductSearch = (term) => {
        // Check if we are on the main kiosk page with AJAX filtering
        if (typeof fetchAndRenderProducts === 'function' && typeof state === 'object') {
            state.search = term;
            state.page = 1;
            fetchAndRenderProducts();
        } else {
            // On other pages, use the global search function to redirect to the main store.
            performGlobalSearch(term);
        }
        // Hide suggestions after search
        searchInput.value = term;
        searchResultsContainer.classList.remove('active');
        searchInput.classList.remove('active');
        if (clearBtn) clearBtn.classList.remove('visible');
    };

    const fetchAndRenderResults = (query) => {
        if (query.length < 2) {
            searchResultsContainer.innerHTML = '';
            searchResultsContainer.classList.remove('active');
            return;
        }

        searchResultsContainer.innerHTML = '<div class="search-loading">Searching...</div>';
        searchResultsContainer.classList.add('active');

        fetch(`api_search.php?q=${encodeURIComponent(query)}`)
            .then(response => response.json())
            .then(data => {
                if (data.success && data.products) {
                    renderSearchResults(data.products);
                } else {
                    searchResultsContainer.innerHTML = `<div class="no-results">${data.message || 'No results found.'}</div>`;
                }
            })
            .catch(error => {
                console.error('Search error:', error);
                searchResultsContainer.innerHTML = '<div class="no-results">Error fetching results.</div>';
                searchResultsContainer.classList.add('active');
            });
    };

    const renderSearchResults = (products) => {
        searchResultsContainer.innerHTML = '';
        if (products.length === 0) {
            searchResultsContainer.innerHTML = '<div class="no-results">No products found.</div>';
            return;
        }

        // Create a document fragment to build the list efficiently
        const fragment = document.createDocumentFragment();

        products.forEach(product => {
            const price = product.selling_price ? `₱${parseFloat(product.selling_price).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}` : 'Price not available';
            const item = document.createElement('a');
            item.href = `kiosk.php?search=${encodeURIComponent(product.product_id)}`; // Fallback link
            item.className = 'search-result-item';
            item.dataset.productId = product.product_id;

            const imageSrc = product.image1 || 'images/default.png';
            const title = `${product.brand || ''} ${product.model || ''}`.trim();
            const category = product.product || 'General';

            item.innerHTML = `
                <div class="result-image">
                    <img src="${imageSrc}" alt="${title}" loading="lazy">
                </div>
                <div class="result-info">
                    <div class="result-title">${title}</div>
                    <div class="result-price">${price}</div>
                    <div class="result-category">${category}</div>
                </div>
            `;

            item.addEventListener('click', (e) => {
                e.preventDefault();
                // Hide search UI immediately for a cleaner experience
                searchResultsContainer.classList.remove('active');
                searchInput.classList.remove('active');
                if (clearBtn) clearBtn.classList.remove('visible');

                // Fetch full product details and open the modal
                fetch(`api_get_product_details.php?id=${product.product_id}`)
                    .then(response => response.json())
                    .then(data => {
                        if (data.success && data.product) {
                            const detailsModal = document.getElementById('detailsModal');
                            if (detailsModal) {
                                populateAndOpenDetailsModal(data.product);
                                openModal(detailsModal);
                            } else {
                                console.error('Details modal not found.');
                                alert('Could not display product details.');
                            }
                        } else {
                            alert('Error: Could not retrieve product details.');
                        }
                    })
                    .catch(error => {
                        console.error('Error fetching product details:', error);
                        alert('An error occurred while fetching product details.');
                    });
            });
            fragment.appendChild(item);
        });

        // Append the fragment to the DOM once
        searchResultsContainer.appendChild(fragment);

        // Add a "View All Results" link at the bottom
        const query = searchInput.value.trim();
        if (query) {
            const viewAllLink = document.createElement('a');
            viewAllLink.href = '#';
            viewAllLink.className = 'view-all-btn';
            viewAllLink.innerHTML = `View all results for "${query}"`;
            viewAllLink.addEventListener('click', (e) => {
                e.preventDefault();
                executeProductSearch(query);
            });
            searchResultsContainer.appendChild(viewAllLink);
        }
    };

     searchInput.addEventListener('input', () => {
         clearTimeout(searchTimeout);
         const query = searchInput.value.trim();
         if (query) {
             searchTimeout = setTimeout(() => fetchAndRenderResults(query), 300);
         } else {
             searchResultsContainer.innerHTML = '';
             searchResultsContainer.classList.remove('active');
         }
     });
 
     searchIcon.addEventListener('click', () => {
        // If input is active and has a value, perform a search
        if (searchInput.classList.contains('active') && searchInput.value.trim()) {
            executeProductSearch(searchInput.value.trim());
            return;
        }

        // Otherwise, toggle the input visibility
         searchInput.classList.toggle('active');
         if (searchInput.classList.contains('active')) {
             searchInput.focus();
         } else {
             searchResultsContainer.classList.remove('active');
         }
         if (clearBtn) clearBtn.classList.toggle('visible', searchInput.classList.contains('active'));
     });
 
     clearBtn.addEventListener('click', () => {
         searchInput.value = '';
         searchResultsContainer.innerHTML = '';
         searchResultsContainer.classList.remove('active');
         searchInput.focus();
         // If on kiosk.php, clear the main product grid search
         if (typeof fetchAndRenderProducts === 'function' && typeof state === 'object' && state.search !== '') {
            state.search = '';
            fetchAndRenderProducts();
         }
     });
 
     document.addEventListener('click', (e) => {
         if (!e.target.closest('.search-container')) {
             searchResultsContainer.classList.remove('active');
             if (searchInput.value.trim() === '') {
                 searchInput.classList.remove('active');
                 if (clearBtn) clearBtn.classList.remove('visible');
             }
         }
     });
   }



  
  // Update resetScrollPosition to call updateCarouselButtons
  function resetScrollPosition() {
    const productGridContainer = document.getElementById('productGrid');
    if (!productGridContainer) return;
    
    setTimeout(() => {
      // Get visible cards
      const productCards = productGridContainer.querySelectorAll('.card');
      const visibleCards = Array.from(productCards).filter(card => card.style.display !== 'none');
      
      // Calculate dimensions
      const containerWidth = productGridContainer.clientWidth;
      const cardWidth = visibleCards.length > 0 ? visibleCards[0].offsetWidth + 10 : 0; // card width + gap
      const totalWidth = cardWidth * visibleCards.length;

      if (totalWidth > containerWidth) {
        // Scroll to first visible card
        const firstVisibleCard = visibleCards[0];
        const scrollLeftValue = firstVisibleCard ? 
          firstVisibleCard.offsetLeft : 0;
        
        productGridContainer.scrollLeft = scrollLeftValue > 0 ? scrollLeftValue : 0;
        productGridContainer.style.justifyContent = 'flex-start';
        productGridContainer.style.overflowX = 'auto';
      } else {
        productGridContainer.scrollLeft = 0;
        productGridContainer.style.justifyContent = 'center';
        productGridContainer.style.overflowX = 'hidden';
      }
      

    }, 0);
  }
  
  /**
   * Initialize video player controls
   */
  function initVideoControls() {
    const video = document.getElementById('video0');
    if (!video) return;
    
    const playBtn = document.querySelector('.video-control-btn.play');
    const pauseBtn = document.querySelector('.video-control-btn.pause');
    const muteBtn = document.querySelector('.video-control-btn.mute');
    
    if (playBtn) playBtn.addEventListener('click', () => video.play());
    if (pauseBtn) pauseBtn.addEventListener('click', () => video.pause());
    if (muteBtn) muteBtn.addEventListener('click', () => video.muted = !video.muted);
  }

  /**
   * Initialize scroll-to-top button
   */
  function initScrollToTop() {
    // Create scroll-to-top button
    const scrollTopBtn = document.createElement('button');
    scrollTopBtn.innerHTML = `
      <svg width="28" height="28" viewBox="0 0 28 28" aria-hidden="true" focusable="false">
        <circle cx="14" cy="14" r="13" fill="none"/>
        <polyline points="8,16 14,10 20,16" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/>
      </svg>
    `;
    scrollTopBtn.style.filter = 'drop-shadow(0 2px 6px rgba(0,0,0,0.25))';
    scrollTopBtn.id = 'scrollTopBtn';
    scrollTopBtn.setAttribute('aria-label', 'Scroll to top');
    scrollTopBtn.style.position = 'fixed';
    scrollTopBtn.style.bottom = '32px';
    scrollTopBtn.style.right = '32px';
    scrollTopBtn.style.width = '48px';
    scrollTopBtn.style.height = '48px';
    scrollTopBtn.style.padding = '0';
    scrollTopBtn.style.fontSize = '2rem';
    scrollTopBtn.style.fontWeight = 'bold';
    scrollTopBtn.style.border = '2px solid #fff';
    scrollTopBtn.style.borderRadius = '50%';
    scrollTopBtn.style.background = '#111';
    scrollTopBtn.style.color = '#fff';
    scrollTopBtn.style.cursor = 'pointer';
    scrollTopBtn.style.display = 'none';
    scrollTopBtn.style.zIndex = '10000';
    scrollTopBtn.style.boxShadow = '0 4px 16px rgba(0,0,0,0.25)';
    scrollTopBtn.style.opacity = '0';
    scrollTopBtn.style.transition = 'opacity 0.4s, background 0.2s, color 0.2s, border 0.2s';

    // Hover/focus effect: invert colors
    scrollTopBtn.addEventListener('mouseenter', () => {
      scrollTopBtn.style.background = '#fff';
      scrollTopBtn.style.color = '#111';
      scrollTopBtn.style.border = '2px solid #111';
    });
    scrollTopBtn.addEventListener('mouseleave', () => {
      scrollTopBtn.style.background = '#111';
      scrollTopBtn.style.color = '#fff';
      scrollTopBtn.style.border = '2px solid #fff';
    });
    scrollTopBtn.addEventListener('focus', () => {
      scrollTopBtn.style.background = '#fff';
      scrollTopBtn.style.color = '#111';
      scrollTopBtn.style.border = '2px solid #111';
    });
    scrollTopBtn.addEventListener('blur', () => {
      scrollTopBtn.style.background = '#111';
      scrollTopBtn.style.color = '#fff';
      scrollTopBtn.style.border = '2px solid #fff';
    });

    document.body.appendChild(scrollTopBtn);

    // Show button when scrolled down
    window.addEventListener('scroll', function () {
      if (window.scrollY > 200) {
        scrollTopBtn.style.display = 'block';
        setTimeout(() => { scrollTopBtn.style.opacity = '1'; }, 10);
      } else {
        scrollTopBtn.style.opacity = '0';
        setTimeout(() => { scrollTopBtn.style.display = 'none'; }, 400);
      }
    });

    // Smooth scroll to top on button click
    scrollTopBtn.addEventListener('click', () => {
      window.scrollTo({ top: 0, behavior: 'smooth' });
      scrollTopBtn.blur();
    });

    // Keyboard accessibility: Enter/Space triggers scroll
    scrollTopBtn.addEventListener('keydown', (e) => {
      if (e.key === 'Enter' || e.key === ' ') {
        e.preventDefault();
        window.scrollTo({ top: 0, behavior: 'smooth' });
        scrollTopBtn.blur();
      }
    });
  }

  /**
   * Initialize product grid actions using event delegation.
   * This is more efficient than attaching listeners to each card.
   */
  function initProductGridActions() {
    // Use event delegation on the document body to handle clicks from any product grid
    document.body.addEventListener('click', function(e) {
      const target = e.target;
      const card = target.closest('.card');
      if (!card) return;

      // Handle Details button clicks
      if (target.classList.contains('details-btn') || target.closest('.details-btn')) {
        const detailsModal = document.getElementById('detailsModal');
        if (!detailsModal) {
          console.error('Details modal not found.');
          return;
        }
        e.preventDefault();
        e.stopPropagation();
        const productId = card.getAttribute('data-product-id');
        fetch(`api_get_product_details.php?id=${productId}`)
          .then(response => response.json())
          .then(data => {
            if (data.success && data.product) {
              populateAndOpenDetailsModal(data.product);
              openModal(detailsModal);
            } else {
              alert('Error: Could not retrieve product details.');
            }
          })
          .catch(error => {
            console.error('Error fetching product details:', error);
            alert('An error occurred while fetching product details.');
          });
      }

      // Handle Reserve button clicks
      if (target.classList.contains('reserve-btn') || target.closest('.reserve-btn')) {
        e.preventDefault();
        e.stopPropagation();
        populateAndOpenReserveModal(card);
        const reserveModal = document.getElementById('reserveModal');
        if (!reserveModal) {
          console.error('Reserve modal not found.');
          return;
        }
        openModal(reserveModal);
      }
    });
  }

  /**
   * Populates and opens the details modal.
   * @param {HTMLElement} card - The product card element.
   */
  function populateAndOpenDetailsModal(card) {
    const detailsModal = document.getElementById('detailsModal');
    if (!detailsModal) return;

    const isProductObject = typeof card.getAttribute !== 'function';

    // Gather product data
    const productData = {
      name: card.querySelector ? (card.querySelector('.card-link')?.textContent || '') : `${card.brand || ''} ${card.model || ''}`.trim(),
      description: card.getAttribute ? (card.getAttribute('data-description') || '') : (card.description || ''),
      image: card.querySelector ? (card.querySelector('img')?.src || '') : (card.image1 || 'images/default.png'),
      price: card.getAttribute ? (card.getAttribute('data-price') || '') : (card.selling_price ? `₱${parseFloat(card.selling_price).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}` : 'Price not available'),
      brand: card.getAttribute ? (card.getAttribute('data-brand') || '') : (card.brand || ''),
      model: card.getAttribute ? (card.getAttribute('data-model') || '') : (card.model || ''),
      storage: card.getAttribute ? (card.getAttribute('data-storage') || '') : (card.storage || ''),
      waterResistance: card.getAttribute ? (card.getAttribute('data-water-resistance') || 'Not specified') : (card.water_resistance || 'Not specified'),
      displayOutput: card.getAttribute ? (card.getAttribute('data-display-output') || 'Not specified') : (card.display_output || 'Not specified'),
      screenSize: card.getAttribute ? (card.getAttribute('data-screen-size') || 'Not specified') : (card.screen_size || 'Not specified'),
      chargingPort: card.getAttribute ? (card.getAttribute('data-charging-port') || 'Not specified') : (card.charging_port || 'Not specified'),
      material: card.getAttribute ? (card.getAttribute('data-material') || 'Not specified') : (card.material || 'Not specified'),
      chip: card.getAttribute ? (card.getAttribute('data-chip') || 'Not specified') : (card.chip || 'Not specified'),
      cameraFeature: card.getAttribute ? (card.getAttribute('data-camera-feature') || 'Not specified') : (card.camera_feature || 'Not specified'),
      images: card.getAttribute ? JSON.parse(card.getAttribute('data-images') || '[]') : [card.image1, card.image2, card.image3, card.image4, card.image5, card.image6, card.image7, card.image8].filter(Boolean),
      product_id: card.getAttribute ? card.getAttribute('data-product-id') : card.product_id
    };

    if (productData.images.length === 0) {
      productData.images.push(productData.image);
    }

    // Get modal elements
    const modalImage = detailsModal.querySelector('.modal-product-image'); // Assuming this is the main image element
    const modalName = detailsModal.querySelector('.modal-product-name'); // Assuming this is the h2 for the name
    const modalDescription = detailsModal.querySelector('.modal-product-description'); // Assuming this is the p for description
    const modalPrice = detailsModal.querySelector('.modal-product-price'); // Assuming this is the span/div for price
    const modalBrand = detailsModal.querySelector('.modal-product-brand'); // Assuming this is a span/td for brand
    const modalModel = detailsModal.querySelector('.modal-product-model'); // Assuming this is a span/td for model
    const modalStorage = detailsModal.querySelector('.modal-product-storage'); // Assuming this is a span/td for storage
    const modalWaterResistance = detailsModal.querySelector('.modal-product-water-resistance'); // Assuming this is a span/td for water_resistance
    const modalDisplayOutput = detailsModal.querySelector('.modal-product-display-output'); // Assuming this is a span/td for display_output
    const modalScreenSize = detailsModal.querySelector('.modal-product-screen-size'); // Assuming this is a span/td for screen_size
    const modalChargingPort = detailsModal.querySelector('.modal-product-charging-port'); // Assuming this is a span/td for charging_port
    const modalMaterial = detailsModal.querySelector('.modal-product-material'); // Assuming this is a span/td for material
    const modalChip = detailsModal.querySelector('.modal-product-chip'); // Assuming this is a span/td for chip
    const modalCameraFeature = detailsModal.querySelector('.modal-product-camera-feature'); // Assuming this is a span/td for camera_feature

    // Populate modal fields
    if (modalImage) modalImage.src = productData.images[0];
    if (modalName) modalName.textContent = productData.name;
    if (modalDescription) modalDescription.textContent = productData.description;
    if (modalPrice) modalPrice.textContent = productData.price;
    if (modalBrand) modalBrand.textContent = productData.brand;
    if (modalModel) modalModel.textContent = productData.model;
    if (modalStorage) modalStorage.textContent = productData.storage;
    if (modalWaterResistance) modalWaterResistance.textContent = productData.waterResistance;
    if (modalDisplayOutput) modalDisplayOutput.textContent = productData.displayOutput;
    if (modalScreenSize) modalScreenSize.textContent = productData.screenSize;
    if (modalChargingPort) modalChargingPort.textContent = productData.chargingPort;
    if (modalMaterial) modalMaterial.textContent = productData.material;
    if (modalChip) modalChip.textContent = productData.chip;
    if (modalCameraFeature) modalCameraFeature.textContent = productData.cameraFeature;

    // Hide technical specs section if all fields are empty or 'Not specified'
    const technicalSpecsSection = detailsModal.querySelector('.technical-specs');
    if (technicalSpecsSection) {
      const techValues = [
        productData.waterResistance, productData.displayOutput, productData.screenSize,
        productData.chargingPort, productData.material, productData.chip, productData.cameraFeature
      ];
      const hasAnySpec = techValues.some(v => v && v.trim().toLowerCase() !== 'not specified');
      technicalSpecsSection.style.display = hasAnySpec ? '' : 'none';
    }

    updateThumbnails(productData.images, productData.name, modalImage);
  }

  /**
   * Populates and opens the reserve modal.
   * @param {HTMLElement} card - The product card element.
   */
  function populateAndOpenReserveModal(card) {
    const reserveModal = document.getElementById('reserveModal');
    if (!reserveModal) return;

    const productData = {
      product_id: card.getAttribute('data-product-id'),
      name: card.querySelector('.card-link')?.textContent || '',
      image: card.querySelector('img')?.src || '',
      price: card.getAttribute('data-price') || '',
      brand: card.getAttribute('data-brand') || '',
      model: card.getAttribute('data-model') || '',
      category: card.getAttribute('data-category') || ''
    };

    // Update modal content
    const modalProductImage = reserveModal.querySelector('.modal-product-image');
    const modalProductName = reserveModal.querySelector('.modal-product-name');
    const modalProductBrand = reserveModal.querySelector('.modal-product-brand');
    const modalProductModel = reserveModal.querySelector('.modal-product-model');
    const modalProductPrice = reserveModal.querySelector('.modal-product-price');
    const modalProductId = reserveModal.querySelector('.modal-product-id span');

    if (modalProductImage) modalProductImage.src = productData.image;
    if (modalProductName) modalProductName.textContent = productData.name;
    if (modalProductBrand) modalProductBrand.textContent = productData.brand;
    if (modalProductModel) modalProductModel.textContent = productData.model;
    if (modalProductPrice) modalProductPrice.textContent = productData.price;
    if (modalProductId) modalProductId.textContent = productData.product_id;

    // Store product data in sessionStorage for the reservations page
    sessionStorage.setItem('selectedProduct', JSON.stringify({ ...productData, selected: true, timestamp: new Date().getTime() }));
  }

  /**
   * Update thumbnails in the details modal
   */
  function updateThumbnails(images, productName, mainImage) {
    const thumbnailsContainer = document.getElementById('modalThumbnails');
    if (!thumbnailsContainer) return;

    thumbnailsContainer.innerHTML = '';

    if (images.length <= 1) {
      // Hide thumbnail gallery if only one image
      thumbnailsContainer.style.display = 'none';
      return;
    }

    thumbnailsContainer.style.display = 'flex';

    images.forEach((src, idx) => {
      const thumbnail = document.createElement('img');
      thumbnail.src = src;
      thumbnail.alt = `${productName} - Image ${idx + 1}`;
      thumbnail.className = idx === 0 ? 'active' : '';
      thumbnail.style.opacity = '0';

      // Add click handler
      thumbnail.addEventListener('click', () => {
        // Update main image with fade effect
        mainImage.style.opacity = '0';
        setTimeout(() => {
          mainImage.src = src;
          mainImage.style.opacity = '1';
        }, 150);

        // Update active thumbnail
        thumbnailsContainer.querySelectorAll('img').forEach(thumb => {
          thumb.classList.remove('active');
        });
        thumbnail.classList.add('active');
      });

      thumbnailsContainer.appendChild(thumbnail);

      // Fade in thumbnail with stagger
      setTimeout(() => {
        thumbnail.style.opacity = '1';
      }, 100 * idx);
    });
  }

  /**
   * Initializes interactive carousels on product cards using event delegation.
   */
  function initProductCardCarousels() {
    const productGrid = document.getElementById('productGrid');
    if (!productGrid) return;

    productGrid.addEventListener('click', function(e) {
      const dot = e.target.closest('.dot');
      if (!dot) return;

      const card = dot.closest('.product-card-enhanced');
      const carousel = card.querySelector('.product-card-carousel');
      const dotsContainer = card.querySelector('.product-card-dots');
      if (!carousel || !dotsContainer) return;

      const slides = carousel.querySelectorAll('.product-card-slide');
      const dots = dotsContainer.querySelectorAll('.dot');
      const slideIndex = parseInt(dot.dataset.slide, 10);

      // Remove active class from all slides and dots
      slides.forEach(slide => slide.classList.remove('active'));
      dots.forEach(dot => dot.classList.remove('active'));

      // Add active class to the selected slide and dot
      if (slides[slideIndex]) {
        slides[slideIndex].classList.add('active');
      }
      if (dots[slideIndex]) {
        dots[slideIndex].classList.add('active');
      }
    });
  }

  /**
   * Filter products by category or search term
   * @param {string|null} category - Category to filter by
   * @param {string|null} searchTerm - Search term to filter by
   */
  function filterProducts(category, searchTerm) {
    const productGridContainer = document.getElementById('productGrid');
    if (!productGridContainer) return;
    
    const productCards = productGridContainer.querySelectorAll('.card');
    
    productCards.forEach(card => {
      const name = card.querySelector('.card-link').textContent.toLowerCase();
      const brand = card.getAttribute('data-brand').toLowerCase();
      const model = card.getAttribute('data-model').toLowerCase();
      const cardCategory = card.getAttribute('data-category').toLowerCase();
      
      let visible = true;
      
      // Apply category filter if specified
      if (category && category !== 'all') {
        visible = cardCategory === category.toLowerCase();
      }
      
      // Apply search filter if specified
      if (visible && searchTerm) {
        visible = name.includes(searchTerm) || 
                 brand.includes(searchTerm) || 
                 model.includes(searchTerm) || 
                 cardCategory.includes(searchTerm);
      }
      
      card.style.display = visible ? 'flex' : 'none';
    });
    
    // Update UI based on filtered results
    centerProductsIfFit();

  }



  /**
   * Get width of a product card including margins
   * @returns {number} Card width in pixels
   */
  function getCardWidth() {
    const productGrid = document.getElementById('productGrid');
    if (!productGrid) {
      console.log('Product grid not found in getCardWidth');
      return 350;
    }
    
    const card = productGrid.querySelector('.card');
    if (!card) {
      console.log('Card not found in getCardWidth');
      return 350;
    }
    
    const style = window.getComputedStyle(card);
    const margin = parseInt(style.marginLeft) + parseInt(style.marginRight);
    const padding = parseInt(style.paddingLeft) + parseInt(style.paddingRight);
    const border = parseInt(style.borderLeftWidth) + parseInt(style.borderRightWidth);
    const totalWidth = card.offsetWidth + margin + padding + border;
    
    console.log('Card width calculation:', {
      offsetWidth: card.offsetWidth,
      margin: margin,
      padding: padding,
      border: border,
      totalWidth: totalWidth
    });
    
    return totalWidth;
  }

  // Add highlight animation
  const style = document.createElement('style');
  style.textContent = `
    @keyframes highlight { 0% { background-color: rgba(0, 125, 209, 0.2); } 100% { background-color: transparent; } }
  `;
  document.head.appendChild(style);

  /**
   * Initialize enhanced collections functionality
   */
  function initCollectionsEnhancements() {
    console.log('Initializing collections enhancements');
    
    const collectionCards = document.querySelectorAll('.collection-card');
    
    if (collectionCards.length === 0) {
      console.log('No collection cards found');
      return;
    }
    
    // Add staggered loading animation
    collectionCards.forEach((card, index) => {
      // Set initial state
      card.style.opacity = '0';
      card.style.transform = 'translateY(30px)';
      
      // Add staggered animation
      setTimeout(() => {
        card.style.transition = 'all 0.6s cubic-bezier(0.4, 0, 0.2, 1)';
        card.style.opacity = '1';
        card.style.transform = 'translateY(0)';
      }, index * 150);
      
      // Add enhanced click feedback
      card.addEventListener('click', function(e) {
        // Add ripple effect
        const ripple = document.createElement('div');
        ripple.style.position = 'absolute';
        ripple.style.borderRadius = '50%';
        ripple.style.background = 'rgba(0, 125, 209, 0.3)';
        ripple.style.transform = 'scale(0)';
        ripple.style.animation = 'ripple 0.6s linear';
        ripple.style.left = (e.clientX - card.offsetLeft) + 'px';
        ripple.style.top = (e.clientY - card.offsetTop) + 'px';
        ripple.style.width = ripple.style.height = '20px';
        ripple.style.pointerEvents = 'none';
        
        card.appendChild(ripple);
        
        setTimeout(() => {
          ripple.remove();
        }, 600);
        
        // Add success animation
        this.classList.add('success');
        setTimeout(() => {
          this.classList.remove('success');
        }, 600);
      });
      
      // Add keyboard navigation
      card.addEventListener('keydown', function(e) {
        if (e.key === 'Enter' || e.key === ' ') {
          e.preventDefault();
          this.click();
        }
      });
      
      // Add hover sound effect (optional)
      card.addEventListener('mouseenter', function() {
        // Add subtle hover effect
        this.style.transform = 'translateY(-15px) scale(1.02)';
      });
      
      card.addEventListener('mouseleave', function() {
        this.style.transform = 'translateY(0) scale(1)';
      });
    });
    
    // Add intersection observer for performance
    const observerOptions = {
      threshold: 0.1,
      rootMargin: '0px 0px -50px 0px'
    };
    
    const observer = new IntersectionObserver((entries) => {
      entries.forEach(entry => {
        if (entry.isIntersecting) {
          entry.target.classList.add('loaded');
        }
      });
    }, observerOptions);
    
    collectionCards.forEach(card => {
      observer.observe(card);
    });
    
    // Add category filtering for collections (if needed)
    const categoryButtons = document.querySelectorAll('[data-category-filter]');
    categoryButtons.forEach(button => {
      button.addEventListener('click', function() {
        const category = this.getAttribute('data-category-filter');
        filterCollections(category);
      });
    });
  }
  
  /**
   * Filter collections by category
   * @param {string} category - Category to filter by
   */
  function filterCollections(category) {
    const collectionCards = document.querySelectorAll('.collection-card');
    
    collectionCards.forEach(card => {
      const cardCategory = card.getAttribute('data-category');
      
      if (category === 'all' || cardCategory === category) {
        card.style.display = 'flex';
        card.style.opacity = '1';
        card.style.transform = 'translateY(0)';
      } else {
        card.style.display = 'none';
      }
    });
  }

  // Add ripple animation CSS
  const rippleStyle = document.createElement('style');
  rippleStyle.textContent = `
    @keyframes ripple {
      to {
        transform: scale(4);
        opacity: 0;
      }
    }
  `;
  document.head.appendChild(rippleStyle);

  /**
   * Initialize cart icon functionality
   */
  function initCartIcon() {
    console.log('Initializing cart icon'); // Debug log
    
    const cartIcon = document.getElementById('cartIcon');
    const cartDropdownContainer = document.querySelector('.cart-dropdown-container');
    const cartDropdownMenu = document.querySelector('.cart-dropdown-menu');
    
    if (!cartIcon || !cartDropdownContainer || !cartDropdownMenu) {
      console.log('Cart icon or dropdown elements not found'); // Debug log
      return;
    }
    
    // Handle cart action buttons
    const viewCartBtn = cartDropdownMenu.querySelector('.view-cart-btn');
    const checkoutBtn = cartDropdownMenu.querySelector('.checkout-btn');
    
    if (viewCartBtn) {
      viewCartBtn.addEventListener('click', function(e) {
        e.preventDefault();
        console.log('View Cart clicked'); // Debug log
        alert('View Cart functionality coming soon!');
        // Future: Navigate to cart page or open cart modal
      });
    }
    
    if (checkoutBtn) {
      checkoutBtn.addEventListener('click', function(e) {
        e.preventDefault();
        console.log('Checkout clicked'); // Debug log
        alert('Checkout functionality coming soon!');
        // Future: Navigate to checkout page
      });
    }
    
    // Close dropdown when clicking outside
    document.addEventListener('click', function(e) {
      if (!cartDropdownContainer.contains(e.target)) {
        cartDropdownMenu.style.opacity = '0';
        cartDropdownMenu.style.visibility = 'hidden';
        cartDropdownMenu.style.transform = 'translateY(-10px)';
      }
    });
    
    // Keyboard navigation support
    cartIcon.addEventListener('keydown', function(e) {
      if (e.key === 'Enter' || e.key === ' ') {
        e.preventDefault();
        // Toggle dropdown visibility
        const isVisible = cartDropdownMenu.style.opacity === '1';
        if (isVisible) {
          cartDropdownMenu.style.opacity = '0';
          cartDropdownMenu.style.visibility = 'hidden';
          cartDropdownMenu.style.transform = 'translateY(-10px)';
        } else {
          cartDropdownMenu.style.opacity = '1';
          cartDropdownMenu.style.visibility = 'visible';
          cartDropdownMenu.style.transform = 'translateY(0)';
        }
      }
    });
    
    // Function to update cart count (for future use)
    function updateCartCount(count) {
      const cartCountElement = cartDropdownMenu.querySelector('.cart-count');
      if (cartCountElement) {
        cartCountElement.textContent = `${count} items`;
      }
    }
    
    // Function to update cart total (for future use)
    function updateCartTotal(total) {
      const totalAmountElement = cartDropdownMenu.querySelector('.total-amount');
      if (totalAmountElement) {
        totalAmountElement.textContent = `₱${total.toFixed(2)}`;
      }
    }
    
    // Expose functions for future use
    window.updateCartCount = updateCartCount;
    window.updateCartTotal = updateCartTotal;
  }

  /**
   * Initialize profile icon functionality
   */
  function initProfileIcon() {
    console.log('Initializing profile icon'); // Debug log
    
    const profileIcon = document.getElementById('profileIcon');
    const dropdownContainer = document.querySelector('.profile-dropdown-container');
    const dropdownMenu = document.querySelector('.profile-dropdown-menu');
    
    if (!profileIcon || !dropdownContainer || !dropdownMenu) {
      console.log('Profile icon or dropdown elements not found'); // Debug log
      return;
    }
    
    // Handle dropdown item clicks
    const dropdownItems = dropdownMenu.querySelectorAll('.dropdown-item');
    dropdownItems.forEach(item => {
      item.addEventListener('click', function(e) {
        e.preventDefault();
        const itemText = this.querySelector('span').textContent;
        console.log('Dropdown item clicked:', itemText); // Debug log
        
        // Handle different dropdown items
        switch(itemText) {
          case 'My Orders':
            alert('My Orders functionality coming soon!');
            break;
          case 'My Messages':
            alert('My Messages functionality coming soon!');
            break;
          case 'My Coupons':
            alert('My Coupons functionality coming soon!');
            break;
          case 'My Points':
            alert('My Points functionality coming soon!');
            break;
          case 'Recently Viewed':
            alert('Recently Viewed functionality coming soon!');
            break;
          case 'More Services':
            alert('More Services functionality coming soon!');
            break;
          default:
            alert('Feature coming soon!');
        }
      });
    });
    
    // Close dropdown when clicking outside
    document.addEventListener('click', function(e) {
      if (!dropdownContainer.contains(e.target)) {
        dropdownMenu.style.opacity = '0';
        dropdownMenu.style.visibility = 'hidden';
        dropdownMenu.style.transform = 'translateY(-10px)';
      }
    });
    
    // Keyboard navigation support
    profileIcon.addEventListener('keydown', function(e) {
      if (e.key === 'Enter' || e.key === ' ') {
        e.preventDefault();
        // Toggle dropdown visibility
        const isVisible = dropdownMenu.style.opacity === '1';
        if (isVisible) {
          dropdownMenu.style.opacity = '0';
          dropdownMenu.style.visibility = 'hidden';
          dropdownMenu.style.transform = 'translateY(-10px)';
        } else {
          dropdownMenu.style.opacity = '1';
          dropdownMenu.style.visibility = 'visible';
          dropdownMenu.style.transform = 'translateY(0)';
        }
      }
    });
  }

  /**
   * Initialize responsive carousel functionality for products
   */
  function initCarousel() {
    console.log('Initializing responsive carousel functionality');

    const grid = document.getElementById('productGrid');
    const prevBtn = document.getElementById('carouselPrev');
    const nextBtn = document.getElementById('carouselNext');

    // Dynamic visible count based on screen size
    function getVisibleCount() {
      if (window.innerWidth <= 480) return 1;
      if (window.innerWidth <= 768) return 2;
      if (window.innerWidth <= 1024) return 3;
      return 4; // Desktop
    }

    let visibleCount = getVisibleCount();
    let startIdx = 0;

    // Update carousel function with responsive logic
    updateCarousel = function() {
      const allCards = grid ? Array.from(grid.children) : [];
      // Only consider cards that are visible after filtering
      const visibleCards = allCards.filter(card => card.style.display !== 'none');

      // Update visible count based on current screen size
      visibleCount = getVisibleCount();

      if (visibleCards.length <= visibleCount) {
        if (prevBtn) prevBtn.style.display = 'none';
        if (nextBtn) nextBtn.style.display = 'none';
        // Remove carousel-hidden from all visible cards
        visibleCards.forEach(card => card.classList.remove('carousel-hidden'));
        return;
      }

      if (prevBtn) prevBtn.style.display = 'flex';
      if (nextBtn) nextBtn.style.display = 'flex';

      function showProducts() {
        visibleCards.forEach((prod, idx) => {
          if (idx >= startIdx && idx < startIdx + visibleCount) {
            prod.classList.remove('carousel-hidden');
          } else {
            prod.classList.add('carousel-hidden');
          }
        });

        if (prevBtn) prevBtn.disabled = startIdx === 0;
        if (nextBtn) nextBtn.disabled = startIdx + visibleCount >= visibleCards.length;
      }

      showProducts();

      if (prevBtn) {
        prevBtn.onclick = function () {
          startIdx = Math.max(0, startIdx - visibleCount);
          showProducts();
        };
      }

      if (nextBtn) {
        nextBtn.onclick = function () {
          if (startIdx + visibleCount < visibleCards.length) {
            startIdx += visibleCount;
            showProducts();
          }
        };
      }
    }

    // Initial setup
    updateCarousel();

    // Update on window resize
    window.addEventListener('resize', function() {
      updateCarousel();
    });

    // Listen for category changes
    const categoryButtons = document.querySelectorAll('.category-btn');
    categoryButtons.forEach(button => {
      button.addEventListener('click', function() {
        // Reset carousel position when category changes
        startIdx = 0;
        setTimeout(updateCarousel, 100);
      });
    });

    // Listen for search changes
    const searchInput = document.querySelector('.search-input');
    if (searchInput) {
      searchInput.addEventListener('input', function() {
        // Reset carousel position when search changes
        startIdx = 0;
        setTimeout(updateCarousel, 100);
      });
    }
  }

  // === MOBILE NAVIGATION ===
  function initMobileNav() {
    const navToggle = document.getElementById('mobileNavToggle');
    const mobileNav = document.getElementById('mobileNav');
    if (!navToggle || !mobileNav) return;

    // Create overlay if not present
    let overlay = document.querySelector('.mobile-nav-overlay');
    if (!overlay) {
      overlay = document.createElement('div');
      overlay.className = 'mobile-nav-overlay';
      document.body.appendChild(overlay);
    }

    function openNav() {
      mobileNav.classList.add('open');
      overlay.style.display = 'block';
      document.body.style.overflow = 'hidden';
    }
    function closeNav() {
      mobileNav.classList.remove('open');
      overlay.style.display = 'none';
      document.body.style.overflow = '';
    }

    navToggle.addEventListener('click', function() {
      if (mobileNav.classList.contains('open')) {
        closeNav();
      } else {
        openNav();
      }
    });
    overlay.addEventListener('click', closeNav);
    // Optional: close nav on link click
    mobileNav.querySelectorAll('a').forEach(link => {
      link.addEventListener('click', closeNav);
    });
  }
  // Call after DOM ready
  initMobileNav();

  // MOBILE NAVIGATION: SLIDE FROM RIGHT, OVERLAY, CLOSE ON OVERLAY OR LINK
  (function() {
    const mobileNavToggle = document.getElementById('mobileNavToggle');
    const mobileNav = document.getElementById('mobileNav');
    const mobileNavOverlay = document.getElementById('mobileNavOverlay');
    if (mobileNavToggle && mobileNav && mobileNavOverlay) {
      function openMobileNav() {
        mobileNav.classList.add('open');
        mobileNavOverlay.style.display = 'block';
        document.body.style.overflow = 'hidden';
      }
      function closeMobileNav() {
        mobileNav.classList.remove('open');
        mobileNavOverlay.style.display = 'none';
        document.body.style.overflow = '';
      }
      mobileNavToggle.addEventListener('click', openMobileNav);
      mobileNavOverlay.addEventListener('click', closeMobileNav);
      // Close on link click
      mobileNav.querySelectorAll('a').forEach(link => {
        link.addEventListener('click', closeMobileNav);
      });
      // ESC key closes menu
      document.addEventListener('keydown', function(e) {
        if (mobileNav.classList.contains('open') && (e.key === 'Escape' || e.key === 'Esc')) {
          closeMobileNav();
        }
      });
    }
  })();

  // MOBILE NAVIGATION MODAL: OPEN/CLOSE LOGIC
  (function() {
    const mobileNavToggle = document.getElementById('mobileNavToggle');
    const mobileNavModal = document.getElementById('mobileNavModal');
    const closeMobileNavModal = document.getElementById('closeMobileNavModal');
    if (mobileNavToggle && mobileNavModal && closeMobileNavModal) {
      function openMobileNavModal() {
        mobileNavModal.classList.add('show');
        document.body.style.overflow = 'hidden';
      }
      function closeMobileNavModalFn() {
        mobileNavModal.classList.remove('show');
        document.body.style.overflow = '';
      }
      mobileNavToggle.addEventListener('click', openMobileNavModal);
      closeMobileNavModal.addEventListener('click', closeMobileNavModalFn);
      // Close on link click
      mobileNavModal.querySelectorAll('a').forEach(link => {
        link.addEventListener('click', closeMobileNavModalFn);
      });
      // Close on overlay click (outside modal-content)
      mobileNavModal.addEventListener('click', function(e) {
        if (e.target === mobileNavModal) {
          closeMobileNavModalFn();
        }
      });
      // ESC key closes menu
      document.addEventListener('keydown', function(e) {
        if (mobileNavModal.classList.contains('show') && (e.key === 'Escape' || e.key === 'Esc')) {
          closeMobileNavModalFn();
        }
      });
    }
  })();

  /**
   * Initialize 3D tilt and other hover effects on the product grid using event delegation.
   */
  function initProductGridHoverEffects(grid) {
    if (!grid) return;

    const maxRotate = 15; // Max rotation in degrees
    let lastHoveredCard = null;

    grid.addEventListener('mousemove', (e) => {
      const card = e.target.closest('.card');
      if (!card) {
        if (lastHoveredCard) {
          // Reset the last hovered card when mouse leaves it
          lastHoveredCard.style.transform = 'perspective(1000px) rotateX(0) rotateY(0) scale3d(1, 1, 1)';
          const glowEl = lastHoveredCard.querySelector('.glow');
          if (glowEl) glowEl.style.opacity = '0';
          lastHoveredCard = null;
        }
        return;
      }

      lastHoveredCard = card;

      // Add a glow element if it doesn't exist
      let glowEl = card.querySelector('.glow');
      if (!glowEl) {
        glowEl = document.createElement('div');
        glowEl.className = 'glow';
        card.appendChild(glowEl);
      }

      // 3D Tilt Effect
      const rect = card.getBoundingClientRect();
      const x = e.clientX - rect.left;
      const y = e.clientY - rect.top;
      const { width, height } = rect;
      const rotateX = (y / height - 0.5) * -maxRotate;
      const rotateY = (x / width - 0.5) * maxRotate;

      card.style.transform = `perspective(1000px) rotateX(${rotateX}deg) rotateY(${rotateY}deg) scale3d(1.05, 1.05, 1.05)`;

      // Glow Effect
      glowEl.style.opacity = '0.1';
      glowEl.style.background = `radial-gradient(circle at ${x}px ${y}px, rgba(0, 0, 0, 0.3), transparent 40%)`;
    });

    // Reset card when mouse leaves the entire grid
    grid.addEventListener('mouseleave', () => {
      if (lastHoveredCard) {
        lastHoveredCard.style.transform = 'perspective(1000px) rotateX(0) rotateY(0) scale3d(1, 1, 1)';
        const rect = card.getBoundingClientRect();
        const glowEl = lastHoveredCard.querySelector('.glow');
        if (glowEl) glowEl.style.opacity = '0';
        lastHoveredCard = null;
      }
    });
  }
});

function centerCarouselCards() {
  const productGrid = document.getElementById('productGrid');
  if (!productGrid) return;
  const visibleCards = Array.from(productGrid.querySelectorAll('.card')).filter(card => card.style.display !== 'none');
  if (visibleCards.length === 0) return;
  // Calculate total width of visible cards
  let totalWidth = 0;
  visibleCards.forEach(card => {
    totalWidth += card.offsetWidth;
  });
  // Add gap if any (match CSS gap)
  const gap = 30;
  totalWidth += gap * (visibleCards.length - 1);
  // Compare to productGrid width
  if (totalWidth < productGrid.offsetWidth) {
    productGrid.classList.add('centered');
  } else {
    productGrid.classList.remove('centered');
  }
}

// MutationObserver to re-center when cards change
window.addEventListener('DOMContentLoaded', function() {
  setTimeout(() => {
    centerCarouselCards();
    // Observe changes to #productGrid children
    const productGrid = document.getElementById('productGrid');
    if (productGrid) {
      const observer = new MutationObserver(() => {
        setTimeout(centerCarouselCards, 50);
      });
      observer.observe(productGrid, { childList: true, subtree: true, attributes: true, attributeFilter: ['style', 'class'] });
    }
  }, 400);
});