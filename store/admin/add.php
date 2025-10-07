<?php
session_start();
require_once __DIR__ . '/../db.php';

// Admin check
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    header('Location: ../login.php');
    exit;
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title'] ?? '');
    $desc = trim($_POST['description'] ?? '');
    $price = floatval($_POST['price'] ?? 0);
    $image = trim($_POST['image'] ?? '');
    $onsale = isset($_POST['onsale']) ? 1 : 0;
    $stock = intval($_POST['stock'] ?? 0);

    // Basic validation
    if ($title === '') {
        $error = "Product title is required.";
    } elseif ($price <= 0) {
        $error = "Price must be greater than 0.";
    } elseif ($stock < 0) {
        $error = "Stock cannot be negative.";
    } else {
        // Generate placeholder image if none provided
        if (empty($image)) {
            $colors = ['#667eea', '#764ba2', '#4facfe', '#fa709a'];
            $bg = $colors[array_rand($colors)];
            $image = "data:image/svg+xml;base64," . base64_encode("
                <svg xmlns='http://www.w3.org/2000/svg' width='300' height='200'>
                    <rect width='100%' height='100%' fill='{$bg}'/>
                    <text x='150' y='70' font-size='40' text-anchor='middle' fill='white'>🎲</text>
                    <text x='150' y='110' font-size='18' text-anchor='middle' fill='white'>BOARD GAME</text>
                    <text x='150' y='140' font-size='14' text-anchor='middle' fill='white'>" . substr($title, 0, 12) . "</text>
                </svg>
            ");
        }
        
        $stmt = $pdo->prepare("INSERT INTO products (title, description, price, image, onsale, stock) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->execute([$title, $desc, $price, $image, $onsale, $stock]);
        
        if ($success) $success = ""; // Clear any existing success
        $success = "Product added successfully!";
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Add Product - Admin Panel</title>
    <link rel="stylesheet" href="../style.css?v=<?=rand(1000,9999)?>">
</head>
<body>
    <header>
        <h1><a href="../index.php">LEGACY BOARD GAME Store</a></h1>
        <nav>
            <a href="index.php">← Back</a> |
            <a href="../logout.php">Logout</a>
        </nav>
    </header>

    <main>
        <h2>Add New Product</h2>
        
        <?php if($error): ?>
            <div class="error"><?=htmlspecialchars($error)?></div>
        <?php endif; ?>

        <?php if($success): ?>
            <div class="success"><?=htmlspecialchars($success)?> <a href="add.php">Add Another</a></div>
        <?php endif; ?>

        <div class="form-container">
            <form method="post" id="productForm">
                <div class="form-section">
                    <label for="title">Product Title *</label>
                    <input type="text" id="title" name="title" required placeholder="Enter product name" 
                           value="<?=htmlspecialchars($_POST['title'] ?? '')?>">

                    <label for="description">Description</label>
                    <textarea id="description" name="description" rows="2" placeholder="Brief description..."><?=htmlspecialchars($_POST['description'] ?? '')?></textarea>

                    <div class="row">
                        <div class="col">
                            <label for="price">Price (฿) *</label>
                            <input type="number" id="price" name="price" step="0.01" min="0.01" required placeholder="0.00" 
                                   value="<?=htmlspecialchars($_POST['price'] ?? '')?>">
                        </div>
                        <div class="col">
                            <label for="stock">Stock *</label>
                            <input type="number" id="stock" name="stock" min="0" required placeholder="10" 
                                   value="<?=htmlspecialchars($_POST['stock'] ?? '10')?>">
                        </div>
                    </div>

                    <label for="image">Image URL (Optional)</label>
                    <input type="url" id="image" name="image" placeholder="https://example.com/image.jpg" 
                           value="<?=htmlspecialchars($_POST['image'] ?? '')?>">

                    <label class="checkbox">
                        <input type="checkbox" id="onsale" name="onsale" checked> Put on Sale
                    </label>

                    <div class="buttons">
                        <button type="submit">Add Product</button>
                        <a href="index.php">Cancel</a>
                    </div>
                </div>
            </form>

            <div class="preview-section">
                <h3>Preview</h3>
                <div class="preview-card">
                    <div class="preview-image">
                        <img id="preview-img" src="" alt="" style="display:none;">
                        <div id="preview-placeholder">🎲</div>
                    </div>
                    <div class="preview-info">
                        <h4 id="preview-title">Product Title</h4>
                        <p id="preview-price">฿ 0.00</p>
                        <span id="preview-sale" style="display:none;">ON SALE</span>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <footer>
        <p>LEGACY BOARD GAME Store &copy; <?=date('Y')?></p>
    </footer>

    <script>
        function updatePreview() {
            const title = document.getElementById('title').value || 'Product Title';
            const price = document.getElementById('price').value || '0';
            const image = document.getElementById('image').value;
            const onsale = document.getElementById('onsale').checked;

            document.getElementById('preview-title').textContent = title;
            document.getElementById('preview-price').textContent = '฿ ' + parseFloat(price).toFixed(2);
            document.getElementById('preview-sale').style.display = onsale ? 'inline' : 'none';

            const previewImg = document.getElementById('preview-img');
            const previewPlaceholder = document.getElementById('preview-placeholder');
            
            if (image) {
                previewImg.src = image;
                previewImg.style.display = 'block';
                previewPlaceholder.style.display = 'none';
            } else {
                previewImg.style.display = 'none';
                previewPlaceholder.style.display = 'block';
            }
        }

        // Add event listeners
        ['title', 'price', 'image', 'onsale'].forEach(id => {
            document.getElementById(id).addEventListener('input', updatePreview);
        });
        
        document.getElementById('onsale').addEventListener('change', updatePreview);

        // Initial update
        updatePreview();
    </script>

    <style>
        .error, .success {
            padding: 12px;
            margin: 10px 0;
            border-radius: 5px;
            max-width: 800px;
        }
        .error {
            background: #f8d7da;
            color: #721c24;
        }
        .success {
            background: #d4edda;
            color: #155724;
        }
        .success a {
            color: #155724;
            font-weight: bold;
        }

        .form-container {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 30px;
            max-width: 1000px;
            margin: 20px auto;
        }

        .form-section {
            background: white;
            padding: 25px;
            border-radius: 8px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        }

        .form-section label {
            display: block;
            font-weight: bold;
            margin: 15px 0 5px 0;
            color: #333;
        }

        .form-section input,
        .form-section textarea {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 16px;
            box-sizing: border-box;
        }

        .form-section input:focus,
        .form-section textarea:focus {
            outline: none;
            border-color: #007bff;
        }

        .row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
        }

        .checkbox {
            display: flex !important;
            align-items: center;
            background: #f8f9fa;
            padding: 10px;
            border-radius: 4px;
            margin: 15px 0;
            cursor: pointer;
        }

        .checkbox input {
            width: auto !important;
            margin: 0 10px 0 0;
        }

        .buttons {
            margin-top: 25px;
            padding-top: 20px;
            border-top: 1px solid #ddd;
        }

        .buttons button {
            background: #28a745;
            color: white;
            padding: 12px 25px;
            border: none;
            border-radius: 4px;
            font-weight: bold;
            cursor: pointer;
            margin-right: 10px;
        }

        .buttons a {
            background: #6c757d;
            color: white;
            padding: 12px 25px;
            text-decoration: none;
            border-radius: 4px;
            font-weight: bold;
        }

        /* Preview Section */
        .preview-section {
            background: white;
            padding: 25px;
            border-radius: 8px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
            height: fit-content;
        }

        .preview-section h3 {
            margin: 0 0 20px 0;
            text-align: center;
            color: #333;
        }

        .preview-card {
            border: 1px solid #ddd;
            border-radius: 6px;
            overflow: hidden;
            background: #f8f9fa;
        }

        .preview-image {
            height: 120px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
        }

        .preview-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        #preview-placeholder {
            color: white;
            font-size: 2em;
        }

        .preview-info {
            padding: 15px;
        }

        .preview-info h4 {
            margin: 0 0 8px 0;
            color: #333;
            font-size: 16px;
        }

        .preview-info p {
            margin: 5px 0;
            color: #007bff;
            font-weight: bold;
        }

        #preview-sale {
            background: #dc3545;
            color: white;
            padding: 3px 8px;
            border-radius: 3px;
            font-size: 12px;
            font-weight: bold;
        }

        @media (max-width: 768px) {
            .form-container {
                grid-template-columns: 1fr;
                gap: 20px;
            }
            .row {
                grid-template-columns: 1fr;
            }
        }
    </style>
</body>
</html>