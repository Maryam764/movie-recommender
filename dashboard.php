<?php
session_start();
require 'db_connect.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php"); exit;
}

// Re-validate role from DB on every request
$userStmt = $pdo->prepare("SELECT role FROM users WHERE id = ?");
$userStmt->execute([$_SESSION['user_id']]);
$dbUser = $userStmt->fetch();
if ($dbUser) { $_SESSION['role'] = $dbUser['role']; }

$isAdmin = ($_SESSION['role'] === 'admin');
$msg = '';

// CSRF helper
function csrf_check() {
    if (!isset($_POST['csrf']) || $_POST['csrf'] !== ($_SESSION['csrf'] ?? '')) {
        http_response_code(403); die('CSRF token mismatch.');
    }
}

// Admin: Add movie
if ($isAdmin && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_movie'])) {
    csrf_check();
    $title       = trim($_POST['title']);
    $genre       = trim($_POST['genre']);
    $director    = trim($_POST['director']);
    $year        = intval($_POST['release_year']);
    $description = trim($_POST['description']);
    $poster_url  = trim($_POST['poster_url']);
    $rating      = min(10, max(0, floatval($_POST['rating'])));

    $stmt = $pdo->prepare(
        "INSERT INTO movies (title, genre, director, release_year, description, poster_url, rating)
         VALUES (?, ?, ?, ?, ?, ?, ?)"
    );
    $stmt->execute([$title, $genre, $director, $year, $description, $poster_url, $rating]);
    $msg = "🎬 Movie successfully published to the catalog!";
}

// Admin: Delete movie
if ($isAdmin && isset($_GET['delete'])) {
    if (!isset($_GET['csrf']) || $_GET['csrf'] !== ($_SESSION['csrf'] ?? '')) {
        die('CSRF error'); 
    }
    $stmt = $pdo->prepare("DELETE FROM movies WHERE id = ?");
    $stmt->execute([intval($_GET['delete'])]);
    header("Location: dashboard.php"); exit;
}

// User: Add to watchlist
if (!$isAdmin && isset($_GET['add_watchlist'])) {
    if (!isset($_GET['csrf']) || $_GET['csrf'] !== ($_SESSION['csrf'] ?? '')) { die('CSRF error'); }
    $movieId = intval($_GET['add_watchlist']);
    $userId  = $_SESSION['user_id'];
    $check = $pdo->prepare("SELECT id FROM watchlist WHERE user_id = ? AND movie_id = ?");
    $check->execute([$userId, $movieId]);
    if (!$check->fetch()) {
        $pdo->prepare("INSERT INTO watchlist (user_id, movie_id) VALUES (?, ?)")
            ->execute([$userId, $movieId]);
    }
    header("Location: dashboard.php"); exit;
}

// User: Remove from watchlist
if (!$isAdmin && isset($_GET['remove_watchlist'])) {
    if (!isset($_GET['csrf']) || $_GET['csrf'] !== ($_SESSION['csrf'] ?? '')) { die('CSRF error'); }
    $pdo->prepare("DELETE FROM watchlist WHERE id = ? AND user_id = ?")
        ->execute([intval($_GET['remove_watchlist']), $_SESSION['user_id']]);
    header("Location: dashboard.php"); exit;
}

// Fetch movies
$allMovies = $pdo->query("SELECT * FROM movies ORDER BY id DESC")->fetchAll();

// Fetch watchlist
$watchlistStmt = $pdo->prepare(
    "SELECT w.id as w_id, m.* FROM watchlist w JOIN movies m ON w.movie_id = m.id WHERE w.user_id = ?"
);
$watchlistStmt->execute([$_SESSION['user_id']]);
$myWatchlist = $watchlistStmt->fetchAll();

// Counts
$totalMovies    = count($allMovies);
$watchlistCount = count($myWatchlist);
$genres         = array_unique(array_filter(array_column($allMovies, 'genre')));

