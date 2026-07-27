<?php declare(strict_types=1); require __DIR__.'/layouts/header.php'; ?>
<?php require __DIR__.'/partials/flash.php'; ?>
<section class="hero">
    <div class="container hero-grid">
        <div class="hero-copy">
            <span class="eyebrow">بازار سیستم‌های آماده و ارزیابی‌شده</span>
            <h1>سیستم کسب‌وکارت را<br><em>از صفر نساز.</em></h1>
            <p>راهکارهای آماده‌ای را پیدا کن که قبلاً ساخته، آزموده و مستند شده‌اند؛ سریع‌تر راه بیفت و مطمئن‌تر رشد کن.</p>
            <form class="hero-search" method="get" action="<?= e(base_url('/products')) ?>">
                <label class="sr-only" for="hero-q">جستجوی محصول</label>
                <input id="hero-q" name="q" maxlength="100" placeholder="مثلاً انبارداری، نوبت‌دهی یا حسابداری">
                <button class="button button-primary">پیدا کن</button>
            </form>
            <div class="hero-trust"><span>✓ ارزیابی فنی</span><span>✓ خرید امن</span><span>✓ پشتیبانی فروشنده</span></div>
        </div>
        <div class="hero-visual" aria-hidden="true">
            <div class="floating-card card-a"><b>۱۲+</b><span>سیستم آماده</span></div>
            <div class="visual-core"><span>i</span><strong>ایده تا اجرا، کوتاه‌تر</strong></div>
            <div class="floating-card card-b"><b>۳ سطح</b><span>ارزیابی تخصصی</span></div>
        </div>
    </div>
</section>

<section class="section">
    <div class="container">
        <div class="section-heading"><div><span class="eyebrow">انتخاب‌های مطمئن</span><h2>محصولات منتخب</h2></div><a class="text-link" href="<?= e(base_url('/products')) ?>">مشاهده همه ←</a></div>
        <div class="product-grid"><?php foreach ($featured as $item) require __DIR__.'/partials/product-card.php'; ?></div>
    </div>
</section>

<section class="section why-section">
    <div class="container">
        <div class="manifesto"><span>چرا اینوتیکا؟</span><h2>«هیچ سیستمی که یک بار ساخته شده،<br>نباید دوباره از صفر ساخته بشه.»</h2><p>ما محصول‌های نرم‌افزاری پراکنده را به دارایی‌های قابل اعتماد و قابل خرید تبدیل می‌کنیم.</p></div>
        <div class="pipeline">
            <?php foreach ([['۱','کشف','پیدا کردن سیستم‌های واقعی'],['۲','ارزیابی','آزمون امنیت و نصب'],['۳','شفاف‌سازی','مستندات و قیمت روشن'],['۴','تطبیق','انتخاب متناسب با نیاز'],['۵','تبدیل','استقرار و شروع رشد']] as $step): ?>
                <div class="pipeline-step"><b><?= e($step[0]) ?></b><strong><?= e($step[1]) ?></strong><span><?= e($step[2]) ?></span></div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section class="section stories-section"><div class="container"><div class="section-heading"><div><span class="eyebrow">قصه‌های تبدیل</span><h2>قبل و بعد از یک انتخاب درست</h2></div></div><div class="story-grid">
    <article class="story-card"><div class="before"><small>قبل</small><strong>ثبت سفارش در دفتر و اکسل</strong><span>خطای موجودی و گزارش‌های دیرهنگام</span></div><div class="story-arrow">←</div><div class="after"><small>بعد</small><strong>انبارپلاس</strong><span>موجودی لحظه‌ای و فروش یکپارچه</span></div></article>
    <article class="story-card"><div class="before"><small>قبل</small><strong>نوبت‌گیری با تماس تلفنی</strong><span>صف انتظار و نوبت‌های فراموش‌شده</span></div><div class="story-arrow">←</div><div class="after"><small>بعد</small><strong>نوبت‌یار</strong><span>رزرو شبانه‌روزی و یادآوری خودکار</span></div></article>
</div></div></section>

<section class="section"><div class="container finder-banner"><div><span class="eyebrow eyebrow-light">سیستم مناسب را پیدا نکردی؟</span><h2>نیازت را بنویس؛ سیستم‌یاب راه را کوتاه می‌کند.</h2><p>سازنده‌ها نیازت را می‌بینند و برای اجرای آن پیشنهاد می‌فرستند.</p></div><a class="button button-white" href="<?= e(base_url('/needs#new-need')) ?>">ثبت نیاز رایگان</a></div></section>

<section class="section consultation" id="consultation"><div class="container consultation-grid"><div><span class="eyebrow">یک گفت‌وگوی کوتاه</span><h2>نمی‌دانی کدام سیستم مناسب توست؟</h2><p>اطلاعاتت را بگذار تا مشاور اینوتیکا بدون هزینه به انتخاب درست کمک کند.</p><ul class="check-list"><li>شناخت دقیق نیاز کسب‌وکار</li><li>مقایسه بی‌طرفانه گزینه‌ها</li><li>برآورد شفاف هزینه استقرار</li></ul></div><form class="form-card" method="post" action="<?= e(base_url('/consultation')) ?>">
    <?= Csrf::field() ?><div class="field-grid"><label>نام و نام خانوادگی<input name="name" maxlength="120" required></label><label>شماره موبایل<input name="mobile" inputmode="numeric" pattern="09[0-9]{9}" maxlength="11" required></label></div><label>نام کسب‌وکار<input name="company" maxlength="150"></label><label>کمی از نیازت بگو<textarea name="message" maxlength="3000" rows="4"></textarea></label><button class="button button-primary button-block">درخواست مشاوره رایگان</button>
</form></div></section>
<?php require __DIR__.'/layouts/footer.php'; ?>
