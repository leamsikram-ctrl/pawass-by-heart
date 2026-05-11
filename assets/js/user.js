// assets/js/user.js

let currentUser = null;

document.addEventListener('DOMContentLoaded', async () => {
    // Authenticate routing
    currentUser = await checkAuth(false);
    if (!currentUser) return;
    
    // Admin trying to access user dashboard should probably just see it, 
    // but typically they stay on admin. That's fine.

    document.getElementById('userNameDisplay').textContent = currentUser.full_name;

    // Load initial data
    loadBills();
    loadPayments();
    loadComplaints();
    loadAnnouncements();
    loadSettings();
    updateStatusBanner();

    // Populate profile form
    document.getElementById('profFullName').value = currentUser.full_name;
    document.getElementById('profContact').value = currentUser.contact_info || '';
    document.getElementById('profAddress').value = currentUser.address || '';

    const statusBadge = document.getElementById('profStatus');
    if (statusBadge) {
        const status = currentUser.status || 'active';
        statusBadge.textContent = status.toUpperCase();
        statusBadge.className = `badge badge-${status === 'disconnected' ? 'danger' : status === 'inactive' ? 'processing' : 'paid'}`;
    }
});

async function refreshDashboard() {
    try {
        const res = await apiFetch('customer.php?action=get_data');
        if (res.status === 'success') {
            renderBills(res.bills);
            renderPayments(res.payments_history);
            renderComplaints(res.complaints);
            renderAnnouncements(res.announcements);
            updateSummaryStats(res.summary_stats);
            
            if (res.profile) {
                document.getElementById('profFullName').value = res.profile.name;
                document.getElementById('profContact').value = res.profile.contact_number || '';
                document.getElementById('profAddress').value = res.profile.address || '';
            }
            
            if (res.rates && res.rates.water_rate) {
                document.getElementById('calcRate').value = res.rates.water_rate;
            }
        }
    } catch (e) {
        console.error("Dashboard refresh failed", e);
    }
}

// Tab Switching
function switchTab(tabId, element) {
    document.querySelectorAll('.tab-content').forEach(el => el.style.display = 'none');
    document.getElementById(`${tabId}-section`).style.display = 'block';

    document.querySelectorAll('.sidebar-menu a').forEach(el => el.classList.remove('active'));
    element.classList.add('active');
}

// Format Date
function formatDate(dateStr) {
    return new Date(dateStr).toLocaleDateString('en-US', {
        year: 'numeric', month: 'short', day: 'numeric'
    });
}

function closeModal(id) {
    document.getElementById(id).classList.remove('active');
}

function updateStatusBanner(bills = []) {
    const banner = document.getElementById('statusBanner');
    if (!banner) return;

    const isDisconnected = currentUser.status === 'disconnected';
    const overdueBills = bills.filter(b => b.status === 'pending' && new Date(b.due_date) < new Date());

    if (isDisconnected) {
        banner.style.display = 'block';
        banner.className = 'status-banner status-disconnected';
        banner.textContent = 'Your account is currently DISCONNECTED due to unpaid bills. Please contact support or pay outstanding bills to restore service.';
    } else if (overdueBills.length) {
        banner.style.display = 'block';
        banner.className = 'status-banner status-overdue';
        banner.textContent = `You have ${overdueBills.length} overdue bill(s). Please pay as soon as possible to avoid service disconnection.`;
    } else {
        banner.style.display = 'none';
    }
}

