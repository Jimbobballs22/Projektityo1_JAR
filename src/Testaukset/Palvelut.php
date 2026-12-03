<?php
session_start();
require_once "Yhteys.php";

// Hakee palvelut tietokannasta
$stmt = $pdo->query("SELECT Palvelu_ID, Palvelu_nimi, Palvelu_desc FROM Palvelu");
$palvelut = $stmt->fetchAll(PDO::FETCH_ASSOC);

$ostoskori = $_SESSION["ostoskori"] ?? [];
?>
<!DOCTYPE html>
<html lang="fi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Palvelut</title>
    <link rel="stylesheet" href="Sivut.css">
    <style>
        .kori-ylapalkki {
            display: flex;
            justify-content: flex-end;
            margin-bottom: 20px;
        }

        .cart-button {
            background: none;
            border: none;
            cursor: pointer;
            position: relative;
            padding: 6px;
            transition: transform 0.15s ease;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            text-decoration: none;
            color: #000;
            font-weight: bold;
            font-size: 1.1rem;
        }

        .cart-button:hover {
            transform: scale(1.08);
        }

        .cart-icon {
            width: 44px;
            height: 44px;
            stroke: #000;
            fill: none;
            stroke-width: 2;
            stroke-linecap: round;
            stroke-linejoin: round;
        }
    </style>
</head>
<body>

    <?php include 'Header.php'; ?>

    <main class="sivu-sisalto">
        <div class="kori-ylapalkki">
            <a href="Ostoskori.php" class="cart-button" aria-label="Ostoskori">
                <svg class="cart-icon" viewBox="0 0 24 24">
                    <circle cx="9" cy="20" r="1.5"></circle>
                    <circle cx="18" cy="20" r="1.5"></circle>
                    <path d="M2 3h3l2.4 11.2a2 2 0 0 0 2 1.6h8.8a2 2 0 0 0 1.9-1.4L22 7H6"></path>
                    <line x1="9" y1="11" x2="20.5" y2="11"></line>
                    <line x1="11" y1="7" x2="11" y2="15"></line>
                    <line x1="16" y1="7" x2="16" y2="15"></line>
                </svg>
                (<span id="kori-maara"><?= count($ostoskori) ?></span>)
            </a>
        </div>

        <h1>Palvelut</h1>

        <div class="palvelut-grid">
            <?php foreach ($palvelut as $palvelu): ?>
                <?php 
                    $id = (int)$palvelu["Palvelu_ID"];
                    $onKorissa = isset($ostoskori[$id]);
                ?>
                <div class="palvelu-kortti">
                    <h2><?= htmlspecialchars($palvelu["Palvelu_nimi"]) ?></h2>
                    <p><?= htmlspecialchars($palvelu["Palvelu_desc"]) ?></p>
                    
                    <button type="button" 
                            class="btn <?= $onKorissa ? 'poista-btn' : 'lisaa-btn' ?>" 
                            onclick="paivitaKori(<?= $id ?>, this)">
                        <?= $onKorissa ? 'Poista ostoskorista' : 'Lisää ostoskoriin' ?>
                    </button>
                </div>
            <?php endforeach; ?>
        </div>
    </main>

    <script>
    function paivitaKori(tuoteId, nappi) {
        const toiminto = nappi.classList.contains('poista-btn') ? 'poista' : 'lisaa';

        const formData = new FormData();
        formData.append('tuote_id', tuoteId);
        formData.append('ajax_toiminto', toiminto);

        fetch('Ostoskori.php', {
            method: 'POST',
            body: formData
        })
        .then(response => {
            if (response.status === 401) {
                // Ohjataan kirjautumissivulle, jos käyttäjä ei ole kirjautunut
                window.location.href = 'kirjautuminen.php';
                throw new Error('Ei kirjautunut');
            }
            return response.json();
        })
        .then(data => {
            if (data.status === 'OK') {
                if (toiminto === 'lisaa') {
                    nappi.textContent = 'Poista ostoskorista';
                    nappi.classList.remove('lisaa-btn');
                    nappi.classList.add('poista-btn');
                } else {
                    nappi.textContent = 'Lisää ostoskoriin';
                    nappi.classList.remove('poista-btn');
                    nappi.classList.add('lisaa-btn');
                }
                document.getElementById('kori-maara').textContent = data.maara;
            }
        })
        .catch(error => console.log(error));
    }
    </script>

</body>
</html>
