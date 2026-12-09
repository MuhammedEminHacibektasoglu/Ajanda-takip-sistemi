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

    private static function dosya(string $yol, array $veri): string
    {
        require_once __DIR__ . '/../gorunumler/parcalar/ikon.php';
        extract($veri, EXTR_SKIP);
        ob_start();
        require __DIR__ . '/../gorunumler/' . $yol . '.php';
        return ob_get_clean();
    }
}
