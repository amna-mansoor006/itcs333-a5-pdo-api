<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../../src/db.php';

$pdo = db();
$method = $_SERVER['REQUEST_METHOD'];
$id = isset($_GET['id']) ? (int)$_GET['id'] : null;

function json_out($data, int $code = 200): void {
    http_response_code($code);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

if ($method === 'GET') {
    if ($id === null) {
        $stmt = $pdo->query('SELECT * FROM products');
        $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
        json_out($products, 200);
    } else {
        $stmt = $pdo->prepare('SELECT * FROM products WHERE id = ?');
        $stmt->execute([$id]);
        $product = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$product) {
            json_out(['error' => 'not found'], 404);
        }
        json_out($product, 200);
    }
}

if ($method === 'POST') {
    $raw = file_get_contents('php://input');
    $data = json_decode($raw, true);
    if (!is_array($data)) { $data = []; }
    
    $errors = [];
    
    $name = isset($data['name']) ? trim((string)$data['name']) : '';
    if ($name === '' || mb_strlen($name) > 100) {
        $errors['name'] = 'required, 1-100 chars';
    }
    
    $price = isset($data['price']) ? $data['price'] : null;
    if ($price === null || !is_numeric($price) || (float)$price < 0) {
        $errors['price'] = 'required, number >= 0';
    }
    
    $stock = isset($data['stock']) ? $data['stock'] : 0;
    if (!is_numeric($stock) || (int)$stock < 0 || (int)$stock != $stock) {
        $errors['stock'] = 'integer >= 0';
    }
    
    if (!empty($errors)) {
        json_out(['error' => 'validation', 'fields' => $errors], 422);
    }
    
    $stmt = $pdo->prepare('INSERT INTO products (name, price, stock) VALUES (?, ?, ?)');
    $stmt->execute([$name, (float)$price, (int)$stock]);
    $newId = (int)$pdo->lastInsertId();
    
    $stmt = $pdo->prepare('SELECT * FROM products WHERE id = ?');
    $stmt->execute([$newId]);
    $newProduct = $stmt->fetch(PDO::FETCH_ASSOC);
    
    json_out($newProduct, 201);
}

if ($method === 'PUT') {
    if ($id === null) {
        json_out(['error' => 'validation', 'fields' => ['id' => 'required']], 422);
    }

    $stmt = $pdo->prepare('SELECT id FROM products WHERE id = ?');
    $stmt->execute([$id]);
    if (!$stmt->fetch()) {
        json_out(['error' => 'not found'], 404);
    }

    $raw = file_get_contents('php://input');
    $data = json_decode($raw, true);
    if (!is_array($data)) { $data = []; }

    $errors = [];
    $updates = [];
    $params = [];

    if (array_key_exists('name', $data)) {
        $name = trim((string)$data['name']);
        if ($name === '' || mb_strlen($name) > 100) {
            $errors['name'] = 'required, 1-100 chars';
        } else {
            $updates[] = 'name = ?';
            $params[] = $name;
        }
    }

    if (array_key_exists('price', $data)) {
        $price = $data['price'];
        if (!is_numeric($price) || (float)$price < 0) {
            $errors['price'] = 'required, number >= 0';
        } else {
            $updates[] = 'price = ?';
            $params[] = (float)$price;
        }
    }

    if (array_key_exists('stock', $data)) {
        $stock = $data['stock'];
        if (!is_numeric($stock) || (int)$stock < 0 || (int)$stock != $stock) {
            $errors['stock'] = 'integer >= 0';
        } else {
            $updates[] = 'stock = ?';
            $params[] = (int)$stock;
        }
    }

    if (!empty($errors)) {
        json_out(['error' => 'validation', 'fields' => $errors], 422);
    }

    if (!empty($updates)) {
        $params[] = $id;
        $sql = 'UPDATE products SET ' . implode(', ', $updates) . ' WHERE id = ?';
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
    }

    $stmt = $pdo->prepare('SELECT * FROM products WHERE id = ?');
    $stmt->execute([$id]);
    json_out($stmt->fetch(PDO::FETCH_ASSOC), 200);
}
if ($method === 'DELETE') {
    if ($id === null) {
        json_out(['error' => 'not found'], 404);
    }

    $stmt = $pdo->prepare('DELETE FROM products WHERE id = ?');
    $stmt->execute([$id]);

    if ($stmt->rowCount() === 0) {
        json_out(['error' => 'not found'], 404);
    }

    json_out(['deleted' => true], 200);
}