<?php
// dashboards/admin_invoices.php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') { 
    header("Location: ../login.php"); 
    exit; 
}
$role = $_SESSION['role'];
$page_title = 'Invoice Management';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title><?= $page_title ?> - E-PAWASS</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/style.css?v=<?= time() ?>">
    <link rel="stylesheet" href="../assets/css/dashboard.css?v=<?= time() ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .invoice-grid {
            display: grid;
            grid-template-columns: 400px 1fr;
            gap: 1.5rem;
            align-items: start;
        }
        @media (max-width: 1024px) {
            .invoice-grid { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>
<div class="app-container">
    <?php include '../components/sidebar.php'; ?>
    <div class="main-content">
        <?php include '../components/header.php'; ?>
        
        <div class="page-content">            

            <div class="invoice-grid">
                <!-- CREATE FORM -->
                <div class="glass-card">
                    <h3 class="card-title" style="border:none; margin-bottom:1.5rem;"><i class="fas fa-plus-circle" style="color:var(--primary-color);"></i> Create Manual Invoice</h3>
                    <!-- Consistent type scale:
                         labels  → 0.7rem uppercase
                         inputs  → 0.875rem
                         accents → 0.875rem bold (bill no., consumption, total)  -->
                    <form id="invoiceForm">
                        <div id="invoiceAlert" class="alert"></div>

                        <!-- Bill Number -->
                        <div class="form-group">
                            <label>Invoice No.</label>
                            <input type="text" name="bill_number" id="bill_number_input" readonly
                                   placeholder="System Generated"
                                   style="background:var(--hover-bg); border-color:var(--border-color); font-weight:700; color:var(--primary-color); cursor:default; opacity:0.9;">
                        </div>

                        <div class="form-group">
                            <label>Select Meter & Customer</label>
                            <select id="meterSelect" name="meter_id" required onchange="setupCalculator()" style="background-color:var(--surface-color); border-color:var(--border-color);">
                                <option value="" data-prev="0">Select a meter...</option>
                            </select>
                        </div>

                        <div style="display:grid; grid-template-columns:1fr 1fr; gap:1rem; margin-bottom:1.25rem;">
                            <div class="form-group" style="margin:0;">
                                <label>Previous Reading</label>
                                <input type="number" step="0.01" name="previous_reading" id="calc_prev" readonly required
                                       style="background:var(--hover-bg); border-color:var(--border-color); opacity:0.8;">
                            </div>
                            <div class="form-group" style="margin:0;">
                                <label>Current Reading</label>
                                <input type="number" step="0.01" name="current_reading" id="calc_curr" oninput="calculateTotal()" required
                                       placeholder="0.00" style="border-color:var(--primary-color); background:#fff;">
                            </div>
                        </div>

                        <div style="margin-bottom:1.25rem;">
                            <label>Cubic Meters Consumed</label>
                            <div id="calc_consumption" style="font-size:0.875rem; font-weight:700; color:var(--text-primary); display:flex; align-items:baseline; gap:4px;">
                                <span id="consumption_value">0.00</span>
                                <span style="font-size:0.75rem; color:var(--text-secondary); font-weight:600;">m³</span>
                            </div>
                        </div>

                        <div style="display:grid; grid-template-columns:1fr 1fr; gap:1rem; margin-bottom:1.25rem;">
                            <div class="form-group" style="margin:0;">
                                <label>Arrears</label>
                                <input type="number" step="0.01" name="arrears" value="0.00" oninput="calculateTotal()" required>
                            </div>
                            <div class="form-group" style="margin:0;">
                                <label>Penalty</label>
                                <input type="number" step="0.01" name="penalty" value="0.00" oninput="calculateTotal()" required>
                            </div>
                        </div>

                        <div style="display:grid; grid-template-columns:1fr 1fr; gap:1rem; margin-bottom:1.25rem;">
                            <div class="form-group" style="margin:0;">
                                <label>Bill Date</label>
                                <input type="date" name="reading_date" id="reading_date" required>
                            </div>
                            <div class="form-group" style="margin:0;">
                                <label>Due Date</label>
                                <input type="date" name="due_date" id="due_date" required>
                            </div>
                        </div>

                        <div class="gradient-card" style="padding:1rem 1.25rem; margin:1.25rem 0; text-align:center; border-radius:14px; box-shadow:0 8px 20px -5px rgba(99,102,241,0.3);">
                            <div style="font-size:0.7rem; opacity:0.9; text-transform:uppercase; letter-spacing:1px; font-weight:700; margin-bottom:0.25rem;">Total Amount Due</div>
                            <div style="font-size:1.25rem; font-weight:800;">₱<span id="live_total">0.00</span></div>
                        </div>

                        <button type="submit" id="submitBtn" class="btn btn-primary btn-lg" style="width:100%;">
                            <i class="fas fa-file-invoice-dollar"></i>
                            Generate Invoice
                        </button>
                    </form>
                </div>

                <!-- RECENT TABLE -->
                <div class="glass-card">
                    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:1.5rem;">
                        <h3 class="card-title" style="border:none; margin:0;"><i class="fas fa-history" style="color:var(--secondary-color);"></i> Recent Billing History</h3>
                        <div style="display:flex; gap:10px;">
                        <div class="search-group" style="margin: 0; min-width: 250px;">
                            <svg class="search-icon-svg" aria-hidden="true" viewBox="0 0 24 24"><g><path d="M21.53 20.47l-3.66-3.66C19.195 15.24 20 13.214 20 11c0-4.97-4.03-9-9-9s-9 4.03-9 9 4.03 9 9 9c2.215 0 4.24-.804 5.808-2.13l3.66 3.66c.147.146.34.22.53.22s.384-.073.53-.22c.293-.293.293-.767 0-1.06zM3.5 11c0-4.135 3.365-7.5 7.5-7.5s7.5 3.365 7.5 7.5-3.365 7.5-7.5 7.5-7.5-3.365-7.5-7.5z"></path></g></svg>
                            <input type="text" id="invoiceSearch" placeholder="Search customer or slip..." class="search-input">
                        </div>
                        </div>
                    </div>
                    <div class="table-responsive">
                        <table id="recentReadingsTable">
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>Slip No.</th>
                                    <th>Customer</th>
                                    <th>Consumption</th>
                                    <th>Total Amount</th>
                                    <th>Status</th>
                                    <th style="text-align:right;">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr><td colspan="7" style="text-align:center; padding:3rem; color:#94a3b8;">Loading billing history...</td></tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Invoice Modal -->
<div class="modal-overlay" id="invoiceModal">
    <div class="modal" style="max-width: 420px; width: 95%; padding: 0; overflow: hidden; border-radius: 24px; border: 1px solid rgba(255,255,255,0.3); backdrop-filter: blur(15px); background: rgba(var(--surface-color-rgb, 255,255,255), 0.9); box-shadow: 0 25px 80px -12px rgba(0, 0, 0, 0.35);">
        <div class="modal-header" style="padding: 1.25rem 1.5rem; margin-bottom: 0; border-bottom: 1px solid var(--border-color); background: transparent; position: sticky; top: 0; z-index: 10; display: flex; justify-content: space-between; align-items: center;">
            <h3 style="margin: 0; font-size: 1.25rem; font-weight: 700; color: var(--text-primary);">Invoice Receipt</h3>
            <div style="display: flex; gap: 12px; align-items: center;">
                <button onclick="printIframeInvoice()" class="btn btn-primary btn-sm"><i class="fas fa-print"></i> Print</button>
                <button class="close-btn" onclick="hideModal('invoiceModal')">&times;</button>
            </div>
        </div>
        <div style="width:100%; height: 75vh; background: rgba(241, 245, 249, 0.5); position: relative;">
            <iframe id="invoiceIframe" src="" style="width: 100%; height: 100%; border: none; display: block;"></iframe>
        </div>
    </div>
</div>

<script src="../assets/js/main.js"></script>
<script>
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

    loadBillingData();
    generateBillNumber();
});

