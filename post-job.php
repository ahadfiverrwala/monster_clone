<?php
session_start();
require_once 'db.php';

// Check if user is logged in and is an employer
if(!isset($_SESSION['user_id']) || !isEmployer()) {
    jsRedirect('login.php');
    exit;
}

$userId = (int)$_SESSION['user_id'];
$error = '';
$success = '';

// Get employer profile
$profileQuery = "SELECT * FROM employer_profiles WHERE user_id = $userId";
$profileResult = $conn->query($profileQuery);
$profile = $profileResult->fetch_assoc();

// Get job categories
$categoriesQuery = "SELECT * FROM job_categories ORDER BY category_name";
$categories = $conn->query($categoriesQuery);

// Handle form submission
if($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Get form data
    $title = sanitize($conn, $_POST['title']);
    $categoryId = (int)$_POST['category_id'];
    $jobType = sanitize($conn, $_POST['job_type']);
    $location = sanitize($conn, $_POST['location']);
    $description = sanitize($conn, $_POST['description']);
    $responsibilities = sanitize($conn, $_POST['responsibilities']);
    $requirements = sanitize($conn, $_POST['requirements']);
    $salaryMin = !empty($_POST['salary_min']) ? (float)$_POST['salary_min'] : null;
    $salaryMax = !empty($_POST['salary_max']) ? (float)$_POST['salary_max'] : null;
    $experience = sanitize($conn, $_POST['experience']);
    $education = sanitize($conn, $_POST['education']);
    $isFeatured = isset($_POST['is_featured']) ? 1 : 0;
    $expiresAt = !empty($_POST['expires_at']) ? date('Y-m-d H:i:s', strtotime($_POST['expires_at'])) : null;
    
    // Validate input
    if(empty($title) || empty($description) || empty($jobType)) {
        $error = "Title, description, and job type are required";
    } else {
        // Insert job
        $insertQuery = "INSERT INTO jobs (employer_id, title, description, responsibilities, requirements, category_id, job_type, location, salary_min, salary_max, experience_required, education_required, is_featured, is_active, posted_at, expires_at) 
                        VALUES ($userId, '$title', '$description', '$responsibilities', '$requirements', " . ($categoryId ? $categoryId : "NULL") . ", '$jobType', '$location', " . ($salaryMin ? $salaryMin : "NULL") . ", " . ($salaryMax ? $salaryMax : "NULL") . ", '$experience', '$education', $isFeatured, 1, NOW(), " . ($expiresAt ? "'$expiresAt'" : "NULL") . ")";
        
        if($conn->query($insertQuery)) {
            $jobId = $conn->insert_id;
            $success = "Job posted successfully!";
            
            // Redirect to job details page after 2 seconds
            echo "<script>
                setTimeout(function() {
                    window.location.href = 'job-details.php?id=$jobId';
                }, 2000);
            </script>";
        } else {
            $error = "Failed to post job: " . $conn->error;
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Post a Job - JobPortal</title>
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
            padding: 40px 0;
            text-align: center;
        }
        
        .page-header h1 {
            font-size: 2.2rem;
            margin-bottom: 10px;
        }
        
        .page-header p {
            font-size: 1.1rem;
            max-width: 700px;
            margin: 0 auto;
        }
        
        /* Post Job Section */
        .post-job-section {
            padding: 50px 0;
        }
        
        .post-job-container {
            max-width: 800px;
            margin: 0 auto;
            background-color: white;
            border-radius: 8px;
            box-shadow: 0 3px 15px rgba(0, 0, 0, 0.1);
            padding: 30px;
        }
        
        .form-header {
            margin-bottom: 25px;
            text-align: center;
        }
        
        .form-header h2 {
            font-size: 1.8rem;
            color: #333;
            margin-bottom: 10px;
        }
        
        .form-header p {
            color: #666;
        }
        
        .form-section {
            margin-bottom: 30px;
        }
        
        .form-section-title {
            font-size: 1.3rem;
            margin-bottom: 15px;
            color: #333;
            border-bottom: 1px solid #eee;
            padding-bottom: 10px;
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
        
        .form-group input[type="text"],
        .form-group input[type="number"],
        .form-group input[type="date"],
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 12px 15px;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 1rem;
            transition: border-color 0.3s;
        }
        
        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            border-color: #2557a7;
            outline: none;
        }
        
        .form-group textarea {
            min-height: 150px;
            resize: vertical;
        }
        
        .form-group .hint {
            font-size: 0.85rem;
            color: #666;
            margin-top: 5px;
        }
        
        .form-row {
            display: flex;
            gap: 15px;
        }
        
        .form-row .form-group {
            flex: 1;
        }
        
        .checkbox-group {
            display: flex;
            align-items: center;
            margin-bottom: 10px;
        }
        
        .checkbox-group input[type="checkbox"] {
            margin-right: 10px;
        }
        
        .form-actions {
            display: flex;
            justify-content: space-between;
            margin-top: 30px;
        }
        
        .submit-btn {
            padding: 12px 30px;
            font-size: 1.1rem;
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
        @media (max-width: 768px) {
            .header-container {
                flex-direction: column;
                text-align: center;
            }
            
            nav ul {
                margin: 15px 0;
            }
            
            .form-row {
                flex-direction: column;
                gap: 0;
            }
            
            .form-actions {
                flex-direction: column;
                gap: 15px;
            }
            
            .form-actions button {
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
                <a href="employer-dashboard.php" class="btn btn-outline">Dashboard</a>
                <a href="post-job.php" class="btn">Post a Job</a>
            </div>
        </div>
    </header>

    <!-- Page Header -->
    <section class="page-header">
        <div class="container">
            <h1>Post a Job</h1>
            <p>Find the perfect candidate for your open position</p>
        </div>
    </section>

    <!-- Post Job Section -->
    <section class="post-job-section">
        <div class="container">
            <div class="post-job-container">
                <div class="form-header">
                    <h2>Job Details</h2>
                    <p>Fill in the details below to post your job opening</p>
                </div>
                
                <?php if($error): ?>
                    <div class="error-message"><?php echo $error; ?></div>
                <?php endif; ?>
                
                <?php if($success): ?>
                    <div class="success-message"><?php echo $success; ?></div>
                <?php endif; ?>
                
                <form action="post-job.php" method="POST">
                    <div class="form-section">
                        <h3 class="form-section-title">Basic Information</h3>
                        
                        <div class="form-group">
                            <label for="title">Job Title *</label>
                            <input type="text" id="title" name="title" required>
                            <div class="hint">Be specific with your job title (e.g., "Senior PHP Developer" instead of "Developer")</div>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label for="category_id">Job Category</label>
                                <select id="category_id" name="category_id">
                                    <option value="">Select Category</option>
                                    <?php if($categories && $categories->num_rows > 0): ?>
                                        <?php while($category = $categories->fetch_assoc()): ?>
                                            <option value="<?php echo $category['category_id']; ?>"><?php echo $category['category_name']; ?></option>
                                        <?php endwhile; ?>
                                    <?php endif; ?>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <label for="job_type">Job Type *</label>
                                <select id="job_type" name="job_type" required>
                                    <option value="">Select Job Type</option>
                                    <option value="Full-time">Full-time</option>
                                    <option value="Part-time">Part-time</option>
                                    <option value="Contract">Contract</option>
                                    <option value="Remote">Remote</option>
                                    <option value="Internship">Internship</option>
                                </select>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label for="location">Location</label>
                            <input type="text" id="location" name="location" placeholder="e.g., New York, NY or Remote">
                        </div>
                    </div>
                    
                    <div class="form-section">
                        <h3 class="form-section-title">Job Description</h3>
                        
                        <div class="form-group">
                            <label for="description">Job Description *</label>
                            <textarea id="description" name="description" required></textarea>
                            <div class="hint">Provide a detailed description of the job role and what the position entails</div>
                        </div>
                        
                        <div class="form-group">
                            <label for="responsibilities">Responsibilities</label>
                            <textarea id="responsibilities" name="responsibilities"></textarea>
                            <div class="hint">List the key responsibilities and duties of the role</div>
                        </div>
                        
                        <div class="form-group">
                            <label for="requirements">Requirements</label>
                            <textarea id="requirements" name="requirements"></textarea>
                            <div class="hint">Specify the skills, qualifications, and experience required for the role</div>
                        </div>
                    </div>
                    
                    <div class="form-section">
                        <h3 class="form-section-title">Compensation & Qualifications</h3>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label for="salary_min">Minimum Salary ($)</label>
                                <input type="number" id="salary_min" name="salary_min" min="0" step="1000">
                            </div>
                            
                            <div class="form-group">
                                <label for="salary_max">Maximum Salary ($)</label>
                                <input type="number" id="salary_max" name="salary_max" min="0" step="1000">
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label for="experience">Experience Required</label>
                            <select id="experience" name="experience">
                                <option value="">Select Experience Level</option>
                                <option value="Entry Level">Entry Level (0-2 years)</option>
                                <option value="Mid Level">Mid Level (2-5 years)</option>
                                <option value="Senior Level">Senior Level (5+ years)</option>
                                <option value="Executive">Executive (10+ years)</option>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label for="education">Education Required</label>
                            <input type="text" id="education" name="education" placeholder="e.g., Bachelor's Degree in Computer Science">
                        </div>
                    </div>
                    
                    <div class="form-section">
                        <h3 class="form-section-title">Additional Options</h3>
                        
                        <div class="checkbox-group">
                            <input type="checkbox" id="is_featured" name="is_featured">
                            <label for="is_featured">Feature this job (will appear at the top of search results)</label>
                        </div>
                        
                        <div class="form-group">
                            <label for="expires_at">Expiration Date</label>
                            <input type="date" id="expires_at" name="expires_at" min="<?php echo date('Y-m-d'); ?>">
                            <div class="hint">If left blank, the job will remain active until you manually close it</div>
                        </div>
                    </div>
                    
                    <div class="form-actions">
                        <button type="button" class="btn btn-outline" onclick="window.location.href='employer-dashboard.php'">Cancel</button>
                        <button type="submit" class="btn submit-btn">Post Job</button>
                    </div>
                </form>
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