<?php
session_start();
require_once 'db.php';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>About Us - JobPortal</title>
    <style>
        /* Reset and Base Styles */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        body {
            background-color: #f5f5f5;
            color: #333;
            line-height: 1.6;
        }
        
        a {
            text-decoration: none;
            color: #2557a7;
            transition: color 0.3s;
        }
        
        a:hover {
            color: #1e3c72;
        }
        
        .container {
            width: 100%;
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 15px;
        }
        
        .btn {
            display: inline-block;
            padding: 10px 20px;
            background-color: #2557a7;
            color: white;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-weight: 600;
            transition: background-color 0.3s;
        }
        
        .btn:hover {
            background-color: #1e3c72;
        }
        
        .btn-outline {
            background-color: transparent;
            border: 2px solid #2557a7;
            color: #2557a7;
        }
        
        .btn-outline:hover {
            background-color: #2557a7;
            color: white;
        }
        
        /* Header Styles */
        header {
            background-color: white;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
            position: sticky;
            top: 0;
            z-index: 1000;
        }
        
        .header-container {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 15px 0;
        }
        
        .logo {
            font-size: 24px;
            font-weight: 700;
            color: #2557a7;
        }
        
        .logo span {
            color: #ff6b6b;
        }
        
        nav ul {
            display: flex;
            list-style: none;
        }
        
        nav ul li {
            margin-left: 20px;
        }
        
        nav ul li a {
            font-weight: 600;
        }
        
        .auth-buttons .btn {
            margin-left: 10px;
        }
        
        /* Page Header */
        .page-header {
            background: linear-gradient(135deg, #1e3c72 0%, #2a5298 100%);
            color: white;
            padding: 60px 0;
            text-align: center;
        }
        
        .page-header h1 {
            font-size: 2.5rem;
            margin-bottom: 15px;
        }
        
        .page-header p {
            font-size: 1.2rem;
            max-width: 700px;
            margin: 0 auto;
        }
        
        /* About Section */
        .about-section {
            padding: 60px 0;
        }
        
        .about-container {
            display: flex;
            flex-direction: column;
            gap: 50px;
        }
        
        .about-card {
            background-color: white;
            border-radius: 8px;
            box-shadow: 0 3px 15px rgba(0, 0, 0, 0.1);
            padding: 40px;
        }
        
        .about-card h2 {
            font-size: 2rem;
            color: #333;
            margin-bottom: 20px;
            text-align: center;
        }
        
        .about-card p {
            margin-bottom: 15px;
            font-size: 1.1rem;
            color: #555;
        }
        
        /* Mission and Vision */
        .mission-vision {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 30px;
            margin-top: 20px;
        }
        
        .mission-card, .vision-card {
            background-color: #f9f9f9;
            border-radius: 8px;
            padding: 30px;
            border-top: 4px solid #2557a7;
        }
        
        .mission-card h3, .vision-card h3 {
            font-size: 1.5rem;
            color: #333;
            margin-bottom: 15px;
        }
        
        /* Team Section */
        .team-section {
            margin-top: 20px;
        }
        
        .team-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
            gap: 30px;
            margin-top: 30px;
        }
        
        .team-card {
            background-color: #f9f9f9;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 3px 10px rgba(0, 0, 0, 0.1);
            transition: transform 0.3s;
        }
        
        .team-card:hover {
            transform: translateY(-5px);
        }
        
        .team-image {
            height: 200px;
            background-color: #e6f0ff;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 3rem;
            color: #2557a7;
        }
        
        .team-info {
            padding: 20px;
            text-align: center;
        }
        
        .team-name {
            font-size: 1.3rem;
            font-weight: 600;
            margin-bottom: 5px;
            color: #333;
        }
        
        .team-position {
            color: #666;
            margin-bottom: 10px;
        }
        
        .team-bio {
            font-size: 0.9rem;
            color: #555;
        }
        
        /* Stats Section */
        .stats-section {
            background-color: #f0f4f8;
            padding: 60px 0;
            text-align: center;
        }
        
        .stats-container h2 {
            font-size: 2rem;
            color: #333;
            margin-bottom: 40px;
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 30px;
        }
        
        .stat-card {
            background-color: white;
            border-radius: 8px;
            padding: 30px 20px;
            box-shadow: 0 3px 10px rgba(0, 0, 0, 0.1);
        }
        
        .stat-number {
            font-size: 2.5rem;
            font-weight: 700;
            color: #2557a7;
            margin-bottom: 10px;
        }
        
        .stat-label {
            color: #555;
            font-size: 1.1rem;
        }
        
        /* CTA Section */
        .cta-section {
            padding: 60px 0;
            text-align: center;
            background: linear-gradient(135deg, #1e3c72 0%, #2a5298 100%);
            color: white;
        }
        
        .cta-container h2 {
            font-size: 2rem;
            margin-bottom: 20px;
        }
        
        .cta-container p {
            font-size: 1.1rem;
            max-width: 700px;
            margin: 0 auto 30px;
        }
        
        .cta-buttons {
            display: flex;
            justify-content: center;
            gap: 20px;
        }
        
        .cta-btn {
            padding: 12px 25px;
            font-size: 1.1rem;
            border-radius: 4px;
            font-weight: 600;
            transition: all 0.3s;
        }
        
        .cta-btn-primary {
            background-color: white;
            color: #2557a7;
        }
        
        .cta-btn-primary:hover {
            background-color: #f0f0f0;
        }
        
        .cta-btn-secondary {
            background-color: transparent;
            border: 2px solid white;
            color: white;
        }
        
        .cta-btn-secondary:hover {
            background-color: rgba(255, 255, 255, 0.1);
        }
        
        /* Footer */
        footer {
            background-color: #1a1a1a;
            color: #fff;
            padding: 60px 0 20px;
        }
        
        .footer-container {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 30px;
            margin-bottom: 40px;
        }
        
        .footer-column h3 {
            color: #fff;
            margin-bottom: 20px;
            font-size: 1.2rem;
        }
        
        .footer-column ul {
            list-style: none;
        }
        
        .footer-column ul li {
            margin-bottom: 10px;
        }
        
        .footer-column ul li a {
            color: #bbb;
            transition: color 0.3s;
        }
        
        .footer-column ul li a:hover {
            color: #fff;
        }
        
        .footer-bottom {
            text-align: center;
            padding-top: 20px;
            border-top: 1px solid #333;
            color: #bbb;
            font-size: 0.9rem;
        }
        
        /* Responsive Styles */
        @media (max-width: 768px) {
            .header-container {
                flex-direction: column;
                text-align: center;
            }
            
            nav ul {
                margin: 15px 0;
            }
            
            .page-header {
                padding: 40px 0;
            }
            
            .page-header h1 {
                font-size: 2rem;
            }
            
            .about-card {
                padding: 25px;
            }
            
            .cta-buttons {
                flex-direction: column;
                gap: 15px;
            }
            
            .cta-btn {
                width: 100%;
            }
        }
    </style>
</head>
<body>
    <!-- Header -->
    <header>
        <div class="container header-container">
            <div class="logo">Job<span>Portal</span></div>
            <nav>
                <ul>
                    <li><a href="index.php">Home</a></li>
                    <li><a href="jobs.php">Browse Jobs</a></li>
                    <li><a href="employers.php">Employers</a></li>
                    <li><a href="about.php">About Us</a></li>
                    <li><a href="contact.php">Contact</a></li>
                </ul>
            </nav>
            <div class="auth-buttons">
                <?php if(isset($_SESSION['user_id'])): ?>
                    <?php if($_SESSION['user_type'] == 'employer'): ?>
                        <a href="employer-dashboard.php" class="btn btn-outline">Dashboard</a>
                    <?php else: ?>
                        <a href="job-seeker-dashboard.php" class="btn btn-outline">Dashboard</a>
                    <?php endif; ?>
                    <a href="logout.php" class="btn">Logout</a>
                <?php else: ?>
                    <a href="login.php" class="btn btn-outline">Login</a>
                    <a href="register.php" class="btn">Register</a>
                <?php endif; ?>
            </div>
        </div>
    </header>

    <!-- Page Header -->
    <section class="page-header">
        <div class="container">
            <h1>About JobPortal</h1>
            <p>Connecting talented professionals with great companies</p>
        </div>
    </section>

    <!-- About Section -->
    <section class="about-section">
        <div class="container about-container">
            <div class="about-card">
                <h2>Our Story</h2>
                <p>JobPortal was founded in 2010 with a simple mission: to help people find jobs and companies find talent. What started as a small startup has grown into one of the leading job platforms, connecting millions of job seekers with employers across the globe.</p>
                <p>Our journey began when our founders, experienced HR professionals, recognized the challenges both job seekers and employers face in the recruitment process. They envisioned a platform that would streamline this process, making it more efficient and effective for everyone involved.</p>
                <p>Over the years, we've evolved and expanded our services, leveraging technology to create innovative solutions for the modern job market. Today, JobPortal is more than just a job board – we're a comprehensive career platform offering tools and resources to help professionals at every stage of their career journey.</p>
                
                <div class="mission-vision">
                    <div class="mission-card">
                        <h3>Our Mission</h3>
                        <p>To empower job seekers and employers by providing innovative tools and resources that simplify the job search and recruitment process, fostering meaningful connections that lead to fulfilling careers and successful businesses.</p>
                    </div>
                    <div class="vision-card">
                        <h3>Our Vision</h3>
                        <p>To be the world's most trusted and effective platform for connecting talent with opportunity, transforming how people find jobs and companies hire talent in a rapidly evolving global workforce.</p>
                    </div>
                </div>
            </div>
            
            <div class="about-card">
                <h2>Our Team</h2>
                <p>Behind JobPortal is a diverse team of passionate professionals dedicated to improving how people find jobs and companies hire talent. Our team brings together expertise in technology, recruitment, user experience, and customer service to create a platform that truly serves the needs of our users.</p>
                
                <div class="team-section">
                    <div class="team-grid">
                        <div class="team-card">
                            <div class="team-image">👨‍💼</div>
                            <div class="team-info">
                                <h3 class="team-name">John Smith</h3>
                                <p class="team-position">CEO & Co-Founder</p>
                                <p class="team-bio">With over 15 years of experience in HR and recruitment, John leads our company vision and strategy.</p>
                            </div>
                        </div>
                        <div class="team-card">
                            <div class="team-image">👩‍💼</div>
                            <div class="team-info">
                                <h3 class="team-name">Sarah Johnson</h3>
                                <p class="team-position">CTO & Co-Founder</p>
                                <p class="team-bio">A tech visionary with a background in software engineering, Sarah oversees our platform development.</p>
                            </div>
                        </div>
                        <div class="team-card">
                            <div class="team-image">👨‍💻</div>
                            <div class="team-info">
                                <h3 class="team-name">Michael Chen</h3>
                                <p class="team-position">Head of Product</p>
                                <p class="team-bio">Michael ensures our platform delivers an exceptional user experience for both job seekers and employers.</p>
                            </div>
                        </div>
                        <div class="team-card">
                            <div class="team-image">👩‍💻</div>
                            <div class="team-info">
                                <h3 class="team-name">Emily Rodriguez</h3>
                                <p class="team-position">Head of Customer Success</p>
                                <p class="team-bio">Emily leads our customer support team, ensuring our users receive the assistance they need.</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Stats Section -->
    <section class="stats-section">
        <div class="container stats-container">
            <h2>JobPortal by the Numbers</h2>
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-number">2M+</div>
                    <div class="stat-label">Active Job Seekers</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number">50K+</div>
                    <div class="stat-label">Employers</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number">100K+</div>
                    <div class="stat-label">Jobs Posted Monthly</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number">75+</div>
                    <div class="stat-label">Countries</div>
                </div>
            </div>
        </div>
    </section>

    <!-- CTA Section -->
    <section class="cta-section">
        <div class="container cta-container">
            <h2>Ready to Find Your Next Opportunity?</h2>
            <p>Whether you're looking for your dream job or searching for the perfect candidate, JobPortal has the tools and resources to help you succeed.</p>
            <div class="cta-buttons">
                <a href="register.php?type=job_seeker" class="cta-btn cta-btn-primary">Find a Job</a>
                <a href="register.php?type=employer" class="cta-btn cta-btn-secondary">Post a Job</a>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer>
        <div class="container">
            <div class="footer-container">
                <div class="footer-column">
                    <h3>JobPortal</h3>
                    <ul>
                        <li><a href="about.php">About Us</a></li>
                        <li><a href="contact.php">Contact Us</a></li>
                        <li><a href="privacy.php">Privacy Policy</a></li>
                        <li><a href="terms.php">Terms of Service</a></li>
                    </ul>
                </div>
                <div class="footer-column">
                    <h3>For Job Seekers</h3>
                    <ul>
                        <li><a href="jobs.php">Browse Jobs</a></li>
                        <li><a href="register.php?type=job_seeker">Create Account</a></li>
                        <li><a href="job-alerts.php">Job Alerts</a></li>
                        <li><a href="career-advice.php">Career Advice</a></li>
                    </ul>
                </div>
                <div class="footer-column">
                    <h3>For Employers</h3>
                    <ul>
                        <li><a href="post-job.php">Post a Job</a></li>
                        <li><a href="register.php?type=employer">Create Account</a></li>
                        <li><a href="pricing.php">Pricing</a></li>
                        <li><a href="resume-search.php">Resume Search</a></li>
                    </ul>
                </div>
                <div class="footer-column">
                    <h3>Contact Us</h3>
                    <ul>
                        <li>Email: info@jobportal.com</li>
                        <li>Phone: +1 (123) 456-7890</li>
                        <li>Address: 123 Job Street, Employment City</li>
                    </ul>
                </div>
            </div>
            <div class="footer-bottom">
                <p>&copy; <?php echo date('Y'); ?> JobPortal. All rights reserved.</p>
            </div>
        </div>
    </footer>
</body>
</html>