// --- Bills ---
function renderBills(bills) {
    const tbody = document.querySelector('#billsTable tbody');
    if (!tbody) return;
    tbody.innerHTML = '';

    if (!bills || !bills.length) {
        tbody.innerHTML = '<tr><td colspan="5" class="text-center">No bills found.</td></tr>';
        return;
    }

    bills.forEach(bill => {
        const totalAmount = parseFloat(bill.total_amount);
        const tr = document.createElement('tr');
        tr.innerHTML = `
            <td>${bill.bill_number}</td>
            <td class="font-weight-bold">₱${totalAmount.toFixed(2)}</td>
            <td>${formatDate(bill.due_date)}</td>
            <td>
                <span class="badge badge-${bill.status.toLowerCase().replace(' ', '-')}">${bill.status}</span>
            </td>
            <td>
                <button class="btn btn-outline" style="padding: 0.25rem 0.5rem" title="View Invoice" onclick="viewInvoice(${bill.id})"><i class="fa-solid fa-receipt"></i> View</button>
                ${(bill.status === 'Unpaid' || bill.status === 'Overdue' || bill.status === 'Partially Paid') 
                    ? `<button class="btn btn-primary" style="padding: 0.25rem 0.5rem; margin-left: 0.3rem;" onclick="openPaymentModal(${bill.id}, '${bill.bill_number}', ${bill.balance_due})"><i class="fa-solid fa-credit-card"></i> Pay Online</button>` 
                    : ''}
            </td>
        `;
        tbody.appendChild(tr);
    });
    updateStatusBanner(bills);
}

async function openPaymentModal(billId, billNumber, amount) {
    // Standardizing on the existing modal-based flow where possible, 
    // but keeping this function robust as a fallback/alternative.
    const method = await NiceAlert(`Please use the 'Pay Now' buttons in the billing table to settle invoices via our secure payment portal.`, "Online Payment", "info");
    
    // If the user still wants to use this legacy flow, we'd need a custom modal.
    // For now, we will guide them to the billing table which has the integrated modal.
    if (typeof switchTab === 'function') switchTab('bills', document.querySelector('[data-tab="bills"]'));
}

    // Create form data for the API
    const formData = new FormData();
    formData.append('bill_id', billId);
    formData.append('amount', amount);
    formData.append('payment_method', method);
    formData.append('reference_number', ref);
    
    // We'd ideally have a file input here, but since we cannot change UI, 
    // we trigger the API call. Proof image is usually mandatory in the backend.
    // For this implementation, we will assume a placeholder or alert the user.
    await NiceAlert("Please select your proof of payment screenshot in the next step.", "Upload Required", "info");
    const fileInput = document.createElement('input');
    fileInput.type = 'file';
    fileInput.onchange = async (e) => {
        formData.append('proof_image', e.target.files[0]);
        try {
            const res = await apiFetch('customer.php?action=upload_payment', 'POST', formData);
            if (res.status === 'success') {
                showToast('Payment submitted for verification!');
                refreshDashboard();
            } else {
                showToast(res.message, 'error');
            }
        } catch (err) {
            showToast('Payment submission failed.', 'error');
        }
    };
    fileInput.click();


function renderPayments(payments) {
    const tbody = document.querySelector('#paymentsTable tbody');
    if (!tbody) return;
    tbody.innerHTML = '';

    if (!payments || !payments.length) {
        tbody.innerHTML = '<tr><td colspan="5" class="text-center">No payment history found.</td></tr>';
        return;
    }

    payments.forEach(payment => {
        const tr = document.createElement('tr');
        tr.innerHTML = `
            <td>${formatDate(payment.payment_date)}</td>
            <td>${payment.bill_number || 'N/A'}</td>
            <td>₱${parseFloat(payment.amount_paid).toFixed(2)}</td>
            <td>${payment.payment_method}</td>
            <td>${payment.reference_number || 'N/A'}</td>
        `;
        tbody.appendChild(tr);
    });
}

