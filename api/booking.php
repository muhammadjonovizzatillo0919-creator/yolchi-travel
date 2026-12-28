<?php
/**
 * Sayohat buyurtmasini tekshirib MySQL ga saqlovchi sof PHP OOP endpoint
 */

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode([
        'ok'    => false,
        'error' => "Faqat POST so'rovi qabul qilinadi.",
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

try {
    $database = new Database();
    $pdo = $database->getConnection();
    $controller = new BookingController($pdo);

    $rawInput = file_get_contents('php://input');
    $contentType = (string) ($_SERVER['CONTENT_TYPE'] ?? '');

    if (stripos($contentType, 'application/json') !== false || ($rawInput !== '' && empty($_POST))) {
        $jsonData = json_decode($rawInput, true);
        if (json_last_error() !== JSON_ERROR_NONE || !is_array($jsonData)) {
            http_response_code(400);
            echo json_encode([
                'ok'    => false,
                'error' => "So'rov JSON formati noto'g'ri.",
            ], JSON_UNESCAPED_UNICODE);
            exit;
        }
        $payload = $jsonData;
    } else {
        $payload = $_POST;
    }

    $result = $controller->store($payload);
    $statusCode = (int) ($result['status'] ?? ($result['ok'] ? 200 : 400));
    unset($result['status']);

    http_response_code($statusCode);
    echo json_encode($result, JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode([
        'ok'    => false,
        'error' => "Buyurtmani saqlashda server xatoligi yuz berdi.",
    ], JSON_UNESCAPED_UNICODE);
}