// CSRF token
if (empty($_SESSION['csrf'])) { $_SESSION['csrf'] = bin2hex(random_bytes(32)); }
$csrf = $_SESSION['csrf'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Dashboard — CineVerse</title>
  <link rel="stylesheet" href="style.css">
</head>
<body>
<div class="page-wrapper">

  <?php include 'navbar.php'; ?>

  <!-- Hero -->
  <div class="hero">
    <div class="hero-bg"></div>
    <div class="hero-bg-pattern"></div>
    <div class="hero-glow"></div>
    <div class="hero-content">
      <div class="hero-eyebrow"><span class="dot"></span> Your Library</div>
      <h1>Your <em>Cinematic</em><br>Universe Awaits</h1>
      <p>Browse the internal catalog, manage your watchlist, and discover new films.</p>
      <a href="movies.php" class="btn btn-gold btn-lg">✦ Discover Live Films</a>
    </div>
  </div>

  <div class="container">

    <!-- Stats bar -->
    <div class="stats-bar" style="margin-top:32px;">
      <div class="stat-item">
        <div class="stat-num"><?= $totalMovies ?></div>
        <div class="stat-label">Total Films</div>
      </div>
      <div class="stat-item">
        <div class="stat-num"><?= $watchlistCount ?></div>
        <div class="stat-label">Your Watchlist</div>
      </div>
      <div class="stat-item">
        <div class="stat-num"><?= count($genres) ?></div>
        <div class="stat-label">Genres</div>
      </div>
      <div class="stat-item">
        <div class="stat-num"><?= $isAdmin ? '∞' : '—' ?></div>
        <div class="stat-label"><?= $isAdmin ? 'Admin Access' : 'Viewer Mode' ?></div>
      </div>
    </div>

    <?php if ($msg): ?>
      <div class="alert success">✓ <?= htmlspecialchars($msg) ?></div>
    <?php endif; ?>

    <div class="dash-layout">
      <!-- LEFT: Catalog -->
      <div>
        <div class="section-header">
          <h2 class="section-title">Internal Catalog</h2>
          <div class="search-wrapper" style="max-width:280px;">
            <span class="icon">🔍</span>
            <input class="search-input" type="text" id="dbSearchInput"
                   placeholder="Search title, genre, director…">
          </div>
        </div>

        <!-- Genre chips -->
        <div class="genre-filters">
          <span class="genre-chip active" data-genre="all">All</span>
          <?php foreach($genres as $g): ?>
            <span class="genre-chip" data-genre="<?= htmlspecialchars(strtolower($g)) ?>"><?= htmlspecialchars($g) ?></span>
          <?php endforeach; ?>
        </div>

        <div class="movie-grid" id="catalogGrid">
          <?php foreach($allMovies as $movie): ?>
            <a href="movie-detail.php?id=<?= $movie['id'] ?>" class="movie-card search-item"
                 data-title="<?= htmlspecialchars(strtolower($movie['title'])) ?>"
                 data-genre="<?= htmlspecialchars(strtolower($movie['genre'] ?? '')) ?>"
                 data-director="<?= htmlspecialchars(strtolower($movie['director'] ?? '')) ?>"
                 style="text-decoration: none; cursor: pointer; transition: var(--transition);">
              <div class="poster-wrap">
                <img src="<?= htmlspecialchars($movie['poster_url'] ?: 'https://placehold.co/300x450/111520/C9A84C?text=No+Poster') ?>"
                     alt="<?= htmlspecialchars($movie['title']) ?>"
                     loading="lazy"
                     onerror="this.src='https://placehold.co/300x450/111520/C9A84C?text=No+Poster'">
                <div class="rating-pill">⭐ <?= number_format($movie['rating'], 1) ?></div>
                <div class="poster-overlay">
                  <div class="overlay-btns">
                    <?php if ($isAdmin): ?>
                      <a href="dashboard.php?delete=<?= $movie['id'] ?>&csrf=<?= urlencode($csrf) ?>"
                         class="btn btn-red btn-sm"
                         onclick="event.stopPropagation(); return confirm('Delete \'<?= htmlspecialchars(addslashes($movie['title'])) ?>\'? This cannot be undone.');">
                        🗑 Delete
                      </a>
                    <?php else: ?>
                      <span class="btn btn-gold btn-sm" style="cursor: pointer;" onclick="event.stopPropagation();">
                        👁 View Details
                      </span>
                    <?php endif; ?>
                  </div>
                </div>
              </div>
              <div class="movie-info">
                <div class="movie-title"><?= htmlspecialchars($movie['title']) ?></div>
                <div class="movie-meta"><?= htmlspecialchars($movie['genre'] ?? '—') ?> · <?= $movie['release_year'] ?></div>
                <?php if (!empty($movie['director'])): ?>
                  <div class="movie-director">Dir. <?= htmlspecialchars($movie['director']) ?></div>
                <?php endif; ?>
              </div>
            </a>
          <?php endforeach; ?>

          <div class="no-results" id="noResultsMsg">
            <div class="big-icon">🎞</div>
            <p>No films match your search.</p>
          </div>

          <?php if (empty($allMovies)): ?>
            <div class="no-results" style="display:flex;">
              <div class="big-icon">📭</div>
              <p><?= $isAdmin ? 'No films yet. Add one using the form →' : 'The catalog is empty. Check back soon!' ?></p>
            </div>
          <?php endif; ?>
        </div>
      </div>

      <!-- RIGHT: Sidebar -->
      <div>
        <?php if ($isAdmin): ?>
          <!-- Admin: Add movie form -->
          <div class="sidebar-card">
            <span class="admin-badge">⚙ Admin</span>
            <h3>Add Film</h3>
            <p class="sub">Publish a new entry to the internal catalog.</p>

            <form method="POST">
              <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf) ?>">
              <div class="form-group">
                <label>Movie Title</label>
                <input type="text" name="title" placeholder="e.g. Inception" required>
              </div>
              <div class="form-group">
                <label>Genre</label>
                <input type="text" name="genre" placeholder="e.g. Sci-Fi, Action" required>
              </div>
              <div class="form-group">
                <label>Director</label>
                <input type="text" name="director" placeholder="e.g. Christopher Nolan" required>
              </div>
              <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
                <div class="form-group">
                  <label>Year</label>
                  <input type="number" name="release_year" placeholder="2024" required min="1888" max="2099">
                </div>
                <div class="form-group">
                  <label>Rating (0–10)</label>
                  <input type="number" name="rating" placeholder="8.5" step="0.1" min="0" max="10" required>
                </div>
              </div>
              <div class="form-group">
                <label>Poster URL (https)</label>
                <input type="url" name="poster_url" placeholder="https://…">
              </div>
              <div class="form-group">
                <label>Synopsis</label>
                <textarea name="description" placeholder="Brief overview…" rows="3"></textarea>
              </div>
              <button type="submit" name="add_movie" class="btn btn-gold btn-full">
                ＋ Publish to Catalog
              </button>
            </form>
          </div>

        <?php else: ?>
          <!-- User: Watchlist -->
          <div class="sidebar-card">
            <h3>My Watchlist</h3>
            <p class="sub">Your curated collection — <?= $watchlistCount ?> film<?= $watchlistCount !== 1 ? 's' : '' ?> saved.</p>

            <?php if (empty($myWatchlist)): ?>
              <div style="text-align:center;padding:32px 0;color:var(--text3);">
                <div style="font-size:36px;margin-bottom:10px;">🎞</div>
                <p style="font-size:14px;">Nothing saved yet.<br>Browse the catalog and add films!</p>
              </div>
            <?php else: ?>
              <ul style="list-style:none;">
                <?php foreach($myWatchlist as $item): ?>
                  <li class="watchlist-item">
                    <a href="movie-detail.php?id=<?= $item['id'] ?>" style="flex: 1; text-decoration: none; color: inherit;">
                      <div>
                        <div class="watchlist-item-title"><?= htmlspecialchars($item['title']) ?></div>
                        <div class="watchlist-item-meta"><?= htmlspecialchars($item['genre'] ?? '') ?> · <?= $item['release_year'] ?></div>
                      </div>
                    </a>
                    <a href="dashboard.php?remove_watchlist=<?= $item['w_id'] ?>&csrf=<?= urlencode($csrf) ?>"
                       class="watchlist-remove" title="Remove">×</a>
                  </li>
                <?php endforeach; ?>
              </ul>
            <?php endif; ?>
          </div>

          <!-- Quick link to Discover -->
          <div class="sidebar-card" style="background:linear-gradient(135deg,var(--card),var(--card2));border-color:rgba(201,168,76,0.15);">
            <h3 style="color:var(--gold2);">✦ Discover More</h3>
            <p class="sub">Browse thousands of live films from TMDB.</p>
            <a href="movies.php" class="btn btn-gold btn-full">Explore Live Catalog</a>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <?php include 'footer.php'; ?>
</div>
<script src="script.js"></script>
</body>
</html>