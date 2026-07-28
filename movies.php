<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

define('TMDB_API_KEY', '2ee2afcaf3ef7d53e0bae1c51a5933cf');
define('TMDB_BASE_URL', 'https://api.themoviedb.org/3');
define('TMDB_IMG', 'https://image.tmdb.org/t/p/w500');

function tmdb_get($endpoint, $params = [])
{
    $params['api_key'] = TMDB_API_KEY;

    $url = TMDB_BASE_URL .
           $endpoint .
           '?' .
           http_build_query($params);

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

/* ── Decide which section to show ──────────────────────────── */

$section = in_array(
    $_GET['section'] ?? '',
    ['popular','top_rated','upcoming','now_playing']
)
? $_GET['section']
: 'popular';

$genre_id = intval($_GET['genre_id'] ?? 0);
$search   = trim($_GET['q'] ?? '');
$page     = max(1, intval($_GET['page'] ?? 1));

if (
    empty($_SESSION['tmdb_genres']) ||
    (time() - ($_SESSION['tmdb_genres_ts'] ?? 0)) > 3600
) {

    $gData = tmdb_get(
        '/genre/movie/list',
        ['language' => 'en-US']
    );

    $_SESSION['tmdb_genres'] =
        $gData['genres'] ?? [];

    $_SESSION['tmdb_genres_ts'] =
        time();
}

$genreMap =
    array_column(
        $_SESSION['tmdb_genres'] ?? [],
        'name',
        'id'
    );

$genreList =
    $_SESSION['tmdb_genres'] ?? [];

$apiError = false;
$movies = [];
$totalPages = 1;

if (!empty($search)) {

    $data = tmdb_get(
        '/search/movie',
        [
            'query' => $search,
            'page' => $page,
            'include_adult' => false
        ]
    );

} elseif ($genre_id > 0) {

    $data = tmdb_get(
        '/discover/movie',
        [
            'with_genres' => $genre_id,
            'sort_by' => 'popularity.desc',
            'page' => $page
        ]
    );

} else {

    switch ($section) {

        case 'top_rated':
            $endpoint = '/movie/top_rated';
            break;

        case 'upcoming':
            $endpoint = '/movie/upcoming';
            break;

        case 'now_playing':
            $endpoint = '/movie/now_playing';
            break;

        default:
            $endpoint = '/movie/popular';
    }

    $data = tmdb_get(
        $endpoint,
        [
            'language' => 'en-US',
            'page' => $page
        ]
    );
}

if ($data && isset($data['results'])) {

    $movies = $data['results'];

    $totalPages =
        min(
            $data['total_pages'] ?? 1,
            10
        );

} else {

    $apiError = 'error';
}

$sectionLabels = [
    'popular'     => '🔥 Popular Now',
    'top_rated'   => '⭐ Top Rated',
    'upcoming'    => '🗓 Upcoming',
    'now_playing' => '▶ Now Playing',
];

if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] =
        bin2hex(random_bytes(32));
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Discover — CineVerse</title>
  <link rel="stylesheet" href="style.css">
  <style>
    .discover-grid {
      display: grid;
      grid-template-columns: repeat(auto-fill, minmax(180px, 1fr));
      gap: 20px;
      padding: 32px 0 60px;
    }
    .pagination { display:flex; gap:8px; justify-content:center; padding:20px 0 60px; flex-wrap:wrap; }
    .page-btn {
      padding:8px 16px; border-radius:8px;
      background:var(--card2); border:1px solid var(--border2);
      color:var(--text2); text-decoration:none; font-size:14px;
      transition:var(--transition);
    }
    .page-btn:hover { border-color:var(--gold); color:var(--gold2); }
    .page-btn.current { background:var(--gold-dim); border-color:var(--gold); color:var(--gold2); font-weight:700; }
    .demo-banner {
      background: linear-gradient(90deg, rgba(201,168,76,0.1), rgba(229,52,58,0.1));
      border: 1px solid rgba(201,168,76,0.2);
      border-radius: var(--radius);
      padding: 20px 24px;
      margin: 24px 0;
      display: flex; align-items: flex-start; gap: 14px;
    }
    .demo-banner .icon { font-size: 24px; }
    .demo-banner h4 { color: var(--gold2); margin-bottom: 6px; }
    .demo-banner p { color: var(--text2); font-size: 14px; margin-bottom: 10px; }
    .demo-banner code {
      background: rgba(0,0,0,0.4); color: var(--teal);
      padding: 2px 8px; border-radius: 4px;
      font-family: 'DM Mono', monospace; font-size: 13px;
    }
    .tmdb-overview {
      font-size: 12px; color: var(--text3); line-height: 1.5;
      display: -webkit-box; -webkit-line-clamp: 3;
      -webkit-box-orient: vertical; overflow: hidden;
    }
    .original-title { font-size: 11px; color: var(--text3); font-style: italic; margin-top: 2px; }
    .lang-badge {
      display: inline-block; padding: 1px 6px;
      background: var(--teal-dim); color: var(--teal);
      border-radius: 4px; font-size: 10px; font-weight: 700;
      text-transform: uppercase; font-family:'DM Mono',monospace;
      margin-left: 4px;
    }
    .movie-card {
      text-decoration: none;
      color: inherit;
      transition: var(--transition);
    }
    .movie-card:hover {
      transform: translateY(-4px);
    }
  </style>
