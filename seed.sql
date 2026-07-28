SET NAMES utf8mb4;
START TRANSACTION;

-- حساب نمونه مدیر: admin@inotica.com / Admin@123456 (پس از اولین ورود تغییر دهید)
INSERT INTO users (id,name,email,mobile,password_hash,role,status) VALUES
(1,'مدیر اینوتیکا','admin@inotica.com','09120000000','$2y$12$Rj.uzCXHo7PTM2J5GAOyKe.tPKYIaHvOgNWFUlRd85XrpXdzytAK.','admin','active'),
(2,'علی رضایی','seller1@inotica.test','09121111111','$2y$12$Rj.uzCXHo7PTM2J5GAOyKe.tPKYIaHvOgNWFUlRd85XrpXdzytAK.','seller','active'),
(3,'سارا احمدی','seller2@inotica.test','09122222222','$2y$12$Rj.uzCXHo7PTM2J5GAOyKe.tPKYIaHvOgNWFUlRd85XrpXdzytAK.','seller','active'),
(4,'مهدی کریمی','seller3@inotica.test','09123333333','$2y$12$Rj.uzCXHo7PTM2J5GAOyKe.tPKYIaHvOgNWFUlRd85XrpXdzytAK.','seller','active'),
(5,'نگار محمدی','seller4@inotica.test','09124444444','$2y$12$Rj.uzCXHo7PTM2J5GAOyKe.tPKYIaHvOgNWFUlRd85XrpXdzytAK.','seller','active');

INSERT INTO sellers (id,user_id,brand_name,slug,bio,verified_at,products_count,sales_count,rating) VALUES
(1,2,'راهکار نوین','rahkar-novin','سازنده راهکارهای مدیریت کسب‌وکار',NOW(),3,184,4.80),
(2,3,'استودیو نوبت','studio-nobat','راهکارهای رزرو و ارتباط با مشتری',NOW(),3,132,4.70),
(3,4,'داده‌پرداز دیدار','dadepardaz-didar','نرم‌افزارهای فروش و مالی',NOW(),3,226,4.90),
(4,5,'تیم وندا','vanda-team','اتوماسیون فروشگاه و خدمات',NOW(),3,97,4.60);

INSERT INTO categories (id,name,slug,description,sort_order) VALUES
(1,'انبار و فروش','inventory-sales','سیستم‌های مدیریت کالا و فروش',1),(2,'رزرو و نوبت‌دهی','booking','راهکارهای نوبت‌دهی آنلاین',2),
(3,'ارتباط با مشتری','crm','راهکارهای CRM',3),(4,'حسابداری','accounting','راهکارهای مالی',4),(5,'منابع انسانی','human-resources','راهکارهای تیم و پرسنل',5),(6,'فروشگاه اینترنتی','ecommerce','راهکارهای فروش آنلاین',6);

INSERT INTO products (id,seller_id,category_id,title,slug,short_description,description,price_file,price_install,price_custom,evaluation_level,status,deployment_type,featured,published_at) VALUES
(1,1,1,'انبارپلاس','anbar-plus','مدیریت هوشمند انبار و فروش','انبار، خرید، فروش و گزارش‌های مدیریتی را یک‌جا کنترل کنید.',8900000,10900000,14900000,'audited','published','all',1,NOW()),
(2,2,2,'نوبت‌یار','nobat-yar','نوبت‌دهی آنلاین برای کسب‌وکارها','رزرو اینترنتی، یادآوری نوبت و مدیریت تقویم کاری.',5900000,7400000,10400000,'tested','published','shared',1,NOW()),
(3,3,3,'دیدار','didar','مدیریت ارتباط با مشتری و فروش','سرنخ‌ها، فرصت‌های فروش و ارتباطات مشتریان را سامان دهید.',12500000,14800000,19500000,'audited','published','all',1,NOW()),
(4,3,4,'حسابیار پلاس','hesabyar-plus','حسابداری ساده و دقیق','فاکتور، هزینه، دریافت و پرداخت و گزارش سود و زیان.',9800000,11900000,15900000,'audited','published','shared',1,NOW()),
(5,4,5,'کارمندینو','karmandino','مدیریت حضور، مرخصی و ارزیابی','تجربه‌ای ساده برای مدیریت منابع انسانی شرکت‌های کوچک.',7200000,8900000,12700000,'tested','published','shared',0,NOW()),
(6,4,6,'فروشینو','foroshino','فروشگاه اینترنتی آماده رشد','مدیریت محصول، سفارش، مشتری و کمپین‌های فروش.',11500000,13900000,18900000,'tested','published','all',1,NOW()),
(7,1,1,'فاکتورینو','factorino','فاکتور آنلاین و مدیریت مشتری','صدور سریع پیش‌فاکتور و فاکتور برای تیم‌های فروش.',4500000,5900000,8500000,'tested','published','shared',0,NOW()),
(8,2,2,'کلینیک‌یار','clinic-yar','مدیریت مطب و پرونده مراجعان','نوبت، پرونده، نسخه و امور مالی کلینیک در یک پنل.',13900000,16500000,22800000,'audited','published','all',0,NOW()),
(9,3,3,'باشگاه مشتریان وفادار','vafadar-club','وفادارسازی با امتیاز و کیف پول','مشتری تکراری بسازید و کمپین هدفمند اجرا کنید.',8600000,10500000,14500000,'tested','published','shared',0,NOW()),
(10,4,6,'رستوران‌پلاس','restaurant-plus','سفارش‌گیری و مدیریت رستوران','منوی دیجیتال، سفارش آنلاین، میز و پیک را مدیریت کنید.',10800000,13200000,18000000,'tested','published','all',0,NOW()),
(11,1,5,'پروژه‌بان','project-ban','مدیریت پروژه و کار تیمی','وظایف، زمان و پیشرفت پروژه‌ها را شفاف دنبال کنید.',6900000,8400000,11900000,'unverified','published','shared',0,NOW()),
(12,2,2,'آموزشگاه من','amoozeshgah-man','مدیریت کلاس و ثبت‌نام هنرجو','ثبت‌نام، شهریه، برنامه کلاس و ارتباط با هنرجو.',9300000,11400000,15700000,'tested','published','shared',0,NOW());

