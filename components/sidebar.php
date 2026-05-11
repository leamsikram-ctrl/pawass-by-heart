<?php
// components/sidebar.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$role = $_SESSION['role'] ?? 'guest';
$current_page = basename($_SERVER['PHP_SELF']);
?>
<script>
    function toggleMobileNav() {
        const nav = document.querySelector('.main-nav');
        const burger = document.getElementById('burger-checkbox');
        
        if (burger && nav) {
            // Checkbox drives the sidebar state
            if (burger.checked) {
                nav.classList.add('show');
            } else {
                nav.classList.remove('show');
            }
        } else if (nav) {
            // Fallback for pages without the checkbox
            nav.classList.toggle('show');
        }
    }

    function closeMobileNav() {
        const nav = document.querySelector('.main-nav');
        if (nav && nav.classList.contains('show')) {
            nav.classList.remove('show');
        }
        const burger = document.getElementById('burger-checkbox');
        if (burger) burger.checked = false;
    }
    
    async function triggerLogout() {
        closeMobileNav();
        // Forcefully hide to bypass any CSS transition delays or caching
        const nav = document.querySelector('.main-nav');
        if (nav) {
            nav.classList.remove('show');
            nav.style.opacity = '0';
            nav.style.visibility = 'hidden';
            nav.style.pointerEvents = 'none';
        }
        if(await NiceConfirm('Are you sure you want to logout?', 'Logout Confirmation', 'question')) {
            window.location.href = '../api/auth.php?action=logout&redirect=1';
        }
    }
</script>
<nav class="main-nav">
    <?php if ($role === 'admin'): ?>
        <a href="admin.php" class="nav-tab <?= $current_page == 'admin.php' ? 'active' : '' ?>" onclick="closeMobileNav()">Dashboard</a>
        <a href="admin_invoices.php" class="nav-tab <?= $current_page == 'admin_invoices.php' ? 'active' : '' ?>" onclick="closeMobileNav()">Invoices</a>
        <a href="admin.php?tab=walkins" class="nav-tab" data-tab="walkins" onclick="closeMobileNav(); if(window.switchTab) { window.switchTab('walkins'); return false; }">Walk-ins</a>
        <a href="admin.php?tab=complaints" class="nav-tab" data-tab="complaints" onclick="closeMobileNav(); if(window.switchTab) { window.switchTab('complaints'); return false; }">Complaints</a>
        <a href="admin.php?tab=announcements" class="nav-tab" data-tab="announcements" onclick="closeMobileNav(); if(window.switchTab) { window.switchTab('announcements'); return false; }">Announcements</a>
        <a href="admin_payments.php" class="nav-tab <?= $current_page == 'admin_payments.php' ? 'active' : '' ?>" onclick="closeMobileNav()">Payments</a>
        <a href="admin_transactions.php" class="nav-tab <?= $current_page == 'admin_transactions.php' ? 'active' : '' ?>" onclick="closeMobileNav()">Transaction History</a>
        <a href="admin_customers.php" class="nav-tab <?= $current_page == 'admin_customers.php' ? 'active' : '' ?>" onclick="closeMobileNav()">Customer Management</a>
    <?php elseif ($role === 'customer'): ?>
        <a href="customer.php?tab=overview" data-tab="overview" class="nav-tab <?= ($current_page == 'customer.php' && ($_GET['tab'] ?? '') == 'overview') || ($current_page == 'customer.php' && !isset($_GET['tab'])) ? 'active' : '' ?>" onclick="closeMobileNav()">Dashboard</a>
        <a href="customer_billing.php" class="nav-tab <?= $current_page == 'customer_billing.php' ? 'active' : '' ?>" onclick="closeMobileNav()">Billing</a>
        <a href="customer.php?tab=payment_history" data-tab="payment_history" class="nav-tab <?= ($current_page == 'customer.php' && ($_GET['tab'] ?? '') == 'payment_history') ? 'active' : '' ?>" onclick="closeMobileNav()">Payment History</a>
        <a href="customer_complaints.php" class="nav-tab <?= $current_page == 'customer_complaints.php' ? 'active' : '' ?>" onclick="closeMobileNav()">Complaints</a>
        <a href="customer.php?tab=announcements_list" data-tab="announcements_list" class="nav-tab <?= ($current_page == 'customer.php' && ($_GET['tab'] ?? '') == 'announcements_list') ? 'active' : '' ?>" onclick="closeMobileNav()">Announcements</a>
        <a href="customer_account.php" class="nav-tab <?= $current_page == 'customer_account.php' ? 'active' : '' ?>" onclick="closeMobileNav()">Account</a>
    <?php endif; ?>
    <a href="javascript:void(0)" class="nav-tab logout-tab" onclick="triggerLogout()">
        <i class="fas fa-sign-out-alt"></i> Logout
    </a>
</nav>
