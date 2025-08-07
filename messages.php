<?php
session_start();
require_once 'db.php';

// Check if user is logged in
if(!isset($_SESSION['user_id'])) {
    jsRedirect('login.php');
    exit;
}

$userId = (int)$_SESSION['user_id'];
$userType = $_SESSION['user_type'];
$error = '';
$success = '';

// Check if recipient is specified
if(!isset($_GET['user']) || empty($_GET['user'])) {
    // If no recipient specified, redirect to dashboard
    if($userType == 'employer') {
        jsRedirect('employer-dashboard.php?tab=messages');
    } else {
        jsRedirect('job-seeker-dashboard.php?tab=messages');
    }
    exit;
}

$recipientId = (int)$_GET['user'];

// Get recipient info
$recipientQuery = "SELECT u.*, 
                 CASE 
                    WHEN u.user_type = 'employer' THEN ep.company_name 
                    ELSE CONCAT(jsp.first_name, ' ', jsp.last_name) 
                 END as recipient_name 
                 FROM users u 
                 LEFT JOIN employer_profiles ep ON u.user_id = ep.user_id AND u.user_type = 'employer' 
                 LEFT JOIN job_seeker_profiles jsp ON u.user_id = jsp.user_id AND u.user_type = 'job_seeker' 
                 WHERE u.user_id = $recipientId";
$recipientResult = $conn->query($recipientQuery);

if(!$recipientResult || $recipientResult->num_rows == 0) {
    // Invalid recipient, redirect to dashboard
    if($userType == 'employer') {
        jsRedirect('employer-dashboard.php?tab=messages');
    } else {
        jsRedirect('job-seeker-dashboard.php?tab=messages');
    }
    exit;
}

$recipient = $recipientResult->fetch_assoc();

// Get user info
$userQuery = "SELECT u.*, 
             CASE 
                WHEN u.user_type = 'employer' THEN ep.company_name 
                ELSE CONCAT(jsp.first_name, ' ', jsp.last_name) 
             END as user_name 
             FROM users u 
             LEFT JOIN employer_profiles ep ON u.user_id = ep.user_id AND u.user_type = 'employer' 
             LEFT JOIN job_seeker_profiles jsp ON u.user_id = jsp.user_id AND u.user_type = 'job_seeker' 
             WHERE u.user_id = $userId";
$userResult = $conn->query($userQuery);
$user = $userResult->fetch_assoc();

// Get conversation
$conversationQuery = "SELECT m.*, 
                    CASE 
                        WHEN m.sender_id = $userId THEN 'sent' 
                        ELSE 'received' 
                    END as message_type 
                    FROM messages m 
                    WHERE (m.sender_id = $userId AND m.receiver_id = $recipientId) 
                    OR (m.sender_id = $recipientId AND m.receiver_id = $userId) 
                    ORDER BY m.sent_at ASC";
$conversation = $conn->query($conversationQuery);

// Mark messages as read
$markReadQuery = "UPDATE messages SET is_read = 1 WHERE sender_id = $recipientId AND receiver_id = $userId";
$conn->query($markReadQuery);

// Handle sending message
if(isset($_POST['send_message'])) {
    $messageText = sanitize($conn, $_POST['message_text']);
    
    if(empty($messageText)) {
        $error = "Message cannot be empty.";
    } else {
        // Insert message
        $insertQuery = "INSERT INTO messages (sender_id, receiver_id, message_text, sent_at, is_read) 
                       VALUES ($userId, $recipientId, '$messageText', NOW(), 0)";
        
        if($conn->query($insertQuery)) {
            $success = "Message sent successfully!";
            
            // Refresh conversation
            $conversation = $conn->query($conversationQuery);
        } else {
            $error = "Failed to send message: " . $conn->error;
        }
    }
}

// Get recent contacts
$contactsQuery = "SELECT DISTINCT 
                CASE 
                    WHEN m.sender_id = $userId THEN m.receiver_id 
                    ELSE m.sender_id 
                END as contact_id, 
                u.username, u.user_type, 
                CASE 
                    WHEN u.user_type = 'employer' THEN ep.company_name 
                    ELSE CONCAT(jsp.first_name, ' ', jsp.last_name) 
                END as contact_name, 
                (SELECT COUNT(*) FROM messages WHERE sender_id = contact_id AND receiver_id = $userId AND is_read = 0) as unread_count 
                FROM messages m 
                JOIN users u ON (u.user_id = m.sender_id OR u.user_id = m.receiver_id) AND u.user_id != $userId 
                LEFT JOIN employer_profiles ep ON u.user_id = ep.user_id AND u.user_type = 'employer' 
                LEFT JOIN job_seeker_profiles jsp ON u.user_id = jsp.user_id AND u.user_type = 'job_seeker' 
                WHERE m.sender_id = $userId OR m.receiver_id = $userId 
                GROUP BY contact_id 
                ORDER BY MAX(m.sent_at) DESC";
