<?php
session_start();
require_once "Yhteys.php";

// TARKISTETAAN KIRJAUTUMINEN HETI ALUSSA
if (!isset($_SESSION["user_id"])) {
    // Jos kyseessä on AJAX-kutsu palvelusivulta, palautetaan JSON-tieto
    if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["ajax_toiminto"])) {
        header('Content-Type: application/json');
        http_response_code(401);
        echo json_encode(["status" => "EI_KIRJAUTUNUT"]);
        exit;
    }
    // Muuten ohjataan suoraan kirjautumissivulle
    header("Location: kirjautuminen.php");
    exit;
}

$viesti = "";
$virhe = "";

// 1. AJAX-TOIMINNOT PALVELUSIVULTA
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["ajax_toiminto"])) {
    header('Content-Type: application/json');
    $id = filter_input(INPUT_POST, "tuote_id", FILTER_VALIDATE_INT);
    $toiminto = $_POST["ajax_toiminto"];

    if ($id !== false && $id !== null) {
        $stmt = $pdo->prepare("SELECT Palvelu_ID FROM Palvelu WHERE Palvelu_ID = ?");
        $stmt->execute([$id]);

        if ($stmt->fetch()) {
            if ($toiminto === "lisaa") {
                $_SESSION["ostoskori"][$id] = 1;
            } elseif ($toiminto === "poista") {
                unset($_SESSION["ostoskori"][$id]);
            }

            echo json_encode([
                "status" => "OK",
                "maara" => count($_SESSION["ostoskori"] ?? [])
            ]);
            exit;
        }
    }

    http_response_code(400);
    echo json_encode(["status" => "VIRHE"]);
    exit;
}

// 2. POISTO OSTOSKORISIVULTA
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["poista_id"])) {
    $poista_id = filter_input(INPUT_POST, "poista_id", FILTER_VALIDATE_INT);
    if ($poista_id !== false && $poista_id !== null) {
        unset($_SESSION["ostoskori"][$poista_id]);
    }
    header("Location: Ostoskori.php");
    exit;
}

// 3. TILAUKSEN VAHVISTUS JA TALLENNUS
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["vahvista_tilaus"])) {
    $ostoskori = $_SESSION["ostoskori"] ?? [];
    $osoite = trim($_POST["tilaus_osoite"] ?? "");

    if (empty($ostoskori)) {
        $virhe = "Ostoskorisi on tyhjä.";
    } elseif ($osoite === "") {
        $virhe = "Kirjoita toimitusosoite ennen tilauksen vahvistamista.";
    } else {
        // Käytetään oikeaa kirjautuneen käyttäjän ID:tä
        $user_id = (int)$_SESSION["user_id"]; 
        $omatKuvaukset = $_POST["oma_desc"] ?? [];
        $osoite = mb_substr($osoite, 0, 255);

        try {
            $pdo->beginTransaction();

            $palveluCheck = $pdo->prepare("SELECT Palvelu_ID FROM Palvelu WHERE Palvelu_ID = ?");
            
            $sql = "INSERT INTO Tilaus (Tilaus_tilaaja, Tilaus_palvelu, Tilaus_aika, Tilaus_desc, Tilaus_osoite)
                    VALUES (?, ?, NOW(), ?, ?)";
            $stmt = $pdo->prepare($sql);

            foreach ($ostoskori as $id => $maara) {
                $id = (int)$id;

                $palveluCheck->execute([$id]);
                if (!$palveluCheck->fetch()) {
                    throw new Exception("Palvelua ei löydy.");
                }

                $kuvaus = trim($omatKuvaukset[$id] ?? "");
                if ($kuvaus === "") {
                    $kuvaus = "Ei lisätietoja";
                }
                $kuvaus = mb_substr($kuvaus, 0, 10000);

                $stmt->execute([$user_id, $id, $kuvaus, $osoite]);
            }

            $pdo->commit();
            unset($_SESSION["ostoskori"]);
            $viesti = "Tilaus onnistui! Tiedot ja osoite on tallennettu tietokantaan.";

        } catch (Exception $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $virhe = "Tilauksen tallentaminen epäonnistui.";
        }
    }
}

