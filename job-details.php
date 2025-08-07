<?php
session_start();
require_once 'db.php';

// Check if job ID is provided
if(!isset($_GET['id']) || empty($_GET['id'])) {
    jsRedirect('jobs.php');
    exit;
}

$jobId = (int)$_GET['id'];

// Get job details
$query = "SELECT j.*, c.category_name, u.username, u.email as employer_email, ep.company_name, ep.company_description, ep.website, ep.location as company_location 
          FROM jobs j 
          LEFT JOIN job_categories c ON j.category_id = c.category_id 
          LEFT JOIN users u ON j.employer_id = u.user_id 
          LEFT JOIN employer_profiles ep ON u.user_id = ep.user_id 
          WHERE j.job_id = $jobId AND j.is_active = 1";
$result = $conn->query($query);

if(!$result || $result->num_rows == 0) {
    jsRedirect('jobs.php');
    exit;
}

$job = $result->fetch_assoc();

// Check if user has already applied
$hasApplied = false;
if(isset($_SESSION['user_id']) && isJobSeeker()) {
    $userId = (int)$_SESSION['user_id'];
    $checkQuery = "SELECT * FROM job_applications WHERE job_id = $jobId AND user_id = $userId";
    $checkResult = $conn->query($checkQuery);
    $hasApplied = ($checkResult && $checkResult->num_rows > 0);
}

// Get similar jobs
$similarJobsQuery = "SELECT j.*, c.category_name, u.username, ep.company_name 
                    FROM jobs j 
                    LEFT JOIN job_categories c ON j.category_id = c.category_id 
                    LEFT JOIN users u ON j.employer_id = u.user_id 
                    LEFT JOIN employer_profiles ep ON u.user_id = ep.user_id 
                    WHERE j.category_id = {$job['category_id']} 
                    AND j.job_id != $jobId 
                    AND j.is_active = 1 
                    ORDER BY j.is_featured DESC, j.posted_at DESC 
                    LIMIT 3";
$similarJobs = $conn->query($similarJobsQuery);

// Handle job application
$applicationMessage = '';
if(isset($_POST['apply']) && isset($_SESSION['user_id']) && isJobSeeker()) {
    $userId = (int)$_SESSION['user_id'];
    $resumeId = isset($_POST['resume_id']) ? (int)$_POST['resume_id'] : null;
    $coverLetter = isset($_POST['cover_letter']) ? sanitize($conn, $_POST['cover_letter']) : '';
    
    // Check if user has already applied
    if($hasApplied) {
        $applicationMessage = showError("You have already applied for this job.");
    } else {
        // Insert application
        $insertQuery = "INSERT INTO job_applications (job_id, user_id, resume_id, cover_letter, status) 
                        VALUES ($jobId, $userId, " . ($resumeId ? $resumeId : "NULL") . ", '$coverLetter', 'Applied')";
        
        if($conn->query($insertQuery)) {
            // Create notification for employer
            $notificationQuery = "INSERT INTO notifications (user_id, notification_type, related_id, message) 
                                 VALUES ({$job['employer_id']}, 'application', $jobId, 'New application received for {$job['title']}')";
            $conn->query($notificationQuery);
            
            $applicationMessage = showSuccess("Your application has been submitted successfully!");
            $hasApplied = true;
        } else {
            $applicationMessage = showError("Failed to submit application. Please try again.");
        }
    }
}

