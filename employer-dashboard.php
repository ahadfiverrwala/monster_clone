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
$profileQuery = "SELECT u.*, ep.* 
                FROM users u 
                LEFT JOIN employer_profiles ep ON u.user_id = ep.user_id 
                WHERE u.user_id = $userId";
$profileResult = $conn->query($profileQuery);
$profile = $profileResult->fetch_assoc();

// Get active jobs count
$activeJobsQuery = "SELECT COUNT(*) as count FROM jobs WHERE employer_id = $userId AND is_active = 1";
$activeJobsResult = $conn->query($activeJobsQuery);
$activeJobsCount = $activeJobsResult->fetch_assoc()['count'];

// Get total applications count
$applicationsQuery = "SELECT COUNT(*) as count FROM job_applications ja 
                     JOIN jobs j ON ja.job_id = j.job_id 
                     WHERE j.employer_id = $userId";
$applicationsResult = $conn->query($applicationsQuery);
$applicationsCount = $applicationsResult->fetch_assoc()['count'];

// Get unread messages count
$messagesQuery = "SELECT COUNT(*) as count FROM messages WHERE receiver_id = $userId AND is_read = 0";
$messagesResult = $conn->query($messagesQuery);
$unreadMessagesCount = $messagesResult->fetch_assoc()['count'];

// Get recent jobs
$recentJobsQuery = "SELECT j.*, COUNT(ja.application_id) as applications_count 
                   FROM jobs j 
                   LEFT JOIN job_applications ja ON j.job_id = ja.job_id 
                   WHERE j.employer_id = $userId 
                   GROUP BY j.job_id 
                   ORDER BY j.posted_at DESC 
                   LIMIT 5";
$recentJobs = $conn->query($recentJobsQuery);

// Get recent applications
$recentApplicationsQuery = "SELECT ja.*, j.title as job_title, j.job_type, j.location, 
                           u.username, u.email, jsp.first_name, jsp.last_name, r.resume_file 
                           FROM job_applications ja 
                           JOIN jobs j ON ja.job_id = j.job_id 
                           JOIN users u ON ja.user_id = u.user_id 
                           LEFT JOIN job_seeker_profiles jsp ON u.user_id = jsp.user_id 
                           LEFT JOIN resumes r ON ja.resume_id = r.resume_id 
                           WHERE j.employer_id = $userId 
                           ORDER BY ja.applied_at DESC 
                           LIMIT 5";
$recentApplications = $conn->query($recentApplicationsQuery);

// Handle profile update
if(isset($_POST['update_profile'])) {
    $companyName = sanitize($conn, $_POST['company_name']);
    $companyDescription = sanitize($conn, $_POST['company_description']);
    $industry = sanitize($conn, $_POST['industry']);
    $companySize = sanitize($conn, $_POST['company_size']);
    $website = sanitize($conn, $_POST['website']);
    $location = sanitize($conn, $_POST['location']);
    
    // Update profile
    $updateQuery = "UPDATE employer_profiles SET 
                   company_name = '$companyName', 
                   company_description = '$companyDescription', 
                   industry = '$industry', 
                   company_size = '$companySize', 
                   website = '$website', 
                   location = '$location' 
                   WHERE user_id = $userId";
    
    if($conn->query($updateQuery)) {
        $success = "Profile updated successfully!";
        
        // Refresh profile data
        $profileResult = $conn->query($profileQuery);
        $profile = $profileResult->fetch_assoc();
    } else {
        $error = "Failed to update profile: " . $conn->error;
    }
}

