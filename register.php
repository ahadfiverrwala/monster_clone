<?php
session_start();
require_once 'db.php';

// Redirect if already logged in
if(isset($_SESSION['user_id'])) {
    if($_SESSION['user_type'] == 'employer') {
        jsRedirect('employer-dashboard.php');
    } else {
        jsRedirect('job-seeker-dashboard.php');
    }
    exit;
}

$userType = isset($_GET['type']) ? $_GET['type'] : 'job_seeker';
$error = '';
$success = '';

if($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = sanitize($conn, $_POST['username']);
    $email = sanitize($conn, $_POST['email']);
    $password = $_POST['password'];
    $confirmPassword = $_POST['confirm_password'];
    $type = sanitize($conn, $_POST['user_type']);
    
    // Validate input
    if(empty($username) || empty($email) || empty($password) || empty($confirmPassword)) {
        $error = "All fields are required";
    } elseif($password != $confirmPassword) {
        $error = "Passwords do not match";
    } elseif(strlen($password) < 6) {
        $error = "Password must be at least 6 characters long";
    } else {
        // Check if username or email already exists
        $checkQuery = "SELECT * FROM users WHERE username = '$username' OR email = '$email'";
        $checkResult = $conn->query($checkQuery);
        
        if($checkResult && $checkResult->num_rows > 0) {
            $error = "Username or email already exists";
        } else {
            // Hash password
            $hashedPassword = hashPassword($password);
            
            // Insert user
            $insertQuery = "INSERT INTO users (username, email, password, user_type) VALUES ('$username', '$email', '$hashedPassword', '$type')";
            
            if($conn->query($insertQuery)) {
                $userId = $conn->insert_id;
                
                // Create profile based on user type
                if($type == 'employer') {
                    $companyName = sanitize($conn, $_POST['company_name']);
                    $insertProfileQuery = "INSERT INTO employer_profiles (user_id, company_name) VALUES ($userId, '$companyName')";
                    $conn->query($insertProfileQuery);
                } else {
                    $firstName = sanitize($conn, $_POST['first_name']);
                    $lastName = sanitize($conn, $_POST['last_name']);
                    $insertProfileQuery = "INSERT INTO job_seeker_profiles (user_id, first_name, last_name) VALUES ($userId, '$firstName', '$lastName')";
                    $conn->query($insertProfileQuery);
                }
                
                $success = "Registration successful! You can now login.";
                
                // Redirect to login page after 2 seconds
                echo "<script>
                    setTimeout(function() {
                        window.location.href = 'login.php';
                    }, 2000);
                </script>";
            } else {
                $error = "Registration failed: " . $conn->error;
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - JobPortal Pro</title>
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
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 2rem 1rem;
        }

        .register-container {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 1.5rem;
            box-shadow: var(--shadow-xl);
            overflow: hidden;
            width: 100%;
            max-width: 600px;
            position: relative;
        }

        .register-header {
            background: linear-gradient(135deg, var(--primary-color), var(--primary-dark));
            color: white;
            padding: 2.5rem 2rem;
            text-align: center;
            position: relative;
            overflow: hidden;
        }

        .register-header::before {
            content: '';
            position: absolute;
            top: -50%;
            left: -50%;
            width: 200%;
            height: 200%;
            background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100"><circle cx="50" cy="50" r="2" fill="rgba(255,255,255,0.1)"/></svg>');
            background-size: 20px 20px;
            animation: float 20s infinite linear;
        }

        @keyframes float {
            0% { transform: translate(0, 0) rotate(0deg); }
            100% { transform: translate(20px, 20px) rotate(360deg); }
        }

        .logo {
            font-size: 2rem;
            font-weight: 800;
            margin-bottom: 0.5rem;
            position: relative;
            z-index: 2;
        }

        .logo i {
            margin-right: 0.5rem;
            color: var(--secondary-color);
        }

        .register-header h1 {
            font-size: 1.5rem;
            font-weight: 600;
            margin-bottom: 0.5rem;
            position: relative;
            z-index: 2;
        }

        .register-header p {
            opacity: 0.9;
            position: relative;
            z-index: 2;
        }

        .register-form {
            padding: 2.5rem 2rem;
        }

        .form-group {
            margin-bottom: 1.5rem;
        }

        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 600;
            color: var(--text-dark);
            font-size: 0.875rem;
        }

        .form-group input,
        .form-group select {
            width: 100%;
            padding: 1rem 1.25rem;
            border: 2px solid var(--border-color);
            border-radius: 0.75rem;
            font-size: 1rem;
            transition: all 0.3s ease;
            background: white;
        }

        .form-group input:focus,
        .form-group select:focus {
            outline: none;
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.1);
        }

        .input-icon {
            position: relative;
        }

        .input-icon i {
            position: absolute;
            left: 1rem;
            top: 50%;
            transform: translateY(-50%);
            color: var(--text-light);
            z-index: 2;
        }

        .input-icon input {
            padding-left: 3rem;
        }

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1rem;
        }

        .user-type-selector {
            display: flex;
            gap: 1rem;
            margin-bottom: 1.5rem;
        }

        .type-option {
            flex: 1;
            padding: 1rem;
            border: 2px solid var(--border-color);
            border-radius: 0.75rem;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s ease;
            background: white;
        }

        .type-option:hover {
            border-color: var(--primary-color);
            transform: translateY(-2px);
        }

        .type-option.active {
            border-color: var(--primary-color);
            background: linear-gradient(135deg, var(--primary-color), var(--primary-dark));
            color: white;
        }

        .type-option i {
            font-size: 1.5rem;
            margin-bottom: 0.5rem;
            display: block;
        }

        .type-option h3 {
            font-size: 1rem;
            font-weight: 600;
            margin-bottom: 0.25rem;
        }

        .type-option p {
            font-size: 0.875rem;
            opacity: 0.8;
        }

        .btn {
            width: 100%;
            padding: 1rem 1.5rem;
            background: linear-gradient(135deg, var(--primary-color), var(--primary-dark));
            color: white;
            border: none;
            border-radius: 0.75rem;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
        }

        .btn:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-lg);
        }

        .btn:active {
            transform: translateY(0);
        }

        .error-message {
            background: #fef2f2;
            border: 1px solid #fecaca;
            color: #dc2626;
            padding: 1rem;
            border-radius: 0.75rem;
            margin-bottom: 1.5rem;
            font-size: 0.875rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .success-message {
            background: #f0fdf4;
            border: 1px solid #bbf7d0;
            color: #16a34a;
            padding: 1rem;
            border-radius: 0.75rem;
            margin-bottom: 1.5rem;
            font-size: 0.875rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .register-footer {
            text-align: center;
            padding: 1.5rem 2rem;
            border-top: 1px solid var(--border-color);
            background: var(--bg-light);
        }

        .register-footer p {
            color: var(--text-light);
            margin-bottom: 1rem;
        }

        .register-footer a {
            color: var(--primary-color);
            font-weight: 600;
            text-decoration: none;
            transition: color 0.3s ease;
        }

        .register-footer a:hover {
            color: var(--primary-dark);
        }

        .back-home {
            position: absolute;
            top: 1rem;
            left: 1rem;
            color: white;
            text-decoration: none;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            transition: all 0.3s ease;
            z-index: 10;
        }

        .back-home:hover {
            transform: translateX(-5px);
        }

        /* Loading state */
        .btn.loading {
            pointer-events: none;
        }

        .btn.loading .loading-spinner {
            display: inline-block;
            width: 16px;
            height: 16px;
            border: 2px solid rgba(255, 255, 255, 0.3);
            border-radius: 50%;
            border-top-color: white;
            animation: spin 1s ease-in-out infinite;
        }

        @keyframes spin {
            to { transform: rotate(360deg); }
        }

        /* Responsive Design */
        @media (max-width: 640px) {
            .register-container {
                margin: 1rem;
                border-radius: 1rem;
            }

            .register-header,
            .register-form {
                padding: 2rem 1.5rem;
            }

            .register-footer {
                padding: 1.5rem;
            }

            .form-row {
                grid-template-columns: 1fr;
            }

            .user-type-selector {
                flex-direction: column;
            }
        }

        /* Animation */
        .register-container {
            animation: slideInUp 0.6s ease-out;
        }

        @keyframes slideInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
    </style>
</head>
<body>
    <a href="index.php" class="back-home">
        <i class="fas fa-arrow-left"></i>
        Back to Home
    </a>

    <div class="register-container">
        <div class="register-header">
            <div class="logo">
                <i class="fas fa-briefcase"></i>
                JobPortal<span style="color: var(--secondary-color);">Pro</span>
            </div>
            <h1>Create Your Account</h1>
            <p>Join thousands of professionals and employers</p>
        </div>

        <form class="register-form" method="POST" action="">
            <?php if($error): ?>
                <div class="error-message">
                    <i class="fas fa-exclamation-circle"></i>
                    <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>

            <?php if($success): ?>
                <div class="success-message">
                    <i class="fas fa-check-circle"></i>
                    <?php echo htmlspecialchars($success); ?>
                </div>
            <?php endif; ?>

            <div class="user-type-selector">
                <div class="type-option <?php echo $userType == 'job_seeker' ? 'active' : ''; ?>" data-type="job_seeker">
                    <i class="fas fa-user"></i>
                    <h3>Job Seeker</h3>
                    <p>Find your dream job</p>
                </div>
                <div class="type-option <?php echo $userType == 'employer' ? 'active' : ''; ?>" data-type="employer">
                    <i class="fas fa-building"></i>
                    <h3>Employer</h3>
                    <p>Hire top talent</p>
                </div>
            </div>

            <input type="hidden" name="user_type" id="user_type" value="<?php echo $userType; ?>">

            <div class="form-row">
                <div class="form-group">
                    <label for="username">Username</label>
                    <div class="input-icon">
                        <i class="fas fa-user"></i>
                        <input type="text" id="username" name="username" placeholder="Choose a username" required>
                    </div>
                </div>
                <div class="form-group">
                    <label for="email">Email</label>
                    <div class="input-icon">
                        <i class="fas fa-envelope"></i>
                        <input type="email" id="email" name="email" placeholder="Enter your email" required>
                    </div>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="password">Password</label>
                    <div class="input-icon">
                        <i class="fas fa-lock"></i>
                        <input type="password" id="password" name="password" placeholder="Create a password" required>
                    </div>
                </div>
                <div class="form-group">
                    <label for="confirm_password">Confirm Password</label>
                    <div class="input-icon">
                        <i class="fas fa-lock"></i>
                        <input type="password" id="confirm_password" name="confirm_password" placeholder="Confirm your password" required>
                    </div>
                </div>
            </div>

            <div id="job-seeker-fields" class="<?php echo $userType == 'job_seeker' ? '' : 'hidden'; ?>">
                <div class="form-row">
                    <div class="form-group">
                        <label for="first_name">First Name</label>
                        <div class="input-icon">
                            <i class="fas fa-user"></i>
                            <input type="text" id="first_name" name="first_name" placeholder="Enter your first name">
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="last_name">Last Name</label>
                        <div class="input-icon">
                            <i class="fas fa-user"></i>
                            <input type="text" id="last_name" name="last_name" placeholder="Enter your last name">
                        </div>
                    </div>
                </div>
            </div>

            <div id="employer-fields" class="<?php echo $userType == 'employer' ? '' : 'hidden'; ?>">
                <div class="form-group">
                    <label for="company_name">Company Name</label>
                    <div class="input-icon">
                        <i class="fas fa-building"></i>
                        <input type="text" id="company_name" name="company_name" placeholder="Enter your company name">
                    </div>
                </div>
            </div>

            <button type="submit" class="btn" id="registerBtn">
                <i class="fas fa-user-plus"></i>
                <span>Create Account</span>
                <div class="loading-spinner" style="display: none;"></div>
            </button>
        </form>

        <div class="register-footer">
            <p>Already have an account? <a href="login.php">Sign in here</a></p>
            <p><a href="index.php">Back to Homepage</a></p>
        </div>
    </div>

    <script>
        // User type selector
        document.querySelectorAll('.type-option').forEach(option => {
            option.addEventListener('click', function() {
                const type = this.dataset.type;
                document.getElementById('user_type').value = type;
                
                // Update active state
                document.querySelectorAll('.type-option').forEach(opt => opt.classList.remove('active'));
                this.classList.add('active');
                
                // Show/hide fields
                if (type === 'job_seeker') {
                    document.getElementById('job-seeker-fields').classList.remove('hidden');
                    document.getElementById('employer-fields').classList.add('hidden');
                } else {
                    document.getElementById('job-seeker-fields').classList.add('hidden');
                    document.getElementById('employer-fields').classList.remove('hidden');
                }
            });
        });

        // Form submission with loading state
        document.querySelector('.register-form').addEventListener('submit', function(e) {
            const btn = document.getElementById('registerBtn');
            const span = btn.querySelector('span');
            const spinner = btn.querySelector('.loading-spinner');
            const icon = btn.querySelector('i');

            btn.classList.add('loading');
            span.textContent = 'Creating Account...';
            icon.style.display = 'none';
            spinner.style.display = 'inline-block';
        });

        // Input focus effects
        document.querySelectorAll('input').forEach(input => {
            input.addEventListener('focus', function() {
                this.parentElement.style.transform = 'scale(1.02)';
            });

            input.addEventListener('blur', function() {
                this.parentElement.style.transform = 'scale(1)';
            });
        });

        // Password strength indicator (optional enhancement)
        const passwordInput = document.getElementById('password');
        passwordInput.addEventListener('input', function() {
            const password = this.value;
            const strength = calculatePasswordStrength(password);
            updatePasswordStrengthIndicator(strength);
        });

        function calculatePasswordStrength(password) {
            let strength = 0;
            if (password.length >= 6) strength++;
            if (password.match(/[a-z]/)) strength++;
            if (password.match(/[A-Z]/)) strength++;
            if (password.match(/[0-9]/)) strength++;
            if (password.match(/[^a-zA-Z0-9]/)) strength++;
            return strength;
        }

        function updatePasswordStrengthIndicator(strength) {
            // You can add visual feedback here
            console.log('Password strength:', strength);
        }
    </script>
</body>
</html>