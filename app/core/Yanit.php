<?php
// HTTP yanıtları: html, json, yönlendirme ve hata sayfaları.

class Yanit
{
    private const HATA_BASLIKLARI = [
        403 => ['Erişim yok', 'Bu sayfayı görmek için yetkiniz yok.'],
        404 => ['Sayfa bulunamadı', 'Aradığınız sayfa yok ya da taşınmış olabilir.'],
        405 => ['Yöntem desteklenmiyor', 'Bu adres bu istek türünü kabul etmiyor.'],
        419 => ['Oturum süresi doldu', 'Güvenlik doğrulaması başarısız oldu. Sayfayı yenileyip tekrar deneyin.'],
        500 => ['Bir hata oluştu', 'Beklenmeyen bir sorun oldu. Lütfen daha sonra tekrar deneyin.'],
    ];

    public static function html(string $icerik, int $kod = 200): void
    {
        http_response_code($kod);
        header('Content-Type: text/html; charset=utf-8');
        echo $icerik;
    }

    /** API yanıtı: {"tamam": true, "veri": …} */
    public static function json($veri = null, int $kod = 200): void
    {
        self::jsonGonder(['tamam' => true, 'veri' => $veri], $kod);
    }

    /** API hatası: {"tamam": false, "hata": "…", "alanlar": {…}} */
    public static function jsonHata(string $mesaj, int $kod = 400, array $alanlar = []): void
    {
        $govde = ['tamam' => false, 'hata' => $mesaj];
        if ($alanlar) {
            $govde['alanlar'] = $alanlar;
        }
        self::jsonGonder($govde, $kod);
    }

    public static function yonlendir(string $yol, int $kod = 302): void
    {
        header('Location: ' . $yol, true, $kod);
    }

    /** İstek JSON bekliyorsa JSON, değilse sade bir hata sayfası verir. */
    public static function hata(int $kod, ?string $mesaj = null): void
    {
        [$baslik, $varsayilan] = self::HATA_BASLIKLARI[$kod] ?? self::HATA_BASLIKLARI[500];
        $mesaj ??= $varsayilan;
        if (self::jsonIstendiMi()) {
            self::jsonHata($mesaj, $kod);
            return;
        }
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
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($govde, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }
}
