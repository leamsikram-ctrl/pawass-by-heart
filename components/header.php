<?php
// components/header.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$username = $_SESSION['username'] ?? 'User';
$role = $_SESSION['role'] ?? 'guest';
$page_title = $page_title ?? 'Dashboard';
?>
<div class="top-header">
    <div class="water-bubbles">
        <span style="--i:11;"></span>
        <span style="--i:12;"></span>
        <span style="--i:24;"></span>
        <span style="--i:10;"></span>
        <span style="--i:14;"></span>
        <span style="--i:23;"></span>
        <span style="--i:18;"></span>
        <span style="--i:16;"></span>
        <span style="--i:19;"></span>
        <span style="--i:20;"></span>
        <span style="--i:22;"></span>
        <span style="--i:25;"></span>
        <span style="--i:18;"></span>
        <span style="--i:21;"></span>
        <span style="--i:15;"></span>
        <span style="--i:13;"></span>
        <span style="--i:26;"></span>
        <span style="--i:17;"></span>
        <span style="--i:13;"></span>
        <span style="--i:28;"></span>
    </div>
    <?php include 'notifications.php'; ?>
    <div class="header-left">
        <a href="index.php" class="brand-link" style="display:flex; align-items:center; gap:10px; text-decoration:none;">
            <img src="../assets/img/epawass.png" alt="Logo" class="nav-logo" style="height: 70px; width: auto; object-fit: contain;">
            <span class="brand-name" style="font-size:1.5rem; font-weight:800; color:white;">E-PAWASS</span>
        </a>
    </div>
    <div class="header-right" style="display:flex; align-items:center; gap:15px;">
        <div class="user-profile">
            <label class="switch">
                <input type="checkbox" id="themeToggleBtn" aria-label="Toggle Dark Mode">
                <span class="slider"></span>
            </label>
            <div class="user-info">
                <div class="name" id="header_user_name"><?= htmlspecialchars($_SESSION['full_name'] ?? $username) ?></div>
                <div class="role" id="header_user_role"><?= htmlspecialchars($role) ?></div>
            </div>
        </div>
        <div class="burger-container">
            <input type="checkbox" id="burger-checkbox" onchange="toggleMobileNav()" style="display:none;">
            <label class="bar" for="burger-checkbox">
                <span class="top"></span>
                <span class="middle"></span>
                <span class="bottom"></span>
            </label>
        </div>
    </div>
</div>

<style>
    /* From Uiverse.io by Ali-Tahmazi99 */
    #burger-checkbox {
        display: none;
        visibility: hidden;
    }

    .bar {
        display: block;
        position: relative;
        cursor: pointer;
        width: 35px;
        height: 25px;
        scale: 0.8;
    }

    .bar span {
        position: absolute;
        width: 100%;
        height: 4px;
        background: #f1faee;
        border-radius: 100px;
        display: inline-block;
        transition: 0.3s ease;
        left: 0;
    }

    .bar span.top {
        top: 0;
    }

    .bar span.middle {
        top: 10px;
    }

    .bar span.bottom {
        bottom: 0;
    }

    #burger-checkbox:checked ~ .bar span.top {
        transform: translateY(10px) rotate(45deg);
    }

    #burger-checkbox:checked ~ .bar span.bottom {
        transform: translateY(-11px) rotate(-45deg);
    }

    #burger-checkbox:checked ~ .bar span.middle {
        transform: translateX(-20px);
        opacity: 0;
    }

<?php if (isset($_SESSION['toast'])): ?>
    <div id="toast-message" class="toast-popup">
        <?= $_SESSION['toast']; ?>
    </div>
    <?php unset($_SESSION['toast']); // Clear it so it only shows once ?>
<?php endif; ?>

<style>
    .toast-popup {
        position: fixed; bottom: 20px; right: 20px;
        background-color: #22c55e; color: white;
        padding: 15px 25px; border-radius: 8px;
        box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        animation: slideIn 0.3s ease-out; z-index: 9999;
    }
    @keyframes slideIn { from { transform: translateX(100%); } to { transform: translateX(0); } }
</style>

<script>
    // Theme Toggle Logic
    const themeToggleBtn = document.getElementById('themeToggleBtn');
    const htmlElement = document.documentElement;

    // Load saved theme
    const savedTheme = localStorage.getItem('theme') || 'light';
    htmlElement.setAttribute('data-theme', savedTheme);
    if (themeToggleBtn) {
        themeToggleBtn.checked = savedTheme === 'dark';
    }

    if (themeToggleBtn) {
        themeToggleBtn.addEventListener('change', (e) => {
            const newTheme = e.target.checked ? 'dark' : 'light';
            htmlElement.setAttribute('data-theme', newTheme);
            localStorage.setItem('theme', newTheme);
        });
    }
</script>
