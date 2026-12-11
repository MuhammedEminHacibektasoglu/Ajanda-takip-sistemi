<?php
// Yapılandırma dosyasını okur. Örnek: Yapilandirma::al('veritabani.ad')
// Arama sırası (ilk bulunan kullanılır): (a) ortam değişkeni AJANDA_OZEL varsa $AJANDA_OZEL/config.php,
// (b) uygulama kökünün bir üstündeki ajanda-ozel/config.php, (c) uygulama kökündeki config/config.php.
// Depo (yüklemeler, oturumlar, günlükler, önbellek) için tek kaynak: Yapilandirma::depo().

class Yapilandirma
{
    private static ?array $veri = null;
    /** Alt klasörü zaten denetlenmiş/oluşturulmuş depo yolları (istek başına bir kez). */
    private static array $hazirDepo = [];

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

    /** Uygulama kökü (app/, public/ ... içeren dizin). */
    public static function kok(): string
    {
        return dirname(__DIR__, 2);
    }

    /**
     * Depo dizini ya da altındaki bir klasör ($alt: 'yuklemeler', 'gunluk', 'oturumlar', 'onbellek').
     * Yol config'teki depo_yolu'ndan gelir (varsayılan: uygulama kökündeki depo/). Alt klasör yoksa 0750 ile oluşturulur;
     * oluşturulamazsa YapilandirmaHatasi atar. Yapılandırma dosyası hiç yoksa varsayılan depo/ kullanılır (hata günlüğü yine yazılabilsin).
     */
    public static function depo(string $alt = ''): string
    {
        try {
            $taban = self::al('depo_yolu');
        } catch (YapilandirmaHatasi) {
            $taban = null;
        }
        if ($taban === null || $taban === '') {
            $taban = self::kok() . '/depo';
        } elseif (!is_string($taban) || !preg_match('#^(/|[A-Za-z]:[\\/])#', $taban)) {
            throw new YapilandirmaHatasi('Yapılandırmadaki depo_yolu mutlak bir dizin yolu olmalıdır.');
        }
        $yol = rtrim($taban, '/\\') . ($alt !== '' ? '/' . $alt : '');
        if (!isset(self::$hazirDepo[$yol])) {
            if (!is_dir($yol) && !@mkdir($yol, 0750, true) && !is_dir($yol)) {
                throw new YapilandirmaHatasi(
                    'Depo dizini' . ($alt !== '' ? " ($alt klasörü)" : '') . ' oluşturulamadı. Yapılandırmadaki depo_yolu '
                    . 'yazılabilir bir dizin olmalıdır.'
                );
            }
            self::$hazirDepo[$yol] = true;
        }
        return $yol;
    }

    /** Yapılandırma dosyasının yolu (aranan sırayla ilk var olan) ya da null. Yol hata iletilerinde gösterilmez. */
    private static function dosyaYolu(): ?string
    {
        $adaylar = [];
        $ozel = getenv('AJANDA_OZEL');
        if (is_string($ozel) && $ozel !== '') {
            $adaylar[] = rtrim($ozel, '/\\') . '/config.php';
        }
        $adaylar[] = dirname(self::kok()) . '/ajanda-ozel/config.php';
        $adaylar[] = self::kok() . '/config/config.php';
        foreach ($adaylar as $yol) {
            if (is_file($yol)) {
                return $yol;
            }
        }
        return null;
    }

    private static function yukle(): array
    {
        if (self::$veri === null) {
            $yol = self::dosyaYolu();
            if ($yol === null) {
                throw new YapilandirmaHatasi(
                    'Yapılandırma dosyası bulunamadı. config/config.ornek.php dosyasını '
                    . 'config.php olarak kopyalayıp veritabanı bilgilerini doldurun (KURULUM.md).'
                );
            }
            self::$veri = require $yol;
        }
        return self::$veri;
    }
}
