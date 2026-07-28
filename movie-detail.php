<?php
session_start();
require 'db_connect.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php"); exit;
}

$movie_id = intval($_GET['id'] ?? 0);

if ($movie_id <= 0) {
    header("Location: dashboard.php"); exit;
}

// Fetch movie details
$stmt = $pdo->prepare("SELECT * FROM movies WHERE id = ?");
$stmt->execute([$movie_id]);
$movie = $stmt->fetch();

if (!$movie) {
    header("Location: dashboard.php"); exit;
}

// Re-validate role
$userStmt = $pdo->prepare("SELECT role FROM users WHERE id = ?");
$userStmt->execute([$_SESSION['user_id']]);
$dbUser = $userStmt->fetch();
if ($dbUser) { $_SESSION['role'] = $dbUser['role']; }

$isAdmin = ($_SESSION['role'] === 'admin');

// Check if in watchlist
$watchlistStmt = $pdo->prepare(
    "SELECT id FROM watchlist WHERE user_id = ? AND movie_id = ?"
);
$watchlistStmt->execute([$_SESSION['user_id'], $movie_id]);
$inWatchlist = $watchlistStmt->fetch();

// Handle watchlist toggle
$msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['toggle_watchlist'])) {
    if (!isset($_GET['csrf']) || $_GET['csrf'] !== ($_SESSION['csrf'] ?? '')) {
        die('CSRF error');
    }
    
    if ($inWatchlist) {
        // Remove
        $pdo->prepare("DELETE FROM watchlist WHERE id = ? AND user_id = ?")
            ->execute([$inWatchlist['id'], $_SESSION['user_id']]);
        $msg = "Removed from watchlist.";
        $inWatchlist = null;
    } else {
        // Add
        $pdo->prepare("INSERT INTO watchlist (user_id, movie_id) VALUES (?, ?)")
            ->execute([$_SESSION['user_id'], $movie_id]);
        $msg = "Added to watchlist!";
        $inWatchlist = true;
    }
}

