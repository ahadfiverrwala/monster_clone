<?php
// Database connection parameters
$host = "localhost";
$username = "ulv23p3ydjjgp";
$password = "ot3ojhud8wjx";
$database = "dbrnuxrhtz4ron";

// Create connection
$conn = new mysqli($host, $username, $password, $database);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Set character set
$conn->set_charset("utf8mb4");

// Function to sanitize input data
function sanitize($conn, $data) {
    return mysqli_real_escape_string($conn, trim($data));
}

// Function to hash passwords
function hashPassword($password) {
    return password_hash($password, PASSWORD_DEFAULT);
}

// Function to verify passwords
function verifyPassword($password, $hash) {
    return password_verify($password, $hash);
}

// Function to check if user is logged in
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

// Function to check if user is an employer
function isEmployer() {
    return isset($_SESSION['user_type']) && $_SESSION['user_type'] == 'employer';
}

// Function to check if user is a job seeker
function isJobSeeker() {
    return isset($_SESSION['user_type']) && $_SESSION['user_type'] == 'job_seeker';
}

// Function to redirect using JavaScript
function jsRedirect($url) {
    echo "<script>window.location.href = '$url';</script>";
    exit;
}

// Function to display error message
function showError($message) {
    return "<div class='error-message'>$message</div>";
}

// Function to display success message
function showSuccess($message) {
    return "<div class='success-message'>$message</div>";
}

// Function to generate random string for file names
function generateRandomString($length = 10) {
    $characters = '0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ';
    $randomString = '';
    for ($i = 0; $i < $length; $i++) {
        $randomString .= $characters[rand(0, strlen($characters) - 1)];
    }
    return $randomString;
}

// Function to format date
function formatDate($date) {
    return date("M d, Y", strtotime($date));
}

// Function to get user data
function getUserData($conn, $userId) {
    $userId = (int)$userId;
    $query = "SELECT * FROM users WHERE user_id = $userId";
    $result = $conn->query($query);
    
    if ($result && $result->num_rows > 0) {
        return $result->fetch_assoc();
    }
    
    return null;
}

// Function to get employer profile
function getEmployerProfile($conn, $userId) {
    $userId = (int)$userId;
    $query = "SELECT * FROM employer_profiles WHERE user_id = $userId";
    $result = $conn->query($query);
    
    if ($result && $result->num_rows > 0) {
        return $result->fetch_assoc();
    }
    
    return null;
}

// Function to get job seeker profile
function getJobSeekerProfile($conn, $userId) {
    $userId = (int)$userId;
    $query = "SELECT * FROM job_seeker_profiles WHERE user_id = $userId";
    $result = $conn->query($query);
    
    if ($result && $result->num_rows > 0) {
        return $result->fetch_assoc();
    }
    
    return null;
}

// Function to get unread message count
function getUnreadMessageCount($conn, $userId) {
    $userId = (int)$userId;
    $query = "SELECT COUNT(*) as count FROM messages WHERE receiver_id = $userId AND is_read = 0";
    $result = $conn->query($query);
    
    if ($result && $result->num_rows > 0) {
        $row = $result->fetch_assoc();
        return $row['count'];
    }
    
    return 0;
}

// Function to get unread notification count
function getUnreadNotificationCount($conn, $userId) {
    $userId = (int)$userId;
    $query = "SELECT COUNT(*) as count FROM notifications WHERE user_id = $userId AND is_read = 0";
    $result = $conn->query($query);
    
    if ($result && $result->num_rows > 0) {
        $row = $result->fetch_assoc();
        return $row['count'];
    }
    
    return 0;
}
?>