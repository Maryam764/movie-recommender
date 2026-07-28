<?php
session_start();
require 'db_connect.php';

if (isset($_SESSION['user_id'])) {
    header("Location: dashboard.php"); exit;
}

$error = '';
$attempts_key = 'login_attempts_' . ($_SERVER['REMOTE_ADDR'] ?? 'unknown');
$lockout_key  = 'login_lockout_'  . ($_SERVER['REMOTE_ADDR'] ?? 'unknown');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // CSRF check
    if (!isset($_POST['csrf']) || $_POST['csrf'] !== ($_SESSION['csrf'] ?? '')) {
        $error = "Security token mismatch. Please refresh and try again.";
    }
    // Rate limiting
    elseif (!empty($_SESSION[$lockout_key]) && $_SESSION[$lockout_key] > time()) {
        $remaining = ceil(($_SESSION[$lockout_key] - time()) / 60);
        $error = "Too many failed attempts. Try again in {$remaining} minute(s).";
    } else {
        $email    = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';

        if (empty($email) || empty($password)) {
            $error = "All fields are required.";
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = "Invalid email format.";
        } else {
            $stmt = $pdo->prepare("SELECT id, username, password, role FROM users WHERE email = ?");
            $stmt->execute([$email]);
            $user = $stmt->fetch();

            if ($user && password_verify($password, $user['password'])) {
                // Success — reset counters, regenerate session
                $_SESSION[$attempts_key] = 0;
                unset($_SESSION[$lockout_key]);
                session_regenerate_id(true);

                $_SESSION['user_id']  = $user['id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['role']     = $user['role'];
                header("Location: dashboard.php"); exit;
            } else {
                $_SESSION[$attempts_key] = ($_SESSION[$attempts_key] ?? 0) + 1;
                if ($_SESSION[$attempts_key] >= 5) {
                    $_SESSION[$lockout_key] = time() + 900; // 15 min
                    $error = "Account temporarily locked after too many attempts.";
                } else {
                    $remaining = 5 - $_SESSION[$attempts_key];
                    $error = "Invalid email or password. {$remaining} attempt(s) remaining.";
                }
            }
        }
    }
}

// Generate CSRF token
if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Login — CineVerse</title>
  <link rel="stylesheet" href="style.css">
</head>
<body>
<div class="auth-scene">
  <div class="auth-card">
    <div class="auth-logo">
      <a href="login.php" class="auth-logo-mark">
        <span class="logo-icon">🎬</span>
        CineVerse
      </a>
    </div>

    <h2>Welcome Back</h2>
    <p class="subtitle">Sign in to your cinematic universe</p>

    <?php if ($error): ?>
      <div class="alert error">⚠ <?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <form method="POST" novalidate>
      <input type="hidden" name="csrf" value="<?= htmlspecialchars($_SESSION['csrf']) ?>">

      <div class="form-group">
        <label for="email">Email Address</label>
        <input type="email" id="email" name="email"
               placeholder="you@example.com" required
               value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
      </div>

      <div class="form-group">
        <label for="password">Password</label>
        <input type="password" id="password" name="password"
               placeholder="••••••••" required>
      </div>

      <button type="submit" class="btn btn-gold btn-full btn-lg">
        Sign In →
      </button>
    </form>

    <div class="auth-footer">
      No account yet? <a href="register.php">Create one free</a>
    </div>
  </div>
</div>
</body>
</html>