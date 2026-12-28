<?php
/**
 * BookingController klassi — Qat'iy server validatsiyasi, joylar/takroriy buyurtma nazorati va narx hisoblash
 */

class BookingController
{
    private PDO $pdo;
    private BookingModel $bookingModel;
    private TravelCatalog $catalog;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
        $this->bookingModel = new BookingModel($pdo);
        $this->catalog = new TravelCatalog($pdo);
    }

    /**
     * Buyurtmani tekshiradi, joylar va takroriy so'rovlarni nazorat qiladi, narxni serverda hisoblaydi.
     */
    public function store(array $data): array
    {
        $fullName = trim((string) ($data['full_name'] ?? ''));
        $phone = trim((string) ($data['phone'] ?? ''));
        $rawDestinationId = $data['destination_id'] ?? null;
        $rawPackageId = $data['package_id'] ?? null;
        $rawServiceId = $data['service_id'] ?? null;
        $rawPeopleCount = $data['people_count'] ?? null;
        $travelDate = trim((string) ($data['travel_date'] ?? ''));
        $notes = trim((string) ($data['notes'] ?? ''));

        // 1. Ism-familiya tekshiruvi
        if ($fullName === '' || mb_strlen($fullName) < 2 || mb_strlen($fullName) > 150) {
            return [
                'ok'     => false,
                'status' => 400,
                'error'  => "Iltimos, ism-familiyangizni to'g'ri kiriting (kamida 2 ta belgi).",
            ];
        }

        // 2. Telefon raqami formati tekshiruvi ("-------" kabi belgilarni rad etadi)
        $normalizedDigits = $this->normalizePhoneDigits($phone);
        if (!$this->isValidPhone($phone, $normalizedDigits)) {
            return [
                'ok'     => false,
                'status' => 400,
                'error'  => "Telefon raqami noto'g'ri formatda (masalan: +998 90 123 45 67; kamida 9 ta raqam bo'lishi kerak).",
            ];
        }

        // 3. Sayohatchilar sonini cast qilishdan OLDIN butun son va 1-50 oralig'ida tekshirish
        $peopleCount = $this->parseStrictInt($rawPeopleCount);
        if ($peopleCount === null || $peopleCount < 1 || $peopleCount > 50) {
            return [
                'ok'     => false,
                'status' => 400,
                'error'  => "Sayohatchilar soni 1 dan 50 gacha bo'lgan butun son bo'lishi kerak.",
            ];
        }

        // 4. Sayohat sanasi tekshiruvi (YYYY-MM-DD va o'tib ketmagan sana)
        if (!$this->isValidFutureOrTodayDate($travelDate)) {
            return [
                'ok'     => false,
                'status' => 400,
                'error'  => "Iltimos, bugungi yoki kelgusi to'g'ri sayohat sanasini kiriting (YYYY-MM-DD).",
            ];
        }

        // 5. ID maydonlarini butun son sifatida tekshirish
        $destinationId = $this->parseStrictInt($rawDestinationId);
        $packageId = $this->parseStrictInt($rawPackageId);
        $serviceId = $this->parseStrictInt($rawServiceId);

        if ($destinationId === null || $destinationId <= 0 || $packageId === null || $packageId <= 0 || $serviceId === null || $serviceId <= 0) {
            return [
                'ok'     => false,
                'status' => 400,
                'error'  => "Manzil, paket va xizmat identifikatorlari to'g'ri ko'rsatilishi kerak.",
            ];
        }

        try {
            $this->pdo->beginTransaction();

            // Manzil qatorini tranzaksiya ichida qulflab o'qiymiz (joylar soni poygasini oldini olish uchun)
            $destStmt = $this->pdo->prepare(
                "SELECT id, name, max_seats FROM destinations WHERE id = ? FOR UPDATE"
            );
            $destStmt->execute([$destinationId]);
            $destination = $destStmt->fetch();

            $package = $this->catalog->findPackageById($packageId);
            $service = $this->catalog->findServiceById($serviceId);

            if (!$destination || !$package || !$service) {
                $this->pdo->rollBack();
                return [
                    'ok'     => false,
                    'status' => 400,
                    'error'  => "Tanlangan manzil, paket yoki xizmat bazada topilmadi.",
                ];
            }

            // 6. Takroriy buyurtma va joylar sonini tekshirish
            $activeBookings = $this->bookingModel->getActiveForDestinationDate($destinationId, $travelDate);
            $bookedSeats = 0;

            foreach ($activeBookings as $existing) {
                $bookedSeats += (int) $existing['people_count'];

                if ($this->normalizePhoneDigits($existing['phone']) === $normalizedDigits) {
                    $this->pdo->rollBack();
                    return [
                        'ok'     => false,
                        'status' => 409,
                        'error'  => "Ushbu telefon raqami bilan tanlangan manzil va sana uchun faol buyurtma allaqachon mavjud (takroriy buyurtma).",
                    ];
                }
            }

            $maxSeats = (int) $destination['max_seats'];
            $remainingSeats = $maxSeats - $bookedSeats;
            if ($peopleCount > $remainingSeats) {
                $this->pdo->rollBack();
                return [
                    'ok'     => false,
                    'status' => 409,
                    'error'  => "Tanlangan sana (" . $travelDate . ") uchun bo'sh joylar yetarli emas. Qolgan joylar: " . max(0, $remainingSeats) . " ta.",
                ];
            }

            // 7. Paket + xizmat narxini server tomonida mustaqil hisoblash
            $packagePrice = (int) $package['price'];
            $servicePrice = (int) $service['price'];
            $totalPrice = ($packagePrice + $servicePrice) * $peopleCount;

            $bookingId = $this->bookingModel->insert(
                $fullName,
                $phone,
                (int) $destination['id'],
                (int) $package['id'],
                (int) $service['id'],
                $travelDate,
                $peopleCount,
                $totalPrice,
                $notes !== '' ? $notes : null
            );

            $this->pdo->commit();

            return [
                'ok'      => true,
                'status'  => 200,
                'booking' => [
                    'id'                    => $bookingId,
                    'full_name'             => $fullName,
                    'phone'                 => $phone,
                    'destination'           => $destination['name'],
                    'package'               => $package['name'],
                    'service'               => $service['title'],
                    'travel_date'           => $travelDate,
                    'people_count'          => $peopleCount,
                    'package_price'         => $packagePrice,
                    'service_price'         => $servicePrice,
                    'total_price'           => $totalPrice,
                    'total_price_formatted' => formatPrice($totalPrice),
                    'remaining_seats'       => $remainingSeats - $peopleCount,
                ],
            ];
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Float (2.9), boolean, bo'sh satr va boshqa noto'g'ri qiymatlarni rad etuvchi qat'iy butun son tekshiruvi.
     */
    private function parseStrictInt(mixed $value): ?int
    {
        if (is_bool($value) || is_array($value) || is_object($value) || is_float($value) || $value === null) {
            return null;
        }

        if (is_int($value)) {
            return $value;
        }

        if (is_string($value)) {
            $trimmed = trim($value);
            if ($trimmed === '' || !preg_match('/^-?\d+$/', $trimmed)) {
                return null;
            }
            return (int) $trimmed;
        }

        return null;
    }

    private function normalizePhoneDigits(string $phone): string
    {
        return preg_replace('/\D+/', '', $phone) ?? '';
    }

    private function isValidPhone(string $phone, string $digits): bool
    {
        if (!preg_match('/^\+?[0-9][0-9\s\-\(\)]{6,18}[0-9]$/', $phone)) {
            return false;
        }

        $len = strlen($digits);
        return $len >= 9 && $len <= 15;
    }

    private function isValidFutureOrTodayDate(string $dateStr): bool
    {
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateStr)) {
            return false;
        }

        $dt = DateTimeImmutable::createFromFormat('Y-m-d', $dateStr);
        if (!$dt || $dt->format('Y-m-d') !== $dateStr) {
            return false;
        }

        $today = (new DateTimeImmutable('today'))->format('Y-m-d');
        return $dateStr >= $today;
    }
}
