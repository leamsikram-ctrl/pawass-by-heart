<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'customer') {
    header("Location: ../login.php");
    exit;
}
$page_title = 'My Bills - E-PAWASS';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $page_title ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/style.css?v=<?= time() ?>">
    <link rel="stylesheet" href="../assets/css/dashboard.css?v=<?= time() ?>">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf-autotable/3.5.23/jspdf.plugin.autotable.min.js"></script>
    <style>
        /* ═══════════════════════════════════════════════════
           DESIGN TOKENS — single source of truth
        ════════════════════════════════════════════════════ */
        :root {
            --card-radius     : 30px;
            --card-padding    : 2rem;
            --card-gap        : 1.5rem;
            --primary-blue    : #1e3a8a; /* Sapphire */
            --accent-blue     : #3b82f6; /* Azure */
            --card-shadow     : 0 10px 30px rgba(30, 58, 138, 0.08);
            --card-shadow-hover: 0 15px 40px rgba(30, 58, 138, 0.12);
            --input-radius    : 16px;
            --input-padding   : 1rem 1.25rem;
            --border-color    : rgba(30, 58, 138, 0.15);
        }

        /* ═══════════════════════════════════════════════════
           BASE CARD — every surface uses this
        ════════════════════════════════════════════════════ */
        .c-card {
            background    : rgba(255, 255, 255, 0.85);
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
            border-radius : var(--card-radius);
            padding       : var(--card-padding);
            box-shadow    : var(--card-shadow);
            border        : 1px solid rgba(255, 255, 255, 0.5);
            position      : relative;
            overflow      : hidden;
            transition    : all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }

        .c-card > * { position: relative; z-index: 2; }

        .c-card--hover:hover {
            transform  : translateY(-5px);
            box-shadow : var(--card-shadow-hover);
            border-color: rgba(59, 130, 246, 0.3);
        }

        .row-overdue { background-color: rgba(30, 58, 138, 0.05) !important; color: var(--primary-blue); }
        [data-theme="dark"] .row-overdue { background-color: rgba(59, 130, 246, 0.1) !important; color: #f8fafc; }

        .table-responsive {
            border-radius: 20px;
            overflow: hidden;
            border: 1px solid var(--border-color);
            background: white;
        }

        th {
            background: var(--primary-blue);
            text-transform: uppercase;
            font-size: 0.75rem;
            letter-spacing: 1px;
            font-weight: 800;
            color: white;
            padding: 1.25rem 1rem !important;
        }
    </style>
</head>
<body>
    <div class="page-bubbles" id="pageBubbles"></div>
    <script>
        // Generate global page bubbles
        const bubbleContainer = document.getElementById('pageBubbles');
        for (let i = 0; i < 15; i++) {
            const bubble = document.createElement('span');
            const size = Math.random() * 60 + 20 + 'px';
            bubble.style.width = size;
            bubble.style.height = size;
            bubble.style.left = Math.random() * 100 + '%';
            bubble.style.animationDuration = Math.random() * 10 + 10 + 's';
            bubble.style.animationDelay = Math.random() * 5 + 's';
            bubbleContainer.appendChild(bubble);
        }
    </script>
    <div class="app-container">
        <?php include '../components/sidebar.php'; ?>
        <div class="main-content">
            <?php include '../components/header.php'; ?>
            <div class="page-content">
                <div class="c-card">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem;">
                        <div>
                            <h2 style="font-weight: 800; font-size: 1.5rem; margin:0; color: var(--text-primary);">Billing & Invoices</h2>
                            <p style="color: var(--text-secondary); font-size: 0.85rem; margin-top: 0.25rem;">Settle outstanding balances</p>
                        </div>
                        <div class="print-hide">
                            <button onclick="exportTableToPDF()" class="btn btn-primary" style="font-size: 0.8rem; height: 38px;">
                                <i class="fas fa-file-pdf"></i> Export PDF
                            </button>
                        </div>
                    </div>
                    <div class="table-responsive">
                        <table id="billsTable" class="responsive-table">
                            <thead>
                                <tr>
                                    <th>Bill No.</th>
                                    <th>Bill Date</th>
                                    <th>Due Date</th>
                                    <th>Consumption</th>
                                    <th>Amount Due</th>
                                    <th>Status</th>
                                    <th class="print-hide">Action</th>
                                </tr>
                            </thead>
                            <tbody></tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Payment Modal -->
    <div class="modal-overlay" id="paymentModal" onclick="if(event.target===this) hideModal('paymentModal')">
        <div class="modal" style="max-width: 480px; padding: 2rem; border-radius: 24px;">
            <div class="modal-header" style="margin-bottom: 1.5rem;">
                <div>
                    <h3 id="paymentModalTitle" style="font-weight: 800; font-size: 1.25rem; color: var(--text-primary); margin:0;">Settle Payment</h3>
                    <p style="font-size: 0.8rem; color: var(--text-secondary); margin-top: 2px;">Submit your proof of payment for verification</p>
                </div>
                <button class="close-btn" onclick="hideModal('paymentModal')" style="background: var(--hover-bg); width: 32px; height: 32px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 1rem;">&times;</button>
            </div>
            <form id="paymentForm">
                <input type="hidden" id="pay_bill_id" name="bill_id">
                <div id="paymentAlert" class="alert"></div>
                
                <div class="glass-card" style="margin-bottom: 1.5rem; padding: 1.25rem; background: var(--primary-gradient); color: white; border: none; box-shadow: var(--shadow-lg);">
                    <div style="font-size: 0.75rem; opacity: 0.8; text-transform: uppercase; font-weight: 700; letter-spacing: 0.5px;">Amount to Pay</div>
                    <div style="display: flex; align-items: baseline; gap: 4px; margin-top: 4px;">
                        <span style="font-size: 1.2rem; font-weight: 500;">₱</span>
                        <input type="number" id="pay_amount" name="amount" readonly 
                               style="background: transparent; border: none; color: white; font-size: 2rem; font-weight: 800; width: 100%; padding: 0; outline: none; cursor: default;">
                    </div>
                </div>

                <div class="form-group">
                    <label style="font-size: 0.75rem; font-weight: 700; text-transform: uppercase; color: var(--text-secondary); letter-spacing: 0.5px; margin-bottom: 0.5rem; display: block;">Payment Method</label>
                    <select id="payment_method" name="payment_method" required onchange="updatePaymentLabel(this.value)" 
                            style="width: 100%; padding: 0.875rem; border-radius: 12px; border: 1px solid var(--border-color); background: var(--hover-bg); color: var(--text-primary); font-weight: 600;">
                        <option value="GCash">GCash</option>
                        <option value="Maya">Maya</option>
                        <option value="Bank Transfer">Bank Transfer</option>
                    </select>
                </div>

                <div id="bank_info_container" style="margin-bottom: 1.5rem; padding: 1rem; border-radius: 12px; display: none; background: rgba(99, 102, 241, 0.05); border: 1px solid rgba(99, 102, 241, 0.1);">
                    <div style="font-size: 0.7rem; color: var(--primary-color); font-weight: 700; text-transform: uppercase; margin-bottom: 4px;">Send payment to:</div>
                    <div id="bank_account_number" style="font-size: 1.1rem; font-weight: 800; color: var(--text-primary); letter-spacing: 0.5px;"></div>
                </div>

                <div class="form-group">
                    <label id="ref_label" for="reference_number" style="font-size: 0.75rem; font-weight: 700; text-transform: uppercase; color: var(--text-secondary); letter-spacing: 0.5px; margin-bottom: 0.5rem; display: block;">Reference Number</label>
                    <input type="text" id="reference_number" name="reference_number" required placeholder="Enter txn ID" 
                           style="width: 100%; padding: 0.875rem; border-radius: 12px; border: 1px solid var(--border-color); background: var(--surface-color); color: var(--text-primary);">
                </div>

                <div class="form-group" style="margin-bottom: 2rem;">
                    <label style="font-size: 0.75rem; font-weight: 700; text-transform: uppercase; color: var(--text-secondary); letter-spacing: 0.5px; margin-bottom: 0.5rem; display: block;">Proof of Payment</label>
                    <div style="position: relative;">
                        <input type="file" id="proof_image" name="proof_image" accept="image/png, image/jpeg" required onchange="previewImage(event, 'paymentImagePreview')" 
                               style="position: absolute; opacity: 0; width: 100%; height: 100%; cursor: pointer; z-index: 2;">
                        <div style="padding: 1rem; border: 2px dashed var(--border-color); border-radius: 12px; text-align: center; background: var(--hover-bg);">
                            <i class="fas fa-cloud-upload-alt" style="font-size: 1.5rem; color: var(--primary-color); margin-bottom: 4px;"></i>
                            <div style="font-size: 0.8rem; font-weight: 600; color: var(--text-primary);">Upload Screenshot</div>
                            <div style="font-size: 0.7rem; color: var(--text-secondary);">PNG or JPG only</div>
                        </div>
                    </div>
                    <img id="paymentImagePreview" style="display:none; width:100%; margin-top:1rem; border-radius:12px; box-shadow: var(--shadow); max-height: 180px; object-fit: contain; border: 1px solid var(--border-color);">
                </div>

                <button type="submit" class="btn btn-primary" id="submitPaymentBtn" style="width: 100%; height: 52px; border-radius: 14px; font-weight: 700; font-size: 1rem;">
                    Confirm & Submit Payment
                </button>
            </form>
        </div>
    </div>

    <!-- Invoice Modal -->
    <div class="modal-overlay" id="invoiceModal" onclick="if(event.target===this) hideModal('invoiceModal')">
        <div class="modal" style="max-width: 520px; padding: 1.5rem; border-radius: 24px;">
            <div class="modal-header" style="margin-bottom: 1rem; border-bottom: 1px solid var(--border-color); padding-bottom: 1rem;">
                <div>
                    <h3 style="font-weight: 800; font-size: 1.25rem; color: var(--text-primary); margin:0;">Invoice Receipt</h3>
                    <p style="font-size: 0.8rem; color: var(--text-secondary); margin-top: 2px;">Official bill and service details</p>
                </div>
                <div style="display: flex; gap: 8px;">
                    <button onclick="printIframeInvoice()" class="btn btn-primary" style="width: auto; height: 36px; padding: 0 1rem; font-size: 0.8rem; border-radius: 10px;">
                        <i class="fas fa-print"></i> Print
                    </button>
                    <button class="close-btn" onclick="hideModal('invoiceModal')" style="background: var(--hover-bg); width: 32px; height: 32px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 1rem;">&times;</button>
                </div>
            </div>
            <div style="width: 100%; height: 70vh; background: #f8fafc; border-radius: 16px; overflow: hidden; border: 1px solid var(--border-color); position: relative;">
                <iframe id="invoiceIframe" src="" style="width: 100%; height: 100%; border: none;"></iframe>
            </div>
        </div>
    </div>

    <script src="../assets/js/main.js"></script>
    <script>
        window.bankAccounts = {};
        document.addEventListener('DOMContentLoaded', loadBillingData);

        function updatePaymentLabel(method) {
            document.getElementById('ref_label').innerText = method + ' Reference Number';
            const bankContainer = document.getElementById('bank_info_container');
            const bankNumber = document.getElementById('bank_account_number');
            if (window.bankAccounts && window.bankAccounts[method]) {
                bankNumber.innerText = window.bankAccounts[method];
                bankContainer.style.display = 'block';
            } else {
                bankContainer.style.display = 'none';
            }
        }

        function previewImage(event, previewId) {
            var reader = new FileReader();
            var imageField = document.getElementById(previewId);
            reader.onload = function() { imageField.src = reader.result; imageField.style.display = "block"; }
            if (event.target.files[0]) reader.readAsDataURL(event.target.files[0]);
        }

        document.getElementById('paymentForm').addEventListener('submit', async function(e) {
            e.preventDefault();
            const btn = document.getElementById('submitPaymentBtn');
            btn.disabled = true;
            try {
                const res = await fetch('../api/customer.php?action=upload_payment', { method: 'POST', body: new FormData(this) });
                const result = await res.json();
                if (result.status === 'success') {
                    NiceToast('Payment submitted for verification.', 'success');
                    hideModal('paymentModal');
                    loadBillingData();
                } else {
                    NiceAlert(result.message, 'Payment Error', 'error');
                }
            } catch (e) { NiceAlert('Error processing payment.', 'Network Error', 'error'); }
            btn.disabled = false;
        });

        async function loadBillingData() {
            try {
                const res = await fetch(`../api/customer.php?action=get_data&_=${Date.now()}`);
                const data = await res.json();
                if (data.status === 'error') return;

                window.bankAccounts = data.bank_accounts;
                const billsBody = document.querySelector('#billsTable tbody');
                billsBody.innerHTML = '';
                let today = new Date().toISOString().split('T')[0];

                if (!data.bills || data.bills.length === 0) {
                    billsBody.innerHTML = '<tr><td colspan="7" style="text-align:center; padding: 3rem; color: var(--text-secondary);">No invoices found.</td></tr>';
                } else {
                    data.bills.forEach(b => {
                        let isOverdue = (b.status === 'Overdue' || (b.status === 'Unpaid' && b.due_date && b.due_date < today));
                        
                        let statusHtml = '';
                        if (b.status === 'Paid') {
                            statusHtml = '<span class="badge" style="background:#d1fae5; color:#065f46; border:1px solid #10b98133; font-weight:700;">Paid</span>';
                        } else if (isOverdue) {
                            statusHtml = '<span class="badge" style="background:rgba(30, 58, 138, 0.1); color:var(--primary-blue); border:1px solid rgba(30, 58, 138, 0.2); font-weight:700;">Overdue</span>';
                        } else if (b.status === 'For Verification') {
                            statusHtml = '<span class="badge" style="background:rgba(59, 130, 246, 0.1); color:var(--accent-blue); border:1px solid rgba(59, 130, 246, 0.2); font-weight:700;">Verifying</span>';
                        } else {
                            statusHtml = `<span class="badge" style="background:#f1f5f9; color:var(--text-secondary); border:1px solid #cbd5e1; font-weight:700;">${b.status}</span>`;
                        }
                        
                        let amountColor = isOverdue ? '#ef4444' : 'var(--primary-color)';
                        let balanceHtml = (parseFloat(b.balance_due) < parseFloat(b.total_amount) && parseFloat(b.balance_due) > 0) 
                            ? `<div style="font-size:0.7rem; color:var(--text-secondary); margin-top:2px; font-weight:500;">Bal: ₱${parseFloat(b.balance_due).toLocaleString(undefined, {minimumFractionDigits:2})}</div>` 
                            : '';
                        let printBtn = `<button class="btn btn-secondary" style="padding: 0.35rem 0.75rem; font-size: 0.75rem; border-radius:8px;" onclick="showInvoiceModal(${b.id})"><i class="far fa-file-alt"></i> View</button>`;
                        let payBtn = (b.status === 'Unpaid' || b.status === 'Overdue') ? 
                                    `<button class="btn btn-primary" style="padding: 0.35rem 0.75rem; font-size: 0.75rem; border-radius:8px; margin-right:6px;" onclick="openPaymentModal(${b.id}, ${b.balance_due})">Pay Now</button>` : '';
                        
                        billsBody.innerHTML += `<tr style="transition: background 0.2s;">
                            <td data-label="Bill No." style="font-weight:600; color:var(--text-primary);">#${b.bill_number}</td>
                            <td data-label="Bill Date">${b.bill_date}</td>
                            <td data-label="Due Date">${b.due_date}</td>
                            <td data-label="Consumption" style="font-weight:600;">${b.consumption || 0} <small>m³</small></td>
                            <td data-label="Amount Due" style="font-weight:800; font-size:1.05rem; color:${amountColor}; line-height:1.2;">
                                ₱${parseFloat(b.total_amount || 0).toLocaleString(undefined, {minimumFractionDigits:2})}
                                ${balanceHtml}
                            </td>
                            <td data-label="Status">${statusHtml}</td>
                            <td data-label="Action" class="print-hide">${payBtn}${printBtn}</td>
                        </tr>`;
                    });
                }
            } catch (e) { console.error(e); }
        }
        function openPaymentModal(id, amount) {
            document.getElementById('pay_bill_id').value = id;
            document.getElementById('pay_amount').value = amount;
            updatePaymentLabel(document.getElementById('payment_method').value);
            document.getElementById('paymentModal').classList.add('active');
        }
        function showInvoiceModal(id) {
            document.getElementById('invoiceIframe').src = 'print_invoice.php?id=' + id;
            document.getElementById('invoiceModal').classList.add('active');
        }
        function printIframeInvoice() {
            const iframe = document.getElementById('invoiceIframe');
            if (iframe && iframe.contentWindow) {
                iframe.contentWindow.print();
            }
        }

        function exportTableToPDF() {
            const { jsPDF } = window.jspdf;
            const doc = new jsPDF();
            doc.setFontSize(18);
            doc.text('E-PAWASS Billing Report', 14, 20);
            doc.setFontSize(11);
            doc.setTextColor(100);
            const customerName = document.getElementById('header_user_name')?.innerText || 'Customer';
            doc.text(`Customer: ${customerName}`, 14, 30);
            doc.text(`Date Generated: ${new Date().toLocaleDateString()}`, 14, 35);
            doc.autoTable({
                html: '#billsTable',
                startY: 45,
                theme: 'grid',
                headStyles: { fillStyle: '#6366f1', textColor: 255 },
                columns: [
                    { header: 'Bill No.', dataKey: 'bill_no' },
                    { header: 'Bill Date', dataKey: 'bill_date' },
                    { header: 'Due Date', dataKey: 'due_date' },
                    { header: 'Consumption', dataKey: 'consumption' },
                    { header: 'Amount Due', dataKey: 'amount' },
                    { header: 'Status', dataKey: 'status' }
                ],
                didParseCell: function (data) { if (data.column.index === 6) return false; }
            });
            doc.save(`pawass_bills_${new Date().getTime()}.pdf`);
        }
        function hideModal(id) { document.getElementById(id).classList.remove('active'); }
    </script>
</body>
</html>
