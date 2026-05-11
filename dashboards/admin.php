<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit;
}
$role = $_SESSION['role'];
$page_title = 'Admin Dashboard';
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title><?= $page_title ?> - E-PAWASS</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/style.css?v=<?= time() ?>">
    <link rel="stylesheet" href="../assets/css/dashboard.css?v=<?= time() ?>">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf-autotable/3.5.23/jspdf.plugin.autotable.min.js"></script>
    <style>
        .trend-up {
            color: #28a745;
            font-size: 0.85em;
            font-weight: bold;
            background: #e6f4ea;
            padding: 3px 8px;
            border-radius: 12px;
        }

        .trend-down {
            color: #dc3545;
            font-size: 0.85em;
            font-weight: bold;
            background: #fce8e8;
            padding: 3px 8px;
            border-radius: 12px;
        }

        @media print {

            .sidebar,
            .top-header,
            .top-navbar,
            .nav-tab,
            .print-hide,
            .user-actions {
                display: none !important;
            }

            .main-content {
                margin-left: 0 !important;
                padding: 0 !important;
            }

            .card {
                box-shadow: none;
                border: 1px solid #000;
            }

            body {
                background: white;
            }
        }
    </style>
</head>

<body>
    <div class="app-container">
        <?php include '../components/sidebar.php'; ?>
        <div class="main-content">
            <?php include '../components/header.php'; ?>

            <div class="page-content">
                    <!-- DASHBOARD TAB -->
                <div id="dashboard" class="tab-content active">
                    <!-- PREMIUM GREETING SECTION -->
                    <?php
                    $hour = date('H');
                    $greeting_time = ($hour < 12) ? "Good Morning" : (($hour < 17) ? "Good Afternoon" : "Good Evening");
                    $display_name = $_SESSION['full_name'] ?? $_SESSION['username'];
                    $first_name = ucfirst(strtolower(explode(' ', trim($display_name))[0]));
                    ?>
                    <div class="premium-greeting-section">
                        <div class="greeting-label">
                            <span class="pulse-dot"></span>
                            <span><?= $greeting_time ?></span>
                        </div>
                        <h1 class="interactive-title" id="interactiveGreeting">
                            <!-- Letters will be injected by JS for interactivity -->
                            Welcome Back, <?= htmlspecialchars($first_name) ?>!
                        </h1>
                        <p class="greeting-desc">Here's what's happening with your utility system today.</p>
                    </div>

                    <!-- TOP STATS ROW -->
                    <div
                        style="display: grid; grid-template-columns: repeat(4, 1fr); gap: 1.5rem; margin-bottom: 2rem;">
                        <div class="gradient-card">
                            <div class="stat-label-light">Total Revenue</div>
                            <div class="stat-val-large" id="stat_revenue_new" style="font-size: 1.8rem;">₱0.00</div>
                            <div class="stat-label-light">Total collected to date</div>
                        </div>
                        <div class="gradient-card">
                            <div class="stat-label-light">Unpaid Bills</div>
                            <div class="stat-val-large" id="stat_unpaid_new" style="font-size: 1.8rem;">0</div>
                            <div class="stat-label-light">Requires follow-up</div>
                        </div>
                        <div class="gradient-card">
                            <div class="stat-label-light">Today's Collection</div>
                            <div class="stat-val-large" id="stat_today_new" style="font-size: 1.8rem;">₱0.00</div>
                            <div class="stat-label-light">Real-time daily total</div>
                        </div>
                        <div class="gradient-card">
                            <div class="stat-label-light">System Consumption</div>
                            <div class="stat-val-large" id="stat_consumption_new" style="font-size: 1.8rem;">0 m³</div>
                            <div style="display:flex; justify-content:space-between; align-items:center; opacity:0.9; font-size:0.8rem;">
                                <span>Total usage to date</span>
                                <span><i class="fas fa-tachometer-alt"></i> <span id="statMeters_new">0</span> Meters</span>
                            </div>
                        </div>
                    </div>

                    <!-- MAIN DETAIL GRID (2 COLUMNS) -->
                    <div class="dashboard-grid" style="grid-template-columns: 1.8fr 1fr; gap: 1rem;">
                        <!-- LEFT COLUMN: VISUALS & LOGS -->
                        <div style="display: flex; flex-direction: column; gap: 1rem;">
                            <div class="glass-card" style="flex: 1;">
                                <h3 class="card-title" style="border:none;">Revenue & Consumption Trend</h3>
                                <canvas id="trendChart" style="max-height: 450px;"></canvas>
                            </div>

                            <div class="glass-card">
                                <div
                                    style="display:flex; justify-content:space-between; align-items:center; margin-bottom:1.5rem;">
                                    <h3 class="card-title" style="border:none; margin:0;">Recent Activities</h3>
                                    <button onclick="exportActivitiesToPDF()" class="btn btn-primary"
                                        style="background:#ef4444; padding: 0.4rem 0.8rem; font-size: 0.75rem; width:auto; border:none; color:white; border-radius:15px;"><i
                                            class="fas fa-file-pdf"></i> Export PDF</button>
                                </div>
                                <div id="recentActivitiesList">
                                    <div style="text-align:center; color:#94a3b8; padding:2rem;">Loading activities...
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- RIGHT COLUMN: STATUS & SETTINGS -->
                        <div style="display: flex; flex-direction: column; gap: 1rem;">
                            <div class="glass-card" style="text-align:center;">
                                <h3 class="card-title" style="border:none; justify-content:center;">Collection
                                    Efficiency</h3>
                                <div class="progress-blob-container">
                                    <div class="progress-blob"></div>
                                    <div class="progress-value" id="stat_efficiency_new">0%</div>
                                </div>
                                <p style="color:#64748b; font-size:0.9rem; margin-top:1rem;">Target: 95% efficiency</p>
                            </div>

                            <div class="glass-card">
                                <h3 class="card-title" style="border:none; margin-bottom:1rem;">System Settings</h3>
                                <form id="settingsForm">
                                    <div id="settingsAlert" class="alert"></div>
                                    <div style="display:grid; grid-template-columns: 1fr 1fr; gap:10px;">
                                        <div class="form-group">
                                            <label style="font-size:0.75rem;">Base Rate (₱/m³)</label>
                                            <input type="number" step="0.01" id="water_rate" name="water_rate" required
                                                style="padding:0.5rem; font-size:0.9rem;">
                                        </div>
                                        <div class="form-group">
                                            <label style="font-size:0.75rem;">Penalty (₱)</label>
                                            <input type="number" step="0.01" id="penalty_rate" name="penalty_rate"
                                                required style="padding:0.5rem; font-size:0.9rem;">
                                        </div>
                                    </div>
                                    <div class="form-group">
                                        <label style="font-size:0.75rem;">GCash Account Number</label>
                                        <input type="text" id="gcash_number" name="gcash_number"
                                            style="padding:0.5rem; font-size:0.9rem;">
                                    </div>
                                    <div class="form-group">
                                        <label style="font-size:0.75rem;">Maya Account Number</label>
                                        <input type="text" id="maya_number" name="maya_number"
                                            style="padding:0.5rem; font-size:0.9rem;">
                                    </div>
                                    <div class="form-group">
                                        <label style="font-size:0.75rem;">Bank Transfer Info (e.g. BDO 123-4567)</label>
                                        <textarea id="bank_transfer_info" name="bank_transfer_info" rows="2"
                                            style="padding:0.5rem; font-size:0.9rem; width:100%; border-radius:8px; border:1px solid var(--border-soft);"></textarea>
                                    </div>
                                    <button type="submit" class="btn btn-primary"
                                        style="width:100%; font-size:0.8rem; padding:0.6rem; margin-top:0.5rem;">Update
                                        Rates & Accounts</button>
                                </form>
                            </div>

                            <div class="glass-card">
                                <div
                                    style="display:flex; justify-content:space-between; align-items:center; margin-bottom:1.5rem;">
                                    <h3 class="card-title" style="border:none; margin:0;">Recent Complaints</h3>
                                    <button onclick="switchTab('complaints')"
                                        style="background:none; border:none; color:#a855f7; font-weight:600; cursor:pointer; font-size:0.85rem;">View
                                        all</button>
                                </div>
                                <div id="recentComplaintsList">
                                    <div style="text-align:center; color:#94a3b8; padding:2rem;">No new complaints</div>
                                </div>
                            </div>
                        </div>
                    </div>


                </div>



                <!-- WALK-INS TAB -->
                <div id="walkins" class="tab-content" style="display:none;">
                    <div class="glass-card">
                        <div
                            style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem;">
                            <h3 class="card-title" style="margin: 0; border:none;">Pending Bills (Cash Payment)</h3>
                            <button onclick="window.print()" class="btn btn-primary"
                                style="width:auto; background:#4b5563;"> Print List</button>
                        </div>
                        <div class="table-responsive">
                            <table id="billsTable">
                                <thead>
                                    <tr>
                                        <th>Bill No.</th>
                                        <th>Customer</th>
                                        <th>Amount</th>
                                        <th>Action</th>
                                    </tr>
                                </thead>
                                <tbody></tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- COMPLAINTS TAB -->
                <div id="complaints" class="tab-content" style="display:none;">
                    <div class="dashboard-grid" style="grid-template-columns: 1fr 1fr;">
                        <div class="glass-card">
                            <h3 class="card-title" style="color: var(--error-color); border-bottom-color: #fee2e2;">
                                Unresolved / Processing</h3>
                            <div class="table-responsive">
                                <table id="unresolvedComplaintsTable">
                                    <thead>
                                        <tr>
                                            <th>Date</th>
                                            <th>Customer</th>
                                            <th>Subject</th>
                                            <th>Image</th>
                                            <th>Status</th>
                                            <th>Action</th>
                                        </tr>
                                    </thead>
                                    <tbody></tbody>
                                </table>
                            </div>
                        </div>
                        <div class="glass-card">
                            <h3 class="card-title" style="color: var(--success-color); border-bottom-color: #dcfce3;">
                                Resolved History</h3>
                            <div class="table-responsive">
                                <table id="resolvedComplaintsTable">
                                    <thead>
                                        <tr>
                                            <th>Date</th>
                                            <th>Customer</th>
                                            <th>Subject</th>
                                            <th>Status</th>
                                        </tr>
                                    </thead>
                                    <tbody></tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- ANNOUNCEMENTS TAB -->
                <div id="announcements" class="tab-content" style="display:none;">
                    <div class="dashboard-grid" style="grid-template-columns: 350px 1fr;">
                        <div class="glass-card">
                            <h3 class="card-title">Post Announcement</h3>
                            <form id="announceFormTab">
                                <div id="announceAlertTab" class="alert"></div>
                                <div class="form-group">
                                    <label>Title</label>
                                    <input type="text" name="title" required placeholder="Announcement headline">
                                </div>
                                <div class="form-group">
                                    <label>Content</label>
                                    <textarea name="content" rows="6" required
                                        placeholder="Detailed message for customers..."></textarea>
                                </div>
                                <button type="submit" class="btn btn-primary" style="width:100%;">Post
                                    Announcement</button>
                            </form>
                        </div>
                        <div class="glass-card">
                            <h3 class="card-title" style="border:none;">Announcement History</h3>
                            <div class="table-responsive">
                                <table id="announcementsTable">
                                    <thead>
                                        <tr>
                                            <th>Date</th>
                                            <th>Title</th>
                                            <th>Content</th>
                                            <th style="text-align:right;">Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody></tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- MODALS -->
    <!-- Edit Reading Modal -->
    <div class="modal-overlay" id="editReadingModal">
        <div class="modal" style="max-width: 400px;">
            <div class="modal-header">
                <h3>Edit/Fix Meter Reading</h3><button class="close-btn"
                    onclick="hideModal('editReadingModal')">&times;</button>
            </div>
            <form id="editReadingForm">
                <input type="hidden" id="edit_reading_id" name="reading_id">
                <div id="editReadingAlert" class="alert"></div>
                <div class="form-group"><label>Previous Reading (m³)</label><input type="number" id="edit_prev_reading"
                        readonly style="background:#e2e8f0; border:none;"></div>
                <div class="form-group"><label>New Current Reading (m³)</label><input type="number" step="0.01"
                        name="new_current_reading" id="edit_curr_reading" required oninput="calcEditBill()"></div>
                <div class="form-group"><label>Water Rate (₱)</label><input type="number" id="edit_water_rate" readonly
                        style="background:#e2e8f0; border:none;"></div>
                <p style="font-weight:bold; color:var(--primary-color);">New Calculated Bill Amount: ₱<span
                        id="edit_live_bill">0.00</span></p>
                <button type="submit" class="btn btn-primary">Save Correction</button>
            </form>
        </div>
    </div>

    <!-- Complaint Response Modal -->
    <div class="modal-overlay" id="complaintModal">
        <div class="modal" style="max-width: 500px; max-height: 85vh; overflow-y: auto; padding: 0;">
            <div class="modal-header" style="position: sticky; top: 0; background: var(--surface-color); z-index: 10; padding: 1.5rem; border-bottom: 1px solid var(--border-color); margin-bottom: 0;">
                <h3 style="margin:0;">Respond to Complaint</h3><button class="close-btn"
                    onclick="hideModal('complaintModal')">&times;</button>
            </div>
            <div class="modal-body" style="padding: 1.5rem;">
                <div id="complaintDetails"
                    style="margin-bottom: 1.5rem; padding-bottom: 1rem; border-bottom: 1px solid var(--border-color);">
                    <p><strong>Customer:</strong> <span id="comp_customer"></span></p>
                    <p><strong>Subject:</strong> <span id="comp_subject"></span></p>
                    <p><strong>Description:</strong></p>
                    <p id="comp_desc"
                        style="background: var(--hover-bg); padding: 0.75rem; border-radius: 8px; margin-top: 0.5rem;">
                    </p>
                    <div id="comp_img_container"></div>
                </div>
                <form id="complaintResponseForm">
                    <input type="hidden" id="comp_id" name="complaint_id">
                    <div class="form-group"><label>Edit Subject (if needed)</label><input type="text"
                            id="comp_edit_subject" name="subject" required></div>
                    <div class="form-group"><label>Edit Description (if needed)</label><textarea id="comp_edit_desc"
                            name="description" rows="3" required></textarea></div>
                    <div class="form-group"><label>Your Response / Staff Update</label><textarea name="response"
                            id="comp_response" rows="4" required placeholder="Type your response here..."></textarea>
                    </div>
                    <div style="display:flex; gap:10px;">
                        <button type="button" class="btn btn-primary" style="width: 50%; background:#3b82f6;"
                            onclick="markAsProcessing()">Processing</button>
                        <button type="submit" class="btn btn-primary" style="width: 50%;">Resolve</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Edit Announcement Modal -->
    <div class="modal-overlay" id="editAnnModal">
        <div class="modal">
            <div class="modal-header">
                <h3>Edit Announcement</h3><button class="close-btn" onclick="hideModal('editAnnModal')">&times;</button>
            </div>
            <div id="editAnnAlert" class="alert"></div>
            <form id="editAnnForm">
                <input type="hidden" name="id" id="edit_ann_id">
                <div class="form-group"><label>Title</label><input type="text" name="title" id="edit_ann_title"
                        required></div>
                <div class="form-group"><label>Content</label><textarea name="content" id="edit_ann_content" rows="5"
                        required></textarea></div>
                <button type="submit" class="btn btn-primary">Update Announcement</button>
            </form>
        </div>
    </div>

    <!-- Invoice Modal -->
    <div class="modal-overlay" id="invoiceModal">
        <div class="modal"
            style="max-width: 420px; width: 95%; padding: 0; overflow: hidden; border-radius: 24px; border: 1px solid rgba(255,255,255,0.3); backdrop-filter: blur(15px); background: rgba(var(--surface-color-rgb, 255,255,255), 0.9); box-shadow: 0 25px 80px -12px rgba(0, 0, 0, 0.35);">
            <div class="modal-header"
                style="padding: 1.25rem 1.5rem; margin-bottom: 0; border-bottom: 1px solid var(--border-color); background: transparent; position: sticky; top: 0; z-index: 10; display: flex; justify-content: space-between; align-items: center;">
                <h3 style="margin: 0; font-size: 1.25rem; font-weight: 700; color: var(--text-primary);">Invoice Receipt
                </h3>
                <div style="display: flex; gap: 12px; align-items: center;">
                    <button onclick="printIframeInvoice()" class="btn btn-primary"
                        style="padding: 0.5rem 1rem; font-size: 0.85rem; width: auto; background: var(--primary-color); border:none; border-radius:10px;"><i
                            class="fas fa-print"></i> Print</button>
                    <button class="close-btn" onclick="hideModal('invoiceModal')"
                        style="position: static; font-size: 1.5rem; color: var(--text-secondary);">&times;</button>
                </div>
            </div>
            <div style="width:100%; height: 75vh; background: rgba(241, 245, 249, 0.5); position: relative;">
                <iframe id="invoiceIframe" src=""
                    style="width: 100%; height: 100%; border: none; display: block;"></iframe>
            </div>
        </div>
    </div>


    <script src="../assets/js/main.js"></script>
    <script>
        const USER_ROLE = '<?= $role ?>';

        document.addEventListener('DOMContentLoaded', () => {
            // Init Dates
            const rDate = document.getElementById('reading_date');
            if (rDate) rDate.valueAsDate = new Date();
            const dDate = document.getElementById('due_date');
            if (dDate) {
                let due = new Date();
                due.setDate(due.getDate() + 15);
                dDate.valueAsDate = due;
            }

            loadDashboardData();
            loadAnnouncements();

            // Interactive Typography Logic
            const greetingEl = document.getElementById('interactiveGreeting');
            if (greetingEl) {
                const text = greetingEl.innerText;
                greetingEl.innerHTML = text.split('').map(char => {
                    if (char === ' ') return ' ';
                    return `<span>${char}</span>`;
                }).join('');
            }

            // Check for specific tab in URL or default to dashboard
            const urlParams = new URLSearchParams(window.location.search);
            const tab = urlParams.get('tab') || 'dashboard';
            switchTab(tab);
        });


        function switchTab(tabId) {
            console.log("Switching to tab:", tabId);
            document.querySelectorAll('.nav-tab').forEach(t => t.classList.remove('active'));
            document.querySelectorAll('.tab-content').forEach(c => {
                c.classList.remove('active');
                c.style.display = 'none';
            });

            const activeTabLink = document.querySelector(`.nav-tab[data-tab="${tabId}"]`);
            if (activeTabLink) activeTabLink.classList.add('active');

            const targetContent = document.getElementById(tabId);
            if (targetContent) {
                targetContent.classList.add('active');
                targetContent.style.display = 'block';
            }
        }
        window.switchTab = switchTab;

        function exportActivitiesToPDF() {
            const { jsPDF } = window.jspdf;
            const doc = new jsPDF();

            doc.setFontSize(18);
            doc.text('E-PAWASS Recent Activities Report', 14, 20);
            doc.setFontSize(11);
            doc.setTextColor(100);
            doc.text(`Generated by: Admin`, 14, 30);
            doc.text(`Date: ${new Date().toLocaleDateString()}`, 14, 35);

            // Get data from current list
            const items = [];
            document.querySelectorAll('#recentActivitiesList .activity-item').forEach(item => {
                const name = item.querySelector('.activity-name').innerText;
                const info = item.querySelector('.activity-time').innerText;
                const status = item.querySelector('.activity-status').innerText;
                items.push([name, info, status]);
            });

            doc.autoTable({
                head: [['Customer Name', 'Details (Date • Bill No.)', 'Status']],
                body: items,
                startY: 45,
                theme: 'grid',
                headStyles: { fillColor: '#6366f1' }
            });

            doc.save(`pawass_activities_${new Date().getTime()}.pdf`);
        }

        async function loadDashboardData() {
            try {
                const res = await fetch(`../api/admin.php?action=get_overview&_=${Date.now()}`);
                const data = await res.json();

                if (data.status === 'success') {
                    const { stats, settings } = data;

                    // Update UI Stats
                    document.getElementById('stat_revenue_new').innerText = `₱${parseFloat(stats.revenue).toLocaleString()}`;
                    document.getElementById('stat_unpaid_new').innerText = stats.unpaid_count;
                    document.getElementById('stat_efficiency_new').innerText = `${stats.efficiency}%`;
                    document.getElementById('statMeters_new').innerText = stats.total_meters;
                    document.getElementById('stat_today_new').innerText = `₱${parseFloat(stats.total_collections).toLocaleString()}`;
                    document.getElementById('stat_consumption_new').innerText = `${parseFloat(stats.total_consumption || 0).toLocaleString()} m³`;

                    // Update Settings Inputs
                    const settingFields = {
                        'water_rate': settings.water_rate,
                        'penalty_rate': settings.penalty_rate,
                        'gcash_number': settings.gcash_number || '',
                        'maya_number': settings.maya_number || '',
                        'bank_transfer_info': settings.bank_transfer_info || ''
                    };

                    Object.entries(settingFields).forEach(([id, val]) => {
                        const el = document.getElementById(id);
                        if (el) el.value = val;
                    });

                    window.currentWaterRate = settings.water_rate;

                    // Update Shared UI Components
                    renderWalkins(data.pending_bills);
                    renderComplaints(data.complaints);
                    renderRecentActivities(data.recent_readings);
                    renderDashboardComplaints(data.complaints);
                    renderTrendChart(data.revenue_trend, data.consumption_trend);
                }
            } catch (e) { console.error("Error loading dashboard data:", e); }
        }

        function renderRecentActivities(readings) {
            const container = document.getElementById('recentActivitiesList');
            if (!container) return;

            if (readings.length === 0) {
                container.innerHTML = '<div style="text-align:center; color:#94a3b8; padding:2rem;">No recent activities</div>';
                return;
            }

            container.innerHTML = readings.slice(0, 5).map(r => `
        <div class="activity-item">
            <div class="activity-icon" style="overflow:hidden; background:${r.bill_status === 'Paid' ? '#ecfdf5' : '#fff7ed'}; color:${r.bill_status === 'Paid' ? '#059669' : '#ea580c'};">
                ${r.profile_picture ? `<img src="../assets/uploads/profiles/${r.profile_picture}" style="width:100%; height:100%; object-fit:cover;">` : (r.bill_status === 'Paid' ? '<i class="fas fa-money-bill-wave"></i>' : '<i class="fas fa-file-invoice"></i>')}
            </div>
            <div class="activity-info">
                <div class="activity-name">${r.customer_name}</div>
                <div class="activity-time">${r.reading_date} • ${r.bill_number}</div>
            </div>
            <div class="activity-status" style="background:${r.bill_status === 'Paid' ? '#dcfce3' : '#ffedd5'}; color:${r.bill_status === 'Paid' ? '#15803d' : '#9a3412'};">
                ${r.bill_status}
            </div>
        </div>
    `).join('');
        }

        function renderDashboardComplaints(complaints) {
            const container = document.getElementById('recentComplaintsList');
            if (!container) return;

            const pending = complaints.filter(c => c.status !== 'Resolved').slice(0, 4);

            if (pending.length === 0) {
                container.innerHTML = '<div style="text-align:center; color:#94a3b8; padding:2rem;">No pending complaints</div>';
                return;
            }

            container.innerHTML = pending.map(c => `
        <div class="activity-item">
            <div class="activity-icon" style="overflow:hidden; background:#f1f5f9;">
                ${c.profile_picture ? `<img src="../assets/uploads/profiles/${c.profile_picture}" style="width:100%; height:100%; object-fit:cover;">` : '<i class="fas fa-user"></i>'}
            </div>
            <div class="activity-info">
                <div class="activity-name">${c.name}</div>
                <div class="activity-time" style="max-width:180px; overflow:hidden; text-overflow:ellipsis; white-space:nowrap;">${c.subject}</div>
            </div>
        </div>
    `).join('');
        }

        let myTrendChart = null;
        function renderTrendChart(revenueTrend, consumptionTrend) {
            const chartEl = document.getElementById('trendChart');
            if (!chartEl) return;
            const ctx = chartEl.getContext('2d');
            if (myTrendChart) myTrendChart.destroy();

            // consumptionTrend is newest first from API, so reverse it
            const sortedTrend = [...consumptionTrend].reverse();
            const labels = sortedTrend.map(c => {
                const d = new Date(c.month + '-01');
                return d.toLocaleString('default', { month: 'short', year: 'numeric' });
            });
            
            const consData = sortedTrend.map(c => parseFloat(c.total_consumption));

            // Map Revenue to the same months
            const revMap = {};
            revenueTrend.forEach(r => revMap[r.month] = parseFloat(r.total_revenue));
            const revData = sortedTrend.map(c => revMap[c.month] || 0);
            
            myTrendChart = new Chart(ctx, {
                type: 'line',
                data: {
                    labels: labels,
                    datasets: [
                        {
                            label: 'Revenue (₱)',
                            data: revData,
                            borderColor: '#a855f7',
                            backgroundColor: 'rgba(168, 85, 247, 0.1)',
                            fill: true,
                            tension: 0.4,
                            yAxisID: 'y',
                            pointRadius: 4,
                            pointHoverRadius: 6
                        },
                        {
                            label: 'Consumption (m³)',
                            data: consData,
                            borderColor: '#3b82f6',
                            backgroundColor: 'rgba(59, 130, 246, 0.05)',
                            fill: true,
                            tension: 0.4,
                            yAxisID: 'y1',
                            pointRadius: 4,
                            pointHoverRadius: 6
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    interaction: {
                        mode: 'index',
                        intersect: false,
                    },
                    plugins: { 
                        legend: { 
                            display: true, 
                            position: 'top', 
                            labels: { 
                                color: '#64748b', 
                                font: { weight: '600', size: 11 },
                                usePointStyle: true,
                                padding: 20
                            } 
                        },
                        tooltip: {
                            backgroundColor: 'rgba(255, 255, 255, 0.9)',
                            titleColor: '#1e293b',
                            bodyColor: '#64748b',
                            borderColor: '#e2e8f0',
                            borderWidth: 1,
                            padding: 12,
                            boxPadding: 6,
                            usePointStyle: true,
                            callbacks: {
                                label: function(context) {
                                    let label = context.dataset.label || '';
                                    if (label) label += ': ';
                                    if (context.parsed.y !== null) {
                                        label += context.datasetIndex === 0 
                                            ? '₱' + context.parsed.y.toLocaleString() 
                                            : context.parsed.y.toLocaleString() + ' m³';
                                    }
                                    return label;
                                }
                            }
                        }
                    },
                    scales: {
                        y: { 
                            type: 'linear', display: true, position: 'left',
                            grid: { borderDash: [5, 5], color: '#f1f5f9' }, 
                            ticks: { 
                                color: '#a855f7',
                                callback: value => '₱' + value.toLocaleString()
                            },
                            title: { display: false }
                        },
                        y1: { 
                            type: 'linear', display: true, position: 'right',
                            grid: { display: false }, 
                            ticks: { 
                                color: '#3b82f6',
                                callback: value => value.toLocaleString() + ' m³'
                            },
                            title: { display: false }
                        },
                        x: { 
                            grid: { display: false }, 
                            ticks: { color: '#94a3b8', font: { size: 10 } } 
                        }
                    }
                }
            });
        }



        function renderWalkins(bills) {
            const tbody = document.querySelector('#billsTable tbody');
            if (!tbody) return;
            tbody.innerHTML = bills.map(b => `
        <tr>
            <td>${b.bill_number} <span class="badge badge-${b.status.toLowerCase().replace(' ', '-')}">${b.status}</span></td>
            <td>${b.name}</td><td>₱${parseFloat(b.total_amount).toFixed(2)}</td>
            <td><button class="btn btn-success" onclick="processWalkin(${b.id}, ${b.total_amount})" style="background:#22c55e; color:white; padding:0.25rem 0.5rem; font-size:0.75rem;">Paid</button></td>
        </tr>
    `).join('');
        }

        function renderComplaints(complaints) {
            const unresolvedBody = document.querySelector('#unresolvedComplaintsTable tbody');
            const resolvedBody = document.querySelector('#resolvedComplaintsTable tbody');
            if (!unresolvedBody || !resolvedBody) return;

            unresolvedBody.innerHTML = '';
            resolvedBody.innerHTML = '';

            complaints.forEach(c => {
                let imgHtml = '';
                if (c.description && c.description.includes('[IMG:')) {
                    const match = c.description.match(/\[IMG:(.*?)\]/);
                    if (match) imgHtml = `<img src="../assets/uploads/complaints/${match[1]}" style="width:40px; height:40px; object-fit:cover; border-radius:4px; cursor:pointer;" onclick="window.open(this.src)">`;
                }

                if (c.status === 'Resolved') {
                    resolvedBody.innerHTML += `<tr><td>${c.created_at.split(' ')[0]}</td><td>${c.name}</td><td>${c.subject}</td><td><span class="badge bg-paid">Resolved</span></td></tr>`;
                } else {
                    let statusBadge = `<span class="badge" style="background:${c.status === 'Processing' ? '#3b82f6' : '#ef4444'}; color:white;">${c.status}</span>`;
                    unresolvedBody.innerHTML += `<tr>
                <td>${c.created_at.split(' ')[0]}</td><td>${c.name}</td><td>${c.subject}</td><td>${imgHtml}</td><td>${statusBadge}</td>
                <td><button class="btn btn-primary" style="padding:0.25rem 0.5rem; font-size:0.75rem;" onclick='openComplaintModal(${JSON.stringify(c).replace(/'/g, "&apos;")})'>Respond</button></td>
            </tr>`;
                }
            });
        }

        // Actions
        async function processWalkin(id, amount) {
            if (!await NiceConfirm('Confirm walk-in cash payment?', 'Payment Confirmation', 'question')) return;
            const fd = new FormData(); fd.append('bill_id', id); fd.append('amount', amount);
            try {
                const res = await fetch('../api/admin.php?action=process_walkin', { method: 'POST', body: fd });
                const d = await res.json();
                if (d.status === 'success') { showToast('Payment successful!'); loadDashboardData(); }
                else showToast(d.message || 'Error updating payment.');
            } catch (e) { showToast('Network error.'); }
        }

        function openComplaintModal(complaint) {
            document.getElementById('comp_id').value = complaint.id;
            document.getElementById('comp_customer').innerText = complaint.name;
            document.getElementById('comp_subject').innerText = complaint.subject;
            document.getElementById('comp_edit_subject').value = complaint.subject;

            let desc = complaint.description || '';
            let match = desc.match(/\[IMG:(.*?)\]/);
            let imgContainer = document.getElementById('comp_img_container');
            imgContainer.innerHTML = '';
            if (match) {
                desc = desc.replace(match[0], '');
                imgContainer.innerHTML = `<img src="../assets/uploads/complaints/${match[1]}" style="max-width:100%; border-radius:8px; margin-top:10px; cursor:pointer;" onclick="window.open(this.src)">`;
            }
            document.getElementById('comp_desc').innerText = desc;
            document.getElementById('comp_edit_desc').value = desc.trim();
            document.getElementById('comp_response').value = '';
            showModal('complaintModal');
        }

        document.getElementById('settingsForm').addEventListener('submit', async function (e) {
            e.preventDefault();
            const res = await fetch('../api/admin.php?action=update_settings', { method: 'POST', body: new FormData(this) });
            const data = await res.json();
            showToast(data.status === 'success' ? 'Updated successfully.' : 'Failed to update.');
            if (data.status === 'success') loadDashboardData();
        });


        document.getElementById('complaintResponseForm').addEventListener('submit', async function (e) {
            e.preventDefault();
            const fd = new FormData(this); fd.append('status', 'Resolved');
            const res = await fetch('../api/admin.php?action=update_complaint', { method: 'POST', body: fd });
            const d = await res.json();
            if (d.status === 'success') { showToast('Resolved.'); hideModal('complaintModal'); loadDashboardData(); }
        });

        async function markAsProcessing() {
            const fd = new FormData(document.getElementById('complaintResponseForm'));
            fd.append('status', 'Processing');
            const res = await fetch('../api/admin.php?action=update_complaint', { method: 'POST', body: fd });
            const d = await res.json();
            if (d.status === 'success') { showToast('Processing.'); hideModal('complaintModal'); loadDashboardData(); }
        }

        // Announcement Logic
        async function loadAnnouncements() {
            const res = await fetch('../api/announcements.php?action=list');
            const data = await res.json();
            const tbody = document.querySelector('#announcementsTable tbody');
            if (data.status === 200) {
                tbody.innerHTML = data.data.map(ann => `
            <tr>
                <td>${new Date(ann.created_at).toLocaleDateString()}</td><td>${ann.title}</td>
                <td style="max-width:300px; overflow:hidden; text-overflow:ellipsis; white-space:nowrap;">${ann.content}</td>
                <td style="text-align:right;">
                    <button class="btn btn-primary" style="padding:0.25rem 0.75rem; font-size:0.75rem; width:auto;" onclick='editAnnouncement(${JSON.stringify(ann).replace(/'/g, "&apos;")})'>Edit</button>
                </td>
            </tr>
        `).join('');
            }
        }

        function editAnnouncement(ann) {
            document.getElementById('edit_ann_id').value = ann.id;
            document.getElementById('edit_ann_title').value = ann.title;
            document.getElementById('edit_ann_content').value = ann.content;
            showModal('editAnnModal');
        }

        document.getElementById('editAnnForm').addEventListener('submit', async (e) => {
            e.preventDefault();
            const res = await fetch('../api/announcements.php?action=update', { method: 'PUT', body: JSON.stringify(Object.fromEntries(new FormData(e.target))), headers: { 'Content-Type': 'application/json' } });
            const result = await res.json();
            if (result.status === 200) { showToast('Updated.'); hideModal('editAnnModal'); loadAnnouncements(); }
        });

        document.getElementById('announceFormTab').addEventListener('submit', async function (e) {
            e.preventDefault();
            const fd = new FormData(this);
            const res = await fetch('../api/announcements.php?action=add', {
                method: 'POST',
                body: JSON.stringify(Object.fromEntries(fd)),
                headers: { 'Content-Type': 'application/json' }
            });
            const result = await res.json();
            if (result.status === 201) {
                showToast('Announcement posted!');
                this.reset();
                loadAnnouncements();
            } else {
                showToast(result.message || 'Failed to post announcement.');
            }
        });

        async function deleteAnnouncement(id) {
            if (!await NiceConfirm('Delete this announcement?', 'Delete Confirmation', 'warning')) return;
            const res = await fetch(`../api/announcements.php?action=delete&id=${id}`, { method: 'DELETE' });
            if ((await res.json()).status === 200) loadAnnouncements();
        }

        // Utils
        function showInvoiceModal(id) { document.getElementById('invoiceIframe').src = 'print_invoice.php?id=' + id; showModal('invoiceModal'); }

        function printIframeInvoice() {
            const iframe = document.getElementById('invoiceIframe');
            if (iframe && iframe.contentWindow) {
                iframe.contentWindow.print();
            }
        }
        function showModal(id) { document.getElementById(id).classList.add('active'); }
        function hideModal(id) { document.getElementById(id).classList.remove('active'); }

    </script>
</body>

</html>