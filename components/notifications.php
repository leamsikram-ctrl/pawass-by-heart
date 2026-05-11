<!-- components/notifications.php -->
<div id="nice-notification-container" class="nice-notification-system">
    <!-- Modal for Alert/Confirm -->
    <div id="nice-modal-overlay" class="nice-modal-overlay">
        <div class="nice-modal glass-card">
            <div class="nice-modal-header">
                <div class="nice-modal-icon" id="nice-modal-icon">
                    <i class="fas fa-info-circle"></i>
                </div>
                <h3 id="nice-modal-title">Notification</h3>
            </div>
            <div class="nice-modal-body">
                <p id="nice-modal-message">Message goes here...</p>
            </div>
            <div class="nice-modal-footer">
                <button id="nice-modal-cancel" class="btn btn-secondary" style="display:none;">Cancel</button>
                <button id="nice-modal-ok" class="btn btn-primary">OK</button>
            </div>
        </div>
    </div>

    <!-- Toast Container -->
    <div id="nice-toast-container" class="nice-toast-container"></div>
</div>

<style>
.nice-notification-system {
    position: fixed;
    z-index: 10000;
}

/* Modal Styling */
.nice-modal-overlay {
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: rgba(15, 23, 42, 0.6);
    backdrop-filter: blur(8px);
    display: none;
    align-items: center;
    justify-content: center;
    z-index: 10001;
    opacity: 0;
    transition: opacity 0.3s ease;
}

.nice-modal-overlay.active {
    display: flex;
    opacity: 1;
}

.nice-modal {
    width: 90%;
    max-width: 400px;
    padding: 2rem;
    border-radius: 24px;
    text-align: center;
    transform: translateY(20px);
    transition: transform 0.3s cubic-bezier(0.34, 1.56, 0.64, 1);
    box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.5);
    background: var(--surface-color, #ffffff);
    border: 1px solid var(--border-color, rgba(255,255,255,0.1));
}

.nice-modal-overlay.active .nice-modal {
    transform: translateY(0);
}

.nice-modal-header {
    margin-bottom: 1.5rem;
}

