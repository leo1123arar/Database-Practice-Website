<?php
session_start();
require_once __DIR__ . '/../db.php';

// Only admin can access
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    header('Location: ../login.php');
    exit;
}

// Get order ID
$order_id = intval($_GET['id'] ?? 0);
if (!$order_id) { header('Location: orders.php'); exit; }

// Fetch order details with JOIN
$stmt = $pdo->prepare("
SELECT 
    o.id AS order_id,
    o.user_id,
    o.product_id, 
    o.created_at as order_date,
    u.username as customer,
    u.role as user_role,
    u.address,
    u.telephone,
    p.title as product,
    p.price,
    p.image
FROM orders o
JOIN users u ON o.user_id = u.id
JOIN products p ON o.product_id = p.id
WHERE o.id = ?
LIMIT 1
");

$stmt->execute([$order_id]);
$order = $stmt->fetch();

if (!$order) { 
    header('Location: orders.php'); 
    exit; 
}

// Get total order history for this user
$totalOrdersStmt = $pdo->prepare("SELECT COUNT(*) as total FROM orders WHERE user_id = ?");
$totalOrdersStmt->execute([$order['user_id']]);
$totalOrders = $totalOrdersStmt->fetch()['total'];

// Get recent orders by this user
$recentOrdersStmt = $pdo->prepare("
SELECT 
    o.id,
    o.created_at,
    p.title
FROM orders o
JOIN products p ON o.product_id = p.id
WHERE o.user_id = ?
ORDER BY o.created_at DESC
LIMIT 5
");
$recentOrdersStmt->execute([$order['user_id']]);
$recentOrders = $recentOrdersStmt->fetchAll();
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Order Details - Admin Panel</title>
    <link rel="stylesheet" href="../style.css">
</head>
<body>
    <header>
        <h1><a href="../index.php">LEGACY BOARD GAME Store</a></h1>
        <nav>
            <a href="orders.php">← Back to Orders</a> |
            <a href="index.php">Admin Panel</a> |
            <a href="../logout.php">Logout</a>
        </nav>
    </header>

    <main>
        <h2>Order Details - Order #<?=intval($order['order_id'])?></h2>
        
        <div class="order-detail-container">
            <!-- Order Summary -->
            <div class="order-summary">
                <h3>🏷️ Order Summary</h3>
                <table class="detail-table">
                    <tr><th>Order ID</th><td>#<?=intval($order['order_id'])?></td></tr>
                    <tr><th>Order Date</th><td><?=date('F j, Y \a\t H:i:s', strtotime($order['order_date']))?></td></tr>
                    <tr><th>Product Ordered</th>
                        <td>
                            <?php if(!empty($order['image'])): ?>
                                <img src="<?=htmlspecialchars($order['image'])?>" alt="<?=htmlspecialchars($order['product'])?>" style="width:80px; height:60px; margin-right:10px; vertical-align:middle;">
                            <?php endif; ?>
                            <?=htmlspecialchars($order['product'])?>
                        </td>
                    </tr>
                    <tr><th>Product ID</th><td><?=intval($order['product_id'])?></td></tr>
                    <tr><th>Price</th><td>฿ <?=number_format($order['price'], 2)?></td></tr>
                </table>
            </div>

            <!-- Customer Details -->
            <div class="customer-summary">
                <h3>👤 Customer Details</h3>
                <table class="detail-table">
                    <tr><th>Customer Username</th>
                        <td>
                            <?php if($order['user_role'] === 'admin'): ?>
                                <strong style="color:#dc3545;">Admin (<?=htmlspecialchars($order['customer'])?>)</strong>
                            <?php else: ?>
                                <?=htmlspecialchars($order['customer'])?>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <tr><th>Customer ID</th><td><?=intval($order['user_id'])?></td></tr>
                    <tr><th>Account Type</th><td><?=$order['user_role'] === 'admin' ? '<strong style="color:#dc3545;">Administrator</strong>' : 'Customer'?></td></tr>
                    <tr><th>Address</th><td><?=htmlspecialchars($order['address'] ?? 'Not provided')?></td></tr>
                    <tr><th>Phone</th><td><?=htmlspecialchars($order['telephone'] ?? 'Not provided')?></td></tr>
                    <tr><th>Total Orders</th><td><?=intval($totalOrders)?> orders</td></tr>
                </table>
            </div>
        </div>

        <!-- Customer Order History -->
        <div class="recent-orders">
            <h3>📋 Recent Orders by <?=($order['user_role'] === 'admin') ? 'Admin (' . htmlspecialchars($order['customer']) . ')' : htmlspecialchars($order['customer'])?></h3>
            <?php if(empty($recentOrders)): ?>
                <p>No other orders found for this customer.</p>
            <?php else: ?>
                <table class="orders-table">
                    <thead>
                        <tr>
                            <th>Order ID</th>
                            <th>Product</th>
                            <th>Date</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($recentOrders as $recentOrder): ?>
                            <tr <?=$recentOrder['id'] == $order['order_id'] ? 'style="background-color: #e8f5e8;"' : ''?>>
                                <td><?=intval($recentOrder['id'])?></td>
                                <td><?=htmlspecialchars($recentOrder['title'])?></td>
                                <td><?=date('M j, Y H:i', strtotime($recentOrder['created_at']))?></td>
                                <td>
                                    <?php if($recentOrder['id'] == $order['order_id']): ?>
                                        <span style="color: #28a745; font-weight: bold;">← Current Order</span>
                                    <?php else: ?>
                                        <a href="order_detail.php?id=<?=intval($recentOrder['id'])?>">View</a>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
    </main>

    <style>
        .order-detail-container {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 30px;
            margin: 20px 0;
        }

        .order-summary, .customer-summary {
            background: white;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }

        .detail-table {
            width: 100%;
            border-collapse: collapse;
        }

        .detail-table th, .detail-table td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #eee;
        }

        .detail-table th {
            background: #f8f9fa;
            font-weight: bold;
            width: 40%;
        }

        .detail-table td {
            background: white;
        }

        .recent-orders {
            margin-top: 30px;
            background: white;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }

        .orders-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 15px;
        }

        .orders-table th, .orders-table td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #eee;
        }

        .orders-table th {
            background: #f8f9fa;
            font-weight: bold;
        }

        .orders-table tr:hover {
            background: #f8f9fa;
        }

        h3 {
            color: #2c3e50;
            margin-top: 0;
            border-bottom: 2px solid #3498db;
            padding-bottom: 10px;
        }
    </style>
</body>
</html>
