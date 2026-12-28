<?php
/**
 * Manzillarni MySQL dan filtrlab JSON qaytaruvchi sof PHP OOP endpoint
 */

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';

try {
    $category = isset($_GET['category']) ? trim((string) $_GET['category']) : 'all';
    $search = isset($_GET['q']) ? (string) $_GET['q'] : '';

    if (!in_array($category, ['all', 'tarixiy', 'tabiat'], true)) {
        http_response_code(400);
        echo json_encode([
            'ok'    => false,
            'error' => "Noto'g'ri kategoriya tanlandi.",
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $database = new Database();
    $pdo = $database->getConnection();
    $catalog = new TravelCatalog($pdo);

    $destinations = $catalog->getDestinations($category, $search);

    foreach ($destinations as &$dest) {
        $dest['price_formatted'] = formatPrice((int) $dest['price']);
    }
    unset($dest);

    echo json_encode([
        'ok'           => true,
        'destinations' => $destinations,
    ], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode([
        'ok'    => false,
        'error' => "Ma'lumotlar bazasi bilan bog'lanishda xatolik yuz berdi.",
    ], JSON_UNESCAPED_UNICODE);
}
