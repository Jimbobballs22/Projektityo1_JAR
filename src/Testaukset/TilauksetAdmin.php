<?php
session_start();
require_once "Yhteys.php";

// Tarkistaa, että käyttäjä on kirjautunut ja on Admin (User_tiering = 3)
$onAdmin = false;
if (isset($_SESSION['user_id'])) {
    $tarkistus = $pdo->prepare("SELECT User_tiering FROM User WHERE User_ID = ?");
    $tarkistus->execute([$_SESSION['user_id']]);
    $rooli = $tarkistus->fetch(PDO::FETCH_ASSOC);
    if ($rooli && (int)$rooli['User_tiering'] === 3) {
        $onAdmin = true;
    }
}

if (!$onAdmin) {
    header("Location: Etusivu.php");
    exit();
}

// Käsitelee POST-pyynnöt (hyväksyntä, hylkäys, poisto ja muokkaus)
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    
    // Tilauksen hyväksyminen
    if (isset($_POST["hyvaksy_id"])) {
        $tilaus_id = filter_input(INPUT_POST, "hyvaksy_id", FILTER_VALIDATE_INT);
        if ($tilaus_id) {
            $stmt = $pdo->prepare("UPDATE Tilaus SET Tilaus_tila = 'Hyväksytty' WHERE Tilaus_ID = ?");
            $stmt->execute([$tilaus_id]);
        }
    }
    
    // Tilauksen hylkääminen
    if (isset($_POST["hylkaa_id"])) {
        $tilaus_id = filter_input(INPUT_POST, "hylkaa_id", FILTER_VALIDATE_INT);
        if ($tilaus_id) {
            $stmt = $pdo->prepare("UPDATE Tilaus SET Tilaus_tila = 'Hylätty' WHERE Tilaus_ID = ?");
            $stmt->execute([$tilaus_id]);
        }
    }

    // Peruutetun tai hylätyn tilauksen poistaminen kokonaan
    if (isset($_POST["poista_id"])) {
        $tilaus_id = filter_input(INPUT_POST, "poista_id", FILTER_VALIDATE_INT);
        if ($tilaus_id) {
            $stmt = $pdo->prepare("DELETE FROM Tilaus WHERE Tilaus_ID = ? AND Tilaus_tila IN ('Peruutettu', 'Hylätty')");
            $stmt->execute([$tilaus_id]);
        }
    }

    // Tilauksen muokkaaminen
    if (isset($_POST["tallenna_muokkaus"])) {
        $tilaus_id = filter_input(INPUT_POST, "muokkaa_id", FILTER_VALIDATE_INT);
        $palvelu_id = filter_input(INPUT_POST, "palvelu_id", FILTER_VALIDATE_INT);
        $osoite = trim($_POST["osoite"] ?? "");
        $lisatiedot = trim($_POST["lisatiedot"] ?? "");
        $tila = $_POST["tila"] ?? "Vastaanotettu";

        if ($tilaus_id && $palvelu_id) {
            $stmt = $pdo->prepare("UPDATE Tilaus SET Tilaus_palvelu = ?, Tilaus_osoite = ?, Tilaus_desc = ?, Tilaus_tila = ? WHERE Tilaus_ID = ?");
            $stmt->execute([$palvelu_id, $osoite, $lisatiedot, $tila, $tilaus_id]);
        }
    }

    header("Location: TilauksetAdmin.php");
    exit;
}

// Tarkistaa, onko jokin tilaus muokkaustilassa (?muokkaa=ID)
$muokattava_id = filter_input(INPUT_GET, "muokkaa", FILTER_VALIDATE_INT);

// Hakee kaikki palvelut pudotusvalikkoa varten
$palvelutStmt = $pdo->query("SELECT Palvelu_ID, Palvelu_nimi FROM Palvelu ORDER BY Palvelu_nimi ASC");
$palvelut = $palvelutStmt->fetchAll(PDO::FETCH_ASSOC);

// Hakee kaikkien käyttäjien tilaukset, osoitteet ja käyttäjätiedot
$sql = "SELECT t.Tilaus_ID, t.Tilaus_tilaaja, t.Tilaus_palvelu, t.Tilaus_aika, t.Tilaus_desc, t.Tilaus_osoite, t.Tilaus_tila, 
               p.Palvelu_nimi, 
               u.User_etunimi, u.User_sukunimi, u.User_email
        FROM Tilaus t
        JOIN Palvelu p ON t.Tilaus_palvelu = p.Palvelu_ID
        JOIN User u ON t.Tilaus_tilaaja = u.User_ID
        ORDER BY t.Tilaus_aika DESC";

$stmt = $pdo->query($sql);
$kaikkiTilaukset = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="fi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin - Tilaukset</title>
    <link rel="stylesheet" href="Sivut.css">
