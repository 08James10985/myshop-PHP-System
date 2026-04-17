<?php
header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");

$conn = new mysqli("localhost", "root", "", "ioms_db");

if ($conn->connect_error) {
    echo json_encode(["success" => false, "message" => "DB connection failed"]);
    exit;
}

$product_id = isset($_GET['product_id']) ? intval($_GET['product_id']) : 0;

if ($product_id <= 0) {
    echo json_encode(["success" => false, "message" => "Invalid product_id"]);
    exit;
}

$stmt = $conn->prepare("SELECT id, name, stock FROM Product WHERE id = ?");
$stmt->bind_param("i", $product_id);
$stmt->execute();
$result = $stmt->get_result();
$product = $result->fetch_assoc();

if ($product) {
    $available = $product['stock'] > 0;
    echo json_encode([
        "success"    => true,
        "product_id" => $product['id'],
        "name"       => $product['name'],
        "stock"      => $product['stock'],
        "available"  => $available
    ]);
} else {
    echo json_encode(["success" => false, "message" => "Product not found"]);
}

$stmt->close();
$conn->close();
?>