<?php
/* Back-office layout (sidebar + top bar). head, spinner, footer and scripts are shared with the front office. */
$shared = __DIR__ . '/../front-office/includes';
require $shared . '/includes/head.php';
require $shared . '/spinner.php';
?>
<div class="shell">
<?php require __DIR__ . '/partials/sidebar.php'; ?>
  <div class="main">
    <?php require __DIR__ . '/partials/header.php'; ?>
    <div class="body">
<?php if ($f = pull_flash()): ?><div class="alert alert-<?= e($f[0]) ?>"><?= e($f[1]) ?></div><?php endif; ?>
<?= $content ?>
<?php require $shared . '/includes/footer.php'; ?>
    </div>
  </div>
</div>
<?php require $shared . '/includes/scripts.php'; ?>
