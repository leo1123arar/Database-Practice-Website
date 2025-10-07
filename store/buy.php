<?php
session_start();
require_once __DIR__ . '/db.php';

$id = intval($_GET['id'] ?? 0);
if (!$id) { header('Location: index.php'); exit; }

if (!isset($_SESSION['user_id'])) {
    $_SESSION['message'] = 'Please login to buy.';
    header('Location: login.php');
    exit;
}

// get product
$stmt = $pdo->prepare("SELECT * FROM products WHERE id = :id LIMIT 1");
$stmt->execute([':id' => $id]);
$product = $stmt->fetch();
if (!$product) {
    $_SESSION['message'] = 'Product not found.';
    header('Location: index.php');
    exit;
}

// check stock
if ($product['stock'] <= 0) {
    $_SESSION['message'] = 'Sorry, this product is out of stock.';
    header('Location: index.php');
    exit;
}

// insert order
$ins = $pdo->prepare("INSERT INTO orders (user_id, product_id) VALUES (:u, :p)");
$ins->execute([':u' => $_SESSION['user_id'], ':p' => $id]);

// decrease stock
$upd = $pdo->prepare("UPDATE products SET stock = stock - 1 WHERE id = :id");
$upd->execute([':id' => $id]);

$_SESSION['message'] = 'Purchase successful for ' . $product['title'] . '.';
header('Location: index.php');
exit;
