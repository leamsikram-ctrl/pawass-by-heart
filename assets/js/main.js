// assets/js/main.js

// Global Notification Helper
function showToast(message, type = 'success') {
    if (typeof NiceToast === 'function') NiceToast(message, type);
    else console.log(`[Toast] ${type}: ${message}`);
}

// Logout Functionality
async function logout() {
    if (typeof closeMobileNav === 'function') closeMobileNav();
    if (await NiceConfirm('Are you sure you want to log out?', 'Logout Confirmation', 'question')) {
        try {
            const res = await fetch('../api/auth.php?action=logout');
            const data = await res.json();
            if(data.status === 'success') {
                window.location.href = '../login.php';
            }
        } catch(e) {
            console.error('Logout error', e);
            window.location.href = '../login.php';
        }
    }
}

document.addEventListener('DOMContentLoaded', () => {
    // Dark Mode Logic
    const savedTheme = localStorage.getItem('theme') || 'light';
    const themeBtn = document.getElementById('themeToggleBtn');
    const themeIcon = themeBtn ? themeBtn.querySelector('.theme-icon') : null;
    
    if (savedTheme === 'dark') {
        document.body.setAttribute('data-theme', 'dark');
        if(themeIcon) themeIcon.innerText = '☀️';
    }

    if (themeBtn) {
        themeBtn.addEventListener('click', () => {
            const isDark = document.body.getAttribute('data-theme') === 'dark';
            if (isDark) {
                document.body.removeAttribute('data-theme');
                localStorage.setItem('theme', 'light');
                if(themeIcon) themeIcon.innerText = '🌙';
            } else {
                document.body.setAttribute('data-theme', 'dark');
                localStorage.setItem('theme', 'dark');
                if(themeIcon) themeIcon.innerText = '☀️';
            }
        });
    }

    // Logout Functionality (Old event listener - replaced by global logout function)
    const oldLogoutBtn = document.getElementById('logoutBtn');
    if (oldLogoutBtn) {
        oldLogoutBtn.addEventListener('click', logout);
    }

    // Modal Logic
    const closeBtns = document.querySelectorAll('.close-btn');
    closeBtns.forEach(btn => {
        btn.addEventListener('click', (e) => {
            const modalOverlay = e.target.closest('.modal-overlay');
            if (modalOverlay) {
                modalOverlay.classList.remove('active');
            }
        });
    });

    // Interactive Ripple Effect for Buttons (Constrained)
    document.addEventListener('click', (e) => {
        const target = e.target.closest('.btn');
        if (!target) return;

        const ripple = document.createElement('span');
        ripple.className = 'ripple';
        target.appendChild(ripple);

        const rect = target.getBoundingClientRect();
        const size = Math.min(Math.max(rect.width, rect.height), 60);
        const x = e.clientX - rect.left - size / 2;
        const y = e.clientY - rect.top - size / 2;

        ripple.style.width = ripple.style.height = `${size}px`;
        ripple.style.left = `${x}px`;
        ripple.style.top = `${y}px`;
        ripple.style.position = 'absolute';
        ripple.style.borderRadius = '50%';
        ripple.style.backgroundColor = 'rgba(255, 255, 255, 0.5)';
        ripple.style.pointerEvents = 'none';

        ripple.addEventListener('animationend', () => {
            ripple.remove();
        });
    });

    // Announcement System Initialization
    initAnnouncements();
});

// Announcement System
async function initAnnouncements() {
    const isDashboard = window.location.pathname.includes('/dashboards/');
    if (!isDashboard) return;

    // Only auto-show for customers. Admin and Staff can view history in their tabs.
    if (window.userRole !== 'customer') return;

    // Create announcement modal if it doesn't exist
    if (!document.getElementById('announcementPopupModal')) {
        const modal = document.createElement('div');
        modal.id = 'announcementPopupModal';
        modal.className = 'modal-overlay';
        modal.innerHTML = `
            <div class="modal" style="max-width: 750px; width: 95%; max-height: 90vh; display: flex; flex-direction: column; margin: 10px auto;">
                <div class="modal-header" style="padding: 1rem; flex-shrink: 0;">
                    <h3 style="margin: 0;">System Announcement</h3>
                    <button class="close-btn" onclick="hideModal('announcementPopupModal')" style="font-size: 1.5rem; line-height: 1;">&times;</button>
                </div>
                <div class="modal-body" style="padding: 2rem; overflow-y: auto; flex-grow: 1;">
                    <h2 id="ann_popup_title" style="margin-bottom: 1rem; color: var(--primary-color); font-size: 1.6rem; font-weight: 700;"></h2>
                    <p id="ann_popup_date" style="font-size: 0.85rem; color: var(--text-secondary); margin-bottom: 1.5rem; font-style: italic;"></p>
                    <div id="ann_popup_content" style="line-height: 1.7; white-space: pre-wrap; font-size: 1.05rem; color: var(--text-primary);"></div>
                </div>
                <div class="modal-footer" style="padding: 1rem 1rem; border-top: 1px solid var(--border-color); text-align: right; flex-shrink: 0;">
                    <button class="btn btn-primary" style="padding: 0.7rem 1rem; font-weight: 600;">Got it!</button>
                </div>
            </div>
        `;
        document.body.appendChild(modal);
    }

    // Check for new announcements automatically
    checkNewAnnouncements();
}

