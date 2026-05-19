<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: POST, GET, PUT, DELETE, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

require_once 'db.php';

$database = new Database();
$db = $database->getConnection();

$method = $_SERVER['REQUEST_METHOD'];
$id = isset($_GET['id']) ? intval($_GET['id']) : null;
$action = isset($_GET['action']) ? $_GET['action'] : '';

if ($action === 'categories' && $method === 'GET') {
    $stmt = $db->query("SELECT * FROM categories ORDER BY id ASC");
    $categories = $stmt->fetchAll();
    echo json_encode(["status" => "success", "data" => $categories]);
    exit();
}

switch ($method) {
    case 'GET':
        if ($id) {
            $stmt = $db->prepare("SELECT p.*, c.name_pt as category_name_pt, c.name_en as category_name_en FROM products p LEFT JOIN categories c ON p.category_id = c.id WHERE p.id = :id");
            $stmt->execute([':id' => $id]);
            $product = $stmt->fetch();
            if ($product) {
                echo json_encode(["status" => "success", "data" => $product]);
            } else {
                http_response_code(404);
                echo json_encode(["status" => "error", "message" => "Produto não encontrado."]);
            }
        } else {
            $sql = "SELECT p.*, c.name_pt as category_name_pt, c.name_en as category_name_en FROM products p LEFT JOIN categories c ON p.category_id = c.id";
            $whereClause = [];
            $params = [];

            if (isset($_GET['category']) && !empty($_GET['category'])) {
                $whereClause[] = "c.slug = :category";
                $params[':category'] = $_GET['category'];
            }
            if (isset($_GET['search']) && !empty($_GET['search'])) {
                $whereClause[] = "(p.title_pt LIKE :search OR p.title_en LIKE :search)";
                $params[':search'] = '%' . $_GET['search'] . '%';
            }
            if (isset($_GET['is_flash_sale']) && $_GET['is_flash_sale'] == '1') {
                $whereClause[] = "p.is_flash_sale = 1";
            }
            if (isset($_GET['is_trending']) && $_GET['is_trending'] == '1') {
                $whereClause[] = "p.is_trending = 1";
            }

            if (!empty($whereClause)) {
                $sql .= " WHERE " . implode(" AND ", $whereClause);
            }

            $sql .= " ORDER BY p.id DESC";
            $stmt = $db->prepare($sql);
            $stmt->execute($params);
            $products = $stmt->fetchAll();
            echo json_encode(["status" => "success", "count" => count($products), "data" => $products]);
        }
        break;

    case 'POST':
        $data = json_decode(file_get_contents("php://input"), true);
        if (!empty($data['title_pt']) && !empty($data['price']) && !empty($data['category_id'])) {
            $query = "INSERT INTO products (category_id, sku, title_pt, title_en, description_pt, description_en, price, old_price, stock, image_url, is_flash_sale, is_trending) VALUES (:category_id, :sku, :title_pt, :title_en, :description_pt, :description_en, :price, :old_price, :stock, :image_url, :is_flash_sale, :is_trending)";
            $stmt = $db->prepare($query);
            $sku = !empty($data['sku']) ? $data['sku'] : 'SKU-' . rand(1000, 9999);
            
            if ($stmt->execute([
                ':category_id' => $data['category_id'],
                ':sku' => $sku,
                ':title_pt' => $data['title_pt'],
                ':title_en' => isset($data['title_en']) ? $data['title_en'] : $data['title_pt'],
                ':description_pt' => isset($data['description_pt']) ? $data['description_pt'] : '',
                ':description_en' => isset($data['description_en']) ? $data['description_en'] : '',
                ':price' => $data['price'],
                ':old_price' => isset($data['old_price']) ? $data['old_price'] : null,
                ':stock' => isset($data['stock']) ? $data['stock'] : 100,
                ':image_url' => isset($data['image_url']) ? $data['image_url'] : 'https://images.unsplash.com/photo-1490481651871-ab68de25d43d?w=800',
                ':is_flash_sale' => isset($data['is_flash_sale']) ? $data['is_flash_sale'] : 0,
                ':is_trending' => isset($data['is_trending']) ? $data['is_trending'] : 0
            ])) {
                http_response_code(201);
                echo json_encode(["status" => "success", "message" => "Produto criado com sucesso!", "id" => $db->lastInsertId()]);
            } else {
                http_response_code(500);
                echo json_encode(["status" => "error", "message" => "Erro ao criar o produto."]);
            }
        } else {
            http_response_code(400);
            echo json_encode(["status" => "error", "message" => "Campos obrigatórios ausentes."]);
        }
        break;

    case 'PUT':
        if (!$id) {
            http_response_code(400);
            echo json_encode(["status" => "error", "message" => "ID do produto não fornecido."]);
            break;
        }
        $data = json_decode(file_get_contents("php://input"), true);
        if (!empty($data)) {
            $fields = [];
            $params = [':id' => $id];
            foreach (['category_id', 'sku', 'title_pt', 'title_en', 'description_pt', 'description_en', 'price', 'old_price', 'stock', 'image_url', 'is_flash_sale', 'is_trending'] as $field) {
                if (isset($data[$field])) {
                    $fields[] = "$field = :$field";
                    $params[":$field"] = $data[$field];
                }
            }
            if (!empty($fields)) {
                $sql = "UPDATE products SET " . implode(", ", $fields) . " WHERE id = :id";
                $stmt = $db->prepare($sql);
                if ($stmt->execute($params)) {
                    echo json_encode(["status" => "success", "message" => "Produto atualizado com sucesso!"]);
                } else {
                    http_response_code(500);
                    echo json_encode(["status" => "error", "message" => "Erro ao atualizar produto."]);
                }
            } else {
                http_response_code(400);
                echo json_encode(["status" => "error", "message" => "Nenhum dado válido fornecido para atualização."]);
            }
        }
        break;

    case 'DELETE':
        if ($id) {
            $stmt = $db->prepare("DELETE FROM products WHERE id = :id");
            if ($stmt->execute([':id' => $id])) {
                echo json_encode(["status" => "success", "message" => "Produto excluído com sucesso!"]);
            } else {
                http_response_code(500);
                echo json_encode(["status" => "error", "message" => "Erro ao excluir o produto."]);
            }
        } else {
            http_response_code(400);
            echo json_encode(["status" => "error", "message" => "ID do produto é obrigatório."]);
        }
        break;

    default:
        http_response_code(405);
        echo json_encode(["status" => "error", "message" => "Método não permitido."]);
        break;
}