INSERT INTO licenses (product_id,type,title,price_modifier,domain_limit)
SELECT id,'personal','شخصی',0,1 FROM products;
INSERT INTO licenses (product_id,type,title,price_modifier,domain_limit)
SELECT id,'commercial','تجاری',2500000,3 FROM products;
INSERT INTO licenses (product_id,type,title,price_modifier,domain_limit)
SELECT id,'agency','آژانسی',6500000,10 FROM products;

INSERT INTO evaluation_reports (product_id,security_status,installation_status,database_status,documentation_status,security_notes,installation_notes,database_notes,documentation_notes,evaluator_user_id) VALUES
(1,'passed','passed','passed','passed','ورودی‌ها و سطح دسترسی بررسی شد.','نصب روی محیط آزمایشی موفق بود.','ساختار و ایندکس‌ها بررسی شد.','راهنمای نصب کامل است.',1),
(2,'passed','passed','passed','warning','مورد بحرانی مشاهده نشد.','فرآیند نصب قابل تکرار است.','مهاجرت دیتابیس موفق بود.','بخش پشتیبان‌گیری نیازمند تکمیل است.',1),
(3,'passed','passed','passed','passed','ممیزی سطح دسترسی تأیید شد.','استقرار آزمایشی موفق بود.','یکپارچگی داده تأیید شد.','مستندات فنی کامل است.',1),
(4,'passed','passed','passed','passed','کنترل‌های امنیتی تأیید شد.','نصب بدون خطا انجام شد.','گزارش‌های مالی با داده نمونه آزموده شد.','راهنمای کاربری موجود است.',1);

INSERT INTO needs (id,title,business_type,description,budget_min,budget_max,contact_name,contact_mobile,status,published_at) VALUES
(1,'سیستم مدیریت سفارش تولیدی پوشاک','تولیدی پوشاک','ثبت سفارش، مراحل تولید و تحویل به مشتریان عمده.',15000000,30000000,'مشتری نمونه','09120000001','open',NOW()),
(2,'سامانه رزرو مجموعه ورزشی','باشگاه ورزشی','رزرو سانس و پرداخت آنلاین برای چند شعبه.',20000000,40000000,'مشتری نمونه','09120000002','reviewing',NOW()),
(3,'اتوماسیون املاک و قراردادها','مشاور املاک','مدیریت فایل ملک، مشتری و قراردادهای مشاوران.',18000000,35000000,'مشتری نمونه','09120000003','open',NOW()),
(4,'پنل مدیریت ناوگان پخش','شرکت پخش','مسیر، راننده، سفارش روزانه و گزارش تحویل.',40000000,75000000,'مشتری نمونه','09120000004','building',NOW()),
(5,'باشگاه مشتریان کافه','کافه و رستوران','کیف پول، امتیاز خرید و پیام‌های مناسبتی.',10000000,22000000,'مشتری نمونه','09120000005','open',NOW()),
(6,'سامانه مدیریت آموزش آنلاین','موسسه آموزشی','ثبت‌نام دوره، تکلیف، آزمون و گواهی پایان دوره.',30000000,60000000,'مشتری نمونه','09120000006','reviewing',NOW());

INSERT INTO settings (setting_key,setting_value,is_secret) VALUES
('site_phone','021-00000000',0),('zarinpal_merchant_id','',1),('zarinpal_sandbox','1',0);
COMMIT;
