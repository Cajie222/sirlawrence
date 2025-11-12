/**
 * Reusable Modal Handler for Archive and Sale confirmations.
 * This utility centralizes the logic for modals used across different admin pages.
 */
class ModalHandler {
    constructor() {
        // --- State ---
        this.currentArchiveProductId = null;
        this.pendingSale = null;
        this.modalsInitialized = false;

        // --- DOM Elements ---
        this.archiveModal = document.getElementById('archiveModal');
        this.confirmArchiveBtn = document.getElementById('confirmArchive');
        this.cancelArchiveBtn = document.getElementById('cancelArchive');

        this.saleConfirmModal = document.getElementById('saleConfirmModal');
        this.confirmSaleBtn = document.getElementById('confirmSaleConfirm');
        this.cancelSaleBtn = document.getElementById('cancelSaleConfirm');
        
        this.saleSuccessModal = document.getElementById('saleSuccessModal');
        this.closeSaleSuccessBtn = document.getElementById('closeSaleSuccessModal');
        
        this.saleErrorModal = document.getElementById('saleErrorModal');
        this.closeSaleErrorBtn = document.getElementById('closeSaleErrorModal');
        this.saleErrorMessage = document.getElementById('saleErrorMessage');

        this._initializeModalEventListeners();
    }

    /**
     * Initializes event listeners for modal buttons that only need to be set up once per page load.
     * @private
     */
    _initializeModalEventListeners() {
        if (this.modalsInitialized) return;

        // --- Archive Modal Logic ---
        if (this.cancelArchiveBtn) this.cancelArchiveBtn.addEventListener('click', () => this.closeArchiveModal());
        if (this.confirmArchiveBtn) this.confirmArchiveBtn.addEventListener('click', () => this._handleConfirmArchive());

        // --- Sale Modal Logic ---
        if (this.cancelSaleBtn) this.cancelSaleBtn.addEventListener('click', () => this.closeSaleConfirmModal());
        if (this.confirmSaleBtn) this.confirmSaleBtn.addEventListener('click', () => this._handleConfirmSale());
        if (this.closeSaleSuccessBtn) this.closeSaleSuccessBtn.addEventListener('click', () => this.saleSuccessModal.classList.add('hidden'));
        if (this.closeSaleErrorBtn) this.closeSaleErrorBtn.addEventListener('click', () => this.saleErrorModal.classList.add('hidden'));

        this.modalsInitialized = true;
    }

    /**
     * Attaches event listeners to dynamically loaded product card buttons.
     * This function should be called every time new product cards are added to the DOM.
     */
    attachEventListenersToCards() {
        // --- Archive Buttons on Cards ---
        document.querySelectorAll('.trash-can-button').forEach(button => {
            // Clone and replace to remove old listeners before adding new ones
            const newButton = button.cloneNode(true);
            button.parentNode.replaceChild(newButton, button);
            newButton.addEventListener('click', (e) => {
                const productId = e.currentTarget.dataset.productId;
                this.openArchiveModal(productId);
            });
        });

        // --- Sale Buttons on Cards ---
        document.querySelectorAll('.sold-button').forEach(button => {
            const newButton = button.cloneNode(true);
            button.parentNode.replaceChild(newButton, button);
            newButton.addEventListener('click', (e) => {
                const productId = e.currentTarget.dataset.productId;
                const productCard = e.currentTarget.closest('.product-card');
                const input = productCard.querySelector('.sold-quantity-input');
                const quantity = parseInt(input.value, 10);

                if (isNaN(quantity) || quantity <= 0) {
                    alert('Please enter a valid quantity.');
                    return;
                }
                this.pendingSale = { productId, quantity };
                this.saleConfirmModal.classList.remove('hidden');
            });
        });
    }

    // --- Archive Methods ---
    openArchiveModal(productId) {
        this.currentArchiveProductId = productId;
        this.archiveModal.classList.remove('hidden');
    }

    closeArchiveModal() {
        this.currentArchiveProductId = null;
        this.archiveModal.classList.add('hidden');
    }

    _handleConfirmArchive() {
        if (!this.currentArchiveProductId) return;

        fetch('archive_products.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ product_id: this.currentArchiveProductId })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                const cardToRemove = document.querySelector(`.product-card[data-product-id="${this.currentArchiveProductId}"]`);
                if (cardToRemove) {
                    cardToRemove.style.transition = 'opacity 0.5s ease';
                    cardToRemove.style.opacity = '0';
                    setTimeout(() => cardToRemove.remove(), 500);
                }
                this._showToast(data.message, 'success');
            } else {
                alert(data.message);
            }
            this.closeArchiveModal();
        })
        .catch(error => {
            console.error('Error:', error);
            alert('An error occurred while archiving the product.');
            this.closeArchiveModal();
        });
    }

    // --- Sale Methods ---
    closeSaleConfirmModal() {
        this.pendingSale = null;
        this.saleConfirmModal.classList.add('hidden');
    }

    _showSaleErrorModal(message) {
        if (this.saleErrorMessage) this.saleErrorMessage.textContent = message;
        if (this.saleErrorModal) this.saleErrorModal.classList.remove('hidden');
    }

    _handleConfirmSale() {
        if (!this.pendingSale) return;
        const { productId, quantity } = this.pendingSale;
        this.closeSaleConfirmModal();

        fetch('sell_product.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ product_id: productId, quantity: quantity })
        })
        .then(response => response.json().catch(() => response.text().then(text => { throw new Error(text) })))
        .then(data => {
            if (data.success) {
                this.saleSuccessModal.classList.remove('hidden');
                this.closeSaleSuccessBtn.onclick = () => {
                    this.saleSuccessModal.classList.add('hidden');
                    location.reload(); // Reload to reflect stock changes
                };
            } else {
                this._showSaleErrorModal(data.message || 'An unknown error occurred.');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            this._showSaleErrorModal(error.message || 'An error occurred while processing the sale.');
        });
    }

    // --- Utility Methods ---
    _showToast(message, type = 'success') {
        const toast = document.createElement('div');
        toast.textContent = message;
        toast.style.position = 'fixed';
        toast.style.top = '20px';
        toast.style.right = '20px';
        toast.style.backgroundColor = type === 'success' ? '#4caf50' : '#f44336';
        toast.style.color = 'white';
        toast.style.padding = '10px 20px';
        toast.style.borderRadius = '5px';
        toast.style.boxShadow = '0 2px 6px rgba(0,0,0,0.3)';
        toast.style.zIndex = '1001';
        toast.style.transition = 'opacity 0.5s ease';
        document.body.appendChild(toast);

        setTimeout(() => {
            toast.style.opacity = '0';
            setTimeout(() => toast.remove(), 500);
        }, 2500);
    }
}

// Initialize the handler once the DOM is loaded
document.addEventListener('DOMContentLoaded', () => {
    window.modalHandler = new ModalHandler();
    window.modalHandler.attachEventListenersToCards();
});

/**
 * Public function to be called after AJAX content updates.
 */
function reinitializeModalEventListeners() {
    if (window.modalHandler) {
        window.modalHandler.attachEventListenersToCards();
    }
}