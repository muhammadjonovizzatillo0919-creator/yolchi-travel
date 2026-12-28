<?php
session_start();

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/functions.php';

$dbError = null;
$services = [];
$destinations = [];
$packages = [];
$adviceList = [];
$bookingFallbackResult = null;
$todayDate = date('Y-m-d');
$defaultTravelDate = date('Y-m-d', strtotime('+1 day'));

try {
    $database = new Database();
    $pdo = $database->getConnection();
    $catalog = new TravelCatalog($pdo);
    $bookingController = new BookingController($pdo);

    // JavaScript o'chirilgan bo'lsa, oddiy POST orqali ham buyurtma qabul qilish
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_booking'])) {
        if (!Csrf::verify($_POST['csrf_token'] ?? null)) {
            $bookingFallbackResult = [
                'ok'    => false,
                'error' => "Xavfsizlik tekshiruvi (CSRF token) muvaffaqiyatsiz tugadi. Sahifani yangilab qayta urinib ko'ring.",
            ];
        } else {
            $bookingFallbackResult = $bookingController->store($_POST);
        }
    }

    $services = $catalog->getServices();
    $destinations = $catalog->getDestinations();
    $packages = $catalog->getPackages();
    $adviceList = $catalog->getAdviceList();
} catch (Throwable $e) {
    $dbError = "Ma'lumotlar bazasiga ulanib bo'lmadi. Iltimos, XAMPP da MySQL serveri yoqilganligini tekshiring.";
}
?>
<!DOCTYPE html>
<html lang="uz">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>YO'LCHI | O'zbekiston bo'ylab sayohat</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

    <header class="header">
        <div class="brand">
            <a href="#intro" class="logo-container">
                <img src="images/logo.jpg" alt="YO'LCHI logotipi" class="logo-img">
            </a>
            <h1>YO'LCHI - O'zbekiston bo'ylab sayohat</h1>
        </div>
        <nav>
            <ul>
                <li><a href="#intro">Bosh sahifa</a></li>
                <li><a href="#services">Xizmatlar</a></li>
                <li><a href="#destinations">Manzillar</a></li>
                <li><a href="#packages">Sayohat paketlari</a></li>
                <li><a href="#advice">Maslahatlar</a></li>
                <li><a href="#booking">Band qilish</a></li>
                <li><a href="#contact">Bog'lanish</a></li>
            </ul>
        </nav>
    </header>

    <main>
        <?php if ($dbError !== null): ?>
            <div class="db-alert">
                <strong>Diqqat:</strong> <?= e($dbError) ?>
            </div>
        <?php endif; ?>

        <!-- 1. BOSH SAHIFA / BIZ HAQIMIZDA -->
        <article id="intro">
            <h2>Biz haqimizda</h2>
            <p>
                YO'LCHI — O'zbekiston bo'ylab sayohat va ichki turizm xizmatlarini taklif qiluvchi platforma.
                Biz yurtdoshlarimizga mamlakatimizning go'zal tabiati, tarixiy shaharlari va diqqatga sazovor
                joylarini kashf etishga yordam beramiz.
            </p>
            <div class="hero-actions">
                <a href="#destinations" class="btn">Manzillarni ko'rish</a>
                <a href="#booking" class="btn btn-outline">Sayohat band qilish</a>
            </div>
            <figure>
                <img src="images/uzbekistan.jpg" alt="O'zbekiston manzarasi">
                <figcaption>YO'LCHI BILAN YANGI YO'L, SAYOHAT QILIB XURSAND BO'L</figcaption>
            </figure>
        </article>

        <!-- 2. XIZMATLAR -->
        <section id="services">
            <h2>Bizning xizmatlarimiz</h2>
            <p class="section-subtitle">Kerakli xizmat turini tanlab, sayohatingizni oson rejalashtiring:</p>
            <div class="services-grid">
                <?php foreach ($services as $service): ?>
                    <article class="service-card" data-service-id="<?= (int) $service['id'] ?>" data-service="<?= e($service['title']) ?>">
                        <h3><?= e($service['title']) ?></h3>
                        <span class="dest-meta">+<?= e(formatPrice((int) $service['price'])) ?> / kishi</span>
                        <p><?= e($service['short_desc']) ?></p>
                        <div class="service-extra">
                            <?= e($service['full_desc']) ?>
                        </div>
                        <div class="card-actions">
                            <button type="button" class="btn-small toggle-service-btn">Batafsil</button>
                            <button type="button" class="btn-small btn-gold select-service-btn">Tanlash</button>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        </section>

        <!-- 3. MANZILLAR -->
        <section id="destinations">
            <h2>O'zbekistonning mashhur sayohat manzillari</h2>

            <div class="filter-bar">
                <div class="filter-buttons">
                    <button type="button" class="filter-btn active" data-filter="all">Barchasi</button>
                    <button type="button" class="filter-btn" data-filter="tarixiy">Tarixiy shaharlar</button>
                    <button type="button" class="filter-btn" data-filter="tabiat">Tabiat va tog'lar</button>
                </div>
                <input type="text" id="destinationSearch" placeholder="Shahar nomini qidiring...">
            </div>

            <div class="destinations-grid" id="destinationsGrid">
                <?php foreach ($destinations as $dest): ?>
                    <article
                        class="destination-card"
                        data-id="<?= (int) $dest['id'] ?>"
                        data-category="<?= e($dest['category']) ?>"
                        data-name="<?= e($dest['name']) ?>"
                        data-days="<?= e($dest['days']) ?>"
                        data-price="<?= e(formatPrice((int) $dest['price'])) ?>"
                        data-seats="<?= (int) $dest['max_seats'] ?>"
                        data-details="<?= e($dest['full_desc']) ?>"
                    >
                        <h3><?= e($dest['name']) ?></h3>
                        <p><?= e($dest['short_desc']) ?></p>
                        <span class="dest-meta"><?= e($dest['days']) ?> • <?= e(formatPrice((int) $dest['price'])) ?> dan • <?= (int) $dest['max_seats'] ?> o'rin</span>
                        <figure>
                            <img src="<?= e($dest['image_path']) ?>" alt="<?= e($dest['name']) ?> shahri">
                        </figure>
                        <div class="card-actions">
                            <button type="button" class="btn-small details-btn">Batafsil</button>
                            <button type="button" class="btn-small btn-gold choose-dest-btn">Tanlash</button>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
            <p id="noDestinationsMsg" class="empty-msg hidden">Bu so'rov bo'yicha manzil topilmadi.</p>
        </section>

        <!-- 4. SAYOHAT PAKETLARI -->
        <section id="packages">
            <h2>Sayohat paketlari</h2>
            <div class="packages-grid">
                <?php foreach ($packages as $pkg): ?>
                    <?php $features = explode('|', $pkg['features']); ?>
                    <article class="package-card" data-package-id="<?= (int) $pkg['id'] ?>" data-package="<?= e($pkg['name']) ?>" data-price="<?= (int) $pkg['price'] ?>">
                        <h3><?= e($pkg['title']) ?></h3>
                        <p class="price-tag"><?= e(formatPrice((int) $pkg['price'])) ?> / kishi</p>
                        <p><?= e($pkg['description']) ?></p>
                        <ul class="package-list">
                            <?php foreach ($features as $feature): ?>
                                <li><?= e(trim($feature)) ?></li>
                            <?php endforeach; ?>
                        </ul>
                        <button type="button" class="btn btn-gold choose-package-btn">Paketni tanlash</button>
                    </article>
                <?php endforeach; ?>
            </div>
        </section>

        <!-- 5. MASLAHATLAR -->
        <aside id="advice">
            <h2>Sayohatchilar uchun tavsiyalar</h2>
            <p class="section-subtitle">Mavzuni bosing va foydali maslahatni o'qing:</p>
            <ul class="advice-list">
                <?php foreach ($adviceList as $index => $item): ?>
                    <li>
                        <button
                            type="button"
                            class="advice-btn <?= $index === 0 ? 'active' : '' ?>"
                            data-title="<?= e($item['title']) ?>"
                            data-content="<?= e($item['content']) ?>"
                        >
                            <?= e($item['title']) ?>
                        </button>
                    </li>
                <?php endforeach; ?>
            </ul>
            <?php if (!empty($adviceList)): ?>
                <div id="adviceBox" class="advice-box">
                    <h3 id="adviceTitle"><?= e($adviceList[0]['title']) ?></h3>
                    <p id="adviceText"><?= e($adviceList[0]['content']) ?></p>
                </div>
            <?php endif; ?>
        </aside>

        <!-- 6. SAYOHAT BAND QILISH FORMASI -->
        <section id="booking">
            <h2>Sayohat band qilish</h2>
            <p class="section-subtitle">Ma'lumotlaringizni qoldiring — buyurtma ma'lumotlar bazasiga saqlanadi.</p>

            <form id="bookingForm" class="booking-form" method="POST" action="#booking">
                <?= Csrf::field() ?>
                <div class="form-group">
                    <label for="fullName">Ism-familiyangiz</label>
                    <input type="text" id="fullName" name="full_name" placeholder="Masalan: Ali Valiyev" required>
                </div>

                <div class="form-group">
                    <label for="phone">Telefon raqamingiz</label>
                    <input type="tel" id="phone" name="phone" placeholder="+998 90 123 45 67" required>
                </div>

                <div class="form-group">
                    <label for="destSelect">Manzil</label>
                    <select id="destSelect" name="destination_id" required>
                        <?php foreach ($destinations as $dest): ?>
                            <option value="<?= (int) $dest['id'] ?>"><?= e($dest['name']) ?> (<?= (int) $dest['max_seats'] ?> o'rin)</option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="packageSelect">Sayohat paketi</label>
                    <select id="packageSelect" name="package_id" required>
                        <?php foreach ($packages as $pkg): ?>
                            <option
                                value="<?= (int) $pkg['id'] ?>"
                                data-name="<?= e($pkg['name']) ?>"
                                data-price="<?= (int) $pkg['price'] ?>"
                                <?= $pkg['name'] === 'Standart' ? 'selected' : '' ?>
                            >
                                <?= e($pkg['name']) ?> (<?= e(formatPrice((int) $pkg['price'])) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="serviceSelect">Asosiy xizmat turi</label>
                    <select id="serviceSelect" name="service_id" required>
                        <?php foreach ($services as $service): ?>
                            <option value="<?= (int) $service['id'] ?>" data-price="<?= (int) $service['price'] ?>">
                                <?= e($service['title']) ?> (+<?= e(formatPrice((int) $service['price'])) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="travelDate">Sayohat sanasi</label>
                    <input type="date" id="travelDate" name="travel_date" min="<?= e($todayDate) ?>" value="<?= e($defaultTravelDate) ?>" required>
                </div>

                <div class="form-group">
                    <label for="peopleCount">Sayohatchilar soni (1–50)</label>
                    <input type="number" id="peopleCount" name="people_count" min="1" max="50" step="1" value="1" required>
                </div>

                <div class="form-group full-width">
                    <label for="notes">Qo'shimcha izoh (ixtiyoriy)</label>
                    <textarea id="notes" name="notes" rows="3" placeholder="Sana yoki maxsus istaklaringizni yozing..."></textarea>
                </div>

                <div class="form-footer full-width">
                    <div class="total-price-box">
                        Taxminiy jami narx (paket + xizmat): <strong id="totalPrice">1 600 000 so'm</strong>
                    </div>
                    <button type="submit" name="submit_booking" value="1" class="btn">Buyurtma berish</button>
                </div>
            </form>

            <div id="bookingResult" class="booking-result <?= $bookingFallbackResult === null ? 'hidden' : ($bookingFallbackResult['ok'] ? '' : 'booking-error') ?>">
                <?php if ($bookingFallbackResult !== null): ?>
                    <?php if ($bookingFallbackResult['ok']): ?>
                        <?php $b = $bookingFallbackResult['booking']; ?>
                        <h3>Buyurtma #<?= (int) $b['id'] ?> muvaffaqiyatli saqlandi!</h3>
                        <p>
                            <?= e($b['full_name']) ?> (<?= e($b['phone']) ?>), siz <?= e($b['destination']) ?> manziliga
                            <?= e($b['travel_date']) ?> sanasi uchun <?= e($b['package']) ?> paketi
                            (<?= e($b['service']) ?>, <?= (int) $b['people_count'] ?> kishi) buyurtma berdingiz.
                            Jami narx: <?= e($b['total_price_formatted']) ?>.
                        </p>
                    <?php else: ?>
                        <h3>Xatolik</h3>
                        <p><?= e($bookingFallbackResult['error']) ?></p>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </section>
    </main>

    <!-- MANZIL HAQIDA BATAFSIL MODAL OYNASI -->
    <div id="destModal" class="modal hidden" role="dialog" aria-modal="true" aria-labelledby="modalTitle">
        <div class="modal-content">
            <button type="button" id="closeModalBtn" class="modal-close" aria-label="Yopish">&times;</button>
            <h3 id="modalTitle">Manzil nomi</h3>
            <p id="modalMeta" class="modal-meta"></p>
            <p id="modalDetails"></p>
            <div class="modal-actions">
                <button type="button" id="modalSelectBtn" class="btn btn-gold">Shu manzilni tanlash</button>
            </div>
        </div>
    </div>

    <footer id="contact">
        <h2>Biz bilan bog'laning</h2>
        <p>Manzil: O'zbekiston</p>
        <p>Telefon: <a href="tel:+998979830919">+998 97 983 09 19</a></p>
        <p>Email: <a href="mailto:info@yolchi.uz">info@yolchi.uz</a></p>
        <p><a href="admin.php">Admin panel (Buyurtmalarni boshqarish)</a></p>
        <p>&copy; 2026 YO'LCHI. Barcha huquqlar himoyalangan.</p>
    </footer>

    <script src="script.js"></script>
</body>
</html>
