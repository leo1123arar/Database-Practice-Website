<?php
session_start();
require_once __DIR__ . '/db.php';

$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username === '' || $password === '') {
        $message = "Please enter username and password.";
    } else {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE username = :u LIMIT 1");
        $stmt->execute([':u' => $username]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            // success
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['role'] = $user['role'];
            // redirect: admin to admin panel, customer to index
            if ($user['role'] === 'admin') {
                header('Location: admin/index.php');
                exit;
            } else {
                header('Location: index.php');
                exit;
            }
        } else {
            $message = "Invalid credentials.";
        }
    }
}
?>
<!doctype html>
<html>
<head><meta charset="utf-8"><title>Login</title><link rel="stylesheet" href="style.css"></head>
<body>
<header><h1><a href="index.php">LEGACY BOARD GAME STORE</a></h1><nav><a href="register.php">Register</a></nav></header>
<main>
<h2>Login</h2>
<?php 
// Show any session messages (from registration, etc.)
if (isset($_SESSION['message'])): 
    echo '<div style="background: #d4edda; border: 1px solid #c3e6cb; color: #155724; padding: 15px; border-radius: 5px; margin: 20px 0; font-weight: bold;">';
    echo htmlspecialchars($_SESSION['message']);
    echo '</div>';
    unset($_SESSION['message']);
endif;

// Show login error messages
if ($message): 
    echo '<p style="color:red;">' . htmlspecialchars($message) . '</p>'; 
endif; 
?>
<form method="post" style="max-width:420px;">
    <label>Username<br><input name="username" required></label><br><br>
    <label>Password<br><input name="password" type="password" required></label><br><br>
    <button class="btn" type="submit">Login</button>
</form>
<p>Not registered yet? <a href="register.php">Register here</a></p>
<p>Admin default account: <strong>admin</strong> / <strong>admin</strong></p>
</main>
</body>
</html>
