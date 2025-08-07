<?php
// Add Fake Jobs Script
// This script will automatically add fake jobs to your database

// Include database connection
require_once 'db.php';

echo "<!DOCTYPE html>
<html lang='en'>
<head>
    <meta charset='UTF-8'>
    <meta name='viewport' content='width=device-width, initial-scale=1.0'>
    <title>Add Fake Jobs - JobPortal Pro</title>
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            max-width: 800px;
            margin: 50px auto;
            padding: 20px;
            background: #f8fafc;
        }
        .container {
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        }
        .success { color: #059669; background: #d1fae5; padding: 15px; border-radius: 8px; margin: 10px 0; }
        .error { color: #dc2626; background: #fee2e2; padding: 15px; border-radius: 8px; margin: 10px 0; }
        .info { color: #1d4ed8; background: #dbeafe; padding: 15px; border-radius: 8px; margin: 10px 0; }
        .job-item {
            background: #f9fafb;
            padding: 15px;
            margin: 10px 0;
            border-radius: 8px;
            border-left: 4px solid #3b82f6;
        }
        .btn {
            background: #3b82f6;
            color: white;
            padding: 12px 24px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-size: 16px;
            margin: 10px 5px;
        }
        .btn:hover { background: #2563eb; }
        .btn-danger { background: #dc2626; }
        .btn-danger:hover { background: #b91c1c; }
    </style>
</head>
<body>
    <div class='container'>
        <h1>🚀 Add Fake Jobs to JobPortal Pro</h1>";

// Check if form is submitted
if(isset($_POST['add_jobs'])) {
    
    try {
        // Step 1: Create fake employer user
        $employerUsername = 'techcorp_hr';
        $employerEmail = 'hr@techcorp.com';
        $hashedPassword = password_hash('password123', PASSWORD_DEFAULT);
        
        // Check if employer already exists
        $checkEmployer = "SELECT user_id FROM users WHERE username = '$employerUsername' OR email = '$employerEmail'";
        $employerResult = $conn->query($checkEmployer);
        
        if($employerResult && $employerResult->num_rows > 0) {
            $employer = $employerResult->fetch_assoc();
            $employerId = $employer['user_id'];
            echo "<div class='info'>✅ Using existing employer (ID: $employerId)</div>";
        } else {
            // Create new employer
            $createEmployer = "INSERT INTO users (username, email, password, user_type, created_at) 
                              VALUES ('$employerUsername', '$employerEmail', '$hashedPassword', 'employer', NOW())";
            
            if($conn->query($createEmployer)) {
                $employerId = $conn->insert_id;
                echo "<div class='success'>✅ Created new employer (ID: $employerId)</div>";
            } else {
                throw new Exception("Failed to create employer: " . $conn->error);
            }
        }
        
        // Step 2: Create/Update employer profile
        $companyName = 'TechCorp Solutions';
        $companyDesc = 'Leading technology solutions provider specializing in software development and digital transformation. We are committed to innovation and excellence in everything we do.';
        $industry = 'Technology';
        $companySize = '100-500 employees';
        $website = 'https://techcorp.com';
        $location = 'New York, NY';
        
        $profileQuery = "INSERT INTO employer_profiles (user_id, company_name, company_description, industry, company_size, website, location) 
                        VALUES ($employerId, '$companyName', '$companyDesc', '$industry', '$companySize', '$website', '$location')
                        ON DUPLICATE KEY UPDATE 
                        company_name = VALUES(company_name),
                        company_description = VALUES(company_description),
                        industry = VALUES(industry),
                        company_size = VALUES(company_size),
                        website = VALUES(website),
                        location = VALUES(location)";
        
        if($conn->query($profileQuery)) {
            echo "<div class='success'>✅ Employer profile updated successfully</div>";
        } else {
            throw new Exception("Failed to update employer profile: " . $conn->error);
        }
        
        // Step 3: Ensure job categories exist
        $categories = [
            'Software Development',
            'Marketing', 
            'Data Science',
            'Design',
            'Sales',
            'Customer Support',
            'Human Resources',
            'Finance'
        ];
        
        foreach($categories as $category) {
            $catQuery = "INSERT INTO job_categories (category_name) VALUES ('$category') 
                        ON DUPLICATE KEY UPDATE category_name = category_name";
            $conn->query($catQuery);
        }
        echo "<div class='success'>✅ Job categories ensured</div>";
        
        // Step 4: Get category IDs
        $getSoftwareCat = "SELECT category_id FROM job_categories WHERE category_name = 'Software Development' LIMIT 1";
        $softwareResult = $conn->query($getSoftwareCat);
        $softwareCategoryId = $softwareResult->fetch_assoc()['category_id'];
        
        $getMarketingCat = "SELECT category_id FROM job_categories WHERE category_name = 'Marketing' LIMIT 1";
        $marketingResult = $conn->query($getMarketingCat);
        $marketingCategoryId = $marketingResult->fetch_assoc()['category_id'];
        
        $getDataCat = "SELECT category_id FROM job_categories WHERE category_name = 'Data Science' LIMIT 1";
        $dataResult = $conn->query($getDataCat);
        $dataCategoryId = $dataResult->fetch_assoc()['category_id'];
        
        $getDesignCat = "SELECT category_id FROM job_categories WHERE category_name = 'Design' LIMIT 1";
        $designResult = $conn->query($getDesignCat);
        $designCategoryId = $designResult->fetch_assoc()['category_id'];
        
        $getSalesCat = "SELECT category_id FROM job_categories WHERE category_name = 'Sales' LIMIT 1";
        $salesResult = $conn->query($getSalesCat);
        $salesCategoryId = $salesResult->fetch_assoc()['category_id'];
        
        // Step 5: Define fake jobs
        $fakeJobs = [
            [
                'title' => 'Senior Software Developer',
                'description' => 'We are seeking a talented Senior Software Developer to join our dynamic engineering team. You will be responsible for designing, developing, and maintaining high-quality software solutions that drive our business forward. This is an exciting opportunity to work with cutting-edge technologies and mentor junior developers.',
                'responsibilities' => "• Design and develop scalable software applications using modern technologies\n• Collaborate with cross-functional teams including product managers, designers, and QA\n• Mentor junior developers and conduct code reviews\n• Participate in technical architecture decisions and system design\n• Write clean, maintainable, and well-documented code\n• Troubleshoot and debug complex issues\n• Stay updated with industry best practices and emerging technologies",
                'requirements' => "• 5+ years of experience in software development\n• Proficiency in JavaScript, Python, Java, or similar languages\n• Experience with modern frameworks (React, Node.js, Django, Spring Boot)\n• Knowledge of database design and SQL\n• Experience with version control systems (Git)\n• Strong problem-solving and analytical skills\n• Excellent communication and teamwork abilities\n• Experience with cloud platforms (AWS, Azure, GCP) is a plus",
                'category_id' => $softwareCategoryId,
                'job_type' => 'Full-time',
                'location' => 'New York, NY',
                'salary_min' => 80000,
                'salary_max' => 120000,
                'experience_required' => '5+ years',
                'education_required' => "Bachelor's degree in Computer Science, Software Engineering, or related field",
                'is_featured' => 1
            ],
            [
                'title' => 'Marketing Manager',
                'description' => 'Join our marketing team as a Marketing Manager and play a key role in driving our brand growth and customer acquisition strategies. You will lead marketing initiatives, manage campaigns, and work closely with our sales and product teams to achieve business objectives. This role offers excellent opportunities for career advancement and professional growth.',
                'responsibilities' => "• Develop and execute comprehensive marketing strategies\n• Manage digital marketing campaigns across multiple channels\n• Analyze market trends, competitor activities, and customer insights\n• Lead and mentor a team of marketing professionals\n• Collaborate with sales and product teams to align marketing efforts\n• Monitor and report on marketing performance metrics\n• Manage marketing budget and ROI optimization\n• Oversee content creation and brand messaging",
                'requirements' => "• 3+ years of marketing experience in a similar role\n• Experience with digital marketing tools and platforms\n• Strong analytical skills and data-driven decision making\n• Excellent communication and presentation skills\n• Leadership experience and team management abilities\n• Knowledge of SEO, SEM, social media marketing\n• Experience with marketing automation tools\n• Bachelor's degree in Marketing, Business, or related field",
                'category_id' => $marketingCategoryId,
                'job_type' => 'Full-time',
                'location' => 'Remote',
                'salary_min' => 65000,
                'salary_max' => 95000,
                'experience_required' => '3+ years',
                'education_required' => "Bachelor's degree in Marketing, Business Administration, or related field",
                'is_featured' => 0
            ],
            [
                'title' => 'Data Scientist',
                'description' => 'We are looking for a skilled Data Scientist to join our analytics team. You will be responsible for analyzing complex data sets, building predictive models, and providing actionable insights to drive business decisions. This role combines technical expertise with business acumen to solve real-world problems.',
                'responsibilities' => "• Analyze large datasets to identify trends and patterns\n• Develop and implement machine learning models\n• Create data visualizations and reports for stakeholders\n• Collaborate with business teams to understand requirements\n• Design and conduct A/B tests and experiments\n• Build predictive models for business forecasting\n• Present findings and recommendations to leadership\n• Maintain and optimize data pipelines",
                'requirements' => "• 2+ years of experience in data science or analytics\n• Proficiency in Python, R, or similar programming languages\n• Experience with machine learning libraries (scikit-learn, TensorFlow, PyTorch)\n• Strong statistical analysis and mathematical skills\n• Experience with SQL and database systems\n• Knowledge of data visualization tools (Tableau, Power BI)\n• Excellent problem-solving and critical thinking abilities\n• Master's degree in Data Science, Statistics, or related field preferred",
                'category_id' => $dataCategoryId,
                'job_type' => 'Full-time',
                'location' => 'San Francisco, CA',
                'salary_min' => 90000,
                'salary_max' => 130000,
                'experience_required' => '2+ years',
                'education_required' => "Master's degree in Data Science, Statistics, Computer Science, or related field",
                'is_featured' => 1
            ],
            [
                'title' => 'UI/UX Designer',
                'description' => 'Join our creative team as a UI/UX Designer and help create exceptional user experiences. You will be responsible for designing intuitive and visually appealing interfaces that enhance user engagement and satisfaction. This role offers the opportunity to work on exciting projects and grow your design skills.',
                'responsibilities' => "• Design user interfaces for web and mobile applications\n• Conduct user research and usability testing\n• Create wireframes, prototypes, and high-fidelity designs\n• Collaborate with developers and product managers\n• Develop design systems and style guides\n• Ensure designs are accessible and user-friendly\n• Iterate on designs based on user feedback\n• Stay updated with design trends and best practices",
                'requirements' => "• 2+ years of experience in UI/UX design\n• Proficiency in design tools (Figma, Sketch, Adobe Creative Suite)\n• Strong understanding of user-centered design principles\n• Experience with prototyping tools (InVision, Framer)\n• Knowledge of web technologies and design systems\n• Excellent visual design and typography skills\n• Strong communication and collaboration abilities\n• Portfolio demonstrating UI/UX work",
                'category_id' => $designCategoryId,
                'job_type' => 'Contract',
                'location' => 'Los Angeles, CA',
                'salary_min' => 70000,
                'salary_max' => 100000,
                'experience_required' => '2+ years',
                'education_required' => "Bachelor's degree in Design, Human-Computer Interaction, or related field",
                'is_featured' => 0
            ],
            [
                'title' => 'Sales Representative',
                'description' => 'We are seeking a motivated Sales Representative to join our sales team. You will be responsible for generating new business opportunities, building relationships with clients, and achieving sales targets. This role offers competitive compensation and excellent growth opportunities.',
                'responsibilities' => "• Prospect and generate new business opportunities\n• Build and maintain relationships with potential clients\n• Conduct product demonstrations and presentations\n• Negotiate contracts and close sales deals\n• Meet and exceed monthly sales targets\n• Collaborate with marketing and product teams\n• Maintain accurate sales records and reports\n• Attend industry events and networking opportunities",
                'requirements' => "• 1+ years of sales experience, preferably in technology\n• Strong communication and presentation skills\n• Proven track record of meeting sales targets\n• Excellent negotiation and closing abilities\n• Self-motivated and results-oriented\n• Experience with CRM systems (Salesforce preferred)\n• Ability to work independently and as part of a team\n• Bachelor's degree in Business, Marketing, or related field",
                'category_id' => $salesCategoryId,
                'job_type' => 'Full-time',
                'location' => 'Chicago, IL',
                'salary_min' => 45000,
                'salary_max' => 75000,
                'experience_required' => '1+ years',
                'education_required' => "Bachelor's degree in Business, Marketing, or related field",
                'is_featured' => 0
            ]
        ];
        
        // Step 6: Insert fake jobs
        $jobsAdded = 0;
        foreach($fakeJobs as $job) {
            $insertJob = "INSERT INTO jobs (
                employer_id, title, description, responsibilities, requirements, 
                category_id, job_type, location, salary_min, salary_max, 
                experience_required, education_required, is_featured, is_active, 
                posted_at, expires_at
            ) VALUES (
                $employerId,
                '" . $conn->real_escape_string($job['title']) . "',
                '" . $conn->real_escape_string($job['description']) . "',
                '" . $conn->real_escape_string($job['responsibilities']) . "',
                '" . $conn->real_escape_string($job['requirements']) . "',
                " . $job['category_id'] . ",
                '" . $conn->real_escape_string($job['job_type']) . "',
                '" . $conn->real_escape_string($job['location']) . "',
                " . $job['salary_min'] . ",
                " . $job['salary_max'] . ",
                '" . $conn->real_escape_string($job['experience_required']) . "',
                '" . $conn->real_escape_string($job['education_required']) . "',
                " . $job['is_featured'] . ",
                1,
                NOW(),
                DATE_ADD(NOW(), INTERVAL 60 DAY)
            )";
            
            if($conn->query($insertJob)) {
                $jobsAdded++;
                echo "<div class='job-item'>
                    <strong>✅ Added:</strong> {$job['title']} - {$job['location']} - \${$job['salary_min']}-\${$job['salary_max']}
                </div>";
            } else {
                echo "<div class='error'>❌ Failed to add job: {$job['title']} - " . $conn->error . "</div>";
            }
        }
        
        echo "<div class='success'>
            <h3>🎉 Success!</h3>
            <p><strong>$jobsAdded fake jobs</strong> have been successfully added to your database!</p>
            <p>Users can now browse and apply to these jobs on your JobPortal Pro website.</p>
        </div>";
        
        // Step 7: Show summary
        $summaryQuery = "SELECT 
            j.job_id,
            j.title,
            j.job_type,
            j.location,
            CONCAT('$', FORMAT(j.salary_min, 0), ' - $', FORMAT(j.salary_max, 0)) as salary_range,
            c.category_name,
            CASE WHEN j.is_featured = 1 THEN 'Yes' ELSE 'No' END as featured
        FROM jobs j
        LEFT JOIN job_categories c ON j.category_id = c.category_id
        WHERE j.employer_id = $employerId
        ORDER BY j.posted_at DESC";
        
        $summaryResult = $conn->query($summaryQuery);
        
        if($summaryResult && $summaryResult->num_rows > 0) {
            echo "<h3>📋 Added Jobs Summary:</h3>";
            while($job = $summaryResult->fetch_assoc()) {
                echo "<div class='job-item'>
                    <strong>{$job['title']}</strong><br>
                    📍 {$job['location']} | 💼 {$job['job_type']} | 💰 {$job['salary_range']}<br>
                    🏷️ {$job['category_name']} | ⭐ Featured: {$job['featured']}
                </div>";
            }
        }
        
    } catch(Exception $e) {
        echo "<div class='error'>❌ Error: " . $e->getMessage() . "</div>";
    }
    
} else {
    // Show the form
    echo "<div class='info'>
        <h3>📝 What this script will do:</h3>
        <ul>
            <li>Create a fake employer (TechCorp Solutions)</li>
            <li>Add 8 job categories if they don't exist</li>
            <li>Add 5 professional fake jobs with detailed descriptions</li>
            <li>Make jobs available for users to browse and apply</li>
        </ul>
    </div>
    
    <form method='POST'>
        <button type='submit' name='add_jobs' class='btn'>🚀 Add Fake Jobs Now</button>
    </form>
    
    <div style='margin-top: 30px;'>
        <a href='index.php' class='btn'>🏠 Back to Home</a>
        <a href='jobs.php' class='btn'>🔍 View All Jobs</a>
    </div>";
}

echo "</div></body></html>";
?>
