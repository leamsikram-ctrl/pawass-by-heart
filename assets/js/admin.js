// Admin Dashboard JavaScript (uses server APIs)
let currentUser = null;

document.addEventListener('DOMContentLoaded', async () => {
    currentUser = await checkAuth(true);
    if (!currentUser) return;

    document.getElementById('userNameDisplay').textContent = currentUser.full_name || currentUser.username;

    loadUsers();
    loadBills();
    loadComplaints();
    loadAnnouncements();
    loadSettings();
    loadReports();
    setupEventListeners();
});

function setupEventListeners() {
    document.getElementById('userForm').addEventListener('submit', handleUserFormSubmit);
    document.getElementById('billForm').addEventListener('submit', handleBillFormSubmit);
    document.getElementById('bulkBillForm').addEventListener('submit', handleBulkBillSubmit);
    document.getElementById('statusForm').addEventListener('submit', handleComplaintStatusSubmit);
    document.getElementById('announcementForm').addEventListener('submit', handleAnnouncementFormSubmit);
    document.getElementById('settingsForm').addEventListener('submit', handleSettingsSubmit);

    // Auto-calculate billing
    ['bPrevReading', 'bCurrReading', 'bArrears', 'bOtherCharges', 'bPenalty'].forEach(id => {
        const el = document.getElementById(id);
        if (el) el.addEventListener('input', calculateBillTotal);
    });
}

function calculateBillTotal() {
    const prev = parseFloat(document.getElementById('bPrevReading').value) || 0;
    const curr = parseFloat(document.getElementById('bCurrReading').value) || 0;
    const waterRate = parseFloat(document.getElementById('setWaterRate')?.value) || 25; // Default if not loaded
    
    const consumption = Math.max(0, curr - prev);
    document.getElementById('bConsumption').value = consumption.toFixed(2);
    
    const amount = consumption * waterRate;
    document.getElementById('bAmount').value = amount.toFixed(2);

    const arrears = parseFloat(document.getElementById('bArrears').value) || 0;
    const other = parseFloat(document.getElementById('bOtherCharges').value) || 0;
    const penalty = parseFloat(document.getElementById('bPenalty').value) || 0;
    
    const total = amount + arrears + other + penalty;
    const bTotal = document.getElementById('bTotal');
    if (bTotal) bTotal.textContent = total.toFixed(2);
}

function switchTab(tabName, element) {
    document.querySelectorAll('.tab-content').forEach(section => section.style.display = 'none');
    document.getElementById(`${tabName}-section`).style.display = 'block';

    document.querySelectorAll('.sidebar-menu a').forEach(link => link.classList.remove('active'));
    element.classList.add('active');

    switch (tabName) {
        case 'users':
            loadUsers();
            break;
        case 'bills':
            loadBills();
            break;
        case 'complaints':
            loadComplaints();
            break;
        case 'announcements':
            loadAnnouncements();
            break;
        case 'settings':
            loadSettings();
            break;
        case 'reports':
            loadReports();
            break;
    }
}

// ----------------- Users -----------------
async function loadUsers() {
    try {
        const res = await apiFetch('users.php?action=list');
        const tbody = document.querySelector('#usersTable tbody');
        tbody.innerHTML = '';

        if (!res.data.length) {
            tbody.innerHTML = '<tr><td colspan="6" class="text-center">No users found.</td></tr>';
            return;
        }

        res.data.forEach(user => {
            const row = document.createElement('tr');
            row.innerHTML = `
                <td>${escapeHtml(user.username)}</td>
                <td>${escapeHtml(user.full_name)}</td>
                <td>${escapeHtml(user.role)}</td>
                <td>${escapeHtml(user.contact_info || '')}</td>
                <td><span class="badge badge-${user.status || 'active'}">${escapeHtml(user.status || 'active')}</span></td>
                <td>
                    <button class="action-btn" onclick="openEditUser(${user.id})" title="Edit"><i class="fa-solid fa-edit"></i></button>
                    <button class="action-btn" onclick="deleteUser(${user.id})" title="Delete"><i class="fa-solid fa-trash"></i></button>
                    ${user.status !== 'disconnected' ? `<button class="action-btn" onclick="setUserStatus(${user.id}, 'disconnected')" title="Disconnect"><i class="fa-solid fa-ban"></i></button>` : `<button class="action-btn" onclick="setUserStatus(${user.id}, 'active')" title="Reconnect"><i class="fa-solid fa-plug"></i></button>`}
                </td>
            `;
            tbody.appendChild(row);
        });
    } catch (e) {
        console.error(e);
    }
}

