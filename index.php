<?php
// config.php inclusion remains
require_once 'config.php';
$system_name = "ADFC Guidance System Portal";
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $system_name; ?></title>

    <meta name="description" content="Official student and staff portal for the Asian Development Foundation College Guidance Office Case Management System. Securely manage student cases, appointments, and reports for data-informed counseling.">
    <meta property="og:title" content="<?php echo $system_name; ?>">
    <meta property="og:description" content="Supporting ADFC students through data-informed guidance and counseling services.">
    <meta property="og:type" content="website">
    <meta property="og:url" content="YOUR_WEBSITE_URL_HERE">
    <meta property="og:image" content="FULL_URL_TO_YOUR_PREVIEW_IMAGE.png">
    <link rel="icon" href="img/favicon.ico" type="image/x-icon">
    <style>
        /* --- 1. CSS Variables and Reset --- */
        :root {
            --primary-blue: #004aad;
            --secondary-blue: #3b82f6;
            --accent-gold: #d4af37;
            --light-bg: #f8fafc;
            --text-main: #1f2937;
            --text-muted: #4b5563;
            --card-bg: #ffffff;
            --border-light: #e5e7eb;
            --shadow-card: 0 10px 25px rgba(0, 0, 0, 0.08);
            --shadow-btn: 0 4px 12px rgba(0, 74, 173, 0.25);
        }

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
            font-family: 'Segoe UI', 'Inter', system-ui, -apple-system, sans-serif;
        }

        body {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background: linear-gradient(135deg, #f8fafc 0%, #e0f2fe 50%, #dbeafe 100%);
            color: var(--text-main);
            padding: 20px;
            position: relative;
            overflow: hidden;
        }

        /* Academic pattern overlay */
        body::before {
            content: '';
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background-image: 
                radial-gradient(circle at 20px 20px, rgba(0, 74, 173, 0.03) 2px, transparent 3px),
                radial-gradient(circle at 40px 40px, rgba(212, 175, 55, 0.03) 2px, transparent 3px);
            background-size: 80px 80px, 100px 100px;
            background-position: 0 0, 30px 30px;
            z-index: -1;
            opacity: 0.4;
        }

        /* --- 2. WIDE Card Layout --- */
        .landing-wrapper {
            width: 95vw;
            max-width: 1400px;
            min-height: 85vh;
            padding: 40px;
            background: var(--card-bg);
            border-radius: 20px;
            box-shadow: var(--shadow-card);
            display: flex;
            flex-direction: column;
            align-items: center;
            border: 1px solid var(--border-light);
            position: relative;
            overflow: hidden;
        }

        /* Academic header accent */
        .landing-wrapper::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 5px;
            background: linear-gradient(90deg, var(--primary-blue) 0%, var(--accent-gold) 100%);
        }

        /* Main container with two columns */
        .main-container {
            display: flex;
            width: 100%;
            gap: 40px;
            align-items: stretch;
            margin-top: 20px;
        }

        /* Left column - Welcome content */
        .welcome-column {
            flex: 1;
            display: flex;
            flex-direction: column;
            justify-content: center;
            padding: 20px;
        }

        /* Right column - Features and login */
        .action-column {
            flex: 1;
            display: flex;
            flex-direction: column;
            justify-content: center;
            padding: 20px;
        }

        .landing-header {
            display: flex;
            flex-direction: column;
            align-items: center;
            text-align: center;
            margin-bottom: 30px;
            width: 100%;
        }

        /* Round Logo Container */
        .logo-container {
            width: 140px;
            height: 140px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 25px;
            background: none;
            border: none;
            box-shadow: none;
            position: relative;
            overflow: visible;
        }

        /* Gold accent ring */
        .logo-container::after {
            display: none;
        }

        .logo-container img {
            width: 120px;
            height: 120px;
            object-fit: cover;
            border-radius: 50%;
            border: 4px solid var(--accent-gold);
            background: #fff;
            box-shadow: 0 4px 16px rgba(0,0,0,0.10);
            filter: none;
        }

        .school-name {
            font-size: 2.5rem;
            font-weight: 800;
            color: var(--primary-blue);
            letter-spacing: -0.5px;
            margin-bottom: 5px;
            line-height: 1.2;
        }

        .system-title {
            font-size: 1.8rem;
            font-weight: 700;
            color: var(--text-main);
            margin-bottom: 10px;
            position: relative;
            display: inline-block;
        }

        .system-title::after {
            content: '';
            position: absolute;
            bottom: -8px;
            left: 50%;
            transform: translateX(-50%);
            width: 100px;
            height: 4px;
            background: var(--accent-gold);
            border-radius: 2px;
        }

        .department {
            font-size: 1.1rem;
            font-weight: 500;
            color: var(--text-muted);
            margin-top: 5px;
        }

        /* --- 3. Content Area --- */
        .tagline {
            font-size: 1.8rem;
            font-weight: 700;
            color: var(--primary-blue);
            margin-bottom: 30px;
            line-height: 1.4;
        }

        .description {
            font-size: 1.15rem;
            line-height: 1.7;
            color: var(--text-muted);
            margin-bottom: 30px;
        }

        /* Features Grid - Now in right column */
        .features-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 25px;
            margin-bottom: 40px;
        }

        .feature-card {
            background: #f8fafc;
            border-radius: 12px;
            padding: 25px 20px;
            border: 1px solid var(--border-light);
            transition: all 0.3s ease;
        }

        .feature-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 20px rgba(0, 0, 0, 0.08);
            border-color: var(--secondary-blue);
        }

        .feature-icon {
            font-size: 2.2rem;
            color: var(--primary-blue);
            margin-bottom: 15px;
            display: block;
        }

        .feature-title {
            font-size: 1.2rem;
            font-weight: 600;
            color: var(--text-main);
            margin-bottom: 10px;
        }

        .feature-desc {
            font-size: 0.95rem;
            color: var(--text-muted);
            line-height: 1.5;
        }

        /* --- 4. Login/Register Section --- */
        .login-section {
            background: linear-gradient(135deg, #f8fafc 0%, #f0f7ff 100%);
            border-radius: 15px;
            padding: 35px;
            border: 1px solid var(--border-light);
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
        }

        .login-section h3 {
            font-size: 1.5rem;
            font-weight: 700;
            color: var(--primary-blue);
            margin-bottom: 25px;
            text-align: center;
        }

        .login-buttons {
            display: flex;
            gap: 20px;
            justify-content: center;
            margin-bottom: 25px;
        }

        .btn {
            padding: 16px 40px;
            border-radius: 10px;
            border: none;
            font-size: 1.1rem;
            font-weight: 600;
            text-decoration: none;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 12px;
            min-width: 180px;
        }

        .btn-primary {
            background: linear-gradient(135deg, var(--primary-blue) 0%, #1d4ed8 100%);
            color: white;
            box-shadow: var(--shadow-btn);
        }

        .btn-primary:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 20px rgba(0, 74, 173, 0.35);
        }

        .btn-secondary {
            background: white;
            color: var(--primary-blue);
            border: 2px solid var(--primary-blue);
        }

        .btn-secondary:hover {
            background: var(--primary-blue);
            color: white;
            transform: translateY(-3px);
        }

        .btn-icon {
            font-size: 1.3rem;
        }

        .portal-access {
            text-align: center;
            color: var(--text-muted);
            font-size: 0.95rem;
            line-height: 1.6;
        }

        .portal-access strong {
            color: var(--primary-blue);
            font-weight: 600;
        }

        /* --- 5. Footer --- */
        .footer {
            margin-top: 40px;
            padding-top: 20px;
            border-top: 1px solid var(--border-light);
            width: 100%;
            text-align: center;
            color: var(--text-muted);
            font-size: 0.9rem;
        }

        .footer-links {
            display: flex;
            justify-content: center;
            gap: 30px;
            margin-top: 15px;
        }

        .footer-link {
            color: var(--primary-blue);
            text-decoration: none;
            font-weight: 500;
            transition: color 0.3s ease;
        }

        .footer-link:hover {
            color: var(--accent-gold);
            text-decoration: underline;
        }

        /* --- 6. Responsive Adjustments --- */
        @media (max-width: 1200px) {
            .main-container {
                flex-direction: column;
                gap: 30px;
            }
            
            .welcome-column, .action-column {
                width: 100%;
            }
            
            .landing-wrapper {
                min-height: auto;
                padding: 30px;
            }
        }

        @media (max-width: 768px) {
            .landing-wrapper {
                width: 98vw;
                padding: 25px 20px;
            }
            
            .school-name {
                font-size: 2rem;
            }
            
            .system-title {
                font-size: 1.5rem;
            }
            
            .features-grid {
                grid-template-columns: 1fr;
            }
            
            .login-buttons {
                flex-direction: column;
                align-items: center;
            }
            
            .btn {
                width: 100%;
                max-width: 300px;
            }
            
            .logo-container {
                width: 120px;
                height: 120px;
            }
            
            .logo-container img {
                width: 70px;
                height: 70px;
            }
            
            .tagline {
                font-size: 1.5rem;
            }
        }

        @media (max-width: 480px) {
            .landing-wrapper {
                padding: 20px 15px;
            }
            
            .tagline {
                font-size: 1.3rem;
            }
            
            .description {
                font-size: 1rem;
            }
            
            .login-section {
                padding: 25px 20px;
            }
        }

        /* --- 7. No scrollbar styling --- */
        body {
            overflow: hidden;
        }
        
        .landing-wrapper {
            overflow-y: auto;
            max-height: 90vh;
        }
        
        /* Hide scrollbar for Chrome, Safari and Opera */
        .landing-wrapper::-webkit-scrollbar {
            width: 8px;
        }
        
        .landing-wrapper::-webkit-scrollbar-track {
            background: #f1f1f1;
            border-radius: 10px;
        }
        
        .landing-wrapper::-webkit-scrollbar-thumb {
            background: var(--primary-blue);
            border-radius: 10px;
        }
        
        .landing-wrapper::-webkit-scrollbar-thumb:hover {
            background: #1d4ed8;
        }
    </style>
</head>
<body>
    <div class="landing-wrapper">
        <header class="landing-header">
            <div class="logo-container">
                <img src="img/logo.png" alt="Asian Development Foundation College Logo" onerror="this.src='https://via.placeholder.com/80x80/004aad/ffffff?text=ADFC'">
            </div>
            <h1 class="school-name">Asian Development Foundation College</h1>
            <h2 class="system-title">Guidance Office Case Management System</h2>
            <p class="department">Student Support Services Portal</p>
        </header>
        
        <div class="main-container">
            <div class="welcome-column">
                <p class="tagline">Empowering Student Success Through Comprehensive Guidance Services</p>
                
                <p class="description">
                    Welcome to the official portal for ADFC's Guidance Office Case Management System. 
                    This secure platform facilitates efficient case management, appointment scheduling, 
                    and comprehensive reporting for student support services. Our system is designed 
                    to enhance data-informed counseling and streamline communication between students, 
                    counselors, and administrators.
                </p>
                
                <p class="description">
                    Whether you're a student seeking guidance services or a staff member managing 
                    student cases, this portal provides the tools you need for effective academic 
                    and personal support.
                </p>
            </div>
            
            <div class="action-column">
                <div class="features-grid">
                    <div class="feature-card">
                        <span class="feature-icon">🔒</span>
                        <h3 class="feature-title">Secure Access</h3>
                        <p class="feature-desc">Role-based authentication for students, counselors, and administrators</p>
                    </div>
                    <div class="feature-card">
                        <span class="feature-icon">📅</span>
                        <h3 class="feature-title">Appointment System</h3>
                        <p class="feature-desc">Streamlined scheduling and calendar management</p>
                    </div>
                    <div class="feature-card">
                        <span class="feature-icon">📊</span>
                        <h3 class="feature-title">Case Management</h3>
                        <p class="feature-desc">Centralized tracking and documentation of student cases</p>
                    </div>
                    <div class="feature-card">
                        <span class="feature-icon">📈</span>
                        <h3 class="feature-title">Reporting Tools</h3>
                        <p class="feature-desc">Automated report generation and analytics</p>
                    </div>
                </div>

                <div class="login-section">
                    <h3>Access System Portal</h3>
                    
                    <div class="login-buttons">
                        <a href="login_section.php" class="btn btn-primary">
                            <span class="btn-icon">→</span>
                            Login
                        </a>
                        <a href="login_section.php#register" class="btn btn-secondary">
                            <span class="btn-icon">+</span>
                            Register
                        </a>
                    </div>
                    
                    <p class="portal-access">
                        <strong>New users:</strong> Please register through the registration portal. 
                        Contact the Guidance Office for account assistance.
                    </p>
                </div>
            </div>
        </div>
        
        <footer class="footer">
            <p>© <?php echo date('Y'); ?> Asian Development Foundation College. All rights reserved.</p>
            <div class="footer-links">
                <a href="#" class="footer-link">Privacy Policy</a>
                <a href="#" class="footer-link">Terms of Service</a>
                <a href="mailto:guidance@adfc.edu" class="footer-link">Contact Support</a>
            </div>
        </footer>
    </div>
</body>
</html>