<?php
session_start();
require_once 'db.php';

// Get filter parameters
$keyword = isset($_GET['keyword']) ? sanitize($conn, $_GET['keyword']) : '';
$location = isset($_GET['location']) ? sanitize($conn, $_GET['location']) : '';
$category = isset($_GET['category']) ? (int)$_GET['category'] : 0;
$jobType = isset($_GET['job_type']) ? sanitize($conn, $_GET['job_type']) : '';
$experience = isset($_GET['experience']) ? sanitize($conn, $_GET['experience']) : '';
$salaryMin = isset($_GET['salary_min']) ? (int)$_GET['salary_min'] : 0;
$salaryMax = isset($_GET['salary_max']) ? (int)$_GET['salary_max'] : 0;

// Build query
$query = "SELECT j.*, c.category_name, u.username, ep.company_name 
          FROM jobs j 
          LEFT JOIN job_categories c ON j.category_id = c.category_id 
          LEFT JOIN users u ON j.employer_id = u.user_id 
          LEFT JOIN employer_profiles ep ON u.user_id = ep.user_id 
          WHERE j.is_active = 1";

// Add filters
if(!empty($keyword)) {
    $query .= " AND (j.title LIKE '%$keyword%' OR j.description LIKE '%$keyword%' OR ep.company_name LIKE '%$keyword%')";
}

if(!empty($location)) {
    $query .= " AND j.location LIKE '%$location%'";
}

if($category > 0) {
    $query .= " AND j.category_id = $category";
}

if(!empty($jobType)) {
    $query .= " AND j.job_type = '$jobType'";
}

if(!empty($experience)) {
    $query .= " AND j.experience_required LIKE '%$experience%'";
}

if($salaryMin > 0) {
    $query .= " AND j.salary_min >= $salaryMin";
}

if($salaryMax > 0) {
    $query .= " AND j.salary_max <= $salaryMax";
}

// Add sorting
$query .= " ORDER BY j.is_featured DESC, j.posted_at DESC";

// Execute query
$result = $conn->query($query);

// Get all categories for filter
$categoriesQuery = "SELECT * FROM job_categories ORDER BY category_name";
$categories = $conn->query($categoriesQuery);

