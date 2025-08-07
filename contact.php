<?php
session_start();
require_once 'db.php';

$error = '';
$success = '';

// Handle contact form submission
if(isset($_POST['submit_contact'])) {
    $name = sanitize($conn, $_POST['name']);
    $email = sanitize($conn, $_POST['email']);
    $subject = sanitize($conn, $_POST['subject']);
    $message = sanitize($conn, $_POST['message']);
    
    // Simple validation
    if(empty($name) || empty($email) || empty($subject) || empty($message)) {
        $error = "All fields are required.";
    } elseif(!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Please enter a valid email address.";
    } else {
        // Insert contact message into database
        $insertQuery = "INSERT INTO contact_messages (name, email, subject, message, submitted_at) 
                       VALUES ('$name', '$email', '$subject', '$message', NOW())";
        
        if($conn->query($insertQuery)) {
            $success = "Thank you for your message! We'll get back to you soon.";
            
            // Clear form data
            $name = $email = $subject = $message = '';
        } else {
            $error = "Failed to submit your message. Please try again later.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Contact Us - JobPortal</title>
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
        
        /* Contact Section */
        .contact-section {
            padding: 60px 0;
        }
        
        .contact-container {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 30px;
        }
        
        /* Contact Form */
        .contact-form-container {
            background-color: white;
            border-radius: 8px;
            box-shadow: 0 3px 15px rgba(0, 0, 0, 0.1);
            padding: 40px;
        }
        
        .contact-form-header {
            margin-bottom: 25px;
        }
        
        .contact-form-header h2 {
            font-size: 1.8rem;
            color: #333;
            margin-bottom: 10px;
        }
        
        .contact-form-header p {
            color: #666;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #333;
        }
        
        .form-group input,
        .form-group textarea,
        .form-group select {
            width: 100%;
            padding: 12px 15px;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 1rem;
            transition: border-color 0.3s;
        }
        
        .form-group input:focus,
        .form-group textarea:focus,
        .form-group select:focus {
            border-color: #2557a7;
            outline: none;
        }
        
        .form-group textarea {
            min-height: 150px;
            resize: vertical;
        }
        
        /* Contact Info */
        .contact-info-container {
            background-color: white;
            border-radius: 8px;
            box-shadow: 0 3px 15px rgba(0, 0, 0, 0.1);
            padding: 40px;
        }
        
        .contact-info-header {
            margin-bottom: 25px;
        }
        
        .contact-info-header h2 {
            font-size: 1.8rem;
            color: #333;
            margin-bottom: 10px;
        }
        
        .contact-info-header p {
            color: #666;
        }
        
        .contact-info-list {
            list-style: none;
            margin-top: 30px;
        }
        
        .contact-info-item {
            display: flex;
            margin-bottom: 25px;
        }
        
        .contact-info-icon {
            width: 50px;
            height: 50px;
            background-color: #e6f0ff;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-right: 15px;
            font-size: 1.5rem;
            color: #2557a7;
        }
        
        .contact-info-content h3 {
            font-size: 1.2rem;
            color: #333;
            margin-bottom: 5px;
        }
        
        .contact-info-content p {
            color: #666;
        }
        
        /* Office Hours */
        .office-hours {
            margin-top: 40px;
        }
        
        .office-hours h3 {
            font-size: 1.3rem;
            color: #333;
            margin-bottom: 15px;
        }
        
        .hours-list {
            list-style: none;
        }
        
        .hours-item {
            display: flex;
            justify-content: space-between;
            padding: 10px 0;
            border-bottom: 1px solid #eee;
        }
        
        .hours-item:last-child {
            border-bottom: none;
        }
        
        .day {
            font-weight: 600;
            color: #333;
        }
        
        .time {
            color: #666;
        }
        
        /* Map Section */
        .map-section {
            padding: 0 0 60px;
        }
        
        .map-container {
            background-color: white;
            border-radius: 8px;
            box-shadow: 0 3px 15px rgba(0, 0, 0, 0.1);
            overflow: hidden;
        }
        
        .map-placeholder {
            width: 100%;
            height: 400px;
            background-color: #e6f0ff;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #2557a7;
            font-size: 1.5rem;
        }
        
        .map-placeholder p {
            max-width: 400px;
            text-align: center;
        }
        
        /* Error and Success Messages */
        .error-message {
            background-color: #ffebee;
            color: #c62828;
            padding: 10px 15px;
            border-radius: 4px;
            margin-bottom: 15px;
            border-left: 4px solid #c62828;
        }
        
        .success-message {
            background-color: #e8f5e9;
            color: #2e7d32;
            padding: 10px 15px;
            border-radius: 4px;
            margin-bottom: 15px;
            border-left: 4px solid #2e7d32;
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
            
            .contact-form-container,
            .contact-info-container {
                padding: 25px;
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
            <h1>Contact Us</h1>
            <p>We'd love to hear from you. Get in touch with our team.</p>
        </div>
    </section>

    <!-- Contact Section -->
    <section class="contact-section">
        <div class="container contact-container">
            <!-- Contact Form -->
            <div class="contact-form-container">
                <div class="contact-form-header">
                    <h2>Send Us a Message</h2>
                    <p>Have a question or feedback? Fill out the form below and we'll get back to you as soon as possible.</p>
                </div>
                
                <?php if($error): ?>
                    <div class="error-message"><?php echo $error; ?></div>
                <?php endif; ?>
                
                <?php if($success): ?>
                    <div class="success-message"><?php echo $success; ?></div>
                <?php endif; ?>
                
                <form action="contact.php" method="POST">
                    <div class="form-group">
                        <label for="name">Your Name</label>
                        <input type="text" id="name" name="name" value="<?php echo isset($name) ? $name : ''; ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="email">Your Email</label>
                        <input type="email" id="email" name="email" value="<?php echo isset($email) ? $email : ''; ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="subject">Subject</label>
                        <input type="text" id="subject" name="subject" value="<?php echo isset($subject) ? $subject : ''; ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="message">Message</label>
                        <textarea id="message" name="message" required><?php echo isset($message) ? $message : ''; ?></textarea>
                    </div>
                    
                    <button type="submit" name="submit_contact" class="btn">Send Message</button>
                </form>
            </div>
            
            <!-- Contact Info -->
            <div class="contact-info-container">
                <div class="contact-info-header">
                    <h2>Contact Information</h2>
                    <p>You can also reach us using the information below.</p>
                </div>
                
                <ul class="contact-info-list">
                    <li class="contact-info-item">
                        <div class="contact-info-icon">📍</div>
                        <div class="contact-info-content">
                            <h3>Our Location</h3>
                            <p>123 Job Street, Employment City, EC 12345</p>
                        </div>
                    </li>
                    <li class="contact-info-item">
                        <div class="contact-info-icon">📞</div>
                        <div class="contact-info-content">
                            <h3>Phone Number</h3>
                            <p>+1 (123) 456-7890</p>
                        </div>
                    </li>
                    <li class="contact-info-item">
                        <div class="contact-info-icon">✉️</div>
                        <div class="contact-info-content">
                            <h3>Email Address</h3>
                            <p>info@jobportal.com</p>
                        </div>
                    </li>
                </ul>
                
                <div class="office-hours">
                    <h3>Office Hours</h3>
                    <ul class="hours-list">
                        <li class="hours-item">
                            <span class="day">Monday - Friday</span>
                            <span class="time">9:00 AM - 6:00 PM</span>
                        </li>
                        <li class="hours-item">
                            <span class="day">Saturday</span>
                            <span class="time">10:00 AM - 4:00 PM</span>
                        </li>
                        <li class="hours-item">
                            <span class="day">Sunday</span>
                            <span class="time">Closed</span>
                        </li>
                    </ul>
                </div>
            </div>
        </div>
    </section>

    <!-- Map Section -->
    <section class="map-section">
        <div class="container">
            <div class="map-container">
                <div class="map-placeholder">
                    <p>This is where a map would be displayed showing our office location. For implementation, you could integrate Google Maps or another mapping service here.</p>
                </div>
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