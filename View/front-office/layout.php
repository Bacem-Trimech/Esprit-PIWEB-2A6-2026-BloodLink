<?php
ob_start();
require __DIR__ . '/page.php';
$content = ob_get_clean();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <?php require __DIR__ . '/includes/head.php'; ?>
  <?php require __DIR__ . '/includes/scripts.php'; ?>
</head>
<body class="public-shell">
  <?php require __DIR__ . '/includes/navbar.php'; ?>
  <main class="public-main"><div class="page-wrap"><?= $content ?></div></main>
  <?php require __DIR__ . '/includes/footer.php'; ?>
</body>
</html>
