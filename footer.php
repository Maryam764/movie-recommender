<?php
// footer.php — reusable footer partial
?>
<footer class="footer">
  <div class="footer-top">
    <div class="footer-brand">
      <a href="dashboard.php" class="logo">
        <span class="logo-icon">🎬</span>
        CineVerse
      </a>
      <p>Your cinematic universe — discover, track, and curate films from a global catalog powered by The Movie Database.</p>
      <div class="social-links">
        <a href="#" class="social-btn" title="Twitter">𝕏</a>
        <a href="#" class="social-btn" title="Instagram">◈</a>
        <a href="#" class="social-btn" title="Discord">⬡</a>
        <a href="#" class="social-btn" title="GitHub">⌥</a>
      </div>
    </div>

    <div class="footer-col">
      <h4>Navigate</h4>
      <ul>
        <li><a href="dashboard.php">⬡ Dashboard</a></li>
        <li><a href="movies.php">✦ Discover</a></li>
        <li><a href="contact.php">◈ Support</a></li>
        <li><a href="logout.php">↩ Logout</a></li>
      </ul>
    </div>

    <div class="footer-col">
      <h4>Genres</h4>
      <ul>
        <li><a href="movies.php?genre=Action">Action</a></li>
        <li><a href="movies.php?genre=Drama">Drama</a></li>
        <li><a href="movies.php?genre=Sci-Fi">Sci-Fi</a></li>
        <li><a href="movies.php?genre=Thriller">Thriller</a></li>
        <li><a href="movies.php?genre=Comedy">Comedy</a></li>
      </ul>
    </div>

    <div class="footer-col">
      <h4>Legal</h4>
      <ul>
        <li><a href="#">Privacy Policy</a></li>
        <li><a href="#">Terms of Use</a></li>
        <li><a href="#">Cookie Policy</a></li>
        <li><a href="#">DMCA</a></li>
      </ul>
    </div>
  </div>

  <div class="footer-bottom">
    <p>© <?= date('Y') ?> <a href="dashboard.php">CineVerse</a>. All rights reserved.</p>
    <div class="tmdb-badge">
      <span class="dot"></span>
      Powered by <a href="https://www.themoviedb.org" target="_blank" rel="noopener" style="color:var(--teal);text-decoration:none;margin-left:4px;">TMDB API</a>
    </div>
    <p style="font-size:12px;color:var(--text3);">This product uses TMDB but is not endorsed by TMDB.</p>
  </div>
</footer>