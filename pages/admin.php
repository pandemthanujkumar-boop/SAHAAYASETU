<?php
// ========== admin/support.php - Admin Panel for Managing Tickets ==========
require_once '../db.php';

// Check if user is admin
if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin') {
    header('Location: ../login.php');
    exit();
}

$pdo = getDBConnection();

// Fetch all tickets
$stmt = $pdo->prepare("
    SELECT t.*, u.full_name, u.email, u.mobile,
           (SELECT COUNT(*) FROM support_ticket_replies WHERE ticket_id = t.id) as reply_count
    FROM support_tickets t
    LEFT JOIN users u ON t.user_id = u.id
    ORDER BY 
        CASE t.status 
            WHEN 'open' THEN 1 
            WHEN 'in_progress' THEN 2 
            ELSE 3 
        END,
        t.created_at DESC
");
$stmt->execute();
$tickets = $stmt->fetchAll();

// Update ticket status
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    $ticketId = intval($_POST['ticket_id']);
    $status = $_POST['status'];
    
    $updateStmt = $pdo->prepare("UPDATE support_tickets SET status = ?, updated_at = NOW() WHERE id = ?");
    $updateStmt->execute([$status, $ticketId]);
    
    header('Location: support.php');
    exit();
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Admin - Support Tickets</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        body { font-family: 'Inter', sans-serif; background: #f8f9fa; margin: 0; padding: 20px; }
        .container { max-width: 1400px; margin: 0 auto; }
        .ticket-table { width: 100%; background: white; border-radius: 16px; overflow: hidden; box-shadow: 0 4px 12px rgba(0,0,0,0.1); }
        .ticket-table th, .ticket-table td { padding: 15px; text-align: left; border-bottom: 1px solid #eef2f6; }
        .ticket-table th { background: #2c7da0; color: white; }
        .status-badge { padding: 4px 12px; border-radius: 20px; font-size: 0.75rem; font-weight: 600; }
        .status-open { background: #e3f2fd; color: #1976d2; }
        .status-in_progress { background: #fff3e0; color: #ed6c02; }
        .status-resolved { background: #d4edda; color: #155724; }
        .status-closed { background: #e9ecef; color: #6c757d; }
        select, button { padding: 6px 12px; border-radius: 8px; border: 1px solid #ddd; cursor: pointer; }
        button { background: #2c7da0; color: white; border: none; }
    </style>
</head>
<body>
    <div class="container">
        <h1><i class="fas fa-ticket-alt"></i> Support Tickets Management</h1>
        
        <table class="ticket-table">
            <thead>
                <tr><th>Ticket #</th><th>User</th><th>Category</th><th>Subject</th><th>Status</th><th>Priority</th><th>Created</th><th>Replies</th><th>Action</th></tr>
            </thead>
            <tbody>
                <?php foreach ($tickets as $ticket): ?>
                <tr>
                    <td><?php echo htmlspecialchars($ticket['ticket_number']); ?></td>
                    <td><?php echo htmlspecialchars($ticket['full_name'] ?? 'Guest'); ?><br><small><?php echo htmlspecialchars($ticket['email'] ?? ''); ?></small></td>
                    <td><?php echo ucfirst($ticket['category']); ?></td>
                    <td><?php echo htmlspecialchars(substr($ticket['subject'], 0, 50)); ?>...</td>
                    <td>
                        <span class="status-badge status-<?php echo $ticket['status']; ?>">
                            <?php echo ucfirst(str_replace('_', ' ', $ticket['status'])); ?>
                        </span>
                    </td>
                    <td><?php echo ucfirst($ticket['priority']); ?></td>
                    <td><?php echo date('d M Y', strtotime($ticket['created_at'])); ?></td>
                    <td><?php echo $ticket['reply_count']; ?></td>
                    <td>
                        <form method="POST" style="display: inline;">
                            <input type="hidden" name="ticket_id" value="<?php echo $ticket['id']; ?>">
                            <select name="status">
                                <option value="open" <?php echo $ticket['status'] == 'open' ? 'selected' : ''; ?>>Open</option>
                                <option value="in_progress" <?php echo $ticket['status'] == 'in_progress' ? 'selected' : ''; ?>>In Progress</option>
                                <option value="resolved" <?php echo $ticket['status'] == 'resolved' ? 'selected' : ''; ?>>Resolved</option>
                                <option value="closed" <?php echo $ticket['status'] == 'closed' ? 'selected' : ''; ?>>Closed</option>
                            </select>
                            <button type="submit" name="update_status">Update</button>
                        </form>
                        <a href="view_ticket.php?id=<?php echo $ticket['id']; ?>" style="display: inline-block; margin-top: 5px;">View Details</a>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</body>
</html>