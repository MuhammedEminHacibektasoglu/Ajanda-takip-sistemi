<?php
// Hesapla ilgili e-postalar: jeton üretir, bağlantıyı kurar, Posta ile gönderir.

class HesapPostasi
{
    public const DOGRULAMA_SAAT = 24;
    public const SIFIRLAMA_SAAT = 1;

    public static function dogrulamaGonder(array $kullanici): bool
    {
        $jeton = EpostaJetonu::uret((int) $kullanici['id'], EpostaJetonu::DOGRULAMA, self::DOGRULAMA_SAAT * 3600);
        return Posta::sablonlaGonder($kullanici['eposta'], 'E-posta adresini doğrula', 'dogrulama', [
            'ad'       => $kullanici['ad'],
            'baglanti' => Yapilandirma::url('/eposta-dogrula?jeton=' . $jeton),
            'saat'     => self::DOGRULAMA_SAAT,
        ]);
    }

    public const DEGISTIR_SAAT = 24;

    /** Yeni adrese onay bağlantısı. Jeton kullanıcıya bağlıdır, yeni adres jetonda saklanır; e-posta değişene kadar eski adres geçerlidir. */
    public static function epostaDegistirGonder(array $kullanici, string $yeniEposta): bool
    {
        EpostaJetonu::turuGecersizKil((int) $kullanici['id'], EpostaJetonu::DEGISTIR);
        $jeton = EpostaJetonu::uret((int) $kullanici['id'], EpostaJetonu::DEGISTIR, self::DEGISTIR_SAAT * 3600, $yeniEposta);
        return Posta::sablonlaGonder($yeniEposta, 'Yeni e-posta adresini onayla', 'eposta-degistir', [
            'ad'       => $kullanici['ad'],
            'baglanti' => Yapilandirma::url('/eposta-degistir?jeton=' . $jeton),
            'saat'     => self::DEGISTIR_SAAT,
        ]);
    }

    /** Eski adrese bilgi: $durum 'istek' (değiştirme istendi) ya da 'degisti' (değişti). */
    public static function epostaDegisimBildirimi(string $eskiEposta, string $ad, string $yeniEposta, string $durum): bool
    {
        return Posta::sablonlaGonder($eskiEposta, $durum === 'degisti' ? 'E-posta adresin değişti' : 'E-posta adresini değiştirme isteği', 'eposta-degisim', [
            'ad' => $ad, 'yeni' => $yeniEposta, 'durum' => $durum,
        ]);
    }

    public static function hesapSilindiBildir(string $eposta, string $ad): bool
    {
        return Posta::sablonlaGonder($eposta, 'Hesabın silindi', 'hesap-silindi', ['ad' => $ad]);
    }

    public const SIFRE_DEGISTI_SAAT = 24;

    /**
     * Şifre değişince bilgi: "sen yapmadıysan hemen sıfırla" + sıfırlama bağlantısı (24 sa). Çağıran şifreyi değiştirdikten SONRA çağırır
     * (şifre değişimi bekleyen jetonları geçersiz kıldığı için bağlantı jetonu burada, değişimden sonra üretilir).
     */
    public static function sifreDegistiBildir(array $kullanici): bool
    {
        $jeton = EpostaJetonu::uret((int) $kullanici['id'], EpostaJetonu::SIFIRLAMA, self::SIFRE_DEGISTI_SAAT * 3600);
        return Posta::sablonlaGonder($kullanici['eposta'], 'Şifren değiştirildi', 'sifre-degisti', [
            'ad'       => $kullanici['ad'],
            'baglanti' => Yapilandirma::url('/sifre-sifirla?jeton=' . $jeton),
            'saat'     => self::SIFRE_DEGISTI_SAAT,
        ]);
    }

    public static function sifirlamaGonder(array $kullanici): bool
    {
        $jeton = EpostaJetonu::uret((int) $kullanici['id'], EpostaJetonu::SIFIRLAMA, self::SIFIRLAMA_SAAT * 3600);
        return Posta::sablonlaGonder($kullanici['eposta'], 'Şifre sıfırlama', 'sifirlama', [
            'ad'       => $kullanici['ad'],
            'baglanti' => Yapilandirma::url('/sifre-sifirla?jeton=' . $jeton),
            'saat'     => self::SIFIRLAMA_SAAT,
        ]);
    }
}
