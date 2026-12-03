<link rel="stylesheet" href="header.css">
<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$onKirjautunut = (isset($_SESSION["kirjautunut"]) && $_SESSION["kirjautunut"] === true);
$eiPelitSivulla = (basename($_SERVER['PHP_SELF']) !== 'Pelit.php');
$onEtusivu = (basename($_SERVER['PHP_SELF']) === 'Etusivu.php');

// Tarkistaaonko käyttäjä Admin (User_tiering = 3)
$onAdmin = false;
if (isset($_SESSION['user_id'])) {
    require_once "Yhteys.php";
    $stmt = $pdo->prepare("SELECT User_tiering FROM User WHERE User_ID = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $userRow = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($userRow && (int)$userRow['User_tiering'] === 3) {
        $onAdmin = true;
    }
}
?>

<header class="sivun-header">
  <nav class="navigaatio">
    <!-- Vasemman puolen linkit -->
    <ul class="nav-ryhma nav-vasen">
      <li><a href="Etusivu.php" class="nav-link">Etusivu</a></li>
      <li><a href="Palvelut.php" class="nav-link">Palvelut</a></li>
      <li class="PelitLinkki" style="position: relative;">
        <?php if ($eiPelitSivulla): ?>
          <div style="position: absolute; bottom: calc(100% - 18px); left: 50%; transform: translateX(-50%); width: 20px; height: 18px; overflow: hidden; pointer-events: none; z-index: 1;">
            <img src="JTO Assets/Jari_front.png" alt="Jari" id="mini-jari" style="width: 20px !important; height: auto !important; max-width: 20px !important; position: absolute; top: 0; left: 0; transform: translateY(22px); transition: transform 0.6s ease-in-out;">
          </div>
        <?php endif; ?>
        <a href="Pelit.php" class="nav-link" style="position: relative; z-index: 2;">Pelit</a>
      </li>
    </ul>

    <!-- Keskellä oleva logo ja sen alla oleva Admin-linkki -->
    <div style="display: flex; flex-direction: column; align-items: center;">
      <a href="Etusivu.php" class="header-logo-linkki" id="logo-linkki">
        <img src="pictures/JAR-logo.png" alt="JAR Trimmeri ja Pihapalvelut" class="header-kuva">
      </a>
      <?php if ($onAdmin): ?>
        <a href="TilauksetAdmin.php" class="nav-link" style="margin-top: 4px; font-weight: bold; color: #d32f2f;">Admin-paneeli</a>
      <?php endif; ?>
    </div>

    <!-- Oikean puolen linkit -->
    <ul class="nav-ryhma nav-oikea">
      <li><a href="Profiili.php" class="nav-link">Profiili</a></li>
      <li><a href="Rekisterointi.php" class="nav-link <?php echo $onKirjautunut ? 'jo-kirjautunut' : ''; ?>">Rekisteröinti</a></li>
      <li><a href="Kirjautuminen.php" class="nav-link <?php echo $onKirjautunut ? 'jo-kirjautunut' : ''; ?>">Kirjautuminen</a></li>
    </ul>
  </nav>

  <audio id="leikkuri-aani" src="Ruohonleikkuri.mp3" preload="auto"></audio>

  <script>
    document.addEventListener("DOMContentLoaded", function() {
      const estetytLinkit = document.querySelectorAll(".jo-kirjautunut");
      estetytLinkit.forEach(function(linkki) {
        linkki.addEventListener("click", function(e) {
          e.preventDefault();
          alert("Olet jo kirjautunut sisään! Kirjaudu ensin ulos profiili sivulta, jos haluat jatkaa.");
        });
      });

      const logoLinkki = document.getElementById("logo-linkki");
      const aani = document.getElementById("leikkuri-aani");

      if (logoLinkki && aani) {
        logoLinkki.addEventListener("click", function(e) {
          e.preventDefault();
          if (aani.paused || aani.ended) {
            aani.currentTime = 0;
            aani.play();
          }
        });
      }

      <?php if ($eiPelitSivulla): ?>
        const jari = document.getElementById("mini-jari");
        if (jari) {
          function ajastaKurkistus() {
            const odotusAika = Math.floor(Math.random() * 8000) + 2000;
            setTimeout(() => {
              jari.style.transform = "translateY(1px)";
              const kurkistusKesto = Math.floor(Math.random() * 1500) + 1000;
              setTimeout(() => {
                jari.style.transform = "translateY(22px)";
                ajastaKurkistus();
              }, kurkistusKesto);
            }, odotusAika);
          }
          ajastaKurkistus();
        }
      <?php endif; ?>
    });
  </script>
</header>
