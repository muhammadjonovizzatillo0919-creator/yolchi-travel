<?php
session_start();

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/functions.php';

$error = null;
$success = null;
$bookings = [];
$pdo = null;

try {
    $pdo = getDbConnection();

    // Chiqish (Logout)
    if (isset($_GET['logout'])) {
        session_destroy();
        header('Location: admin.php');
        exit;
    }

    // Kirish (Login)
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login_submit'])) {
        $username = trim((string) ($_POST['username'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');

        $stmt = $pdo->prepare("SELECT id, username, password_hash FROM admins WHERE username = ?");
        $stmt->execute([$username]);
        $admin = $stmt->fetch();

        if ($admin && password_verify($password, $admin['password_hash'])) {
            $_SESSION['admin_id'] = (int) $admin['id'];
            $_SESSION['admin_username'] = $admin['username'];
            header('Location: admin.php');
            exit;
        } else {
            $error = "Login yoki parol noto'g'ri.";
        }
    }

    // Agar admin tizimga kirgan bo'lsa, buyurtmalarni boshqarish amallari
    if (!empty($_SESSION['admin_id'])) {
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
            $bookingId = (int) ($_POST['booking_id'] ?? 0);
            $newStatus = (string) ($_POST['status'] ?? '');
            $allowedStatuses = ['Yangi', 'Tasdiqlandi', 'Bekor qilindi'];

            if ($bookingId > 0 && in_array($newStatus, $allowedStatuses, true)) {
                $stmt = $pdo->prepare("UPDATE bookings SET status = ? WHERE id = ?");
                $stmt->execute([$newStatus, $bookingId]);
                $success = "Buyurtma #$bookingId holati yangilandi.";
            }
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_booking'])) {
            $bookingId = (int) ($_POST['booking_id'] ?? 0);
            if ($bookingId > 0) {
                $stmt = $pdo->prepare("DELETE FROM bookings WHERE id = ?");
                $stmt->execute([$bookingId]);
                $success = "Buyurtma #$bookingId o'chirildi.";
            }
        }

        $bookings = getAllBookings($pdo);
    }
} catch (Throwable $e) {
    $error = "Ma'lumotlar bazasi bilan bog'lanib bo'lmadi. XAMPP da MySQL yoqilganligini tekshiring.";
}

$totalBookings = count($bookings);
$newBookings = 0;
$totalTravelers = 0;
foreach ($bookings as $b) {
    if ($b['status'] === 'Yangi') {
        $newBookings++;
    }
    $totalTravelers += (int) $b['people_count'];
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
                <?php if (!empty($_SESSION['admin_id'])): ?>
                    <li><a href="admin.php?logout=1">Chiqish (<?= e($_SESSION['admin_username']) ?>)</a></li>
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

        <?php if (empty($_SESSION['admin_id'])): ?>
            <section class="admin-login-box">
                <h2>Tizimga kirish</h2>
                <p class="section-subtitle">Buyurtmalarni ko'rish va boshqarish uchun admin hisobiga kiring.</p>
                <form method="POST" action="admin.php" class="booking-form" style="grid-template-columns: 1fr;">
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
                        <strong><?= $totalBookings ?></strong>
                    </div>
                    <div class="stat-card">
                        <span>Yangi buyurtmalar</span>
                        <strong><?= $newBookings ?></strong>
                    </div>
                    <div class="stat-card">
                        <span>Jami sayohatchilar</span>
                        <strong><?= $totalTravelers ?></strong>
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
                                            <form method="POST" action="admin.php" class="inline-form">
                                                <input type="hidden" name="booking_id" value="<?= (int) $row['id'] ?>">
                                                <select name="status">
                                                    <option value="Yangi" <?= $row['status'] === 'Yangi' ? 'selected' : '' ?>>Yangi</option>
                                                    <option value="Tasdiqlandi" <?= $row['status'] === 'Tasdiqlandi' ? 'selected' : '' ?>>Tasdiqlandi</option>
                                                    <option value="Bekor qilindi" <?= $row['status'] === 'Bekor qilindi' ? 'selected' : '' ?>>Bekor qilindi</option>
                                                </select>
                                                <button type="submit" name="update_status" value="1" class="btn-small">Saqlash</button>
                                                <button type="submit" name="delete_booking" value="1" class="btn-small btn-danger" onclick="return confirm('Buyurtmani o\'chirmoqchimisiz?')">O'chirish</button>
                                            </form>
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
