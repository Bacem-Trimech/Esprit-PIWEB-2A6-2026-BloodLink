<?php
ob_start();
require __DIR__ . '/page.php';
$content = ob_get_clean();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <?php require __DIR__ . '/partials/head.php'; ?>
  <?php require __DIR__ . '/partials/scripts.php'; ?>
</head>
<body class="admin-shell role-<?= e(mb_strtolower($current['role'])) ?>">
  <?php require __DIR__ . '/partials/sidebar.php'; ?>
  <div class="admin-main">
    <?php require __DIR__ . '/partials/header.php'; ?>
    <main class="page-content"><?= $content ?></main>
    <?php require __DIR__ . '/partials/footer.php'; ?>
  </div>
</body>
</html>