async function generateBillNumber() {
    try {
        const res = await fetch(`../api/admin.php?action=get_next_bill_number&_=${Date.now()}`);
        const data = await res.json();
        if (data.status === 'success') {
            document.getElementById('bill_number_input').value = data.bill_number;
        }
    } catch(e) { console.error("Error generating bill number:", e); }
}

async function loadBillingData() {
    try {
        const res = await fetch(`../api/admin.php?action=get_overview&_=${Date.now()}`);
        const data = await res.json();
        if (data.status === 'success') {
            window.currentWaterRate = data.settings.water_rate;
            
            // Meters select
            const ms = document.getElementById('meterSelect');
            ms.innerHTML = '<option value="" data-prev="0">Select a meter...</option>';
            data.meters.forEach(m => { 
                const displayName = m.username ? `${m.meter_number} - ${m.name} (@${m.username})` : `${m.meter_number} - ${m.name}`;
                ms.innerHTML += `<option value="${m.id}" data-prev="${m.previous_reading}">${displayName}</option>`; 
            });

            renderRecentInvoices(data.recent_readings);
        }
    } catch(e) { console.error("Error loading billing data:", e); }
}

function renderRecentInvoices(readings) {
    const tbody = document.querySelector('#recentReadingsTable tbody');
    if (!tbody) return;
    tbody.innerHTML = '';
    
    if (!readings || readings.length === 0) {
        tbody.innerHTML = '<tr><td colspan="7" style="text-align:center; padding:3rem; color:#94a3b8;">No billing records found.</td></tr>';
        return;
    }

    readings.forEach(r => {
        let badgeClass = 'bg-pending';
        let status = r.bill_status || 'Unpaid';
        
        if (status === 'Paid') badgeClass = 'bg-paid';
        else if (status === 'Overdue') badgeClass = 'bg-overdue';
        else if (status === 'Partially Paid') badgeClass = 'bg-warning';
        
        tbody.innerHTML += `
            <tr>
                <td>${r.reading_date}</td>
                <td style="font-weight:700; color:var(--primary-color);">${r.bill_number || 'N/A'}</td>
                <td style="font-weight:600;">${r.customer_name}</td>
                <td>${parseFloat(r.consumption || 0).toFixed(2)} m³</td>
                <td style="font-weight:700;">₱${parseFloat(r.bill_amount || 0).toLocaleString(undefined, {minimumFractionDigits:2})}</td>
                <td><span class="badge ${badgeClass}">${status}</span></td>
                <td style="text-align:right;">
                    <button onclick="viewInvoice(${r.bill_id})" class="btn btn-primary btn-sm" title="View/Print Invoice">
                        <i class="fas fa-print"></i>
                    </button>
                </td>
            </tr>`;
    });
}

