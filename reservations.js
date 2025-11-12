document.addEventListener('DOMContentLoaded', function () {
  const reservationManager = {
    // --- CONFIGURATION ---
    // --- STATE ---
    state: {
      currentStep: 1,
      selectedProductIds: new Set(),
      productsData: {}, // To store product data fetched from DOM
      paymentRequired: false,
      minPayment: 0,
      maxPayment: 0,
      totalProductValue: 0,
      formCache: {}, // Cache for personal details form
    },
    MAX_SELECTION: 5,
    ANIMATION_DURATION: 500, // Duration for fade-out animations in ms

    // --- DOM ELEMENTS CACHE ---
    elements: {},

    // --- INITIALIZATION ---
    init() {
      this.cacheElements();
      this.initStepLogic();
      this.initProductSelector();
      this.initFormValidation();
      this.initModals();
      this.loadInitialProducts();
      this.updateSelectionCounter(); // Initial call
      this.updatePaymentFields(); // Initial call
      this.checkFormValidity(); // Initial check for submit button state
    },

    cacheElements() {
      this.elements = {
        reservationForm: document.getElementById('reservationForm'),
        productSelector: document.querySelector('.product-selector'),
        confirmationList: document.getElementById('confirmationList'),
        selectedCount: document.getElementById('selectedCount'),
        selectionStatus: document.getElementById('selectionStatus'),
        selectionCounter: document.getElementById('selectionCounter'),
        downPaymentInput: document.getElementById('down_payment'),
        balanceInput: document.getElementById('balance'),
        paymentMessage: document.getElementById('paymentMessage'),
        balanceMessage: document.getElementById('balanceMessage'),
        proofField: document.getElementById('proof_of_payment')?.closest('.form-group'),
        submitBtn: document.getElementById('submitBtn'),
        errorList: document.getElementById('errorList'),
        countdownTimer: document.getElementById('countdownTimer'),
        countdownProgressBar: document.getElementById('countdownProgressBar'),
        imagePreviewContainer: document.getElementById('imagePreview'),
        imagePreview: document.getElementById('preview'),
        proofOfPaymentInput: document.getElementById('proof_of_payment'),
        // Modals
        successModal: document.getElementById('successModal'),
        termsModal: document.getElementById('termsModal'),
        // Buttons
        removeImageBtn: document.getElementById('removeImageBtn'), // Assuming you add an ID to this button
      };
    },

    // --- STEP NAVIGATION ---
    initStepLogic() {
      document.querySelectorAll('.next-btn').forEach(btn => btn.addEventListener('click', () => this.nextStep()));
      document.querySelectorAll('.prev-btn').forEach(btn => btn.addEventListener('click', () => this.prevStep()));
      this.elements.reservationForm.addEventListener('submit', (e) => this.handleSubmit(e));
    },

    showStep(stepNumber) {
      this.state.currentStep = stepNumber;
      document.querySelectorAll('.form-step').forEach(step => step.classList.remove('active'));
      document.getElementById(`step${stepNumber}`)?.classList.add('active');

      document.querySelectorAll('.step-indicator .step').forEach(indicator => indicator.classList.remove('active'));
      document.getElementById(`step${stepNumber}-indicator`)?.classList.add('active');

      window.scrollTo({ top: 0, behavior: 'smooth' });
    },

    nextStep() {
      if (this.state.currentStep === 1) {
        if (this.state.selectedProductIds.size === 0) {
          this.showModal('noProductSelectedModal');
          return;
        }
        this.restoreForm(); // Restore form data when moving to step 3
        this.populateConfirmationList();
        this.showStep(3);
      } 
    },

    prevStep() {
      if (this.state.currentStep === 3) {
        this.cacheForm(); // Cache form data before leaving step 3
      }
      // Since the flow is now Step 1 -> Step 3, "previous" always means going back to Step 1.
      if (this.state.currentStep === 3) {
        this.showStep(1);
      }
    },

    // --- PRODUCT SELECTION ---
    initProductSelector() {
      if (!this.elements.productSelector) return;

      // Event delegation for product cards
      this.elements.productSelector.addEventListener('click', (e) => {
        const card = e.target.closest('.product-card');
        if (card && !card.classList.contains('unavailable')) {
          const checkbox = card.querySelector('.product-checkbox');
          if (checkbox) {
            if (!checkbox.checked && this.state.selectedProductIds.size >= this.MAX_SELECTION) {
              this.showModal('selectionLimitModal');
              return;
            }
            checkbox.checked = !checkbox.checked;
            this.toggleProductSelection(checkbox.value, checkbox.checked);
          }
        }
      });

      // Event delegation for category toggles
      this.elements.productSelector.addEventListener('click', (e) => {
        const heading = e.target.closest('.category-heading');
        if (heading) {
          this.toggleCategory(heading.dataset.target);
        }
      });

      // Auto-open first category
      const firstHeading = document.querySelector('.category-heading');
      if (firstHeading) {
        this.toggleCategory(firstHeading.dataset.target);
        firstHeading.classList.add('active');
      }
    },

    loadInitialProducts() {
      document.querySelectorAll('.product-card').forEach(card => {
        const productId = card.dataset.productId;
        if (productId) {
          this.state.productsData[productId] = {
            id: productId,
            name: card.querySelector('h4')?.textContent.trim() || 'Unknown Product',
            brand: card.dataset.brand || '',
            model: card.dataset.model || '',
            image: card.querySelector('img')?.src || 'images/default.png',
            price: parseFloat(card.querySelector('.product-checkbox')?.dataset.sellingPrice || 0),
          };

          // Pre-select items from URL
          const checkbox = card.querySelector('.product-checkbox');
          if (checkbox && checkbox.checked) {
            this.state.selectedProductIds.add(productId);
            card.classList.add('selected');
          }
        }
      });
    },

    toggleCategory(categoryId) {
      document.querySelectorAll('.category-heading').forEach(btn => btn.classList.remove('active'));
      document.querySelectorAll('.category-products').forEach(sec => sec.style.display = 'none');

      const button = document.querySelector(`[data-target="${categoryId}"]`);
      const section = document.getElementById(categoryId);

      if (button && section) { // The section is the .category-products div
        button.classList.add('active');
        section.style.display = 'block';
      }
    },

    toggleProductSelection(productId, isSelected) {
      const card = document.querySelector(`.product-card[data-product-id="${productId}"]`);
      if (!card) return;

      if (isSelected) {
        this.state.selectedProductIds.add(productId);
        card.classList.add('selected');
      } else {
        this.state.selectedProductIds.delete(productId);
        card.classList.remove('selected');
      }
      this.updateSelectionCounter();
      this.updatePaymentFields();
      this.checkFormValidity();
    },

    updateSelectionCounter() {
      const count = this.state.selectedProductIds.size;
      this.elements.selectedCount.textContent = count;
      const statusEl = this.elements.selectionStatus;
      const counterEl = this.elements.selectionCounter;

      if (count === 0) {
        statusEl.textContent = 'No products selected';
        counterEl.style.background = 'linear-gradient(135deg, #007dd1, #005fa3)';
      } else if (count === this.MAX_SELECTION) {
        statusEl.textContent = `Maximum reached (${this.MAX_SELECTION} products)`;
        counterEl.style.background = 'linear-gradient(135deg, #ffc107, #fd7e14)';
      } else {
        statusEl.textContent = `${count} product${count !== 1 ? 's' : ''} selected`;
        counterEl.style.background = 'linear-gradient(135deg, #28a745, #20c997)';
      }
    },

    populateConfirmationList() {
      const listContainer = document.getElementById('confirmationList');
      listContainer.innerHTML = '';

      if (this.state.selectedProductIds.size === 0) {
        listContainer.innerHTML = '<p>No products selected. Please go back and select at least one product.</p>';
        return;
      }

      const ul = document.createElement('ul');
      this.state.selectedProductIds.forEach(id => {
        const product = this.state.productsData[id];
        if (product) {
          const li = document.createElement('li');
          li.dataset.productId = product.id;
          li.innerHTML = `
            <img src="${product.image}" alt="${this.escapeHtml(product.name)}">
            <div class="flex-grow" style="font-size: 1.1rem;">
              <div style='font-weight: 700; font-size: 1.25rem;'>${this.escapeHtml(product.name)}</div>
              <div style='font-size: 1rem; color: #555; margin-top: 4px;'>Brand: ${this.escapeHtml(product.brand)}</div>
              <div style='font-size: 1rem; color: #555;'>Model: ${this.escapeHtml(product.model)}</div>
              <div style='color: #007dd1; font-weight: bold; font-size: 1.2rem; margin-top: 8px;'>₱${product.price.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}</div>
            </div>
            <div class="ml-4">
                <button type="button" class="remove-item-btn" onclick="reservationManager.removeFromConfirmation('${product.id}')" title="Remove ${this.escapeHtml(product.name)}">
                    <i class="fas fa-times"></i>
                </button>
            </div>
          `;
          ul.appendChild(li);
        }
      });
      listContainer.appendChild(ul);
    },

    /**
     * Removes a product from the confirmation list and updates the state.
     * @param {string} productId - The ID of the product to remove.
     */
    removeFromConfirmation(productId) {
      // Find the list item to animate
      const listItem = document.querySelector(`#confirmationList li[data-product-id='${productId}']`);

      if (listItem) {
        // Add the fade-out class to trigger the animation
        listItem.classList.add('fade-out');

        // After the animation, update the state and remove the element from the DOM
        setTimeout(() => {
          // Uncheck the corresponding checkbox in the main product list
          const checkbox = document.querySelector(`.product-checkbox[value="${productId}"]`);
          if (checkbox) {
            checkbox.checked = false;
          }
          this.toggleProductSelection(productId, false); // This updates the counter, payment fields, and product ID list
          listItem.remove(); // Physically remove the element from the DOM
        }, this.ANIMATION_DURATION); // Match the animation duration
      }
    },

    /**
     * Caches the current values from the personal details form into the state.
     */
    cacheForm() {
      const form = this.elements.reservationForm;
      if (!form) { return; }
      this.state.formCache = {
        name: form.name.value,
        contact_number: form.contact_number.value,
        address: form.address.value,
        email: form.email.value,
        down_payment: form.down_payment.value,
        user_agreement: form.user_agreement.checked,
      };
    },

    /**
     * Restores cached values back into the personal details form.
     */
    restoreForm() {
      const form = this.elements.reservationForm;
      if (!form || Object.keys(this.state.formCache).length === 0) { return; }

      form.name.value = this.state.formCache.name || '';
      form.contact_number.value = this.state.formCache.contact_number || '';
      form.address.value = this.state.formCache.address || '';
      form.email.value = this.state.formCache.email || '';
      form.down_payment.value = this.state.formCache.down_payment || '';
      form.user_agreement.checked = this.state.formCache.user_agreement || false;
    },

    // --- FORM VALIDATION & SUBMISSION ---
    initFormValidation() {
      const form = this.elements.reservationForm;
      form.addEventListener('input', () => {
        this.checkFormValidity();
        this.clearFieldErrors();
      });
      this.elements.downPaymentInput.addEventListener('input', () => this.updatePaymentFields());
    },

    updatePaymentFields() {
      let totalValue = 0;
      let itemsAbove1000 = 0;
      this.state.selectedProductIds.forEach(id => {
        const product = this.state.productsData[id];
        if (product) {
          const price = product.price;
          totalValue += price;
          if (price > 1000) itemsAbove1000++;
        }
      });

      this.state.totalProductValue = totalValue;
      this.state.minPayment = itemsAbove1000 * 500;
      this.state.maxPayment = itemsAbove1000 * 1000;
      this.state.paymentRequired = itemsAbove1000 > 0;

      const downPaymentInput = this.elements.downPaymentInput;
      const balanceInput = this.elements.balanceInput;
      const paymentMessage = this.elements.paymentMessage;
      const balanceMessage = this.elements.balanceMessage;
      const proofField = this.elements.proofField;

      downPaymentInput.min = this.state.minPayment;
      downPaymentInput.max = this.state.maxPayment;

      if (this.state.paymentRequired) {
        paymentMessage.textContent = `Fee required: ₱${this.state.minPayment.toLocaleString('en-US')} - ₱${this.state.maxPayment.toLocaleString('en-US')} for ${itemsAbove1000} item(s).`;
        downPaymentInput.required = true;
        if (proofField) proofField.style.display = '';
      } else {
        paymentMessage.textContent = 'No reservation fee required for selected products.';
        downPaymentInput.required = false;
        downPaymentInput.value = '';
        proofField.style.display = 'none';
      }

      const downPayment = parseFloat(downPaymentInput.value) || 0;
      const balance = totalValue - downPayment;
      balanceInput.value = balance >= 0 ? balance.toFixed(2) : '0.00';

      if (balance > 0) {
        balanceMessage.textContent = `Remaining balance: ₱${balance.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`;
        balanceMessage.className = 'balance-message positive';
      } else {
        balanceMessage.textContent = '';
      }
      this.checkFormValidity();
    },

    checkFormValidity() {
      const form = this.elements.reservationForm;
      const submitBtn = this.elements.submitBtn;
      if (!form || !submitBtn) return;

      const errors = this.validateForm(false); // Pass false to just check validity
      submitBtn.disabled = Object.keys(errors).length > 0;
      submitBtn.title = submitBtn.disabled ? 'Please complete all required fields and agree to the terms.' : 'Submit your reservation';
    },

    validateForm(showErrors = false) {
      const form = this.elements.reservationForm;
      const errors = {};

      if (this.state.selectedProductIds.size === 0) errors.products = 'Please select at least one product.';
      if (!form.name.value.trim() || !/^[A-Za-z\s]{2,100}$/.test(form.name.value)) errors.name = 'A valid Full Name is required.';
      if (!/^[0-9]{11}$/.test(form.contact_number.value)) errors.contact_number = 'A valid 11-digit Contact Number is required.';
      if (form.address.value.trim().length < 10) errors.address = 'A complete address (min. 10 characters) is required.';
      if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(form.email.value)) errors.email = 'A valid Email Address is required.';
      if (!form.user_agreement.checked) errors.user_agreement = 'You must agree to the Terms and Conditions.';

      if (this.state.paymentRequired) {
        const downPayment = parseFloat(form.down_payment.value) || 0;
        if (downPayment < this.state.minPayment) errors.down_payment = `Reservation fee must be at least ₱${this.state.minPayment.toLocaleString('en-US')}.`;
        if (downPayment > this.state.maxPayment) errors.down_payment = `Reservation fee cannot exceed ₱${this.state.maxPayment.toLocaleString('en-US')}.`;
        if (form.proof_of_payment.files.length === 0) { errors.proof_of_payment = 'Proof of Payment is required.'; }
      }

      if (showErrors && Object.keys(errors).length > 0) {
        this.displayFieldErrors(errors);
        this.showFormValidationModal(Object.values(errors));
      }
      return errors;
    },

    displayFieldErrors(errors) {
      this.clearFieldErrors();
      let firstErrorField = null;

      for (const fieldId in errors) {
        const fieldEl = document.getElementById(fieldId);
        if (fieldEl) {
          fieldEl.classList.add('error');
          const errorMsgEl = fieldEl.closest('.form-group')?.querySelector('.error-message');
          if (errorMsgEl) {
            errorMsgEl.textContent = errors[fieldId];
            errorMsgEl.style.display = 'block';
          }
          if (!firstErrorField) firstErrorField = fieldEl;
        }
      }
      if (firstErrorField) firstErrorField.focus({ preventScroll: true });
    },

    clearFieldErrors() {
      document.querySelectorAll('.form-group .error').forEach(el => el.classList.remove('error'));
      document.querySelectorAll('.error-message').forEach(el => el.style.display = 'none');
    },

    async handleSubmit(e) {
      e.preventDefault();
      const form = e.target;
      const submitBtn = form.querySelector('.submit-btn');
      const originalBtnText = submitBtn.innerHTML;

      const errors = this.validateForm(true);
      if (Object.keys(errors).length > 0) return;

      submitBtn.disabled = true;
      submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Submitting...';

      const formData = new FormData(form);
      formData.set('product_ids', Array.from(this.state.selectedProductIds).join(','));
      // Ensure reservation_fee is sent correctly
      formData.set('reservation_fee', this.elements.downPaymentInput.value || '0');

      try {
        const response = await fetch('reservations.php', { method: 'POST', body: formData });
        const result = await response.json();

        if (result.success) {
          this.showModal('successModal'); // This now refers to the enhanced modal
          this.startSuccessRedirect(); // This function will control the new modal
        } else {
          if (result.show_modal === 'existing_reservation') {
            this.showModal('existingReservationModal');
          } else {
            this.showFormValidationModal([result.message || 'An unknown error occurred.']);
          }
        }
      } catch (error) {
        console.error('Submission error:', error);
        this.showFormValidationModal(['A network error occurred. Please try again.']);
      } finally {
        submitBtn.disabled = false;
        submitBtn.innerHTML = originalBtnText;
      }
    },

    // --- MODALS & UTILITIES ---
    initModals() {
      document.querySelectorAll('.modal').forEach(modal => {
        modal.addEventListener('click', (e) => {
          if (e.target.classList.contains('modal') || e.target.classList.contains('close') || e.target.closest('.modal-btn')) {
            if (modal.id !== 'successModal') { // Success modal handles its own closing
              this.hideModal(modal);
            }
          }
        });
      });
      document.getElementById('termsLink').addEventListener('click', (e) => {
        e.preventDefault();
        this.showModal(this.elements.termsModal);
      });

      // Attach event listeners for image preview/remove instead of inline onclick
      this.elements.proofOfPaymentInput?.addEventListener('change', (e) => this.previewImage(e.target));
      this.elements.removeImageBtn?.addEventListener('click', () => {
        this.removeImage();
      });
    },

    showModal(modalId) {
      const modal = document.getElementById(modalId);
      if (modal) {
        modal.style.display = 'flex';
        setTimeout(() => modal.classList.add('show'), 10);
      }
    },

    hideModal(modal) {
      if (modal) {
        modal.classList.remove('show');
        setTimeout(() => modal.style.display = 'none', this.ANIMATION_DURATION / 2);
      }
    },

    showFormValidationModal(errorMessages) {
      const list = this.elements.errorList;
      if (list) {
        list.innerHTML = errorMessages.map(err => `<li><i class="fas fa-exclamation-circle"></i> ${this.escapeHtml(err)}</li>`).join('');
        this.showModal('formValidationModal');
      }
    },

    startSuccessRedirect() {
      let countdown = 5;
      const timerEl = this.elements.countdownTimer;
      const progressEl = this.elements.countdownProgressBar;

      const interval = setInterval(() => {
        countdown--;
        if (timerEl) { timerEl.textContent = String(countdown); }
        if (progressEl) progressEl.style.width = `${((5 - countdown) / 5) * 100}%`;

        if (countdown <= 0) {
          clearInterval(interval);
          window.location.href = 'kiosk.php';
        }
      }, 1000);

      this.elements.successModal.querySelector('.close').onclick = () => {
        clearInterval(interval);
        window.location.href = 'kiosk.php';
      };
    },

    escapeHtml(text) {
      const div = document.createElement('div');
      div.textContent = text;
      return div.innerHTML;
    },

    previewImage(input) {
      const preview = this.elements.imagePreview;
      const imagePreviewContainer = this.elements.imagePreviewContainer;
      if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = e => {
          if(preview) preview.src = e.target.result;
          if(imagePreviewContainer) imagePreviewContainer.style.display = 'block';
        };
        reader.readAsDataURL(input.files[0]);
      }
    },

    removeImage() {
      if(this.elements.proofOfPaymentInput) this.elements.proofOfPaymentInput.value = '';
      if(this.elements.imagePreviewContainer) this.elements.imagePreviewContainer.style.display = 'none';
    },
  };

  // Expose necessary functions to global scope for inline `onclick` attributes if they must be kept.
  window.reservationManager = reservationManager; // Expose the whole manager for inline calls like `reservationManager.removeFromConfirmation(...)`
  window.showTermsModal = () => reservationManager.showModal('termsModal');

  // Start the application
  reservationManager.init();
});