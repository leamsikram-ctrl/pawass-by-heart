<?php
session_start();
// If already logged in, redirect to respective dashboard
if (isset($_SESSION['role'])) {
    if ($_SESSION['role'] === 'admin') {
        header("Location: dashboards/admin.php");
        exit;
    } elseif ($_SESSION['role'] === 'customer') {
        header("Location: dashboards/customer.php");
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pawass Water Billing System - Customer Portal</title>
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary-blue: #6366f1; /* Indigo from system */
            --secondary-blue: #a855f7; /* Purple from system */
            --soft-blue: #f1f5f9;
            --accent-green: #22c55e;
            --accent-orange: #f59e0b;
            --accent-pink: #ec4899;
            --text-dark: #1e293b;
            --text-light: #64748b;
            --white: #ffffff;
            --overlay: rgba(255, 255, 255, 0.55); /* More transparent for better visibility of background */
            --transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Poppins', sans-serif;
            color: var(--text-dark);
            line-height: 1.6;
            background-color: #f8fafc; /* Solid background base */
            position: relative;
        }

        /* Hero Container with fixed background */
        .hero-section {
            position: relative;
            min-height: 85vh;
            display: flex;
            align-items: center;
            justify-content: center;
            text-align: center;
            padding: 40px 20px;
            background-image: url('assets/img/home_pic.png');
            background-size: cover;
            background-position: center;
            background-attachment: fixed;
        }

        .hero-section::before {
            content: '';
            position: absolute;
            top: 0; left: 0; width: 100%; height: 100%;
            background: rgba(255, 255, 255, 0.65);
            z-index: 1;
        }

        /* Main Content Box Wrapper */
        .main-content-wrapper {
            background: linear-gradient(135deg, #f8fafc 0%, #e0e7ff 100%); /* Soft Indigo/White Gradient */
            position: relative;
            z-index: 2;
            margin-top: -30px; /* Overlap with hero slightly */
            border-top-left-radius: 30px;
            border-top-right-radius: 30px;
            padding-top: 20px;
            box-shadow: 0 -10px 30px rgba(0,0,0,0.05);
        }

        .hero-content {
            position: relative;
            z-index: 2;
            max-width: 800px;
        }

        .hero-title {
            font-size: 3.5rem;
            font-weight: 800;
            background: linear-gradient(135deg, var(--primary-blue), var(--secondary-blue), var(--accent-pink));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            margin-bottom: 1rem;
            animation: slideInFade 1.2s cubic-bezier(0.22, 1, 0.36, 1) forwards, float 6s ease-in-out infinite;
            letter-spacing: -1px;
        }

        .hero-subtitle {
            font-size: 1.25rem;
            color: var(--text-light);
            margin-bottom: 2.5rem;
            animation: fadeInUp 1.2s cubic-bezier(0.22, 1, 0.36, 1) 0.3s backwards;
            max-width: 600px;
            margin-left: auto;
            margin-right: auto;
        }

        .hero-content .btn-login {
            animation: fadeInUp 1.2s cubic-bezier(0.22, 1, 0.36, 1) 0.6s backwards;
        }

        .btn-login {
            display: inline-block;
            padding: 12px 30px;
            background: var(--primary-blue);
            color: white;
            text-decoration: none;
            border-radius: 50px;
            font-weight: 600;
            transition: var(--transition);
            box-shadow: 0 4px 15px rgba(37, 99, 235, 0.3);
        }

        .btn-login:hover {
            background: var(--secondary-blue);
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(37, 99, 235, 0.4);
        }

        .btn-login:active {
            transform: translateY(1px) scale(0.98);
        }

        /* Section Styling */
        section {
            padding: 40px 20px;
            max-width: 1200px;
            margin: 0 auto;
            position: relative;
            z-index: 1;
        }

        .section-header {
            text-align: center;
            margin-bottom: 30px;
        }

        .section-header h2 {
            font-size: 2.25rem;
            color: var(--primary-blue);
            margin-bottom: 10px;
            position: relative;
            display: inline-block;
        }

        .section-header h2::after {
            content: '';
            position: absolute;
            bottom: -10px;
            left: 50%;
            transform: translateX(-50%);
            width: 60px;
            height: 3px;
            background: var(--accent-green);
        }

        /* 1. History Section */
        .history-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 30px;
        }

        .history-card {
            background: rgba(255, 255, 255, 0.9);
            backdrop-filter: blur(10px);
            padding: 30px;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.05);
            transition: var(--transition);
            border: 1px solid rgba(255, 255, 255, 0.3);
            border-left: 5px solid var(--primary-blue);
        }

        .history-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 20px 40px rgba(0,0,0,0.1);
        }

        .history-card h3 {
            color: var(--primary-blue);
            margin-bottom: 15px;
        }

        /* 2. How to Use (Interactive) */
        .steps-container {
            max-width: 800px;
            margin: 0 auto;
        }

        .step-item {
            background: rgba(255, 255, 255, 0.9);
            backdrop-filter: blur(10px);
            margin-bottom: 15px;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 4px 10px rgba(0,0,0,0.05);
            transition: var(--transition);
            border: 1px solid rgba(255, 255, 255, 0.3);
        }

        .step-header {
            padding: 20px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            cursor: pointer;
            background: transparent;
            transition: var(--transition);
        }

        .step-header:hover {
            background: var(--soft-blue);
        }

        .step-number {
            width: 40px;
            height: 40px;
            background: var(--primary-blue);
            color: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            margin-right: 15px;
        }

        .step-title {
            flex: 1;
            font-weight: 600;
            font-size: 1.1rem;
        }

        .step-content {
            padding: 0 20px;
            max-height: 0;
            overflow: hidden;
            transition: max-height 0.4s ease, padding 0.4s ease;
            background: #f8fafc;
        }

        .step-item.active .step-content {
            max-height: 200px;
            padding: 20px;
        }

        .step-item.active .fa-chevron-down {
            transform: rotate(180deg);
        }

        /* 3. Benefits Section */
        .benefits-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 25px;
        }

        .benefit-card {
            background: rgba(255, 255, 255, 0.9);
            backdrop-filter: blur(10px);
            padding: 30px;
            text-align: center;
            border-radius: 20px;
            box-shadow: 0 10px 25px rgba(0,0,0,0.05);
            transition: var(--transition);
            border: 1px solid rgba(255, 255, 255, 0.3);
        }

        .benefit-card:hover {
            background: linear-gradient(135deg, var(--primary-blue), var(--secondary-blue));
            color: white;
            transform: translateY(-10px);
            border-color: transparent;
        }

        .benefit-card i {
            font-size: 2.5rem;
            color: var(--primary-blue);
            margin-bottom: 15px;
            transition: var(--transition);
        }

        .benefit-card:hover i {
            color: white;
            transform: scale(1.1);
        }

        /* 4. Bill Calculator */
        .calculator-container {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            padding: 40px;
            border-radius: 24px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.08);
            max-width: 600px;
            margin: 0 auto;
            text-align: center;
            border: 1px solid rgba(255, 255, 255, 0.5);
        }

        .calc-slider {
            width: 100%;
            height: 10px;
            background: var(--soft-blue);
            border-radius: 5px;
            outline: none;
            -webkit-appearance: none;
            margin: 30px 0;
        }

        .calc-slider::-webkit-slider-thumb {
            -webkit-appearance: none;
            width: 25px;
            height: 25px;
            background: var(--primary-blue);
            border-radius: 50%;
            cursor: pointer;
            box-shadow: 0 0 10px rgba(37, 99, 235, 0.4);
        }

        .calc-result {
            font-size: 2.5rem;
            font-weight: 700;
            color: var(--accent-green);
            margin: 20px 0;
        }

        .calc-formula {
            background: #f8fafc;
            padding: 12px;
            border-radius: 12px;
            font-family: monospace;
            color: var(--text-light);
            border: 1px dashed #e2e8f0;
        }

        /* 5. Contact Section */
        .contact-grid {
            display: grid;
            grid-template-columns: 1fr 1.5fr;
            gap: 50px;
        }

        .contact-info i {
            width: 40px;
            color: var(--primary-blue);
            font-size: 1.2rem;
        }

        .contact-form .form-group {
            margin-bottom: 20px;
        }

        .contact-form input, .contact-form textarea {
            width: 100%;
            padding: 12px 15px;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            font-family: inherit;
            background: #f8fafc;
        }

        .btn-submit {
            background: linear-gradient(135deg, var(--primary-blue) 0%, var(--secondary-blue) 100%);
            color: white;
            border: none;
            padding: 14px 30px;
            border-radius: 12px;
            font-weight: 600;
            cursor: pointer;
            transition: var(--transition);
            width: 100%;
        }

        .btn-submit:hover {
            background: #16a34a;
            transform: translateY(-2px);
        }
        
        .btn-submit:active {
            transform: translateY(1px) scale(0.98);
        }

        .social-icons {
            margin-top: 30px;
            display: flex;
            gap: 15px;
        }

        .social-icons a {
            width: 45px;
            height: 45px;
            background: #f1f5f9;
            color: var(--primary-blue);
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 12px;
            text-decoration: none;
            transition: var(--transition);
            border: 1px solid #e2e8f0;
        }

        .social-icons a:hover {
            background: var(--primary-blue);
            color: white;
            transform: translateY(-5px);
            border-color: transparent;
        }

        /* Footer */
        footer {
            background: var(--text-dark);
            color: white;
            padding: 30px 20px 10px;
            text-align: center;
        }

        .footer-links {
            margin-bottom: 30px;
        }

        .footer-links a {
            color: rgba(255,255,255,0.7);
            text-decoration: none;
            margin: 0 15px;
            transition: var(--transition);
        }

        .footer-links a:hover {
            color: white;
        }

        /* Animations */
        @keyframes slideInFade {
            0% {
                opacity: 0;
                transform: translateY(40px) scale(0.9);
                filter: blur(10px);
            }
            100% {
                opacity: 1;
                transform: translateY(0) scale(1);
                filter: blur(0);
            }
        }

        @keyframes float {
            0%, 100% { transform: translateY(0); }
            50% { transform: translateY(-10px); }
        }

        @keyframes fadeInDown {
            from { opacity: 0; transform: translateY(-30px); }
            to { opacity: 1; transform: translateY(0); }
        }

        @keyframes fadeInUp {
            from { opacity: 0; transform: translateY(30px); }
            to { opacity: 1; transform: translateY(0); }
        }

        /* Responsive */
        @media (max-width: 768px) {
            .hero-title { font-size: 2rem; }
            .contact-grid { grid-template-columns: 1fr; }
            .section-header h2 { font-size: 1.75rem; }
        }
    </style>
