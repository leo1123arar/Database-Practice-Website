<?php
session_start();
require_once __DIR__ . '/../db.php';

// Only admin can access
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    header('Location: ../login.php');
    exit;
}

// Handle delete request
if (isset($_GET['delete'])) {
    $del_id = intval($_GET['delete']);
    $stmt = $pdo->prepare("DELETE FROM products WHERE id = :id");
    $stmt->execute([':id' => $del_id]);
    header('Location: index.php');
    exit;
}

// Fetch all products
$stmt = $pdo->query("SELECT * FROM products ORDER BY id ASC");
$products = $stmt->fetchAll();
?>
<!doctype html>
<html>
<head>
<meta charset="utf-8">
<title>Admin Panel</title>
<link rel="stylesheet" href="../style.css">
</head>
<body>
<header>
    <h1>Admin Panel - Product Management</h1>
    <nav>
        <a href="../index.php">Front Page</a> |
        <a href="add.php">Add New Product</a> |
        <a href="orders.php">Orders Report</a> |
        <a href="../logout.php">Logout</a>
    </nav>
</header>

<main>
<h2>All Products</h2>

<?php if(count($products) === 0): ?>
<p>No products yet.</p>
<?php else: ?>
<table border="1" cellpadding="6" cellspacing="0" style="border-collapse:collapse; width:100%;">
    <tr>
        <th>ID</th>
        <th>Title</th>
        <th>Price</th>
        <th>Stock</th>
        <th>On Sale</th>
        <th>Actions</th>
    </tr>
    <?php foreach($products as $p): ?>
    <tr>
        <td><?=intval($p['id'])?></td>
        <td><?=htmlspecialchars($p['title'])?></td>
        <td>฿ <?=number_format($p['price'], 2)?></td>
        <td>
            <?=intval($p['stock'])?>
            <?php if($p['stock'] <= 0): ?>
                <span style="color:red;">(Out of Stock)</span>
            <?php endif; ?>
        </td>
        <td><?= $p['onsale'] ? 'Yes' : 'No' ?></td>
        <td>
            <a href="edit.php?id=<?=intval($p['id'])?>">Edit</a> |
            <a href="delete.php?id=<?=intval($p['id'])?>">Delete</a>
        </td>
    </tr>
    <?php endforeach; ?>
</table>
<?php endif; ?>
</main>
</body>
</html>
