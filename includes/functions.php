<?php
/**
 * Loyihaning asosiy PHP funksiyalari (Sof PHP, tayyor frameworklarsiz)
 */

/**
 * XSS hujumlaridan himoya qilish uchun matnni xavfsiz HTML ga aylantiradi.
 */
function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

/**
 * Narxni chiroyli ko'rinishga keltiradi (masalan: 1 500 000 so'm).
 */
function formatPrice(int $price): string
{
    return number_format($price, 0, '.', ' ') . " so'm";
}

/**
 * Barcha xizmatlarni bazadan oladi.
 */
function getServices(PDO $pdo): array
{
    $stmt = $pdo->query("SELECT id, title, short_desc, full_desc FROM services ORDER BY id ASC");
    return $stmt->fetchAll();
}

/**
 * Manzillarni kategoriya va qidiruv so'zi bo'yicha MySQL dan filtrlab oladi.
 */
function getDestinations(PDO $pdo, string $category = 'all', string $search = ''): array
{
    $sql = "SELECT id, name, category, short_desc, full_desc, days, price, image_path FROM destinations WHERE 1=1";
    $params = [];

    if ($category === 'tarixiy' || $category === 'tabiat') {
        $sql .= " AND category = ?";
        $params[] = $category;
    }

    $search = trim($search);
    if ($search !== '') {
        $sql .= " AND (name LIKE ? OR short_desc LIKE ?)";
        $like = '%' . $search . '%';
        $params[] = $like;
        $params[] = $like;
    }

    $sql .= " ORDER BY id ASC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);

    return $stmt->fetchAll();
}

/**
 * Sayohat paketlarini bazadan oladi.
 */
function getPackages(PDO $pdo): array
{
    $stmt = $pdo->query("SELECT id, name, title, price, description, features FROM packages ORDER BY price ASC");
    return $stmt->fetchAll();
}

/**
 * Sayohatchilar uchun maslahatlarni bazadan oladi.
 */
function getAdviceList(PDO $pdo): array
{
    $stmt = $pdo->query("SELECT id, topic_key, title, content FROM advice ORDER BY id ASC");
    return $stmt->fetchAll();
}

/**
 * Yangi buyurtma (band qilish) yaratadi va MySQL ga saqlaydi.
 * Server tomonida narxni hisoblab, barcha maydonlarni tekshiradi.
 */
function createBooking(PDO $pdo, array $data): array
{
    $fullName = trim((string) ($data['full_name'] ?? ''));
    $phone = trim((string) ($data['phone'] ?? ''));
    $destinationId = (int) ($data['destination_id'] ?? 0);
    $packageId = (int) ($data['package_id'] ?? 0);
    $serviceId = (int) ($data['service_id'] ?? 0);
    $peopleCount = (int) ($data['people_count'] ?? 1);
    $notes = trim((string) ($data['notes'] ?? ''));

    if ($fullName === '' || mb_strlen($fullName) < 2) {
        return ['ok' => false, 'error' => "Iltimos, ism-familiyangizni to'g'ri kiriting."];
    }

    if ($phone === '' || mb_strlen($phone) < 7) {
        return ['ok' => false, 'error' => "Iltimos, telefon raqamingizni to'g'ri kiriting."];
    }

    if ($peopleCount < 1 || $peopleCount > 50) {
        return ['ok' => false, 'error' => "Sayohatchilar soni 1 dan 50 gacha bo'lishi kerak."];
    }

    // Tanlangan manzil, paket va xizmat bazada borligini tekshiramiz
    $destStmt = $pdo->prepare("SELECT id, name FROM destinations WHERE id = ?");
    $destStmt->execute([$destinationId]);
    $destination = $destStmt->fetch();

    $pkgStmt = $pdo->prepare("SELECT id, name, price FROM packages WHERE id = ?");
    $pkgStmt->execute([$packageId]);
    $package = $pkgStmt->fetch();

    $srvStmt = $pdo->prepare("SELECT id, title FROM services WHERE id = ?");
    $srvStmt->execute([$serviceId]);
    $service = $srvStmt->fetch();

    if (!$destination || !$package || !$service) {
        return ['ok' => false, 'error' => "Tanlangan manzil, paket yoki xizmat topilmadi."];
    }

    // Narxni server tomonida mustaqil hisoblaymiz
    $totalPrice = (int) $package['price'] * $peopleCount;

    $insertStmt = $pdo->prepare("
        INSERT INTO bookings (full_name, phone, destination_id, package_id, service_id, people_count, total_price, notes)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?)
    ");
    $insertStmt->execute([
        $fullName,
        $phone,
        $destination['id'],
        $package['id'],
        $service['id'],
        $peopleCount,
        $totalPrice,
        $notes !== '' ? $notes : null,
    ]);

    $bookingId = (int) $pdo->lastInsertId();

    return [
        'ok' => true,
        'booking' => [
            'id' => $bookingId,
            'full_name' => $fullName,
            'phone' => $phone,
            'destination' => $destination['name'],
            'package' => $package['name'],
            'service' => $service['title'],
            'people_count' => $peopleCount,
            'total_price' => $totalPrice,
            'total_price_formatted' => formatPrice($totalPrice),
        ],
    ];
}

/**
 * Barcha buyurtmalarni admin panel uchun oladi.
 */
function getAllBookings(PDO $pdo): array
{
    $sql = "
        SELECT
            b.id,
            b.full_name,
            b.phone,
            d.name AS destination_name,
            p.name AS package_name,
            s.title AS service_title,
            b.people_count,
            b.total_price,
            b.notes,
            b.status,
            b.created_at
        FROM bookings b
        INNER JOIN destinations d ON b.destination_id = d.id
        INNER JOIN packages p ON b.package_id = p.id
        INNER JOIN services s ON b.service_id = s.id
        ORDER BY b.created_at DESC, b.id DESC
    ";
    return $pdo->query($sql)->fetchAll();
}
