<!-- Text Bubble -->
<div class="chat-bubble" id="chat-bubble">
  Chat with us!
  <div class="chat-bubble-arrow"></div>
</div>

<div id="chat-widget" class="chat-widget">
  <!-- Chat Toggle Button -->
  <div id="chat-toggle" class="chat-toggle">
    <i class="fas fa-comments"></i>
    <span class="chat-badge" id="chat-badge" style="display: none;">0</span>
    <div class="chat-pulse"></div>
  </div>
  
  <!-- Chat Window -->
  <div id="chat-window" class="chat-window" style="display: none;">
    <div class="chat-header">
      <div class="chat-header-content">
        <div class="chat-title">
          <div class="chat-avatar" style="background-color: #334155;">
            <i class="fas fa-headset"></i>
          </div>
          <span>Live Support</span>
        </div>
        <div class="chat-status">
          <span class="status-dot"></span>
          <span class="status-text">Online</span>
        </div>
      </div>
      <div class="chat-controls">
        <button id="refresh-chat-btn" class="refresh-btn" title="Start New Chat">
          <i class="fas fa-redo"></i>
        </button>
        <button id="chat-close" class="chat-close">
          <i class="fas fa-times"></i>
        </button>
      </div>
    </div>
    
    <div class="chat-messages" id="chat-messages">
      <div class="chat-welcome" id="chat-welcome">
        <div class="welcome-header">
          <div class="welcome-avatar" style="background-color: #3b82f6;">
            <img src="images/iCenter.png" alt="BISLIG iCENTER" class="welcome-logo">
          </div>
          <h3>Welcome to BISLIG iCENTER!</h3>
          <p>Our support team is here to help you 24/7</p>
        </div>
        
        <!-- Customer Info Form -->
        <div class="customer-info-form" id="customer-info-form">
          <div class="form-header">
            <h4>Let's get started</h4>
            <p>Please provide your information to begin chatting</p>
          </div>
          <div class="form-group">
            <label for="customer-name-input" class="sr-only">Your Name *</label>
            <input type="text" id="customer-name-input" placeholder="Enter your name" maxlength="50">
            <div class="input-icon">
              <i class="fas fa-user"></i>
            </div>
          </div>
          <div class="form-group">
            <label for="customer-email-input" class="sr-only">Email (Optional)</label>
            <input type="email" id="customer-email-input" placeholder="Enter your email" maxlength="100">
            <div class="input-icon">
              <i class="fas fa-envelope"></i>
            </div>
          </div>
          <div class="form-group">
            <label for="customer-info-input" class="sr-only">Additional Information</label>
            <textarea id="customer-info-input" placeholder="Tell us how we can help you..." maxlength="200"></textarea>
            <div class="input-icon">
              <i class="fas fa-comment"></i>
            </div>
          </div>
          <div class="form-group">
            <label for="chat-captcha-input" class="sr-only">CAPTCHA *</label>
            <div style="display: flex; align-items: center; justify-content: center; gap: 10px; margin-bottom: 10px;">
                <div id="chat-captcha-display" style="font-family: 'Courier New', monospace; font-size: 1.5rem; font-weight: bold; letter-spacing: 4px; user-select: none; color: #333; text-decoration: line-through; text-shadow: 1px 1px 2px rgba(0,0,0,0.2); background: #f0f0f0; padding: 5px 10px; border-radius: 8px;">
                    <?= $_SESSION['chat_captcha_answer'] ?>
                </div>
                <i id="refresh-chat-captcha-btn" class="fas fa-sync-alt" style="cursor: pointer; color: #6c757d; transition: all 0.3s;" title="Refresh CAPTCHA"></i>
            </div>
            <input type="text" id="chat-captcha-input" placeholder="Enter the characters you see" required autocomplete="off" style="text-align: center;">
            <div class="input-icon">
                <i class="fas fa-shield-alt"></i>
            </div>
          </div>
          <button id="start-chat-btn" class="start-chat-btn">
            <span class="btn-text">Start Chat</span>
            <span class="btn-icon">
              <i class="fas fa-paper-plane"></i>
            </span>
          </button>
        </div>
      </div>
    </div>
    
    <div class="chat-input-container">
      <div class="input-wrapper">
        <input type="text" id="chat-input" placeholder="Type your message..." maxlength="500">
        <div class="input-actions">
          <button id="chat-send" class="send-btn">
            <i class="fas fa-paper-plane"></i>
          </button>
        </div>
      </div>
      <div class="typing-indicator" id="typing-indicator" style="display: none;">
        <div class="typing-dots">
          <span></span>
          <span></span>
          <span></span>
        </div>
        <span class="typing-text">Admin is typing...</span>
      </div>
    </div>
  </div>
</div>

<!-- Chat Alert Modal -->
<div id="chat-alert-modal" style="position: fixed; top: 0; left: 0; right: 0; bottom: 0; background: rgba(0,0,0,0.5); display: none; align-items: center; justify-content: center; z-index: 10001; backdrop-filter: blur(2px);">
  <div id="chat-alert-modal-content" style="background: white; padding: 2rem; border-radius: 1rem; box-shadow: 0 10px 30px rgba(0,0,0,0.2); text-align: center; max-width: 360px; width: 90%; animation: modalFadeIn 0.3s ease-out;">
    <div id="chat-alert-icon" class="w-16 h-16 mx-auto mb-4 rounded-full flex items-center justify-center text-3xl">
      <!-- Icon will be set by JS -->
    </div>
    <h3 id="chat-alert-title" class="text-xl font-bold text-gray-800 mb-2"></h3>
    <p id="chat-alert-message" class="text-gray-600 mb-6"></p>
    <button id="chat-alert-close-btn" class="w-full bg-black text-white font-semibold py-2 px-4 rounded-lg hover:bg-gray-800 transition-all duration-300">
      OK
    </button>
  </div>
