// assets/js/utils.js
const API_BASE = 'api';

// Simple toast notification
function showToast(message, type = 'success') {
    const toast = document.getElementById('toast');
    if (!toast) return;
    
    toast.textContent = message;
    toast.className = `toast show ${type}`;
    
    setTimeout(() => {
        toast.className = 'toast';
    }, 3000);
}

// Global fetch wrapper
async function apiFetch(endpoint, method = 'GET', body = null) {
    const options = {
        method,
        credentials: 'same-origin',
        headers: {
            'Accept': 'application/json'
        }
    };
    
    if (body) {
        if (body instanceof FormData) {
            // Let browser set the correct multipart/form-data headers
            options.body = body;
        } else {
            options.headers['Content-Type'] = 'application/json';
            options.body = JSON.stringify(body);
        }
    }

    try {
        const response = await fetch(`${API_BASE}/${endpoint}`, options);
        // Sometimes PHP errors can output HTML, so try to parse JSON
        let data;
        try {
            data = await response.json();
        } catch (e) {
            console.error('API response was not JSON. Status:', response.status);
            throw new Error(`Server returned ${response.status} without valid JSON`);
        }

        if (!response.ok) {
            throw new Error(data.message || 'Something went wrong');
        }

        return data; // returns the whole response {status, message, data}
    } catch (error) {
        showToast(error.message, 'error');
        throw error; // Re-throw so callers can handle it if needed
    }
}

// Check logged in user on page load (except for index)
async function checkAuth(requiresAdmin = false) {
    try {
        const res = await apiFetch('auth.php?action=me');
        const user = res.data;
        if (!user) throw new Error('Not logged in');
        
        if (requiresAdmin && user.role !== 'admin') {
            window.location.href = 'user-dashboard.html';
        }
        
        return user;
    } catch (e) {
        // Not logged in or error
        if (window.location.pathname.includes('dashboard.html')) {
            window.location.href = 'index.html';
        }
        return null;
    }
}

// Common logout function
async function logout() {
    try {
        await apiFetch('auth.php?action=logout');
        window.location.href = 'index.html';
    } catch (e) {
        console.error(e);
    }
}

// Global Ripple Effect for Buttons (Constrained)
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