// Get user's resumes if logged in as job seeker
$userResumes = [];
if(isset($_SESSION['user_id']) && isJobSeeker()) {
    $userId = (int)$_SESSION['user_id'];
    $resumesQuery = "SELECT * FROM resumes WHERE user_id = $userId ORDER BY is_primary DESC, uploaded_at DESC";
    $resumesResult = $conn->query($resumesQuery);
    
    if($resumesResult && $resumesResult->num_rows > 0) {
        while($resume = $resumesResult->fetch_assoc()) {
            $userResumes[] = $resume;
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $job['title']; ?> - JobPortal</title>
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
        
        .btn-success {
            background-color: #28a745;
        }
        
        .btn-success:hover {
            background-color: #218838;
        }
        
        .btn-danger {
            background-color: #dc3545;
        }
        
        .btn-danger:hover {
            background-color: #c82333;
        }
        
        .btn-lg {
            padding: 12px 24px;
            font-size: 1.1rem;
        }
        
        .btn-block {
            display: block;
            width: 100%;
            text-align: center;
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
        
        /* Job Details Section */
        .job-details-section {
            padding: 50px 0;
        }
        
        .job-details-container {
            display: flex;
            gap: 30px;
        }
        
        .job-main {
            flex: 2;
        }
        
        .job-sidebar {
            flex: 1;
        }
        
        .job-header {
            background-color: white;
            border-radius: 8px;
            box-shadow: 0 3px 10px rgba(0, 0, 0, 0.1);
            padding: 30px;
            margin-bottom: 30px;
            position: relative;
        }
        
        .job-title-section {
            display: flex;
            align-items: flex-start;
        }
        
        .job-logo {
            width: 80px;
            height: 80px;
            background-color: #f0f0f0;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-right: 20px;
            font-weight: bold;
            color: #2557a7;
            font-size: 1.5rem;
            flex-shrink: 0;
        }
        
        .job-title-info h1 {
            font-size: 1.8rem;
            margin-bottom: 5px;
            color: #333;
        }
        
        .company-name {
            font-size: 1.1rem;
            color: #666;
            margin-bottom: 15px;
        }
        
        .job-tags {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            margin-bottom: 20px;
        }
        
        .job-tag {
            background-color: #e6f0ff;
            color: #2557a7;
            padding: 5px 10px;
            border-radius: 4px;
            font-size: 0.85rem;
        }
        
        .job-meta {
            display: flex;
            flex-wrap: wrap;
            gap: 20px;
            margin-top: 20px;
            padding-top: 20px;
            border-top: 1px solid #eee;
        }
        
        .job-meta-item {
            display: flex;
            align-items: center;
        }
        
        .job-meta-item i {
            margin-right: 8px;
            color: #2557a7;
            font-size: 1.1rem;
        }
        
        .job-meta-label {
            font-weight: 600;
            margin-right: 5px;
        }
        
        .featured-badge {
            position: absolute;
            top: 20px;
            right: 20px;
            background-color: #ff6b6b;
            color: white;
            padding: 5px 10px;
            border-radius: 4px;
            font-size: 0.85rem;
            font-weight: 600;
        }
        
        .job-content {
            background-color: white;
            border-radius: 8px;
            box-shadow: 0 3px 10px rgba(0, 0, 0, 0.1);
            padding: 30px;
            margin-bottom: 30px;
        }
        
        .job-section {
            margin-bottom: 25px;
        }
        
        .job-section:last-child {
            margin-bottom: 0;
        }
        
        .job-section-title {
            font-size: 1.3rem;
            margin-bottom: 15px;
            color: #333;
            border-bottom: 1px solid #eee;
            padding-bottom: 10px;
        }
        
        .job-description {
            color: #555;
        }
        
        .job-description p {
            margin-bottom: 15px;
        }
        
        .job-description ul, .job-description ol {
            margin-left: 20px;
            margin-bottom: 15px;
        }
        
        .job-description li {
            margin-bottom: 8px;
        }
        
        /* Sidebar Styles */
        .sidebar-card {
            background-color: white;
            border-radius: 8px;
            box-shadow: 0 3px 10px rgba(0, 0, 0, 0.1);
            padding: 25px;
            margin-bottom: 30px;
        }
        
        .sidebar-card-title {
            font-size: 1.2rem;
            margin-bottom: 15px;
            color: #333;
            border-bottom: 1px solid #eee;
            padding-bottom: 10px;
        }
        
        .company-info p {
            margin-bottom: 15px;
            color: #555;
        }
        
        .company-details {
            margin-top: 20px;
        }
        
        .company-detail {
            display: flex;
            margin-bottom: 10px;
        }
        
        .company-detail i {
            margin-right: 10px;
            color: #2557a7;
            width: 20px;
        }
        
        .share-buttons {
            display: flex;
            gap: 10px;
            margin-top: 15px;
        }
        
        .share-button {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background-color: #f0f0f0;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #333;
            transition: all 0.3s;
        }
        
        .share-button:hover {
            background-color: #2557a7;
            color: white;
        }
        
        /* Application Form */
        .application-form {
            margin-top: 20px;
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
        
        .form-group select, .form-group textarea {
            width: 100%;
            padding: 12px 15px;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 1rem;
            transition: border-color 0.3s;
        }
        
        .form-group select:focus, .form-group textarea:focus {
            border-color: #2557a7;
            outline: none;
        }
        
        .form-group textarea {
            min-height: 150px;
            resize: vertical;
        }
        
        /* Similar Jobs */
        .similar-jobs-title {
            font-size: 1.5rem;
            margin-bottom: 20px;
            color: #333;
        }
        
        .similar-jobs-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
            gap: 20px;
        }
        
        .similar-job-card {
            background-color: white;
            border-radius: 8px;
            box-shadow: 0 3px 10px rgba(0, 0, 0, 0.1);
            padding: 20px;
            transition: transform 0.3s, box-shadow 0.3s;
        }
        
        .similar-job-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.15);
        }
        
        .similar-job-header {
            display: flex;
            align-items: center;
            margin-bottom: 15px;
        }
        
        .similar-job-logo {
            width: 50px;
            height: 50px;
            background-color: #f0f0f0;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-right: 15px;
            font-weight: bold;
            color: #2557a7;
            font-size: 1.2rem;
        }
        
        .similar-job-title {
            font-size: 1.1rem;
            margin-bottom: 5px;
            color: #333;
        }
        
        .similar-job-company {
            color: #666;
            font-size: 0.9rem;
        }
        
        .similar-job-details {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            margin: 10px 0;
        }
        
        .similar-job-detail {
            display: flex;
            align-items: center;
            color: #666;
            font-size: 0.85rem;
        }
        
        .similar-job-detail i {
            margin-right: 5px;
            color: #2557a7;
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
        @media (max-width: 992px) {
            .job-details-container {
                flex-direction: column;
            }
            
            .job-sidebar {
                order: -1;
            }
        }
        
        @media (max-width: 768px) {
            .header-container {
                flex-direction: column;
                text-align: center;
            }
            
            nav ul {
                margin: 15px 0;
            }
            
            .job-title-section {
                flex-direction: column;
                align-items: center;
                text-align: center;
            }
            
            .job-logo {
                margin-right: 0;
                margin-bottom: 15px;
            }
            
            .job-meta {
                justify-content: center;
            }
            
            .similar-jobs-grid {
                grid-template-columns: 1fr;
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
                        <a href="post-job.php" class="btn">Post a Job</a>
                    <?php else: ?>
                        <a href="job-seeker-dashboard.php" class="btn btn-outline">Dashboard</a>
                        <a href="jobs.php" class="btn">Find Jobs</a>
                    <?php endif; ?>
                <?php else: ?>
                    <a href="login.php" class="btn btn-outline">Login</a>
                    <a href="register.php" class="btn">Register</a>
                <?php endif; ?>
            </div>
        </div>
    </header>

    <!-- Job Details Section -->
    <section class="job-details-section">
        <div class="container">
            <div class="job-details-container">
                <div class="job-main">
                    <!-- Job Header -->
                    <div class="job-header">
                        <div class="job-title-section">
                            <div class="job-logo">
                                <?php echo substr($job['company_name'] ?? 'JOB', 0, 1); ?>
                            </div>
                            <div class="job-title-info">
                                <h1><?php echo $job['title']; ?></h1>
                                <p class="company-name"><?php echo $job['company_name'] ?? 'Company Name'; ?></p>
                                <div class="job-tags">
                                    <span class="job-tag"><?php echo $job['category_name'] ?? 'General'; ?></span>
                                    <span class="job-tag"><?php echo $job['job_type']; ?></span>
                                </div>
                            </div>
                        </div>
                        
                        <?php if($job['is_featured']): ?>
                            <div class="featured-badge">Featured</div>
                        <?php endif; ?>
                        
                        <div class="job-meta">
                            <div class="job-meta-item">
                                <i>📍</i>
                                <span class="job-meta-label">Location:</span>
                                <span><?php echo $job['location'] ?? 'Location not specified'; ?></span>
                            </div>
                            <div class="job-meta-item">
                                <i>💰</i>
                                <span class="job-meta-label">Salary:</span>
                                <span>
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
                            </div>
                            <div class="job-meta-item">
                                <i>🕒</i>
                                <span class="job-meta-label">Experience:</span>
                                <span><?php echo $job['experience_required'] ?? 'Experience not specified'; ?></span>
                            </div>
                            <div class="job-meta-item">
                                <i>📅</i>
                                <span class="job-meta-label">Posted:</span>
                                <span><?php echo formatDate($job['posted_at']); ?></span>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Job Content -->
                    <div class="job-content">
                        <div class="job-section">
                            <h2 class="job-section-title">Job Description</h2>
                            <div class="job-description">
                                <?php echo nl2br($job['description']); ?>
                            </div>
                        </div>
                        
                        <?php if(!empty($job['responsibilities'])): ?>
                        <div class="job-section">
                            <h2 class="job-section-title">Responsibilities</h2>
                            <div class="job-description">
                                <?php echo nl2br($job['responsibilities']); ?>
                            </div>
                        </div>
                        <?php endif; ?>
                        
                        <?php if(!empty($job['requirements'])): ?>
                        <div class="job-section">
                            <h2 class="job-section-title">Requirements</h2>
                            <div class="job-description">
                                <?php echo nl2br($job['requirements']); ?>
                            </div>
                        </div>
                        <?php endif; ?>
                        
                        <?php if(!empty($job['education_required'])): ?>
                        <div class="job-section">
                            <h2 class="job-section-title">Education</h2>
                            <div class="job-description">
                                <p><?php echo $job['education_required']; ?></p>
                            </div>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
                
                <div class="job-sidebar">
                    <!-- Application Card -->
                    <div class="sidebar-card">
                        <?php if(isset($_SESSION['user_id']) && isJobSeeker()): ?>
                            <?php if($hasApplied): ?>
                                <div class="success-message">You have already applied for this job.</div>
                                <a href="job-seeker-dashboard.php?tab=applications" class="btn btn-outline btn-block">View Your Applications</a>
                            <?php else: ?>
                                <h3 class="sidebar-card-title">Apply for this Job</h3>
                                <?php echo $applicationMessage; ?>
                                
                                <?php if(empty($userResumes)): ?>
                                    <p>You need to upload a resume before applying.</p>
                                    <a href="upload-resume.php" class="btn btn-block">Upload Resume</a>
                                <?php else: ?>
                                    <form action="job-details.php?id=<?php echo $jobId; ?>" method="POST" class="application-form">
                                        <div class="form-group">
                                            <label for="resume_id">Select Resume</label>
                                            <select id="resume_id" name="resume_id" required>
                                                <?php foreach($userResumes as $resume): ?>
                                                    <option value="<?php echo $resume['resume_id']; ?>" <?php echo $resume['is_primary'] ? 'selected' : ''; ?>>
                                                        <?php echo $resume['resume_title']; ?> <?php echo $resume['is_primary'] ? '(Primary)' : ''; ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                        <div class="form-group">
                                            <label for="cover_letter">Cover Letter (Optional)</label>
                                            <textarea id="cover_letter" name="cover_letter" placeholder="Explain why you're a good fit for this position..."></textarea>
                                        </div>
                                        <button type="submit" name="apply" class="btn btn-success btn-lg btn-block">Apply Now</button>
                                    </form>
                                <?php endif; ?>
                            <?php endif; ?>
                        <?php elseif(isset($_SESSION['user_id']) && isEmployer()): ?>
                            <p>You are logged in as an employer and cannot apply for jobs.</p>
                            <a href="employer-dashboard.php" class="btn btn-outline btn-block">Go to Dashboard</a>
                        <?php else: ?>
                            <h3 class="sidebar-card-title">Apply for this Job</h3>
                            <p>You need to login as a job seeker to apply for this job.</p>
                            <a href="login.php" class="btn btn-block">Login to Apply</a>
                            <p style="text-align: center; margin-top: 10px;">Don't have an account? <a href="register.php?type=job_seeker">Register</a></p>
                        <?php endif; ?>
                    </div>
                    
                    <!-- Company Info Card -->
                    <div class="sidebar-card">
                        <h3 class="sidebar-card-title">Company Information</h3>
                        <div class="company-info">
                            <p><strong><?php echo $job['company_name'] ?? 'Company Name'; ?></strong></p>
                            <?php if(!empty($job['company_description'])): ?>
                                <p><?php echo substr(strip_tags($job['company_description']), 0, 150) . '...'; ?></p>
                            <?php endif; ?>
                            
                            <div class="company-details">
                                <?php if(!empty($job['company_location'])): ?>
                                <div class="company-detail">
                                    <i>📍</i>
                                    <span><?php echo $job['company_location']; ?></span>
                                </div>
                                <?php endif; ?>
                                
                                <?php if(!empty($job['website'])): ?>
                                <div class="company-detail">
                                    <i>🌐</i>
                                    <a href="<?php echo $job['website']; ?>" target="_blank"><?php echo $job['website']; ?></a>
                                </div>
                                <?php endif; ?>
                                
                                <?php if(!empty($job['employer_email'])): ?>
                                <div class="company-detail">
                                    <i>✉️</i>
                                    <a href="mailto:<?php echo $job['employer_email']; ?>"><?php echo $job['employer_email']; ?></a>
                                </div>
                                <?php endif; ?>
                            </div>
                            
                            <a href="company-profile.php?id=<?php echo $job['employer_id']; ?>" class="btn btn-outline btn-block" style="margin-top: 15px;">View Company Profile</a>
                        </div>
                    </div>
                    
                    <!-- Share Job Card -->
                    <div class="sidebar-card">
                        <h3 class="sidebar-card-title">Share This Job</h3>
                        <p>Help your friends find great career opportunities!</p>
                        <div class="share-buttons">
                            <a href="https://www.facebook.com/sharer/sharer.php?u=<?php echo urlencode('http://' . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI']); ?>" target="_blank" class="share-button">
                                <i>📘</i>
                            </a>
                            <a href="https://twitter.com/intent/tweet?url=<?php echo urlencode('http://' . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI']); ?>&text=<?php echo urlencode('Check out this job: ' . $job['title']); ?>" target="_blank" class="share-button">
                                <i>🐦</i>
                            </a>
                            <a href="https://www.linkedin.com/shareArticle?mini=true&url=<?php echo urlencode('http://' . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI']); ?>&title=<?php echo urlencode($job['title']); ?>" target="_blank" class="share-button">
                                <i>📊</i>
                            </a>
                            <a href="mailto:?subject=<?php echo urlencode('Job Opportunity: ' . $job['title']); ?>&body=<?php echo urlencode('I found this job on JobPortal and thought you might be interested: http://' . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI']); ?>" class="share-button">
                                <i>✉️</i>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Similar Jobs Section -->
            <div class="similar-jobs-section">
                <h2 class="similar-jobs-title">Similar Jobs</h2>
                <div class="similar-jobs-grid">
                    <?php if($similarJobs && $similarJobs->num_rows > 0): ?>
                        <?php while($similarJob = $similarJobs->fetch_assoc()): ?>
                            <div class="similar-job-card">
                                <div class="similar-job-header">
                                    <div class="similar-job-logo">
                                        <?php echo substr($similarJob['company_name'] ?? 'JOB', 0, 1); ?>
                                    </div>
                                    <div>
                                        <h3 class="similar-job-title"><?php echo $similarJob['title']; ?></h3>
                                        <p class="similar-job-company"><?php echo $similarJob['company_name'] ?? 'Company Name'; ?></p>
                                    </div>
                                </div>
                                <div class="similar-job-details">
                                    <div class="similar-job-detail">
                                        <i>📍</i> <?php echo $similarJob['location'] ?? 'Location not specified'; ?>
                                    </div>
                                    <div class="similar-job-detail">
                                        <i>💼</i> <?php echo $similarJob['job_type']; ?>
                                    </div>
                                    <div class="similar-job-detail">
                                        <i>💰</i> 
                                        <?php 
                                        if($similarJob['salary_min'] && $similarJob['salary_max']) {
                                            echo '$' . number_format($similarJob['salary_min']) . ' - $' . number_format($similarJob['salary_max']);
                                        } elseif($similarJob['salary_min']) {
                                            echo 'From $' . number_format($similarJob['salary_min']);
                                        } elseif($similarJob['salary_max']) {
                                            echo 'Up to $' . number_format($similarJob['salary_max']);
                                        } else {
                                            echo 'Salary not specified';
                                        }
                                        ?>
                                    </div>
                                </div>
                                <a href="job-details.php?id=<?php echo $similarJob['job_id']; ?>" class="btn btn-outline btn-block" style="margin-top: 15px;">View Job</a>
                            </div>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <p>No similar jobs found.</p>
                    <?php endif; ?>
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