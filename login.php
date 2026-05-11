<?php
session_start();
// If already logged in, redirect to respective dashboard
if (isset($_SESSION['role'])) {
    if ($_SESSION['role'] === 'admin')
        header("Location: dashboards/admin.php");
    elseif ($_SESSION['role'] === 'customer')
        header("Location: dashboards/customer.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - E-PAWASS</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        body {
            background: url('assets/img/bg.png') no-repeat center center fixed;
            background-size: cover;
            min-height: 100vh;
        }

        .auth-container {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 1rem;
            background: rgba(0, 0, 0, 0.4);
            /* Dark overlay for better text readability */
        }

        .auth-box {
            position: relative;
            padding: 2rem !important;
            width: 100%;
            max-width: 450px;
            background: rgba(255, 255, 255, 0.25);
            backdrop-filter: blur(25px);
            border: 1px solid rgba(255, 255, 255, 0.4);
            border-radius: 24px;
            box-shadow:
                25px 25px 60px rgba(0, 0, 0, 0.12),
                -20px -20px 50px rgba(255, 255, 255, 0.27);
            transition: 0.4s ease;
            overflow: hidden; /* Contain aurora */
        }

        .auth-left {
            z-index: 2;
            flex: 1.2;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 2rem;
            color: white;
        }

        .auth-right {
            z-index: 2;
            flex: 1;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 2rem;
        }

        .auth-box:hover {
            transform: translateY(-6px);
            box-shadow:
                25px 35px 65px rgba(0, 0, 0, 0.22),
                -20px -20px 50px rgba(255, 255, 255, 0.65);
        }

        /* Inner Glow Panel */
        .sazzad-bg {
            position: absolute;
            inset: 6px;
            background: linear-gradient(
                145deg,
                rgba(255, 255, 255, 0.55),
                rgba(245, 245, 245, 0.4)
            );
            border-radius: 18px;
            backdrop-filter: blur(25px);
            border: 1px solid rgba(255, 255, 255, 0.7);
            z-index: 2;
            pointer-events: none;
        }

        /* Animated Aurora Blob */
        .sazzad-aurora {
            position: absolute;
            top: 50%;
            left: 50%;
            width: 140px; /* Slightly smaller */
            height: 140px;
            border-radius: 50%;
            filter: blur(45px); /* Increased blur to soften it */
            z-index: 1;

            background: radial-gradient(
                circle,
                rgba(255, 0, 72, 0.4), /* Reduced alpha for less intense color */
                rgba(255, 0, 0, 0.15),
                transparent
            );

            animation: sazzad-aurora-move 6.5s infinite ease-in-out;
            opacity: 0.4; /* Lowered overall opacity */
            pointer-events: none;
        }

        /* Aurora Animation */
        @keyframes sazzad-aurora-move {
            0% { transform: translate(-60%, -60%) scale(1); }
            30% { transform: translate(10%, -40%) scale(1.15); }
            60% { transform: translate(20%, 20%) scale(1.05); }
            80% { transform: translate(-40%, 10%) scale(1.2); }
            100% { transform: translate(-60%, -60%) scale(1); }
        }

        .welcome-title {
            background: linear-gradient(135deg, #6366f1, #5133ffff, #4894ecff) !important;
            -webkit-background-clip: text !important;
            -webkit-text-fill-color: transparent !important;
            font-weight: 800 !important;
            font-size: 3rem !important;
            margin-bottom: 1.5rem !important;
            text-shadow: 0 4px 10px rgba(0, 0, 0, 0.3);
            text-align: center;
            /* Adds slight shadow to text clip */
        }

        .subtitle {
            color: var(--text-secondary);
            margin-bottom: 2rem;
            text-align: center;
            font-size: 1rem;
            font-weight: 500;
        }

        .welcome-text {
            color: #f8fafc;
            text-shadow: 0 2px 5px rgba(0, 0, 0, 0.8);
            font-size: 1.15rem;
            line-height: 1.6;
            max-width: 580px;
            margin: 0 auto;

        }

        .modal {
            max-height: 85vh;
            overflow-y: auto;
            padding: 1.5rem !important;
            border-radius: 20px;
        }

        .form-group {
            margin-bottom: 1.2rem !important;
            position: relative;
        }

        .form-group label {
            margin-bottom: 0.4rem !important;
            font-size: 0.85rem;
            color: var(--text-secondary);
            font-weight: 600;
            display: block;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .input-icon-wrapper {
            position: relative;
        }

        .input-icon-wrapper i.fa-user, 
        .input-icon-wrapper i.fa-lock,
        .input-icon-wrapper i.fa-id-card,
        .input-icon-wrapper i.fa-phone,
        .input-icon-wrapper i.fa-map-marker-alt {
            position: absolute;
            left: 14px;
            top: 50%;
            transform: translateY(-50%);
            color: #8ea0b9ff;
            font-size: 1.1rem;
            transition: all 0.3s ease;
            pointer-events: none;
            z-index: 2;
        }

        .form-group input,
        .form-group textarea {
            padding: 0.9rem 1rem 0.9rem 2.8rem !important;
            font-size: 0.95rem;
            border-radius: 14px !important;
            border: 2px solid rgba(105, 106, 107, 0.8) !important;
            background: rgba(255, 255, 255, 0.7) !important;
            width: 100%;
            transition: all 0.3s ease !important;
            position: relative;
            z-index: 1;
        }

        .form-group textarea {
            padding-left: 1rem !important; /* No icon for textarea */
        }

        .form-group input:focus,
        .form-group textarea:focus {
            border-color: #a855f7 !important;
            background: #fff !important;
            box-shadow: 0 0 0 4px rgba(168, 85, 247, 0.15) !important;
            outline: none;
        }

        .form-group input:focus ~ i.fa-user,
        .form-group input:focus ~ i.fa-lock,
        .form-group input:focus ~ i.fa-id-card,
        .form-group input:focus ~ i.fa-phone,
        .form-group input:focus ~ i.fa-map-marker-alt {
            color: #a855f7 !important;
        }

        .btn-primary {
            background: linear-gradient(135deg, #6366f1 0%, #a855f7 50%, #ec4899 100%) !important;
            background-size: 200% auto !important;
            border: none !important;
            padding: 0.9rem !important;
            border-radius: 14px !important;
            font-weight: 700 !important;
            font-size: 1.05rem !important;
            letter-spacing: 0.5px;
            transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1) !important;
            color: white !important;
            width: 100%;
        }
        
        .btn-primary:active {
            transform: translateY(1px) scale(0.98);
        }

        .btn-primary:hover {
            background-position: right center !important;
            transform: translateY(-2px);
            box-shadow: 0 12px 24px rgba(168, 85, 247, 0.35) !important;
        }

        .btn-secondary {
            background: transparent !important;
            color: var(--text-primary) !important;
            border: 2px solid rgba(168, 85, 247, 0.3) !important;
            padding: 0.85rem !important;
            border-radius: 14px !important;
            font-weight: 700 !important;
            transition: all 0.3s ease !important;
            width: 100%;
        }

        .btn-secondary:hover {
            border-color: #a855f7 !important;
            background: rgba(168, 85, 247, 0.05) !important;
            transform: translateY(-2px);
            box-shadow: 0 8px 16px rgba(168, 85, 247, 0.15) !important;
        }
        
        .btn-secondary:active {
            transform: translateY(1px) scale(0.98);
        }
        
        .fade-in-up {
            animation: fadeInUp 0.6s cubic-bezier(0.16, 1, 0.3, 1) forwards;
            opacity: 0;
            transform: translateY(20px);
        }

        @keyframes fadeInUp {
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .delay-1 { animation-delay: 0.1s; }
        .delay-2 { animation-delay: 0.2s; }
        .delay-3 { animation-delay: 0.3s; }

        /* Custom Scrollbar for the modal */
        .modal::-webkit-scrollbar {
            width: 6px;
        }

        .modal::-webkit-scrollbar-track {
            background: #f1f1f1;
            border-radius: 10px;
        }

        .modal::-webkit-scrollbar-thumb {
            background: #ccc;
            border-radius: 10px;
        }

        .modal::-webkit-scrollbar-thumb:hover {
            background: #aaa;
        }
    </style>
</head>

<body>

    <div class="auth-container">
        <div class="auth-left">
            <div class="auth-welcome"
                style="text-align: center; display: flex; flex-direction: column; align-items: center;">
                <img src="assets/img/epawass.png" alt="E-PAWASS Logo" class="auth-logo"
                    style="width: 300px; height: auto; margin-bottom: 2rem; display: block;"
                    onerror="this.src='assets/img/logo.png'">
                <h1 class="welcome-title">E-PAWASS</h1>
                <p class="welcome-text">a digital platform that automates water utility management by tracking meter
                    readings, calculating bills, and managing payments to replace manual record-keeping with accuracy
                    and efficiency.</p>
            </div>
        </div>
        <div class="auth-right">
            <div class="auth-box sazzad-card">
                <div class="sazzad-aurora"></div>
                <div class="sazzad-bg"></div>
                
                <div style="position: relative; z-index: 3;">
                <h1 class="welcome-title">E-PAWASS</h1>
                <p class="subtitle"><center>Please enter your credentials to log in.</center></p>
                <br>
                <div id="alertMessage" class="alert"></div>

                <form id="loginForm">
                    <div class="form-group fade-in-up delay-1">
                        <label for="username">Username</label>
                        <div class="input-icon-wrapper">
                            <input type="text" id="username" name="username" required placeholder="Enter username">
                            <i class="fas fa-user"></i>
                        </div>
                    </div>
                    <div class="form-group fade-in-up delay-2">
                        <label for="password">Password</label>
                        <div class="input-icon-wrapper">
                            <input type="password" id="password" name="password" required placeholder="Enter password">
                            <i class="fas fa-lock"></i>
                            <button type="button" onclick="togglePassword('password', this)"
                                style="position: absolute; right: 10px; top: 50%; transform: translateY(-50%); border:none; background:none; cursor:pointer; color: var(--text-secondary); z-index: 3;"><i
                                    class="fas fa-eye"></i></button>
                        </div>
                    </div>
                    <button type="submit" class="btn btn-primary fade-in-up delay-3" id="loginBtn">Log In <i class="fas fa-arrow-right" style="margin-left: 8px;"></i></button>

                    <!-- Registration and Forgot Password hidden per system policy -->
                    <div style="display:none;">
                        <button type="button" onclick="showModal('registerModal')"></button>
                    </div>
                </form>
                <div style="margin-top: 1rem; text-align: center;" class="fade-in-up delay-3">
                    <p style="color: var(--text-secondary); font-size: 0.85rem; line-height: 1.5;">
                        For your security, please visit our office to manage your credentials or reset your password.
                    </p>
                </div>
                </div> <!-- End inner content wrapper -->
            </div>
        </div>
    </div>

    <!-- Registration Modal -->
    <div class="modal-overlay" id="registerModal">
        <div class="modal" style="max-width: 500px;">
            <div class="modal-header">
                <h3>Create Account</h3>
                <button class="close-btn" onclick="hideModal('registerModal')">&times;</button>
            </div>
            <div class="modal-body" style="padding: 2rem;">
                <div id="registerAlert" class="alert"></div>
                <form id="registerForm" enctype="multipart/form-data">
                    <div class="form-group">
                        <label>Full Name</label>
                        <div class="input-icon-wrapper">
                            <input type="text" name="full_name" required placeholder="John Doe">
                            <i class="fas fa-id-card"></i>
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Username</label>
                        <div class="input-icon-wrapper">
                            <input type="text" name="username" required placeholder="Choose a username">
                            <i class="fas fa-user"></i>
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Contact Number</label>
                        <div class="input-icon-wrapper">
                            <input type="text" name="contact_info" required placeholder="e.g. 09123456789">
                            <i class="fas fa-phone"></i>
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Address</label>
                        <div class="input-icon-wrapper">
                            <textarea name="address" required placeholder="Enter your full address" rows="2"
                                style="width: 100%; padding: 0.9rem 1rem; border: 2px solid rgba(226, 232, 240, 0.8); border-radius: 14px; font-family: inherit; background: rgba(255, 255, 255, 0.7);"></textarea>
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Password</label>
                        <div class="input-icon-wrapper">
                            <input type="password" id="reg_password" name="password" required
                                placeholder="Minimum 8 characters" oninput="checkStrengthReg()">
                            <i class="fas fa-lock"></i>
                            <button type="button" onclick="togglePassword('reg_password', this)"
                                style="position: absolute; right: 10px; top: 50%; transform: translateY(-50%); border:none; background:none; cursor:pointer; color: var(--text-secondary); z-index: 3;"><i
                                    class="fas fa-eye"></i></button>
                        </div>
                        <small id="pwd_strength_reg" style="font-weight:bold; display: block; margin-top: 5px;"></small>
                    </div>
                    <div class="form-group">
                        <label>Profile Picture (Optional)</label>
                        <input type="file" name="profile_picture" accept="image/png, image/jpeg"
                            onchange="previewImage(event, 'regPfpPreview')" style="padding-left: 1rem !important;">
                        <div style="text-align: center; margin-top: 10px;">
                            <img id="regPfpPreview" src="" alt="Preview"
                                style="display:none; width: 100px; height: 100px; border-radius: 50%; object-fit: cover; border: 2px solid #a855f7; box-shadow: 0 4px 10px rgba(168, 85, 247, 0.2);">
                        </div>
                    </div>
                    <button type="submit" class="btn btn-primary" id="registerBtn"
                        style="width: 100%; margin-top: 1rem;">Sign Up <i class="fas fa-user-plus" style="margin-left: 8px;"></i></button>
                </form>
            </div>
        </div>
    </div>

    <script>
        document.getElementById('loginForm').addEventListener('submit', async function (e) {
            e.preventDefault();

            const btn = document.getElementById('loginBtn');
            const alertBox = document.getElementById('alertMessage');
            const formData = new FormData(this);

            btn.innerText = 'Authenticating...';
            btn.disabled = true;
            alertBox.className = 'alert'; // Hide alert

            try {
                const response = await fetch('api/auth.php?action=login', {
                    method: 'POST',
                    body: formData
                });

                const data = await response.json();

                if (data.status === 'success') {
                    alertBox.classList.add('success');
                    alertBox.innerText = 'Login successful! Redirecting...';
                    // Wait briefly before redirecting
                    setTimeout(() => {
                        window.location.href = `dashboards/${data.role}.php`;
                    }, 800);
                } else {
                    alertBox.classList.add('error');
                    alertBox.innerText = data.message || 'Login failed. Please try again.';
                    btn.innerText = 'Log In';
                    btn.disabled = false;
                }
            } catch (error) {
                alertBox.classList.add('error');
                alertBox.innerText = 'A network error occurred.';
                btn.innerText = 'Log In';
                btn.disabled = false;
            }
        });

        document.getElementById('registerForm').addEventListener('submit', async function (e) {
            e.preventDefault();
            const btn = document.getElementById('registerBtn');
            const alertBox = document.getElementById('registerAlert');
            const formData = new FormData(this);

            btn.innerText = 'Creating Account...';
            btn.disabled = true;
            alertBox.className = 'alert';

            try {
                const response = await fetch('api/auth.php?action=register', {
                    method: 'POST',
                    body: formData
                });

                const data = await response.json();

                if (data.status === 'success') {
                    alertBox.className = 'alert success';
                    alertBox.innerText = 'Account created! You can now log in.';
                    this.reset();
                    document.getElementById('regPfpPreview').style.display = 'none';
                    setTimeout(() => { hideModal('registerModal'); alertBox.style.display = 'none'; }, 2000);
                } else {
                    alertBox.className = 'alert error';
                    alertBox.innerText = data.message || 'Registration failed.';
                }
            } catch (error) {
                alertBox.className = 'alert error';
                alertBox.innerText = 'A network error occurred.';
            } finally {
                btn.innerText = 'Sign Up';
                btn.disabled = false;
            }
        });

        function previewImage(event, previewId) {
            var reader = new FileReader();
            var imageField = document.getElementById(previewId);

            reader.onload = function () {
                if (reader.readyState === 2) {
                    imageField.src = reader.result;
                    imageField.style.display = "block";
                }
            }
            if (event.target.files[0]) {
                reader.readAsDataURL(event.target.files[0]);
            }
        }

        function showModal(id) {
            const modal = document.getElementById(id);
            if (modal) modal.classList.add('active');
        }

        function hideModal(id) {
            const modal = document.getElementById(id);
            if (modal) modal.classList.remove('active');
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

        function checkStrengthReg() {
            let val = document.getElementById("reg_password").value;
            let indicator = document.getElementById("pwd_strength_reg");

            if (val.length === 0) { indicator.innerText = ""; return; }

            if (val.length > 8 && /\d/.test(val) && /[A-Z]/.test(val)) {
                indicator.innerText = ""; indicator.style.color = "var(--primary-color)";
            } else if (val.length >= 6) {
                indicator.innerText = ""; indicator.style.color = "orange";
            } else {
                indicator.innerText = ""; indicator.style.color = "red";
            }
        }
    </script>

</body>

</html>