<?php
/**
 * AdminController klassi — Admin autentifikatsiyasi, CSRF himoyasi va buyurtmalarni boshqarish
 */

class AdminController
{
    private PDO $pdo;
    private BookingModel $bookingModel;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
        $this->bookingModel = new BookingModel($pdo);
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
     * Admin login jarayoni.
     */
    public function login(string $username, string $password): array
    {
        $username = trim($username);

        $stmt = $this->pdo->prepare("SELECT id, username, password_hash FROM admins WHERE username = ?");
        $stmt->execute([$username]);
        $admin = $stmt->fetch();

        if ($admin && password_verify($password, $admin['password_hash'])) {
            session_regenerate_id(true);
            $_SESSION['admin_id'] = (int) $admin['id'];
            $_SESSION['admin_username'] = $admin['username'];
            Csrf::regenerate();

            return ['ok' => true, 'redirect' => true];
        }

        return ['ok' => false, 'error' => "Login yoki parol noto'g'ri."];
    }

    /**
     * Admin tizimdan chiqishi.
     */
    public function logout(): void
    {
        $_SESSION = [];
        session_destroy();
    }

    /**
     * Admin paneldagi barcha POST so'rovlarini CSRF tekshiruvi bilan boshqaradi.
     */
    public function handlePost(array $post): array
    {
        // Har bir POST amalida CSRF tokenni majburiy tekshiramiz
        if (!Csrf::verify($post['csrf_token'] ?? null)) {
            return ['error' => "Xavfsizlik tekshiruvi (CSRF token) muvaffaqiyatsiz tugadi. Sahifani yangilab qayta urinib ko'ring."];
        }

        if (isset($post['login_submit'])) {
            $result = $this->login((string) ($post['username'] ?? ''), (string) ($post['password'] ?? ''));
            if ($result['ok']) {
                return ['redirect' => 'admin.php'];
            }
            return ['error' => $result['error']];
        }

        if (!$this->isLoggedIn()) {
            return ['error' => "Bu amalni bajarish uchun avval tizimga kiring."];
        }

        if (isset($post['update_status'])) {
            $bookingId = (int) ($post['booking_id'] ?? 0);
            $newStatus = (string) ($post['status'] ?? '');

            if ($bookingId > 0 && in_array($newStatus, BookingModel::ALLOWED_STATUSES, true)) {
                $this->bookingModel->updateStatus($bookingId, $newStatus);
                return ['success' => "Buyurtma #$bookingId holati yangilandi."];
            }
            return ['error' => "Buyurtma holatini yangilab bo'lmadi."];
        }

        if (isset($post['delete_booking'])) {
            $bookingId = (int) ($post['booking_id'] ?? 0);
            if ($this->bookingModel->delete($bookingId)) {
                return ['success' => "Buyurtma #$bookingId o'chirildi."];
            }
            return ['error' => "Buyurtmani o'chirib bo'lmadi."];
        }

        return [];
    }

    /**
     * Admin panel jadvali va statistikasi uchun ma'lumotlarni qaytaradi.
     */
    public function getDashboardData(): array
    {
        $bookings = $this->bookingModel->getAll();
        $stats = $this->bookingModel->calculateStats($bookings);

        return [
            'bookings' => $bookings,
            'stats'    => $stats,
        ];
    }
}