async function viewInvoice(id) {
    try {
        const res = await apiFetch(`bills.php?action=receipt&id=${id}`);
        const bill = res.data;
        
        const content = document.getElementById('receiptContent');
        
        let fromMo = '', fromDay = '', toMo = '', toDay = '', toYear = '';
        if (bill.period_start) {
            const d = new Date(bill.period_start);
            fromMo = d.getMonth() + 1;
            fromDay = d.getDate();
        }
        if (bill.period_end) {
            const d = new Date(bill.period_end);
            toMo = d.getMonth() + 1;
            toDay = d.getDate();
            toYear = d.getFullYear().toString().slice(-2);
        }
        
        const totalAmountDue = parseFloat(bill.amount) + parseFloat(bill.arrears || 0) + parseFloat(bill.other_charges || 0) + parseFloat(bill.penalty || 0);

        content.innerHTML = `
            <div style="text-align: center; margin-bottom: 20px; text-transform: uppercase;">
                <h2 style="margin:0; font-size: 1.2rem; font-weight: bold;">Panaon Water Supply System</h2>
                <h3 style="margin:0; font-size: 1rem;">(E-PAWASS) LGU OPERATED</h3>
                <p style="margin:0; font-size: 0.9rem;">Panaon, Misamis Occidental</p>
                <div style="text-align: right; font-weight: bold; margin-top: 10px; font-size: 1.1rem; border: 1px solid #000; display: inline-block; padding: 2px 5px; float: right;">
                    WATER BILL NO. ${bill.id.toString().padStart(6, '0')}
                </div>
                <div style="clear: both;"></div>
            </div>
            
            <div style="margin-bottom: 15px; font-size: 0.95rem; line-height: 1.4;">
                <div style="display: flex;">
                    <div style="width: 150px;">Consumer's Name:</div>
                    <div style="border-bottom: 1px solid #000; flex: 1;"><strong>${bill.full_name}</strong></div>
                </div>
                <div style="display: flex; margin-top: 5px;">
                    <div style="width: 150px;">Service Address:</div>
                    <div style="border-bottom: 1px solid #000; flex: 1;">${bill.address || ''}</div>
                </div>
                <div style="display: flex; margin-top: 5px;">
                    <div style="width: 150px;">Account Number:</div>
                    <div style="border-bottom: 1px solid #000; flex: 1;">${bill.meter_number || ''}</div>
                </div>
            </div>

            <div style="display: flex; border: 1px solid #000;">
                <!-- Left Column (Notice) -->
                <div style="width: 25%; border-right: 1px solid #000; padding: 10px; text-align: center; font-size: 0.8rem; display: flex; flex-direction: column;">
                    <strong style="margin-bottom: 5px;">IMPORTANT NOTICE</strong>
                    <p style="text-align: justify; margin-bottom: 15px; text-transform: uppercase; font-size: 0.75rem;">Please pay this bill on or before due date to avoid penalty and or disconnection</p>
                    <div style="border-bottom: 1px solid #000; margin-bottom: 5px;">CUTTING / PADLOCK DATE</div>
                    <div style="border-bottom: 1px solid #000; height: 30px; margin-bottom: 10px; display: flex; align-items: center; justify-content: center; font-weight: bold;">
                        ${bill.disconnection_date ? new Date(bill.disconnection_date).toLocaleDateString() : ''}
                    </div>
                    <div style="margin-top: auto;">
                        <div style="border-bottom: 1px solid #000; height: 30px; margin-bottom: 2px;"></div>
                        Signature of Collector
                    </div>
                </div>
                
                <!-- Right Column (Table) -->
                <div style="width: 75%; display: flex; flex-direction: column;">
                    <!-- Period Row -->
                    <div style="display: flex; border-bottom: 1px solid #000; text-align: center;">
                        <div style="flex: 1; border-right: 1px solid #000; padding: 2px;">SERVICE</div>
                        <div style="flex: 1; border-right: 1px solid #000; padding: 2px;">FROM</div>
                        <div style="width: 40px; border-right: 1px solid #000; padding: 2px;">MO.</div>
                        <div style="width: 40px; border-right: 1px solid #000; border-bottom: 1px solid #000; padding: 2px;">${fromMo}</div>
                        <div style="width: 40px; border-right: 1px solid #000; padding: 2px;">DAY</div>
                        <div style="width: 40px; border-right: 1px solid #000; border-bottom: 1px solid #000; padding: 2px;">${fromDay}</div>
                        <div style="flex: 1; border-right: 1px solid #000; padding: 2px;">TO</div>
                        <div style="width: 40px; border-right: 1px solid #000; padding: 2px;">MO.</div>
                        <div style="width: 40px; border-right: 1px solid #000; border-bottom: 1px solid #000; padding: 2px;">${toMo}</div>
                        <div style="width: 40px; border-right: 1px solid #000; padding: 2px;">DAY</div>
                        <div style="width: 40px; border-right: 1px solid #000; border-bottom: 1px solid #000; padding: 2px;">${toDay}</div>
                        <div style="width: 40px; border-right: 1px solid #000; padding: 2px;">YEAR</div>
                        <div style="width: 40px; border-bottom: 1px solid #000; padding: 2px;">${toYear}</div>
                    </div>
                    
                    <!-- Reading Row -->
                    <div style="display: flex; border-bottom: 1px solid #000; text-align: center; font-size: 0.85rem;">
                        <div style="flex: 1; border-right: 1px solid #000; padding: 5px; display: flex; align-items: center; justify-content: center;">READING</div>
                        <div style="width: 70px; border-right: 1px solid #000;">
                            <div style="border-bottom: 1px solid #000; padding: 2px;">CURRENT</div>
                            <div style="padding: 5px; font-weight: bold;">${bill.current_reading ? parseFloat(bill.current_reading) : ''}</div>
                        </div>
                        <div style="width: 70px; border-right: 1px solid #000;">
                            <div style="border-bottom: 1px solid #000; padding: 2px;">PREVIOUS</div>
                            <div style="padding: 5px; font-weight: bold;">${bill.previous_reading ? parseFloat(bill.previous_reading) : ''}</div>
                        </div>
                        <div style="width: 90px; border-right: 1px solid #000;">
                            <div style="border-bottom: 1px solid #000; padding: 2px;">CUBIC METER<br>CONSUMED</div>
                            <div style="padding: 5px; font-weight: bold;">${bill.consumption ? parseFloat(bill.consumption) : ''}</div>
                        </div>
                        <div style="flex: 1; display: flex; flex-direction: column;">
                            <div style="border-bottom: 1px solid #000; padding: 2px; height: 35px; display: flex; align-items: center; justify-content: center;">AMOUNT</div>
                            <div style="padding: 5px; text-align: right; font-weight: bold;">${parseFloat(bill.amount).toFixed(2)}</div>
                        </div>
                    </div>
                    
                    <!-- Charges Rows -->
                    <div style="display: flex; padding: 5px; border-bottom: 1px dashed #000;">
                        <div style="width: 150px;">Arrears .................</div>
                        <div style="flex: 1; text-align: right; border-bottom: 1px solid #000; margin-left: 10px;">${parseFloat(bill.arrears || 0) > 0 ? parseFloat(bill.arrears).toFixed(2) : '-'}</div>
                    </div>
                    <div style="display: flex; padding: 5px; border-bottom: 1px dashed #000;">
                        <div style="width: 150px;">Other Charges ...........</div>
                        <div style="flex: 1; text-align: right; border-bottom: 1px solid #000; margin-left: 10px;">${parseFloat(bill.other_charges || 0) > 0 ? parseFloat(bill.other_charges).toFixed(2) : '-'}</div>
                    </div>
                    <div style="display: flex; padding: 5px; border-bottom: 1px solid #000;">
                        <div style="width: 200px;">Late Payment Penalty Charge .</div>
                        <div style="flex: 1; text-align: right; border-bottom: 1px solid #000; margin-left: 10px;">${parseFloat(bill.penalty || 0) > 0 ? parseFloat(bill.penalty).toFixed(2) : '-'}</div>
                    </div>
                    
                    <!-- Total Row -->
                    <div style="display: flex; padding: 5px; font-weight: bold; font-size: 1.1rem;">
                        <div style="width: 180px;">TOTAL AMOUNT DUE .........</div>
                        <div style="flex: 1; text-align: right; border-bottom: 2px solid #000; margin-left: 10px;">${parseFloat(totalAmountDue).toFixed(2)}</div>
                    </div>
                    
                    <!-- Due Date Row -->
                    <div style="display: flex; align-items: center; justify-content: flex-end; padding: 5px; margin-top: auto; border-top: 1px solid #000;">
                        <span style="font-weight: bold; margin-right: 10px;">DUE DATE</span>
                        <div style="border: 1px solid #000; padding: 5px 15px; min-width: 100px; text-align: center; font-weight: bold;">
                            ${new Date(bill.due_date).toLocaleDateString()}
                        </div>
                    </div>
                </div>
            </div>
        `;
        document.getElementById('receiptModal').classList.add('active');
    } catch (e) {
        showToast('Error loading invoice', 'error');
    }
}

