<?php
// ========== pages/support.php ==========
require_once 'db.php';

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$isLoggedIn = isset($_SESSION['user_id']);
$currentUser = null;
$successMessage = '';
$errorMessage = '';

if ($isLoggedIn) {
    try {
        $pdo = getDBConnection();
        $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        $currentUser = $stmt->fetch();
    } catch(PDOException $e) {
        error_log("Error fetching user: " . $e->getMessage());
    }
}

// Handle Support Ticket Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_ticket'])) {
    $name = trim($_POST['ticket_name'] ?? '');
    $email = trim($_POST['ticket_email'] ?? '');
    $mobile = trim($_POST['ticket_phone'] ?? '');
    $category = $_POST['ticket_category'] ?? '';
    $message = trim($_POST['ticket_message'] ?? '');
    
    $errors = [];
    
    if (empty($name)) $errors[] = "Name is required";
    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = "Valid email is required";
    if (empty($category)) $errors[] = "Category is required";
    if (empty($message)) $errors[] = "Message is required";
    
    if (empty($errors)) {
        try {
            $pdo = getDBConnection();
            
            // Generate unique ticket number
            $ticketNumber = 'TKT-' . date('Ymd') . '-' . strtoupper(substr(uniqid(), -6));
            
            // Handle file upload if present
            $attachmentPath = null;
            if (isset($_FILES['ticket_attachment']) && $_FILES['ticket_attachment']['error'] === UPLOAD_ERR_OK) {
                $file = $_FILES['ticket_attachment'];
                $allowedTypes = ['image/jpeg', 'image/png', 'image/jpg', 'application/pdf'];
                $maxSize = 5 * 1024 * 1024; // 5MB
                
                if (in_array($file['type'], $allowedTypes) && $file['size'] <= $maxSize) {
                    $uploadDir = '../uploads/tickets/';
                    if (!file_exists($uploadDir)) {
                        mkdir($uploadDir, 0777, true);
                    }
                    
                    $fileExt = pathinfo($file['name'], PATHINFO_EXTENSION);
                    $fileName = $ticketNumber . '_' . time() . '.' . $fileExt;
                    $uploadPath = $uploadDir . $fileName;
                    
                    if (move_uploaded_file($file['tmp_name'], $uploadPath)) {
                        $attachmentPath = $fileName;
                    }
                }
            }
            
            // Insert ticket into database
            $stmt = $pdo->prepare("
                INSERT INTO support_tickets (user_id, ticket_number, category, subject, message, attachment_url, status, priority, created_at)
                VALUES (?, ?, ?, ?, ?, ?, 'open', 'medium', NOW())
            ");
            
            $stmt->execute([
                $isLoggedIn ? $_SESSION['user_id'] : null,
                $ticketNumber,
                $category,
                substr($message, 0, 200), // Subject from first 200 chars
                $message,
                $attachmentPath
            ]);
            
            // Send email notification (in production)
            $to = $email;
            $subject = "Support Ticket #{$ticketNumber} - Sahaay Setu";
            $emailMessage = "Dear {$name},\n\nThank you for contacting Sahaay Setu Support.\n\nYour ticket has been created successfully. Ticket Number: {$ticketNumber}\n\nWe will respond to your query within 24 hours.\n\nYou can track your ticket status by logging into your dashboard.\n\nRegards,\nSahaay Setu Support Team";
            $headers = "From: support@sahaaysetu.in\r\n";
            // mail($to, $subject, $emailMessage, $headers); // Uncomment in production
            
            $successMessage = "Ticket #{$ticketNumber} submitted successfully! Our team will contact you within 24 hours.";
            
        } catch(PDOException $e) {
            $errorMessage = "Failed to submit ticket. Please try again.";
            error_log("Ticket submission error: " . $e->getMessage());
        }
    } else {
        $errorMessage = implode(", ", $errors);
    }
}

