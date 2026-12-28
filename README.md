# YO'LCHI — O'zbekiston bo'ylab sayohat platformasi

Ichki turizm xizmatlari, sayohat manzillari, paketlar va buyurtmalarni boshqarish uchun **HTML, CSS, JavaScript, sof PHP (OOP, frameworklarsiz) va MySQL** asosida yaratilgan amaliy veb-loyiha.

## Texnologiyalar
- **Frontend:** HTML5, CSS3, Vanilla JavaScript (`fetch` API)
- **Backend:** Sof PHP 8+ OOP (`PDO`, `session`, `password_hash` / `password_verify`, CSRF himoyasi)
- **Ma'lumotlar bazasi:** MySQL (`yolchi_db`)

## Loyiha tuzilmasi
- `classes/` — Sof PHP OOP klasslari:
  - `Database.php` — MySQL ga PDO orqali ulanish va jadvallarni tayyorlash
  - `TravelCatalog.php` — Xizmatlar, manzillar, paketlar va maslahatlar modeli
  - `BookingModel.php` — Buyurtmalar bilan MySQL CRUD (`insert`, `getAll`, `updateStatus`, `delete`, `calculateStats`)
  - `BookingController.php` — Buyurtmalarni tekshirish, narx hisoblash va yaratish kontrolleri
  - `AdminController.php` — Admin autentifikatsiyasi, CSRF tekshiruvi va buyurtmalarni boshqarish kontrolleri
  - `Csrf.php` — Formalar uchun CSRF token yaratish va tekshirish
- `config/db.php` — Ma'lumotlar bazasi konfiguratsiyasi
- `includes/functions.php` — Klasslar autoloaderi va yordamchi funksiyalar (`e()`, `formatPrice()`)
- `index.php` — Asosiy sahifa (xizmatlar, manzillar, paketlar, maslahatlar, band qilish formasi)
- `admin.php` — CSRF bilan himoyalangan admin panel (login, holatni yangilash, o'chirish)
- `api/destinations.php` — Manzillarni kategoriya va qidiruv bo'yicha JSON qaytaruvchi API
- `api/booking.php` — Buyurtmani MySQL ga saqlovchi JSON API
- `database.sql` — Ma'lumotlar bazasi tuzilmasi va boshlang'ich ma'lumotlar
- `style.css`, `script.js`, `images/` — Dizayn, skript va rasmlar

## Ishga tushirish (XAMPP)
1. XAMPP Control Panel orqali **Apache** va **MySQL** ni ishga tushiring.
2. Loyiha papkasini `C:\xampp\htdocs\` ichiga joylashtiring.
3. Brauzerda `index.php` ni oching (`Database` klassi bazani avtomatik yaratadi yoki `database.sql` ni phpMyAdmin orqali import qilishingiz mumkin).
4. Admin panelga kirish: `admin.php` (standart login: `admin`, parol: `admin123`).
