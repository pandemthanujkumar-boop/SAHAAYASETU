<?php
// ========== api/get_scheme.php ==========
require_once '../config/db.php';

header('Content-Type: application/json');

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    echo json_encode(['error' => 'Invalid scheme ID']);
    exit();
}

$schemeId = intval($_GET['id']);

try {
    $pdo = getDBConnection();
    $stmt = $pdo->prepare("SELECT * FROM schemes WHERE id = ? AND is_active = 1");
    $stmt->execute([$schemeId]);
    $scheme = $stmt->fetch();
    
    if ($scheme) {
        echo json_encode($scheme);
    } else {
        echo json_encode(['error' => 'Scheme not found']);
    }
} catch(PDOException $e) {
    echo json_encode(['error' => 'Database error']);
}
?>