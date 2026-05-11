// Authentication JavaScript (uses API)

// Toggle between login and registration forms
function toggleForms() {
    const loginForm = document.getElementById('loginForm');
    const registerForm = document.getElementById('registerForm');

    const isLoginVisible = loginForm.style.display !== 'none';
    loginForm.style.display = isLoginVisible ? 'none' : 'block';
    registerForm.style.display = isLoginVisible ? 'block' : 'none';
}

// Attach event listeners
function setupAuthForms() {
    document.getElementById('loginForm').addEventListener('submit', async (e) => {
        e.preventDefault();
        await handleLogin();
    });

    document.getElementById('registerForm').addEventListener('submit', async (e) => {
        e.preventDefault();
        await handleRegister();
    });
}

async function handleLogin() {
    const username = document.getElementById('loginUsername').value.trim();
    const password = document.getElementById('loginPassword').value;

    if (!username || !password) {
        showToast('Username and password are required.', 'error');
        return;
    }

    try {
        const res = await apiFetch('auth.php?action=login', 'POST', { username, password });
        if (res.data && res.data.role === 'admin') {
            window.location.href = 'admin-dashboard.html';
        } else {
            window.location.href = 'user-dashboard.html';
        }
    } catch (err) {
        // apiFetch already shows toast
    }
}

async function handleRegister() {
    const fullName = document.getElementById('regFullName').value.trim();
    const username = document.getElementById('regUsername').value.trim();
    const password = document.getElementById('regPassword').value;
    const contactInfo = document.getElementById('regContact').value.trim();

    if (!fullName || !username || !password) {
        showToast('Full name, username and password are required.', 'error');
        return;
    }

    try {
        await apiFetch('auth.php?action=register', 'POST', {
            full_name: fullName,
            username,
            password,
            contact_info: contactInfo
        });

        showToast('Registration successful. Please log in.', 'success');
        toggleForms();
    } catch (err) {
        // apiFetch already shows toast
    }
}

// Redirect if already logged in
async function redirectIfAuthenticated() {
    try {
        const res = await apiFetch('auth.php?action=me');
        if (res.data) {
            if (res.data.role === 'admin') {
                window.location.href = 'admin-dashboard.html';
            } else {
                window.location.href = 'user-dashboard.html';
            }
        }
    } catch (e) {
        // Not logged in, do nothing
    }
}

// Set up the page
document.addEventListener('DOMContentLoaded', async () => {
    setupAuthForms();
    await redirectIfAuthenticated();
});