// Fetch user's tickets if logged in
$userTickets = [];
if ($isLoggedIn) {
    try {
        $pdo = getDBConnection();
        $stmt = $pdo->prepare("
            SELECT * FROM support_tickets 
            WHERE user_id = ? 
            ORDER BY created_at DESC 
            LIMIT 10
        ");
        $stmt->execute([$_SESSION['user_id']]);
        $userTickets = $stmt->fetchAll();
    } catch(PDOException $e) {
        error_log("Error fetching tickets: " . $e->getMessage());
    }
}

// Pre-fill form for logged-in users
$prefillName = $currentUser ? $currentUser['full_name'] : '';
$prefillEmail = $currentUser ? $currentUser['email'] : '';
$prefillMobile = $currentUser ? $currentUser['mobile'] : '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sahaay Setu - Support & Help Center</title>
    <meta name="description" content="24/7 support for scheme applications, document verification, job assistance. Raise tickets, call helpline, or chat with our support team.">
    <link href="https://fonts.googleapis.com/css2?family=Inter:opsz,wght@14..32,300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="../css/responsive.css">
    <link rel="stylesheet" href="../css/forms.css">
    <style>
        /* Support Page Specific Styles */
        .support-hero {
            background: linear-gradient(135deg, #1e5a7a 0%, #2c7da0 100%);
            color: white;
            padding: 60px 32px;
            text-align: center;
        }
        .support-hero h1 { font-size: 2.8rem; margin-bottom: 16px; }
        .support-hero h1 i { margin-right: 12px; }
        .support-hero p { font-size: 1.2rem; opacity: 0.95; max-width: 600px; margin: 0 auto; }
        
        .support-grid {
            max-width: 1280px;
            margin: 60px auto;
            padding: 0 32px;
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(320px, 1fr));
            gap: 32px;
        }
        .support-card {
            background: white;
            border-radius: 24px;
            padding: 32px;
            box-shadow: 0 8px 24px rgba(0,0,0,0.08);
            transition: transform 0.3s ease;
            text-align: center;
        }
        .support-card:hover { transform: translateY(-6px); }
        .support-icon {
            width: 80px;
            height: 80px;
            background: #e3f2fd;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 24px;
        }
        .support-icon i { font-size: 40px; color: #2c7da0; }
        .support-card h3 { font-size: 1.5rem; margin-bottom: 16px; color: #2d3e50; }
        .support-card p { color: #6c757d; margin-bottom: 24px; line-height: 1.6; }
        .support-btn {
            background: transparent;
            border: 2px solid #2c7da0;
            color: #2c7da0;
            padding: 10px 24px;
            border-radius: 40px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            text-decoration: none;
            display: inline-block;
        }
        .support-btn:hover {
            background: #2c7da0;
            color: white;
        }
        .faq-section {
            background: #f8f9fa;
            padding: 80px 32px;
        }
        .faq-container {
            max-width: 900px;
            margin: 0 auto;
        }
        .faq-item {
            background: white;
            margin-bottom: 16px;
            border-radius: 16px;
            overflow: hidden;
            box-shadow: 0 2px 8px rgba(0,0,0,0.05);
        }
        .faq-question {
            padding: 20px 24px;
            font-weight: 700;
            font-size: 1.1rem;
            cursor: pointer;
            display: flex;
            justify-content: space-between;
            align-items: center;
            background: white;
            transition: 0.2s;
        }
        .faq-question:hover { background: #f1f9fe; }
        .faq-question i { color: #2c7da0; transition: transform 0.3s; }
        .faq-answer {
            padding: 0 24px;
            max-height: 0;
            overflow: hidden;
            transition: max-height 0.3s ease, padding 0.3s ease;
            color: #6c757d;
            line-height: 1.6;
        }
        .faq-item.active .faq-answer {
            padding: 0 24px 20px 24px;
            max-height: 300px;
        }
        .faq-item.active .faq-question i { transform: rotate(180deg); }
        .emergency-bar {
            background: #e76f51;
            color: white;
            text-align: center;
            padding: 20px;
            border-radius: 60px;
            margin: 40px auto;
            max-width: 600px;
        }
        .emergency-bar i { font-size: 28px; margin-right: 12px; vertical-align: middle; }
        .ticket-form {
            max-width: 700px;
            margin: 60px auto;
            background: white;
            padding: 40px;
            border-radius: 28px;
            box-shadow: var(--shadow);
        }
        .user-tickets {
            max-width: 800px;
            margin: 40px auto;
            background: white;
            padding: 30px;
            border-radius: 28px;
            box-shadow: var(--shadow);
        }
        .ticket-item {
            padding: 16px;
            border-bottom: 1px solid #eef2f6;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 12px;
        }
        .ticket-item:last-child { border-bottom: none; }
        .ticket-number { font-weight: 700; color: #2c7da0; }
        .ticket-status {
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
        }
        .status-open { background: #e3f2fd; color: #1976d2; }
        .status-in_progress { background: #fff3e0; color: #ed6c02; }
        .status-resolved { background: #d4edda; color: #155724; }
        .status-closed { background: #e9ecef; color: #6c757d; }
        .alert {
            padding: 12px 20px;
            border-radius: 12px;
            margin-bottom: 20px;
            max-width: 700px;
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
        @media (max-width: 768px) {
            .support-hero h1 { font-size: 2rem; }
            .support-grid { grid-template-columns: 1fr; }
            .ticket-form, .user-tickets { padding: 20px; margin: 30px 16px; }
        }
    </style>
</head>
<body>
    <div id="navbar-container"></div>

    <!-- Support Hero Section -->
    <section class="support-hero">
        <h1><i class="fas fa-headset"></i> We're Here to Help</h1>
        <p>Get assistance with schemes, document uploads, job applications, and more. Our team is ready 24/7.</p>
    </section>

    <!-- Display Messages -->
    <?php if ($successMessage): ?>
        <div class="alert alert-success">
            <i class="fas fa-check-circle"></i> <?php echo htmlspecialchars($successMessage); ?>
        </div>
    <?php endif; ?>
    
    <?php if ($errorMessage): ?>
        <div class="alert alert-error">
            <i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($errorMessage); ?>
        </div>
    <?php endif; ?>

    <!-- Support Options Grid -->
    <div class="support-grid">
        <div class="support-card">
            <div class="support-icon"><i class="fas fa-phone-alt"></i></div>
            <h3>Helpline Numbers</h3>
            <p>
                <strong>Toll Free:</strong> 1800-123-HELP (4357)<br>
                <strong>WhatsApp:</strong> +91-98765-43210<br>
                <strong>Timing:</strong> 8 AM - 10 PM (All days)
            </p>
            <button class="support-btn" onclick="window.location.href='tel:18001234357'">
                <i class="fas fa-phone"></i> Call Now
            </button>
        </div>

        <div class="support-card">
            <div class="support-icon"><i class="fas fa-comment-dots"></i></div>
            <h3>Live Chat Support</h3>
            <p>Chat instantly with our support executives. Get real-time answers about schemes, eligibility, and application status.</p>
            <button class="support-btn" onclick="startLiveChat()">
                <i class="fas fa-comment"></i> Start Chat
            </button>
        </div>

        <div class="support-card">
            <div class="support-icon"><i class="fas fa-envelope-open-text"></i></div>
            <h3>Email Support</h3>
            <p>Write to us for detailed queries or document-related issues. We reply within 24 hours.</p>
            <button class="support-btn" onclick="window.location.href='mailto:support@sahaaysetu.in'">
                <i class="fas fa-envelope"></i> support@sahaaysetu.in
            </button>
        </div>
    </div>

    <!-- User's Previous Tickets (for logged-in users) -->
    <?php if ($isLoggedIn && !empty($userTickets)): ?>
    <div class="user-tickets">
        <h2 style="margin-bottom: 24px;"><i class="fas fa-history"></i> Your Support Tickets</h2>
        <?php foreach ($userTickets as $ticket): ?>
        <div class="ticket-item">
            <div>
                <div class="ticket-number"><?php echo htmlspecialchars($ticket['ticket_number']); ?></div>
                <div style="font-size: 0.8rem; color: #6c757d;">
                    <?php echo date('d M Y, h:i A', strtotime($ticket['created_at'])); ?>
                </div>
                <div style="font-size: 0.85rem; margin-top: 4px;">
                    <?php echo htmlspecialchars(substr($ticket['message'], 0, 80)); ?>...
                </div>
            </div>
            <div>
                <span class="ticket-status status-<?php echo $ticket['status']; ?>">
                    <?php echo ucfirst(str_replace('_', ' ', $ticket['status'])); ?>
                </span>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <!-- Support Ticket Form -->
    <div class="ticket-form">
        <h2 style="text-align: center; margin-bottom: 32px;">
            <i class="fas fa-ticket-alt"></i> Raise a Support Ticket
        </h2>
        
        <form method="POST" action="" enctype="multipart/form-data">
            <input type="hidden" name="submit_ticket" value="1">
            
            <div class="form-group">
                <label>Full Name *</label>
                <input type="text" name="ticket_name" value="<?php echo htmlspecialchars($prefillName); ?>" required placeholder="Enter your full name">
            </div>
            
            <div class="form-group">
                <label>Email Address *</label>
                <input type="email" name="ticket_email" value="<?php echo htmlspecialchars($prefillEmail); ?>" required placeholder="you@example.com">
            </div>
            
            <div class="form-group">
                <label>Mobile Number</label>
                <input type="tel" name="ticket_phone" value="<?php echo htmlspecialchars($prefillMobile); ?>" placeholder="10-digit mobile number">
            </div>
            
            <div class="form-group">
                <label>Issue Category *</label>
                <select name="ticket_category" required>
                    <option value="">Select category</option>
                    <option value="scheme">Scheme Application Issue</option>
                    <option value="job">Job / Employer Related</option>
                    <option value="document">Document Verification</option>
                    <option value="benefit">Benefit Not Received</option>
                    <option value="payment">Payment/Financial Issue</option>
                    <option value="technical">Technical Issue</option>
                    <option value="other">Other</option>
                </select>
            </div>
            
            <div class="form-group">
                <label>Describe Your Issue *</label>
                <textarea name="ticket_message" rows="5" required placeholder="Please provide detailed information about your issue..."></textarea>
            </div>
            
            <div class="form-group">
                <label>Attach Screenshot (Optional)</label>
                <input type="file" name="ticket_attachment" accept="image/jpeg,image/png,image/jpg,application/pdf">
                <small style="color: #6c757d;">Max size: 5MB (JPG, PNG, PDF)</small>
            </div>
            
            <button type="submit" class="btn btn-primary btn-block">
                <i class="fas fa-paper-plane"></i> Submit Ticket
            </button>
        </form>
    </div>

    <!-- FAQ Section -->
    <section class="faq-section">
        <div class="faq-container">
            <h2 class="section-title">Frequently Asked <span>Questions</span></h2>
            
            <div class="faq-item">
                <div class="faq-question">
                    How do I check my eligibility for government schemes? 
                    <i class="fas fa-chevron-down"></i>
                </div>
                <div class="faq-answer">
                    Login to your dashboard and visit the "Benefits" section. Our system automatically shows schemes you're eligible for based on your profile. You can also search schemes by category and check detailed eligibility criteria.
                </div>
            </div>
            
            <div class="faq-item">
                <div class="faq-question">
                    What documents are needed to apply for PM Vishwakarma? 
                    <i class="fas fa-chevron-down"></i>
                </div>
                <div class="faq-answer">
                    You'll need Aadhaar card, bank account linked to Aadhaar, caste/category certificate (if applicable), and a mobile number. Upload clear copies in the document section of your profile.
                </div>
            </div>
            
            <div class="faq-item">
                <div class="faq-question">
                    How long does it take to get scheme benefits? 
                    <i class="fas fa-chevron-down"></i>
                </div>
                <div class="faq-answer">
                    Processing time varies by scheme (typically 15-45 days). You can track real-time status on your dashboard. For delays beyond 60 days, raise a support ticket.
                </div>
            </div>
            
            <div class="faq-item">
                <div class="faq-question">
                    I forgot my password. How to reset? 
                    <i class="fas fa-chevron-down"></i>
                </div>
                <div class="faq-answer">
                    Click on "Forgot Password" on the login page. Enter your registered email to receive an OTP. Verify and set a new password. For further help, contact helpline.
                </div>
            </div>
            
            <div class="faq-item">
                <div class="faq-question">
                    Is Sahaay Setu free to use? 
                    <i class="fas fa-chevron-down"></i>
                </div>
                <div class="faq-answer">
                    Yes! Sahaay Setu is completely free for all workers. There are no hidden charges for scheme applications, job listings, or support services.
                </div>
            </div>
            
            <div class="faq-item">
                <div class="faq-question">
                    How can I track my application status? 
                    <i class="fas fa-chevron-down"></i>
                </div>
                <div class="faq-answer">
                    Log into your dashboard and navigate to the "Applications" section. You'll see real-time status updates for all your scheme and job applications.
                </div>
            </div>
        </div>
    </section>

    <!-- Emergency Contact Bar -->
    <div class="emergency-bar">
        <i class="fas fa-exclamation-triangle"></i> 
        <strong>Emergency / Grievance Redressal:</strong> Call 144XX (Toll Free) or visit nearest CSC center
    </div>

    <div id="footer-container"></div>

    <script src="../js/main.js"></script>
    <script src="../js/auth.js"></script>
    <script>
        // Load navbar and footer
        fetch('../components/navbar.html')
            .then(res => res.text())
            .then(data => document.getElementById('navbar-container').innerHTML = data)
            .catch(() => document.getElementById('navbar-container').innerHTML = '<nav class="navbar">Sahaay Setu</nav>');
        
        fetch('../components/footer.html')
            .then(res => res.text())
            .then(data => document.getElementById('footer-container').innerHTML = data)
            .catch(() => document.getElementById('footer-container').innerHTML = '<footer>© 2025 Sahaay Setu</footer>');

        // FAQ Toggle functionality
        document.querySelectorAll('.faq-question').forEach(question => {
            question.addEventListener('click', () => {
                const faqItem = question.parentElement;
                // Close other items
                document.querySelectorAll('.faq-item').forEach(item => {
                    if (item !== faqItem) {
                        item.classList.remove('active');
                    }
                });
                faqItem.classList.toggle('active');
            });
        });

        // Live Chat Simulation
        window.startLiveChat = function() {
            <?php if ($isLoggedIn): ?>
                const userName = "<?php echo htmlspecialchars($currentUser['full_name']); ?>";
                alert(`🤝 Hello ${userName}! A support executive will join shortly. Please describe your issue.`);
                // In production, integrate actual chat widget like Tidio, Tawk.to, or custom WebSocket
            <?php else: ?>
                if(confirm('Please login to use live chat support. Go to login page?')) {
                    window.location.href = 'login.php';
                }
            <?php endif; ?>
        };
        
        // Auto-open FAQ item from URL hash
        if (window.location.hash) {
            const hash = window.location.hash.substring(1);
            const faqItems = document.querySelectorAll('.faq-item');
            faqItems.forEach((item, index) => {
                if (index == parseInt(hash)) {
                    item.classList.add('active');
                }
            });
        }
    </script>
</body>
</html>