function openUserModal() {
    document.getElementById('userModalTitle').textContent = 'Add User';
    document.getElementById('userId').value = '';
    document.getElementById('uUsername').value = '';
    document.getElementById('uPassword').value = '';
    document.getElementById('uRole').value = 'user';
    document.getElementById('uContact').value = '';
    document.getElementById('uFullName').value = '';
    document.getElementById('uAddress').value = '';
    document.getElementById('passwordGroup').style.display = 'block';
    document.getElementById('usernameGroup').style.display = 'block';
    document.getElementById('userModal').style.display = 'block';
}

async function openEditUser(userId) {
    try {
        const res = await apiFetch('users.php?action=list');
        const user = res.data.find(u => u.id === userId);
        if (!user) return;

        document.getElementById('userModalTitle').textContent = 'Edit User';
        document.getElementById('userId').value = user.id;
        document.getElementById('uUsername').value = user.username;
        document.getElementById('uFullName').value = user.full_name;
        document.getElementById('uContact').value = user.contact_info || '';
        document.getElementById('uAddress').value = user.address || '';
        document.getElementById('uRole').value = user.role;
        document.getElementById('uPassword').value = '';
        document.getElementById('passwordGroup').style.display = 'none';
        document.getElementById('usernameGroup').style.display = 'none';
        document.getElementById('userModal').style.display = 'block';
    } catch (e) {
        console.error(e);
    }
}

async function handleUserFormSubmit(e) {
    e.preventDefault();

    const id = document.getElementById('userId').value;
    const payload = {
        full_name: document.getElementById('uFullName').value,
        contact_info: document.getElementById('uContact').value,
        address: document.getElementById('uAddress').value,
        role: document.getElementById('uRole').value,
    };

    if (!id) {
        payload.username = document.getElementById('uUsername').value;
        payload.password = document.getElementById('uPassword').value;
    } else {
        payload.id = id;
    }

    try {
        if (id) {
            await apiFetch('users.php?action=update', 'PUT', payload);
            showToast('User updated successfully.', 'success');
        } else {
            await apiFetch('users.php?action=add', 'POST', payload);
            showToast('User created successfully.', 'success');
        }

        document.getElementById('userModal').style.display = 'none';
        loadUsers();
    } catch (e) {
        console.error(e);
    }
}

async function deleteUser(userId) {
    if (!await NiceConfirm('Delete this user? This action cannot be undone.', 'Delete Confirmation', 'warning')) return;
    try {
        await apiFetch(`users.php?action=delete&id=${userId}`, 'DELETE');
        showToast('User deleted.', 'success');
        loadUsers();
    } catch (e) {
        console.error(e);
    }
}

async function setUserStatus(userId, status) {
    try {
        await apiFetch('users.php?action=update', 'PUT', { id: userId, status });
        showToast(`User status updated to ${status}.`, 'success');
        loadUsers();
    } catch (e) {
        console.error(e);
    }
}

// ----------------- Bills -----------------
async function loadBills() {
    try {
        const res = await apiFetch('bills.php?action=list');
        const tbody = document.querySelector('#billsTable tbody');
        tbody.innerHTML = '';

        if (!res.data.length) {
            tbody.innerHTML = '<tr><td colspan="6" class="text-center">No bills found.</td></tr>';
            return;
        }

        res.data.forEach(bill => {
            const statusClass = bill.status === 'paid' ? 'status-paid' : 'status-pending';
            const totalAmount = parseFloat(bill.amount) + parseFloat(bill.arrears || 0) + parseFloat(bill.other_charges || 0) + parseFloat(bill.penalty || 0);

            const row = document.createElement('tr');
            row.innerHTML = `
                <td>${escapeHtml(bill.full_name || '')}</td>
                <td>${escapeHtml(bill.billing_month)}</td>
                <td>?${totalAmount.toFixed(2)}</td>
                <td>${formatDate(bill.due_date)}</td>
                <td><span class="status-badge ${statusClass}">${escapeHtml(bill.status)}</span></td>
                <td>
                    <button class="action-btn" onclick="openBillModal(${bill.id})" title="Edit"><i class="fa-solid fa-edit"></i></button>
                    <button class="action-btn" onclick="deleteBill(${bill.id})" title="Delete"><i class="fa-solid fa-trash"></i></button>
                    <button class="action-btn" onclick="viewReceipt(${bill.id})" title="View receipt"><i class="fa-solid fa-receipt"></i></button>
                </td>
            `;
            tbody.appendChild(row);
        });
    } catch (e) {
        console.error(e);
    }
}

