<?php
session_start();
require_once "Yhteys.php";

// Käsitellään POST-pyynnöt (hyväksyntä, hylkäys, poisto ja muokkaus)
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    
    // 1. Tilauksen hyväksyminen
    if (isset($_POST["hyvaksy_id"])) {
        $tilaus_id = filter_input(INPUT_POST, "hyvaksy_id", FILTER_VALIDATE_INT);
        if ($tilaus_id) {
            $stmt = $pdo->prepare("UPDATE Tilaus SET Tilaus_tila = 'Hyväksytty' WHERE Tilaus_ID = ?");
            $stmt->execute([$tilaus_id]);
        }
    }
    
    // 2. Tilauksen hylkääminen
    if (isset($_POST["hylkaa_id"])) {
        $tilaus_id = filter_input(INPUT_POST, "hylkaa_id", FILTER_VALIDATE_INT);
        if ($tilaus_id) {
            $stmt = $pdo->prepare("UPDATE Tilaus SET Tilaus_tila = 'Hylätty' WHERE Tilaus_ID = ?");
            $stmt->execute([$tilaus_id]);
        }
    }

    // 3. Peruutetun tai hylätyn tilauksen poistaminen kokonaan
    if (isset($_POST["poista_id"])) {
        $tilaus_id = filter_input(INPUT_POST, "poista_id", FILTER_VALIDATE_INT);
        if ($tilaus_id) {
            $stmt = $pdo->prepare("DELETE FROM Tilaus WHERE Tilaus_ID = ? AND Tilaus_tila IN ('Peruutettu', 'Hylätty')");
            $stmt->execute([$tilaus_id]);
        }
    }

    // 4. Tilauksen muokkaaminen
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

// Tarkistetaan, onko jokin tilaus muokkaustilassa (?muokkaa=ID)
$muokattava_id = filter_input(INPUT_GET, "muokkaa", FILTER_VALIDATE_INT);

// Haetaan kaikki palvelut pudotusvalikkoa varten
$palvelutStmt = $pdo->query("SELECT Palvelu_ID, Palvelu_nimi FROM Palvelu ORDER BY Palvelu_nimi ASC");
$palvelut = $palvelutStmt->fetchAll(PDO::FETCH_ASSOC);

