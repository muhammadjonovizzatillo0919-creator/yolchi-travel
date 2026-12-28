<?php
/**
 * BookingModel klassi — Buyurtmalar (bron) bilan MySQL CRUD amallari
 */

class BookingModel
{
    public const ALLOWED_STATUSES = ['Yangi', 'Tasdiqlandi', 'Bekor qilindi'];

    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    /**
     * Yangi buyurtma yozuvini MySQL ga qo'shadi va ID sini qaytaradi.
     */
    public function insert(
        string $fullName,
        string $phone,
        int $destinationId,
        int $packageId,
        int $serviceId,
        int $peopleCount,
        int $totalPrice,
        ?string $notes
    ): int {
        $stmt = $this->pdo->prepare("
            INSERT INTO bookings (full_name, phone, destination_id, package_id, service_id, people_count, total_price, notes)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([
            $fullName,
            $phone,
            $destinationId,
            $packageId,
            $serviceId,
            $peopleCount,
            $totalPrice,
            $notes,
        ]);

        return (int) $this->pdo->lastInsertId();
    }

    /**
     * Barcha buyurtmalarni bog'langan jadvallar bilan birga oladi.
     */
    public function getAll(): array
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

        return $this->pdo->query($sql)->fetchAll();
    }

    /**
     * Buyurtma holatini yangilaydi.
     */
    public function updateStatus(int $bookingId, string $status): bool
    {
        if ($bookingId <= 0 || !in_array($status, self::ALLOWED_STATUSES, true)) {
            return false;
        }

        $stmt = $this->pdo->prepare("UPDATE bookings SET status = ? WHERE id = ?");
        $stmt->execute([$status, $bookingId]);

        return $stmt->rowCount() > 0;
    }

    /**
     * Buyurtmani bazadan o'chiradi.
     */
    public function delete(int $bookingId): bool
    {
        if ($bookingId <= 0) {
            return false;
        }

        $stmt = $this->pdo->prepare("DELETE FROM bookings WHERE id = ?");
        $stmt->execute([$bookingId]);

        return $stmt->rowCount() > 0;
    }

    /**
     * Buyurtmalar ro'yxatidan oddiy statistika hisoblaydi.
     */
    public function calculateStats(array $bookings): array
    {
        $newCount = 0;
        $travelersCount = 0;

        foreach ($bookings as $row) {
            if ($row['status'] === 'Yangi') {
                $newCount++;
            }
            $travelersCount += (int) $row['people_count'];
        }

        return [
            'total_bookings' => count($bookings),
            'new_bookings'   => $newCount,
            'total_travelers' => $travelersCount,
        ];
    }
}
