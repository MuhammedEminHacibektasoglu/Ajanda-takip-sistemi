<?php
// Kayıt ve şifremi unuttum formlarının basit bot korumaları: bal küpü (honeypot) alanı + imzalı form zamanı.
// reCAPTCHA ayrıdır (Recaptcha.php), site geneli sayaçlar SiteSiniri'dedir.
// Zaman damgası: "<unix zaman>.<HMAC-SHA256(form|zaman)>"; anahtar config uygulama.anahtar. Sahte/eski damga formu süresi dolmuş sayar;
// Dolu bal küpü botlara "başarılı" görünür ama hiçbir şey yapılmaz. 3 sn'den genç gönderim ise gerçek kullanıcı olabilir
// (hızlı doldurma / şifre yöneticisi): formun süresi dolmuş gibi hata verilir, tekrar gönderilebilir.
// Bilinen sınır: damga yalnızca imzalıdır, tek kullanımlık değildir; 2 saatlik pencerede aynı damga yeniden kullanılabilir (kabul edildi;
// asıl koruma IP hız sınırı, site sınırları ve reCAPTCHA'dır).

class BotKorumasi
{
    public const BAL_KUPU = 'bos_birak_x'; // tarayıcı/şifre yöneticisi otomatik doldurmasın diye sıradan bir ad değil
    public const DAMGA = 'form_zamani';
    public const ALT_SN = 3;
    public const UST_SN = 7200;
    public const SURE_MESAJI = 'Formun süresi doldu, lütfen tekrar gönderin.';

    public const TAMAM = 'tamam';
    public const SAHTE = 'sahte';          // bal küpü dolu: sahte başarı göster
    public const SURESI_DOLDU = 'suresi_doldu';

    /** Forma konacak damga (her çizimde yeni). */
    public static function damga(string $form): string
    {
        $t = (string) time();
        return $t . '.' . self::imza($form, $t, self::anahtar() ?? '');
    }

    /** Ucuz denetimler: bal küpü, sonra damga. @return string TAMAM | SAHTE | SURESI_DOLDU */
    public static function kontrol(string $form): string
    {
        if (postMetni(self::BAL_KUPU) !== '') {
            Gunluk::yaz('uyari', "Bot sinyali ($form): bal küpü alanı dolu, IP " . Istek::ip());
            return self::SAHTE;
        }
        $anahtar = self::anahtar();
        if ($anahtar === null) {
            return self::SURESI_DOLDU; // üretimde anahtar yok: damga doğrulanamaz
        }
        $parcalar = explode('.', postMetni(self::DAMGA));
        if (count($parcalar) !== 2 || !ctype_digit($parcalar[0]) || !hash_equals(self::imza($form, $parcalar[0], $anahtar), $parcalar[1])) {
            return self::SURESI_DOLDU;
        }
        $gecen = time() - (int) $parcalar[0];
        if ($gecen > self::UST_SN || $gecen < 0) {
            return self::SURESI_DOLDU;
        }
        if ($gecen < self::ALT_SN) {
            Gunluk::yaz('uyari', "Bot sinyali ($form): form {$gecen} sn'de gönderildi, IP " . Istek::ip());
            return self::SURESI_DOLDU;
        }
        return self::TAMAM;
    }

    private static function imza(string $form, string $zaman, string $anahtar): string
    {
        return hash_hmac('sha256', $form . '|' . $zaman, $anahtar);
    }

    /**
     * İmza anahtarı (uygulama.anahtar). Boşsa: geliştirmede sabit bir geliştirme anahtarı; üretimde null (damgalar geçersiz sayılır,
     * günde en çok bir kez günlüğe yazılır). Başka bir gizliden (ör. veritabanı şifresi) anahtar türetilmez.
     */
    private static function anahtar(): ?string
    {
        $anahtar = (string) Yapilandirma::al('uygulama.anahtar', '');
        if ($anahtar !== '') {
            return $anahtar;
        }
        if (!Yapilandirma::uretimMi()) {
            return 'gelistirme-anahtari';
        }
        $isaret = Yapilandirma::depo('onbellek') . '/bot-anahtar-uyari';
        if (!is_file($isaret) || time() - (int) @filemtime($isaret) >= 86400) {
            @touch($isaret);
            Gunluk::yaz('hata', 'uygulama.anahtar boş: kayıt ve şifremi unuttum formları çalışmaz. config.php\'ye uzun rastgele bir anahtar yazın.');
        }
        return null;
    }
}
