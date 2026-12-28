<?php
session_start();

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/functions.php';

$error = null;
$success = null;
$bookings = [];
$stats = ['total_bookings' => 0, 'new_bookings' => 0, 'total_travelers' => 0];
$isLoggedIn = false;
$adminUsername = '';

try {
    $database = new Database();
    $pdo = $database->getConnection();
    $adminController = new AdminController($pdo);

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
        $error = $actionResult['error'] ?? null;
        $success = $actionResult['success'] ?? null;
    }

    $isLoggedIn = $adminController->isLoggedIn();
    $adminUsername = $adminController->getUsername();

    if ($isLoggedIn) {
        $dashboard = $adminController->getDashboardData();
        $bookings = $dashboard['bookings'];
        $stats = $dashboard['stats'];
    }
} catch (Throwable $e) {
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
                <p class="section-subtitle">Buyurtmalarni ko'rish va boshqarish uchun admin hisobiga kiring.</p>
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
                <p class="admin-hint">Standart kirish: <strong>admin</strong> / <strong>admin123</strong></p>
            </section>
        <?php else: ?>
            <section>
                <h2>Buyurtmalar statistikasi</h2>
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
                        <span>Jami sayohatchilar</span>
                        <strong><?= (int) $stats['total_travelers'] ?></strong>
                    </div>
                </div>
            </section>

            <section>
                <h2>Kelib tushgan buyurtmalar</h2>
                <?php if (empty($bookings)): ?>
                    <p>Hozircha buyurtmalar mavjud emas.</p>
                <?php else: ?>
                    <div class="table-wrap">
                        <table class="admin-table">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Mijoz</th>
                                    <th>Telefon</th>
                                    <th>Manzil</th>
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
                                        <td><?= e($row['destination_name']) ?></td>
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
                                                <form method="POST" action="admin.php" class="inline-form">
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
                                                <form method="POST" action="admin.php" class="inline-form">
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
        <?php endif; ?>
    </main>
</body>
</html>
