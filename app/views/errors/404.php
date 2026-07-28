<?php declare(strict_types=1); $pageTitle='صفحه پیدا نشد'; require dirname(__DIR__).'/layouts/header.php'; ?>
<section class="empty-state container"><b>۴۰۴</b><h1>این صفحه پیدا نشد</h1><p>ممکن است آدرس تغییر کرده باشد یا محصول دیگر منتشر نشده باشد.</p><a class="button button-primary" href="<?= e(base_url('/')) ?>">بازگشت به خانه</a></section>
<?php require dirname(__DIR__).'/layouts/footer.php'; ?>
