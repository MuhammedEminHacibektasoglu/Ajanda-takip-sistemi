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

    /**
     * Jeton geçersizse verilen yanıt. API (JSON) istekleri 419 JSON alır. Tarayıcı formlarında
     * kullanıcı hata sayfasında kalmaz: misafir formları kendisine geri yönlendirilir
     * (e-posta korunur, şifre asla), çıkış istekleri çıkış yapmadan /giris'e gider.
     */
    public static function basarisiz(): void
    {
        $yol = rtrim((string) parse_url((string) ($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_PATH), '/');
        if (Yanit::jsonIstendiMi() || ($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
            Yanit::hata(419);
            return;
        }
        $mesaj = 'Oturum süresi doldu, lütfen tekrar dene.';
        if ($yol === '/cikis') {
            // Jetonsuz çıkış (başka site tetiklemiş olabilir) oturumu kapatmaz
            Yanit::yonlendir('/giris');
        }
        $geri = ['/giris' => ['eposta'], '/kayit' => ['ad', 'eposta'], '/sifremi-unuttum' => ['eposta'], '/sifre-sifirla' => []];
        if (!isset($geri[$yol])) {
            Yanit::hata(419);
            return;
        }
        $koru = [];
        foreach ($geri[$yol] as $alan) {
            $deger = $_POST[$alan] ?? null;
            if (is_string($deger)) {
                $koru[$alan] = mb_substr($deger, 0, 190);
            }
        }
        $adres = $yol;
        if ($yol === '/sifre-sifirla') {
            // Sıfırlama formu jetonsuz açılmaz; jeton zaten e-postadaki bağlantıda da bu biçimdedir
            $jeton = $_POST['jeton'] ?? '';
            if (!is_string($jeton) || !preg_match('/^[A-Za-z0-9_-]{1,200}$/', $jeton)) {
                Yanit::hata(419);
                return;
            }
            $adres .= '?jeton=' . rawurlencode($jeton);
        }
        if ($koru) {
            Oturum::eskiGirdiKoy($koru);
        }
        Oturum::flash('hata', $mesaj);
        Yanit::yonlendir($adres);
    }
}
