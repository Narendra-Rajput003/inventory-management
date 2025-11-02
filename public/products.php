<?php
header('Content-Type: application/json; charset=utf-8');

$file = __DIR__ . '/products.json';

// Ensure products.json exists
if (!file_exists($file)) {
    file_put_contents($file, json_encode([]));
}

// Read raw input for POST/PUT
$raw = file_get_contents('php://input');
$data = null;
if ($raw) {
    $data = json_decode($raw, true);
}

// Helper: load products
function load_products($file) {
    $json = file_get_contents($file);
    $arr = json_decode($json, true);
    if (!is_array($arr)) {
        $arr = [];
    }
    return $arr;
}

// Helper: save products with locking
function save_products($file, $arr) {
    $tmp = json_encode($arr, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    if ($tmp === false) return false;
    $fp = fopen($file, 'c+');
    if (!$fp) return false;
    flock($fp, LOCK_EX);
    ftruncate($fp, 0);
    rewind($fp);
    fwrite($fp, $tmp);
    fflush($fp);
    flock($fp, LOCK_UN);
    fclose($fp);
    return true;
}

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $products = load_products($file);
    // sort by datetime_submitted descending (most recent first)
    usort($products, function($a, $b) {
        $ta = strtotime($a['datetime_submitted'] ?? 0);
        $tb = strtotime($b['datetime_submitted'] ?? 0);
        return $tb <=> $ta;
    });
    echo json_encode($products);
    exit;
}

if ($method === 'POST') {
    // create new product
    $name = trim($data['product_name'] ?? '');
    $quantity = isset($data['quantity']) ? intval($data['quantity']) : null;
    $price = isset($data['price']) ? floatval($data['price']) : null;

    if ($name === '' || $quantity === null || $price === null) {
        http_response_code(400);
        echo json_encode(['message' => 'Invalid input']);
        exit;
    }

    if ($quantity < 0 || $price < 0) {
        http_response_code(400);
        echo json_encode(['message' => 'Quantity and price must be non-negative']);
        exit;
    }

    $products = load_products($file);
    $item = [
        'id' => uniqid('', true),
        'product_name' => $name,
        'quantity' => $quantity,
        'price' => $price,
        'datetime_submitted' => date('c')
    ];
    $products[] = $item;
    if (!save_products($file, $products)) {
        http_response_code(500);
        echo json_encode(['message' => 'Failed to save data']);
        exit;
    }
    echo json_encode(['message' => 'Created', 'item' => $item]);
    exit;
}

if ($method === 'PUT') {
    // update existing product
    $id = $_GET['id'] ?? null;
    if (!$id) {
        http_response_code(400);
        echo json_encode(['message' => 'Missing id']);
        exit;
    }

    $products = load_products($file);
    $found = false;
    foreach ($products as &$p) {
        if (isset($p['id']) && $p['id'] === $id) {
            // update fields; keep original datetime_submitted
            if (isset($data['product_name'])) $p['product_name'] = trim($data['product_name']);
            if (isset($data['quantity'])) $p['quantity'] = intval($data['quantity']);
            if (isset($data['price'])) $p['price'] = floatval($data['price']);
            $found = true;
            break;
        }
    }
    unset($p);

    if (!$found) {
        http_response_code(404);
        echo json_encode(['message' => 'Item not found']);
        exit;
    }

    if (!save_products($file, $products)) {
        http_response_code(500);
        echo json_encode(['message' => 'Failed to save data']);
        exit;
    }

    echo json_encode(['message' => 'Updated']);
    exit;
}

if ($method === 'DELETE') {
    $id = $_GET['id'] ?? null;
    if (!$id) {
        http_response_code(400);
        echo json_encode(['message' => 'Missing id']);
        exit;
    }

    $products = load_products($file);
    $new = [];
    $found = false;
    foreach ($products as $p) {
        if (isset($p['id']) && $p['id'] === $id) {
            $found = true;
            continue;
        }
        $new[] = $p;
    }

    if (!$found) {
        http_response_code(404);
        echo json_encode(['message' => 'Item not found']);
        exit;
    }

    if (!save_products($file, $new)) {
        http_response_code(500);
        echo json_encode(['message' => 'Failed to save data']);
        exit;
    }

    echo json_encode(['message' => 'Deleted']);
    exit;
}

// Method not allowed
http_response_code(405);
echo json_encode(['message' => 'Method not allowed']);
exit;
