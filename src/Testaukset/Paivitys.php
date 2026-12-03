<?php
// Asetetaan Suomen aikavyöhyke
date_default_timezone_set('Europe/Helsinki');

// Haetaan parhaillaan auki olevan pääsivun tiedostopolku
$nykyinen_sivu = $_SERVER['SCRIPT_FILENAME'];

if (file_exists($nykyinen_sivu)) {
    // Haetaan tiedoston viimeisin muokkausaika
    $muokkausaika = filemtime($nykyinen_sivu);
    
    // Tulostetaan päivämäärä muodossa pp.kk.vvvv
    echo '<p class="paivitysaika">Sivu päivitetty: ' . date("d.m.Y", $muokkausaika) . '</p>';
}
?>