function openBillModal(billId = null) {
    document.getElementById('billModalTitle').textContent = billId ? 'Edit Bill' : 'Create Bill';
    document.getElementById('billId').value = billId || '';
    document.getElementById('bStatusGroup').style.display = billId ? 'block' : 'none';

    loadUserOptions('bUserId');

    if (!billId) {
        document.getElementById('bMonth').value = '';
        document.getElementById('bPeriodStart').value = '';
        document.getElementById('bPeriodEnd').value = '';
        document.getElementById('bPrevReading').value = '';
        document.getElementById('bCurrReading').value = '';
        document.getElementById('bConsumption').value = '';
        document.getElementById('bAmount').value = '';
        document.getElementById('bArrears').value = '0';
        document.getElementById('bOtherCharges').value = '0';
        document.getElementById('bPenalty').value = '0';
        document.getElementById('bDueDate').value = '';
        document.getElementById('bDisconnDate').value = '';
        document.getElementById('bStatus').value = 'pending';
        calculateBillTotal();
    } else {
        fillBillForm(billId);
    }

    document.getElementById('billModal').style.display = 'block';
}

async function fillBillForm(billId) {
    try {
        const res = await apiFetch('bills.php?action=list');
        const bill = res.data.find(b => b.id === billId);
        if (!bill) return;

        document.getElementById('bUserId').value = bill.user_id;
        document.getElementById('bMonth').value = bill.billing_month;
        document.getElementById('bPeriodStart').value = bill.period_start || '';
        document.getElementById('bPeriodEnd').value = bill.period_end || '';
        document.getElementById('bPrevReading').value = bill.previous_reading || '';
        document.getElementById('bCurrReading').value = bill.current_reading || '';
        document.getElementById('bConsumption').value = bill.consumption || '';
        document.getElementById('bAmount').value = bill.amount;
        document.getElementById('bArrears').value = bill.arrears || 0;
        document.getElementById('bOtherCharges').value = bill.other_charges || 0;
        document.getElementById('bPenalty').value = bill.penalty || 0;
        document.getElementById('bDueDate').value = bill.due_date || '';
        document.getElementById('bDisconnDate').value = bill.disconnection_date || '';
        document.getElementById('bStatus').value = bill.status;
        calculateBillTotal();
    } catch (e) {
        console.error(e);
    }
}

async function handleBillFormSubmit(e) {
    e.preventDefault();

    const billId = document.getElementById('billId').value;
    const payload = {
        user_id: document.getElementById('bUserId').value,
        billing_month: document.getElementById('bMonth').value,
        period_start: document.getElementById('bPeriodStart').value || null,
        period_end: document.getElementById('bPeriodEnd').value || null,
        previous_reading: document.getElementById('bPrevReading').value || 0,
        current_reading: document.getElementById('bCurrReading').value || 0,
        consumption: document.getElementById('bConsumption').value || 0,
        amount: document.getElementById('bAmount').value,
        arrears: document.getElementById('bArrears').value || 0,
        other_charges: document.getElementById('bOtherCharges').value || 0,
        penalty: document.getElementById('bPenalty').value || 0,
        due_date: document.getElementById('bDueDate').value,
        disconnection_date: document.getElementById('bDisconnDate').value || null
    };

    if (billId) {
        payload.id = billId;
        payload.status = document.getElementById('bStatus').value;
        await apiFetch('bills.php?action=update', 'PUT', payload);
        showToast('Bill updated successfully.', 'success');
    } else {
        await apiFetch('bills.php?action=add', 'POST', payload);
        showToast('Bill created successfully.', 'success');
    }

    document.getElementById('billModal').style.display = 'none';
    loadBills();
}

