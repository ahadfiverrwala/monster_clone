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

// Get job seeker profile
$profileQuery = "SELECT u.*, jsp.* 
                FROM users u 
                LEFT JOIN job_seeker_profiles jsp ON u.user_id = jsp.user_id 
                WHERE u.user_id = $userId";
$profileResult = $conn->query($profileQuery);
$profile = $profileResult->fetch_assoc();

// Get applied jobs count
$appliedJobsQuery = "SELECT COUNT(*) as count FROM job_applications WHERE user_id = $userId";
$appliedJobsResult = $conn->query($appliedJobsQuery);
$appliedJobsCount = $appliedJobsResult->fetch_assoc()['count'];

// Get saved jobs count
$savedJobsQuery = "SELECT COUNT(*) as count FROM saved_jobs WHERE user_id = $userId";
$savedJobsResult = $conn->query($savedJobsQuery);
$savedJobsCount = $savedJobsResult->fetch_assoc()['count'];

// Get unread messages count
$messagesQuery = "SELECT COUNT(*) as count FROM messages WHERE receiver_id = $userId AND is_read = 0";
$messagesResult = $conn->query($messagesQuery);
$unreadMessagesCount = $messagesResult->fetch_assoc()['count'];

// Get recent applications
$recentApplicationsQuery = "SELECT ja.*, j.title as job_title, j.job_type, j.location, j.salary_min, j.salary_max, 
                           u.username, ep.company_name 
                           FROM job_applications ja 
                           JOIN jobs j ON ja.job_id = j.job_id 
                           JOIN users u ON j.employer_id = u.user_id 
                           LEFT JOIN employer_profiles ep ON u.user_id = ep.user_id 
                           WHERE ja.user_id = $userId 
                           ORDER BY ja.applied_at DESC 
                           LIMIT 5";
$recentApplications = $conn->query($recentApplicationsQuery);

// Get recent jobs matching profile
$recentJobsQuery = "SELECT j.*, c.category_name, u.username, ep.company_name 
                   FROM jobs j 
                   LEFT JOIN job_categories c ON j.category_id = c.category_id 
                   LEFT JOIN users u ON j.employer_id = u.user_id 
                   LEFT JOIN employer_profiles ep ON u.user_id = ep.user_id 
                   WHERE j.is_active = 1 
                   ORDER BY j.is_featured DESC, j.posted_at DESC 
                   LIMIT 5";
$recentJobs = $conn->query($recentJobsQuery);

// Get user's resumes
$resumesQuery = "SELECT * FROM resumes WHERE user_id = $userId ORDER BY is_primary DESC, uploaded_at DESC";
$resumes = $conn->query($resumesQuery);

