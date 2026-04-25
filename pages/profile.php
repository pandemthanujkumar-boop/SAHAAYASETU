<?php
// ========== pages/profile.php ==========
require_once '../db.php';

// Redirect if not logged in
if (!isLoggedIn()) {
    $_SESSION['redirect_after_login'] = 'profile.php';
    header('Location: login.php');
    exit();
}

$pdo = getDBConnection();
$userId = $_SESSION['user_id'];
$successMessage = '';
$errorMessage = '';

// Fetch user data
try {
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$userId]);
    $user = $stmt->fetch();
    
    if (!$user) {
        logoutUser();
        header('Location: login.php');
        exit();
    }
    
    // Get initials for avatar
    $nameParts = explode(' ', $user['full_name']);
    $initials = '';
    foreach ($nameParts as $part) {
        $initials .= strtoupper(substr($part, 0, 1));
    }
    $initials = substr($initials, 0, 2);
    
} catch(PDOException $e) {
    error_log("Profile fetch error: " . $e->getMessage());
    $errorMessage = "Failed to load profile data.";
}

// Handle Profile Update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    $fullName = trim($_POST['full_name'] ?? '');
    $mobile = trim($_POST['mobile'] ?? '');
    $state = trim($_POST['state'] ?? '');
    $district = trim($_POST['district'] ?? '');
    $occupation = trim($_POST['occupation'] ?? '');
    $annualIncome = trim($_POST['annual_income'] ?? '');
    
    $errors = [];
    
    if (empty($fullName)) $errors[] = "Full name is required";
    if (empty($mobile) || !preg_match('/^[0-9]{10}$/', $mobile)) $errors[] = "Valid 10-digit mobile number is required";
    
    if (empty($errors)) {
        try {
            $updateStmt = $pdo->prepare("
                UPDATE users 
                SET full_name = ?, mobile = ?, state = ?, district = ?, occupation = ?, annual_income = ?, updated_at = NOW()
                WHERE id = ?
            ");
            $updateStmt->execute([$fullName, $mobile, $state, $district, $occupation, $annualIncome, $userId]);
            
            $_SESSION['user_name'] = $fullName;
            $successMessage = "Profile updated successfully!";
            
            // Refresh user data
            $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
            $stmt->execute([$userId]);
            $user = $stmt->fetch();
            
        } catch(PDOException $e) {
            $errorMessage = "Failed to update profile: " . $e->getMessage();
        }
    } else {
        $errorMessage = implode(", ", $errors);
    }
}

// Handle Password Change
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_password'])) {
    $currentPassword = $_POST['current_password'] ?? '';
    $newPassword = $_POST['new_password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';
    
    $errors = [];
    
    if (empty($currentPassword)) $errors[] = "Current password is required";
    if (empty($newPassword)) $errors[] = "New password is required";
    if (strlen($newPassword) < 6) $errors[] = "New password must be at least 6 characters";
    if ($newPassword !== $confirmPassword) $errors[] = "New passwords do not match";
    
    if (empty($errors)) {
        // Verify current password
        if (password_verify($currentPassword, $user['password_hash'])) {
            try {
                $newHash = password_hash($newPassword, PASSWORD_DEFAULT);
                $updateStmt = $pdo->prepare("UPDATE users SET password_hash = ?, updated_at = NOW() WHERE id = ?");
                $updateStmt->execute([$newHash, $userId]);
                $successMessage = "Password changed successfully!";
            } catch(PDOException $e) {
                $errorMessage = "Failed to change password";
            }
        } else {
            $errorMessage = "Current password is incorrect";
        }
    } else {
        $errorMessage = implode(", ", $errors);
    }
}