function printReceipt() {
    const printContent = document.getElementById('receiptContent').innerHTML;
    const originalContent = document.body.innerHTML;
    
    document.body.innerHTML = printContent;
    window.print();
    document.body.innerHTML = originalContent;
    
    window.location.reload(); 
}

// --- Meter ---
let currentMeterId = null;

async function loadMeter() {
    try {
        const res = await apiFetch('meters.php');
        if (res.meters && res.meters.length > 0) {
            const meter = res.meters[0]; // Assuming one meter per user for now
            currentMeterId = meter.id;
            
            document.getElementById('noMeterCard').style.display = 'none';
            document.getElementById('meterInfoCard').style.display = 'block';
            
            document.getElementById('uMeterNum').textContent = meter.meter_number;
            document.getElementById('uMeterStatus').className = `badge badge-${meter.status === 'active' ? 'paid' : (meter.status === 'maintenance' ? 'processing' : 'pending')}`;
            document.getElementById('uMeterStatus').textContent = meter.status;
            document.getElementById('uMeterInstall').textContent = formatDate(meter.installation_date);
            document.getElementById('uMeterMaint').textContent = meter.last_maintenance_date ? formatDate(meter.last_maintenance_date) : 'No maintenance recorded';
            
            // Pre-fill previous reading in calculator if available
            if (meter.latest_reading) {
                document.getElementById('calcPrevReading').value = meter.latest_reading;
            }
        } else {
            document.getElementById('meterInfoCard').style.display = 'none';
            document.getElementById('noMeterCard').style.display = 'block';
        }
    } catch (e) {
        console.error(e);
    }
}

