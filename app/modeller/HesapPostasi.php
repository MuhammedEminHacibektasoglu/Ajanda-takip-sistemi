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
