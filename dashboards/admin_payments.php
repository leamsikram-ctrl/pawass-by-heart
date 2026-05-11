<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit;
}
$page_title = 'Verify Payments';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $page_title ?> - E-PAWASS</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/style.css?v=<?= time() ?>">
    <link rel="stylesheet" href="../assets/css/dashboard.css?v=<?= time() ?>">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf-autotable/3.5.23/jspdf.plugin.autotable.min.js"></script>
    <style>
        @media print {
            .top-header, .hamburger-btn, .main-nav, .user-actions, .theme-toggle-btn, .btn, .print-hide, .modal-overlay, .dashboard-grid, .greeting-section { display: none !important; }
            .main-content { margin-left: 0 !important; padding: 0 !important; }
            .glass-card { box-shadow: none !important; border: none !important; padding: 0 !important; margin: 0 !important; background: transparent !important; }
            body { background: white !important; padding-top: 0 !important; }
            /* Make sure table is visible */
            #paymentsTable { width: 100% !important; border-collapse: collapse !important; }
            #paymentsTable th, #paymentsTable td { border: 1px solid #ddd !important; padding: 8px !important; text-align: left !important; }
            /* Hide columns with buttons and emojis during print */
            #paymentsTable th:nth-child(7), #paymentsTable td:nth-child(7),
            #paymentsTable th:nth-child(8), #paymentsTable td:nth-child(8),
            #paymentsTable span { display: none !important; }
        }
    </style>
</head>
<body>

<div class="app-container">
    <?php include '../components/sidebar.php'; ?>
    
    <div class="main-content">
        <?php include '../components/header.php'; ?>
        
        <div class="page-content">
            <div id="alertMessage" class="alert"></div>

            <div class="glass-card">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem;">
                    <h3 class="card-title" style="margin: 0; border:none;">Pending Online Payments</h3>
                    <div class="print-hide" style="display:flex; gap:10px; align-items:center;">
                        <div class="search-group" style="margin-bottom: 0;">
                            <svg class="search-icon-svg" aria-hidden="true" viewBox="0 0 24 24"><g><path d="M21.53 20.47l-3.66-3.66C19.195 15.24 20 13.214 20 11c0-4.97-4.03-9-9-9s-9 4.03-9 9 4.03 9 9 9c2.215 0 4.24-.804 5.808-2.13l3.66 3.66c.147.146.34.22.53.22s.384-.073.53-.22c.293-.293.293-.767 0-1.06zM3.5 11c0-4.135 3.365-7.5 7.5-7.5s7.5 3.365 7.5 7.5-3.365 7.5-7.5 7.5-7.5-3.365-7.5-7.5z"></path></g></svg>
                            <input type="text" id="tableSearch" onkeyup="filterTable()" placeholder="Search names or bills..." class="search-input">
                        </div>
                        <button onclick="exportPaymentsToPDF()" class="btn btn-danger btn-sm"><i class="fas fa-file-pdf"></i> Export PDF</button>
                        <button onclick="window.print()" class="btn btn-secondary btn-sm"><i class="fas fa-print"></i> Print List</button>
                    </div>
                </div>
                <div class="table-responsive">
                    <table id="paymentsTable">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Customer Name</th>
                                <th>Method</th>
                                <th>Bill No.</th>
                                <th>Ref Number</th>
                                <th>Amount</th>
                                <th>Proof</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <!-- Loaded via AJAX -->
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Image Modal -->
<div class="modal-overlay" id="imageModal">
    <div class="modal" style="max-width: 600px;">
        <div class="modal-header">
            <h3>Proof of Payment</h3>
            <button class="close-btn">&times;</button>
        </div>
        <div style="text-align:center;">
            <img id="proofImagePreview" src="" alt="Proof" style="max-width:100%; max-height: 400px; border-radius: 8px;">
        </div>
    </div>
</div>

<!-- Rejection Modal -->
<div class="modal-overlay" id="rejectModal" style="z-index: 1000;">
    <div class="modal" style="max-width: 400px; text-align: center;">
        <h3 style="color: #ef4444;">Reject Payment</h3>
        <p>Are you sure you want to reject this payment? This action cannot be undone.</p>
        <div style="display:flex; gap:10px; margin-top:20px;">
            <button class="btn btn-secondary" onclick="hideModal('rejectModal')" style="flex:1;">Cancel</button>
            <button id="confirmRejectBtn" class="btn btn-danger" style="flex:1;">Yes, Reject</button>
        </div>
    </div>
</div>

<script src="../assets/js/main.js"></script>
<script>
let pendingActionId = null;

document.addEventListener('DOMContentLoaded', () => {
    loadPayments();

    const confirmRejectBtn = document.getElementById('confirmRejectBtn');
    if(confirmRejectBtn) {
        confirmRejectBtn.onclick = async function() {
            if (pendingActionId) {
                await handlePaymentAction(pendingActionId, 'reject');
                hideModal('rejectModal');
                pendingActionId = null;
            }
        };
    }
});



