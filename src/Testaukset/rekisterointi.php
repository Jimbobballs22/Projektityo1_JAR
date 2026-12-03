<?php
session_start();

// Jos käyttäjä on jo kirjautunut sisään -> ohjataan suoraan etusivulle
if (isset($_SESSION["kirjautunut"]) && $_SESSION["kirjautunut"] === true) {
    header("Location: Etusivu.php");
    exit();
}

require "Yhteys.php";

// Luo muuttujan mahdollisille virheviesteille, jotka halutaan näyttää lomakkeella
$virheviesti = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $etunimi = trim($_POST["firstname"]);
    $sukunimi = trim($_POST["lastname"]);
    $sahkoposti = trim($_POST["sahkoposti"]);
    $salasana = $_POST["password"];
    
    // Kryptaa salasanan
    $salasana_hash = password_hash($salasana, PASSWORD_DEFAULT);
    
    // Tarkistaa, onko sähköposti jo olemassa tietokannassa
    $check_email = $pdo->prepare("SELECT User_email FROM User WHERE User_email = ?");
    $check_email->execute([$sahkoposti]);
    
    if ($check_email->fetch()) {
        $virheviesti = "Virhe: Sähköpostiosoite on jo rekisteröity!";
        $check_email = null;
    } else {
        $check_email = null;
        
        // Valmistaa SQL-lauseen tietojen lisäämiseksi tietokantaan User-tauluun
        $rektiedot = $pdo->prepare("INSERT INTO User (User_etunimi, User_sukunimi, User_email, User_salasanahash, User_luotu, User_tiering) VALUES (?, ?, ?, ?, NOW(), 1)");
        
        // Kertoo käyttäjälle onnistuiko
        if ($rektiedot->execute([$etunimi, $sukunimi, $sahkoposti, $salasana_hash])) {
            $rektiedot = null;
            $pdo = null;
            header("Location: kirjautuminen.php?viesti=rekisterointi_ok");
            exit();
        } else {
            $virheviesti = "Virhe: Jotain meni pieleen!";
            $rektiedot = null;
        }
    }
}

// Sulkee tietokantayhteyden
$pdo = null;
?>
<!DOCTYPE html>
<html lang="fi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rekisteröityminen</title>
    <link rel="stylesheet" href="Sivut.css">
</head>
<body>

    <?php include 'Header.php'; ?>

    <main class="sivu-sisalto">
        <div class="lomake-laatikko">
            <form action="rekisterointi.php" method="post" class="palvelu-kortti">
                <h2>Rekisteröidy</h2>
                
                <?php if (!empty($virheviesti)): ?>
                    <div class="ilmoitus virhe">
                        <?php echo htmlspecialchars($virheviesti); ?>
                    </div>
                <?php endif; ?>
                
                <div class="kentta-ryhma">
                    <label for="firstname">Etunimi:</label>
                    <input type="text" id="firstname" name="firstname" required>
                </div>
                
                <div class="kentta-ryhma">
                    <label for="lastname">Sukunimi:</label>
                    <input type="text" id="lastname" name="lastname" required>
                </div>
                
                <div class="kentta-ryhma">
                    <label for="sahkoposti">Sähköposti:</label>
                    <input type="email" id="sahkoposti" name="sahkoposti" required>
                </div>
                
                <div class="kentta-ryhma">
                    <label for="password">Salasana:</label>
                    <input type="password" id="password" name="password" required>
                </div>
                
                <button type="submit" id="registerBtn" class="btn lisaa-btn w-100">Rekisteröidy</button>
            </form>
            
            <p class="teksti-keskella">Onko sinulla jo tili? <a href="kirjautuminen.php">Kirjaudu tästä!</a></p>
        </div>
    </main>

</body>
</html>
