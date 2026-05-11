<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'customer') {
    header("Location: ../login.php");
    exit;
}
$page_title = 'My Account - E-PAWASS';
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
            --card-padding    : 2.5rem;
            --card-gap        : 2rem;
            --primary-blue    : #1e3a8a; /* Sapphire */
            --accent-blue     : #3b82f6; /* Azure */
            --card-shadow     : 0 10px 30px rgba(30, 58, 138, 0.08);
            --card-shadow-hover: 0 15px 40px rgba(30, 58, 138, 0.12);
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
            border        : 1px solid var(--border-color);
            position      : relative;
            overflow      : hidden;
            transition    : all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }

        .c-card > * { position: relative; z-index: 2; }

        .profile-pfp-wrapper {
            position: relative;
            width: 160px;
            height: 160px;
            margin-bottom: 1.5rem;
        }

        .profile-pfp-wrapper::after {
            content: '';
            position: absolute;
            inset: -8px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--primary-blue), var(--accent-blue));
            opacity: 0.15;
            filter: blur(15px);
            z-index: 0;
        }

        .profile-image {
            position: relative;
            width: 100%;
            height: 100%;
            border-radius: 50%;
            border: 6px solid white;
            object-fit: cover;
            box-shadow: 0 10px 30px rgba(30, 58, 138, 0.15);
            z-index: 1;
            background: #f8fafc;
        }

        .pfp-upload-label {
            position: absolute;
            bottom: 5px;
            right: 5px;
            background: var(--primary-blue);
            color: white;
            width: 44px;
            height: 44px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            border: 4px solid white;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            z-index: 3;
            transition: transform 0.2s cubic-bezier(0.175, 0.885, 0.32, 1.275);
        }

        .pfp-upload-label:hover { transform: scale(1.1) rotate(10deg); background: var(--accent-blue); }

        .info-row {
            display: flex;
            align-items: flex-start;
            padding: 1.5rem 0;
            border-bottom: 1px solid var(--border-color);
        }

        .info-row:last-child { border-bottom: none; }

        .info-label {
            font-size: 0.8rem;
            font-weight: 800;
            color: var(--primary-blue);
            text-transform: uppercase;
            letter-spacing: 1px;
            width: 200px; 
            flex-shrink: 0;
        }

        .info-value {
            font-weight: 700;
            color: var(--text-primary);
            text-align: left;
            font-size: 1.05rem;
            flex: 1;
        }

        .meter-item {
            display: flex;
            align-items: center;
            justify-content: flex-start;
            gap: 12px;
            margin-bottom: 8px;
        }
        
        .meter-item:last-child { margin-bottom: 0; }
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
                <div class="dashboard-grid" style="grid-template-columns: 340px 1fr; gap: 2rem;">
                    
                    <!-- Sidebar Profile Card -->
                    <div class="c-card" style="text-align: center; display: flex; flex-direction: column; align-items: center;">
                        <div class="profile-pfp-wrapper">
                            <img id="prof_pfp" src="" class="profile-image">
                            <label for="pfp_upload" class="pfp-upload-label" title="Change Profile Picture">
                                <i class="fas fa-camera"></i>
                            </label>
                            <input type="file" id="pfp_upload" style="display: none;" accept="image/png, image/jpeg" onchange="updateProfilePicture(this)">
                        </div>

                        <h2 id="prof_name_side" style="font-size: 1.5rem; font-weight: 800; margin-bottom: 0.5rem; color: var(--primary-blue);">Loading...</h2>
                        
                        <div style="display: inline-flex; align-items: center; gap: 8px; padding: 6px 16px; background: rgba(30, 58, 138, 0.1); border-radius: 100px; color: var(--primary-blue); font-size: 0.75rem; font-weight: 800; text-transform: uppercase; margin-bottom: 2rem;">
                            <i class="fas fa-shield-alt"></i> Verified Customer
                        </div>

                        <div style="width: 100%; padding-top: 1.5rem; border-top: 1px solid var(--border-color);">
                            <div style="font-size: 0.7rem; color: var(--text-secondary); text-transform: uppercase; font-weight: 800; margin-bottom: 0.75rem; opacity: 0.6;">Status</div>
                            <div id="prof_status">
                                <div style="display: inline-flex; align-items: center; gap: 8px; color: #16a34a; font-weight: 800; font-size: 0.9rem;">
                                    <span style="width: 8px; height: 8px; background: #22c55e; border-radius: 50%; box-shadow: 0 0 12px #22c55e;"></span>
                                    ACTIVE ACCOUNT
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Details Card -->
                    <div class="c-card">
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem;">
                            <div>
                                <h2 style="font-weight: 800; font-size: 1.5rem; margin:0; color: var(--text-primary);">Account Details</h2>
                                <p style="color: var(--text-secondary); font-size: 0.85rem; margin-top: 0.25rem;">Secure information and service metadata</p>
                            </div>
                            <i class="fas fa-id-card-alt" style="font-size: 2rem; opacity: 0.1; color: var(--primary-color);"></i>
                        </div>

                        <div style="padding: 1.25rem; background: var(--hover-bg); border-radius: 16px; border: 1px solid var(--border-color); margin-bottom: 2rem; display: flex; gap: 1rem; align-items: flex-start;">
                            <i class="fas fa-lock" style="color: var(--primary-color); margin-top: 3px;"></i>
                            <p style="font-size: 0.85rem; color: var(--text-secondary); line-height: 1.5; margin: 0;">
                                <strong style="color: var(--text-primary); display: block; margin-bottom: 2px;">Security Notice</strong>
                                Sensitive personal data is managed by the PAWASS Administration. For changes to your details , please visit the LGU office.
                            </p>
                        </div>

                        <div class="info-row">
                            <div class="info-label">Full Name</div>
                            <div id="prof_name" class="info-value" style="text-transform: capitalize;"></div>
                        </div>
                        <div class="info-row">
                            <div class="info-label">Address</div>
                            <div id="prof_address" class="info-value"></div>
                        </div>
                        <div class="info-row">
                            <div class="info-label">Username</div>
                            <div id="prof_username" class="info-value" style="font-family: monospace; font-size: 1rem;"></div>
                        </div>
                        <div class="info-row">
                            <div class="info-label">Assigned Meters</div>
                            <div id="prof_meters" class="info-value"></div>
                        </div>
                        <div class="info-row">
                            <div class="info-label">Contact Number</div>
                            <div id="prof_contact_display" class="info-value"></div>
                        </div>
                    </div>

                </div>
            </div>
        </div>
    </div>
    <script src="../assets/js/main.js"></script>
    <script>
        async function updateProfilePicture(input) {
            if (!input.files || !input.files[0]) return;

            const formData = new FormData();
            formData.append('profile_picture', input.files[0]);

            try {
                // Show loading state
                const originalSrc = document.getElementById('prof_pfp').src;
                document.getElementById('prof_pfp').style.opacity = '0.5';

                const res = await fetch('../api/customer.php?action=update_pfp', {
                    method: 'POST',
                    body: formData
                });
                const result = await res.json();

                if (result.status === 'success') {
                    const newUrl = `../assets/uploads/profiles/${result.filename}?v=${new Date().getTime()}`;
                    document.getElementById('prof_pfp').src = newUrl;
                    NiceToast('Profile picture updated successfully!');
                } else {
                    NiceAlert(result.message || 'Failed to update profile picture', 'Upload Error', 'error');
                    document.getElementById('prof_pfp').src = originalSrc;
                }
            } catch (e) {
                console.error(e);
                NiceAlert('An error occurred during upload.', 'Network Error', 'error');
            } finally {
                document.getElementById('prof_pfp').style.opacity = '1';
            }
        }

        document.addEventListener('DOMContentLoaded', async () => {
            try {
                const res = await fetch('../api/customer.php?action=get_data');
                const data = await res.json();
                
                if (data.status === 'success') {
                    const p = data.profile;
                    document.getElementById('prof_name').innerText = p.name || 'N/A';
                    document.getElementById('prof_name_side').innerText = p.name || 'User';
                    document.getElementById('prof_address').innerText = p.address || 'N/A';
                    document.getElementById('prof_username').innerText = p.username || 'N/A';
                    document.getElementById('prof_contact_display').innerText = p.contact_number || 'N/A';
                    
                    if (p.profile_picture) {
                        document.getElementById('prof_pfp').src = `../assets/uploads/profiles/${p.profile_picture}?v=${new Date().getTime()}`;
                    } else {
                        const avatarName = p.name || 'User';
                        document.getElementById('prof_pfp').src = `https://ui-avatars.com/api/?name=${encodeURIComponent(avatarName)}&background=6366f1&color=fff`;
                    }

                    // Render meters as simple text
                    const meters = data.profile.meters || [];
                    document.getElementById('prof_meters').innerText = meters.join(', ') || 'No assigned meters';

                    // Header Sync
                    if (document.getElementById('header_user_name')) {
                        document.getElementById('header_user_name').innerText = p.name;
                    }
                }
            } catch (e) {
                console.error("Failed to load account data", e);
            }
        });
    </script>
</body>
</html>
