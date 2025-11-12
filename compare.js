document.addEventListener('DOMContentLoaded', function () {
    // The productsById variable is expected to be defined in the HTML before this script
    if (typeof productsById === 'undefined') {
        console.error('Product data (productsById) is not available.');
        return;
    }

    let selectedProducts = new Map(); // Use a Map to store position -> product

    // --- INITIALIZATION ---

    // Add event listeners for select changes
    for (let i = 1; i <= 3; i++) {
        const select = document.getElementById(`compareSelect${i}`);
        if (!select) continue;

        select.addEventListener('change', function () {
            updateComparison(i, this.value);
        });

        // Add visual feedback for selection
        select.addEventListener('change', function () {
            this.classList.toggle('has-selection', !!this.value);
        });
    }

    // Automatically load and display selected products on page load from URL
    for (let i = 1; i <= 3; i++) {
        const select = document.getElementById(`compareSelect${i}`);
        if (select && select.value) {
            select.classList.add('has-selection');
            updateComparison(i, select.value, false); // Don't update URL on initial load
        } else {
            showPlaceholder(i);
        }
    }

    // Add event listener for the new "View Details" button
    const comparisonContainer = document.getElementById('comparisonContainer');
    if (comparisonContainer) {
        comparisonContainer.addEventListener('click', function(e) {
            const detailsButton = e.target.closest('.compare-details-btn');
            if (!detailsButton) return;

            e.preventDefault();
            const productId = detailsButton.dataset.productId;
            const product = productsById[productId];

            if (product && typeof populateAndOpenDetailsModal === 'function' && typeof openModal === 'function') {
                const detailsModal = document.getElementById('detailsModal');
                if (detailsModal) {
                    populateAndOpenDetailsModal(product);
                    openModal(detailsModal);
                } else {
                    console.error('Details modal not found.');
                }
            }
        });
    }
    // --- CORE FUNCTIONS ---

    /**
     * Main function to update the comparison view when a product is selected.
     * @param {number} position - The column (1, 2, or 3).
     * @param {string} productId - The ID of the selected product.
     * @param {boolean} shouldUpdateUrl - Whether to update the browser URL.
     */
    function updateComparison(position, productId, shouldUpdateUrl = true) {
        if (!productId) {
            selectedProducts.delete(position);
            showPlaceholder(position);
            updateAllCards();
            if (shouldUpdateUrl) updateURL();
            return;
        }

        // Check for duplicate selections across other columns
        for (const [pos, product] of selectedProducts.entries()) {
            if (pos !== position && product.product_id === productId) {
                showNotification('This product is already selected in another column.', 'error');
                const selectEl = document.getElementById(`compareSelect${position}`);
                if (selectEl) {
                    selectEl.value = ''; // Reset the dropdown
                    selectEl.classList.remove('has-selection');
                    shakeElement(selectEl);
                }
                return;
            }
        }

        showLoading(position);

        const product = productsById[productId];

        if (product) {
            selectedProducts.set(position, product);
            updateAllCards();
            if (shouldUpdateUrl) updateURL();
            showNotification(`Product ${position} loaded successfully.`, 'success');
        } else {
            console.error('Error fetching product: ID not found in preloaded data', productId);
            selectedProducts.delete(position);
            showPlaceholder(position);
            showNotification('Failed to load product. Please try again.', 'error');
        }
    }

    /**
     * Rerenders all cards, highlights, and the calculator.
     */
    function updateAllCards() {
        // First, render all selected product cards
        for (let i = 1; i <= 3; i++) {
            const product = selectedProducts.get(i);
            if (product) {
                showProductCard(i, product);
            } else {
                showPlaceholder(i);
            }
        }
        // Then, apply highlights and update calculator based on the rendered cards
        highlightBestSpecs();
        updatePriceCalculator();
    }

    /**
     * Renders a product card in the specified position.
     * @param {number} position - The column (1, 2, or 3).
     * @param {object} product - The product data object.
     */
    function showProductCard(position, product) {
        const placeholder = document.getElementById(`placeholder${position}`);
        if (!placeholder) return;

        const hasAnyStorage = Array.from(selectedProducts.values()).some(p => p && p.storage && p.storage.trim().toLowerCase() !== 'not available');
        const price = product.selling_price ?? 0;
        const storageValue = (product.storage && product.storage.trim().toLowerCase() !== 'not available') ? product.storage : '';

        const images = Array.from({ length: 8 }, (_, i) => product[`image${i + 1}`]).filter(img => img && String(img).trim() !== '' && String(img).trim().toLowerCase() !== 'null');
        const imagePath = images.length > 0 ? images[0] : 'images/products/NO_IMAGE_AVAILABLE.jpg';

        let colorSwatches = '';
        if (images.length > 1) {
            colorSwatches = `
                <div class="color-swatches" role="group" aria-label="Product color options">
                    ${images.map((img, index) => `
                        <button class="color-swatch ${index === 0 ? 'active' : ''}" 
                                onclick="changeProductImage(${position}, ${index}, JSON.parse(this.dataset.images))"
                                data-images='${escapeHtml(JSON.stringify(images))}'
                                aria-label="Select color option ${index + 1}">
                            <img src="${escapeHtml(img)}" alt="Color ${index + 1}" onerror="this.src='images/products/NO_IMAGE_AVAILABLE.jpg'">
                        </button>
                    `).join('')}
                </div>`;
        }

        let featureHighlights = '';
        if (product.stock_quantity > 0) {
            featureHighlights = '<div class="feature-highlight"><i class="fas fa-check-circle"></i> In Stock</div>';
        }

        placeholder.innerHTML = `
            <div class="product-compare-card">
                <img src="${escapeHtml(imagePath)}" alt="${escapeHtml(product.product)}" class="product-compare-img" onerror="this.src='images/products/NO_IMAGE_AVAILABLE.jpg'">
                ${colorSwatches}
                <div class="compare-detail" data-spec="selling_price" data-value="${price}">
                    <span class="compare-price">₱${parseFloat(price).toLocaleString()}</span>
                </div>
                <h3 class="compare-heading">${escapeHtml(safe(product.product))} ${escapeHtml(safe(product.brand))}</h3>
                ${featureHighlights}
                <div class="compare-details">
                    <div class="compare-detail" data-spec="model"><span class="compare-detail-label">Type</span><span class="compare-detail-value">${escapeHtml(safe(product.model))}</span></div>
                    <div class="compare-detail" data-spec="brand"><span class="compare-detail-label">Brand</span><span class="compare-detail-value">${escapeHtml(safe(product.brand))}</span></div>
                    ${hasAnyStorage ? `<div class="compare-detail" data-spec="storage" data-value="${storageValue}"><span class="compare-detail-label">Storage</span><span class="compare-detail-value">${escapeHtml(safe(storageValue))}</span></div>` : ''}
                </div>
            </div>`;
    }

    /**
     * Displays a placeholder card for a given position.
     * @param {number} position - The column (1, 2, or 3).
     */
    function showPlaceholder(position) {
        const placeholder = document.getElementById(`placeholder${position}`);
        if (!placeholder) return;

        placeholder.className = 'placeholder-card'; // Reset classes
        placeholder.innerHTML = `
            <i class="fas fa-plus placeholder-icon"></i>
            <p class="placeholder-text">Select Product ${position}</p>
            <p class="placeholder-text" style="font-size: 0.9rem; opacity: 0.7;">Click to choose a product</p>`;
        placeholder.onclick = () => focusSelect(position);
        placeholder.setAttribute('role', 'button');
        placeholder.setAttribute('tabindex', '0');
        placeholder.setAttribute('aria-label', `Click to select Product ${position}`);
    }

    /**
     * Displays a loading spinner in a card position.
     * @param {number} position - The column (1, 2, or 3).
     */
    function showLoading(position) {
        const placeholder = document.getElementById(`placeholder${position}`);
        if (!placeholder) return;
        placeholder.className = 'placeholder-card'; // Ensure it has placeholder styles
        placeholder.innerHTML = '<div class="loading"></div><p class="placeholder-text">Loading...</p>';
    }

    /**
     * Updates the browser's URL with the current selection of product IDs.
     */
    function updateURL() {
        const ids = [
            document.getElementById('compareSelect1').value,
            document.getElementById('compareSelect2').value,
            document.getElementById('compareSelect3').value
        ].filter(Boolean).join(',');

        const newUrl = `${window.location.pathname}?ids=${ids}`;
        history.pushState({ ids: ids }, '', newUrl);
    }

    /**
     * Highlights the best specifications among the compared products.
     */
    function highlightBestSpecs() {
        const container = document.getElementById('comparisonContainer');
        container.querySelectorAll('.spec-best').forEach(el => el.classList.remove('spec-best'));

        const products = Array.from(selectedProducts.values());
        if (products.length < 2) return;

        const specsToCompare = [
            { name: 'selling_price', higherIsBetter: false, parser: parseFloat },
            { name: 'storage', higherIsBetter: true, parser: parseStorage }
        ];

        specsToCompare.forEach(spec => {
            let bestValue = spec.higherIsBetter ? -1 : Infinity;
            let bestPositions = [];

            for (const [position, product] of selectedProducts.entries()) {
                const rawValue = product[spec.name] || (spec.higherIsBetter ? '0' : 'Infinity');
                const value = spec.parser(rawValue);

                if (spec.higherIsBetter) {
                    if (value > bestValue) {
                        bestValue = value;
                        bestPositions = [position];
                    } else if (value === bestValue && bestValue > 0) {
                        bestPositions.push(position);
                    }
                } else {
                    if (value < bestValue) {
                        bestValue = value;
                        bestPositions = [position];
                    } else if (value === bestValue) {
                        bestPositions.push(position);
                    }
                }
            }

            // Apply highlight class if there's a clear winner or a tie for the best
            if (bestPositions.length > 0 && bestPositions.length < selectedProducts.size) {
                bestPositions.forEach(pos => {
                    const el = container.querySelector(`#placeholder${pos} [data-spec="${spec.name}"]`);
                    if (el) el.classList.add('spec-best');
                });
            }
        });
    }

    /**
     * Updates the price calculator section with differences.
     */
    function updatePriceCalculator() {
        const products = Array.from(selectedProducts.values());
        const calculator = document.getElementById('priceCalculator');
        const differencesContainer = document.getElementById('priceDifferences');
        const summaryContainer = document.getElementById('calculatorSummary');

        if (products.length < 2) {
            calculator.classList.remove('show');
            return;
        }

        calculator.classList.add('show');
        differencesContainer.innerHTML = '';
        summaryContainer.innerHTML = '';

        const prices = products.map(p => parseFloat(p.selling_price || 0));
        const productNames = products.map(p => `${p.product} ${p.brand} ${p.model}`);
        let differencesHTML = '';
        let bestValueIndex = prices.indexOf(Math.min(...prices));

        for (let i = 0; i < products.length; i++) {
            for (let j = i + 1; j < products.length; j++) {
                const diff = prices[j] - prices[i];
                const absDiff = Math.abs(diff);
                const diffClass = diff > 0 ? 'diff-positive' : diff < 0 ? 'diff-negative' : 'diff-neutral';
                const diffIcon = diff > 0 ? 'fa-arrow-up' : diff < 0 ? 'fa-arrow-down' : 'fa-minus';
                const diffText = diff > 0 ? 'More expensive' : diff < 0 ? 'Less expensive' : 'Same price';

                differencesHTML += `
                    <div class="price-diff-item">
                        <div class="diff-label">${productNames[i]} vs ${productNames[j]}</div>
                        <div class="diff-value ${diffClass}">
                            <i class="fas ${diffIcon}"></i> ₱${absDiff.toLocaleString()}
                        </div>
                        <div class="diff-label">${diffText}</div>
                    </div>`;
            }
        }
        differencesContainer.innerHTML = differencesHTML;

        const avgPrice = prices.reduce((a, b) => a + b, 0) / products.length;
        const priceRange = Math.max(...prices) - Math.min(...prices);

        summaryContainer.innerHTML = `
            <div class="summary-text">
                <strong>Comparison Summary:</strong><br>
                • ${products.length} products compared<br>
                • Price range: ₱${priceRange.toLocaleString()}<br>
                • Average price: ₱${avgPrice.toLocaleString()}<br>
                • Best value: ${productNames[bestValueIndex]}
            </div>`;
        summaryContainer.className = 'calculator-summary best-value';
    }

    // --- UTILITY & HELPER FUNCTIONS ---

    function parseStorage(storageStr) {
        const str = String(storageStr || '').toUpperCase();
        const value = parseFloat(str);
        if (str.includes('TB')) return value * 1024;
        if (str.includes('GB')) return value;
        return 0;
    }

    function safe(v) { return v ?? '-'; }

    function escapeHtml(text) {
        const map = { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' };
        return String(text).replace(/[&<>"']/g, m => map[m]);
    }

    function showNotification(message, type = 'success') {
        const container = document.getElementById('notificationContainer');
        if (!container) return;
        const notification = document.createElement('div');
        notification.className = `notification ${type}`;
        notification.innerHTML = `<i class="fas fa-${type === 'success' ? 'check-circle' : 'exclamation-circle'}"></i><span>${message}</span>`;
        container.appendChild(notification);
        setTimeout(() => notification.classList.add('show'), 100);
        setTimeout(() => {
            notification.classList.remove('show');
            setTimeout(() => notification.remove(), 300);
        }, 3000);
    }

    function shakeElement(element) {
        element.classList.add('shake');
        setTimeout(() => element.classList.remove('shake'), 500);
    }

    // --- GLOBAL FUNCTIONS (for inline HTML onclicks) ---

    window.clearCompareSelection = function (position) {
        const select = document.getElementById(`compareSelect${position}`);
        if (select) {
            select.value = '';
            select.dispatchEvent(new Event('change'));
        }
    };

    window.clearAllCompareSelections = function () {
        for (let i = 1; i <= 3; i++) {
            const select = document.getElementById(`compareSelect${i}`);
            if (select) select.value = '';
        }
        // Trigger change on the first one to update the UI
        document.getElementById('compareSelect1').dispatchEvent(new Event('change'));
        // Manually clear the other placeholders if they weren't cleared by the chain reaction
        showPlaceholder(2);
        showPlaceholder(3);
        selectedProducts.clear();
        updateAllCards();
        showNotification('All products cleared.', 'success');
    };

    window.focusSelect = function (position) {
        const select = document.getElementById(`compareSelect${position}`);
        if (select) select.focus();
    };

    window.changeProductImage = function (position, imageIndex, images) {
        const placeholder = document.getElementById(`placeholder${position}`);
        if (!placeholder) return;
        const mainImage = placeholder.querySelector('.product-compare-img');
        const swatches = placeholder.querySelectorAll('.color-swatch');

        if (mainImage && images[imageIndex]) {
            mainImage.style.opacity = '0';
            setTimeout(() => {
                mainImage.src = images[imageIndex];
                mainImage.style.opacity = '1';
            }, 150);
        }

        swatches.forEach((swatch, index) => {
            swatch.classList.toggle('active', index === imageIndex);
        });
    };

    // Keyboard navigation for accessibility
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Enter' || e.key === ' ') {
            const activeElement = document.activeElement;
            if (activeElement && activeElement.classList.contains('placeholder-card')) {
                e.preventDefault();
                const position = activeElement.id.replace('placeholder', '');
                focusSelect(position);
            }
        }
    });
});