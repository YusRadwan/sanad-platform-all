# رفع منصة سند على هوستنجر — sanad.yusufradwan.com

الرفع بيتم أوتوماتيك من GitHub Actions (`.github/workflows/deploy-hostinger.yml`)
مع كل دمج في `main`، بنفس نظام منصة كريم (FTP).

## شكل الملفات على السيرفر
| المجلد | مكانه | فيه إيه |
|---|---|---|
| `public_html/` | `domains/sanad.yusufradwan.com/public_html/` | الواجهة (React مبنية) + `api.php` + `.htaccess` |
| `sanad-backend/` | `domains/sanad.yusufradwan.com/sanad-backend/` (جنب `public_html` مش جواه) | الـ Laravel كله + `vendor` + `.env` + `storage` |

كل طلب على `/api/...` بيروح لـ `api.php` اللي بيشغّل Laravel من `sanad-backend`،
وأي رابط تاني بيفتح الـ React app. مجلد الباك إند برّه الـ web root فمحدش يقدر يوصل لـ `.env` أو الملفات المرفوعة مباشرة.

## أول مرة (مرة واحدة بس)

### 1) الدومين الفرعي و SSL
1. hPanel ← **Domains ← Subdomains** ← اعمل `sanad` على `yusufradwan.com`.
2. **Security ← SSL** ← فعّل SSL لـ `sanad.yusufradwan.com` (لازم — كوكي الدخول Secure).
3. من **File Manager** اتأكد من مسار مجلد الدومين. لو مش `domains/sanad.yusufradwan.com/public_html`
   حط المسار الصح في متغير `FTP_FRONTEND_DIR` (تحت).

### 2) نسخة PHP
**Advanced ← PHP Configuration** ← اختار **PHP 8.3** (المشروع مش هيشتغل على أقل من 8.3).
وفي تبويب **PHP options** خلّي `upload_max_filesize` و `post_max_size` = `200M` عشان رفع الفيديوهات/الملفات.

### 3) قاعدة البيانات
1. **Databases ← MySQL Databases** ← اعمل قاعدة + يوزر واحفظ البيانات.
2. **phpMyAdmin** ← **Import** ← ملف الـ `.sql` اللي معاك ← **Go**.

### 4) أسرار GitHub
في الريبو: **Settings ← Secrets and variables ← Actions**
- تبويب **Secrets**: `FTP_SERVER` ، `FTP_USERNAME` ، `FTP_PASSWORD` (نفس بيانات FTP اللي في hPanel ← Files ← FTP Accounts).
- تبويب **Variables** (اختياري — لو المسارات مختلفة):
  `FTP_FRONTEND_DIR` (الافتراضي `/domains/sanad.yusufradwan.com/public_html/`)
  `FTP_BACKEND_DIR` (الافتراضي `/domains/sanad.yusufradwan.com/sanad-backend/`)
  `SITE_URL` (الافتراضي `https://sanad.yusufradwan.com`)

> الريبو ده Fork — لازم تفعّل Actions مرة من تبويب **Actions** في الريبو.

### 5) أول رفع
من تبويب **Actions ← Deploy Sanad to Hostinger (FTP) ← Run workflow** (أو ادمج أي تعديل في `main`).
أول مرة بيرفع كل حاجة (فيها `vendor` — آلاف الملفات، ممكن تاخد ربع ساعة أو أكتر)، وبيعمل مجلدات `storage`، وبيمسح `default.php` بتاع هوستنجر.
اختبار الـ API في آخر الرن هيطلع **تحذير** بس في أول مرة لأن `.env` لسه مش موجود — طبيعي.

### 6) ملف `.env`
في File Manager ← `domains/sanad.yusufradwan.com/sanad-backend/` ← اعمل ملف `.env`
وانسخ فيه محتوى `.env.production.example` الموجود في نفس المجلد بعد تعديل القيم دي
(أو استخدم `deploy/hostinger/env.hostinger.example` من الريبو — جاهز بالدومين):
```
APP_KEY=base64:...                  # لو الداتابيز جاية من سيرفر قديم استخدم الـ APP_KEY بتاعه
APP_URL=https://sanad.yusufradwan.com
DB_HOST=localhost
DB_DATABASE=...
DB_USERNAME=...
DB_PASSWORD=...
CORS_ALLOWED_ORIGINS=https://sanad.yusufradwan.com
```
خلّي `APP_DEBUG=false` و `SESSION_SECURE_COOKIE=true` زي ما هما.

### 7) التجربة
- https://sanad.yusufradwan.com/api/v1/health ← لازم يرجع `"database":true`
- https://sanad.yusufradwan.com ← الصفحة الرئيسية، وجرّب تسجيل الدخول.

## بعد كده
أي تعديل يتدمج في `main` ← بيترفع لوحده:
1. يبني الواجهة و `composer install --no-dev` — لو البناء فشل مفيش حاجة بتتلمس على السيرفر.
2. ياخد **نسخة احتياطية** من الموقع الحالي (من غير `vendor` و `.env` و `storage`) ويحفظها 30 يوم في الرن (Artifacts ← `live-backup-before-<commit>`).
3. يرفع الباك إند الأول وبعدين الواجهة (الملفات المتغيرة بس).
4. يختبر `/api/v1/health` — لو فشل الرن بيطلع أحمر والنسخة الاحتياطية موجودة للرجوع.

**مابيتلمسش أبدًا:** `sanad-backend/.env` و محتوى `sanad-backend/storage/` (الملفات المرفوعة، اللوجات، السيشنز).

**الـ Migrations مش بتتعمل أوتوماتيك** — أي migration جديدة اعملها Import من phpMyAdmin.

## لو حاجة ما اشتغلتش
| العَرَض | السبب الأغلب |
|---|---|
| `{"success":false,"message":"backend_not_found"}` | `sanad-backend` مش جنب `public_html` أو `vendor` ناقص — شغّل الرفع تاني |
| 500 من `/api/...` | `.env` ناقص أو `APP_KEY` فاضي أو بيانات القاعدة غلط — شوف `sanad-backend/storage/logs/` |
| `"database":false` (503) | بيانات القاعدة في `.env` غلط |
| الدخول ينجح وبعدين يخرجك | الموقع مفتوح http بدل https — فعّل SSL |
| صفحات داخلية تدي 404 مع Refresh | `.htaccess` مش موجود في `public_html` |
| خطأ PHP version في اللوج | غيّر PHP لـ 8.3 من hPanel |
| الرن وقف عند "Cannot open ..." | المسار غلط — اظبط `FTP_FRONTEND_DIR` / `FTP_BACKEND_DIR` |
