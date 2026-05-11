<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'customer') {
    header("Location: ../login.php");
    exit;
}
$page_title = 'Customer Dashboard';
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $page_title ?> - E-PAWASS</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/style.css?v=<?= time() ?>">
    <link rel="stylesheet" href="../assets/css/dashboard.css?v=<?= time() ?>">
    <script>window.userRole = 'customer';</script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf-autotable/3.5.23/jspdf.plugin.autotable.min.js"></script>
    <style>
        :root {
            /* Duo-Blue Theme Palette */
            --primary-blue: #1e3a8a; /* Deep Navy */
            --accent-blue: #3b82f6;  /* Vibrant Azure */
            --light-blue: #eff6ff;   /* Soft Sky */
            --glass-blue: rgba(235, 245, 255, 0.7);
            
            /* Override global variables for this page */
            --primary-color: var(--primary-blue);
            --secondary-color: var(--accent-blue);
            --primary-gradient: linear-gradient(135deg, var(--primary-blue) 0%, var(--accent-blue) 100%);
            --bg-soft-pink: var(--light-blue); /* Background override */
            --surface-color: #ffffff;
            --hover-bg: rgba(59, 130, 246, 0.08);
            --radius: 20px;
        }

        [data-theme="dark"] {
            --primary-blue: #3b82f6;
            --accent-blue: #60a5fa;
            --light-blue: #020617;
            --surface-color: #0f172a;
            --glass-blue: rgba(15, 23, 42, 0.7);
        }

        [data-theme="dark"] .premium-greeting-card {
            background: linear-gradient(135deg, rgba(15, 23, 42, 0.9) 0%, rgba(30, 41, 59, 0.7) 100%) !important;
            border-color: rgba(59, 130, 246, 0.2) !important;
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.4);
        }

        [data-theme="dark"] .page-bubbles span {
            background: rgba(59, 130, 246, 0.1);
            box-shadow: 0 0 10px rgba(59, 130, 246, 0.2);
        }

        body {
            background-color: var(--bg-soft-pink);
            font-family: 'Inter', sans-serif;
        }

        /* ── Component styles ── */
        .announcement {
            background: var(--surface-color);
            border-left: 5px solid var(--accent-blue);
            padding: 1.5rem;
            margin-bottom: 1rem;
            border-radius: var(--radius);
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05);
            transition: all 0.3s ease;
            border: 1px solid var(--border-color);
            border-left: 5px solid var(--accent-blue);
        }

        .announcement:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1);
        }

        .row-overdue {
            background-color: rgba(30, 58, 138, 0.05) !important;
            color: var(--primary-blue);
        }

        .row-overdue td {
            border-color: rgba(30, 58, 138, 0.1);
            font-weight: 600;
        }

        .card-title {
            color: var(--primary-blue);
            font-weight: 800;
        }

        .stat-label-light {
            color: rgba(255, 255, 255, 0.9);
            font-weight: 500;
        }

        /* Premium Buttons */
        .btn-primary {
            background: var(--primary-gradient);
            border: none;
            box-shadow: 0 4px 14px 0 rgba(30, 58, 138, 0.3);
            transition: all 0.3s ease;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(30, 58, 138, 0.4);
        }

        .btn-primary:active {
            transform: translateY(1px) scale(0.98);
        }

        /* Glassmorphism Cards */
        .glass-card {
            background: var(--glass-blue);
            backdrop-filter: blur(12px);
            border: 1px solid var(--border-color);
            border-radius: 24px !important;
        }

        /* Overriding the default "Unpaid Balance" gradient to fit the blue theme */
        .balance-card {
            background: linear-gradient(135deg, #1e3a8a 0%, #1e40af 100%) !important;
        }

        .stat-card-blue {
            background: linear-gradient(135deg, #3b82f6 0%, #2563eb 100%) !important;
        }

        .announcement-fab {
            position: fixed;
            bottom: 40px;
            right: 40px;
            width: 65px;
            height: 65px;
            background: linear-gradient(135deg, var(--primary-blue), var(--accent-blue));
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 26px;
            cursor: pointer;
            box-shadow: 0 10px 30px rgba(30, 58, 138, 0.4);
            z-index: 999;
            transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            animation: fabPulse 2s infinite;
        }

        .announcement-fab:hover {
            transform: scale(1.1) rotate(15deg);
            box-shadow: 0 15px 40px rgba(30, 58, 138, 0.5);
        }

        .announcement-badge {
            position: absolute;
            top: -5px;
            right: -5px;
            background: #ef4444;
            color: white;
            width: 24px;
            height: 24px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 11px;
            font-weight: 800;
            border: 3px solid white;
            box-shadow: 0 4px 10px rgba(0,0,0,0.1);
        }

        @keyframes fabPulse {
            0% { box-shadow: 0 0 0 0 rgba(59, 130, 246, 0.4); }
            70% { box-shadow: 0 0 0 15px rgba(59, 130, 246, 0); }
            100% { box-shadow: 0 0 0 0 rgba(59, 130, 246, 0); }
        }

        .ann-card {
            background: rgba(255, 255, 255, 0.8);
            backdrop-filter: blur(8px);
            border: 1px solid rgba(30, 58, 138, 0.05);
            border-radius: 18px;
            padding: 1.25rem;
            margin-bottom: 1rem;
            transition: all 0.3s ease;
        }

        .ann-card:hover {
            transform: translateX(5px);
            background: white;
            border-color: var(--accent-blue);
            box-shadow: 0 8px 20px rgba(30, 58, 138, 0.05);
        }

        .ann-type-icon {
            width: 40px;
            height: 40px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.1rem;
            flex-shrink: 0;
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

                <!-- Due Date Notifications Container -->
                <div id="notificationContainer" style="margin-bottom: 20px;"></div>

                <!-- ===== OVERVIEW TAB ===== -->
                <div id="overview" class="tab-content active">
                    <!-- PREMIUM GREETING SECTION -->
                    <?php
                    $hour = date('H');
                    if ($hour >= 5 && $hour < 12) {
                        $greeting_time = "Good Morning";
                        $greeting_icon = "fa-sun";
                        $icon_color = "#f59e0b";
                        $mood_text = "Start your day by checking your water consumption.";
                    } elseif ($hour >= 12 && $hour < 17) {
                        $greeting_time = "Good Afternoon";
                        $greeting_icon = "fa-cloud-sun";
                        $icon_color = "#3b82f6";
                        $mood_text = "Stay hydrated! Here's your current account status.";
                    } elseif ($hour >= 17 && $hour < 21) {
                        $greeting_time = "Good Evening";
                        $greeting_icon = "fa-moon";
                        $icon_color = "#6366f1";
                        $mood_text = "Relax and review your billing history for the month.";
                    } else {
                        $greeting_time = "Working Late?";
                        $greeting_icon = "fa-stars"; // Using moon if stars not available, or just moon
                        $greeting_icon = "fa-moon"; 
                        $icon_color = "#1e3a8a";
                        $mood_text = "Night owl? Your account is secure and up to date.";
                    }
                    $display_name = $_SESSION['full_name'] ?? $_SESSION['username'];
                    $first_name = ucfirst(strtolower(explode(' ', trim($display_name))[0]));
                    ?>
                    <div class="glass-card premium-greeting-card" style="margin-bottom: 2.5rem; padding: 2rem; border-radius: 30px; animation: slideUpFade 0.8s ease-out; display: flex; justify-content: space-between; align-items: center; background: linear-gradient(135deg, rgba(255,255,255,0.8) 0%, rgba(235,245,255,0.5) 100%); border: 1px solid var(--border-color);">
                        <div style="display: flex; align-items: center; gap: 2rem;">
                            <div style="width: 70px; height: 70px; background: white; border-radius: 20px; display: flex; align-items: center; justify-content: center; font-size: 2rem; color: <?= $icon_color ?>; box-shadow: 0 10px 20px rgba(0,0,0,0.05); border: 1px solid rgba(0,0,0,0.05);">
                                <i class="fas <?= $greeting_icon ?>"></i>
                            </div>
                            <div>
                                <div style="display: flex; align-items: center; gap: 8px; margin-bottom: 0.25rem;">
                                    <span style="font-size: 0.8rem; font-weight: 700; color: var(--accent-blue); text-transform: uppercase; letter-spacing: 1.5px;"><?= $greeting_time ?></span>
                                </div>
                                <h1 style="font-size: 2.2rem; font-weight: 800; color: var(--text-primary); margin: 0; letter-spacing: -1px;">Welcome Back, <?= htmlspecialchars($first_name) ?>!</h1>
                                <p style="color: var(--text-secondary); margin: 0.25rem 0 0; font-weight: 500;"><?= $mood_text ?></p>
                            </div>
                        </div>
                        <div style="text-align: right;" class="print-hide">
                            <div style="background: rgba(16, 185, 129, 0.1); color: #059669; padding: 0.5rem 1rem; border-radius: 50px; font-size: 0.85rem; font-weight: 700; display: inline-flex; align-items: center; gap: 6px; border: 1px solid rgba(16, 185, 129, 0.2);">
                                <i class="fas fa-check-circle"></i> Account Active
                            </div>
                            <div style="font-size: 0.75rem; color: var(--text-secondary); margin-top: 0.5rem; font-weight: 600;">Last login: <?= date('M d, Y') ?></div>
                        </div>
                    </div>

                    <div class="dashboard-grid"
                        style="grid-template-columns:1fr 1fr; gap:1.5rem; margin-bottom:1.5rem;">
                        <div class="gradient-card balance-card">
                            <div class="stat-label-light">Unpaid Balance</div>
                            <div class="stat-val-large" id="currentBalance">₱0.00</div>
                            <div class="stat-label-light">Please settle to avoid disconnection</div>
                        </div>
                        <div class="gradient-card stat-card-blue">
                            <div class="stat-label-light">Last Reading</div>
                            <div class="stat-val-large" id="lastReading">0 m³</div>
                            <div class="stat-label-light">Monitoring your consumption</div>
                        </div>
                    </div>

                    <!-- Bills Card -->
                    <div class="glass-card"
                        style="border-radius:35px; box-shadow:rgba(50,50,93,0.25) 0px 50px 100px -20px, rgba(0,0,0,0.3) 0px 30px 60px -30px, rgba(10,37,64,0.35) 0px -2px 6px 0px inset;">
                        <div
                            style="display:flex; justify-content:space-between; align-items:center; margin-bottom:1.5rem;">
                            <h1 class="card-title">My Bills</h1>
                            <div class="print-hide">
                                <button onclick="exportTableToPDF()" class="btn btn-primary"
                                    style="padding:15px; font-size:0.8rem; width:auto; border-radius:4px; border:none; color:white; cursor:pointer;"><i
                                        class="fas fa-file-pdf"></i> Export PDF</button>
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

                <div id="payment_history" class="tab-content">
                    <div class="dashboard-grid"
                        style="grid-template-columns:repeat(4,1fr); gap:1rem; margin-bottom:1.5rem;">
                        <div class="gradient-card"
                            style="padding:1.25rem; background:linear-gradient(135deg, #1e3a8a 0%, #1e40af 100%);">
                            <div class="stat-label-light">Total Bills</div>
                            <div class="stat-val-large" id="hist_total_bills" style="font-size:1.8rem;">0</div>
                        </div>
                        <div class="gradient-card"
                            style="padding:1.25rem; background:linear-gradient(135deg, #3b82f6 0%, #2563eb 100%);">
                            <div class="stat-label-light">Amount Paid</div>
                            <div class="stat-val-large" id="hist_total_paid" style="font-size:1.8rem;">₱0.00</div>
                        </div>
                        <div class="gradient-card"
                            style="padding:1.25rem; background:linear-gradient(135deg, #1e40af 0%, #3b82f6 100%);">
                            <div class="stat-label-light">Rem. Balance</div>
                            <div class="stat-val-large" id="hist_total_balance" style="font-size:1.8rem;">₱0.00</div>
                        </div>
                        <div class="gradient-card"
                            style="padding:1.25rem; background:linear-gradient(135deg, #1e3a8a 0%, #3b82f6 100%);">
                            <div class="stat-label-light">Transactions</div>
                            <div class="stat-val-large" id="hist_total_txns" style="font-size:1.8rem;">0</div>
                        </div>
                    </div>

                    <!-- Payment History Card -->
                    <div class="glass-card"
                        style="border-radius:35px; box-shadow:rgba(50,50,93,0.25) 0px 50px 100px -20px, rgba(0,0,0,0.3) 0px 30px 60px -30px, rgba(10,37,64,0.35) 0px -2px 6px 0px inset;">
                        <div
                            style="display:flex; justify-content:space-between; align-items:center; margin-bottom:1.5rem;">
                            <h3 class="card-title" style="margin:0;">Payment History</h3>
                            <div style="display:flex; gap:10px;" class="print-hide">
                                <select id="payHistoryStatus" onchange="filterPaymentHistory()"
                                    style="padding:0.5rem; border-radius:8px; border:1px solid var(--border-color); background:var(--hover-bg); font-size:0.85rem;">
                                    <option value="All">All Status</option>
                                    <option value="Approved">Approved</option>
                                    <option value="Pending">Pending</option>
                                    <option value="Rejected">Rejected</option>
                                </select>
                            </div>
                        </div>
                        <div class="table-responsive">
                            <table id="paymentHistoryTable" class="responsive-table">
                                <thead>
                                    <tr>
                                        <th>Date Paid</th>
                                        <th>Invoice No.</th>
                                        <th>Method</th>
                                        <th>Ref No.</th>
                                        <th>Amount</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody></tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- ===== ANNOUNCEMENTS LIST TAB ===== -->
                <div id="announcements_list" class="tab-content" style="display:none;">
                    <div class="glass-card"
                        style="border-radius:35px; box-shadow:rgba(50,50,93,0.25) 0px 50px 100px -20px, rgba(0,0,0,0.3) 0px 30px 60px -30px, rgba(10,37,64,0.35) 0px -2px 6px 0px inset;">
                        <h2 style="font-weight: 700; margin-bottom: 1.5rem;"><i class="fas fa-bullhorn"
                                style="color:var(--primary-color);"></i> System Announcements</h2>
                        <div id="fullAnnouncementsList">
                            <div style="text-align:center; padding:2rem; color:var(--text-secondary);">Loading
                                announcements...</div>
                        </div>
                    </div>
                </div>

            </div><!-- end page-content -->
        </div><!-- end main-content -->
    </div><!-- end app-container -->

    <!-- ===== PAYMENT MODAL ===== -->
    <div class="modal-overlay" id="paymentModal">
        <div class="modal" style="max-width:450px; padding:1.5rem;">
            <div class="modal-header" style="margin-bottom:1.25rem;">
                <h3 id="paymentModalTitle" style="font-size:1.2rem;">Online Payment</h3>
                <button class="close-btn" onclick="hideModal('paymentModal')">&times;</button>
            </div>
            <form id="paymentForm">
                <input type="hidden" id="pay_bill_id" name="bill_id">
                <div id="paymentAlert" class="alert"></div>
                <div class="form-group" style="margin-bottom:1rem;">
                    <label style="font-size:0.85rem;">Amount to Pay</label>
                    <input type="number" id="pay_amount" name="amount" readonly
                        style="background:#f1f5f9; cursor:not-allowed; font-weight:700; color:var(--primary-color);">
                </div>
                <div class="form-group" style="margin-bottom:1rem;">
                    <label for="payment_method" style="font-size:0.85rem;">Select Payment Method</label>
                    <select id="payment_method" name="payment_method" required class="form-control"
                        onchange="updatePaymentLabel(this.value)" style="padding:0.75rem;">
                        <option value="GCash">GCash</option>
                        <option value="Maya">Maya (PayMaya)</option>
                        <option value="Bank Transfer">Bank Transfer</option>
                        <option value="BDO">BDO Unibank</option>
                        <option value="Landbank">Landbank</option>
                    </select>
                </div>
                <div id="bank_info_container" class="glass-card"
                    style="margin-bottom:1.25rem; padding:1rem; border-left:4px solid var(--primary-color); display:none; background:var(--hover-bg); border-radius:16px;">
                    <div style="font-size:0.75rem; color:var(--text-secondary); margin-bottom:0.25rem;">SEND PAYMENT TO:
                    </div>
                    <div id="bank_account_name"
                        style="font-weight:700; color:var(--text-primary); margin-bottom:0.2rem; font-size:0.9rem;">
                        PAWASS Official Account</div>
                    <div id="bank_account_number"
                        style="font-size:1.1rem; font-weight:800; color:var(--primary-color); letter-spacing:1px;">
                    </div>
                    <div style="font-size:0.7rem; color:var(--text-secondary); margin-top:0.5rem; font-style:italic;">
                        Please ensure the account number is correct.</div>
                </div>
                <div class="form-group" style="margin-bottom:1rem;">
                    <label id="ref_label" for="reference_number" style="font-size:0.85rem;">Reference Number</label>
                    <input type="text" id="reference_number" name="reference_number" required
                        placeholder="Enter reference number" maxlength="30" style="padding:0.75rem;">
                </div>
                <div class="form-group" style="margin-bottom:1.5rem;">
                    <label for="proof_image" style="font-size:0.85rem;">Proof of Payment (Screenshot)</label>
                    <input type="file" id="proof_image" name="proof_image" accept="image/png, image/jpeg" required
                        onchange="previewImage(event, 'paymentImagePreview')"
                        style="padding:0.5rem; font-size:0.85rem;">
                    <img id="paymentImagePreview" src="" alt="Image Preview"
                        style="display:none; max-width:100%; margin-top:10px; border-radius:8px; border:2px dashed #ccc; padding:5px; max-height:150px; object-fit:contain;">
                </div>
                <button type="submit" class="btn btn-primary" id="submitPaymentBtn"
                    style="width:100%; padding:0.85rem;">Submit Payment</button>
            </form>
        </div>
    </div>

    <!-- ===== INVOICE MODAL ===== -->
    <div class="modal-overlay" id="invoiceModal">
        <div class="modal"
            style="max-width: 420px; width: 95%; padding: 0; overflow: hidden; border-radius: 24px; border: 1px solid rgba(255,255,255,0.3); backdrop-filter: blur(15px); background: rgba(var(--surface-color-rgb, 255,255,255), 0.9); box-shadow: 0 25px 80px -12px rgba(0, 0, 0, 0.35);">
            <div class="modal-header"
                style="padding: 1.25rem 1.5rem; margin-bottom: 0; border-bottom: 1px solid var(--border-color); background: transparent; position: sticky; top: 0; z-index: 10; display: flex; justify-content: space-between; align-items: center;">
                <h3 style="margin: 0; font-size: 1.25rem; font-weight: 700; color: var(--text-primary);">Invoice Receipt</h3>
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

    <!-- ===== IMAGE VIEWER MODAL ===== -->
    <div class="modal-overlay" id="imageViewerModal">
        <div class="modal"
            style="max-width:90vw; max-height:90vh; padding:0.5rem; background:transparent; border:none; box-shadow:none;">
            <button class="close-btn" onclick="hideModal('imageViewerModal')"
                style="position:fixed; top:20px; right:20px; background:rgba(0,0,0,0.5); color:white; border-radius:50%; width:40px; height:40px; font-size:24px; z-index:1002;">&times;</button>
            <div style="display:flex; justify-content:center; align-items:center; height:100%;">
                <img id="viewerImage" src="" alt="Complaint Proof"
                    style="max-width:100%; max-height:85vh; object-fit:contain; border-radius:12px; box-shadow:0 20px 50px rgba(0,0,0,0.3);">
            </div>
        </div>
    </div>

    <!-- ===== ANNOUNCEMENT FAB ===== -->
    <div class="announcement-fab" id="announcementFab" onclick="openAnnouncementPopup()">
        <i class="fas fa-bullhorn"></i>
        <div class="announcement-badge" id="announcementBadge">0</div>
    </div>

    <!-- ===== ANNOUNCEMENT POPUP MODAL ===== -->
    <div class="modal-overlay" id="announcementModal">
        <div class="modal" style="max-width:500px; border-radius:24px;">
            <div class="modal-header">
                <h3 style="display:flex; align-items:center; gap:10px;"><i class="fas fa-bullhorn"></i> Announcements
                </h3>
                <button class="close-btn" onclick="hideModal('announcementModal')">&times;</button>
            </div>
            <div id="announcementPopupList" style="max-height:50vh; overflow-y:auto; padding-right:5px;">
                <div style="text-align:center; padding:2rem; color:var(--text-secondary);">Loading announcements...
                </div>
            </div>
        </div>
    </div>

    <script src="../assets/js/main.js"></script>
    <script>
        function updatePaymentLabel(method) {
            const label = document.getElementById('ref_label');
            const title = document.getElementById('paymentModalTitle');
            const bankContainer = document.getElementById('bank_info_container');
            const bankNumber = document.getElementById('bank_account_number');

            label.innerText = method + ' Reference Number';
            title.innerText = 'Pay via ' + method;

            if (window.bankAccounts && window.bankAccounts[method]) {
                bankNumber.innerText = window.bankAccounts[method];
                bankContainer.style.display = 'block';
            } else if (window.bankAccounts && method !== 'GCash' && method !== 'Maya' && window.bankAccounts['Bank Transfer']) {
                bankNumber.innerText = window.bankAccounts['Bank Transfer'];
                bankContainer.style.display = 'block';
            } else {
                bankContainer.style.display = 'none';
            }
        }

        function showInvoiceModal(billId) {
            document.getElementById('invoiceIframe').src = 'print_invoice.php?id=' + billId;
            showModal('invoiceModal');
        }

        function printIframeInvoice() {
            const iframe = document.getElementById('invoiceIframe');
            if (iframe && iframe.contentWindow) {
                iframe.contentWindow.print();
            }
        }

        function togglePassword(id, btn) {
            let pwd = document.getElementById(id);
            let icon = btn.querySelector('i');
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

        document.addEventListener('DOMContentLoaded', () => {
            loadDashboardData();

            // Handle tab from URL
            const urlParams = new URLSearchParams(window.location.search);
            const tab = urlParams.get('tab') || 'overview';
            switchTab(tab);
        });

        function switchTab(tabId) {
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

        function scrollToBill(billId) {
            switchTab('overview');
            setTimeout(() => {
                const rows = document.querySelectorAll('#billsTable tbody tr');
                rows.forEach(row => {
                    const payBtn = row.querySelector('.pay-btn');
                    if (payBtn && payBtn.dataset.id == billId) {
                        row.scrollIntoView({ behavior: 'smooth', block: 'center' });
                        row.style.outline = '3px solid var(--primary-color)';
                        setTimeout(() => row.style.outline = 'none', 3000);
                    }
                });
            }, 300);
        }

        function openAnnouncementPopup() {
            showModal('announcementModal');
            document.getElementById('announcementBadge').style.display = 'none';
            localStorage.setItem('lastAnnouncementViewed', Date.now());
        }

        async function loadDashboardData() {
            try {
                const res = await fetch(`../api/customer.php?action=get_data&_=${Date.now()}`);
                const text = await res.text();
                let data;
                try { data = JSON.parse(text); } catch (e) { console.error("Dashboard JSON Parse Error:", text); return; }
                if (data.status === 'error') { console.error("API Error:", data.message); return; }

                window.bankAccounts = data.bank_accounts;

                document.getElementById('currentBalance').innerText = `₱${parseFloat(data.balance).toFixed(2)}`;
                document.getElementById('lastReading').innerText = `${parseFloat(data.last_reading || 0).toFixed(2)} m³`;

                if (data.summary_stats) {
                    document.getElementById('hist_total_bills').innerText = data.summary_stats.total_bills;
                    document.getElementById('hist_total_paid').innerText = `₱${parseFloat(data.summary_stats.total_paid).toLocaleString(undefined, { minimumFractionDigits: 2 })}`;
                    document.getElementById('hist_total_balance').innerText = `₱${parseFloat(data.summary_stats.total_balance).toLocaleString(undefined, { minimumFractionDigits: 2 })}`;
                    document.getElementById('hist_total_txns').innerText = data.summary_stats.total_transactions;
                }

                const payHistBody = document.querySelector('#paymentHistoryTable tbody');
                if (payHistBody) {
                    window.customerPaymentsRaw = data.payments_history;
                    renderPaymentHistoryTable(data.payments_history);
                }

                const customerName = data.profile.name || 'Customer';
                if (document.getElementById('welcomeMessage')) document.getElementById('welcomeMessage').innerText = `Welcome Back, ${customerName}!`;
                if (document.getElementById('header_user_name')) document.getElementById('header_user_name').innerText = customerName;

                if (data.profile.profile_picture) {
                    const pfpPath = '../assets/uploads/profiles/' + data.profile.profile_picture + '?v=' + Date.now();
                    if (document.getElementById('sidebar_pfp')) document.getElementById('sidebar_pfp').src = pfpPath;
                } else {
                    const defaultPath = 'https://ui-avatars.com/api/?name=' + encodeURIComponent(data.profile.name) + '&background=6366f1&color=fff';
                    if (document.getElementById('sidebar_pfp')) document.getElementById('sidebar_pfp').src = defaultPath;
                }

                const billsBody = document.querySelector('#billsTable tbody');
                billsBody.innerHTML = '';
                let hasOverdue = false;
                if (data.bills.length === 0) {
                    billsBody.innerHTML = '<tr><td colspan="7" style="text-align:center;">No bills found.</td></tr>';
                } else {
                    let today = new Date().toISOString().split('T')[0];
                    data.bills.forEach(b => {
                        let isOverdue = (b.status === 'Pending' || b.status === 'Unpaid' || b.status === 'Overdue') && b.due_date && b.due_date < today;
                        if (isOverdue) hasOverdue = true;
                        let rowClass = isOverdue ? 'row-overdue' : '';
                        let displayAmount = parseFloat(b.total_amount || 0);

                        let statusBadge = '';
                        if (isOverdue) statusBadge = `<span class="badge bg-overdue"><i class="fas fa-times-circle"></i> Overdue</span>`;
                        else if (b.status === 'Paid') statusBadge = `<span class="badge bg-paid"><i class="fas fa-check-circle"></i> Paid</span>`;
                        else if (b.status === 'Pending' || b.status === 'Unpaid') statusBadge = `<span class="badge bg-pending"><i class="fas fa-hourglass-half"></i> ${b.status}</span>`;
                        else statusBadge = `<span class="badge bg-pending">${b.status}</span>`;

                        let actionBtn = b.status !== 'Paid' && b.status !== 'For Verification'
                            ? `<button class="btn btn-primary pay-btn" style="padding:0.25rem 0.5rem; font-size:0.75rem;" data-id="${b.id}" data-amount="${displayAmount}">Pay Online</button>` : '';
                        let printBtn = `<button class="btn btn-secondary print-invoice-btn" style="padding:0.25rem 0.5rem; font-size:0.75rem; background:#4b5563; color:white; border:none; border-radius:4px; margin-left:4px; cursor:pointer;" onclick="showInvoiceModal(${b.id})"><i class="fas fa-file-invoice"></i> View Invoice</button>`;
                        let billDisplay = `${b.bill_number}`;

                        billsBody.innerHTML += `<tr class="${rowClass}">
                        <td data-label="Bill No.">${billDisplay}</td>
                        <td data-label="Bill Date">${b.bill_date}</td>
                        <td data-label="Due Date">${b.due_date}</td>
                        <td data-label="Consumption">${b.consumption || 0} <small>m³</small></td>
                        <td data-label="Amount Due">₱${displayAmount.toFixed(2)}</td>
                        <td data-label="Status">${statusBadge}</td>
                        <td data-label="Action" class="print-hide">${actionBtn} ${printBtn}</td>
                    </tr>`;
                    });
                }
                const notificationContainer = document.getElementById('notificationContainer');
                if (notificationContainer) notificationContainer.style.display = 'none';

                const annDiv = document.getElementById('announcementsList');
                const fullAnnDiv = document.getElementById('fullAnnouncementsList');
                let annHtml = '';

                // Combine system alerts and regular announcements
                let combinedAnnouncements = [];
                
                if (data.due_date_alerts && data.due_date_alerts.length > 0) {
                    data.due_date_alerts.forEach(alert => {
                        combinedAnnouncements.push({
                            title: alert.level,
                            content: alert.message,
                            created_at: new Date().toISOString(), // System generated
                            is_system: true,
                            type: alert.type,
                            bill_id: alert.bill_id
                        });
                    });
                }

                if (data.announcements && data.announcements.length > 0) {
                    combinedAnnouncements = combinedAnnouncements.concat(data.announcements);
                }

                if (combinedAnnouncements.length === 0) {
                    annHtml = '<div style="text-align:center; padding:2rem; color:var(--text-secondary);">No announcements or reminders.</div>';
                } else {
                    combinedAnnouncements.forEach(a => {
                        const dateStr = a.created_at ? new Date(a.created_at).toLocaleDateString() : 'N/A';
                        const isSystem = a.is_system || false;
                        const borderColor = isSystem ? (a.type === 'danger' ? '#ef4444' : (a.type === 'warning' ? '#f59e0b' : '#3b82f6')) : 'var(--primary-color)';
                        const icon = isSystem ? (a.type === 'danger' ? 'fa-exclamation-circle' : (a.type === 'warning' ? 'fa-clock' : 'fa-info-circle')) : 'fa-bullhorn';
                        const iconBg = isSystem ? (a.type === 'danger' ? 'rgba(239, 68, 68, 0.1)' : (a.type === 'warning' ? 'rgba(245, 158, 11, 0.1)' : 'rgba(59, 130, 246, 0.1)')) : 'rgba(30, 58, 138, 0.1)';
                        const iconColor = isSystem ? (a.type === 'danger' ? '#ef4444' : (a.type === 'warning' ? '#f59e0b' : '#3b82f6')) : 'var(--primary-blue)';
                        const titleLabel = isSystem ? (a.type === 'danger' ? 'Overdue Payment' : (a.type === 'warning' ? 'Due Today' : 'Upcoming Due Date')) : a.title;

                        annHtml += `
                        <div class="ann-card">
                            <div style="display:flex; gap:1.25rem; align-items:flex-start;">
                                <div class="ann-type-icon" style="background:${iconBg}; color:${iconColor};">
                                    <i class="fas ${icon}"></i>
                                </div>
                                <div style="flex:1;">
                                    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:0.5rem;">
                                        <div>
                                            ${isSystem ? `<span style="font-size:0.7rem; font-weight:800; text-transform:uppercase; letter-spacing:1px; color:${iconColor}; display:block; margin-bottom:2px;">${a.title}</span>` : ''}
                                            <h4 style="margin:0; font-size:1.15rem; font-weight:800; color:var(--primary-blue);">${titleLabel}</h4>
                                        </div>
                                        <small style="font-size:0.8rem; color:var(--text-secondary); font-weight:600;">${dateStr}</small>
                                    </div>
                                    <p style="margin:0; font-size:1rem; line-height:1.6; color:var(--text-secondary); font-weight:500;">${a.content}</p>
                                    ${isSystem ? `
                                        <div style="margin-top:1.25rem;">
                                            <button class="btn btn-primary" style="padding:8px 20px; font-size:0.85rem; width:auto; background:${iconColor}; border:none; border-radius:12px;" onclick="scrollToBill(${a.bill_id})">
                                                <i class="fas fa-arrow-right"></i> View Bill Details
                                            </button>
                                        </div>` : ''}
                                </div>
                            </div>
                        </div>`;
                    });
                }
                
                if (annDiv) annDiv.innerHTML = annHtml;
                if (fullAnnDiv) fullAnnDiv.innerHTML = annHtml;

                renderPopupAnnouncements(combinedAnnouncements);

                document.querySelectorAll('.pay-btn').forEach(btn => {
                    btn.addEventListener('click', function () {
                        document.getElementById('pay_bill_id').value = this.dataset.id;
                        document.getElementById('pay_amount').value = this.dataset.amount;
                        updatePaymentLabel(document.getElementById('payment_method').value);
                        showModal('paymentModal');
                    });
                });

            } catch (e) { console.error(e); }
        }

        function renderPaymentHistoryTable(payments) {
            const tbody = document.querySelector('#paymentHistoryTable tbody');
            if (!tbody) return;
            tbody.innerHTML = '';
            if (payments.length === 0) {
                tbody.innerHTML = '<tr><td colspan="6" style="text-align:center;">No payment records found.</td></tr>';
                return;
            }
            payments.forEach(p => {
                const statusClass = p.status === 'Approved' ? 'bg-paid' : (p.status === 'Pending' ? 'bg-pending' : 'bg-overdue');
                tbody.innerHTML += `
                <tr>
                    <td data-label="Date Paid">${p.payment_date}</td>
                    <td data-label="Invoice No.">${p.bill_number}</td>
                    <td data-label="Method">${p.payment_method}</td>
                    <td data-label="Ref No.">${p.reference_number || '-'}</td>
                    <td data-label="Amount" style="font-weight:700;">₱${parseFloat(p.amount_paid).toFixed(2)}</td>
                    <td data-label="Status"><span class="badge ${statusClass}">${p.status}</span></td>
                </tr>`;
            });
        }

        function filterPaymentHistory() {
            const status = document.getElementById('payHistoryStatus').value;
            let filtered = window.customerPaymentsRaw || [];
            if (status !== 'All') filtered = filtered.filter(p => p.status === status);
            renderPaymentHistoryTable(filtered);
        }

        function renderPopupAnnouncements(announcements) {
            const container = document.getElementById('announcementPopupList');
            const badge = document.getElementById('announcementBadge');
            if (!container) return;

            if (announcements.length === 0) {
                container.innerHTML = '<div style="text-align:center; padding:3rem 1rem;"><i class="fas fa-bell-slash" style="font-size:3rem; opacity:0.1; color:var(--primary-blue); margin-bottom:1rem; display:block;"></i><div style="color:var(--text-secondary); font-weight:600;">No announcements yet.</div></div>';
                if (badge) badge.style.display = 'none';
                return;
            }

            const lastViewed = localStorage.getItem('lastAnnouncementViewed') || 0;
            let unviewedCount = 0;

            let html = '';
            announcements.forEach(a => {
                const aTime = a.created_at ? new Date(a.created_at).getTime() : 0;
                if (aTime > lastViewed) unviewedCount++;

                const isSystem = a.is_system || false;
                const icon = isSystem ? (a.type === 'danger' ? 'fa-exclamation-circle' : 'fa-clock') : 'fa-bullhorn';
                const iconBg = isSystem ? (a.type === 'danger' ? 'rgba(239, 68, 68, 0.1)' : 'rgba(245, 158, 11, 0.1)') : 'rgba(30, 58, 138, 0.1)';
                const iconColor = isSystem ? (a.type === 'danger' ? '#ef4444' : '#f59e0b') : 'var(--primary-blue)';

                html += `
                <div class="ann-card">
                    <div style="display:flex; gap:1rem; align-items:flex-start;">
                        <div class="ann-type-icon" style="background:${iconBg}; color:${iconColor};">
                            <i class="fas ${icon}"></i>
                        </div>
                        <div style="flex:1;">
                            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:0.25rem;">
                                <h4 style="margin:0; font-size:1rem; font-weight:800; color:var(--primary-blue);">${a.title}</h4>
                                <small style="font-size:0.7rem; color:var(--text-secondary); font-weight:600;">${new Date(a.created_at).toLocaleDateString()}</small>
                            </div>
                            <p style="margin:0; font-size:0.9rem; line-height:1.5; color:var(--text-secondary); font-weight:500;">${a.content}</p>
                        </div>
                    </div>
                </div>`;
            });

            container.innerHTML = html;

            if (unviewedCount > 0 && badge) {
                badge.innerText = unviewedCount;
                badge.style.display = 'flex';
            } else if (badge) {
                badge.style.display = 'none';
            }
        }


        document.getElementById('paymentForm').addEventListener('submit', async function (e) {
            e.preventDefault();
            const btn = document.getElementById('submitPaymentBtn');
            const alertBox = document.getElementById('paymentAlert');
            btn.disabled = true;
            if (document.getElementById('proof_image').files[0].size > 5 * 1024 * 1024) {
                alertBox.className = 'alert error'; alertBox.innerText = 'Image too large.'; alertBox.style.display = 'block';
                btn.disabled = false; return;
            }
            try {
                const res = await fetch('../api/customer.php?action=upload_payment', { method: 'POST', body: new FormData(this) });
                const result = await res.json();
                if (result.status === 'success') {
                    showToast('Payment submitted. Awaiting approval.');
                    hideModal('paymentModal'); loadDashboardData(); this.reset(); alertBox.style.display = 'none'; btn.disabled = false;
                } else {
                    alertBox.className = 'alert error'; alertBox.innerText = result.message; alertBox.style.display = 'block'; btn.disabled = false;
                }
            } catch (e) { showToast('Error processing payment.', 'error'); btn.disabled = false; }
        });


        setInterval(() => { if (typeof loadDashboardData === 'function') loadDashboardData(); }, 15000);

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

        function previewImage(event, previewId) {
            var reader = new FileReader();
            var imageField = document.getElementById(previewId);
            reader.onload = function () {
                if (reader.readyState === 2) { imageField.src = reader.result; imageField.style.display = "block"; }
            };
            if (event.target.files[0]) reader.readAsDataURL(event.target.files[0]);
        }

        async function updateProfilePicture(input) {
            if (!input.files || !input.files[0]) return;
            const file = input.files[0];
            if (file.size > 5 * 1024 * 1024) { await NiceAlert('Image too large (Max 5MB).', 'File Size Error', 'error'); return; }
            const formData = new FormData();
            formData.append('profile_picture', file);
            try {
                const res = await fetch('../api/customer.php?action=update_pfp', { method: 'POST', body: formData });
                const data = await res.json();
                if (data.status === 'success') {
                    if (typeof showToast === 'function') showToast('Profile picture updated!');
                    else NiceToast('Profile picture updated!');
                } else { NiceToast(data.message || 'Update failed.', 'error'); }
            } catch (e) { console.error(e); NiceToast('Network error.', 'error'); }
        }

        let formChanged = false;
        document.querySelectorAll("form input[type='text'], form textarea").forEach(input => {
            input.addEventListener("input", () => { formChanged = true; });
        });
        document.querySelectorAll("form").forEach(form => {
            form.addEventListener("submit", () => { formChanged = false; });
        });
        window.addEventListener("beforeunload", (event) => {
            if (formChanged) { event.preventDefault(); event.returnValue = "You have unsaved changes. Are you sure you want to leave?"; }
        });
    </script>
</body>

</html>