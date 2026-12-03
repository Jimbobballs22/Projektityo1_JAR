<?php
session_start();
?>
<!DOCTYPE html>
<html lang="fi">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Pelit - Jarin Trimmeri Ongelma!</title>
  <link rel="stylesheet" href="Sivut.css">
</head>
<body>

  <?php include 'Header.php'; ?>

  <main class="sivu-sisalto">
    <h1>Jarin Trimmeri Ongelma!</h1>
    
    <div class="teksti-keskella">
      <?php
      include "JTO.php";
      ?>
    </div>
  </main>

</body>
</html>
