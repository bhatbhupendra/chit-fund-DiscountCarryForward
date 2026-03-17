<?php
declare(strict_types=1);
require_once __DIR__ . '/../src/config.php';
require_once __DIR__ . '/../src/db.php';

session_start();

$pdo = db();
$username = 'admin';
$pass = 'admin123';
$hash = password_hash($pass, PASSWORD_DEFAULT);

try {
  $st = $pdo->prepare("INSERT INTO users (username, password_hash, full_name) VALUES (?,?,?)");
  $st->execute([$username, $hash, 'Administrator']);
  echo "<h3>Admin user created.</h3>";
  echo "<p>username: <b>admin</b><br>password: <b>admin123</b></p>";
  echo "<p><a href='login.php'>Go to login</a></p>";
} catch (Throwable $e) {
  echo "<h3>Could not create admin (maybe already exists).</h3>";
  echo "<pre>" . htmlspecialchars($e->getMessage()) . "</pre>";
  echo "<p><a href='login.php'>Go to login</a></p>";
}
