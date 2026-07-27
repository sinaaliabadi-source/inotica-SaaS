<?php
declare(strict_types=1);
$pageTitle = $pageTitle ?? 'اینوتیکا';
?>
<!doctype html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#5B3DF6">
    <title><?= e($pageTitle) ?> | اینوتیکا</title>
    <link rel="stylesheet" href="<?= e(base_url('/assets/css/main.css')) ?>">
</head>
<body>
<header class="site-header">
    <div class="container nav-wrap">
        <a class="brand" href="<?= e(base_url('/')) ?>" aria-label="اینوتیکا">
            <span class="brand-mark">i</span><span>اینوتیکا</span>
        </a>
        <nav class="main-nav" aria-label="منوی اصلی">
            <a href="<?= e(base_url('/')) ?>">خانه</a>
            <a href="<?= e(base_url('/products')) ?>">محصولات</a>
            <a href="<?= e(base_url('/needs')) ?>">سیستم‌یاب</a>
            <a href="<?= e(base_url('/become-a-seller')) ?>">فروشنده شو</a>
        </nav>
        <a class="button button-primary nav-cta" href="<?= e(base_url('/#consultation')) ?>">مشاوره رایگان</a>
    </div>
</header>
<main>