function exportPaymentsToPDF() {
    const { jsPDF } = window.jspdf;
    const doc = new jsPDF('l', 'mm', 'a4'); // Landscape orientation
    
    doc.setFontSize(18);
    doc.text('E-PAWASS Pending Payments Report', 14, 20);
    doc.setFontSize(11);
    doc.setTextColor(100);
    doc.text(`Generated by: Admin`, 14, 30);
    doc.text(`Date: ${new Date().toLocaleDateString()}`, 14, 35);

    // Get data from current list
    const items = [];
    document.querySelectorAll('#paymentsTable tbody tr').forEach(row => {
        if (row.cells.length > 1) { // Skip "No pending payments" row
            const date = row.cells[0].innerText;
            const customer = row.cells[1].innerText;
            const method = row.cells[2].innerText;
            const billNo = row.cells[3].innerText.replace('', '').trim();
            const refNo = row.cells[4].innerText.replace('', '').trim();
            const amount = row.cells[5].innerText;
            items.push([date, customer, method, billNo, refNo, amount]);
        }
    });

    if (items.length === 0) {
        showToast("No data to export.");
        return;
    }

    doc.autoTable({
        head: [['Date', 'Customer Name', 'Method', 'Bill No.', 'Ref Number', 'Amount']],
        body: items,
        startY: 45,
        theme: 'grid',
        headStyles: { fillColor: '#6366f1' }
    });

    doc.save(`pawass_pending_payments_${new Date().getTime()}.pdf`);
}

async function loadPayments() {
    try {
        const res = await fetch('../api/admin.php?action=get_pending_payments');
        const data = await res.json();
        
        const tbody = document.querySelector('#paymentsTable tbody');
        tbody.innerHTML = '';
        
        if (!data.payments || data.payments.length === 0) {
            tbody.innerHTML = '<tr><td colspan="7" style="text-align:center;">No pending payments found.</td></tr>';
            return;
        }

        data.payments.forEach(p => {
            tbody.innerHTML += `
                <tr>
                    <td>${p.payment_date}</td>
                    <td>${p.customer_name}</td>
                    <td><span class="badge bg-pending">${p.payment_method}</span></td>
                    <td><!-- Feature 5: Copy-to-Clipboard -->
                        ${p.bill_number} 
                        <span onclick="copyText('${p.bill_number}', this)" style="cursor:pointer; background:var(--hover-bg); color:var(--text-primary); border-radius:4px; padding:2px 6px; font-size:0.75rem;" title="Copy to clipboard"><i class="fas fa-copy"></i></span>
                    </td>
                    <td>
                        ${p.reference_number}
                        <span onclick="copyText('${p.reference_number}', this)" style="cursor:pointer; background:var(--hover-bg); color:var(--text-primary); border-radius:4px; padding:2px 6px; font-size:0.75rem;" title="Copy to clipboard"><i class="fas fa-copy"></i></span>
                    </td>
                    <td>₱${parseFloat(p.amount).toFixed(2)}</td>
                    <td><button class="btn btn-primary btn-sm btn-view-proof" data-img="../assets/uploads/${p.proof_image}">View</button></td>
                    <td>
                        <button class="btn btn-success btn-sm action-btn" data-id="${p.id}" data-action="approve">Approve</button>
                        <button class="btn btn-danger btn-sm action-btn" data-id="${p.id}" data-action="reject">Reject</button>
                    </td>
                </tr>
            `;
        });

        document.querySelectorAll('.btn-view-proof').forEach(btn => {
            btn.addEventListener('click', function() {
                document.getElementById('proofImagePreview').src = this.dataset.img;
                showModal('imageModal');
            });
        });

        document.querySelectorAll('.action-btn').forEach(btn => {
            btn.addEventListener('click', async function() {
                const id = this.dataset.id;
                const action = this.dataset.action;
                
                if (action === 'reject') {
                    pendingActionId = id;
                    showModal('rejectModal');
                } else {
                    if (await NiceConfirm(`Are you sure you want to approve this payment?`, 'Approve Payment', 'question')) {
                        await handlePaymentAction(id, action);
                    }
                }
            });
        });

    } catch (e) {
        console.error("Failed to load data", e);
    }
}

async function handlePaymentAction(paymentId, actionType) {
    const alertBox = document.getElementById('alertMessage');
    try {
        const formData = new FormData();
        formData.append('payment_id', paymentId);
        formData.append('action_type', actionType);

        const res = await fetch('../api/admin.php?action=process_payment', {
            method: 'POST',
            body: formData
        });
        const result = await res.json();
        
        if (result.status === 'success') {
            showToast(`Payment successfully ${actionType}d.`);
            alertBox.style.display = 'none';
            loadPayments(); // Reload table
        } else {
            alertBox.className = 'alert error';
            alertBox.innerText = result.message || 'An error occurred';
            alertBox.style.display = 'block';
        }
    } catch(e) {
        alertBox.className = 'alert error';
        alertBox.innerText = 'Network error.';
        alertBox.style.display = 'block';
    }
}

// Feature 4: Live Table Search Function
function filterTable() {
    let input = document.getElementById("tableSearch").value.toLowerCase();
    let rows = document.querySelectorAll("#paymentsTable tbody tr");

    rows.forEach(row => {
        let rowText = row.textContent.toLowerCase();
        row.style.display = rowText.includes(input) ? "" : "none";
    });
}

// Feature 3: Auto-refresh "No-Reload" Metrics
setInterval(() => {
    if (typeof loadPayments === 'function') {
        const searchVal = document.getElementById("tableSearch") ? document.getElementById("tableSearch").value : '';
        // Only auto refresh if not actively searching
        if(!searchVal) loadPayments();
    }
}, 15000); // refresh every 15s
</script>
</body>
</html>
