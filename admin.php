<?php
session_start();

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/functions.php';

$error = null;
$success = null;
$activeTab = isset($_GET['tab']) ? (string) $_GET['tab'] : 'bookings';
if (!in_array($activeTab, ['bookings', 'destinations', 'packages', 'services'], true)) {
    $activeTab = 'bookings';
}

$searchQuery = isset($_GET['q']) ? trim((string) $_GET['q']) : '';
$statusFilter = isset($_GET['status']) ? (string) $_GET['status'] : 'all';

$bookings = [];
$destinations = [];
$packages = [];
$services = [];
$stats = ['total_bookings' => 0, 'new_bookings' => 0, 'total_travelers' => 0];
$isLoggedIn = false;
$adminUsername = '';

$editDest = null;
$editPkg = null;
$editSrv = null;

try {
    $database = new Database();
    $pdo = $database->getConnection();
    $adminController = new AdminController($pdo);
    $catalog = new TravelCatalog($pdo);

    if (isset($_GET['logout'])) {
        $adminController->logout();
        header('Location: admin.php');
        exit;
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $actionResult = $adminController->handlePost($_POST);
        if (!empty($actionResult['redirect'])) {
            header('Location: ' . $actionResult['redirect']);
            exit;
        }
        if (!empty($actionResult['status'])) {
            http_response_code((int) $actionResult['status']);
        }
        if (!empty($actionResult['tab'])) {
            $activeTab = $actionResult['tab'];
        }
        $error = $actionResult['error'] ?? null;
        $success = $actionResult['success'] ?? null;
    }

    $isLoggedIn = $adminController->isLoggedIn();
    $adminUsername = $adminController->getUsername();

    if ($isLoggedIn) {
        $dashboard = $adminController->getDashboardData($searchQuery, $statusFilter);
        $bookings = $dashboard['bookings'];
        $stats = $dashboard['stats'];
        $destinations = $dashboard['destinations'];
        $packages = $dashboard['packages'];
        $services = $dashboard['services'];

        if (isset($_GET['edit_dest'])) {
            $editDest = $catalog->findDestinationById((int) $_GET['edit_dest']);
            $activeTab = 'destinations';
        }
        if (isset($_GET['edit_pkg'])) {
            $editPkg = $catalog->findPackageById((int) $_GET['edit_pkg']);
            $activeTab = 'packages';
        }
        if (isset($_GET['edit_srv'])) {
            $editSrv = $catalog->findServiceById((int) $_GET['edit_srv']);
            $activeTab = 'services';
        }
    }
} catch (Throwable $e) {
    http_response_code(500);
    $error = "Ma'lumotlar bazasi bilan bog'lanib bo'lmadi. XAMPP da MySQL yoqilganligini tekshiring.";
}
?>
<!DOCTYPE html>
<html lang="uz">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Panel | YO'LCHI</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <header class="header">
        <div class="brand">
            <a href="index.php" class="logo-container">
                <img src="images/logo.jpg" alt="YO'LCHI logotipi" class="logo-img">
            </a>
            <h1>YO'LCHI - Admin Panel</h1>
        </div>
        <nav>
            <ul>
                <li><a href="index.php">Saytga qaytish</a></li>
                <?php if ($isLoggedIn): ?>
                    <li><a href="admin.php?logout=1">Chiqish (<?= e($adminUsername) ?>)</a></li>
                <?php endif; ?>
            </ul>
        </nav>
    </header>

    <main>
        <?php if ($error !== null): ?>
            <div class="db-alert"><?= e($error) ?></div>
        <?php endif; ?>

        <?php if ($success !== null): ?>
            <div class="booking-result" style="margin-bottom: 20px;"><?= e($success) ?></div>
        <?php endif; ?>

        <?php if (!$isLoggedIn): ?>
            <section class="admin-login-box">
                <h2>Tizimga kirish</h2>
                <p class="section-subtitle">Buyurtmalar va katalogni boshqarish uchun admin hisobiga kiring.</p>
                <form method="POST" action="admin.php" class="booking-form" style="grid-template-columns: 1fr;">
                    <?= Csrf::field() ?>
                    <div class="form-group">
                        <label for="username">Foydalanuvchi nomi</label>
                        <input type="text" id="username" name="username" placeholder="admin" required>
                    </div>
                    <div class="form-group">
                        <label for="password">Parol</label>
                        <input type="password" id="password" name="password" placeholder="••••••" required>
                    </div>
                    <div>
                        <button type="submit" name="login_submit" value="1" class="btn">Kirish</button>
                    </div>
                </form>
                <p class="admin-hint">Standart kirish: <strong>admin</strong> / <strong>admin123</strong> (5 marta xato kirishdan keyin 5 daqiqaga bloklanadi)</p>
            </section>
        <?php else: ?>
            <section>
                <h2>Umumiy statistika</h2>
                <div class="stats-grid">
                    <div class="stat-card">
                        <span>Jami buyurtmalar</span>
                        <strong><?= (int) $stats['total_bookings'] ?></strong>
                    </div>
                    <div class="stat-card">
                        <span>Yangi buyurtmalar</span>
                        <strong><?= (int) $stats['new_bookings'] ?></strong>
                    </div>
                    <div class="stat-card">
                        <span>Faol sayohatchilar</span>
                        <strong><?= (int) $stats['total_travelers'] ?></strong>
                    </div>
                </div>

                <div class="admin-tabs">
                    <a href="admin.php?tab=bookings" class="admin-tab <?= $activeTab === 'bookings' ? 'active' : '' ?>">Buyurtmalar (<?= (int) $stats['total_bookings'] ?>)</a>
                    <a href="admin.php?tab=destinations" class="admin-tab <?= $activeTab === 'destinations' ? 'active' : '' ?>">Manzillar (<?= count($destinations) ?>)</a>
                    <a href="admin.php?tab=packages" class="admin-tab <?= $activeTab === 'packages' ? 'active' : '' ?>">Paketlar (<?= count($packages) ?>)</a>
                    <a href="admin.php?tab=services" class="admin-tab <?= $activeTab === 'services' ? 'active' : '' ?>">Xizmatlar (<?= count($services) ?>)</a>
                </div>
            </section>

            <?php if ($activeTab === 'bookings'): ?>
                <section>
                    <h2>Buyurtmalarni boshqarish va qidirish</h2>
                    <form method="GET" action="admin.php" class="search-row">
                        <input type="hidden" name="tab" value="bookings">
                        <input type="text" name="q" value="<?= e($searchQuery) ?>" placeholder="Ism, telefon, manzil yoki izoh bo'yicha qidirish...">
                        <select name="status">
                            <option value="all" <?= $statusFilter === 'all' ? 'selected' : '' ?>>Barcha holatlar</option>
                            <?php foreach (BookingModel::ALLOWED_STATUSES as $st): ?>
                                <option value="<?= e($st) ?>" <?= $statusFilter === $st ? 'selected' : '' ?>><?= e($st) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <button type="submit" class="btn-small">Qidirish</button>
                        <?php if ($searchQuery !== '' || $statusFilter !== 'all'): ?>
                            <a href="admin.php?tab=bookings" class="btn-small btn-gold">Tozalash</a>
                        <?php endif; ?>
                    </form>

                    <?php if (empty($bookings)): ?>
                        <p>Mos keladigan buyurtmalar topilmadi.</p>
                    <?php else: ?>
                        <div class="table-wrap">
                            <table class="admin-table">
                                <thead>
                                    <tr>
                                        <th>#</th>
                                        <th>Mijoz</th>
                                        <th>Telefon</th>
                                        <th>Manzil / Sana</th>
                                        <th>Paket / Xizmat</th>
                                        <th>Kishi</th>
                                        <th>Jami narx</th>
                                        <th>Holati</th>
                                        <th>Amallar</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($bookings as $row): ?>
                                        <tr>
                                            <td><?= (int) $row['id'] ?></td>
                                            <td>
                                                <strong><?= e($row['full_name']) ?></strong>
                                                <?php if (!empty($row['notes'])): ?>
                                                    <div class="table-note"><?= e($row['notes']) ?></div>
                                                <?php endif; ?>
                                            </td>
                                            <td><?= e($row['phone']) ?></td>
                                            <td>
                                                <?= e($row['destination_name']) ?><br>
                                                <small><?= e($row['travel_date']) ?></small>
                                            </td>
                                            <td>
                                                <?= e($row['package_name']) ?><br>
                                                <small><?= e($row['service_title']) ?></small>
                                            </td>
                                            <td><?= (int) $row['people_count'] ?></td>
                                            <td><?= e(formatPrice((int) $row['total_price'])) ?></td>
                                            <td>
                                                <span class="status-badge status-<?= e(strtolower(str_replace(' ', '-', $row['status']))) ?>">
                                                    <?= e($row['status']) ?>
                                                </span>
                                            </td>
                                            <td>
                                                <div class="inline-form">
                                                    <form method="POST" action="admin.php?tab=bookings" class="inline-form">
                                                        <?= Csrf::field() ?>
                                                        <input type="hidden" name="booking_id" value="<?= (int) $row['id'] ?>">
                                                        <select name="status">
                                                            <?php foreach (BookingModel::ALLOWED_STATUSES as $statusOption): ?>
                                                                <option value="<?= e($statusOption) ?>" <?= $row['status'] === $statusOption ? 'selected' : '' ?>>
                                                                    <?= e($statusOption) ?>
                                                                </option>
                                                            <?php endforeach; ?>
                                                        </select>
                                                        <button type="submit" name="update_status" value="1" class="btn-small">Saqlash</button>
                                                    </form>
                                                    <form method="POST" action="admin.php?tab=bookings" class="inline-form">
                                                        <?= Csrf::field() ?>
                                                        <input type="hidden" name="booking_id" value="<?= (int) $row['id'] ?>">
                                                        <button type="submit" name="delete_booking" value="1" class="btn-small btn-danger" onclick="return confirm('Buyurtmani o\'chirmoqchimisiz?')">O'chirish</button>
                                                    </form>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </section>

            <?php elseif ($activeTab === 'destinations'): ?>
                <section>
                    <h2><?= $editDest ? "Manzilni tahrirlash (#" . (int) $editDest['id'] . ")" : "Yangi manzil qo'shish" ?></h2>
                    <form method="POST" action="admin.php?tab=destinations" class="booking-form">
                        <?= Csrf::field() ?>
                        <?php if ($editDest): ?>
                            <input type="hidden" name="id" value="<?= (int) $editDest['id'] ?>">
                        <?php endif; ?>
                        <div class="form-group">
                            <label>Manzil nomi</label>
                            <input type="text" name="name" value="<?= e($editDest['name'] ?? '') ?>" placeholder="Masalan: Shahrisabz" required>
                        </div>
                        <div class="form-group">
                            <label>Kategoriya</label>
                            <select name="category">
                                <option value="tarixiy" <?= ($editDest['category'] ?? '') === 'tarixiy' ? 'selected' : '' ?>>Tarixiy shahar</option>
                                <option value="tabiat" <?= ($editDest['category'] ?? '') === 'tabiat' ? 'selected' : '' ?>>Tabiat va tog'</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Davomiyligi</label>
                            <input type="text" name="days" value="<?= e($editDest['days'] ?? '') ?>" placeholder="2 kun" required>
                        </div>
                        <div class="form-group">
                            <label>Boshlang'ich narxi (so'm)</label>
                            <input type="number" name="price" min="0" value="<?= e((string) ($editDest['price'] ?? '1000000')) ?>" required>
                        </div>
                        <div class="form-group">
                            <label>Kunlik joylar soni</label>
                            <input type="number" name="max_seats" min="1" value="<?= e((string) ($editDest['max_seats'] ?? '20')) ?>" required>
                        </div>
                        <div class="form-group">
                            <label>Rasm yo'li</label>
                            <input type="text" name="image_path" value="<?= e($editDest['image_path'] ?? 'images/uzbekistan.jpg') ?>" required>
                        </div>
                        <div class="form-group full-width">
                            <label>Qisqa tavsif</label>
                            <input type="text" name="short_desc" value="<?= e($editDest['short_desc'] ?? '') ?>" required>
                        </div>
                        <div class="form-group full-width">
                            <label>To'liq tavsif</label>
                            <textarea name="full_desc" rows="2" required><?= e($editDest['full_desc'] ?? '') ?></textarea>
                        </div>
                        <div class="form-footer full-width">
                            <button type="submit" name="<?= $editDest ? 'update_destination' : 'create_destination' ?>" value="1" class="btn">
                                <?= $editDest ? "O'zgarishlarni saqlash" : "Manzil qo'shish" ?>
                            </button>
                            <?php if ($editDest): ?>
                                <a href="admin.php?tab=destinations" class="btn btn-outline">Bekor qilish</a>
                            <?php endif; ?>
                        </div>
                    </form>
                </section>

                <section>
                    <h2>Mavjud manzillar</h2>
                    <div class="table-wrap">
                        <table class="admin-table">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Nomi</th>
                                    <th>Kategoriya</th>
                                    <th>Kun / Narx</th>
                                    <th>Joylar</th>
                                    <th>Amallar</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($destinations as $dest): ?>
                                    <tr>
                                        <td><?= (int) $dest['id'] ?></td>
                                        <td><strong><?= e($dest['name']) ?></strong><br><small><?= e($dest['short_desc']) ?></small></td>
                                        <td><?= e($dest['category']) ?></td>
                                        <td><?= e($dest['days']) ?> • <?= e(formatPrice((int) $dest['price'])) ?></td>
                                        <td><?= (int) $dest['max_seats'] ?> o'rin</td>
                                        <td>
                                            <div class="inline-form">
                                                <a href="admin.php?tab=destinations&edit_dest=<?= (int) $dest['id'] ?>" class="btn-small btn-gold">Tahrirlash</a>
                                                <form method="POST" action="admin.php?tab=destinations" class="inline-form">
                                                    <?= Csrf::field() ?>
                                                    <input type="hidden" name="id" value="<?= (int) $dest['id'] ?>">
                                                    <button type="submit" name="delete_destination" value="1" class="btn-small btn-danger" onclick="return confirm('Manzilni o\'chirmoqchimisiz?')">O'chirish</button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </section>

            <?php elseif ($activeTab === 'packages'): ?>
                <section>
                    <h2><?= $editPkg ? "Paketni tahrirlash (#" . (int) $editPkg['id'] . ")" : "Yangi paket qo'shish" ?></h2>
                    <form method="POST" action="admin.php?tab=packages" class="booking-form">
                        <?= Csrf::field() ?>
                        <?php if ($editPkg): ?>
                            <input type="hidden" name="id" value="<?= (int) $editPkg['id'] ?>">
                        <?php endif; ?>
                        <div class="form-group">
                            <label>Qisqa nomi</label>
                            <input type="text" name="name" value="<?= e($editPkg['name'] ?? '') ?>" placeholder="Masalan: VIP" required>
                        </div>
                        <div class="form-group">
                            <label>Sarlavha</label>
                            <input type="text" name="title" value="<?= e($editPkg['title'] ?? '') ?>" placeholder="Masalan: VIP paket" required>
                        </div>
                        <div class="form-group">
                            <label>Narxi (so'm / kishi)</label>
                            <input type="number" name="price" min="0" value="<?= e((string) ($editPkg['price'] ?? '2000000')) ?>" required>
                        </div>
                        <div class="form-group">
                            <label>Tavsif</label>
                            <input type="text" name="description" value="<?= e($editPkg['description'] ?? '') ?>" required>
                        </div>
                        <div class="form-group full-width">
                            <label>Imkoniyatlar ("|" belgisi bilan ajrating)</label>
                            <input type="text" name="features" value="<?= e($editPkg['features'] ?? '') ?>" placeholder="Transport|Mehmonxona|Gid" required>
                        </div>
                        <div class="form-footer full-width">
                            <button type="submit" name="<?= $editPkg ? 'update_package' : 'create_package' ?>" value="1" class="btn">
                                <?= $editPkg ? "O'zgarishlarni saqlash" : "Paket qo'shish" ?>
                            </button>
                            <?php if ($editPkg): ?>
                                <a href="admin.php?tab=packages" class="btn btn-outline">Bekor qilish</a>
                            <?php endif; ?>
                        </div>
                    </form>
                </section>

                <section>
                    <h2>Mavjud sayohat paketlari</h2>
                    <div class="table-wrap">
                        <table class="admin-table">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Nomi</th>
                                    <th>Narxi</th>
                                    <th>Tavsif</th>
                                    <th>Amallar</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($packages as $pkg): ?>
                                    <tr>
                                        <td><?= (int) $pkg['id'] ?></td>
                                        <td><strong><?= e($pkg['title']) ?></strong> (<?= e($pkg['name']) ?>)</td>
                                        <td><?= e(formatPrice((int) $pkg['price'])) ?></td>
                                        <td><?= e($pkg['description']) ?></td>
                                        <td>
                                            <div class="inline-form">
                                                <a href="admin.php?tab=packages&edit_pkg=<?= (int) $pkg['id'] ?>" class="btn-small btn-gold">Tahrirlash</a>
                                                <form method="POST" action="admin.php?tab=packages" class="inline-form">
                                                    <?= Csrf::field() ?>
                                                    <input type="hidden" name="id" value="<?= (int) $pkg['id'] ?>">
                                                    <button type="submit" name="delete_package" value="1" class="btn-small btn-danger" onclick="return confirm('Paketni o\'chirmoqchimisiz?')">O'chirish</button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </section>

            <?php elseif ($activeTab === 'services'): ?>
                <section>
                    <h2><?= $editSrv ? "Xizmatni tahrirlash (#" . (int) $editSrv['id'] . ")" : "Yangi xizmat qo'shish" ?></h2>
                    <form method="POST" action="admin.php?tab=services" class="booking-form">
                        <?= Csrf::field() ?>
                        <?php if ($editSrv): ?>
                            <input type="hidden" name="id" value="<?= (int) $editSrv['id'] ?>">
                        <?php endif; ?>
                        <div class="form-group">
                            <label>Xizmat nomi</label>
                            <input type="text" name="title" value="<?= e($editSrv['title'] ?? '') ?>" placeholder="Masalan: Sug'urta xizmati" required>
                        </div>
                        <div class="form-group">
                            <label>Narxi (so'm / kishi)</label>
                            <input type="number" name="price" min="0" value="<?= e((string) ($editSrv['price'] ?? '100000')) ?>" required>
                        </div>
                        <div class="form-group full-width">
                            <label>Qisqa tavsif</label>
                            <input type="text" name="short_desc" value="<?= e($editSrv['short_desc'] ?? '') ?>" required>
                        </div>
                        <div class="form-group full-width">
                            <label>To'liq tavsif</label>
                            <textarea name="full_desc" rows="2" required><?= e($editSrv['full_desc'] ?? '') ?></textarea>
                        </div>
                        <div class="form-footer full-width">
                            <button type="submit" name="<?= $editSrv ? 'update_service' : 'create_service' ?>" value="1" class="btn">
                                <?= $editSrv ? "O'zgarishlarni saqlash" : "Xizmat qo'shish" ?>
                            </button>
                            <?php if ($editSrv): ?>
                                <a href="admin.php?tab=services" class="btn btn-outline">Bekor qilish</a>
                            <?php endif; ?>
                        </div>
                    </form>
                </section>

                <section>
                    <h2>Mavjud xizmatlar</h2>
                    <div class="table-wrap">
                        <table class="admin-table">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Nomi</th>
                                    <th>Narxi</th>
                                    <th>Qisqa tavsif</th>
                                    <th>Amallar</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($services as $srv): ?>
                                    <tr>
                                        <td><?= (int) $srv['id'] ?></td>
                                        <td><strong><?= e($srv['title']) ?></strong></td>
                                        <td><?= e(formatPrice((int) $srv['price'])) ?></td>
                                        <td><?= e($srv['short_desc']) ?></td>
                                        <td>
                                            <div class="inline-form">
                                                <a href="admin.php?tab=services&edit_srv=<?= (int) $srv['id'] ?>" class="btn-small btn-gold">Tahrirlash</a>
                                                <form method="POST" action="admin.php?tab=services" class="inline-form">
                                                    <?= Csrf::field() ?>
                                                    <input type="hidden" name="id" value="<?= (int) $srv['id'] ?>">
                                                    <button type="submit" name="delete_service" value="1" class="btn-small btn-danger" onclick="return confirm('Xizmatni o\'chirmoqchimisiz?')">O'chirish</button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </section>
            <?php endif; ?>
        <?php endif; ?>
    </main>
</body>
</html>
