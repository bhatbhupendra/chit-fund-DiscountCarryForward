<?php
declare(strict_types=1);
require_once __DIR__ . '/db.php';

function require_login(): void {
  if (empty($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
  }
}

function current_user(): ?array {
  if (empty($_SESSION['user_id'])) return null;
  $pdo = db();
  $st = $pdo->prepare("SELECT id, username, full_name FROM users WHERE id=?");
  $st->execute([$_SESSION['user_id']]);
  return $st->fetch() ?: null;
}

function login(string $username, string $password): bool {
  $pdo = db();
  $st = $pdo->prepare("SELECT id, username, password_hash, full_name FROM users WHERE username=?");
  $st->execute([$username]);
  $u = $st->fetch();
  if (!$u) return false;
  if (!password_verify($password, $u['password_hash'])) return false;

  session_regenerate_id(true);
  $_SESSION['user_id'] = (int)$u['id'];
  return true;
}

function logout(): void {
  $_SESSION = [];
  if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
      $params["path"], $params["domain"],
      $params["secure"], $params["httponly"]
    );
  }
  session_destroy();
}
