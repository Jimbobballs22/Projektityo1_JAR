<?php
session_start();
require_once "Yhteys.php";

if (!isset($_SESSION['user_id'])) {
    header("Location: kirjautuminen.php");
    exit();
}

$virhe = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $salasana = $_POST['salasana'];

    // Haetaan salasana oikeasta User-taulusta ja oikealla sarakkeennimellä
    $stmt = $pdo->prepare(
        "SELECT User_salasanahash FROM User WHERE User_ID = ?"
    );
    $stmt->execute([$_SESSION['user_id']]);
    $kayttaja = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($kayttaja && password_verify($salasana, $kayttaja['User_salasanahash'])) {

        // Päivitetään tili inactive-tilaan (Tier_ID = 4) poistamisen sijaan
        $stmt = $pdo->prepare(
            "UPDATE User SET User_tiering = 4 WHERE User_ID = ?"
        );
        $stmt->execute([$_SESSION['user_id']]);

        // Kirjataan käyttäjä ulos
        $_SESSION = [];
        session_destroy();

        header("Location: kirjautuminen.php");
        exit();

    } else {
        $virhe = "Salasana on väärä. Tiliä ei poistettu.";
    }
}
?>

<!DOCTYPE html>
<html lang="fi">
<head>
    <meta charset="UTF-8">
    <title>Poista tili</title>
    <link rel="stylesheet" href="Sivut.css">
</head>

<?php include "header.php"; ?>

<body class="container py-5">

<h2 class="text-danger mb-3">Poista tili</h2>

<div class="alert alert-warning mb-3" style="important; font-weight: bold; color: red;">
    <strong>Varoitus!</strong>
    Tilin poistaminen poistaa tilisi käytöstä. 
    Et voi enää kirjautua sisään tälle tilille tämän jälkeen.
</div>

<?php if ($virhe): ?>
    <div class="alert alert-danger">
        <?= htmlspecialchars($virhe) ?>
    </div>
<?php endif; ?>

<form method="POST">

    <div class="mb-3">
        <label class="form-label">
            Vahvista tilin poistaminen salasanallasi
        </label>

        <input type="password" name="salasana"
               class="form-control" required>
    </div>

    <button type="submit" class="btn btn-danger"
            onclick="return confirm('Oletko aivan varma, että haluat poistaa tilisi käytöstä?');" 
            style="background-color: rgb(221, 16, 16); color: white; margin-left: 40px;">
        Poista tili
    </button>

    <a href="profiilisivu.php" class="btn btn-secondary mb-3" style=" color: black;">
        Peruuta
    </a>

</form>

<?php //include "footer.php"; ?>
</body>
</html>