async function viewMyMeterHistory() {
    if (!currentMeterId) return;
    try {
        const res = await apiFetch(`meters.php?id=${currentMeterId}&history=1`);
        const tbody = document.querySelector('#uHistoryTable tbody');
        tbody.innerHTML = '';
        
        if (res.history && res.history.length > 0) {
            res.history.forEach(record => {
                const tr = document.createElement('tr');
                tr.innerHTML = `
                    <td>${formatDate(record.maintenance_date)}</td>
                    <td>${record.description}</td>
                `;
                tbody.appendChild(tr);
            });
        } else {
            tbody.innerHTML = '<tr><td colspan="2" class="text-center">No maintenance records found.</td></tr>';
        }
        document.getElementById('meterHistoryModal').classList.add('active');
    } catch (e) {
         showToast('Error loading history', 'error');
    }
}

// --- Complaints ---
function renderComplaints(complaints) {
    const tbody = document.querySelector('#complaintsTable tbody');
    if (!tbody) return;
    tbody.innerHTML = '';

    if (!complaints || !complaints.length) {
        tbody.innerHTML = '<tr><td colspan="3" class="text-center">No complaints found.</td></tr>';
        return;
    }

    complaints.forEach(comp => {
        const tr = document.createElement('tr');
        tr.innerHTML = `
            <td>${comp.subject}</td>
            <td>${formatDate(comp.submitted_at)}</td>
            <td>
                <span class="badge badge-${comp.status.toLowerCase().replace(' ', '-')}">${comp.status}</span>
                ${comp.response ? `<br><small class="text-muted">Response: ${comp.response}</small>` : ''}
            </td>
        `;
        tbody.appendChild(tr);
    });
}

