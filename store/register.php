<?php
session_start();
require_once __DIR__ . '/db.php';

$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $address = trim($_POST['address'] ?? '');
    $telephone = trim($_POST['telephone'] ?? '');

    if ($username === '' || $password === '') {
        $err = "Username and password are required.";
    } elseif (strtolower($username) === 'admin') {
        // Prevent registering as admin
        $err = 'The username "admin" is reserved. Please choose another.';
    } else {
        try {
            // check if username already exists
            $stmt = $pdo->prepare("SELECT COUNT(*) as c FROM users WHERE username = :u");
            $stmt->execute([':u' => $username]);
            $row = $stmt->fetch();
            if ($row['c'] > 0) {
                $err = 'Username already exists. Please choose another.';
            } else {
                // Continue with registration
                // insert new user
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("INSERT INTO users (username, password, address, telephone, role) VALUES (:u, :p, :a, :t, 'customer')");
                $stmt->execute([
                    ':u' => $username,
                    ':p' => $hash,
                    ':a' => $address,
                    ':t' => $telephone
                ]);

                // success -> redirect to login
                $_SESSION['message'] = 'Registration successful. Please login.';
                header('Location: login.php');
                exit;
            }

        } catch (PDOException $e) {
            $err = 'Registration failed: ' . $e->getMessage();
        }
    }
}
?>
<!doctype html>
<html>
<head><meta charset="utf-8"><title>Register</title><link rel="stylesheet" href="style.css"></head>
<body>
<header><h1><a href="index.php">LEGACY BOARD GAME Store</a></h1><nav><a href="login.php">Login</a></nav></header>
<main>
<h2>Register (Customer)</h2>
<?php if ($err): ?><p style="color:red;"><?=htmlspecialchars($err)?></p><?php endif; ?>
<form method="post" style="max-width:420px;">
    <label>Username<br><input name="username" required></label><br><br>
    <label>Password<br><input name="password" type="password" required></label><br><br>
    <label>Address<br><textarea name="address"></textarea></label><br><br>
    <label>Telephone<br><input name="telephone"></label><br><br>
    <button type="submit" class="btn">Register</button>
</form>
</main>
</body>
</html>
