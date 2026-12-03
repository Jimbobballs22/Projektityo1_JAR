<?php
session_start();

// Tarkistaa, että käyttäjä on kirjautunut sisään
if (!isset($_SESSION['user_id'])) {
    header("Location: kirjautuminen.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="fi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profiili</title>

    <link rel="stylesheet" href="Sivut.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
</head>

<body class="profile-body">

      <?php include 'Header.php'; ?>

<section class="container text-center">
    <div class="row g-3 justify-content-center mx-auto">

        <div class="col-md-12">
            <h1 class="display-1" style="font-size: 10rem;">
                <i class="bi bi-person"></i>
            </h1>
        </div>

        <div>
            <h2>Terve <?php echo htmlspecialchars($_SESSION['user_etunimi'] ?? 'käyttäjä'); ?>!</h2>
        </div>

        <div class="col-md-12">
            <a href="tilaukset.php" class="btn btn-info">
                Tilauksien hallinta
            </a>
        </div>

        <div class="col-md-12">
            <a href="vaihda_salasana.php" class="btn btn-primary">
                Vaihda salasana
            </a>
        </div>

        <div class="col-md-12">
            <form action="kirjaudu_ulos.php" method="POST"
                  onsubmit="return confirm('Haluatko varmasti kirjautua ulos?');">
                <button type="submit" class="btn btn-primary">
                    Kirjaudu ulos
                </button>
            </form>
        </div>

        <div class="col-md-12">
            <a href="poista_tili.php" class="btn btn-danger">
                Poista tili
            </a>
        </div>

                <?php if (!empty($onAdmin)): ?>
            <div class="col-md-12">
                <a href="TilauksetAdmin.php" class="btn btn-warning fw-bold">
                    Admin-paneeli
                </a>
            </div>
        <?php endif; ?>

    </div>
</section>

</body>
</html>
