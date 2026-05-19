<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: GET, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

require_once 'db.php';

$database = new Database();
$db = $database->getConnection();

$action = isset($_GET['action']) ? $_GET['action'] : 'dashboard_stats';

if ($action === 'dashboard_stats') {
    $stats = [];
    
    $res = $db->query("SELECT COUNT(*) as count FROM users WHERE role = 'customer'")->fetch();
    $stats['total_customers'] = $res['count'];
    
    $res = $db->query("SELECT COUNT(*) as count FROM products")->fetch();
    $stats['total_products'] = $res['count'];
    
    $res = $db->query("SELECT COUNT(*) as count, COALESCE(SUM(total_amount), 0) as total_revenue FROM orders WHERE status != 'cancelled'")->fetch();
    $stats['total_orders'] = $res['count'];
    $stats['total_revenue'] = round($res['total_revenue'], 2);
    
    // Vendas por status
    $res = $db->query("SELECT status, COUNT(*) as count FROM orders GROUP BY status")->fetchAll();
    $stats['orders_by_status'] = $res;
    
    echo json_encode(["status" => "success", "data" => $stats]);
    exit();
}

if ($action === 'export_sales_report') {
    $res = $db->query("SELECT o.id, o.created_at, u.name as customer, o.total_amount, o.status, o.payment_method FROM orders o JOIN users u ON o.user_id = u.id ORDER BY o.id DESC")->fetchAll();
    echo json_encode(["status" => "success", "data" => $res]);
    exit();
}

http_response_code(400);
echo json_encode(["status" => "error", "message" => "Ação administrativa desconhecida."]);
