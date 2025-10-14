<?php
session_start();
$lead  = $_SESSION['lead'] ?? null;
$name  = htmlspecialchars($lead['receive']['name']  ?? ($_GET['name']  ?? ''), ENT_QUOTES, 'UTF-8');
$phone = htmlspecialchars($lead['receive']['phone'] ?? ($_GET['phone'] ?? ''), ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="ES">

<head>
  <meta charset="UTF-8">
  <title>Дякуємо за замовлення</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <style>

  </style>
  <!-- External stylesheet (loaded after inline styles to allow it to override) -->
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/gh/AndriiAndrienko69/corporate-script@main/cdn/success.css" />

  <script src="https://cdn.tear1.media/successPixel.js" defer></script>
  
</head>

<body>
  <!-- Server-provided data for successhtml.js -->
  <script id="success-data" type="application/json">
    <?php
      echo json_encode(
        [
          'name'  => $lead['receive']['name']  ?? ($_GET['name']  ?? ''),
          'phone' => $lead['receive']['phone'] ?? ($_GET['phone'] ?? ''),
        ],
        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
      );
    ?>
  </script>

  
  <!-- Scripts -->
  <script src="https://cdn.jsdelivr.net/gh/AndriiAndrienko69/corporate-script@main/cdn/successhtml.js" defer></script>
  <script src="https://cdn.jsdelivr.net/particles.js/2.0.0/particles.min.js"></script>
  <script src="https://cdn.jsdelivr.net/gh/AndriiAndrienko69/corporate-script@main/cdn/translation-sp.js"></script>
 
</body>

</html>