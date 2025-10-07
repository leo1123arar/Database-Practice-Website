<?php
session_start();
require_once __DIR__ . '/../db.php';

// Only admin can access
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    header('Location: ../login.php');
    exit;
}

$id = intval($_GET['id'] ?? 0);
$confirmed = isset($_GET['confirm']);

if (!$id) {
    header('Location: index.php');
    exit;
}

// Get product information
$stmt = $pdo->prepare("SELECT * FROM products WHERE id = ? LIMIT 1");
$stmt->execute([$id]);
$product = $stmt->fetch();

if (!$product) {
    $_SESSION['message'] = 'Product not found.';
    header('Location: index.php');
    exit;
}

// Handle confirmed deletion
if ($confirmed && $_GET['confirm'] === 'yes') {
    $stmt = $pdo->prepare("DELETE FROM products WHERE id = ?");
    $stmt->execute([$id]);
    
    $_SESSION['message'] = 'Product "' . $product['title'] . '" deleted successfully.';
    header('Location: index.php');
    exit;
}
?>
<!doctype html>
<html>
<head>
    <meta charset="utf-8">
    <title>Confirm Delete - Admin Panel</title>
    <link rel="stylesheet" href="../style.css">
</head>
<body>
    <header>
        <h1>Confirm Product Deletion</h1>
        <nav>
            <a href="index.php">← Back to Admin Panel</a> |
            <a href="../logout.php">Logout</a>
        </nav>
    </header>

    <main>
        <div style="background: #fff3cd; border: 1px solid #ffeaa7; color: #856404; padding: 20px; border-radius: 10px; margin: 20px 0;">
            <h2>⚠️ Confirm Deletion</h2>
            <p>Are you sure you want to delete this product?</p>
            
            <div style="background: white; padding: 15px; margin: 15px 0; border-radius: 5px;">
                <h3><?= htmlspecialchars($product['title']) ?></h3>
                <p><strong>Price:</strong> ฿ <?= number_format($product['price'], 2) ?></p>
                <p><strong>Stock:</strong> <?= intval($product['stock']) ?></p>
                <p><strong>Status:</strong> <?= $product['onsale'] ? 'On Sale' : 'Not on Sale' ?></p>
                <?php if (!empty($product['description'])): ?>
                <p><strong>Description:</strong> <?= nl2br(htmlspecialchars($product['description'])) ?></p>
                <?php endif; ?>
            </div>
            
            <p style="color: #721c24;"><strong>This action cannot be undone!</strong></p>
            
            <div style="margin-top: 20px;">
                <a href="delete.php?id=<?= $id ?>&confirm=yes" style="background: #dc3545; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px; margin-right: 10px;">Yes, Delete Product</a>
                <a href="index.php" style="background: #6c757d; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;">Cancel</a>
            </div>
        </div>
    </main>
</body>
</html>