<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') { header("Location: ../login.php"); exit; }
$page_title = 'Transaction History';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $page_title ?> - E-PAWASS</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/style.css?v=<?= time() ?>">
    <link rel="stylesheet" href="../assets/css/dashboard.css?v=<?= time() ?>">
    <style>
        .copy-btn {
            cursor: pointer;
            color: var(--text-secondary);
            transition: color 0.2s;
            margin-left: 5px;
        }
        .copy-btn:hover {
            color: var(--primary-color);
        }
        @media print {
            .print-hide { display: none !important; }
            .main-content { margin-left: 0 !important; width: 100% !important; padding: 0 !important; }
            .card { box-shadow: none !important; border: 1px solid #eee !important; }
            body { background: white !important; }
        }
    </style>
</head>
<body>
<div class="app-container">
    <?php include '../components/sidebar.php'; ?>
    
    <div class="main-content">
        <?php include '../components/header.php'; ?>
        
        <div class="page-content">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem;">
                <h2 style="font-size: 1.5rem; font-weight: 700;">Transaction History</h2>
                <div style="display:flex; gap:10px;" class="print-hide">
                    <button class="btn btn-secondary" onclick="window.print()" style="width: auto;"><i class="fas fa-print"></i> Print Report</button>
                    <button class="btn btn-primary" onclick="loadTransactions()" style="width: auto;"><i class="fas fa-sync-alt"></i> Refresh</button>
                </div>
            </div>

            <div class="card" style="border-radius: 20px; overflow: hidden; border: 1px solid rgba(255,255,255,0.4);">
                <div class="table-responsive">
                    <div style="display: flex; gap: 10px; flex-wrap: wrap; padding: 1.5rem; border-bottom: 1px solid var(--border-color);" class="print-hide">
                        <div class="search-group" style="flex: 1; min-width: 250px; margin-bottom: 0;">
                            <svg class="search-icon-svg" aria-hidden="true" viewBox="0 0 24 24"><g><path d="M21.53 20.47l-3.66-3.66C19.195 15.24 20 13.214 20 11c0-4.97-4.03-9-9-9s-9 4.03-9 9 4.03 9 9 9c2.215 0 4.24-.804 5.808-2.13l3.66 3.66c.147.146.34.22.53.22s.384-.073.53-.22c.293-.293.293-.767 0-1.06zM3.5 11c0-4.135 3.365-7.5 7.5-7.5s7.5 3.365 7.5 7.5-3.365 7.5-7.5 7.5-7.5-3.365-7.5-7.5z"></path></g></svg>
                            <input type="text" id="txnSearch" placeholder="Search customer, invoice, or reference..." class="search-input">
                        </div>
                        <select id="txnType" style="padding: 10px; border-radius: 10px; border: 1px solid var(--border-color); background: var(--hover-bg);">
                            <option value="All">All Types</option>
                            <option value="Walk-in">Walk-in</option>
                            <option value="Online">Online</option>
                        </select>
                        <input type="date" id="startDate" title="Start Date" style="padding: 10px; border-radius: 10px; border: 1px solid var(--border-color); background: var(--hover-bg);">
                        <input type="date" id="endDate" title="End Date" style="padding: 10px; border-radius: 10px; border: 1px solid var(--border-color); background: var(--hover-bg);">
                        <button class="btn btn-primary" onclick="loadTransactions()" style="width: auto; padding: 0 25px; border-radius: 10px;">Filter</button>
                    </div>
                    
                    <table id="txnTable">
                        <thead>
                            <tr>
                                <th>Date Paid</th>
                                <th>Customer Name</th>
                                <th>Invoice No.</th>
                                <th>Amount Paid</th>
                                <th>Type</th>
                                <th>Method</th>
                                <th>Reference ID</th>
                                <th>Processed By</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr><td colspan="8" style="text-align:center; padding: 3rem;">
                                <i class="fas fa-spinner fa-spin" style="font-size: 2rem; color: var(--primary-color); margin-bottom: 1rem;"></i>
                                <div>Loading history...</div>
                            </td></tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="../assets/js/main.js"></script>
<script>
document.addEventListener('DOMContentLoaded', loadTransactions);

// Add listener for Enter key on search
document.getElementById('txnSearch').addEventListener('keypress', (e) => {
    if (e.key === 'Enter') loadTransactions();
});

async function loadTransactions() {
    const tbody = document.querySelector('#txnTable tbody');
    try {
        const search = document.getElementById('txnSearch').value;
        const type = document.getElementById('txnType').value;
        const start = document.getElementById('startDate').value;
        const end = document.getElementById('endDate').value;
        
        const url = `../api/admin.php?action=get_transaction_history&limit=500&search=${encodeURIComponent(search)}&type=${type}&start_date=${start}&end_date=${end}`;
        const res = await fetch(url);
        const data = await res.json();
        
        if (data.status === 'success') {
            tbody.innerHTML = '';
            if (!data.transactions || data.transactions.length === 0) {
                tbody.innerHTML = `<tr><td colspan="8" style="text-align:center; padding: 3rem; color: var(--text-secondary);">
                    <i class="fas fa-receipt" style="font-size: 3rem; opacity: 0.2; margin-bottom: 1rem; display: block;"></i>
                    No transactions found matching your criteria.
                </td></tr>`;
                return;
            }
            
            data.transactions.forEach(t => {
                const typeBadge = t.transaction_type === 'Walk-in' 
                    ? '<span class="badge" style="background:#fef3c7; color:#92400e; border: 1px solid rgba(146, 64, 14, 0.1);">Walk-in</span>'
                    : '<span class="badge" style="background:#e0e7ff; color:#3730a3; border: 1px solid rgba(55, 48, 163, 0.1);">Online</span>';
                
                tbody.innerHTML += `
                    <tr>
                        <td style="font-size: 0.85rem;">${new Date(t.date_paid).toLocaleString()}</td>
                        <td style="font-weight: 600; color: var(--text-primary);">${t.customer_name}</td>
                        <td>
                            <code style="background: var(--hover-bg); padding: 2px 6px; border-radius: 4px;">${t.invoice_number}</code>
                            <i class="fas fa-copy copy-btn" onclick="copyToClipboard('${t.invoice_number}', 'Invoice No.')" title="Copy Invoice No."></i>
                        </td>
                        <td style="font-weight: 700; color: var(--primary-color);">₱${parseFloat(t.amount_paid).toFixed(2)}</td>
                        <td>${typeBadge}</td>
                        <td>
                            <span style="font-size: 0.8rem; padding: 4px 10px; border-radius: 20px; font-weight: 500; 
                                background: ${t.payment_method === 'Cash' ? '#dcfce7' : (t.payment_method ? '#e0e7ff' : '#f3f4f6')}; 
                                color: ${t.payment_method === 'Cash' ? '#15803d' : (t.payment_method ? '#3730a3' : '#6b7280')};
                                border: 1px solid rgba(0,0,0,0.05);">
                                <i class="fas ${t.payment_method === 'Cash' ? 'fa-money-bill-wave' : (t.payment_method ? 'fa-mobile-alt' : 'fa-question-circle')}" style="margin-right: 4px; font-size: 0.75rem;"></i>
                                ${t.payment_method || 'Unknown'}
                            </span>
                        </td>
                        <td>
                            <span style="font-size: 0.8rem; color: var(--text-secondary); font-family: monospace;">${t.reference_id || '-'}</span>
                            ${t.reference_id ? `<i class="fas fa-copy copy-btn" onclick="copyToClipboard('${t.reference_id}', 'Reference ID')" title="Copy Reference ID"></i>` : ''}
                        </td>
                        <td>
                            <div style="display: flex; align-items: center; gap: 8px;">
                                <div style="width: 24px; height: 24px; border-radius: 50%; background: var(--primary-color); color: white; display: flex; align-items: center; justify-content: center; font-size: 0.7rem;">
                                    ${t.processed_by_name.charAt(0).toUpperCase()}
                                </div>
                                <span style="font-size: 0.85rem;">${t.processed_by_name}</span>
                            </div>
                        </td>
                    </tr>
                `;
            });
        }
    } catch(e) { 
        console.error(e); 
        tbody.innerHTML = '<tr><td colspan="8" style="text-align:center; color: var(--error-color); padding: 2rem;">Error loading data. Please try again.</td></tr>';
    }
}

function copyToClipboard(text, label) {
    navigator.clipboard.writeText(text).then(() => {
        if (typeof NiceToast === 'function') {
            NiceToast(`${label} copied to clipboard!`);
        } else {
            NiceAlert(`${label} copied!`, 'Success', 'success');
        }
    });
}
</script>
</body>
</html>