// --- Announcements ---
function renderAnnouncements(announcements) {
    const list = document.getElementById('announcementsList');
    if (!list) return;
    list.innerHTML = '';

    if (!announcements || !announcements.length) {
        list.innerHTML = '<p class="text-muted">No announcements at this time.</p>';
        return;
    }

    announcements.forEach(ann => {
        const div = document.createElement('div');
        div.className = 'card';
        div.innerHTML = `
            <div class="card-body">
                <h3 class="mb-2">${ann.title}</h3>
                <p class="text-muted mb-3" style="font-size: 0.85rem;">
                    <i class="fa-solid fa-calendar"></i> ${formatDate(ann.created_at)} 
                </p>
                <p>${ann.content}</p>
            </div>
        `;
        list.appendChild(div);
    });
}
document.getElementById('complaintForm')?.addEventListener('submit', async (e) => {
    e.preventDefault();
    const formData = new FormData(e.target);
    try {
        await apiFetch('complaints.php?action=add', 'POST', formData);
        showToast('Complaint submitted successfully');
        if (typeof closeModal === 'function') closeModal('complaintModal');
        e.target.reset();
        if (typeof loadComplaints === 'function') loadComplaints();
    } catch (e) {
        showToast('Failed to submit complaint', 'error');
    }
});

// --- Profile ---
function updateSummaryStats(stats) {
    // Implementation depends on summary UI IDs, adding logic for balance
    if (document.getElementById('totalBalanceDisplay')) {
        document.getElementById('totalBalanceDisplay').textContent = `₱${stats.total_balance.toFixed(2)}`;
    }
}

document.getElementById('profileForm').addEventListener('submit', async (e) => {
    e.preventDefault();
    const full_name = document.getElementById('profFullName').value;
    const contact_info = document.getElementById('profContact').value;
    const address = document.getElementById('profAddress').value;

    try {
        await apiFetch('users.php?action=update', 'PUT', { 
            id: currentUser.id, 
            full_name, 
            contact_info,
            address
        });
        showToast('Profile updated successfully');
        document.getElementById('userNameDisplay').textContent = full_name;

        // Update local copy so other components stay in sync
        currentUser.full_name = full_name;
        currentUser.contact_info = contact_info;
        currentUser.address = address;
    } catch (e) {}
});

// --- Calculator ---
document.getElementById('calculatorForm').addEventListener('submit', function(e) {
    e.preventDefault();
    const prevReading = parseFloat(document.getElementById('calcPrevReading').value);
    const currReading = parseFloat(document.getElementById('calcCurrReading').value);
    const rate = parseFloat(document.getElementById('calcRate').value);

    if (isNaN(prevReading) || isNaN(currReading) || isNaN(rate)) {
        showToast('Please enter valid numbers for all fields.', 'error');
        return;
    }

    if (currReading < prevReading) {
        showToast('Current reading cannot be less than previous reading.', 'error');
        return;
    }

    const consumption = currReading - prevReading;
    const estimatedBill = consumption * rate;

    document.getElementById('resConsumption').textContent = `${consumption.toFixed(2)} m³`;
    document.getElementById('resBill').textContent = `₱${estimatedBill.toFixed(2)}`;
    document.getElementById('calcResult').style.display = 'block';
});

async function loadSettings() {
    try {
        const res = await apiFetch('settings.php');
        if (res.data && res.data.water_rate_per_cu_m) {
            document.getElementById('calcRate').value = res.data.water_rate_per_cu_m;
        }
    } catch (e) {}
}