// Haetaan korissa olevien palveluiden tiedot sivun näyttämistä varten
$ostoskori = $_SESSION["ostoskori"] ?? [];
$korinTuotteet = [];

if (!empty($ostoskori)) {
    $idt = array_keys($ostoskori);
    $placeholders = implode(',', array_fill(0, count($idt), '?'));
    
    $stmt = $pdo->prepare("SELECT Palvelu_ID, Palvelu_nimi, Palvelu_desc FROM Palvelu WHERE Palvelu_ID IN ($placeholders)");
    $stmt->execute($idt);
    $korinTuotteet = $stmt->fetchAll(PDO::FETCH_ASSOC);
}
?>
<!DOCTYPE html>
<html lang="fi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="Sivut.css">
    <title>Ostoskori</title>
</head>
<body>

    <?php include 'Header.php'; ?>

    <main class="sivu-sisalto">
        <h1>OSTOSKORI</h1>

        <?php if ($viesti !== ""): ?>
            <div class="ilmoitus onnistui"><?= htmlspecialchars($viesti) ?></div>
        <?php endif; ?>

        <?php if ($virhe !== ""): ?>
            <div class="ilmoitus virhe"><?= htmlspecialchars($virhe) ?></div>
        <?php endif; ?>

        <?php if (empty($korinTuotteet)): ?>
            <div style="text-align: center;">
                <p>Ostoskori on tyhjä.</p>
                <a href="Palvelut.php">← Takaisin palveluihin</a>
            </div>
        <?php else: ?>

            <form action="Ostoskori.php" method="POST" id="tilausLomake">
                <?php foreach ($korinTuotteet as $tuote): ?>
                    <?php $id = (int)$tuote["Palvelu_ID"]; ?>
                    <div class="tuote">
                        <h3><?= htmlspecialchars($tuote["Palvelu_nimi"]) ?></h3>
                        <p><small><?= htmlspecialchars($tuote["Palvelu_desc"]) ?></small></p>
                        
                        <label for="desc_<?= $id ?>"><strong>Tarkenna toiveesi tälle palvelulle:</strong></label>
                        <textarea name="oma_desc[<?= $id ?>]" id="desc_<?= $id ?>" placeholder="Kirjoita tähän tarkemmat tiedot (esim. pihan koko, ajankohta)..."><?= htmlspecialchars($_POST["oma_desc"][$id] ?? "") ?></textarea>
                        
                        <button type="submit" form="poisto_<?= $id ?>" class="poista-btn">Poista korista</button>
                    </div>
                <?php endforeach; ?>

                <div class="osoite-laatikko">
                    <label for="tilaus_osoite"><strong>Toimitus- / palveluosoite: *</strong></label>
                    <input type="text" name="tilaus_osoite" id="tilaus_osoite" required placeholder="Katuosoite, postinumero ja toimipaikka" value="<?= htmlspecialchars($_POST["tilaus_osoite"] ?? "") ?>">
                </div>

                <a href="Palvelut.php">← Takaisin palveluihin</a><br>
                <a href="Tilaukset.php">← Tarkista tilauksesi</a><br>
                <button type="submit" name="vahvista_tilaus" value="1" class="order-btn">Vahvista tilaus</button>
            </form>

            <?php foreach ($korinTuotteet as $tuote): ?>
                <?php $id = (int)$tuote["Palvelu_ID"]; ?>
                <form id="poisto_<?= $id ?>" action="Ostoskori.php" method="POST" style="display:none;">
                    <input type="hidden" name="poista_id" value="<?= $id ?>">
                </form>
            <?php endforeach; ?>

        <?php endif; ?>
    </main>

</body>
</html>
