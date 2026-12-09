<?php
// Güvenli oturum başlatma, giriş bilgisi ve tek seferlik (flash) mesajlar.

class Oturum
{
    public static function baslat(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }
        session_name('ajanda_oturum');
        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        session_set_cookie_params([
            'lifetime' => 0,
            'path'     => '/',
            'secure'   => self::httpsMi(),
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        session_start();
    }

    public static function httpsMi(): bool
    {
        return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
    }

    /** Girişte ve yetki değişince çağrılır (oturum sabitlemeyi önler). */
    public static function yenile(): void
    {
        session_regenerate_id(true);
    }

    public static function girisYap(array $kullanici): void
    {
        self::yenile();
        $_SESSION['kullanici'] = [
            'id'  => (int) $kullanici['id'],
            'ad'  => $kullanici['ad'] ?? '',
            'rol' => $kullanici['rol'] ?? 'kullanici',
        ];
    }

    public static function cikisYap(): void
    {
        $_SESSION = [];
        session_destroy();
    }

    public static function kullanici(): ?array
    {
        return $_SESSION['kullanici'] ?? null;
    }

    public static function girisliMi(): bool
    {
        return self::kullanici() !== null;
    }

    public static function yoneticiMi(): bool
    {
        return (self::kullanici()['rol'] ?? '') === 'yonetici';
    }

    /** Sonraki sayfada gösterilecek mesaj. $tur: basari | hata | bilgi */
    public static function flash(string $tur, string $mesaj): void
    {
        $_SESSION['flash'][] = ['tur' => $tur, 'mesaj' => $mesaj];
    }

    /** Bekleyen mesajları verir ve siler. */
    public static function flashlariAl(): array
    {
        $liste = $_SESSION['flash'] ?? [];
        unset($_SESSION['flash']);
        return $liste;
    }
}
