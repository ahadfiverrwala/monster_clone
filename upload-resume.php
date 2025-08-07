<?php
session_start();
require_once 'db.php';

// Check if user is logged in and is a job seeker
if(!isset($_SESSION['user_id']) || !isJobSeeker()) {
    jsRedirect('login.php');
    exit;
}

$userId = (int)$_SESSION['user_id'];
$error = '';
$success = '';

// Get user's resumes
$resumesQuery = "SELECT * FROM resumes WHERE user_id = $userId ORDER BY is_primary DESC, uploaded_at DESC";
$resumes = $conn->query($resumesQuery);

// Handle resume upload
if(isset($_POST['upload_resume'])) {
    $resumeTitle = sanitize($conn, $_POST['resume_title']);
    $isPrimary = isset($_POST['is_primary']) ? 1 : 0;
    
    // Check if file was uploaded
    if(isset($_FILES['resume_file']) && $_FILES['resume_file']['error'] == 0) {
        $allowedTypes = ['application/pdf', 'application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'];
        $fileType = $_FILES['resume_file']['type'];
        
        if(in_array($fileType, $allowedTypes)) {
            $fileName = time() . '_' . $_FILES['resume_file']['name'];
            $uploadPath = 'resumes/' . $fileName;
            
            // Create directory if it doesn't exist
            if(!file_exists('resumes')) {
                mkdir('resumes', 0777, true);
            }
            
            if(move_uploaded_file($_FILES['resume_file']['tmp_name'], $uploadPath)) {
                // If this is set as primary, update all other resumes to not be primary
                if($isPrimary) {
                    $updateQuery = "UPDATE resumes SET is_primary = 0 WHERE user_id = $userId";
                    $conn->query($updateQuery);
                }
                
                // Insert resume
                $insertQuery = "INSERT INTO resumes (user_id, resume_title, resume_file, is_primary, uploaded_at) 
                               VALUES ($userId, '$resumeTitle', '$fileName', $isPrimary, NOW())";
                
                if($conn->query($insertQuery)) {
                    $success = "Resume uploaded successfully!";
                    
                    // Refresh resumes
                    $resumes = $conn->query($resumesQuery);
                } else {
                    $error = "Failed to upload resume: " . $conn->error;
                }
            } else {
                $error = "Failed to move uploaded file.";
            }
        } else {
            $error = "Invalid file type. Please upload a PDF or Word document.";
        }
    } else {
        $error = "Please select a file to upload.";
    }
}

// Handle setting a resume as primary
if(isset($_GET['set_primary']) && !empty($_GET['set_primary'])) {
    $resumeId = (int)$_GET['set_primary'];
    
    // Verify resume belongs to user
    $checkQuery = "SELECT * FROM resumes WHERE resume_id = $resumeId AND user_id = $userId";
    $checkResult = $conn->query($checkQuery);
    
    if($checkResult && $checkResult->num_rows > 0) {
        // Update all resumes to not be primary
        $updateAllQuery = "UPDATE resumes SET is_primary = 0 WHERE user_id = $userId";
        $conn->query($updateAllQuery);
        
        // Set selected resume as primary
        $updateQuery = "UPDATE resumes SET is_primary = 1 WHERE resume_id = $resumeId";
        
        if($conn->query($updateQuery)) {
            $success = "Resume set as primary successfully!";
            
            // Refresh resumes
            $resumes = $conn->query($resumesQuery);
        } else {
            $error = "Failed to set resume as primary: " . $conn->error;
        }
    } else {
        $error = "Invalid resume selected.";
    }
}

