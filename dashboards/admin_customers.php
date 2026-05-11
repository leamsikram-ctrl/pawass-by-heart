<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') { header("Location: ../login.php"); exit; }
$page_title = 'Manage Customer Accounts';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title><?= $page_title ?> - E-PAWASS</title>
    <link rel="icon" href="assets/images/epawass.png">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/style.css?v=<?= time() ?>">
    <link rel="stylesheet" href="../assets/css/dashboard.css?v=<?= time() ?>">
</head>
<body>
<div class="app-container">
    <?php include '../components/sidebar.php'; ?>
    
    <div class="main-content">
        <?php include '../components/header.php'; ?>
        
        <div class="page-content">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem;">
                <h2 style="font-size: 2.2rem; font-weight: 800; letter-spacing: -0.05em; color: var(--text-primary);">Customer Management</h2>
                <button class="btn btn-primary" onclick="openAddCustModal()" style="width: auto; padding: 0.8rem 1.5rem; font-size: 1rem;">+ Create Account</button>
            </div>
            
            <div class="card">
                <div class="table-responsive">
                    <div class="search-group">
                        <svg class="search-icon-svg" aria-hidden="true" viewBox="0 0 24 24"><g><path d="M21.53 20.47l-3.66-3.66C19.195 15.24 20 13.214 20 11c0-4.97-4.03-9-9-9s-9 4.03-9 9 4.03 9 9 9c2.215 0 4.24-.804 5.808-2.13l3.66 3.66c.147.146.34.22.53.22s.384-.073.53-.22c.293-.293.293-.767 0-1.06zM3.5 11c0-4.135 3.365-7.5 7.5-7.5s7.5 3.365 7.5 7.5-3.365 7.5-7.5 7.5-7.5-3.365-7.5-7.5z"></path></g></svg>
                        <input type="text" id="custSearchBox" onkeyup="filterCustTable()" placeholder="Search customers..." class="search-input">
                    </div>
                    
                    <table id="custTable">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Full Name</th>
                                <th>Username</th>
                                <th>Status</th>
                                <th>Contact / Address</th>
                                <th>Meter</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr><td colspan="6" style="text-align:center;">Loading customers...</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Add Customer Modal -->
<div class="modal-overlay" id="addCustModal">
    <div class="modal">
        <div class="modal-header"><h3>Create Customer Account</h3><button class="close-btn" onclick="hideModal('addCustModal')">&times;</button></div>
        <div id="addAlert" class="alert"></div>
        <form id="addCustForm">
            <div style="display:grid; grid-template-columns: 1fr 1fr 1fr 1fr; gap: 1.5rem;">
                <div class="form-group"><label>First Name</label><input type="text" name="first_name" required></div>
                <div class="form-group"><label>M.I.</label><input type="text" name="middle_name" maxlength="1" placeholder="Initial"></div>
                <div class="form-group"><label>Last Name</label><input type="text" name="last_name" required></div>
                <div class="form-group">
                    <label>Suffix</label>
                    <select name="suffix">
                        <option value="">None</option>
                        <option value="Jr.">Jr.</option>
                        <option value="Sr.">Sr.</option>
                        <option value="II">II</option>
                        <option value="III">III</option>
                        <option value="IV">IV</option>
                    </select>
                </div>
            </div>
            <div style="display:grid; grid-template-columns: 1fr 1fr; gap: 1.5rem;">
                <div class="form-group">
                    <label>Purok</label>
                    <select name="street" required onchange="updateFullAddress('addCustForm')">
                        <option value="">Select Purok</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Barangay</label>
                    <select name="barangay" required onchange="updateFullAddress('addCustForm')">
                        <option value="">Select Barangay</option>
                    </select>
                </div>
            </div>
            <div class="form-group"><label>City / Municipality</label><input type="text" value="Panaon" readonly style="background: var(--hover-bg);"></div>
            <div class="form-group"><label>Full Address Preview (Read-Only)</label><input type="text" name="address" readonly style="background: var(--hover-bg); font-weight: 500;"></div>
            <div class="form-group"><label>Contact Number</label><input type="text" name="contact_number" required></div>
            <div class="form-group"><label>Username</label><input type="text" name="username" required></div>
            <div class="form-group">
                <label>Password</label>
                <div style="position: relative;">
                    <input type="password" name="password" id="add_cust_pass" required>
                    <button type="button" onclick="togglePassword('add_cust_pass', this)" style="position: absolute; right: 10px; top: 50%; transform: translateY(-50%); border:none; background:none; cursor:pointer; color: var(--text-secondary);"><i class="fas fa-eye"></i></button>
                </div>
            </div>
            <div class="form-group"><label>Account Status</label><select name="account_status"><option value="active">Active</option><option value="inactive">Inactive</option></select></div>
            <div class="form-group">
                <label>Assign Meter Number (Optional)</label>
                <input type="text" name="meter_number" placeholder="Enter Meter Number (e.g. MTR-1001)">
            </div>
            <button type="submit" class="btn btn-primary">Save Account</button>
        </form>
    </div>
