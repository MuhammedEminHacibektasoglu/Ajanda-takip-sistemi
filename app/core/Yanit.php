<?php
// HTTP yanıtları: html, json, yönlendirme ve hata sayfaları.

class Yanit
{
    private const HATA_BASLIKLARI = [
        403 => ['Erişim yok', 'Bu sayfayı görmek için yetkiniz yok.'],
        404 => ['Sayfa bulunamadı', 'Aradığınız sayfa yok ya da taşınmış olabilir.'],
        405 => ['Yöntem desteklenmiyor', 'Bu adres bu istek türünü kabul etmiyor.'],
        419 => ['Oturum süresi doldu', 'Güvenlik doğrulaması başarısız oldu. Sayfayı yenileyip tekrar deneyin.'],
        429 => ['Çok fazla deneme', 'Çok fazla deneme. Biraz sonra tekrar dene.'],
        500 => ['Bir hata oluştu', 'Beklenmeyen bir sorun oldu. Lütfen daha sonra tekrar deneyin.'],
    ];

    public static function html(string $icerik, int $kod = 200): void
    {
        http_response_code($kod);
        self::onbellekBasligi();
        header('Content-Type: text/html; charset=utf-8');
        echo $icerik;
    }

    /** API yanıtı: {"tamam": true, "veri": …} */
    public static function json($veri = null, int $kod = 200): void
    {
        self::jsonGonder(['tamam' => true, 'veri' => $veri], $kod);
    }

    /** API hatası: {"tamam": false, "hata": "…", "alanlar": {…}}; $ek ek üst düzey alanlar (çakışma: cakisma, cakismalar) */
    public static function jsonHata(string $mesaj, int $kod = 400, array $alanlar = [], array $ek = []): void
    {
        $govde = ['tamam' => false, 'hata' => $mesaj] + $ek;
        if ($alanlar) {
            $govde['alanlar'] = $alanlar;
        }
        self::jsonGonder($govde, $kod);
    }

    /**
     * Yalnızca sitenin kendi yoluna yönlendirir (açık yönlendirme açığı olmasın), sonra durur.
     * Geçersiz adres verilirse ana sayfaya gider.
     */
    public static function yonlendir(string $yol, int $kod = 302): never
    {
        if (!self::icYolMu($yol)) {
            $yol = '/';
        }
        self::onbellekBasligi();
        header('Location: ' . $yol, true, $kod);
        exit;
    }

    /** "/" ile başlayan, "//" ve "\" içermeyen, denetim karakteri olmayan yol mu? */
    public static function icYolMu(?string $yol): bool
    {
        return is_string($yol) && $yol !== ''
            && $yol[0] === '/'
            && !str_starts_with($yol, '//')
            && !str_contains($yol, '\\')
            && !preg_match('/[\x00-\x1f\x7f]/', $yol);
    }

    /** Oturum açık olan (giriş yapmış ya da formlu) sayfalar önbelleğe alınmaz. */
    private static function onbellekBasligi(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            header('Cache-Control: no-store');
        }
    }

    /** İstek JSON bekliyorsa JSON, değilse sade bir hata sayfası verir. */
    public static function hata(int $kod, ?string $mesaj = null): void
    {
        [$baslik, $varsayilan] = self::HATA_BASLIKLARI[$kod] ?? self::HATA_BASLIKLARI[500];
        if (self::jsonIstendiMi()) {
            // API istemcisi kısa, anlaşılır bir mesaj alır (ayrıntı yalnızca günlüktedir)
            $kod = isset(self::HATA_BASLIKLARI[$kod]) ? $kod : 500;
            self::jsonHata($mesaj ?? ($kod === 500 ? 'Sunucu hatası, tekrar dene.' : $varsayilan), $kod);
            return;
        }
        $mesaj ??= $varsayilan;
        self::html(Gorunum::cizdir('hata', [
            'baslik' => $baslik, 'mesaj' => $mesaj, 'kod' => $kod,
        ], 'acik'), $kod);
    }

    public static function jsonIstendiMi(): bool
    {
        return str_starts_with($_SERVER['REQUEST_URI'] ?? '', '/api/')
            || str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json')
            || isset($_SERVER['HTTP_X_CSRF_TOKEN']);
    }

    private static function jsonGonder(array $govde, int $kod): void
    {
        http_response_code($kod);
        self::onbellekBasligi();
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($govde, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }
}
