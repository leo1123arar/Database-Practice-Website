<?php
session_start();
require_once __DIR__ . '/../db.php';

// Only admin can access
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    header('Location: ../login.php');
    exit;
}

// Get product ID
$id = intval($_GET['id'] ?? 0);
if (!$id) { header('Location: index.php'); exit; }

// Fetch product
$stmt = $pdo->prepare("SELECT * FROM products WHERE id = :id LIMIT 1");
$stmt->execute([':id' => $id]);
$product = $stmt->fetch();
if (!$product) { header('Location: index.php'); exit; }

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title'] ?? '');
    $desc = trim($_POST['description'] ?? '');
    $price = floatval($_POST['price'] ?? 0);
    $image = trim($_POST['image'] ?? '');
    $onsale = isset($_POST['onsale']) ? 1 : 0;
    $stock = intval($_POST['stock'] ?? 0);

    if ($title === '') {
        $error = "Title is required.";
    } else {
        $upd = $pdo->prepare("UPDATE products SET title=:t, description=:d, price=:p, image=:i, onsale=:o, stock=:s WHERE id=:id");
        $upd->execute([
            ':t' => $title,
            ':d' => $desc,
            ':p' => $price,
            ':i' => $image,
            ':o' => $onsale,
            ':s' => $stock,
            ':id' => $id
        ]);
        header('Location: index.php'); // go back to admin index
        exit;
    }
}
?>
<!doctype html>
<html>
<head>
<meta charset="utf-8">
<title>Edit Product</title>
<link rel="stylesheet" href="../style.css">
</head>
<body>
<header>
    <h1><a href="../index.php">LEGACY BOARD GAME STORE</a></h1>
    <nav><a href="index.php">Back to Admin</a></nav>
</header>

<main>
<h2>Edit Product</h2>

<?php if($error): ?>
<p style="color:red;"><?=htmlspecialchars($error)?></p>
<?php endif; ?>

<form method="post" style="max-width:600px;">
    <label>Title<br><input name="title" value="<?=htmlspecialchars($product['title'])?>" required></label><br><br>
    
    <label>Description<br><textarea name="description"><?=htmlspecialchars($product['description'])?></textarea></label><br><br>
    
    <label>Price<br><input name="price" type="number" step="0.01" value="<?=htmlspecialchars($product['price'])?>"></label><br><br>
    
    <label>Image URL (optional)<br><input name="image" value="<?=htmlspecialchars($product['image'])?>"></label><br><br>
    
    <label>Stock (Amount)<br><input name="stock" type="number" min="0" value="<?=htmlspecialchars($product['stock'])?>"></label><br><br>
    
    <label><input type="checkbox" name="onsale" <?= $product['onsale'] ? 'checked' : '' ?>> On Sale</label><br><br>
    
    <button class="btn" type="submit">Save Changes</button>
</form>
</main>
</body>
</html>
