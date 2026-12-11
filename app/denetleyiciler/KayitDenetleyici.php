<?php
// Hesap açma (/kayit).

class KayitDenetleyici
{
    public function form(): void
    {
        $eski = Oturum::eskiGirdiAl();
        $this->goster(['ad' => $eski['ad'] ?? '', 'eposta' => $eski['eposta'] ?? '']);
    }

    public function gonder(): void
    {
        $girdi = [
            // Ad tek satırdır: denetim karakterleri (satır sonu vb.) boşluğa çevrilir
            'ad'     => trim((string) preg_replace('/\p{C}+/u', ' ', postMetni('ad'))),
            'eposta' => epostaNormallestir(postMetni('eposta')),
        ];
        // 1) ucuz bot denetimleri: bal küpü / form zamanı
        $bot = BotKorumasi::kontrol('kayit');
        if ($bot === BotKorumasi::SAHTE) {
            $this->basariYaniti(); // bota başarılı görünür; hesap açılmaz, e-posta gitmez
            return;
        }
        if ($bot === BotKorumasi::SURESI_DOLDU) {
            $this->goster($girdi, [], BotKorumasi::SURE_MESAJI, 422);
            return;
        }
        // 2) IP hız sınırı, 3) site geneli saatlik kayıt sınırı
        if (!HizSiniri::izin('kayit')) {
            return;
        }
        $yer = SiteSiniri::kayitAyir();
        if ($yer === null) {
            header('Retry-After: 600');
            $this->goster($girdi, [], 'Şu anda çok fazla kayıt isteği var, lütfen daha sonra tekrar deneyin.', 429);
            return;
        }
        // Hesap açılamazsa ayrılan kontenjan geri verilir (başarısız denemeler siteyi kilitlemesin)
        $kullaniciId = null;
        try {
            $kullaniciId = $this->kaydet($girdi);
        } finally {
            if ($kullaniciId === null) {
                SiteSiniri::kayitBirak($yer);
            }
        }
        if ($kullaniciId === null) {
            return;
        }

        $kullanici = Kullanici::bul($kullaniciId);
        // E-posta yanıttan sonra gider (yanıt süresi gönderim hızına bağlı kalmasın); gitmezse üstteki şeritten yeniden istenir
        Sonra::ekle(fn() => HesapPostasi::dogrulamaGonder($kullanici));
        Kullanici::sonGirisiGuncelle($kullaniciId);
        Oturum::girisYap($kullanici);
        $this->basariYaniti();
    }

    /** reCAPTCHA, doğrulama ve hesap oluşturma. Başarılıysa kullanıcı id'si; hata yanıtı yazılmışsa null. */
    private function kaydet(array $girdi): ?int
    {
        if (!Recaptcha::dogrula()) {
            $this->goster($girdi, [], Recaptcha::MESAJ, 422);
            return null;
        }
        // Kırpılmış ad/e-posta ($girdi) ham POST'un önüne geçer; şifre alanları ham kalır
        $hatalar = Dogrula::kontrol($girdi + $_POST, [
            'ad'           => 'en_cok:80',
            'eposta'       => 'zorunlu|eposta|en_cok:190',
            'sifre'        => 'zorunlu|ham|en_az:8|en_cok_bayt:72',
            'sifre_tekrar' => 'zorunlu|ham|sifre_ayni:sifre',
            'kabul'        => 'kabul',
        ]);
        if ($hatalar) {
            $this->goster($girdi, $hatalar, null, 422);
            return null;
        }
        $id = Kullanici::kayitOlustur($girdi['eposta'], postMetni('sifre'), $girdi['ad']);
        if ($id === null) {
            // Genel mesaj: e-postanın kayıtlı olduğunu açıkça söylemez
            $this->goster($girdi, [], 'Bu bilgilerle hesap oluşturulamadı. Başka bir e-posta adresi deneyin ya da giriş yapmayı deneyin.', 422);
        }
        return $id;
    }

    private function basariYaniti(): void
    {
        Oturum::flash('basari', 'Hesabın oluşturuldu. E-posta adresine bir doğrulama bağlantısı gönderiyoruz.');
        Yanit::yonlendir('/gelen-kutusu');
    }

    private function goster(array $girdi, array $hatalar = [], ?string $formHatasi = null, int $kod = 200): void
    {
        Recaptcha::cspGenislet();
        Yanit::html(Gorunum::cizdir('kayit', [
            'baslik'     => 'Hesap aç',
            'girdi'      => $girdi,
            'hatalar'    => $hatalar,
            'formHatasi' => $formHatasi,
            'kabul'      => postMetni('kabul') === '1',
        ], 'acik'), $kod);
    }
}