</div>

<!-- Edit Customer Modal -->
<div class="modal-overlay" id="editCustModal">
    <div class="modal">
        <div class="modal-header"><h3>Edit Customer Account</h3><button class="close-btn" onclick="hideModal('editCustModal')">&times;</button></div>
        <div id="editAlert" class="alert"></div>
        <form id="editCustForm">
            <input type="hidden" name="customer_id" id="edit_id">
            <div style="display:grid; grid-template-columns: 1fr 1fr 1fr 1fr; gap: 1.5rem;">
                <div class="form-group"><label>First Name</label><input type="text" name="first_name" id="edit_fname" required></div>
                <div class="form-group"><label>M.I.</label><input type="text" name="middle_name" id="edit_mname" maxlength="1" placeholder="Initial"></div>
                <div class="form-group"><label>Last Name</label><input type="text" name="last_name" id="edit_lname" required></div>
                <div class="form-group">
                    <label>Suffix</label>
                    <select name="suffix" id="edit_suffix">
                        <option value="">None</option>
                        <option value="Jr.">Jr.</option>
                        <option value="Sr.">Sr.</option>
                        <option value="II">II</option>
                        <option value="III">III</option>
                        <option value="IV">IV</option>
                    </select>
                </div>
            </div>
            <div style="display:grid; grid-template-columns: 1fr 1fr; gap: 1.5rem;">
                <div class="form-group">
                    <label>Purok</label>
                    <select name="street" id="edit_street" required onchange="updateFullAddress('editCustForm')">
                        <option value="">Select Purok</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Barangay</label>
                    <select name="barangay" id="edit_brgy" required onchange="updateFullAddress('editCustForm')">
                        <option value="">Select Barangay</option>
                    </select>
                </div>
            </div>
            <div class="form-group"><label>City / Municipality</label><input type="text" value="Panaon" readonly style="background: var(--hover-bg);"></div>
            <div class="form-group"><label>Full Address Preview (Read-Only)</label><input type="text" name="address" id="edit_addr" readonly style="background: var(--hover-bg); font-weight: 500;"></div>
            <div class="form-group"><label>Contact Number</label><input type="text" name="contact_number" id="edit_phone" required></div>
            <div class="form-group"><label>Username</label><input type="text" name="username" id="edit_uname" required></div>
            <div class="form-group">
                <label>Reset Password (leave blank if no change)</label>
                <div style="position: relative;">
                    <input type="password" name="password" id="edit_cust_pass">
                    <button type="button" onclick="togglePassword('edit_cust_pass', this)" style="position: absolute; right: 10px; top: 50%; transform: translateY(-50%); border:none; background:none; cursor:pointer; color: var(--text-secondary);"><i class="fas fa-eye"></i></button>
                </div>
            </div>
            <div class="form-group"><label>Account Status</label><select name="account_status" id="edit_status"><option value="active">Active</option><option value="inactive">Inactive</option></select></div>
            <div class="form-group">
                <label>Assigned Meter Number</label>
                <input type="text" name="meter_number" id="edit_meter_number" placeholder="Enter Meter Number">
                <small style="color:var(--text-secondary);">Leave blank to unassign. Entering a new meter number will update the assignment immediately.</small>
            </div>
            <button type="submit" class="btn btn-primary">Update Account</button>
        </form>
    </div>
