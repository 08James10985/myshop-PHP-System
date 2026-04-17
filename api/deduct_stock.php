<?php
header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST");
header("Access-Control-Allow-Headers: Content-Type");

$conn = new mysqli("localhost", "root", "", "ioms_db");

if ($conn->connect_error) {
    echo json_encode(["success" => false, "message" => "DB connection failed"]);
    exit;
}

$data       = json_decode(file_get_contents("php://input"), true);
$product_id = isset($data['product_id']) ? intval($data['product_id']) : 0;
$quantity   = isset($data['quantity'])   ? intval($data['quantity'])   : 0;
$staff_id   = isset($data['staff_id'])   ? intval($data['staff_id'])   : 1;

if ($product_id <= 0 || $quantity <= 0) {
    echo json_encode(["success" => false, "message" => "Invalid product_id or quantity"]);
    exit;
}

// Check current stock
$stmt = $conn->prepare("SELECT name, stock, price FROM Product WHERE id = ?");
$stmt->bind_param("i", $product_id);
$stmt->execute();
$result  = $stmt->get_result();
$product = $result->fetch_assoc();
$stmt->close();

if (!$product) {
    echo json_encode(["success" => false, "message" => "Product not found"]);
    exit;
}

if ($product['stock'] < $quantity) {
    echo json_encode([
        "success"       => false,
        "message"       => "Insufficient stock",
        "current_stock" => $product['stock'],
        "requested"     => $quantity
    ]);
    exit;
}

// Deduct stock
$stmt = $conn->prepare("UPDATE Product SET stock = stock - ? WHERE id = ?");
$stmt->bind_param("ii", $quantity, $product_id);
$stmt->execute();
$stmt->close();

// Create Order record
$total = $product['price'] * $quantity;
$stmt  = $conn->prepare("INSERT INTO `Order` (order_date, total_amount, staff_id, created_at) VALUES (NOW(), ?, ?, NOW())");
$stmt->bind_param("di", $total, $staff_id);
$stmt->execute();
$order_id = $conn->insert_id;
$stmt->close();

// Create OrderDetail record
$unit_price = $product['price'];
$subtotal   = $total;
$stmt = $conn->prepare("INSERT INTO OrderDetail (order_id, product_id, quantity, unit_price, subtotal) VALUES (?, ?, ?, ?, ?)");
$stmt->bind_param("iiidd", $order_id, $product_id, $quantity, $unit_price, $subtotal);
$stmt->execute();
$stmt->close();

echo json_encode([
    "success"         => true,
    "message"         => "Stock deducted successfully",
    "order_id"        => $order_id,
    "product"         => $product['name'],
    "deducted"        => $quantity,
    "remaining_stock" => $product['stock'] - $quantity,
    "total_amount"    => $total
]);

$conn->close();
?>