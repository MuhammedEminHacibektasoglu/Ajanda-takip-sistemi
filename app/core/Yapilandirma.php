<?php
// config/config.php dosyasını okur. Örnek: Yapilandirma::al('veritabani.ad')

class Yapilandirma
{
    private static ?array $veri = null;

    public static function al(string $anahtar, $varsayilan = null)
    {
        $dizi = self::yukle();
        foreach (explode('.', $anahtar) as $parca) {
            if (!is_array($dizi) || !array_key_exists($parca, $dizi)) {
                return $varsayilan;
            }
            $dizi = $dizi[$parca];
        }
        return $dizi;
    }

    /** Sitenin mutlak adresi: Yapilandirma::url('/giris') -> http://localhost:8000/giris */
    public static function url(string $yol = '/'): string
    {
        return rtrim((string) self::al('uygulama.url', ''), '/') . $yol;
    }

    public static function uretimMi(): bool
    {
        return self::al('uygulama.ortam', 'uretim') === 'uretim';
    }

    private static function yukle(): array
    {
        if (self::$veri === null) {
            $yol = __DIR__ . '/../../config/config.php';
            if (!is_file($yol)) {
                throw new YapilandirmaHatasi(
                    'Yapılandırma dosyası bulunamadı. config/config.ornek.php dosyasını '
                    . 'config/config.php olarak kopyalayıp veritabanı bilgilerini doldurun.'
                );
            }
            self::$veri = require $yol;
        }
        return self::$veri;
    }
}