async function checkNewAnnouncements() {
    try {
        const res = await fetch('../api/announcements.php?action=latest');
        const data = await res.json();
        if (data.status === 'success' && data.announcement) {
            const lastSeen = localStorage.getItem('last_announcement_id');
            if (!lastSeen || parseInt(lastSeen) < data.announcement.id) {
                // Show modal automatically for new one
                showLatestAnnouncement();
            }
        }
    } catch (e) {}
}

async function showLatestAnnouncement(triggerList = false) {
    try {
        const res = await fetch('../api/announcements.php?action=latest');
        const data = await res.json();
        if (data.status === 'success' && data.announcement) {
            document.getElementById('ann_popup_title').innerText = data.announcement.title;
            document.getElementById('ann_popup_date').innerText = 'Posted on ' + data.announcement.created_at;
            document.getElementById('ann_popup_content').innerText = data.announcement.content;
            
            localStorage.setItem('last_announcement_id', data.announcement.id);
            
            // Update "Got it!" button behavior
            const gotItBtn = document.querySelector('#announcementPopupModal .modal-footer .btn');
            if (gotItBtn) {
                gotItBtn.onclick = () => {
                    hideModal('announcementPopupModal');
                    if (triggerList && typeof switchTab === 'function') {
                        switchTab('announcements');
                    }
                };
            } else {
                // Fallback if button not found (unlikely)
                setTimeout(() => {
                    if (triggerList && typeof switchTab === 'function') switchTab('announcements');
                }, 100);
            }

            showModal('announcementPopupModal');
        } else {
            if (typeof showToast === 'function') showToast('No active announcements.');
            // Even if no latest, show the list if requested
            if (triggerList && typeof switchTab === 'function') {
                switchTab('announcements');
            }
        }
    } catch (e) {
        console.error('Failed to load announcement', e);
    }
}

function showModal(modalId) {
    document.getElementById(modalId).classList.add('active');
}

function hideModal(modalId) {
    document.getElementById(modalId).classList.remove('active');
}

// Feature 1: Advanced Input Formatting
function formatPhoneNumber(input) {
    let val = input.value.replace(/\D/g, ''); 
    if (val.length > 4) val = val.slice(0, 4) + '-' + val.slice(4);
    if (val.length > 8) val = val.slice(0, 8) + '-' + val.slice(8, 12);
    input.value = val;
}

// Feature 10: One-Click Copy-to-Clipboard with Feedback
function copyText(text, element = null) {
    if (navigator.clipboard && navigator.clipboard.writeText) {
        navigator.clipboard.writeText(text).then(showFeedback).catch(fallbackCopy);
    } else {
        fallbackCopy();
    }

    function fallbackCopy() {
        var tempInput = document.createElement("input");
        tempInput.value = text;
        document.body.appendChild(tempInput);
        tempInput.select();
        document.execCommand("copy");
        document.body.removeChild(tempInput);
        showFeedback();
    }

    function showFeedback() {
        if (element) {
            const originalHTML = element.innerHTML;
            element.innerHTML = "<i class='fas fa-check'></i>";
            element.style.background = "#d1fae5";
            element.style.color = "#065f46";
            setTimeout(() => {
                element.innerHTML = originalHTML;
                element.style.background = "";
                element.style.color = "";
            }, 2000);
        } else {
            showToast("Copied: " + text);
        }
    }
}

// Feature 12: Idle Session Auto-Logout (Consolidated)
let idleTime = 0;
const IDLE_LIMIT = 15; // 15 minutes
const logoutUrl = "../api/auth.php?action=logout";

function resetTimer() {
    idleTime = 0;
}

// Reset timer on user activity
window.addEventListener('load', resetTimer);
window.addEventListener('mousemove', resetTimer);
window.addEventListener('keypress', resetTimer);
window.addEventListener('click', resetTimer);
window.addEventListener('scroll', resetTimer);

// Check idle time every minute
setInterval(async function() {
    idleTime = idleTime + 1;
    if (idleTime >= IDLE_LIMIT) {
        if (typeof NiceAlert === 'function') {
            await NiceAlert("🔒 Your session has expired due to inactivity. You will now be logged out.", "Session Expired", "warning");
        }
        window.location.href = logoutUrl;
    }
}, 60000); // 1 minute