</div>
<style>
  @keyframes modalFadeIn {
    from {
      opacity: 0;
      transform: translateY(-20px) scale(0.95);
    }
    to {
      opacity: 1;
      transform: translateY(0) scale(1);
    }
  }
</style>

<style>
.chat-widget {
  position: fixed;
  bottom: 120px;
  right: 20px;
  z-index: 9999;
  font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
}

.chat-bubble {
  position: fixed;
  bottom: 132px; /* Vertically centered with the icon */
  right: 95px; /* To the left of the icon */
  background: linear-gradient(135deg, #1e293b 0%, #0f172a 100%);
  color: white;
  padding: 10px 16px;
  border-radius: 12px;
  font-size: 14px;
  font-weight: 600;
  box-shadow: 0 4px 20px rgba(0, 0, 0, 0.15);
  white-space: nowrap;
  opacity: 0;
  transform: translateX(10px) scale(0.95);
  animation: bubble-fade-in 0.5s cubic-bezier(0.4, 0, 0.2, 1) 1.5s forwards; /* Fade in after a delay */
  pointer-events: none;
  z-index: 9998;
  transition: opacity 0.3s ease, transform 0.3s ease;
}

.chat-bubble-arrow {
  position: absolute;
  top: 50%;
  right: -8px; /* Pointing towards the chat icon */
  transform: translateY(-50%);
  width: 0;
  height: 0;
  border-top: 8px solid transparent;
  border-bottom: 8px solid transparent;
  border-left: 8px solid #1e293b;
}

@keyframes bubble-fade-in {
  to {
    opacity: 1;
    transform: translateX(0) scale(1);
  }
}


.chat-toggle {
  width: 64px;
  height: 64px;
  background: linear-gradient(135deg, #3b82f6 0%, #2563eb 100%);
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  color: white;
  cursor: pointer;
  box-shadow: 0 8px 32px rgba(0, 0, 0, 0.3);
  transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
  position: relative;
  overflow: hidden;
  animation: wobble 5s ease-in-out infinite;
}

.chat-toggle::before {
  content: '';
  position: absolute;
  top: 0;
  left: 0;
  right: 0;
  bottom: 0;
  background: linear-gradient(135deg, rgba(255, 255, 255, 0.1) 0%, rgba(255, 255, 255, 0.05) 100%);
  border-radius: 50%;
  opacity: 0;
  transition: opacity 0.3s ease;
}

.chat-toggle:hover {
  transform: scale(1.1) translateY(-2px);
  box-shadow: 0 12px 40px rgba(0, 0, 0, 0.4);
}

.chat-toggle:hover::before {
  opacity: 1;
}

.chat-toggle i {
  font-size: 28px;
  transition: transform 0.3s ease;
}

.chat-toggle:hover i {
  transform: scale(1.1);
}

.chat-badge {
  position: absolute;
  top: -5px;
  right: -5px;
  background: linear-gradient(135deg, #ff4757 0%, #e63946 100%);
  color: white;
  border-radius: 50%;
  width: 22px;
  height: 22px;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 11px;
  font-weight: bold;
  border: 2px solid white;
  box-shadow: 0 2px 8px rgba(255, 71, 87, 0.3);
  animation: badgePulse 2s infinite;
}

@keyframes badgePulse {
  0%, 100% { transform: scale(1); }
  50% { transform: scale(1.1); }
}

.chat-pulse {
  position: absolute;
  top: 0;
  left: 0;
  right: 0;
  bottom: 0;
  border-radius: 50%;
  background: linear-gradient(135deg, rgba(255, 71, 87, 0.3) 0%, rgba(230, 57, 70, 0.1) 100%);
  animation: pulse 1.8s infinite;
  opacity: 0;
}

@keyframes pulse {
  0% {
    transform: scale(1);
    opacity: 0.7;
  }
  100% {
    transform: scale(1.8);
    opacity: 0;
  }
}

@keyframes wobble {
  0%, 10%, 100% { transform: rotate(0deg); }
  2% { transform: rotate(-8deg); }
  4% { transform: rotate(8deg); }
  6% { transform: rotate(-4deg); }
  8% { transform: rotate(4deg); }
}

.chat-toggle.is-open i {
  transform: rotate(180deg);
}

.chat-window {
  position: absolute;
  bottom: 0;
  right: 80px; /* Position to the left of the toggle icon (64px icon + 16px gap) */
  width: 420px;
  height: 600px;
  background: white;
  border-radius: 20px;
  box-shadow: 0 20px 60px rgba(0, 0, 0, 0.15);
  display: flex;
  flex-direction: column;
  overflow: hidden;
  animation: slideInUp 0.4s cubic-bezier(0.4, 0, 0.2, 1);
}

@keyframes slideInUp {
  from {
    opacity: 0;
    transform: translateY(20px) scale(0.95);
  }
  to {
    opacity: 1;
    transform: translateY(0) scale(1);
  }
}

.chat-header {
  background: linear-gradient(135deg, #1e293b 0%, #0f172a 100%);
  color: white;
  padding: 20px;
  display: flex;
  justify-content: space-between;
  align-items: center;
  position: relative;
}

.chat-header::after {
  content: '';
  position: absolute;
  bottom: 0;
  left: 0;
  right: 0;
  height: 1px;
  background: linear-gradient(90deg, transparent 0%, rgba(255, 255, 255, 0.2) 50%, transparent 100%);
}

.chat-header-content {
  display: flex;
  flex-direction: column;
  gap: 4px;
}

.chat-title {
  display: flex;
  align-items: center;
  gap: 10px;
  font-weight: 600;
  font-size: 16px;
}

.chat-logo {
  width: 100%;
  height: auto;
  object-fit: contain;
  border-radius: 50%;
  background: white;
  padding: 3px;
}

.chat-status {
  display: flex;
  align-items: center;
  gap: 6px;
  font-size: 12px;
  opacity: 0.9;
}

.status-dot {
  width: 8px;
  height: 8px;
  background: #22c55e;
  border-radius: 50%;
  animation: statusPulse 2s infinite;
}

@keyframes statusPulse {
  0%, 100% { opacity: 1; }
  50% { opacity: 0.5; }
}

.chat-controls {
  display: flex;
  align-items: center;
  gap: 8px;
}

.refresh-btn, .chat-close {
  background: rgba(255, 255, 255, 0.1);
  border: none;
  color: white;
  cursor: pointer;
  font-size: 14px;
  padding: 8px;
  width: 32px;
  height: 32px;
  display: flex;
  align-items: center;
  justify-content: center;
  border-radius: 8px;
  transition: all 0.3s ease;
  backdrop-filter: blur(10px);
}

.refresh-btn:hover, .chat-close:hover {
  background: rgba(255, 255, 255, 0.2);
  transform: scale(1.1);
}

.chat-messages {
  flex: 1;
  padding: 20px;
  overflow-y: auto; /* This will add a scrollbar when messages overflow */
  background: linear-gradient(135deg, #f8f9fa 0%, #ffffff 100%);
  scroll-behavior: smooth;
}

.chat-messages::-webkit-scrollbar {
  width: 8px; /* Made wider for better visibility */
}

.chat-messages::-webkit-scrollbar-track {
  background: #f1f5f9; /* Added a light background to the track */
  border-radius: 4px;
}

.chat-messages::-webkit-scrollbar-thumb {
  background: #cbd5e1; /* A more solid, visible color for the thumb */
  border-radius: 4px;
}

.chat-messages::-webkit-scrollbar-thumb:hover {
  background: #94a3b8; /* Darkens the thumb on hover */
}

.chat-welcome {
  text-align: center;
  color: #6c757d;
  margin-bottom: 20px;
}

.welcome-header {
  margin-bottom: 30px;
}

.welcome-avatar {
  width: 80px;
  height: 80px;
  background: linear-gradient(135deg, #f0f4f8 0%, #e2e8f0 100%); 
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  margin: 0 auto 15px;
  box-shadow: 0 8px 24px rgba(0, 0, 0, 0.15);
}

.welcome-logo {
  width: 100%;
  height: auto;
  object-fit: contain;
  border-radius: 50%;
}

.welcome-header h3 {
  margin: 0 0 8px 0;
  font-size: 18px;
  font-weight: 600;
  color: #333;
}

.welcome-header p {
  margin: 0;
  font-size: 14px;
  opacity: 0.8;
}

.customer-info-form {
  background: white;
  border-radius: 16px;
  padding: 24px;
  box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
  border: 1px solid rgba(0, 0, 0, 0.05);
}

.form-header {
  text-align: center;
  margin-bottom: 24px;
}

.form-header h4 {
  margin: 0 0 8px 0;
  font-size: 16px;
  font-weight: 600;
  color: #333;
}

.form-header p {
  margin: 0;
  font-size: 13px;
  color: #6c757d;
}

.form-group {
  margin-bottom: 20px;
  position: relative;
}

.form-group label {
  display: block;
  margin-bottom: 8px;
  font-size: 13px;
  font-weight: 500;
  color: #333;
}

.form-group input,
.form-group textarea {
  width: 100%;
  padding: 12px 16px 12px 40px;
  border: 2px solid #e9ecef;
  border-radius: 12px;
  font-size: 14px;
  outline: none;
  box-sizing: border-box; /* FIX: Prevent input from overflowing its container */
  transition: all 0.3s ease;
  background: #f8f9fa;
  resize: none;
}

.form-group input:focus,
.form-group textarea:focus {
  border-color: #000000;
  background: white;
  box-shadow: 0 0 0 3px rgba(0, 0, 0, 0.1);
}

.form-group textarea {
  height: 80px;
  padding-top: 12px;
}

.input-icon {
  position: absolute;
  left: 12px;
  top: 50%;
  transform: translateY(-50%);
  color: #6c757d;
  font-size: 14px;
}

.form-group textarea + .input-icon {
  top: 24px;
  transform: none;
}

.start-chat-btn {
  background: linear-gradient(135deg, #1a1a1a 0%, #000000 100%);
  color: white;
  border: none;
  padding: 14px 24px;
  border-radius: 12px;
  cursor: pointer;
  font-weight: 600;
  font-size: 14px;
  width: 100%;
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 8px;
  transition: all 0.3s ease;
  position: relative;
  overflow: hidden;
}

.start-chat-btn::before {
  content: '';
  position: absolute;
  top: 0;
  left: -100%;
  width: 100%;
  height: 100%;
  background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.2), transparent);
  transition: left 0.5s ease;
}

.start-chat-btn:hover::before {
  left: 100%;
}

.start-chat-btn:hover {
  transform: translateY(-2px);
  box-shadow: 0 8px 24px rgba(0, 0, 0, 0.3);
}

.btn-icon {
  transition: transform 0.3s ease;
}

.start-chat-btn:hover .btn-icon {
  transform: translateX(4px);
}

.message {
  margin-bottom: 16px;
  display: flex;
  flex-direction: column;
  animation: messageSlideIn 0.3s ease;
}

@keyframes messageSlideIn {
  from {
    opacity: 0;
    transform: translateY(10px);
  }
  to {
    opacity: 1;
    transform: translateY(0);
  }
}

.message.customer {
  align-items: flex-end;
}

.message.admin {
  align-items: flex-start;
}

.message-bubble {
  max-width: 85%;
  padding: 12px 16px;
  border-radius: 18px;
  font-size: 14px;
  line-height: 1.4;
  word-wrap: break-word;
  word-break: break-word; /* Prevents overflow from very long unbroken strings */
  position: relative;
  box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
}

.message.customer .message-bubble {
  background: linear-gradient(135deg, #e0e0e0 0%, #f0f0f0 100%);
  color: #333;
  border-bottom-right-radius: 6px;
}

.message.admin .message-bubble {
  background: linear-gradient(135deg, #3b82f6 0%, #2563eb 100%);
  color: white; /* FIX: Make text visible on blue background */
  /* border: 1px solid #e9ecef; */ /* This border is not needed for admin bubble */
  border-bottom-left-radius: 6px;
}

.message-time {
  font-size: 11px;
  color: #6c757d;
  margin-top: 2px;
  margin-left: 12px;
  margin-right: 12px;
  opacity: 0.8;
}

.message.admin .message-time {
  align-self: flex-start;
}

.message.customer .message-time {
  align-self: flex-end;
}

.chat-avatar {
    width: 36px;
    height: 36px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    font-weight: 600;
    font-size: 16px;
    flex-shrink: 0;
}

.chat-input-container {
  padding: 20px;
  background: white;
  border-top: 1px solid #e9ecef;
  position: relative;
}

.input-wrapper {
  display: flex;
  align-items: center;
  gap: 12px;
  background: #f8f9fa;
  border-radius: 25px;
  padding: 4px;
  border: 2px solid transparent;
  transition: all 0.3s ease;
}

.input-wrapper:focus-within {
  border-color: #2563eb;
  background: white;
  box-shadow: 0 0 0 3px rgba(0, 0, 0, 0.1);
}

#chat-input {
  flex: 1;
  border: none;
  border-radius: 20px;
  padding: 12px 16px;
  font-size: 14px;
  outline: none;
  background: transparent;
  resize: none;
}

#chat-input::placeholder {
  color: #6c757d;
}

.send-btn {
  background: linear-gradient(135deg, #3b82f6 0%, #2563eb 100%);
  color: white;
  border: none;
  border-radius: 50%;
  width: 40px;
  height: 40px;
  display: flex;
  align-items: center;
  justify-content: center;
  cursor: pointer;
  transition: all 0.3s ease;
  box-shadow: 0 2px 8px rgba(0, 0, 0, 0.2);
}

.send-btn:hover {
  transform: scale(1.1) !important;
  box-shadow: 0 4px 12px rgba(0, 0, 0, 0.3);
}

.send-btn:disabled {
  opacity: 0.6;
  cursor: not-allowed;
  transform: none;
}

.typing-indicator {
  padding: 12px 20px;
  color: #6c757d;
  font-size: 12px;
  display: flex;
  align-items: center;
  gap: 8px;
  animation: slideInUp 0.3s ease;
}

.typing-dots {
  display: flex;
  gap: 4px;
}

.typing-dots span {
  width: 6px;
  height: 6px;
  background: #6c757d;
  border-radius: 50%;
  animation: typingDot 1.4s infinite ease-in-out;
}

.typing-dots span:nth-child(1) { animation-delay: -0.32s; }
.typing-dots span:nth-child(2) { animation-delay: -0.16s; }

@keyframes typingDot {
  0%, 80%, 100% {
    transform: scale(0.8);
    opacity: 0.5;
  }
  40% {
    transform: scale(1);
    opacity: 1;
  }
}

.typing-text {
  font-style: italic;
}

/* Loading States */
.loading-spinner {
  display: inline-block;
  width: 16px;
  height: 16px;
  border: 2px solid rgba(255, 255, 255, 0.3);
  border-radius: 50%;
  border-top-color: white;
  animation: spin 1s ease-in-out infinite;
}

@keyframes spin {
  to { transform: rotate(360deg); }
}

/* Responsive Design */
@media (max-width: 480px) {
  .chat-window {
    width: 95vw;
    height: 70vh;
    bottom: 70px;
  }
  
  .chat-toggle {
    width: 50px;
    height: 50px;
  }
  
  .chat-toggle i {
    font-size: 20px;
  }
  
  .chat-badge {
    width: 18px;
    height: 18px;
    font-size: 10px;
  }
}
</style>

<script>
class CustomerChatWidget {
  constructor() {
    this.sessionId = null;
    this.lastMessageId = 0;
    this.isConnected = false;
    this.pollInterval = null;
    this.sentButUnread = []; // Track sent messages that are not yet read
    this.customerInfo = {
      name: '',
      email: '',
      additionalInfo: ''
    };
    this.renderedMessageIds = new Set();
    this.renderedContentKeys = new Set();
    this.isSending = false; // prevent duplicate sends
    
    this.init();
  }
  
  showAlert(title, message, type = 'info') {
    const modal = document.getElementById('chat-alert-modal');
    const modalTitle = document.getElementById('chat-alert-title');
    const modalMessage = document.getElementById('chat-alert-message');
    const modalIcon = document.getElementById('chat-alert-icon');
    const closeBtn = document.getElementById('chat-alert-close-btn');

    if (!modal || !modalTitle || !modalMessage || !modalIcon || !closeBtn) return;

    modalTitle.textContent = title;
    modalMessage.textContent = message;

    let iconClass = 'fas fa-info-circle';
    let iconBg = 'bg-blue-100';
    let iconColor = 'text-blue-600';

    if (type === 'error') {
        iconClass = 'fas fa-exclamation-triangle';
        iconBg = 'bg-red-100';
        iconColor = 'text-red-600';
    } else if (type === 'success') {
        iconClass = 'fas fa-check-circle';
        iconBg = 'bg-green-100';
        iconColor = 'text-green-600';
    }

    modalIcon.innerHTML = `<i class="${iconClass}"></i>`;
    modalIcon.className = `w-16 h-16 mx-auto mb-4 rounded-full flex items-center justify-center text-3xl ${iconBg} ${iconColor}`;

    modal.style.display = 'flex';

    const closeModal = () => modal.style.display = 'none';
    closeBtn.onclick = closeModal;
  }

  init() {
    this.bindEvents();
    this.loadPersistedSession();
    this.startPolling();
  }

  bindEvents() {
    console.log('Binding events...');
    
    // Refresh chat captcha
    const refreshCaptchaBtn = document.getElementById('refresh-chat-captcha-btn');
    if (refreshCaptchaBtn) {
        refreshCaptchaBtn.addEventListener('click', () => {
            this.refreshChatCaptcha();
        });
    }

    // ... (rest of the bindEvents method)

    // Toggle chat window
    const chatToggle = document.getElementById('chat-toggle');
    if (chatToggle) {
      chatToggle.addEventListener('click', () => {
        document.getElementById('chat-bubble').style.display = 'none'; // Hide bubble on click
        chatToggle.classList.toggle('is-open');
        this.toggleChat();
      });
      console.log('Chat toggle event bound');
    } else {
      console.error('Chat toggle element not found');
    }
    
    // Close chat window
    const chatClose = document.getElementById('chat-close');
    if (chatClose) {
      chatClose.addEventListener('click', () => {
        document.getElementById('chat-bubble').style.display = 'block'; // Show bubble when chat is closed
        document.getElementById('chat-toggle').classList.remove('is-open');
        this.hideChat();
      });
      console.log('Chat close event bound');
    } else {
      console.error('Chat close element not found');
    }
    
    // Start chat button
    const startChatBtn = document.getElementById('start-chat-btn');
    if (startChatBtn) {
      startChatBtn.addEventListener('click', () => {
        console.log('Start chat button clicked');
        this.startChatWithInfo();
      });
      console.log('Start chat button event bound');
    } else {
      console.error('Start chat button element not found');
    }
    
    // Send message
    const chatSend = document.getElementById('chat-send');
    if (chatSend) {
      chatSend.addEventListener('click', () => {
        console.log('Send button clicked');
        this.sendMessage();
      });
      console.log('Chat send event bound');
    } else {
      console.error('Chat send element not found');
    }
    
    // Send message on Enter key
    const chatInput = document.getElementById('chat-input');
    if (chatInput) {
      chatInput.addEventListener('keydown', (e) => {
        // Only intercept plain Enter (no modifiers), and ignore IME composition
        if ((e.key === 'Enter' || e.keyCode === 13) && !e.shiftKey && !e.ctrlKey && !e.altKey && !e.metaKey && !e.isComposing && e.keyCode !== 229) {
          e.preventDefault();
          this.sendMessage();
        }
      });

      // Add typing indicator logic
      let typingTimer;
      chatInput.addEventListener('input', () => {
        // User is typing, send a "start typing" event
        if (this.sessionId) {
          this.sendTypingEvent(true);
        }
        
        // Clear previous timer
        clearTimeout(typingTimer);
        // Set a timer to send "stop typing" event after user stops typing
        typingTimer = setTimeout(() => {
          if (this.sessionId) this.sendTypingEvent(false);
        }, 2000);
      });
      console.log('Chat input event bound');
    } else {
      console.error('Chat input element not found');
    }
    
    // Refresh chat button
    const refreshChatBtn = document.getElementById('refresh-chat-btn');
    if (refreshChatBtn) {
      refreshChatBtn.addEventListener('click', () => {
        this.refreshChat();
      });
      console.log('Refresh chat button event bound');
    } else {
      console.error('Refresh chat button element not found');
    }
  }

  init() {
    this.bindEvents();
    this.loadPersistedSession();
    this.startPolling();
  }
  
     async loadPersistedSession() {
     // Check if there's a persisted session
     const persistedSession = localStorage.getItem('chat_session_id');
     const persistedCustomerInfo = localStorage.getItem('chat_customer_info');
     
     if (persistedSession && persistedCustomerInfo) {
       try {
         const customerInfo = JSON.parse(persistedCustomerInfo);
         
         // Show loading state
         this.showMessageFeedback('Restoring previous session...', 'info');
         
         // Validate the session with the server
         const response = await fetch(`chat_api.php?action=validate_session&session_id=${persistedSession}`, {
           method: 'GET',
           headers: {
             'Cache-Control': 'no-cache',
             'Pragma': 'no-cache'
           }
         });
         
         if (!response.ok) {
           throw new Error(`HTTP error! status: ${response.status}`);
         }
         
         const data = await response.json();
         
         if (data.success && data.valid) {
           this.customerInfo = customerInfo;
           this.sessionId = persistedSession;
           this.isConnected = true;
           
           // Show chat interface with existing session
           document.getElementById('customer-info-form').style.display = 'none';
           
           // Update the welcome message without overwriting the entire HTML
           const welcomeElement = document.getElementById('chat-welcome');
           const welcomeHeader = welcomeElement?.querySelector('h3');
           if (welcomeHeader) {
             welcomeHeader.textContent = `👋 Welcome back, ${this.customerInfo.name}!`;
           }
           
           // Update the second paragraph if it exists
           const secondParagraph = welcomeElement?.querySelector('p');
           if (secondParagraph) {
             secondParagraph.textContent = 'Your previous chat session has been restored.';
           }
           
           console.log('Chat session restored:', this.sessionId);
           this.showMessageFeedback('Session restored successfully!', 'success');
         } else {
           // Session is invalid, clear it and show form
           console.log('Persisted session is invalid:', data.message);
           this.clearPersistedSession();
           this.showCustomerInfoForm();
           this.showMessageFeedback('Previous session expired. Please start a new chat.', 'info');
         }
       } catch (error) {
         console.error('Error restoring chat session:', error);
         this.clearPersistedSession();
         this.showCustomerInfoForm();
         this.showMessageFeedback('Failed to restore session. Please start a new chat.', 'error');
       }
     } else {
       this.showCustomerInfoForm();
     }
   }
   
     showCustomerInfoForm() {
    document.getElementById('customer-info-form').style.display = 'block';
    // Don't overwrite the innerHTML since the form is already in the HTML structure
    // Just update the welcome message
    const welcomeHeader = document.querySelector('#chat-welcome h3');
    if (welcomeHeader) {
      welcomeHeader.textContent = 'Welcome to BISLIG iCENTER!';
    }
  }
   
   persistSession() {
     if (this.sessionId) {
       localStorage.setItem('chat_session_id', this.sessionId);
       localStorage.setItem('chat_customer_info', JSON.stringify(this.customerInfo));
     }
   }
   
   clearPersistedSession() {
     localStorage.removeItem('chat_session_id');
     localStorage.removeItem('chat_customer_info');
   }
   
     async startSession() {
    console.log('startSession called with customer info:', this.customerInfo);
    
    try {
      const requestBody = `customer_name=${encodeURIComponent(this.customerInfo.name || 'Anonymous')}&customer_email=${encodeURIComponent(this.customerInfo.email || '')}&captcha=${encodeURIComponent(this.customerInfo.captcha)}`;
      console.log('Session request body:', requestBody);
      
      const response = await fetch('chat_api.php?action=start_session', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: requestBody
      });
      
      console.log('Session response status:', response.status);
      
      if (!response.ok) {
        throw new Error(`HTTP error! status: ${response.status}`);
      }
      
      const data = await response.json();
      console.log('Session response data:', data);
      
      if (data.success) {
        this.sessionId = data.session_id;
        this.isConnected = true;
        console.log('Chat session started successfully:', this.sessionId);
        
        // Persist session to localStorage
        this.persistSession();
        
        // Show success feedback
        this.showMessageFeedback('Chat session started successfully!', 'success');
        
        // Update session with additional info if provided
        if (this.customerInfo.additionalInfo) {
          await this.updateSessionInfo();
        }
      } else {
        throw new Error(data.error || 'Failed to start chat session');
        // Refresh captcha on failure
        this.refreshChatCaptcha();
      }
    } catch (error) {
      console.error('Error starting chat session:', error);
      this.showMessageFeedback('Failed to start chat session. Please try again.', 'error');
      // Reset form for retry
      this.showCustomerInfoForm();
    }
  }
  
  async updateSessionInfo() {
    if (!this.sessionId || !this.customerInfo.additionalInfo) return;
    
    try {
      const response = await fetch('chat_api.php?action=update_session_info', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: `session_id=${this.sessionId}&additional_info=${encodeURIComponent(this.customerInfo.additionalInfo)}`
      });
    } catch (error) {
      console.error('Error updating session info:', error);
    }
  }
  
  async sendTypingEvent(isTyping) {
    if (!this.sessionId) return;
    try {
      await fetch('chat_api.php?action=update_typing_status', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: `session_id=${this.sessionId}&sender_type=customer&is_typing=${isTyping ? 1 : 0}`
      });
    } catch (e) {
      console.error('Failed to send typing event', e);
    }
  }
  
  async markAsRead() {
    if (!this.sessionId) return;
    try {
      await fetch('chat_api.php?action=mark_read', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: `session_id=${this.sessionId}&sender_type=admin`
      });
    } catch (e) {
      console.error('Failed to mark messages as read', e);
    }
  }
  
  startChatWithInfo() {
    const nameInput = document.getElementById('customer-name-input');
    const emailInput = document.getElementById('customer-email-input');
    const infoInput = document.getElementById('customer-info-input');
    const captchaInput = document.getElementById('chat-captcha-input');
    
    // Get customer information
    this.customerInfo.name = nameInput.value.trim() || 'Anonymous';
    this.customerInfo.email = emailInput.value.trim();
    this.customerInfo.additionalInfo = infoInput.value.trim();
    this.customerInfo.captcha = captchaInput.value.trim();
    
    console.log('startChatWithInfo called with customer info:', this.customerInfo);
    
    // Validate name is provided
    if (!this.customerInfo.name || this.customerInfo.name === 'Anonymous') {
      this.showAlert('Name Required', 'Please enter your name to start the chat.', 'error');
      return;
    }

    if (!this.customerInfo.captcha) {
      this.showAlert('CAPTCHA Required', 'Please enter the CAPTCHA to start the chat.', 'error');
      return;
    }
    
    // Hide the form and show chat interface
    document.getElementById('customer-info-form').style.display = 'none';
    
    // Update the welcome message without overwriting the entire HTML
    const welcomeHeader = document.querySelector('#chat-welcome h3');
    if (welcomeHeader) {
      welcomeHeader.textContent = `👋 Welcome, ${this.customerInfo.name}!`;
    }
    
    console.log('Starting session...');
    // Start the session
    this.startSession();
  }
   
               refreshChat() {
        // Clear persisted session
        this.clearPersistedSession();
        
        // Reset chat state
        this.sessionId = null;
        this.isConnected = false;
        this.lastMessageId = 0;
        this.renderedMessageIds = new Set();
        this.renderedContentKeys = new Set();
        this.customerInfo = { name: '', email: '', additionalInfo: '' };
        
        // Clear messages and show the welcome/form screen
        document.getElementById('chat-messages').innerHTML = '';
        document.getElementById('chat-welcome').style.display = 'block';
        this.showCustomerInfoForm();
        
        console.log('Chat refreshed - new session ready');
      }
  
     async sendMessage() {
     const input = document.getElementById('chat-input');
     const message = input.value.trim();

     // Guard against duplicate rapid submissions
     if (this.isSending) {
       return;
     }
     
     console.log('sendMessage called:', { message, sessionId: this.sessionId, isConnected: this.isConnected });
     
     if (!message) {
       console.log('Message is empty, returning');
       return;
     }
     
     if (!this.sessionId) {
       console.log('No session ID, returning');
       this.showMessageFeedback('Please start a chat session first.', 'error');
       return;
     }
     
     if (!this.isConnected) {
       console.log('Not connected, returning');
       this.showMessageFeedback('Chat session not connected. Please refresh and try again.', 'error');
       return;
     }
     
     // Disable send button and show loading state
     const sendBtn = document.getElementById('chat-send');
     const originalIcon = sendBtn.innerHTML;
     sendBtn.disabled = true;
     this.isSending = true;
     sendBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
     
     try {
       // --- Optimistic UI Update ---
       // Render the message immediately on the customer's screen
       // before waiting for the server response.
       this.addMessage('customer', this.customerInfo.name, message, null, null);
       input.value = ''; // Clear input after optimistic render

       console.log('Sending message to API...');
       const requestBody = `session_id=${this.sessionId}&sender_type=customer&sender_name=${encodeURIComponent(this.customerInfo.name)}&message_text=${encodeURIComponent(message)}`;
       console.log('Request body:', requestBody);
       
       const response = await fetch('chat_api.php?action=send_message', {
         method: 'POST',
         headers: {
           'Content-Type': 'application/x-www-form-urlencoded',
         },
         body: requestBody
       });
       
       console.log('Response status:', response.status);
       console.log('Response headers:', response.headers);
       
       if (!response.ok) {
         throw new Error(`HTTP error! status: ${response.status}`);
       }
       
       const data = await response.json();
       console.log('Response data:', data);
       
       if (data.success) {
         // The message is already rendered optimistically.
         // Now, we just track its ID for de-duplication and read receipts.
         // Add to unread tracking
         this.sentButUnread.push(data.message_id);
         // Update last message ID to prevent re-fetching
         this.lastMessageId = data.message_id;
       } else {
         throw new Error(data.error || 'Failed to send message');
       }
     } catch (error) {
       console.error('Error sending message:', error);
       this.showMessageFeedback('Failed to send message. Please try again.', 'error');
       // Restore message to input for retry
       input.value = message;
     } finally {
       // Restore send button
       sendBtn.disabled = false;
       sendBtn.innerHTML = originalIcon;
       this.isSending = false;
     }
   }
   
   // Enhanced Feedback Notification
   showMessageFeedback(message, type = 'info') {
     // Remove existing feedback
     const existingFeedback = document.querySelector('.message-feedback');
     if (existingFeedback) {
       existingFeedback.remove();
     }
     
     // Create feedback element
     const feedback = document.createElement('div');
     feedback.className = `message-feedback ${type}`;
     
     // Add icon based on type
     const iconClass = type === 'success' ? 'fas fa-check-circle' : type === 'error' ? 'fas fa-exclamation-circle' : 'fas fa-info-circle';
     feedback.innerHTML = `
       <i class="${iconClass}" style="margin-right: 10px;"></i><span>${message}</span>
     `;
     
     // Add styles
     feedback.style.cssText = `
       position: fixed;
       top: 20px;
       right: 20px;
       padding: 12px 20px;
       border-radius: 8px;
       color: white;
       font-size: 14px;
       font-weight: 500;
       z-index: 10000;
       animation: slideIn 0.3s ease;
       max-width: 300px;
       word-wrap: break-word;
       display: flex;
       align-items: center;
     `;
     
     // Set background color based on type
     if (type === 'success') {
       feedback.style.background = 'linear-gradient(135deg, #4ade80 0%, #22c55e 100%)';
     } else if (type === 'error') {
       feedback.style.background = 'linear-gradient(135deg, #f87171 0%, #ef4444 100%)';
     } else {
       feedback.style.background = 'linear-gradient(135deg, #3b82f6 0%, #2563eb 100%)';
     }
     
     // Add to page
     document.body.appendChild(feedback);
     
     // Remove after 3 seconds
     setTimeout(() => {
       if (feedback.parentNode) {
         feedback.style.animation = 'slideOut 0.3s ease';
         setTimeout(() => feedback.remove(), 300);
       }
     }, 3000);
   }
  
  addMessage(senderType, senderName, messageText, timestamp = null, messageId = null) {
    const messagesContainer = document.getElementById('chat-messages');
    // De-duplication: skip if we've already rendered this messageId
    const idKey = messageId != null ? String(messageId) : null;
    if (idKey && this.renderedMessageIds.has(idKey)) {
      return;
    }

    // Secondary de-duplication by sender + content (only when no messageId)
    let contentKey = null;
    if (!idKey) {
      contentKey = `${senderType}|${this.escapeHtml(messageText)}`;
      if (this.renderedContentKeys.has(contentKey)) {
        return;
      }
    }

    // Ensure welcome/placeholder content is removed once a real message arrives
    const welcomeEl = document.getElementById('chat-welcome');
    if (welcomeEl) {
      welcomeEl.remove();
    }

    const time = timestamp || new Date().toLocaleTimeString([], {hour: '2-digit', minute:'2-digit'});
    const messageDiv = document.createElement('div');
    messageDiv.className = `message ${senderType}`;

    if (senderType === 'admin') {
        messageDiv.innerHTML = /*html*/`
            <div class="flex items-end gap-2">
                ${this.generateAvatar('Admin', 'small')}
                <div class="message-bubble">${this.escapeHtml(messageText)}</div>
            </div>
            <div class="message-time" style="padding-left: 44px;">${time}</div>
        `;
    } else { // customer
        messageDiv.innerHTML = /*html*/`
            <div class="flex items-end gap-2 self-end">
                <div class="message-bubble">${this.escapeHtml(messageText)}</div> 
                ${this.generateAvatar(this.customerInfo.name, 'small')}
            </div>
            <div class="message-time">${time}</div>
        `;
    }

    messagesContainer.appendChild(messageDiv);
    messagesContainer.scrollTop = messagesContainer.scrollHeight;

    if (idKey) this.renderedMessageIds.add(idKey);
    if (contentKey) this.renderedContentKeys.add(contentKey);
  }
  
  generateAvatar(name, size = 'normal') {
    const initial = (name ? name.charAt(0) : '?').toUpperCase();
    const colors = [
        '#ef4444', '#f97316', '#eab308', '#84cc16', '#22c55e',
        '#10b981', '#14b8a6', '#06b6d4', '#0ea5e9', '#3b82f6',
        '#6366f1', '#8b5cf6', '#a855f7', '#d946ef', '#ec4899'
    ];
    const charCodeSum = name.split('').reduce((sum, char) => sum + char.charCodeAt(0), 0);
    const color = colors[charCodeSum % colors.length];

    const avatarClass = size === 'small' ? 'w-8 h-8 text-sm' : 'w-10 h-10 text-base';

    if (name === 'Admin') {
        return `<div class="chat-avatar ${avatarClass}" style="background-color: #334155; width: 36px; height: 36px; font-size: 16px;">
                    <i class="fas fa-user-shield"></i>
                </div>`;
    }

    return `<div class="chat-avatar ${avatarClass}" style="background-color: ${color}; width: 36px; height: 36px; font-size: 16px;">
                ${initial}
            </div>`;
  }



  escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
  }

     async loadMessages() {
     if (!this.sessionId) return;
     
     try {
       const response = await fetch(`chat_api.php?action=get_messages&session_id=${this.sessionId}&last_message_id=${this.lastMessageId}`, {
         method: 'GET',
         headers: {
           'Cache-Control': 'no-cache',
           'Pragma': 'no-cache'
         }
       });
       
       if (!response.ok) {
         throw new Error(`HTTP error! status: ${response.status}`);
       }
       
       const data = await response.json();
       
       // --- FIX: Handle session invalidation by admin ---
       if (data.success === false && data.error === 'session_invalid') {
           this.showMessageFeedback('Your chat session has ended. Please start a new one.', 'info');
           this.refreshChat();
           return; // Stop further processing
       }

       if (data.success && data.messages.length > 0) {
         data.messages.forEach(msg => {
           const incomingId = Number(msg.message_id) || 0;
           if (incomingId > Number(this.lastMessageId || 0)) {
             this.addMessage(
               msg.sender_type,
               msg.sender_name,
               msg.message_text,
               new Date(msg.created_at).toLocaleTimeString([], {hour: '2-digit', minute:'2-digit'}),
               msg.message_id
             );
             this.lastMessageId = incomingId;
             // Play sound and show notification for new admin messages
             if (msg.sender_type === 'admin') {
                this.showNewMessageNotification();
             }
           }
         });
         
         // Update unread count
         this.updateUnreadCount();
       }

        // Handle admin typing indicator
        const typingIndicator = document.getElementById('typing-indicator');
        if (typingIndicator) {
            typingIndicator.style.display = data.admin_is_typing ? 'flex' : 'none';
        }

     } catch (error) {
       console.error('Error loading messages:', error);
       // Only show error if it's not a network timeout
       if (!error.message.includes('timeout')) {
         this.showMessageFeedback('Connection issue. Retrying...', 'error');
       }
     }
   }
   
   showNewMessageNotification() {
     // Play notification sound if the function exists (from admin.php)
     if (typeof playChatNotification === 'function') {
        playChatNotification();
     }
     
     // Show visual notification only if chat window is not open
     const chatWindow = document.getElementById('chat-window');
     if (chatWindow.style.display === 'none') {
        this.showMessageFeedback('New message from admin!', 'info');
        this.updateUnreadCount();
     }
   }
  
  updateUnreadCount() {
    const badge = document.getElementById('chat-badge');
    const messages = document.querySelectorAll('.message.admin');
    let unreadCount = 0;
    
    messages.forEach(msg => {
      if (!msg.classList.contains('read')) {
        unreadCount++;
      }
    });
    
    if (unreadCount > 0) {
      badge.textContent = unreadCount;
      badge.style.display = 'flex';
    } else {
      badge.style.display = 'none';
    }
  }
  
  startPolling() {
    this.pollInterval = setInterval(() => {
      if (this.isConnected) {
        this.loadMessages();
      }
    }, 2000); // Poll every 2 seconds
  }
  
  toggleChat() {
    const chatWindow = document.getElementById('chat-window');
    if (chatWindow.style.display === 'none') {
      this.showChat();
    } else {
      this.hideChat();
    }
  }
  
  showChat() {
    document.getElementById('chat-window').style.display = 'flex';
    document.getElementById('chat-badge').style.display = 'none';
    
    // Mark messages as read
    this.markAsRead();
    document.querySelectorAll('.message.admin').forEach(msg => {
      msg.classList.add('read');
    });
  }
  
  hideChat() {
    document.getElementById('chat-window').style.display = 'none';
    document.getElementById('chat-bubble').style.display = 'block'; // Show bubble when chat is hidden
    document.getElementById('chat-toggle').classList.remove('is-open');
  }
  
  destroy() {
    if (this.pollInterval) {
      clearInterval(this.pollInterval);
    }
  }
}

// Initialize chat widget when DOM is loaded
document.addEventListener('DOMContentLoaded', () => {
  window.customerChat = new CustomerChatWidget();
});
</script> 