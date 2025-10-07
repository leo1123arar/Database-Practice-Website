<?php
session_start();
require_once __DIR__ . '/db.php';

// Initialize cart if not exists
if (!isset($_SESSION['cart'])) { $_SESSION['cart'] = []; }

// Handle add to cart from other pages
if (isset($_POST['add_to_cart'])) {
    $product_id = intval($_POST['product_id']);
    $quantity = intval($_POST['quantity'] ?? 1);
    
    $_SESSION['cart'][$product_id] = ($_SESSION['cart'][$product_id] ?? 0) + $quantity;
    header('Location: cart.php');
    exit;
}

// Handle remove from cart
if (isset($_POST['remove_item'])) {
    $product_id = intval($_POST['product_id']);
    unset($_SESSION['cart'][$product_id]);
    header('Location: cart.php');
    exit;
}

// Handle quantity update
if (isset($_POST['update_quantity'])) {
    $product_id = intval($_POST['product_id']);
    $new_quantity = intval($_POST['quantity']);
    
    if ($new_quantity <= 0) {
        unset($_SESSION['cart'][$product_id]);
    } else {
        $stmt = $pdo->prepare("SELECT stock FROM products WHERE id = ? AND stock >= ?");
        $stmt->execute([$product_id, $new_quantity]);
        if ($stmt->fetch()) {
            $_SESSION['cart'][$product_id] = $new_quantity;
        }
    }
    header('Location: cart.php');
    exit;
}

// Handle clear all
if (isset($_POST['clear_all'])) {
    $_SESSION['cart'] = [];
    header('Location: cart.php');
    exit;
}

// Handle checkout
if (isset($_POST['checkout'])) {
    if (!isset($_SESSION['user_id'])) {
        header('Location: login.php?redirect=cart');
        exit;
    }
    
    $user_id = $_SESSION['user_id'];
    $ordersCreated = 0;
    
    foreach ($_SESSION['cart'] as $product_id => $quantity) {
        // First, check if product exists and has enough stock
        $stmt = $pdo->prepare("SELECT title, stock FROM products WHERE id = ? AND onsale = 1");
        $stmt->execute([$product_id]);
        $product = $stmt->fetch();
        
        if (!$product) {
            // Skip products that don't exist or aren't on sale
            continue;
        }
        
        if ($product['stock'] < $quantity) {
            // Skip if not enough stock
            continue;
        }
        
        // Create orders for this product
        for ($i = 0; $i < $quantity; $i++) {
            $stmt = $pdo->prepare("INSERT INTO orders (user_id, product_id) VALUES (?, ?)");
            $stmt->execute([$user_id, $product_id]);
            $ordersCreated++;
        }
        
        // Decrease stock by the quantity purchased (like Buy Now button)
        $stmt = $pdo->prepare("UPDATE products SET stock = stock - ? WHERE id = ?");
        $stmt->execute([$quantity, $product_id]);
    }
    
    $_SESSION['cart'] = [];
    
    // Set success message and redirect (pure PHP)
    $_SESSION['message'] = 'Checkout successful! ' . $ordersCreated . ' orders placed. Thank you for your purchase!';
    header('Location: index.php');
    exit;
}

// Get cart products
$cart_products = [];
$cart_total = 0;