</div>

<!-- Assign Meter Modal removed as it is now merged -->

<script src="../assets/js/main.js"></script>
<script>
document.addEventListener('DOMContentLoaded', () => {
    initDropdowns();
    loadCustomers();
});

const BARANGAYS = ["Baga", "Bangko", "Camanucan", "Dela Paz", "Lutao", "Magsaysay", "Map-an", "Mohon", "Poblacion", "Punta", "Salimpuno", "San Andres", "San Juan", "San Roque", "Sumasap", "Villalin"];
const STREETS = ["Purok 1", "Purok 2", "Purok 3", "Purok 4", "Purok 5", "Purok 6", "Purok 7"];

function initDropdowns() {
    const selects = document.querySelectorAll('select[name="barangay"], select[name="street"]');
    selects.forEach(sel => {
        const type = sel.name;
        const list = (type === 'barangay' ? BARANGAYS : STREETS).sort();
        const displayName = type === 'barangay' ? 'Barangay' : 'Purok';
        sel.innerHTML = `<option value="">Select ${displayName}</option>`;
        list.forEach(item => {
            sel.innerHTML += `<option value="${item}">${item}</option>`;
        });
        sel.innerHTML += `<option value="Other">Other...</option>`;
    });
}

async function loadCustomers() {
    try {
        const res = await fetch('../api/admin.php?action=get_customers');
        const data = await res.json();
        const tbody = document.querySelector('#custTable tbody');
        if (data.status === 'success') {
                tbody.innerHTML = '';
                data.customers.forEach(c => {
                    const statusBadge = `<span class="badge ${c.account_status === 'active' ? 'badge-paid' : 'badge-pending'}" style="font-size:0.8rem; padding: 5px 12px;">${c.account_status}</span>`;
                    tbody.innerHTML += `
                        <tr style="font-size: 1.05rem;">
                            <td style="padding: 1.25rem 1rem;">${c.id}</td>
                            <td style="font-weight:700; font-size: 1.15rem; padding: 1.25rem 1rem;">
                                ${c.first_name} ${c.middle_name ? c.middle_name + '.' : ''} ${c.last_name} ${c.suffix || ''}
                            </td>
                            <td style="color: var(--text-secondary);">@${c.username}</td>
                            <td>${statusBadge}</td>
                            <td style="font-size:1rem;">${c.contact_number}<br><small style="font-size:0.85rem; color:#64748b;">${c.address}</small></td>
                            <td><span class="badge ${c.meter_number ? 'badge-paid' : 'badge-pending'}" style="font-size:0.9rem; padding: 6px 14px;">${c.meter_number || 'None'}</span></td>
                            <td>
                                <button class="btn btn-primary" style="padding:8px 18px; font-size:0.9rem; width:auto; border-radius:12px; font-weight:700; box-shadow: var(--shadow-sm);" onclick='openEditModal(${JSON.stringify(c).replace(/'/g, "&apos;")})'>
                                    <i class="fas fa-user-edit" style="margin-right:8px;"></i>Manage
                                </button>
                            </td>
                        </tr>
                    `;
                });
        }
    } catch(e) { console.error(e); }
}

// loadUnassignedMeters removed as it is no longer needed for text input