async function deleteBill(billId) {
    if (!await NiceConfirm('Delete this bill?', 'Delete Confirmation', 'warning')) return;
    try {
        await apiFetch(`bills.php?action=delete&id=${billId}`, 'DELETE');
        showToast('Bill deleted.', 'success');
        loadBills();
    } catch (e) {
        console.error(e);
    }
}

function openBulkBillModal() {
    document.getElementById('bulkBillModal').style.display = 'block';
}

async function handleBulkBillSubmit(e) {
    e.preventDefault();

    const payload = {
        billing_month: document.getElementById('bbMonth').value,
        amount: document.getElementById('bbAmount').value,
        due_date: document.getElementById('bbDueDate').value
    };

    try {
        const res = await apiFetch('bills.php?action=generate_all', 'POST', payload);
        showToast(`${res.data.count || 0} bills generated.`, 'success');
        document.getElementById('bulkBillModal').style.display = 'none';
        loadBills();
    } catch (e) {
        console.error(e);
    }
}

async function loadUserOptions(selectId) {
    try {
        const res = await apiFetch('users.php?action=list');
        const select = document.getElementById(selectId);
        if (!select) return;
        select.innerHTML = '<option value="" disabled selected>Select User</option>';
        res.data.forEach(u => {
            if (u.role === 'user') {
                const opt = document.createElement('option');
                opt.value = u.id;
                opt.textContent = `${u.full_name} (${u.username})`;
                select.appendChild(opt);
            }
        });
    } catch (e) {
        console.error(e);
    }
}

async function viewReceipt(billId) {
    try {
        const res = await apiFetch(`bills.php?action=receipt&id=${billId}`);
        const bill = res.data;
        const receiptContent = document.getElementById('receiptContent');
        receiptContent.innerHTML = '<pre>' + JSON.stringify(bill, null, 2) + '</pre>';
        document.getElementById('receiptModal').style.display = 'block';
    } catch (e) {
        console.error(e);
    }
}

// ----------------- Complaints -----------------
async function loadComplaints() {
    try {
        const res = await apiFetch('complaints.php?action=list');
        const tbody = document.querySelector('#complaintsTable tbody');
        tbody.innerHTML = '';

        if (!res.data.length) {
            tbody.innerHTML = '<tr><td colspan="5" class="text-center">No complaints found.</td></tr>';
            return;
        }

        res.data.forEach(c => {
            const row = document.createElement('tr');
            row.innerHTML = `
                <td>${escapeHtml(c.full_name || c.username || '')}</td>
                <td>${escapeHtml(c.subject)}</td>
                <td>${escapeHtml(c.description)}</td>
                <td><span class="badge badge-${c.status}">${escapeHtml(c.status)}</span></td>
                <td>
                    <button class="action-btn" onclick="openComplaintStatusModal(${c.id}, '${c.status}')" title="Update status"><i class="fa-solid fa-edit"></i></button>
                </td>
            `;
            tbody.appendChild(row);
        });
    } catch (e) {
        console.error(e);
    }
}

function openComplaintStatusModal(id, status) {
    document.getElementById('cId').value = id;
    document.getElementById('cStatus').value = status;
    document.getElementById('complaintModal').style.display = 'block';
}

async function handleComplaintStatusSubmit(e) {
    e.preventDefault();
    const id = document.getElementById('cId').value;
    const status = document.getElementById('cStatus').value;
    try {
        await apiFetch('complaints.php?action=update', 'PUT', { id, status });
        showToast('Complaint status updated.', 'success');
        document.getElementById('complaintModal').style.display = 'none';
        loadComplaints();
    } catch (e) {
        console.error(e);
    }
}

