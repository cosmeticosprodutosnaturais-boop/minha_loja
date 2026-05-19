<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: POST, GET, OPTIONS");
header("Access-Control-Max-Age: 3600");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

require_once 'db.php';

$database = new Database();
$db = $database->getConnection();

$action = isset($_GET['action']) ? $_GET['action'] : '';
$data = json_decode(file_get_contents("php://input"), true);

switch ($action) {
    case 'register':
        if (!empty($data['name']) && !empty($data['email']) && !empty($data['password'])) {
            $check_query = "SELECT id FROM users WHERE email = :email";
            $stmt = $db->prepare($check_query);
            $stmt->execute([':email' => $data['email']]);
            
            if ($stmt->rowCount() > 0) {
                http_response_code(400);
                echo json_encode(["status" => "error", "message" => "Este e-mail já está registrado."]);
                break;
            }

            $query = "INSERT INTO users (name, email, password_hash, role, phone, address) VALUES (:name, :email, :password_hash, :role, :phone, :address)";
            $stmt = $db->prepare($query);
            
            $password_hash = password_hash($data['password'], PASSWORD_BCRYPT);
            $role = isset($data['role']) && $data['role'] === 'admin' ? 'admin' : 'customer';
            
            if ($stmt->execute([
                ':name' => $data['name'],
                ':email' => $data['email'],
                ':password_hash' => $password_hash,
                ':role' => $role,
                ':phone' => isset($data['phone']) ? $data['phone'] : null,
                ':address' => isset($data['address']) ? $data['address'] : null
            ])) {
                $user_id = $db->lastInsertId();
                http_response_code(201);
                echo json_encode([
                    "status" => "success",
                    "message" => "Usuário cadastrado com sucesso!",
                    "user" => [
                        "id" => $user_id,
                        "name" => $data['name'],
                        "email" => $data['email'],
                        "role" => $role
                    ]
                ]);
            } else {
                http_response_code(500);
                echo json_encode(["status" => "error", "message" => "Não foi possível cadastrar o usuário."]);
            }
        } else {
            http_response_code(400);
            echo json_encode(["status" => "error", "message" => "Dados incompletos."]);
        }
        break;

    case 'login':
        if (!empty($data['email']) && !empty($data['password'])) {
            $query = "SELECT id, name, email, password_hash, role, phone, address FROM users WHERE email = :email";
            $stmt = $db->prepare($query);
            $stmt->execute([':email' => $data['email']]);
            $user = $stmt->fetch();

            if ($user && password_verify($data['password'], $user['password_hash'])) {
                unset($user['password_hash']);
                $token = bin2hex(random_bytes(32)); // Token de simulação de sessão
                http_response_code(200);
                echo json_encode([
                    "status" => "success",
                    "message" => "Login realizado com sucesso!",
                    "token" => $token,
                    "user" => $user
                ]);
            } else {
                http_response_code(401);
                echo json_encode(["status" => "error", "message" => "Credenciais inválidas."]);
            }
        } else {
            http_response_code(400);
            echo json_encode(["status" => "error", "message" => "E-mail e senha são obrigatórios."]);
        }
        break;

    case 'recover':
        if (!empty($data['email'])) {
            $query = "SELECT id, name FROM users WHERE email = :email";
            $stmt = $db->prepare($query);
            $stmt->execute([':email' => $data['email']]);
            $user = $stmt->fetch();

            if ($user) {
                // Simulação de envio de link de recuperação
                $reset_token = bin2hex(random_bytes(16));
                http_response_code(200);
                echo json_encode([
                    "status" => "success",
                    "message" => "Instruções de recuperação enviadas para o e-mail.",
                    "reset_token" => $reset_token
                ]);
            } else {
                http_response_code(404);
                echo json_encode(["status" => "error", "message" => "E-mail não encontrado."]);
            }
        } else {
            http_response_code(400);
            echo json_encode(["status" => "error", "message" => "E-mail é obrigatório."]);
        }
        break;

    case 'logout':
        http_response_code(200);
        echo json_encode(["status" => "success", "message" => "Sessão encerrada com sucesso."]);
        break;

    default:
        http_response_code(400);
        echo json_encode(["status" => "error", "message" => "Ação de autenticação desconhecida."]);
        break;
}