</head>
<body>

    <?php include 'Header.php'; ?>

    <main class="sivu-sisalto">
        <h1>Admin – Kaikki tilaukset</h1>
        <p><a href="Etusivu.php">← Etusivulle</a>
        <a href="KayttajatAdmin.php">Siirry käyttäjien hallintaan →</a>
        </p>

        <?php if (empty($kaikkiTilaukset)): ?>
            <p class="teksti-keskella">Ei tilauksia järjestelmässä.</p>
        <?php else: ?>
            <div class="palvelut-grid">
                <?php foreach ($kaikkiTilaukset as $tilaus): ?>
                    <?php 
                        $id = (int)$tilaus["Tilaus_ID"];
                        $tila = $tilaus["Tilaus_tila"];
                        $onHyvaksytty = ($tila === "Hyväksytty");
                        $onHylatty = ($tila === "Hylätty");
                        $onPeruutettu = ($tila === "Peruutettu");
                        $onPassiivinen = ($onHylatty || $onPeruutettu);
                        $aika = date("d.m.Y H:i", strtotime($tilaus["Tilaus_aika"]));
                        $kokoNimi = $tilaus["User_etunimi"] . " " . $tilaus["User_sukunimi"];
                    ?>
                    <div class="palvelu-kortti <?= $onPassiivinen ? 'kortti-passiivinen' : '' ?>">
                        <?php if ($muokattava_id === $id): ?>
                            <div>
                                <h2>Muokkaa tilausta #<?= $id ?></h2>
                                <form action="TilauksetAdmin.php" method="POST">
                                    <input type="hidden" name="muokkaa_id" value="<?= $id ?>">
                                    
                                    <div class="kentta-ryhma">
                                        <label>Palvelu:</label>
                                        <select name="palvelu_id">
                                            <?php foreach ($palvelut as $palvelu): ?>
                                                <option value="<?= (int)$palvelu["Palvelu_ID"] ?>" <?= ($palvelu["Palvelu_ID"] == $tilaus["Tilaus_palvelu"]) ? "selected" : "" ?>>
                                                    <?= htmlspecialchars($palvelu["Palvelu_nimi"]) ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>

                                    <div class="kentta-ryhma">
                                        <label>Osoite:</label>
                                        <input type="text" name="osoite" value="<?= htmlspecialchars($tilaus["Tilaus_osoite"]) ?>" required>
                                    </div>

                                    <div class="kentta-ryhma">
                                        <label>Lisätiedot:</label>
                                        <textarea name="lisatiedot" rows="3"><?= htmlspecialchars($tilaus["Tilaus_desc"]) ?></textarea>
                                    </div>

                                    <div class="kentta-ryhma">
                                        <label>Tila:</label>
                                        <select name="tila">
                                            <option value="Vastaanotettu" <?= ($tila === "Vastaanotettu") ? "selected" : "" ?>>Vastaanotettu</option>
                                            <option value="Hyväksytty" <?= ($tila === "Hyväksytty") ? "selected" : "" ?>>Hyväksytty</option>
                                            <option value="Hylätty" <?= ($tila === "Hylätty") ? "selected" : "" ?>>Hylätty</option>
                                            <option value="Peruutettu" <?= ($tila === "Peruutettu") ? "selected" : "" ?>>Peruutettu</option>
                                        </select>
                                    </div>

                                    <div class="toiminnot">
                                        <button type="submit" name="tallenna_muokkaus" class="btn lisaa-btn">Tallenna muutokset</button>
                                        <a href="TilauksetAdmin.php" class="btn btn-poista">Peruuta</a>
                                    </div>
                                </form>
                            </div>

                        <?php else: ?>
                            <div>
                                <h2><?= htmlspecialchars($tilaus["Palvelu_nimi"]) ?> (Tilaus #<?= $id ?>)</h2>
                                <p><small>Tilattu: <?= $aika ?></small></p>
                                <p><strong>Tilaajan User_ID:</strong> <?= (int)$tilaus["Tilaus_tilaaja"] ?></p>
                                <p><strong>Tilaaja:</strong> <?= htmlspecialchars($kokoNimi) ?></p>
                                <p><strong>Sähköposti:</strong> <?= htmlspecialchars($tilaus["User_email"]) ?></p>
                                <p><strong>Osoite:</strong> <?= htmlspecialchars($tilaus["Tilaus_osoite"]) ?></p>
                                <p><strong>Lisätiedot:</strong> <?= htmlspecialchars($tilaus["Tilaus_desc"]) ?></p>
                                
                                <?php if ($onHyvaksytty): ?>
                                    <span class="tila-badge hyvaksytty">✓ Hyväksytty</span>
                                <?php elseif ($onHylatty): ?>
                                    <span class="tila-badge hylatty">✕ Hylätty</span>
                                <?php elseif ($onPeruutettu): ?>
                                    <span class="tila-badge peruutettu">⊘ Peruutettu (Asiakkaan toimesta)</span>
                                <?php else: ?>
                                    <span class="tila-badge vastaanotettu">● Vastaanotettu</span>
                                <?php endif; ?>
                            </div>

                            <div class="toiminnot">
                                <?php if (!$onHyvaksytty && !$onPassiivinen): ?>
                                    <form action="TilauksetAdmin.php" method="POST">
                                        <input type="hidden" name="hyvaksy_id" value="<?= $id ?>">
                                        <button type="submit" class="btn lisaa-btn">Hyväksy</button>
                                    </form>
                                <?php endif; ?>

                                <?php if (!$onPassiivinen): ?>
                                    <form action="TilauksetAdmin.php" method="POST" onsubmit="return confirm('Haluatko varmasti hylätä tilauksen #<?= $id ?>?');">
                                        <input type="hidden" name="hylkaa_id" value="<?= $id ?>">
                                        <button type="submit" class="btn btn-peruuta">Hylkää tilaus</button>
                                    </form>
                                <?php endif; ?>

                                <?php if ($onPassiivinen): ?>
                                    <form action="TilauksetAdmin.php" method="POST" onsubmit="return confirm('Haluatko varmasti poistaa tilauksen #<?= $id ?> pysyvästi?');">
                                        <input type="hidden" name="poista_id" value="<?= $id ?>">
                                        <button type="submit" class="btn btn-poista">Poista tilaus</button>
                                    </form>
                                <?php endif; ?>

                                <a href="TilauksetAdmin.php?muokkaa=<?= $id ?>" class="btn btn-muokkaa">Muokkaa</a>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </main>

</body>
</html>

