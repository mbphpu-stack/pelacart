# Pelacart

پنل حسابداری **مشاورین املاک پلاک** — روی هاست خود دفتر: https://pelacart.app

## ساختار

| پوشه | چیست |
|---|---|
| `panel/` | خود پنل (`pelak-acc.html`): همه‌ی صفحه‌ها، فرم‌ها و منطق محاسبات |
| `ui/` | ظاهر جدید و داشبورد خانه که روی پنل سوار می‌شود |
| `server/` | بخش سرور: PHP + MySQL، ورود، نقش‌ها و دسترسی‌ها، نصب، فایل‌های PWA |
| `assets/` | فونت‌ها (IRANSansX، Vazirmatn) |
| `artifact/` | نسخه‌ی Claude (پیش‌نمایش با داده‌ی بتای Google Sheet) |
| `build.py` | ساخت بسته‌ی هاست در `dist/pelacart/` و `dist/pelacart.zip` |

## انتشار

هر push به شاخه‌ی `main` بسته را می‌سازد و با FTP روی pelacart.app می‌فرستد (`.github/workflows/deploy.yml`).
Secretهای لازم: `PELAK_FTP_SERVER`، `PELAK_FTP_USERNAME`، `PELAK_FTP_PASSWORD`.
ربات به `config.php` و `install.php` روی هاست دست نمی‌زند.
