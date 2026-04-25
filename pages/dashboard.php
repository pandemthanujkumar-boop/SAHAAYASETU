<?php
// ========== pages/dashboard.php ==========
session_start(); // ✅ important

require_once '../db.php';

// Redirect if not logged in
if (!isLoggedIn()) {
    $_SESSION['redirect_after_login'] = 'dashboard.php';
    header('Location: login.php');
    exit();
}

$pdo = getDBConnection();
$userId = $_SESSION['user_id'];
$userName = $_SESSION['user_name'];

// Fetch dashboard statistics
try {
    $schemeStmt = $pdo->prepare("SELECT COUNT(*) as total FROM scheme_applications WHERE user_id = ?");
    $schemeStmt->execute([$userId]);
    $schemesApplied = $schemeStmt->fetch()['total'];

    $jobStmt = $pdo->prepare("SELECT COUNT(*) as total FROM job_applications WHERE applicant_id = ?");
    $jobStmt->execute([$userId]);
    $jobsApplied = $jobStmt->fetch()['total'];

    $ticketStmt = $pdo->prepare("SELECT COUNT(*) as total FROM support_tickets WHERE user_id = ?");
    $ticketStmt->execute([$userId]);
    $supportTickets = $ticketStmt->fetch()['total'];

    $openTicketStmt = $pdo->prepare("SELECT COUNT(*) as total FROM support_tickets WHERE user_id = ? AND status IN ('open','in_progress')");
    $openTicketStmt->execute([$userId]);
    $openTickets = $openTicketStmt->fetch()['total'];

    $notificationStmt = $pdo->prepare("SELECT COUNT(*) as total FROM notifications WHERE user_id = ? AND is_read = 0");
    $notificationStmt->execute([$userId]);
    $unreadNotifications = $notificationStmt->fetch()['total'];

} catch(PDOException $e) {
    $schemesApplied = $jobsApplied = $supportTickets = $openTickets = $unreadNotifications = 0;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Dashboard</title>

<link rel="stylesheet" href="../css/style.css">
<link rel="stylesheet" href="../css/dashboard.css">

<style>
.dashboard-container { max-width: 1200px; margin: 40px auto; padding: 20px; }
.stat-card { background: #fff; padding: 20px; border-radius: 12px; margin-bottom: 15px; }
</style>
</head>

<body>

<div class="dashboard-container">

<h2>Welcome, <?php echo htmlspecialchars($userName); ?> 👋</h2>

<?php if (isset($_SESSION['success'])): ?>
    <div class="alert alert-success">
        <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
    </div>
<?php endif; ?>

<?php if (isset($_SESSION['error'])): ?>
    <div class="alert alert-error">
        <?php echo $_SESSION['error']; unset($_SESSION['error']); ?>
    </div>
<?php endif; ?>

<div class="stat-card">
    <h3>Schemes Applied: <?php echo $schemesApplied; ?></h3>
</div>

<div class="stat-card">
    <h3>Jobs Applied: <?php echo $jobsApplied; ?></h3>
</div>

<div class="stat-card">
    <h3>Support Tickets: <?php echo $supportTickets; ?></h3>
</div>

<div class="stat-card">
    <h3>Open Tickets: <?php echo $openTickets; ?></h3>
</div>

<div class="stat-card">
    <h3>Unread Notifications: <?php echo $unreadNotifications; ?></h3>
</div>

<br>

<a href="logout.php">Logout</a>

</div>

</body>
</html>