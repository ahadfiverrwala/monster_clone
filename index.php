<?php
session_start();
require_once 'db.php';

// Get featured jobs
$featuredJobsQuery = "SELECT j.*, c.category_name, u.username, ep.company_name 
                     FROM jobs j 
                     LEFT JOIN job_categories c ON j.category_id = c.category_id 
                     LEFT JOIN users u ON j.employer_id = u.user_id 
                     LEFT JOIN employer_profiles ep ON u.user_id = ep.user_id 
                     WHERE j.is_featured = 1 AND j.is_active = 1 
                     ORDER BY j.posted_at DESC 
                     LIMIT 6";
$featuredJobs = $conn->query($featuredJobsQuery);

// Get recent jobs
$recentJobsQuery = "SELECT j.*, c.category_name, u.username, ep.company_name 
                   FROM jobs j 
                   LEFT JOIN job_categories c ON j.category_id = c.category_id 
                   LEFT JOIN users u ON j.employer_id = u.user_id 
                   LEFT JOIN employer_profiles ep ON u.user_id = ep.user_id 
                   WHERE j.is_active = 1 
                   ORDER BY j.posted_at DESC 
                   LIMIT 10";
$recentJobs = $conn->query($recentJobsQuery);

// Get job categories with count
$categoriesQuery = "SELECT c.category_id, c.category_name, COUNT(j.job_id) as job_count 
                   FROM job_categories c 
                   LEFT JOIN jobs j ON c.category_id = j.category_id AND j.is_active = 1 
                   GROUP BY c.category_id 
                   ORDER BY job_count DESC 
                   LIMIT 8";