function openEditModal(c) {
    document.getElementById('edit_id').value = c.id;
    document.getElementById('edit_fname').value = c.first_name || '';
    document.getElementById('edit_mname').value = c.middle_name || '';
    document.getElementById('edit_lname').value = c.last_name || '';
    document.getElementById('edit_suffix').value = c.suffix || '';
    
    ensureValueInSelect('edit_street', c.street);
    ensureValueInSelect('edit_brgy', c.barangay);
    
    document.getElementById('edit_street').value = c.street || '';
    document.getElementById('edit_brgy').value = c.barangay || '';
    document.getElementById('edit_addr').value = c.address || '';
    document.getElementById('edit_phone').value = c.contact_number;
    document.getElementById('edit_uname').value = c.username;
    document.getElementById('edit_status').value = c.account_status;

    document.getElementById('edit_meter_number').value = c.meter_number || '';
    showModal('editCustModal');
}

function ensureValueInSelect(selectId, value) {
    if (!value) return;
    const sel = document.getElementById(selectId);
    let exists = false;
    for (let i = 0; i < sel.options.length; i++) {
        if (sel.options[i].value === value) {
            exists = true;
            break;
        }
    }
    if (!exists) {
        const opt = document.createElement('option');
        opt.value = value;
        opt.text = value;
        sel.add(opt, sel.options[sel.options.length - 1]); // Add before "Other"
    }
}

document.getElementById('addCustForm').addEventListener('submit', async function(e) {
    e.preventDefault();
    const res = await fetch('../api/admin.php?action=create_customer_account', { method: 'POST', body: new FormData(this) });
    const data = await res.json();
    const alert = document.getElementById('addAlert');
    if (data.status === 'success') {
        alert.className = 'alert success'; alert.innerText = 'Account created.'; alert.style.display = 'block';
        this.reset(); loadCustomers(); setTimeout(() => { hideModal('addCustModal'); alert.style.display='none'; }, 1500);
    } else {
        alert.className = 'alert error'; alert.innerText = data.message; alert.style.display = 'block';
    }
});

document.getElementById('editCustForm').addEventListener('submit', async function(e) {
    e.preventDefault();
    const res = await fetch('../api/admin.php?action=edit_customer_account', { method: 'POST', body: new FormData(this) });
    const data = await res.json();
    const alert = document.getElementById('editAlert');
    if (data.status === 'success') {
        alert.className = 'alert success'; alert.innerText = 'Account updated.'; alert.style.display = 'block';
        loadCustomers(); setTimeout(() => { hideModal('editCustModal'); alert.style.display='none'; }, 1500);
    } else {
        alert.className = 'alert error'; alert.innerText = data.message; alert.style.display = 'block';
    }
});

function updateFullAddress(formId) {
    const form = document.getElementById(formId);
    const street = form.querySelector('[name="street"]').value.trim();
    const brgy = form.querySelector('[name="barangay"]').value.trim();
    const city = "Panaon";

    let full = street;
    if (brgy) full += (full ? ', ' : '') + brgy;
    if (city) full += (full ? ', ' : '') + city;

    form.querySelector('[name="address"]').value = full;
}

function filterCustTable() {
    let input = document.getElementById("custSearchBox").value.toLowerCase();
    let rows = document.querySelectorAll("#custTable tbody tr");
    rows.forEach(row => { row.style.display = row.textContent.toLowerCase().includes(input) ? "" : "none"; });
}

function openAddCustModal() {
    showModal('addCustModal');
}

function showModal(id) { 
    document.getElementById(id).classList.add('active'); 
}
function hideModal(id) { document.getElementById(id).classList.remove('active'); }

function togglePassword(id, btn) {
    const pwd = document.getElementById(id);
    const icon = btn.querySelector('i');
    if (pwd.type === "password") {
        pwd.type = "text";
        icon.classList.remove('fa-eye');
        icon.classList.add('fa-eye-slash');
    } else {
        pwd.type = "password";
        icon.classList.remove('fa-eye-slash');
        icon.classList.add('fa-eye');
    }
}
</script>
</body>
</html>