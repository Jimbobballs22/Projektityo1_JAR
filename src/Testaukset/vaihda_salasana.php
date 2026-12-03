<?php
session_start();
require_once "Yhteys.php";

if (!isset($_SESSION['user_id'])) {
    header("Location: kirjautuminen.php");
    exit();
}

$virhe = "";
$onnistui = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $vanha = $_POST['vanha_salasana'];
    $uusi = $_POST['uusi_salasana'];
    $vahvista = $_POST['vahvista_salasana'];

    // Korjattu taulu (User) ja sarakkeet (User_salasanahash, User_ID)
    $stmt = $pdo->prepare(
        "SELECT User_salasanahash FROM User WHERE User_ID = ?"
    );
    $stmt->execute([$_SESSION['user_id']]);

    $kayttaja = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$kayttaja || !password_verify($vanha, $kayttaja['User_salasanahash'])) {

        $virhe = "Vanha salasana on väärä.";

    } elseif ($uusi !== $vahvista) {

        $virhe = "Uudet salasanat eivät täsmää.";

    } elseif (strlen($uusi) < 8) {

        $virhe = "Salasanan täytyy olla vähintään 8 merkkiä pitkä.";

    } else {

        $hash = password_hash($uusi, PASSWORD_DEFAULT);

        // Korjattu taulu (User) ja sarakkeet päivitykseen
        $stmt = $pdo->prepare(
            "UPDATE User SET User_salasanahash = ? WHERE User_ID = ?"
        );

        $stmt->execute([$hash, $_SESSION['user_id']]);

        $onnistui = "Salasana vaihdettu onnistuneesti!";
    }
}
?>

<!DOCTYPE html>
<html lang="fi">
    <head>
        <meta charset="UTF-8">
        <title>Vaihda salasana</title>
        <link rel="stylesheet" href="Sivut.css">
    </head>

    <?php include "header.php"; ?>

    <body class="container ">

        

        <?php if ($virhe): ?>
            <div class="alert alert-danger">
                <?= htmlspecialchars($virhe) ?>
            </div>
        <?php endif; ?>
        
        <?php if ($onnistui): ?>
            <div class="alert alert-success">
                <?= htmlspecialchars($onnistui) ?>
            </div>
        <?php endif; ?>
        
        <form method="POST">
            <div class="mb-3">
                <h2>Vaihda salasana</h2>
            </div>
        
            <div class="mb-3">
                <label class="form-label">Vanha salasana</label>
                <input type="password" name="vanha_salasana" class="form-control" required>
            </div>
        
            <div class="mb-3">
                <label class="form-label">Uusi salasana</label>
                <input type="password" name="uusi_salasana" class="form-control" required>
            </div>
        
            <div class="mb-3">
                <label class="form-label">Vahvista uusi salasana</label>
                <input type="password" name="vahvista_salasana" class="form-control" required>
            </div>
        
            <button type="submit" class="btn btn-success mb-3" style="background-color: rgb(84, 255, 127); color: black;">
                Vaihda salasana
            </button>
        
        </form>
        <br>
        <a href="Profiili.php" class="btn btn-secondary mb-3" style="color: black;">
            Takaisin profiiliin
        </a>

        
    </body>
</html>