$categories = $conn->query($categoriesQuery);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>JobPortal Pro - Premium Job Portal</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary-color: #2563eb;
            --primary-dark: #1d4ed8;
            --secondary-color: #f59e0b;
            --accent-color: #10b981;
            --text-dark: #1f2937;
            --text-light: #6b7280;
            --bg-light: #f8fafc;
            --bg-white: #ffffff;
            --border-color: #e5e7eb;
            --shadow-sm: 0 1px 2px 0 rgb(0 0 0 / 0.05);
            --shadow-md: 0 4px 6px -1px rgb(0 0 0 / 0.1), 0 2px 4px -2px rgb(0 0 0 / 0.1);
            --shadow-lg: 0 10px 15px -3px rgb(0 0 0 / 0.1), 0 4px 6px -4px rgb(0 0 0 / 0.1);
            --shadow-xl: 0 20px 25px -5px rgb(0 0 0 / 0.1), 0 8px 10px -6px rgb(0 0 0 / 0.1);
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background-color: var(--bg-light);
            color: var(--text-dark);
            line-height: 1.6;
            overflow-x: hidden;
        }

        .container {
            max-width: 1280px;
            margin: 0 auto;
            padding: 0 1.5rem;
        }

        /* Header Styles */
        header {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-bottom: 1px solid var(--border-color);
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            z-index: 1000;
            transition: all 0.3s ease;
        }

        .header-container {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 1rem 0;
        }

        .logo {
            font-size: 1.875rem;
            font-weight: 800;
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .logo i {
            font-size: 2rem;
            color: var(--primary-color);
        }

        nav ul {
            display: flex;
            list-style: none;
            gap: 2rem;
            align-items: center;
        }

        nav ul li a {
            font-weight: 500;
            color: var(--text-dark);
            transition: all 0.3s ease;
            position: relative;
        }

        nav ul li a:hover {
            color: var(--primary-color);
        }

        nav ul li a::after {
            content: '';
            position: absolute;
            bottom: -5px;
            left: 0;
            width: 0;
            height: 2px;
            background: var(--primary-color);
            transition: width 0.3s ease;
        }

        nav ul li a:hover::after {
            width: 100%;
        }

        .auth-buttons {
            display: flex;
            gap: 1rem;
            align-items: center;
        }

        .btn {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.75rem 1.5rem;
            border-radius: 0.75rem;
            font-weight: 600;
            text-decoration: none;
            transition: all 0.3s ease;
            border: none;
            cursor: pointer;
            font-size: 0.875rem;
        }

        .btn-primary {
            background: linear-gradient(135deg, var(--primary-color), var(--primary-dark));
            color: white;
            box-shadow: var(--shadow-md);
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-lg);
        }

        .btn-outline {
            background: transparent;
            border: 2px solid var(--primary-color);
            color: var(--primary-color);
        }

        .btn-outline:hover {
            background: var(--primary-color);
            color: white;
            transform: translateY(-2px);
        }

        .btn-secondary {
            background: linear-gradient(135deg, var(--secondary-color), #d97706);
            color: white;
            box-shadow: var(--shadow-md);
        }

        .btn-secondary:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-lg);
        }

        /* Hero Section */
        .hero {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            position: relative;
            overflow: hidden;
            margin-top: 80px;
        }

        .hero::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1000 1000"><polygon fill="rgba(255,255,255,0.1)" points="0,1000 1000,0 1000,1000"/></svg>');
            background-size: cover;
        }

        .hero-content {
            position: relative;
            z-index: 2;
            text-align: center;
            color: white;
            max-width: 800px;
            margin: 0 auto;
            padding: 2rem 0;
        }

        .hero h1 {
            font-size: clamp(2.5rem, 5vw, 4rem);
            font-weight: 800;
            margin-bottom: 1.5rem;
            line-height: 1.2;
        }

        .hero p {
            font-size: 1.25rem;
            margin-bottom: 2.5rem;
            opacity: 0.9;
            max-width: 600px;
            margin-left: auto;
            margin-right: auto;
        }

        .search-form {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 1rem;
            padding: 2rem;
            box-shadow: var(--shadow-xl);
            display: grid;
            grid-template-columns: 1fr 1fr 1fr auto;
            gap: 1rem;
            max-width: 900px;
            margin: 0 auto;
        }

        .search-form input,
        .search-form select {
            padding: 1rem 1.25rem;
            border: 2px solid var(--border-color);
            border-radius: 0.75rem;
            font-size: 1rem;
            transition: all 0.3s ease;
            background: white;
        }

        .search-form input:focus,
        .search-form select:focus {
            outline: none;
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.1);
        }

        .search-form button {
            padding: 1rem 2rem;
            font-size: 1rem;
            background: linear-gradient(135deg, var(--accent-color), #059669);
            color: white;
            border: none;
            border-radius: 0.75rem;
            cursor: pointer;
            font-weight: 600;
            transition: all 0.3s ease;
        }

        .search-form button:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-lg);
        }

        /* Stats Section */
        .stats {
            background: var(--bg-white);
            padding: 4rem 0;
            margin-top: -2rem;
            position: relative;
            z-index: 3;
            border-radius: 2rem 2rem 0 0;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 2rem;
            text-align: center;
        }

        .stat-item {
            padding: 2rem;
        }

        .stat-number {
            font-size: 2.5rem;
            font-weight: 800;
            color: var(--primary-color);
            margin-bottom: 0.5rem;
        }

        .stat-label {
            color: var(--text-light);
            font-weight: 500;
        }

        /* Section Styles */
        .section {
            padding: 5rem 0;
        }

        .section-title {
            text-align: center;
            margin-bottom: 3rem;
        }

        .section-title h2 {
            font-size: 2.5rem;
            font-weight: 700;
            color: var(--text-dark);
            margin-bottom: 1rem;
        }

        .section-title p {
            color: var(--text-light);
            font-size: 1.125rem;
            max-width: 600px;
            margin: 0 auto;
        }

        /* Jobs Grid */
        .jobs-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(400px, 1fr));
            gap: 2rem;
        }

        .job-card {
            background: var(--bg-white);
            border-radius: 1rem;
            padding: 2rem;
            box-shadow: var(--shadow-md);
            transition: all 0.3s ease;
            border: 1px solid var(--border-color);
            position: relative;
            overflow: hidden;
        }

        .job-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, var(--primary-color), var(--secondary-color));
        }

        .job-card:hover {
            transform: translateY(-8px);
            box-shadow: var(--shadow-xl);
        }

        .job-card-header {
            display: flex;
            align-items: center;
            margin-bottom: 1.5rem;
        }

        .company-logo {
            width: 60px;
            height: 60px;
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            border-radius: 1rem;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-right: 1rem;
            color: white;
            font-weight: 700;
            font-size: 1.25rem;
        }

        .job-info h3 {
            font-size: 1.25rem;
            font-weight: 600;
            color: var(--text-dark);
            margin-bottom: 0.25rem;
        }

        .job-info p {
            color: var(--text-light);
            font-size: 0.875rem;
        }

        .job-details {
            margin: 1.5rem 0;
        }

        .job-detail {
            display: flex;
            align-items: center;
            margin-bottom: 0.75rem;
            color: var(--text-light);
            font-size: 0.875rem;
        }

        .job-detail i {
            margin-right: 0.75rem;
            color: var(--primary-color);
            width: 16px;
        }

        .job-category {
            display: inline-block;
            background: linear-gradient(135deg, #dbeafe, #bfdbfe);
            color: var(--primary-color);
            padding: 0.5rem 1rem;
            border-radius: 2rem;
            font-size: 0.75rem;
            font-weight: 600;
            margin-bottom: 1rem;
        }

        .job-card-footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 1.5rem;
            padding-top: 1.5rem;
            border-top: 1px solid var(--border-color);
        }

        .job-salary {
            font-weight: 600;
            color: var(--accent-color);
            font-size: 1.125rem;
        }

        .job-actions {
            display: flex;
            gap: 0.75rem;
        }

        .btn-sm {
            padding: 0.5rem 1rem;
            font-size: 0.875rem;
        }

        /* Categories Section */
        .categories-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 1.5rem;
        }

        .category-card {
            background: var(--bg-white);
            border-radius: 1rem;
            padding: 2rem;
            text-align: center;
            box-shadow: var(--shadow-md);
            transition: all 0.3s ease;
            border: 1px solid var(--border-color);
            cursor: pointer;
        }

        .category-card:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow-lg);
        }

        .category-icon {
            width: 80px;
            height: 80px;
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 1.5rem;
            color: white;
            font-size: 2rem;
        }

        .category-card h3 {
            font-size: 1.25rem;
            font-weight: 600;
            margin-bottom: 0.5rem;
            color: var(--text-dark);
        }

        .category-card p {
            color: var(--text-light);
            margin-bottom: 1rem;
        }

        .job-count {
            background: var(--accent-color);
            color: white;
            padding: 0.25rem 0.75rem;
            border-radius: 1rem;
            font-size: 0.875rem;
            font-weight: 600;
        }

        /* Footer */
        footer {
            background: var(--text-dark);
            color: white;
            padding: 4rem 0 2rem;
        }

        .footer-content {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 2rem;
            margin-bottom: 2rem;
        }

        .footer-section h3 {
            font-size: 1.25rem;
            font-weight: 600;
            margin-bottom: 1rem;
        }

        .footer-section p,
        .footer-section a {
            color: #9ca3af;
            margin-bottom: 0.5rem;
            display: block;
        }

        .footer-section a:hover {
            color: white;
        }

        .footer-bottom {
            border-top: 1px solid #374151;
            padding-top: 2rem;
            text-align: center;
            color: #9ca3af;
        }

        /* Responsive Design */
        @media (max-width: 768px) {
            .search-form {
                grid-template-columns: 1fr;
                padding: 1.5rem;
            }

            .jobs-grid {
                grid-template-columns: 1fr;
            }

            .categories-grid {
                grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            }

            nav ul {
                display: none;
            }

            .hero h1 {
                font-size: 2rem;
            }

            .hero p {
                font-size: 1rem;
            }
        }

        /* Animations */
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .fade-in-up {
            animation: fadeInUp 0.6s ease-out;
        }

        /* Loading Animation */
        .loading {
            display: inline-block;
            width: 20px;
            height: 20px;
            border: 3px solid rgba(255, 255, 255, 0.3);
            border-radius: 50%;
            border-top-color: #fff;
            animation: spin 1s ease-in-out infinite;
        }

        @keyframes spin {
            to { transform: rotate(360deg); }
        }
    </style>