// Haetaan kaikkien käyttäjien tilaukset, osoitteet ja käyttäjätiedot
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
    <title>Admin - Tilaukset</title>
    <style>
        body { font-family: Arial, sans-serif; padding: 30px; }
        .palvelu-kortti { border: 1px solid #ccc; padding: 20px; border-radius: 10px; margin-bottom: 15px; max-width: 480px; }
        .kortti-passiivinen { background-color: #f5f5f5; opacity: 0.85; border-color: #bbb; }
        .btn { display: inline-block; padding: 9px 14px; border: none; border-radius: 6px; cursor: pointer; font-size: 14px; color: white; text-decoration: none; margin-right: 5px; margin-top: 5px; }
        .btn-hyvaksy { background-color: #4CAF50; }
        .btn-hyvaksy:hover { background-color: #45a049; }
        .btn-muokkaa { background-color: #2196F3; }
        .btn-muokkaa:hover { background-color: #0b7dda; }
        .btn-hylkaa { background-color: #f44336; }
        .btn-hylkaa:hover { background-color: #da190b; }
        .btn-poista { background-color: #424242; }
        .btn-poista:hover { background-color: #212121; }
        .btn-peruuta { background-color: #777; }
        .hyvaksytty-teksti { color: #4CAF50; font-weight: bold; }
        .hylatty-teksti { color: #d32f2f; font-weight: bold; }
        .peruutettu-teksti { color: #666; font-weight: bold; }
        .toiminnot { margin-top: 15px; display: flex; flex-wrap: wrap; align-items: center; gap: 5px; }
        .form-ryhma { margin-bottom: 12px; }
        .form-ryhma label { display: block; font-weight: bold; margin-bottom: 4px; }
        .form-ryhma input, .form-ryhma select, .form-ryhma textarea { width: 100%; padding: 8px; box-sizing: border-box; border: 1px solid #ccc; border-radius: 5px; font-family: inherit; }
    </style>
</head>
<body>

    <h1>Admin – Kaikki tilaukset</h1>
    <p><a href="Palvelut.php">← Etusivulle / Palveluihin</a></p>

    <?php if (empty($kaikkiTilaukset)): ?>
        <p>Ei tilauksia järjestelmässä.</p>
    <?php else: ?>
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
                    <h2>Muokkaa tilausta #<?= $id ?></h2>
                    <form action="TilauksetAdmin.php" method="POST">
                        <input type="hidden" name="muokkaa_id" value="<?= $id ?>">
                        
                        <div class="form-ryhma">
                            <label>Palvelu:</label>
                            <select name="palvelu_id">
                                <?php foreach ($palvelut as $palvelu): ?>
                                    <option value="<?= (int)$palvelu["Palvelu_ID"] ?>" <?= ($palvelu["Palvelu_ID"] == $tilaus["Tilaus_palvelu"]) ? "selected" : "" ?>>
                                        <?= htmlspecialchars($palvelu["Palvelu_nimi"]) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="form-ryhma">
                            <label>Osoite:</label>
                            <input type="text" name="osoite" value="<?= htmlspecialchars($tilaus["Tilaus_osoite"]) ?>" required>
                        </div>

                        <div class="form-ryhma">
                            <label>Lisätiedot:</label>
                            <textarea name="lisatiedot" rows="3"><?= htmlspecialchars($tilaus["Tilaus_desc"]) ?></textarea>
                        </div>

                        <div class="form-ryhma">
                            <label>Tila:</label>
                            <select name="tila">
                                <option value="Vastaanotettu" <?= ($tila === "Vastaanotettu") ? "selected" : "" ?>>Vastaanotettu</option>
                                <option value="Hyväksytty" <?= ($tila === "Hyväksytty") ? "selected" : "" ?>>Hyväksytty</option>
                                <option value="Hylätty" <?= ($tila === "Hylätty") ? "selected" : "" ?>>Hylätty</option>
                                <option value="Peruutettu" <?= ($tila === "Peruutettu") ? "selected" : "" ?>>Peruutettu</option>
                            </select>
                        </div>

                        <button type="submit" name="tallenna_muokkaus" class="btn btn-hyvaksy">Tallenna muutokset</button>
                        <a href="TilauksetAdmin.php" class="btn btn-peruuta">Peruuta</a>
                    </form>

                <?php else: ?>
                    <h2><?= htmlspecialchars($tilaus["Palvelu_nimi"]) ?> (Tilaus #<?= $id ?>)</h2>
                    <p><small>Tilattu: <?= $aika ?></small></p>
                    <p><strong>Tilaajan User_ID:</strong> <?= (int)$tilaus["Tilaus_tilaaja"] ?></p>
                    <p><strong>Tilaaja:</strong> <?= htmlspecialchars($kokoNimi) ?></p>
                    <p><strong>Sähköposti:</strong> <?= htmlspecialchars($tilaus["User_email"]) ?></p>
                    <p><strong>Osoite:</strong> <?= htmlspecialchars($tilaus["Tilaus_osoite"]) ?></p>
                    <p><strong>Lisätiedot:</strong> <?= htmlspecialchars($tilaus["Tilaus_desc"]) ?></p>
                    
                    <?php if ($onHyvaksytty): ?>
                        <p class="hyvaksytty-teksti">✓ Hyväksytty</p>
                    <?php elseif ($onHylatty): ?>
                        <p class="hylatty-teksti">✕ Hylätty</p>
                    <?php elseif ($onPeruutettu): ?>
                        <p class="peruutettu-teksti">⊘ Peruutettu (Asiakkaan toimesta)</p>
                    <?php endif; ?>

                    <div class="toiminnot">
                        <?php if (!$onHyvaksytty && !$onPassiivinen): ?>
                            <form action="TilauksetAdmin.php" method="POST" style="margin:0;">
                                <input type="hidden" name="hyvaksy_id" value="<?= $id ?>">
                                <button type="submit" class="btn btn-hyvaksy">Hyväksy</button>
                            </form>
                        <?php endif; ?>

                        <a href="TilauksetAdmin.php?muokkaa=<?= $id ?>" class="btn btn-muokkaa">Muokkaa</a>

                        <?php if (!$onPassiivinen): ?>
                            <form action="TilauksetAdmin.php" method="POST" style="margin:0;" onsubmit="return confirm('Haluatko varmasti hylätä tilauksen #<?= $id ?>?');">
                                <input type="hidden" name="hylkaa_id" value="<?= $id ?>">
                                <button type="submit" class="btn btn-hylkaa">Hylkää tilaus</button>
                            </form>
                        <?php endif; ?>

                        <?php if ($onPassiivinen): ?>
                            <form action="TilauksetAdmin.php" method="POST" style="margin:0;" onsubmit="return confirm('Haluatko varmasti poistaa tilauksen #<?= $id ?> pysyvästi?');">
                                <input type="hidden" name="poista_id" value="<?= $id ?>">
                                <button type="submit" class="btn btn-poista">Poista tilaus</button>
                            </form>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>

</body>
</html>