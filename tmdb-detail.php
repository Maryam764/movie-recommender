<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

define('TMDB_API_KEY', '2ee2afcaf3ef7d53e0bae1c51a5933cf');
define('TMDB_BASE_URL', 'https://themoviedb.org');
define('TMDB_IMG', 'https://tmdb.org');

$movie_id = intval($_GET['id'] ?? 0);

if ($movie_id <= 0) {
    header("Location: movies.php"); 
    exit;
}

function tmdb_get($endpoint, $params = [])
{
    $params['api_key'] = TMDB_API_KEY;
    $url = TMDB_BASE_URL . $endpoint . '?' . http_build_query($params);

    $ch = curl_init();
    curl_setopt_array($ch, [
        CURLOPT_URL => $url,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 20,
        CURLOPT_SSL_VERIFYPEER => true
    ]);

    $response = curl_exec($ch);
    if (curl_errno($ch)) {
        curl_close($ch);
        return false;
    }
    curl_close($ch);
    return json_decode($response, true);
}

// Fetch movie details and append credits in one request
$movieData = tmdb_get("/movie/{$movie_id}", [
    'language' => 'en-US',
    'append_to_response' => 'credits'
]);

if (!$movieData || isset($movieData['status_code'])) {
    header("Location: movies.php"); 
    exit;
}

// Safely extract and stringify genres directly from the movie response
$genreStr = implode(', ', array_column($movieData['genres'] ?? [], 'name'));

// Extract data
$title = $movieData['title'] ?? 'Untitled';
$poster = !empty($movieData['poster_path']) 
    ? TMDB_IMG . $movieData['poster_path']
    : 'https://placehold.co';
$backdrop = !empty($movieData['backdrop_path'])
    ? TMDB_IMG . $movieData['backdrop_path']
    : '';
$rating = number_format((float)($movieData['vote_average'] ?? 0), 1);
$releaseDate = $movieData['release_date'] ?? '';
$releaseYear = substr($releaseDate, 0, 4);
$overview = $movieData['overview'] ?? '';

// Safely locate the director within the crew array
$director = 'Unknown';
if (!empty($movieData['credits']['crew'])) {
    foreach ($movieData['credits']['crew'] as $crewMember) {
        if (($crewMember['job'] ?? '') === 'Director') {
            $director = $crewMember['name'];
            break;
        }
    }
}