// ----------------- Announcements -----------------
async function loadAnnouncements() {
    try {
        const res = await apiFetch('announcements.php?action=list');
        const tbody = document.querySelector('#announcementsTable tbody');
        tbody.innerHTML = '';

        if (!res.data.length) {
            tbody.innerHTML = '<tr><td colspan="4" class="text-center">No announcements found.</td></tr>';
            return;
        }

        res.data.forEach(a => {
            const row = document.createElement('tr');
            row.innerHTML = `
                <td>${escapeHtml(a.title)}</td>
                <td>${escapeHtml(a.full_name)}</td>
                <td>${formatDate(a.posted_at)}</td>
                <td>
                    <button class="action-btn" onclick="openAnnouncementModal(${a.id})" title="Edit"><i class="fa-solid fa-edit"></i></button>
                    <button class="action-btn" onclick="deleteAnnouncement(${a.id})" title="Delete"><i class="fa-solid fa-trash"></i></button>
                </td>
            `;
            tbody.appendChild(row);
        });
    } catch (e) {
        console.error(e);
    }
}

function openAnnouncementModal(id = null) {
    document.getElementById('announcementModalTitle').textContent = id ? 'Edit Announcement' : 'Post Announcement';
    document.getElementById('aId').value = id || '';
    document.getElementById('aTitle').value = '';
    document.getElementById('aContent').value = '';

    if (id) {
        apiFetch('announcements.php?action=list')
            .then(res => {
                const announcement = res.data.find(a => a.id === id);
                if (!announcement) return;
                document.getElementById('aTitle').value = announcement.title;
                document.getElementById('aContent').value = announcement.content;
            });
    }

    document.getElementById('announcementModal').style.display = 'block';
}

async function handleAnnouncementFormSubmit(e) {
    e.preventDefault();
    const id = document.getElementById('aId').value;
    const payload = {
        title: document.getElementById('aTitle').value,
        content: document.getElementById('aContent').value
    };

    try {
        if (id) {
            payload.id = id;
            await apiFetch('announcements.php?action=update', 'PUT', payload);
            showToast('Announcement updated.', 'success');
        } else {
            await apiFetch('announcements.php?action=add', 'POST', payload);
            showToast('Announcement posted.', 'success');
        }
        document.getElementById('announcementModal').style.display = 'none';
        loadAnnouncements();
    } catch (e) {
        console.error(e);
    }
}

async function deleteAnnouncement(id) {
    if (!await NiceConfirm('Delete this announcement?', 'Delete Confirmation', 'warning')) return;
    try {
        await apiFetch(`announcements.php?action=delete&id=${id}`, 'DELETE');
        showToast('Announcement deleted.', 'success');
        loadAnnouncements();
    } catch (e) {
        console.error(e);
    }
}

// ----------------- Settings -----------------
async function loadSettings() {
    try {
        const res = await apiFetch('settings.php');
        if (res.data && res.data.water_rate_per_cu_m) {
            document.getElementById('setWaterRate').value = res.data.water_rate_per_cu_m;
        }
    } catch (e) {
        console.error(e);
    }
}

async function handleSettingsSubmit(e) {
    e.preventDefault();
    try {
        await apiFetch('settings.php', 'PUT', {
            water_rate_per_cu_m: document.getElementById('setWaterRate').value
        });
        showToast('Settings updated.', 'success');
    } catch (e) {
        console.error(e);
    }
}

// ----------------- Reports -----------------
async function loadReports() {
    try {
        const res = await apiFetch('reports.php');
        document.getElementById('reportUsers').textContent = res.data.total_users || 0;
        document.getElementById('reportPayments').textContent = `?${parseFloat(res.data.payments.total_amount || 0).toFixed(2)}`;
        document.getElementById('reportBills').textContent = `${res.data.bills.paid || 0} / ${res.data.bills.unpaid || 0}`;
        document.getElementById('reportConsumption').textContent = `${parseFloat(res.data.consumption || 0).toFixed(2)} m�`;
    } catch (e) {
        console.error(e);
    }
}

// ----------------- Utility -----------------
function closeModal(modalId) {
    document.getElementById(modalId).style.display = 'none';
}

function openModal(modalId) {
    document.getElementById(modalId).style.display = 'block';
}

function formatDate(dateString) {
    if (!dateString) return 'N/A';
    const date = new Date(dateString);
    return date.toLocaleDateString('en-US', { year: 'numeric', month: 'short', day: 'numeric' });
}

function escapeHtml(unsafe) {
    if (!unsafe) return '';
    return unsafe
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');
}
