<?php
// Asettaa Suomen aikavyöhykkeen
date_default_timezone_set('Europe/Helsinki');

// Hakee auki olevan pääsivun tiedostopolun
$nykyinen_sivu = $_SERVER['SCRIPT_FILENAME'];

if (file_exists($nykyinen_sivu)) {
    // Hakee tiedoston viimeisimmän muokkausajan
    $muokkausaika = filemtime($nykyinen_sivu);
    
    // Tulostaa päivämäärän muodossa pp.kk.vvvv
    echo '<p class="paivitysaika">Sivu päivitetty: ' . date("d.m.Y", $muokkausaika) . '</p>';
}
?>
