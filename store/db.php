<?php
// db.php - shared DB connection
// Path to SQLite file
$dbfile = __DIR__ . '/data/database.sqlite';

try {
    // Create directory if not exists
    if (!file_exists(dirname($dbfile))) {
        mkdir(dirname($dbfile), 0755, true);
    }
    $pdo = new PDO('sqlite:' . $dbfile);
    // throw exceptions
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    // use associative arrays for fetch
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("Database connection failed: " . htmlspecialchars($e->getMessage()));
}
?>
