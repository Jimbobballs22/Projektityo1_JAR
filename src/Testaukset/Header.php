<link rel="stylesheet" href="header.css">
<?php
// Tarkistetaan, onko käyttäjä etusivulla
$onEtusivu = (basename($_SERVER['PHP_SELF']) === 'Etusivu.php');
?>

<header class="sivun-header">
  <nav class="navigaatio">
    <!-- Vasemman puolen linkit -->
    <ul class="nav-ryhma nav-vasen">
      <li><a href="Etusivu.php" class="nav-link">Etusivu</a></li>
      <li><a href="Palvelut.php" class="nav-link">Palvelut</a></li>
      <li class="PelitLinkki" style="position: relative;">
        <?php if ($onEtusivu): ?>
          <div style="position: absolute; bottom: calc(100% - 18px); left: 50%; transform: translateX(-50%); width: 20px; height: 18px; overflow: hidden; pointer-events: none; z-index: 1;">
            <img src="JTO Assets/Jari_front.png" alt="Jari" id="mini-jari" style="width: 20px !important; height: auto !important; max-width: 20px !important; position: absolute; top: 0; left: 0; transform: translateY(22px); transition: transform 0.6s ease-in-out;">
          </div>
        <?php endif; ?>
        <a href="Pelit.php" class="nav-link" style="position: relative; z-index: 2;">Pelit</a>
      </li>
    </ul>

    <!-- Keskellä oleva logo -->
    <a href="Etusivu.php" class="header-logo-linkki">
      <img src="pictures/JAR-logo.png" alt="JAR Trimmeri ja Pihapalvelut" class="header-kuva">
    </a>

    <!-- Oikean puolen linkit -->
    <ul class="nav-ryhma nav-oikea">
      <li><a href="Profiili.php" class="nav-link">Profiili</a></li>
      <li><a href="Rekisterointi.php" class="nav-link">Rekisteröinti</a></li>
      <li><a href="Kirjautuminen.php" class="nav-link">Kirjautuminen</a></li>
    </ul>
  </nav>

  <?php if ($onEtusivu): ?>
    <script>
      document.addEventListener("DOMContentLoaded", function() {
        const jari = document.getElementById("mini-jari");
        if (!jari) return;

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
      });
    </script>
  <?php endif; ?>
</header>