// Handle profile update
if(isset($_POST['update_profile'])) {
    $firstName = sanitize($conn, $_POST['first_name']);
    $lastName = sanitize($conn, $_POST['last_name']);
    $phone = sanitize($conn, $_POST['phone']);
    $address = sanitize($conn, $_POST['address']);
    $city = sanitize($conn, $_POST['city']);
    $state = sanitize($conn, $_POST['state']);
    $zipCode = sanitize($conn, $_POST['zip_code']);
    $country = sanitize($conn, $_POST['country']);
    $skills = sanitize($conn, $_POST['skills']);
    $experience = sanitize($conn, $_POST['experience']);
    $education = sanitize($conn, $_POST['education']);
    
    // Update profile
    $updateQuery = "UPDATE job_seeker_profiles SET 
                   first_name = '$firstName', 
                   last_name = '$lastName', 
                   phone = '$phone', 
                   address = '$address', 
                   city = '$city', 
                   state = '$state', 
                   zip_code = '$zipCode', 
                   country = '$country', 
                   skills = '$skills', 
                   experience = '$experience', 
                   education = '$education' 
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
    <title>Job Seeker Dashboard - JobPortal Pro</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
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
        
        a {
            text-decoration: none;
            color: #2557a7;
            transition: color 0.3s;
        }
        
        a:hover {
            color: #1e3c72;
        }
        
        .container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 0 1rem;
        }
        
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
        
        .btn-success {
            background: var(--gradient-success);
            color: white;
        }
        
        .btn-success:hover {
            transform: translateY(-1px);
            box-shadow: var(--shadow-lg);
        }
        
        .btn-danger {
            background: var(--error-color);
            color: white;
        }
        
        .btn-danger:hover {
            background: #dc2626;
            transform: translateY(-1px);
        }
        
        .btn-sm {
            padding: 0.5rem 1rem;
            font-size: 0.8rem;
        }
        
        /* Header Styles */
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
        
        /* Dashboard Section */
        .dashboard-section {
            padding: 2rem 0;
            background: var(--bg-light);
            min-height: calc(100vh - 80px);
        }
        
        .dashboard-container {
            display: grid;
            grid-template-columns: 280px 1fr;
            gap: 2rem;
            max-width: 1400px;
            margin: 0 auto;
            padding: 0 1rem;
        }
        
        /* Sidebar */
        .dashboard-sidebar {
            position: sticky;
            top: 100px;
            height: fit-content;
        }
        
        .profile-card {
            background: var(--bg-white);
            border-radius: 1rem;
            padding: 2rem;
            text-align: center;
            box-shadow: var(--shadow-md);
            margin-bottom: 1.5rem;
            border: 1px solid var(--border-color);
        }
        
        .profile-avatar {
            width: 80px;
            height: 80px;
            background: var(--gradient-primary);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 1rem;
            color: white;
            font-size: 2rem;
            font-weight: 700;
        }
        
        .profile-name {
            font-size: 1.25rem;
            font-weight: 600;
            color: var(--text-dark);
            margin-bottom: 0.5rem;
        }
        
        .profile-email {
            color: var(--text-light);
            font-size: 0.875rem;
            margin-bottom: 1.5rem;
        }
        
        .nav-card {
            background: var(--bg-white);
            border-radius: 1rem;
            box-shadow: var(--shadow-md);
            overflow: hidden;
            border: 1px solid var(--border-color);
        }
        
        .nav-item {
            display: flex;
            align-items: center;
            padding: 1rem 1.5rem;
            color: var(--text-dark);
            text-decoration: none;
            transition: all 0.3s ease;
            border-bottom: 1px solid var(--border-light);
            position: relative;
        }
        
        .nav-item:last-child {
            border-bottom: none;
        }
        
        .nav-item:hover {
            background: var(--bg-light);
            color: var(--primary-color);
            transform: translateX(5px);
        }
        
        .nav-item.active {
            background: linear-gradient(135deg, var(--primary-color), var(--primary-dark));
            color: white;
            font-weight: 600;
        }
        
        .nav-item.active::before {
            content: '';
            position: absolute;
            left: 0;
            top: 0;
            bottom: 0;
            width: 4px;
            background: var(--secondary-color);
        }
        
        .nav-item i {
            width: 20px;
            margin-right: 1rem;
            font-size: 1.1rem;
        }
        
        .nav-item .badge {
            margin-left: auto;
            background: var(--error-color);
            color: white;
            padding: 0.25rem 0.5rem;
            border-radius: 1rem;
            font-size: 0.75rem;
            font-weight: 600;
        }
        
        /* Main Content */
        .dashboard-content {
            background: var(--bg-white);
            border-radius: 1rem;
            box-shadow: var(--shadow-md);
            padding: 2rem;
            border: 1px solid var(--border-color);
        }
        
        .dashboard-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
            padding-bottom: 1rem;
            border-bottom: 2px solid var(--border-light);
        }
        
        .dashboard-title {
            font-size: 1.75rem;
            font-weight: 700;
            color: var(--text-dark);
        }
        
        .dashboard-subtitle {
            color: var(--text-light);
            font-size: 1rem;
            margin-top: 0.5rem;
        }
        
        .dashboard-card {
            background: var(--bg-white);
            border-radius: 1rem;
            padding: 2rem;
            box-shadow: var(--shadow-md);
            margin-bottom: 2rem;
            border: 1px solid var(--border-color);
        }
        
        .dashboard-card-title {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
            padding-bottom: 1rem;
            border-bottom: 2px solid var(--border-light);
        }
        
        .dashboard-card-title h3 {
            font-size: 1.25rem;
            font-weight: 600;
            color: var(--text-dark);
        }
        
        /* Stats Grid */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }
        
        .stat-card {
            background: var(--bg-white);
            border-radius: 1rem;
            padding: 1.5rem;
            box-shadow: var(--shadow-md);
            border: 1px solid var(--border-color);
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }
        
        .stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: var(--gradient-primary);
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow-lg);
        }
        
        .stat-icon {
            width: 60px;
            height: 60px;
            background: var(--gradient-primary);
            border-radius: 1rem;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 1rem;
            color: white;
            font-size: 1.5rem;
        }
        
        .stat-number {
            font-size: 2rem;
            font-weight: 800;
            color: var(--text-dark);
            margin-bottom: 0.5rem;
        }
        
        .stat-label {
            color: var(--text-light);
            font-size: 0.875rem;
            font-weight: 500;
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
        
        /* Job Cards */
        .job-cards {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 20px;
        }
        
        .job-card {
            background-color: white;
            border-radius: 8px;
            box-shadow: 0 3px 10px rgba(0, 0, 0, 0.1);
            padding: 20px;
            transition: transform 0.3s, box-shadow 0.3s;
        }
        
        .job-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.15);
        }
        
        .job-card-header {
            display: flex;
            align-items: center;
            margin-bottom: 15px;
        }
        
        .job-card-logo {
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
        
        .job-card-title {
            font-size: 1.1rem;
            margin-bottom: 5px;
            color: #333;
        }
        
        .job-card-company {
            color: #666;
            font-size: 0.9rem;
        }
        
        .job-card-details {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            margin: 10px 0;
        }
        
        .job-card-detail {
            display: flex;
            align-items: center;
            color: #666;
            font-size: 0.85rem;
        }
        
        .job-card-detail i {
            margin-right: 5px;
            color: #2557a7;
        }
        
        .job-card-actions {
            display: flex;
            justify-content: space-between;
            margin-top: 15px;
            padding-top: 15px;
            border-top: 1px solid #eee;
        }
        
        /* Resume Cards */
        .resume-cards {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
            gap: 20px;
        }
        
        .resume-card {
            background-color: white;
            border-radius: 8px;
            box-shadow: 0 3px 10px rgba(0, 0, 0, 0.1);
            padding: 20px;
            position: relative;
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
        .form-group input[type="tel"],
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
            
            .job-cards, .resume-cards {
                grid-template-columns: 1fr;
            }
            
            .table {
                display: block;
                overflow-x: auto;
            }
        }
        
        /* New VIP Professional Dashboard Styles */
        .dashboard-section {
            padding: 2rem 0;
            background: var(--bg-light);
            min-height: calc(100vh - 80px);
        }
        
        .dashboard-container {
            display: grid;
            grid-template-columns: 280px 1fr;
            gap: 2rem;
            max-width: 1400px;
            margin: 0 auto;
            padding: 0 1rem;
        }
        
        /* Sidebar Styles */
        .dashboard-sidebar {
            position: sticky;
            top: 100px;
            height: fit-content;
        }
        
        .profile-card {
            background: var(--bg-white);
            border-radius: 1rem;
            padding: 2rem;
            text-align: center;
            box-shadow: var(--shadow-md);
            margin-bottom: 1.5rem;
            border: 1px solid var(--border-color);
        }
        
        .profile-avatar {
            width: 80px;
            height: 80px;
            background: var(--gradient-primary);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 1rem;
            color: white;
            font-size: 2rem;
            font-weight: 700;
        }
        
        .profile-name {
            font-size: 1.25rem;
            font-weight: 600;
            color: var(--text-dark);
            margin-bottom: 0.5rem;
        }
        
        .profile-email {
            color: var(--text-light);
            font-size: 0.875rem;
            margin-bottom: 1.5rem;
        }
        
        .nav-card {
            background: var(--bg-white);
            border-radius: 1rem;
            box-shadow: var(--shadow-md);
            overflow: hidden;
            border: 1px solid var(--border-color);
        }
        
        .nav-item {
            display: flex;
            align-items: center;
            padding: 1rem 1.5rem;
            color: var(--text-dark);
            text-decoration: none;
            transition: all 0.3s ease;
            border-bottom: 1px solid var(--border-light);
            position: relative;
        }
        
        .nav-item:last-child {
            border-bottom: none;
        }
        
        .nav-item:hover {
            background: var(--bg-light);
            color: var(--primary-color);
            transform: translateX(5px);
        }
        
        .nav-item.active {
            background: linear-gradient(135deg, var(--primary-color), var(--primary-dark));
            color: white;
            font-weight: 600;
        }
        
        .nav-item.active::before {
            content: '';
            position: absolute;
            left: 0;
            top: 0;
            bottom: 0;
            width: 4px;
            background: var(--secondary-color);
        }
        
        .nav-item i {
            width: 20px;
            margin-right: 1rem;
            font-size: 1.1rem;
        }
        
        .nav-item .badge {
            margin-left: auto;
            background: var(--error-color);
            color: white;
            padding: 0.25rem 0.5rem;
            border-radius: 1rem;
            font-size: 0.75rem;
            font-weight: 600;
        }
        
        /* Main Content */
        .dashboard-content {
            background: var(--bg-white);
            border-radius: 1rem;
            box-shadow: var(--shadow-md);
            padding: 2rem;
            border: 1px solid var(--border-color);
        }
        
        .dashboard-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
            padding-bottom: 1rem;
            border-bottom: 2px solid var(--border-light);
        }
        
        .dashboard-title {
            font-size: 1.75rem;
            font-weight: 700;
            color: var(--text-dark);
        }
        
        .dashboard-subtitle {
            color: var(--text-light);
            font-size: 1rem;
            margin-top: 0.5rem;
        }
        
        /* Stats Grid */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }
        
        .stat-card {
            background: var(--bg-white);
            border-radius: 1rem;
            padding: 1.5rem;
            box-shadow: var(--shadow-md);
            border: 1px solid var(--border-color);
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }
        
        .stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: var(--gradient-primary);
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow-lg);
        }
        
        .stat-icon {
            width: 60px;
            height: 60px;
            background: var(--gradient-primary);
            border-radius: 1rem;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 1rem;
            color: white;
            font-size: 1.5rem;
        }
        
        .stat-number {
            font-size: 2rem;
            font-weight: 800;
            color: var(--text-dark);
            margin-bottom: 0.5rem;
        }
        
        .stat-label {
            color: var(--text-light);
            font-size: 0.875rem;
            font-weight: 500;
        }
        
        /* Cards */
        .dashboard-card {
            background: var(--bg-white);
            border-radius: 1rem;
            padding: 2rem;
            box-shadow: var(--shadow-md);
            margin-bottom: 2rem;
            border: 1px solid var(--border-color);
        }
        
        .dashboard-card-title {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
            padding-bottom: 1rem;
            border-bottom: 2px solid var(--border-light);
        }
        
        .dashboard-card-title h3 {
            font-size: 1.25rem;
            font-weight: 600;
            color: var(--text-dark);
        }
        
        /* Responsive */
        @media (max-width: 1024px) {
            .dashboard-container {
                grid-template-columns: 1fr;
                gap: 1.5rem;
            }
            
            .dashboard-sidebar {
                position: static;
                order: 2;
            }
            
            .dashboard-content {
                order: 1;
            }
        }
        
        @media (max-width: 768px) {
            .dashboard-section {
                padding: 1rem 0;
            }
            
            .dashboard-container {
                padding: 0 0.5rem;
            }
            
            .stats-grid {
                grid-template-columns: 1fr;
            }
            
            .job-cards, .resume-cards {
                grid-template-columns: 1fr;
            }
            
            .table {
                font-size: 0.875rem;
            }
            
            .table th, .table td {
                padding: 0.75rem 0.5rem;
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
                    <a href="jobs.php" class="btn btn-primary">
                        <i class="fas fa-search"></i> Find Jobs
                    </a>
                    <a href="logout.php" class="btn btn-outline">
                        <i class="fas fa-sign-out-alt"></i> Logout
                    </a>
                </div>
            </div>
        </div>
    </header>

    <!-- Dashboard Section -->
    <section class="dashboard-section">
        <div class="dashboard-container">
                <!-- Sidebar -->
                <div class="dashboard-sidebar">
                    <div class="profile-card">
                        <div class="profile-avatar">
                            <i class="fas fa-user"></i>
                        </div>
                        <h3 class="profile-name"><?php echo $profile['first_name'] . ' ' . $profile['last_name']; ?></h3>
                        <p class="profile-email"><?php echo $profile['email']; ?></p>
                        <a href="job-seeker-dashboard.php?tab=profile" class="btn btn-outline btn-sm">
                            <i class="fas fa-edit"></i> Edit Profile
                        </a>
                    </div>
                    
                    <div class="nav-card">
                        <a href="job-seeker-dashboard.php?tab=dashboard" class="nav-item <?php echo $tab == 'dashboard' ? 'active' : ''; ?>">
                            <i class="fas fa-chart-line"></i> Dashboard
                        </a>
                        <a href="job-seeker-dashboard.php?tab=applications" class="nav-item <?php echo $tab == 'applications' ? 'active' : ''; ?>">
                            <i class="fas fa-file-alt"></i> My Applications
                        </a>
                        <a href="job-seeker-dashboard.php?tab=saved-jobs" class="nav-item <?php echo $tab == 'saved-jobs' ? 'active' : ''; ?>">
                            <i class="fas fa-heart"></i> Saved Jobs
                        </a>
                        <a href="job-seeker-dashboard.php?tab=resumes" class="nav-item <?php echo $tab == 'resumes' ? 'active' : ''; ?>">
                            <i class="fas fa-file-pdf"></i> My Resumes
                        </a>
                        <a href="job-seeker-dashboard.php?tab=messages" class="nav-item <?php echo $tab == 'messages' ? 'active' : ''; ?>">
                            <i class="fas fa-envelope"></i> Messages
                            <?php if($unreadMessagesCount > 0): ?>
                                <span class="badge"><?php echo $unreadMessagesCount; ?></span>
                            <?php endif; ?>
                        </a>
                        <a href="job-seeker-dashboard.php?tab=profile" class="nav-item <?php echo $tab == 'profile' ? 'active' : ''; ?>">
                            <i class="fas fa-user"></i> My Profile
                        </a>
                        <a href="logout.php" class="nav-item">
                            <i class="fas fa-sign-out-alt"></i> Logout
                        </a>
                    </div>
                </div>
                
                <!-- Main Content -->
                <div class="dashboard-content">
                    <?php if($tab == 'dashboard'): ?>
                        <!-- Dashboard Header -->
                        <div class="dashboard-header">
                            <div>
                                <h1 class="dashboard-title">Welcome back, <?php echo $profile['first_name']; ?>! 👋</h1>
                                <p class="dashboard-subtitle">Here's what's happening with your job search</p>
                            </div>
                            <div class="dashboard-actions">
                                <a href="jobs.php" class="btn btn-primary">
                                    <i class="fas fa-search"></i> Find Jobs
                                </a>
                            </div>
                        </div>

                        <!-- Dashboard Overview -->
                        <div class="stats-grid">
                            <div class="stat-card">
                                <div class="stat-icon">
                                    <i class="fas fa-file-alt"></i>
                                </div>
                                <div class="stat-number"><?php echo $appliedJobsCount; ?></div>
                                <div class="stat-label">Applied Jobs</div>
                            </div>
                            <div class="stat-card">
                                <div class="stat-icon">
                                    <i class="fas fa-heart"></i>
                                </div>
                                <div class="stat-number"><?php echo $savedJobsCount; ?></div>
                                <div class="stat-label">Saved Jobs</div>
                            </div>
                            <div class="stat-card">
                                <div class="stat-icon">
                                    <i class="fas fa-envelope"></i>
                                </div>
                                <div class="stat-number"><?php echo $unreadMessagesCount; ?></div>
                                <div class="stat-label">Unread Messages</div>
                            </div>
                        </div>
                        
                        <!-- Recent Applications -->
                        <div class="dashboard-card">
                            <div class="dashboard-card-title">
                                <span>Recent Applications</span>
                                <a href="job-seeker-dashboard.php?tab=applications" class="btn btn-sm">View All</a>
                            </div>
                            
                            <?php if($recentApplications && $recentApplications->num_rows > 0): ?>
                                <table class="table">
                                    <thead>
                                        <tr>
                                            <th>Job Title</th>
                                            <th>Company</th>
                                            <th>Status</th>
                                            <th>Applied</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php while($application = $recentApplications->fetch_assoc()): ?>
                                            <tr>
                                                <td><?php echo $application['job_title']; ?></td>
                                                <td><?php echo $application['company_name'] ?? 'Company Name'; ?></td>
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
                                                    <a href="job-details.php?id=<?php echo $application['job_id']; ?>" class="btn btn-sm btn-outline">View Job</a>
                                                </td>
                                            </tr>
                                        <?php endwhile; ?>
                                    </tbody>
                                </table>
                            <?php else: ?>
                                <p>You haven't applied to any jobs yet. <a href="jobs.php">Browse jobs</a> to get started.</p>
                            <?php endif; ?>
                        </div>
                        
                        <!-- Recommended Jobs -->
                        <div class="dashboard-card">
                            <div class="dashboard-card-title">
                                <h3>Recommended Jobs</h3>
                                <a href="jobs.php" class="btn btn-sm">Browse All Jobs</a>
                            </div>
                            
                            <?php if($recentJobs && $recentJobs->num_rows > 0): ?>
                                <div class="job-cards">
                                    <?php while($job = $recentJobs->fetch_assoc()): ?>
                                        <div class="job-card">
                                            <div class="job-card-header">
                                                <div class="job-card-logo">
                                                    <i class="fas fa-building"></i>
                                                </div>
                                                <div>
                                                    <h3 class="job-card-title"><?php echo $job['title']; ?></h3>
                                                    <p class="job-card-company"><?php echo $job['company_name'] ?? 'Company Name'; ?></p>
                                                </div>
                                            </div>
                                            <div class="job-card-details">
                                                <div class="job-card-detail">
                                                    <i class="fas fa-map-marker-alt"></i> <?php echo $job['location'] ?? 'Location not specified'; ?>
                                                </div>
                                                <div class="job-card-detail">
                                                    <i class="fas fa-briefcase"></i> <?php echo $job['job_type']; ?>
                                                </div>
                                                <div class="job-card-detail">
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
                                            <div class="job-card-actions">
                                                <a href="job-details.php?id=<?php echo $job['job_id']; ?>" class="btn btn-sm">
                                                    <i class="fas fa-eye"></i> View Details
                                                </a>
                                                <a href="save-job.php?id=<?php echo $job['job_id']; ?>" class="btn btn-sm btn-outline">
                                                    <i class="fas fa-heart"></i> Save Job
                                                </a>
                                            </div>
                                        </div>
                                    <?php endwhile; ?>
                                </div>
                            <?php else: ?>
                                <p>No recommended jobs found. <a href="jobs.php">Browse all jobs</a>.</p>
                            <?php endif; ?>
                        </div>
                    
                    <?php elseif($tab == 'applications'): ?>
                        <!-- Applications -->
                        <div class="dashboard-card">
                            <div class="dashboard-card-title">
                                <span>My Applications</span>
                            </div>
                            
                            <?php
                            // Get all applications
                            $applicationsQuery = "SELECT ja.*, j.title as job_title, j.job_type, j.location, j.salary_min, j.salary_max, 
                                               u.username, ep.company_name 
                                               FROM job_applications ja 
                                               JOIN jobs j ON ja.job_id = j.job_id 
                                               JOIN users u ON j.employer_id = u.user_id 
                                               LEFT JOIN employer_profiles ep ON u.user_id = ep.user_id 
                                               WHERE ja.user_id = $userId 
                                               ORDER BY ja.applied_at DESC";
                            $applications = $conn->query($applicationsQuery);
                            ?>
                            
                            <?php if($applications && $applications->num_rows > 0): ?>
                                <table class="table">
                                    <thead>
                                        <tr>
                                            <th>Job Title</th>
                                            <th>Company</th>
                                            <th>Status</th>
                                            <th>Applied</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php while($application = $applications->fetch_assoc()): ?>
                                            <tr>
                                                <td><?php echo $application['job_title']; ?></td>
                                                <td><?php echo $application['company_name'] ?? 'Company Name'; ?></td>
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
                                                    <a href="job-details.php?id=<?php echo $application['job_id']; ?>" class="btn btn-sm btn-outline">View Job</a>
                                                    <a href="message.php?user=<?php echo $application['employer_id']; ?>" class="btn btn-sm">Message</a>
                                                </td>
                                            </tr>
                                        <?php endwhile; ?>
                                    </tbody>
                                </table>
                            <?php else: ?>
                                <p>You haven't applied to any jobs yet. <a href="jobs.php">Browse jobs</a> to get started.</p>
                            <?php endif; ?>
                        </div>
                    
                    <?php elseif($tab == 'saved-jobs'): ?>
                        <!-- Saved Jobs -->
                        <div class="dashboard-card">
                            <div class="dashboard-card-title">
                                <span>Saved Jobs</span>
                            </div>
                            
                            <?php
                            // Get saved jobs
                            $savedJobsQuery = "SELECT sj.*, j.*, c.category_name, u.username, ep.company_name 
                                             FROM saved_jobs sj 
                                             JOIN jobs j ON sj.job_id = j.job_id 
                                             LEFT JOIN job_categories c ON j.category_id = c.category_id 
                                             LEFT JOIN users u ON j.employer_id = u.user_id 
                                             LEFT JOIN employer_profiles ep ON u.user_id = ep.user_id 
                                             WHERE sj.user_id = $userId 
                                             ORDER BY sj.saved_at DESC";
                            $savedJobs = $conn->query($savedJobsQuery);
                            ?>
                            
                            <?php if($savedJobs && $savedJobs->num_rows > 0): ?>
                                <div class="job-cards">
                                    <?php while($job = $savedJobs->fetch_assoc()): ?>
                                        <div class="job-card">
                                            <div class="job-card-header">
                                                <div class="job-card-logo">
                                                    <?php echo substr($job['company_name'] ?? 'JOB', 0, 1); ?>
                                                </div>
                                                <div>
                                                    <h3 class="job-card-title"><?php echo $job['title']; ?></h3>
                                                    <p class="job-card-company"><?php echo $job['company_name'] ?? 'Company Name'; ?></p>
                                                </div>
                                            </div>
                                            <div class="job-card-details">
                                                <div class="job-card-detail">
                                                    <i>📍</i> <?php echo $job['location'] ?? 'Location not specified'; ?>
                                                </div>
                                                <div class="job-card-detail">
                                                    <i>💼</i> <?php echo $job['job_type']; ?>
                                                </div>
                                                <div class="job-card-detail">
                                                    <i>💰</i> 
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
                                            <div class="job-card-actions">
                                                <a href="job-details.php?id=<?php echo $job['job_id']; ?>" class="btn btn-sm">View Details</a>
                                                <a href="unsave-job.php?id=<?php echo $job['job_id']; ?>" class="btn btn-sm btn-danger">Remove</a>
                                            </div>
                                        </div>
                                    <?php endwhile; ?>
                                </div>
                            <?php else: ?>
                                <p>You haven't saved any jobs yet. <a href="jobs.php">Browse jobs</a> and save the ones you're interested in.</p>
                            <?php endif; ?>
                        </div>
                    
                    <?php elseif($tab == 'resumes'): ?>
                        <!-- Resumes -->
                        <div class="dashboard-card">
                            <div class="dashboard-card-title">
                                <span>My Resumes</span>
                                <a href="upload-resume.php" class="btn btn-sm">Upload New Resume</a>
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
                                                    <a href="set-primary-resume.php?id=<?php echo $resume['resume_id']; ?>" class="btn btn-sm">Set as Primary</a>
                                                <?php endif; ?>
                                                <a href="delete-resume.php?id=<?php echo $resume['resume_id']; ?>" class="btn btn-sm btn-danger">Delete</a>
                                            </div>
                                        </div>
                                    <?php endwhile; ?>
                                </div>
                            <?php else: ?>
                                <p>You haven't uploaded any resumes yet. <a href="upload-resume.php">Upload your first resume</a>.</p>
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
                    
                    <?php elseif($tab == 'profile'): ?>
                        <!-- Profile -->
                        <div class="dashboard-card">
                            <div class="dashboard-card-title">
                                <span>My Profile</span>
                            </div>
                            
                            <?php if($error): ?>
                                <div class="error-message"><?php echo $error; ?></div>
                            <?php endif; ?>
                            
                            <?php if($success): ?>
                                <div class="success-message"><?php echo $success; ?></div>
                            <?php endif; ?>
                            
                            <form action="job-seeker-dashboard.php?tab=profile" method="POST">
                                <div class="form-row">
                                    <div class="form-group">
                                        <label for="first_name">First Name</label>
                                        <input type="text" id="first_name" name="first_name" value="<?php echo $profile['first_name'] ?? ''; ?>" required>
                                    </div>
                                    
                                    <div class="form-group">
                                        <label for="last_name">Last Name</label>
                                        <input type="text" id="last_name" name="last_name" value="<?php echo $profile['last_name'] ?? ''; ?>" required>
                                    </div>
                                </div>
                                
                                <div class="form-group">
                                    <label for="phone">Phone Number</label>
                                    <input type="tel" id="phone" name="phone" value="<?php echo $profile['phone'] ?? ''; ?>">
                                </div>
                                
                                <div class="form-group">
                                    <label for="address">Address</label>
                                    <input type="text" id="address" name="address" value="<?php echo $profile['address'] ?? ''; ?>">
                                </div>
                                
                                <div class="form-row">
                                    <div class="form-group">
                                        <label for="city">City</label>
                                        <input type="text" id="city" name="city" value="<?php echo $profile['city'] ?? ''; ?>">
                                    </div>
                                    
                                    <div class="form-group">
                                        <label for="state">State</label>
                                        <input type="text" id="state" name="state" value="<?php echo $profile['state'] ?? ''; ?>">
                                    </div>
                                </div>
                                
                                <div class="form-row">
                                    <div class="form-group">
                                        <label for="zip_code">ZIP Code</label>
                                        <input type="text" id="zip_code" name="zip_code" value="<?php echo $profile['zip_code'] ?? ''; ?>">
                                    </div>
                                    
                                    <div class="form-group">
                                        <label for="country">Country</label>
                                        <input type="text" id="country" name="country" value="<?php echo $profile['country'] ?? ''; ?>">
                                    </div>
                                </div>
                                
                                <div class="form-group">
                                    <label for="skills">Skills</label>
                                    <textarea id="skills" name="skills" placeholder="Enter your skills separated by commas"><?php echo $profile['skills'] ?? ''; ?></textarea>
                                </div>
                                
                                <div class="form-group">
                                    <label for="experience">Work Experience</label>
                                    <textarea id="experience" name="experience" placeholder="Describe your work experience"><?php echo $profile['experience'] ?? ''; ?></textarea>
                                </div>
                                
                                <div class="form-group">
                                    <label for="education">Education</label>
                                    <textarea id="education" name="education" placeholder="Describe your educational background"><?php echo $profile['education'] ?? ''; ?></textarea>
                                </div>
                                
                                <button type="submit" name="update_profile" class="btn">Update Profile</button>
                            </form>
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