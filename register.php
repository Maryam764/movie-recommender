<?php
session_start();
require 'db_connect.php';

if (isset($_SESSION['user_id'])) {
    header("Location: dashboard.php"); exit;
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf']) || $_POST['csrf'] !== ($_SESSION['csrf'] ?? '')) {
        $error = "Security token mismatch. Please refresh and try again.";
    } else {
        $username = trim($_POST['username'] ?? '');
        $email    = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $confirm  = $_POST['confirm_password'] ?? '';

        if (empty($username) || empty($email) || empty($password)) {
            $error = "All fields are required.";
        } elseif (!preg_match('/^[a-zA-Z0-9_]{3,20}$/', $username)) {
            $error = "Username must be 3–20 characters (letters, numbers, underscores).";
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = "Invalid email format.";
        } elseif (strlen($password) < 6) {
            $error = "Password must be at least 6 characters.";
        } elseif ($password !== $confirm) {
            $error = "Passwords do not match.";
        } else {
            $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ? OR username = ?");
            $stmt->execute([$email, $username]);
            if ($stmt->fetch()) {
                // Generic message to prevent enumeration
                $error = "Registration failed. Please try different credentials.";
            } else {
                $hashed = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
                $stmt = $pdo->prepare(
                    "INSERT INTO users (username, email, password, role) VALUES (?, ?, ?, 'user')"
                );
                $stmt->execute([$username, $email, $hashed]);
                $success = "Account created! You can now sign in.";
            }
        }
    }
}

if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Register — CineVerse</title>
  <link rel="stylesheet" href="style.css">
</head>
<body>
<div class="auth-scene">
  <div class="auth-card" style="max-width:460px;">
    <div class="auth-logo">
      <a href="login.php" class="auth-logo-mark">
        <span class="logo-icon">🎬</span>
        CineVerse
      </a>
    </div>

    <h2>Create Account</h2>
    <p class="subtitle">Join your cinematic universe today</p>

    <?php if ($error):   ?><div class="alert error">⚠ <?= htmlspecialchars($error) ?></div><?php endif; ?>
    <?php if ($success): ?><div class="alert success">✓ <?= htmlspecialchars($success) ?> <a href="login.php" style="color:var(--teal);">Login →</a></div><?php endif; ?>

    <?php if (!$success): ?>
    <form method="POST" novalidate>
      <input type="hidden" name="csrf" value="<?= htmlspecialchars($_SESSION['csrf']) ?>">

      <div class="form-group">
        <label for="username">Username</label>
        <input type="text" id="username" name="username"
               placeholder="your_username" required
               value="<?= htmlspecialchars($_POST['username'] ?? '') ?>">
      </div>

      <div class="form-group">
        <label for="email">Email Address</label>
        <input type="email" id="email" name="email"
               placeholder="you@example.com" required
               value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
      </div>

      <div class="form-group">
        <label for="password">Password</label>
        <input type="password" id="password" name="password"
               placeholder="Min. 6 characters" required>
      </div>

      <div class="form-group">
        <label for="confirm_password">Confirm Password</label>
        <input type="password" id="confirm_password" name="confirm_password"
               placeholder="Repeat your password" required>
        <span id="pass-match-msg" class="hint"></span>
      </div>

      <button type="submit" class="btn btn-gold btn-full btn-lg">
        Create Account →
      </button>
    </form>
    <?php endif; ?>

    <div class="auth-footer">
      Already have an account? <a href="login.php">Sign in</a>
    </div>
  </div>
</div>
<script src="script.js"></script>
</body>
</html>