$contacts = $conn->query($contactsQuery);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Messages - JobPortal</title>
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
        
        /* Messages Section */
        .messages-section {
            padding: 40px 0;
        }
        
        .messages-container {
            display: flex;
            gap: 30px;
            background-color: white;
            border-radius: 8px;
            box-shadow: 0 3px 15px rgba(0, 0, 0, 0.1);
            overflow: hidden;
        }
        
        /* Contacts Sidebar */
        .contacts-sidebar {
            width: 300px;
            flex-shrink: 0;
            border-right: 1px solid #eee;
            overflow-y: auto;
            max-height: 700px;
        }
        
        .contacts-header {
            padding: 20px;
            border-bottom: 1px solid #eee;
            background-color: #f9f9f9;
        }
        
        .contacts-header h2 {
            font-size: 1.3rem;
            color: #333;
        }
        
        .contacts-list {
            list-style: none;
        }
        
        .contact-item {
            padding: 15px 20px;
            border-bottom: 1px solid #eee;
            cursor: pointer;
            transition: background-color 0.3s;
            display: flex;
            align-items: center;
            position: relative;
        }
        
        .contact-item:hover {
            background-color: #f5f5f5;
        }
        
        .contact-item.active {
            background-color: #e6f0ff;
            border-left: 4px solid #2557a7;
        }
        
        .contact-avatar {
            width: 40px;
            height: 40px;
            background-color: #e6f0ff;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-right: 15px;
            font-weight: bold;
            color: #2557a7;
            font-size: 1.2rem;
        }
        
        .contact-info {
            flex: 1;
        }
        
        .contact-name {
            font-weight: 600;
            color: #333;
            margin-bottom: 3px;
        }
        
        .contact-type {
            font-size: 0.85rem;
            color: #666;
        }
        
        .unread-badge {
            background-color: #ff6b6b;
            color: white;
            width: 20px;
            height: 20px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.75rem;
            font-weight: bold;
            position: absolute;
            top: 15px;
            right: 15px;
        }
        
        /* Chat Area */
        .chat-area {
            flex: 1;
            display: flex;
            flex-direction: column;
            max-height: 700px;
        }
        
        .chat-header {
            padding: 20px;
            border-bottom: 1px solid #eee;
            background-color: #f9f9f9;
            display: flex;
            align-items: center;
        }
        
        .chat-header-avatar {
            width: 40px;
            height: 40px;
            background-color: #e6f0ff;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-right: 15px;
            font-weight: bold;
            color: #2557a7;
            font-size: 1.2rem;
        }
        
        .chat-header-info h2 {
            font-size: 1.3rem;
            color: #333;
            margin-bottom: 3px;
        }
        
        .chat-header-info p {
            font-size: 0.9rem;
            color: #666;
        }
        
        .chat-messages {
            flex: 1;
            padding: 20px;
            overflow-y: auto;
            display: flex;
            flex-direction: column;
            gap: 15px;
        }
        
        .message {
            max-width: 70%;
            padding: 12px 15px;
            border-radius: 8px;
            position: relative;
        }
        
        .message.received {
            align-self: flex-start;
            background-color: #f0f0f0;
            border-bottom-left-radius: 0;
        }
        
        .message.sent {
            align-self: flex-end;
            background-color: #e6f0ff;
            color: #333;
            border-bottom-right-radius: 0;
        }
        
        .message-text {
            margin-bottom: 5px;
        }
        
        .message-time {
            font-size: 0.75rem;
            color: #666;
            text-align: right;
        }
        
        .chat-input {
            padding: 15px;
            border-top: 1px solid #eee;
            background-color: #f9f9f9;
        }
        
        .chat-form {
            display: flex;
            gap: 10px;
        }
        
        .chat-form textarea {
            flex: 1;
            padding: 12px 15px;
            border: 1px solid #ddd;
            border-radius: 4px;
            resize: none;
            height: 60px;
            font-size: 1rem;
            transition: border-color 0.3s;
        }
        
        .chat-form textarea:focus {
            border-color: #2557a7;
            outline: none;
        }
        
        .chat-form button {
            align-self: flex-end;
            height: 60px;
        }
        
        .no-messages {
            text-align: center;
            padding: 30px;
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
        @media (max-width: 992px) {
            .messages-container {
                flex-direction: column;
            }
            
            .contacts-sidebar {
                width: 100%;
                max-height: 300px;
                border-right: none;
                border-bottom: 1px solid #eee;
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
            
            .message {
                max-width: 85%;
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
                <?php if($userType == 'employer'): ?>
                    <a href="employer-dashboard.php" class="btn btn-outline">Dashboard</a>
                <?php else: ?>
                    <a href="job-seeker-dashboard.php" class="btn btn-outline">Dashboard</a>
                <?php endif; ?>
                <a href="logout.php" class="btn">Logout</a>
            </div>
        </div>
    </header>

    <!-- Messages Section -->
    <section class="messages-section">
        <div class="container">
            <div class="messages-container">
                <!-- Contacts Sidebar -->
                <div class="contacts-sidebar">
                    <div class="contacts-header">
                        <h2>Conversations</h2>
                    </div>
                    <ul class="contacts-list">
                        <?php if($contacts && $contacts->num_rows > 0): ?>
                            <?php while($contact = $contacts->fetch_assoc()): ?>
                                <li class="contact-item <?php echo $contact['contact_id'] == $recipientId ? 'active' : ''; ?>">
                                    <a href="messages.php?user=<?php echo $contact['contact_id']; ?>" style="display: flex; width: 100%;">
                                        <div class="contact-avatar">
                                            <?php echo substr($contact['contact_name'] ?? $contact['username'], 0, 1); ?>
                                        </div>
                                        <div class="contact-info">
                                            <div class="contact-name"><?php echo $contact['contact_name'] ?? $contact['username']; ?></div>
                                            <div class="contact-type"><?php echo ucfirst($contact['user_type']); ?></div>
                                        </div>
                                        <?php if($contact['unread_count'] > 0): ?>
                                            <div class="unread-badge"><?php echo $contact['unread_count']; ?></div>
                                        <?php endif; ?>
                                    </a>
                                </li>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <li class="contact-item">
                                <div class="contact-info">
                                    <div class="contact-name">No conversations yet</div>
                                </div>
                            </li>
                        <?php endif; ?>
                    </ul>
                </div>
                
                <!-- Chat Area -->
                <div class="chat-area">
                    <div class="chat-header">
                        <div class="chat-header-avatar">
                            <?php echo substr($recipient['recipient_name'] ?? $recipient['username'], 0, 1); ?>
                        </div>
                        <div class="chat-header-info">
                            <h2><?php echo $recipient['recipient_name'] ?? $recipient['username']; ?></h2>
                            <p><?php echo ucfirst($recipient['user_type']); ?></p>
                        </div>
                    </div>
                    
                    <div class="chat-messages" id="chat-messages">
                        <?php if($conversation && $conversation->num_rows > 0): ?>
                            <?php while($message = $conversation->fetch_assoc()): ?>
                                <div class="message <?php echo $message['message_type']; ?>">
                                    <div class="message-text"><?php echo nl2br($message['message_text']); ?></div>
                                    <div class="message-time"><?php echo date('M d, Y h:i A', strtotime($message['sent_at'])); ?></div>
                                </div>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <div class="no-messages">
                                <p>No messages yet. Start a conversation!</p>
                            </div>
                        <?php endif; ?>
                    </div>
                    
                    <div class="chat-input">
                        <?php if($error): ?>
                            <div class="error-message"><?php echo $error; ?></div>
                        <?php endif; ?>
                        
                        <?php if($success): ?>
                            <div class="success-message"><?php echo $success; ?></div>
                        <?php endif; ?>
                        
                        <form action="messages.php?user=<?php echo $recipientId; ?>" method="POST" class="chat-form">
                            <textarea name="message_text" placeholder="Type your message here..." required></textarea>
                            <button type="submit" name="send_message" class="btn">Send</button>
                        </form>
                    </div>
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

    <script>
        // Scroll to bottom of chat messages
        document.addEventListener('DOMContentLoaded', function() {
            var chatMessages = document.getElementById('chat-messages');
            chatMessages.scrollTop = chatMessages.scrollHeight;
        });
    </script>
</body>
</html>