// Get current tab
$tab = isset($_GET['tab']) ? $_GET['tab'] : 'dashboard';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Employer Dashboard - JobPortal</title>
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
        
        /* Dashboard Section */
        .dashboard-section {
            padding: 40px 0;
        }
        
        .dashboard-container {
            display: flex;
            gap: 30px;
        }
        
        /* Sidebar */
        .dashboard-sidebar {
            width: 250px;
            flex-shrink: 0;
        }
        
        .profile-card {
            background-color: white;
            border-radius: 8px;
            box-shadow: 0 3px 10px rgba(0, 0, 0, 0.1);
            padding: 20px;
            margin-bottom: 20px;
            text-align: center;
        }
        
        .profile-avatar {
            width: 100px;
            height: 100px;
            background-color: #e6f0ff;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 15px;
            font-size: 2.5rem;
            font-weight: bold;
            color: #2557a7;
        }
        
        .profile-name {
            font-size: 1.2rem;
            font-weight: 600;
            margin-bottom: 5px;
        }
        
        .profile-email {
            color: #666;
            font-size: 0.9rem;
            margin-bottom: 15px;
        }
        
        .nav-card {
            background-color: white;
            border-radius: 8px;
            box-shadow: 0 3px 10px rgba(0, 0, 0, 0.1);
            overflow: hidden;
        }
        
        .nav-item {
            padding: 15px 20px;
            border-bottom: 1px solid #eee;
            display: flex;
            align-items: center;
            color: #333;
            transition: all 0.3s;
        }
        
        .nav-item:last-child {
            border-bottom: none;
        }
        
        .nav-item:hover {
            background-color: #f5f5f5;
        }
        
        .nav-item.active {
            background-color: #e6f0ff;
            color: #2557a7;
            font-weight: 600;
            border-left: 4px solid #2557a7;
        }
        
        .nav-item i {
            margin-right: 10px;
            font-size: 1.1rem;
        }
        
        /* Main Content */
        .dashboard-content {
            flex: 1;
        }
        
        .dashboard-card {
            background-color: white;
            border-radius: 8px;
            box-shadow: 0 3px 10px rgba(0, 0, 0, 0.1);
            padding: 25px;
            margin-bottom: 30px;
        }
        
        .dashboard-card-title {
            font-size: 1.3rem;
            margin-bottom: 20px;
            color: #333;
            border-bottom: 1px solid #eee;
            padding-bottom: 10px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .dashboard-card-title .btn {
            font-size: 0.9rem;
        }
        
        /* Stats Cards */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .stat-card {
            background-color: white;
            border-radius: 8px;
            box-shadow: 0 3px 10px rgba(0, 0, 0, 0.1);
            padding: 20px;
            text-align: center;
            transition: transform 0.3s;
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
        }
        
        .stat-icon {
            width: 60px;
            height: 60px;
            background-color: #e6f0ff;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 15px;
            font-size: 1.5rem;
            color: #2557a7;
        }
        
        .stat-number {
            font-size: 2rem;
            font-weight: 700;
            color: #333;
            margin-bottom: 5px;
        }
        
        .stat-label {
            color: #666;
            font-size: 0.9rem;
        }
        
        /* Tables */
        .table {
            width: 100%;
            border-collapse: collapse;
        }
        
        .table th, .table td {
            padding: 12px 15px;
            text-align: left;
            border-bottom: 1px solid #eee;
        }
        
        .table th {
            font-weight: 600;
            color: #333;
            background-color: #f9f9f9;
        }
        
        .table tr:last-child td {
            border-bottom: none;
        }
        
        .table tr:hover td {
            background-color: #f5f5f5;
        }
        
        .table-actions {
            display: flex;
            gap: 10px;
        }
        
        .badge {
            display: inline-block;
            padding: 5px 10px;
            border-radius: 4px;
            font-size: 0.85rem;
            font-weight: 600;
        }
        
        .badge-success {
            background-color: #e8f5e9;
            color: #2e7d32;
        }
        
        .badge-warning {
            background-color: #fff8e1;
            color: #f57c00;
        }
        
        .badge-danger {
            background-color: #ffebee;
            color: #c62828;
        }
        
        .badge-info {
            background-color: #e3f2fd;
            color: #1565c0;
        }
        
        /* Forms */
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
        .form-group input[type="email"],
        .form-group input[type="password"],
        .form-group input[type="number"],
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
        
        .form-row {
            display: flex;
            gap: 15px;
        }
        
        .form-row .form-group {
            flex: 1;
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
            .dashboard-container {
                flex-direction: column;
            }
            
            .dashboard-sidebar {
                width: 100%;
                margin-bottom: 30px;
            }
            
            .profile-card {
                text-align: center;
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
            
            .form-row {
                flex-direction: column;
                gap: 0;
            }
            
            .stats-grid {
                grid-template-columns: 1fr;
            }
            
            .table {
                display: block;
                overflow-x: auto;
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
                <a href="post-job.php" class="btn">Post a Job</a>
                <a href="logout.php" class="btn btn-outline">Logout</a>
            </div>
        </div>
    </header>

    <!-- Dashboard Section -->
    <section class="dashboard-section">
        <div class="container">
            <div class="dashboard-container">
                <!-- Sidebar -->
                <div class="dashboard-sidebar">
                    <div class="profile-card">
                        <div class="profile-avatar">
                            <?php echo substr($profile['company_name'] ?? $profile['username'], 0, 1); ?>
                        </div>
                        <h3 class="profile-name"><?php echo $profile['company_name'] ?? 'Company Name'; ?></h3>
                        <p class="profile-email"><?php echo $profile['email']; ?></p>
                        <a href="employer-dashboard.php?tab=profile" class="btn btn-outline btn-sm">Edit Profile</a>
                    </div>
                    
                    <div class="nav-card">
                        <a href="employer-dashboard.php?tab=dashboard" class="nav-item <?php echo $tab == 'dashboard' ? 'active' : ''; ?>">
                            <i>📊</i> Dashboard
                        </a>
                        <a href="employer-dashboard.php?tab=jobs" class="nav-item <?php echo $tab == 'jobs' ? 'active' : ''; ?>">
                            <i>💼</i> Manage Jobs
                        </a>
                        <a href="employer-dashboard.php?tab=applications" class="nav-item <?php echo $tab == 'applications' ? 'active' : ''; ?>">
                            <i>📝</i> Applications
                        </a>
                        <a href="employer-dashboard.php?tab=messages" class="nav-item <?php echo $tab == 'messages' ? 'active' : ''; ?>">
                            <i>✉️</i> Messages
                            <?php if($unreadMessagesCount > 0): ?>
                                <span class="badge badge-danger" style="margin-left: auto;"><?php echo $unreadMessagesCount; ?></span>
                            <?php endif; ?>
                        </a>
                        <a href="employer-dashboard.php?tab=profile" class="nav-item <?php echo $tab == 'profile' ? 'active' : ''; ?>">
                            <i>👤</i> Company Profile
                        </a>
                        <a href="logout.php" class="nav-item">
                            <i>🚪</i> Logout
                        </a>
                    </div>
                </div>
                
                <!-- Main Content -->
                <div class="dashboard-content">
                    <?php if($tab == 'dashboard'): ?>
                        <!-- Dashboard Overview -->
                        <div class="stats-grid">
                            <div class="stat-card">
                                <div class="stat-icon">💼</div>
                                <div class="stat-number"><?php echo $activeJobsCount; ?></div>
                                <div class="stat-label">Active Jobs</div>
                            </div>
                            <div class="stat-card">
                                <div class="stat-icon">📝</div>
                                <div class="stat-number"><?php echo $applicationsCount; ?></div>
                                <div class="stat-label">Total Applications</div>
                            </div>
                            <div class="stat-card">
                                <div class="stat-icon">✉️</div>
                                <div class="stat-number"><?php echo $unreadMessagesCount; ?></div>
                                <div class="stat-label">Unread Messages</div>
                            </div>
                        </div>
                        
                        <!-- Recent Jobs -->
                        <div class="dashboard-card">
                            <div class="dashboard-card-title">
                                <span>Recent Jobs</span>
                                <a href="post-job.php" class="btn btn-sm">Post New Job</a>
                            </div>
                            
                            <?php if($recentJobs && $recentJobs->num_rows > 0): ?>
                                <table class="table">
                                    <thead>
                                        <tr>
                                            <th>Title</th>
                                            <th>Type</th>
                                            <th>Applications</th>
                                            <th>Status</th>
                                            <th>Posted</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php while($job = $recentJobs->fetch_assoc()): ?>
                                            <tr>
                                                <td><?php echo $job['title']; ?></td>
                                                <td><?php echo $job['job_type']; ?></td>
                                                <td><?php echo $job['applications_count']; ?></td>
                                                <td>
                                                    <?php if($job['is_active']): ?>
                                                        <span class="badge badge-success">Active</span>
                                                    <?php else: ?>
                                                        <span class="badge badge-danger">Inactive</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td><?php echo formatDate($job['posted_at']); ?></td>
                                                <td class="table-actions">
                                                    <a href="job-details.php?id=<?php echo $job['job_id']; ?>" class="btn btn-sm btn-outline">View</a>
                                                    <a href="edit-job.php?id=<?php echo $job['job_id']; ?>" class="btn btn-sm">Edit</a>
                                                </td>
                                            </tr>
                                        <?php endwhile; ?>
                                    </tbody>
                                </table>
                                <a href="employer-dashboard.php?tab=jobs" style="display: block; text-align: center; margin-top: 15px;">View All Jobs</a>
                            <?php else: ?>
                                <p>You haven't posted any jobs yet. <a href="post-job.php">Post your first job</a>.</p>
                            <?php endif; ?>
                        </div>
                        
                        <!-- Recent Applications -->
                        <div class="dashboard-card">
                            <div class="dashboard-card-title">
                                <span>Recent Applications</span>
                                <a href="employer-dashboard.php?tab=applications" class="btn btn-sm">View All</a>
                            </div>
                            
                            <?php if($recentApplications && $recentApplications->num_rows > 0): ?>
                                <table class="table">
                                    <thead>
                                        <tr>
                                            <th>Applicant</th>
                                            <th>Job</th>
                                            <th>Status</th>
                                            <th>Applied</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php while($application = $recentApplications->fetch_assoc()): ?>
                                            <tr>
                                                <td><?php echo $application['first_name'] . ' ' . $application['last_name']; ?></td>
                                                <td><?php echo $application['job_title']; ?></td>
                                                <td>
                                                    <?php 
                                                    switch($application['status']) {
                                                        case 'Applied':
                                                            echo '<span class="badge badge-info">Applied</span>';
                                                            break;
                                                        case 'Reviewed':
                                                            echo '<span class="badge badge-warning">Reviewed</span>';
                                                            break;
                                                        case 'Shortlisted':
                                                            echo '<span class="badge badge-success">Shortlisted</span>';
                                                            break;
                                                        case 'Rejected':
                                                            echo '<span class="badge badge-danger">Rejected</span>';
                                                            break;
                                                        case 'Hired':
                                                            echo '<span class="badge badge-success">Hired</span>';
                                                            break;
                                                        default:
                                                            echo '<span class="badge badge-info">Applied</span>';
                                                    }
                                                    ?>
                                                </td>
                                                <td><?php echo formatDate($application['applied_at']); ?></td>
                                                <td class="table-actions">
                                                    <a href="view-application.php?id=<?php echo $application['application_id']; ?>" class="btn btn-sm btn-outline">View</a>
                                                    <a href="message.php?user=<?php echo $application['user_id']; ?>" class="btn btn-sm">Message</a>
                                                </td>
                                            </tr>
                                        <?php endwhile; ?>
                                    </tbody>
                                </table>
                            <?php else: ?>
                                <p>No applications received yet.</p>
                            <?php endif; ?>
                        </div>
                    
                    <?php elseif($tab == 'profile'): ?>
                        <!-- Company Profile -->
                        <div class="dashboard-card">
                            <div class="dashboard-card-title">
                                <span>Company Profile</span>
                            </div>
                            
                            <?php if($error): ?>
                                <div class="error-message"><?php echo $error; ?></div>
                            <?php endif; ?>
                            
                            <?php if($success): ?>
                                <div class="success-message"><?php echo $success; ?></div>
                            <?php endif; ?>
                            
                            <form action="employer-dashboard.php?tab=profile" method="POST">
                                <div class="form-group">
                                    <label for="company_name">Company Name</label>
                                    <input type="text" id="company_name" name="company_name" value="<?php echo $profile['company_name'] ?? ''; ?>" required>
                                </div>
                                
                                <div class="form-group">
                                    <label for="company_description">Company Description</label>
                                    <textarea id="company_description" name="company_description"><?php echo $profile['company_description'] ?? ''; ?></textarea>
                                </div>
                                
                                <div class="form-row">
                                    <div class="form-group">
                                        <label for="industry">Industry</label>
                                        <input type="text" id="industry" name="industry" value="<?php echo $profile['industry'] ?? ''; ?>">
                                    </div>
                                    
                                    <div class="form-group">
                                        <label for="company_size">Company Size</label>
                                        <select id="company_size" name="company_size">
                                            <option value="">Select Company Size</option>
                                            <option value="1-10" <?php echo ($profile['company_size'] ?? '') == '1-10' ? 'selected' : ''; ?>>1-10 employees</option>
                                            <option value="11-50" <?php echo ($profile['company_size'] ?? '') == '11-50' ? 'selected' : ''; ?>>11-50 employees</option>
                                            <option value="51-200" <?php echo ($profile['company_size'] ?? '') == '51-200' ? 'selected' : ''; ?>>51-200 employees</option>
                                            <option value="201-500" <?php echo ($profile['company_size'] ?? '') == '201-500' ? 'selected' : ''; ?>>201-500 employees</option>
                                            <option value="501-1000" <?php echo ($profile['company_size'] ?? '') == '501-1000' ? 'selected' : ''; ?>>501-1000 employees</option>
                                            <option value="1000+" <?php echo ($profile['company_size'] ?? '') == '1000+' ? 'selected' : ''; ?>>1000+ employees</option>
                                        </select>
                                    </div>
                                </div>
                                
                                <div class="form-row">
                                    <div class="form-group">
                                        <label for="website">Website</label>
                                        <input type="text" id="website" name="website" value="<?php echo $profile['website'] ?? ''; ?>">
                                    </div>
                                    
                                    <div class="form-group">
                                        <label for="location">Location</label>
                                        <input type="text" id="location" name="location" value="<?php echo $profile['location'] ?? ''; ?>">
                                    </div>
                                </div>
                                
                                <button type="submit" name="update_profile" class="btn">Update Profile</button>
                            </form>
                        </div>
                    
                    <?php elseif($tab == 'jobs'): ?>
                        <!-- Manage Jobs -->
                        <div class="dashboard-card">
                            <div class="dashboard-card-title">
                                <span>Manage Jobs</span>
                                <a href="post-job.php" class="btn btn-sm">Post New Job</a>
                            </div>
                            
                            <?php
                            // Get all jobs
                            $jobsQuery = "SELECT j.*, COUNT(ja.application_id) as applications_count 
                                         FROM jobs j 
                                         LEFT JOIN job_applications ja ON j.job_id = ja.job_id 
                                         WHERE j.employer_id = $userId 
                                         GROUP BY j.job_id 
                                         ORDER BY j.posted_at DESC";
                            $jobs = $conn->query($jobsQuery);
                            ?>
                            
                            <?php if($jobs && $jobs->num_rows > 0): ?>
                                <table class="table">
                                    <thead>
                                        <tr>
                                            <th>Title</th>
                                            <th>Type</th>
                                            <th>Applications</th>
                                            <th>Status</th>
                                            <th>Posted</th>
                                            <th>Expires</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php while($job = $jobs->fetch_assoc()): ?>
                                            <tr>
                                                <td><?php echo $job['title']; ?></td>
                                                <td><?php echo $job['job_type']; ?></td>
                                                <td><?php echo $job['applications_count']; ?></td>
                                                <td>
                                                    <?php if($job['is_active']): ?>
                                                        <span class="badge badge-success">Active</span>
                                                    <?php else: ?>
                                                        <span class="badge badge-danger">Inactive</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td><?php echo formatDate($job['posted_at']); ?></td>
                                                <td><?php echo $job['expires_at'] ? formatDate($job['expires_at']) : 'No expiry'; ?></td>
                                                <td class="table-actions">
                                                    <a href="job-details.php?id=<?php echo $job['job_id']; ?>" class="btn btn-sm btn-outline">View</a>
                                                    <a href="edit-job.php?id=<?php echo $job['job_id']; ?>" class="btn btn-sm">Edit</a>
                                                </td>
                                            </tr>
                                        <?php endwhile; ?>
                                    </tbody>
                                </table>
                            <?php else: ?>
                                <p>You haven't posted any jobs yet. <a href="post-job.php">Post your first job</a>.</p>
                            <?php endif; ?>
                        </div>
                    
                    <?php elseif($tab == 'applications'): ?>
                        <!-- Applications -->
                        <div class="dashboard-card">
                            <div class="dashboard-card-title">
                                <span>Job Applications</span>
                            </div>
                            
                            <?php
                            // Get all applications
                            $applicationsQuery = "SELECT ja.*, j.title as job_title, j.job_type, j.location, 
                                               u.username, u.email, jsp.first_name, jsp.last_name, r.resume_file 
                                               FROM job_applications ja 
                                               JOIN jobs j ON ja.job_id = j.job_id 
                                               JOIN users u ON ja.user_id = u.user_id 
                                               LEFT JOIN job_seeker_profiles jsp ON u.user_id = jsp.user_id 
                                               LEFT JOIN resumes r ON ja.resume_id = r.resume_id 
                                               WHERE j.employer_id = $userId 
                                               ORDER BY ja.applied_at DESC";
                            $applications = $conn->query($applicationsQuery);
                            ?>
                            
                            <?php if($applications && $applications->num_rows > 0): ?>
                                <table class="table">
                                    <thead>
                                        <tr>
                                            <th>Applicant</th>
                                            <th>Job</th>
                                            <th>Status</th>
                                            <th>Applied</th>
                                            <th>Resume</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php while($application = $applications->fetch_assoc()): ?>
                                            <tr>
                                                <td><?php echo $application['first_name'] . ' ' . $application['last_name']; ?></td>
                                                <td><?php echo $application['job_title']; ?></td>
                                                <td>
                                                    <?php 
                                                    switch($application['status']) {
                                                        case 'Applied':
                                                            echo '<span class="badge badge-info">Applied</span>';
                                                            break;
                                                        case 'Reviewed':
                                                            echo '<span class="badge badge-warning">Reviewed</span>';
                                                            break;
                                                        case 'Shortlisted':
                                                            echo '<span class="badge badge-success">Shortlisted</span>';
                                                            break;
                                                        case 'Rejected':
                                                            echo '<span class="badge badge-danger">Rejected</span>';
                                                            break;
                                                        case 'Hired':
                                                            echo '<span class="badge badge-success">Hired</span>';
                                                            break;
                                                        default:
                                                            echo '<span class="badge badge-info">Applied</span>';
                                                    }
                                                    ?>
                                                </td>
                                                <td><?php echo formatDate($application['applied_at']); ?></td>
                                                <td>
                                                    <?php if($application['resume_file']): ?>
                                                        <a href="resumes/<?php echo $application['resume_file']; ?>" target="_blank">View Resume</a>
                                                    <?php else: ?>
                                                        No resume
                                                    <?php endif; ?>
                                                </td>
                                                <td class="table-actions">
                                                    <a href="view-application.php?id=<?php echo $application['application_id']; ?>" class="btn btn-sm btn-outline">View</a>
                                                    <a href="message.php?user=<?php echo $application['user_id']; ?>" class="btn btn-sm">Message</a>
                                                </td>
                                            </tr>
                                        <?php endwhile; ?>
                                    </tbody>
                                </table>
                            <?php else: ?>
                                <p>No applications received yet.</p>
                            <?php endif; ?>
                        </div>
                    
                    <?php elseif($tab == 'messages'): ?>
                        <!-- Messages -->
                        <div class="dashboard-card">
                            <div class="dashboard-card-title">
                                <span>Messages</span>
                            </div>
                            
                            <?php
                            // Get all messages
                            $messagesQuery = "SELECT m.*, u.username, 
                                           CASE WHEN u.user_type = 'employer' THEN ep.company_name ELSE CONCAT(jsp.first_name, ' ', jsp.last_name) END as sender_name 
                                           FROM messages m 
                                           JOIN users u ON m.sender_id = u.user_id 
                                           LEFT JOIN employer_profiles ep ON u.user_id = ep.user_id AND u.user_type = 'employer' 
                                           LEFT JOIN job_seeker_profiles jsp ON u.user_id = jsp.user_id AND u.user_type = 'job_seeker' 
                                           WHERE m.receiver_id = $userId 
                                           ORDER BY m.sent_at DESC";
                            $messages = $conn->query($messagesQuery);
                            ?>
                            
                            <?php if($messages && $messages->num_rows > 0): ?>
                                <table class="table">
                                    <thead>
                                        <tr>
                                            <th>From</th>
                                            <th>Message</th>
                                            <th>Date</th>
                                            <th>Status</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php while($message = $messages->fetch_assoc()): ?>
                                            <tr <?php echo $message['is_read'] ? '' : 'style="font-weight: bold; background-color: #f9f9f9;"'; ?>>
                                                <td><?php echo $message['sender_name'] ?? $message['username']; ?></td>
                                                <td><?php echo substr($message['message_text'], 0, 50) . (strlen($message['message_text']) > 50 ? '...' : ''); ?></td>
                                                <td><?php echo formatDate($message['sent_at']); ?></td>
                                                <td>
                                                    <?php if($message['is_read']): ?>
                                                        <span class="badge badge-info">Read</span>
                                                    <?php else: ?>
                                                        <span class="badge badge-warning">Unread</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td class="table-actions">
                                                    <a href="message.php?user=<?php echo $message['sender_id']; ?>" class="btn btn-sm">Reply</a>
                                                </td>
                                            </tr>
                                        <?php endwhile; ?>
                                    </tbody>
                                </table>
                            <?php else: ?>
                                <p>No messages received yet.</p>
                            <?php endif; ?>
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