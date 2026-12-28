<?php
/**
 * Yordamchi funksiyalar va OOP klasslarini avtomatik yuklash (Autoloader)
 */

spl_autoload_register(function (string $className): void {
    $file = __DIR__ . '/../classes/' . $className . '.php';
    if (is_file($file)) {
        require_once $file;
    }
});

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
