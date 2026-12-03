<?php
session_start();
require_once "Yhteys.php";

// Hakee palvelut tietokannasta (voit lisätä loppuun LIMIT 6, jos haluat näyttää etusivulla enintään 6 palvelua)
$stmt = $pdo->query("SELECT Palvelu_ID, Palvelu_nimi, Palvelu_desc FROM Palvelu");
$palvelut = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="fi">
  <head>
      <meta charset="utf-8">
      <meta name="viewport" content="width=device-width, initial-scale=1">
      <link rel="stylesheet" href="website.scss">
      
      <link href="https://jsdelivr.net" rel="stylesheet">
      <script src="https://jsdelivr.net"></script>
  </head>
  <body>
      <?php include 'Header.php'; ?>
    <div class="container-fluid" style="position: relative;">
      <img src="pictures/lawnmower-JAR.png" alt="Cinque Terre" class="img-thumbnail" style="width: 100%; height: auto;">
      <div class="left-centered">
        <p></p>
      </div>
    </div>
    
    <section class="container-fluid px-0 mt-5 mb-5" id="section">
      <div class="row g-4 align-items-center mx-0">
        <div class="col-md-4"></div>
        <div class="col-md-4">
          <div>
            <p class="fs-3 fw-bold text-center">
              <i class="fa-solid fa-lightbulb"></i>
              Yrityksemme
            </p>
            <div class="hr-line mt-4 mb-4"></div>
            <p class="fw-light text-center">
              Pyrimme luomaan teille mukavat oltavat pihallenne ja päähänne leikkurin muodossa. Kaikki trimmauspalvelut ruohosta hiuksiin löytyvät meiltä.
            </p>
          </div>
        </div>
        <div class="col-md-1"></div>
      </div>
    </section>

    <section class="container-fluid px-0 mt-5 mb-5 text-center" id="services">
      <p class="fs-3 fw-bold text-center">
        <i class="fa-solid fa-gear"></i>
        Tarjoamamme palvelut
      </p>
      <div class="row row-cols-1 row-cols-md-3 g-3 mx-0 px-3 justify-content-center">
        <?php foreach ($palvelut as $palvelu): ?>
          <div class="col">
            <div class="card h-100 w-75 mx-auto">
              <div class="card-body">
                <h5 class="card-title"><?= htmlspecialchars($palvelu["Palvelu_nimi"]) ?></h5>
                <p class="card-text"><?= htmlspecialchars($palvelu["Palvelu_desc"]) ?></p>
              </div>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
      <p class="text-center mt-4">Tahdotko tilata palveluitamme?</p>
      <div class="d-flex justify-content-center">
        <a href="Palvelut.php" class="btn btn-success">Siirry tilamaan</a>
      </div>
    </section>

    <section id="news">
      <p class="fs-3 fw-bold text-center">
        <i class="fa-solid fa-timeline"></i>
        Ajankohtaista
      </p>
      <div class="hr-line mt-4 mb-4"></div>
      <div class="tl-container ps-3 pe-3">
        <div class="main-timeline">
          <div class="timeline left">
            <div class="card tl-card origin-right">
              <div class="tl-img-container image-1 scale"></div>
              <div class="card-body p-0">
                <div class="accordion" id="alwaysOpen-1">
                  <div class="accordion-item">
                    <p class="accordion-header">
                      <button class="accordion-button fw-bold justify-content-center" type="button" data-bs-toggle="collapse" data-bs-target="#collapseOne" aria-expanded="true" aria-controls="collapseOne">
                        <i class="fa-solid fa-lightbulb fa-lg me-2"></i>JAR-yritys on 2 vuotta vanha!
                      </button>
                    </p>
                    <div id="collapseOne" class="accordion-collapse collapse show">
                      <div class="accordion-body">
                        <p class="fw-light p-2">
                          JAR-yritys on 2 vuotta vanha ja on saavuttanut merkittäviä menestyksen kohkauksia.<br>
                          Yrityksen perustajat ovat olleet mukana monessa projektissa ja ovat saaneet paljon kokemusta.<br>
                          Yritys on myös saaneet paljon kiitosta asiakkailtaan ja ovat saaneet paljon uusia asiakkaita.<br><br>
                          Yrittäjät toivovat, että yritys jatkaa menestystään ja saavuttaa uusia kohkauksia tulevaisuudessa.
                        </p>
                      </div>
                    </div>
                  </div>
                </div>
                
              </div>
            </div>
          </div>
          <div class="timeline right">
            <div class="card tl-card origin-left">
              <div class="tl-img-container image-2 scale"></div>
              <div class="card-body p-0">
                <div class="accordion" id="alwaysOpen-2">
                  <div class="accordion-item">
                    <p class="accordion-header">
                      <button class="accordion-button fw-bold justify-content-center collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapseTwo" aria-expanded="true" aria-controls="collapseTwo">
                        <i class="fa-solid fa-signs-post fa-lg me-2"></i>Jarin Trimmeri Ongelma voittanut vuoden peli palkinnon!
                      </button>
                    </p>
                    <div id="collapseTwo" class="accordion-collapse collapse">
                      <div class="accordion-body">
                        <p class="fw-light p-2">
                          Jarin Trimmeri Ongelma on voittanut vuoden 2026 peli palkinnon! <br>
                          Pelin ideana on selviytyä Jarina trimmereiden pälkähästä ja saada parhain aika. <br>
                          Pelin on kehittänyt JAR-yritys ja se on saanut paljon kiitosta pelaajilta. <br>
                          "Kiitoksia pelaajille ja toivottavasti uhkapelaus aspekti ei vaikuta lapsiinne!" kommentoi Jimi Mustonen, yksi yrityksen perustajista. <br>
                          "Kiitoksia myös artistille, joka teki pelin hahmon ja teki tästä helvetin tyhmästä ideasta mahdollisuuden!" jatkaa Jimi. <br>
                          "On ollu ilo olla mukana pelin kehityksessä ja mä en ole hyvä lonkalta keksimään asioita. Kiitoksia vaan kaikille!" paasaa Aapo Ronkainen, yksi yrityksen perustajista. <br>

                        </p>
                      </div>
                    </div>
                  </div>
                </div>
              </div>
            </div>
          </div>
          <div class="timeline left">
            <div class="card tl-card origin-right">
              <div class="tl-img-container image-3 scale"></div>
              <div class="card-body p-0">
                <div class="accordion" id="alwaysOpen-3">
                  <div class="accordion-item">
                    <p class="accordion-header">
                      <button class="accordion-button fw-bold justify-content-center collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapseThree" aria-expanded="true" aria-controls="collapseThree">
                        <i class="fa-solid fa-pencil fa-lg me-2"></i>Roope Raatikainen potkittu persniska otteella ulos yrityksestä!
                      </button>
                    </p>
                    <div id="collapseThree" class="accordion-collapse collapse">
                      <div class="accordion-body">
                        <p class="fw-light p-2">
                          Roope Raatikainen, yksi JAR-yrityksen perustajista, on potkittu ulos yrityksestä.<br>
                          "Roope ei ole tehnyt mitään järkevää yrityksen hyväksi ja hän on ollut enemmänkin riesa kuin apu. Niinku jobless ass boy." kommentoi Jimi, yksi yrityksen perustajista<br>
                          Raatikaisella on muutenkin ollut syytöksiä veropetoksista ja hän on ollut mukana monessa epäilyttävässä projektissa esim "Pregnant Mother Simulator".<br>
                          "Kyllä minä luulin, että ne minun rahojani olivat!" kommentoi Raatikainen.<br>
                          Raatikainen odottaa oikeudenkäyntiä 2027 vuoden alussa, jossa hänet tuomitaan veropetoksista ja muista rikoksista.
                        </p>
                      </div>
                    </div>
                  </div>
                </div>
              </div>
            </div>
          </div>
          <div class="timeline right">
            <div class="card tl-card origin-left">
              <div class="tl-img-container image-4 scale"></div>
              <div class="card-body p-0">
                <div class="accordion" id="alwaysOpen-4">
                  <div class="accordion-item">
                    <p class="accordion-header">
                      <button class="accordion-button fw-bold justify-content-center collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapseFour" aria-expanded="true" aria-controls="collapseFour">
                        <i class="fa-solid fa-magnifying-glass fa-lg me-2"></i>Nettisivujen designeri odottaa tulojaan yhä
                      </button>
                    </p>
                    <div id="collapseFour" class="accordion-collapse collapse">
                      <div class="accordion-body">
                        <p class="fw-light p-2">
                          Nettisivujen designeri, Lizzy730, odottaa tulojaan yhä. <br>
                          Yrityksen sivut ovat olleet valmiina jo jonkin aikaa, mutta designeri ei ole saanut palkkaansa. <br>
                          Designeri on kuitenkin ollut kärsivällinen ja odottaa tulojaan yhä. <br>
                          "Ja ei ole saamassa!" kommentoi Jimi Mustonen, yksi yrityksen perustajista.
                        </p>
                      </div>
                    </div>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
      <div class="hr-line mt-5 mb-4"></div>
    </section>
    
    <section class="container-fluid justify-content-center" id="section">
      <h1 class="text-center">Urheat JAR-yrityksen yrittäjät</h1>
      <div class="hr-line mt-5 mb-4"></div>
      <div class="col-md-8 mx-auto">
        <div class="card mb-3 mx-auto" style="max-width: 540px;">
          <div class="row g-0">
            <div class="col-md-4">
              <img src="pictures/Jimi Mustonen.jpg" class="img-fluid rounded-start" alt="...">
            </div>
            <div class="col-md-8">
              <div class="card-body">
                <h5 class="card-title"><strong>J</strong>imi Mustonen</h5>
                <p class="card-text">
                    Pohjois-Savon omaperäinen suomalainen mies, joka ehkei ole penaalin terävin kynä, muttei tylsinkään. <br>
                    Jimi on ollut mukana monessa projektissa, mutta tämä on hänen ensimmäinen yrityksensä. Jimi on myös tunnettu siitä, että hänellä on aina hyvä idea.
                  </p>
              </div>
            </div>
          </div>
        </div>
        <div class="card mb-3 mx-auto" style="max-width: 540px;">
          <div class="row g-0">
            
            <div class="col-md-8">
              <div class="card-body">
                <h5 class="card-title"><strong>A</strong>apo Ronkainen</h5>
                <p class="card-text">
                    Kuopion kaupungista kotoisin oleva Aapo tekee kunnolla kaikki hommansa, vaikka välillä ei tulekaan paikalle toimistolle. <br>
                    Häneltä löytyy kädentaitoja ja on näppärä vähän kaikessa.
                  </p>
              </div>
            </div>
            <div class="col-md-4">
              <img src="pictures/Aapo Ronkainen.jpg" class="img-fluid rounded-start" alt="...">
            </div>
          </div>
        </div>
        <div class="card mb-3 mx-auto" style="max-width: 540px;">
          <div class="row g-0">
            <div class="col-md-4">
              <img src="pictures/Roope Raatikainen.jpg" class="img-fluid rounded-start" alt="...">
            </div>
            <div class="col-md-8">
              <div class="card-body">
                <h5 class="card-title"><strong>R</strong>oope Raatikainen</h5>
                <p class="card-text">
                  Kaupungin Roope tekkee työnsä aina kun kerkeää deadlinen lopussa. <br>
                  Aikataulut aina riittää ja hommat tulee tehtyä vaikka vaikerrellen.
                </p>
              </div>
            </div>
          </div>
        </div>
      </div>
    </section>

    <?php include 'Footer.php'; ?>
  
  </body>
</html>