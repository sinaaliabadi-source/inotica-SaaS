<?php
declare(strict_types=1);
require dirname(__DIR__) . '/layouts/header.php';
?>
<section class="auth-section">
    <div class="auth-card">
        <div class="auth-icon" aria-hidden="true">←</div>
        <span class="eyebrow">پنل مدیریت</span>
        <h1>خوش آمدید</h1>
        <p>برای ورود به پنل، اطلاعات حساب مدیر را وارد کنید.</p>
        <?php if (is_string($error) && $error !== ''): ?>
            <div class="alert alert-error" role="alert"><?= e($error) ?></div>
        <?php endif; ?>
        <form method="post" action="<?= e(base_url('/admin/login')) ?>" class="auth-form">
            <?= Csrf::field() ?>
            <label for="email">ایمیل</label>
            <input id="email" name="email" type="email" inputmode="email" autocomplete="username" required placeholder="admin@inotica.com">
            <label for="password">رمز عبور</label>
            <input id="password" name="password" type="password" autocomplete="current-password" minlength="8" required placeholder="حداقل ۸ نویسه">
            <button class="button button-primary button-block" type="submit">ورود به پنل</button>
        </form>
    </div>
</section>
<?php require dirname(__DIR__) . '/layouts/footer.php'; ?>
