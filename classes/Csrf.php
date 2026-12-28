<?php
/**
 * Csrf klassi — Formalarni CSRF hujumlaridan himoyalash (Sof PHP)
 */

class Csrf
{
    private const SESSION_KEY = 'csrf_token';

    /**
     * Joriy sessiya uchun CSRF tokenni oladi yoki yangisini yaratadi.
     */
    public static function token(): string
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }

        if (empty($_SESSION[self::SESSION_KEY])) {
            $_SESSION[self::SESSION_KEY] = bin2hex(random_bytes(32));
        }

        return $_SESSION[self::SESSION_KEY];
    }

    /**
     * HTML forma ichiga qo'yiladigan yashirin CSRF maydonini qaytaradi.
     */
    public static function field(): string
    {
        $token = htmlspecialchars(self::token(), ENT_QUOTES, 'UTF-8');
        return '<input type="hidden" name="csrf_token" value="' . $token . '">';
    }

    /**
     * Yuborilgan CSRF tokenni sessiyadagi token bilan tekshiradi.
     */
    public static function verify(?string $submittedToken): bool
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }

        if (empty($_SESSION[self::SESSION_KEY]) || empty($submittedToken)) {
            return false;
        }

        return hash_equals($_SESSION[self::SESSION_KEY], $submittedToken);
    }

    /**
     * Sessiya tokenini yangilaydi (masalan, tizimga kirgandan so'ng).
     */
    public static function regenerate(): void
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }

        $_SESSION[self::SESSION_KEY] = bin2hex(random_bytes(32));
    }
}