// Handle Notification Settings Update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_notifications'])) {
    $emailNotifications = isset($_POST['email_notifications']) ? 1 : 0;
    $smsNotifications = isset($_POST['sms_notifications']) ? 1 : 0;
    $schemeAlerts = isset($_POST['scheme_alerts']) ? 1 : 0;
    $jobAlerts = isset($_POST['job_alerts']) ? 1 : 0;
    
    try {
        // Check if settings exist
        $checkStmt = $pdo->prepare("SELECT id FROM notification_settings WHERE user_id = ?");
        $checkStmt->execute([$userId]);
        
        if ($checkStmt->fetch()) {
            $updateStmt = $pdo->prepare("
                UPDATE notification_settings 
                SET email_notifications = ?, sms_notifications = ?, scheme_alerts = ?, job_alerts = ?, updated_at = NOW()
                WHERE user_id = ?
            ");
            $updateStmt->execute([$emailNotifications, $smsNotifications, $schemeAlerts, $jobAlerts, $userId]);
        } else {
            $insertStmt = $pdo->prepare("
                INSERT INTO notification_settings (user_id, email_notifications, sms_notifications, scheme_alerts, job_alerts)
                VALUES (?, ?, ?, ?, ?)
            ");
            $insertStmt->execute([$userId, $emailNotifications, $smsNotifications, $schemeAlerts, $jobAlerts]);
        }
        $successMessage = "Notification settings updated!";
    } catch(PDOException $e) {
        $errorMessage = "Failed to update notification settings";
    }
}

// Fetch notification settings
$notificationSettings = [
    'email_notifications' => 1,
    'sms_notifications' => 0,
    'scheme_alerts' => 1,
    'job_alerts' => 1
];
try {
    $settingsStmt = $pdo->prepare("SELECT * FROM notification_settings WHERE user_id = ?");
    $settingsStmt->execute([$userId]);
    $fetchedSettings = $settingsStmt->fetch();
    if ($fetchedSettings) {
        $notificationSettings = $fetchedSettings;
    }
} catch(PDOException $e) {
    // Table might not exist yet, use defaults
}

// Fetch user's documents
$documents = [];
try {
    $docStmt = $pdo->prepare("SELECT * FROM user_documents WHERE user_id = ? ORDER BY uploaded_at DESC");
    $docStmt->execute([$userId]);
    $documents = $docStmt->fetchAll();
} catch(PDOException $e) {
    // Documents table might not exist
}

// Handle Document Upload
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['upload_document'])) {
    $documentType = $_POST['document_type'] ?? '';
    $allowedTypes = ['aadhaar', 'pan', 'income_certificate', 'caste_certificate', 'education'];
    
    if (!in_array($documentType, $allowedTypes)) {
        $errorMessage = "Invalid document type";
    } elseif (!isset($_FILES['document_file']) || $_FILES['document_file']['error'] !== UPLOAD_ERR_OK) {
        $errorMessage = "Please select a file to upload";
    } else {
        $file = $_FILES['document_file'];
        $allowedExtensions = ['jpg', 'jpeg', 'png', 'pdf'];
        $fileExt = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        
        if (!in_array($fileExt, $allowedExtensions)) {
            $errorMessage = "Only JPG, PNG, and PDF files are allowed";
        } elseif ($file['size'] > 5 * 1024 * 1024) {
            $errorMessage = "File size must be less than 5MB";
        } else {
            // Create upload directory if not exists
            $uploadDir = '../uploads/documents/';
            if (!file_exists($uploadDir)) {
                mkdir($uploadDir, 0777, true);
            }
            
            $fileName = $userId . '_' . $documentType . '_' . time() . '.' . $fileExt;
            $uploadPath = $uploadDir . $fileName;
            
            if (move_uploaded_file($file['tmp_name'], $uploadPath)) {
                try {
                    // Check if document already exists
                    $checkStmt = $pdo->prepare("SELECT id FROM user_documents WHERE user_id = ? AND document_type = ?");
                    $checkStmt->execute([$userId, $documentType]);
                    
                    if ($checkStmt->fetch()) {
                        $updateStmt = $pdo->prepare("
                            UPDATE user_documents 
                            SET file_path = ?, status = 'pending', uploaded_at = NOW() 
                            WHERE user_id = ? AND document_type = ?
                        ");
                        $updateStmt->execute([$fileName, $userId, $documentType]);
                    } else {
                        $insertStmt = $pdo->prepare("
                            INSERT INTO user_documents (user_id, document_type, file_path, status, uploaded_at)
                            VALUES (?, ?, ?, 'pending', NOW())
                        ");
                        $insertStmt->execute([$userId, $documentType, $fileName]);
                    }
                    $successMessage = "Document uploaded successfully! It will be verified soon.";
                    
                    // Refresh documents list
                    $docStmt = $pdo->prepare("SELECT * FROM user_documents WHERE user_id = ? ORDER BY uploaded_at DESC");
                    $docStmt->execute([$userId]);
                    $documents = $docStmt->fetchAll();
                    
                } catch(PDOException $e) {
                    $errorMessage = "Failed to save document information";
                }
            } else {
                $errorMessage = "Failed to upload file";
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
    <title>My Profile | Sahaay Setu</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:opsz,wght@14..32,300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="../css/forms.css">
    <link rel="stylesheet" href="../css/responsive.css">
    <style>
        .dashboard-layout {
            max-width: 1400px;
            margin: 40px auto;
            padding: 0 32px;
            display: flex;
            gap: 30px;
            flex-wrap: wrap;
        }
        .dashboard-main {
            flex: 1;
            min-width: 300px;
        }
        .dashboard-header h1 {
            margin-bottom: 24px;
            color: #2d3e50;
        }
        .profile-container {
            display: flex;
            gap: 30px;
            flex-wrap: wrap;
        }
        .profile-sidebar {
            flex: 0 0 280px;
            background: white;
            border-radius: 24px;
            padding: 24px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.05);
            border: 1px solid #eef2f6;
            text-align: center;
        }
        .profile-avatar {
            text-align: center;
            margin-bottom: 20px;
        }
        .avatar-initials {
            width: 100px;
            height: 100px;
            background: linear-gradient(135deg, #2c7da0, #61a5c2);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 12px;
            font-size: 2rem;
            font-weight: 700;
            color: white;
        }
        .profile-status {
            margin-bottom: 20px;
            padding-bottom: 20px;
            border-bottom: 1px solid #eef2f6;
        }
        .status-badge {
            display: inline-block;
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
        }
        .status-badge.verified {
            background: #d4edda;
            color: #155724;
        }
        .profile-menu {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }
        .profile-menu-item {
            padding: 12px 16px;
            border-radius: 12px;
            border: none;
            background: transparent;
            text-align: left;
            cursor: pointer;
            font-weight: 500;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            gap: 12px;
        }
        .profile-menu-item i { width: 20px; }
        .profile-menu-item:hover { background: #e3f2fd; }
        .profile-menu-item.active {
            background: #2c7da0;
            color: white;
        }
        .profile-content {
            flex: 1;
            background: white;
            border-radius: 24px;
            padding: 32px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.05);
            border: 1px solid #eef2f6;
        }
        .profile-tab { display: none; }
        .profile-tab.active { display: block; }
        .profile-form .form-group {
            position: relative;
        }
        .edit-field {
            position: absolute;
            right: 10px;
            top: 35px;
            background: transparent;
            border: none;
            cursor: pointer;
            color: #2c7da0;
        }
        .documents-list {
            display: flex;
            flex-direction: column;
            gap: 16px;
        }
        .document-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 16px;
            background: #f8f9fa;
            border-radius: 16px;
            flex-wrap: wrap;
            gap: 12px;
        }
        .document-info {
            display: flex;
            align-items: center;
            gap: 16px;
        }
        .document-info i { font-size: 28px; color: #2c7da0; }
        .document-info h4 { margin-bottom: 4px; }
        .document-info p { font-size: 0.8rem; color: #6c757d; }
        .document-status {
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
        }
        .document-status.verified { background: #d4edda; color: #155724; }
        .document-status.pending { background: #fff3cd; color: #856404; }
        .security-section {
            margin-top: 32px;
            padding-top: 24px;
            border-top: 1px solid #eef2f6;
        }
        .alert {
            padding: 12px 20px;
            border-radius: 12px;
            margin-bottom: 20px;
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
        .notification-settings {
            display: flex;
            flex-direction: column;
            gap: 16px;
        }
        .setting-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 12px 0;
            border-bottom: 1px solid #eef2f6;
            flex-wrap: wrap;
            gap: 12px;
        }
        .toggle-switch {
            position: relative;
            display: inline-block;
            width: 50px;
            height: 24px;
        }
        .toggle-switch input {
            opacity: 0;
            width: 0;
            height: 0;
        }
        .toggle-slider {
            position: absolute;
            cursor: pointer;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background-color: #ccc;
            transition: 0.3s;
            border-radius: 24px;
        }
        .toggle-slider:before {
            position: absolute;
            content: "";
            height: 18px;
            width: 18px;
            left: 3px;
            bottom: 3px;
            background-color: white;
            transition: 0.3s;
            border-radius: 50%;
        }
        input:checked + .toggle-slider { background-color: #2c7da0; }
        input:checked + .toggle-slider:before { transform: translateX(26px); }
        @media (max-width: 768px) {
            .dashboard-layout { padding: 0 16px; }
            .profile-sidebar { flex: auto; }
        }
    </style>
</head>
<body>
    <div id="navbar"></div>
    
    <div class="dashboard-layout">
        <aside id="sidebar"></aside>
        
        <main class="dashboard-main">
            <div class="dashboard-header">
                <h1><i class="fas fa-user-circle"></i> My Profile</h1>
            </div>

            <?php if ($successMessage): ?>
                <div class="alert alert-success"><?php echo htmlspecialchars($successMessage); ?></div>
            <?php endif; ?>
            
            <?php if ($errorMessage): ?>
                <div class="alert alert-error"><?php echo htmlspecialchars($errorMessage); ?></div>
            <?php endif; ?>

            <div class="profile-container">
                <div class="profile-sidebar">
                    <div class="profile-avatar">
                        <div class="avatar-initials" id="avatarInitials"><?php echo htmlspecialchars($initials); ?></div>
                        <button class="btn btn-sm btn-outline" id="changePhotoBtn">
                            <i class="fas fa-camera"></i> Change
                        </button>
                    </div>
                    <div class="profile-status">
                        <div class="status-badge verified">
                            <i class="fas fa-check-circle"></i> KYC Verified
                        </div>
                    </div>
                    <div class="profile-menu">
                        <button class="profile-menu-item active" data-tab="personal">
                            <i class="fas fa-user"></i> Personal Info
                        </button>
                        <button class="profile-menu-item" data-tab="documents">
                            <i class="fas fa-file-alt"></i> Documents
                        </button>
                        <button class="profile-menu-item" data-tab="security">
                            <i class="fas fa-shield-alt"></i> Security
                        </button>
                        <button class="profile-menu-item" data-tab="notifications">
                            <i class="fas fa-bell"></i> Notifications
                        </button>
                    </div>
                </div>

                <div class="profile-content">
                    <!-- Personal Info Tab -->
                    <div class="profile-tab active" id="personalTab">
                        <form method="POST" action="" class="profile-form">
                            <input type="hidden" name="update_profile" value="1">
                            <div class="form-row">
                                <div class="form-group">
                                    <label>Full Name *</label>
                                    <input type="text" name="full_name" value="<?php echo htmlspecialchars($user['full_name']); ?>" required>
                                </div>
                                <div class="form-group">
                                    <label>Email Address</label>
                                    <input type="email" value="<?php echo htmlspecialchars($user['email']); ?>" readonly disabled style="background:#f5f5f5;">
                                </div>
                            </div>
                            <div class="form-row">
                                <div class="form-group">
                                    <label>Mobile Number *</label>
                                    <input type="tel" name="mobile" value="<?php echo htmlspecialchars($user['mobile']); ?>" required pattern="[0-9]{10}">
                                </div>
                                <div class="form-group">
                                    <label>Date of Birth</label>
                                    <input type="text" value="<?php echo htmlspecialchars($user['date_of_birth'] ?? 'Not provided'); ?>" readonly disabled style="background:#f5f5f5;">
                                </div>
                            </div>
                            <div class="form-row">
                                <div class="form-group">
                                    <label>State</label>
                                    <input type="text" name="state" value="<?php echo htmlspecialchars($user['state'] ?? ''); ?>">
                                </div>
                                <div class="form-group">
                                    <label>District</label>
                                    <input type="text" name="district" value="<?php echo htmlspecialchars($user['district'] ?? ''); ?>">
                                </div>
                            </div>
                            <div class="form-group">
                                <label>Occupation</label>
                                <select name="occupation">
                                    <option value="">Select Occupation</option>
                                    <option value="Farmer" <?php echo ($user['occupation'] ?? '') == 'Farmer' ? 'selected' : ''; ?>>Farmer</option>
                                    <option value="Student" <?php echo ($user['occupation'] ?? '') == 'Student' ? 'selected' : ''; ?>>Student</option>
                                    <option value="Homemaker" <?php echo ($user['occupation'] ?? '') == 'Homemaker' ? 'selected' : ''; ?>>Homemaker</option>
                                    <option value="Self-employed" <?php echo ($user['occupation'] ?? '') == 'Self-employed' ? 'selected' : ''; ?>>Self-employed</option>
                                    <option value="Salaried" <?php echo ($user['occupation'] ?? '') == 'Salaried' ? 'selected' : ''; ?>>Salaried</option>
                                    <option value="Unemployed" <?php echo ($user['occupation'] ?? '') == 'Unemployed' ? 'selected' : ''; ?>>Unemployed</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label>Annual Income</label>
                                <select name="annual_income">
                                    <option value="">Select Income Range</option>
                                    <option value="Below ₹1,00,000" <?php echo ($user['annual_income'] ?? '') == 'Below ₹1,00,000' ? 'selected' : ''; ?>>Below ₹1,00,000</option>
                                    <option value="₹1,00,000 - ₹3,00,000" <?php echo ($user['annual_income'] ?? '') == '₹1,00,000 - ₹3,00,000' ? 'selected' : ''; ?>>₹1,00,000 - ₹3,00,000</option>
                                    <option value="₹3,00,000 - ₹5,00,000" <?php echo ($user['annual_income'] ?? '') == '₹3,00,000 - ₹5,00,000' ? 'selected' : ''; ?>>₹3,00,000 - ₹5,00,000</option>
                                    <option value="₹5,00,000 - ₹8,00,000" <?php echo ($user['annual_income'] ?? '') == '₹5,00,000 - ₹8,00,000' ? 'selected' : ''; ?>>₹5,00,000 - ₹8,00,000</option>
                                    <option value="Above ₹8,00,000" <?php echo ($user['annual_income'] ?? '') == 'Above ₹8,00,000' ? 'selected' : ''; ?>>Above ₹8,00,000</option>
                                </select>
                            </div>
                            <button type="submit" class="btn btn-primary">Save Changes</button>
                        </form>
                    </div>

                    <!-- Documents Tab -->
                    <div class="profile-tab" id="documentsTab">
                        <div class="documents-list">
                            <?php
                            $documentStatus = [];
                            foreach ($documents as $doc) {
                                $documentStatus[$doc['document_type']] = $doc;
                            }
                            
                            $docTypes = [
                                'aadhaar' => ['name' => 'Aadhaar Card', 'icon' => 'fa-id-card'],
                                'pan' => ['name' => 'PAN Card', 'icon' => 'fa-address-card'],
                                'income_certificate' => ['name' => 'Income Certificate', 'icon' => 'fa-tachometer-alt'],
                                'caste_certificate' => ['name' => 'Caste Certificate', 'icon' => 'fa-graduation-cap'],
                                'education' => ['name' => 'Educational Certificate', 'icon' => 'fa-certificate']
                            ];
                            
                            foreach ($docTypes as $type => $info):
                                $status = isset($documentStatus[$type]) ? $documentStatus[$type]['status'] : null;
                                $fileName = isset($documentStatus[$type]) ? $documentStatus[$type]['file_path'] : null;
                            ?>
                            <div class="document-item">
                                <div class="document-info">
                                    <i class="fas <?php echo $info['icon']; ?>"></i>
                                    <div>
                                        <h4><?php echo $info['name']; ?></h4>
                                        <p>
                                            <?php if ($status === 'verified'): ?>
                                                Verified ✓
                                            <?php elseif ($status === 'pending'): ?>
                                                Pending verification
                                            <?php else: ?>
                                                Not uploaded
                                            <?php endif; ?>
                                        </p>
                                    </div>
                                </div>
                                <?php if ($status === 'verified'): ?>
                                    <span class="document-status verified">Verified</span>
                                <?php elseif ($status === 'pending'): ?>
                                    <span class="document-status pending">Pending Verification</span>
                                <?php else: ?>
                                    <form method="POST" action="" enctype="multipart/form-data" style="display: inline;">
                                        <input type="hidden" name="upload_document" value="1">
                                        <input type="hidden" name="document_type" value="<?php echo $type; ?>">
                                        <input type="file" name="document_file" accept=".jpg,.jpeg,.png,.pdf" style="display: none;" id="file_<?php echo $type; ?>" onchange="this.form.submit()">
                                        <button type="button" class="btn btn-sm btn-outline" onclick="document.getElementById('file_<?php echo $type; ?>').click()">
                                            <i class="fas fa-upload"></i> Upload
                                        </button>
                                    </form>
                                <?php endif; ?>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <!-- Security Tab -->
                    <div class="profile-tab" id="securityTab">
                        <form method="POST" action="">
                            <input type="hidden" name="change_password" value="1">
                            <h3>Change Password</h3>
                            <div class="form-group">
                                <label>Current Password</label>
                                <input type="password" name="current_password" required>
                            </div>
                            <div class="form-group">
                                <label>New Password</label>
                                <input type="password" name="new_password" required>
                                <small>Minimum 6 characters</small>
                            </div>
                            <div class="form-group">
                                <label>Confirm New Password</label>
                                <input type="password" name="confirm_password" required>
                            </div>
                            <button type="submit" class="btn btn-primary">Update Password</button>
                        </form>
                        
                        <div class="security-section">
                            <h3>Two-Factor Authentication</h3>
                            <p>Add an extra layer of security to your account</p>
                            <button class="btn btn-outline" onclick="alert('2FA setup will be available soon!')">Enable 2FA</button>
                        </div>
                    </div>

                    <!-- Notifications Tab -->
                    <div class="profile-tab" id="notificationsTab">
                        <form method="POST" action="">
                            <input type="hidden" name="update_notifications" value="1">
                            <h3>Notification Preferences</h3>
                            <div class="notification-settings">
                                <div class="setting-item">
                                    <div>
                                        <strong><i class="fas fa-envelope"></i> Email Notifications</strong>
                                        <p style="font-size: 0.8rem; color: #6c757d;">Receive updates via email</p>
                                    </div>
                                    <label class="toggle-switch">
                                        <input type="checkbox" name="email_notifications" value="1" <?php echo $notificationSettings['email_notifications'] ? 'checked' : ''; ?>>
                                        <span class="toggle-slider"></span>
                                    </label>
                                </div>
                                <div class="setting-item">
                                    <div>
                                        <strong><i class="fas fa-sms"></i> SMS Notifications</strong>
                                        <p style="font-size: 0.8rem; color: #6c757d;">Receive updates via SMS</p>
                                    </div>
                                    <label class="toggle-switch">
                                        <input type="checkbox" name="sms_notifications" value="1" <?php echo $notificationSettings['sms_notifications'] ? 'checked' : ''; ?>>
                                        <span class="toggle-slider"></span>
                                    </label>
                                </div>
                                <div class="setting-item">
                                    <div>
                                        <strong><i class="fas fa-hand-holding-heart"></i> Scheme Alerts</strong>
                                        <p style="font-size: 0.8rem; color: #6c757d;">New government scheme notifications</p>
                                    </div>
                                    <label class="toggle-switch">
                                        <input type="checkbox" name="scheme_alerts" value="1" <?php echo $notificationSettings['scheme_alerts'] ? 'checked' : ''; ?>>
                                        <span class="toggle-slider"></span>
                                    </label>
                                </div>
                                <div class="setting-item">
                                    <div>
                                        <strong><i class="fas fa-briefcase"></i> Job Alerts</strong>
                                        <p style="font-size: 0.8rem; color: #6c757d;">New job postings near you</p>
                                    </div>
                                    <label class="toggle-switch">
                                        <input type="checkbox" name="job_alerts" value="1" <?php echo $notificationSettings['job_alerts'] ? 'checked' : ''; ?>>
                                        <span class="toggle-slider"></span>
                                    </label>
                                </div>
                            </div>
                            <button type="submit" class="btn btn-primary" style="margin-top: 20px;">Save Preferences</button>
                        </form>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <div id="footer"></div>

    <script src="../js/main.js"></script>
    <script src="../js/auth.js"></script>
    <script>
        // Tab switching
        document.querySelectorAll('.profile-menu-item').forEach(item => {
            item.addEventListener('click', function() {
                const tabName = this.getAttribute('data-tab');
                
                document.querySelectorAll('.profile-menu-item').forEach(btn => btn.classList.remove('active'));
                this.classList.add('active');
                
                document.querySelectorAll('.profile-tab').forEach(tab => tab.classList.remove('active'));
                document.getElementById(tabName + 'Tab').classList.add('active');
            });
        });
        
        // Load components
        fetch('../components/navbar.html')
            .then(res => res.text())
            .then(data => document.getElementById('navbar').innerHTML = data);
        
        fetch('../components/sidebar.html')
            .then(res => res.text())
            .then(data => document.getElementById('sidebar').innerHTML = data);
        
        fetch('../components/footer.html')
            .then(res => res.text())
            .then(data => document.getElementById('footer').innerHTML = data);
    </script>
</body>
</html>