</head>
<body>

    <?php include 'components/notifications.php'; ?>
    <!-- Hero Section -->
    <header class="hero-section">
        <div class="hero-content">
            <h1 class="hero-title">Welcome to E-PAWASS</h1>
            <p class="hero-subtitle">The Panaon Water Supply System’s digital gateway. Managing your water bills has never been easier, more transparent, and secure.</p>
            
            <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'customer'): ?>
                <div style="display: flex; gap: 15px; justify-content: center; flex-wrap: wrap;">
                    <a href="dashboards/customer.php" class="btn-login" style="background: linear-gradient(135deg, #10b981 0%, #059669 100%); border: none;">Go to Dashboard <i class="fas fa-th-large"></i></a>
                    <a href="#" onclick="logout()" class="btn-login" style="background: #ef4444; border: none;">Logout <i class="fas fa-sign-out-alt"></i></a>
                </div>
            <?php else: ?>
                <a href="login.php" class="btn-login" style="background: linear-gradient(135deg, #6366f1 0%, #a855f7 100%); border: none;">Customer Portal Login <i class="fas fa-arrow-right"></i></a>
            <?php endif; ?>
        </div>
    </header>

    <div class="main-content-wrapper">
        <!-- 1. History Section -->
        <section id="history">
        <div class="section-header">
            <h2>Our History</h2>
            <p>From manual records to digital excellence</p>
        </div>
        <div class="history-grid">
            <div class="history-card">
                <h3>The Beginning</h3>
                <p>PAWASS was established to provide reliable water access to the community of Panaon. In the early years, all billing and meter tracking were done manually on paper ledgers.</p>
            </div>
            <div class="history-card">
                <h3>Transition Era</h3>
                <p>As the community grew, we introduced basic computerization to handle records. However, customers still had to visit the office for every transaction.</p>
            </div>
            <div class="history-card">
                <h3>Digital Evolution</h3>
                <p>Today, with E-PAWASS, we've fully transitioned to a cloud-based system. Real-time tracking and online payments are now at your fingertips.</p>
            </div>
        </div>
    </section>

    <!-- 2. How to Use Section -->
    <section id="how-to-use" style="background: rgba(255, 255, 255, 0.3);">
        <div class="section-header">
            <h2>How to Use</h2>
            <p>Five simple steps to manage your account</p>
        </div>
        <div class="steps-container">
            <div class="step-item">
                <div class="step-header" onclick="toggleStep(this)">
                    <div class="step-number">1</div>
                    <div class="step-title">Register / Login</div>
                    <i class="fas fa-chevron-down"></i>
                </div>
                <div class="step-content">
                    <p>Create an account using your basic details or log in if you already have one. Ensure your contact information is up to date.</p>
                </div>
            </div>
            <div class="step-item">
                <div class="step-header" onclick="toggleStep(this)">
                    <div class="step-number">2</div>
                    <div class="step-title">Add Account / Meter Number</div>
                    <i class="fas fa-chevron-down"></i>
                </div>
                <div class="step-content">
                    <p>Once logged in, link your official meter number to your profile. This allows the system to fetch your specific billing data.</p>
                </div>
            </div>
            <div class="step-item">
                <div class="step-header" onclick="toggleStep(this)">
                    <div class="step-number">3</div>
                    <div class="step-title">View Current Bill</div>
                    <div class="fas fa-chevron-down"></div>
                </div>
                <div class="step-content">
                    <p>Access your dashboard to see your latest reading, consumption in cubic meters, and the total amount due.</p>
                </div>
            </div>
            <div class="step-item">
                <div class="step-header" onclick="toggleStep(this)">
                    <div class="step-number">4</div>
                    <div class="step-title">Pay Online</div>
                    <i class="fas fa-chevron-down"></i>
                </div>
                <div class="step-content">
                    <p>Settle your bills using GCash, Maya, or Bank Transfer. You can also opt for over-the-counter payments at our office.</p>
                </div>
            </div>
            <div class="step-item">
                <div class="step-header" onclick="toggleStep(this)">
                    <div class="step-number">5</div>
                    <div class="step-title">Download Receipt</div>
                    <i class="fas fa-chevron-down"></i>
                </div>
                <div class="step-content">
                    <p>After payment verification, your digital receipt will be available for download and printing for your records.</p>
                </div>
            </div>
        </div>
    </section>

    <!-- 3. Benefits Section -->
    <section id="benefits">
        <div class="section-header">
            <h2>Why Choose E-PAWASS?</h2>
            <p>Experience the advantages of a modern water billing system</p>
        </div>
        <div class="benefits-grid">
            <div class="benefit-card">
                <i class="fas fa-clock"></i>
                <h4>24/7 Access</h4>
                <p>Check your balance anytime, anywhere.</p>
            </div>
            <div class="benefit-card">
                <i class="fas fa-chart-line"></i>
                <h4>Real-time Tracking</h4>
                <p>Monitor your consumption patterns monthly.</p>
            </div>
            <div class="benefit-card">
                <i class="fas fa-leaf"></i>
                <h4>Eco-Friendly</h4>
                <p>Paperless billing reduces environmental impact.</p>
            </div>
            <div class="benefit-card">
                <i class="fas fa-bell"></i>
                <h4>Reminders</h4>
                <p>Never miss a due date with notifications.</p>
            </div>
            <div class="benefit-card">
                <i class="fas fa-user-clock"></i>
                <h4>No Queues</h4>
                <p>Save time by skipping physical payment lines.</p>
            </div>
        </div>
    </section>

    <!-- 4. Bill Calculator -->
    <section id="calculator" style="background: rgba(255, 255, 255, 0.4);">
        <div class="section-header">
            <h2>Estimated Bill Calculator</h2>
            <p>Plan your budget by estimating your next bill</p>
        </div>
        <div class="calculator-container">
            <p>Drag the slider to select cubic meters (m³)</p>
            <input type="range" min="0" max="200" value="10" class="calc-slider" id="m3Range">
            <div style="font-size: 1.5rem; font-weight: 600;"><span id="m3Value">10</span> m³</div>
            <div class="calc-result">₱<span id="totalValue">300.00</span></div>
            <div class="calc-formula">
                Formula: (Consumption × ₱25) + ₱50 Base Charge
            </div>
        </div>
    </section>

    <!-- 5. Contact Section -->
    <section id="contact">
        <div class="section-header">
            <h2>Contact Us</h2>
            <p>We're here to help with any inquiries</p>
        </div>
        <div class="contact-grid">
            <div class="contact-info">
                <h3>Get in Touch</h3>
                <p style="margin-bottom: 20px;">Have questions about your bill or technical issues? Reach out to our support team.</p>
                <p><i class="fas fa-envelope"></i> support@pawasswater.gov.ph</p>
                <p><i class="fas fa-phone"></i> (02) 8123 4567</p>
                <p><i class="fas fa-map-marker-alt"></i> Panaon, Misamis Occidental</p>
                
                <div class="social-icons">
                    <a href="#"><i class="fab fa-facebook-f"></i></a>
                    <a href="#"><i class="fab fa-twitter"></i></a>
                    <a href="#"><i class="fab fa-whatsapp"></i></a>
                </div>
            </div>
            <div class="contact-form">
                <form id="contactForm">
                    <div class="form-group">
                        <input type="text" id="name" placeholder="Your Name" required>
                    </div>
                    <div class="form-group">
                        <input type="email" id="email" placeholder="Your Email" required>
                    </div>
                    <div class="form-group">
                        <textarea id="message" rows="5" placeholder="Your Message" required></textarea>
                    </div>
                    <button type="submit" class="btn-submit">Send Message</button>
                </form>
            </div>
        </div>
    </section>
    </div>

    <!-- Footer -->
    <footer>
        <div class="footer-links">
            <a href="#history">History</a>
            <a href="#how-to-use">Guide</a>
            <a href="#benefits">Benefits</a>
            <a href="#calculator">Calculator</a>
            <a href="#contact">Contact</a>
        </div>
        <p>&copy; 2026 Panaon Water Supply System (E-PAWASS). All rights reserved.</p>
    </footer>

    <script>
        async function logout() {
            if(await NiceConfirm('Are you sure you want to logout?', 'Logout Confirmation', 'question')) {
                window.location.href = 'api/auth.php?action=logout';
            }
        }

        // 2. How to Use Accordion
        function toggleStep(element) {
            const item = element.parentElement;
            const isActive = item.classList.contains('active');
            
            // Close all other steps
            document.querySelectorAll('.step-item').forEach(s => s.classList.remove('active'));
            
            // Toggle current step
            if (!isActive) {
                item.classList.add('active');
            }
        }

        // 4. Bill Calculator Logic
        const slider = document.getElementById('m3Range');
        const m3Display = document.getElementById('m3Value');
        const totalDisplay = document.getElementById('totalValue');

        slider.oninput = function() {
            const m3 = parseInt(this.value);
            const rate = 25;
            const base = 50;
            const total = (m3 * rate) + base;
            
            m3Display.innerText = m3;
            totalDisplay.innerText = total.toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2});
        };

        // 5. Contact Form Validation
        document.getElementById('contactForm').onsubmit = function(e) {
            e.preventDefault();
            const name = document.getElementById('name').value;
            const email = document.getElementById('email').value;
            const message = document.getElementById('message').value;

            if (name.length < 2) {
                NiceAlert('Please enter a valid name.', 'Validation Error', 'error');
                return;
            }

            const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            if (!emailRegex.test(email)) {
                NiceAlert('Please enter a valid email address.', 'Validation Error', 'error');
                return;
            }

            if (message.length < 10) {
                NiceAlert('Message is too short. Please provide more details.', 'Validation Error', 'error');
                return;
            }

            NiceAlert('Thank you, ' + name + '! Your message has been sent successfully.', 'Message Sent', 'success');
            this.reset();
        };

        // Optional: Reveal animations on scroll
        window.addEventListener('scroll', reveal);
        function reveal() {
            var reveals = document.querySelectorAll('.history-card, .benefit-card, .step-item');
            for (var i = 0; i < reveals.length; i++) {
                var windowHeight = window.innerHeight;
                var revealTop = reveals[i].getBoundingClientRect().top;
                var revealPoint = 150;
                if (revealTop < windowHeight - revealPoint) {
                    reveals[i].style.opacity = '1';
                    reveals[i].style.transform = 'translateY(0)';
                }
            }
        }
        // Initialize reveal styles
        document.querySelectorAll('.history-card, .benefit-card, .step-item').forEach(el => {
            el.style.opacity = '0';
            el.style.transform = 'translateY(20px)';
            el.style.transition = 'all 0.6s ease-out';
        });
        reveal(); // Initial check
    </script>
</body>
</html>
