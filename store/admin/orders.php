<?php
session_start();
require_once __DIR__ . '/../db.php';

// Only admin access
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    header('Location: ../login.php');
    exit;
}

// Fetch all orders with JOIN
$stmt = $pdo->query("
SELECT o.id AS order_id, u.username AS customer, u.role AS user_role, u.id AS user_id, p.title AS product, p.price, o.created_at
FROM orders o
JOIN users u ON o.user_id = u.id
JOIN products p ON o.product_id = p.id
ORDER BY o.id ASC
");
$orders = $stmt->fetchAll();
?>
<!doctype html>
<html>
<head>
<meta charset="utf-8">
<title>Admin Orders Report</title>
<link rel="stylesheet" href="../style.css">
</head>
<body>
<header>
<h1>Admin Panel - Orders Report</h1>
<nav>
    <a href="index.php">Product Management</a> |
    <a href="../index.php">Front Page</a> |
    <a href="../logout.php">Logout</a>
</nav>
</header>

<main>
<h2>All Orders</h2>

<?php if(count($orders) === 0): ?>
<p>No orders yet.</p>
<?php else: ?>
<table border="1" cellpadding="6" cellspacing="0" style="border-collapse:collapse; width:100%;">
    <tr>
        <th>Order ID</th>
        <th>Customer</th>
        <th>Product</th>
        <th>Price</th>
        <th>Timestamp</th>
    </tr>
    <?php foreach($orders as $o): ?>
    <tr>
        <td><a href="order_detail.php?id=<?=intval($o['order_id'])?>" style="color:#007bff; text-decoration:none; font-weight:bold;">#<?=intval($o['order_id'])?></a></td>
        <td>
            <?php if($o['user_role'] === 'admin'): ?>
                <strong style="color:#dc3545;">Admin (<?=htmlspecialchars($o['customer'])?>)</strong>
            <?php else: ?>
                <?=htmlspecialchars($o['customer'])?>
            <?php endif; ?>
        </td>
        <td><?=htmlspecialchars($o['product'])?></td>
        <td>฿ <?=number_format($o['price'],2)?></td>
        <td><?=htmlspecialchars($o['created_at'])?></td>
    </tr>
    <?php endforeach; ?>
</table>
<?php endif; ?>
</main>
</body>
</html>