.nice-modal-icon {
    width: 64px;
    height: 64px;
    background: var(--primary-gradient, linear-gradient(135deg, #6366f1 0%, #a855f7 100%));
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 0 auto 1rem;
    color: white;
    font-size: 1.5rem;
    box-shadow: 0 10px 20px -5px rgba(99, 102, 241, 0.5);
}

.nice-modal-title {
    font-size: 1.25rem;
    font-weight: 800;
    color: var(--text-primary, #1e293b);
    margin: 0;
}

.nice-modal-body p {
    color: var(--text-secondary, #64748b);
    line-height: 1.6;
    margin-bottom: 2rem;
    font-size: 1rem;
}

.nice-modal-footer {
    display: flex;
    gap: 12px;
    justify-content: center;
}

.nice-modal-footer button {
    padding: 0.8rem 2rem;
    border-radius: 12px;
    font-weight: 600;
    min-width: 100px;
}

/* Toast Styling */
.nice-toast-container {
    position: fixed;
    bottom: 24px;
    right: 24px;
    display: flex;
    flex-direction: column;
    gap: 12px;
    pointer-events: none;
}

.nice-toast {
    padding: 1rem 1.5rem;
    background: var(--surface-color, #ffffff);
    color: var(--text-primary, #1e293b);
    border-radius: 16px;
    box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1), 0 4px 6px -2px rgba(0, 0, 0, 0.05);
    border: 1px solid var(--border-color, rgba(255,255,255,0.1));
    backdrop-filter: blur(12px);
    display: flex;
    align-items: center;
    gap: 12px;
    transform: translateX(100px);
    opacity: 0;
    transition: all 0.3s cubic-bezier(0.34, 1.56, 0.64, 1);
    pointer-events: auto;
}

.nice-toast.active {
    transform: translateX(0);
    opacity: 1;
}

.nice-toast.success { border-left: 4px solid #10b981; }
.nice-toast.error { border-left: 4px solid #ef4444; }
.nice-toast.info { border-left: 4px solid #3b82f6; }

.nice-toast-icon {
    font-size: 1.2rem;
}

.nice-toast.success .nice-toast-icon { color: #10b981; }
.nice-toast.error .nice-toast-icon { color: #ef4444; }
.nice-toast.info .nice-toast-icon { color: #3b82f6; }
</style>

<script>
const NiceNotification = {
    modal: null,
    overlay: null,
    title: null,
    message: null,
    okBtn: null,
    cancelBtn: null,
    icon: null,
    resolvePromise: null,

    init() {
        this.overlay = document.getElementById('nice-modal-overlay');
        this.title = document.getElementById('nice-modal-title');
        this.message = document.getElementById('nice-modal-message');
        this.okBtn = document.getElementById('nice-modal-ok');
        this.cancelBtn = document.getElementById('nice-modal-cancel');
        this.icon = document.getElementById('nice-modal-icon');

        this.okBtn.onclick = () => this.close(true);
        this.cancelBtn.onclick = () => this.close(false);
    },

    alert(msg, title = 'Notification', iconType = 'info') {
        return new Promise(resolve => {
            if (!this.overlay) this.init();
            this.resolvePromise = resolve;
            this.title.innerText = title;
            this.message.innerText = msg;
            this.cancelBtn.style.display = 'none';
            this.okBtn.innerText = 'OK';
            this.setIcon(iconType);
            this.overlay.classList.add('active');
        });
    },

    confirm(msg, title = 'Confirm Action', iconType = 'question') {
        return new Promise(resolve => {
            if (!this.overlay) this.init();
            this.resolvePromise = resolve;
            this.title.innerText = title;
            this.message.innerText = msg;
            this.cancelBtn.style.display = 'block';
            this.okBtn.innerText = 'Confirm';
            this.setIcon(iconType);
            this.overlay.classList.add('active');
        });
    },

    toast(msg, type = 'success') {
        const container = document.getElementById('nice-toast-container');
        const toast = document.createElement('div');
        toast.className = `nice-toast ${type}`;
        
        let iconHtml = '<i class="fas fa-check-circle"></i>';
        if (type === 'error') iconHtml = '<i class="fas fa-exclamation-circle"></i>';
        if (type === 'info') iconHtml = '<i class="fas fa-info-circle"></i>';

        toast.innerHTML = `
            <div class="nice-toast-icon">${iconHtml}</div>
            <div class="nice-toast-message">${msg}</div>
        `;

        container.appendChild(toast);
        setTimeout(() => toast.classList.add('active'), 10);
        
        setTimeout(() => {
            toast.classList.remove('active');
            setTimeout(() => toast.remove(), 300);
        }, 3000);
    },

    setIcon(type) {
        let iconClass = 'fa-info-circle';
        let bg = 'var(--primary-gradient)';

        switch(type) {
            case 'success': iconClass = 'fa-check-circle'; bg = 'linear-gradient(135deg, #10b981 0%, #059669 100%)'; break;
            case 'error': iconClass = 'fa-exclamation-triangle'; bg = 'linear-gradient(135deg, #ef4444 0%, #dc2626 100%)'; break;
            case 'question': iconClass = 'fa-question-circle'; bg = 'linear-gradient(135deg, #6366f1 0%, #4f46e5 100%)'; break;
            case 'warning': iconClass = 'fa-exclamation-circle'; bg = 'linear-gradient(135deg, #f59e0b 0%, #d97706 100%)'; break;
        }

        this.icon.innerHTML = `<i class="fas ${iconClass}"></i>`;
        this.icon.style.background = bg;
    },

    close(result) {
        this.overlay.classList.remove('active');
        if (this.resolvePromise) {
            this.resolvePromise(result);
            this.resolvePromise = null;
        }
    }
};

// Global helpers
window.NiceAlert = (msg, title, icon) => NiceNotification.alert(msg, title, icon);
window.NiceConfirm = (msg, title, icon) => NiceNotification.confirm(msg, title, icon);
window.NiceToast = (msg, type) => NiceNotification.toast(msg, type);

// Override native alert/confirm if desired (optional but recommended for "remove localhost says")
// window.alert = NiceAlert; 
// window.confirm = NiceConfirm;
</script>
