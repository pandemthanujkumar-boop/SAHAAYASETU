<?php
// Optional: show ticket status if session exists
$open_tickets = 0;
if (session_status() === PHP_SESSION_ACTIVE && isset($_SESSION['user_id'])) {
    require_once __DIR__ . '/../db.php';
    $stmt = mysqli_prepare($conn, "SELECT COUNT(*) FROM tickets WHERE user_id = ? AND status != 'closed'");
    mysqli_stmt_bind_param($stmt, "i", $_SESSION['user_id']);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_bind_result($stmt, $open_tickets);
    mysqli_stmt_fetch($stmt);
    mysqli_stmt_close($stmt);
}
?>
<footer class="footer">
    <div class="container">
        <p>🇮🇳 Sahaay-Setu – An initiative for Digital India | Helpline: 1800-123-4567</p>
        <?php if ($open_tickets > 0): ?>
            <p><i class="fas fa-ticket-alt"></i> You have <?php echo $open_tickets; ?> active support ticket(s).</p>
        <?php endif; ?>
        <p>© <?php echo date('Y'); ?> All rights reserved | Dedicated to your service</p>
    </div>
</footer>