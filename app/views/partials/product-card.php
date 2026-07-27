<?php declare(strict_types=1); ?>
<article class="product-card">
    <a class="product-cover" href="<?= e(base_url('/product/'.$item['slug'])) ?>">
        <span class="cover-symbol"><?= e(mb_substr($item['title'], 0, 1)) ?></span>
        <span class="evaluation evaluation-<?= e($item['evaluation_level']) ?>"><?= e(evaluation_label($item['evaluation_level'])) ?></span>
    </a>
    <div class="product-body">
        <span class="category-label"><?= e($item['category_name']) ?></span>
        <h3><a href="<?= e(base_url('/product/'.$item['slug'])) ?>"><?= e($item['title']) ?></a></h3>
        <p><?= e($item['short_description'] ?? '') ?></p>
        <div class="product-meta"><a href="<?= e(base_url('/seller/'.$item['seller_slug'])) ?>"><?= e($item['brand_name']) ?></a><span>★ <?= e(number_format((float)$item['seller_rating'],1)) ?></span></div>
        <div class="product-price"><small>شروع از</small><strong><?= e(toman($item['price_file'])) ?></strong></div>
    </div>
</article>