$runtime = $movieData['runtime'] ?? 0;
$budget = $movieData['budget'] ?? 0;
$revenue = $movieData['revenue'] ?? 0;
$status = $movieData['status'] ?? 'Unknown';
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= htmlspecialchars($title) ?> — CineVerse</title>
  <link rel="stylesheet" href="style.css">
  <style>
    .movie-hero {
      position: relative;
      background: linear-gradient(135deg, rgba(201,168,76,0.1), rgba(46,196,182,0.05));
      border-bottom: 1px solid var(--border);
      padding: 60px 5%;
      margin-top: 72px;
      <?php if ($backdrop): ?>
        background-image: 
          linear-gradient(135deg, rgba(8,10,15,0.85), rgba(8,10,15,0.85)),
          url('<?= htmlspecialchars($backdrop) ?>');
        background-size: cover;
        background-position: center;
      <?php endif; ?>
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
    .tmdb-badge-detail {
      display: inline-flex;
      align-items: center;
      gap: 6px;
      padding: 6px 12px;
      background: var(--teal-dim);
      border: 1px solid var(--teal);
      border-radius: 50px;
      font-size: 12px;
      color: var(--teal);
      margin-top: 12px;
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
          <img src="<?= htmlspecialchars($poster) ?>"
               alt="<?= htmlspecialchars($title) ?>"
               onerror="this.src='https://placehold.co/300x450/111520/C9A84C?text=No+Poster'">
        </div>
      </div>

      <!-- Details -->
      <div class="movie-details">
        <h1><?= htmlspecialchars($title) ?></h1>

        <div class="movie-meta-row">
          <div class="meta-item">
            <span class="meta-label">Rating</span>
            <span class="rating-large">⭐ <?= $rating ?>/10</span>
          </div>
          <div class="meta-item">
            <span class="meta-label">Release Date</span>
            <span class="meta-value"><?= !empty($releaseDate) ? date('M d, Y', strtotime($releaseDate)) : '—' ?></span>
          </div>
          <div class="meta-item">
            <span class="meta-label">Genre</span>
            <span class="meta-value"><?= !empty($genreStr) ? htmlspecialchars($genreStr) : 'General' ?></span>
          </div>
          <?php if ($runtime > 0): ?>
            <div class="meta-item">
              <span class="meta-label">Runtime</span>
              <span class="meta-value"><?= $runtime ?> min</span>
            </div>
          <?php endif; ?>
        </div>

        <!-- Actions -->
        <div class="action-buttons">
          <a href="movies.php" class="btn btn-outline btn-lg">← Back to Discovery</a>
          <a href="dashboard.php" class="btn btn-ghost btn-lg">📚 My Library</a>
        </div>

        <!-- Synopsis -->
        <?php if (!empty($overview)): ?>
          <div class="description-section">
            <h3>Synopsis</h3>
            <p><?= htmlspecialchars($overview) ?></p>
          </div>
        <?php endif; ?>

        <div class="tmdb-badge-detail">
          <span>✓</span>
          Data from <a href="https://www.themoviedb.org/movie/<?= $movie_id ?>" target="_blank" rel="noopener" style="color: var(--teal); text-decoration: none;">TMDB</a>
        </div>
      </div>
    </div>
  </div>

  <div class="container" style="padding: 60px 0;">
    <!-- Additional Info -->
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 20px;">
      <?php if (!empty($status)): ?>
        <div class="sidebar-card">
          <div class="meta-label" style="margin-bottom: 8px;">Status</div>
          <div style="font-size: 16px; color: var(--teal); font-weight: 600;">
            <?= htmlspecialchars($status) ?>
          </div>
        </div>
      <?php endif; ?>

      <?php if ($budget > 0): ?>
        <div class="sidebar-card">
          <div class="meta-label" style="margin-bottom: 8px;">Budget</div>
          <div style="font-size: 16px; color: var(--gold2); font-weight: 600;">
            $<?= number_format($budget) ?>
          </div>
        </div>
      <?php endif; ?>

      <?php if ($revenue > 0): ?>
        <div class="sidebar-card">
          <div class="meta-label" style="margin-bottom: 8px;">Box Office</div>
          <div style="font-size: 16px; color: var(--gold2); font-weight: 600;">
            $<?= number_format($revenue) ?>
          </div>
        </div>
      <?php endif; ?>
    </div>

    <!-- Related Actions -->
    <div class="sidebar-card" style="margin-top: 40px;">
      <h3>Explore More</h3>
      <ul style="list-style: none; gap: 12px; display: flex; flex-direction: column; margin-top: 16px;">
        <li><a href="movies.php?section=popular" style="color: var(--text2); text-decoration: none; padding: 10px; border-radius: 6px; background: var(--card); display: block; transition: var(--transition);" onmouseover="this.style.background='var(--card2)'" onmouseout="this.style.background='var(--card)'">🔥 Popular Films</a></li>
        <li><a href="movies.php?section=top_rated" style="color: var(--text2); text-decoration: none; padding: 10px; border-radius: 6px; background: var(--card); display: block; transition: var(--transition);" onmouseover="this.style.background='var(--card2)'" onmouseout="this.style.background='var(--card)'">⭐ Top Rated</a></li>
        <li><a href="movies.php?section=upcoming" style="color: var(--text2); text-decoration: none; padding: 10px; border-radius: 6px; background: var(--card); display: block; transition: var(--transition);" onmouseover="this.style.background='var(--card2)'" onmouseout="this.style.background='var(--card)'">🗓 Coming Soon</a></li>
      </ul>
    </div>
  </div>

  <?php include 'footer.php'; ?>
</div>
</body>
</html>