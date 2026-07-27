<?php declare(strict_types=1); ?>
<?php if (is_array($flash ?? null) && isset($flash['message'])): ?>
    <div class="container flash alert <?= ($flash['type'] ?? '') === 'error' ? 'alert-error' : 'alert-success' ?>" role="status"><?= e($flash['message']) ?></div>
<?php endif; ?>
