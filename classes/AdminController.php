<?php
/**
 * AdminController klassi — Login rate limiting, CSRF himoyasi va to'liq CRUD boshqaruvi
 */

class AdminController
{
    private const MAX_LOGIN_ATTEMPTS = 5;
    private const LOCKOUT_SECONDS = 300; // 5 daqiqa

    private PDO $pdo;
    private BookingModel $bookingModel;
    private TravelCatalog $catalog;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
        $this->bookingModel = new BookingModel($pdo);
        $this->catalog = new TravelCatalog($pdo);
    }

    public function isLoggedIn(): bool
    {
        return !empty($_SESSION['admin_id']);
    }

    public function getUsername(): string
    {
        return (string) ($_SESSION['admin_username'] ?? '');
    }

    /**
     * Kirish urinishlari cheklovini tekshiradi va muvaffaqiyatsiz urinishlarni qayd etadi.
     */
    public function login(string $username, string $password): array
    {
        $ip = $this->getClientIp();
        $lockRemaining = $this->getRemainingLockSeconds($ip);

        if ($lockRemaining > 0) {
            return [
                'ok'     => false,
                'status' => 429,
                'error'  => "Juda ko'p noto'g'ri kirish urinishi. Iltimos, " . $lockRemaining . " soniyadan so'ng qayta urinib ko'ring.",
            ];
        }

        $username = trim($username);
        if ($username === '' || $password === '') {
            return ['ok' => false, 'status' => 400, 'error' => "Login va parolni kiriting."];
        }

        $stmt = $this->pdo->prepare("SELECT id, username, password_hash FROM admins WHERE username = ?");
        $stmt->execute([$username]);
        $admin = $stmt->fetch();

        if ($admin && password_verify($password, $admin['password_hash'])) {
            $this->clearLoginAttempts($ip);
            session_regenerate_id(true);
            $_SESSION['admin_id'] = (int) $admin['id'];
            $_SESSION['admin_username'] = $admin['username'];
            Csrf::regenerate();

            return ['ok' => true, 'redirect' => true];
        }

        $attemptsLeft = $this->recordFailedLogin($ip);
        if ($attemptsLeft <= 0) {
            return [
                'ok'     => false,
                'status' => 429,
                'error'  => "Kirish urinishlari limiti tugadi. Hisob 5 daqiqaga vaqtincha bloklandi.",
            ];
        }

        return [
            'ok'     => false,
            'status' => 401,
            'error'  => "Login yoki parol noto'g'ri. Qolgan urinishlar: " . $attemptsLeft . " ta.",
        ];
    }

    public function logout(): void
    {
        $_SESSION = [];
        session_destroy();
    }

    /**
     * Admin paneldagi barcha POST amallarni CSRF tekshiruvi bilan boshqaradi.
     */
    public function handlePost(array $post): array
    {
        if (!Csrf::verify($post['csrf_token'] ?? null)) {
            return [
                'status' => 403,
                'error'  => "Xavfsizlik tekshiruvi (CSRF token) muvaffaqiyatsiz tugadi. Sahifani yangilab qayta urinib ko'ring.",
            ];
        }

        if (isset($post['login_submit'])) {
            $result = $this->login((string) ($post['username'] ?? ''), (string) ($post['password'] ?? ''));
            if (!empty($result['ok'])) {
                return ['redirect' => 'admin.php'];
            }
            return ['status' => $result['status'] ?? 401, 'error' => $result['error']];
        }

        if (!$this->isLoggedIn()) {
            return ['status' => 401, 'error' => "Bu amalni bajarish uchun avval tizimga kiring."];
        }

        // 1. Buyurtmalar amallari
        if (isset($post['update_status'])) {
            $bookingId = (int) ($post['booking_id'] ?? 0);
            $newStatus = (string) ($post['status'] ?? '');

            if ($bookingId > 0 && in_array($newStatus, BookingModel::ALLOWED_STATUSES, true)) {
                $this->bookingModel->updateStatus($bookingId, $newStatus);
                return ['success' => "Buyurtma #$bookingId holati yangilandi.", 'tab' => 'bookings'];
            }
            return ['error' => "Buyurtma holatini yangilab bo'lmadi.", 'tab' => 'bookings'];
        }

        if (isset($post['delete_booking'])) {
            $bookingId = (int) ($post['booking_id'] ?? 0);
            if ($this->bookingModel->delete($bookingId)) {
                return ['success' => "Buyurtma #$bookingId o'chirildi.", 'tab' => 'bookings'];
            }
            return ['error' => "Buyurtmani o'chirib bo'lmadi.", 'tab' => 'bookings'];
        }

        // 2. Manzillar CRUD
        if (isset($post['create_destination']) || isset($post['update_destination'])) {
            $id = (int) ($post['id'] ?? 0);
            $name = trim((string) ($post['name'] ?? ''));
            $category = (string) ($post['category'] ?? 'tarixiy');
            $shortDesc = trim((string) ($post['short_desc'] ?? ''));
            $fullDesc = trim((string) ($post['full_desc'] ?? ''));
            $days = trim((string) ($post['days'] ?? ''));
            $price = filter_var($post['price'] ?? null, FILTER_VALIDATE_INT);
            $maxSeats = filter_var($post['max_seats'] ?? null, FILTER_VALIDATE_INT);
            $imagePath = trim((string) ($post['image_path'] ?? 'images/uzbekistan.jpg'));

            if ($name === '' || $shortDesc === '' || $fullDesc === '' || $days === '' || !in_array($category, ['tarixiy', 'tabiat'], true) || $price === false || $price < 0 || $maxSeats === false || $maxSeats < 1) {
                return ['error' => "Manzil ma'lumotlarini to'g'ri va to'liq kiriting.", 'tab' => 'destinations'];
            }
            if ($imagePath === '') {
                $imagePath = 'images/uzbekistan.jpg';
            }

            if (isset($post['create_destination'])) {
                $newId = $this->catalog->createDestination($name, $category, $shortDesc, $fullDesc, $days, $price, $maxSeats, $imagePath);
                return ['success' => "Yangi manzil (#$newId - $name) qo'shildi.", 'tab' => 'destinations'];
            }

            if ($id > 0) {
                $this->catalog->updateDestination($id, $name, $category, $shortDesc, $fullDesc, $days, $price, $maxSeats, $imagePath);
                return ['success' => "Manzil #$id yangilandi.", 'tab' => 'destinations'];
            }
            return ['error' => "Manzil topilmadi.", 'tab' => 'destinations'];
        }

        if (isset($post['delete_destination'])) {
            $id = (int) ($post['id'] ?? 0);
            try {
                if ($id > 0 && $this->catalog->deleteDestination($id)) {
                    return ['success' => "Manzil #$id o'chirildi.", 'tab' => 'destinations'];
                }
                return ['error' => "Manzilni o'chirib bo'lmadi.", 'tab' => 'destinations'];
            } catch (PDOException $e) {
                return ['error' => "Bu manzilga bog'langan buyurtmalar mavjudligi sababli o'chirib bo'lmaydi.", 'tab' => 'destinations'];
            }
        }

        // 3. Paketlar CRUD
        if (isset($post['create_package']) || isset($post['update_package'])) {
            $id = (int) ($post['id'] ?? 0);
            $name = trim((string) ($post['name'] ?? ''));
            $title = trim((string) ($post['title'] ?? ''));
            $price = filter_var($post['price'] ?? null, FILTER_VALIDATE_INT);
            $description = trim((string) ($post['description'] ?? ''));
            $features = trim((string) ($post['features'] ?? ''));

            if ($name === '' || $title === '' || $description === '' || $features === '' || $price === false || $price < 0) {
                return ['error' => "Paket ma'lumotlarini to'g'ri va to'liq kiriting.", 'tab' => 'packages'];
            }

            if (isset($post['create_package'])) {
                $newId = $this->catalog->createPackage($name, $title, $price, $description, $features);
                return ['success' => "Yangi paket (#$newId - $title) qo'shildi.", 'tab' => 'packages'];
            }

            if ($id > 0) {
                $this->catalog->updatePackage($id, $name, $title, $price, $description, $features);
                return ['success' => "Paket #$id yangilandi.", 'tab' => 'packages'];
            }
            return ['error' => "Paket topilmadi.", 'tab' => 'packages'];
        }

        if (isset($post['delete_package'])) {
            $id = (int) ($post['id'] ?? 0);
            try {
                if ($id > 0 && $this->catalog->deletePackage($id)) {
                    return ['success' => "Paket #$id o'chirildi.", 'tab' => 'packages'];
                }
                return ['error' => "Paketni o'chirib bo'lmadi.", 'tab' => 'packages'];
            } catch (PDOException $e) {
                return ['error' => "Bu paketga bog'langan buyurtmalar mavjudligi sababli o'chirib bo'lmaydi.", 'tab' => 'packages'];
            }
        }

        // 4. Xizmatlar CRUD
        if (isset($post['create_service']) || isset($post['update_service'])) {
            $id = (int) ($post['id'] ?? 0);
            $title = trim((string) ($post['title'] ?? ''));
            $price = filter_var($post['price'] ?? null, FILTER_VALIDATE_INT);
            $shortDesc = trim((string) ($post['short_desc'] ?? ''));
            $fullDesc = trim((string) ($post['full_desc'] ?? ''));

            if ($title === '' || $shortDesc === '' || $fullDesc === '' || $price === false || $price < 0) {
                return ['error' => "Xizmat ma'lumotlarini to'g'ri va to'liq kiriting.", 'tab' => 'services'];
            }

            if (isset($post['create_service'])) {
                $newId = $this->catalog->createService($title, $price, $shortDesc, $fullDesc);
                return ['success' => "Yangi xizmat (#$newId - $title) qo'shildi.", 'tab' => 'services'];
            }

            if ($id > 0) {
                $this->catalog->updateService($id, $title, $price, $shortDesc, $fullDesc);
                return ['success' => "Xizmat #$id yangilandi.", 'tab' => 'services'];
            }
            return ['error' => "Xizmat topilmadi.", 'tab' => 'services'];
        }

        if (isset($post['delete_service'])) {
            $id = (int) ($post['id'] ?? 0);
            try {
                if ($id > 0 && $this->catalog->deleteService($id)) {
                    return ['success' => "Xizmat #$id o'chirildi.", 'tab' => 'services'];
                }
                return ['error' => "Xizmatni o'chirib bo'lmadi.", 'tab' => 'services'];
            } catch (PDOException $e) {
                return ['error' => "Bu xizmatga bog'langan buyurtmalar mavjudligi sababli o'chirib bo'lmaydi.", 'tab' => 'services'];
            }
        }

        return [];
    }

    /**
     * Admin panel uchun barcha bo'limlar ma'lumotlarini oladi.
     */
    public function getDashboardData(string $search = '', string $statusFilter = 'all'): array
    {
        $bookings = $this->bookingModel->getAll($search, $statusFilter);
        $allBookings = ($search === '' && $statusFilter === 'all') ? $bookings : $this->bookingModel->getAll();
        $stats = $this->bookingModel->calculateStats($allBookings);

        return [
            'bookings'     => $bookings,
            'stats'        => $stats,
            'destinations' => $this->catalog->getDestinations(),
            'packages'     => $this->catalog->getPackages(),
            'services'     => $this->catalog->getServices(),
        ];
    }

    private function getClientIp(): string
    {
        return (string) ($_SERVER['REMOTE_ADDR'] ?? '127.0.0.1');
    }

    private function getRemainingLockSeconds(string $ip): int
    {
        $stmt = $this->pdo->prepare("SELECT attempts, locked_until FROM login_attempts WHERE ip_address = ?");
        $stmt->execute([$ip]);
        $row = $stmt->fetch();

        if (!$row || empty($row['locked_until'])) {
            return 0;
        }

        $lockedUntilTs = strtotime($row['locked_until']);
        $now = time();
        if ($lockedUntilTs !== false && $lockedUntilTs > $now) {
            return $lockedUntilTs - $now;
        }

        // Bloklash muddati tugagan bo'lsa, qayta nollaymiz
        $this->clearLoginAttempts($ip);
        return 0;
    }

    private function recordFailedLogin(string $ip): int
    {
        $stmt = $this->pdo->prepare("SELECT attempts FROM login_attempts WHERE ip_address = ?");
        $stmt->execute([$ip]);
        $row = $stmt->fetch();

        $attempts = $row ? ((int) $row['attempts'] + 1) : 1;
        $lockedUntil = $attempts >= self::MAX_LOGIN_ATTEMPTS
            ? date('Y-m-d H:i:s', time() + self::LOCKOUT_SECONDS)
            : null;

        if ($row) {
            $upd = $this->pdo->prepare("UPDATE login_attempts SET attempts = ?, locked_until = ? WHERE ip_address = ?");
            $upd->execute([$attempts, $lockedUntil, $ip]);
        } else {
            $ins = $this->pdo->prepare("INSERT INTO login_attempts (ip_address, attempts, locked_until) VALUES (?, ?, ?)");
            $ins->execute([$ip, $attempts, $lockedUntil]);
        }

        return max(0, self::MAX_LOGIN_ATTEMPTS - $attempts);
    }

    private function clearLoginAttempts(string $ip): void
    {
        $stmt = $this->pdo->prepare("DELETE FROM login_attempts WHERE ip_address = ?");
        $stmt->execute([$ip]);
    }
}
