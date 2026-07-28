<?php
// navbar.php — reusable navigation bar
// Include after session_start() in each page
// Expects: $_SESSION['user_id'], $_SESSION['username'], $_SESSION['role']
$currentPage = basename($_SERVER['PHP_SELF']);
?>
<nav class="navbar" id="mainNav">
  <a href="dashboard.php" class="navbar-logo">
    <span class="logo-icon">🎬</span>
    CineVerse
  </a>

  <div class="nav-links" id="navLinks">
    <a href="dashboard.php" class="<?= $currentPage==='dashboard.php'?'active':'' ?>">Dashboard</a>
    <a href="movies.php"    class="<?= $currentPage==='movies.php'   ?'active':'' ?>">✦ Discover</a>
    <a href="contact.php"   class="<?= $currentPage==='contact.php'  ?'active':'' ?>">Support</a>
  </div>

  <div class="nav-right">
    <div class="user-chip">
      <div class="avatar"><?= strtoupper(substr(htmlspecialchars($_SESSION['username']),0,1)) ?></div>
      <span><?= htmlspecialchars($_SESSION['username']) ?></span>
      <span class="role-badge <?= $_SESSION['role']==='admin'?'admin':'' ?>"><?= $_SESSION['role'] ?></span>
    </div>
    <a href="logout.php" class="btn btn-logout btn-sm">Logout</a>
  </div>

  <button class="hamburger" id="hamburger" aria-label="Toggle menu" onclick="toggleNav()">
    <span></span><span></span><span></span>
  </button>
</nav>

<script>
function toggleNav(){
  document.getElementById('navLinks').classList.toggle('open');
  document.getElementById('hamburger').classList.toggle('open');
}
window.addEventListener('scroll', () => {
  document.getElementById('mainNav').classList.toggle('scrolled', window.scrollY > 20);
});
</script>