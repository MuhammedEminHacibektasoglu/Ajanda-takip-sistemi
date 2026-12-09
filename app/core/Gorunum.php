<?php
// Şablon çizici. Sayfa gövdesi önce çizilir, sonra yerleşimin içine $icerik olarak konur.

class Gorunum
{
    /**
     * @param string $sayfa    gorunumler/sayfalar/ altındaki dosya (uzantısız)
     * @param array  $veri     sayfaya ve yerleşime değişken olarak geçer
     * @param string $yerlesim gorunumler/yerlesim/ altındaki dosya: 'uygulama' | 'acik'
     */
    public static function cizdir(string $sayfa, array $veri = [], string $yerlesim = 'uygulama'): string
    {
        $veri['icerik'] = self::dosya('sayfalar/' . $sayfa, $veri);
        return self::dosya('yerlesim/' . $yerlesim, $veri);
    }

    /** Küçük bir parçayı (gorunumler/parcalar/) çizer. */
    public static function parca(string $ad, array $veri = []): string
    {
        return self::dosya('parcalar/' . $ad, $veri);
    }

    /**
     * E-posta gövdesini çizer (gorunumler/eposta/<ad>.metin.php ve .html.php).
     * @return array{0:string,1:string} [düz metin, HTML]
     */
    public static function eposta(string $ad, array $veri = []): array
    {
        return [self::dosya('eposta/' . $ad . '.metin', $veri), self::dosya('eposta/' . $ad . '.html', $veri)];
    }

    private static function dosya(string $yol, array $veri): string
    {
        require_once __DIR__ . '/../gorunumler/parcalar/ikon.php';
        extract($veri, EXTR_SKIP);
        $seviye = ob_get_level();
        ob_start();
        try {
            require __DIR__ . '/../gorunumler/' . $yol . '.php';
        } catch (Throwable $hata) {
            // Yarım çizilmiş sayfa sızmasın: bu çağrının açtığı tamponları at, hatayı yukarı ilet
            while (ob_get_level() > $seviye) {
                ob_end_clean();
            }
            throw $hata;
        }
        return ob_get_clean();
    }
}