// Handle resume deletion
if(isset($_GET['delete']) && !empty($_GET['delete'])) {
    $resumeId = (int)$_GET['delete'];
    
    // Verify resume belongs to user
    $checkQuery = "SELECT * FROM resumes WHERE resume_id = $resumeId AND user_id = $userId";
    $checkResult = $conn->query($checkQuery);
    
    if($checkResult && $checkResult->num_rows > 0) {
        $resume = $checkResult->fetch_assoc();
        $resumeFile = 'resumes/' . $resume['resume_file'];
        
        // Delete file if it exists
        if(file_exists($resumeFile)) {
            unlink($resumeFile);
        }
        
        // Delete resume from database
        $deleteQuery = "DELETE FROM resumes WHERE resume_id = $resumeId";
        
        if($conn->query($deleteQuery)) {
            $success = "Resume deleted successfully!";
            
            // If deleted resume was primary, set another resume as primary
            if($resume['is_primary']) {
                $newPrimaryQuery = "UPDATE resumes SET is_primary = 1 WHERE user_id = $userId ORDER BY uploaded_at DESC LIMIT 1";
                $conn->query($newPrimaryQuery);
            }
            
            // Refresh resumes
            $resumes = $conn->query($resumesQuery);
        } else {
            $error = "Failed to delete resume: " . $conn->error;
        }
    } else {
        $error = "Invalid resume selected.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Upload Resume - JobPortal</title>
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
        
        /* Upload Resume Section */
        .upload-resume-section {
            padding: 50px 0;
        }
        
        .upload-resume-container {
            display: flex;
            flex-direction: column;
            gap: 30px;
            max-width: 800px;
            margin: 0 auto;
        }
        
        .upload-form {
            background-color: white;
            border-radius: 8px;
            box-shadow: 0 3px 15px rgba(0, 0, 0, 0.1);
            padding: 30px;
        }
        
        .form-header {
            margin-bottom: 25px;
        }
        
        .form-header h2 {
            font-size: 1.8rem;
            color: #333;
            margin-bottom: 10px;
        }
        
        .form-header p {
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
        
        .form-group input[type="text"],
        .form-group input[type="file"] {
            width: 100%;
            padding: 12px 15px;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 1rem;
            transition: border-color 0.3s;
        }
        
        .form-group input[type="text"]:focus {
            border-color: #2557a7;
            outline: none;
        }
        
        .form-group input[type="file"] {
            padding: 10px;
            background-color: #f9f9f9;
        }
        
        .checkbox-group {
            display: flex;
            align-items: center;
            margin-bottom: 20px;
        }
        
        .checkbox-group input[type="checkbox"] {
            margin-right: 10px;
        }
        
        .file-requirements {
            background-color: #f9f9f9;
            border-radius: 4px;
            padding: 15px;
            margin-bottom: 20px;
        }
        
        .file-requirements h3 {
            font-size: 1rem;
            margin-bottom: 10px;
            color: #333;
        }
        
        .file-requirements ul {
            margin-left: 20px;
            color: #666;
        }
        
        .file-requirements li {
            margin-bottom: 5px;
        }
        
        /* Resume List */
        .resume-list {
            background-color: white;
            border-radius: 8px;
            box-shadow: 0 3px 15px rgba(0, 0, 0, 0.1);
            padding: 30px;
        }
        
        .resume-list-header {
            margin-bottom: 20px;
            border-bottom: 1px solid #eee;
            padding-bottom: 10px;
        }
        
        .resume-list-header h2 {
            font-size: 1.5rem;
            color: #333;
        }
        
        .resume-cards {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
            gap: 20px;
        }
        
        .resume-card {
            background-color: #f9f9f9;
            border-radius: 8px;
            padding: 20px;
            position: relative;
            border: 1px solid #eee;
            transition: transform 0.3s, box-shadow 0.3s;
        }
        
        .resume-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
        }
        
        .resume-card-title {
            font-size: 1.1rem;
            margin-bottom: 10px;
            color: #333;
        }
        
        .resume-card-info {
            color: #666;
            font-size: 0.9rem;
            margin-bottom: 15px;
        }
        
        .resume-card-actions {
            display: flex;
            gap: 10px;
        }
        
        .primary-badge {
            position: absolute;
            top: 10px;
            right: 10px;
            background-color: #2557a7;
            color: white;
            padding: 3px 8px;
            border-radius: 4px;
            font-size: 0.75rem;
        }
        
        .no-resumes {
            text-align: center;
            padding: 20px;
            color: #666;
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
            
            .resume-cards {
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
                <a href="job-seeker-dashboard.php" class="btn btn-outline">Dashboard</a>
                <a href="logout.php" class="btn">Logout</a>
            </div>
        </div>
    </header>

    <!-- Page Header -->
    <section class="page-header">
        <div class="container">
            <h1>Upload Resume</h1>
            <p>Upload your resume to apply for jobs and get noticed by employers</p>
        </div>
    </section>

    <!-- Upload Resume Section -->
    <section class="upload-resume-section">
        <div class="container">
            <div class="upload-resume-container">
                <!-- Upload Form -->
                <div class="upload-form">
                    <div class="form-header">
                        <h2>Upload Your Resume</h2>
                        <p>Upload a PDF or Word document to showcase your skills and experience</p>
                    </div>
                    
                    <?php if($error): ?>
                        <div class="error-message"><?php echo $error; ?></div>
                    <?php endif; ?>
                    
                    <?php if($success): ?>
                        <div class="success-message"><?php echo $success; ?></div>
                    <?php endif; ?>
                    
                    <form action="upload-resume.php" method="POST" enctype="multipart/form-data">
                        <div class="form-group">
                            <label for="resume_title">Resume Title</label>
                            <input type="text" id="resume_title" name="resume_title" placeholder="e.g., Software Developer Resume" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="resume_file">Resume File</label>
                            <input type="file" id="resume_file" name="resume_file" accept=".pdf,.doc,.docx" required>
                        </div>
                        
                        <div class="file-requirements">
                            <h3>File Requirements:</h3>
                            <ul>
                                <li>Accepted formats: PDF, DOC, DOCX</li>
                                <li>Maximum file size: 5MB</li>
                                <li>Make sure your resume is up-to-date and error-free</li>
                            </ul>
                        </div>
                        
                        <div class="checkbox-group">
                            <input type="checkbox" id="is_primary" name="is_primary" <?php echo ($resumes && $resumes->num_rows == 0) ? 'checked' : ''; ?>>
                            <label for="is_primary">Set as primary resume (used for job applications by default)</label>
                        </div>
                        
                        <button type="submit" name="upload_resume" class="btn">Upload Resume</button>
                    </form>
                </div>
                
                <!-- Resume List -->
                <div class="resume-list">
                    <div class="resume-list-header">
                        <h2>My Resumes</h2>
                    </div>
                    
                    <?php if($resumes && $resumes->num_rows > 0): ?>
                        <div class="resume-cards">
                            <?php while($resume = $resumes->fetch_assoc()): ?>
                                <div class="resume-card">
                                    <?php if($resume['is_primary']): ?>
                                        <div class="primary-badge">Primary</div>
                                    <?php endif; ?>
                                    <h3 class="resume-card-title"><?php echo $resume['resume_title']; ?></h3>
                                    <p class="resume-card-info">Uploaded: <?php echo formatDate($resume['uploaded_at']); ?></p>
                                    <div class="resume-card-actions">
                                        <a href="resumes/<?php echo $resume['resume_file']; ?>" target="_blank" class="btn btn-sm btn-outline">View</a>
                                        <?php if(!$resume['is_primary']): ?>
                                            <a href="upload-resume.php?set_primary=<?php echo $resume['resume_id']; ?>" class="btn btn-sm">Set as Primary</a>
                                        <?php endif; ?>
                                        <a href="upload-resume.php?delete=<?php echo $resume['resume_id']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('Are you sure you want to delete this resume?');">Delete</a>
                                    </div>
                                </div>
                            <?php endwhile; ?>
                        </div>
                    <?php else: ?>
                        <div class="no-resumes">
                            <p>You haven't uploaded any resumes yet. Upload your first resume above.</p>
                        </div>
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