function setupCalculator() {
    const select = document.getElementById('meterSelect');
    const prevInput = document.getElementById('calc_prev');
    const selectedOption = select.options[select.selectedIndex];
    prevInput.value = selectedOption.getAttribute('data-prev') || 0;
    calculateTotal();
}

function calculateTotal() {
    const prev = parseFloat(document.getElementById('calc_prev').value) || 0;
    const curr = parseFloat(document.getElementById('calc_curr').value) || 0;
    const arrears = parseFloat(document.querySelector('input[name="arrears"]').value) || 0;
    // FIX 2: Removed reference to non-existent 'other_charges' input field.
    const penalty = parseFloat(document.querySelector('input[name="penalty"]').value) || 0;
    
    const consumption = Math.max(0, curr - prev);
    const amount = consumption * (window.currentWaterRate || 25);
    const total = amount + arrears + penalty;
    
    document.getElementById('consumption_value').innerText = consumption.toFixed(2);
    document.getElementById('live_total').innerText = total.toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2});
}

document.getElementById('invoiceForm').onsubmit = async (e) => {
    e.preventDefault();
    const btn = e.target.querySelector('button[type="submit"]');
    btn.disabled = true;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin" style="font-size:0.85rem;"></i> Processing...';
    
    try {
        const formData = new FormData(e.target);
        const res = await fetch('../api/admin.php?action=create_manual_invoice', {
            method: 'POST',
            body: formData
        });
        const data = await res.json();
        if (data.status === 'success') {
            await NiceAlert("Invoice created successfully!", "Success", "success");
            location.reload();
        } else {
            document.getElementById('invoiceAlert').className = 'alert error';
            document.getElementById('invoiceAlert').innerText = data.message;
        }
    } catch(err) { console.error(err); }
    btn.disabled = false;
    btn.innerHTML = '<i class="fas fa-file-invoice-dollar" style="font-size:0.85rem;"></i> Generate Invoice';
};

function viewInvoice(id) {
    const iframe = document.getElementById('invoiceIframe');
    iframe.src = `print_invoice.php?id=${id}`;
    showModal('invoiceModal');
}

function printIframeInvoice() {
    const iframe = document.getElementById('invoiceIframe');
    iframe.contentWindow.print();
}

// Search functionality
document.getElementById('invoiceSearch')?.addEventListener('input', (e) => {
    const term = e.target.value.toLowerCase();
    const rows = document.querySelectorAll('#recentReadingsTable tbody tr');
    rows.forEach(row => {
        const text = row.innerText.toLowerCase();
        row.style.display = text.includes(term) ? '' : 'none';
    });
});
</script>
</body>
</html>