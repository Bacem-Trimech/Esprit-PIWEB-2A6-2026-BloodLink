<?php if ($message !== ''): ?>
  <div class="notice notice-error" role="alert"><?= e($message) ?></div>
<?php elseif ($notice !== ''): ?>
  <div class="notice notice-success" role="status"><?= e($notice) ?></div>
<?php endif; ?>