// Get all locations for filter
$locationsQuery = "SELECT DISTINCT location FROM jobs WHERE location IS NOT NULL AND location != '' ORDER BY location";
$locations = $conn->query($locationsQuery);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Browse Jobs - JobPortal Pro</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary-color: #2563eb;
            --primary-dark: #1d4ed8;
            --secondary-color: #f59e0b;
            --accent-color: #10b981;
            --error-color: #ef4444;
            --warning-color: #f59e0b;
            --success-color: #10b981;
            --text-dark: #1f2937;
            --text-light: #6b7280;
            --text-muted: #9ca3af;
            --bg-white: #ffffff;
            --bg-light: #f8fafc;
            --bg-lighter: #f1f5f9;
            --border-color: #e5e7eb;
            --border-light: #f3f4f6;
            --shadow-sm: 0 1px 2px 0 rgb(0 0 0 / 0.05);
            --shadow-md: 0 4px 6px -1px rgb(0 0 0 / 0.1), 0 2px 4px -2px rgb(0 0 0 / 0.1);
            --shadow-lg: 0 10px 15px -3px rgb(0 0 0 / 0.1), 0 4px 6px -4px rgb(0 0 0 / 0.1);
            --shadow-xl: 0 20px 25px -5px rgb(0 0 0 / 0.1), 0 8px 10px -6px rgb(0 0 0 / 0.1);
            --gradient-primary: linear-gradient(135deg, #2563eb 0%, #1d4ed8 100%);
            --gradient-secondary: linear-gradient(135deg, #f59e0b 0%, #d97706 100%);
            --gradient-success: linear-gradient(135deg, #10b981 0%, #059669 100%);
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
            font-size: 14px;
        }
        
        .container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 0 1rem;
        }
        
        /* Header */
        .header {
            background: var(--bg-white);
            box-shadow: var(--shadow-sm);
            position: sticky;
            top: 0;
            z-index: 1000;
            border-bottom: 1px solid var(--border-color);
        }
        
        .header-content {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 1rem 0;
        }
        
        .logo {
            font-size: 1.5rem;
            font-weight: 800;
            color: var(--primary-color);
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .logo i {
            color: var(--secondary-color);
        }
        
        .nav-list {
            display: flex;
            list-style: none;
            gap: 2rem;
            align-items: center;
        }
        
        .nav-list a {
            text-decoration: none;
            color: var(--text-dark);
            font-weight: 500;
            transition: color 0.2s ease;
            position: relative;
        }
        
        .nav-list a:hover {
            color: var(--primary-color);
        }
        
        .nav-list a::after {
            content: '';
            position: absolute;
            bottom: -0.5rem;
            left: 0;
            width: 0;
            height: 2px;
            background: var(--gradient-primary);
            transition: width 0.3s ease;
        }
        
        .nav-list a:hover::after {
            width: 100%;
        }
        
        .header-actions {
            display: flex;
            gap: 1rem;
            align-items: center;
        }
        
        /* Buttons */
        .btn {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.75rem 1.5rem;
            border: none;
            border-radius: 0.75rem;
            font-weight: 600;
            font-size: 0.875rem;
            text-decoration: none;
            cursor: pointer;
            transition: all 0.2s ease;
            white-space: nowrap;
        }
        
        .btn-primary {
            background: var(--gradient-primary);
            color: white;
        }
        
        .btn-primary:hover {
            transform: translateY(-1px);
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
        }
        
        .btn-secondary {
            background: var(--gradient-secondary);
            color: white;
        }
        
        .btn-success {
            background: var(--gradient-success);
            color: white;
        }
        
        .btn-sm {
            padding: 0.5rem 1rem;
            font-size: 0.8rem;
        }
        
        /* Hero Section */
        .hero-section {
            background: var(--gradient-primary);
            color: white;
            padding: 4rem 0;
            text-align: center;
            position: relative;
            overflow: hidden;
        }
        
        .hero-section::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1000 100" fill="rgba(255,255,255,0.1)"><polygon points="0,100 1000,0 1000,100"/></svg>');
            background-size: cover;
        }
        
        .hero-content {
            position: relative;
            z-index: 1;
        }
        
        .hero-title {
            font-size: 3rem;
            font-weight: 900;
            margin-bottom: 1rem;
            line-height: 1.2;
        }
        
        .hero-subtitle {
            font-size: 1.25rem;
            opacity: 0.9;
            max-width: 600px;
            margin: 0 auto 2rem;
        }
        
        /* Search Bar */
        .search-section {
            background: var(--bg-white);
            padding: 2rem 0;
            box-shadow: var(--shadow-md);
            position: relative;
            z-index: 10;
        }
        
        .search-container {
            max-width: 800px;
            margin: 0 auto;
        }
        
        .search-form {
            display: grid;
            grid-template-columns: 2fr 1fr 1fr auto;
            gap: 1rem;
            align-items: end;
        }
        
        .search-input {
            padding: 1rem 1.5rem;
            border: 2px solid var(--border-color);
            border-radius: 0.75rem;
            font-size: 1rem;
            transition: all 0.2s ease;
            background: var(--bg-white);
        }
        
        .search-input:focus {
            outline: none;
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.1);
        }
        
        .search-btn {
            background: var(--gradient-primary);
            color: white;
            border: none;
            padding: 1rem 2rem;
            border-radius: 0.75rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s ease;
        }
        
        .search-btn:hover {
            transform: translateY(-1px);
            box-shadow: var(--shadow-lg);
        }
        
        /* Main Content */
        .main-content {
            padding: 3rem 0;
        }
        
        .content-grid {
            display: grid;
            grid-template-columns: 320px 1fr;
            gap: 2rem;
            align-items: start;
        }
        
        /* Filters */
        .filters-sidebar {
            position: sticky;
            top: 120px;
        }
        
        .filter-card {
            background: var(--bg-white);
            border-radius: 1rem;
            padding: 1.5rem;
            box-shadow: var(--shadow-md);
            margin-bottom: 1.5rem;
            border: 1px solid var(--border-color);
        }
        
        .filter-title {
            font-size: 1.1rem;
            font-weight: 700;
            color: var(--text-dark);
            margin-bottom: 1rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .filter-title i {
            color: var(--primary-color);
        }
        
        .filter-group {
            margin-bottom: 1rem;
        }
        
        .filter-group:last-child {
            margin-bottom: 0;
        }
        
        .filter-label {
            display: block;
            font-weight: 600;
            color: var(--text-dark);
            margin-bottom: 0.5rem;
            font-size: 0.875rem;
        }
        
        .filter-input {
            width: 100%;
            padding: 0.75rem 1rem;
            border: 1px solid var(--border-color);
            border-radius: 0.5rem;
            font-size: 0.875rem;
            transition: all 0.2s ease;
            background: var(--bg-white);
        }
        
        .filter-input:focus {
            outline: none;
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.1);
        }
        
        .filter-options {
            display: flex;
            flex-direction: column;
            gap: 0.5rem;
        }
        
        .filter-option {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            cursor: pointer;
            padding: 0.5rem;
            border-radius: 0.5rem;
            transition: background 0.2s ease;
        }
        
        .filter-option:hover {
            background: var(--bg-lighter);
        }
        
        .filter-option input[type="radio"] {
            accent-color: var(--primary-color);
        }
        
        .filter-actions {
            display: flex;
            gap: 0.75rem;
            margin-top: 1rem;
        }
        
        .filter-actions .btn {
            flex: 1;
        }
        
        /* Jobs List */
        .jobs-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
            padding: 1.5rem;
            background: var(--bg-white);
            border-radius: 1rem;
            box-shadow: var(--shadow-md);
            border: 1px solid var(--border-color);
        }
        
        .jobs-count {
            font-size: 1.1rem;
            font-weight: 700;
            color: var(--text-dark);
        }
        
        .jobs-count span {
            color: var(--primary-color);
        }
        
        .sort-select {
            padding: 0.75rem 1rem;
            border: 1px solid var(--border-color);
            border-radius: 0.5rem;
            background: var(--bg-white);
            font-size: 0.875rem;
            cursor: pointer;
        }
        
        /* Job Cards */
        .job-card {
            background: var(--bg-white);
            border-radius: 1rem;
            padding: 1.5rem;
            margin-bottom: 1.5rem;
            box-shadow: var(--shadow-md);
            border: 1px solid var(--border-color);
            transition: all 0.3s ease;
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
            background: var(--gradient-primary);
            opacity: 0;
            transition: opacity 0.3s ease;
        }
        
        .job-card:hover {
            transform: translateY(-4px);
            box-shadow: var(--shadow-xl);
        }
        
        .job-card:hover::before {
            opacity: 1;
        }
        
        .job-card.featured::before {
            background: var(--gradient-secondary);
            opacity: 1;
        }
        
        .job-header {
            display: flex;
            gap: 1rem;
            margin-bottom: 1rem;
        }
        
        .job-logo {
            width: 60px;
            height: 60px;
            background: var(--gradient-primary);
            border-radius: 0.75rem;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 700;
            font-size: 1.25rem;
            flex-shrink: 0;
        }
        
        .job-info {
            flex: 1;
        }
        
        .job-title {
            font-size: 1.25rem;
            font-weight: 700;
            color: var(--text-dark);
            margin-bottom: 0.25rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .featured-badge {
            background: var(--gradient-secondary);
            color: white;
            padding: 0.25rem 0.75rem;
            border-radius: 1rem;
            font-size: 0.75rem;
            font-weight: 600;
        }
        
        .company-name {
            color: var(--text-light);
            font-weight: 500;
            margin-bottom: 0.5rem;
        }
        
        .job-tags {
            display: flex;
            flex-wrap: wrap;
            gap: 0.5rem;
            margin-bottom: 1rem;
        }
        
        .job-tag {
            background: var(--bg-lighter);
            color: var(--text-dark);
            padding: 0.25rem 0.75rem;
            border-radius: 1rem;
            font-size: 0.75rem;
            font-weight: 500;
        }
        
        .job-details {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
            margin-bottom: 1rem;
        }
        
        .job-detail {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            color: var(--text-light);
            font-size: 0.875rem;
        }
        
        .job-detail i {
            color: var(--primary-color);
            width: 16px;
        }
        
        .job-description {
            color: var(--text-light);
            line-height: 1.6;
            margin-bottom: 1rem;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }
        
        .job-footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding-top: 1rem;
            border-top: 1px solid var(--border-light);
        }
        
        .job-meta {
            display: flex;
            align-items: center;
            gap: 1rem;
            color: var(--text-muted);
            font-size: 0.8rem;
        }
        
        .job-salary {
            font-weight: 700;
            color: var(--success-color);
        }
        
        .job-actions {
            display: flex;
            gap: 0.75rem;
        }
        
        /* Pagination */
        .pagination {
            display: flex;
            justify-content: center;
            gap: 0.5rem;
            margin-top: 3rem;
        }
        
        .pagination-item {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 40px;
            height: 40px;
            border: 1px solid var(--border-color);
            border-radius: 0.5rem;
            text-decoration: none;
            color: var(--text-dark);
            font-weight: 600;
            transition: all 0.2s ease;
        }
        
        .pagination-item:hover {
            background: var(--bg-lighter);
            border-color: var(--primary-color);
        }
        
        .pagination-item.active {
            background: var(--gradient-primary);
            color: white;
            border-color: var(--primary-color);
        }
        
        /* No Results */
        .no-results {
            background: var(--bg-white);
            border-radius: 1rem;
            padding: 3rem;
            text-align: center;
            box-shadow: var(--shadow-md);
            border: 1px solid var(--border-color);
        }
        
        .no-results i {
            font-size: 4rem;
            color: var(--text-muted);
            margin-bottom: 1rem;
        }
        
        .no-results h3 {
            font-size: 1.5rem;
            font-weight: 700;
            color: var(--text-dark);
            margin-bottom: 0.5rem;
        }
        
        .no-results p {
            color: var(--text-light);
            margin-bottom: 2rem;
        }
        
        /* Responsive */
        @media (max-width: 1024px) {
            .content-grid {
                grid-template-columns: 1fr;
            }
            
            .filters-sidebar {
                position: static;
                order: 2;
            }
            
            .jobs-list {
                order: 1;
            }
        }
        
        @media (max-width: 768px) {
            .hero-title {
                font-size: 2rem;
            }
            
            .search-form {
                grid-template-columns: 1fr;
            }
            
            .header-content {
                flex-direction: column;
                gap: 1rem;
            }
            
            .nav-list {
                gap: 1rem;
            }
            
            .job-header {
                flex-direction: column;
                text-align: center;
            }
            
            .job-footer {
                flex-direction: column;
                gap: 1rem;
                align-items: stretch;
            }
            
            .job-actions {
                justify-content: center;
            }
        }
        
        @media (max-width: 480px) {
            .container {
                padding: 0 0.5rem;
            }
            
            .job-card {
                padding: 1rem;
            }
            
            .job-details {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <!-- Header -->
    <header class="header">
        <div class="container">
            <div class="header-content">
                <div class="logo">
                    <i class="fas fa-briefcase"></i>
                    JobPortal<span style="color: var(--secondary-color);">Pro</span>
                </div>
                <nav>
                    <ul class="nav-list">
                        <li><a href="index.php">Home</a></li>
                        <li><a href="jobs.php">Browse Jobs</a></li>
                        <li><a href="employers.php">Employers</a></li>
                        <li><a href="about.php">About Us</a></li>
                        <li><a href="contact.php">Contact</a></li>
                    </ul>
                </nav>
                <div class="header-actions">
                    <?php if(isset($_SESSION['user_id'])): ?>
                        <?php if($_SESSION['user_type'] == 'employer'): ?>
                            <a href="employer-dashboard.php" class="btn btn-outline">Dashboard</a>
                            <a href="post-job.php" class="btn btn-primary">Post a Job</a>
                        <?php else: ?>
                            <a href="job-seeker-dashboard.php" class="btn btn-outline">Dashboard</a>
                            <a href="jobs.php" class="btn btn-primary">Find Jobs</a>
                        <?php endif; ?>
                    <?php else: ?>
                        <a href="login.php" class="btn btn-outline">Login</a>
                        <a href="register.php" class="btn btn-primary">Register</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </header>

    <!-- Hero Section -->
    <section class="hero-section">
        <div class="container">
            <div class="hero-content">
                <h1 class="hero-title">Find Your Dream Job</h1>
                <p class="hero-subtitle">Discover thousands of job opportunities with all the information you need. Its your future.</p>
            </div>
        </div>
    </section>

    <!-- Search Section -->
    <section class="search-section">
        <div class="container">
            <div class="search-container">
                <form class="search-form" action="jobs.php" method="GET">
                    <div>
                        <input type="text" name="keyword" placeholder="Job title, keywords, or company" value="<?php echo $keyword; ?>" class="search-input">
                    </div>
                    <div>
                        <select name="location" class="search-input">
                            <option value="">All Locations</option>
                            <?php 
                            $locations->data_seek(0);
                            if($locations && $locations->num_rows > 0): ?>
                                <?php while($loc = $locations->fetch_assoc()): ?>
                                    <option value="<?php echo $loc['location']; ?>" <?php echo ($location == $loc['location']) ? 'selected' : ''; ?>><?php echo $loc['location']; ?></option>
                                <?php endwhile; ?>
                            <?php endif; ?>
                        </select>
                    </div>
                    <div>
                        <select name="category" class="search-input">
                            <option value="">All Categories</option>
                            <?php 
                            $categories->data_seek(0);
                            if($categories && $categories->num_rows > 0): ?>
                                <?php while($cat = $categories->fetch_assoc()): ?>
                                    <option value="<?php echo $cat['category_id']; ?>" <?php echo ($category == $cat['category_id']) ? 'selected' : ''; ?>><?php echo $cat['category_name']; ?></option>
                                <?php endwhile; ?>
                            <?php endif; ?>
                        </select>
                    </div>
                    <button type="submit" class="search-btn">
                        <i class="fas fa-search"></i> Search
                    </button>
                </form>
            </div>
        </div>
    </section>

    <!-- Main Content -->
    <section class="main-content">
        <div class="container">
            <div class="content-grid">
                <!-- Filters Sidebar -->
                <div class="filters-sidebar">
                    <form action="jobs.php" method="GET">
                        <div class="filter-card">
                            <h3 class="filter-title">
                                <i class="fas fa-filter"></i>
                                Search Filters
                            </h3>
                            <div class="filter-group">
                                <label class="filter-label">Keywords</label>
                                <input type="text" name="keyword" placeholder="Job title, skills, or company" value="<?php echo $keyword; ?>" class="filter-input">
                            </div>
                            <div class="filter-group">
                                <label class="filter-label">Location</label>
                                <select name="location" class="filter-input">
                                    <option value="">All Locations</option>
                                    <?php 
                                    $locations->data_seek(0);
                                    if($locations && $locations->num_rows > 0): ?>
                                        <?php while($loc = $locations->fetch_assoc()): ?>
                                            <option value="<?php echo $loc['location']; ?>" <?php echo ($location == $loc['location']) ? 'selected' : ''; ?>><?php echo $loc['location']; ?></option>
                                        <?php endwhile; ?>
                                    <?php endif; ?>
                                </select>
                            </div>
                            <div class="filter-group">
                                <label class="filter-label">Category</label>
                                <select name="category" class="filter-input">
                                    <option value="">All Categories</option>
                                    <?php 
                                    $categories->data_seek(0);
                                    if($categories && $categories->num_rows > 0): ?>
                                        <?php while($cat = $categories->fetch_assoc()): ?>
                                            <option value="<?php echo $cat['category_id']; ?>" <?php echo ($category == $cat['category_id']) ? 'selected' : ''; ?>><?php echo $cat['category_name']; ?></option>
                                        <?php endwhile; ?>
                                    <?php endif; ?>
                                </select>
                            </div>
                            <div class="filter-actions">
                                <button type="submit" class="btn btn-primary">Apply Filters</button>
                                <a href="jobs.php" class="btn btn-outline">Reset</a>
                            </div>
                        </div>
                        
                        <div class="filter-card">
                            <h3 class="filter-title">
                                <i class="fas fa-briefcase"></i>
                                Job Type
                            </h3>
                            <div class="filter-options">
                                <label class="filter-option">
                                    <input type="radio" name="job_type" value="Full-time" <?php echo ($jobType == 'Full-time') ? 'checked' : ''; ?>>
                                    <span>Full-time</span>
                                </label>
                                <label class="filter-option">
                                    <input type="radio" name="job_type" value="Part-time" <?php echo ($jobType == 'Part-time') ? 'checked' : ''; ?>>
                                    <span>Part-time</span>
                                </label>
                                <label class="filter-option">
                                    <input type="radio" name="job_type" value="Contract" <?php echo ($jobType == 'Contract') ? 'checked' : ''; ?>>
                                    <span>Contract</span>
                                </label>
                                <label class="filter-option">
                                    <input type="radio" name="job_type" value="Remote" <?php echo ($jobType == 'Remote') ? 'checked' : ''; ?>>
                                    <span>Remote</span>
                                </label>
                                <label class="filter-option">
                                    <input type="radio" name="job_type" value="Internship" <?php echo ($jobType == 'Internship') ? 'checked' : ''; ?>>
                                    <span>Internship</span>
                                </label>
                                <label class="filter-option">
                                    <input type="radio" name="job_type" value="" <?php echo (empty($jobType)) ? 'checked' : ''; ?>>
                                    <span>All Types</span>
                                </label>
                            </div>
                        </div>
                        
                        <div class="filter-card">
                            <h3 class="filter-title">
                                <i class="fas fa-chart-line"></i>
                                Experience Level
                            </h3>
                            <div class="filter-options">
                                <label class="filter-option">
                                    <input type="radio" name="experience" value="Entry Level" <?php echo ($experience == 'Entry Level') ? 'checked' : ''; ?>>
                                    <span>Entry Level</span>
                                </label>
                                <label class="filter-option">
                                    <input type="radio" name="experience" value="Mid Level" <?php echo ($experience == 'Mid Level') ? 'checked' : ''; ?>>
                                    <span>Mid Level</span>
                                </label>
                                <label class="filter-option">
                                    <input type="radio" name="experience" value="Senior Level" <?php echo ($experience == 'Senior Level') ? 'checked' : ''; ?>>
                                    <span>Senior Level</span>
                                </label>
                                <label class="filter-option">
                                    <input type="radio" name="experience" value="" <?php echo (empty($experience)) ? 'checked' : ''; ?>>
                                    <span>All Levels</span>
                                </label>
                            </div>
                        </div>
                        
                        <div class="filter-card">
                            <h3 class="filter-title">
                                <i class="fas fa-dollar-sign"></i>
                                Salary Range
                            </h3>
                            <div class="filter-group">
                                <label class="filter-label">Minimum Salary ($)</label>
                                <input type="number" name="salary_min" placeholder="Min" value="<?php echo $salaryMin > 0 ? $salaryMin : ''; ?>" class="filter-input">
                            </div>
                            <div class="filter-group">
                                <label class="filter-label">Maximum Salary ($)</label>
                                <input type="number" name="salary_max" placeholder="Max" value="<?php echo $salaryMax > 0 ? $salaryMax : ''; ?>" class="filter-input">
                            </div>
                        </div>
                    </form>
                </div>
                
                <!-- Jobs List -->
                <div class="jobs-list">
                    <div class="jobs-header">
                        <div class="jobs-count">
                            <span><?php echo $result ? $result->num_rows : 0; ?></span> Jobs Found
                        </div>
                        <select class="sort-select" onchange="sortJobs(this.value)">
                            <option value="newest">Newest First</option>
                            <option value="oldest">Oldest First</option>
                            <option value="salary-high">Highest Salary</option>
                            <option value="salary-low">Lowest Salary</option>
                        </select>
                    </div>
                    
                    <?php if($result && $result->num_rows > 0): ?>
                        <?php while($job = $result->fetch_assoc()): ?>
                            <div class="job-card <?php echo $job['is_featured'] ? 'featured' : ''; ?>">
                                <div class="job-header">
                                    <div class="job-logo">
                                        <?php echo substr($job['company_name'] ?? 'JOB', 0, 1); ?>
                                    </div>
                                    <div class="job-info">
                                        <h3 class="job-title">
                                            <?php echo $job['title']; ?>
                                            <?php if($job['is_featured']): ?>
                                                <span class="featured-badge">Featured</span>
                                            <?php endif; ?>
                                        </h3>
                                        <p class="company-name"><?php echo $job['company_name'] ?? 'Company Name'; ?></p>
                                        
                                        <div class="job-tags">
                                            <span class="job-tag"><?php echo $job['category_name'] ?? 'General'; ?></span>
                                            <span class="job-tag"><?php echo $job['job_type']; ?></span>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="job-details">
                                    <div class="job-detail">
                                        <i class="fas fa-map-marker-alt"></i>
                                        <?php echo $job['location'] ?? 'Location not specified'; ?>
                                    </div>
                                    <div class="job-detail">
                                        <i class="fas fa-clock"></i>
                                        <?php echo $job['experience_required'] ?? 'Experience not specified'; ?>
                                    </div>
                                    <div class="job-detail">
                                        <i class="fas fa-dollar-sign"></i>
                                        <?php 
                                        if($job['salary_min'] && $job['salary_max']) {
                                            echo '$' . number_format($job['salary_min']) . ' - $' . number_format($job['salary_max']);
                                        } elseif($job['salary_min']) {
                                            echo 'From $' . number_format($job['salary_min']);
                                        } elseif($job['salary_max']) {
                                            echo 'Up to $' . number_format($job['salary_max']);
                                        } else {
                                            echo 'Salary not specified';
                                        }
                                        ?>
                                    </div>
                                </div>
                                
                                <p class="job-description">
                                    <?php echo substr(strip_tags($job['description']), 0, 200) . '...'; ?>
                                </p>
                                
                                <div class="job-footer">
                                    <div class="job-meta">
                                        <span class="job-salary">
                                            <?php 
                                            if($job['salary_min'] && $job['salary_max']) {
                                                echo '$' . number_format($job['salary_min']) . ' - $' . number_format($job['salary_max']);
                                            } elseif($job['salary_min']) {
                                                echo 'From $' . number_format($job['salary_min']);
                                            } elseif($job['salary_max']) {
                                                echo 'Up to $' . number_format($job['salary_max']);
                                            } else {
                                                echo 'Salary not specified';
                                            }
                                            ?>
                                        </span>
                                        <span>Posted <?php echo formatDate($job['posted_at']); ?></span>
                                    </div>
                                    <div class="job-actions">
                                        <a href="job-details.php?id=<?php echo $job['job_id']; ?>" class="btn btn-primary btn-sm">
                                            <i class="fas fa-eye"></i> View Details
                                        </a>
                                        <a href="save-job.php?id=<?php echo $job['job_id']; ?>" class="btn btn-outline btn-sm">
                                            <i class="fas fa-heart"></i> Save
                                        </a>
                                    </div>
                                </div>
                            </div>
                        <?php endwhile; ?>
                        
                        <!-- Pagination -->
                        <div class="pagination">
                            <a href="#" class="pagination-item">1</a>
                            <a href="#" class="pagination-item active">2</a>
                            <a href="#" class="pagination-item">3</a>
                            <a href="#" class="pagination-item">4</a>
                            <a href="#" class="pagination-item">5</a>
                            <a href="#" class="pagination-item">
                                <i class="fas fa-chevron-right"></i>
                            </a>
                        </div>
                    <?php else: ?>
                        <div class="no-results">
                            <i class="fas fa-search"></i>
                            <h3>No Jobs Found</h3>
                            <p>We couldn't find any jobs matching your search criteria. Try adjusting your filters or search terms.</p>
                            <a href="jobs.php" class="btn btn-primary">Clear Filters</a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </section>

    <script>
        function sortJobs(sortBy) {
            let currentUrl = new URL(window.location.href);
            currentUrl.searchParams.set('sort', sortBy);
            window.location.href = currentUrl.toString();
        }
    </script>
</body>
</html>