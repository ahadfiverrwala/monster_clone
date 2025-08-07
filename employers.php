<?php
session_start();
require_once 'db.php';

// Get list of employers
$employersQuery = "SELECT u.user_id, u.username, ep.* 
                  FROM users u 
                  JOIN employer_profiles ep ON u.user_id = ep.user_id 
                  WHERE u.user_type = 'employer' 
                  ORDER BY ep.company_name ASC";
$employers = $conn->query($employersQuery);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Employers - JobPortal</title>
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
        
        .btn-sm {
            padding: 6px 12px;
            font-size: 0.9rem;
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
        
        /* Search Section */
        .search-section {
            padding: 30px 0;
            background-color: white;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
        }
        
        .search-container {
            display: flex;
            gap: 15px;
        }
        
        .search-input {
            flex: 1;
            padding: 12px 15px;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 1rem;
        }
        
        .search-input:focus {
            border-color: #2557a7;
            outline: none;
        }
        
        /* Employers Section */
        .employers-section {
            padding: 50px 0;
        }
        
        .employers-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 30px;
        }
        
        .employer-card {
            background-color: white;
            border-radius: 8px;
            box-shadow: 0 3px 15px rgba(0, 0, 0, 0.1);
            overflow: hidden;
            transition: transform 0.3s;
        }
        
        .employer-card:hover {
            transform: translateY(-5px);
        }
        
        .employer-header {
            height: 100px;
            background-color: #e6f0ff;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        
        .employer-logo {
            width: 80px;
            height: 80px;
            background-color: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2rem;
            font-weight: bold;
            color: #2557a7;
            border: 2px solid #ddd;
        }
        
        .employer-body {
            padding: 20px;
        }
        
        .employer-name {
            font-size: 1.3rem;
            font-weight: 600;
            margin-bottom: 10px;
            color: #333;
            text-align: center;
        }
        
        .employer-info {
            margin-bottom: 15px;
        }
        
        .employer-info-item {
            display: flex;
            margin-bottom: 8px;
        }
        
        .employer-info-label {
            width: 100px;
            font-weight: 600;
            color: #555;
        }
        
        .employer-info-value {
            flex: 1;
            color: #666;
        }
        
        .employer-description {
            color: #666;
            margin-bottom: 20px;
            max-height: 100px;
            overflow: hidden;
        }
        
        .employer-footer {
            display: flex;
            justify-content: space-between;
            padding-top: 15px;
            border-top: 1px solid #eee;
        }
        
        .employer-jobs {
            font-weight: 600;
            color: #2557a7;
        }
        
        /* No Results */
        .no-results {
            text-align: center;
            padding: 50px 0;
            color: #666;
        }
        
        .no-results h2 {
            font-size: 1.5rem;
            margin-bottom: 15px;
            color: #333;
        }
        
        /* Footer */
        footer {
            background-color: #1a1a1a;
            color: #fff;
            padding: 60px 0 20px;
            margin-top: 60px;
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
            
            .search-container {
                flex-direction: column;
            }
            
            .page-header {
                padding: 40px 0;
            }
            
            .page-header h1 {
                font-size: 2rem;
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
            <h1>Top Employers</h1>
            <p>Discover great companies that are hiring now</p>
        </div>
    </section>

    <!-- Search Section -->
    <section class="search-section">
        <div class="container">
            <form action="employers.php" method="GET">
                <div class="search-container">
                    <input type="text" name="search" placeholder="Search by company name, industry, or location..." class="search-input">
                    <button type="submit" class="btn">Search</button>
                </div>
            </form>
        </div>
    </section>

    <!-- Employers Section -->
    <section class="employers-section">
        <div class="container">
            <?php if($employers && $employers->num_rows > 0): ?>
                <div class="employers-grid">
                    <?php while($employer = $employers->fetch_assoc()): ?>
                        <div class="employer-card">
                            <div class="employer-header">
                                <div class="employer-logo">
                                    <?php echo substr($employer['company_name'], 0, 1); ?>
                                </div>
                            </div>
                            <div class="employer-body">
                                <h3 class="employer-name"><?php echo $employer['company_name']; ?></h3>
                                <div class="employer-info">
                                    <div class="employer-info-item">
                                        <div class="employer-info-label">Industry:</div>
                                        <div class="employer-info-value"><?php echo $employer['industry']; ?></div>
                                    </div>
                                    <div class="employer-info-item">
                                        <div class="employer-info-label">Location:</div>
                                        <div class="employer-info-value"><?php echo $employer['city'] . ', ' . $employer['state']; ?></div>
                                    </div>
                                    <div class="employer-info-item">
                                        <div class="employer-info-label">Size:</div>
                                        <div class="employer-info-value"><?php echo $employer['company_size']; ?></div>
                                    </div>
                                </div>
                                <div class="employer-description">
                                    <?php echo substr($employer['company_description'], 0, 150) . '...'; ?>
                                </div>
                                <div class="employer-footer">
                                    <?php 
                                    // Get job count for this employer
                                    $employerId = $employer['user_id'];
                                    $jobCountQuery = "SELECT COUNT(*) as job_count FROM jobs WHERE employer_id = $employerId";
                                    $jobCountResult = $conn->query($jobCountQuery);
                                    $jobCount = $jobCountResult->fetch_assoc()['job_count'];
                                    ?>
                                    <div class="employer-jobs"><?php echo $jobCount; ?> Jobs Available</div>
                                    <a href="employer-profile.php?id=<?php echo $employer['user_id']; ?>" class="btn btn-sm">View Profile</a>
                                </div>
                            </div>
                        </div>
                    <?php endwhile; ?>
                </div>
            <?php else: ?>
                <div class="no-results">
                    <h2>No employers found</h2>
                    <p>Try adjusting your search criteria or check back later for new employers.</p>
                </div>
            <?php endif; ?>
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