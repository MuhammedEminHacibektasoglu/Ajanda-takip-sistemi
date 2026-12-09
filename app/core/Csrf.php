<?php
// CSRF koruması: oturumda bir jeton tutulur; form alanı ya da X-CSRF-Token başlığıyla gelir.

class Csrf
{
    /** Jeton istenince oturum (henüz yoksa) başlar: formu olan sayfa oturum açar. */
    public static function jeton(): string
    {
        Oturum::baslat();
        if (empty($_SESSION['csrf'])) {
            $_SESSION['csrf'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf'];
    }

    /** Formlara konan gizli alan. */
    public static function alan(): string
    {
        return '<input type="hidden" name="_csrf" value="' . e(self::jeton()) . '">';
    }

    public static function dogrula(): bool
    {
        // Oturum yoksa (çerez gelmediyse) jeton da yoktur; doğrulama için oturum açılmaz
        if (session_status() !== PHP_SESSION_ACTIVE || empty($_SESSION['csrf'])) {
            return false;
        }
        $gelen = $_POST['_csrf'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
        return is_string($gelen) && $gelen !== '' && hash_equals($_SESSION['csrf'], $gelen);
    }
}
