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
            return;
        }

        $id = Kullanici::kayitOlustur($girdi['eposta'], postMetni('sifre'), $girdi['ad']);
        if ($id === null) {
            // Genel mesaj: e-postanın kayıtlı olduğunu açıkça söylemez
            $this->goster($girdi, [], 'Bu bilgilerle hesap oluşturulamadı. Başka bir e-posta adresi deneyin ya da giriş yapmayı deneyin.', 422);
            return;
        }

        $kullanici = Kullanici::bul($id);
        $gonderildi = HesapPostasi::dogrulamaGonder($kullanici);
        Kullanici::sonGirisiGuncelle($id);
        Oturum::girisYap($kullanici);
        if ($gonderildi) {
            Oturum::flash('basari', 'Hesabın oluşturuldu. E-posta adresine bir doğrulama bağlantısı gönderdik.');
        } else {
            Oturum::flash('basari', 'Hesabın oluşturuldu.');
            Oturum::flash('hata', 'Doğrulama e-postasını gönderemedik; üstteki şeritten yeniden göndermeyi dene.');
        }
        Yanit::yonlendir('/gelen-kutusu');
    }

    private function goster(array $girdi, array $hatalar = [], ?string $formHatasi = null, int $kod = 200): void
    {
        Yanit::html(Gorunum::cizdir('kayit', [
            'baslik'     => 'Hesap aç',
            'girdi'      => $girdi,
            'hatalar'    => $hatalar,
            'formHatasi' => $formHatasi,
            'kabul'      => postMetni('kabul') === '1',
        ], 'acik'), $kod);
    }
}
