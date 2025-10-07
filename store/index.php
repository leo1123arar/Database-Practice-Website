<?php
session_start();
require_once __DIR__ . '/db.php';

$stmt = $pdo->query("SELECT * FROM products WHERE onsale = 1 ORDER BY created_at DESC");
$products = $stmt->fetchAll();

function is_logged_in() {
    return isset($_SESSION['user_id']);
}
?>
<!doctype html>
<html>
<head>
    <meta charset="utf-8">
    <title>Simple Store</title>
    <link rel="stylesheet" href="style.css?v=<?=rand(1000,9999)?>">
</head>
<body>
<header>
    <h1><a href="index.php">LEGACY BOARD GAME Store</a></h1>
    <nav>
        <?php if(is_logged_in()): ?>
            <span>Welcome, <?=htmlspecialchars($_SESSION['username'])?></span>
            <a href="logout.php">Logout</a>
            <?php if(!empty($_SESSION['role']) && $_SESSION['role'] === 'admin'): ?>
                <a href="admin/index.php">Admin Panel</a>
            <?php endif; ?>
            <a href="cart.php">Cart (<?=isset($_SESSION['cart']) ? array_sum($_SESSION['cart']) : '0'?>)</a>
        <?php else: ?>
            <a href="login.php">Login</a>
            <a href="register.php">Register</a>
        <?php endif; ?>
    </nav>
</header>

<main>
    <?php if(isset($_SESSION['message'])): ?>
        <div style="background: #d4edda; border: 1px solid #c3e6cb; color: #155724; padding: 15px; border-radius: 5px; margin: 20px 0; text-align: center; font-weight: bold;">
            <?= htmlspecialchars($_SESSION['message']) ?>
        </div>
        <?php unset($_SESSION['message']); ?>
    <?php endif; ?>

<h2>Products On Sale</h2>
<?php if(count($products) === 0): ?>
    <p>No products on sale yet.</p>
<?php else: ?>
    <div class="products">
        <?php foreach($products as $p): ?>
            <div class="card">
                <?php if(!empty($p['image'])): ?>
                    <img src="<?=htmlspecialchars($p['image'])?>" alt="<?=htmlspecialchars($p['title'])?>">
                <?php endif; ?>
                <h3><?=htmlspecialchars($p['title'])?></h3>
                <p><?=nl2br(htmlspecialchars($p['description']))?></p>
                <p class="price">฿ <?=number_format($p['price'], 2)?></p>
                <?php if($p['stock'] > 0): ?>
                    <form method="POST" action="cart.php" style="display:inline; margin-right:10px;">
                        <input type="hidden" name="product_id" value="<?=intval($p['id'])?>">
                        <input type="hidden" name="quantity" value="1">
                        <button type="submit" name="add_to_cart" class="btn">Add to Cart</button>
                    </form>
                    <a class="btn buy" href="buy.php?id=<?=intval($p['id'])?>">Buy Now</a>
                    <p>In stock: <?=intval($p['stock'])?></p>
                <?php else: ?>
                    <button class="btn" disabled>Out of Stock</button>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
</main>

<footer>
    <p>LEGACY BOARD GAME Store &copy; <?=date('Y')?></p>
</footer>
</body>
</html>
