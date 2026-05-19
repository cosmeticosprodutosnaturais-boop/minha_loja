<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: POST, GET, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

require_once 'db.php';

$database = new Database();
$db = $database->getConnection();

// Validação de estoque do carrinho e cupons
$action = isset($_GET['action']) ? $_GET['action'] : '';
$data = json_decode(file_get_contents("php://input"), true);

if ($action === 'validate_coupon') {
    $code = isset($_GET['code']) ? strtoupper($_GET['code']) : '';
    if ($code === 'SHEIN20' || $code === 'SHELEGANZ20') {
        echo json_encode(["status" => "success", "discount_percentage" => 20, "message" => "Cupom de 20% aplicado com sucesso!"]);
    } elseif ($code === 'FREESHIP' || $code === 'VIP10') {
        echo json_encode(["status" => "success", "discount_percentage" => 10, "message" => "Cupom de 10% de Desconto VIP aplicado!"]);
    } else {
        http_response_code(400);
        echo json_encode(["status" => "error", "message" => "Cupom inválido ou expirado."]);
    }
    exit();
}

echo json_encode(["status" => "success", "message" => "Operação no carrinho concluída."]);
