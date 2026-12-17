# YO'LCHI — O'zbekiston bo'ylab sayohat platformasi

Ichki turizm xizmatlari, sayohat manzillari, paketlar va buyurtmalarni boshqarish uchun **HTML, CSS, JavaScript, sof PHP (frameworklarsiz) va MySQL** asosida yaratilgan amaliy veb-loyiha.

## Texnologiyalar
- **Frontend:** HTML5, CSS3, Vanilla JavaScript (`fetch` API)
- **Backend:** Sof PHP 8+ (`PDO`, `session`, `password_hash` / `password_verify`)
- **Ma'lumotlar bazasi:** MySQL (`yolchi_db`)

## Loyiha tuzilmasi
- `index.php` — Asosiy sahifa (xizmatlar, manzillar, paketlar, maslahatlar, band qilish formasi)
- `admin.php` — Buyurtmalarni ko'rish, holatini o'zgartirish va o'chirish uchun admin panel
- `config/db.php` — MySQL ga ulanish va jadvallarni avtomatik tayyorlash
- `includes/functions.php` — Asosiy PHP funksiyalari (filtr, narx hisoblash, buyurtma yaratish)
- `api/destinations.php` — Manzillarni kategoriya va qidiruv bo'yicha JSON qaytaruvchi API
- `api/booking.php` — Buyurtmani MySQL ga saqlovchi JSON API
- `database.sql` — Ma'lumotlar bazasi tuzilmasi va boshlang'ich ma'lumotlar
- `style.css`, `script.js`, `images/` — Dizayn, skript va rasmlar

## Ishga tushirish (XAMPP)
1. XAMPP Control Panel orqali **Apache** va **MySQL** ni ishga tushiring.
2. Loyiha papkasini `C:\xampp\htdocs\` ichiga joylashtiring.
3. Brauzerda `index.php` ni oching (`config/db.php` bazani avtomatik yaratadi yoki `database.sql` ni phpMyAdmin orqali import qilishingiz mumkin).
4. Admin panelga kirish: `admin.php` (standart login: `admin`, parol: `admin123`).
