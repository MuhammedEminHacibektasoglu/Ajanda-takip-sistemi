<?php
// Kayıt ve şifremi unuttum formlarının basit bot korumaları: bal küpü (honeypot) alanı + imzalı form zamanı.
// reCAPTCHA ayrıdır (Recaptcha.php), site geneli sayaçlar SiteSiniri'dedir.
// Zaman damgası: "<unix zaman>.<HMAC-SHA256(form|zaman)>"; anahtar config uygulama.anahtar. Sahte/eski damga formu süresi dolmuş sayar;
// 3 sn'den genç gönderim ya da dolu bal küpü botlara "başarılı" görünür ama hiçbir şey yapılmaz.

class BotKorumasi
{
    public const BAL_KUPU = 'web_sitesi';
    public const DAMGA = 'form_zamani';
    public const ALT_SN = 3;
    public const UST_SN = 7200;
    public const SURE_MESAJI = 'Formun süresi doldu, lütfen tekrar gönderin.';

    public const TAMAM = 'tamam';
    public const SAHTE = 'sahte';          // bot sezildi: sahte başarı göster
    public const SURESI_DOLDU = 'suresi_doldu';

    /** Forma konacak damga (her çizimde yeni). */
    public static function damga(string $form): string
    {
        $t = (string) time();
        return $t . '.' . self::imza($form, $t);
    }

    /** Ucuz denetimler: bal küpü, sonra damga. @return string TAMAM | SAHTE | SURESI_DOLDU */
    public static function kontrol(string $form): string
    {
        if (postMetni(self::BAL_KUPU) !== '') {
            Gunluk::yaz('uyari', "Bot sinyali ($form): bal küpü alanı dolu, IP " . Istek::ip());
            return self::SAHTE;
        }
        $parcalar = explode('.', postMetni(self::DAMGA));
        if (count($parcalar) !== 2 || !ctype_digit($parcalar[0]) || !hash_equals(self::imza($form, $parcalar[0]), $parcalar[1])) {
            return self::SURESI_DOLDU;
        }
        $gecen = time() - (int) $parcalar[0];
        if ($gecen > self::UST_SN || $gecen < 0) {
            return self::SURESI_DOLDU;
        }
        if ($gecen < self::ALT_SN) {
            Gunluk::yaz('uyari', "Bot sinyali ($form): form {$gecen} sn'de gönderildi, IP " . Istek::ip());
            return self::SAHTE;
        }
        return self::TAMAM;
    }

    private static function imza(string $form, string $zaman): string
    {
        $anahtar = (string) Yapilandirma::al('uygulama.anahtar', '');
        if ($anahtar === '') {
            $anahtar = hash('sha256', 'ajanda|' . (string) Yapilandirma::al('veritabani.sifre', '')); // anahtar unutulmuşsa yedek
        }
        return hash_hmac('sha256', $form . '|' . $zaman, $anahtar);
    }
}