foreach ($_SESSION['cart'] as $product_id => $quantity) {
    $stmt = $pdo->prepare("SELECT * FROM products WHERE id = ? AND onsale = 1");
    $stmt->execute([$product_id]);
    $product = $stmt->fetch();
    
    if ($product && $quantity > 0) {
        $cart_products[] = [
            'id' => $product['id'],
            'title' => $product['title'],
            'price' => $product['price'],
            'quantity' => $quantity,
            'subtotal' => $product['price'] * $quantity,
            'image' => $product['image'],
            'stock' => $product['stock']
        ];
        $cart_total += $product['price'] * $quantity;
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Shopping Cart - LEGACY BOARD GAME Store</title>
    <link rel="stylesheet" href="style.css?v=<?=rand(1000,9999)?>">
</head>
<body>
    <header>
        <h1><a href="index.php">LEGACY BOARD GAME Store</a></h1>
        <nav>
            <?php if(isset($_SESSION['user_id'])): ?>
                <span>Welcome, <?=htmlspecialchars($_SESSION['username'])?></span>
                <a href="logout.php">Logout</a>
                <?php if(!empty($_SESSION['role']) && $_SESSION['role'] === 'admin'): ?>
                    <a href="admin/index.php">Admin Panel</a>
                <?php endif; ?>
            <?php else: ?>
                <a href="login.php">Login</a>
                <a href="register.php">Register</a>
            <?php endif; ?>
            <a href="index.php">Continue Shopping</a>
        </nav>
    </header>

    <main>
        <h2>Shopping Cart</h2>
        
        <?php if (empty($cart_products)): ?>
            <div class="empty-cart">
                <h3>🛒 Your cart is empty</h3>
                <p>Add some board games to get started!</p>
                <a href="index.php" class="btn">Start Shopping</a>
            </div>
        <?php else: ?>
            <div class="cart-container">
                <!-- Cart Items -->
                <div class="cart-items">
                    <?php foreach ($cart_products as $item): ?>
                        <div class="cart-item">
                            <!-- Product Image -->
                            <div class="item-image">
                                <?php if(!empty($item['image'])): ?>
                                    <img src="<?=htmlspecialchars($item['image'])?>" 
                                         alt="<?=htmlspecialchars($item['title'])?>">
                                <?php endif; ?>
                            </div>
                            
                            <!-- Product Details -->
                            <div class="item-details">
                                <h3><?=htmlspecialchars($item['title'])?></h3>
                                <p class="price">฿ <?=number_format($item['price'], 2)?> each</p>
                                <p class="stock">📦 <?=intval($item['stock'])?> in stock</p>
                            </div>
                            
                            <!-- Quantity Controls -->
                            <div class="quantity-controls">
                                <form method="POST" style="display:inline;">
                                    <input type="hidden" name="product_id" value="<?=$item['id']?>">
                                    <label for="qty-<?=$item['id']?>">Quantity:</label>
                                    <input type="number" 
                                           name="quantity" 
                                           id="qty-<?=$item['id']?>" 
                                           value="<?=intval($item['quantity'])?>" 
                                           min="1" 
                                           max="<?=intval($item['stock'])?>">
                                    <button type="submit" name="update_quantity" class="btn-small">Update</button>
                                </form>
                                <p class="subtotal">Subtotal: ฿ <?=number_format($item['subtotal'], 2)?></p>
                            </div>
                            
                            <!-- Remove Button -->
                            <div class="item-actions">
                                <form method="POST" style="display:inline;">
                                    <input type="hidden" name="product_id" value="<?=$item['id']?>">
                                    <button type="submit" name="remove_item" class="btn btn-danger">Remove</button>
                                </form>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
                
                <!-- Cart Summary -->
                <div class="cart-summary">
                    <h3>Order Summary</h3>
                    <p><strong>Items:</strong> <?=array_sum(array_column($cart_products, 'quantity'))?></p>
                    <p><strong>Total:</strong> ฿ <?=number_format($cart_total, 2)?></p>
                    
                    <div class="cart-actions">
                        <form method="POST" style="margin-bottom: 15px;">
                            <?php if(!empty($_SESSION['cart'])): ?>
                            <button type="submit" name="clear_all" class="btn btn-secondary">Clear All</button>
                            <?php endif; ?>
                        </form>
                        
                        <?php if(isset($_SESSION['user_id'])): ?>
                            <form method="POST">
                                <button type="submit" name="checkout" class="btn btn-buy">Checkout</button>
                            </form>
                        <?php else: ?>
                            <a href="login.php?redirect=cart" class="btn btn-buy">Login to Checkout</a>
                        <?php endif; ?>
                        
                        <a href="index.php" class="btn">Continue Shopping</a>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </main>

    <footer>
        <p>LEGACY BOARD GAME Store &copy; <?=date('Y')?></p>
    </footer>

    <style>
        /* Simple Cart Styles */
        .empty-cart { 
            text-align: center; 
            padding: 40px; 
            background: #f8f9fa; 
            border-radius: 10px; 
            margin: 20px 0;
        }
        .empty-cart h3 { color: #2c3e50; margin-bottom: 15px; }
        .empty-cart p { color: #6c757d; margin-bottom: 20px; }
        
        .cart-container { 
            display: grid; 
            grid-template-columns: 2fr 1fr; 
            gap: 30px; 
            margin: 20px 0;
        }
        
        .cart-items { display: flex; flex-direction: column; gap: 20px; }
        .cart-item { 
            display: flex; 
            align-items: center; 
            padding: 20px; 
            background: white; 
            border: 1px solid #ddd; 
            border-radius: 10px;
            gap: 20px;
        }
        
        .item-image img { width: 120px; height: 90px; object-fit: cover; border-radius: 5px; }
        .item-details { flex: 1; }
        .item-details h3 { margin: 0 0 10px; color: #2c3e50; }
        .item-details p { margin: 5px 0; }
        .price { color: #007bff; font-weight: bold; }
        .stock { color: #28a745; font-size: 14px; }
        
        .quantity-controls { min-width: 180px; }
        .quantity-controls label { display: block; margin-bottom: 5px; font-weight: bold; }
        .quantity-controls input[type="number"] { 
            width: 60px; 
            padding: 5px; 
            margin-right: 10px; 
            border: 1px solid #ddd; 
            border-radius: 3px;
        }
        .btn-small { 
            padding: 6px 12px; 
            background: #28a745; 
            color: white; 
            border: none; 
            border-radius: 3px; 
            cursor: pointer;
        }
        .subtotal { color: #28a745; font-weight: bold; margin: 10px 0; }
        
        .cart-summary { 
            background: #f8f9fa; 
            padding: 20px; 
            border-radius: 10px; 
            height: fit-content;
        }
        .cart-summary h3 { margin-top: 0; color: #2c3e50; }
        .cart-summary p { font-size: 16px; margin: 10px 0; }
        
        .cart-actions { margin-top: 20px; }
        .btn { 
            display: inline-block;
            padding: 10px 20px; 
            margin: 5px; 
            text-decoration: none; 
            border-radius: 5px; 
            border: none; 
            cursor: pointer;
            transition: opacity 0.3s;
        }
        .btn:hover { opacity: 0.8; }
        .btn-secondary { background: #6c757d; color: white; }
        .btn-buy { background: #28a745; color: white; }
        .btn-danger { background: #dc3545; color: white; }
        
        /* Mobile Responsive */
        @media (max-width: 768px) {
            .cart-container { grid-template-columns: 1fr; }
            .cart-item { flex-direction: column; text-align: center; }
            .item-image img { margin-bottom: 15px; }
            .quantity-controls { margin: 15px 0; }
        }
    </style>
</body>
</html>