<?php
/**
 * =====================================================
 * AJAX HELPER - Get customer statistics
 * =====================================================
 */

require_once 'includes/config.php';

if (!isAdmin()) {
    http_response_code(403);
    echo json_encode(['error' => 'Unauthorized']);
    exit();
}

$customer_id = isset($_GET['customer_id']) ? (int)$_GET['customer_id'] : 0;

if ($customer_id) {
    // Get customer stats
    $stmt = $pdo->prepare("
        SELECT 
            COUNT(*) as total_shipments,
            SUM(CASE WHEN status = 'in_transit' THEN 1 ELSE 0 END) as in_transit,
            SUM(CASE WHEN status = 'delivered' THEN 1 ELSE 0 END) as delivered
        FROM shipments 
        WHERE customer_id = ?
    ");
    $stmt->execute([$customer_id]);
    $stats = $stmt->fetch();
    
    echo json_encode([
        'success' => true,
        'total_shipments' => $stats['total_shipments'] ?? 0,
        'in_transit' => $stats['in_transit'] ?? 0,
        'delivered' => $stats['delivered'] ?? 0
    ]);
} else {
    echo json_encode(['success' => false]);
}
?>