</head>
<body>
<div class="page-wrapper">

  <?php include 'navbar.php'; ?>

  <!-- Discover Hero -->
  <div class="discover-hero">
    <div class="hero-bg-pattern"></div>
    <div style="position:relative;z-index:1;">
      <div class="hero-eyebrow" style="margin-bottom:14px;"><span class="dot"></span> Live from TMDB</div>
      <h1 style="font-family:'Playfair Display',serif;font-size:clamp(28px,4vw,48px);font-weight:900;margin-bottom:10px;">
        Explore <em style="font-style:italic;color:var(--gold2);">Global</em> Cinema
      </h1>
      <p style="color:var(--text2);font-size:16px;margin-bottom:28px;max-width:500px;">
        Thousands of films, real-time from The Movie Database.
      </p>

      <!-- Search form -->
      <form method="GET" style="max-width:520px;">
        <div class="search-wrapper">
          <span class="icon">🔍</span>
          <input class="search-input" type="text" name="q"
                 placeholder="Search any film…"
                 value="<?= htmlspecialchars($search) ?>">
        </div>
      </form>
    </div>
  </div>

  <div class="container">

    <?php if ($apiError === 'demo'): ?>
    <div class="demo-banner">
      <div class="icon">🔑</div>
      <div>
        <h4>API Key Required</h4>
        <p>To load live films, replace <code>YOUR_TMDB_API_KEY_HERE</code> in <code>movies.php</code> with your free TMDB key.</p>
        <p>Get one free at <a href="https://www.themoviedb.org/settings/api" target="_blank" style="color:var(--gold2);">themoviedb.org/settings/api</a> — it takes about 60 seconds.</p>
        <p style="margin-top:8px;color:var(--text3);font-size:13px;">The demo grid below shows placeholder cards so you can see the layout.</p>
      </div>
    </div>
    <?php elseif ($apiError === 'error'): ?>
    <div class="alert error" style="margin-top:24px;">
      ⚠ Could not connect to TMDB. Check your API key and internet connection.
    </div>
    <?php endif; ?>

    <!-- Section & Genre filters -->
    <?php if (empty($search)): ?>
    <div style="padding:28px 0 0;display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:16px;">
      <div class="genre-filters" style="padding-bottom:0;">
        <?php foreach($sectionLabels as $key => $label): ?>
          <a href="movies.php?section=<?= $key ?>"
             class="genre-chip <?= $section===$key && !$genre_id ? 'active':'' ?>">
            <?= $label ?>
          </a>
        <?php endforeach; ?>
      </div>
    </div>

    <!-- Genre scrollable list -->
    <div class="genre-filters" style="padding-top:12px;overflow-x:auto;flex-wrap:nowrap;">
      <a href="movies.php?section=<?= $section ?>" class="genre-chip <?= !$genre_id ? 'active':'' ?>">All Genres</a>
      <?php foreach($genreList as $g): ?>
        <a href="movies.php?genre_id=<?= $g['id'] ?>"
           class="genre-chip <?= $genre_id===$g['id'] ? 'active':'' ?>"
           style="flex-shrink:0;">
          <?= htmlspecialchars($g['name']) ?>
        </a>
      <?php endforeach; ?>
    </div>
    <?php else: ?>
    <div style="padding:28px 0 0;">
      <p style="color:var(--text2);">Search results for: <strong style="color:var(--gold2);"><?= htmlspecialchars($search) ?></strong>
        &nbsp;<a href="movies.php" style="color:var(--text3);font-size:13px;">Clear ×</a></p>
    </div>
    <?php endif; ?>

    <!-- Heading -->
    <div class="section-header" style="margin-top:28px;">
      <h2 class="section-title">
        <?php if (!empty($search)):  echo 'Search Results'; 
              elseif ($genre_id > 0): echo htmlspecialchars($genreMap[$genre_id] ?? 'Films');
              else: echo $sectionLabels[$section]; endif; ?>
      </h2>
      <?php if (!empty($movies)): ?>
        <span style="font-size:13px;color:var(--text3);">Page <?= $page ?> of <?= $totalPages ?></span>
      <?php endif; ?>
    </div>

    <!-- Movie Grid -->
    <div class="discover-grid">
      <?php if ($apiError === 'demo'): ?>
        <!-- Demo placeholders -->
        <?php for($i=1;$i<=12;$i++): ?>
        <div class="movie-card" style="opacity:0.5;">
          <div class="poster-wrap">
            <img src="https://placehold.co/300x450/111520/333840?text=Film+<?= $i ?>" alt="placeholder" loading="lazy">
            <div class="rating-pill">⭐ —</div>
          </div>
          <div class="movie-info">
            <div class="movie-title">Sample Film <?= $i ?></div>
            <div class="movie-meta">Genre · Year</div>
          </div>
        </div>
        <?php endfor; ?>

      <?php elseif (!empty($movies)): ?>
        <?php foreach($movies as $m):
          $poster = !empty($m['poster_path'])
            ? TMDB_IMG . $m['poster_path']
            : 'https://placehold.co/300x450/111520/C9A84C?text=No+Poster';
          $title     = $m['title'] ?? 'Untitled';
          $year      = substr($m['release_date'] ?? '', 0, 4);
          $rating    = number_format((float)($m['vote_average'] ?? 0), 1);
          $genres    = array_map(fn($gid) => $genreMap[$gid] ?? '', $m['genre_ids'] ?? []);
          $genreStr  = implode(', ', array_filter(array_slice($genres, 0, 2)));
          $overview  = $m['overview'] ?? '';
          $origTitle = ($m['original_title'] ?? '') !== $title ? $m['original_title'] : '';
          $lang      = strtoupper($m['original_language'] ?? '');
          $movieId   = $m['id'] ?? 0;
        ?>
        <a href="tmdb-detail.php?id=<?= $movieId ?>" class="movie-card">
          <div class="poster-wrap">
            <img src="<?= htmlspecialchars($poster) ?>"
                 alt="<?= htmlspecialchars($title) ?>"
                 loading="lazy"
                 onerror="this.src='https://placehold.co/300x450/111520/C9A84C?text=No+Poster'">
            <div class="rating-pill">⭐ <?= $rating ?></div>
            <div class="poster-overlay">
              <p class="tmdb-overview"><?= htmlspecialchars($overview) ?></p>
            </div>
          </div>
          <div class="movie-info">
            <div class="movie-title"><?= htmlspecialchars($title) ?></div>
            <?php if ($origTitle): ?>
              <div class="original-title"><?= htmlspecialchars($origTitle) ?>
                <span class="lang-badge"><?= htmlspecialchars($lang) ?></span>
              </div>
            <?php endif; ?>
            <div class="movie-meta"><?= htmlspecialchars($genreStr ?: 'General') ?> · <?= $year ?: '—' ?></div>
          </div>
        </a>
        <?php endforeach; ?>

      <?php else: ?>
        <div class="no-results" style="display:flex;">
          <div class="big-icon">🎞</div>
          <p>No films found<?= !empty($search) ? ' for "'.htmlspecialchars($search).'"' : '' ?>.</p>
        </div>
      <?php endif; ?>
    </div>

    <!-- Pagination -->
    <?php if ($totalPages > 1 && !$apiError): ?>
    <div class="pagination">
      <?php if ($page > 1): ?>
        <a href="?<?= http_build_query(array_merge($_GET, ['page'=>$page-1])) ?>" class="page-btn">← Prev</a>
      <?php endif; ?>
      <?php for($p = max(1,$page-2); $p <= min($totalPages,$page+2); $p++): ?>
        <a href="?<?= http_build_query(array_merge($_GET, ['page'=>$p])) ?>"
           class="page-btn <?= $p===$page?'current':'' ?>"><?= $p ?></a>
      <?php endfor; ?>
      <?php if ($page < $totalPages): ?>
        <a href="?<?= http_build_query(array_merge($_GET, ['page'=>$page+1])) ?>" class="page-btn">Next →</a>
      <?php endif; ?>
    </div>
    <?php endif; ?>

  </div>

  <?php include 'footer.php'; ?>
</div>
</body>
</html>