<?php
/**
 * BookingController klassi — Buyurtma ma'lumotlarini tekshirish va yaratish mantiqi
 */

class BookingController
{
    private BookingModel $bookingModel;
    private TravelCatalog $catalog;

    public function __construct(PDO $pdo)
    {
        $this->bookingModel = new BookingModel($pdo);
        $this->catalog = new TravelCatalog($pdo);
    }

    /**
     * Buyurtmani tekshiradi, narxni serverda hisoblaydi va bazaga saqlaydi.
     */
    public function store(array $data): array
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

        $destination = $this->catalog->findDestinationById($destinationId);
        $package = $this->catalog->findPackageById($packageId);
        $service = $this->catalog->findServiceById($serviceId);

        if (!$destination || !$package || !$service) {
            return ['ok' => false, 'error' => "Tanlangan manzil, paket yoki xizmat topilmadi."];
        }

        $totalPrice = (int) $package['price'] * $peopleCount;

        $bookingId = $this->bookingModel->insert(
            $fullName,
            $phone,
            (int) $destination['id'],
            (int) $package['id'],
            (int) $service['id'],
            $peopleCount,
            $totalPrice,
            $notes !== '' ? $notes : null
        );

        return [
            'ok' => true,
            'booking' => [
                'id'                    => $bookingId,
                'full_name'             => $fullName,
                'phone'                 => $phone,
                'destination'           => $destination['name'],
                'package'               => $package['name'],
                'service'               => $service['title'],
                'people_count'          => $peopleCount,
                'total_price'           => $totalPrice,
                'total_price_formatted' => formatPrice($totalPrice),
            ],
        ];
    }
}
