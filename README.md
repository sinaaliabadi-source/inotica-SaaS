# اینوتیکا — فاز ۲

هستهٔ سبک MVC و صفحات عمومی مارکت‌پلیس اینوتیکا، مناسب PHP 8.1 و MySQL 5.7/8 و استقرار روی cPanel.

## ساختار

```text
app/
├── controllers/       # کنترلرها
├── core/              # Database، Router، Auth، Csrf و helperها
├── models/            # مدل‌های فازهای بعد
└── views/
    ├── admin/         # ورود مدیر
    └── layouts/       # هدر و فوتر مشترک
config/
└── config.sample.php  # الگوی تنظیمات
public/
├── assets/            # CSS و فونت محلی
└── index.php          # Front Controller
storage/
└── products/          # فایل محصول، بیرون webroot
database.sql          # ساختار کامل دیتابیس
seed.sql              # دادهٔ نمونه
```

## راه‌اندازی محلی

1. `database.sql` و سپس `seed.sql` را در MySQL ایمپورت کنید.
2. `config/config.sample.php` را به `config/config.php` کپی و مقادیر را تنظیم کنید.
3. Document Root را روی پوشهٔ `public` بگذارید.
4. با `php -S 127.0.0.1:8000 -t public public/index.php` اجرا کنید.

ورود نمونه: `admin@inotica.com` با رمز `Admin@123456`. رمز را بلافاصله پس از اولین ورود تغییر دهید.

## مسیرهای عمومی فاز ۲

- `/` — صفحه اصلی، محصولات منتخب و فرم مشاوره
- `/products` — فهرست، فیلتر و صفحه‌بندی محصولات
- `/product/{slug}` — جزئیات محصول و گزارش ارزیابی
- `/seller/{slug}` — پروفایل و محصولات فروشنده
- `/needs` — بورد سیستم‌یاب و ثبت دومرحله‌ای نیاز
- `/become-a-seller` — معرفی همکاری و ثبت اولیه محصول