</head>
<body>
    <!-- Header -->
    <header>
        <div class="container">
            <div class="header-container">
                <div class="logo">
                    <i class="fas fa-briefcase"></i>
                    JobPortal<span style="color: var(--secondary-color);">Pro</span>
                </div>
                <nav>
                    <ul>
                        <li><a href="index.php">Home</a></li>
                        <li><a href="jobs.php">Jobs</a></li>
                        <li><a href="employers.php">Employers</a></li>
                        <li><a href="contact.php">Contact</a></li>
                    </ul>
                </nav>
                <div class="auth-buttons">
                    <?php if (isLoggedIn()): ?>
                        <?php if (isEmployer()): ?>
                            <a href="employer-dashboard.php" class="btn btn-primary">
                                <i class="fas fa-tachometer-alt"></i>Dashboard
                            </a>
                        <?php else: ?>
                            <a href="job-seeker-dashboard.php" class="btn btn-primary">
                                <i class="fas fa-user"></i>Dashboard
                            </a>
                        <?php endif; ?>
                        <a href="logout.php" class="btn btn-outline">
                            <i class="fas fa-sign-out-alt"></i>Logout
                        </a>
                    <?php else: ?>
                        <a href="login.php" class="btn btn-outline">
                            <i class="fas fa-sign-in-alt"></i>Login
                        </a>
                        <a href="register.php" class="btn btn-primary">
                            <i class="fas fa-user-plus"></i>Register
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </header>

    <!-- Hero Section -->
    <section class="hero">
        <div class="container">
            <div class="hero-content">
                <h1>Find Your Dream Job Today</h1>
                <p>Connect with top employers and discover opportunities that match your skills and aspirations. Join thousands of professionals who trust JobPortal Pro.</p>
                
                <form class="search-form" action="jobs.php" method="GET">
                    <input type="text" name="keyword" placeholder="Job title, keywords, or company" required>
                    <select name="category">
                        <option value="">All Categories</option>
                        <?php while ($category = $categories->fetch_assoc()): ?>
                            <option value="<?php echo $category['category_id']; ?>">
                                <?php echo htmlspecialchars($category['category_name']); ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                    <input type="text" name="location" placeholder="Location">
                    <button type="submit">
                        <i class="fas fa-search"></i> Search Jobs
                    </button>
                </form>
            </div>
        </div>
    </section>

    <!-- Stats Section -->
    <section class="stats">
        <div class="container">
            <div class="stats-grid">
                <div class="stat-item">
                    <div class="stat-number">10,000+</div>
                    <div class="stat-label">Active Jobs</div>
                </div>
                <div class="stat-item">
                    <div class="stat-number">5,000+</div>
                    <div class="stat-label">Companies</div>
                </div>
                <div class="stat-item">
                    <div class="stat-number">50,000+</div>
                    <div class="stat-label">Job Seekers</div>
                </div>
                <div class="stat-item">
                    <div class="stat-number">95%</div>
                    <div class="stat-label">Success Rate</div>
                </div>
            </div>
        </div>
    </section>

    <!-- Featured Jobs Section -->
    <section class="section">
        <div class="container">
            <div class="section-title">
                <h2>Featured Opportunities</h2>
                <p>Discover premium job opportunities from leading companies</p>
            </div>
            
            <div class="jobs-grid">
                <?php while ($job = $featuredJobs->fetch_assoc()): ?>
                    <div class="job-card">
                        <div class="job-card-header">
                            <div class="company-logo">
                                <?php echo strtoupper(substr($job['company_name'] ?? 'Company', 0, 2)); ?>
                            </div>
                            <div class="job-info">
                                <h3><?php echo htmlspecialchars($job['title']); ?></h3>
                                <p><?php echo htmlspecialchars($job['company_name'] ?? 'Company'); ?></p>
                            </div>
                        </div>
                        
                        <div class="job-details">
                            <div class="job-detail">
                                <i class="fas fa-map-marker-alt"></i>
                                <span><?php echo htmlspecialchars($job['location']); ?></span>
                            </div>
                            <div class="job-detail">
                                <i class="fas fa-clock"></i>
                                <span><?php echo ucfirst(str_replace('_', ' ', $job['job_type'])); ?></span>
                            </div>
                            <div class="job-detail">
                                <i class="fas fa-calendar"></i>
                                <span>Posted <?php echo date('M d', strtotime($job['posted_at'])); ?></span>
                            </div>
                        </div>
                        
                        <div class="job-category">
                            <?php echo htmlspecialchars($job['category_name']); ?>
                        </div>
                        
                        <div class="job-card-footer">
                            <div class="job-salary">
                                $<?php echo number_format($job['salary_min']); ?> - $<?php echo number_format($job['salary_max']); ?>
                            </div>
                            <div class="job-actions">
                                <a href="job-details.php?id=<?php echo $job['job_id']; ?>" class="btn btn-primary btn-sm">
                                    <i class="fas fa-eye"></i> View
                                </a>
                            </div>
                        </div>
                    </div>
                <?php endwhile; ?>
            </div>
            
            <div style="text-align: center; margin-top: 3rem;">
                <a href="jobs.php" class="btn btn-secondary">
                    <i class="fas fa-search"></i> View All Jobs
                </a>
            </div>
        </div>
    </section>

    <!-- Job Categories Section -->
    <section class="section" style="background: var(--bg-white);">
        <div class="container">
            <div class="section-title">
                <h2>Popular Job Categories</h2>
                <p>Explore opportunities in your field of expertise</p>
            </div>
            
            <div class="categories-grid">
                <?php 
                $categories->data_seek(0); // Reset the result pointer
                while ($category = $categories->fetch_assoc()): 
                ?>
                    <div class="category-card">
                        <div class="category-icon">
                            <i class="fas fa-laptop-code"></i>
                        </div>
                        <h3><?php echo htmlspecialchars($category['category_name']); ?></h3>
                        <p>Explore opportunities in this field</p>
                        <div class="job-count">
                            <?php echo $category['job_count']; ?> Jobs
                        </div>
                    </div>
                <?php endwhile; ?>
            </div>
        </div>
    </section>

    <!-- Recent Jobs Section -->
    <section class="section">
        <div class="container">
            <div class="section-title">
                <h2>Latest Job Postings</h2>
                <p>Stay updated with the newest opportunities in the market</p>
            </div>
            
            <div class="jobs-grid">
                <?php while ($job = $recentJobs->fetch_assoc()): ?>
                    <div class="job-card">
                        <div class="job-card-header">
                            <div class="company-logo">
                                <?php echo strtoupper(substr($job['company_name'] ?? 'Company', 0, 2)); ?>
                            </div>
                            <div class="job-info">
                                <h3><?php echo htmlspecialchars($job['title']); ?></h3>
                                <p><?php echo htmlspecialchars($job['company_name'] ?? 'Company'); ?></p>
                            </div>
                        </div>
                        
                        <div class="job-details">
                            <div class="job-detail">
                                <i class="fas fa-map-marker-alt"></i>
                                <span><?php echo htmlspecialchars($job['location']); ?></span>
                            </div>
                            <div class="job-detail">
                                <i class="fas fa-clock"></i>
                                <span><?php echo ucfirst(str_replace('_', ' ', $job['job_type'])); ?></span>
                            </div>
                            <div class="job-detail">
                                <i class="fas fa-calendar"></i>
                                <span>Posted <?php echo date('M d', strtotime($job['posted_at'])); ?></span>
                            </div>
                        </div>
                        
                        <div class="job-category">
                            <?php echo htmlspecialchars($job['category_name']); ?>
                        </div>
                        
                        <div class="job-card-footer">
                            <div class="job-salary">
                                $<?php echo number_format($job['salary_min']); ?> - $<?php echo number_format($job['salary_max']); ?>
                            </div>
                            <div class="job-actions">
                                <a href="job-details.php?id=<?php echo $job['job_id']; ?>" class="btn btn-primary btn-sm">
                                    <i class="fas fa-eye"></i> View
                                </a>
                            </div>
                        </div>
                    </div>
                <?php endwhile; ?>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer>
        <div class="container">
            <div class="footer-content">
                <div class="footer-section">
                    <h3>JobPortal Pro</h3>
                    <p>Your trusted partner in finding the perfect job opportunity. Connect with top employers and advance your career.</p>
                </div>
                <div class="footer-section">
                    <h3>Quick Links</h3>
                    <a href="jobs.php">Browse Jobs</a>
                    <a href="employers.php">Find Employers</a>
                    <a href="register.php">Create Account</a>
                    <a href="contact.php">Contact Us</a>
                </div>
                <div class="footer-section">
                    <h3>For Employers</h3>
                    <a href="register.php">Post a Job</a>
                    <a href="employer-dashboard.php">Employer Dashboard</a>
                    <a href="contact.php">Get Support</a>
                </div>
                <div class="footer-section">
                    <h3>Contact Info</h3>
                    <p><i class="fas fa-envelope"></i> info@jobportalpro.com</p>
                    <p><i class="fas fa-phone"></i> +1 (555) 123-4567</p>
                    <p><i class="fas fa-map-marker-alt"></i> 123 Business Ave, Suite 100</p>
                </div>
            </div>
            <div class="footer-bottom">
                <p>&copy; 2024 JobPortal Pro. All rights reserved. | Privacy Policy | Terms of Service</p>
            </div>
        </div>
    </footer>

    <script>
        // Smooth scrolling for navigation links
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function (e) {
                e.preventDefault();
                document.querySelector(this.getAttribute('href')).scrollIntoView({
                    behavior: 'smooth'
                });
            });
        });

        // Header scroll effect
        window.addEventListener('scroll', function() {
            const header = document.querySelector('header');
            if (window.scrollY > 100) {
                header.style.background = 'rgba(255, 255, 255, 0.98)';
                header.style.boxShadow = '0 4px 20px rgba(0, 0, 0, 0.1)';
            } else {
                header.style.background = 'rgba(255, 255, 255, 0.95)';
                header.style.boxShadow = 'none';
            }
        });

        // Intersection Observer for animations
        const observerOptions = {
            threshold: 0.1,
            rootMargin: '0px 0px -50px 0px'
        };

        const observer = new IntersectionObserver(function(entries) {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.style.opacity = '1';
                    entry.target.style.transform = 'translateY(0)';
                }
            });
        }, observerOptions);

        // Observe all cards for animation
        document.querySelectorAll('.job-card, .category-card').forEach(card => {
            card.style.opacity = '0';
            card.style.transform = 'translateY(30px)';
            card.style.transition = 'all 0.6s ease-out';
            observer.observe(card);
        });
    </script>

    <!-- Stats Section -->
    <section class="stats">
        <div class="container">
            <div class="stats-grid">
                <div class="stat-item">
                    <div class="stat-number">10,000+</div>
                    <div class="stat-label">Active Jobs</div>
                </div>
                <div class="stat-item">
                    <div class="stat-number">5,000+</div>
                    <div class="stat-label">Companies</div>
                </div>
                <div class="stat-item">
                    <div class="stat-number">50,000+</div>
                    <div class="stat-label">Job Seekers</div>
                </div>
                <div class="stat-item">
                    <div class="stat-number">95%</div>
                    <div class="stat-label">Success Rate</div>
                </div>
            </div>
        </div>
    </section>

    <!-- Featured Jobs Section -->
    <section class="section">
        <div class="container">
            <div class="section-title">
                <h2>Featured Opportunities</h2>
                <p>Discover premium job opportunities from leading companies</p>
            </div>
            
            <div class="jobs-grid">
                <?php while ($job = $featuredJobs->fetch_assoc()): ?>
                    <div class="job-card fade-in-up">
                        <div class="job-card-header">
                            <div class="company-logo">
                                <?php echo strtoupper(substr($job['company_name'] ?? 'Company', 0, 2)); ?>
                            </div>
                            <div class="job-info">
                                <h3><?php echo htmlspecialchars($job['title']); ?></h3>
                                <p><?php echo htmlspecialchars($job['company_name'] ?? 'Company'); ?></p>
                            </div>
                        </div>
                        
                        <div class="job-details">
                            <div class="job-detail">
                                <i class="fas fa-map-marker-alt"></i>
                                <span><?php echo htmlspecialchars($job['location']); ?></span>
                            </div>
                            <div class="job-detail">
                                <i class="fas fa-clock"></i>
                                <span><?php echo ucfirst(str_replace('_', ' ', $job['job_type'])); ?></span>
                            </div>
                            <div class="job-detail">
                                <i class="fas fa-calendar"></i>
                                <span>Posted <?php echo date('M d', strtotime($job['posted_at'])); ?></span>
                            </div>
                        </div>
                        
                        <div class="job-category">
                            <?php echo htmlspecialchars($job['category_name']); ?>
                        </div>
                        
                        <div class="job-card-footer">
                            <div class="job-salary">
                                $<?php echo number_format($job['salary_min']); ?> - $<?php echo number_format($job['salary_max']); ?>
                            </div>
                            <div class="job-actions">
                                <a href="job-details.php?id=<?php echo $job['job_id']; ?>" class="btn btn-primary btn-sm">
                                    <i class="fas fa-eye"></i> View
                                </a>
                            </div>
                        </div>
                    </div>
                <?php endwhile; ?>
            </div>
            
            <div style="text-align: center; margin-top: 3rem;">
                <a href="jobs.php" class="btn btn-secondary">
                    <i class="fas fa-search"></i> View All Jobs
                </a>
            </div>
        </div>
    </section>

    <!-- Job Categories Section -->
    <section class="section" style="background: var(--bg-white);">
        <div class="container">
            <div class="section-title">
                <h2>Popular Job Categories</h2>
                <p>Explore opportunities in your field of expertise</p>
            </div>
            
            <div class="categories-grid">
                <?php 
                $categories->data_seek(0); // Reset the result pointer
                while ($category = $categories->fetch_assoc()): 
                ?>
                    <div class="category-card fade-in-up">
                        <div class="category-icon">
                            <i class="fas fa-laptop-code"></i>
                        </div>
                        <h3><?php echo htmlspecialchars($category['category_name']); ?></h3>
                        <p>Explore opportunities in this field</p>
                        <div class="job-count">
                            <?php echo $category['job_count']; ?> Jobs
                        </div>
                    </div>
                <?php endwhile; ?>
            </div>
        </div>
    </section>

    <!-- Recent Jobs Section -->
    <section class="section">
        <div class="container">
            <div class="section-title">
                <h2>Latest Job Postings</h2>
                <p>Stay updated with the newest opportunities in the market</p>
            </div>
            
            <div class="jobs-grid">
                <?php while ($job = $recentJobs->fetch_assoc()): ?>
                    <div class="job-card fade-in-up">
                        <div class="job-card-header">
                            <div class="company-logo">
                                <?php echo strtoupper(substr($job['company_name'] ?? 'Company', 0, 2)); ?>
                            </div>
                            <div class="job-info">
                                <h3><?php echo htmlspecialchars($job['title']); ?></h3>
                                <p><?php echo htmlspecialchars($job['company_name'] ?? 'Company'); ?></p>
                            </div>
                        </div>
                        
                        <div class="job-details">
                            <div class="job-detail">
                                <i class="fas fa-map-marker-alt"></i>
                                <span><?php echo htmlspecialchars($job['location']); ?></span>
                            </div>
                            <div class="job-detail">
                                <i class="fas fa-clock"></i>
                                <span><?php echo ucfirst(str_replace('_', ' ', $job['job_type'])); ?></span>
                            </div>
                            <div class="job-detail">
                                <i class="fas fa-calendar"></i>
                                <span>Posted <?php echo date('M d', strtotime($job['posted_at'])); ?></span>
                            </div>
                        </div>
                        
                        <div class="job-category">
                            <?php echo htmlspecialchars($job['category_name']); ?>
                        </div>
                        
                        <div class="job-card-footer">
                            <div class="job-salary">
                                $<?php echo number_format($job['salary_min']); ?> - $<?php echo number_format($job['salary_max']); ?>
                            </div>
                            <div class="job-actions">
                                <a href="job-details.php?id=<?php echo $job['job_id']; ?>" class="btn btn-primary btn-sm">
                                    <i class="fas fa-eye"></i> View
                                </a>
                            </div>
                        </div>
                    </div>
                <?php endwhile; ?>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer>
        <div class="container">
            <div class="footer-content">
                <div class="footer-section">
                    <h3>JobPortal Pro</h3>
                    <p>Your trusted partner in finding the perfect job opportunity. Connect with top employers and advance your career.</p>
                </div>
                <div class="footer-section">
                    <h3>Quick Links</h3>
                    <a href="jobs.php">Browse Jobs</a>
                    <a href="employers.php">Find Employers</a>
                    <a href="register.php">Create Account</a>
                    <a href="contact.php">Contact Us</a>
                </div>
                <div class="footer-section">
                    <h3>For Employers</h3>
                    <a href="register.php">Post a Job</a>
                    <a href="employer-dashboard.php">Employer Dashboard</a>
                    <a href="contact.php">Get Support</a>
                </div>
                <div class="footer-section">
                    <h3>Contact Info</h3>
                    <p><i class="fas fa-envelope"></i> info@jobportalpro.com</p>
                    <p><i class="fas fa-phone"></i> +1 (555) 123-4567</p>
                    <p><i class="fas fa-map-marker-alt"></i> 123 Business Ave, Suite 100</p>
                </div>
            </div>
            <div class="footer-bottom">
                <p>&copy; 2024 JobPortal Pro. All rights reserved. | Privacy Policy | Terms of Service</p>
            </div>
        </div>
    </footer>

    <script>
        // Smooth scrolling for navigation links
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function (e) {
                e.preventDefault();
                document.querySelector(this.getAttribute('href')).scrollIntoView({
                    behavior: 'smooth'
                });
            });
        });

        // Header scroll effect
        window.addEventListener('scroll', function() {
            const header = document.querySelector('header');
            if (window.scrollY > 100) {
                header.style.background = 'rgba(255, 255, 255, 0.98)';
                header.style.boxShadow = '0 4px 20px rgba(0, 0, 0, 0.1)';
            } else {
                header.style.background = 'rgba(255, 255, 255, 0.95)';
                header.style.boxShadow = 'none';
            }
        });

        // Intersection Observer for animations
        const observerOptions = {
            threshold: 0.1,
            rootMargin: '0px 0px -50px 0px'
        };

        const observer = new IntersectionObserver(function(entries) {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.style.opacity = '1';
                    entry.target.style.transform = 'translateY(0)';
                }
            });
        }, observerOptions);

        // Observe all cards for animation
        document.querySelectorAll('.job-card, .category-card').forEach(card => {
            card.style.opacity = '0';
            card.style.transform = 'translateY(30px)';
            card.style.transition = 'all 0.6s ease-out';
            observer.observe(card);
        });
    </script>
</body>
</html>