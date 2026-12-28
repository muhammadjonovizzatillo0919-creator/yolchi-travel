# YO'LCHI — O'zbekiston bo'ylab sayohat platformasi

Ichki turizm xizmatlari, sayohat manzillari, paketlar va buyurtmalarni boshqarish uchun **HTML, CSS, JavaScript, sof PHP (OOP, frameworklarsiz) va MySQL / MariaDB** asosida yaratilgan amaliy veb-loyiha.

## Texnologiyalar
- **Frontend:** HTML5, CSS3, Vanilla JavaScript (`fetch` API)
- **Backend:** Sof PHP 8+ OOP (`PDO`, tranzaksiyalar, `session`, `password_hash` / `password_verify`, CSRF himoyasi, login rate limiting)
- **Ma'lumotlar bazasi:** MySQL / MariaDB (`yolchi_db`)

## Asosiy imkoniyatlar
- **Qat'iy server validatsiyasi (`BookingController`):** telefon raqami formati tekshiruvi, sayohatchilar sonini cast qilishdan oldin `1–50` butun son sifatida tekshirish, sayohat sanasi (`travel_date`) tekshiruvi.
- **Joylar va takroriy buyurtma nazorati:** tanlangan manzil va sana uchun qolgan o'rinlar (`max_seats`) hamda bir xil telefon/sana/manzil bo'yicha takroriy buyurtmalarni tranzaksiya ichida bloklash (`HTTP 409`).
- **Server tomonida narx hisoblash:** `(paket narxi + xizmat narxi) × sayohatchilar soni`.
- **Admin panel (`admin.php`):**
  - 5 ta xato urinishdan so'ng 5 daqiqalik kirish cheklovi (`login_attempts`, `HTTP 429`).
  - Barcha `POST` formalarida CSRF token (`Csrf` klassi).
  - Buyurtmalarni qidirish, holat bo'yicha filtrlash, holatni yangilash va o'chirish.
  - Manzillar, paketlar va xizmatlar uchun to'liq CRUD (yaratish, ko'rish, tahrirlash, o'chirish).

## Ishga tushirish (XAMPP)
1. XAMPP Control Panel orqali **Apache** va **MySQL** ni ishga tushiring.
2. Loyiha papkasini `C:\xampp\htdocs\` ichiga joylashtiring.
3. Brauzerda `index.php` ni oching (`Database` klassi bazani avtomatik yaratadi va yangilaydi, yoki `database.sql` ni phpMyAdmin orqali import qilishingiz mumkin).
4. Admin panelga kirish: `admin.php` (standart login: `admin`, parol: `admin123`).