// CSRF token
if (empty($_SESSION['csrf'])) { $_SESSION['csrf'] = bin2hex(random_bytes(32)); }
$csrf = $_SESSION['csrf'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= htmlspecialchars($movie['title']) ?> — CineVerse</title>
  <link rel="stylesheet" href="style.css">
  <style>
    .movie-hero {
      position: relative;
      background: linear-gradient(135deg, rgba(201,168,76,0.1), rgba(46,196,182,0.05));
      border-bottom: 1px solid var(--border);
      padding: 60px 5%;
      margin-top: 72px;
    }
    .movie-hero-content {
      display: grid;
      grid-template-columns: 300px 1fr;
      gap: 48px;
      align-items: start;
      max-width: 1200px;
      margin: 0 auto;
    }
    .movie-poster {
      width: 100%;
      max-width: 300px;
      border-radius: var(--radius-lg);
      overflow: hidden;
      box-shadow: var(--shadow);
    }
    .movie-poster img {
      width: 100%;
      height: auto;
      display: block;
    }
    .movie-details {
      display: flex;
      flex-direction: column;
      gap: 24px;
    }
    .movie-details h1 {
      font-family: 'Playfair Display', serif;
      font-size: 48px;
      font-weight: 900;
      line-height: 1.1;
      color: var(--text);
    }
    .movie-meta-row {
      display: flex;
      gap: 24px;
      flex-wrap: wrap;
      padding-bottom: 16px;
      border-bottom: 1px solid var(--border);
    }
    .meta-item {
      display: flex;
      flex-direction: column;
      gap: 4px;
    }
    .meta-label {
      font-size: 12px;
      text-transform: uppercase;
      color: var(--text3);
      font-weight: 600;
      letter-spacing: 0.08em;
    }
    .meta-value {
      font-size: 16px;
      color: var(--gold2);
      font-weight: 600;
    }
    .rating-large {
      font-size: 32px;
      color: var(--gold);
    }
    .action-buttons {
      display: flex;
      gap: 12px;
      flex-wrap: wrap;
    }
    .description-section {
      margin: 20px 0;
    }
    .description-section h3 {
      font-size: 18px;
      margin-bottom: 12px;
      color: var(--text);
    }
    .description-section p {
      color: var(--text2);
      line-height: 1.8;
      font-size: 15px;
    }

    @media (max-width: 768px) {
      .movie-hero-content {
        grid-template-columns: 1fr;
      }
      .movie-poster {
        max-width: 250px;
      }
      .movie-details h1 {
        font-size: 32px;
      }
      .movie-meta-row {
        flex-direction: column;
        gap: 12px;
      }
    }
  </style>
</head>
<body>
<div class="page-wrapper">

  <?php include 'navbar.php'; ?>

  <!-- Movie Hero Section -->
  <div class="movie-hero">
    <div class="movie-hero-content">
      <!-- Poster -->
      <div>
        <div class="movie-poster">
          <img src="<?= htmlspecialchars($movie['poster_url'] ?: 'https://placehold.co/300x450/111520/C9A84C?text=No+Poster') ?>"
               alt="<?= htmlspecialchars($movie['title']) ?>"
               onerror="this.src='https://placehold.co/300x450/111520/C9A84C?text=No+Poster'">
        </div>
      </div>

      <!-- Details -->
      <div class="movie-details">
        <h1><?= htmlspecialchars($movie['title']) ?></h1>

        <?php if ($msg): ?>
          <div class="alert success">✓ <?= htmlspecialchars($msg) ?></div>
        <?php endif; ?>

        <div class="movie-meta-row">
          <div class="meta-item">
            <span class="meta-label">Rating</span>
            <span class="rating-large">⭐ <?= number_format($movie['rating'], 1) ?>/10</span>
          </div>
          <div class="meta-item">
            <span class="meta-label">Release Year</span>
            <span class="meta-value"><?= $movie['release_year'] ?: '—' ?></span>
          </div>
          <div class="meta-item">
            <span class="meta-label">Genre</span>
            <span class="meta-value"><?= htmlspecialchars($movie['genre'] ?? 'General') ?></span>
          </div>
          <div class="meta-item">
            <span class="meta-label">Director</span>
            <span class="meta-value"><?= htmlspecialchars($movie['director'] ?? '—') ?></span>
          </div>
        </div>

        <!-- Actions -->
        <div class="action-buttons">
          <?php if (!$isAdmin): ?>
            <a href="movie-detail.php?id=<?= $movie_id ?>&toggle_watchlist=1&csrf=<?= urlencode($csrf) ?>"
               class="btn <?= $inWatchlist ? 'btn-red' : 'btn-gold' ?> btn-lg">
              <?= $inWatchlist ? '✓ Remove from Watchlist' : '+ Add to Watchlist' ?>
            </a>
          <?php else: ?>
            <a href="dashboard.php?delete=<?= $movie_id ?>&csrf=<?= urlencode($csrf) ?>"
               class="btn btn-red btn-lg"
               onclick="return confirm('Delete this film? This cannot be undone.')">
              🗑 Delete Film
            </a>
          <?php endif; ?>
          <a href="dashboard.php" class="btn btn-outline btn-lg">← Back to Catalog</a>
        </div>

        <!-- Synopsis -->
        <?php if (!empty($movie['description'])): ?>
          <div class="description-section">
            <h3>Synopsis</h3>
            <p><?= htmlspecialchars($movie['description']) ?></p>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <div class="container" style="padding: 60px 0;">
    <!-- Additional Info -->
    <div class="sidebar-card">
      <h3>About This Film</h3>
      <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 24px; margin-top: 20px;">
        <div>
          <div class="meta-label" style="margin-bottom: 8px;">Added to Library</div>
          <div style="font-size: 14px; color: var(--text2);">
            <?= date('M d, Y', strtotime($movie['added_at'])) ?>
          </div>
        </div>
        <div>
          <div class="meta-label" style="margin-bottom: 8px;">Status</div>
          <div style="font-size: 14px; color: var(--teal);">✓ In Catalog</div>
        </div>
      </div>
    </div>

    <!-- Related Actions -->
    <div class="sidebar-card" style="margin-top: 20px;">
      <h3>More Options</h3>
      <ul style="list-style: none; gap: 12px; display: flex; flex-direction: column;">
        <li><a href="dashboard.php" style="color: var(--text2); text-decoration: none; padding: 10px; border-radius: 6px; background: var(--card); display: block; transition: var(--transition);" onmouseover="this.style.background='var(--card2)'" onmouseout="this.style.background='var(--card)'">← Return to Dashboard</a></li>
        <li><a href="movies.php" style="color: var(--text2); text-decoration: none; padding: 10px; border-radius: 6px; background: var(--card); display: block; transition: var(--transition);" onmouseover="this.style.background='var(--card2)'" onmouseout="this.style.background='var(--card)'">✦ Discover More Films</a></li>
      </ul>
    </div>
  </div>

  <?php include 'footer.php'; ?>
</div>
</body>
</html>