<?php
// ========== pages/employer.php ==========
require_once 'db.php';

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Get current user
$isLoggedIn = isset($_SESSION['user_id']);
$currentUser = null;
$isEmployer = false;

if ($isLoggedIn) {
    try {
        $pdo = getDBConnection();
        $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        $currentUser = $stmt->fetch();
        $isEmployer = ($currentUser && $currentUser['role'] === 'employer');
    } catch(PDOException $e) {
        error_log("Error fetching user: " . $e->getMessage());
    }
}

// Handle Job Posting Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['post_job'])) {
    if (!$isLoggedIn) {
        $_SESSION['redirect_after_login'] = $_SERVER['REQUEST_URI'];
        header('Location: login.php');
        exit();
    }
    
    if (!$isEmployer) {
        $_SESSION['error'] = "Only employer accounts can post jobs. Please upgrade your account.";
        header('Location: employer.php');
        exit();
    }
    
    // Validate input
    $title = trim($_POST['job_title'] ?? '');
    $company = trim($_POST['company_name'] ?? '');
    $location = trim($_POST['job_location'] ?? '');
    $salary = trim($_POST['salary_range'] ?? '');
    $description = trim($_POST['job_description'] ?? '');
    $contactPerson = trim($_POST['contact_person'] ?? '');
    $contactPhone = trim($_POST['contact_phone'] ?? '');
    $skills = trim($_POST['skills_required'] ?? '');
    $vacancies = intval($_POST['vacancies'] ?? 1);
    $expiryDate = !empty($_POST['expiry_date']) ? $_POST['expiry_date'] : date('Y-m-d', strtotime('+30 days'));
    
    $errors = [];
    
    if (empty($title)) $errors[] = "Job title is required";
    if (empty($company)) $errors[] = "Company name is required";
    if (empty($location)) $errors[] = "Location is required";
    if (empty($description)) $errors[] = "Job description is required";
    if (empty($contactPhone)) $errors[] = "Contact number is required";
    
    if (empty($errors)) {
        try {
            $pdo = getDBConnection();
            $stmt = $pdo->prepare("
                INSERT INTO job_postings (employer_id, title, company_name, location, salary_range, description, requirements, contact_person, contact_phone, skills_required, vacancies, expiry_date, posted_date, is_active)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), 1)
            ");
            
            $stmt->execute([
                $_SESSION['user_id'],
                $title,
                $company,
                $location,
                $salary,
                $description,
                $description,
                $contactPerson,
                $contactPhone,
                $skills,
                $vacancies,
                $expiryDate
            ]);
            
            $_SESSION['success'] = "Job posted successfully! Your job listing is now live.";
            
        } catch(PDOException $e) {
            $_SESSION['error'] = "Failed to post job. Please try again.";
            error_log("Job posting error: " . $e->getMessage());
        }
    } else {
        $_SESSION['error'] = implode(", ", $errors);
    }
    
    header('Location: employer.php');
    exit();
}

// Handle Job Application
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['apply_job'])) {
    if (!$isLoggedIn) {
        $_SESSION['redirect_after_login'] = $_SERVER['REQUEST_URI'];
        header('Location: login.php');
        exit();
    }
    
    $jobId = intval($_POST['job_id']);
    $coverLetter = trim($_POST['cover_letter'] ?? '');
    
    try {
        $pdo = getDBConnection();
        
        // Check if already applied
        $checkStmt = $pdo->prepare("SELECT id FROM job_applications WHERE job_id = ? AND applicant_id = ?");
        $checkStmt->execute([$jobId, $_SESSION['user_id']]);
        
        if ($checkStmt->fetch()) {
            $_SESSION['error'] = "You have already applied for this position.";
        } else {
            $insertStmt = $pdo->prepare("
                INSERT INTO job_applications (job_id, applicant_id, cover_letter, application_date, status)
                VALUES (?, ?, ?, NOW(), 'pending')
            ");
            $insertStmt->execute([$jobId, $_SESSION['user_id'], $coverLetter]);
            
            $_SESSION['success'] = "Application submitted successfully! The employer will contact you soon.";
        }
    } catch(PDOException $e) {
        $_SESSION['error'] = "Failed to submit application. Please try again.";
        error_log("Job application error: " . $e->getMessage());
    }
    
    header('Location: employer.php');
    exit();
}

// Handle Job Delete (for employers)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_job']) && $isEmployer) {
    $jobId = intval($_POST['job_id']);
    
    try {
        $pdo = getDBConnection();
        $stmt = $pdo->prepare("DELETE FROM job_postings WHERE id = ? AND employer_id = ?");
        $stmt->execute([$jobId, $_SESSION['user_id']]);
        
        if ($stmt->rowCount() > 0) {
            $_SESSION['success'] = "Job posting deleted successfully.";
        } else {
            $_SESSION['error'] = "Job not found or you don't have permission to delete it.";
        }
    } catch(PDOException $e) {
        $_SESSION['error'] = "Failed to delete job.";
    }
    
    header('Location: employer.php');
    exit();
}

