<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'customer') {
    header("Location: ../login.php");
    exit;
}
$page_title = 'My Complaints - E-PAWASS';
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
            --text-primary    : #1e293b;
            --text-secondary  : #64748b;
        }

        /* ═══════════════════════════════════════════════════
           BASE CARD — every surface uses this
        ════════════════════════════════════════════════════ */
        .c-card {
            background    : #ffffff;
            border-radius : var(--card-radius);
            padding       : var(--card-padding);
            box-shadow    : var(--card-shadow);
            border        : 1px solid var(--border-color);
            position      : relative;
            overflow      : hidden;
            transition    : all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }

        /* children float above */
        .c-card > * { position: relative; z-index: 2; }

        /* hover modifier */
        .c-card--hover:hover {
            transform  : translateY(-5px);
            box-shadow : var(--card-shadow-hover);
            border-color: rgba(59, 130, 246, 0.3);
        }

        /* ═══════════════════════════════════════════════════
           SECTION HEADER — identical on both columns
        ════════════════════════════════════════════════════ */
        .col-header {
            display       : flex;
            align-items   : center;
            gap           : 1rem;
            margin-bottom : 1.5rem;
        }

        /* divider only when the header sits inside a card (form card) */
        .c-card .col-header {
            padding-bottom : 1.5rem;
            border-bottom  : 1px solid rgba(30, 58, 138, 0.05);
        }

        .col-header__icon {
            width           : 48px;
            height          : 48px;
            border-radius   : 16px;
            background      : linear-gradient(135deg, var(--primary-blue), var(--accent-blue));
            color           : white;
            display         : flex;
            align-items     : center;
            justify-content : center;
            font-size       : 1.2rem;
            flex-shrink     : 0;
            box-shadow      : 0 8px 16px rgba(30, 58, 138, 0.2);
        }

        .col-header__title {
            font-size   : 1.5rem;
            font-weight : 800;
            color       : var(--primary-blue);
            line-height : 1.2;
            letter-spacing: -0.5px;
        }

        .col-header__sub {
            font-size  : 0.85rem;
            color      : var(--text-secondary);
            margin-top : 4px;
            font-weight: 500;
        }

        /* ═══════════════════════════════════════════════════
           PAGE LAYOUT
        ════════════════════════════════════════════════════ */
        .complaint-container {
            display               : grid;
            grid-template-columns : 360px 1fr;
            gap                   : 1.75rem;
            align-items           : start;
        }

        .col-left {
            display        : flex;
            flex-direction : column;
            gap            : var(--card-gap);
            position       : sticky;
            top            : 100px;
        }

        .col-right {
            display        : flex;
            flex-direction : column;
            gap            : var(--card-gap);
        }

        /* ═══════════════════════════════════════════════════
           FORM ELEMENTS — shared by form card + modal
        ════════════════════════════════════════════════════ */
        .form-group { margin-bottom: 1rem; }

        .form-group label {
            display        : block;
            font-size      : 0.8rem;
            font-weight    : 800;
            color          : var(--primary-blue);
            text-transform : uppercase;
            letter-spacing : 1px;
            margin-bottom  : 0.6rem;
        }

        .form-group input,
        .form-group textarea {
            width        : 100%;
            padding      : var(--input-padding);
            border-radius: var(--input-radius);
            border       : 1px solid rgba(30, 58, 138, 0.1);
            background   : white;
            color        : var(--text-primary);
            font-size    : 0.9rem;
            font-family  : inherit;
            transition   : all 0.3s ease;
            resize       : vertical;
            box-sizing   : border-box;
        }

        .form-group input:focus,
        .form-group textarea:focus {
            outline      : none;
            border-color : var(--accent-blue);
            box-shadow   : 0 0 0 4px rgba(59, 130, 246, 0.1);
            background   : white;
        }

        .upload-label {
            display         : flex;
            align-items     : center;
            justify-content : center;
            gap             : 0.75rem;
            width           : 100%;
            padding         : var(--input-padding);
            border-radius   : var(--input-radius);
            border          : 2px dashed rgba(30, 58, 138, 0.1);
            background      : rgba(30, 58, 138, 0.02);
            color           : var(--primary-blue);
            font-size       : 0.9rem;
            font-weight     : 700;
            cursor          : pointer;
            transition      : all 0.3s ease;
            box-sizing      : border-box;
        }

        .upload-label:hover {
            border-color : var(--accent-blue);
            color        : var(--accent-blue);
            background   : rgba(59, 130, 246, 0.05);
        }

        .img-preview {
            width         : 100%;
            max-height    : 140px;
            object-fit    : contain;
            border-radius : var(--input-radius);
            margin-top    : 0.75rem;
            display       : none;
            border        : 1px solid var(--border-soft);
        }

        .btn-full {
            width          : 100%;
            margin-top     : 0.25rem;
            padding        : 0.95rem;
            border-radius  : var(--input-radius);
            font-weight    : 700;
            font-size      : 0.9rem;
            letter-spacing : 0.2px;
        }

        /* ── Complaint item row (inside parent card) ── */
        .cc-item {
            position      : relative;
            padding       : 1.5rem 0;
            border-bottom : 1px solid rgba(30, 58, 138, 0.05);
            transition    : all 0.3s ease;
        }

        .cc-item:first-child { padding-top: 0; }
        .cc-item:last-child  { border-bottom: none; padding-bottom: 0; }

        /* ── Complaint card anatomy ── */

        /* inner flex row */
        .cc-inner {
            display : flex;
            gap     : 1rem;
        }

        /* icon badge — mirrors col-header__icon exactly */
        .cc-badge {
            width           : 40px;
            height          : 40px;
            border-radius   : 12px;
            background      : rgba(99, 102, 241, 0.08);
            display         : flex;
            align-items     : center;
            justify-content : center;
            flex-shrink     : 0;
            font-size       : 1rem;
            color           : var(--primary-color);
        }

        .cc-body { flex: 1; min-width: 0; }

        /* row 1: title + date + thumb */
        .cc-row1 {
            display         : flex;
            justify-content : space-between;
            align-items     : flex-start;
            gap             : 0.75rem;
            margin-bottom   : 0.5rem;
        }

        .cc-subject {
            font-size    : 1.25rem;
            font-weight  : 800;
            color        : var(--primary-blue);
            margin-bottom: 0.25rem;
            letter-spacing: -0.3px;
        }

        .cc-date {
            font-size : 0.8rem;
            color     : var(--text-secondary);
            font-weight: 600;
        }

        .cc-desc {
            font-size          : 0.95rem;
            color              : var(--text-secondary);
            line-height        : 1.6;
            margin-bottom      : 1rem;
            font-weight        : 500;
        }

        /* image thumb */
        .cc-thumb {
            width        : 70px;
            height       : 70px;
            border-radius: 10px;
            object-fit   : cover;
            flex-shrink  : 0;
            cursor       : pointer;
            border       : 2px solid var(--border-soft);
            transition   : transform 0.2s, box-shadow 0.2s;
        }
        .cc-thumb:hover { transform: scale(1.06); box-shadow: var(--shadow-md); }

        /* response box */
        .cc-response {
            background    : rgba(30, 58, 138, 0.04);
            border-radius : 16px;
            padding       : 1rem 1.25rem;
            margin-bottom : 1rem;
            border-left   : 4px solid var(--accent-blue);
        }
        .cc-response strong {
            display        : block;
            margin-bottom  : 0.4rem;
            color          : var(--primary-blue);
            font-size      : 0.8rem;
            text-transform : uppercase;
            letter-spacing : 0.8px;
            font-weight    : 800;
        }
        .cc-response p {
            margin     : 0;
            font-size  : 0.9rem;
            color      : var(--text-primary);
            line-height: 1.5;
        }

        /* status pipeline — premium redesign */
        .cc-pipeline {
            display         : flex;
            align-items     : center;
            justify-content : space-between;
            padding-top     : 1.25rem;
            margin-top      : 0.5rem;
            border-top      : 1px solid var(--border-soft);
            position        : relative;
        }

        /* The track behind the steps */
        .pip-track {
            position: absolute;
            top: 2.2rem; /* Aligned with the center of the icons */
            left: 20px;
            right: 20px;
            height: 4px;
            background: var(--border-soft);
            z-index: 1;
            border-radius: 10px;
        }

        .pip-progress {
            position: absolute;
            top: 0;
            left: 0;
            height: 100%;
            background: var(--primary-gradient);
            border-radius: 10px;
            transition: width 0.6s cubic-bezier(0.4, 0, 0.2, 1);
        }

        .pip-step {
            display        : flex;
            flex-direction : column;
            align-items    : center;
            gap            : 0.5rem;
            position       : relative;
            z-index        : 2;
            width          : 80px;
        }

        .pip-icon {
            width           : 32px;
            height          : 32px;
            border-radius   : 50%;
            background      : var(--surface-color);
            border          : 3px solid var(--border-soft);
            display         : flex;
            align-items     : center;
            justify-content : center;
            font-size       : 0.8rem;
            color           : var(--text-secondary);
            transition      : all 0.4s ease;
            box-shadow      : 0 0 0 4px var(--surface-color);
        }

        .pip-label {
            font-size      : 0.7rem;
            font-weight    : 700;
            text-transform : uppercase;
            letter-spacing : 0.5px;
            color          : var(--text-secondary);
            transition     : color 0.4s ease;
        }

        /* Active / Resolved States */
        .pip-step.active .pip-icon {
            border-color : var(--accent-blue);
            color        : var(--accent-blue);
            background   : white;
            box-shadow   : 0 0 0 4px var(--surface-color), 0 0 15px rgba(59, 130, 246, 0.3);
            animation    : pipPulse 2s infinite;
        }
        
        .pip-step.active .pip-label { color: var(--accent-blue); }

        .pip-step.resolved .pip-icon {
            border-color : #10b981;
            background   : #10b981;
            color        : white;
        }
        
        .pip-step.resolved .pip-label { color: #10b981; }

        @keyframes pipPulse {
            0% { box-shadow: 0 0 0 0 rgba(59, 130, 246, 0.4); }
            70% { box-shadow: 0 0 0 10px rgba(59, 130, 246, 0); }
            100% { box-shadow: 0 0 0 0 rgba(59, 130, 246, 0); }
        }

        /* edit float button */
        .cc-edit-btn {
            position        : absolute;
            top             : 1.25rem;
            right           : 0;
            width           : 32px;
            height          : 32px;
            border-radius   : 10px;
            display         : flex;
            align-items     : center;
            justify-content : center;
            background      : var(--hover-bg);
            color           : var(--text-secondary);
            border          : none;
            cursor          : pointer;
            font-size       : 0.78rem;
            transition      : background 0.2s, color 0.2s, transform 0.2s;
            z-index         : 3;
        }
        .cc-edit-btn:hover {
            background : var(--primary-color);
            color      : #fff;
            transform  : rotate(12deg);
        }

        /* ═══════════════════════════════════════════════════
           EMPTY STATE
        ════════════════════════════════════════════════════ */
        .empty-state {
            text-align    : center;
            padding       : 3.5rem 2rem;
            background    : var(--surface-color);
            border-radius : var(--card-radius);
            border        : 2px dashed var(--border-color);
        }
        .empty-state i  { font-size: 2.5rem; color: var(--border-color); display: block; margin-bottom: 1rem; }
        .empty-state h3 { font-weight: 700; font-size: 1rem; margin-bottom: 0.4rem; }
        .empty-state p  { color: var(--text-secondary); font-size: 0.85rem; }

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
            <div class="complaint-container">

                <!-- ══════════ LEFT — FORM ══════════ -->
                <div class="col-left">
                    <div class="c-card">
                        <div class="col-header">
                            <div class="col-header__icon"><i class="fas fa-edit"></i></div>
                            <div>
                                <div class="col-header__title">File a Complaint</div>
                                <div class="col-header__sub">Tell us what's wrong</div>
                            </div>
                        </div>
                        <form id="complaintForm">
                            <div id="complaintAlert" class="alert"></div>

                            <div class="form-group">
                                <label>What's the issue?</label>
                                <input type="text" name="subject" required placeholder="e.g. Broken Pipe, No Water">
                            </div>

                            <div class="form-group">
                                <label>Detailed Description</label>
                                <textarea name="description" rows="5" required placeholder="Tell us more about the problem..."></textarea>
                            </div>

                            <div class="form-group">
                                <label>
                                    Attachment
                                    <span style="opacity:.45;font-size:.68rem;text-transform:none;letter-spacing:0;font-weight:500;">(optional)</span>
                                </label>
                                <input type="file" name="proof_image" id="proof_image"
                                       accept="image/png,image/jpeg"
                                       onchange="previewComplaintImage(event)"
                                       style="display:none;">
                                <label for="proof_image" class="upload-label">
                                    <i class="fas fa-cloud-upload-alt"></i> Upload Proof Image
                                </label>
                                <img id="imagePreview" class="img-preview">
                            </div>

                            <button type="submit" class="btn btn-primary btn-full" id="complaintBtn">
                                <i class="fas fa-paper-plane" style="margin-right:.4rem;"></i> Submit Report
                            </button>
                        </form>
                    </div>
                </div>

                <!-- ══════════ RIGHT — LIST ══════════ -->
                <div class="col-right">
                    <div class="c-card">
                        <div class="col-header">
                            <div class="col-header__icon"><i class="fas fa-clipboard-list"></i></div>
                            <div>
                                <div class="col-header__title">My Complaints</div>
                                <div class="col-header__sub">Track your submitted reports</div>
                            </div>
                        </div>
                        <div id="complaintList" style="display:flex;flex-direction:column;gap:var(--card-gap);">
                            <div class="empty-state">
                                <h3>Loading…</h3>
                                <p>Fetching your reports, please wait.</p>
                            </div>
                        </div>
                    </div>
                </div>

            </div><!-- /.complaint-container -->
        </div>
    </div>
</div>

<!-- ══════════ EDIT MODAL ══════════ -->
<div class="modal-overlay" id="editComplaintModal">
    <div class="modal c-card" style="max-width:440px;width:100%; max-height: 85vh; overflow-y: auto;">
        <div class="modal-header" style="position: sticky; top: -1.75rem; background: var(--surface-color); z-index: 10; margin: -1.75rem -1.75rem 1rem; padding: 1.75rem 1.75rem 1rem; border-bottom: 1px solid var(--border-soft);">
            <h3 style="font-weight:700;font-size:1rem;">Edit Complaint</h3>
            <button class="close-btn" onclick="hideModal('editComplaintModal')">&times;</button>
        </div>
        <form id="editComplaintForm" style="margin-top:1rem;">
            <input type="hidden" id="edit_comp_id" name="complaint_id">
            <div id="editComplaintAlert" class="alert"></div>

            <div class="form-group">
                <label>Subject</label>
                <input type="text" name="subject" id="edit_comp_subject" required>
            </div>

            <div class="form-group">
                <label>Description</label>
                <textarea name="description" id="edit_comp_desc" rows="5" required></textarea>
            </div>

            <div class="form-group">
                <label>
                    Replace Attachment
                    <span style="opacity:.45;font-size:.68rem;text-transform:none;letter-spacing:0;font-weight:500;">(optional)</span>
                </label>
                <input type="file" name="proof_image" id="edit_proof_image"
                       accept="image/png,image/jpeg"
                       onchange="previewEditImage(event)"
                       style="display:none;">
                <label for="edit_proof_image" class="upload-label">
                    <i class="fas fa-image"></i> Change Image
                </label>
                <img id="editImagePreview" class="img-preview">
            </div>

            <button type="submit" class="btn btn-primary btn-full" id="updateComplaintBtn">
                Update Complaint
            </button>
        </form>
    </div>
</div>

<!-- ══════════ IMAGE VIEWER ══════════ -->
<div class="modal-overlay" id="imageViewerModal" style="padding:0; background-color: rgba(0,0,0,0.85);" onclick="if(event.target===this) hideModal('imageViewerModal')">
    <div style="position:relative;display:inline-flex;max-width:95vw;max-height:95vh;border-radius:14px;overflow:hidden;box-shadow:0 25px 60px rgba(0,0,0,0.6);">
        <button class="close-btn" onclick="hideModal('imageViewerModal')"
                style="position:absolute;top:15px;right:15px;background:rgba(0,0,0,0.5);color:#fff;
                       width:38px;height:38px;border-radius:50%;display:flex;align-items:center;
                       justify-content:center;z-index:10;border:1px solid rgba(255,255,255,0.2);
                       font-size:1.1rem;cursor:pointer;backdrop-filter:blur(4px);">
            <i class="fas fa-times"></i>
        </button>
        <img id="viewerImage" src="" style="width: 85vw; max-width: 1000px; height: auto; object-fit: contain; display: block;">
    </div>
</div>

<script src="../assets/js/main.js"></script>
<script>
document.addEventListener('DOMContentLoaded', loadComplaints);

/* ── Load & render complaints ──────────────────────── */
async function loadComplaints() {
    try {
        const res  = await fetch(`../api/customer.php?action=get_data&_=${Date.now()}`);
        const data = await res.json();
        const list = document.getElementById('complaintList');
        list.innerHTML = '';

        if (!data.complaints || data.complaints.length === 0) {
            list.innerHTML = `
                <div class="empty-state">
                    <i class="fas fa-clipboard-list"></i>
                    <h3>No complaints yet</h3>
                    <p>Everything looks good! Use the form on the left if you have concerns.</p>
                </div>`;
            return;
        }

        data.complaints.forEach(c => {
            let cleanDesc = c.description || '';
            const imgMatch = cleanDesc.match(/\[IMG:(.*?)\]/);
            let imgHtml = '';
            if (imgMatch) {
                const imgPath = `../assets/uploads/complaints/${imgMatch[1]}`;
                imgHtml = `<img src="${imgPath}" class="cc-thumb" onclick="showViewer('${imgPath}')">`;
                cleanDesc = cleanDesc.replace(imgMatch[0], '').trim();
            }

            const isUnresolved = c.status === 'Unresolved';
            const isProcessing = c.status === 'Processing';
            const isResolved   = c.status === 'Resolved';

            let progressWidth = '0%';
            if (isProcessing) progressWidth = '50%';
            if (isResolved) progressWidth = '100%';

            const pipeline = `
                <div class="cc-pipeline">
                    <div class="pip-track">
                        <div class="pip-progress" style="width: ${progressWidth};"></div>
                    </div>
                    <div class="pip-step ${isUnresolved||isProcessing||isResolved?'active':''} ${isResolved?'resolved':''}">
                        <div class="pip-icon"><i class="fas ${isResolved?'fa-check':'fa-inbox'}"></i></div>
                        <div class="pip-label">Received</div>
                    </div>
                    <div class="pip-step ${isProcessing||isResolved?'active':''} ${isResolved?'resolved':''}">
                        <div class="pip-icon"><i class="fas ${isResolved?'fa-check':isProcessing?'fa-sync fa-spin':'fa-cog'}"></i></div>
                        <div class="pip-label">Processing</div>
                    </div>
                    <div class="pip-step ${isResolved?'active resolved':''}">
                        <div class="pip-icon"><i class="fas ${isResolved?'fa-check-double':'fa-flag-checkered'}"></i></div>
                        <div class="pip-label">Resolved</div>
                    </div>
                </div>`;

            const responseHtml = c.response ? `
                <div class="cc-response">
                    <strong><i class="fas fa-reply-all"></i> Official Response</strong>
                    <p>${c.response}</p>
                </div>` : '';

            const editBtn = isUnresolved ? `
                <button class="cc-edit-btn"
                    onclick='openEditModal(${JSON.stringify({id:c.id,subject:c.subject,description:cleanDesc}).replace(/'/g,"&apos;")})'
                    title="Edit Complaint">
                    <i class="fas fa-pen"></i>
                </button>` : '';

            const dateStr = c.created_at 
                ? new Date(c.created_at).toLocaleDateString(undefined, {year:'numeric', month:'short', day:'numeric'})
                : 'Date unknown';

            list.innerHTML += `
                <div class="cc-item">
                    ${editBtn}
                    <div class="cc-inner">
                        <div class="cc-body">
                            <div class="cc-row1">
                                <div style="min-width:0;flex:1;">
                                    <div class="cc-subject">${c.subject}</div>
                                    <div class="cc-date"><i class="far fa-calendar-alt"></i> ${dateStr}</div>
                                </div>
                                ${imgHtml}
                            </div>
                            <div class="cc-desc">${cleanDesc}</div>
                            ${responseHtml}
                            ${pipeline}
                        </div>
                    </div>
                </div>`;
        });
    } catch (e) {
        console.error('Failed to load complaints', e);
    }
}

/* ── Image preview helpers ─────────────────────────── */
function previewComplaintImage(e) {
    const r = new FileReader();
    r.onload = () => { const p = document.getElementById('imagePreview'); p.src = r.result; p.style.display = 'block'; };
    if (e.target.files[0]) r.readAsDataURL(e.target.files[0]);
}
function previewEditImage(e) {
    const r = new FileReader();
    r.onload = () => { const p = document.getElementById('editImagePreview'); p.src = r.result; p.style.display = 'block'; };
    if (e.target.files[0]) r.readAsDataURL(e.target.files[0]);
}

/* ── Submit ────────────────────────────────────────── */
document.getElementById('complaintForm').addEventListener('submit', async function(e) {
    e.preventDefault();
    const btn = document.getElementById('complaintBtn');
    const alertBox = document.getElementById('complaintAlert');
    btn.disabled = true;
    try {
        const res  = await fetch('../api/customer.php?action=submit_complaint', {method:'POST', body:new FormData(this)});
        const data = await res.json();
        if (data.status === 'success') {
            if (window.showToast) window.showToast('Complaint submitted successfully!');
            this.reset();
            document.getElementById('imagePreview').style.display = 'none';
            loadComplaints();
        } else {
            alertBox.className = 'alert error';
            alertBox.innerText = data.message;
            alertBox.style.display = 'block';
        }
    } catch {
        alertBox.className = 'alert error';
        alertBox.innerText = 'Network error.';
        alertBox.style.display = 'block';
    } finally { btn.disabled = false; }
});

/* ── Edit modal ────────────────────────────────────── */
function openEditModal(data) {
    document.getElementById('edit_comp_id').value      = data.id;
    document.getElementById('edit_comp_subject').value = data.subject;
    document.getElementById('edit_comp_desc').value    = data.description;
    const p = document.getElementById('editImagePreview');
    p.src = ''; p.style.display = 'none';
    document.getElementById('edit_proof_image').value = '';
    showModal('editComplaintModal');
}

document.getElementById('editComplaintForm').addEventListener('submit', async function(e) {
    e.preventDefault();
    const btn = document.getElementById('updateComplaintBtn');
    btn.disabled = true;
    try {
        const res  = await fetch('../api/customer.php?action=edit_complaint', {method:'POST', body:new FormData(this)});
        const data = await res.json();
        if (data.status === 'success') {
            hideModal('editComplaintModal');
            if (window.showToast) window.showToast('Complaint updated successfully.');
            loadComplaints();
        } else { NiceAlert(data.message, 'Update Failed', 'error'); }
    } catch { NiceAlert('Error updating complaint.', 'Error', 'error'); }
    finally { btn.disabled = false; }
});

/* ── Modal helpers ─────────────────────────────────── */
function showViewer(src) { document.getElementById('viewerImage').src = src; showModal('imageViewerModal'); }
function showModal(id) { document.getElementById(id).classList.add('active'); if (id==='imageViewerModal') document.body.style.overflow='hidden'; }
function hideModal(id) { document.getElementById(id).classList.remove('active'); if (id==='imageViewerModal') document.body.style.overflow='auto'; }
</script>
</body>
</html>