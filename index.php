<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, X-API-Key");
header("Content-Type: application/json; charset=UTF-8");

if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    http_response_code(200);
    exit(0);
}

require_once 'config/Database.php';

function authenticate($db) {
    $headers = getallheaders();
    $api_key = $headers['X-API-Key'] ?? '';
    
    if (empty($api_key)) {
        http_response_code(401);
        echo json_encode(["message" => "API key is required"]);
        exit;
    }
    
    $query = "SELECT * FROM api_keys WHERE api_key = :api_key AND is_active = TRUE";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':api_key', $api_key);
    $stmt->execute();
    
    if ($stmt->rowCount() == 0) {
        http_response_code(401);
        echo json_encode(["message" => "Invalid API key"]);
        exit;
    }
}

try {
    $database = new Database();
    $db = $database->getConnection();
    authenticate($db);

    $method = $_SERVER['REQUEST_METHOD'];
    $request_uri = $_SERVER['REQUEST_URI'];
    
    $path = parse_url($request_uri, PHP_URL_PATH);
    $path_parts = explode('/', trim($path, '/'));
    
    $entity = $path_parts[1] ?? '';
    $id = $path_parts[2] ?? null;

    if ($entity !== 'coupons') {
        http_response_code(404);
        echo json_encode(["message" => "Endpoint not found. Use /api/coupons"]);
        exit;
    }

    switch ($method) {
        case 'GET':
            if ($id) {
                $query = "SELECT * FROM coupons WHERE id = ?";
                $stmt = $db->prepare($query);
                $stmt->execute([$id]);
                $result = $stmt->fetch(PDO::FETCH_ASSOC);
                
                if ($result) {
                    echo json_encode($result);
                } else {
                    http_response_code(404);
                    echo json_encode(["message" => "Coupon not found"]);
                }
            } else {
                $query = "SELECT * FROM coupons";
                $stmt = $db->prepare($query);
                $stmt->execute();
                $result = $stmt->fetchAll(PDO::FETCH_ASSOC);
                echo json_encode($result);
            }
            break;

        case 'POST':
            $input = file_get_contents("php://input");
            $data = json_decode($input, true);
            
            if (json_last_error() !== JSON_ERROR_NONE) {
                http_response_code(400);
                echo json_encode(["message" => "Invalid JSON"]);
                break;
            }
            
            if (!empty($data['code']) && !empty($data['discount_percent']) && !empty($data['valid_until'])) {
                $query = "INSERT INTO coupons (code, discount_percent, valid_until) VALUES (?, ?, ?)";
                $stmt = $db->prepare($query);
                
                if ($stmt->execute([$data['code'], $data['discount_percent'], $data['valid_until']])) {
                    http_response_code(201);
                    echo json_encode([
                        "message" => "Coupon created",
                        "id" => $db->lastInsertId()
                    ]);
                } else {
                    http_response_code(400);
                    echo json_encode(["message" => "Unable to create coupon"]);
                }
            } else {
                http_response_code(400);
                echo json_encode(["message" => "Missing required fields: code, discount_percent, valid_until"]);
            }
            break;

        case 'PUT':
            if ($id) {
                $input = file_get_contents("php://input");
                $data = json_decode($input, true);
                
                if (json_last_error() !== JSON_ERROR_NONE) {
                    http_response_code(400);
                    echo json_encode(["message" => "Invalid JSON"]);
                    break;
                }
                
                $fields = [];
                $values = [];
                
                if (isset($data['code'])) {
                    $fields[] = "code = ?";
                    $values[] = $data['code'];
                }
                if (isset($data['discount_percent'])) {
                    $fields[] = "discount_percent = ?";
                    $values[] = $data['discount_percent'];
                }
                if (isset($data['valid_until'])) {
                    $fields[] = "valid_until = ?";
                    $values[] = $data['valid_until'];
                }
                
                if (empty($fields)) {
                    http_response_code(400);
                    echo json_encode(["message" => "No fields to update"]);
                    break;
                }
                
                $values[] = $id;
                $query = "UPDATE coupons SET " . implode(', ', $fields) . " WHERE id = ?";
                $stmt = $db->prepare($query);
                
                if ($stmt->execute($values)) {
                    echo json_encode(["message" => "Coupon updated"]);
                } else {
                    http_response_code(400);
                    echo json_encode(["message" => "Update failed"]);
                }
            } else {
                http_response_code(400);
                echo json_encode(["message" => "Coupon ID is required"]);
            }
            break;

        case 'DELETE':
            if ($id) {
                $query = "DELETE FROM coupons WHERE id = ?";
                $stmt = $db->prepare($query);
                
                if ($stmt->execute([$id])) {
                    echo json_encode(["message" => "Coupon deleted"]);
                } else {
                    http_response_code(400);
                    echo json_encode(["message" => "Delete failed"]);
                }
            } else {
                http_response_code(400);
                echo json_encode(["message" => "Coupon ID is required"]);
            }
            break;

        default:
            http_response_code(405);
            echo json_encode(["message" => "Method not allowed"]);
            break;
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(["message" => "Server error: " . $e->getMessage()]);
}
?>