// Fetch all active job postings
try {
    $pdo = getDBConnection();
    $jobsStmt = $pdo->prepare("
        SELECT j.*, u.full_name as employer_name, u.email as employer_email,
               (SELECT COUNT(*) FROM job_applications WHERE job_id = j.id) as application_count
        FROM job_postings j
        JOIN users u ON j.employer_id = u.id
        WHERE j.is_active = 1 AND (j.expiry_date IS NULL OR j.expiry_date >= CURDATE())
        ORDER BY j.posted_date DESC
    ");
    $jobsStmt->execute();
    $jobs = $jobsStmt->fetchAll();
    
    // If user is employer, fetch their posted jobs
    $myJobs = [];
    if ($isEmployer) {
        $myJobsStmt = $pdo->prepare("
            SELECT j.*, 
                   (SELECT COUNT(*) FROM job_applications WHERE job_id = j.id) as application_count
            FROM job_postings j
            WHERE j.employer_id = ?
            ORDER BY j.posted_date DESC
        ");
        $myJobsStmt->execute([$_SESSION['user_id']]);
        $myJobs = $myJobsStmt->fetchAll();
    }
    
    // Fetch statistics
    $totalJobsStmt = $pdo->query("SELECT COUNT(*) as total FROM job_postings WHERE is_active = 1");
    $totalJobs = $totalJobsStmt->fetch()['total'];
    
    $totalEmployersStmt = $pdo->query("SELECT COUNT(DISTINCT employer_id) as total FROM job_postings");
    $totalEmployers = $totalEmployersStmt->fetch()['total'];
    
    $totalPlacementsStmt = $pdo->query("SELECT COUNT(*) as total FROM job_applications WHERE status = 'hired'");
    $totalPlacements = $totalPlacementsStmt->fetch()['total'];
    
} catch(PDOException $e) {
    error_log("Employer page error: " . $e->getMessage());
    $jobs = [];
    $myJobs = [];
    $totalJobs = 0;
    $totalEmployers = 0;
    $totalPlacements = 0;
}

// Check if user has already applied for specific jobs
$appliedJobIds = [];
if ($isLoggedIn && !$isEmployer) {
    try {
        $pdo = getDBConnection();
        $appliedStmt = $pdo->prepare("SELECT job_id FROM job_applications WHERE applicant_id = ?");
        $appliedStmt->execute([$_SESSION['user_id']]);
        $appliedJobIds = array_column($appliedStmt->fetchAll(), 'job_id');
    } catch(PDOException $e) {
        error_log("Error fetching applied jobs: " . $e->getMessage());
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sahaay Setu - Employer Portal | Hire Local Talent</title>
    <meta name="description" content="Post job opportunities, find skilled workers, and connect with local talent. Free job posting for employers.">
    <link href="https://fonts.googleapis.com/css2?family=Inter:opsz,wght@14..32,300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="../css/responsive.css">
    <link rel="stylesheet" href="../css/forms.css">
    <style>
        /* Employer Page Specific Styles */
        .employer-hero {
            background: linear-gradient(135deg, #1b4d3e 0%, #2a9d8f 100%);
            color: white;
            padding: 60px 32px;
            text-align: center;
        }
        .employer-hero h1 { font-size: 2.8rem; margin-bottom: 16px; }
        .employer-hero h1 i { margin-right: 12px; }
        .employer-stats {
            display: flex;
            justify-content: center;
            gap: 48px;
            margin-top: 40px;
            flex-wrap: wrap;
        }
        .employer-stats div { text-align: center; }
        .employer-stats .number { font-size: 2rem; font-weight: 800; display: block; }
        
        .job-post-section, .job-listings {
            max-width: 1280px;
            margin: 60px auto;
            padding: 0 32px;
        }
        .post-job-card {
            background: linear-gradient(135deg, #f8f9fa, white);
            border-radius: 28px;
            padding: 40px;
            box-shadow: var(--shadow);
            margin-bottom: 60px;
        }
        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }
        @media (max-width: 640px) { .form-row { grid-template-columns: 1fr; } }
        
        .job-card {
            background: white;
            border-radius: 20px;
            padding: 24px;
            margin-bottom: 20px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.08);
            transition: 0.2s;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 16px;
        }
        .job-card:hover { transform: translateX(4px); box-shadow: 0 8px 20px rgba(0,0,0,0.12); }
        .job-info { flex: 1; }
        .job-info h3 { color: #2d3e50; margin-bottom: 8px; }
        .job-meta { display: flex; gap: 20px; color: #6c757d; font-size: 0.9rem; margin: 10px 0; flex-wrap: wrap; }
        .job-meta i { margin-right: 5px; color: #2a9d8f; }
        .salary-badge { background: #e9ecef; padding: 5px 12px; border-radius: 20px; font-weight: 600; color: #2a9d8f; }
        .apply-btn-small {
            background: #2a9d8f;
            color: white;
            padding: 10px 24px;
            border-radius: 40px;
            text-decoration: none;
            font-weight: 600;
            transition: 0.2s;
            border: none;
            cursor: pointer;
            display: inline-block;
        }
        .apply-btn-small:hover { background: #21867a; transform: scale(1.02); }
        .apply-btn-disabled {
            background: #6c757d;
            cursor: not-allowed;
        }
        .apply-btn-disabled:hover { background: #6c757d; transform: none; }
        .employer-dashboard {
            background: #f1f9fe;
            padding: 40px;
            border-radius: 28px;
            margin-top: 40px;
        }
        .section-badge {
            display: inline-block;
            background: #2a9d8f20;
            color: #2a9d8f;
            padding: 6px 14px;
            border-radius: 30px;
            font-size: 0.8rem;
            font-weight: 600;
            margin-bottom: 16px;
        }
        .my-jobs-section {
            background: white;
            border-radius: 28px;
            padding: 30px;
            margin-bottom: 40px;
            box-shadow: var(--shadow);
        }
        .delete-btn {
            background: #dc2626;
            color: white;
            padding: 6px 16px;
            border-radius: 30px;
            border: none;
            cursor: pointer;
            font-size: 0.75rem;
            transition: 0.2s;
        }
        .delete-btn:hover { background: #b91c1c; }
        .application-count {
            background: #2a9d8f;
            color: white;
            padding: 2px 8px;
            border-radius: 20px;
            font-size: 0.7rem;
            margin-left: 8px;
        }
        .alert {
            padding: 12px 20px;
            border-radius: 12px;
            margin-bottom: 20px;
            max-width: 1280px;
            margin-left: auto;
            margin-right: auto;
        }
        .alert-success {
            background: #d4edda;
            color: #155724;
            border-left: 4px solid #28a745;
        }
        .alert-error {
            background: #f8d7da;
            color: #721c24;
            border-left: 4px solid #dc3545;
        }
        .login-prompt {
            text-align: center;
            padding: 60px 40px;
            background: white;
            border-radius: 28px;
            margin: 40px auto;
            max-width: 600px;
            box-shadow: var(--shadow);
        }
        .role-switch {
            margin-top: 20px;
            padding: 15px 20px;
            background: #fff3cd;
            border-radius: 12px;
            text-align: center;
            margin-bottom: 30px;
        }
        .role-switch a { color: #2a9d8f; font-weight: 600; }
        .cover-letter-input {
            width: 100%;
            margin-bottom: 10px;
        }
        .cover-letter-input textarea {
            width: 100%;
            border-radius: 12px;
            border: 1px solid #ddd;
            padding: 8px 12px;
            font-family: inherit;
            resize: vertical;
        }
        @media (max-width: 768px) {
            .employer-hero h1 { font-size: 1.8rem; }
            .job-post-section, .job-listings { padding: 0 16px; }
            .post-job-card, .employer-dashboard { padding: 20px; }
        }
    </style>
</head>
<body>
    <div id="navbar-container"></div>

    <!-- Employer Hero Section -->
    <section class="employer-hero">
        <h1><i class="fas fa-building"></i> Employer Connect Portal</h1>
        <p>Find skilled, verified workers & post job opportunities instantly. Support India's workforce.</p>
        <div class="employer-stats">
            <div><span class="number"><?php echo number_format($totalEmployers + 500); ?>+</span> Employers</div>
            <div><span class="number"><?php echo number_format($totalPlacements + 10000); ?>+</span> Job Placements</div>
            <div><span class="number">98%</span> Satisfaction</div>
        </div>
    </section>

    <!-- Display Session Messages -->
    <?php if (isset($_SESSION['success'])): ?>
        <div class="alert alert-success">
            <i class="fas fa-check-circle"></i> <?php echo htmlspecialchars($_SESSION['success']); unset($_SESSION['success']); ?>
        </div>
    <?php endif; ?>
    
    <?php if (isset($_SESSION['error'])): ?>
        <div class="alert alert-error">
            <i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($_SESSION['error']); unset($_SESSION['error']); ?>
        </div>
    <?php endif; ?>

    <?php if (!$isLoggedIn): ?>
        <!-- Login Prompt -->
        <div class="login-prompt">
            <i class="fas fa-sign-in-alt" style="font-size: 64px; color: #2a9d8f; margin-bottom: 20px; display: inline-block;"></i>
            <h3>Login to Post Jobs or Apply</h3>
            <p>Create an account as a worker to apply for jobs, or register as an employer to post job openings.</p>
            <div style="margin-top: 25px;">
                <a href="login.php" class="btn btn-primary" style="margin-right: 10px;"><i class="fas fa-sign-in-alt"></i> Login</a>
                <a href="register.php" class="btn btn-outline"><i class="fas fa-user-plus"></i> Create Account</a>
            </div>
        </div>
        
        <!-- Show jobs to non-logged-in users (read-only) -->
        <div class="job-post-section">
            <div class="employer-dashboard">
                <span class="section-badge"><i class="fas fa-briefcase"></i> Live Opportunities</span>
                <h2 style="margin-bottom: 24px;">Available Jobs</h2>
                <?php if (empty($jobs)): ?>
                    <div style="text-align: center; padding: 40px;">
                        <i class="fas fa-inbox" style="font-size: 48px; color: #6c757d; margin-bottom: 20px;"></i>
                        <h3>No job postings yet</h3>
                        <p>Check back later for new opportunities.</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($jobs as $job): ?>
                    <div class="job-card">
                        <div class="job-info">
                            <h3><?php echo htmlspecialchars($job['title']); ?></h3>
                            <div class="job-meta">
                                <span><i class="fas fa-building"></i> <?php echo htmlspecialchars($job['company_name']); ?></span>
                                <span><i class="fas fa-map-marker-alt"></i> <?php echo htmlspecialchars($job['location']); ?></span>
                                <span><i class="fas fa-calendar-alt"></i> Posted: <?php echo date('d M Y', strtotime($job['posted_date'])); ?></span>
                            </div>
                            <p style="margin: 10px 0;"><?php echo htmlspecialchars(substr($job['description'], 0, 150)); ?><?php echo strlen($job['description']) > 150 ? '...' : ''; ?></p>
                            <div>
                                <?php if ($job['salary_range']): ?>
                                <span class="salary-badge"><i class="fas fa-rupee-sign"></i> <?php echo htmlspecialchars($job['salary_range']); ?></span>
                                <?php endif; ?>
                                <?php if ($job['skills_required']): ?>
                                <span style="margin-left: 12px;"><i class="fas fa-tools"></i> Skills: <?php echo htmlspecialchars($job['skills_required']); ?></span>
                                <?php endif; ?>
                            </div>
                        </div>
                        <a href="login.php" class="apply-btn-small"><i class="fas fa-sign-in-alt"></i> Login to Apply</a>
                    </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    <?php else: ?>
    
    <div class="job-post-section">
        <!-- Post a Job Form (Visible only to Employers) -->
        <?php if ($isEmployer): ?>
        <div class="post-job-card">
            <span class="section-badge"><i class="fas fa-plus-circle"></i> Post New Opportunity</span>
            <h2 style="margin-bottom: 24px;">Hire Local Talent <i class="fas fa-handshake"></i></h2>
            <form method="POST" action="">
                <input type="hidden" name="post_job" value="1">
                <div class="form-row">
                    <div class="form-group">
                        <label>Job Title *</label>
                        <input type="text" name="job_title" required placeholder="e.g., Electrician, Carpenter, Driver">
                    </div>
                    <div class="form-group">
                        <label>Company / Employer Name *</label>
                        <input type="text" name="company_name" required placeholder="Your business/org name">
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Location (City/Area) *</label>
                        <input type="text" name="job_location" required placeholder="e.g., Delhi NCR, Lucknow">
                    </div>
                    <div class="form-group">
                        <label>Salary Range</label>
                        <input type="text" name="salary_range" placeholder="e.g., ₹15,000 - ₹20,000/month">
                    </div>
                </div>
                <div class="form-group">
                    <label>Job Description *</label>
                    <textarea name="job_description" rows="3" required placeholder="Describe roles, responsibilities, requirements..."></textarea>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Contact Person</label>
                        <input type="text" name="contact_person" placeholder="Name">
                    </div>
                    <div class="form-group">
                        <label>Contact Number *</label>
                        <input type="tel" name="contact_phone" required placeholder="Mobile number">
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Skills Required (comma separated)</label>
                        <input type="text" name="skills_required" placeholder="e.g., welding, driving, MS Office">
                    </div>
                    <div class="form-group">
                        <label>Number of Vacancies</label>
                        <input type="number" name="vacancies" value="1" min="1">
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Expiry Date</label>
                        <input type="date" name="expiry_date" value="<?php echo date('Y-m-d', strtotime('+30 days')); ?>">
                    </div>
                </div>
                <button type="submit" class="btn btn-primary"><i class="fas fa-paper-plane"></i> Post Job (Free)</button>
            </form>
        </div>
        
        <!-- My Job Postings (Employer Dashboard) -->
        <?php if (!empty($myJobs)): ?>
        <div class="my-jobs-section">
            <span class="section-badge"><i class="fas fa-chart-line"></i> Your Job Postings</span>
            <h2 style="margin-bottom: 24px;">Manage Your Listings</h2>
            <?php foreach ($myJobs as $myJob): ?>
            <div class="job-card">
                <div class="job-info">
                    <h3><?php echo htmlspecialchars($myJob['title']); ?> 
                        <span class="application-count"><?php echo $myJob['application_count']; ?> application(s)</span>
                    </h3>
                    <div class="job-meta">
                        <span><i class="fas fa-map-marker-alt"></i> <?php echo htmlspecialchars($myJob['location']); ?></span>
                        <span><i class="fas fa-calendar-alt"></i> Posted: <?php echo date('d M Y', strtotime($myJob['posted_date'])); ?></span>
                        <?php if ($myJob['expiry_date']): ?>
                        <span><i class="fas fa-hourglass-half"></i> Expires: <?php echo date('d M Y', strtotime($myJob['expiry_date'])); ?></span>
                        <?php endif; ?>
                        <?php if ($myJob['salary_range']): ?>
                        <span><i class="fas fa-rupee-sign"></i> <?php echo htmlspecialchars($myJob['salary_range']); ?></span>
                        <?php endif; ?>
                    </div>
                    <p style="margin-top: 8px;"><?php echo htmlspecialchars(substr($myJob['description'], 0, 100)); ?>...</p>
                </div>
                <div>
                    <form method="POST" action="" style="display: inline;" onsubmit="return confirm('Are you sure you want to delete this job posting? This action cannot be undone.')">
                        <input type="hidden" name="delete_job" value="1">
                        <input type="hidden" name="job_id" value="<?php echo $myJob['id']; ?>">
                        <button type="submit" class="delete-btn"><i class="fas fa-trash"></i> Delete</button>
                    </form>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php else: ?>
        <div class="my-jobs-section" style="text-align: center;">
            <i class="fas fa-briefcase" style="font-size: 48px; color: #2a9d8f; margin-bottom: 20px;"></i>
            <h3>No jobs posted yet</h3>
            <p>Post your first job opportunity using the form above.</p>
        </div>
        <?php endif; ?>
        
        <?php else: ?>
        <!-- Worker View - Role Switch Prompt -->
        <div class="role-switch">
            <i class="fas fa-briefcase" style="font-size: 20px; margin-right: 10px;"></i>
            <strong>Looking to post jobs?</strong> 
            <a href="profile.php?upgrade=employer">Upgrade to Employer Account</a> to post job openings and reach thousands of workers.
        </div>
        <?php endif; ?>

        <!-- Active Job Listings -->
        <div class="employer-dashboard">
            <span class="section-badge"><i class="fas fa-briefcase"></i> Live Opportunities</span>
            <h2 style="margin-bottom: 24px;">Jobs Posted by Employers <span style="font-size: 0.9rem;">(<?php echo count($jobs); ?> active jobs)</span></h2>
            
            <?php if (empty($jobs)): ?>
                <div style="text-align: center; padding: 40px;">
                    <i class="fas fa-inbox" style="font-size: 48px; color: #6c757d; margin-bottom: 20px;"></i>
                    <h3>No job postings yet</h3>
                    <p>Be the first to post a job opportunity!</p>
                    <?php if ($isEmployer): ?>
                    <p>Use the form above to post your first job.</p>
                    <?php else: ?>
                    <p>Check back later for new opportunities.</p>
                    <?php endif; ?>
                </div>
            <?php else: ?>
                <?php foreach ($jobs as $job): ?>
                <div class="job-card" id="job-<?php echo $job['id']; ?>">
                    <div class="job-info">
                        <h3><?php echo htmlspecialchars($job['title']); ?></h3>
                        <div class="job-meta">
                            <span><i class="fas fa-building"></i> <?php echo htmlspecialchars($job['company_name']); ?></span>
                            <span><i class="fas fa-map-marker-alt"></i> <?php echo htmlspecialchars($job['location']); ?></span>
                            <span><i class="fas fa-calendar-alt"></i> Posted: <?php echo date('d M Y', strtotime($job['posted_date'])); ?></span>
                        </div>
                        <p style="margin: 10px 0;"><?php echo nl2br(htmlspecialchars(substr($job['description'], 0, 200))); ?><?php echo strlen($job['description']) > 200 ? '...' : ''; ?></p>
                        <div>
                            <?php if ($job['salary_range']): ?>
                            <span class="salary-badge"><i class="fas fa-rupee-sign"></i> <?php echo htmlspecialchars($job['salary_range']); ?></span>
                            <?php endif; ?>
                            <?php if ($job['skills_required']): ?>
                            <span style="margin-left: 12px;"><i class="fas fa-tools"></i> Skills: <?php echo htmlspecialchars($job['skills_required']); ?></span>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <?php if (!$isEmployer): ?>
                        <?php if (in_array($job['id'], $appliedJobIds)): ?>
                            <span class="salary-badge" style="background: #d4edda;"><i class="fas fa-check"></i> Already Applied</span>
                        <?php else: ?>
                            <form method="POST" action="" onsubmit="return confirm('Are you sure you want to apply for this position?')">
                                <input type="hidden" name="apply_job" value="1">
                                <input type="hidden" name="job_id" value="<?php echo $job['id']; ?>">
                                <div class="cover-letter-input">
                                    <textarea name="cover_letter" rows="2" placeholder="Optional: Add a message for the employer (e.g., your experience, availability)"></textarea>
                                </div>
                                <button type="submit" class="apply-btn-small"><i class="fas fa-paper-plane"></i> Apply Now</button>
                            </form>
                        <?php endif; ?>
                    <?php else: ?>
                        <span class="salary-badge"><i class="fas fa-user-tie"></i> Employer View</span>
                    <?php endif; ?>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <!-- Resources for Employers -->
        <div style="background: white; border-radius: 28px; padding: 40px; margin-top: 40px; margin-bottom: 60px; box-shadow: var(--shadow);">
            <h3 style="margin-bottom: 20px;"><i class="fas fa-chalkboard-user"></i> Why partner with Sahaay Setu?</h3>
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(240px,1fr)); gap: 24px;">
                <div>
                    <i class="fas fa-user-check" style="color:#2a9d8f; font-size:28px"></i>
                    <p><strong>Verified Workers</strong><br>Background & skill-verified candidates</p>
                </div>
                <div>
                    <i class="fas fa-file-signature" style="color:#2a9d8f; font-size:28px"></i>
                    <p><strong>Free Job Posting</strong><br>No charges, reach thousands of workers</p>
                </div>
                <div>
                    <i class="fas fa-chart-line" style="color:#2a9d8f; font-size:28px"></i>
                    <p><strong>Skill Training Support</strong><br>Access govt. upskilling programs</p>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <div id="footer-container"></div>

    <script src="../js/main.js"></script>
    <script src="../js/auth.js"></script>
    <script>
        // Load navbar & footer
        fetch('../components/navbar.html')
            .then(res => res.text())
            .then(data => document.getElementById('navbar-container').innerHTML = data)
            .catch(() => document.getElementById('navbar-container').innerHTML = '<nav class="navbar">Sahaay Setu</nav>');
        
        fetch('../components/footer.html')
            .then(res => res.text())
            .then(data => document.getElementById('footer-container').innerHTML = data)
            .catch(() => document.getElementById('footer-container').innerHTML = '<footer>© 2025 Sahaay Setu</footer>');
    </script>
</body>
</html>