<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: POST, GET, PUT, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

require_once 'db.php';

$database = new Database();
$db = $database->getConnection();

$method = $_SERVER['REQUEST_METHOD'];
$action = isset($_GET['action']) ? $_GET['action'] : '';

if ($method === 'GET') {
    $user_id = isset($_GET['user_id']) ? intval($_GET['user_id']) : null;
    $order_id = isset($_GET['order_id']) ? intval($_GET['order_id']) : null;

    if ($order_id) {
        $stmt = $db->prepare("SELECT * FROM orders WHERE id = :id");
        $stmt->execute([':id' => $order_id]);
        $order = $stmt->fetch();
        if ($order) {
            $itemsStmt = $db->prepare("SELECT oi.*, p.title_pt, p.title_en, p.image_url, p.sku FROM order_items oi JOIN products p ON oi.product_id = p.id WHERE oi.order_id = :order_id");
            $itemsStmt->execute([':order_id' => $order_id]);
            $order['items'] = $itemsStmt->fetchAll();
            echo json_encode(["status" => "success", "data" => $order]);
        } else {
            http_response_code(404);
            echo json_encode(["status" => "error", "message" => "Pedido não encontrado."]);
        }
    } elseif ($user_id) {
        $stmt = $db->prepare("SELECT * FROM orders WHERE user_id = :user_id ORDER BY id DESC");
        $stmt->execute([':user_id' => $user_id]);
        $orders = $stmt->fetchAll();
        foreach ($orders as &$ord) {
            $itemsStmt = $db->prepare("SELECT oi.*, p.title_pt, p.title_en, p.image_url FROM order_items oi JOIN products p ON oi.product_id = p.id WHERE oi.order_id = :order_id");
            $itemsStmt->execute([':order_id' => $ord['id']]);
            $ord['items'] = $itemsStmt->fetchAll();
        }
        echo json_encode(["status" => "success", "data" => $orders]);
    } else {
        // Retorna todos os pedidos (Para Admin)
        $stmt = $db->query("SELECT o.*, u.name as customer_name, u.email as customer_email FROM orders o JOIN users u ON o.user_id = u.id ORDER BY o.id DESC");
        $orders = $stmt->fetchAll();
        echo json_encode(["status" => "success", "data" => $orders]);
    }
} elseif ($method === 'POST') {
    $data = json_decode(file_get_contents("php://input"), true);
    if (!empty($data['user_id']) && !empty($data['items']) && !empty($data['total_amount'])) {
        try {
            $db->beginTransaction();
            $stmt = $db->prepare("INSERT INTO orders (user_id, total_amount, currency, shipping_address, payment_method, status, tracking_code) VALUES (:user_id, :total_amount, :currency, :shipping_address, :payment_method, :status, :tracking_code)");
            $tracking = 'SHN' . rand(100000000, 999999999) . 'BR';
            $stmt->execute([
                ':user_id' => $data['user_id'],
                ':total_amount' => $data['total_amount'],
                ':currency' => isset($data['currency']) ? $data['currency'] : 'USD',
                ':shipping_address' => $data['shipping_address'],
                ':payment_method' => $data['payment_method'],
                ':status' => 'paid',
                ':tracking_code' => $tracking
            ]);
            $order_id = $db->lastInsertId();

            $itemStmt = $db->prepare("INSERT INTO order_items (order_id, product_id, quantity, unit_price, size, color) VALUES (:order_id, :product_id, :quantity, :unit_price, :size, :color)");
            foreach ($data['items'] as $item) {
                $itemStmt->execute([
                    ':order_id' => $order_id,
                    ':product_id' => $item['product_id'],
                    ':quantity' => $item['quantity'],
                    ':unit_price' => $item['unit_price'],
                    ':size' => isset($item['size']) ? $item['size'] : 'M',
                    ':color' => isset($item['color']) ? $item['color'] : 'Standard'
                ]);
                
                // Reduz estoque
                $upStock = $db->prepare("UPDATE products SET stock = GREATEST(0, stock - :qty) WHERE id = :pid");
                $upStock->execute([':qty' => $item['quantity'], ':pid' => $item['product_id']]);
            }
            $db->commit();
            http_response_code(201);
            echo json_encode(["status" => "success", "message" => "Pedido realizado com sucesso!", "order_id" => $order_id, "tracking_code" => $tracking]);
        } catch(Exception $e) {
            $db->rollBack();
            http_response_code(500);
            echo json_encode(["status" => "error", "message" => "Erro ao processar pedido: " . $e->getMessage()]);
        }
    } else {
        http_response_code(400);
        echo json_encode(["status" => "error", "message" => "Dados do pedido inválidos."]);
    }
} elseif ($method === 'PUT') {
    // Atualização de status de pedido pelo Admin
    $data = json_decode(file_get_contents("php://input"), true);
    $order_id = isset($_GET['order_id']) ? intval($_GET['order_id']) : null;
    if ($order_id && !empty($data['status'])) {
        $stmt = $db->prepare("UPDATE orders SET status = :status WHERE id = :id");
        if ($stmt->execute([':status' => $data['status'], ':id' => $order_id])) {
            echo json_encode(["status" => "success", "message" => "Status do pedido atualizado para " . $data['status']]);
        } else {
            http_response_code(500);
            echo json_encode(["status" => "error", "message" => "Erro ao atualizar status."]);
        }
    }
}
